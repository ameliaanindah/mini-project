<?php

namespace App\Controllers\Master;

use App\Controllers\BaseController;

abstract class PartyController extends BaseController
{
    protected string $table;
    protected string $path;
    protected string $label;
    protected string $modelClass;
    protected $m;

    public function __construct()
    {
        $this->m = new $this->modelClass();
    }

    public function index()
    {
        $rows = $this->m->orderBy('name')->findAll();
        foreach ($rows as &$r) {
            $r['is_active'] = in_array($r['is_active'], [true, 't', 'true', 1, '1'], true);
        }
        unset($r);

        return view('master/party', [
            'title' => $this->label,
            'label' => $this->label,
            'path'  => $this->path,
            'rows'  => $rows,
            'newId' => session()->getFlashdata('new_id'),
        ]);
    }

    public function store()
    {
        $data = $this->clean();
        if ($err = $this->check($data)) {
            return redirect()->to("master/{$this->path}")->withInput()->with('error', $err);
        }

        $id = $this->m->insert($data);

        return redirect()->to("master/{$this->path}")
            ->with('success', "{$this->label} \"{$data['name']}\" berhasil disimpan")
            ->with('new_id', $id);

        $validation = \Config\Services::validation();

        $validation->setRules([
            'name'  => 'required|min_length[3]',
            'phone' => 'required|numeric|min_length[10]|max_length[15]',  // Validasi No HP
            'email' => 'permit_empty|valid_email',
        ]);

        if (!$validation->withRequest($this->request)->run()) {
            return redirect()->back()->withInput()->with('error', 'Periksa kembali inputan Anda. Pastikan No HP hanya angka.');
        }
    }

    public function update($id)
    {
        if (! $this->m->find($id)) {
            return redirect()->to("master/{$this->path}")->with('error', 'Data tidak ditemukan');
        }

        $data = $this->clean();
        if ($err = $this->check($data)) {
            return redirect()->to("master/{$this->path}")->withInput()->with('error', $err);
        }

        $data['updated_at'] = date('c');
        $this->m->update($id, $data);

        return redirect()->to("master/{$this->path}")
            ->with('success', "{$this->label} berhasil disimpan")
            ->with('new_id', $id);

    $validation = \Config\Services::validation();
            $validation->setRules([
    'name'  => 'required|min_length[3]',
    'phone' => 'required|numeric|min_length[10]|max_length[20]', // Validasi No HP
    'email' => 'permit_empty|valid_email',
]);

if (!$validation->withRequest($this->request)->run()) {
    return redirect()->back()->withInput()->with('error', 'Periksa kembali inputan Anda. Pastikan No HP hanya angka.');
}
    }
    

public function delete($id)
{
    $row = $this->m->find($id);
    if (! $row) return redirect()->to("master/{$this->path}")->with('error', 'Data tidak ditemukan');

    // Cek apakah dipakai di tabel penjualan/pembelian
    $db = \Config\Database::connect();
    $relations = [
        'sales' => "{$this->table}_id",     // asumsi tabel sales punya kolom customer_id
        'purchases' => "{$this->table}_id"  // asumsi tabel purchases punya kolom supplier_id
    ];
    
    foreach ($relations as $tbl => $col) {
        if ($db->tableExists($tbl) && $db->fieldExists($col, $tbl)) {
            $cnt = $db->table($tbl)->where($col, $id)->countAllResults();
            if ($cnt > 0) {
                return redirect()->to("master/{$this->path}")->with('error', "{$this->label} \"{$row['name']}\" tidak dapat dihapus karena sudah dipakai di transaksi.");
            }
        }
    }

    try {
        $this->m->delete($id); // Hard delete
    } catch (\Throwable $e) {
        return redirect()->to("master/{$this->path}")->with('error', "{$this->label} \"{$row['name']}\" tidak dapat dihapus karena terhubung dengan data lain.");
    }

    return redirect()->to("master/{$this->path}")->with('success', "{$this->label} \"{$row['name']}\" berhasil dihapus permanen");
}

    public function toggle($id)
    {
        \Config\Database::connect()->query(
            "UPDATE {$this->table} SET is_active = NOT is_active, updated_at = now() WHERE id = ?",
            [$id]
        );

        return redirect()->to("master/{$this->path}")
            ->with('success', "Status {$this->label} diubah")
            ->with('new_id', $id);
    }

    private function clean(): array
    {
        $in = $this->request->getPost(['name', 'address', 'phone', 'email']);

        return [
            'name'    => trim((string) $in['name']),
            'address' => trim((string) $in['address']) ?: null,
            'phone'   => trim((string) $in['phone']) ?: null,
            'email'   => trim((string) $in['email']) ?: null,
        ];
    }

    private function check(array $data): ?string
    {
        $ok = $this->validateData($data, [
            'name'    => ['required', 'max_length[150]'],
            'address' => ['permit_empty'],
            'phone'   => ['permit_empty', 'max_length[30]', 'regex_match[/^[0-9\s+\-()]+$/]'],
            'email'   => ['permit_empty', 'valid_email', 'max_length[100]'],
        ], [
            'name'  => [
                'required'   => 'Nama wajib diisi.',
                'max_length' => 'Nama maksimal 150 karakter.',
            ],
            'phone' => [
                'max_length'  => 'Telepon maksimal 30 karakter.',
                'regex_match' => 'Telepon tidak valid. Gunakan angka, spasi, plus, minus, atau tanda kurung.',
            ],
            'email' => [
                'valid_email' => 'Email tidak valid. Periksa format yang dimasukkan.',
                'max_length'  => 'Email maksimal 100 karakter.',
            ],
        ]);

        return $ok ? null : implode(' ', $this->validator->getErrors());
    }
}