<?php

namespace App\Controllers\Master;

use App\Controllers\BaseController;

class ActivityLogs extends BaseController
{
    private const PER_PAGE = 50;

    private const TABS = ['master' => 'Data Master', 'transaksi' => 'Transaksi', 'keamanan' => 'Keamanan'];

    // Kondisi SQL untuk tiap tab (nilai tetap, bukan dari input user)
    private function tabCondition(string $tab): string
    {
        $keamanan = "(al.table_name = 'auth' OR al.action IN
            ('LOGIN', 'LOGIN_GAGAL', 'LOGOUT', 'OTORISASI', 'OTORISASI_GAGAL', 'AKSES_DITOLAK'))";
        $master = "(al.table_name IN ('users', 'roles', 'products', 'units', 'categories', 'suppliers', 'customers', 'warehouses')
            OR al.table_name LIKE 'master/%')";

        $kondisi = [
            'keamanan'  => $keamanan,
            'master'    => "NOT $keamanan AND $master",
            'transaksi' => "NOT $keamanan AND NOT $master", // transaksi dan aktivitas lainnya
        ][$tab];

        // Log buka halaman tidak ditampilkan
        return "al.action <> 'VIEW' AND $kondisi";
    }

    public function index()
    {
        $db     = db_connect();
        $userId = (int) $this->request->getGet('user_id');
        $action = (string) $this->request->getGet('action');

        $tab    = (string) $this->request->getGet('tab');
        $tab    = isset(self::TABS[$tab]) ? $tab : 'master';

        $tabWhere = $this->tabCondition($tab);
        $where    = $tabWhere;
        $bind  = [];
        if ($userId) {
            $where .= ' AND al.user_id = ?';
            $bind[] = $userId;
        }
        if ($action !== '') {
            $where .= ' AND al.action = ?';
            $bind[] = $action;
        }

        $total = (int) $db->query("SELECT COUNT(*) AS n FROM activity_logs al WHERE $where", $bind)->getRowArray()['n'];
        $pages = max(1, (int) ceil($total / self::PER_PAGE));
        $page  = min(max(1, (int) $this->request->getGet('page')), $pages);

        $rows = $db->query("
            SELECT al.*, COALESCE(u.full_name, 'Tidak diketahui') AS user_name
            FROM activity_logs al
            LEFT JOIN users u ON u.id = al.user_id
            WHERE $where
            ORDER BY al.id DESC
            LIMIT ? OFFSET ?
        ", array_merge($bind, [self::PER_PAGE, ($page - 1) * self::PER_PAGE]))->getResultArray();

        return view('master/activity-logs', [
            'title'   => 'Log Aktivitas',
            'rows'    => $rows,
            'users'   => $db->query('SELECT id, full_name FROM users ORDER BY full_name')->getResultArray(),
            'actions' => $db->query("SELECT DISTINCT al.action FROM activity_logs al WHERE $tabWhere ORDER BY al.action")->getResultArray(),
            'tabs'    => self::TABS,
            'tab'     => $tab,
            'userId'  => $userId,
            'action'  => $action,
            'page'    => $page,
            'pages'   => $pages,
            'total'   => $total,
        ]);
    }
}
