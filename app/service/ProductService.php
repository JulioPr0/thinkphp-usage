<?php
declare(strict_types=1);

namespace app\service;

use app\exception\ValidationException;
use think\facade\Db;

final class ProductService
{
    public function save(array $input, ?int $userId, ?int $id = null): int
    {
        $data = $this->validate($input, $id);
        $now = date('Y-m-d H:i:s');
        return Db::transaction(static function () use ($data, $input, $userId, $id, $now): int {
            if ($id !== null) {
                $product = Db::name('products')->where('id', $id)->lock(true)->find();
                if (!$product) {
                    throw new ValidationException(['product' => 'Produk tidak ditemukan.']);
                }
                Db::name('products')->where('id', $id)->update($data + ['version' => Db::raw('version + 1'), 'updated_at' => $now]);
                AuditService::record($userId, 'update', 'product', $id, ['sku' => $data['sku']]);
                return $id;
            }
            $initialStock = self::integer($input['initial_stock'] ?? 0, 0, 1000000, 'Stok awal');
            $productId = (int) Db::name('products')->insertGetId($data + [
                'stock' => $initialStock, 'version' => 1, 'created_at' => $now, 'updated_at' => $now,
            ]);
            if ($initialStock > 0) {
                Db::name('stock_movements')->insert([
                    'product_id' => $productId, 'user_id' => $userId, 'type' => 'initial', 'quantity' => $initialStock,
                    'stock_before' => 0, 'stock_after' => $initialStock, 'reference_type' => 'product', 'reference_id' => $productId,
                    'note' => 'Stok awal produk', 'created_at' => $now,
                ]);
            }
            AuditService::record($userId, 'create', 'product', $productId, ['sku' => $data['sku'], 'initial_stock' => $initialStock]);
            return $productId;
        });
    }

    public function toggle(int $id, int $userId): void
    {
        $product = Db::name('products')->where('id', $id)->find();
        if (!$product) {
            throw new ValidationException(['product' => 'Produk tidak ditemukan.']);
        }
        Db::name('products')->where('id', $id)->update(['active' => (int) $product['active'] ? 0 : 1, 'updated_at' => date('Y-m-d H:i:s')]);
        AuditService::record($userId, 'toggle', 'product', $id, ['active' => (int) $product['active'] ? 0 : 1]);
    }

    private function validate(array $input, ?int $id): array
    {
        $name = trim((string) ($input['name'] ?? ''));
        $sku = strtoupper(trim((string) ($input['sku'] ?? '')));
        $barcode = strtoupper(trim((string) ($input['barcode'] ?? '')));
        $unit = trim((string) ($input['unit'] ?? 'pcs'));
        $errors = [];
        if (mb_strlen($name) < 2 || mb_strlen($name) > 150) {
            $errors['name'] = 'Nama produk wajib 2–150 karakter.';
        }
        if (!preg_match('/^[A-Z0-9._-]{2,64}$/', $sku)) {
            $errors['sku'] = 'SKU hanya boleh berisi huruf, angka, titik, garis bawah, atau tanda hubung.';
        }
        if ($barcode !== '' && !preg_match('/^[A-Z0-9-]{3,64}$/', $barcode)) {
            $errors['barcode'] = 'Barcode harus 3–64 karakter alfanumerik.';
        }
        if ($unit === '' || mb_strlen($unit) > 20) {
            $errors['unit'] = 'Satuan wajib diisi, maksimal 20 karakter.';
        }
        $duplicate = Db::name('products')->where('sku', $sku)->when($id, static fn ($query) => $query->where('id', '<>', $id))->find();
        if ($duplicate) {
            $errors['sku'] = 'SKU sudah digunakan produk lain.';
        }
        if ($barcode !== '') {
            $duplicate = Db::name('products')->where('barcode', $barcode)->when($id, static fn ($query) => $query->where('id', '<>', $id))->find();
            if ($duplicate) {
                $errors['barcode'] = 'Barcode sudah digunakan produk lain.';
            }
        }
        $categoryId = (int) ($input['category_id'] ?? 0) ?: null;
        $supplierId = (int) ($input['supplier_id'] ?? 0) ?: null;
        if ($categoryId && !Db::name('categories')->where('id', $categoryId)->where('active', 1)->find()) {
            $errors['category_id'] = 'Kategori tidak valid atau tidak aktif.';
        }
        if ($supplierId && !Db::name('suppliers')->where('id', $supplierId)->where('active', 1)->find()) {
            $errors['supplier_id'] = 'Supplier tidak valid atau tidak aktif.';
        }
        if ($errors) {
            throw new ValidationException($errors);
        }
        return [
            'category_id' => $categoryId, 'supplier_id' => $supplierId, 'sku' => $sku,
            'barcode' => $barcode === '' ? null : $barcode, 'name' => $name, 'unit' => $unit,
            'cost_price' => self::integer($input['cost_price'] ?? 0, 0, 1000000000000, 'Harga beli'),
            'sell_price' => self::integer($input['sell_price'] ?? 0, 1, 1000000000000, 'Harga jual'),
            'min_stock' => self::integer($input['min_stock'] ?? 0, 0, 1000000, 'Stok minimum'),
            'active' => isset($input['active']) ? 1 : 0,
        ];
    }

    public static function integer(mixed $value, int $minimum, int $maximum, string $label): int
    {
        if (is_string($value)) {
            $value = preg_replace('/[^0-9-]/', '', $value);
        }
        if (filter_var($value, FILTER_VALIDATE_INT) === false || (int) $value < $minimum || (int) $value > $maximum) {
            throw new ValidationException(['number' => $label . ' harus berupa angka ' . $minimum . '–' . $maximum . '.']);
        }
        
        return (int) $value;
    }
}
