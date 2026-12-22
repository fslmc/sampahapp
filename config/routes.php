<?php

declare(strict_types=1);

use App\Controllers\AdminController;
use App\Controllers\AuthController;
use App\Controllers\DashboardController;
use App\Controllers\ImportController;
use App\Controllers\ReportController;
use App\Controllers\SaranaController;
use App\Controllers\TimbulanController;
use App\Controllers\UsahaController;
use App\Controllers\WargaController;
use App\Controllers\WilayahController;
use App\Core\Router;

return static function (Router $router): void {
    // Publik (hanya agregat, tanpa data pribadi warga)
    $router->get('/', [DashboardController::class, 'index']);
    $router->get('/dashboard', [DashboardController::class, 'index']);

    // Autentikasi
    $router->get('/login', [AuthController::class, 'showLogin']);
    $router->post('/login', [AuthController::class, 'login']);
    $router->post('/logout', [AuthController::class, 'logout']);

    // Panel Admin
    $router->get('/admin', [AdminController::class, 'index']);

    // Data Rumah & Validasi Duplikat
    $router->get('/admin/warga', [WargaController::class, 'index']);
    $router->get('/admin/warga/create', [WargaController::class, 'createForm']);
    $router->post('/admin/warga/store', [WargaController::class, 'store']);
    $router->get('/admin/warga/edit', [WargaController::class, 'editForm']);
    $router->post('/admin/warga/update', [WargaController::class, 'update']);
    $router->post('/admin/warga/delete', [WargaController::class, 'delete']);
    $router->post('/admin/warga/wipe-rw', [WargaController::class, 'wipeRw']);

    // Sarana Pengolahan Organik & Komunal RT
    $router->get('/admin/sarana', [SaranaController::class, 'index']);
    $router->post('/admin/sarana/komunal/save', [SaranaController::class, 'saveKomunal']);
    $router->post('/admin/sarana/komunal/delete', [SaranaController::class, 'deleteKomunal']);

    // Unit Usaha & Kost
    $router->get('/admin/usaha', [UsahaController::class, 'index']);
    $router->post('/admin/usaha/store', [UsahaController::class, 'store']);
    $router->post('/admin/usaha/delete', [UsahaController::class, 'delete']);

    // Log Timbulan Sampah
    $router->get('/admin/timbulan', [TimbulanController::class, 'index']);
    $router->post('/admin/timbulan/store', [TimbulanController::class, 'store']);
    $router->post('/admin/timbulan/delete', [TimbulanController::class, 'delete']);

    // Impor Spreadsheet XLSX / CSV
    $router->get('/admin/import', [ImportController::class, 'index']);
    $router->get('/admin/import/template', [ImportController::class, 'downloadTemplate']);
    $router->post('/admin/import/preview', [ImportController::class, 'preview']);
    $router->post('/admin/import/commit', [ImportController::class, 'commit']);
    $router->post('/admin/import/clear', [ImportController::class, 'clearPreview']);
    $router->post('/admin/import/rollback', [ImportController::class, 'rollback']);

    // Ekspor & Cetak Laporan Kelurahan / DLH
    $router->get('/admin/reports', [ReportController::class, 'index']);
    $router->get('/admin/reports/csv', [ReportController::class, 'exportCsv']);
    $router->get('/admin/reports/print', [ReportController::class, 'printView']);

    // Master Wilayah (RW & RT) — terpisah dari Jadwal & Akun
    $router->get('/admin/wilayah', [WilayahController::class, 'index']);
    $router->post('/admin/wilayah/rw/store', [WilayahController::class, 'storeRw']);
    $router->post('/admin/wilayah/rw/update', [WilayahController::class, 'updateRw']);
    $router->post('/admin/wilayah/rt/store', [WilayahController::class, 'storeRt']);
    $router->post('/admin/wilayah/rt/update', [WilayahController::class, 'updateRt']);

    // Jadwal Pengangkutan (halaman terpisah)
    $router->get('/admin/jadwal', [WilayahController::class, 'jadwalIndex']);
    $router->post('/admin/jadwal/store', [WilayahController::class, 'storeJadwal']);
    $router->post('/admin/jadwal/delete', [WilayahController::class, 'deleteJadwal']);

    // Manajemen Akun Pengurus (halaman terpisah)
    $router->get('/admin/users', [WilayahController::class, 'usersIndex']);
    $router->post('/admin/users/store', [WilayahController::class, 'storeUser']);
    $router->post('/admin/users/toggle', [WilayahController::class, 'toggleUser']);
};
