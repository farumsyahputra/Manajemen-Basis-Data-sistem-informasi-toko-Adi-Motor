<?php
/**
 * Autentikasi, kontrol akses terpusat, CSRF, dan helper request/flash.
 *
 * Wajib di-require_once di BARIS PALING ATAS setiap halaman/proses (sebelum output apa pun).
 * login.php & logout.php mendefinisikan AUTH_SKIP_LOGIN_CHECK sebelum require
 * agar hanya memakai pengaturan sesi aman + helper CSRF (tanpa memaksa login).
 */

// Jangan tampilkan error PHP ke browser (cegah kebocoran info); catat ke log server.
@ini_set('display_errors', '0');
@ini_set('log_errors', '1');

if (!defined('AUTH_IDLE_TIMEOUT')) {
    define('AUTH_IDLE_TIMEOUT', 15 * 60); // auto-logout 15 menit tanpa aktivitas
}

if (session_status() === PHP_SESSION_NONE) {
    $__https = (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off')
        || (($_SERVER['SERVER_PORT'] ?? '') == 443)
        || (strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https');

    @ini_set('session.use_only_cookies', '1');
    @ini_set('session.use_strict_mode', '1');
    session_set_cookie_params([
        'lifetime' => 0,          // cookie hilang saat browser ditutup
        'path'     => '/',
        'secure'   => $__https,   // Secure hanya bila HTTPS
        'httponly' => true,
        'samesite' => 'Strict',
    ]);
    session_name('TOKOADISESS');
    session_start();
    unset($__https);
}

/** Escape output HTML. */
function e($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

/** Redirect dan hentikan eksekusi skrip. */
function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

/** Ambil input string POST yang sudah di-trim. */
function post_str(string $key): string
{
    return trim((string)($_POST[$key] ?? ''));
}

/** Ambil input string GET yang sudah di-trim. */
function get_str(string $key): string
{
    return trim((string)($_GET[$key] ?? ''));
}

/** Validasi format tanggal YYYY-MM-DD secara ketat. */
function is_valid_date(string $date): bool
{
    if ($date === '') {
        return false;
    }
    $dt = DateTime::createFromFormat('Y-m-d', $date);
    return $dt !== false && $dt->format('Y-m-d') === $date;
}

/* ---------------- FLASH MESSAGE ---------------- */

/** Simpan pesan notifikasi satu kali pakai di sesi. */
function flash_set(string $type, string $message): void
{
    $_SESSION['flash'] = [
        'type'    => $type,
        'message' => $message,
    ];
}

/** Ambil dan hapus pesan notifikasi dari sesi. */
function flash_get(): ?array
{
    if (empty($_SESSION['flash']) || !is_array($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

/* ---------------- PATH & AUTH ---------------- */

/**
 * Prefix relatif ('', '../', '../../') dari lokasi script saat ini menuju root aplikasi.
 * Bekerja baik di subfolder (localhost/TokoAdiMotor/) maupun di root domain hosting.
 */
function app_base(): string
{
    $root   = str_replace('\\', '/', (string)realpath(__DIR__ . '/..'));
    $script = str_replace('\\', '/', (string)realpath(dirname($_SERVER['SCRIPT_FILENAME'] ?? '')));
    if ($root === '' || $script === '' || strpos($script, $root) !== 0) {
        return '';
    }
    $rel = trim(substr($script, strlen($root)), '/');
    return $rel === '' ? '' : str_repeat('../', substr_count($rel, '/') + 1);
}

function auth_redirect_login(string $query = ''): void
{
    redirect(app_base() . 'login.php' . $query);
}

/** Hancurkan sesi sepenuhnya. */
function auth_destroy_session(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires'  => time() - 42000,
            'path'     => $p['path'],
            'domain'   => $p['domain'],
            'secure'   => $p['secure'],
            'httponly' => $p['httponly'],
            'samesite' => 'Strict',
        ]);
    }
    session_destroy();
}

function auth_is_logged_in(): bool
{
    return isset($_SESSION['status']) && $_SESSION['status'] === 'login';
}

/** Cek sesi login aktif + auto-logout bila idle > AUTH_IDLE_TIMEOUT. */
function auth_require_login(): void
{
    if (!auth_is_logged_in()) {
        auth_redirect_login();
    }
    $now = time();
    if (isset($_SESSION['last_activity']) && ($now - (int)$_SESSION['last_activity']) > AUTH_IDLE_TIMEOUT) {
        auth_destroy_session();
        // mulai sesi baru kosong agar halaman login bisa memakai CSRF/flash
        session_start();
        auth_redirect_login('?timeout=1');
    }
    $_SESSION['last_activity'] = $now;
}

/* ---------------- CSRF ---------------- */

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function csrf_valid(): bool
{
    $sent = $_POST['csrf_token'] ?? '';
    return is_string($sent) && $sent !== ''
        && !empty($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $sent);
}

/** Hentikan request (403) jika token CSRF tidak valid. Panggil di setiap proses POST. */
function csrf_require(): void
{
    if (!csrf_valid()) {
        http_response_code(403);
        die('Permintaan tidak valid (token keamanan salah atau kedaluwarsa). Silakan kembali dan muat ulang halaman.');
    }
}

/** Untuk file proses yang hanya boleh dipanggil via POST + CSRF (aksi hapus). */
function require_post_csrf(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        http_response_code(405);
        header('Allow: POST');
        die('Metode tidak diizinkan.');
    }
    csrf_require();
}

if (!defined('AUTH_SKIP_LOGIN_CHECK')) {
    auth_require_login();
}
