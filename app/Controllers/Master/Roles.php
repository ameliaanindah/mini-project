<?php

namespace App\Controllers\Master;

use App\Controllers\BaseController;
use App\Models\RoleModel;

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
            'title' => 'Kelola Role',
            'rows'  => $rows,
            'newId' => session()->getFlashdata('new_id'), // Ambil flashdata di sini
        ]);
    }

    public function store()
    {
        if (! $this->validate([
            'name' => 'required|is_unique[roles.name]|max_length[50]',
        ])) {
            return redirect()->back()->withInput()->with('error', implode(' ', $this->validator->getErrors()));
        }

        $this->m->save([
            'name' => $this->request->getPost('name'),
        ]);
        
        $newId = $this->m->getInsertID();

        return redirect()->to('master/roles')
            ->with('success', 'Role berhasil ditambahkan.')
            ->with('new_id', $newId);
    }

    public function update($id)
    {
        $role = $this->m->find($id);
        if (! $role) {
            return redirect()->back()->with('error', 'Role tidak ditemukan.');
        }

        if (! $this->validate([
            'name' => "required|is_unique[roles.name,id,{$id}]|max_length[50]",
        ])) {
            return redirect()->back()->withInput()->with('error', implode(' ', $this->validator->getErrors()));
        }

        $this->m->update($id, [
            'name' => $this->request->getPost('name'),
        ]);

        return redirect()->to('master/roles')
            ->with('success', 'Role berhasil diperbarui.')
            ->with('new_id', $id);
    }
}