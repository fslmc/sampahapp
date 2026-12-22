<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Models\AuditModel;
use App\Models\SaranaModel;
use App\Models\WargaModel;
use App\Models\WilayahModel;

final class WargaController extends Controller
{
    public function index(): void
    {
        Auth::requireLogin();
        $user = Auth::user() ?? [];
        $wilayah = new WilayahModel();
        $wargaModel = new WargaModel();

        $rwId = isset($_GET['rw_id']) && $_GET['rw_id'] !== '' ? (int) $_GET['rw_id'] : null;
        $rtId = isset($_GET['rt_id']) && $_GET['rt_id'] !== '' ? (int) $_GET['rt_id'] : null;

        // Batasi scope sesuai role
        if (($user['role'] ?? '') === 'admin_rt' && !empty($user['rt_id'])) {
            $rtId = (int) $user['rt_id'];
            $rwId = !empty($user['rw_id']) ? (int) $user['rw_id'] : $rwId;
        } elseif (($user['role'] ?? '') === 'admin_rw' && !empty($user['rw_id'])) {
            $rwId = (int) $user['rw_id'];
        }

        $filters = [
            'rw_id' => $rwId,
            'rt_id' => $rtId,
            'status_pemilahan' => trim((string) ($_GET['status_pemilahan'] ?? '')),
            'status_kependudukan' => trim((string) ($_GET['status_kependudukan'] ?? '')),
            'audit' => trim((string) ($_GET['audit'] ?? '')),
            'q' => trim((string) ($_GET['q'] ?? '')),
        ];

        $page = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = 25;
        $result = $wargaModel->paginate($filters, $page, $perPage);
        $duplicates = $wargaModel->findPotentialDuplicates($rwId);

        $this->render('admin.warga.index', [
            'pageTitle' => 'Data Rumah & Pemilahan',
            'activeNav' => 'admin_warga',
            'user' => $user,
            'rows' => $result['rows'],
            'total' => $result['total'],
            'page' => $page,
            'perPage' => $perPage,
            'filters' => $filters,
            'rwList' => $wilayah->getAllRw(),
            'rtList' => $wilayah->getAllRt($rwId),
            'duplicates' => $duplicates,
            'csrfToken' => Auth::csrfToken(),
            'flash' => Auth::pullFlash(),
        ]);
    }

    public function createForm(): void
    {
        Auth::requireLogin();
        $user = Auth::user() ?? [];
        $wilayah = new WilayahModel();
        $saranaModel = new SaranaModel();

        $rwId = (($user['role'] ?? '') === 'admin_rw' || ($user['role'] ?? '') === 'admin_rt') && !empty($user['rw_id'])
            ? (int) $user['rw_id']
            : null;

        $this->render('admin.warga.form', [
            'pageTitle' => 'Tambah Data Rumah',
            'activeNav' => 'admin_warga',
            'user' => $user,
            'mode' => 'create',
            'warga' => [
                'rt_id' => !empty($user['rt_id']) ? (int) $user['rt_id'] : null,
                'status_rumah' => 'milik',
                'status_kependudukan' => 'aktif',
                'status_pemilahan' => 'sudah_memilah',
                'terima_kang_empos' => 'tidak_diketahui',
                'pengelolaan_non_organik' => 'tidak_diketahui',
            ],
            'rtList' => $wilayah->getAllRt($rwId),
            'jenisSarana' => $saranaModel->getJenisSarana(),
            'saranaValues' => [],
            'csrfToken' => Auth::csrfToken(),
            'flash' => Auth::pullFlash(),
        ]);
    }

    public function store(): void
    {
        Auth::requireLogin();
        if (!Auth::verifyCsrf((string) ($_POST['_csrf'] ?? ''))) {
            Auth::flash('error', 'Token CSRF tidak valid.');
            header('Location: /admin/warga');
            exit;
        }

        $rtId = (int) ($_POST['rt_id'] ?? 0);
        $nama = trim((string) ($_POST['nama_kepala_keluarga'] ?? ''));
        if ($rtId <= 0 || $nama === '') {
            Auth::flash('error', 'RT dan Nama Kepala Keluarga wajib diisi.');
            header('Location: /admin/warga/create');
            exit;
        }

        $wilayah = new WilayahModel();
        $rtRow = $wilayah->findRtById($rtId);
        if ($rtRow === null || !Auth::canManageRt($rtId, (int) $rtRow['rw_id'])) {
            Auth::flash('error', 'Anda tidak memiliki izin menambah data di RT tersebut.');
            header('Location: /admin/warga');
            exit;
        }

        $saranaMap = $this->extractSaranaFromPost();
        $id = (new WargaModel())->create($_POST, $saranaMap);
        (new AuditModel())->log(Auth::id(), 'create', 'pendataan_warga', $id, null, ['nama' => $nama, 'rt_id' => $rtId]);

        Auth::flash('success', "Data rumah \"{$nama}\" berhasil ditambahkan.");
        header('Location: /admin/warga');
        exit;
    }

    public function editForm(): void
    {
        Auth::requireLogin();
        $id = (int) ($_GET['id'] ?? 0);
        $wargaModel = new WargaModel();
        $warga = $wargaModel->findById($id);

        if ($warga === null) {
            Auth::flash('error', 'Data rumah tidak ditemukan.');
            header('Location: /admin/warga');
            exit;
        }

        if (!Auth::canManageRt((int) $warga['rt_id'], (int) $warga['rw_id'])) {
            Auth::flash('error', 'Anda tidak memiliki izin mengedit data RT tersebut.');
            header('Location: /admin/warga');
            exit;
        }

        $saranaValues = [];
        foreach ($warga['sarana'] ?? [] as $s) {
            $saranaValues[(int) $s['jenis_sarana_id']] = [
                'layak' => (int) $s['jumlah_layak'],
                'tidak_layak' => (int) $s['jumlah_tidak_layak'],
            ];
        }

        $this->render('admin.warga.form', [
            'pageTitle' => 'Ubah Data Rumah',
            'activeNav' => 'admin_warga',
            'user' => Auth::user() ?? [],
            'mode' => 'edit',
            'warga' => $warga,
            'rtList' => (new WilayahModel())->getAllRt(Auth::isSuperOrKelurahan() ? null : (int) $warga['rw_id']),
            'jenisSarana' => (new SaranaModel())->getJenisSarana(),
            'saranaValues' => $saranaValues,
            'csrfToken' => Auth::csrfToken(),
            'flash' => Auth::pullFlash(),
        ]);
    }

    public function update(): void
    {
        Auth::requireLogin();
        if (!Auth::verifyCsrf((string) ($_POST['_csrf'] ?? ''))) {
            Auth::flash('error', 'Token CSRF tidak valid.');
            header('Location: /admin/warga');
            exit;
        }

        $id = (int) ($_POST['id'] ?? 0);
        $wargaModel = new WargaModel();
        $existing = $wargaModel->findById($id);
        if ($existing === null) {
            Auth::flash('error', 'Data rumah tidak ditemukan.');
            header('Location: /admin/warga');
            exit;
        }

        if (!Auth::canManageRt((int) $existing['rt_id'], (int) $existing['rw_id'])) {
            Auth::flash('error', 'Akses ditolak untuk mengubah data RT tersebut.');
            header('Location: /admin/warga');
            exit;
        }

        $saranaMap = $this->extractSaranaFromPost();
        $wargaModel->update($id, $_POST, $saranaMap);
        (new AuditModel())->log(Auth::id(), 'update', 'pendataan_warga', $id, ['nama' => $existing['nama_kepala_keluarga']], ['nama' => $_POST['nama_kepala_keluarga'] ?? '']);

        Auth::flash('success', 'Perubahan data rumah berhasil disimpan.');
        header('Location: /admin/warga');
        exit;
    }

    public function delete(): void
    {
        Auth::requireLogin();
        if (!Auth::verifyCsrf((string) ($_POST['_csrf'] ?? ''))) {
            Auth::flash('error', 'Token CSRF tidak valid.');
            header('Location: /admin/warga');
            exit;
        }

        $id = (int) ($_POST['id'] ?? 0);
        $wargaModel = new WargaModel();
        $existing = $wargaModel->findById($id);
        if ($existing === null || !Auth::canManageRt((int) $existing['rt_id'], (int) $existing['rw_id'])) {
            Auth::flash('error', 'Data tidak ditemukan atau akses ditolak.');
            header('Location: /admin/warga');
            exit;
        }

        $wargaModel->softDelete($id);
        (new AuditModel())->log(Auth::id(), 'delete', 'pendataan_warga', $id, ['nama' => $existing['nama_kepala_keluarga']]);

        Auth::flash('success', 'Data rumah dipindahkan ke arsip (soft delete).');
        header('Location: /admin/warga');
        exit;
    }

    public function wipeRw(): void
    {
        Auth::requireLogin(['super_admin']);
        if (!Auth::verifyCsrf((string) ($_POST['_csrf'] ?? ''))) {
            Auth::flash('error', 'Token CSRF tidak valid.');
            header('Location: /admin/warga');
            exit;
        }

        $rwId = (int) ($_POST['rw_id'] ?? 0);
        $confirmText = strtoupper(trim((string) ($_POST['confirm_text'] ?? '')));

        $rwRow = (new WilayahModel())->findRwById($rwId);
        if ($rwRow === null) {
            Auth::flash('error', 'RW tujuan tidak ditemukan.');
            header('Location: /admin/warga');
            exit;
        }

        $expectedCode = sprintf('RW %02d', (int) $rwRow['nomor_rw']);
        if ($confirmText !== $expectedCode) {
            Auth::flash('error', "Konfirmasi tidak cocok. Ketik persis \"{$expectedCode}\" untuk menghapus seluruh data rumah di RW tersebut.");
            header('Location: /admin/warga');
            exit;
        }

        try {
            $res = (new WargaModel())->wipeByRw($rwId);
            (new AuditModel())->log(
                Auth::id(),
                'wipe_rw',
                'pendataan_warga',
                $rwId,
                null,
                [
                    'rw' => $expectedCode,
                    'rumah_deleted' => $res['rumah_deleted'],
                    'usaha_deleted' => $res['usaha_deleted'],
                ]
            );
            Auth::flash(
                'success',
                "Wipe data {$expectedCode} selesai: {$res['rumah_deleted']} data rumah dan {$res['usaha_deleted']} usaha terkait berhasil dihapus. RW lain tidak terpengaruh."
            );
        } catch (\Throwable $e) {
            Auth::flash('error', 'Gagal menghapus data RW: ' . $e->getMessage());
        }

        header('Location: /admin/warga');
        exit;
    }

    /**
     * @return array<int, array{layak: int, tidak_layak: int}>
     */
    private function extractSaranaFromPost(): array
    {
        $map = [];
        $layakArr = is_array($_POST['sarana_layak'] ?? null) ? $_POST['sarana_layak'] : [];
        $tidakArr = is_array($_POST['sarana_tidak'] ?? null) ? $_POST['sarana_tidak'] : [];
        $ids = array_unique(array_merge(array_keys($layakArr), array_keys($tidakArr)));
        foreach ($ids as $jsId) {
            $map[(int) $jsId] = [
                'layak' => max(0, (int) ($layakArr[$jsId] ?? 0)),
                'tidak_layak' => max(0, (int) ($tidakArr[$jsId] ?? 0)),
            ];
        }
        return $map;
    }
}
