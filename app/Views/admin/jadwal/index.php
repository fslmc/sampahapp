<?php

declare(strict_types=1);

/**
 * @var string $pageTitle
 * @var string $activeNav
 * @var array<string, mixed> $appConfig
 * @var array<string, mixed> $user
 * @var list<array<string, mixed>> $rwList
 * @var list<array<string, mixed>> $jadwalList
 * @var string $csrfToken
 * @var array{type: string, message: string}|null $flash
 */

render_admin_header($pageTitle, $activeNav, $appConfig, $user, $flash);
?>

<div class="section-head">
    <div>
        <h1>Jadwal Pengangkutan Sampah</h1>
        <p class="updated-at">Kelola hari dan jam rutin pengangkutan sampah tiap RW yang ditampilkan pada dashboard publik.</p>
    </div>
</div>

<section class="dashboard-grid">
    <article class="card panel">
        <div class="panel-header">
            <h2>Daftar Jadwal Aktif</h2>
            <span class="panel-subtitle"><?= e(count($jadwalList)) ?> jadwal</span>
        </div>
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>RW</th>
                        <th>Hari</th>
                        <th>Jam Mulai</th>
                        <th>Jenis</th>
                        <th>Keterangan</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($jadwalList === []): ?>
                        <tr><td colspan="6" class="empty-state">Belum ada jadwal pengangkutan.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($jadwalList as $j): ?>
                        <tr>
                            <td><strong>RW <?= e(sprintf('%02d', (int) $j['nomor_rw'])) ?></strong></td>
                            <td style="text-transform:capitalize;"><?= e($j['hari']) ?></td>
                            <td><?= !empty($j['jam_mulai']) ? e(substr((string) $j['jam_mulai'], 0, 5)) . ' WIB' : '-' ?></td>
                            <td><span class="pill pill-info" style="text-transform:capitalize;"><?= e($j['jenis_sampah']) ?></span></td>
                            <td style="white-space:normal;max-width:220px;"><?= e($j['keterangan'] ?? '-') ?></td>
                            <td class="text-right">
                                <form method="post" action="/admin/jadwal/delete" style="display:inline;" onsubmit="return confirm('Hapus jadwal pengangkutan ini?');">
                                    <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
                                    <input type="hidden" name="id" value="<?= e((int) $j['id']) ?>">
                                    <button type="submit" class="btn-danger btn-sm">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </article>

    <article class="card panel">
        <div class="panel-header">
            <h2>Tambah Jadwal Baru</h2>
        </div>
        <form method="post" action="/admin/jadwal/store">
            <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
            <div class="form-grid form-grid-2">
                <div class="form-field">
                    <label for="j_rw">RW *</label>
                    <select id="j_rw" name="rw_id" class="form-control" required>
                        <?php foreach ($rwList as $rw): ?>
                            <option value="<?= e((int) $rw['id']) ?>">
                                RW <?= e(sprintf('%02d', (int) $rw['nomor_rw'])) ?> — <?= e($rw['nama_kampung'] ?: $rw['nama_kelurahan']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-field">
                    <label for="j_hari">Hari *</label>
                    <select id="j_hari" name="hari" class="form-control">
                        <?php foreach (['senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu', 'minggu'] as $h): ?>
                            <option value="<?= e($h) ?>"><?= e(ucfirst($h)) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-field">
                    <label for="j_jam">Jam Mulai</label>
                    <input id="j_jam" name="jam_mulai" type="time" class="form-control">
                </div>
                <div class="form-field">
                    <label for="j_jenis">Jenis Sampah</label>
                    <select id="j_jenis" name="jenis_sampah" class="form-control">
                        <option value="tercampur">Tercampur</option>
                        <option value="organik">Organik</option>
                        <option value="anorganik">Anorganik</option>
                        <option value="residu">Residu</option>
                    </select>
                </div>
                <div class="form-field form-field-full">
                    <label for="j_ket">Keterangan</label>
                    <input id="j_ket" name="keterangan" type="text" class="form-control" placeholder="Mis. Pengangkutan rutin pagi">
                </div>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn-primary">+ Tambah Jadwal</button>
            </div>
        </form>
    </article>
</section>

<?php render_site_footer($appConfig); ?>
