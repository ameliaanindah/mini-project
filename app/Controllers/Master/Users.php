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
        $rows = $this->m
            ->select('users.*, roles.name as role_name')
            ->join('roles', 'roles.id = users.role_id')
            ->orderBy('users.full_name')
            ->findAll();

        $roles = (new RoleModel())->orderBy('name')->findAll();

        return view('master/users', [
            'title' => 'Kelola Pengguna',
            'rows'  => $rows,
            'roles' => $roles,
            'newId' => session()->getFlashdata('new_id'), // Ambil flashdata
        ]);
    }

    public function store()
    {
        if (! $this->validate([
            'username'  => 'required|is_unique[users.username]',
            'full_name' => 'required',
            'role_id'   => 'required|is_natural_no_zero',
            'password'  => 'required|min_length[6]',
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

        $rules = [
            'username'  => "required|is_unique[users.username,id,{$id}]",
            'full_name' => 'required',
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
    if (! $user) return redirect()->to('master/users')->with('error', 'User tidak ditemukan.');

    // Cegah hapus diri sendiri
    $currentId = session()->get('user_id') ?? session()->get('id');
    if ($currentId !== null && (int) $currentId === (int) $id) {
        return redirect()->to('master/users')->with('error', 'Anda tidak bisa menghapus akun yang sedang dipakai.');
    }

    // Cek relasi ke transaksi
    $db = \Config\Database::connect();
    if ($db->tableExists('sales') && $db->fieldExists('user_id', 'sales')) {
        if ($db->table('sales')->where('user_id', $id)->countAllResults() > 0) {
            return redirect()->to('master/users')->with('error', "User \"{$user['username']}\" tidak dapat dihapus karena sudah dipakai di transaksi.");
        }
    }

    try {
        $this->m->delete($id); // Hard delete
    } catch (\Throwable $e) {
        return redirect()->to('master/users')->with('error', "User \"{$user['username']}\" tidak dapat dihapus karena terhubung dengan data lain.");
    }

    return redirect()->to('master/users')->with('success', "User \"{$user['username']}\" berhasil dihapus permanen.");
}

    public function toggle($id)
    {
        \Config\Database::connect()->query(
            'UPDATE users SET is_active = NOT is_active WHERE id = ?',
            [$id]
        );

        return redirect()->to('master/users')
            ->with('success', 'Status user diubah.')
            ->with('new_id', $id);
    }
}