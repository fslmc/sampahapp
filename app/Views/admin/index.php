<?php

declare(strict_types=1);

/**
 * @var string $pageTitle
 * @var string $activeNav
 * @var array<string, mixed> $appConfig
 * @var array<string, mixed> $user
 * @var array<string, mixed> $summary
 * @var list<array<string, mixed>> $recentBatches
 * @var list<array<string, mixed>> $recentLogs
 * @var array{type: string, message: string}|null $flash
 */

$totals = $summary['totals'] ?? [];
render_admin_header($pageTitle, $activeNav, $appConfig, $user, $flash);
?>

<div class="section-head">
    <div>
        <h1>Ringkasan Panel Admin</h1>
        <p class="updated-at">Kelola pendataan rumah, verifikasi data, impor spreadsheet RW, dan laporan Kelurahan Sukaluyu.</p>
    </div>
    <div style="display:flex;gap:0.5rem;flex-wrap:wrap;">
        <a href="/admin/warga/create" class="btn-primary">+ Tambah Data Rumah</a>
        <a href="/admin/import" class="btn-outline">Impor XLSX</a>
        <a href="/admin/reports" class="btn-outline">Ekspor Laporan</a>
    </div>
</div>

<section class="stats-grid">
    <article class="card stat-card">
        <p class="stat-label">Rumah Aktif Terdata</p>
        <p class="stat-value"><?= e((int) ($totals['totalAktif'] ?? 0)) ?></p>
        <p class="stat-delta trend-neutral"><?= e((int) ($totals['totalKk'] ?? 0)) ?> KK tercatat &middot; <?= e((int) ($totals['totalJiwa'] ?? 0)) ?> jiwa</p>
    </article>
    <article class="card stat-card">
        <p class="stat-label">Persentase Rumah Memilah</p>
        <p class="stat-value"><?= e(number_format((float) ($totals['persenMemilah'] ?? 0), 1)) ?>%</p>
        <p class="stat-delta trend-up"><?= e((int) ($totals['memilah'] ?? 0)) ?> rumah memilah / <?= e((int) ($totals['belumMemilah'] ?? 0)) ?> belum</p>
    </article>
    <article class="card stat-card">
        <p class="stat-label">Data Rumah Perlu Verifikasi</p>
        <p class="stat-value"><?= e((int) ($totals['perluVerifikasi'] ?? 0)) ?></p>
        <p class="stat-delta trend-neutral"><a href="/admin/warga?audit=belum_lengkap" style="text-decoration:underline;">Lihat data belum lengkap →</a></p>
    </article>
    <article class="card stat-card">
        <p class="stat-label">Data Rumah Duplikat &amp; Non-Aktif</p>
        <p class="stat-value"><?= e((int) ($totals['duplikat'] ?? 0) + (int) ($totals['nonAktif'] ?? 0)) ?></p>
        <p class="stat-delta trend-neutral"><a href="/admin/warga?audit=duplikat" style="text-decoration:underline;">Audit duplikat →</a></p>
    </article>
</section>

<section class="dashboard-grid">
    <article class="card panel">
        <div class="panel-header">
            <h2>Riwayat Impor Terakhir</h2>
            <a href="/admin/import" class="updated-at" style="text-decoration:underline;">Kelola impor</a>
        </div>
        <?php if ($recentBatches === []): ?>
            <p class="empty-state">Belum ada batch impor spreadsheet.</p>
        <?php else: ?>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>File</th>
                            <th class="text-right">Masuk</th>
                            <th class="text-right">Peringatan</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentBatches as $b): ?>
                            <tr>
                                <td><?= e($b['nama_file']) ?></td>
                                <td class="text-right"><?= e((int) $b['baris_berhasil']) ?></td>
                                <td class="text-right"><?= e((int) $b['baris_peringatan']) ?></td>
                                <td><span class="pill <?= $b['status'] === 'completed' ? 'pill-success' : 'pill-muted' ?>"><?= e($b['status']) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </article>

    <article class="card panel">
        <div class="panel-header">
            <h2>Aktivitas Audit Terbaru</h2>
            <span class="panel-subtitle">Jejak perubahan data</span>
        </div>
        <?php if ($recentLogs === []): ?>
            <p class="empty-state">Belum ada catatan aktivitas.</p>
        <?php else: ?>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>Waktu</th>
                            <th>Pengguna</th>
                            <th>Aksi</th>
                            <th>Target</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentLogs as $l): ?>
                            <tr>
                                <td><?= e(substr((string) $l['created_at'], 0, 16)) ?></td>
                                <td><?= e($l['username'] ?? '-') ?></td>
                                <td><span class="pill pill-info"><?= e($l['aksi']) ?></span></td>
                                <td><?= e($l['tabel_target']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </article>
</section>

<?php render_site_footer($appConfig); ?>
