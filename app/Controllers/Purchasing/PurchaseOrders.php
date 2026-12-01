<?php

namespace App\Controllers\Purchasing;

use App\Controllers\BaseController;
use App\Libraries\ActivityLogger;
use App\Libraries\DocumentNumber;
use App\Models\ProductModel;
use App\Models\PurchaseOrderItemModel;
use App\Models\PurchaseOrderModel;
use App\Models\SupplierModel;
use CodeIgniter\Exceptions\PageNotFoundException;

class PurchaseOrders extends BaseController
{
    protected $helpers = ['form', 'erp'];

    private const STATUSES = ['Draft', 'Pending', 'Approved', 'Partially Received', 'Received', 'Cancelled', 'Rejected'];
    private const PER_PAGE = 10;

    private PurchaseOrderModel $pos;
    private PurchaseOrderItemModel $items;

    public function __construct()
    {
        $this->pos   = new PurchaseOrderModel();
        $this->items = new PurchaseOrderItemModel();
    }

    public function index()
    {
        $status = (string) $this->request->getGet('status');
        $status = in_array($status, self::STATUSES, true) ? $status : '';
        $search = trim((string) $this->request->getGet('q'));
        $page   = max(1, (int) $this->request->getGet('page'));

        $all   = $this->pos->listWithSummary($status ?: null, $search ?: null);
        $total = count($all);
        $pages = max(1, (int) ceil($total / self::PER_PAGE));
        $page  = min($page, $pages);

        return view('purchasing/orders/index', [
            'title'    => 'Purchase Order',
            'rows'     => array_slice($all, ($page - 1) * self::PER_PAGE, self::PER_PAGE),
            'total'    => $total,
            'page'     => $page,
            'pages'    => $pages,
            'status'   => $status,
            'search'   => $search,
            'statuses' => self::STATUSES,
        ]);
    }

    public function approval()
    {
        $all   = $this->pos->listWithSummary('Pending', null); 
        return view('purchasing/orders/approval', [
            'title'    => 'Persetujuan Purchase Order',
            'rows'     => $all,
        ]);
    }

    public function show(int $id)
    {
        $po = $this->pos->findDetail($id);
        if (! $po) throw PageNotFoundException::forPageNotFound();

        $role   = session('role') ?? '';
        $status = $po['status'];

        $isManager = in_array($role, ['Manajer', 'Admin'], true);
        $isStaff   = in_array($role, ['Staf Pembelian', 'Admin'], true);
        
        // Cek apakah item-item ini sudah memiliki GR
        $db = db_connect();
        foreach ($po['items'] as &$item) {
            $item['has_gr'] = $db->table('goods_receipt_items')
                                 ->where('purchase_order_item_id', $item['id'])
                                 ->countAllResults() > 0;
        }
        unset($item);

        return view('purchasing/orders/show', [
            'title'      => 'Detail ' . $po['po_number'],
            'po'         => $po,
            'canEdit'    => $status === 'Draft' && $isStaff,
            'canSubmit'  => $status === 'Draft' && $isStaff,
            'canApprove' => $status === 'Pending' && $isManager, 
            'canReject'  => $status === 'Pending' && $isManager, 
            'canCancel'  => in_array($status, ['Draft', 'Pending'], true) && $isStaff,
        ]);
    }

    public function create()
    {
        return $this->renderForm(null);
    }

    public function store()
    {
        $result = $this->validateInput();
        if (isset($result['errors'])) {
            return redirect()->to('/purchasing/orders/new')->withInput()->with('errors', $result['errors']);
        }

        $db = db_connect();
        $db->transStart();

        $number = DocumentNumber::next('purchase_orders', 'po_number', 'PO');
        $poId   = $this->pos->insert($result['header'] + [
            'po_number'  => $number,
            'status'     => 'Draft',
            'created_by' => session('user_id'),
        ]);
        $this->insertItems((int) $poId, $result['items']);

        $db->transComplete();

        if (! $db->transStatus()) {
            return redirect()->to('/purchasing/orders/new')->withInput()
                ->with('error', 'PO gagal disimpan. Silakan coba lagi.');
        }

        ActivityLogger::log('CREATE', 'purchase_orders', $poId, null, $result['header'] + [
            'po_number' => $number, 'status' => 'Draft', 'items' => $result['items'],
            'keterangan' => "Membuat PO {$number}",
        ]);

        return redirect()->to('/purchasing/orders/' . $poId)
            ->with('success', "PO {$number} berhasil dibuat dengan status Draft.");
    }

    public function edit(int $id)
    {
        $po = $this->pos->findDetail($id);
        if (! $po) throw PageNotFoundException::forPageNotFound();
        if ($po['status'] !== 'Draft') {
            return redirect()->to('/purchasing/orders/' . $id)
                ->with('error', 'Hanya PO berstatus Draft yang dapat diubah.');
        }

        return $this->renderForm($po);
    }

    public function update(int $id)
    {
        $po = $this->pos->find($id);
        if (! $po) throw PageNotFoundException::forPageNotFound();
        if ($po['status'] !== 'Draft') {
            return redirect()->to('/purchasing/orders/' . $id)
                ->with('error', 'Hanya PO berstatus Draft yang dapat diubah.');
        }
        $result = $this->validateInput($id);
        if (isset($result['errors'])) {
            return redirect()->to("/purchasing/orders/{$id}/edit")->withInput()->with('errors', $result['errors']);
        }

        $oldItems = $this->items->where('purchase_order_id', $id)->findAll();

        $db = db_connect();
        $db->transStart();

        $this->pos->update($id, $result['header'] + ['updated_at' => date('c')]);
        $this->items->where('purchase_order_id', $id)->delete();
        $this->insertItems($id, $result['items']);

        $db->transComplete();

        if (! $db->transStatus()) {
            return redirect()->to("/purchasing/orders/{$id}/edit")->withInput()
                ->with('error', 'Perubahan PO gagal disimpan. Silakan coba lagi.');
        }

        ActivityLogger::log('UPDATE', 'purchase_orders', $id, $po + ['items' => $oldItems], $result['header'] + [
            'items' => $result['items'], 'keterangan' => "Mengubah PO {$po['po_number']}",
        ]);

        return redirect()->to('/purchasing/orders/' . $id)
            ->with('success', "PO {$po['po_number']} berhasil diperbarui.");
    }

    public function submit(int $id)
    {
        $po = $this->pos->find($id);
        if (! $po) throw PageNotFoundException::forPageNotFound();
        if ($po['status'] === 'Draft' && ($errors = $this->cekMaxPo($id))) {
            return redirect()->back()->with('error', implode(' ', $errors));
        }
        $db = db_connect();
        $db->table('purchase_orders')
            ->where('id', $id)
            ->where('status', 'Draft')
            ->update([
                'status'     => 'Pending',
                'updated_at' => date('c'),
            ]);

        if ($db->affectedRows() === 0) {
            return redirect()->back()->with('error', 'Gagal mengajukan. PO ini bukan berstatus Draft.');
        }

        ActivityLogger::log('SUBMIT', 'purchase_orders', $id, ['status' => $po['status']], [
            'status' => 'Pending',
            'keterangan' => "Mengajukan PO {$po['po_number']}",
        ]);

        return redirect()->back()->with('success', "PO {$po['po_number']} berhasil diajukan ke Manajer.");
    }

    public function approve(int $id)
    {
        $po = $this->pos->find($id);
        if (! $po) throw PageNotFoundException::forPageNotFound();
        if ($po['status'] === 'Pending' && ($errors = $this->cekMaxPo($id))) {
            return redirect()->back()->with('error', implode(' ', $errors));
        }
        $db = db_connect();
        $db->table('purchase_orders')
            ->where('id', $id)
            ->where('status', 'Pending')
            ->update([
                'status'      => 'Approved',
                'approved_by' => session('user_id'),
                'approved_at' => date('c'),
                'updated_at'  => date('c'),
            ]);

        if ($db->affectedRows() === 0) {
            return redirect()->back()->with('error', 'Gagal menyetujui. Pastikan status PO saat ini adalah Pending.');
        }

        ActivityLogger::log('APPROVE', 'purchase_orders', $id, ['status' => $po['status']], [
            'status' => 'Approved',
            'keterangan' => "Menyetujui PO {$po['po_number']}",
        ]);

        return redirect()->back()->with('success', "PO {$po['po_number']} telah disetujui.");
    }

    public function reject(int $id)
    {
        $po = $this->pos->find($id);
        if (! $po) throw PageNotFoundException::forPageNotFound();

        $rules = ['cancel_reason' => 'required|min_length[5]|max_length[500]'];
        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('error', implode(' ', $this->validator->getErrors()));
        }

        $db = db_connect();
        $db->table('purchase_orders')
            ->where('id', $id)
            ->where('status', 'Pending')
            ->update([
                'status'        => 'Rejected',
                'cancel_reason' => trim((string) $this->request->getPost('cancel_reason')),
                'updated_at'    => date('c'),
            ]);

        if ($db->affectedRows() === 0) {
            return redirect()->back()->with('error', 'Gagal menolak. Pastikan status PO saat ini adalah Pending.');
        }

        ActivityLogger::log('REJECT', 'purchase_orders', $id, ['status' => $po['status']], [
            'status' => 'Rejected',
            'alasan' => trim((string) $this->request->getPost('cancel_reason')),
            'keterangan' => "Menolak PO {$po['po_number']}",
        ]);

        return redirect()->back()->with('success', "PO {$po['po_number']} telah ditolak.");
    }

    public function cancel(int $id)
    {
        $po = $this->pos->find($id);
        if (! $po) throw PageNotFoundException::forPageNotFound();

        $rules = [
            'cancel_reason' => [
                'label'  => 'Alasan pembatalan',
                'rules'  => 'required|min_length[5]|max_length[500]',
                'errors' => [
                    'required'   => 'Alasan pembatalan wajib diisi.',
                    'min_length' => 'Alasan pembatalan minimal 5 karakter.',
                    'max_length' => 'Alasan pembatalan maksimal 500 karakter.',
                ],
            ],
        ];
        if (! $this->validate($rules)) {
            return redirect()->to('/purchasing/orders/' . $id)
                ->with('error', implode(' ', $this->validator->getErrors()));
        }

        $db = db_connect();
        $db->table('purchase_orders')
            ->where('id', $id)
            ->whereIn('status', ['Draft', 'Pending'])
            ->update([
                'status'        => 'Cancelled',
                'cancel_reason' => trim((string) $this->request->getPost('cancel_reason')),
                'updated_at'    => date('c'),
            ]);

        if ($db->affectedRows() === 0) {
            return redirect()->to('/purchasing/orders/' . $id)
                ->with('error', 'PO tidak dapat dibatalkan pada status ' . $po['status'] . '.');
        }

        ActivityLogger::log('CANCEL', 'purchase_orders', $id, ['status' => $po['status']], [
            'status' => 'Cancelled',
            'alasan' => trim((string) $this->request->getPost('cancel_reason')),
            'keterangan' => "Membatalkan PO {$po['po_number']}",
        ]);

        return redirect()->to('/purchasing/orders/' . $id)
            ->with('success', "PO {$po['po_number']} telah dibatalkan.");
    }

    // ==========================================
    // FITUR BARU: BATAL SEBAGIAN ITEM PO
    // ==========================================
    public function cancelItem(int $poId, int $itemId)
    {
        $reason = trim((string) $this->request->getPost('cancel_reason'));
        if (strlen($reason) < 5) {
            return redirect()->back()->with('error', 'Alasan pembatalan wajib diisi minimal 5 karakter.');
        }

        $db = db_connect();
        $db->transException(true);
        $db->transBegin();

        try {
            $item = $this->items->where(['id' => $itemId, 'purchase_order_id' => $poId])->first();
            if (!$item) {
                throw new \RuntimeException('Item PO tidak ditemukan.');
            }

            // 1. Cek apakah barang sudah pernah diterima (GR)
            $hasGR = $db->table('goods_receipt_items')->where('purchase_order_item_id', $itemId)->countAllResults() > 0;
            if ($hasGR) {
                throw new \RuntimeException('Barang ini sudah pernah diterima (memiliki GR) dan tidak bisa dibatalkan.');
            }

            // 2. Hitung sisa
            $sisa = (int)$item['quantity'] - (int)$item['received_quantity'] - (int)($item['cancelled_quantity'] ?? 0);
            if ($sisa <= 0) {
                throw new \RuntimeException('Tidak ada sisa barang yang bisa dibatalkan.');
            }

            // 3. Update item
            $this->items->update($itemId, [
                'cancelled_quantity' => $sisa,
                'cancel_reason'      => $reason
            ]);

            // 4. Cek status PO
            $itemsPending = $db->table('purchase_order_items')
                ->where('purchase_order_id', $poId)
                ->where('cancelled_quantity < quantity')
                ->countAllResults();

            if ($itemsPending == 0) {
                $adaYangDiterima = $db->table('purchase_order_items')
                    ->where('purchase_order_id', $poId)
                    ->where('received_quantity >', 0)
                    ->countAllResults() > 0;
                $statusPO = $adaYangDiterima ? 'Partially Received' : 'Cancelled';
                $this->pos->update($poId, ['status' => $statusPO, 'updated_at' => date('c')]);
            }

            $db->transCommit();
        } catch (\Throwable $e) {
            $db->transRollback();
            return redirect()->back()->with('error', 'Gagal membatalkan item: ' . $e->getMessage());
        }

        ActivityLogger::log('CANCEL_ITEM', 'purchase_orders', $poId, ['item' => $item], [
            'item_id' => $itemId, 'qty_dibatalkan' => $sisa, 'alasan' => $reason,
            'keterangan' => 'Membatalkan sisa item PO ' . ($this->pos->find($poId)['po_number'] ?? $poId),
        ]);

        return redirect()->back()->with('success', 'Item berhasil dibatalkan.');
    }

    private function renderForm(?array $po)
    {
        $products = (new ProductModel())
            ->select('products.*, units.name AS unit')
            ->join('units', 'units.id = products.unit_id', 'left')
            ->where('products.is_active', true)
            ->orderBy('products.code')
            ->findAll();

        $suppliers = (new SupplierModel())
            ->select('id, name')
            ->where('is_active', true)
            ->orderBy('name')
            ->findAll();
        foreach ($products as &$p) {
            $p = (array) $p;
            $p['batas'] = $this->hitungBatas((int) $p['id'], (int) ($po['id'] ?? 0))['batas'] ?? null;
        }
        unset($p);
        return view('purchasing/orders/form', [
            'title'     => $po ? 'Ubah ' . $po['po_number'] : 'Buat Purchase Order',
            'po'        => $po,
            'products'  => $products,
            'suppliers' => $suppliers,
            'rows'      => $this->formRows($po),
        ]);
    }

    private function formRows(?array $po): array
    {
        $pids = $this->request->getOldInput('product_id');
        if (is_array($pids)) {
            $qtys   = (array) $this->request->getOldInput('quantity');
            $prices = (array) $this->request->getOldInput('unit_price');
            $notes  = (array) $this->request->getOldInput('item_notes');
            $rows   = [];
            foreach ($pids as $i => $pid) {
                $rows[] = [
                    'product_id' => $pid,
                    'quantity'   => $qtys[$i] ?? 1,
                    'unit_price' => $prices[$i] ?? '',
                    'item_notes' => $notes[$i] ?? '',
                ];
            }
            return $rows ?: [['product_id' => '', 'quantity' => 1, 'unit_price' => '', 'item_notes' => '']];
        }

        if ($po && ! empty($po['items'])) {
            return array_map(static fn ($it) => [
                'product_id' => $it['product_id'],
                'quantity'   => $it['quantity'],
                'unit_price' => $it['unit_price'],
                'item_notes' => $it['notes'] ?? '',
            ], $po['items']);
        }

        return [['product_id' => '', 'quantity' => 1, 'unit_price' => '', 'item_notes' => '']];
    }

    private function validateInput(int $excludePoId = 0): array
    {
        $rules = [
            'supplier_id' => [
                'label'  => 'Supplier',
                'rules'  => 'required|is_natural_no_zero',
                'errors' => ['required' => 'Supplier wajib dipilih.', 'is_natural_no_zero' => 'Supplier tidak valid.'],
            ],
            'order_date' => [
                'label'  => 'Tanggal PO',
                'rules'  => 'required|valid_date[Y-m-d]',
                'errors' => ['required' => 'Tanggal PO wajib diisi.', 'valid_date' => 'Format tanggal PO tidak valid.'],
            ],
            'notes' => [
                'label'  => 'Catatan',
                'rules'  => 'permit_empty|max_length[500]',
                'errors' => ['max_length' => 'Catatan maksimal 500 karakter.'],
            ],
        ];

        if (! $this->validate($rules)) {
            return ['errors' => array_values($this->validator->getErrors())];
        }

        $errors = [];
        $supplierId = (int) $this->request->getPost('supplier_id');
        $supplier   = (new SupplierModel())->where('id', $supplierId)->where('is_active', true)->first();
        if (! $supplier) {
            $errors[] = 'Supplier tidak ditemukan atau sudah nonaktif.';
        }

        $activeIds = array_map('intval', array_column(
            (new ProductModel())->select('id')->where('is_active', true)->findAll(),
            'id'
        ));

        $pids   = (array) $this->request->getPost('product_id');
        $qtys   = (array) $this->request->getPost('quantity');
        $prices = (array) $this->request->getPost('unit_price');
        $notes  = (array) $this->request->getPost('item_notes');

        $items = [];
        $no    = 0;

        foreach ($pids as $i => $rawPid) {
            $pid   = (int) $rawPid;
            $qty   = trim((string) ($qtys[$i] ?? ''));
            $price = trim((string) ($prices[$i] ?? ''));
            $note  = trim((string) ($notes[$i] ?? ''));

            if ($pid === 0 && $price === '') {
                continue;
            }
            $no++;

            if ($pid === 0) {
                $errors[] = "Item {$no}: produk belum dipilih.";
                continue;
            }
            if (! in_array($pid, $activeIds, true)) {
                $errors[] = "Item {$no}: produk tidak ditemukan atau sudah nonaktif.";
                continue;
            }

            $product = (new ProductModel())->find($pid);

            if (! ctype_digit($qty) || (int) $qty < 1) {
                $errors[] = "Item {$no}: kuantitas harus bilangan bulat lebih dari 0.";
                continue;
            }
            if (! is_numeric($price) || (float) $price < 0) {
                $errors[] = "Item {$no}: harga harus berupa angka dan tidak boleh negatif.";
                continue;
            }

            $extractedVariant = '';
            if (preg_match('/\((.*?)\)/', $product['name'] ?? '', $matches)) {
                $extractedVariant = trim($matches[1]);
            }

            $items[] = [
                'product_id' => $pid,
                'quantity'   => (int) $qty,
                'unit_price' => round((float) $price, 2),
                'notes'      => !empty($note) ? $note : ($extractedVariant ?: null),
            ];
        }
        
        $perProduk = [];
        foreach ($items as $it) {
            $perProduk[$it['product_id']] = ($perProduk[$it['product_id']] ?? 0) + $it['quantity'];
        }
        $errors = array_merge($errors, $this->cekMaxStok($perProduk, $excludePoId));

        if (! $items && ! $errors) {
            $errors[] = 'Minimal satu item produk harus diisi.';
        }

        if ($errors) {
            return ['errors' => $errors];
        }

        return [
            'header' => [
                'supplier_id' => $supplierId,
                'order_date'  => $this->request->getPost('order_date'),
                'notes'       => trim((string) $this->request->getPost('notes')) ?: null,
            ],
            'items' => $items,
        ];
    }

    private function insertItems(int $poId, array $items): void
    {
        $this->items->insertBatch(array_map(static fn ($it) => [
            'purchase_order_id' => $poId,
            'product_id'        => $it['product_id'],
            'quantity'          => $it['quantity'],
            'unit_price'        => $it['unit_price'],
            'notes'             => $it['notes'],
        ], $items));
    }

    private function hitungBatas(int $productId, int $excludePoId = 0): ?array
    {
        $r = db_connect()->query("
            SELECT p.name, p.max_stock,
                COALESCE((SELECT SUM(quantity_change) FROM stock_movements WHERE product_id = p.id), 0) AS stok,
                COALESCE((SELECT SUM(GREATEST(poi.quantity - COALESCE(poi.received_quantity, 0), 0))
                    FROM purchase_order_items poi
                    JOIN purchase_orders po ON po.id = poi.purchase_order_id
                    WHERE poi.product_id = p.id AND po.id <> ?
                      AND po.status IN ('Pending', 'Approved', 'Partially Received')), 0) AS dalam_po,
                GREATEST(
                    COALESCE((SELECT SUM(soi.quantity) FROM sales_order_items soi
                        JOIN sales_orders so ON so.id = soi.sales_order_id
                        WHERE soi.product_id = p.id AND so.status = 'Open'), 0)
                  - COALESCE((SELECT -SUM(sm.quantity_change) FROM stock_movements sm
                        JOIN sales_orders so ON so.id = sm.reference_id
                        WHERE sm.reference_type = 'sales_order' AND so.status = 'Open'
                          AND sm.product_id = p.id), 0)
                , 0) AS permintaan
            FROM products p
            WHERE p.id = ?
        ", [$excludePoId, $productId])->getRowArray();

        if (! $r || (int) $r['max_stock'] <= 0) {
            return null;
        }

        $r['batas'] = max(0, $r['max_stock'] - $r['stok'] - $r['dalam_po'] + $r['permintaan']);

        return $r;
    }

    private function cekMaxStok(array $qtyPerProduk, int $excludePoId = 0): array
    {
        $errors = [];
        foreach ($qtyPerProduk as $productId => $qty) {
            $b = $this->hitungBatas($productId, $excludePoId);
            if ($b && $qty > $b['batas']) {
                $errors[] = "{$b['name']}: qty {$qty} melebihi batas {$b['batas']} "
                    . "(maks {$b['max_stock']}, stok {$b['stok']}, dalam PO {$b['dalam_po']}, permintaan customer {$b['permintaan']}).";
            }
        }

        return $errors;
    }

    private function cekMaxPo(int $poId): array
    {
        $qty = [];
        foreach ($this->items->where('purchase_order_id', $poId)->findAll() as $it) {
            $it  = (array) $it;
            $pid = (int) $it['product_id'];
            $qty[$pid] = ($qty[$pid] ?? 0) + (int) $it['quantity'];
        }

        return $this->cekMaxStok($qty, $poId);
    }
}