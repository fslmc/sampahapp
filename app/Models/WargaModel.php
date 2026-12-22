<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

final class WargaModel
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::connection();
    }

    /**
     * @param array<string, mixed> $filters
     * @return array{rows: list<array<string, mixed>>, total: int}
     */
    public function paginate(array $filters = [], int $page = 1, int $perPage = 25): array
    {
        $where = ['pw.deleted_at IS NULL'];
        $params = [];

        if (!empty($filters['rw_id'])) {
            $where[] = 'rw.id = ?';
            $params[] = (int) $filters['rw_id'];
        }
        if (!empty($filters['rt_id'])) {
            $where[] = 'pw.rt_id = ?';
            $params[] = (int) $filters['rt_id'];
        }
        if (!empty($filters['status_pemilahan'])) {
            $where[] = 'pw.status_pemilahan = ?';
            $params[] = (string) $filters['status_pemilahan'];
        }
        if (!empty($filters['status_kependudukan'])) {
            $where[] = 'pw.status_kependudukan = ?';
            $params[] = (string) $filters['status_kependudukan'];
        }
        if (!empty($filters['audit'])) {
            switch ((string) $filters['audit']) {
                case 'duplikat':
                    $where[] = 'pw.is_duplikat = 1';
                    break;
                case 'non_aktif':
                    $where[] = "pw.status_kependudukan <> 'aktif'";
                    break;
                case 'belum_lengkap':
                    $where[] = "(pw.jml_kk_tercatat IS NULL OR pw.status_pemilahan = 'tidak_diketahui' OR pw.alamat_raw IS NULL OR pw.alamat_raw = '')";
                    break;
                case 'buang_beda_rw':
                    $where[] = 'pw.buang_beda_rw = 1';
                    break;
                case 'unverified':
                    $where[] = 'pw.is_terverifikasi = 0';
                    break;
            }
        }
        if (!empty($filters['q'])) {
            $where[] = '(pw.nama_kepala_keluarga LIKE ? OR pw.alamat_raw LIKE ? OR pw.keterangan_lanjutan LIKE ?)';
            $like = '%' . (string) $filters['q'] . '%';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        $whereSql = implode(' AND ', $where);

        $countStmt = $this->db->prepare(
            "SELECT COUNT(*) FROM pendataan_warga pw
             INNER JOIN rt ON rt.id = pw.rt_id
             INNER JOIN rw ON rw.id = rt.rw_id
             WHERE {$whereSql}"
        );
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $offset = max(0, ($page - 1) * $perPage);
        $sql = "SELECT pw.*, rt.nomor_rt, rw.nomor_rw, rw.id AS rw_id,
                       (SELECT COUNT(*) FROM usaha u WHERE u.pendataan_id = pw.id) AS jml_usaha
                FROM pendataan_warga pw
                INNER JOIN rt ON rt.id = pw.rt_id
                INNER JOIN rw ON rw.id = rt.rw_id
                WHERE {$whereSql}
                ORDER BY rw.nomor_rw ASC, rt.nomor_rt ASC, pw.no_urut_sumber ASC, pw.id ASC
                LIMIT {$perPage} OFFSET {$offset}";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        return ['rows' => $rows, 'total' => $total];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT pw.*, rt.nomor_rt, rt.rw_id, rw.nomor_rw
             FROM pendataan_warga pw
             INNER JOIN rt ON rt.id = pw.rt_id
             INNER JOIN rw ON rw.id = rt.rw_id
             WHERE pw.id = ? AND pw.deleted_at IS NULL
             LIMIT 1'
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if ($row === false) {
            return null;
        }

        $saranaStmt = $this->db->prepare(
            'SELECT js.id AS jenis_sarana_id, js.kode, js.nama_sarana, js.satuan,
                    COALESCE(sw.jumlah_layak, 0) AS jumlah_layak,
                    COALESCE(sw.jumlah_tidak_layak, 0) AS jumlah_tidak_layak,
                    sw.catatan
             FROM jenis_sarana js
             LEFT JOIN sarana_warga sw ON sw.jenis_sarana_id = js.id AND sw.pendataan_id = ?
             ORDER BY js.id ASC'
        );
        $saranaStmt->execute([$id]);
        $row['sarana'] = $saranaStmt->fetchAll();

        return $row;
    }

    /**
     * @param array<string, mixed> $data
     * @param array<int, array{layak: int, tidak_layak: int}> $saranaMap
     */
    public function create(array $data, array $saranaMap = []): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO pendataan_warga (
                rt_id, import_batch_id, no_urut_sumber, no_kk, nama_kepala_keluarga,
                jml_kk_tercatat, jml_jiwa_tercatat, jml_jiwa_tinggal, alamat_raw,
                status_rumah, status_kependudukan, is_duplikat, duplicate_of_id,
                status_pemilahan, is_mengolah, buang_beda_rw, terima_kang_empos,
                jenis_pengolahan_lain, pengelolaan_non_organik, keterangan_lanjutan,
                is_terverifikasi, verified_at
            ) VALUES (
                :rt_id, :import_batch_id, :no_urut_sumber, :no_kk, :nama_kepala_keluarga,
                :jml_kk_tercatat, :jml_jiwa_tercatat, :jml_jiwa_tinggal, :alamat_raw,
                :status_rumah, :status_kependudukan, :is_duplikat, :duplicate_of_id,
                :status_pemilahan, :is_mengolah, :buang_beda_rw, :terima_kang_empos,
                :jenis_pengolahan_lain, :pengelolaan_non_organik, :keterangan_lanjutan,
                :is_terverifikasi, :verified_at
            )'
        );

        $isVerified = !empty($data['is_terverifikasi']) ? 1 : 0;
        $stmt->execute([
            ':rt_id' => (int) $data['rt_id'],
            ':import_batch_id' => !empty($data['import_batch_id']) ? (int) $data['import_batch_id'] : null,
            ':no_urut_sumber' => isset($data['no_urut_sumber']) && $data['no_urut_sumber'] !== '' ? (int) $data['no_urut_sumber'] : null,
            ':no_kk' => ($data['no_kk'] ?? '') !== '' ? (string) $data['no_kk'] : null,
            ':nama_kepala_keluarga' => trim((string) $data['nama_kepala_keluarga']),
            ':jml_kk_tercatat' => isset($data['jml_kk_tercatat']) && $data['jml_kk_tercatat'] !== '' ? (int) $data['jml_kk_tercatat'] : null,
            ':jml_jiwa_tercatat' => isset($data['jml_jiwa_tercatat']) && $data['jml_jiwa_tercatat'] !== '' ? (int) $data['jml_jiwa_tercatat'] : null,
            ':jml_jiwa_tinggal' => isset($data['jml_jiwa_tinggal']) && $data['jml_jiwa_tinggal'] !== '' ? (int) $data['jml_jiwa_tinggal'] : null,
            ':alamat_raw' => ($data['alamat_raw'] ?? '') !== '' ? trim((string) $data['alamat_raw']) : null,
            ':status_rumah' => (string) ($data['status_rumah'] ?? 'tidak_diketahui'),
            ':status_kependudukan' => (string) ($data['status_kependudukan'] ?? 'aktif'),
            ':is_duplikat' => !empty($data['is_duplikat']) ? 1 : 0,
            ':duplicate_of_id' => !empty($data['duplicate_of_id']) ? (int) $data['duplicate_of_id'] : null,
            ':status_pemilahan' => (string) ($data['status_pemilahan'] ?? 'tidak_diketahui'),
            ':is_mengolah' => !empty($data['is_mengolah']) ? 1 : 0,
            ':buang_beda_rw' => !empty($data['buang_beda_rw']) ? 1 : 0,
            ':terima_kang_empos' => (string) ($data['terima_kang_empos'] ?? 'tidak_diketahui'),
            ':jenis_pengolahan_lain' => ($data['jenis_pengolahan_lain'] ?? '') !== '' ? trim((string) $data['jenis_pengolahan_lain']) : null,
            ':pengelolaan_non_organik' => (string) ($data['pengelolaan_non_organik'] ?? 'tidak_diketahui'),
            ':keterangan_lanjutan' => ($data['keterangan_lanjutan'] ?? '') !== '' ? trim((string) $data['keterangan_lanjutan']) : null,
            ':is_terverifikasi' => $isVerified,
            ':verified_at' => $isVerified === 1 ? date('Y-m-d H:i:s') : null,
        ]);

        $id = (int) $this->db->lastInsertId();
        $this->syncSarana($id, $saranaMap);
        return $id;
    }

    /**
     * @param array<string, mixed> $data
     * @param array<int, array{layak: int, tidak_layak: int}> $saranaMap
     */
    public function update(int $id, array $data, array $saranaMap = []): void
    {
        $stmt = $this->db->prepare(
            'UPDATE pendataan_warga SET
                rt_id = :rt_id,
                no_kk = :no_kk,
                nama_kepala_keluarga = :nama_kepala_keluarga,
                jml_kk_tercatat = :jml_kk_tercatat,
                jml_jiwa_tercatat = :jml_jiwa_tercatat,
                jml_jiwa_tinggal = :jml_jiwa_tinggal,
                alamat_raw = :alamat_raw,
                status_rumah = :status_rumah,
                status_kependudukan = :status_kependudukan,
                is_duplikat = :is_duplikat,
                status_pemilahan = :status_pemilahan,
                is_mengolah = :is_mengolah,
                buang_beda_rw = :buang_beda_rw,
                terima_kang_empos = :terima_kang_empos,
                jenis_pengolahan_lain = :jenis_pengolahan_lain,
                pengelolaan_non_organik = :pengelolaan_non_organik,
                keterangan_lanjutan = :keterangan_lanjutan,
                is_terverifikasi = :is_terverifikasi,
                verified_at = :verified_at
             WHERE id = :id AND deleted_at IS NULL'
        );

        $isVerified = !empty($data['is_terverifikasi']) ? 1 : 0;
        $stmt->execute([
            ':id' => $id,
            ':rt_id' => (int) $data['rt_id'],
            ':no_kk' => ($data['no_kk'] ?? '') !== '' ? (string) $data['no_kk'] : null,
            ':nama_kepala_keluarga' => trim((string) $data['nama_kepala_keluarga']),
            ':jml_kk_tercatat' => isset($data['jml_kk_tercatat']) && $data['jml_kk_tercatat'] !== '' ? (int) $data['jml_kk_tercatat'] : null,
            ':jml_jiwa_tercatat' => isset($data['jml_jiwa_tercatat']) && $data['jml_jiwa_tercatat'] !== '' ? (int) $data['jml_jiwa_tercatat'] : null,
            ':jml_jiwa_tinggal' => isset($data['jml_jiwa_tinggal']) && $data['jml_jiwa_tinggal'] !== '' ? (int) $data['jml_jiwa_tinggal'] : null,
            ':alamat_raw' => ($data['alamat_raw'] ?? '') !== '' ? trim((string) $data['alamat_raw']) : null,
            ':status_rumah' => (string) ($data['status_rumah'] ?? 'tidak_diketahui'),
            ':status_kependudukan' => (string) ($data['status_kependudukan'] ?? 'aktif'),
            ':is_duplikat' => !empty($data['is_duplikat']) ? 1 : 0,
            ':status_pemilahan' => (string) ($data['status_pemilahan'] ?? 'tidak_diketahui'),
            ':is_mengolah' => !empty($data['is_mengolah']) ? 1 : 0,
            ':buang_beda_rw' => !empty($data['buang_beda_rw']) ? 1 : 0,
            ':terima_kang_empos' => (string) ($data['terima_kang_empos'] ?? 'tidak_diketahui'),
            ':jenis_pengolahan_lain' => ($data['jenis_pengolahan_lain'] ?? '') !== '' ? trim((string) $data['jenis_pengolahan_lain']) : null,
            ':pengelolaan_non_organik' => (string) ($data['pengelolaan_non_organik'] ?? 'tidak_diketahui'),
            ':keterangan_lanjutan' => ($data['keterangan_lanjutan'] ?? '') !== '' ? trim((string) $data['keterangan_lanjutan']) : null,
            ':is_terverifikasi' => $isVerified,
            ':verified_at' => $isVerified === 1 ? date('Y-m-d H:i:s') : null,
        ]);

        if ($saranaMap !== []) {
            $this->syncSarana($id, $saranaMap);
        }
    }

    /**
     * @param array<int, array{layak: int, tidak_layak: int}> $saranaMap
     */
    public function syncSarana(int $pendataanId, array $saranaMap): void
    {
        $upsert = $this->db->prepare(
            'INSERT INTO sarana_warga (pendataan_id, jenis_sarana_id, jumlah_layak, jumlah_tidak_layak)
             VALUES (?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE jumlah_layak = VALUES(jumlah_layak), jumlah_tidak_layak = VALUES(jumlah_tidak_layak)'
        );
        $delete = $this->db->prepare(
            'DELETE FROM sarana_warga WHERE pendataan_id = ? AND jenis_sarana_id = ?'
        );

        foreach ($saranaMap as $jenisSaranaId => $counts) {
            $layak = max(0, (int) ($counts['layak'] ?? 0));
            $tidakLayak = max(0, (int) ($counts['tidak_layak'] ?? 0));
            if ($layak > 0 || $tidakLayak > 0) {
                $upsert->execute([$pendataanId, (int) $jenisSaranaId, $layak, $tidakLayak]);
            } else {
                $delete->execute([$pendataanId, (int) $jenisSaranaId]);
            }
        }
    }

    public function softDelete(int $id): void
    {
        $stmt = $this->db->prepare('UPDATE pendataan_warga SET deleted_at = NOW() WHERE id = ?');
        $stmt->execute([$id]);
    }

    /**
     * Hapus permanen seluruh data pendataan rumah pada satu RW saja.
     * Relasi sarana_warga dan kk_rumah ikut terhapus melalui foreign key cascade.
     *
     * @return array{rumah_deleted: int, usaha_deleted: int}
     */
    public function wipeByRw(int $rwId): array
    {
        $this->db->beginTransaction();
        try {
            $delUsaha = $this->db->prepare(
                'DELETE u FROM usaha u
                 INNER JOIN pendataan_warga pw ON pw.id = u.pendataan_id
                 INNER JOIN rt ON rt.id = pw.rt_id
                 WHERE rt.rw_id = ?'
            );
            $delUsaha->execute([$rwId]);
            $usahaDeleted = $delUsaha->rowCount();

            $delRumah = $this->db->prepare(
                'DELETE pw FROM pendataan_warga pw
                 INNER JOIN rt ON rt.id = pw.rt_id
                 WHERE rt.rw_id = ?'
            );
            $delRumah->execute([$rwId]);
            $rumahDeleted = $delRumah->rowCount();

            $this->db->commit();
            return ['rumah_deleted' => $rumahDeleted, 'usaha_deleted' => $usahaDeleted];
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Cari potensi duplikat nama kepala keluarga lintas/dalam RT.
     *
     * @return list<array<string, mixed>>
     */
    public function findPotentialDuplicates(?int $rwId = null): array
    {
        $sql = "SELECT LOWER(TRIM(pw.nama_kepala_keluarga)) AS nama_norm,
                       COUNT(*) AS jumlah,
                       GROUP_CONCAT(CONCAT('RT ', LPAD(rt.nomor_rt, 2, '0'), ' (#', pw.id, ')') ORDER BY rt.nomor_rt, pw.id SEPARATOR ', ') AS lokasi
                FROM pendataan_warga pw
                INNER JOIN rt ON rt.id = pw.rt_id
                WHERE pw.deleted_at IS NULL AND pw.status_kependudukan = 'aktif'";
        $params = [];
        if ($rwId !== null && $rwId > 0) {
            $sql .= ' AND rt.rw_id = ?';
            $params[] = $rwId;
        }
        $sql .= ' GROUP BY LOWER(TRIM(pw.nama_kepala_keluarga)) HAVING COUNT(*) > 1 ORDER BY jumlah DESC, nama_norm ASC LIMIT 50';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getForExport(?int $rwId = null, ?int $rtId = null): array
    {
        $sql = 'SELECT rw.nomor_rw, rt.nomor_rt, pw.no_urut_sumber, pw.nama_kepala_keluarga,
                       pw.jml_kk_tercatat, pw.jml_jiwa_tercatat, pw.alamat_raw,
                       pw.status_rumah, pw.status_kependudukan, pw.is_duplikat,
                       pw.status_pemilahan, pw.is_mengolah, pw.buang_beda_rw,
                       pw.terima_kang_empos, pw.jenis_pengolahan_lain,
                       pw.pengelolaan_non_organik, pw.keterangan_lanjutan, pw.is_terverifikasi
                FROM pendataan_warga pw
                INNER JOIN rt ON rt.id = pw.rt_id
                INNER JOIN rw ON rw.id = rt.rw_id
                WHERE pw.deleted_at IS NULL';
        $params = [];
        if ($rwId !== null && $rwId > 0) {
            $sql .= ' AND rw.id = ?';
            $params[] = $rwId;
        }
        if ($rtId !== null && $rtId > 0) {
            $sql .= ' AND rt.id = ?';
            $params[] = $rtId;
        }
        $sql .= ' ORDER BY rw.nomor_rw ASC, rt.nomor_rt ASC, pw.no_urut_sumber ASC, pw.id ASC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
}
