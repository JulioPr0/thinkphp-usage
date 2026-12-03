<?php
declare(strict_types=1);

namespace app\controller;

use app\BaseController;
use app\support\Csv;
use think\facade\Db;
use think\Response;

final class Report extends BaseController
{
    public function index(): Response
    {
        [$startDate, $endDate] = $this->range();
        $start = $startDate . ' 00:00:00';
        $end = $endDate . ' 23:59:59';
        $summary = Db::name('sales')->whereBetween('created_at', [$start, $end])
            ->fieldRaw('COALESCE(SUM(total),0) AS revenue, COUNT(*) AS transactions, COALESCE(SUM(subtotal),0) AS subtotal, COALESCE(SUM(discount),0) AS discounts, COALESCE(AVG(total),0) AS average_sale')->find() ?: [];
        $returnTotal = (int) (Db::name('sales_returns')->whereBetween('created_at', [$start, $end])->sum('total') ?: 0);
        $daily = Db::name('sales')->whereBetween('created_at', [$start, $end])
            ->fieldRaw('SUBSTR(created_at,1,10) AS day, COUNT(*) AS transactions, SUM(total) AS revenue')->group('day')->order('day', 'desc')->select()->toArray();
        $payments = Db::name('sales')->whereBetween('created_at', [$start, $end])
            ->fieldRaw('payment_method, COUNT(*) AS transactions, SUM(total) AS revenue')->group('payment_method')->order('revenue', 'desc')->select()->toArray();
        $topProducts = Db::name('sale_items')->alias('si')->join('sales s', 's.id = si.sale_id')->whereBetween('s.created_at', [$start, $end])
            ->fieldRaw('si.product_name, si.sku, SUM(si.quantity) AS units, SUM(si.line_total) AS revenue, SUM(si.line_total - (si.cost_price * si.quantity)) AS gross_profit')
            ->group('si.product_id,si.product_name,si.sku')->order('revenue', 'desc')->limit(20)->select()->toArray();
        return $this->render('reports/index', [
            'startDate' => $startDate, 'endDate' => $endDate, 'summary' => $summary, 'returnTotal' => $returnTotal,
            'netRevenue' => (int) ($summary['revenue'] ?? 0) - $returnTotal, 'daily' => $daily, 'payments' => $payments, 'topProducts' => $topProducts,
        ]);
    }

    public function export(): Response
    {
        [$startDate, $endDate] = $this->range();
        $sales = Db::name('sales')->alias('s')->join('users u', 'u.id = s.user_id')->leftJoin('customers c', 'c.id = s.customer_id')
            ->whereBetween('s.created_at', [$startDate . ' 00:00:00', $endDate . ' 23:59:59'])
            ->field('s.invoice_no,s.created_at,c.name AS customer,u.name AS cashier,s.subtotal,s.discount,s.total,s.payment_method,s.paid_amount,s.change_amount,s.status')
            ->order('s.id')->limit(50000)->select()->toArray();

        return Csv::download('penjualan-' . $startDate . '-' . $endDate . '.csv', ['Invoice', 'Tanggal', 'Pelanggan', 'Kasir', 'Subtotal', 'Diskon', 'Total', 'Pembayaran', 'Dibayar', 'Kembalian', 'Status'], $sales);
    }

    private function range(): array
    {
        $start = $this->scalarQuery('start', date('Y-m-01'));
        $end = $this->scalarQuery('end', date('Y-m-d'));
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $start) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $end) || !strtotime($start) || !strtotime($end)) {
            return [date('Y-m-01'), date('Y-m-d')];
        }
        if ($start > $end || strtotime($end) - strtotime($start) > 367 * 86400) {
            return [date('Y-m-01'), date('Y-m-d')];
        }
        
        return [$start, $end];
    }
}
