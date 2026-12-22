<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Models\AuditModel;
use App\Models\DashboardModel;
use App\Models\WargaModel;
use App\Models\WilayahModel;

final class ReportController extends Controller
{
    public function index(): void
    {
        Auth::requireLogin();
        $wilayah = new WilayahModel();
        $rwId = isset($_GET['rw_id']) && $_GET['rw_id'] !== '' ? (int) $_GET['rw_id'] : null;
        $rtId = isset($_GET['rt_id']) && $_GET['rt_id'] !== '' ? (int) $_GET['rt_id'] : null;

        $summary = (new DashboardModel())->getPublicSummary($rwId, $rtId);

        $this->render('admin.reports.index', [
            'pageTitle' => 'Laporan Kelurahan / DLH',
            'activeNav' => 'admin_reports',
            'user' => Auth::user() ?? [],
            'summary' => $summary,
            'rwList' => $wilayah->getAllRw(),
            'rtList' => $wilayah->getAllRt($rwId),
            'filters' => ['rw_id' => $rwId, 'rt_id' => $rtId],
            'flash' => Auth::pullFlash(),
        ]);
    }

    public function exportCsv(): void
    {
        Auth::requireLogin();
        $rwId = isset($_GET['rw_id']) && $_GET['rw_id'] !== '' ? (int) $_GET['rw_id'] : null;
        $rtId = isset($_GET['rt_id']) && $_GET['rt_id'] !== '' ? (int) $_GET['rt_id'] : null;
        $type = (string) ($_GET['type'] ?? 'rekap');

        $fileName = 'laporan-sampah-' . $type . '-' . date('Ymd-His') . '.csv';
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $fileName . '"');

        $out = fopen('php://output', 'wb');
        if ($out === false) {
            exit;
        }
        // UTF-8 BOM agar karakter Indonesia terbaca rapi di Microsoft Excel
        fwrite($out, "\xEF\xBB\xBF");

        if ($type === 'warga') {
            $rows = (new WargaModel())->getForExport($rwId, $rtId);
            fputcsv($out, [
                'RW', 'RT', 'No Urut', 'Nama Kepala Keluarga', 'Jml KK', 'Jml Jiwa',
                'Alamat', 'Status Rumah', 'Status Kependudukan', 'Duplikat',
                'Status Pemilahan', 'Mengolah', 'Buang Beda RW', 'Terima Kang Empos',
                'Pengolahan Lain', 'Non-Organik', 'Keterangan Lanjutan', 'Terverifikasi',
            ]);
            foreach ($rows as $r) {
                fputcsv($out, [
                    sprintf('RW %02d', (int) $r['nomor_rw']),
                    sprintf('RT %02d', (int) $r['nomor_rt']),
                    $r['no_urut_sumber'],
                    $r['nama_kepala_keluarga'],
                    $r['jml_kk_tercatat'],
                    $r['jml_jiwa_tercatat'],
                    $r['alamat_raw'],
                    $r['status_rumah'],
                    $r['status_kependudukan'],
                    (int) $r['is_duplikat'] === 1 ? 'Ya' : 'Tidak',
                    $r['status_pemilahan'],
                    (int) $r['is_mengolah'] === 1 ? 'Ya' : 'Tidak',
                    (int) $r['buang_beda_rw'] === 1 ? 'Ya' : 'Tidak',
                    $r['terima_kang_empos'],
                    $r['jenis_pengolahan_lain'],
                    $r['pengelolaan_non_organik'],
                    $r['keterangan_lanjutan'],
                    (int) $r['is_terverifikasi'] === 1 ? 'Ya' : 'Belum',
                ]);
            }
        } else {
            $summary = (new DashboardModel())->getPublicSummary($rwId, $rtId);
            fputcsv($out, [
                'Kelurahan', 'RW', 'RT', 'Rumah Aktif', 'Total KK Tercatat', 'Total Jiwa',
                'Rumah Memilah/Mengolah', 'Rumah Mengolah', 'Rumah Belum Memilah', 'Rumah Belum Terdata',
                'Persen Rumah Memilah (%)', 'Rumah Terima Kang Empos', 'Rumah Sedekah', 'Rumah Bank Sampah',
                'Buang Beda RW', 'Non-Aktif', 'Duplikat', 'Perlu Verifikasi',
            ]);
            foreach ($summary['rekapRt'] as $r) {
                fputcsv($out, [
                    $r['nama_kelurahan'],
                    sprintf('RW %02d', (int) $r['nomor_rw']),
                    sprintf('RT %02d', (int) $r['nomor_rt']),
                    $r['total_aktif'],
                    $r['total_kk_tercatat'],
                    $r['total_jiwa'],
                    $r['jumlah_memilah'],
                    $r['jumlah_mengolah'],
                    $r['jumlah_belum_memilah'],
                    $r['jumlah_pemilahan_kosong'],
                    $r['persen_pemilahan_terdata'],
                    $r['jumlah_terima_kang_empos'],
                    $r['jumlah_sedekah'],
                    $r['jumlah_bank_sampah'],
                    $r['jumlah_buang_beda_rw'],
                    $r['jumlah_non_aktif'],
                    $r['jumlah_duplikat'],
                    $r['jumlah_perlu_verifikasi'],
                ]);
            }
        }

        fclose($out);
        (new AuditModel())->log(Auth::id(), 'export', 'laporan_' . $type, null, null, ['rw_id' => $rwId, 'rt_id' => $rtId]);
        exit;
    }

    public function printView(): void
    {
        Auth::requireLogin();
        $rwId = isset($_GET['rw_id']) && $_GET['rw_id'] !== '' ? (int) $_GET['rw_id'] : null;
        $rtId = isset($_GET['rt_id']) && $_GET['rt_id'] !== '' ? (int) $_GET['rt_id'] : null;
        $summary = (new DashboardModel())->getPublicSummary($rwId, $rtId);

        $this->render('admin.reports.print', [
            'pageTitle' => 'Cetak Laporan Pengelolaan Sampah',
            'summary' => $summary,
        ]);
    }
}
