<?php
declare(strict_types=1);

namespace app\service;

use app\exception\ValidationException;
use app\support\Reference;
use think\facade\Db;

final class SaleService
{
    public function checkout(array $input, int $userId): int
    {
        $cart = $this->cart($input);
        $discount = ProductService::integer($input['discount'] ?? 0, 0, 1000000000000, 'Diskon');
        $method = (string) ($input['payment_method'] ?? 'cash');
        if (!in_array($method, ['cash', 'qris', 'debit', 'transfer'], true)) {
            throw new ValidationException(['payment_method' => 'Metode pembayaran tidak valid.']);
        }
        $paid = ProductService::integer($input['paid_amount'] ?? 0, 0, 1000000000000, 'Jumlah bayar');
        $customerId = (int) ($input['customer_id'] ?? 0) ?: null;
        if ($customerId && !Db::name('customers')->where('id', $customerId)->where('active', 1)->find()) {
            throw new ValidationException(['customer_id' => 'Pelanggan tidak valid atau tidak aktif.']);
        }
        $note = trim((string) ($input['note'] ?? ''));
        if (mb_strlen($note) > 255) {
            throw new ValidationException(['note' => 'Catatan maksimal 255 karakter.']);
        }
        return Db::transaction(static function () use ($cart, $discount, $method, $paid, $customerId, $note, $userId): int {
            $subtotal = 0;
            $lines = [];
            foreach ($cart as $productId => $quantity) {
                $product = Db::name('products')->where('id', $productId)->lock(true)->find();
                if (!$product || !(int) $product['active']) {
                    throw new ValidationException(['cart' => 'Salah satu produk tidak ditemukan atau sudah tidak aktif.']);
                }
                if ((int) $product['stock'] < $quantity) {
                    throw new ValidationException(['cart' => 'Stok ' . $product['name'] . ' tersisa ' . $product['stock'] . ', diminta ' . $quantity . '.']);
                }
                $lineTotal = (int) $product['sell_price'] * $quantity;
                $subtotal += $lineTotal;
                $lines[] = ['product' => $product, 'quantity' => $quantity, 'line_total' => $lineTotal];
            }
            if ($discount > $subtotal) {
                throw new ValidationException(['discount' => 'Diskon tidak boleh melebihi subtotal.']);
            }
            $total = $subtotal - $discount;
            if ($method === 'cash' && $paid < $total) {
                throw new ValidationException(['paid_amount' => 'Pembayaran tunai kurang ' . rupiah($total - $paid) . '.']);
            }
            if ($method !== 'cash') {
                $paid = $total;
            }
            $now = date('Y-m-d H:i:s');
            $saleId = (int) Db::name('sales')->insertGetId([
                'invoice_no' => Reference::invoice(), 'customer_id' => $customerId, 'user_id' => $userId,
                'subtotal' => $subtotal, 'discount' => $discount, 'total' => $total, 'payment_method' => $method,
                'paid_amount' => $paid, 'change_amount' => $paid - $total, 'status' => 'completed',
                'note' => $note === '' ? null : $note, 'created_at' => $now,
            ]);
            foreach ($lines as $line) {
                $product = $line['product'];
                $quantity = $line['quantity'];
                $productId = (int) $product['id'];
                Db::name('sale_items')->insert([
                    'sale_id' => $saleId, 'product_id' => $productId, 'product_name' => $product['name'], 'sku' => $product['sku'],
                    'unit_price' => (int) $product['sell_price'], 'cost_price' => (int) $product['cost_price'],
                    'quantity' => $quantity, 'line_total' => $line['line_total'],
                ]);
                $updated = Db::name('products')->where('id', $productId)->where('stock', '>=', $quantity)->update([
                    'stock' => Db::raw('stock - ' . $quantity), 'version' => Db::raw('version + 1'), 'updated_at' => $now,
                ]);
                if ($updated !== 1) {
                    throw new ValidationException(['cart' => 'Stok berubah saat transaksi. Silakan ulangi checkout.']);
                }
                Db::name('stock_movements')->insert([
                    'product_id' => $productId, 'user_id' => $userId, 'type' => 'sale', 'quantity' => -$quantity,
                    'stock_before' => (int) $product['stock'], 'stock_after' => (int) $product['stock'] - $quantity,
                    'reference_type' => 'sale', 'reference_id' => $saleId, 'note' => 'Penjualan POS', 'created_at' => $now,
                ]);
            }
            AuditService::record($userId, 'checkout', 'sale', $saleId, ['subtotal' => $subtotal, 'discount' => $discount, 'total' => $total, 'method' => $method]);

            return $saleId;
        });
    }

    private function cart(array $input): array
    {
        $ids = $input['product_id'] ?? [];
        $quantities = $input['quantity'] ?? [];
        if (!is_array($ids) || !is_array($quantities) || !$ids || count($ids) > 100) {
            throw new ValidationException(['cart' => 'Keranjang kosong atau memiliki terlalu banyak baris.']);
        }
        $cart = [];
        foreach ($ids as $index => $rawId) {
            $productId = filter_var($rawId, FILTER_VALIDATE_INT);
            $quantity = filter_var($quantities[$index] ?? null, FILTER_VALIDATE_INT);
            if (!$productId || $quantity === false || $quantity < 1 || $quantity > 1000000) {
                throw new ValidationException(['cart' => 'Produk atau jumlah dalam keranjang tidak valid.']);
            }
            $productId = (int) $productId;
            $cart[$productId] = ($cart[$productId] ?? 0) + (int) $quantity;
            if ($cart[$productId] > 1000000) {
                throw new ValidationException(['cart' => 'Jumlah per produk terlalu besar.']);
            }
        }
        ksort($cart);
        
        return $cart;
    }
}
