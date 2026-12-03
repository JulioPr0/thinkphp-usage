<?php
declare(strict_types=1);

namespace app\controller;

use app\BaseController;
use app\exception\ValidationException;
use app\service\ProductService;
use app\support\Csv;
use think\facade\Db;
use think\Response;

final class Product extends BaseController
{
    public function index(): Response
    {
        $q = mb_substr(trim($this->scalarQuery('q')), 0, 100);
        $category = (int) $this->scalarQuery('category', '0');
        $status = $this->scalarQuery('status', 'all');
        $page = max(1, (int) $this->scalarQuery('page', '1'));
        $perPage = 20;
        $query = Db::name('products')->alias('p')->leftJoin('categories c', 'c.id = p.category_id')->leftJoin('suppliers s', 's.id = p.supplier_id')
            ->when($q !== '', static fn ($builder) => $builder->where(static function ($search) use ($q): void {
                $search->whereLike('p.name', '%' . $q . '%')->whereOr('p.sku', 'like', '%' . $q . '%')->whereOr('p.barcode', 'like', '%' . $q . '%');
            }))
            ->when($category > 0, static fn ($builder) => $builder->where('p.category_id', $category))
            ->when($status === 'active', static fn ($builder) => $builder->where('p.active', 1))
            ->when($status === 'inactive', static fn ($builder) => $builder->where('p.active', 0))
            ->when($status === 'low', static fn ($builder) => $builder->where('p.active', 1)->whereRaw('p.stock <= p.min_stock'));
        $total = (int) (clone $query)->count();
        $pages = max(1, (int) ceil($total / $perPage));
        $page = min($page, $pages);
        $products = $query->field('p.*,c.name AS category_name,s.name AS supplier_name')->order('p.id', 'desc')->page($page, $perPage)->select()->toArray();

        return $this->render('products/index', compact('products', 'q', 'category', 'status', 'page', 'pages', 'total') + ['categories' => $this->categories()]);
    }

    public function create(): Response
    {
        return $this->render('products/form', ['product' => ['active' => 1, 'unit' => 'pcs', 'min_stock' => 5, 'initial_stock' => 0]] + $this->lookups());
    }

    public function edit(int $id): Response
    {
        $product = Db::name('products')->where('id', $id)->find();
        if (!$product) {
            abort(404, 'Produk tidak ditemukan.');
        }

        return $this->render('products/form', ['product' => $product] + $this->lookups());
    }

    public function save(?int $id = null): Response
    {
        try {
            $productId = (new ProductService())->save($this->request->post(), (int) $this->request->user['id'], $id);
            $this->flash($id ? 'Produk berhasil diperbarui.' : 'Produk dan stok awal berhasil ditambahkan.');
            return redirect('/products/' . $productId . '/edit');
        } catch (ValidationException $exception) {
            $old = $this->request->post();
            $old['id'] = $id;

            return $this->render('products/form', ['product' => $old, 'errors' => $exception->errors()] + $this->lookups(), 422);
        }
    }

    public function toggle(int $id): Response
    {
        try {
            (new ProductService())->toggle($id, (int) $this->request->user['id']);
            $this->flash('Status produk berhasil diubah.');
        } catch (ValidationException $exception) {
            $this->flash(implode(' ', $exception->errors()), 'error');
        }

        return redirect('/products');
    }

    public function export(): Response
    {
        $products = Db::name('products')->alias('p')->leftJoin('categories c', 'c.id = p.category_id')->leftJoin('suppliers s', 's.id = p.supplier_id')
            ->field('p.sku,p.barcode,p.name,c.name AS category,s.name AS supplier,p.unit,p.cost_price,p.sell_price,p.stock,p.min_stock,p.active,p.updated_at')
            ->order('p.name')->limit(10000)->select()->toArray();
            
        return Csv::download('produk-' . date('Ymd-His') . '.csv', ['SKU', 'Barcode', 'Nama', 'Kategori', 'Supplier', 'Satuan', 'Harga beli', 'Harga jual', 'Stok', 'Stok minimum', 'Aktif', 'Diperbarui'], $products);
    }

    private function lookups(): array
    {
        return ['categories' => $this->categories(), 'suppliers' => Db::name('suppliers')->where('active', 1)->order('name')->select()->toArray()];
    }

    private function categories(): array
    {
        return Db::name('categories')->where('active', 1)->order('name')->select()->toArray();
    }
}
