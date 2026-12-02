<?php
/**
 * Koneksi database (variabel $conn dipakai oleh seluruh modul).
 * Kredensial dibaca dari config/database.php (tidak ikut di-commit).
 */

// mysqli_query() mengembalikan false saat gagal (tanpa exception),
// sehingga pesan error mentah tidak pernah sampai ke browser.
mysqli_report(MYSQLI_REPORT_OFF);

$__dbFile = __DIR__ . '/database.php';
if (!is_file($__dbFile)) {
    error_log('[TokoAdiMotor] config/database.php tidak ditemukan. Salin dari database.example.php.');
    http_response_code(500);
    die('Konfigurasi database belum diatur.');
}
$__db = require $__dbFile;

$conn = mysqli_init();
$__flags = 0;
if (!empty($__db['ssl'])) {
    mysqli_ssl_set($conn, null, null, null, null, null);
    $__flags = MYSQLI_CLIENT_SSL;
}

if (!@mysqli_real_connect(
    $conn,
    $__db['host'],
    $__db['username'],
    $__db['password'],
    $__db['dbname'],
    (int)($__db['port'] ?? 3306),
    null,
    $__flags
)) {
    error_log('[TokoAdiMotor] Koneksi database gagal: ' . mysqli_connect_error());
    http_response_code(500);
    die('Koneksi ke database gagal. Silakan hubungi administrator.');
}

mysqli_set_charset($conn, 'utf8mb4');
unset($__dbFile, $__db, $__flags);

require_once __DIR__ . '/helpers.php';
