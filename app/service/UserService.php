<?php
declare(strict_types=1);

namespace app\service;

use app\exception\ValidationException;
use think\facade\Db;

final class UserService
{
    public function save(array $input, int $actorId, ?int $id = null): int
    {
        $name = trim((string) ($input['name'] ?? ''));
        $email = strtolower(trim((string) ($input['email'] ?? '')));
        $role = (string) ($input['role'] ?? 'cashier');
        $active = isset($input['active']) ? 1 : 0;
        $password = (string) ($input['password'] ?? '');
        $confirmation = (string) ($input['password_confirmation'] ?? '');
        if (mb_strlen($name) < 2 || mb_strlen($name) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190 || !in_array($role, ['admin', 'cashier'], true)) {
            throw new ValidationException(['user' => 'Nama, email, atau peran tidak valid.']);
        }
        $duplicate = Db::name('users')->where('email', $email)->when($id, static fn ($query) => $query->where('id', '<>', $id))->find();
        if ($duplicate) {
            throw new ValidationException(['email' => 'Email sudah digunakan akun lain.']);
        }
        $existing = $id ? Db::name('users')->where('id', $id)->find() : null;
        if ($id && !$existing) {
            throw new ValidationException(['user' => 'Pengguna tidak ditemukan.']);
        }
        if (!$id || $password !== '') {
            AuthService::validatePassword($password, $confirmation);
        }
        if ($existing && $id === $actorId && (!$active || $role !== 'admin')) {
            throw new ValidationException(['user' => 'Anda tidak dapat menonaktifkan atau menurunkan peran akun sendiri.']);
        }
        if ($existing && (int) $existing['active'] && $existing['role'] === 'admin' && (!$active || $role !== 'admin')) {
            $admins = (int) Db::name('users')->where('role', 'admin')->where('active', 1)->where('id', '<>', $id)->count();
            if ($admins < 1) {
                throw new ValidationException(['user' => 'Sistem harus memiliki sedikitnya satu admin aktif.']);
            }
        }
        $now = date('Y-m-d H:i:s');
        $data = ['name' => $name, 'email' => $email, 'role' => $role, 'active' => $active, 'updated_at' => $now];
        if ($password !== '') {
            $data['password'] = password_hash($password, PASSWORD_DEFAULT);
        }
        if ($existing) {
            if ($password !== '' || (int) $existing['active'] !== $active || $existing['role'] !== $role) {
                $data['session_version'] = Db::raw('session_version + 1');
            }
            Db::name('users')->where('id', $id)->update($data);
            AuditService::record($actorId, 'update', 'user', $id, ['role' => $role, 'active' => $active]);
            
            return $id;
        }
        $id = (int) Db::name('users')->insertGetId($data + ['session_version' => 1, 'created_at' => $now]);
        AuditService::record($actorId, 'create', 'user', $id, ['role' => $role]);

        return $id;
    }
}
