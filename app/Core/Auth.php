<?php

declare(strict_types=1);

namespace App\Core;

final class Auth
{
    private const SESSION_USER_KEY = 'sampahapp_user';
    private const SESSION_CSRF_KEY = 'sampahapp_csrf';
    private const SESSION_FLASH_KEY = 'sampahapp_flash';

    public static function startSession(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }

    /**
     * @param array<string, mixed> $user
     */
    public static function login(array $user): void
    {
        self::startSession();
        session_regenerate_id(true);
        $_SESSION[self::SESSION_USER_KEY] = [
            'id' => (int) $user['id'],
            'nama' => (string) $user['nama'],
            'username' => (string) $user['username'],
            'role' => (string) $user['role'],
            'kelurahan_id' => $user['kelurahan_id'] !== null ? (int) $user['kelurahan_id'] : null,
            'rw_id' => $user['rw_id'] !== null ? (int) $user['rw_id'] : null,
            'rt_id' => $user['rt_id'] !== null ? (int) $user['rt_id'] : null,
        ];
    }

    public static function logout(): void
    {
        self::startSession();
        unset($_SESSION[self::SESSION_USER_KEY]);
        session_regenerate_id(true);
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function user(): ?array
    {
        self::startSession();
        $user = $_SESSION[self::SESSION_USER_KEY] ?? null;
        return is_array($user) ? $user : null;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function id(): ?int
    {
        $user = self::user();
        return $user !== null ? (int) $user['id'] : null;
    }

    public static function role(): ?string
    {
        $user = self::user();
        return $user !== null ? (string) $user['role'] : null;
    }

    /**
     * @param list<string> $allowedRoles
     */
    public static function hasRole(array $allowedRoles): bool
    {
        $role = self::role();
        if ($role === null) {
            return false;
        }
        return in_array($role, $allowedRoles, true);
    }

    public static function isSuperAdmin(): bool
    {
        return self::role() === 'super_admin';
    }

    public static function isSuperOrKelurahan(): bool
    {
        return self::hasRole(['super_admin', 'admin_kelurahan']);
    }

    public static function canManageRw(int $rwId): bool
    {
        $user = self::user();
        if ($user === null) {
            return false;
        }
        if (in_array($user['role'], ['super_admin', 'admin_kelurahan'], true)) {
            return true;
        }
        if ($user['role'] === 'admin_rw') {
            return (int) ($user['rw_id'] ?? 0) === $rwId;
        }
        return false;
    }

    public static function canManageRt(int $rtId, ?int $rwId = null): bool
    {
        $user = self::user();
        if ($user === null) {
            return false;
        }
        if (in_array($user['role'], ['super_admin', 'admin_kelurahan'], true)) {
            return true;
        }
        if ($user['role'] === 'admin_rw' && $rwId !== null) {
            return (int) ($user['rw_id'] ?? 0) === $rwId;
        }
        if ($user['role'] === 'admin_rt') {
            return (int) ($user['rt_id'] ?? 0) === $rtId;
        }
        return false;
    }

    public static function csrfToken(): string
    {
        self::startSession();
        if (!isset($_SESSION[self::SESSION_CSRF_KEY]) || !is_string($_SESSION[self::SESSION_CSRF_KEY])) {
            $_SESSION[self::SESSION_CSRF_KEY] = bin2hex(random_bytes(32));
        }
        return $_SESSION[self::SESSION_CSRF_KEY];
    }

    public static function verifyCsrf(?string $token): bool
    {
        self::startSession();
        $expected = $_SESSION[self::SESSION_CSRF_KEY] ?? '';
        if (!is_string($expected) || $expected === '' || !is_string($token) || $token === '') {
            return false;
        }
        return hash_equals($expected, $token);
    }

    public static function flash(string $type, string $message): void
    {
        self::startSession();
        $_SESSION[self::SESSION_FLASH_KEY] = [
            'type' => $type,
            'message' => $message,
        ];
    }

    /**
     * @return array{type: string, message: string}|null
     */
    public static function pullFlash(): ?array
    {
        self::startSession();
        $flash = $_SESSION[self::SESSION_FLASH_KEY] ?? null;
        unset($_SESSION[self::SESSION_FLASH_KEY]);
        return is_array($flash) ? $flash : null;
    }

    /**
     * @param list<string>|null $allowedRoles
     */
    public static function requireLogin(?array $allowedRoles = null): void
    {
        if (!self::check()) {
            self::flash('error', 'Silakan login terlebih dahulu untuk mengakses halaman admin.');
            header('Location: /login');
            exit;
        }

        if ($allowedRoles !== null && !self::hasRole($allowedRoles)) {
            http_response_code(403);
            echo '<h1>403 Akses Ditolak</h1><p>Anda tidak memiliki izin untuk halaman ini.</p><p><a href="/admin">Kembali ke Panel Admin</a></p>';
            exit;
        }
    }
}
