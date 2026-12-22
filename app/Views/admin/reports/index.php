<?php

declare(strict_types=1);

/**
 * @var string $pageTitle
 * @var string $activeNav
 * @var array<string, mixed> $appConfig
 * @var array<string, mixed> $user
 * @var array<string, mixed> $summary
 * @var list<array<string, mixed>> $rwList
 * @var list<array<string, mixed>> $rtList
 * @var array{rw_id: int|null, rt_id: int|null} $filters
 * @var array{type: string, message: string}|null $flash
 */

$rekapRt = $summary['rekapRt'] ?? [];
$qs = http_build_query(array_filter($filters, static fn ($v) => $v !== null && $v > 0));
render_admin_header($pageTitle, $activeNav, $appConfig, $user, $flash);
?>

<div class="section-head">
    <div>
        <h1>Laporan Format Kelurahan / DLH</h1>
        <p class="updated-at">Unduh rekapitulasi CSV (UTF-8 untuk Excel) atau cetak laporan resmi dalam format PDF.</p>
    </div>
    <div style="display:flex;gap:0.5rem;flex-wrap:wrap;">
        <a href="/admin/reports/csv?type=rekap<?= $qs !== '' ? '&' . e($qs) : '' ?>" class="btn-primary">Ekspor CSV Rekap RT</a>
        <a href="/admin/reports/csv?type=warga<?= $qs !== '' ? '&' . e($qs) : '' ?>" class="btn-outline">Ekspor CSV Data Rumah</a>
        <a href="/admin/reports/print<?= $qs !== '' ? '?' . e($qs) : '' ?>" target="_blank" class="btn-outline">Versi Cetak / PDF</a>
    </div>
</div>

<form method="get" action="/admin/reports" class="card filter-bar">
    <div class="form-field">
        <label for="rep_rw">RW</label>
        <select id="rep_rw" name="rw_id" class="form-control">
            <option value="">Semua RW</option>
            <?php foreach ($rwList as $rw): ?>
                <option value="<?= e((int) $rw['id']) ?>" <?= (int) ($filters['rw_id'] ?? 0) === (int) $rw['id'] ? 'selected' : '' ?>>
                    RW <?= e(sprintf('%02d', (int) $rw['nomor_rw'])) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="form-field">
        <label for="rep_rt">RT</label>
        <select id="rep_rt" name="rt_id" class="form-control">
            <option value="">Semua RT</option>
            <?php foreach ($rtList as $rt): ?>
                <option value="<?= e((int) $rt['id']) ?>" <?= (int) ($filters['rt_id'] ?? 0) === (int) $rt['id'] ? 'selected' : '' ?>>
                    RW <?= e(sprintf('%02d', (int) $rt['nomor_rw'])) ?> / RT <?= e(sprintf('%02d', (int) $rt['nomor_rt'])) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <button type="submit" class="btn-primary">Tampilkan</button>
</form>

<section class="card panel">
    <div class="panel-header">
        <h2>Pratinjau Rekapitulasi per RT</h2>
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
                    <th class="text-right">Rumah Mengolah</th>
                    <th class="text-right">Rumah Belum</th>
                    <th class="text-right">Kosong</th>
                    <th class="text-right">% Pemilahan</th>
                    <th class="text-right">Rumah Terima Kang Empos</th>
                    <th class="text-right">Rumah Sedekah</th>
                    <th class="text-right">Rumah Bank Sampah</th>
                    <th class="text-right">Data Duplikat</th>
                    <th class="text-right">Data Non-Aktif</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rekapRt as $r): ?>
                    <tr>
                        <td><strong>RW <?= e(sprintf('%02d', (int) $r['nomor_rw'])) ?> / RT <?= e(sprintf('%02d', (int) $r['nomor_rt'])) ?></strong></td>
                        <td class="text-right"><?= e((int) $r['total_aktif']) ?></td>
                        <td class="text-right"><?= e((int) $r['total_kk_tercatat']) ?></td>
                        <td class="text-right"><?= e((int) $r['total_jiwa']) ?></td>
                        <td class="text-right"><?= e((int) $r['jumlah_memilah']) ?></td>
                        <td class="text-right"><?= e((int) $r['jumlah_mengolah']) ?></td>
                        <td class="text-right"><?= e((int) $r['jumlah_belum_memilah']) ?></td>
                        <td class="text-right"><?= e((int) $r['jumlah_pemilahan_kosong']) ?></td>
                        <td class="text-right"><strong><?= e(number_format((float) $r['persen_pemilahan_terdata'], 1)) ?>%</strong></td>
                        <td class="text-right"><?= e((int) $r['jumlah_terima_kang_empos']) ?></td>
                        <td class="text-right"><?= e((int) $r['jumlah_sedekah']) ?></td>
                        <td class="text-right"><?= e((int) $r['jumlah_bank_sampah']) ?></td>
                        <td class="text-right"><?= e((int) $r['jumlah_duplikat']) ?></td>
                        <td class="text-right"><?= e((int) $r['jumlah_non_aktif']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<?php render_site_footer($appConfig); ?>
