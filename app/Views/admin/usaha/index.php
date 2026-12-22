<?php

declare(strict_types=1);

/**
 * @var string $pageTitle
 * @var string $activeNav
 * @var array<string, mixed> $appConfig
 * @var array<string, mixed> $user
 * @var list<array<string, mixed>> $rows
 * @var list<array<string, mixed>> $summary
 * @var list<array<string, mixed>> $rtList
 * @var array<string, mixed> $filters
 * @var string $csrfToken
 * @var array{type: string, message: string}|null $flash
 */

render_admin_header($pageTitle, $activeNav, $appConfig, $user, $flash);
?>

<div class="section-head">
    <h1>Data Unit Usaha &amp; Kost</h1>
</div>

<section class="dashboard-grid">
    <article class="card panel">
        <div class="panel-header">
            <h2>Tambah Usaha / Kost</h2>
        </div>
        <form method="post" action="/admin/usaha/store">
            <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
            <div class="form-grid form-grid-2">
                <div class="form-field">
                    <label for="u_rt">RT *</label>
                    <select id="u_rt" name="rt_id" class="form-control" required>
                        <?php foreach ($rtList as $rt): ?>
                            <option value="<?= e((int) $rt['id']) ?>">RW <?= e(sprintf('%02d', (int) $rt['nomor_rw'])) ?> / RT <?= e(sprintf('%02d', (int) $rt['nomor_rt'])) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-field">
                    <label for="u_kat">Kategori</label>
                    <select id="u_kat" name="kategori_usaha" class="form-control">
                        <?php foreach (['warung' => 'Warung', 'kuliner' => 'Kuliner', 'kost' => 'Kost', 'konveksi' => 'Konveksi/Jahit', 'produksi' => 'Produksi/Tempe', 'toko_atk' => 'Toko/ATK', 'jasa' => 'Jasa', 'lainnya' => 'Lainnya'] as $v => $l): ?>
                            <option value="<?= e($v) ?>"><?= e($l) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-field">
                    <label for="u_nama">Nama Usaha / Kost</label>
                    <input id="u_nama" name="nama_usaha" type="text" class="form-control" placeholder="Mis. Kosan Arleta">
                </div>
                <div class="form-field">
                    <label for="u_detail">Detail</label>
                    <input id="u_detail" name="detail_usaha" type="text" class="form-control" placeholder="Mis. Warung Nasi Kuning">
                </div>
                <div class="form-field">
                    <label for="u_kamar">Jumlah Kamar (khusus kost)</label>
                    <input id="u_kamar" name="jumlah_kamar" type="number" min="0" class="form-control">
                </div>
                <div class="form-field">
                    <label for="u_isi">Kamar Terisi</label>
                    <input id="u_isi" name="jumlah_kamar_terisi" type="number" min="0" class="form-control">
                </div>
                <div class="form-field">
                    <label for="u_lok">Lokasi Usaha</label>
                    <select id="u_lok" name="lokasi_usaha" class="form-control">
                        <option value="dalam_rt">Dalam RT/RW</option>
                        <option value="luar_wilayah">Luar Wilayah</option>
                    </select>
                </div>
                <div class="form-field" style="justify-content:center;">
                    <label class="checkbox-label"><input type="checkbox" name="pemilik_tinggal_rw" value="1" checked> Pemilik tinggal di RW</label>
                </div>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn-primary">Simpan Usaha</button>
            </div>
        </form>
    </article>

    <article class="card panel">
        <div class="panel-header">
            <h2>Ringkasan per Kategori</h2>
        </div>
        <?php if ($summary === []): ?>
            <p class="empty-state">Belum ada data usaha.</p>
        <?php else: ?>
            <div class="table-wrap">
                <table class="data-table">
                    <thead><tr><th>Kategori</th><th class="text-right">Jumlah</th><th class="text-right">Total Kamar</th></tr></thead>
                    <tbody>
                        <?php foreach ($summary as $s): ?>
                            <tr>
                                <td style="text-transform:capitalize;"><?= e(str_replace('_', ' ', (string) $s['kategori_usaha'])) ?></td>
                                <td class="text-right"><strong><?= e((int) $s['jumlah']) ?></strong></td>
                                <td class="text-right"><?= (int) $s['total_kamar'] > 0 ? e((int) $s['total_kamar']) : '-' ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </article>
</section>

<section class="card panel">
    <div class="panel-header">
        <h2>Daftar Usaha &amp; Kost</h2>
        <span class="panel-subtitle"><?= e(count($rows)) ?> unit</span>
    </div>
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>RT</th>
                    <th>Nama / Pemilik</th>
                    <th>Kategori</th>
                    <th>Detail</th>
                    <th class="text-right">Kamar (Isi)</th>
                    <th>Lokasi</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($rows === []): ?>
                    <tr><td colspan="7" class="empty-state">Belum ada unit usaha/kost.</td></tr>
                <?php endif; ?>
                <?php foreach ($rows as $r): ?>
                    <tr>
                        <td><strong>RT <?= e(sprintf('%02d', (int) $r['nomor_rt'])) ?></strong></td>
                        <td><?= e($r['nama_usaha'] ?: ($r['nama_kepala_keluarga'] ?: '-')) ?></td>
                        <td><span class="pill pill-muted" style="text-transform:capitalize;"><?= e(str_replace('_', ' ', (string) $r['kategori_usaha'])) ?></span></td>
                        <td><?= e($r['detail_usaha'] ?? '-') ?></td>
                        <td class="text-right">
                            <?php if ($r['jumlah_kamar'] !== null): ?>
                                <?= e((int) $r['jumlah_kamar']) ?><?= $r['jumlah_kamar_terisi'] !== null ? ' (' . e((int) $r['jumlah_kamar_terisi']) . ')' : '' ?>
                            <?php else: ?>-<?php endif; ?>
                        </td>
                        <td><?= e($r['lokasi_usaha'] === 'luar_wilayah' ? 'Luar wilayah' : 'Dalam RT') ?></td>
                        <td class="text-right">
                            <form method="post" action="/admin/usaha/delete" style="display:inline;" onsubmit="return confirm('Hapus data usaha ini?');">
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
