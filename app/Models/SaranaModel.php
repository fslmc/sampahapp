<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

final class SaranaModel
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::connection();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getJenisSarana(): array
    {
        return $this->db->query('SELECT * FROM jenis_sarana ORDER BY id ASC')->fetchAll();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getRekapSaranaWarga(?int $rwId = null, ?int $rtId = null): array
    {
        $sql = "SELECT js.id, js.kode, js.nama_sarana, js.satuan,
                       COALESCE(SUM(CASE WHEN pw.deleted_at IS NULL AND pw.status_kependudukan = 'aktif' AND pw.is_duplikat = 0 THEN sw.jumlah_layak ELSE 0 END), 0) AS total_layak,
                       COALESCE(SUM(CASE WHEN pw.deleted_at IS NULL AND pw.status_kependudukan = 'aktif' AND pw.is_duplikat = 0 THEN sw.jumlah_tidak_layak ELSE 0 END), 0) AS total_tidak_layak
                FROM jenis_sarana js
                LEFT JOIN sarana_warga sw ON sw.jenis_sarana_id = js.id
                LEFT JOIN pendataan_warga pw ON pw.id = sw.pendataan_id
                LEFT JOIN rt ON rt.id = pw.rt_id
                WHERE 1=1";
        $params = [];
        if ($rwId !== null && $rwId > 0) {
            $sql .= ' AND (rt.rw_id = ? OR rt.rw_id IS NULL)';
            $params[] = $rwId;
        }
        if ($rtId !== null && $rtId > 0) {
            $sql .= ' AND (rt.id = ? OR rt.id IS NULL)';
            $params[] = $rtId;
        }
        $sql .= ' GROUP BY js.id, js.kode, js.nama_sarana, js.satuan ORDER BY js.id ASC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getSaranaKomunal(?int $rwId = null, ?int $rtId = null): array
    {
        $sql = 'SELECT sk.*, js.kode, js.nama_sarana, js.satuan, rt.nomor_rt, rw.nomor_rw
                FROM sarana_komunal_rt sk
                INNER JOIN jenis_sarana js ON js.id = sk.jenis_sarana_id
                INNER JOIN rt ON rt.id = sk.rt_id
                INNER JOIN rw ON rw.id = rt.rw_id
                WHERE 1=1';
        $params = [];
        if ($rwId !== null && $rwId > 0) {
            $sql .= ' AND rw.id = ?';
            $params[] = $rwId;
        }
        if ($rtId !== null && $rtId > 0) {
            $sql .= ' AND rt.id = ?';
            $params[] = $rtId;
        }
        $sql .= ' ORDER BY rw.nomor_rw ASC, rt.nomor_rt ASC, js.id ASC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function upsertSaranaKomunal(int $rtId, int $jenisSaranaId, int $layak, int $tidakLayak, ?string $lokasi, ?string $catatan): void
    {
        $stmt = $this->db->prepare(
            'INSERT INTO sarana_komunal_rt (rt_id, jenis_sarana_id, jumlah_layak, jumlah_tidak_layak, lokasi_simpan, catatan)
             VALUES (?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE
                jumlah_layak = VALUES(jumlah_layak),
                jumlah_tidak_layak = VALUES(jumlah_tidak_layak),
                lokasi_simpan = VALUES(lokasi_simpan),
                catatan = VALUES(catatan)'
        );
        $stmt->execute([$rtId, $jenisSaranaId, max(0, $layak), max(0, $tidakLayak), $lokasi, $catatan]);
    }

    public function deleteSaranaKomunal(int $id): void
    {
        $stmt = $this->db->prepare('DELETE FROM sarana_komunal_rt WHERE id = ?');
        $stmt->execute([$id]);
    }
}
