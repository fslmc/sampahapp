<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Models\AuditModel;
use App\Models\DashboardModel;

final class AdminController extends Controller
{
    public function index(): void
    {
        Auth::requireLogin();
        $user = Auth::user() ?? [];

        $rwId = null;
        $rtId = null;
        if (($user['role'] ?? '') === 'admin_rw' && !empty($user['rw_id'])) {
            $rwId = (int) $user['rw_id'];
        } elseif (($user['role'] ?? '') === 'admin_rt' && !empty($user['rt_id'])) {
            $rtId = (int) $user['rt_id'];
            $rwId = !empty($user['rw_id']) ? (int) $user['rw_id'] : null;
        }

        $summary = (new DashboardModel())->getPublicSummary($rwId, $rtId);
        $audit = new AuditModel();

        $this->render('admin.index', [
            'pageTitle' => 'Panel Admin',
            'activeNav' => 'admin',
            'user' => $user,
            'summary' => $summary,
            'recentBatches' => $audit->getImportBatches(5),
            'recentLogs' => $audit->getRecentLogs(8),
            'flash' => Auth::pullFlash(),
        ]);
    }
}
