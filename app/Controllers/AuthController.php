<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database;
use App\Models\AuditModel;

final class AuthController extends Controller
{
    public function showLogin(): void
    {
        if (Auth::check()) {
            header('Location: /admin');
            exit;
        }

        $this->render('auth.login', [
            'pageTitle' => 'Login Pengurus',
            'activeNav' => 'login',
            'flash' => Auth::pullFlash(),
            'csrfToken' => Auth::csrfToken(),
        ]);
    }

    public function login(): void
    {
        $token = (string) ($_POST['_csrf'] ?? '');
        if (!Auth::verifyCsrf($token)) {
            Auth::flash('error', 'Sesi formulir tidak valid. Silakan coba lagi.');
            header('Location: /login');
            exit;
        }

        $username = trim((string) ($_POST['username'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        if ($username === '' || $password === '') {
            Auth::flash('error', 'Username dan password wajib diisi.');
            header('Location: /login');
            exit;
        }

        try {
            $db = Database::connection();
            $stmt = $db->prepare('SELECT * FROM users WHERE username = ? AND is_active = 1 LIMIT 1');
            $stmt->execute([$username]);
            $user = $stmt->fetch();

            if ($user === false || !password_verify($password, (string) $user['password_hash'])) {
                Auth::flash('error', 'Username atau password salah.');
                header('Location: /login');
                exit;
            }

            $upd = $db->prepare('UPDATE users SET last_login_at = NOW() WHERE id = ?');
            $upd->execute([(int) $user['id']]);

            Auth::login($user);
            (new AuditModel($db))->log((int) $user['id'], 'login', 'users', (int) $user['id']);

            Auth::flash('success', 'Selamat datang, ' . (string) $user['nama'] . '.');
            header('Location: /admin');
            exit;
        } catch (\Throwable $e) {
            Auth::flash('error', 'Gagal menghubungkan ke database: ' . $e->getMessage());
            header('Location: /login');
            exit;
        }
    }

    public function logout(): void
    {
        if (Auth::check()) {
            try {
                (new AuditModel())->log(Auth::id(), 'logout', 'users', Auth::id());
            } catch (\Throwable) {
                // Abaikan error audit saat logout
            }
        }
        Auth::logout();
        Auth::flash('success', 'Anda telah keluar.');
        header('Location: /login');
        exit;
    }
}
