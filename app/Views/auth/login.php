<?php

declare(strict_types=1);

/**
 * @var string $pageTitle
 * @var string $activeNav
 * @var array<string, mixed> $appConfig
 * @var array{type: string, message: string}|null $flash
 * @var string $csrfToken
 */

render_site_header($pageTitle, $activeNav, $appConfig);
?>

<section class="card login-wrap">
    <h1>Login Pengurus</h1>
    <p class="updated-at" style="margin-bottom:1.25rem;">Masuk untuk mengelola pendataan rumah, sarana, impor spreadsheet, dan ekspor laporan Kelurahan/DLH.</p>

    <?php render_flash($flash); ?>

    <form method="post" action="/login">
        <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
        <div class="form-field" style="margin-bottom:0.9rem;">
            <label for="username">Username</label>
            <input id="username" name="username" type="text" class="form-control" required autofocus placeholder="contoh: admin">
        </div>
        <div class="form-field" style="margin-bottom:1.2rem;">
            <label for="password">Password</label>
            <input id="password" name="password" type="password" class="form-control" required placeholder="••••••••">
        </div>
        <button type="submit" class="btn-primary" style="width:100%;">Masuk ke Panel Admin</button>
    </form>

    <div class="helper-box">
        <strong>Akun Demo Awal (hasil <code>database/migrate.php</code>):</strong><br>
        &bull; Super Admin: <code>admin</code> / <code>admin123</code><br>
        &bull; Pengurus RW 04: <code>rw04</code> / <code>rw04123</code><br>
        &bull; Pengurus RT 01: <code>rt01</code> / <code>rt01123</code><br>
        <em>Segera ganti password setelah pengujian.</em>
    </div>
</section>

<?php render_site_footer($appConfig); ?>
