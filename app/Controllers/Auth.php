<?php

namespace App\Controllers;

use App\Models\UserModel;
use App\Libraries\ActivityLogger;

class Auth extends BaseController
{
    public function login()
    {
        if (session()->get('isLoggedIn')) {
            return redirect()->to('/dashboard');
        }
        return view('auth/login');
    }

    public function attempt()
    {
        $username = trim((string) $this->request->getPost('username'));
        $password = (string) $this->request->getPost('password');

        $user = model(UserModel::class)
            ->select('users.*, roles.name AS role_name')
            ->join('roles', 'roles.id = users.role_id')
            ->where('users.username', $username)
            ->first();

        // Pesan sengaja dibuat sama supaya tidak bocor mana yang salah
        if (! $user || ! in_array($user['is_active'], [true, 't', 'true', 1, '1'], true) || ! password_verify($password, $user['password_hash'])) {
            return redirect()->back()->withInput()->with('error', 'Username atau password salah');
        }

        // TAMBAHAN: akun kedaluwarsa tidak bisa login (dicek setelah password benar)
        if (model(UserModel::class)->isExpired($user)) {
            return redirect()->back()->withInput()->with('error', 'Akun Anda sudah kedaluwarsa. Hubungi Admin untuk mengaktifkannya kembali.');
        }

        session()->regenerate();
        session()->set([
            'isLoggedIn' => true,
            'user_id'    => $user['id'],
            'full_name'  => $user['full_name'],
            'role'       => $user['role_name'],
        ]);

        model(UserModel::class)->update($user['id'], ['last_login_at' => date('c')]);

        return redirect()->to('/dashboard');
    }

public function verifyManager()
{
    if (!$this->request->isAJAX()) {
        return $this->response->setStatusCode(403)->setJSON(['status' => 'error', 'message' => 'Invalid request']);
    }

    $username = $this->request->getPost('username');
    $password = $this->request->getPost('password');

    $userModel = new \App\Models\UserModel();
    $roleModel = new \App\Models\RoleModel();

    $user = $userModel->where('username', $username)->first();

    if (!$user) {
        ActivityLogger::log('OTORISASI_GAGAL', 'auth', null, null, ['username_manajer' => $username, 'pesan' => 'Username tidak ditemukan']);
        return $this->response->setJSON(['status' => 'error', 'message' => 'Username tidak ditemukan.']);
    }

    if (!password_verify($password, $user['password_hash'])) {
        ActivityLogger::log('OTORISASI_GAGAL', 'auth', $user['id'], null, ['username_manajer' => $username, 'pesan' => 'Password salah']);
        return $this->response->setJSON(['status' => 'error', 'message' => 'Password salah.']);
    }

    if (! in_array($user['is_active'], [true, 't', 'true', 1, '1'], true)) {
        ActivityLogger::log('OTORISASI_GAGAL', 'auth', $user['id'], null, ['username_manajer' => $username, 'pesan' => 'Akun nonaktif']);
        return $this->response->setJSON(['status' => 'error', 'message' => 'Akun ini nonaktif.']);
    }

    // TAMBAHAN: akun kedaluwarsa tidak bisa memberi otorisasi
    if ($userModel->isExpired($user)) {
        ActivityLogger::log('OTORISASI_GAGAL', 'auth', $user['id'], null, ['username_manajer' => $username, 'pesan' => 'Akun kedaluwarsa']);
        return $this->response->setJSON(['status' => 'error', 'message' => 'Akun ini sudah kedaluwarsa.']);
    }

    $role = $roleModel->find($user['role_id']);
    if (!$role || !in_array(strtolower($role['name']), ['manajer', 'admin'])) {
        ActivityLogger::log('OTORISASI_GAGAL', 'auth', $user['id'], null, ['username_manajer' => $username, 'pesan' => 'Bukan Manajer/Admin']);
        return $this->response->setJSON(['status' => 'error', 'message' => 'Akses ditolak. Akun ini bukan Manajer/Admin.']);
    }

    // Berhasil! Simpan token sementara di session (berlaku 15 menit)
    session()->set('manager_auth_token', $user['id']);
    session()->set('manager_auth_time', time());
    ActivityLogger::log('OTORISASI', 'auth', $user['id'], null, ['username_manajer' => $username, 'pesan' => 'Otorisasi harga berhasil']);

    return $this->response->setJSON(['status' => 'success', 'message' => 'Otorisasi berhasil.']);
}

    public function logout()
    {
        session()->destroy();
        return redirect()->to('/login');
    }
}