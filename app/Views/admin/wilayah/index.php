<?php

declare(strict_types=1);

use App\Core\Auth;

/**
 * @var string $pageTitle
 * @var string $activeNav
 * @var array<string, mixed> $appConfig
 * @var array<string, mixed> $user
 * @var list<array<string, mixed>> $kelurahanList
 * @var list<array<string, mixed>> $rwList
 * @var array<string, mixed>|null $selectedRw
 * @var list<array<string, mixed>> $rtList
 * @var string $csrfToken
 * @var array{type: string, message: string}|null $flash
 */

$role = (string) ($user['role'] ?? 'admin_rt');
$isSuperAdmin = Auth::isSuperAdmin();
$selectedRwId = $selectedRw !== null ? (int) $selectedRw['id'] : 0;
$myRtId = !empty($user['rt_id']) ? (int) $user['rt_id'] : 0;

render_admin_header($pageTitle, $activeNav, $appConfig, $user, $flash);
?>

<div class="section-head">
    <div>
        <h1>Master Wilayah (RW &amp; RT)</h1>
        <p class="updated-at">
            Pilih salah satu RW di sebelah kiri untuk menampilkan daftar RT di sebelah kanan.
            <?php if ($isSuperAdmin): ?>
                Sebagai <strong>Super Admin</strong>, Anda dapat menambah dan mengubah semua RW &amp; RT.
            <?php elseif ($role === 'admin_rw'): ?>
                Pengurus RW dapat mengubah data RW miliknya dan RT di bawahnya.
            <?php elseif ($role === 'admin_rt'): ?>
                Pengurus RT dapat mengubah data RT miliknya.
            <?php endif; ?>
        </p>
    </div>
</div>

<section class="wilayah-split">
    <!-- Section Kiri (rasio 6): Daftar RW -->
    <article class="card panel">
        <div class="panel-head-actions">
            <div>
                <h2>Daftar RW</h2>
                <span class="panel-subtitle">Klik baris RW untuk melihat daftar RT</span>
            </div>
            <?php if ($isSuperAdmin): ?>
                <button type="button" class="btn-primary btn-sm" data-open-modal="modal-create-rw">+ Tambah RW</button>
            <?php endif; ?>
        </div>

        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>RW</th>
                        <th>Kampung / Kelurahan</th>
                        <th>Ketua RW</th>
                        <th class="text-right">RT</th>
                        <th>Bank Sampah</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($rwList === []): ?>
                        <tr><td colspan="6" class="empty-state">Belum ada data RW.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($rwList as $rw): ?>
                        <?php
                        $rwId = (int) $rw['id'];
                        $isSelected = $rwId === $selectedRwId;
                        $canEditRw = $isSuperAdmin || Auth::canManageRw($rwId);
                        ?>
                        <tr
                            class="row-clickable<?= $isSelected ? ' row-selected' : '' ?>"
                            data-row-href="/admin/wilayah?rw_id=<?= e($rwId) ?>"
                            title="Klik untuk menampilkan RT di RW <?= e(sprintf('%02d', (int) $rw['nomor_rw'])) ?>"
                        >
                            <td>
                                <a href="/admin/wilayah?rw_id=<?= e($rwId) ?>">
                                    <strong>RW <?= e(sprintf('%02d', (int) $rw['nomor_rw'])) ?></strong>
                                </a>
                            </td>
                            <td>
                                <div><?= e($rw['nama_kampung'] ?: '-') ?></div>
                                <small class="updated-at"><?= e($rw['nama_kelurahan']) ?></small>
                            </td>
                            <td>
                                <div><?= e($rw['nama_ketua'] ?: '-') ?></div>
                                <?php if (!empty($rw['no_hp_ketua'])): ?>
                                    <small class="updated-at"><?= e($rw['no_hp_ketua']) ?></small>
                                <?php endif; ?>
                            </td>
                            <td class="text-right"><strong><?= e((int) ($rw['jumlah_rt'] ?? 0)) ?></strong></td>
                            <td>
                                <span class="pill <?= !empty($rw['memiliki_bank_sampah']) ? 'pill-success' : 'pill-muted' ?>">
                                    <?= !empty($rw['memiliki_bank_sampah']) ? 'Ada' : 'Belum' ?>
                                </span>
                            </td>
                            <td class="text-right">
                                <?php if ($canEditRw): ?>
                                    <button
                                        type="button"
                                        class="btn-outline btn-sm"
                                        data-open-modal="modal-edit-rw"
                                        data-modal-title="Edit RW <?= e(sprintf('%02d', (int) $rw['nomor_rw'])) ?>"
                                        data-edit-id="<?= e($rwId) ?>"
                                        data-edit-nomor-rw="<?= e((int) $rw['nomor_rw']) ?>"
                                        data-edit-kampung="<?= e($rw['nama_kampung'] ?? '') ?>"
                                        data-edit-ketua="<?= e($rw['nama_ketua'] ?? '') ?>"
                                        data-edit-hp="<?= e($rw['no_hp_ketua'] ?? '') ?>"
                                        data-edit-bank="<?= !empty($rw['memiliki_bank_sampah']) ? '1' : '0' ?>"
                                    >Edit</button>
                                <?php else: ?>
                                    <span class="updated-at">—</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </article>

    <!-- Section Kanan (rasio 4): Daftar RT dari RW terpilih -->
    <article class="card panel">
        <div class="panel-head-actions">
            <div>
                <h2>
                    <?php if ($selectedRw !== null): ?>
                        Daftar RT — RW <?= e(sprintf('%02d', (int) $selectedRw['nomor_rw'])) ?>
                    <?php else: ?>
                        Daftar RT
                    <?php endif; ?>
                </h2>
                <span class="panel-subtitle">
                    <?= $selectedRw !== null ? e(count($rtList) . ' RT di ' . ($selectedRw['nama_kampung'] ?: $selectedRw['nama_kelurahan'])) : 'Pilih RW di sebelah kiri' ?>
                </span>
            </div>
            <?php if ($isSuperAdmin && $selectedRw !== null): ?>
                <button type="button" class="btn-primary btn-sm" data-open-modal="modal-create-rt">+ Tambah RT</button>
            <?php endif; ?>
        </div>

        <?php if ($selectedRw === null): ?>
            <p class="empty-state">Silakan pilih salah satu RW di tabel sebelah kiri.</p>
        <?php elseif ($rtList === []): ?>
            <p class="empty-state">Belum ada RT terdaftar pada RW <?= e(sprintf('%02d', (int) $selectedRw['nomor_rw'])) ?>.</p>
        <?php else: ?>
            <ul class="rt-card-list">
                <?php foreach ($rtList as $rt): ?>
                    <?php
                    $rtId = (int) $rt['id'];
                    $rtRwId = (int) $rt['rw_id'];
                    $canEditRt = $isSuperAdmin || Auth::canManageRt($rtId, $rtRwId);
                    $isMine = $myRtId > 0 && $myRtId === $rtId;
                    ?>
                    <li class="rt-card-item<?= $isMine ? ' is-mine' : '' ?>">
                        <div>
                            <p class="rt-card-title">
                                RT <?= e(sprintf('%02d', (int) $rt['nomor_rt'])) ?>
                                <?php if ($isMine): ?>
                                    <span class="pill pill-success" style="margin-left:0.35rem;">RT Anda</span>
                                <?php endif; ?>
                            </p>
                            <p class="rt-card-meta">
                                Ketua: <?= e($rt['nama_ketua'] ?: 'Belum diisi') ?>
                                <?php if (!empty($rt['no_hp_ketua'])): ?>
                                    &middot; <?= e($rt['no_hp_ketua']) ?>
                                <?php endif; ?>
                            </p>
                            <?php if (!empty($rt['catatan_umum'])): ?>
                                <p class="rt-card-meta"><?= e($rt['catatan_umum']) ?></p>
                            <?php endif; ?>
                        </div>
                        <?php if ($canEditRt): ?>
                            <button
                                type="button"
                                class="btn-outline btn-sm"
                                data-open-modal="modal-edit-rt"
                                data-modal-title="Edit RT <?= e(sprintf('%02d', (int) $rt['nomor_rt'])) ?> / RW <?= e(sprintf('%02d', (int) $rt['nomor_rw'])) ?>"
                                data-edit-id="<?= e($rtId) ?>"
                                data-edit-rw-id="<?= e($rtRwId) ?>"
                                data-edit-nomor-rt="<?= e((int) $rt['nomor_rt']) ?>"
                                data-edit-ketua="<?= e($rt['nama_ketua'] ?? '') ?>"
                                data-edit-hp="<?= e($rt['no_hp_ketua'] ?? '') ?>"
                                data-edit-catatan="<?= e($rt['catatan_umum'] ?? '') ?>"
                            >Edit</button>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </article>
</section>

<?php if ($isSuperAdmin): ?>
<!-- Modal Tambah RW (khusus super_admin) -->
<dialog id="modal-create-rw" class="app-modal">
    <div class="modal-head">
        <h3>Tambah RW Baru</h3>
        <button type="button" class="modal-close" data-close-modal aria-label="Tutup">&times;</button>
    </div>
    <form method="post" action="/admin/wilayah/rw/store">
        <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
        <div class="form-grid form-grid-2">
            <div class="form-field">
                <label>Kelurahan *</label>
                <select name="kelurahan_id" class="form-control" required>
                    <?php foreach ($kelurahanList as $k): ?>
                        <option value="<?= e((int) $k['id']) ?>"><?= e($k['nama_kelurahan']) ?> (<?= e($k['nama_kecamatan']) ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-field">
                <label>Nomor RW *</label>
                <input name="nomor_rw" type="number" min="1" class="form-control" required placeholder="Mis. 5">
            </div>
            <div class="form-field form-field-full">
                <label>Nama Kampung / Kawasan</label>
                <input name="nama_kampung" type="text" class="form-control" placeholder="Mis. Cibeunying Landeuh">
            </div>
            <div class="form-field">
                <label>Nama Ketua RW</label>
                <input name="nama_ketua" type="text" class="form-control">
            </div>
            <div class="form-field">
                <label>No. HP Ketua RW</label>
                <input name="no_hp_ketua" type="text" class="form-control" placeholder="08...">
            </div>
        </div>
        <div class="checkbox-row" style="margin-top:0.5rem;">
            <label class="checkbox-label"><input type="checkbox" name="memiliki_bank_sampah" value="1"> Sudah memiliki Bank Sampah</label>
        </div>
        <div class="form-actions">
            <button type="submit" class="btn-primary">Simpan RW</button>
            <button type="button" class="btn-outline" data-close-modal>Batal</button>
        </div>
    </form>
</dialog>

<!-- Modal Tambah RT (khusus super_admin) -->
<dialog id="modal-create-rt" class="app-modal">
    <div class="modal-head">
        <h3>Tambah RT Baru<?= $selectedRw !== null ? ' (RW ' . e(sprintf('%02d', (int) $selectedRw['nomor_rw'])) . ')' : '' ?></h3>
        <button type="button" class="modal-close" data-close-modal aria-label="Tutup">&times;</button>
    </div>
    <form method="post" action="/admin/wilayah/rt/store">
        <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
        <div class="form-grid form-grid-2">
            <div class="form-field">
                <label>RW Induk *</label>
                <select name="rw_id" class="form-control" required>
                    <?php foreach ($rwList as $rw): ?>
                        <option value="<?= e((int) $rw['id']) ?>" <?= (int) $rw['id'] === $selectedRwId ? 'selected' : '' ?>>
                            RW <?= e(sprintf('%02d', (int) $rw['nomor_rw'])) ?> — <?= e($rw['nama_kelurahan']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-field">
                <label>Nomor RT *</label>
                <input name="nomor_rt" type="number" min="1" class="form-control" required placeholder="Mis. 9">
            </div>
            <div class="form-field">
                <label>Nama Ketua RT</label>
                <input name="nama_ketua" type="text" class="form-control">
            </div>
            <div class="form-field">
                <label>No. HP Ketua RT</label>
                <input name="no_hp_ketua" type="text" class="form-control" placeholder="08...">
            </div>
            <div class="form-field form-field-full">
                <label>Catatan Umum</label>
                <textarea name="catatan_umum" rows="2" class="form-control"></textarea>
            </div>
        </div>
        <div class="form-actions">
            <button type="submit" class="btn-primary">Simpan RT</button>
            <button type="button" class="btn-outline" data-close-modal>Batal</button>
        </div>
    </form>
</dialog>
<?php endif; ?>

<?php if ($isSuperAdmin || $role === 'admin_rw'): ?>
<!-- Modal Edit RW (super_admin & admin_rw untuk RW sendiri) -->
<dialog id="modal-edit-rw" class="app-modal">
    <div class="modal-head">
        <h3 data-modal-title>Edit RW</h3>
        <button type="button" class="modal-close" data-close-modal aria-label="Tutup">&times;</button>
    </div>
    <form method="post" action="/admin/wilayah/rw/update">
        <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
        <input type="hidden" name="id" value="">
        <div class="form-grid form-grid-2">
            <div class="form-field">
                <label>Nomor RW <?= $isSuperAdmin ? '*' : '(hanya Super Admin)' ?></label>
                <input name="nomor_rw" type="number" min="1" class="form-control" <?= $isSuperAdmin ? 'required' : 'readonly disabled' ?>>
            </div>
            <div class="form-field">
                <label>Nama Kampung / Kawasan</label>
                <input name="nama_kampung" type="text" class="form-control">
            </div>
            <div class="form-field">
                <label>Nama Ketua RW</label>
                <input name="nama_ketua" type="text" class="form-control">
            </div>
            <div class="form-field">
                <label>No. HP Ketua RW</label>
                <input name="no_hp_ketua" type="text" class="form-control">
            </div>
        </div>
        <div class="checkbox-row" style="margin-top:0.5rem;">
            <label class="checkbox-label"><input type="checkbox" name="memiliki_bank_sampah" value="1"> Sudah memiliki Bank Sampah</label>
        </div>
        <div class="form-actions">
            <button type="submit" class="btn-primary">Simpan Perubahan RW</button>
            <button type="button" class="btn-outline" data-close-modal>Batal</button>
        </div>
    </form>
</dialog>
<?php endif; ?>

<!-- Modal Edit RT (super_admin, admin_rw, & admin_rt sesuai scope) -->
<dialog id="modal-edit-rt" class="app-modal">
    <div class="modal-head">
        <h3 data-modal-title>Edit RT</h3>
        <button type="button" class="modal-close" data-close-modal aria-label="Tutup">&times;</button>
    </div>
    <form method="post" action="/admin/wilayah/rt/update">
        <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
        <input type="hidden" name="id" value="">
        <div class="form-grid form-grid-2">
            <div class="form-field">
                <label>Nomor RT <?= $isSuperAdmin ? '*' : '(hanya Super Admin)' ?></label>
                <input name="nomor_rt" type="number" min="1" class="form-control" <?= $isSuperAdmin ? 'required' : 'readonly disabled' ?>>
            </div>
            <div class="form-field">
                <label>No. HP Ketua RT</label>
                <input name="no_hp_ketua" type="text" class="form-control">
            </div>
            <div class="form-field form-field-full">
                <label>Nama Ketua RT</label>
                <input name="nama_ketua" type="text" class="form-control">
            </div>
            <div class="form-field form-field-full">
                <label>Catatan Umum</label>
                <textarea name="catatan_umum" rows="2" class="form-control"></textarea>
            </div>
        </div>
        <div class="form-actions">
            <button type="submit" class="btn-primary">Simpan Perubahan RT</button>
            <button type="button" class="btn-outline" data-close-modal>Batal</button>
        </div>
    </form>
</dialog>

<?php render_site_footer($appConfig); ?>
