<?php

namespace App\Filters;

use App\Libraries\ActivityLogger;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Mencatat aktivitas dari semua halaman secara otomatis.
 * Pencatatan dijalankan di akhir request (shutdown), jadi tetap tercatat
 * walaupun request dihentikan filter lain atau berakhir dengan error.
 */
class ActivityTrail implements FilterInterface
{
    // Ubah ke true jika buka halaman juga mau dicatat
    private const LOG_PAGE_VIEW = false;

    private const VERBS = [
        'store' => 'CREATE', 'create' => 'CREATE', 'update' => 'UPDATE', 'save' => 'UPDATE',
        'delete' => 'DELETE', 'toggle' => 'TOGGLE', 'submit' => 'SUBMIT',
        'approve' => 'APPROVE', 'reject' => 'REJECT', 'cancel' => 'CANCEL',
    ];

    public function before(RequestInterface $request, $arguments = null)
    {
        if (is_cli()) {
            return;
        }

        $method = strtoupper($request->getMethod());
        $path   = trim($request->getUri()->getPath(), '/');
        $path   = trim(preg_replace('#^.*?index\.php#', '', $path), '/');

        if ($method === 'OPTIONS' || $method === 'HEAD' || preg_match('#debugbar|favicon|\.(css|js|map|png|jpe?g|svg|ico|woff2?)$#i', $path)) {
            return;
        }

        // Simpan identitas SEBELUM controller jalan (penting untuk logout)
        $userId   = session()->get('user_id');
        $username = session()->get('username') ?? session()->get('full_name');
        $post     = $method === 'GET' ? [] : (array) $request->getPost();
        $query    = (array) $request->getGet();
        $ip       = $request->getIPAddress();

        register_shutdown_function(static function () use ($method, $path, $userId, $username, $post, $query, $ip) {
            try {
                self::record($method, $path, $userId, $username, $post, $query, $ip);
            } catch (\Throwable $e) {
                log_message('error', 'ActivityTrail: ' . $e->getMessage());
            }
        });
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }

    private static function record(string $method, string $path, $userId, $username, array $post, array $query, string $ip): void
    {
        $afterId  = $_SESSION['user_id'] ?? null;
        $status   = http_response_code() ?: 200;
        $error    = self::newFlash('error') ?? self::newFlash('errors');
        $success  = self::newFlash('success');
        $segments = $path === '' ? [] : explode('/', $path);

        $info = ['url' => '/' . $path, 'metode' => $method, 'ip' => $ip];
        if ($error !== null) {
            $info['pesan'] = $error;
        } elseif ($success !== null) {
            $info['pesan'] = $success;
        }

        $log = static function (string $action, string $module, $recordId = null, array $extra = [], $uid = null) use ($info) {
            ActivityLogger::log($action, $module, $recordId, null, $info + $extra, $uid ? (int) $uid : null);
        };

        // 1. Logout
        if ($userId && preg_match('#(^|/)(logout|signout|keluar)($|/)#i', $path)) {
            $log('LOGOUT', 'auth', $userId, ['username' => $username], $userId);
            return;
        }

        // 2. Login berhasil
        if (! $userId && $afterId) {
            $log('LOGIN', 'auth', $afterId, ['username' => $_SESSION['username'] ?? $post['username'] ?? null], $afterId);
            return;
        }

        // 3. Login gagal
        if (! $userId && $method === 'POST' && preg_match('#login|auth|signin|masuk#i', $path)) {
            $log('LOGIN_GAGAL', 'auth', null, ['input' => $post]);
            return;
        }

        // Sudah dicatat detail oleh controller
        if (ActivityLogger::$logged) {
            return;
        }

        $numbers  = array_values(array_filter($segments, 'ctype_digit'));
        $words    = array_values(array_filter($segments, static fn ($s) => ! ctype_digit($s)));
        $recordId = $numbers[0] ?? null;
        $module   = implode('/', array_diff($words, array_keys(self::VERBS), ['new'])) ?: 'dashboard';
        $module   = substr($module, 0, 100);
        $extra    = array_filter(['username' => $username, 'input' => $post, 'filter' => $query]);

        // 4. Akses ditolak / halaman tidak ada / error server
        if (in_array($status, [401, 403], true)) {
            $log('AKSES_DITOLAK', $module, $recordId, $extra, $userId);
            return;
        }
        if ($status >= 400) {
            $log($status === 404 ? 'TIDAK_DITEMUKAN' : 'ERROR', $module, $recordId, $extra + ['kode' => $status], $userId);
            return;
        }

        // 5. Aksi ditolak oleh aplikasi (ada pesan error)
        if ($error !== null) {
            $ditolak = ! $userId || preg_match('#akses|berhak|izin|login dulu#i', $error);
            $log($ditolak ? 'AKSES_DITOLAK' : 'GAGAL', $module, $recordId, $extra, $userId);
            return;
        }

        // 6. Cari jenis aksi dari URL
        $action = null;
        foreach (array_reverse($words) as $word) {
            if (isset(self::VERBS[$word])) {
                $action = self::VERBS[$word];
                break;
            }
        }

        if ($method === 'GET') {
            if (preg_match('#export|print|cetak|pdf|excel|csv|download|unduh#i', $path)) {
                $log('EXPORT', $module, $recordId, $extra, $userId);
            } elseif (in_array($action, ['DELETE', 'TOGGLE', 'SUBMIT', 'APPROVE', 'REJECT', 'CANCEL'], true)) {
                $log($action, $module, $recordId, $extra, $userId);
            } elseif (self::LOG_PAGE_VIEW && $userId) {
                $log('VIEW', $module, $recordId, $extra, $userId);
            }
            return;
        }

        if ($action === null) {
            if ($method === 'DELETE') {
                $action = 'DELETE';
            } elseif (preg_match('#auth|verify|otorisasi#i', $path)) {
                $action = 'OTORISASI';
            } elseif ($recordId !== null || in_array($method, ['PUT', 'PATCH'], true)) {
                $action = 'UPDATE';
            } else {
                $action = 'CREATE';
            }
        }

        // ID data baru diambil dari alamat redirect, mis. sales/orders/12
        if ($action === 'CREATE' && $recordId === null) {
            foreach (headers_list() as $header) {
                if (preg_match('#^Location:.*/(\d+)/?$#i', $header, $m)) {
                    $recordId = $m[1];
                }
            }
        }

        $log($action, $module, $recordId, $extra, $userId);
    }

    // Ambil flashdata yang dibuat pada request ini saja
    private static function newFlash(string $key): ?string
    {
        if (($_SESSION['__ci_vars'][$key] ?? null) !== 'new' || empty($_SESSION[$key])) {
            return null;
        }
        $value = $_SESSION[$key];

        return is_array($value) ? implode(' ', array_filter($value, 'is_scalar')) : (string) $value;
    }
}
