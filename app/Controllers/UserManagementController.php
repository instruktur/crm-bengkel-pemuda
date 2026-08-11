<?php

namespace App\Controllers;

use App\Models\UserModel;
use App\Models\UserMenuPermissionModel;
use App\Libraries\MenuRegistry;

class UserManagementController extends BaseController
{
    public function index()
    {
        $users = (new UserModel())->orderBy('name', 'ASC')->findAll();

        return view('users/index', ['users' => $users]);
    }

    public function createForm()
    {
        // New users default to full access (product decision -- nobody is locked out by default,
        // admin restricts from here rather than starting from zero).
        return view('users/form', ['user' => null, 'allowedKeys' => MenuRegistry::allKeys()]);
    }

    public function store()
    {
        $model = new UserModel();

        $data = [
            'name'  => $this->request->getPost('name'),
            'email' => $this->request->getPost('email'),
            'role'  => $this->request->getPost('role'),
            'active' => 1,
        ];

        $password = (string) $this->request->getPost('password');
        if (strlen($password) < 8) {
            return redirect()->back()->withInput()->with('error', 'Password minimal 8 karakter.');
        }
        $data['password_hash'] = password_hash($password, PASSWORD_DEFAULT);

        if (!$model->save($data)) {
            return redirect()->back()->withInput()->with('errors', $model->errors());
        }

        $this->syncMenuPermissions($model->getInsertID());

        return redirect()->to('/users')->with('success', 'User berhasil dibuat.');
    }

    public function editForm(int $id)
    {
        $user = (new UserModel())->find($id);
        if ($user === null) {
            return redirect()->to('/users')->with('error', 'User tidak ditemukan.');
        }

        $allowedKeys = (new UserMenuPermissionModel())->allowedKeysFor($id);

        return view('users/form', ['user' => $user, 'allowedKeys' => $allowedKeys]);
    }

    public function update(int $id)
    {
        $model = new UserModel();
        $user  = $model->find($id);
        if ($user === null) {
            return redirect()->to('/users')->with('error', 'User tidak ditemukan.');
        }

        $role = $this->request->getPost('role');
        if ($id === (int) session()->get('userId') && $role !== 'admin') {
            return redirect()->back()->withInput()->with('error', 'Tidak bisa mengubah role akun sendiri dari admin.');
        }

        $name  = (string) $this->request->getPost('name');
        $email = (string) $this->request->getPost('email');

        if (strlen($name) < 2) {
            return redirect()->back()->withInput()->with('error', 'Nama minimal 2 karakter.');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return redirect()->back()->withInput()->with('error', 'Email tidak valid.');
        }
        // Checked manually rather than via the model's is_unique[...,{id}] rule -- that placeholder
        // wasn't resolving correctly on update() and flagged a user's own unchanged email as a duplicate.
        if ($model->where('email', $email)->where('id !=', $id)->first() !== null) {
            return redirect()->back()->withInput()->with('error', 'Email sudah dipakai user lain.');
        }

        $data = ['name' => $name, 'email' => $email, 'role' => $role];

        $password = (string) $this->request->getPost('password');
        if ($password !== '') {
            if (strlen($password) < 8) {
                return redirect()->back()->withInput()->with('error', 'Password minimal 8 karakter.');
            }
            $data['password_hash'] = password_hash($password, PASSWORD_DEFAULT);
        }

        if (!$model->skipValidation(true)->update($id, $data)) {
            return redirect()->back()->withInput()->with('errors', $model->errors());
        }

        $this->syncMenuPermissions($id);

        return redirect()->to('/users')->with('success', 'User berhasil diperbarui.');
    }

    /**
     * Report menu checkboxes only matter for viewer accounts (admin always sees every menu,
     * see partials/sidebar.php), but we save whatever was submitted regardless of role so the
     * permission set is already correct if this user is ever demoted from admin to viewer later.
     */
    private function syncMenuPermissions(int $userId): void
    {
        $submitted = (array) $this->request->getPost('menu_keys');
        $valid     = array_intersect($submitted, MenuRegistry::allKeys());

        (new UserMenuPermissionModel())->syncFor($userId, $valid);
    }

    public function toggleActive(int $id)
    {
        $model = new UserModel();
        $user  = $model->find($id);
        if ($user === null) {
            return redirect()->to('/users')->with('error', 'User tidak ditemukan.');
        }

        if ($id === (int) session()->get('userId')) {
            return redirect()->to('/users')->with('error', 'Tidak bisa menonaktifkan akun sendiri.');
        }

        $model->update($id, ['active' => $user['active'] ? 0 : 1]);

        return redirect()->to('/users')->with('success', 'Status user diperbarui.');
    }
}
