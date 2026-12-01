<?php

namespace App\Libraries;

use App\Models\ActivityLogModel;

class ActivityLogger
{
    public static function log(string $action, string $table, int $recordId, ?array $oldData = null, ?array $newData = null): void
    {
        $userId = session()->get('user_id') ?? session()->get('id') ?? 1;

        $model = new ActivityLogModel();
        $model->insert([
            'user_id'    => $userId,
            'action'     => strtoupper($action),
            'table_name' => $table,
            'record_id'  => $recordId,
            'old_data'   => $oldData ? json_encode($oldData) : null,
            'new_data'   => $newData ? json_encode($newData) : null,
        ]);
    }
}