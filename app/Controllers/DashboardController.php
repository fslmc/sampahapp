<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\View;
use App\Models\DashboardModel;

final class DashboardController extends Controller
{
    private DashboardModel $dashboardModel;

    public function __construct(View $view, ?DashboardModel $dashboardModel = null)
    {
        parent::__construct($view);
        $this->dashboardModel = $dashboardModel ?? new DashboardModel();
    }

    public function index(): void
    {
        $rwId = isset($_GET['rw_id']) && $_GET['rw_id'] !== '' ? (int) $_GET['rw_id'] : null;
        $rtId = isset($_GET['rt_id']) && $_GET['rt_id'] !== '' ? (int) $_GET['rt_id'] : null;

        $summary = $this->dashboardModel->getPublicSummary($rwId, $rtId);

        $this->render('dashboard.index', [
            'pageTitle' => 'Dashboard Publik',
            'activeNav' => 'dashboard',
            'summary' => $summary,
        ]);
    }
}
