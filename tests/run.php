<?php
declare(strict_types=1);

use app\exception\ValidationException;
use app\service\{DashboardService, InventoryService, Migrator, ProductService, ReturnService, SaleService, UserService};
use app\support\Csv;
use think\App;
use think\facade\Db;

require dirname(__DIR__) . '/vendor/autoload.php';
register_shutdown_function(static function (): void {
    $error = error_get_last();
    if ($error) {
        fwrite(STDERR, 'Shutdown: ' . $error['message'] . ' @ ' . $error['file'] . ':' . $error['line'] . "\n");
    }
});
$app = new App();
$app->initialize();
$testDatabase = sys_get_temp_dir() . '/like-a-cashier-test-' . bin2hex(random_bytes(4)) . '.sqlite';
$databaseConfig = $app->config->get('database');
$databaseConfig['default'] = 'sqlite';
$databaseConfig['connections']['sqlite']['database'] = $testDatabase;
$app->config->set($databaseConfig, 'database');

$assertions = 0;
$assert = static function (bool $condition, string $message) use (&$assertions): void {
    $assertions++;
    if (!$condition) {
        throw new RuntimeException('Gagal: ' . $message);
    }
    echo "✓ $message\n";
};
$expectValidation = static function (callable $callback, string $message) use ($assert): void {
    try {
        $callback();
    } catch (ValidationException) {
        $assert(true, $message);
        return;
    }
    $assert(false, $message);
};

try {
    (new Migrator())->run(Db::connect()->connect(), dirname(__DIR__) . '/database/migrations');
    $now = date('Y-m-d H:i:s');
    $adminId = (int) Db::name('users')->insertGetId(['name' => 'Admin Uji', 'email' => 'admin@test.local', 'password' => password_hash('Testing#Admin2026', PASSWORD_DEFAULT), 'role' => 'admin', 'active' => 1, 'session_version' => 1, 'created_at' => $now, 'updated_at' => $now]);
    $categoryId = (int) Db::name('categories')->insertGetId(['name' => 'Minuman', 'active' => 1, 'created_at' => $now, 'updated_at' => $now]);
    $customerId = (int) Db::name('customers')->insertGetId(['name' => 'Pelanggan Uji', 'active' => 1, 'created_at' => $now, 'updated_at' => $now]);
    $productId = (new ProductService())->save(['name' => 'Kopi Uji', 'sku' => 'TST-001', 'barcode' => '123456789', 'unit' => 'botol', 'category_id' => $categoryId, 'cost_price' => 3000, 'sell_price' => 5000, 'min_stock' => 2, 'initial_stock' => 10, 'active' => 1], $adminId);
    $assert((int) Db::name('products')->where('id', $productId)->value('stock') === 10, 'Produk dan stok awal tersimpan');
    $assert((int) Db::name('stock_movements')->where('product_id', $productId)->where('type', 'initial')->count() === 1, 'Stok awal memiliki jurnal');

    $saleId = (new SaleService())->checkout(['product_id' => [$productId], 'quantity' => [3], 'customer_id' => $customerId, 'discount' => 1000, 'payment_method' => 'cash', 'paid_amount' => 20000], $adminId);
    $sale = Db::name('sales')->where('id', $saleId)->find();
    $assert((int) $sale['subtotal'] === 15000 && (int) $sale['total'] === 14000 && (int) $sale['change_amount'] === 6000, 'Server menghitung subtotal, diskon, total, dan kembalian');
    $assert((int) Db::name('products')->where('id', $productId)->value('stock') === 7, 'Checkout mengurangi stok dengan benar');
    $assert((int) Db::name('stock_movements')->where('reference_type', 'sale')->where('reference_id', $saleId)->value('quantity') === -3, 'Checkout membuat jurnal stok negatif');

    $expectValidation(static fn () => (new SaleService())->checkout(['product_id' => [$productId], 'quantity' => [8], 'payment_method' => 'cash', 'paid_amount' => 50000], $adminId), 'Checkout melebihi stok ditolak');
    $assert((int) Db::name('sales')->count() === 1 && (int) Db::name('products')->where('id', $productId)->value('stock') === 7, 'Checkout gagal melakukan rollback penuh');
    $afterDamage = (new InventoryService())->adjust($productId, $adminId, 2, 'damage', 'Botol pecah saat pemeriksaan');
    $assert($afterDamage === 5, 'Barang rusak mengurangi stok');

    $saleItemId = (int) Db::name('sale_items')->where('sale_id', $saleId)->value('id');
    $returnId = (new ReturnService())->create($saleId, ['sale_item_id' => [$saleItemId], 'return_quantity' => [1], 'reason' => 'Kemasan rusak'], $adminId);
    $assert((int) Db::name('products')->where('id', $productId)->value('stock') === 6, 'Retur parsial mengembalikan stok');
    $assert((int) Db::name('sales_returns')->where('id', $returnId)->value('total') === 4666, 'Nilai retur memperhitungkan proporsi diskon');
    $assert(Db::name('sales')->where('id', $saleId)->value('status') === 'partially_returned', 'Status transaksi menjadi retur parsial');
    $expectValidation(static fn () => (new ReturnService())->create($saleId, ['sale_item_id' => [$saleItemId], 'return_quantity' => [3], 'reason' => 'Retur berlebih'], $adminId), 'Retur melebihi pembelian ditolak');
    $assert((int) Db::name('products')->where('id', $productId)->value('stock') === 6, 'Retur gagal tidak mengubah stok');
    $expectValidation(static fn () => (new ReturnService())->create($saleId, ['sale_item_id' => [$saleItemId], 'return_quantity' => [0], 'reason' => 'Jumlah kosong'], $adminId), 'Retur tanpa jumlah ditolak');

    $cashierId = (new UserService())->save(['name' => 'Kasir Uji', 'email' => 'kasir@test.local', 'role' => 'cashier', 'active' => 1, 'password' => 'Testing#Cashier2026', 'password_confirmation' => 'Testing#Cashier2026'], $adminId);
    $cashier = Db::name('users')->where('id', $cashierId)->find();
    $assert($cashier['role'] === 'cashier' && password_verify('Testing#Cashier2026', $cashier['password']), 'Pengguna kasir dan hash password tersimpan');
    $expectValidation(static fn () => (new UserService())->save(['name' => 'Admin Uji', 'email' => 'admin@test.local', 'role' => 'cashier', 'active' => 1], $adminId, $adminId), 'Admin tidak dapat menurunkan peran akun sendiri');

    $dashboard = (new DashboardService())->data();
    $assert($dashboard['todaySales'] === 14000 && $dashboard['todayReturns'] === 4666 && $dashboard['todayNet'] === 9334, 'Dashboard menghitung omzet, retur, dan nilai bersih hari ini');
    $assert(count($dashboard['chart']) === 7, 'Grafik dashboard memiliki tujuh hari');

    $csv = Csv::download('uji.csv', ['Nama'], [['=2+2'], ['Kopi, susu']]);
    $csvContent = $csv->getContent();
    $assert(str_starts_with($csvContent, "\xEF\xBB\xBF") && str_contains($csvContent, "'=2+2"), 'CSV memakai BOM dan menetralkan formula injection');
    $assert($csv->getHeader('Content-Type') === 'text/csv; charset=UTF-8', 'Ekspor CSV menggunakan tipe konten yang benar');
    echo "\nSemua $assertions pengujian berhasil.\n";
} catch (Throwable $exception) {
    fwrite(STDERR, get_class($exception) . ': ' . $exception->getMessage() . "\n" . $exception->getFile() . ':' . $exception->getLine() . "\n" . $exception->getTraceAsString() . "\n");
    exit(1);
} finally {
    @unlink($testDatabase);
    @unlink($testDatabase . '-wal');
    @unlink($testDatabase . '-shm');
}
