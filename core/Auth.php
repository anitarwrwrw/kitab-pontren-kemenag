<?php
session_start();

class Auth {
    public static function user() {
        return $_SESSION['user'] ?? null;
    }

    public static function check() {
        return isset($_SESSION['user']);
    }

    public static function role() {
        return $_SESSION['user']['role'] ?? null;
    }

    public static function login($user) {
        $_SESSION['user'] = [
            'id' => $user['id'],
            'nama' => $user['nama'],
            'username' => $user['username'],
            'role' => $user['role'],
            'lembaga_id' => $user['lembaga_id'],
            'kecamatan_id' => $user['kecamatan_id']
        ];
    }

    public static function logout() {
        unset($_SESSION['user']);
        session_destroy();
    }

    public static function requireRole($allowedRoles = []) {
        if (!self::check()) {
            header("Location: index.php?page=login");
            exit;
        }

        if (!empty($allowedRoles) && !in_array(self::role(), $allowedRoles)) {
            http_response_code(403);
            die("Akses Ditolak: Anda tidak memiliki wewenang untuk halaman ini.");
        }
    }
}
