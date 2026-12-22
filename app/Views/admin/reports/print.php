<?php

declare(strict_types=1);

/**
 * @var string $pageTitle
 * @var array<string, mixed> $summary
 */

$totals = $summary['totals'] ?? [];
$rekapRt = $summary['rekapRt'] ?? [];
$saranaWarga = $summary['saranaWarga'] ?? [];
$saranaKomunal = $summary['saranaKomunal'] ?? [];
$usahaSummary = $summary['usahaSummary'] ?? [];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title><?= e($pageTitle) ?></title>
    <link rel="stylesheet" href="/assets/css/style.css">
    <style>
        body { background: #fff; padding: 1.5rem; }
        .print-header { text-align: center; border-bottom: 2px solid #16241d; padding-bottom: 0.75rem; margin-bottom: 1.25rem; }
        .print-header h1 { margin: 0; font-size: 1.25rem; }
        .print-header p { margin: 0.25rem 0 0; font-size: 0.9rem; color: #334155; }
    </style>
</head>
<body>
    <div class="no-print" style="margin-bottom:1rem;display:flex;gap:0.5rem;">
        <button onclick="window.print()" class="btn-primary">Cetak / Simpan sebagai PDF</button>
        <a href="/admin/reports" class="btn-outline">Kembali</a>
    </div>

    <div class="print-header">
        <h1>LAPORAN REKAPITULASI PENGELOLAAN SAMPAH MANDIRI &amp; BERKELANJUTAN</h1>
        <p>KELURAHAN SUKALUYU, KECAMATAN CIBEUNYING KALER, KOTA BANDUNG</p>
        <p>Tanggal cetak: <?= e(date('d F Y, H:i')) ?> WIB</p>
    </div>

    <section style="display:grid;grid-template-columns:repeat(4,1fr);gap:0.75rem;margin-bottom:1.25rem;">
        <div class="card" style="padding:0.75rem;box-shadow:none;"><div class="stat-label">Rumah Aktif Terdata</div><strong><?= e((int) ($totals['totalAktif'] ?? 0)) ?></strong></div>
        <div class="card" style="padding:0.75rem;box-shadow:none;"><div class="stat-label">KK / Jiwa Tercatat</div><strong><?= e((int) ($totals['totalKk'] ?? 0)) ?> KK / <?= e((int) ($totals['totalJiwa'] ?? 0)) ?> jiwa</strong></div>
        <div class="card" style="padding:0.75rem;box-shadow:none;"><div class="stat-label">Persentase Rumah Memilah / Mengolah</div><strong><?= e(number_format((float) ($totals['persenMemilah'] ?? 0), 1)) ?>%</strong></div>
        <div class="card" style="padding:0.75rem;box-shadow:none;"><div class="stat-label">Rumah Penerima Kang Empos</div><strong><?= e((int) ($totals['kangEmpos'] ?? 0)) ?></strong></div>
    </section>

    <h2 style="font-size:1rem;margin:0 0 0.5rem;">A. Rekapitulasi per RT</h2>
    <table class="data-table" style="margin-bottom:1.25rem;">
        <thead>
            <tr>
                <th>Wilayah</th>
                <th class="text-right">Rumah Aktif</th>
                <th class="text-right">KK Tercatat</th>
                <th class="text-right">Jiwa</th>
                <th class="text-right">Rumah Memilah</th>
                <th class="text-right">Rumah Belum</th>
                <th class="text-right">Kosong</th>
                <th class="text-right">% Rumah Memilah</th>
                <th class="text-right">Rumah Terima Kang Empos</th>
                <th class="text-right">Rumah Sedekah</th>
                <th class="text-right">Rumah Bank Sampah</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($rekapRt as $r): ?>
                <tr>
                    <td>RW <?= e(sprintf('%02d', (int) $r['nomor_rw'])) ?> / RT <?= e(sprintf('%02d', (int) $r['nomor_rt'])) ?></td>
                    <td class="text-right"><?= e((int) $r['total_aktif']) ?></td>
                    <td class="text-right"><?= e((int) $r['total_kk_tercatat']) ?></td>
                    <td class="text-right"><?= e((int) $r['total_jiwa']) ?></td>
                    <td class="text-right"><?= e((int) $r['jumlah_memilah']) ?></td>
                    <td class="text-right"><?= e((int) $r['jumlah_belum_memilah']) ?></td>
                    <td class="text-right"><?= e((int) $r['jumlah_pemilahan_kosong']) ?></td>
                    <td class="text-right"><?= e(number_format((float) $r['persen_pemilahan_terdata'], 1)) ?>%</td>
                    <td class="text-right"><?= e((int) $r['jumlah_terima_kang_empos']) ?></td>
                    <td class="text-right"><?= e((int) $r['jumlah_sedekah']) ?></td>
                    <td class="text-right"><?= e((int) $r['jumlah_bank_sampah']) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <h2 style="font-size:1rem;margin:0 0 0.5rem;">B. Sarana Pengolahan Organik (Skala Rumah Tangga)</h2>
    <table class="data-table" style="margin-bottom:1.25rem;">
        <thead><tr><th>Jenis Sarana</th><th class="text-right">Layak</th><th class="text-right">Tidak Layak</th></tr></thead>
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

    <?php if ($saranaKomunal !== []): ?>
        <h2 style="font-size:1rem;margin:0 0 0.5rem;">C. Sarana Komunal Tingkat RT</h2>
        <ul style="font-size:0.88rem;margin:0 0 1.25rem;">
            <?php foreach ($saranaKomunal as $sk): ?>
                <li>RT <?= e(sprintf('%02d', (int) $sk['nomor_rt'])) ?>: <?= e((int) $sk['jumlah_layak']) ?> <?= e($sk['satuan']) ?> <?= e($sk['nama_sarana']) ?> (<?= e($sk['lokasi_simpan'] ?? '-') ?>)</li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <?php if ($usahaSummary !== []): ?>
        <h2 style="font-size:1rem;margin:0 0 0.5rem;">D. Rekap Unit Usaha &amp; Kost</h2>
        <table class="data-table" style="width:auto;">
            <thead><tr><th>Kategori</th><th class="text-right">Jumlah</th><th class="text-right">Total Kamar</th></tr></thead>
            <tbody>
                <?php foreach ($usahaSummary as $u): ?>
                    <tr>
                        <td style="text-transform:capitalize;"><?= e(str_replace('_', ' ', (string) $u['kategori_usaha'])) ?></td>
                        <td class="text-right"><?= e((int) $u['jumlah']) ?></td>
                        <td class="text-right"><?= (int) $u['total_kamar'] > 0 ? e((int) $u['total_kamar']) : '-' ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</body>
</html>
