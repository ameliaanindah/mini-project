<?php

namespace App\Controllers\Master;

use App\Controllers\BaseController;
use App\Models\UserModel;
use App\Models\RoleModel;

class Users extends BaseController
{
    private UserModel $m;

    public function __construct()
    {
        $this->m = new UserModel();
    }

    public function index()
    {
        // Ambil ID Role Admin (biasanya ID 1 atau cari berdasarkan nama 'Admin')
        $adminRole = (new RoleModel())->where('LOWER(name)', 'admin')->first();
        $adminRoleId = $adminRole ? $adminRole['id'] : 1;

        $rows = $this->m
            ->select('users.*, roles.name as role_name')
            ->join('roles', 'roles.id = users.role_id')
            ->orderBy('users.full_name')
            ->findAll();

        // Filter: Sembunyikan Admin dari daftar edit (jika yang login bukan Admin itu sendiri)
        $currentUserId = session()->get('user_id') ?? session()->get('id');
        $currentRole = session()->get('role_name'); // Pastikan saat login Anda menyimpan 'role_name' di session

        if ($currentRole !== 'Admin') {
            $rows = array_filter($rows, function($r) use ($adminRoleId) {
                return $r['role_id'] != $adminRoleId;
            });
        }

        // Ambil role untuk dropdown, tapi hilangkan role Admin agar tidak bisa dipilih sembarangan
        $roles = (new RoleModel())->where('LOWER(name) !=', 'admin')->orderBy('name')->findAll();

        return view('master/users', [
            'title' => 'Kelola Pengguna',
            'rows'  => array_values($rows), // Reset index array
            'roles' => $roles,
            'newId' => session()->getFlashdata('new_id'),
        ]);
    }

    public function store()
    {
        // Tambahkan validasi karakter anomali
        if (! $this->validate([
            'username'  => "required|is_unique[users.username]|regex_match[/^[^']+$/]",
            'full_name' => "required|regex_match[/^[^']+$/]",
            'role_id'   => 'required|is_natural_no_zero',
            'password'  => 'required|min_length[6]',
        ], [
            'username' => ['regex_match' => "Username tidak boleh mengandung petik tunggal (')"],
            'full_name' => ['regex_match' => "Nama tidak boleh mengandung petik tunggal (')"],
        ])) {
            return redirect()->back()->withInput()->with('error', implode(' ', $this->validator->getErrors()));
        }

        $this->m->save([
            'username'      => $this->request->getPost('username'),
            'full_name'     => $this->request->getPost('full_name'),
            'role_id'       => $this->request->getPost('role_id'),
            'password_hash' => password_hash($this->request->getPost('password'), PASSWORD_DEFAULT),
            'is_active'     => true,
        ]);
        
        $newId = $this->m->getInsertID();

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

        // Proteksi: Cek apakah user ini adalah Admin
        $adminRole = (new RoleModel())->where('LOWER(name)', 'admin')->first();
        if ($adminRole && $user['role_id'] == $adminRole['id']) {
            // Jika yang diedit adalah Admin, tolak perubahan role
            if ((int)$this->request->getPost('role_id') !== (int)$adminRole['id']) {
                return redirect()->back()->with('error', 'Role Admin tidak boleh diubah.');
            }
        }

        $rules = [
            'username'  => "required|is_unique[users.username,id,{$id}]|regex_match[/^[^']+$/]",
            'full_name' => "required|regex_match[/^[^']+$/]",
            'role_id'   => 'required|is_natural_no_zero',
        ];
        
        $password = $this->request->getPost('password');
        if (!empty($password)) {
            $rules['password'] = 'min_length[6]';
        }

        if (! $this->validate($rules)) {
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

        // Proteksi: Role Admin tidak bisa dihapus
        $adminRole = (new RoleModel())->where('LOWER(name)', 'admin')->first();
        if ($adminRole && $user['role_id'] == $adminRole['id']) {
            return redirect()->to('master/users')->with('error', 'Akun dengan Role Admin tidak dapat dihapus.');
        }

        // Cegah hapus diri sendiri
        $currentId = session()->get('user_id') ?? session()->get('id');
        if ($currentId !== null && (int) $currentId === (int) $id) {
            return redirect()->to('master/users')->with('error', 'Anda tidak bisa menghapus akun yang sedang dipakai.');
        }

        try {
            $this->m->delete($id);
        } catch (\Throwable $e) {
            return redirect()->to('master/users')->with('error', "User \"{$user['username']}\" tidak dapat dihapus karena terhubung dengan data lain.");
        }

        return redirect()->to('master/users')->with('success', "User \"{$user['username']}\" berhasil dihapus permanen.");
    }

    public function toggle($id)
    {
        $user = $this->m->find($id);
        
        // Proteksi: Admin tidak bisa dinonaktifkan
        $adminRole = (new RoleModel())->where('LOWER(name)', 'admin')->first();
        if ($adminRole && $user['role_id'] == $adminRole['id']) {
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