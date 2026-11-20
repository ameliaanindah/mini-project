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
        $data = $this->clean();
        if ($err = $this->check($data, null)) {
            return redirect()->to('master/products')->withInput()->with('error', $err);
        }

        $id = $this->m->insert($data);

        return redirect()->to('master/products')
            ->with('success', 'Produk "' . $data['name'] . '" ditambahkan')
            ->with('new_id', $id);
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
        $in = $this->request->getPost(['code', 'name', 'category_id', 'unit', 'purchase_price', 'selling_price']);

        return [
            'code'           => strtoupper(trim((string) $in['code'])),
            'name'           => trim((string) $in['name']),
            'category_id'    => $in['category_id'],
            'unit'           => trim((string) $in['unit']),
            'purchase_price' => $in['purchase_price'],
            'selling_price'  => $in['selling_price'],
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