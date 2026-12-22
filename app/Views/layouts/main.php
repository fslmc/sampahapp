<?php

declare(strict_types=1);

use App\Core\Auth;

if (!function_exists('e')) {
    /**
     * Escape output for safe HTML rendering.
     */
    function e(string|int|float|null $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (!function_exists('render_flash')) {
    /**
     * @param array{type: string, message: string}|null $flash
     */
    function render_flash(?array $flash): void
    {
        if ($flash === null || empty($flash['message'])) {
            return;
        }
        $type = ($flash['type'] ?? 'info') === 'error' ? 'error' : 'success';
        echo '<div class="alert alert-' . e($type) . '" role="alert">' . e($flash['message']) . '</div>';
    }
}

if (!function_exists('render_site_header')) {
    /**
     * Render document head, site navbar, and opening main wrapper.
     *
     * @param array<string, mixed> $config
     */
    function render_site_header(string $title = '', string $activeNav = 'dashboard', array $config = []): void
    {
        $appName = (string) ($config['name'] ?? 'SampahApp');
        $tagline = (string) ($config['tagline'] ?? 'SIM Pengelolaan Sampah Sukaluyu');
        $baseUrl = rtrim((string) ($config['base_url'] ?? ''), '/');
        $navItems = is_array($config['nav'] ?? null) ? $config['nav'] : [
            ['key' => 'dashboard', 'label' => 'Dashboard', 'href' => '/'],
        ];
        $isLoggedIn = Auth::check();
        $fullTitle = $title !== '' ? "{$title} — {$appName}" : $appName;
        ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="<?= e($tagline) ?>">
    <title><?= e($fullTitle) ?></title>
    <link rel="stylesheet" href="<?= e($baseUrl) ?>/assets/css/style.css">
</head>
<body>
<header class="site-header">
    <div class="container navbar">
        <a class="brand" href="<?= e($baseUrl) ?>/" aria-label="<?= e($appName) ?> Beranda">
            <span class="brand-mark" aria-hidden="true">♻</span>
            <span class="brand-text">
                <strong><?= e($appName) ?></strong>
                <small><?= e($tagline) ?></small>
            </span>
        </a>

        <button
            type="button"
            class="nav-toggle"
            aria-label="Buka menu navigasi"
            aria-expanded="false"
            aria-controls="site-nav"
            data-nav-toggle
        >
            <span></span>
            <span></span>
            <span></span>
        </button>

        <nav id="site-nav" class="site-nav" aria-label="Navigasi utama" data-nav-menu>
            <ul class="nav-list">
                <?php foreach ($navItems as $item): ?>
                    <?php
                    $key = (string) ($item['key'] ?? '');
                    $label = (string) ($item['label'] ?? '');
                    $href = (string) ($item['href'] ?? '/');
                    $isActive = $key === $activeNav;
                    ?>
                    <li>
                        <a
                            href="<?= e($baseUrl . $href) ?>"
                            class="nav-link<?= $isActive ? ' is-active' : '' ?>"
                            <?= $isActive ? 'aria-current="page"' : '' ?>
                        >
                            <?= e($label) ?>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
            <?php if ($isLoggedIn): ?>
                <a href="<?= e($baseUrl) ?>/admin" class="nav-status">Panel Admin</a>
            <?php else: ?>
                <a href="<?= e($baseUrl) ?>/login" class="btn-outline btn-sm">Login Pengurus</a>
            <?php endif; ?>
        </nav>
    </div>
</header>
<main class="site-main">
    <div class="container">
        <?php
    }
}

if (!function_exists('render_admin_header')) {
    /**
     * Render header + submenu khusus halaman admin pengurus.
     *
     * @param array<string, mixed> $config
     * @param array<string, mixed> $user
     * @param array{type: string, message: string}|null $flash
     */
    function render_admin_header(string $title, string $activeNav, array $config, array $user, ?array $flash = null): void
    {
        $role = (string) ($user['role'] ?? 'admin_rt');
        $canRwUp = in_array($role, ['super_admin', 'admin_kelurahan', 'admin_rw'], true);
        $canKelUp = in_array($role, ['super_admin', 'admin_kelurahan'], true);
        $baseUrl = rtrim((string) ($config['base_url'] ?? ''), '/');

        render_site_header($title, $activeNav, $config);

        $menu = [
            ['key' => 'admin', 'label' => 'Ringkasan', 'href' => '/admin', 'show' => true],
            ['key' => 'admin_warga', 'label' => 'Data Rumah', 'href' => '/admin/warga', 'show' => true],
            ['key' => 'admin_sarana', 'label' => 'Sarana Organik', 'href' => '/admin/sarana', 'show' => true],
            ['key' => 'admin_usaha', 'label' => 'Usaha & Kost', 'href' => '/admin/usaha', 'show' => true],
            ['key' => 'admin_timbulan', 'label' => 'Timbulan', 'href' => '/admin/timbulan', 'show' => true],
            ['key' => 'admin_import', 'label' => 'Impor XLSX', 'href' => '/admin/import', 'show' => $canRwUp],
            ['key' => 'admin_reports', 'label' => 'Laporan', 'href' => '/admin/reports', 'show' => true],
            ['key' => 'admin_wilayah', 'label' => 'Wilayah', 'href' => '/admin/wilayah', 'show' => true],
            ['key' => 'admin_jadwal', 'label' => 'Jadwal Angkut', 'href' => '/admin/jadwal', 'show' => $canRwUp],
            ['key' => 'admin_users', 'label' => 'Akun', 'href' => '/admin/users', 'show' => $canKelUp],
        ];
        ?>
        <div class="admin-bar card">
            <div class="admin-bar-tabs">
                <?php foreach ($menu as $item): ?>
                    <?php if (!$item['show']) { continue; } ?>
                    <a
                        href="<?= e($baseUrl . $item['href']) ?>"
                        class="admin-tab<?= $item['key'] === $activeNav ? ' is-active' : '' ?>"
                    ><?= e($item['label']) ?></a>
                <?php endforeach; ?>
            </div>
            <div class="admin-bar-user">
                <span class="pill pill-muted"><?= e($user['nama'] ?? 'Admin') ?> (<?= e($role) ?>)</span>
                <form method="post" action="<?= e($baseUrl) ?>/logout" style="display:inline;">
                    <button type="submit" class="btn-outline btn-sm">Keluar</button>
                </form>
            </div>
        </div>
        <?php render_flash($flash); ?>
        <?php
    }
}

if (!function_exists('render_site_footer')) {
    /**
     * Render closing main wrapper, site footer, and page scripts.
     *
     * @param array<string, mixed> $config
     */
    function render_site_footer(array $config = []): void
    {
        $appName = (string) ($config['name'] ?? 'SampahApp');
        $version = (string) ($config['version'] ?? '1.0.0');
        $wilayah = (string) ($config['wilayah_default'] ?? 'Kelurahan Sukaluyu');
        $baseUrl = rtrim((string) ($config['base_url'] ?? ''), '/');
        $year = date('Y');
        ?>
    </div>
</main>
<footer class="site-footer">
    <div class="container footer-inner">
        <p>&copy; <?= e($year) ?> <?= e($appName) ?> &middot; <?= e($wilayah) ?>.</p>
        <p class="footer-meta">Versi <?= e($version) ?> &middot; Proyek KKN Tematik Sampah</p>
    </div>
</footer>
<script src="<?= e($baseUrl) ?>/assets/js/app.js" defer></script>
</body>
</html>
        <?php
    }
}
