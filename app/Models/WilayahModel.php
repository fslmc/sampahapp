<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use PDO;

final class WilayahModel
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::connection();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getAllKelurahan(): array
    {
        return $this->db->query('SELECT * FROM kelurahan ORDER BY nama_kelurahan ASC')->fetchAll();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getAllRw(?int $kelurahanId = null): array
    {
        $sql = 'SELECT rw.*, k.nama_kelurahan, k.nama_kecamatan, k.nama_kota,
                       (SELECT COUNT(*) FROM rt WHERE rt.rw_id = rw.id) AS jumlah_rt
                FROM rw
                INNER JOIN kelurahan k ON k.id = rw.kelurahan_id';
        $params = [];
        if ($kelurahanId !== null && $kelurahanId > 0) {
            $sql .= ' WHERE rw.kelurahan_id = ?';
            $params[] = $kelurahanId;
        }
        $sql .= ' ORDER BY k.nama_kelurahan ASC, rw.nomor_rw ASC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findRwById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT rw.*, k.nama_kelurahan, k.nama_kecamatan, k.nama_kota
             FROM rw
             INNER JOIN kelurahan k ON k.id = rw.kelurahan_id
             WHERE rw.id = ? LIMIT 1'
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row !== false ? $row : null;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getAllRt(?int $rwId = null): array
    {
        $sql = 'SELECT rt.*, rw.nomor_rw, rw.nama_kampung, k.nama_kelurahan
                FROM rt
                INNER JOIN rw ON rw.id = rt.rw_id
                INNER JOIN kelurahan k ON k.id = rw.kelurahan_id';
        $params = [];
        if ($rwId !== null && $rwId > 0) {
            $sql .= ' WHERE rt.rw_id = ?';
            $params[] = $rwId;
        }
        $sql .= ' ORDER BY rw.nomor_rw ASC, rt.nomor_rt ASC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findRtById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT rt.*, rw.nomor_rw, rw.kelurahan_id, k.nama_kelurahan
             FROM rt
             INNER JOIN rw ON rw.id = rt.rw_id
             INNER JOIN kelurahan k ON k.id = rw.kelurahan_id
             WHERE rt.id = ? LIMIT 1'
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row !== false ? $row : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findRtByNomor(int $rwId, int $nomorRt): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM rt WHERE rw_id = ? AND nomor_rt = ? LIMIT 1');
        $stmt->execute([$rwId, $nomorRt]);
        $row = $stmt->fetch();
        return $row !== false ? $row : null;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getJadwalAngkut(?int $rwId = null): array
    {
        $sql = "SELECT j.*, rw.nomor_rw, rw.nama_kampung
                FROM jadwal_angkut j
                INNER JOIN rw ON rw.id = j.rw_id
                WHERE j.aktif = 1";
        $params = [];
        if ($rwId !== null && $rwId > 0) {
            $sql .= ' AND j.rw_id = ?';
            $params[] = $rwId;
        }
        $sql .= " ORDER BY rw.nomor_rw ASC, FIELD(j.hari, 'senin','selasa','rabu','kamis','jumat','sabtu','minggu'), j.jam_mulai ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function createRw(int $kelurahanId, int $nomorRw, ?string $namaKampung, ?string $namaKetua, ?string $noHp, bool $bankSampah): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO rw (kelurahan_id, nomor_rw, nama_kampung, nama_ketua, no_hp_ketua, memiliki_bank_sampah)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([$kelurahanId, $nomorRw, $namaKampung, $namaKetua, $noHp, $bankSampah ? 1 : 0]);
        return (int) $this->db->lastInsertId();
    }

    public function updateRw(int $id, ?string $namaKampung, ?string $namaKetua, ?string $noHp, bool $bankSampah, ?int $nomorRw = null): void
    {
        if ($nomorRw !== null && $nomorRw > 0) {
            $stmt = $this->db->prepare(
                'UPDATE rw SET nomor_rw = ?, nama_kampung = ?, nama_ketua = ?, no_hp_ketua = ?, memiliki_bank_sampah = ? WHERE id = ?'
            );
            $stmt->execute([$nomorRw, $namaKampung, $namaKetua, $noHp, $bankSampah ? 1 : 0, $id]);
            return;
        }

        $stmt = $this->db->prepare(
            'UPDATE rw SET nama_kampung = ?, nama_ketua = ?, no_hp_ketua = ?, memiliki_bank_sampah = ? WHERE id = ?'
        );
        $stmt->execute([$namaKampung, $namaKetua, $noHp, $bankSampah ? 1 : 0, $id]);
    }

    public function createRt(int $rwId, int $nomorRt, ?string $namaKetua, ?string $noHp, ?string $catatan): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO rt (rw_id, nomor_rt, nama_ketua, no_hp_ketua, catatan_umum)
             VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->execute([$rwId, $nomorRt, $namaKetua, $noHp, $catatan]);
        return (int) $this->db->lastInsertId();
    }

    public function updateRt(int $id, ?string $namaKetua, ?string $noHp, ?string $catatan, ?int $nomorRt = null): void
    {
        if ($nomorRt !== null && $nomorRt > 0) {
            $stmt = $this->db->prepare('UPDATE rt SET nomor_rt = ?, nama_ketua = ?, no_hp_ketua = ?, catatan_umum = ? WHERE id = ?');
            $stmt->execute([$nomorRt, $namaKetua, $noHp, $catatan, $id]);
            return;
        }

        $stmt = $this->db->prepare('UPDATE rt SET nama_ketua = ?, no_hp_ketua = ?, catatan_umum = ? WHERE id = ?');
        $stmt->execute([$namaKetua, $noHp, $catatan, $id]);
    }

    public function createJadwal(int $rwId, string $hari, ?string $jamMulai, string $jenisSampah, ?string $keterangan): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO jadwal_angkut (rw_id, hari, jam_mulai, jenis_sampah, keterangan, aktif)
             VALUES (?, ?, ?, ?, ?, 1)'
        );
        $stmt->execute([$rwId, $hari, $jamMulai !== '' ? $jamMulai : null, $jenisSampah, $keterangan]);
        return (int) $this->db->lastInsertId();
    }

    public function deleteJadwal(int $id): void
    {
        $stmt = $this->db->prepare('DELETE FROM jadwal_angkut WHERE id = ?');
        $stmt->execute([$id]);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getUsers(): array
    {
        return $this->db->query(
            'SELECT u.id, u.nama, u.username, u.email, u.role, u.is_active, u.last_login_at,
                    k.nama_kelurahan, rw.nomor_rw, rt.nomor_rt
             FROM users u
             LEFT JOIN kelurahan k ON k.id = u.kelurahan_id
             LEFT JOIN rw ON rw.id = u.rw_id
             LEFT JOIN rt ON rt.id = u.rt_id
             ORDER BY u.role ASC, u.nama ASC'
        )->fetchAll();
    }

    /**
     * @param array<string, mixed> $data
     */
    public function createUser(array $data): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO users (nama, username, email, password_hash, role, kelurahan_id, rw_id, rt_id, is_active)
             VALUES (:nama, :username, :email, :password_hash, :role, :kelurahan_id, :rw_id, :rt_id, 1)'
        );
        $stmt->execute([
            ':nama' => $data['nama'],
            ':username' => $data['username'],
            ':email' => $data['email'] ?: null,
            ':password_hash' => password_hash((string) $data['password'], PASSWORD_BCRYPT),
            ':role' => $data['role'],
            ':kelurahan_id' => $data['kelurahan_id'] ?: null,
            ':rw_id' => $data['rw_id'] ?: null,
            ':rt_id' => $data['rt_id'] ?: null,
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function toggleUserActive(int $id): void
    {
        $stmt = $this->db->prepare('UPDATE users SET is_active = IF(is_active = 1, 0, 1) WHERE id = ?');
        $stmt->execute([$id]);
    }
}
