<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Models\AuditModel;
use App\Models\WilayahModel;

final class WilayahController extends Controller
{
    public function index(): void
    {
        Auth::requireLogin();
        $user = Auth::user() ?? [];
        $role = (string) ($user['role'] ?? 'admin_rt');
        $wilayah = new WilayahModel();

        $allRw = $wilayah->getAllRw();
        if (in_array($role, ['admin_rw', 'admin_rt'], true) && !empty($user['rw_id'])) {
            $scopedRwId = (int) $user['rw_id'];
            $rwList = array_values(array_filter(
                $allRw,
                static fn (array $rw): bool => (int) $rw['id'] === $scopedRwId
            ));
        } else {
            $rwList = $allRw;
        }

        // Tentukan RW yang sedang dipilih untuk menampilkan daftar RT di section kanan
        $selectedRwId = isset($_GET['rw_id']) && $_GET['rw_id'] !== '' ? (int) $_GET['rw_id'] : 0;
        $selectedRw = null;
        foreach ($rwList as $rw) {
            if ((int) $rw['id'] === $selectedRwId) {
                $selectedRw = $rw;
                break;
            }
        }
        if ($selectedRw === null && $rwList !== []) {
            $selectedRw = $rwList[0];
            $selectedRwId = (int) $selectedRw['id'];
        }

        $rtList = $selectedRw !== null ? $wilayah->getAllRt($selectedRwId) : [];

        $this->render('admin.wilayah.index', [
            'pageTitle' => 'Master Wilayah (RW & RT)',
            'activeNav' => 'admin_wilayah',
            'user' => $user,
            'kelurahanList' => $wilayah->getAllKelurahan(),
            'rwList' => $rwList,
            'selectedRw' => $selectedRw,
            'rtList' => $rtList,
            'csrfToken' => Auth::csrfToken(),
            'flash' => Auth::pullFlash(),
        ]);
    }

    public function storeRw(): void
    {
        Auth::requireLogin(['super_admin']);
        if (!Auth::verifyCsrf((string) ($_POST['_csrf'] ?? ''))) {
            Auth::flash('error', 'Token CSRF tidak valid.');
            header('Location: /admin/wilayah');
            exit;
        }

        $kelurahanId = (int) ($_POST['kelurahan_id'] ?? 1);
        $nomorRw = (int) ($_POST['nomor_rw'] ?? 0);
        if ($nomorRw <= 0) {
            Auth::flash('error', 'Nomor RW harus lebih dari 0.');
            header('Location: /admin/wilayah');
            exit;
        }

        try {
            $id = (new WilayahModel())->createRw(
                $kelurahanId,
                $nomorRw,
                trim((string) ($_POST['nama_kampung'] ?? '')) ?: null,
                trim((string) ($_POST['nama_ketua'] ?? '')) ?: null,
                trim((string) ($_POST['no_hp_ketua'] ?? '')) ?: null,
                !empty($_POST['memiliki_bank_sampah'])
            );
            (new AuditModel())->log(Auth::id(), 'create', 'rw', $id, null, ['nomor_rw' => $nomorRw]);
            Auth::flash('success', sprintf('RW %02d berhasil ditambahkan.', $nomorRw));
            header('Location: /admin/wilayah?rw_id=' . $id);
            exit;
        } catch (\Throwable $e) {
            Auth::flash('error', 'Gagal menambah RW: ' . $e->getMessage());
            header('Location: /admin/wilayah');
            exit;
        }
    }

    public function updateRw(): void
    {
        Auth::requireLogin(['super_admin', 'admin_rw']);
        if (!Auth::verifyCsrf((string) ($_POST['_csrf'] ?? ''))) {
            Auth::flash('error', 'Token CSRF tidak valid.');
            header('Location: /admin/wilayah');
            exit;
        }

        $id = (int) ($_POST['id'] ?? 0);
        $wilayah = new WilayahModel();
        $existing = $wilayah->findRwById($id);
        if ($existing === null) {
            Auth::flash('error', 'Data RW tidak ditemukan.');
            header('Location: /admin/wilayah');
            exit;
        }

        // Pengurus RW hanya boleh mengedit RW miliknya sendiri
        if (!Auth::isSuperAdmin() && !Auth::canManageRw($id)) {
            Auth::flash('error', 'Anda tidak memiliki izin mengedit RW tersebut.');
            header('Location: /admin/wilayah');
            exit;
        }

        $nomorRw = null;
        if (Auth::isSuperAdmin() && isset($_POST['nomor_rw']) && (int) $_POST['nomor_rw'] > 0) {
            $nomorRw = (int) $_POST['nomor_rw'];
        }

        $namaKampung = trim((string) ($_POST['nama_kampung'] ?? '')) ?: null;
        $namaKetua = trim((string) ($_POST['nama_ketua'] ?? '')) ?: null;
        $noHp = trim((string) ($_POST['no_hp_ketua'] ?? '')) ?: null;
        $bankSampah = !empty($_POST['memiliki_bank_sampah']);

        try {
            $wilayah->updateRw($id, $namaKampung, $namaKetua, $noHp, $bankSampah, $nomorRw);
            (new AuditModel())->log(
                Auth::id(),
                'update',
                'rw',
                $id,
                ['nama_kampung' => $existing['nama_kampung'], 'nama_ketua' => $existing['nama_ketua']],
                ['nama_kampung' => $namaKampung, 'nama_ketua' => $namaKetua, 'bank_sampah' => $bankSampah]
            );
            Auth::flash('success', sprintf('Data RW %02d berhasil diperbarui.', $nomorRw ?? (int) $existing['nomor_rw']));
        } catch (\Throwable $e) {
            Auth::flash('error', 'Gagal memperbarui RW: ' . $e->getMessage());
        }

        header('Location: /admin/wilayah?rw_id=' . $id);
        exit;
    }

    public function storeRt(): void
    {
        Auth::requireLogin(['super_admin']);
        if (!Auth::verifyCsrf((string) ($_POST['_csrf'] ?? ''))) {
            Auth::flash('error', 'Token CSRF tidak valid.');
            header('Location: /admin/wilayah');
            exit;
        }

        $rwId = (int) ($_POST['rw_id'] ?? 0);
        $nomorRt = (int) ($_POST['nomor_rt'] ?? 0);
        if ($rwId <= 0 || $nomorRt <= 0) {
            Auth::flash('error', 'RW tujuan dan nomor RT wajib diisi.');
            header('Location: /admin/wilayah');
            exit;
        }

        try {
            $id = (new WilayahModel())->createRt(
                $rwId,
                $nomorRt,
                trim((string) ($_POST['nama_ketua'] ?? '')) ?: null,
                trim((string) ($_POST['no_hp_ketua'] ?? '')) ?: null,
                trim((string) ($_POST['catatan_umum'] ?? '')) ?: null
            );
            (new AuditModel())->log(Auth::id(), 'create', 'rt', $id, null, ['rw_id' => $rwId, 'nomor_rt' => $nomorRt]);
            Auth::flash('success', sprintf('RT %02d berhasil ditambahkan.', $nomorRt));
        } catch (\Throwable $e) {
            Auth::flash('error', 'Gagal menambah RT: ' . $e->getMessage());
        }

        header('Location: /admin/wilayah?rw_id=' . $rwId);
        exit;
    }

    public function updateRt(): void
    {
        Auth::requireLogin(['super_admin', 'admin_rw', 'admin_rt']);
        if (!Auth::verifyCsrf((string) ($_POST['_csrf'] ?? ''))) {
            Auth::flash('error', 'Token CSRF tidak valid.');
            header('Location: /admin/wilayah');
            exit;
        }

        $id = (int) ($_POST['id'] ?? 0);
        $wilayah = new WilayahModel();
        $existing = $wilayah->findRtById($id);
        if ($existing === null) {
            Auth::flash('error', 'Data RT tidak ditemukan.');
            header('Location: /admin/wilayah');
            exit;
        }

        $rwId = (int) $existing['rw_id'];
        if (!Auth::isSuperAdmin() && !Auth::canManageRt($id, $rwId)) {
            Auth::flash('error', 'Anda tidak memiliki izin mengedit RT tersebut.');
            header('Location: /admin/wilayah?rw_id=' . $rwId);
            exit;
        }

        $nomorRt = null;
        if (Auth::isSuperAdmin() && isset($_POST['nomor_rt']) && (int) $_POST['nomor_rt'] > 0) {
            $nomorRt = (int) $_POST['nomor_rt'];
        }

        $namaKetua = trim((string) ($_POST['nama_ketua'] ?? '')) ?: null;
        $noHp = trim((string) ($_POST['no_hp_ketua'] ?? '')) ?: null;
        $catatan = trim((string) ($_POST['catatan_umum'] ?? '')) ?: null;

        try {
            $wilayah->updateRt($id, $namaKetua, $noHp, $catatan, $nomorRt);
            (new AuditModel())->log(
                Auth::id(),
                'update',
                'rt',
                $id,
                ['nama_ketua' => $existing['nama_ketua'], 'no_hp_ketua' => $existing['no_hp_ketua']],
                ['nama_ketua' => $namaKetua, 'no_hp_ketua' => $noHp]
            );
            Auth::flash('success', sprintf('Data RT %02d berhasil diperbarui.', $nomorRt ?? (int) $existing['nomor_rt']));
        } catch (\Throwable $e) {
            Auth::flash('error', 'Gagal memperbarui RT: ' . $e->getMessage());
        }

        header('Location: /admin/wilayah?rw_id=' . $rwId);
        exit;
    }

    public function jadwalIndex(): void
    {
        Auth::requireLogin(['super_admin', 'admin_kelurahan', 'admin_rw']);
        $user = Auth::user() ?? [];
        $wilayah = new WilayahModel();

        $allRw = $wilayah->getAllRw();
        $scopedRwId = (($user['role'] ?? '') === 'admin_rw' && !empty($user['rw_id'])) ? (int) $user['rw_id'] : null;
        $rwList = $scopedRwId !== null
            ? array_values(array_filter($allRw, static fn (array $rw): bool => (int) $rw['id'] === $scopedRwId))
            : $allRw;

        $this->render('admin.jadwal.index', [
            'pageTitle' => 'Jadwal Pengangkutan Sampah',
            'activeNav' => 'admin_jadwal',
            'user' => $user,
            'rwList' => $rwList,
            'jadwalList' => $wilayah->getJadwalAngkut($scopedRwId),
            'csrfToken' => Auth::csrfToken(),
            'flash' => Auth::pullFlash(),
        ]);
    }

    public function storeJadwal(): void
    {
        Auth::requireLogin(['super_admin', 'admin_kelurahan', 'admin_rw']);
        if (!Auth::verifyCsrf((string) ($_POST['_csrf'] ?? ''))) {
            Auth::flash('error', 'Token CSRF tidak valid.');
            header('Location: /admin/jadwal');
            exit;
        }
        $rwId = (int) ($_POST['rw_id'] ?? 0);
        if (!Auth::canManageRw($rwId)) {
            Auth::flash('error', 'Anda tidak memiliki izin menambah jadwal di RW tersebut.');
            header('Location: /admin/jadwal');
            exit;
        }
        $id = (new WilayahModel())->createJadwal(
            $rwId,
            (string) ($_POST['hari'] ?? 'senin'),
            trim((string) ($_POST['jam_mulai'] ?? '')) ?: null,
            (string) ($_POST['jenis_sampah'] ?? 'tercampur'),
            trim((string) ($_POST['keterangan'] ?? '')) ?: null
        );
        (new AuditModel())->log(Auth::id(), 'create', 'jadwal_angkut', $id, null, ['rw_id' => $rwId, 'hari' => $_POST['hari'] ?? '']);
        Auth::flash('success', 'Jadwal pengangkutan berhasil ditambahkan.');
        header('Location: /admin/jadwal');
        exit;
    }

    public function deleteJadwal(): void
    {
        Auth::requireLogin(['super_admin', 'admin_kelurahan', 'admin_rw']);
        if (!Auth::verifyCsrf((string) ($_POST['_csrf'] ?? ''))) {
            header('Location: /admin/jadwal');
            exit;
        }
        $id = (int) ($_POST['id'] ?? 0);
        (new WilayahModel())->deleteJadwal($id);
        (new AuditModel())->log(Auth::id(), 'delete', 'jadwal_angkut', $id);
        Auth::flash('success', 'Jadwal pengangkutan dihapus.');
        header('Location: /admin/jadwal');
        exit;
    }

    public function usersIndex(): void
    {
        Auth::requireLogin(['super_admin', 'admin_kelurahan']);
        $wilayah = new WilayahModel();

        $this->render('admin.users.index', [
            'pageTitle' => 'Akun Pengurus',
            'activeNav' => 'admin_users',
            'user' => Auth::user() ?? [],
            'rwList' => $wilayah->getAllRw(),
            'rtList' => $wilayah->getAllRt(),
            'users' => $wilayah->getUsers(),
            'csrfToken' => Auth::csrfToken(),
            'flash' => Auth::pullFlash(),
        ]);
    }

    public function storeUser(): void
    {
        Auth::requireLogin(['super_admin', 'admin_kelurahan']);
        if (!Auth::verifyCsrf((string) ($_POST['_csrf'] ?? ''))) {
            header('Location: /admin/users');
            exit;
        }
        try {
            $id = (new WilayahModel())->createUser($_POST);
            (new AuditModel())->log(Auth::id(), 'create', 'users', $id, null, ['username' => $_POST['username'] ?? '', 'role' => $_POST['role'] ?? '']);
            Auth::flash('success', 'Akun pengguna baru berhasil dibuat.');
        } catch (\Throwable $e) {
            Auth::flash('error', 'Gagal membuat akun: ' . $e->getMessage());
        }
        header('Location: /admin/users');
        exit;
    }

    public function toggleUser(): void
    {
        Auth::requireLogin(['super_admin', 'admin_kelurahan']);
        if (!Auth::verifyCsrf((string) ($_POST['_csrf'] ?? ''))) {
            header('Location: /admin/users');
            exit;
        }
        $id = (int) ($_POST['id'] ?? 0);
        if ($id !== Auth::id()) {
            (new WilayahModel())->toggleUserActive($id);
            (new AuditModel())->log(Auth::id(), 'update', 'users', $id, null, ['action' => 'toggle_active']);
            Auth::flash('success', 'Status aktif akun diperbarui.');
        }
        header('Location: /admin/users');
        exit;
    }
}
