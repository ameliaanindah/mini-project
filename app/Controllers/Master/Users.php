<?php

namespace App\Controllers\Master;

use App\Controllers\BaseController;
use App\Models\UserModel;
use App\Models\RoleModel;
use App\Libraries\ActivityLogger;

class Users extends BaseController
{
    private UserModel $m;

    public function __construct()
    {
        $this->m = new UserModel();
    }

    public function index()
    {
        // Ambil ID Role Admin
        $adminRole = (new RoleModel())->where('LOWER(name)', 'admin')->first();
        $adminRoleId = $adminRole ? $adminRole['id'] : 1;

        // Ambil semua user kecuali User ID 1 (Superadmin)
        $rows = $this->m
            ->select('users.*, roles.name as role_name')
            ->join('roles', 'roles.id = users.role_id')
            ->where('users.id !=', 1) // Sembunyikan Superadmin (ID 1)
            ->orderBy('users.full_name')
            ->findAll();

        // Cek role user yang sedang login
        $currentRole = session()->get('role_name') ?? session()->get('role');
        
        if ($currentRole === 'Admin') {
            // Jika Admin, tampilkan semua role (termasuk Admin)
            $roles = (new RoleModel())->orderBy('name')->findAll();
        } else {
            // Jika bukan Admin, sembunyikan role Admin
            $roles = (new RoleModel())
                ->where('LOWER(name) !=', 'admin')
                ->orderBy('name')
                ->findAll();
        }

        return view('master/users', [
            'title'       => 'Kelola Pengguna',
            'rows'        => $rows,
            'roles'       => $roles,
            'adminRoleId' => $adminRoleId,
            'newId'       => session()->getFlashdata('new_id'),
        ]);
    }

    public function store()
    {
        // Validasi dengan minimal password 8 karakter
        if (! $this->validate([
            'username'  => "required|is_unique[users.username]|regex_match[/^[^']+$/]",
            'full_name' => "required|regex_match[/^[^']+$/]",
            'role_id'   => 'required|is_natural_no_zero',
            'password'  => 'required|min_length[8]',
        ], [
            'username' => ['regex_match' => "Username tidak boleh mengandung petik tunggal (')"],
            'full_name' => ['regex_match' => "Nama tidak boleh mengandung petik tunggal (')"],
            'password' => ['min_length' => 'Password minimal 8 karakter.'],
        ])) {
            return redirect()->back()->withInput()->with('error', implode(' ', $this->validator->getErrors()));
        }

        $data = [
            'username'      => $this->request->getPost('username'),
            'full_name'     => $this->request->getPost('full_name'),
            'role_id'       => $this->request->getPost('role_id'),
            'password_hash' => password_hash($this->request->getPost('password'), PASSWORD_DEFAULT),
            'is_active'     => true,
        ];

        $this->m->save($data);
        $newId = $this->m->getInsertID();

        $logData = $data; unset($logData['password_hash']);
        ActivityLogger::log('CREATE', 'users', $newId, null, $logData);

        return redirect()->to('master/users')
            ->with('success', 'User berhasil ditambahkan.')
            ->with('new_id', $newId);
    }

    public function update($id)
    {
        $user = $this->m->find($id);
        if (! $user) {
            return redirect()->back()->with('error', 'User tidak ditemukan.');
        }

        // Proteksi: Cegah edit Superadmin (ID 1)
        if ((int)$id === 1) {
            return redirect()->back()->with('error', 'Akun Superadmin tidak dapat diubah.');
        }

        // Proteksi: Cegah Admin mengedit akun Admin lain / dirinya sendiri
        $adminRole = (new RoleModel())->where('LOWER(name)', 'admin')->first();
        if ($adminRole && (int)$user['role_id'] === (int)$adminRole['id']) {
            return redirect()->back()->with('error', 'Akun dengan Role Admin tidak dapat diubah.');
        }

        $rules = [
            'username'  => "required|is_unique[users.username,id,{$id}]|regex_match[/^[^']+$/]",
            'full_name' => "required|regex_match[/^[^']+$/]",
            'role_id'   => 'required|is_natural_no_zero',
        ];
        
        $password = $this->request->getPost('password');
        if (!empty($password)) {
            $rules['password'] = 'min_length[8]';
        }

        if (! $this->validate($rules, [
            'password' => ['min_length' => 'Password minimal 8 karakter.'],
        ])) {
            return redirect()->back()->withInput()->with('error', implode(' ', $this->validator->getErrors()));
        }

        $data = [
            'username'  => $this->request->getPost('username'),
            'full_name' => $this->request->getPost('full_name'),
            'role_id'   => $this->request->getPost('role_id'),
        ];

        if (!empty($password)) {
            $data['password_hash'] = password_hash($password, PASSWORD_DEFAULT);
        }

        $this->m->update($id, $data);

        $oldLog = $user; unset($oldLog['password_hash']);
        $newLog = $data; unset($newLog['password_hash']);
        ActivityLogger::log('UPDATE', 'users', $id, $oldLog, $newLog);

        return redirect()->to('master/users')
            ->with('success', 'User berhasil diperbarui.')
            ->with('new_id', $id);
    }

    public function delete($id)
    {
        $user = $this->m->find($id);
        if (! $user) {
            return redirect()->to('master/users')->with('error', 'User tidak ditemukan.');
        }

        // Proteksi: Cegah hapus Superadmin (ID 1)
        if ((int)$id === 1) {
            return redirect()->to('master/users')->with('error', 'Akun Superadmin tidak dapat dihapus.');
        }

        // Proteksi: Cegah hapus akun Admin
        $adminRole = (new RoleModel())->where('LOWER(name)', 'admin')->first();
        if ($adminRole && (int)$user['role_id'] === (int)$adminRole['id']) {
            return redirect()->to('master/users')->with('error', 'Akun dengan Role Admin tidak dapat dihapus.');
        }

        // Proteksi: Cegah hapus diri sendiri
        $currentId = session()->get('user_id') ?? session()->get('id');
        if ($currentId !== null && (int) $currentId === (int) $id) {
            return redirect()->to('master/users')->with('error', 'Anda tidak bisa menghapus akun yang sedang dipakai.');
        }

        // Proteksi: Minimal 1 User per Role
        $roleId = (int)$user['role_id'];
        $countInRole = $this->m->where('role_id', $roleId)->countAllResults();
        
        if ($countInRole <= 1) {
            $roleName = (new RoleModel())->find($roleId)['name'] ?? 'ini';
            return redirect()->to('master/users')
                ->with('error', "User ini adalah satu-satunya di Role \"{$roleName}\". Minimal harus ada 1 user di setiap role.");
        }

        try {
            $this->m->delete($id);
            
            $logUser = $user; unset($logUser['password_hash']);
            ActivityLogger::log('DELETE', 'users', $id, $logUser, null);
        } catch (\Throwable $e) {
            return redirect()->to('master/users')->with('error', "User \"{$user['username']}\" tidak dapat dihapus karena terhubung dengan data lain.");
        }

        return redirect()->to('master/users')->with('success', "User \"{$user['username']}\" berhasil dihapus permanen.");
    }

    public function toggle($id)
    {
        $user = $this->m->find($id);
        
        // Proteksi: Cegah toggle Superadmin & Admin
        if ((int)$id === 1) {
            return redirect()->to('master/users')->with('error', 'Status Akun Superadmin tidak dapat diubah.');
        }

        $adminRole = (new RoleModel())->where('LOWER(name)', 'admin')->first();
        if ($adminRole && (int)$user['role_id'] === (int)$adminRole['id']) {
            return redirect()->to('master/users')->with('error', 'Status Akun Admin tidak dapat diubah.');
        }

        \Config\Database::connect()->query(
            'UPDATE users SET is_active = NOT is_active WHERE id = ?',
            [$id]
        );

        return redirect()->to('master/users')
            ->with('success', 'Status user diubah.')
            ->with('new_id', $id);
    }
}