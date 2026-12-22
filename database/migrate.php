<?php

declare(strict_types=1);

// CLI helper: membuat database, menjalankan schema.sql, seed.sql, dan membuat akun admin awal.
// Jalankan: php database/migrate.php

$basePath = dirname(__DIR__);
require $basePath . '/app/Core/Autoloader.php';

use App\Core\Autoloader;
use App\Core\Env;

$autoloader = new Autoloader();
$autoloader->addNamespace('App', $basePath . '/app');
$autoloader->register();

Env::load($basePath . '/.env');

/** @var array<string, mixed> $dbConfig */
$dbConfig = require $basePath . '/config/database.php';

$host = (string) ($dbConfig['host'] ?? '127.0.0.1');
$port = (int) ($dbConfig['port'] ?? 3306);
$dbName = (string) ($dbConfig['database'] ?? 'sampahapp_db');
$user = (string) ($dbConfig['username'] ?? 'root');
$pass = (string) ($dbConfig['password'] ?? '');

echo "[1/4] Menghubungkan ke MySQL {$host}:{$port} ...\n";
$serverPdo = new PDO(
    "mysql:host={$host};port={$port};charset=utf8mb4",
    $user,
    $pass,
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);

$safeDbName = preg_replace('/[^a-zA-Z0-9_]/', '', $dbName) ?: 'sampahapp_db';
$serverPdo->exec("CREATE DATABASE IF NOT EXISTS `{$safeDbName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
echo "[OK] Database `{$safeDbName}` siap.\n";

$pdo = new PDO(
    "mysql:host={$host};port={$port};dbname={$safeDbName};charset=utf8mb4",
    $user,
    $pass,
    [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);

$runSqlFile = static function (PDO $pdo, string $filePath): void {
    $sql = file_get_contents($filePath);
    if ($sql === false) {
        throw new RuntimeException("Gagal membaca {$filePath}");
    }

    // Hapus komentar baris '-- ...' lalu pecah berdasarkan ';'
    $lines = preg_split('/\R/', $sql) ?: [];
    $cleaned = [];
    foreach ($lines as $line) {
        $trim = ltrim($line);
        if (str_starts_with($trim, '--')) {
            continue;
        }
        $cleaned[] = $line;
    }

    $statements = explode(';', implode("\n", $cleaned));
    foreach ($statements as $stmt) {
        $trimmed = trim($stmt);
        if ($trimmed !== '') {
            $pdo->exec($trimmed);
        }
    }
};

echo "[2/4] Menjalankan database/schema.sql ...\n";
$runSqlFile($pdo, $basePath . '/database/schema.sql');
echo "[OK] Schema & SQL views berhasil diterapkan.\n";

echo "[3/4] Menjalankan database/seed.sql ...\n";
$runSqlFile($pdo, $basePath . '/database/seed.sql');
echo "[OK] Seed wilayah, jenis sarana, sarana komunal, dan jadwal angkut selesai.\n";

echo "[4/4] Menyiapkan akun admin awal ...\n";
$kelurahanId = $pdo->query("SELECT id FROM kelurahan WHERE nama_kelurahan = 'Sukaluyu' LIMIT 1")->fetchColumn();
$rw4Id = $pdo->query("SELECT id FROM rw WHERE nomor_rw = 4 LIMIT 1")->fetchColumn();
$rt1Id = $pdo->query("SELECT id FROM rt WHERE nomor_rt = 1 LIMIT 1")->fetchColumn();

$defaultAccounts = [
    [
        'nama' => 'Super Admin Sukaluyu',
        'username' => 'admin',
        'email' => 'admin@sukaluyu.local',
        'password' => 'admin123',
        'role' => 'super_admin',
        'kelurahan_id' => $kelurahanId ?: null,
        'rw_id' => null,
        'rt_id' => null,
    ],
    [
        'nama' => 'Pengurus RW 04',
        'username' => 'rw04',
        'email' => 'rw04@sukaluyu.local',
        'password' => 'rw04123',
        'role' => 'admin_rw',
        'kelurahan_id' => $kelurahanId ?: null,
        'rw_id' => $rw4Id ?: null,
        'rt_id' => null,
    ],
    [
        'nama' => 'Pengurus RT 01 / RW 04',
        'username' => 'rt01',
        'email' => 'rt01@sukaluyu.local',
        'password' => 'rt01123',
        'role' => 'admin_rt',
        'kelurahan_id' => $kelurahanId ?: null,
        'rw_id' => $rw4Id ?: null,
        'rt_id' => $rt1Id ?: null,
    ],
];

$checkStmt = $pdo->prepare('SELECT id FROM users WHERE username = ? LIMIT 1');
$insertStmt = $pdo->prepare(
    'INSERT INTO users (nama, username, email, password_hash, role, kelurahan_id, rw_id, rt_id, is_active)
     VALUES (:nama, :username, :email, :password_hash, :role, :kelurahan_id, :rw_id, :rt_id, 1)'
);

foreach ($defaultAccounts as $acc) {
    $checkStmt->execute([$acc['username']]);
    if ($checkStmt->fetchColumn()) {
        continue;
    }
    $insertStmt->execute([
        ':nama' => $acc['nama'],
        ':username' => $acc['username'],
        ':email' => $acc['email'],
        ':password_hash' => password_hash($acc['password'], PASSWORD_BCRYPT),
        ':role' => $acc['role'],
        ':kelurahan_id' => $acc['kelurahan_id'],
        ':rw_id' => $acc['rw_id'],
        ':rt_id' => $acc['rt_id'],
    ]);
    echo "  + User `{$acc['username']}` ({$acc['role']}) dibuat.\n";
}

echo "[DONE] Migrasi selesai. Segera ubah password default di lingkungan produksi.\n";
