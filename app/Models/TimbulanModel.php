<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

final class TimbulanModel
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::connection();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getRecent(?int $rwId = null, ?int $rtId = null, int $limit = 30): array
    {
        $sql = 'SELECT l.*, rw.nomor_rw, rt.nomor_rt, u.nama AS pencatat_nama
                FROM log_timbulan_sampah l
                INNER JOIN rw ON rw.id = l.rw_id
                LEFT JOIN rt ON rt.id = l.rt_id
                LEFT JOIN users u ON u.id = l.dicatat_oleh
                WHERE 1=1';
        $params = [];
        if ($rwId !== null && $rwId > 0) {
            $sql .= ' AND l.rw_id = ?';
            $params[] = $rwId;
        }
        if ($rtId !== null && $rtId > 0) {
            $sql .= ' AND l.rt_id = ?';
            $params[] = $rtId;
        }
        $sql .= ' ORDER BY l.tanggal DESC, l.id DESC LIMIT ' . max(1, min(200, $limit));

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * @return array{organik: float, anorganik: float, residu: float, total: float}
     */
    public function getTotalSummary(?int $rwId = null, ?int $rtId = null): array
    {
        $sql = 'SELECT COALESCE(SUM(berat_organik_kg), 0) AS organik,
                       COALESCE(SUM(berat_anorganik_kg), 0) AS anorganik,
                       COALESCE(SUM(berat_residu_kg), 0) AS residu
                FROM log_timbulan_sampah
                WHERE 1=1';
        $params = [];
        if ($rwId !== null && $rwId > 0) {
            $sql .= ' AND rw_id = ?';
            $params[] = $rwId;
        }
        if ($rtId !== null && $rtId > 0) {
            $sql .= ' AND rt_id = ?';
            $params[] = $rtId;
        }

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch() ?: ['organik' => 0, 'anorganik' => 0, 'residu' => 0];
        $org = (float) $row['organik'];
        $anorg = (float) $row['anorganik'];
        $res = (float) $row['residu'];
        return [
            'organik' => $org,
            'anorganik' => $anorg,
            'residu' => $res,
            'total' => $org + $anorg + $res,
        ];
    }

    /**
     * @param array<string, mixed> $data
     */
    public function create(array $data): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO log_timbulan_sampah (rw_id, rt_id, tanggal, berat_organik_kg, berat_anorganik_kg, berat_residu_kg, sumber_data, dicatat_oleh, catatan)
             VALUES (:rw_id, :rt_id, :tanggal, :organik, :anorganik, :residu, :sumber_data, :dicatat_oleh, :catatan)'
        );
        $stmt->execute([
            ':rw_id' => (int) $data['rw_id'],
            ':rt_id' => !empty($data['rt_id']) ? (int) $data['rt_id'] : null,
            ':tanggal' => (string) $data['tanggal'],
            ':organik' => max(0.0, (float) ($data['berat_organik_kg'] ?? 0)),
            ':anorganik' => max(0.0, (float) ($data['berat_anorganik_kg'] ?? 0)),
            ':residu' => max(0.0, (float) ($data['berat_residu_kg'] ?? 0)),
            ':sumber_data' => in_array($data['sumber_data'] ?? '', ['estimasi', 'penimbangan'], true) ? $data['sumber_data'] : 'estimasi',
            ':dicatat_oleh' => !empty($data['dicatat_oleh']) ? (int) $data['dicatat_oleh'] : null,
            ':catatan' => ($data['catatan'] ?? '') !== '' ? (string) $data['catatan'] : null,
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function delete(int $id): void
    {
        $stmt = $this->db->prepare('DELETE FROM log_timbulan_sampah WHERE id = ?');
        $stmt->execute([$id]);
    }
}
