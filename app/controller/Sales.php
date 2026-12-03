<?php
declare(strict_types=1);

namespace app\controller;

use app\BaseController;
use app\exception\ValidationException;
use app\service\ReturnService;
use think\facade\Db;
use think\Response;

final class Sales extends BaseController
{
    public function index(): Response
    {
        $q = mb_substr(trim($this->scalarQuery('q')), 0, 80);
        $status = $this->scalarQuery('status', 'all');
        $date = $this->scalarQuery('date');
        $sales = Db::name('sales')->alias('s')->join('users u', 'u.id = s.user_id')->leftJoin('customers c', 'c.id = s.customer_id')
            ->when($q !== '', static fn ($query) => $query->whereLike('s.invoice_no', '%' . $q . '%'))
            ->when(in_array($status, ['completed', 'partially_returned', 'returned'], true), static fn ($query) => $query->where('s.status', $status))
            ->when(preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) === 1, static fn ($query) => $query->whereBetween('s.created_at', [$date . ' 00:00:00', $date . ' 23:59:59']))
            ->field('s.*,u.name AS cashier_name,c.name AS customer_name')->order('s.id', 'desc')->limit(250)->select()->toArray();

        return $this->render('sales/index', compact('sales', 'q', 'status', 'date'));
    }

    public function show(int $id): Response
    {
        $sale = Db::name('sales')->alias('s')->join('users u', 'u.id = s.user_id')->leftJoin('customers c', 'c.id = s.customer_id')
            ->field('s.*,u.name AS cashier_name,c.name AS customer_name,c.phone AS customer_phone')->where('s.id', $id)->find();
        if (!$sale) {
            abort(404, 'Transaksi tidak ditemukan.');
        }
        $items = Db::name('sale_items')->where('sale_id', $id)->select()->toArray();
        foreach ($items as &$item) {
            $returned = (int) (Db::name('sales_return_items')->alias('ri')->join('sales_returns r', 'r.id = ri.return_id')
                ->where('ri.sale_item_id', $item['id'])->where('r.sale_id', $id)->sum('ri.quantity') ?: 0);
            $item['returned_quantity'] = $returned;
            $item['returnable_quantity'] = (int) $item['quantity'] - $returned;
        }
        unset($item);
        $returns = Db::name('sales_returns')->alias('r')->join('users u', 'u.id = r.user_id')->field('r.*,u.name AS user_name')->where('r.sale_id', $id)->order('r.id', 'desc')->select()->toArray();

        return $this->render('sales/show', compact('sale', 'items', 'returns'));
    }

    public function return(int $id): Response
    {
        try {
            (new ReturnService())->create($id, $this->request->post(), (int) $this->request->user['id']);
            $this->flash('Retur berhasil diproses dan stok sudah dikembalikan.');
        } catch (ValidationException $exception) {
            $this->flash(implode(' ', $exception->errors()), 'error');
        }
        
        return redirect('/sales/' . $id);
    }
}
