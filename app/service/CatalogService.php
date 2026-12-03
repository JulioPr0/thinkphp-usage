<?php
declare(strict_types=1);

namespace app\service;

use app\exception\ValidationException;
use think\facade\Db;

final class CatalogService
{
    public static function config(string $type): array
    {
        $configs = [
            'categories' => ['table' => 'categories', 'title' => 'Kategori', 'singular' => 'kategori', 'fields' => ['name' => 'Nama kategori']],
            'suppliers' => ['table' => 'suppliers', 'title' => 'Supplier', 'singular' => 'supplier', 'fields' => ['name' => 'Nama supplier', 'contact' => 'Kontak person', 'phone' => 'Telepon', 'email' => 'Email', 'address' => 'Alamat']],
            'customers' => ['table' => 'customers', 'title' => 'Pelanggan', 'singular' => 'pelanggan', 'fields' => ['name' => 'Nama pelanggan', 'phone' => 'Telepon', 'email' => 'Email', 'address' => 'Alamat']],
        ];
        if (!isset($configs[$type])) {
            abort(404, 'Jenis katalog tidak ditemukan.');
        }
        return $configs[$type];
    }

    public function save(string $type, array $input, int $userId, ?int $id = null): int
    {
        $config = self::config($type);
        $table = $config['table'];
        $data = [];
        foreach ($config['fields'] as $field => $label) {
            $value = trim((string) ($input[$field] ?? ''));
            $limit = in_array($field, ['name'], true) ? 120 : ($field === 'address' ? 255 : ($field === 'email' ? 190 : 100));
            if ($field === 'name' && (mb_strlen($value) < 2 || mb_strlen($value) > $limit)) {
                throw new ValidationException([$field => $label . ' wajib 2–' . $limit . ' karakter.']);
            }
            if (mb_strlen($value) > $limit) {
                throw new ValidationException([$field => $label . ' maksimal ' . $limit . ' karakter.']);
            }
            if ($field === 'email' && $value !== '' && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
                throw new ValidationException([$field => 'Format email tidak valid.']);
            }
            $data[$field] = $value === '' && $field !== 'name' ? null : $value;
        }
        if ($type === 'categories') {
            $duplicate = Db::name($table)->where('name', $data['name'])->when($id, static fn ($query) => $query->where('id', '<>', $id))->find();
            if ($duplicate) {
                throw new ValidationException(['name' => 'Nama kategori sudah digunakan.']);
            }
        }
        $now = date('Y-m-d H:i:s');
        $data['active'] = isset($input['active']) ? 1 : 0;
        if ($id) {
            if (!Db::name($table)->where('id', $id)->find()) {
                throw new ValidationException(['item' => $config['singular'] . ' tidak ditemukan.']);
            }
            Db::name($table)->where('id', $id)->update($data + ['updated_at' => $now]);
            AuditService::record($userId, 'update', $type, $id);
            
            return $id;
        }
        $id = (int) Db::name($table)->insertGetId($data + ['created_at' => $now, 'updated_at' => $now]);
        AuditService::record($userId, 'create', $type, $id);

        return $id;
    }

    public function toggle(string $type, int $id, int $userId): void
    {
        $config = self::config($type);
        $item = Db::name($config['table'])->where('id', $id)->find();
        if (!$item) {
            throw new ValidationException(['item' => 'Data tidak ditemukan.']);
        }
        Db::name($config['table'])->where('id', $id)->update(['active' => (int) $item['active'] ? 0 : 1, 'updated_at' => date('Y-m-d H:i:s')]);
        AuditService::record($userId, 'toggle', $type, $id, ['active' => (int) $item['active'] ? 0 : 1]);
    }
}
