<?php

namespace App\Controllers\Master;

use App\Controllers\BaseController;
use App\Models\CategoryModel;
use App\Models\ProductModel;

class Products extends BaseController
{
    private ProductModel $m;

    public function __construct()
    {
        $this->m = new ProductModel();
    }

    public function index()
    {
        $rows = $this->m
            ->select('products.*, categories.name AS category_name')
            ->join('categories', 'categories.id = products.category_id')
            ->orderBy('products.code')
            ->findAll();

        foreach ($rows as &$r) {
            $r['is_active'] = in_array($r['is_active'], [true, 't', 'true', 1, '1'], true);
        }

        $cats = (new CategoryModel())->where('is_active', true)->orderBy('name')->findAll();

        return view('master/products', [
            'title' => 'Produk',
            'rows'  => $rows,
            'cats'  => $cats,
            'newId' => session()->getFlashdata('new_id'),
        ]);
    }

    public function store()
    {
        $code = trim((string) $this->request->getPost('code'));
        
        // Cek duplikat kode
        $exists = $this->m->where('LOWER(code)', strtolower($code))->first();
        if ($exists) {
            return redirect()->back()->withInput()
                ->with('error', "Kode {$code} sudah ditambahkan. Gunakan kode lain.");
        }

        // Validasi Min/Max Stok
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
            'unit'           => $this->request->getPost('unit'),
            'purchase_price' => (float) $this->request->getPost('purchase_price'),
            'selling_price'  => (float) $this->request->getPost('selling_price'),
            'min_stock'      => $min, // Tambahan
            'max_stock'      => $max, // Tambahan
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

        // Validasi Min/Max Stok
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

    public function toggle($id)
    {
        \Config\Database::connect()->query(
            'UPDATE products SET is_active = NOT is_active, updated_at = now() WHERE id = ?',
            [$id]
        );

        return redirect()->to('master/products')->with('success', 'Status produk diubah')->with('new_id', $id);
    }

    private function clean(): array
    {
        // Tambahkan min_stock dan max_stock di sini
        $in = $this->request->getPost(['code', 'name', 'category_id', 'unit', 'purchase_price', 'selling_price', 'min_stock', 'max_stock']);

        return [
            'code'           => strtoupper(trim((string) $in['code'])),
            'name'           => trim((string) $in['name']),
            'category_id'    => $in['category_id'],
            'unit'           => trim((string) $in['unit']),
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
            'unit'           => 'required|max_length[20]',
            'purchase_price' => 'required|decimal|greater_than_equal_to[0]',
            'selling_price'  => 'required|decimal|greater_than_equal_to[0]',
            // Validasi backend untuk min/max stok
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