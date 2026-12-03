<?php
declare(strict_types=1);

namespace app\controller;

use app\BaseController;
use app\exception\ValidationException;
use app\service\UserService;
use think\facade\Db;
use think\Response;

final class User extends BaseController
{
    public function index(): Response
    {
        $users = Db::name('users')->field('id,name,email,role,active,last_login_at,created_at')->order('active', 'desc')->order('name')->select()->toArray();

        return $this->render('users/index', ['users' => $users, 'editUser' => null]);
    }

    public function edit(int $id): Response
    {
        $editUser = Db::name('users')->field('id,name,email,role,active')->where('id', $id)->find();
        if (!$editUser) {
            abort(404, 'Pengguna tidak ditemukan.');
        }
        $users = Db::name('users')->field('id,name,email,role,active,last_login_at,created_at')->order('active', 'desc')->order('name')->select()->toArray();

        return $this->render('users/index', ['users' => $users, 'editUser' => $editUser]);
    }

    public function save(?int $id = null): Response
    {
        try {
            (new UserService())->save($this->request->post(), (int) $this->request->user['id'], $id);
            $this->flash($id ? 'Pengguna berhasil diperbarui.' : 'Pengguna baru berhasil dibuat.');
        } catch (ValidationException $exception) {
            $this->flash(implode(' ', $exception->errors()), 'error');
        }
        
        return redirect('/users');
    }
}
