<?php

namespace App\Controllers\Sales;

use App\Controllers\BaseController;
use App\Libraries\ActivityLogger;

class SalesOrderItems extends BaseController
{
    public function save(int $soId)
    {
        $db   = db_connect();
        $qtys = (array) $this->request->getPost('qty');
        $pid  = (int) $this->request->getPost('product_id');
        $var  = trim((string) $this->request->getPost('variant'));
        $qty  = (int) $this->request->getPost('new_qty');
        $harga = $this->request->getPost('unit_price');

        $db->transException(true)->transBegin();

        try {
            $so = $db->query('SELECT so_number, status FROM sales_orders WHERE id = ? FOR UPDATE', [$soId])->getRowArray();
            if (! $so || $so['status'] !== 'Open') {
                throw new \RuntimeException('Hanya SO Open yang bisa diubah.');
            }

            $old = $db->table('sales_order_items')->where('sales_order_id', $soId)->get()->getResultArray();

            // Ubah qty barang lama
            foreach ($qtys as $itemId => $q) {
                if ((int) $q < 1) {
                    throw new \RuntimeException('Qty minimal 1.');
                }
                $db->table('sales_order_items')
                    ->where(['id' => (int) $itemId, 'sales_order_id' => $soId])
                    ->update(['quantity' => (int) $q]);
            }

            // Tambah barang baru (opsional)
            if ($pid) {
                if ($qty < 1 || ! is_numeric($harga) || $harga < 0) {
                    throw new \RuntimeException('Isi qty dan harga barang baru.');
                }

                $ada = $db->table('sales_order_items')
                    ->where(['sales_order_id' => $soId, 'product_id' => $pid, 'variant' => $var])
                    ->get()->getRowArray();

                if ($ada) {
                    throw new \RuntimeException('Barang itu sudah ada. Ubah qty-nya saja.');
                }

                $data = [
                    'sales_order_id' => $soId,
                    'product_id'     => $pid,
                    'variant'        => $var,
                    'quantity'       => $qty,
                    'unit_price'     => $harga,
                ];

                if ($db->fieldExists('warehouse_id', 'sales_order_items')) {
                    $lama = $db->table('sales_order_items')->where('sales_order_id', $soId)->get()->getRowArray();
                    $data['warehouse_id'] = $lama['warehouse_id'] ?? null;
                }

                $db->table('sales_order_items')->insert($data);
            }

            $db->query('UPDATE sales_orders SET updated_at = now() WHERE id = ?', [$soId]);
            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();

            return redirect()->back()->with('error', 'Gagal menyimpan: ' . $e->getMessage());
        }

        ActivityLogger::log('UPDATE', 'sales_orders', $soId, ['items' => $old], [
            'items' => $db->table('sales_order_items')->where('sales_order_id', $soId)->get()->getResultArray(),
            'keterangan' => "Mengubah item SO {$so['so_number']}",
        ]);

        return redirect()->to(site_url('sales/orders/' . $soId))->with('success', 'SO berhasil diubah.');
    }
}