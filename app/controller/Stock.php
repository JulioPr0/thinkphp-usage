<?php
declare(strict_types=1);

namespace app\controller;

use app\BaseController;
use app\exception\ValidationException;
use app\service\InventoryService;
use think\facade\Db;
use think\Response;

final class Stock extends BaseController
{
    public function index(): Response
    {
        $productId = (int) $this->scalarQuery('product', '0');
        $movements = Db::name('stock_movements')->alias('m')->join('products p', 'p.id = m.product_id')->leftJoin('users u', 'u.id = m.user_id')
            ->when($productId > 0, static fn ($query) => $query->where('m.product_id', $productId))
            ->field('m.*,p.name AS product_name,p.sku,p.unit,u.name AS user_name')->order('m.id', 'desc')->limit(150)->select()->toArray();
        $products = Db::name('products')->where('active', 1)->field('id,name,sku,stock,unit,min_stock')->order('name')->select()->toArray();

        return $this->render('stock/index', compact('movements', 'products', 'productId'));
    }

    public function adjust(): Response
    {
        try {
            $quantity = filter_var($this->scalarPost('quantity'), FILTER_VALIDATE_INT);
            if ($quantity === false) {
                throw new ValidationException(['quantity' => 'Jumlah harus berupa bilangan bulat.']);
            }
            $after = (new InventoryService())->adjust((int) $this->scalarPost('product_id'), (int) $this->request->user['id'], $quantity, $this->scalarPost('type'), $this->scalarPost('note'));
            $this->flash('Mutasi stok tersimpan. Stok terbaru: ' . $after . '.');
        } catch (ValidationException $exception) {
            $this->flash(implode(' ', $exception->errors()), 'error');
        }
        
        return redirect('/stock');
    }
}
