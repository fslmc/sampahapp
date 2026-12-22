<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Models\AuditModel;
use App\Models\UsahaModel;
use App\Models\WilayahModel;

final class UsahaController extends Controller
{
    public function index(): void
    {
        Auth::requireLogin();
        $user = Auth::user() ?? [];
        $wilayah = new WilayahModel();
        $usahaModel = new UsahaModel();

        $rwId = isset($_GET['rw_id']) && $_GET['rw_id'] !== '' ? (int) $_GET['rw_id'] : null;
        $rtId = isset($_GET['rt_id']) && $_GET['rt_id'] !== '' ? (int) $_GET['rt_id'] : null;
        if (($user['role'] ?? '') === 'admin_rt' && !empty($user['rt_id'])) {
            $rtId = (int) $user['rt_id'];
            $rwId = !empty($user['rw_id']) ? (int) $user['rw_id'] : $rwId;
        } elseif (($user['role'] ?? '') === 'admin_rw' && !empty($user['rw_id'])) {
            $rwId = (int) $user['rw_id'];
        }

        $filters = [
            'rw_id' => $rwId,
            'rt_id' => $rtId,
            'kategori' => trim((string) ($_GET['kategori'] ?? '')),
            'q' => trim((string) ($_GET['q'] ?? '')),
        ];

        $this->render('admin.usaha.index', [
            'pageTitle' => 'Data Usaha & Kost',
            'activeNav' => 'admin_usaha',
            'user' => $user,
            'rows' => $usahaModel->getAll($filters),
            'summary' => $usahaModel->getSummaryByKategori($rwId, $rtId),
            'rtList' => $wilayah->getAllRt($rwId),
            'filters' => $filters,
            'csrfToken' => Auth::csrfToken(),
            'flash' => Auth::pullFlash(),
        ]);
    }

    public function store(): void
    {
        Auth::requireLogin();
        if (!Auth::verifyCsrf((string) ($_POST['_csrf'] ?? ''))) {
            Auth::flash('error', 'Token CSRF tidak valid.');
            header('Location: /admin/usaha');
            exit;
        }

        $rtId = (int) ($_POST['rt_id'] ?? 0);
        $rtRow = (new WilayahModel())->findRtById($rtId);
        if ($rtRow === null || !Auth::canManageRt($rtId, (int) $rtRow['rw_id'])) {
            Auth::flash('error', 'Akses ditolak untuk RT tersebut.');
            header('Location: /admin/usaha');
            exit;
        }

        $id = (new UsahaModel())->create($_POST);
        (new AuditModel())->log(Auth::id(), 'create', 'usaha', $id, null, ['kategori' => $_POST['kategori_usaha'] ?? '']);
        Auth::flash('success', 'Data usaha/kost berhasil ditambahkan.');
        header('Location: /admin/usaha');
        exit;
    }

    public function delete(): void
    {
        Auth::requireLogin();
        if (!Auth::verifyCsrf((string) ($_POST['_csrf'] ?? ''))) {
            Auth::flash('error', 'Token CSRF tidak valid.');
            header('Location: /admin/usaha');
            exit;
        }
        $id = (int) ($_POST['id'] ?? 0);
        (new UsahaModel())->delete($id);
        (new AuditModel())->log(Auth::id(), 'delete', 'usaha', $id);
        Auth::flash('success', 'Data usaha/kost dihapus.');
        header('Location: /admin/usaha');
        exit;
    }
}
