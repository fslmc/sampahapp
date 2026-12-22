<?php

declare(strict_types=1);

/**
 * @var string $pageTitle
 * @var string $activeNav
 * @var array<string, mixed> $summary
 * @var array<string, mixed> $appConfig
 */

$dbConnected = (bool) ($summary['dbConnected'] ?? false);
$totals = $summary['totals'] ?? [];
$rekapRt = $summary['rekapRt'] ?? [];
$saranaWarga = $summary['saranaWarga'] ?? [];
$saranaKomunal = $summary['saranaKomunal'] ?? [];
$usahaSummary = $summary['usahaSummary'] ?? [];
$jadwalAngkut = $summary['jadwalAngkut'] ?? [];
$timbulan = $summary['timbulanTotal'] ?? ['organik' => 0, 'anorganik' => 0, 'residu' => 0, 'total' => 0];
$rwList = $summary['rwList'] ?? [];
$rtList = $summary['rtList'] ?? [];
$filters = $summary['filters'] ?? ['rw_id' => null, 'rt_id' => null];
$lastUpdated = (string) ($summary['lastUpdated'] ?? '');

$totalNonOrg = max(1, (int) ($totals['sedekah'] ?? 0) + (int) ($totals['bankSampah'] ?? 0));
$persenSedekah = (int) round((((int) ($totals['sedekah'] ?? 0)) / $totalNonOrg) * 100);
$persenBank = (int) round((((int) ($totals['bankSampah'] ?? 0)) / $totalNonOrg) * 100);

render_site_header($pageTitle, $activeNav, $appConfig);
?>

<section class="page-hero">
    <div class="hero-meta">
        <span class="badge <?= $dbConnected ? 'pill-success' : 'badge-demo' ?>">
            <?= $dbConnected ? 'Data Agregat Publik (MySQL)' : 'Database Belum Terhubung' ?>
        </span>
        <span class="updated-at">Diperbarui: <?= e($lastUpdated) ?></span>
    </div>
    <h1>Dashboard Pengelolaan Sampah Sukaluyu</h1>
    <p class="lead">
        Ringkasan pendataan rumah untuk pemilahan sampah mandiri, sarana pengolahan organik, dan jadwal pengangkutan tingkat RW/RT.
        Angka partisipasi menunjukkan jumlah rumah; rincian KK dan jiwa ditampilkan sebagai informasi tambahan. Data identitas rumah dilindungi dan hanya dapat diakses oleh pengurus terdaftar.
    </p>
</section>

<?php if (!$dbConnected): ?>
    <div class="alert alert-error">
        Koneksi database belum aktif: <?= e((string) ($summary['dbError'] ?? 'Periksa konfigurasi .env dan layanan MySQL.')) ?>
    </div>
<?php endif; ?>

<form method="get" action="/" class="card filter-bar">
    <div class="form-field">
        <label for="f_rw">Filter RW</label>
        <select id="f_rw" name="rw_id" class="form-control">
            <option value="">Semua RW</option>
            <?php foreach ($rwList as $rw): ?>
                <option value="<?= e((int) $rw['id']) ?>" <?= (int) ($filters['rw_id'] ?? 0) === (int) $rw['id'] ? 'selected' : '' ?>>
                    RW <?= e(sprintf('%02d', (int) $rw['nomor_rw'])) ?> — <?= e($rw['nama_kampung'] ?? $rw['nama_kelurahan']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="form-field">
        <label for="f_rt">Filter RT</label>
        <select id="f_rt" name="rt_id" class="form-control">
            <option value="">Semua RT</option>
            <?php foreach ($rtList as $rt): ?>
                <option value="<?= e((int) $rt['id']) ?>" <?= (int) ($filters['rt_id'] ?? 0) === (int) $rt['id'] ? 'selected' : '' ?>>
                    RW <?= e(sprintf('%02d', (int) $rt['nomor_rw'])) ?> / RT <?= e(sprintf('%02d', (int) $rt['nomor_rt'])) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <button type="submit" class="btn-primary">Terapkan Filter</button>
    <?php if (!empty($filters['rw_id']) || !empty($filters['rt_id'])): ?>
        <a href="/" class="btn-outline">Reset</a>
    <?php endif; ?>
</form>

<?php if ($dbConnected && empty($summary['hasWargaData'])): ?>
    <div class="alert alert-warn">
        Belum ada data rumah yang diimpor. Pengurus dapat login lalu mengunggah file spreadsheet melalui menu <strong>Impor XLSX</strong>.
    </div>
<?php endif; ?>

<section class="stats-grid" aria-label="Indikator Utama">
    <article class="card stat-card">
        <p class="stat-label">Rumah Aktif Terdata</p>
        <p class="stat-value"><?= e(number_format((int) ($totals['totalAktif'] ?? 0))) ?></p>
        <p class="stat-delta trend-neutral"><?= e(number_format((int) ($totals['totalKk'] ?? 0))) ?> KK tercatat &middot; <?= e(number_format((int) ($totals['totalJiwa'] ?? 0))) ?> jiwa</p>
    </article>
    <article class="card stat-card">
        <p class="stat-label">Persentase Rumah Memilah (Terdata)</p>
        <p class="stat-value"><?= e(number_format((float) ($totals['persenMemilah'] ?? 0), 1)) ?>%</p>
        <p class="stat-delta trend-up"><?= e(number_format((int) ($totals['memilah'] ?? 0))) ?> rumah memilah / <?= e(number_format((int) ($totals['mengolah'] ?? 0))) ?> rumah mengolah</p>
    </article>
    <article class="card stat-card">
        <p class="stat-label">Rumah Penerima Kang Empos</p>
        <p class="stat-value"><?= e(number_format((int) ($totals['kangEmpos'] ?? 0))) ?></p>
        <p class="stat-delta trend-neutral">Jumlah rumah penerima bantuan kelurahan</p>
    </article>
    <article class="card stat-card">
        <p class="stat-label">Data Rumah Perlu Verifikasi</p>
        <p class="stat-value"><?= e(number_format((int) ($totals['perluVerifikasi'] ?? 0))) ?></p>
        <p class="stat-delta trend-neutral"><?= e(number_format((int) ($totals['duplikat'] ?? 0))) ?> duplikat &middot; <?= e(number_format((int) ($totals['nonAktif'] ?? 0))) ?> non-aktif</p>
    </article>
</section>

<section class="dashboard-grid">
    <article class="card panel">
        <div class="panel-header">
            <h2>Persentase Rumah Memilah per RT</h2>
            <span class="panel-subtitle">Dari rumah dengan status pemilahan yang sudah terdata</span>
        </div>
        <?php if ($rekapRt === []): ?>
            <p class="empty-state">Belum ada data RT untuk ditampilkan.</p>
        <?php else: ?>
            <div class="rt-bar-chart" role="img" aria-label="Grafik persentase pemilahan tiap RT">
                <?php foreach ($rekapRt as $rt): ?>
                    <?php
                    $label = sprintf('RT %02d', (int) $rt['nomor_rt']);
                    $pct = (float) ($rt['persen_pemilahan_terdata'] ?? 0);
                    $barH = max(4, (int) round($pct));
                    ?>
                    <div class="bar-column" title="RW <?= e(sprintf('%02d', (int) $rt['nomor_rw'])) ?> <?= e($label) ?>: <?= e($pct) ?>%">
                        <span class="bar-value"><?= e(number_format($pct, 0)) ?>%</span>
                        <div class="bar-track">
                            <div class="bar-fill" style="height: <?= e($barH) ?>%;"></div>
                        </div>
                        <span class="bar-label"><?= e($label) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </article>

    <article class="card panel">
        <div class="panel-header">
            <h2>Distribusi Non-Organik &amp; Timbulan</h2>
            <span class="panel-subtitle">Rekap rongsok &amp; log penimbangan</span>
        </div>
        <ul class="category-list">
            <li class="category-item">
                <div class="category-row">
                    <span class="category-name">Sedekah Sampah</span>
                    <span class="category-metric"><?= e((int) ($totals['sedekah'] ?? 0)) ?> unit</span>
                </div>
                <div class="progress-track"><div class="progress-fill fill-organic" style="width: <?= e($persenSedekah) ?>%;"></div></div>
            </li>
            <li class="category-item">
                <div class="category-row">
                    <span class="category-name">Bank Sampah</span>
                    <span class="category-metric"><?= e((int) ($totals['bankSampah'] ?? 0)) ?> unit</span>
                </div>
                <div class="progress-track"><div class="progress-fill fill-plastic" style="width: <?= e($persenBank) ?>%;"></div></div>
            </li>
            <li class="category-item">
                <div class="category-row">
                    <span class="category-name">Buang Beda RW</span>
                    <span class="category-metric"><?= e((int) ($totals['buangBedaRw'] ?? 0)) ?> unit</span>
                </div>
                <div class="progress-track"><div class="progress-fill fill-warn" style="width: <?= e(min(100, (int) ($totals['buangBedaRw'] ?? 0) * 5)) ?>%;"></div></div>
            </li>
        </ul>

        <div style="margin-top:1.15rem;padding-top:1rem;border-top:1px solid var(--border);display:flex;justify-content:space-between;flex-wrap:wrap;gap:0.5rem;font-size:0.86rem;">
            <span><strong>Timbulan Tercatat:</strong> <?= e(number_format((float) $timbulan['total'], 1)) ?> kg</span>
            <span class="updated-at">
                Org: <?= e(number_format((float) $timbulan['organik'], 1)) ?> kg &middot;
                Anorg: <?= e(number_format((float) $timbulan['anorganik'], 1)) ?> kg &middot;
                Residu: <?= e(number_format((float) $timbulan['residu'], 1)) ?> kg
            </span>
        </div>
    </article>
</section>

<section id="rekap-rt" class="card panel" style="margin-bottom:1.25rem;">
    <div class="panel-header">
        <h2>Rekapitulasi Wilayah per RT</h2>
        <span class="panel-subtitle">Hanya menampilkan angka agregat (tanpa data pribadi)</span>
    </div>
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Wilayah</th>
                    <th class="text-right">Rumah Aktif</th>
                    <th class="text-right">KK Tercatat</th>
                    <th class="text-right">Jiwa</th>
                    <th class="text-right">Rumah Memilah</th>
                    <th class="text-right">Rumah Belum</th>
                    <th class="text-right">Kosong</th>
                    <th class="text-right">% Pemilahan</th>
                    <th class="text-right">Rumah Terima Kang Empos</th>
                    <th class="text-right">Perlu Verifikasi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rekapRt as $r): ?>
                    <tr>
                        <td><strong>RW <?= e(sprintf('%02d', (int) $r['nomor_rw'])) ?> / RT <?= e(sprintf('%02d', (int) $r['nomor_rt'])) ?></strong></td>
                        <td class="text-right"><?= e((int) $r['total_aktif']) ?></td>
                        <td class="text-right"><?= e((int) $r['total_kk_tercatat']) ?></td>
                        <td class="text-right"><?= e((int) $r['total_jiwa']) ?></td>
                        <td class="text-right"><span class="pill pill-success"><?= e((int) $r['jumlah_memilah']) ?></span></td>
                        <td class="text-right"><span class="pill status-pending"><?= e((int) $r['jumlah_belum_memilah']) ?></span></td>
                        <td class="text-right"><?= e((int) $r['jumlah_pemilahan_kosong']) ?></td>
                        <td class="text-right"><strong><?= e(number_format((float) $r['persen_pemilahan_terdata'], 1)) ?>%</strong></td>
                        <td class="text-right"><?= e((int) $r['jumlah_terima_kang_empos']) ?></td>
                        <td class="text-right"><?= e((int) $r['jumlah_perlu_verifikasi']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<section id="sarana" class="dashboard-grid">
    <article class="card panel">
        <div class="panel-header">
            <h2>Inventaris Sarana Organik</h2>
            <span class="panel-subtitle">Skala rumah tangga &amp; komunal RT</span>
        </div>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Jenis Sarana</th>
                        <th class="text-right">Layak (Rumah)</th>
                        <th class="text-right">Tdk Layak</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($saranaWarga as $s): ?>
                        <tr>
                            <td><?= e($s['nama_sarana']) ?></td>
                            <td class="text-right"><?= e((int) $s['total_layak']) ?> <?= e($s['satuan']) ?></td>
                            <td class="text-right"><?= e((int) $s['total_tidak_layak']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php if ($saranaKomunal !== []): ?>
            <h3 style="font-size:0.92rem;margin:1.1rem 0 0.5rem;">Sarana Komunal Tingkat RT</h3>
            <ul class="drop-point-list" style="gap:0.5rem;">
                <?php foreach ($saranaKomunal as $sk): ?>
                    <li style="font-size:0.86rem;padding:0.55rem 0.7rem;background:var(--surface-muted);border-radius:8px;">
                        <strong>RT <?= e(sprintf('%02d', (int) $sk['nomor_rt'])) ?>:</strong>
                        <?= e((int) $sk['jumlah_layak']) ?> <?= e($sk['satuan']) ?> <?= e($sk['nama_sarana']) ?> (layak)
                        <?php if (!empty($sk['lokasi_simpan'])): ?> — <em><?= e($sk['lokasi_simpan']) ?></em><?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </article>

    <article id="jadwal" class="card panel">
        <div class="panel-header">
            <h2>Jadwal Angkut &amp; Sebaran Usaha</h2>
            <span class="panel-subtitle">Layanan pengangkutan rutin</span>
        </div>
        <?php if ($jadwalAngkut === []): ?>
            <p class="empty-state">Jadwal pengangkutan belum ditambahkan.</p>
        <?php else: ?>
            <ul class="drop-point-list" style="margin-bottom:1.15rem;">
                <?php foreach ($jadwalAngkut as $j): ?>
                    <li class="drop-point-item" style="display:flex;justify-content:space-between;align-items:center;padding:0.55rem 0.75rem;background:var(--surface-muted);border-radius:8px;">
                        <div>
                            <strong style="text-transform:capitalize;"><?= e($j['hari']) ?></strong>
                            <span class="updated-at"> &middot; RW <?= e(sprintf('%02d', (int) $j['nomor_rw'])) ?></span>
                            <?php if (!empty($j['jam_mulai'])): ?>
                                <div class="drop-point-area">Mulai <?= e(substr((string) $j['jam_mulai'], 0, 5)) ?> WIB</div>
                            <?php endif; ?>
                        </div>
                        <span class="pill pill-info" style="text-transform:capitalize;"><?= e($j['jenis_sampah']) ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <h3 style="font-size:0.92rem;margin:0 0 0.5rem;">Kategori Unit Usaha &amp; Kost</h3>
        <?php if ($usahaSummary === []): ?>
            <p class="updated-at">Belum ada data usaha yang tercatat.</p>
        <?php else: ?>
            <div style="display:flex;flex-wrap:wrap;gap:0.45rem;">
                <?php foreach ($usahaSummary as $u): ?>
                    <span class="pill pill-muted" style="text-transform:capitalize;">
                        <?= e(str_replace('_', ' ', (string) $u['kategori_usaha'])) ?>: <?= e((int) $u['jumlah']) ?>
                        <?php if ((int) $u['total_kamar'] > 0): ?> (<?= e((int) $u['total_kamar']) ?> kamar)<?php endif; ?>
                    </span>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </article>
</section>

<?php render_site_footer($appConfig); ?>
