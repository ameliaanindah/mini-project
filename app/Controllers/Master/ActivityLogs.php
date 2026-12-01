<?php

namespace App\Controllers\Master;

use App\Controllers\BaseController;

class ActivityLogs extends BaseController
{
    public function index()
    {
        $db = db_connect();
        $rows = $db->query("
            SELECT al.*, u.full_name AS user_name
            FROM activity_logs al
            LEFT JOIN users u ON u.id = al.user_id
            ORDER BY al.id DESC
            LIMIT 500
        ")->getResultArray();

        return view('master/activity-logs', [
            'title' => 'Log Aktivitas',
            'rows'  => $rows,
        ]);
    }
}