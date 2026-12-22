<?php

declare(strict_types=1);

/**
 * @var string $pageTitle
 * @var string $activeNav
 * @var array<string, mixed> $appConfig
 * @var array<string, mixed> $user
 * @var list<array<string, mixed>> $rows
 * @var array{organik: float, anorganik: float, residu: float, total: float} $total
 * @var list<array<string, mixed>> $rwList
 * @var list<array<string, mixed>> $rtList
 * @var string $csrfToken
 * @var array{type: string, message: string}|null $flash
 */

render_admin_header($pageTitle, $activeNav, $appConfig, $user, $flash);
?>

<div class="section-head">
    <h1>Log Timbulan Sampah</h1>
</div>

<section class="stats-grid">
    <article class="card stat-card"><p class="stat-label">Total Organik</p><p class="stat-value"><?= e(number_format($total['organik'], 1)) ?> kg</p></article>
    <article class="card stat-card"><p class="stat-label">Total Anorganik</p><p class="stat-value"><?= e(number_format($total['anorganik'], 1)) ?> kg</p></article>
    <article class="card stat-card"><p class="stat-label">Total Residu</p><p class="stat-value"><?= e(number_format($total['residu'], 1)) ?> kg</p></article>
    <article class="card stat-card"><p class="stat-label">Total Keseluruhan</p><p class="stat-value"><?= e(number_format($total['total'], 1)) ?> kg</p></article>
</section>

<section class="card panel" style="margin-bottom:1.25rem;">
    <div class="panel-header">
        <h2>Catat Timbulan / Penimbangan Baru</h2>
        <span class="panel-subtitle">Mendukung rekomendasi penimbangan berkala laporan KKN</span>
    </div>
    <form method="post" action="/admin/timbulan/store">
        <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
        <div class="form-grid">
            <div class="form-field">
                <label for="t_rw">RW *</label>
                <select id="t_rw" name="rw_id" class="form-control" required>
                    <?php foreach ($rwList as $rw): ?>
                        <option value="<?= e((int) $rw['id']) ?>">RW <?= e(sprintf('%02d', (int) $rw['nomor_rw'])) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-field">
                <label for="t_rt">RT (opsional)</label>
                <select id="t_rt" name="rt_id" class="form-control">
                    <option value="">Tingkat RW</option>
                    <?php foreach ($rtList as $rt): ?>
                        <option value="<?= e((int) $rt['id']) ?>">RW <?= e(sprintf('%02d', (int) $rt['nomor_rw'])) ?> / RT <?= e(sprintf('%02d', (int) $rt['nomor_rt'])) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-field">
                <label for="t_tgl">Tanggal *</label>
                <input id="t_tgl" name="tanggal" type="date" class="form-control" required value="<?= e(date('Y-m-d')) ?>">
            </div>
            <div class="form-field">
                <label for="t_org">Berat Organik (kg)</label>
                <input id="t_org" name="berat_organik_kg" type="number" step="0.1" min="0" value="0" class="form-control">
            </div>
            <div class="form-field">
                <label for="t_anorg">Berat Anorganik (kg)</label>
                <input id="t_anorg" name="berat_anorganik_kg" type="number" step="0.1" min="0" value="0" class="form-control">
            </div>
            <div class="form-field">
                <label for="t_res">Berat Residu (kg)</label>
                <input id="t_res" name="berat_residu_kg" type="number" step="0.1" min="0" value="0" class="form-control">
            </div>
            <div class="form-field">
                <label for="t_src">Sumber Data</label>
                <select id="t_src" name="sumber_data" class="form-control">
                    <option value="penimbangan">Penimbangan</option>
                    <option value="estimasi">Estimasi</option>
                </select>
            </div>
            <div class="form-field" style="grid-column: span 2;">
                <label for="t_cat">Catatan</label>
                <input id="t_cat" name="catatan" type="text" class="form-control" placeholder="Mis. Pengangkutan Senin pagi">
            </div>
        </div>
        <div class="form-actions">
            <button type="submit" class="btn-primary">Simpan Log Timbulan</button>
        </div>
    </form>
</section>

<section class="card panel">
    <div class="panel-header"><h2>Riwayat Log Timbulan</h2></div>
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Tanggal</th>
                    <th>Wilayah</th>
                    <th class="text-right">Organik (kg)</th>
                    <th class="text-right">Anorganik (kg)</th>
                    <th class="text-right">Residu (kg)</th>
                    <th>Sumber</th>
                    <th>Catatan</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($rows === []): ?>
                    <tr><td colspan="8" class="empty-state">Belum ada log penimbangan/estimasi timbulan.</td></tr>
                <?php endif; ?>
                <?php foreach ($rows as $r): ?>
                    <tr>
                        <td><?= e($r['tanggal']) ?></td>
                        <td>RW <?= e(sprintf('%02d', (int) $r['nomor_rw'])) ?><?= $r['nomor_rt'] !== null ? ' / RT ' . e(sprintf('%02d', (int) $r['nomor_rt'])) : '' ?></td>
                        <td class="text-right"><?= e(number_format((float) $r['berat_organik_kg'], 1)) ?></td>
                        <td class="text-right"><?= e(number_format((float) $r['berat_anorganik_kg'], 1)) ?></td>
                        <td class="text-right"><?= e(number_format((float) $r['berat_residu_kg'], 1)) ?></td>
                        <td><span class="pill pill-muted"><?= e($r['sumber_data']) ?></span></td>
                        <td><?= e($r['catatan'] ?? '-') ?></td>
                        <td class="text-right">
                            <form method="post" action="/admin/timbulan/delete" style="display:inline;" onsubmit="return confirm('Hapus log ini?');">
                                <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
                                <input type="hidden" name="id" value="<?= e((int) $r['id']) ?>">
                                <button type="submit" class="btn-danger btn-sm">Hapus</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<?php render_site_footer($appConfig); ?>
