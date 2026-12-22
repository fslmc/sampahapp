<?php

declare(strict_types=1);

/**
 * @var string $pageTitle
 * @var string $activeNav
 * @var array<string, mixed> $appConfig
 * @var array<string, mixed> $user
 * @var list<array<string, mixed>> $jenisSarana
 * @var list<array<string, mixed>> $rekapWarga
 * @var list<array<string, mixed>> $komunalList
 * @var list<array<string, mixed>> $rtList
 * @var string $csrfToken
 * @var array{type: string, message: string}|null $flash
 */

render_admin_header($pageTitle, $activeNav, $appConfig, $user, $flash);
?>

<div class="section-head">
    <h1>Sarana Pengolahan Organik</h1>
</div>

<section class="dashboard-grid">
    <article class="card panel">
        <div class="panel-header">
            <h2>Rekap Sarana Skala Rumah Tangga</h2>
            <span class="panel-subtitle">Akumulasi sarana dari rumah aktif terdata</span>
        </div>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Sarana</th>
                        <th class="text-right">Layak</th>
                        <th class="text-right">Tidak Layak</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rekapWarga as $s): ?>
                        <tr>
                            <td><?= e($s['nama_sarana']) ?></td>
                            <td class="text-right"><strong><?= e((int) $s['total_layak']) ?></strong> <?= e($s['satuan']) ?></td>
                            <td class="text-right"><?= e((int) $s['total_tidak_layak']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </article>

    <article class="card panel">
        <div class="panel-header">
            <h2>Tambah / Perbarui Sarana Komunal RT</h2>
            <span class="panel-subtitle">Dipakai bersama tingkat RT</span>
        </div>
        <form method="post" action="/admin/sarana/komunal/save">
            <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
            <div class="form-grid form-grid-2">
                <div class="form-field">
                    <label for="sk_rt">RT</label>
                    <select id="sk_rt" name="rt_id" class="form-control" required>
                        <?php foreach ($rtList as $rt): ?>
                            <option value="<?= e((int) $rt['id']) ?>">RW <?= e(sprintf('%02d', (int) $rt['nomor_rw'])) ?> / RT <?= e(sprintf('%02d', (int) $rt['nomor_rt'])) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-field">
                    <label for="sk_js">Jenis Sarana</label>
                    <select id="sk_js" name="jenis_sarana_id" class="form-control" required>
                        <?php foreach ($jenisSarana as $js): ?>
                            <option value="<?= e((int) $js['id']) ?>"><?= e($js['nama_sarana']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-field">
                    <label for="sk_layak">Jumlah Layak</label>
                    <input id="sk_layak" name="jumlah_layak" type="number" min="0" value="0" class="form-control">
                </div>
                <div class="form-field">
                    <label for="sk_tidak">Jumlah Tidak Layak</label>
                    <input id="sk_tidak" name="jumlah_tidak_layak" type="number" min="0" value="0" class="form-control">
                </div>
                <div class="form-field form-field-full">
                    <label for="sk_lokasi">Lokasi Simpan</label>
                    <input id="sk_lokasi" name="lokasi_simpan" type="text" class="form-control" placeholder="Mis. Rumah Ketua RT 05">
                </div>
                <div class="form-field form-field-full">
                    <label for="sk_catatan">Catatan</label>
                    <input id="sk_catatan" name="catatan" type="text" class="form-control" placeholder="Keterangan pemakaian bersama">
                </div>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn-primary">Simpan Sarana Komunal</button>
            </div>
        </form>
    </article>
</section>

<section class="card panel">
    <div class="panel-header">
        <h2>Daftar Sarana Komunal Tingkat RT</h2>
    </div>
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>Wilayah</th>
                    <th>Jenis Sarana</th>
                    <th class="text-right">Layak</th>
                    <th class="text-right">Tdk Layak</th>
                    <th>Lokasi</th>
                    <th>Catatan</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($komunalList === []): ?>
                    <tr><td colspan="7" class="empty-state">Belum ada catatan sarana komunal.</td></tr>
                <?php endif; ?>
                <?php foreach ($komunalList as $sk): ?>
                    <tr>
                        <td><strong>RW <?= e(sprintf('%02d', (int) $sk['nomor_rw'])) ?> / RT <?= e(sprintf('%02d', (int) $sk['nomor_rt'])) ?></strong></td>
                        <td><?= e($sk['nama_sarana']) ?></td>
                        <td class="text-right"><?= e((int) $sk['jumlah_layak']) ?> <?= e($sk['satuan']) ?></td>
                        <td class="text-right"><?= e((int) $sk['jumlah_tidak_layak']) ?></td>
                        <td><?= e($sk['lokasi_simpan'] ?? '-') ?></td>
                        <td style="white-space:normal;max-width:260px;"><?= e($sk['catatan'] ?? '-') ?></td>
                        <td class="text-right">
                            <?php if (in_array((string) ($user['role'] ?? ''), ['super_admin', 'admin_kelurahan', 'admin_rw'], true)): ?>
                                <form method="post" action="/admin/sarana/komunal/delete" style="display:inline;" onsubmit="return confirm('Hapus catatan sarana komunal ini?');">
                                    <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
                                    <input type="hidden" name="id" value="<?= e((int) $sk['id']) ?>">
                                    <button type="submit" class="btn-danger btn-sm">Hapus</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<?php render_site_footer($appConfig); ?>
