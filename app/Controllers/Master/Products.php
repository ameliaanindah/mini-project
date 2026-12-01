<?php

namespace App\Controllers\Master;

use App\Controllers\BaseController;
use App\Models\CategoryModel;
use App\Models\ProductModel;
use App\Models\UnitModel;
use App\Libraries\ActivityLogger; // Tambahan

class Products extends BaseController
{
    private function isAdmin(): bool
    {
        return in_array(session()->get('role_name'), ['Admin', 'Manajer']);
    }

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
        $categoryId = (int) $this->request->getPost('category_id');
        
        $min = (int) $this->request->getPost('min_stock');
        $max = (int) $this->request->getPost('max_stock');
        if ($min <= 0 || $max <= 0 || $max <= $min) {
            return redirect()->back()->withInput()->with('error', 'Stok minimum/maksimum tidak valid.');
        }

        $code = $this->generateProductCode($categoryId);
        
        $name = trim((string) $this->request->getPost('name'));
        if (strpos($name, "'") !== false) {
            return redirect()->back()->withInput()->with('error', "Nama produk tidak boleh mengandung petik tunggal (')");
        }

        $data = [
            'code'           => $code,
            'name'           => $name,
            'category_id'    => $categoryId,
            'unit_id'        => (int) $this->request->getPost('unit_id'),
            'purchase_price' => (float) $this->request->getPost('purchase_price'),
            'selling_price'  => (float) $this->request->getPost('selling_price'),
            'min_stock'      => $min,
            'max_stock'      => $max,
            'is_active'      => true,
        ];

        $this->m->insert($data);
        $newId = $this->m->getInsertID();
        
        // LOG
        ActivityLogger::log('CREATE', 'products', $newId, null, $data);

        return redirect()->to(site_url('master/products'))
            ->with('success', "Produk dengan kode {$code} berhasil ditambahkan.")
            ->with('new_id', $newId);
    }

    private function generateProductCode(int $categoryId): string
    {
        $category = (new CategoryModel())->find($categoryId);
        $prefix   = !empty($category['code_prefix']) ? strtoupper($category['code_prefix']) . '-' : 'PRD-';

        $lastProduct = $this->m->like('code', $prefix, 'after')->orderBy('code', 'DESC')->first();

        if (!$lastProduct) return $prefix . '001';

        $lastNumber = (int) substr($lastProduct['code'], strlen($prefix));
        return $prefix . str_pad($lastNumber + 1, 3, '0', STR_PAD_LEFT);
    }

    public function update($id)
    {
        $oldData = $this->m->find($id);
        if (! $oldData) {
            return redirect()->to('master/products')->with('error', 'Data tidak ditemukan');
        }

        $data = $this->clean();
        
        if ($data['min_stock'] <= 0 || $data['max_stock'] <= 0 || $data['max_stock'] <= $data['min_stock']) {
            return redirect()->to('master/products')->withInput()->with('error', 'Stok minimum/maksimum tidak valid.');
        }

        $data['updated_at'] = date('c');
        $this->m->update($id, $data);
        
        // LOG
        ActivityLogger::log('UPDATE', 'products', $id, $oldData, $data);

        return redirect()->to('master/products')
            ->with('success', 'Produk diperbarui')
            ->with('new_id', $id);
    }

    public function delete($id)
    {
        $row = $this->m->find($id);
        if (! $row) return redirect()->to('master/products')->with('error', 'Data tidak ditemukan');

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
            $this->m->delete($id);
            // LOG
            ActivityLogger::log('DELETE', 'products', $id, $row, null);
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

    public function storeUnit()
    {
        $name = trim((string) $this->request->getPost('name'));

        if ($name === '') return redirect()->back()->with('error', 'Nama satuan wajib diisi.');
        if (strpos($name, "'") !== false) return redirect()->back()->with('error', "Nama satuan tidak boleh mengandung petik tunggal (')");

        $exists = $this->units->where('LOWER(name)', strtolower($name))->first();
        if ($exists) return redirect()->back()->with('error', "Satuan {$name} sudah ada.");

        $prefix = 'SAT-';
        $lastUnit = $this->units->like('code', $prefix, 'after')->orderBy('code', 'DESC')->first();
        $lastNum = $lastUnit ? (int) substr($lastUnit['code'], strlen($prefix)) : 0;
        $newCode = $prefix . str_pad($lastNum + 1, 3, '0', STR_PAD_LEFT);

        $this->units->insert(['name' => $name, 'code' => $newCode]);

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