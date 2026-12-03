<?php
declare(strict_types=1);

namespace app\service;

use app\exception\ValidationException;
use think\facade\Db;

final class InventoryService
{
    public function adjust(int $productId, int $userId, int $quantity, string $type, string $note): int
    {
        if (!in_array($type, ['purchase', 'adjustment', 'damage'], true) || $quantity === 0 || abs($quantity) > 1000000) {
            throw new ValidationException(['quantity' => 'Jumlah atau jenis mutasi tidak valid.']);
        }
        if ($type === 'purchase' && $quantity < 1) {
            throw new ValidationException(['quantity' => 'Penerimaan stok harus lebih dari nol.']);
        }
        if ($type === 'damage' && $quantity > 0) {
            $quantity = -$quantity;
        }
        $note = trim($note);
        if ($note === '' || mb_strlen($note) > 255) {
            throw new ValidationException(['note' => 'Catatan wajib diisi, maksimal 255 karakter.']);
        }
        return Db::transaction(static function () use ($productId, $userId, $quantity, $type, $note): int {
            $product = Db::name('products')->where('id', $productId)->lock(true)->find();
            if (!$product) {
                throw new ValidationException(['product' => 'Produk tidak ditemukan.']);
            }
            $before = (int) $product['stock'];
            $after = $before + $quantity;
            if ($after < 0) {
                throw new ValidationException(['quantity' => 'Stok tidak boleh menjadi negatif. Stok saat ini: ' . $before . '.']);
            }
            Db::name('products')->where('id', $productId)->update([
                'stock' => $after, 'version' => Db::raw('version + 1'), 'updated_at' => date('Y-m-d H:i:s'),
            ]);
            Db::name('stock_movements')->insert([
                'product_id' => $productId, 'user_id' => $userId, 'type' => $type, 'quantity' => $quantity,
                'stock_before' => $before, 'stock_after' => $after, 'reference_type' => 'manual', 'reference_id' => null,
                'note' => $note, 'created_at' => date('Y-m-d H:i:s'),
            ]);
            AuditService::record($userId, $type, 'stock', $productId, ['before' => $before, 'after' => $after, 'note' => $note]);
            
            return $after;
        });
    }
}
