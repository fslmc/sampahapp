<?php

declare(strict_types=1);

/**
 * @var string $pageTitle
 * @var string $activeNav
 * @var array<string, mixed> $appConfig
 * @var array<string, mixed> $user
 * @var list<array<string, mixed>> $rows
 * @var int $total
 * @var int $page
 * @var int $perPage
 * @var array<string, mixed> $filters
 * @var list<array<string, mixed>> $rwList
 * @var list<array<string, mixed>> $rtList
 * @var list<array<string, mixed>> $duplicates
 * @var string $csrfToken
 * @var array{type: string, message: string}|null $flash
 */

$totalPages = max(1, (int) ceil($total / max(1, $perPage)));
render_admin_header($pageTitle, $activeNav, $appConfig, $user, $flash);
?>

<div class="section-head">
    <div>
        <h1>Data Rumah &amp; Pemilahan</h1>
        <p class="updated-at">Satu entri mewakili satu rumah. Ada <?= e($total) ?> rumah sesuai filter; rincian KK dan jiwa tetap dicatat di dalam data rumah.</p>
    </div>
    <div style="display:flex;gap:0.5rem;flex-wrap:wrap;">
        <a href="/admin/warga/create" class="btn-primary">+ Tambah Data Rumah</a>
        <a href="/admin/reports/csv?type=warga<?= !empty($filters['rw_id']) ? '&rw_id=' . e((int) $filters['rw_id']) : '' ?><?= !empty($filters['rt_id']) ? '&rt_id=' . e((int) $filters['rt_id']) : '' ?>" class="btn-outline">Ekspor CSV</a>
    </div>
</div>

<?php if (($user['role'] ?? '') === 'super_admin'): ?>
    <section class="card panel" style="border-color:var(--danger, #dc2626);">
        <div class="panel-header">
            <h2>Hapus Data Rumah per RW</h2>
            <span class="panel-subtitle">Khusus superadmin · hapus permanen, tidak dapat dibatalkan</span>
        </div>
        <p class="updated-at">Hanya pendataan rumah pada satu RW yang dipilih, sarana rumah, relasi KK-rumah, serta usaha yang terhubung ke data rumah akan dihapus. Usaha mandiri, sarana komunal, log timbulan, jadwal, dan data RW lain tetap dipertahankan.</p>
        <form method="post" action="/admin/warga/wipe-rw" class="form-grid">
            <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
            <div class="form-field">
                <label for="wipe_rw_id">RW yang akan dihapus</label>
                <select id="wipe_rw_id" name="rw_id" class="form-control" required>
                    <option value="">— Pilih tepat satu RW —</option>
                    <?php foreach ($rwList as $rw): ?>
                        <option value="<?= e((int) $rw['id']) ?>">RW <?= e(sprintf('%02d', (int) $rw['nomor_rw'])) ?><?= !empty($rw['nama_kampung']) ? ' — ' . e($rw['nama_kampung']) : '' ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-field">
                <label for="confirm_text">Konfirmasi (ketik nomor RW, misalnya “RW 04”)</label>
                <input id="confirm_text" name="confirm_text" type="text" class="form-control" required autocomplete="off" placeholder="RW 04">
            </div>
            <div class="form-field form-field-full">
                <button type="submit" class="btn-danger" onclick="return confirm('Hapus permanen seluruh data rumah pada satu RW yang dipilih? Data ini tidak dapat dipulihkan.');">Hapus Permanen Data RW</button>
            </div>
        </form>
    </section>
<?php endif; ?>

<?php if ($duplicates !== []): ?>
    <div class="alert alert-warn">
        <strong>Deteksi Potensi Duplikat Nama Penanggung Jawab Rumah Aktif (<?= e(count($duplicates)) ?> nama):</strong>
        <?php foreach (array_slice($duplicates, 0, 5) as $d): ?>
            <span style="display:inline-block;margin-left:0.5rem;">
                <code><?= e($d['nama_norm']) ?></code> (<?= e((int) $d['jumlah']) ?>×: <?= e($d['lokasi']) ?>)
            </span>
        <?php endforeach; ?>
        <?php if (count($duplicates) > 5): ?>
            <span> ...dan <?= e(count($duplicates) - 5) ?> lainnya.</span>
        <?php endif; ?>
    </div>
<?php endif; ?>

<form method="get" action="/admin/warga" class="card filter-bar">
    <div class="form-field">
        <label for="q">Cari Nama / Alamat</label>
        <input id="q" name="q" type="text" class="form-control" value="<?= e((string) ($filters['q'] ?? '')) ?>" placeholder="Ketik kata kunci...">
    </div>
    <div class="form-field">
        <label for="rt_id">RT</label>
        <select id="rt_id" name="rt_id" class="form-control">
            <option value="">Semua RT</option>
            <?php foreach ($rtList as $rt): ?>
                <option value="<?= e((int) $rt['id']) ?>" <?= (int) ($filters['rt_id'] ?? 0) === (int) $rt['id'] ? 'selected' : '' ?>>
                    RW <?= e(sprintf('%02d', (int) $rt['nomor_rw'])) ?> / RT <?= e(sprintf('%02d', (int) $rt['nomor_rt'])) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="form-field">
        <label for="status_pemilahan">Status Pemilahan</label>
        <select id="status_pemilahan" name="status_pemilahan" class="form-control">
            <option value="">Semua</option>
            <?php foreach (['sudah_memilah' => 'Sudah Memilah', 'mengolah' => 'Mengolah', 'belum_memilah' => 'Belum Memilah', 'tidak_diketahui' => 'Kosong'] as $val => $lbl): ?>
                <option value="<?= e($val) ?>" <?= ($filters['status_pemilahan'] ?? '') === $val ? 'selected' : '' ?>><?= e($lbl) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="form-field">
        <label for="audit">Filter Audit</label>
        <select id="audit" name="audit" class="form-control">
            <option value="">Semua Data</option>
            <?php foreach (['belum_lengkap' => 'Belum Lengkap', 'duplikat' => 'Ditandai Duplikat', 'non_aktif' => 'Meninggal/Pindah/Bukan', 'buang_beda_rw' => 'Buang Beda RW', 'unverified' => 'Belum Verifikasi'] as $val => $lbl): ?>
                <option value="<?= e($val) ?>" <?= ($filters['audit'] ?? '') === $val ? 'selected' : '' ?>><?= e($lbl) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <button type="submit" class="btn-primary">Filter</button>
    <a href="/admin/warga" class="btn-outline">Reset</a>
</form>

<section class="card panel">
    <div class="table-wrap">
        <table class="data-table">
            <thead>
                <tr>
                    <th>RT</th>
                    <th>Penanggung Jawab Rumah</th>
                    <th class="text-right">KK di Rumah</th>
                    <th class="text-right">Jiwa</th>
                    <th>Alamat</th>
                    <th>Pemilahan</th>
                    <th>Kang Empos</th>
                    <th>Non-Organik</th>
                    <th>Status</th>
                    <th class="text-right">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($rows === []): ?>
                    <tr>
                        <td colspan="10" class="empty-state">Tidak ada data rumah yang cocok.</td>
                    </tr>
                <?php endif; ?>
                <?php foreach ($rows as $r): ?>
                    <tr>
                        <td><strong>RT <?= e(sprintf('%02d', (int) $r['nomor_rt'])) ?></strong></td>
                        <td>
                            <?= e($r['nama_kepala_keluarga']) ?>
                            <?php if ((int) $r['is_duplikat'] === 1): ?>
                                <span class="pill pill-danger">Duplikat</span>
                            <?php endif; ?>
                            <?php if ((int) $r['buang_beda_rw'] === 1): ?>
                                <span class="pill status-pending">Beda RW</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-right"><?= $r['jml_kk_tercatat'] !== null ? e((int) $r['jml_kk_tercatat']) : '<span class="updated-at">-</span>' ?></td>
                        <td class="text-right"><?= $r['jml_jiwa_tercatat'] !== null ? e((int) $r['jml_jiwa_tercatat']) : '<span class="updated-at">-</span>' ?></td>
                        <td style="max-width:220px;white-space:normal;"><?= e($r['alamat_raw'] ?? '-') ?></td>
                        <td>
                            <?php
                            $sp = (string) $r['status_pemilahan'];
                            $spClass = match ($sp) {
                                'mengolah', 'sudah_memilah' => 'pill-success',
                                'belum_memilah' => 'status-pending',
                                default => 'pill-muted',
                            };
                            ?>
                            <span class="pill <?= e($spClass) ?>"><?= e(str_replace('_', ' ', $sp)) ?></span>
                        </td>
                        <td><?= e($r['terima_kang_empos']) ?></td>
                        <td><?= e(str_replace('_', ' ', (string) $r['pengelolaan_non_organik'])) ?></td>
                        <td>
                            <?php if ((string) $r['status_kependudukan'] === 'aktif'): ?>
                                <span class="pill <?= (int) $r['is_terverifikasi'] === 1 ? 'pill-info' : 'pill-muted' ?>">
                                    <?= (int) $r['is_terverifikasi'] === 1 ? 'Terverifikasi' : 'Aktif' ?>
                                </span>
                            <?php else: ?>
                                <span class="pill pill-danger"><?= e(str_replace('_', ' ', (string) $r['status_kependudukan'])) ?></span>
                            <?php endif; ?>
                        </td>
                        <td class="text-right">
                            <a href="/admin/warga/edit?id=<?= e((int) $r['id']) ?>" class="btn-outline btn-sm">Ubah</a>
                            <form method="post" action="/admin/warga/delete" style="display:inline;" onsubmit="return confirm('Arsipkan data rumah ini?');">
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

    <?php if ($totalPages > 1): ?>
        <?php
        $queryBase = $filters;
        unset($queryBase['rw_id']);
        ?>
        <div class="pagination">
            <span>Halaman <?= e($page) ?> dari <?= e($totalPages) ?></span>
            <div class="pagination-links">
                <?php for ($p = max(1, $page - 3); $p <= min($totalPages, $page + 3); $p++): ?>
                    <?php $qs = http_build_query(array_filter(array_merge($queryBase, ['page' => $p]), static fn($v) => $v !== null && $v !== '')); ?>
                    <a href="/admin/warga?<?= e($qs) ?>" class="page-link<?= $p === $page ? ' is-active' : '' ?>"><?= e($p) ?></a>
                <?php endfor; ?>
            </div>
        </div>
    <?php endif; ?>
</section>

<?php render_site_footer($appConfig); ?>