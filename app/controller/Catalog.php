<?php
declare(strict_types=1);

namespace app\controller;

use app\BaseController;
use app\exception\ValidationException;
use app\service\CatalogService;
use think\Response;

final class Catalog extends BaseController
{
    public function index(string $type = 'customers'): Response
    {
        $config = CatalogService::config($type);
        $q = mb_substr(trim($this->scalarQuery('q')), 0, 100);
        $items = \think\facade\Db::name($config['table'])->when($q !== '', static fn ($query) => $query->whereLike('name', '%' . $q . '%'))
            ->order('active', 'desc')->order('name')->limit(500)->select()->toArray();

        return $this->render('catalog/index', ['type' => $type, 'config' => $config, 'items' => $items, 'q' => $q]);
    }

    public function save(string $type = 'customers', ?int $id = null): Response
    {
        try {
            $itemId = (new CatalogService())->save($type, $this->request->post(), (int) $this->request->user['id'], $id);
            $this->flash(ucfirst(CatalogService::config($type)['singular']) . ' berhasil disimpan.');
            return redirect('/catalog/' . $type . ($id ? '#item-' . $itemId : ''));
        } catch (ValidationException $exception) {
            $this->flash(implode(' ', $exception->errors()), 'error');

            return redirect('/catalog/' . $type);
        }
    }

    public function toggle(string $type, int $id): Response
    {
        try {
            (new CatalogService())->toggle($type, $id, (int) $this->request->user['id']);
            $this->flash('Status data berhasil diubah.');
        } catch (ValidationException $exception) {
            $this->flash(implode(' ', $exception->errors()), 'error');
        }
        
        return redirect('/catalog/' . $type);
    }
}
