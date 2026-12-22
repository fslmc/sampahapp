<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

final class UsahaModel
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::connection();
    }

    /**
     * @param array<string, mixed> $filters
     * @return list<array<string, mixed>>
     */
    public function getAll(array $filters = []): array
    {
        $sql = 'SELECT u.*, rt.nomor_rt, rw.nomor_rw, pw.nama_kepala_keluarga
                FROM usaha u
                INNER JOIN rt ON rt.id = u.rt_id
                INNER JOIN rw ON rw.id = rt.rw_id
                LEFT JOIN pendataan_warga pw ON pw.id = u.pendataan_id
                WHERE 1=1';
        $params = [];

        if (!empty($filters['rw_id'])) {
            $sql .= ' AND rw.id = ?';
            $params[] = (int) $filters['rw_id'];
        }
        if (!empty($filters['rt_id'])) {
            $sql .= ' AND rt.id = ?';
            $params[] = (int) $filters['rt_id'];
        }
        if (!empty($filters['kategori'])) {
            $sql .= ' AND u.kategori_usaha = ?';
            $params[] = (string) $filters['kategori'];
        }
        if (!empty($filters['q'])) {
            $sql .= ' AND (u.nama_usaha LIKE ? OR u.detail_usaha LIKE ? OR pw.nama_kepala_keluarga LIKE ?)';
            $like = '%' . (string) $filters['q'] . '%';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        $sql .= ' ORDER BY rw.nomor_rw ASC, rt.nomor_rt ASC, u.kategori_usaha ASC, u.id DESC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getSummaryByKategori(?int $rwId = null, ?int $rtId = null): array
    {
        $sql = 'SELECT u.kategori_usaha, COUNT(*) AS jumlah,
                       COALESCE(SUM(u.jumlah_kamar), 0) AS total_kamar
                FROM usaha u
                INNER JOIN rt ON rt.id = u.rt_id
                WHERE 1=1';
        $params = [];
        if ($rwId !== null && $rwId > 0) {
            $sql .= ' AND rt.rw_id = ?';
            $params[] = $rwId;
        }
        if ($rtId !== null && $rtId > 0) {
            $sql .= ' AND rt.id = ?';
            $params[] = $rtId;
        }
        $sql .= ' GROUP BY u.kategori_usaha ORDER BY jumlah DESC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * @param array<string, mixed> $data
     */
    public function create(array $data): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO usaha (rt_id, pendataan_id, nama_usaha, kategori_usaha, detail_usaha, jumlah_kamar, jumlah_kamar_terisi, lokasi_usaha, pemilik_tinggal_rw)
             VALUES (:rt_id, :pendataan_id, :nama_usaha, :kategori_usaha, :detail_usaha, :jumlah_kamar, :jumlah_kamar_terisi, :lokasi_usaha, :pemilik_tinggal_rw)'
        );
        $stmt->execute([
            ':rt_id' => (int) $data['rt_id'],
            ':pendataan_id' => !empty($data['pendataan_id']) ? (int) $data['pendataan_id'] : null,
            ':nama_usaha' => ($data['nama_usaha'] ?? '') !== '' ? (string) $data['nama_usaha'] : null,
            ':kategori_usaha' => (string) ($data['kategori_usaha'] ?? 'lainnya'),
            ':detail_usaha' => ($data['detail_usaha'] ?? '') !== '' ? (string) $data['detail_usaha'] : null,
            ':jumlah_kamar' => isset($data['jumlah_kamar']) && $data['jumlah_kamar'] !== '' ? (int) $data['jumlah_kamar'] : null,
            ':jumlah_kamar_terisi' => isset($data['jumlah_kamar_terisi']) && $data['jumlah_kamar_terisi'] !== '' ? (int) $data['jumlah_kamar_terisi'] : null,
            ':lokasi_usaha' => (string) ($data['lokasi_usaha'] ?? 'dalam_rt'),
            ':pemilik_tinggal_rw' => !empty($data['pemilik_tinggal_rw']) ? 1 : 0,
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function delete(int $id): void
    {
        $stmt = $this->db->prepare('DELETE FROM usaha WHERE id = ?');
        $stmt->execute([$id]);
    }
}
