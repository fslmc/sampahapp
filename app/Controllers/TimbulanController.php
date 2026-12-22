<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Models\AuditModel;
use App\Models\TimbulanModel;
use App\Models\WilayahModel;

final class TimbulanController extends Controller
{
    public function index(): void
    {
        Auth::requireLogin();
        $user = Auth::user() ?? [];
        $wilayah = new WilayahModel();
        $timbulan = new TimbulanModel();

        $rwId = (($user['role'] ?? '') === 'admin_rw' || ($user['role'] ?? '') === 'admin_rt') && !empty($user['rw_id'])
            ? (int) $user['rw_id']
            : null;
        $rtId = ($user['role'] ?? '') === 'admin_rt' && !empty($user['rt_id']) ? (int) $user['rt_id'] : null;

        $this->render('admin.timbulan.index', [
            'pageTitle' => 'Log Timbulan Sampah',
            'activeNav' => 'admin_timbulan',
            'user' => $user,
            'rows' => $timbulan->getRecent($rwId, $rtId, 50),
            'total' => $timbulan->getTotalSummary($rwId, $rtId),
            'rwList' => $wilayah->getAllRw(),
            'rtList' => $wilayah->getAllRt($rwId),
            'csrfToken' => Auth::csrfToken(),
            'flash' => Auth::pullFlash(),
        ]);
    }

    public function store(): void
    {
        Auth::requireLogin();
        if (!Auth::verifyCsrf((string) ($_POST['_csrf'] ?? ''))) {
            Auth::flash('error', 'Token CSRF tidak valid.');
            header('Location: /admin/timbulan');
            exit;
        }

        $rwId = (int) ($_POST['rw_id'] ?? 0);
        if ($rwId <= 0) {
            Auth::flash('error', 'Pilih RW terlebih dahulu.');
            header('Location: /admin/timbulan');
            exit;
        }

        $payload = $_POST;
        $payload['dicatat_oleh'] = Auth::id();
        $id = (new TimbulanModel())->create($payload);
        (new AuditModel())->log(Auth::id(), 'create', 'log_timbulan_sampah', $id);

        Auth::flash('success', 'Log timbulan sampah berhasil disimpan.');
        header('Location: /admin/timbulan');
        exit;
    }

    public function delete(): void
    {
        Auth::requireLogin();
        if (!Auth::verifyCsrf((string) ($_POST['_csrf'] ?? ''))) {
            Auth::flash('error', 'Token CSRF tidak valid.');
            header('Location: /admin/timbulan');
            exit;
        }
        $id = (int) ($_POST['id'] ?? 0);
        (new TimbulanModel())->delete($id);
        (new AuditModel())->log(Auth::id(), 'delete', 'log_timbulan_sampah', $id);
        Auth::flash('success', 'Log timbulan dihapus.');
        header('Location: /admin/timbulan');
        exit;
    }
}
