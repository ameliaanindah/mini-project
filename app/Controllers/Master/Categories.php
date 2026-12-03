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

        try {
            $id = $this->m->insert($data);
        } catch (\Throwable $e) {
            // Jaring pengaman: unique index database menolak duplikat
            if (str_contains(strtolower($e->getMessage()), 'duplicate')) {
                return redirect()->to('master/categories')->withInput()->with('error', 'Nama kategori sudah ada');
            }
            throw $e;
        }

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

        try {
            $this->m->update($id, $data);
        } catch (\Throwable $e) {
            if (str_contains(strtolower($e->getMessage()), 'duplicate')) {
                return redirect()->to('master/categories')->withInput()->with('error', 'Nama kategori sudah ada');
            }
            throw $e;
        }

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

    /**
     * Ambil input dan rapikan: trim dan spasi ganda jadi satu spasi.
     */
    private function clean(): array
    {
        $in = $this->request->getPost(['name', 'description', 'code_prefix']);

        $tidy = static fn ($s) => trim(preg_replace('/\s+/', ' ', (string) $s));

        return [
            'name'        => $tidy($in['name']),
            'description' => $tidy($in['description']) ?: null,
            'code_prefix' => strtoupper(trim((string) $in['code_prefix'])) ?: null,
        ];
    }

    /**
     * Kunci pembanding duplikat: huruf kecil, hanya a-z dan 0-9.
     * "Day Cream", "day-cream", "DayCream" semuanya jadi "daycream".
     * Harus sama dengan ekspresi regexp_replace di query pada check().
     */
    private function normKey(?string $s): string
    {
        return preg_replace('/[^a-z0-9]/', '', mb_strtolower(trim((string) $s)));
    }

    private function check(array $data, ?int $ignoreId): ?string
    {
        // 1) Format: hanya huruf, angka, dan spasi. Karakter lain ditolak.
        if (! $this->validateData($data, [
            'name'        => 'required|max_length[100]|regex_match[/^[A-Za-z ]+$/]',
            'description' => 'permit_empty|max_length[255]|regex_match[/^[A-Za-z0-9 ]+$/]',
            'code_prefix' => 'permit_empty|max_length[10]|alpha_numeric',
        ], [
            'name' => ['regex_match' => 'Nama hanya boleh berisi huruf dan spasi (tanpa angka atau simbol).'],
            'description' => ['regex_match' => 'Deskripsi hanya boleh berisi huruf, angka, dan spasi.'],
        ])) {
            return implode(' ', $this->validator->getErrors());
        }

        $db = \Config\Database::connect();


        // 2) Duplikat nama: bandingkan versi ternormalisasi (abaikan spasi dan huruf besar/kecil)
        $nameKey = $this->normKey($data['name']);
        if ($nameKey === '') {
            return 'Nama kategori harus mengandung huruf atau angka';
        }

        $dupName = $db->query(
            "SELECT name FROM categories
             WHERE regexp_replace(lower(name), '[^a-z0-9]', '', 'g') = ? AND id <> ?
             LIMIT 1",
            [$nameKey, $ignoreId ?? 0]
        )->getRow();
        if ($dupName) {
            return 'Nama kategori sudah ada (mirip dengan "' . $dupName->name . '")';
        }

        // 3) Duplikat deskripsi: aturan yang sama
        if (!empty($data['description'])) {
            $descKey = $this->normKey($data['description']);
            if ($descKey !== '') {
                $dupDesc = $db->query(
                    "SELECT 1 FROM categories
                     WHERE regexp_replace(lower(description), '[^a-z0-9]', '', 'g') = ? AND id <> ?
                     LIMIT 1",
                    [$descKey, $ignoreId ?? 0]
                )->getRow();
                if ($dupDesc) return 'Deskripsi kategori sudah ada (harus unique)';
            }
        }

        return null;
    }
}