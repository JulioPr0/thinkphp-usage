<?php
declare(strict_types=1);

namespace app\command;

use app\service\Migrator;
use think\console\Command;
use think\console\Input;
use think\console\Output;
use think\console\input\Option;
use think\facade\Db;

final class Install extends Command
{
    protected function configure(): void
    {
        $this->setName('app:install')->setDescription('Jalankan migrasi database Like a Cashier secara idempoten.')
            ->addOption('seed', null, Option::VALUE_NONE, 'Tambahkan data contoh hanya jika produk masih kosong.');
    }

    protected function execute(Input $input, Output $output): int
    {
        $migrations = (new Migrator())->run(Db::connect()->connect(), root_path() . 'database/migrations');
        foreach ($migrations as $migration) {
            $output->writeln('<info>Migrasi: ' . $migration . '</info>');
        }
        if (!$migrations) {
            $output->writeln('<info>Database sudah menggunakan skema terbaru.</info>');
        }
        $now = date('Y-m-d H:i:s');
        foreach ([
            'store_name' => env('STORE_NAME', 'Nusantara Mart'),
            'store_address' => env('STORE_ADDRESS', 'Jl. Merdeka No. 10, Jakarta'),
            'receipt_footer' => env('RECEIPT_FOOTER', 'Terima kasih atas kunjungan Anda.'),
        ] as $key => $value) {
            if (!Db::name('settings')->where('setting_key', $key)->find()) {
                Db::name('settings')->insert(['setting_key' => $key, 'setting_value' => $value, 'updated_at' => $now]);
            }
        }
        if ($input->getOption('seed') && Db::name('products')->count() === 0) {
            Db::transaction(static function () use ($now): void {
                $categories = [];
                foreach (['Makanan', 'Minuman', 'Kebutuhan Rumah', 'Perawatan Diri'] as $name) {
                    $categories[$name] = (int) Db::name('categories')->insertGetId(['name' => $name, 'active' => 1, 'created_at' => $now, 'updated_at' => $now]);
                }
                $supplier = (int) Db::name('suppliers')->insertGetId(['name' => 'CV Sumber Rezeki', 'contact' => 'Budi Santoso', 'phone' => '0812-3456-7890', 'email' => 'order@sumberrezeki.test', 'address' => 'Jakarta', 'active' => 1, 'created_at' => $now, 'updated_at' => $now]);
                Db::name('customers')->insert(['name' => 'Pelanggan Member', 'phone' => '0813-0000-1200', 'email' => null, 'address' => null, 'active' => 1, 'created_at' => $now, 'updated_at' => $now]);
                $products = [
                    ['Makanan', 'MKN-001', '8991001000011', 'Beras Pandan Wangi 5 kg', 'karung', 68000, 75000, 18, 5],
                    ['Makanan', 'MKN-002', '8991001000028', 'Minyak Goreng 1 liter', 'botol', 17500, 21000, 24, 8],
                    ['Makanan', 'MKN-003', '8991001000035', 'Mi Instan Goreng', 'pcs', 2800, 3500, 80, 20],
                    ['Minuman', 'MNM-001', '8991001000042', 'Kopi Susu Botol 220 ml', 'botol', 5500, 8000, 36, 12],
                    ['Minuman', 'MNM-002', '8991001000059', 'Air Mineral 600 ml', 'botol', 2500, 4000, 48, 12],
                    ['Minuman', 'MNM-003', '8991001000066', 'Teh Melati 350 ml', 'botol', 3200, 5000, 10, 12],
                    ['Kebutuhan Rumah', 'RMA-001', '8991001000073', 'Sabun Cuci Piring 400 ml', 'botol', 12500, 16000, 15, 5],
                    ['Kebutuhan Rumah', 'RMA-002', '8991001000080', 'Tisu Gulung 10 roll', 'pak', 42000, 52000, 7, 4],
                    ['Perawatan Diri', 'PRW-001', '8991001000097', 'Sampo Botol 170 ml', 'botol', 24000, 29500, 12, 4],
                    ['Perawatan Diri', 'PRW-002', '8991001000103', 'Pasta Gigi 120 g', 'pcs', 13500, 17500, 20, 6],
                ];
                foreach ($products as [$category, $sku, $barcode, $name, $unit, $cost, $price, $stock, $minimum]) {
                    $productId = (int) Db::name('products')->insertGetId([
                        'category_id' => $categories[$category], 'supplier_id' => $supplier, 'sku' => $sku,
                        'barcode' => $barcode, 'name' => $name, 'unit' => $unit, 'cost_price' => $cost,
                        'sell_price' => $price, 'stock' => $stock, 'min_stock' => $minimum, 'active' => 1,
                        'version' => 1, 'created_at' => $now, 'updated_at' => $now,
                    ]);
                    Db::name('stock_movements')->insert([
                        'product_id' => $productId, 'user_id' => null, 'type' => 'initial', 'quantity' => $stock,
                        'stock_before' => 0, 'stock_after' => $stock, 'reference_type' => 'seed', 'reference_id' => null,
                        'note' => 'Stok awal data contoh', 'created_at' => $now,
                    ]);
                }
            });
            $output->writeln('<info>Data contoh produk, stok, supplier, dan pelanggan berhasil ditambahkan.</info>');
        }
        $output->writeln('Buat admin: php think admin:create admin@example.com "Administrator"');
        
        return 0;
    }
}
