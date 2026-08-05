<?php

namespace App\Controllers;

use App\Models\UserModel;

class AuthController extends BaseController
{
    public function loginForm()
    {
        if (session()->get('isLoggedIn')) {
            return redirect()->to('/dashboard/wip-aging');
        }

        return view('auth/login');
    }

    public function attemptLogin()
    {
        $email    = (string) $this->request->getPost('email');
        $password = (string) $this->request->getPost('password');

        $user = (new UserModel())->findActiveByEmail($email);

        if ($user === null || !password_verify($password, $user['password_hash'])) {
            return redirect()->to('/login')->withInput()->with('error', 'Email atau password salah.');
        }

        session()->set([
            'isLoggedIn' => true,
            'userId'     => $user['id'],
            'name'       => $user['name'],
            'email'      => $user['email'],
            'role'       => $user['role'],
        ]);
        session()->regenerate();

        return redirect()->to('/dashboard/wip-aging');
    }

    public function logout()
    {
        session()->destroy();

        return redirect()->to('/login')->with('success', 'Anda telah logout.');
    }
}
