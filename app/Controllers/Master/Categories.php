<?php

namespace App\Controllers\Master;

use App\Controllers\BaseController;
use App\Models\CategoryModel;
use App\Models\ProductModel;
use App\Libraries\ActivityLogger; // Tambahan

class Categories extends BaseController
{
    private CategoryModel $m;

    public function __construct()
    {
        $this->m = new CategoryModel();
    }

    public function index()
    {
        $rows = $this->m->orderBy('name')->findAll();
        foreach ($rows as &$r) {
            $r['is_active'] = in_array($r['is_active'], [true, 't', 'true', 1, '1'], true);
        }

        return view('master/categories', [
            'title' => 'Kategori',
            'rows'  => $rows,
            'newId' => session()->getFlashdata('new_id'),
        ]);
    }

    public function store()
    {
        $data = $this->clean();
        if ($err = $this->check($data, null)) {
            return redirect()->to('master/categories')->withInput()->with('error', $err);
        }

        $id = $this->m->insert($data);
        
        // LOG
        ActivityLogger::log('CREATE', 'categories', $id, null, $data);

        return redirect()->to('master/categories')
            ->with('success', 'Kategori "' . $data['name'] . '" ditambahkan')
            ->with('new_id', $id);
    }

    public function update($id)
    {
        $oldData = $this->m->find($id);
        if (! $oldData) {
            return redirect()->to('master/categories')->with('error', 'Data tidak ditemukan');
        }

        $data = $this->clean();
        if ($err = $this->check($data, (int) $id)) {
            return redirect()->to('master/categories')->withInput()->with('error', $err);
        }

        $data['updated_at'] = date('c');
        $this->m->update($id, $data);
        
        // LOG
        ActivityLogger::log('UPDATE', 'categories', $id, $oldData, $data);

        return redirect()->to('master/categories')
            ->with('success', 'Kategori diperbarui')
            ->with('new_id', $id);
    }

    public function delete($id)
    {
        $row = $this->m->find($id);
        if (! $row) return redirect()->to('master/categories')->with('error', 'Data tidak ditemukan');

        $used = (new ProductModel())->where('category_id', $id)->countAllResults();
        if ($used > 0) {
            return redirect()->to('master/categories')->with('error', "Kategori \"{$row['name']}\" masih dipakai {$used} produk, tidak bisa dihapus.");
        }

        try {
            $this->m->delete($id);
            // LOG
            ActivityLogger::log('DELETE', 'categories', $id, $row, null);
        } catch (\Throwable $e) {
            return redirect()->to('master/categories')->with('error', 'Kategori tidak dapat dihapus karena terhubung dengan data lain.');
        }

        return redirect()->to('master/categories')->with('success', "Kategori \"{$row['name']}\" berhasil dihapus permanen");
    }

    public function toggle($id)
    {
        $row = $this->m->find($id);

        \Config\Database::connect()->query(
            'UPDATE categories SET is_active = NOT is_active, updated_at = now() WHERE id = ?',
            [$id]
        );

        $after = $this->m->find($id);
        if ($after) {
            ActivityLogger::log('TOGGLE', 'categories', $id, ['is_active' => $row['is_active'] ?? null], [
                'is_active' => $after['is_active'],
                'keterangan' => 'Mengubah status ' . ($after['name'] ?? $after['username'] ?? $id),
            ]);
        }

        return redirect()->to('master/categories')->with('success', 'Status kategori diubah')->with('new_id', $id);
    }

    private function clean(): array
    {
        $in = $this->request->getPost(['name', 'description', 'code_prefix']);

        return [
            'name'        => trim((string) $in['name']),
            'description' => trim((string) $in['description']) ?: null,
            'code_prefix' => strtoupper(trim((string) $in['code_prefix'])) ?: null,
        ];
    }

    private function check(array $data, ?int $ignoreId): ?string
    {
        if (! $this->validateData($data, [
            'name'        => "required|max_length[100]|regex_match[/^[^']+$/]",
            'description' => "permit_empty|max_length[255]|regex_match[/^[^']+$/]",
            'code_prefix' => 'permit_empty|max_length[10]|alpha_numeric',
        ], [
            'name' => ['regex_match' => "Karakter petik tunggal (') tidak diperbolehkan."],
            'description' => ['regex_match' => "Karakter petik tunggal (') tidak diperbolehkan."],
        ])) {
            return implode(' ', $this->validator->getErrors());
        }

        $db = \Config\Database::connect();

        $dupName = $db->query('SELECT 1 FROM categories WHERE lower(name) = lower(?) AND id <> ?', [$data['name'], $ignoreId ?? 0])->getRow();
        if ($dupName) return 'Nama kategori sudah ada';

        if (!empty($data['description'])) {
            $dupDesc = $db->query('SELECT 1 FROM categories WHERE lower(description) = lower(?) AND id <> ?', [$data['description'], $ignoreId ?? 0])->getRow();
            if ($dupDesc) return 'Deskripsi kategori sudah ada (harus unique)';
        }

        return null;
    }
}