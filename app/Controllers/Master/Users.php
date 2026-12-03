<?php

namespace App\Controllers\Master;

use App\Controllers\BaseController;
use App\Models\UserModel;
use App\Models\RoleModel;
use App\Libraries\ActivityLogger;

class Users extends BaseController
{
    private UserModel $m;

    public function __construct()
    {
        $this->m = new UserModel();
    }

    // ID user yang sedang login
    private function currentUserId(): int
    {
        $s  = session();
        $id = $s->get('user_id')
            ?? $s->get('id')
            ?? $s->get('userId')
            ?? ($s->get('user')['id'] ?? null);

        return (int) ($id ?? 0);
    }

    private function adminRoleId(): int
    {
        $adminRole = (new RoleModel())->where('LOWER(name)', 'admin')->first();
        return $adminRole ? (int) $adminRole['id'] : 1;
    }

    // Cek apakah yang sedang login adalah Admin
    private function isLoginAdmin(): bool
    {
        $role = session()->get('role_name') ?? session()->get('role');
        return strtolower((string) $role) === 'admin';
    }

    private function backWithError(string $message)
    {
        return redirect()->to('master/users')->with('error', $message);
    }

    // PostgreSQL mengembalikan boolean sebagai 't' / 'f'
    private function toBool($value): bool
    {
        return in_array($value, [true, 't', 'true', 1, '1'], true);
    }

    /**
     * User dianggap ONLINE jika catatan login/logout terakhirnya adalah LOGIN
     * dan waktunya belum lewat 2 jam (perkiraan masa berlaku session).
     *
     * SESUAIKAN nama tabel, kolom, dan nilai aksi dengan tabel log kamu.
     */
    private function isOnline(int $id): bool
    {
        $table     = 'activity_logs';
        $colUser   = 'user_id';
        $colAction = 'action';
        $colTime   = 'created_at';

        $last = \Config\Database::connect()->table($table)
            ->select("{$colAction} AS act, {$colTime} AS waktu")
            ->where($colUser, $id)
            ->whereIn($colAction, ['LOGIN', 'LOGOUT'])
            ->orderBy($colTime, 'DESC')
            ->limit(1)
            ->get()
            ->getRowArray();

        if (! $last || strtoupper((string) $last['act']) !== 'LOGIN') {
            return false;
        }

        return strtotime($last['waktu']) > time() - 7200;
    }

    public function index()
    {
        // Tampilkan semua user (termasuk Admin lain), kecuali Superadmin (ID 1)
        $rows = $this->m
            ->select('users.*, roles.name as role_name')
            ->join('roles', 'roles.id = users.role_id')
            ->where('users.id !=', 1) // Sembunyikan Superadmin (ID 1)
            ->orderBy('users.full_name')
            ->findAll();

        $roleModel = new RoleModel();
        if (! $this->isLoginAdmin()) {
            // Jika bukan Admin, sembunyikan role Admin
            $roleModel->where('LOWER(name) !=', 'admin');
        }
        $roles = $roleModel->orderBy('name')->findAll();

        return view('master/users', [
            'title'        => 'Kelola Pengguna',
            'rows'         => $rows,
            'roles'        => $roles,
            'adminRoleId'  => $this->adminRoleId(),
            'currentId'    => $this->currentUserId(),
            'isLoginAdmin' => $this->isLoginAdmin(),
            'newId'        => session()->getFlashdata('new_id'),
        ]);
    }

    public function store()
    {
        // Validasi dengan minimal password 8 karakter
        if (! $this->validate([
            'username'   => "required|is_unique[users.username]|regex_match[/^[^']+$/]",
            'full_name'  => "required|regex_match[/^[^']+$/]",
            'role_id'    => 'required|is_natural_no_zero',
            'password'   => 'required|min_length[8]',
            'expires_at' => 'permit_empty|valid_date[Y-m-d]', // TAMBAHAN
        ], [
            'username'   => ['regex_match' => "Username tidak boleh mengandung petik tunggal (')"],
            'full_name'  => ['regex_match' => "Nama tidak boleh mengandung petik tunggal (')"],
            'password'   => ['min_length' => 'Password minimal 8 karakter.'],
            'expires_at' => ['valid_date' => 'Format tanggal kedaluwarsa tidak valid.'], // TAMBAHAN
        ])) {
            return redirect()->back()->withInput()->with('error', implode(' ', $this->validator->getErrors()));
        }

        // Hanya Admin yang boleh menambah akun Admin
        if ((int) $this->request->getPost('role_id') === $this->adminRoleId() && ! $this->isLoginAdmin()) {
            return $this->backWithError('Hanya Admin yang dapat menambah akun Admin.');
        }

        // TAMBAHAN: masa berlaku akun, kosong berarti tanpa batas
        $expiresAt = $this->request->getPost('expires_at') ?: null;

        // TAMBAHAN: role Admin permanen, tidak ada masa berlaku
        if ((int) $this->request->getPost('role_id') === $this->adminRoleId()) {
            $expiresAt = null;
        }

        if ($expiresAt !== null && $expiresAt < date('Y-m-d')) {
            return $this->backWithError('Tanggal kedaluwarsa tidak boleh di masa lalu.');
        }

        $data = [
            'username'      => $this->request->getPost('username'),
            'full_name'     => $this->request->getPost('full_name'),
            'role_id'       => $this->request->getPost('role_id'),
            'password_hash' => password_hash($this->request->getPost('password'), PASSWORD_DEFAULT),
            'is_active'     => true,
            'expires_at'    => $expiresAt, // TAMBAHAN
        ];

        $this->m->save($data);
        $newId = $this->m->getInsertID();

        $logData = $data; unset($logData['password_hash']);
        ActivityLogger::log('CREATE', 'users', $newId, null, $logData);

        return redirect()->to('master/users')
            ->with('success', 'User berhasil ditambahkan.')
            ->with('new_id', $newId);
    }

    public function update($id)
    {
        $user = $this->m->find($id);
        if (! $user) {
            return redirect()->back()->with('error', 'User tidak ditemukan.');
        }

        // Proteksi: Superadmin (ID 1)
        if ((int) $id === 1) {
            return $this->backWithError('Akun Superadmin tidak dapat diubah.');
        }

        $isSelf        = (int) $id === $this->currentUserId();
        $isTargetAdmin = (int) $user['role_id'] === $this->adminRoleId();

        // Proteksi: akun Admin hanya boleh diubah oleh Admin
        if ($isTargetAdmin && ! $this->isLoginAdmin()) {
            return $this->backWithError('Hanya Admin yang dapat mengubah akun Admin.');
        }

        $rules = [
            'username'   => "required|is_unique[users.username,id,{$id}]|regex_match[/^[^']+$/]",
            'full_name'  => "required|regex_match[/^[^']+$/]",
            'expires_at' => 'permit_empty|valid_date[Y-m-d]', // TAMBAHAN
        ];

        // Role akun Admin terkunci, jadi tidak perlu divalidasi
        if (! $isTargetAdmin && ! $isSelf) {
            $rules['role_id'] = 'required|is_natural_no_zero';
        }

        $password = $this->request->getPost('password');
        if (! empty($password)) {
            $rules['password'] = 'min_length[8]';
        }

        if (! $this->validate($rules, [
            'password'   => ['min_length' => 'Password minimal 8 karakter.'],
            'expires_at' => ['valid_date' => 'Format tanggal kedaluwarsa tidak valid.'], // TAMBAHAN
        ])) {
            return redirect()->back()->withInput()->with('error', implode(' ', $this->validator->getErrors()));
        }

        // Akun Admin (dan akun sendiri): role selalu memakai role lama
        $roleId = ($isTargetAdmin || $isSelf) ? (int) $user['role_id'] : (int) $this->request->getPost('role_id');

        // Proteksi: user non-Admin tidak bisa dijadikan Admin lewat edit
        if (! $isTargetAdmin && $roleId === $this->adminRoleId()) {
            return $this->backWithError('Role user lain tidak dapat diubah menjadi Admin.');
        }

        // TAMBAHAN: masa berlaku akun, kosong berarti tanpa batas.
        // Tanggal lampau hanya ditolak jika berbeda dari yang tersimpan, supaya akun
        // yang sudah kedaluwarsa tetap bisa diedit datanya tanpa mengubah tanggal.
        $expiresAt = $this->request->getPost('expires_at') ?: null;
        $oldExpiry = $user['expires_at'] ?? null;

        // TAMBAHAN: role Admin permanen, tidak ada masa berlaku
        if ($isTargetAdmin) {
            $expiresAt = null;
        }

        if (! $isSelf && $expiresAt !== null && $expiresAt < date('Y-m-d') && $expiresAt !== $oldExpiry) {
            return $this->backWithError('Tanggal kedaluwarsa tidak boleh di masa lalu.');
        }

        $data = [
            'username'  => $this->request->getPost('username'),
            'full_name' => $this->request->getPost('full_name'),
            'role_id'   => $roleId,
        ];

        // TAMBAHAN: masa berlaku akun sendiri tidak bisa diubah (mencegah admin mengunci dirinya)
        if (! $isSelf) {
            $data['expires_at'] = $expiresAt;
        }

        if (! empty($password)) {
            $data['password_hash'] = password_hash($password, PASSWORD_DEFAULT);
        }

        $this->m->update($id, $data);

        $oldLog = $user; unset($oldLog['password_hash']);
        $newLog = $data; unset($newLog['password_hash']);
        if (! empty($password)) {
            $newLog['ganti_sandi'] = true;
        }
        ActivityLogger::log('UPDATE', 'users', $id, $oldLog, $newLog);

        // Perbarui nama di sesi jika mengedit akun sendiri
        if ($isSelf) {
            foreach (['username', 'full_name'] as $key) {
                if (session()->has($key)) {
                    session()->set($key, $data[$key]);
                }
            }
        }

        return redirect()->to('master/users')
            ->with('success', 'User berhasil diperbarui.')
            ->with('new_id', $id);
    }

    public function delete($id)
    {
        $user = $this->m->find($id);
        if (! $user) {
            return redirect()->to('master/users')->with('error', 'User tidak ditemukan.');
        }

        // Proteksi: Superadmin (ID 1)
        if ((int) $id === 1) {
            return $this->backWithError('Akun Superadmin tidak dapat dihapus.');
        }

        $currentId = $this->currentUserId();

        // Proteksi: Cegah hapus diri sendiri
        if ($currentId === 0 || $currentId === (int) $id) {
            return $this->backWithError('Anda tidak bisa menghapus akun yang sedang dipakai.');
        }

        // Proteksi: user lain yang sedang login tidak bisa dihapus
        if ($this->isOnline((int) $id)) {
            return $this->backWithError("User \"{$user['username']}\" sedang login, tidak bisa dihapus.");
        }

        // Proteksi: akun Admin hanya boleh dihapus oleh Admin
        if ((int) $user['role_id'] === $this->adminRoleId() && ! $this->isLoginAdmin()) {
            return $this->backWithError('Hanya Admin yang dapat menghapus akun Admin.');
        }

        // Proteksi: Minimal 1 User per Role
        $roleId      = (int) $user['role_id'];
        $countInRole = $this->m->where('role_id', $roleId)->countAllResults();

        if ($countInRole <= 1) {
            $roleName = (new RoleModel())->find($roleId)['name'] ?? 'ini';
            return redirect()->to('master/users')
                ->with('error', "User ini adalah satu-satunya di Role \"{$roleName}\". Minimal harus ada 1 user di setiap role.");
        }

        try {
            if (! $this->m->delete($id)) {
                return $this->backWithError("User \"{$user['username']}\" tidak dapat dihapus karena terhubung dengan data lain.");
            }

            $logUser = $user; unset($logUser['password_hash']);
            ActivityLogger::log('DELETE', 'users', $id, $logUser, null);
        } catch (\Throwable $e) {
            return redirect()->to('master/users')->with('error', "User \"{$user['username']}\" tidak dapat dihapus karena terhubung dengan data lain.");
        }

        return redirect()->to('master/users')->with('success', "User \"{$user['username']}\" berhasil dihapus permanen.");
    }

    public function toggle($id)
    {
        $user = $this->m->find($id);

        if (! $user) {
            return $this->backWithError('User tidak ditemukan.');
        }

        // Proteksi: Superadmin (ID 1)
        if ((int) $id === 1) {
            return $this->backWithError('Status akun Superadmin tidak dapat diubah.');
        }

        $currentId = $this->currentUserId();

        // Proteksi: Cegah menonaktifkan diri sendiri
        if ($currentId === 0 || $currentId === (int) $id) {
            return $this->backWithError('Anda tidak bisa menonaktifkan akun yang sedang dipakai.');
        }

        // Proteksi: user lain yang sedang login tidak bisa dinonaktifkan
        // (mengaktifkan kembali akun yang sudah nonaktif tetap diizinkan)
        if ($this->toBool($user['is_active']) && $this->isOnline((int) $id)) {
            return $this->backWithError("User \"{$user['username']}\" sedang login, tidak bisa dinonaktifkan.");
        }

        // Proteksi: status akun Admin hanya boleh diubah oleh Admin
        if ((int) $user['role_id'] === $this->adminRoleId() && ! $this->isLoginAdmin()) {
            return $this->backWithError('Hanya Admin yang dapat mengubah status akun Admin.');
        }

        \Config\Database::connect()->query(
            'UPDATE users SET is_active = NOT is_active WHERE id = ?',
            [$id]
        );

        $after = $this->m->find($id);
        if ($after) {
            ActivityLogger::log('TOGGLE', 'users', $id, ['is_active' => $user['is_active'] ?? null], [
                'is_active'  => $after['is_active'],
                'keterangan' => 'Mengubah status ' . ($after['full_name'] ?? $after['username'] ?? $id),
            ]);
        }

        return redirect()->to('master/users')
            ->with('success', 'Status user diubah.')
            ->with('new_id', $id);
    }
}