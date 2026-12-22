<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Models\AuditModel;
use App\Models\SaranaModel;
use App\Models\WilayahModel;

final class SaranaController extends Controller
{
    public function index(): void
    {
        Auth::requireLogin();
        $user = Auth::user() ?? [];
        $wilayah = new WilayahModel();
        $saranaModel = new SaranaModel();

        $rwId = (($user['role'] ?? '') === 'admin_rw' || ($user['role'] ?? '') === 'admin_rt') && !empty($user['rw_id'])
            ? (int) $user['rw_id']
            : null;
        $rtId = ($user['role'] ?? '') === 'admin_rt' && !empty($user['rt_id']) ? (int) $user['rt_id'] : null;

        $this->render('admin.sarana.index', [
            'pageTitle' => 'Sarana Pengolahan Organik',
            'activeNav' => 'admin_sarana',
            'user' => $user,
            'jenisSarana' => $saranaModel->getJenisSarana(),
            'rekapWarga' => $saranaModel->getRekapSaranaWarga($rwId, $rtId),
            'komunalList' => $saranaModel->getSaranaKomunal($rwId, $rtId),
            'rtList' => $wilayah->getAllRt($rwId),
            'csrfToken' => Auth::csrfToken(),
            'flash' => Auth::pullFlash(),
        ]);
    }

    public function saveKomunal(): void
    {
        Auth::requireLogin();
        if (!Auth::verifyCsrf((string) ($_POST['_csrf'] ?? ''))) {
            Auth::flash('error', 'Token CSRF tidak valid.');
            header('Location: /admin/sarana');
            exit;
        }

        $rtId = (int) ($_POST['rt_id'] ?? 0);
        $jsId = (int) ($_POST['jenis_sarana_id'] ?? 0);
        $layak = (int) ($_POST['jumlah_layak'] ?? 0);
        $tidakLayak = (int) ($_POST['jumlah_tidak_layak'] ?? 0);
        $lokasi = trim((string) ($_POST['lokasi_simpan'] ?? ''));
        $catatan = trim((string) ($_POST['catatan'] ?? ''));

        $rtRow = (new WilayahModel())->findRtById($rtId);
        if ($rtRow === null || !Auth::canManageRt($rtId, (int) $rtRow['rw_id'])) {
            Auth::flash('error', 'Akses ditolak untuk RT tersebut.');
            header('Location: /admin/sarana');
            exit;
        }

        (new SaranaModel())->upsertSaranaKomunal($rtId, $jsId, $layak, $tidakLayak, $lokasi !== '' ? $lokasi : null, $catatan !== '' ? $catatan : null);
        (new AuditModel())->log(Auth::id(), 'update', 'sarana_komunal_rt', $rtId, null, ['jenis_sarana_id' => $jsId, 'layak' => $layak]);

        Auth::flash('success', 'Inventaris sarana komunal RT berhasil disimpan.');
        header('Location: /admin/sarana');
        exit;
    }

    public function deleteKomunal(): void
    {
        Auth::requireLogin(['super_admin', 'admin_kelurahan', 'admin_rw']);
        if (!Auth::verifyCsrf((string) ($_POST['_csrf'] ?? ''))) {
            Auth::flash('error', 'Token CSRF tidak valid.');
            header('Location: /admin/sarana');
            exit;
        }
        $id = (int) ($_POST['id'] ?? 0);
        (new SaranaModel())->deleteSaranaKomunal($id);
        (new AuditModel())->log(Auth::id(), 'delete', 'sarana_komunal_rt', $id);
        Auth::flash('success', 'Data sarana komunal dihapus.');
        header('Location: /admin/sarana');
        exit;
    }
}
