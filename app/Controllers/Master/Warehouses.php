<?php

namespace App\Controllers\Master;

use App\Controllers\BaseController;
use App\Models\WarehouseModel;
use App\Models\StockMovementModel;
use App\Libraries\ActivityLogger; // Tambahan

class Warehouses extends BaseController
{
    private WarehouseModel $m;

    public function __construct()
    {
        $this->m = new WarehouseModel();
    }

    public function index()
    {
        $rows = $this->m->orderBy('name')->findAll();
        
        foreach ($rows as &$r) {
            $r['is_active'] = in_array($r['is_active'], [true, 't', 'true', 1, '1'], true);
        }

        return view('master/warehouses', [
            'title' => 'Gudang',
            'rows'  => $rows,
            'newId' => session()->getFlashdata('new_id'),
        ]);
    }

    public function store()
    {
        $data = $this->clean();
        if ($err = $this->check($data, null)) {
            return redirect()->to('master/warehouses')->withInput()->with('error', $err);
        }

        $id = $this->m->insert($data);

        // LOG
        ActivityLogger::log('CREATE', 'warehouses', $id, null, $data);

        return redirect()->to('master/warehouses')
            ->with('success', 'Gudang "' . $data['name'] . '" berhasil ditambahkan')
            ->with('new_id', $id);
    }

    public function update($id)
    {
        $oldData = $this->m->find($id);
        if (! $oldData) {
            return redirect()->to('master/warehouses')->with('error', 'Data tidak ditemukan');
        }

        $data = $this->clean();
        if ($err = $this->check($data, (int) $id)) {
            return redirect()->to('master/warehouses')->withInput()->with('error', $err);
        }

        $this->m->update($id, $data);

        // LOG
        ActivityLogger::log('UPDATE', 'warehouses', $id, $oldData, $data);

        return redirect()->to('master/warehouses')
            ->with('success', 'Gudang berhasil diperbarui')
            ->with('new_id', $id);
    }

    public function delete($id)
    {
        $row = $this->m->find($id);
        if (! $row) {
            return redirect()->to('master/warehouses')->with('error', 'Data tidak ditemukan');
        }

        $used = (new StockMovementModel())->where('warehouse_id', $id)->countAllResults();
        if ($used > 0) {
            return redirect()->to('master/warehouses')
                ->with('error', "Gudang \"{$row['name']}\" sudah dipakai di transaksi stok, tidak bisa dihapus.");
        }

        try {
            $this->m->delete($id);
            
            // LOG
            ActivityLogger::log('DELETE', 'warehouses', $id, $row, null);
        } catch (\Throwable $e) {
            log_message('error', 'Hapus gudang gagal: ' . $e->getMessage());
            return redirect()->to('master/warehouses')
                ->with('error', 'Gudang tidak dapat dihapus karena terhubung dengan data lain.');
        }

        return redirect()->to('master/warehouses')
            ->with('success', "Gudang \"{$row['name']}\" berhasil dihapus");
    }

    public function toggle($id)
    {
        $row = $this->m->find($id);

        \Config\Database::connect()->query(
            'UPDATE warehouses SET is_active = NOT is_active, updated_at = now() WHERE id = ?',
            [$id]
        );

        $after = $this->m->find($id);
        if ($after) {
            ActivityLogger::log('TOGGLE', 'warehouses', $id, ['is_active' => $row['is_active'] ?? null], [
                'is_active' => $after['is_active'],
                'keterangan' => 'Mengubah status ' . ($after['name'] ?? $after['username'] ?? $id),
            ]);
        }

        return redirect()->to('master/warehouses')->with('success', 'Status gudang diubah')->with('new_id', $id);
    }

    private function clean(): array
    {
        $in = $this->request->getPost(['name', 'location']);

        return [
            'name'     => trim((string) $in['name']),
            'location' => trim((string) $in['location']) ?: null,
        ];
    }

    private function check(array $data, ?int $ignoreId): ?string
    {
        if (! $this->validateData($data, [
            'name'     => "required|max_length[100]|regex_match[/^[^']+$/]",
            'location' => 'permit_empty|max_length[255]',
        ], [
            'name' => [
                'regex_match' => "Nama gudang tidak boleh mengandung petik tunggal (')",
            ],
        ])) {
            return implode(' ', $this->validator->getErrors());
        }

        $dup = \Config\Database::connect()->query(
            'SELECT 1 FROM warehouses WHERE lower(name) = lower(?) AND id <> ?',
            [$data['name'], $ignoreId ?? 0]
        )->getRow();

        return $dup ? 'Nama gudang sudah ada' : null;
    }
}