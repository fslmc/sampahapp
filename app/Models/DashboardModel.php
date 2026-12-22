<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

/**
 * Menyediakan ringkasan agregat publik dari MySQL (tanpa membocorkan data pribadi/nama KK).
 */
final class DashboardModel
{
    /**
     * @return array<string, mixed>
     */
    public function getPublicSummary(?int $rwId = null, ?int $rtId = null): array
    {
        try {
            $db = Database::connection();
            $wilayahModel = new WilayahModel($db);
            $saranaModel = new SaranaModel($db);
            $usahaModel = new UsahaModel($db);
            $timbulanModel = new TimbulanModel($db);

            $rwList = $wilayahModel->getAllRw();
            $rtList = $wilayahModel->getAllRt($rwId);

            // Rekap per RT dari SQL View v_rekap_rt
            $sql = 'SELECT * FROM v_rekap_rt WHERE 1=1';
            $params = [];
            if ($rwId !== null && $rwId > 0) {
                $sql .= ' AND rw_id = ?';
                $params[] = $rwId;
            }
            if ($rtId !== null && $rtId > 0) {
                $sql .= ' AND rt_id = ?';
                $params[] = $rtId;
            }
            $sql .= ' ORDER BY nomor_rw ASC, nomor_rt ASC';
            $stmt = $db->prepare($sql);
            $stmt->execute($params);
            $rekapRt = $stmt->fetchAll();

            $totalAktif = 0;
            $totalKk = 0;
            $totalJiwa = 0;
            $memilah = 0;
            $mengolah = 0;
            $belumMemilah = 0;
            $pemilahanKosong = 0;
            $kangEmpos = 0;
            $sedekah = 0;
            $bankSampah = 0;
            $buangBedaRw = 0;
            $nonAktif = 0;
            $duplikat = 0;
            $perluVerifikasi = 0;

            foreach ($rekapRt as $row) {
                $totalAktif += (int) $row['total_aktif'];
                $totalKk += (int) $row['total_kk_tercatat'];
                $totalJiwa += (int) $row['total_jiwa'];
                $memilah += (int) $row['jumlah_memilah'];
                $mengolah += (int) $row['jumlah_mengolah'];
                $belumMemilah += (int) $row['jumlah_belum_memilah'];
                $pemilahanKosong += (int) $row['jumlah_pemilahan_kosong'];
                $kangEmpos += (int) $row['jumlah_terima_kang_empos'];
                $sedekah += (int) $row['jumlah_sedekah'];
                $bankSampah += (int) $row['jumlah_bank_sampah'];
                $buangBedaRw += (int) $row['jumlah_buang_beda_rw'];
                $nonAktif += (int) $row['jumlah_non_aktif'];
                $duplikat += (int) $row['jumlah_duplikat'];
                $perluVerifikasi += (int) $row['jumlah_perlu_verifikasi'];
            }

            $basisTerdata = $memilah + $belumMemilah;
            $persenMemilah = $basisTerdata > 0 ? round(($memilah / $basisTerdata) * 100, 1) : 0.0;

            $saranaWarga = $saranaModel->getRekapSaranaWarga($rwId, $rtId);
            $saranaKomunal = $saranaModel->getSaranaKomunal($rwId, $rtId);
            $usahaSummary = $usahaModel->getSummaryByKategori($rwId, $rtId);
            $jadwalAngkut = $wilayahModel->getJadwalAngkut($rwId);
            $timbulanTotal = $timbulanModel->getTotalSummary($rwId, $rtId);

            return [
                'dbConnected' => true,
                'lastUpdated' => date('d M Y, H:i') . ' WIB',
                'filters' => [
                    'rw_id' => $rwId,
                    'rt_id' => $rtId,
                ],
                'rwList' => $rwList,
                'rtList' => $rtList,
                'hasWargaData' => $totalAktif > 0 || $nonAktif > 0 || $duplikat > 0,
                'totals' => [
                    'totalAktif' => $totalAktif,
                    'totalKk' => $totalKk,
                    'totalJiwa' => $totalJiwa,
                    'memilah' => $memilah,
                    'mengolah' => $mengolah,
                    'belumMemilah' => $belumMemilah,
                    'pemilahanKosong' => $pemilahanKosong,
                    'persenMemilah' => $persenMemilah,
                    'kangEmpos' => $kangEmpos,
                    'sedekah' => $sedekah,
                    'bankSampah' => $bankSampah,
                    'buangBedaRw' => $buangBedaRw,
                    'nonAktif' => $nonAktif,
                    'duplikat' => $duplikat,
                    'perluVerifikasi' => $perluVerifikasi,
                ],
                'rekapRt' => $rekapRt,
                'saranaWarga' => $saranaWarga,
                'saranaKomunal' => $saranaKomunal,
                'usahaSummary' => $usahaSummary,
                'jadwalAngkut' => $jadwalAngkut,
                'timbulanTotal' => $timbulanTotal,
            ];
        } catch (\Throwable $e) {
            return [
                'dbConnected' => false,
                'dbError' => $e->getMessage(),
                'lastUpdated' => date('d M Y, H:i') . ' WIB',
                'filters' => ['rw_id' => $rwId, 'rt_id' => $rtId],
                'rwList' => [],
                'rtList' => [],
                'hasWargaData' => false,
                'totals' => [
                    'totalAktif' => 0, 'totalKk' => 0, 'totalJiwa' => 0,
                    'memilah' => 0, 'mengolah' => 0, 'belumMemilah' => 0,
                    'pemilahanKosong' => 0, 'persenMemilah' => 0.0,
                    'kangEmpos' => 0, 'sedekah' => 0, 'bankSampah' => 0,
                    'buangBedaRw' => 0, 'nonAktif' => 0, 'duplikat' => 0,
                    'perluVerifikasi' => 0,
                ],
                'rekapRt' => [],
                'saranaWarga' => [],
                'saranaKomunal' => [],
                'usahaSummary' => [],
                'jadwalAngkut' => [],
                'timbulanTotal' => ['organik' => 0.0, 'anorganik' => 0.0, 'residu' => 0.0, 'total' => 0.0],
            ];
        }
    }
}
