<?php

namespace App\Libraries;

use App\Models\ActivityLogModel;

class ActivityLogger
{
    // true jika request ini sudah dicatat controller, supaya tidak dobel
    public static bool $logged = false;

    public static function log(string $action, string $table, $recordId = null, ?array $oldData = null, ?array $newData = null, ?int $userId = null): void
    {
        $userId ??= session()->get('user_id') ?? session()->get('id');

        // Password / token tidak pernah disimpan
        $oldData = $oldData ? self::clean($oldData) : null;
        $newData = $newData ? self::clean($newData) : null;

        try {
            $ok = (new ActivityLogModel())->insert([
                'user_id'    => $userId ?: null, // null = belum login
                'action'     => strtoupper($action),
                'table_name' => $table,
                'record_id'  => is_numeric($recordId) ? (int) $recordId : null,
                'old_data'   => $oldData ? json_encode($oldData, JSON_INVALID_UTF8_SUBSTITUTE) : null,
                'new_data'   => $newData ? json_encode($newData, JSON_INVALID_UTF8_SUBSTITUTE) : null,
            ]);
            if ($ok === false) {
                log_message('error', 'Log aktivitas gagal disimpan: ' . $action . ' ' . $table);
                return;
            }
            self::$logged = true;
        } catch (\Throwable $e) {
            // Gagal mencatat log tidak boleh membuat aplikasi error
            log_message('error', 'Log aktivitas gagal: ' . $e->getMessage());
        }
    }

    public static function clean(array $data): array
    {
        foreach ($data as $key => $value) {
            if (preg_match('/pass|token|csrf|secret|otp|(^|_)pin($|_)/i', (string) $key)) {
                unset($data[$key]);
            } elseif (is_array($value)) {
                $data[$key] = self::clean($value);
            }
        }
        return $data;
    }
}
