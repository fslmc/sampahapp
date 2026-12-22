<?php

declare(strict_types=1);

/**
 * @var string $pageTitle
 * @var string $activeNav
 * @var array<string, mixed> $appConfig
 * @var array<string, mixed> $user
 * @var string $mode
 * @var array<string, mixed> $warga
 * @var list<array<string, mixed>> $rtList
 * @var list<array<string, mixed>> $jenisSarana
 * @var array<int, array{layak: int, tidak_layak: int}> $saranaValues
 * @var string $csrfToken
 * @var array{type: string, message: string}|null $flash
 */

$isEdit = $mode === 'edit';
$actionUrl = $isEdit ? '/admin/warga/update' : '/admin/warga/store';

render_admin_header($pageTitle, $activeNav, $appConfig, $user, $flash);
?>

<div class="section-head">
    <h1><?= $isEdit ? 'Ubah Data Rumah' : 'Tambah Data Rumah' ?></h1>
    <a href="/admin/warga" class="btn-outline">← Kembali ke Daftar</a>
</div>

<form method="post" action="<?= e($actionUrl) ?>" class="card panel">
    <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
    <?php if ($isEdit): ?>
        <input type="hidden" name="id" value="<?= e((int) ($warga['id'] ?? 0)) ?>">
    <?php endif; ?>

    <h2 style="font-size:1rem;margin:0 0 0.85rem;">Identitas &amp; Hunian</h2>
    <div class="form-grid">
        <div class="form-field">
            <label for="rt_id">Wilayah RT *</label>
            <select id="rt_id" name="rt_id" class="form-control" required>
                <option value="">— Pilih RT —</option>
                <?php foreach ($rtList as $rt): ?>
                    <option value="<?= e((int) $rt['id']) ?>" <?= (int) ($warga['rt_id'] ?? 0) === (int) $rt['id'] ? 'selected' : '' ?>>
                        RW <?= e(sprintf('%02d', (int) $rt['nomor_rw'])) ?> / RT <?= e(sprintf('%02d', (int) $rt['nomor_rt'])) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-field">
            <label for="nama_kepala_keluarga">Nama Kepala Keluarga / Penanggung Jawab Rumah *</label>
            <input id="nama_kepala_keluarga" name="nama_kepala_keluarga" type="text" class="form-control" required value="<?= e((string) ($warga['nama_kepala_keluarga'] ?? '')) ?>">
        </div>
        <div class="form-field">
            <label for="no_kk">Nomor KK (opsional, 16 digit)</label>
            <input id="no_kk" name="no_kk" type="text" maxlength="20" class="form-control" value="<?= e((string) ($warga['no_kk'] ?? '')) ?>">
        </div>
        <div class="form-field">
            <label for="jml_kk_tercatat">Jumlah KK di Rumah Ini</label>
            <input id="jml_kk_tercatat" name="jml_kk_tercatat" type="number" min="0" class="form-control" value="<?= e($warga['jml_kk_tercatat'] ?? '') ?>">
        </div>
        <div class="form-field">
            <label for="jml_jiwa_tercatat">Jumlah Jiwa Tercatat di Rumah Ini</label>
            <input id="jml_jiwa_tercatat" name="jml_jiwa_tercatat" type="number" min="0" class="form-control" value="<?= e($warga['jml_jiwa_tercatat'] ?? '') ?>">
        </div>
        <div class="form-field">
            <label for="jml_jiwa_tinggal">Jumlah Jiwa yang Tinggal di Rumah Ini</label>
            <input id="jml_jiwa_tinggal" name="jml_jiwa_tinggal" type="number" min="0" class="form-control" value="<?= e($warga['jml_jiwa_tinggal'] ?? '') ?>">
        </div>
        <div class="form-field form-field-full">
            <label for="alamat_raw">Alamat Lengkap (Jl/Gang/Nomor)</label>
            <input id="alamat_raw" name="alamat_raw" type="text" class="form-control" value="<?= e((string) ($warga['alamat_raw'] ?? '')) ?>" placeholder="Cibeunying Landeuh No. ...">
        </div>
        <div class="form-field">
            <label for="status_rumah">Status Rumah</label>
            <select id="status_rumah" name="status_rumah" class="form-control">
                <?php foreach (['milik' => 'Milik Sendiri', 'kontrakan' => 'Kontrakan', 'kost' => 'Kost', 'tidak_diketahui' => 'Belum Diketahui'] as $v => $l): ?>
                    <option value="<?= e($v) ?>" <?= ($warga['status_rumah'] ?? '') === $v ? 'selected' : '' ?>><?= e($l) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-field">
            <label for="status_kependudukan">Status Kependudukan</label>
            <select id="status_kependudukan" name="status_kependudukan" class="form-control">
                <?php foreach (['aktif' => 'Aktif', 'pindah' => 'Pindah / Keluar', 'meninggal' => 'Meninggal', 'bukan_warga' => 'Bukan Warga RT', 'tidak_dikenal' => 'Tidak Dikenal'] as $v => $l): ?>
                    <option value="<?= e($v) ?>" <?= ($warga['status_kependudukan'] ?? 'aktif') === $v ? 'selected' : '' ?>><?= e($l) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>

    <hr style="border:none;border-top:1px solid var(--border);margin:1.35rem 0;">

    <h2 style="font-size:1rem;margin:0 0 0.85rem;">Status Pengelolaan Sampah</h2>
    <div class="form-grid">
        <div class="form-field">
            <label for="status_pemilahan">Status Pemilahan</label>
            <select id="status_pemilahan" name="status_pemilahan" class="form-control">
                <?php foreach (['sudah_memilah' => 'Sudah Memilah', 'mengolah' => 'Mengolah', 'belum_memilah' => 'Belum Memilah', 'tidak_diketahui' => 'Belum Terdata'] as $v => $l): ?>
                    <option value="<?= e($v) ?>" <?= ($warga['status_pemilahan'] ?? '') === $v ? 'selected' : '' ?>><?= e($l) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-field">
            <label for="terima_kang_empos">Menerima Kang Empos</label>
            <select id="terima_kang_empos" name="terima_kang_empos" class="form-control">
                <?php foreach (['ya' => 'Ya', 'tidak' => 'Tidak', 'tidak_diketahui' => 'Belum Terdata'] as $v => $l): ?>
                    <option value="<?= e($v) ?>" <?= ($warga['terima_kang_empos'] ?? '') === $v ? 'selected' : '' ?>><?= e($l) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-field">
            <label for="pengelolaan_non_organik">Non-Organik (Rongsok)</label>
            <select id="pengelolaan_non_organik" name="pengelolaan_non_organik" class="form-control">
                <?php foreach (['sedekah' => 'Sedekah', 'bank_sampah' => 'Bank Sampah', 'ya' => 'Ya (umum)', 'tidak' => 'Tidak', 'tidak_diketahui' => 'Belum Terdata'] as $v => $l): ?>
                    <option value="<?= e($v) ?>" <?= ($warga['pengelolaan_non_organik'] ?? '') === $v ? 'selected' : '' ?>><?= e($l) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-field">
            <label for="jenis_pengolahan_lain">Pengolahan Sampah Lainnya</label>
            <input id="jenis_pengolahan_lain" name="jenis_pengolahan_lain" type="text" class="form-control" value="<?= e((string) ($warga['jenis_pengolahan_lain'] ?? '')) ?>" placeholder="Mis. Pakan ayam, pupuk">
        </div>
        <div class="form-field form-field-full">
            <label for="keterangan_lanjutan">Keterangan Lanjutan</label>
            <textarea id="keterangan_lanjutan" name="keterangan_lanjutan" rows="2" class="form-control"><?= e((string) ($warga['keterangan_lanjutan'] ?? '')) ?></textarea>
        </div>
    </div>

    <div class="checkbox-row">
        <label class="checkbox-label"><input type="checkbox" name="is_mengolah" value="1" <?= !empty($warga['is_mengolah']) ? 'checked' : '' ?>> Juga Mengolah Organik</label>
        <label class="checkbox-label"><input type="checkbox" name="buang_beda_rw" value="1" <?= !empty($warga['buang_beda_rw']) ? 'checked' : '' ?>> Buang Beda RW</label>
        <label class="checkbox-label"><input type="checkbox" name="is_duplikat" value="1" <?= !empty($warga['is_duplikat']) ? 'checked' : '' ?>> Tandai Duplikat</label>
        <label class="checkbox-label"><input type="checkbox" name="is_terverifikasi" value="1" <?= !empty($warga['is_terverifikasi']) ? 'checked' : '' ?>> Data Sudah Diverifikasi</label>
    </div>

    <hr style="border:none;border-top:1px solid var(--border);margin:1.35rem 0;">

    <h2 style="font-size:1rem;margin:0 0 0.85rem;">Sarana Pengolahan Organik Skala Rumah Tangga</h2>
    <div class="form-grid">
        <?php foreach ($jenisSarana as $js): ?>
            <?php
            $jsId = (int) $js['id'];
            $cur = $saranaValues[$jsId] ?? ['layak' => 0, 'tidak_layak' => 0];
            ?>
            <div class="card" style="padding:0.85rem;box-shadow:none;">
                <strong style="display:block;font-size:0.88rem;margin-bottom:0.5rem;"><?= e($js['nama_sarana']) ?></strong>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:0.5rem;">
                    <div class="form-field">
                        <label>Layak</label>
                        <input type="number" min="0" name="sarana_layak[<?= e($jsId) ?>]" class="form-control" value="<?= e($cur['layak']) ?>">
                    </div>
                    <div class="form-field">
                        <label>Tdk Layak</label>
                        <input type="number" min="0" name="sarana_tidak[<?= e($jsId) ?>]" class="form-control" value="<?= e($cur['tidak_layak']) ?>">
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="form-actions">
        <button type="submit" class="btn-primary"><?= $isEdit ? 'Simpan Perubahan' : 'Simpan Data Rumah' ?></button>
        <a href="/admin/warga" class="btn-outline">Batal</a>
    </div>
</form>

<?php render_site_footer($appConfig); ?>
