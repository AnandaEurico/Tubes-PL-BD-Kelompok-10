<?php
class Auth
{
    public static function user(): ?array { return $_SESSION['user'] ?? null; }
    public static function check(): bool { return self::user() !== null; }

    public static function login(array $user): void
    {
        session_regenerate_id(true);
        $_SESSION['user'] = [
            'id_pengguna' => (int)$user['id_pengguna'],
            'id_penitip' => $user['id_penitip'] === null ? null : (int)$user['id_penitip'],
            'nama_pengguna' => $user['nama_pengguna'],
            'username' => $user['username'],
            'peran' => $user['peran'],
        ];
    }

    public static function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
    }

    public static function requireLogin(): void
    {
        if (!self::check()) {
            header('Location: ?page=login');
            exit;
        }
    }

    public static function can(string $action): bool
    {
        $role = self::user()['peran'] ?? '';
        $rules = [
            'Super Admin' => ['dashboard','gedung','penitip','pengguna','produk','stok','penjualan','pencairan','laporan'],
            'Admin' => ['dashboard','gedung','penitip','pengguna','produk','stok','penjualan','pencairan','laporan'],
            'Penjaga Kantin' => ['dashboard','produk','stok','penjualan','laporan'],
            'Penitip/Supplier' => ['dashboard','produk_milik','pencairan_milik','laporan_milik'],
        ];
        return in_array($action, $rules[$role] ?? [], true);
    }

    public static function authorize(string $action): void
    {
        if (!self::can($action)) {
            http_response_code(403);
            exit('Akses ditolak. Peran akun tidak memiliki izin untuk halaman ini.');
        }
    }
}
