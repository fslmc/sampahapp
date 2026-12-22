<?php

declare(strict_types=1);

/**
 * @var string $pageTitle
 * @var string $activeNav
 * @var array<string, mixed> $appConfig
 * @var array<string, mixed> $user
 * @var list<array<string, mixed>> $rwList
 * @var list<array<string, mixed>> $batches
 * @var array<string, mixed>|null $preview
 * @var string $csrfToken
 * @var array{type: string, message: string}|null $flash
 */

render_admin_header($pageTitle, $activeNav, $appConfig, $user, $flash);
?>

<div class="section-head">
    <div>
        <h1>Impor Spreadsheet XLSX / CSV</h1>
        <p class="updated-at">Mendukung file multi-sheet (seperti format RW 04: <code>RT 01</code> – <code>RT 08</code>) dengan deteksi header otomatis dan preview validasi.</p>
    </div>
</div>

<?php if ($preview === null): ?>
<section class="card panel" style="margin-bottom:1.25rem;">
    <div class="panel-header">
        <h2>Langkah 1: Unggah File Spreadsheet</h2>
        <span class="panel-subtitle">Format .xlsx atau .csv</span>
    </div>
    <form method="post" action="/admin/import/preview" enctype="multipart/form-data">
        <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
        <div class="form-grid">
            <div class="form-field">
                <label for="imp_rw">RW Tujuan *</label>
                <select id="imp_rw" name="rw_id" class="form-control" required>
                    <?php foreach ($rwList as $rw): ?>
                        <option value="<?= e((int) $rw['id']) ?>">
                            RW <?= e(sprintf('%02d', (int) $rw['nomor_rw'])) ?> — <?= e($rw['nama_kampung'] ?? $rw['nama_kelurahan']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-field">
                <label for="imp_rt">RT Default (jika tidak tertulis di nama sheet)</label>
                <input id="imp_rt" name="fallback_rt" type="number" min="1" value="1" class="form-control">
            </div>
            <div class="form-field">
                <label for="spreadsheet">File .xlsx / .csv *</label>
                <input id="spreadsheet" name="spreadsheet" type="file" accept=".xlsx,.csv" class="form-control" required>
            </div>
        </div>
        <div class="form-actions">
            <button type="submit" class="btn-primary">Baca &amp; Tampilkan Preview Validasi</button>
            <a href="/admin/import/template" class="btn-outline">Unduh Template CSV/Excel</a>
        </div>
    </form>

    <div class="hint-box">
        <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:0.5rem;margin-bottom:0.5rem;">
            <h3 style="margin:0;">Panduan &amp; Contoh Format File Excel (.xlsx / .csv)</h3>
            <span class="pill pill-info">Sesuai format Kelurahan Sukaluyu</span>
        </div>
        <ul class="hint-list">
            <li><strong>Multi-sheet didukung:</strong> Beri nama tiap sheet sesuai nomor RT, misalnya <code>RT 01</code>, <code>RT 02</code>, ..., <code>RT 08</code>. Sistem otomatis memetakan data ke RT yang sesuai.</li>
            <li><strong>Baris 1–3:</strong> Judul laporan (opsional). <strong>Baris 4–6:</strong> Header kolom seperti template Kelurahan Sukaluyu (header 19 maupun 20 kolom dengan <em>Keterangan Lanjutan</em> otomatis terdeteksi).</li>
            <li><strong>Baris 7 dst.:</strong> Satu baris pendataan per rumah. Gunakan tanda <code>√</code> (atau <code>ya</code> / angka jumlah) pada kolom sarana, Kang Empos, dan non-organik.</li>
            <li><strong>Nilai yang direkomendasikan:</strong> <em>Status Rumah</em> = <code>MILIK</code> / <code>KONTRAKAN</code> / <code>KOST</code>; <em>Status Pemilahan</em> = <code>Sudah Memilah</code> / <code>Belum Memilah</code> / <code>Mengolah</code>.</li>
            <li><strong>Pembersihan otomatis:</strong> Tanda catatan seperti <code>*meninggal</code>, <code>*pindah</code>, <code>(double)</code>, <code>buang beda rw</code>, typo angka (<code>1`</code>), dan baris catatan komunal di bagian bawah akan ditandai di tahap <em>Preview</em> sebelum disimpan ke MySQL.</li>
        </ul>

        <div class="table-wrap">
            <table class="data-table sample-excel-table">
                <thead>
                    <tr>
                        <th rowspan="2">NO</th>
                        <th rowspan="2">NAMA LENGKAP KEPALA KELUARGA</th>
                        <th rowspan="2">JML KK</th>
                        <th rowspan="2">JML JIWA</th>
                        <th rowspan="2">ALAMAT LENGKAP</th>
                        <th rowspan="2">STATUS RUMAH</th>
                        <th rowspan="2">KET. LANJUTAN</th>
                        <th rowspan="2">KHUSUS KOST</th>
                        <th rowspan="2">STATUS PEMILAHAN</th>
                        <th colspan="2">DRUM</th>
                        <th colspan="2">LOSEDA</th>
                        <th colspan="2">KANG EMPOS</th>
                        <th rowspan="2">PENGOLAHAN LAIN</th>
                        <th colspan="2">NON-ORGANIK</th>
                    </tr>
                    <tr>
                        <th>Layak</th><th>Tdk</th>
                        <th>Layak</th><th>Tdk</th>
                        <th>ya</th><th>tidak</th>
                        <th>Sedekah</th><th>Bank Sampah</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>1</td>
                        <td>Budi Santoso</td>
                        <td>1</td>
                        <td>4</td>
                        <td>Cibeunying Landeuh No. 10</td>
                        <td>MILIK</td>
                        <td>warung</td>
                        <td></td>
                        <td>Sudah Memilah</td>
                        <td>1</td><td></td>
                        <td></td><td></td>
                        <td>√</td><td></td>
                        <td></td>
                        <td>√</td><td></td>
                    </tr>
                    <tr>
                        <td>2</td>
                        <td>Siti Aminah</td>
                        <td>1</td>
                        <td>3</td>
                        <td>Cibeunying Landeuh No. 12</td>
                        <td>KOST</td>
                        <td>kosan</td>
                        <td>8 kamar isi 6</td>
                        <td>Sudah Memilah, Mengolah</td>
                        <td></td><td></td>
                        <td>1</td><td></td>
                        <td></td><td>√</td>
                        <td>Pakan Ayam</td>
                        <td></td><td>√</td>
                    </tr>
                    <tr>
                        <td>3</td>
                        <td>Agus Pratama</td>
                        <td>1</td>
                        <td>2</td>
                        <td>Cibeunying Landeuh No. 15</td>
                        <td>KONTRAKAN</td>
                        <td></td>
                        <td></td>
                        <td>Belum Memilah</td>
                        <td></td><td></td>
                        <td></td><td></td>
                        <td></td><td>√</td>
                        <td></td>
                        <td>√</td><td></td>
                    </tr>
                </tbody>
            </table>
        </div>
        <p class="updated-at" style="margin:0.5rem 0 0;">
            Tip: Jika bingung dengan struktur kolom, klik <strong>Unduh Template CSV/Excel</strong> di atas, buka di Microsoft Excel, lalu simpan sebagai <code>.xlsx</code> atau <code>.csv</code> sebelum diunggah.
        </p>
    </div>
</section>
<?php else: ?>
    <?php
    $sum = $preview['summary'] ?? ['total' => 0, 'valid' => 0, 'warnings' => 0, 'skipped' => 0];
    $notes = $preview['notes'] ?? [];
    $records = $preview['records'] ?? [];
    ?>
    <section class="card panel" style="margin-bottom:1.25rem;border-color:#86efac;">
        <div class="section-head">
            <div>
                <h2 style="margin:0;font-size:1.15rem;">Langkah 2: Preview Validasi — <?= e($preview['file_name'] ?? '') ?></h2>
                <p class="updated-at">
                    Sheet terdeteksi: <?= e(implode(', ', $preview['sheet_names'] ?? [])) ?>
                </p>
            </div>
            <div style="display:flex;gap:0.5rem;flex-wrap:wrap;">
                <form method="post" action="/admin/import/commit">
                    <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
                    <button type="submit" class="btn-primary">Simpan <?= e((int) $sum['total']) ?> Baris ke MySQL</button>
                </form>
                <form method="post" action="/admin/import/clear">
                    <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
                    <button type="submit" class="btn-outline">Batal</button>
                </form>
            </div>
        </div>

        <div class="stats-grid" style="margin-bottom:1rem;">
            <div class="card stat-card" style="box-shadow:none;"><p class="stat-label">Total Baris</p><p class="stat-value"><?= e((int) $sum['total']) ?></p></div>
            <div class="card stat-card" style="box-shadow:none;"><p class="stat-label">Bersih</p><p class="stat-value" style="color:var(--primary);"><?= e((int) $sum['valid']) ?></p></div>
            <div class="card stat-card" style="box-shadow:none;"><p class="stat-label">Dengan Peringatan</p><p class="stat-value" style="color:var(--accent-amber);"><?= e((int) $sum['warnings']) ?></p></div>
            <div class="card stat-card" style="box-shadow:none;"><p class="stat-label">Baris Rekap Dilewati</p><p class="stat-value"><?= e((int) $sum['skipped']) ?></p></div>
        </div>

        <?php if ($notes !== []): ?>
            <div class="alert alert-warn">
                <strong>Catatan Komunal / Formula Terdeteksi (tidak dimasukkan sebagai baris pendataan rumah):</strong>
                <ul style="margin:0.4rem 0 0;padding-left:1.2rem;">
                    <?php foreach ($notes as $n): ?>
                        <li><strong><?= e($n['sheet']) ?>:</strong> <?= e($n['text']) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <div class="table-wrap" style="max-height:420px;overflow:auto;">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>RT</th>
                        <th>Penanggung Jawab Rumah</th>
                        <th class="text-right">KK/Jiwa di Rumah</th>
                        <th>Pemilahan</th>
                        <th>Status Data Rumah</th>
                        <th>Usaha</th>
                        <th>Peringatan Validasi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach (array_slice($records, 0, 100) as $rec): ?>
                        <tr>
                            <td>RT <?= e(sprintf('%02d', (int) $rec['nomor_rt'])) ?></td>
                            <td>
                                <?= e($rec['nama_kepala_keluarga']) ?>
                                <?php if (!empty($rec['is_duplikat'])): ?><span class="pill pill-danger">Dup</span><?php endif; ?>
                            </td>
                            <td class="text-right"><?= e($rec['jml_kk_tercatat'] ?? '-') ?> / <?= e($rec['jml_jiwa_tercatat'] ?? '-') ?></td>
                            <td><?= e(str_replace('_', ' ', (string) $rec['status_pemilahan'])) ?></td>
                            <td><?= e(str_replace('_', ' ', (string) $rec['status_kependudukan'])) ?></td>
                            <td><?= is_array($rec['usaha']) ? e($rec['usaha']['kategori_usaha']) : '-' ?></td>
                            <td style="white-space:normal;max-width:300px;font-size:0.8rem;">
                                <?php if (empty($rec['warnings'])): ?>
                                    <span class="pill pill-success">OK</span>
                                <?php else: ?>
                                    <span style="color:var(--accent-amber);"><?= e(implode(' | ', $rec['warnings'])) ?></span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php if (count($records) > 100): ?>
            <p class="updated-at" style="margin-top:0.5rem;">Menampilkan 100 dari <?= e(count($records)) ?> baris preview. Seluruh <?= e(count($records)) ?> baris akan disimpan saat tombol Simpan diklik.</p>
        <?php endif; ?>
    </section>
<?php endif; ?>

<section class="card panel">
    <div class="panel-header">
        <h2>Riwayat Batch Impor</h2>
        <span class="panel-subtitle">Tersedia fitur rollback per batch</span>
    </div>
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Tanggal</th>
                    <th>File</th>
                    <th>RW</th>
                    <th class="text-right">Berhasil</th>
                    <th class="text-right">Peringatan</th>
                    <th class="text-right">Gagal</th>
                    <th>Status</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($batches === []): ?>
                    <tr><td colspan="9" class="empty-state">Belum ada riwayat impor.</td></tr>
                <?php endif; ?>
                <?php foreach ($batches as $b): ?>
                    <tr>
                        <td>#<?= e((int) $b['id']) ?></td>
                        <td><?= e(substr((string) $b['created_at'], 0, 16)) ?></td>
                        <td><?= e($b['nama_file']) ?></td>
                        <td><?= $b['nomor_rw'] !== null ? 'RW ' . e(sprintf('%02d', (int) $b['nomor_rw'])) : '-' ?></td>
                        <td class="text-right"><?= e((int) $b['baris_berhasil']) ?></td>
                        <td class="text-right"><?= e((int) $b['baris_peringatan']) ?></td>
                        <td class="text-right"><?= e((int) $b['baris_gagal']) ?></td>
                        <td><span class="pill <?= $b['status'] === 'completed' ? 'pill-success' : 'pill-muted' ?>"><?= e($b['status']) ?></span></td>
                        <td class="text-right">
                            <?php if ($b['status'] === 'completed'): ?>
                                <form method="post" action="/admin/import/rollback" style="display:inline;" onsubmit="return confirm('Rollback akan menghapus seluruh data pendataan rumah dari batch ini. Lanjutkan?');">
                                    <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
                                    <input type="hidden" name="batch_id" value="<?= e((int) $b['id']) ?>">
                                    <button type="submit" class="btn-danger btn-sm">Rollback</button>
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
