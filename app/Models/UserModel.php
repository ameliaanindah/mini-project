<?php

namespace App\Models;

use CodeIgniter\Model;

class UserModel extends Model
{
    protected $table         = 'users';
    protected $primaryKey    = 'id';
    protected $allowedFields = ['username', 'password_hash', 'full_name', 'role_id', 'is_active', 'last_login_at', 'expires_at']; // TAMBAHAN: expires_at
    protected $useTimestamps = false;

    // TAMBAHAN: kedaluwarsa jika tanggalnya sudah lewat. Superadmin (ID 1) dan role Admin permanen.
    public function isExpired(array $user): bool
    {
        if ((int) ($user['id'] ?? 0) === 1) {
            return false;
        }
        if ($this->isAdminRole((int) ($user['role_id'] ?? 0))) {
            return false;
        }
        $exp = $user['expires_at'] ?? null;
        return $exp !== null && $exp !== '' && substr((string) $exp, 0, 10) < date('Y-m-d');
    }

    // TAMBAHAN: cek apakah role_id adalah role Admin
    private function isAdminRole(int $roleId): bool
    {
        static $adminId = null;
        if ($adminId === null) {
            $r = (new RoleModel())->where('LOWER(name)', 'admin')->first();
            $adminId = $r ? (int) $r['id'] : 1;
        }
        return $roleId === $adminId;
    }
}