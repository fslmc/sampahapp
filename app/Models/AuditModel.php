<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

final class AuditModel
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::connection();
    }

    /**
     * @param array<string, mixed>|null $oldData
     * @param array<string, mixed>|null $newData
     */
    public function log(?int $userId, string $aksi, string $tabel, ?int $recordId = null, ?array $oldData = null, ?array $newData = null): void
    {
        $stmt = $this->db->prepare(
            'INSERT INTO audit_logs (user_id, aksi, tabel_target, record_id, data_lama, data_baru, ip_address)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $userId,
            $aksi,
            $tabel,
            $recordId,
            $oldData !== null ? json_encode($oldData, JSON_UNESCAPED_UNICODE) : null,
            $newData !== null ? json_encode($newData, JSON_UNESCAPED_UNICODE) : null,
            $_SERVER['REMOTE_ADDR'] ?? null,
        ]);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getRecentLogs(int $limit = 30): array
    {
        $stmt = $this->db->prepare(
            'SELECT a.*, u.username, u.nama
             FROM audit_logs a
             LEFT JOIN users u ON u.id = a.user_id
             ORDER BY a.id DESC
             LIMIT ?'
        );
        $stmt->bindValue(1, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getImportBatches(int $limit = 20): array
    {
        $stmt = $this->db->prepare(
            'SELECT b.*, u.nama AS user_nama, rw.nomor_rw
             FROM import_batches b
             LEFT JOIN users u ON u.id = b.user_id
             LEFT JOIN rw ON rw.id = b.rw_id
             ORDER BY b.id DESC
             LIMIT ?'
        );
        $stmt->bindValue(1, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
