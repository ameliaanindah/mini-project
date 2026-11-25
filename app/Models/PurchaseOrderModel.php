<?php

namespace App\Models;

use CodeIgniter\Model;

class PurchaseOrderModel extends Model
{
    protected $table            = 'purchase_orders';
    protected $primaryKey       = 'id';
    protected $returnType       = 'array';
    protected $useTimestamps    = false;
    protected $allowedFields    = [
        'po_number', 'supplier_id', 'order_date', 'status', 'notes', 'cancel_reason',
        'created_by', 'approved_by', 'approved_at', 'updated_at',
    ];

    /** Daftar PO + supplier + pembuat + jumlah item + total (dihitung, tidak disimpan). */
    public function listWithSummary(?string $status = null, ?string $search = null): array
    {
        $builder = $this->db->table('purchase_orders po')
            ->select('po.*, s.name AS supplier_name, u.full_name AS created_by_name,
                    (SELECT COALESCE(SUM(quantity * unit_price),0)
                    FROM purchase_order_items i WHERE i.purchase_order_id = po.id) AS total_amount,
                    (SELECT COUNT(id) 
                    FROM purchase_order_items i WHERE i.purchase_order_id = po.id) AS item_count') // <-- TAMBAHKAN INI
            ->join('suppliers s', 's.id = po.supplier_id', 'left')
            ->join('users u', 'u.id = po.created_by', 'left');

        if ($status) {
            $builder->where('po.status', $status);
        }
        if ($search) {
            $builder->groupStart()
                ->like('po.po_number', $search)
                ->orLike('s.name', $search)
                ->groupEnd();
        }

        return $builder->orderBy('po.order_date', 'DESC')->get()->getResultArray();
    }

    /** Satu PO lengkap: header + item (JOIN produk). */
    public function findDetail(int $id): ?array
    {
        $header = $this->db->table('purchase_orders po')
            ->select('po.*, s.name AS supplier_name, u.full_name AS created_by_name, a.full_name AS approved_by_name')
            ->join('suppliers s', 's.id = po.supplier_id')
            ->join('users u', 'u.id = po.created_by')
            ->join('users a', 'a.id = po.approved_by', 'left')
            ->where('po.id', $id)
            ->get()->getRowArray();

        if (! $header) {
            return null;
        }

        $header['items'] = (new PurchaseOrderItemModel())->byPurchaseOrder($id);
        $header['total_amount'] = array_sum(array_column($header['items'], 'subtotal'));

        return $header;
    }
}