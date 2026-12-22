<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database;
use App\Models\AuditModel;
use App\Models\SaranaModel;
use App\Models\WilayahModel;
use App\Services\DataNormalizerService;
use App\Services\XlsxReaderService;
use PDO;

final class ImportController extends Controller
{
    private const SESSION_PREVIEW_KEY = 'sampahapp_import_preview';

    public function index(): void
    {
        Auth::requireLogin(['super_admin', 'admin_kelurahan', 'admin_rw']);
        $wilayah = new WilayahModel();
        $audit = new AuditModel();

        $preview = $_SESSION[self::SESSION_PREVIEW_KEY] ?? null;

        $this->render('admin.import.index', [
            'pageTitle' => 'Impor Spreadsheet XLSX/CSV',
            'activeNav' => 'admin_import',
            'user' => Auth::user() ?? [],
            'rwList' => $wilayah->getAllRw(),
            'batches' => $audit->getImportBatches(15),
            'preview' => is_array($preview) ? $preview : null,
            'csrfToken' => Auth::csrfToken(),
            'flash' => Auth::pullFlash(),
        ]);
    }

    public function preview(): void
    {
        Auth::requireLogin(['super_admin', 'admin_kelurahan', 'admin_rw']);
        if (!Auth::verifyCsrf((string) ($_POST['_csrf'] ?? ''))) {
            Auth::flash('error', 'Token CSRF tidak valid.');
            header('Location: /admin/import');
            exit;
        }

        $rwId = (int) ($_POST['rw_id'] ?? 0);
        if ($rwId <= 0) {
            Auth::flash('error', 'Pilih RW tujuan terlebih dahulu.');
            header('Location: /admin/import');
            exit;
        }

        $file = $_FILES['spreadsheet'] ?? null;
        if (!is_array($file) || (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            Auth::flash('error', 'Gagal mengunggah file. Pastikan Anda memilih file .xlsx atau .csv.');
            header('Location: /admin/import');
            exit;
        }

        $origName = (string) ($file['name'] ?? 'upload.xlsx');
        $tmpPath = (string) ($file['tmp_name'] ?? '');
        $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
        if (!in_array($ext, ['xlsx', 'csv'], true)) {
            Auth::flash('error', 'Format file tidak didukung. Gunakan .xlsx atau .csv.');
            header('Location: /admin/import');
            exit;
        }

        try {
            $reader = new XlsxReaderService();
            $sheets = $reader->read($tmpPath, $origName);

            $normalizer = new DataNormalizerService();
            $normalized = $normalizer->normalizeSheets($sheets, (int) ($_POST['fallback_rt'] ?? 1));

            $_SESSION[self::SESSION_PREVIEW_KEY] = [
                'file_name' => $origName,
                'rw_id' => $rwId,
                'sheet_names' => array_keys($sheets),
                'records' => $normalized['records'],
                'notes' => $normalized['notes'],
                'summary' => $normalized['summary'],
            ];

            Auth::flash('success', "File \"{$origName}\" berhasil dibaca. Periksa preview validasi di bawah sebelum menyimpan ke database.");
        } catch (\Throwable $e) {
            Auth::flash('error', 'Gagal memproses file: ' . $e->getMessage());
        }

        header('Location: /admin/import');
        exit;
    }

    public function commit(): void
    {
        Auth::requireLogin(['super_admin', 'admin_kelurahan', 'admin_rw']);
        if (!Auth::verifyCsrf((string) ($_POST['_csrf'] ?? ''))) {
            Auth::flash('error', 'Token CSRF tidak valid.');
            header('Location: /admin/import');
            exit;
        }

        $preview = $_SESSION[self::SESSION_PREVIEW_KEY] ?? null;
        if (!is_array($preview) || empty($preview['records'])) {
            Auth::flash('error', 'Tidak ada data preview untuk disimpan. Silakan unggah file terlebih dahulu.');
            header('Location: /admin/import');
            exit;
        }

        $rwId = (int) ($preview['rw_id'] ?? 0);
        $fileName = (string) ($preview['file_name'] ?? 'upload.xlsx');
        /** @var list<array<string, mixed>> $records */
        $records = $preview['records'];

        $db = Database::connection();
        $wilayah = new WilayahModel($db);
        $saranaModel = new SaranaModel($db);

        $jenisMap = [];
        foreach ($saranaModel->getJenisSarana() as $js) {
            $jenisMap[(string) $js['kode']] = (int) $js['id'];
        }

        $db->beginTransaction();
        try {
            $batchStmt = $db->prepare(
                "INSERT INTO import_batches (user_id, nama_file, rw_id, total_baris, status)
                 VALUES (?, ?, ?, ?, 'processing')"
            );
            $batchStmt->execute([Auth::id(), $fileName, $rwId, count($records)]);
            $batchId = (int) $db->lastInsertId();

            $insertWarga = $db->prepare(
                'INSERT INTO pendataan_warga (
                    rt_id, import_batch_id, no_urut_sumber, nama_kepala_keluarga,
                    jml_kk_tercatat, jml_jiwa_tercatat, alamat_raw, status_rumah,
                    status_kependudukan, is_duplikat, status_pemilahan, is_mengolah,
                    buang_beda_rw, terima_kang_empos, jenis_pengolahan_lain,
                    pengelolaan_non_organik, keterangan_lanjutan, is_terverifikasi
                ) VALUES (
                    :rt_id, :batch_id, :no_urut, :nama,
                    :jml_kk, :jml_jiwa, :alamat, :status_rumah,
                    :status_kependudukan, :is_duplikat, :status_pemilahan, :is_mengolah,
                    :buang_beda_rw, :terima_empos, :pengolahan_lain,
                    :non_organik, :ket, 0
                )'
            );

            $insertSarana = $db->prepare(
                'INSERT INTO sarana_warga (pendataan_id, jenis_sarana_id, jumlah_layak, jumlah_tidak_layak)
                 VALUES (?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE jumlah_layak = VALUES(jumlah_layak), jumlah_tidak_layak = VALUES(jumlah_tidak_layak)'
            );

            $insertUsaha = $db->prepare(
                'INSERT INTO usaha (rt_id, pendataan_id, nama_usaha, kategori_usaha, detail_usaha, jumlah_kamar, jumlah_kamar_terisi, lokasi_usaha, pemilik_tinggal_rw)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1)'
            );

            $rtCache = [];
            $berhasil = 0;
            $peringatan = 0;
            $gagal = 0;
            $errors = [];

            foreach ($records as $idx => $rec) {
                $nomorRt = max(1, (int) ($rec['nomor_rt'] ?? 1));
                if (!isset($rtCache[$nomorRt])) {
                    $rtRow = $wilayah->findRtByNomor($rwId, $nomorRt);
                    if ($rtRow === null) {
                        $rtCache[$nomorRt] = $wilayah->createRt($rwId, $nomorRt, null, null, 'Dibuat otomatis saat impor XLSX');
                    } else {
                        $rtCache[$nomorRt] = (int) $rtRow['id'];
                    }
                }
                $rtId = $rtCache[$nomorRt];

                try {
                    $insertWarga->execute([
                        ':rt_id' => $rtId,
                        ':batch_id' => $batchId,
                        ':no_urut' => $rec['no_urut_sumber'],
                        ':nama' => $rec['nama_kepala_keluarga'],
                        ':jml_kk' => $rec['jml_kk_tercatat'],
                        ':jml_jiwa' => $rec['jml_jiwa_tercatat'],
                        ':alamat' => $rec['alamat_raw'],
                        ':status_rumah' => $rec['status_rumah'],
                        ':status_kependudukan' => $rec['status_kependudukan'],
                        ':is_duplikat' => $rec['is_duplikat'],
                        ':status_pemilahan' => $rec['status_pemilahan'],
                        ':is_mengolah' => $rec['is_mengolah'],
                        ':buang_beda_rw' => $rec['buang_beda_rw'],
                        ':terima_empos' => $rec['terima_kang_empos'],
                        ':pengolahan_lain' => $rec['jenis_pengolahan_lain'],
                        ':non_organik' => $rec['pengelolaan_non_organik'],
                        ':ket' => $rec['keterangan_lanjutan'],
                    ]);
                    $pendataanId = (int) $db->lastInsertId();

                    foreach (($rec['sarana'] ?? []) as $kode => $cnt) {
                        $layak = (int) ($cnt['layak'] ?? 0);
                        $tidak = (int) ($cnt['tidak_layak'] ?? 0);
                        if (($layak > 0 || $tidak > 0) && isset($jenisMap[$kode])) {
                            $insertSarana->execute([$pendataanId, $jenisMap[$kode], $layak, $tidak]);
                        }
                    }

                    if (is_array($rec['usaha'] ?? null)) {
                        $u = $rec['usaha'];
                        $insertUsaha->execute([
                            $rtId,
                            $pendataanId,
                            $u['nama_usaha'] ?? null,
                            $u['kategori_usaha'] ?? 'lainnya',
                            $u['detail_usaha'] ?? null,
                            $u['jumlah_kamar'] ?? null,
                            $u['jumlah_kamar_terisi'] ?? null,
                            $u['lokasi_usaha'] ?? 'dalam_rt',
                        ]);
                    }

                    $berhasil++;
                    if (!empty($rec['warnings'])) {
                        $peringatan++;
                    }
                } catch (\Throwable $rowErr) {
                    $gagal++;
                    if (count($errors) < 30) {
                        $errors[] = "Baris #{$idx}: " . $rowErr->getMessage();
                    }
                }
            }

            $updBatch = $db->prepare(
                "UPDATE import_batches
                 SET baris_berhasil = ?, baris_peringatan = ?, baris_gagal = ?, ringkasan_error = ?, status = 'completed'
                 WHERE id = ?"
            );
            $updBatch->execute([
                $berhasil,
                $peringatan,
                $gagal,
                $errors !== [] ? json_encode($errors, JSON_UNESCAPED_UNICODE) : null,
                $batchId,
            ]);

            $db->commit();
            unset($_SESSION[self::SESSION_PREVIEW_KEY]);

            (new AuditModel($db))->log(Auth::id(), 'import', 'import_batches', $batchId, null, [
                'file' => $fileName,
                'berhasil' => $berhasil,
                'peringatan' => $peringatan,
                'gagal' => $gagal,
            ]);

            Auth::flash('success', "Impor selesai: {$berhasil} baris masuk ({$peringatan} dengan peringatan, {$gagal} gagal).");
        } catch (\Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            Auth::flash('error', 'Impor dibatalkan karena kesalahan sistem: ' . $e->getMessage());
        }

        header('Location: /admin/import');
        exit;
    }

    public function clearPreview(): void
    {
        Auth::requireLogin(['super_admin', 'admin_kelurahan', 'admin_rw']);
        unset($_SESSION[self::SESSION_PREVIEW_KEY]);
        header('Location: /admin/import');
        exit;
    }

    public function rollback(): void
    {
        Auth::requireLogin(['super_admin', 'admin_kelurahan', 'admin_rw']);
        if (!Auth::verifyCsrf((string) ($_POST['_csrf'] ?? ''))) {
            Auth::flash('error', 'Token CSRF tidak valid.');
            header('Location: /admin/import');
            exit;
        }

        $batchId = (int) ($_POST['batch_id'] ?? 0);
        $db = Database::connection();
        $db->beginTransaction();
        try {
            $delUsaha = $db->prepare(
                'DELETE u FROM usaha u INNER JOIN pendataan_warga pw ON pw.id = u.pendataan_id WHERE pw.import_batch_id = ?'
            );
            $delUsaha->execute([$batchId]);

            $delWarga = $db->prepare('DELETE FROM pendataan_warga WHERE import_batch_id = ?');
            $delWarga->execute([$batchId]);

            $upd = $db->prepare("UPDATE import_batches SET status = 'rolled_back' WHERE id = ?");
            $upd->execute([$batchId]);

            $db->commit();
            (new AuditModel($db))->log(Auth::id(), 'rollback', 'import_batches', $batchId);
            Auth::flash('success', "Batch impor #{$batchId} berhasil di-rollback.");
        } catch (\Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            Auth::flash('error', 'Rollback gagal: ' . $e->getMessage());
        }

        header('Location: /admin/import');
        exit;
    }

    public function downloadTemplate(): void
    {
        Auth::requireLogin(['super_admin', 'admin_kelurahan', 'admin_rw']);
        $fileName = 'template-impor-sampah-rt.csv';
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $fileName . '"');

        $out = fopen('php://output', 'wb');
        if ($out === false) {
            exit;
        }
        // UTF-8 BOM agar terbuka rapi di Microsoft Excel
        fwrite($out, "\xEF\xBB\xBF");

        fputcsv($out, ['DATA PENGELOLAAN SAMPAH MANDIRI DAN BERKELANJUTAN (LINGKUP RT)']);
        fputcsv($out, ['KELURAHAN SUKALUYU KECAMATAN CIBEUNYING KALER']);
        fputcsv($out, ['DATA RT : 01 RW : 04']);
        fputcsv($out, [
            'NO', 'NAMA LENGKAP KEPALA KELUARGA', 'JML KK', 'JML JIWA',
            'ALAMAT LENGKAP (JL/GANG/NOMOR)', 'STATUS RUMAH', 'KETERANGAN LANJUTAN',
            'KETERANGAN KHUSUS KOST (JUMLAH KAMAR)', 'STATUS PEMILAHAN',
            'JUMLAH DRUM KOMPOSTER', '', 'JUMLAH LOSEDA', '',
            'JUMLAH KOMPOS PIT/ LUBANG KOMPOS', '', 'MENERIMA KANG EMPOS DARI KELURAHAN', '',
            'JENIS PENGOLAHAN SAMPAH LAINNYA', 'PENGELOLAAN SAMPAH NON ORGANIK (RONGSOK)', '',
        ]);
        fputcsv($out, [
            '', '', '', '', '', '', '', '', '',
            'LAYAK', 'TIDAK LAYAK', 'LAYAK', 'TIDAK LAYAK',
            'LAYAK', 'TIDAK LAYAK', 'ya', 'tidak', '', 'Sedekah', 'Bank Sampah',
        ]);
        fputcsv($out, [
            '', '', '', '', '', '', '', '', '',
            'LAYAK', 'TIDAK LAYAK', 'LAYAK', 'TIDAK LAYAK',
            'LAYAK', 'TIDAK LAYAK', 'ya', 'tidak', '', 'Sedekah', 'Bank Sampah',
        ]);
        // Contoh baris data
        fputcsv($out, [
            '1', 'Budi Santoso', '1', '4', 'Cibeunying Landeuh No. 10', 'MILIK', 'warung', '',
            'Sudah Memilah', '1', '', '', '', '', '', '√', '', '', '√', '',
        ]);
        fputcsv($out, [
            '2', 'Siti Aminah', '1', '3', 'Cibeunying Landeuh No. 12', 'KOST', 'kosan', '8 kamar isi 6',
            'Sudah Memilah, Mengolah', '', '', '1', '', '', '', '', '√', 'Pakan Ayam', '', '√',
        ]);
        fputcsv($out, [
            '3', 'Agus Pratama', '1', '2', 'Cibeunying Landeuh No. 15', 'KONTRAKAN', '', '',
            'Belum Memilah', '', '', '', '', '', '', '', '√', '', '√', '',
        ]);

        fclose($out);
        exit;
    }
}
