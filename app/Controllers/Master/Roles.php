<?php

namespace App\Controllers\Master;

use App\Controllers\BaseController;
use App\Models\RoleModel;
use App\Models\UserModel;
use App\Libraries\ActivityLogger; // Tambahan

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
        if (strpos($name, "'") !== false) {
            return redirect()->back()->with('error', "Nama role tidak boleh mengandung petik tunggal (')");
        }

        if (strtolower($name) === 'admin') {
            return redirect()->back()->with('error', 'Role "Admin" sudah ada dan tidak boleh diduplikasi.');
        }

        if ($this->m->where('LOWER(name)', strtolower($name))->first()) {
            return redirect()->back()->with('error', "Role {$name} sudah ada.");
        }
        
        $id = $this->m->insert(['name' => $name]);
        
        // LOG
        ActivityLogger::log('CREATE', 'roles', $id, null, ['name' => $name]);

        return redirect()->to('master/roles')->with('success', 'Role ditambahkan.')->with('new_id', $id);
    }

    public function update($id)
    {
        $row = $this->m->find($id);
        if (!$row) return redirect()->to('master/roles')->with('error', 'Data tidak ditemukan');

        if (strtolower($row['name']) === 'admin') {
            return redirect()->to('master/roles')->with('error', 'Role Admin tidak dapat diubah.');
        }

        $name = trim((string) $this->request->getPost('name'));
        if ($name === '') {
            return redirect()->back()->with('error', 'Nama role wajib diisi.');
        }
        if (strpos($name, "'") !== false) {
            return redirect()->back()->with('error', "Nama role tidak boleh mengandung petik tunggal (')");
        }
        
        if (strtolower($name) === 'admin') {
            return redirect()->back()->with('error', 'Tidak boleh menggunakan nama "Admin".');
        }

        $dup = $this->m->where('LOWER(name)', strtolower($name))->where('id !=', $id)->first();
        if ($dup) {
            return redirect()->back()->with('error', "Role {$name} sudah ada.");
        }

        $this->m->update($id, ['name' => $name]);

        // LOG
        ActivityLogger::log('UPDATE', 'roles', $id, $row, ['name' => $name]);

        return redirect()->to('master/roles')->with('success', 'Role diperbarui.')->with('new_id', $id);
    }

    public function delete($id)
    {
        $row = $this->m->find($id);
        if (! $row) return redirect()->to('master/roles')->with('error', 'Data tidak ditemukan');

        if (strtolower($row['name']) === 'admin') {
            return redirect()->to('master/roles')->with('error', 'Role Admin tidak dapat dihapus.');
        }

        $used = (new UserModel())->where('role_id', $id)->countAllResults();
        if ($used > 0) {
            return redirect()->to('master/roles')->with('error', "Role \"{$row['name']}\" masih dipakai {$used} user, tidak bisa dihapus.");
        }

        try {
            $this->m->delete($id);
            
            // LOG
            ActivityLogger::log('DELETE', 'roles', $id, $row, null);
        } catch (\Throwable $e) {
            return redirect()->to('master/roles')->with('error', 'Role tidak dapat dihapus karena terhubung dengan data lain.');
        }

        return redirect()->to('master/roles')->with('success', "Role \"{$row['name']}\" berhasil dihapus permanen");
    }
}