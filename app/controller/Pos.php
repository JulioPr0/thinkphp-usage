<?php
declare(strict_types=1);

namespace app\controller;

use app\BaseController;
use app\exception\ValidationException;
use app\service\SaleService;
use think\facade\Db;
use think\Response;

final class Pos extends BaseController
{
    public function index(): Response
    {
        $products = Db::name('products')->alias('p')->leftJoin('categories c', 'c.id = p.category_id')->where('p.active', 1)
            ->field('p.id,p.sku,p.barcode,p.name,p.sell_price,p.stock,p.unit,c.name AS category_name')->order('p.name')->limit(1000)->select()->toArray();
        $customers = Db::name('customers')->where('active', 1)->field('id,name,phone')->order('name')->select()->toArray();

        return $this->render('pos/index', compact('products', 'customers'));
    }

    public function checkout(): Response
    {
        try {
            $saleId = (new SaleService())->checkout($this->request->post(), (int) $this->request->user['id']);
            return redirect('/pos/receipt/' . $saleId);
        } catch (ValidationException $exception) {
            $this->flash(implode(' ', $exception->errors()), 'error');

            return redirect('/pos');
        }
    }

    public function receipt(int $id): Response
    {
        $sale = Db::name('sales')->alias('s')->join('users u', 'u.id = s.user_id')->leftJoin('customers c', 'c.id = s.customer_id')
            ->field('s.*,u.name AS cashier_name,c.name AS customer_name,c.phone AS customer_phone')->where('s.id', $id)->find();
        if (!$sale) {
            abort(404, 'Struk tidak ditemukan.');
        }
        $items = Db::name('sale_items')->where('sale_id', $id)->select()->toArray();
        $settings = Db::name('settings')->column('setting_value', 'setting_key');
        
        return $this->render('pos/receipt', compact('sale', 'items', 'settings'));
    }
}
