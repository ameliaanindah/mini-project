<?php

namespace App\Controllers\Master;

use App\Controllers\BaseController;
use App\Models\RoleModel;
use App\Models\UserModel;

class Roles extends BaseController
{
    private RoleModel $m;

    public function __construct()
    {
        $this->m = new RoleModel();
    }

    public function index()
    {
        $rows = $this->m->orderBy('name')->findAll();
        return view('master/roles', [
            'title' => 'Roles',
            'rows'  => $rows,
            'newId' => session()->getFlashdata('new_id'),
        ]);
    }

    public function store()
    {
        $name = trim((string) $this->request->getPost('name'));
        if ($name === '') {
            return redirect()->back()->with('error', 'Nama role wajib diisi.');
        }
        if ($this->m->where('LOWER(name)', strtolower($name))->first()) {
            return redirect()->back()->with('error', "Role {$name} sudah ada.");
        }
        $id = $this->m->insert(['name' => $name]);
        return redirect()->to('master/roles')->with('success', 'Role ditambahkan.')->with('new_id', $id);
    }

    public function update($id)
    {
        $name = trim((string) $this->request->getPost('name'));
        if ($name === '') {
            return redirect()->back()->with('error', 'Nama role wajib diisi.');
        }
        $dup = $this->m->where('LOWER(name)', strtolower($name))->where('id !=', $id)->first();
        if ($dup) {
            return redirect()->back()->with('error', "Role {$name} sudah ada.");
        }
        $this->m->update($id, ['name' => $name]);
        return redirect()->to('master/roles')->with('success', 'Role diperbarui.')->with('new_id', $id);
    }

public function delete($id)
{
    $row = $this->m->find($id);
    if (! $row) return redirect()->to('master/roles')->with('error', 'Data tidak ditemukan');

    // Cek apakah role dipakai user
    $used = (new \App\Models\UserModel())->where('role_id', $id)->countAllResults();
    if ($used > 0) {
        return redirect()->to('master/roles')->with('error', "Role \"{$row['name']}\" masih dipakai {$used} user, tidak bisa dihapus.");
    }

    try {
        $this->m->delete($id); // Hard delete
    } catch (\Throwable $e) {
        return redirect()->to('master/roles')->with('error', 'Role tidak dapat dihapus karena terhubung dengan data lain.');
    }

    return redirect()->to('master/roles')->with('success', "Role \"{$row['name']}\" berhasil dihapus permanen");
}
}