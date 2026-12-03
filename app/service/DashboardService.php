<?php
declare(strict_types=1);

namespace app\service;

use think\facade\Db;

final class DashboardService
{
    public function data(): array
    {
        $today = date('Y-m-d');
        $start = $today . ' 00:00:00';
        $end = $today . ' 23:59:59';
        $sales = Db::name('sales')->whereBetween('created_at', [$start, $end])->fieldRaw('COALESCE(SUM(total),0) AS total, COUNT(*) AS transactions, COALESCE(SUM(discount),0) AS discounts')->find() ?: [];
        $returns = (int) (Db::name('sales_returns')->whereBetween('created_at', [$start, $end])->sum('total') ?: 0);
        $chartStart = date('Y-m-d', strtotime('-6 days')) . ' 00:00:00';
        $rows = Db::name('sales')->where('created_at', '>=', $chartStart)->fieldRaw('SUBSTR(created_at,1,10) AS day, SUM(total) AS total')->group('day')->select()->toArray();
        $byDay = [];
        foreach ($rows as $row) {
            $byDay[$row['day']] = (int) $row['total'];
        }
        $chart = [];
        for ($i = 6; $i >= 0; $i--) {
            $day = date('Y-m-d', strtotime("-$i days"));
            $chart[] = ['day' => $day, 'label' => date('D', strtotime($day)), 'total' => $byDay[$day] ?? 0];
        }
        $lowStock = Db::name('products')->alias('p')->leftJoin('categories c', 'c.id = p.category_id')
            ->where('p.active', 1)->whereRaw('p.stock <= p.min_stock')->field('p.id,p.name,p.sku,p.stock,p.min_stock,p.unit,c.name AS category_name')
            ->order('p.stock', 'asc')->limit(8)->select()->toArray();
        $recentSales = Db::name('sales')->alias('s')->leftJoin('customers c', 'c.id = s.customer_id')->join('users u', 'u.id = s.user_id')
            ->field('s.id,s.invoice_no,s.total,s.payment_method,s.status,s.created_at,c.name AS customer_name,u.name AS cashier_name')
            ->order('s.id', 'desc')->limit(7)->select()->toArray();
        $topProducts = Db::name('sale_items')->alias('si')->join('sales s', 's.id = si.sale_id')
            ->fieldRaw('si.product_name, SUM(si.quantity) AS units, SUM(si.line_total) AS revenue')
            ->group('si.product_id,si.product_name')->order('units', 'desc')->limit(5)->select()->toArray();
        return [
            'todaySales' => (int) ($sales['total'] ?? 0), 'todayReturns' => $returns,
            'todayNet' => (int) ($sales['total'] ?? 0) - $returns,
            'transactions' => (int) ($sales['transactions'] ?? 0), 'discounts' => (int) ($sales['discounts'] ?? 0),
            'activeProducts' => (int) Db::name('products')->where('active', 1)->count(),
            'lowStockCount' => (int) Db::name('products')->where('active', 1)->whereRaw('stock <= min_stock')->count(),
            'inventoryValue' => (int) (Db::name('products')->where('active', 1)->sum('cost_price * stock') ?: 0),
            'chart' => $chart, 'lowStock' => $lowStock, 'recentSales' => $recentSales, 'topProducts' => $topProducts,
        ];
    }
}
