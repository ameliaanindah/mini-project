<?php

namespace App\Controllers\Master;

use App\Controllers\BaseController;
use App\Models\CategoryModel;
use App\Models\ProductModel;
use App\Models\UnitModel;

class Products extends BaseController
{
    private ProductModel $m;
    private UnitModel $units;

    public function __construct()
    {
        $this->m     = new ProductModel();
        $this->units = new UnitModel();
    }

    public function index()
    {
        $rows = $this->m
            ->select('products.*, categories.name AS category_name, units.name AS unit_name')
            ->join('categories', 'categories.id = products.category_id')
            ->join('units', 'units.id = products.unit_id', 'left')
            ->orderBy('products.code')
            ->findAll();

        foreach ($rows as &$r) {
            $r['is_active'] = in_array($r['is_active'], [true, 't', 'true', 1, '1'], true);
        }

        $cats  = (new CategoryModel())->where('is_active', true)->orderBy('name')->findAll();
        $units = $this->units->orderBy('name')->findAll();

        return view('master/products', [
            'title' => 'Produk',
            'rows'  => $rows,
            'cats'  => $cats,
            'units' => $units,
            'newId' => session()->getFlashdata('new_id'),
        ]);
    }

    public function store()
    {
        $code = trim((string) $this->request->getPost('code'));

        $exists = $this->m->where('LOWER(code)', strtolower($code))->first();
        if ($exists) {
            return redirect()->back()->withInput()
                ->with('error', "Kode {$code} sudah ditambahkan. Gunakan kode lain.");
        }

        $min = (int) $this->request->getPost('min_stock');
        $max = (int) $this->request->getPost('max_stock');

        if ($min <= 0 || $max <= 0) {
            return redirect()->back()->withInput()
                ->with('error', 'Stok minimum dan maksimum harus lebih besar dari 0.');
        }
        if ($max <= $min) {
            return redirect()->back()->withInput()
                ->with('error', 'Stok maksimum harus lebih besar dari stok minimum.');
        }

        $data = [
            'code'           => $code,
            'name'           => trim((string) $this->request->getPost('name')),
            'category_id'    => (int) $this->request->getPost('category_id'),
            'unit_id'        => (int) $this->request->getPost('unit_id'),
            'purchase_price' => (float) $this->request->getPost('purchase_price'),
            'selling_price'  => (float) $this->request->getPost('selling_price'),
            'min_stock'      => $min,
            'max_stock'      => $max,
            'is_active'      => true,
        ];

        $this->m->insert($data);
        $newId = $this->m->getInsertID();

        return redirect()->to(site_url('master/products'))
            ->with('success', "Produk {$code} berhasil ditambahkan.")
            ->with('new_id', $newId);
    }

    public function update($id)
    {
        if (! $this->m->find($id)) {
            return redirect()->to('master/products')->with('error', 'Data tidak ditemukan');
        }

        $data = $this->clean();
        if ($err = $this->check($data, (int) $id)) {
            return redirect()->to('master/products')->withInput()->with('error', $err);
        }

        if ($data['min_stock'] <= 0 || $data['max_stock'] <= 0) {
            return redirect()->to('master/products')->withInput()
                ->with('error', 'Stok minimum dan maksimum harus lebih besar dari 0.');
        }
        if ($data['max_stock'] <= $data['min_stock']) {
            return redirect()->to('master/products')->withInput()
                ->with('error', 'Stok maksimum harus lebih besar dari stok minimum.');
        }

        $data['updated_at'] = date('c');
        $this->m->update($id, $data);

        return redirect()->to('master/products')
            ->with('success', 'Produk diperbarui')
            ->with('new_id', $id);
    }

public function delete($id)
{
    $row = $this->m->find($id);
    if (! $row) return redirect()->to('master/products')->with('error', 'Data tidak ditemukan');

    // Cek relasi ke tabel anak. Sesuaikan nama tabel dengan database Anda!
    $db = \Config\Database::connect();
    $relations = [
        'purchase_order_items' => 'product_id',
        'sales_order_items'    => 'product_id',
        'stock_movements'      => 'product_id'
    ];
    
    foreach ($relations as $tbl => $col) {
        if ($db->tableExists($tbl) && $db->fieldExists($col, $tbl)) {
            $cnt = $db->table($tbl)->where($col, $id)->countAllResults();
            if ($cnt > 0) {
                return redirect()->to('master/products')->with('error', "Produk {$row['code']} tidak dapat dihapus karena sudah dipakai di transaksi ({$tbl}).");
            }
        }
    }

    try {
        $this->m->delete($id); // Hard delete
    } catch (\Throwable $e) {
        return redirect()->to('master/products')->with('error', "Produk {$row['code']} tidak dapat dihapus karena terhubung dengan data lain.");
    }

    return redirect()->to('master/products')->with('success', "Produk {$row['code']} berhasil dihapus permanen");
}


    public function toggle($id)
    {
        \Config\Database::connect()->query(
            'UPDATE products SET is_active = NOT is_active, updated_at = now() WHERE id = ?',
            [$id]
        );

        return redirect()->to('master/products')->with('success', 'Status produk diubah')->with('new_id', $id);
    }

    // ==================== UNIT (digabung di sini) ====================

    public function storeUnit()
    {
        $name = trim((string) $this->request->getPost('name'));

        if ($name === '') {
            return redirect()->back()->with('error', 'Nama satuan wajib diisi.');
        }

        $exists = $this->units->where('LOWER(name)', strtolower($name))->first();
        if ($exists) {
            return redirect()->back()->with('error', "Satuan {$name} sudah ada.");
        }

        $this->units->insert(['name' => $name]);

        return redirect()->to(site_url('master/products'))
            ->with('success', "Satuan {$name} ditambahkan.")
            ->with('new_unit_id', $this->units->getInsertID());
    }

    public function deleteUnit($id)
    {
        $used = $this->m->where('unit_id', $id)->countAllResults();
        if ($used > 0) {
            return redirect()->back()->with('error', 'Satuan masih dipakai produk, tidak bisa dihapus.');
        }

        $this->units->delete($id);
        return redirect()->to(site_url('master/products'))->with('success', 'Satuan dihapus.');
    }

    // ================================================================

    private function clean(): array
    {
        $in = $this->request->getPost([
            'code', 'name', 'category_id', 'unit_id',
            'purchase_price', 'selling_price', 'min_stock', 'max_stock'
        ]);

        return [
            'code'           => strtoupper(trim((string) $in['code'])),
            'name'           => trim((string) $in['name']),
            'category_id'    => $in['category_id'],
            'unit_id'        => $in['unit_id'],
            'purchase_price' => $in['purchase_price'],
            'selling_price'  => $in['selling_price'],
            'min_stock'      => (int) $in['min_stock'],
            'max_stock'      => (int) $in['max_stock'],
        ];
    }

    private function check(array $data, ?int $ignoreId): ?string
    {
        if (! $this->validateData($data, [
            'code'           => 'required|max_length[30]',
            'name'           => 'required|max_length[150]',
            'category_id'    => 'required|is_natural_no_zero|is_not_unique[categories.id]',
            'unit_id'        => 'required|is_natural_no_zero|is_not_unique[units.id]',
            'purchase_price' => 'required|decimal|greater_than_equal_to[0]',
            'selling_price'  => 'required|decimal|greater_than_equal_to[0]',
            'min_stock'      => 'required|integer|greater_than[0]',
            'max_stock'      => 'required|integer|greater_than[0]',
        ])) {
            return implode(' ', $this->validator->getErrors());
        }

        $dup = \Config\Database::connect()->query(
            'SELECT 1 FROM products WHERE code = ? AND id <> ?',
            [$data['code'], $ignoreId ?? 0]
        )->getRow();

        return $dup ? 'Kode produk sudah dipakai' : null;
    }
}