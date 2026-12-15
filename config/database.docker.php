<?php
// Konfigurasi Database Cloud / Docker (Render + Supabase / Neon PostgreSQL)
// Otomatis disalin menjadi config/database.php saat build Docker.
date_default_timezone_set('Asia/Jakarta');

$appEnv      = strtolower((string) (getenv('APP_ENV') ?: 'production'));
$databaseUrl = trim((string) (getenv('DATABASE_URL') ?: ''));

$host    = (string) (getenv('DB_HOST') ?: 'localhost');
$port    = (string) (getenv('DB_PORT') ?: '5432');
$dbname  = (string) (getenv('DB_NAME') ?: 'oes_db');
$user    = (string) (getenv('DB_USER') ?: 'postgres');
$pass    = (string) (getenv('DB_PASS') ?: '');
$sslmode = (string) (getenv('DB_SSLMODE') ?: '');

if ($databaseUrl !== '') {
    $parts = parse_url($databaseUrl);
    if (is_array($parts)) {
        $host   = $parts['host'] ?? $host;
        $port   = isset($parts['port']) ? (string) $parts['port'] : $port;
        $dbname = isset($parts['path']) ? ltrim($parts['path'], '/') : $dbname;
        $user   = isset($parts['user']) ? urldecode($parts['user']) : $user;
        $pass   = isset($parts['pass']) ? urldecode($parts['pass']) : $pass;
        if (!empty($parts['query'])) {
            parse_str($parts['query'], $qParams);
            if (!empty($qParams['sslmode'])) {
                $sslmode = (string) $qParams['sslmode'];
            }
        }
    }
}

if ($sslmode === '' && !in_array($host, ['localhost', '127.0.0.1'], true)) {
    $sslmode = 'require';
}

$dsn = "pgsql:host={$host};port={$port};dbname={$dbname}";
if ($sslmode !== '') {
    $dsn .= ";sslmode={$sslmode}";
}

try {
    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);

    // Pastikan zona waktu PostgreSQL selalu WIB agar CURRENT_DATE & timestamp presensi akurat
    $pdo->exec("SET TIME ZONE 'Asia/Jakarta'");
} catch (PDOException $e) {
    error_log('[OES DB ERROR] ' . $e->getMessage());
    http_response_code(503);
    if ($appEnv === 'production') {
        die('Layanan database sedang tidak tersedia. Silakan coba beberapa saat lagi.');
    }
    die('Koneksi database gagal: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8'));
}
