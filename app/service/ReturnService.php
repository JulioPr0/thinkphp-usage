<?php
declare(strict_types=1);

namespace app\service;

use app\exception\ValidationException;
use app\support\Reference;
use think\facade\Db;

final class ReturnService
{
    public function create(int $saleId, array $input, int $userId): int
    {
        $ids = $input['sale_item_id'] ?? [];
        $quantities = $input['return_quantity'] ?? [];
        $reason = trim((string) ($input['reason'] ?? ''));
        if (!is_array($ids) || !is_array($quantities) || !$ids || count($ids) > 100) {
            throw new ValidationException(['return' => 'Pilih sedikitnya satu item untuk diretur.']);
        }
        if ($reason === '' || mb_strlen($reason) > 255) {
            throw new ValidationException(['reason' => 'Alasan retur wajib diisi, maksimal 255 karakter.']);
        }
        $requested = [];
        foreach ($ids as $index => $rawId) {
            $itemId = filter_var($rawId, FILTER_VALIDATE_INT);
            $quantity = filter_var($quantities[$index] ?? null, FILTER_VALIDATE_INT);
            if (!$itemId || $quantity === false || $quantity < 0 || $quantity > 1000000) {
                throw new ValidationException(['return' => 'Item atau jumlah retur tidak valid.']);
            }
            if ($quantity > 0) {
                $requested[(int) $itemId] = (int) $quantity;
            }
        }
        if (!$requested) {
            throw new ValidationException(['return' => 'Isi jumlah pada sedikitnya satu item yang akan diretur.']);
        }
        ksort($requested);
        return Db::transaction(static function () use ($saleId, $requested, $reason, $userId): int {
            $sale = Db::name('sales')->where('id', $saleId)->lock(true)->find();
            if (!$sale) {
                throw new ValidationException(['return' => 'Transaksi tidak ditemukan.']);
            }
            $lines = [];
            $gross = 0;
            foreach ($requested as $itemId => $quantity) {
                $item = Db::name('sale_items')->where('id', $itemId)->where('sale_id', $saleId)->find();
                if (!$item) {
                    throw new ValidationException(['return' => 'Item retur tidak sesuai dengan transaksi.']);
                }
                $returned = (int) (Db::name('sales_return_items')->alias('ri')->join('sales_returns r', 'r.id = ri.return_id')
                    ->where('ri.sale_item_id', $itemId)->where('r.sale_id', $saleId)->sum('ri.quantity') ?: 0);
                if ($quantity + $returned > (int) $item['quantity']) {
                    throw new ValidationException(['return' => 'Retur ' . $item['product_name'] . ' melebihi jumlah yang dapat diretur (' . ((int) $item['quantity'] - $returned) . ').']);
                }
                $lineGross = (int) $item['unit_price'] * $quantity;
                $gross += $lineGross;
                $lines[] = ['item' => $item, 'quantity' => $quantity, 'gross' => $lineGross];
            }
            $alreadyReturned = (int) (Db::name('sales_returns')->where('sale_id', $saleId)->sum('total') ?: 0);
            $refundTotal = min((int) $sale['total'] - $alreadyReturned, intdiv($gross * (int) $sale['total'], max(1, (int) $sale['subtotal'])));
            if ($refundTotal < 0) {
                throw new ValidationException(['return' => 'Nilai retur melebihi sisa nilai transaksi.']);
            }
            $now = date('Y-m-d H:i:s');
            $returnId = (int) Db::name('sales_returns')->insertGetId([
                'return_no' => Reference::return(), 'sale_id' => $saleId, 'user_id' => $userId,
                'total' => $refundTotal, 'reason' => $reason, 'created_at' => $now,
            ]);
            $allocated = 0;
            $lastIndex = count($lines) - 1;
            foreach ($lines as $index => $line) {
                $item = $line['item'];
                $quantity = $line['quantity'];
                $net = $index === $lastIndex ? $refundTotal - $allocated : intdiv($line['gross'] * $refundTotal, $gross);
                $allocated += $net;
                Db::name('sales_return_items')->insert([
                    'return_id' => $returnId, 'sale_item_id' => (int) $item['id'], 'product_id' => (int) $item['product_id'],
                    'quantity' => $quantity, 'unit_price' => (int) $item['unit_price'], 'line_total' => $net,
                ]);
                $product = Db::name('products')->where('id', $item['product_id'])->lock(true)->find();
                if (!$product) {
                    throw new ValidationException(['return' => 'Produk retur tidak ditemukan.']);
                }
                Db::name('products')->where('id', $product['id'])->update([
                    'stock' => Db::raw('stock + ' . $quantity), 'version' => Db::raw('version + 1'), 'updated_at' => $now,
                ]);
                Db::name('stock_movements')->insert([
                    'product_id' => (int) $product['id'], 'user_id' => $userId, 'type' => 'return', 'quantity' => $quantity,
                    'stock_before' => (int) $product['stock'], 'stock_after' => (int) $product['stock'] + $quantity,
                    'reference_type' => 'return', 'reference_id' => $returnId, 'note' => 'Retur ' . $sale['invoice_no'], 'created_at' => $now,
                ]);
            }
            $sold = (int) Db::name('sale_items')->where('sale_id', $saleId)->sum('quantity');
            $returned = (int) (Db::name('sales_return_items')->alias('ri')->join('sales_returns r', 'r.id = ri.return_id')->where('r.sale_id', $saleId)->sum('ri.quantity') ?: 0);
            Db::name('sales')->where('id', $saleId)->update(['status' => $returned >= $sold ? 'returned' : 'partially_returned']);
            AuditService::record($userId, 'return', 'sale', $saleId, ['return_id' => $returnId, 'total' => $refundTotal, 'reason' => $reason]);
            
            return $returnId;
        });
    }
}
