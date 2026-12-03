<?php
declare(strict_types=1);

namespace app\controller;

use app\BaseController;
use app\service\AuditService;
use think\facade\Db;
use think\Response;

final class Setting extends BaseController
{
    public function index(): Response
    {
        $settings = Db::name('settings')->column('setting_value', 'setting_key');
        $logs = Db::name('audit_logs')->alias('a')->leftJoin('users u', 'u.id = a.user_id')->field('a.*,u.name AS user_name')->order('a.id', 'desc')->limit(30)->select()->toArray();

        return $this->render('settings/index', compact('settings', 'logs'));
    }

    public function save(): Response
    {
        $values = [
            'store_name' => trim($this->scalarPost('store_name')),
            'store_address' => trim($this->scalarPost('store_address')),
            'receipt_footer' => trim($this->scalarPost('receipt_footer')),
        ];
        foreach ($values as $key => $value) {
            $limit = $key === 'store_name' ? 120 : 255;
            if ($value === '' || mb_strlen($value) > $limit) {
                $this->flash('Semua pengaturan wajib diisi dan tidak melebihi ' . $limit . ' karakter.', 'error');

                return redirect('/settings');
            }
        }
        $now = date('Y-m-d H:i:s');
        Db::transaction(static function () use ($values, $now): void {
            foreach ($values as $key => $value) {
                Db::name('settings')->where('setting_key', $key)->update(['setting_value' => $value, 'updated_at' => $now]);
            }
        });
        AuditService::record((int) $this->request->user['id'], 'update', 'settings');
        $this->flash('Pengaturan toko dan struk berhasil disimpan.');
        
        return redirect('/settings');
    }
}
