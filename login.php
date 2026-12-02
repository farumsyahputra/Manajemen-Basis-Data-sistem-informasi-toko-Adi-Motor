<?php
// Hanya pakai pengaturan sesi aman + helper CSRF; login belum diperlukan di halaman ini.
define('AUTH_SKIP_LOGIN_CHECK', true);
require_once __DIR__ . '/config/auth.php';

if (auth_is_logged_in()) {
    redirect('dashboard.php');
}

const LOGIN_MAX_ATTEMPTS = 5;   // maksimal percobaan salah
const LOGIN_LOCK_SECONDS = 900; // kunci 15 menit

/**
 * Jalankan $fn(array &$data) terhadap data percobaan login (per IP) dengan file lock.
 * Data disimpan di config/login_attempts.json (folder config diblokir dari akses web).
 * Jika file tidak bisa ditulis (mis. hosting read-only), fallback ke sesi.
 */
function login_rate_with(callable $fn)
{
    $file = __DIR__ . '/config/login_attempts.json';
    $now  = time();
    $fh   = @fopen($file, 'c+');

    if ($fh === false) {
        $data = $_SESSION['login_rate'] ?? [];
        $res  = $fn($data);
        $_SESSION['login_rate'] = $data;
        return $res;
    }

    flock($fh, LOCK_EX);
    $json = stream_get_contents($fh);
    $data = $json ? (json_decode($json, true) ?: []) : [];
    foreach ($data as $k => $v) {
        if (($v['last'] ?? 0) < $now - LOGIN_LOCK_SECONDS * 2) {
            unset($data[$k]);
        }
    }
    $res = $fn($data);
    ftruncate($fh, 0);
    rewind($fh);
    fwrite($fh, (string)json_encode($data));
    fflush($fh);
    flock($fh, LOCK_UN);
    fclose($fh);

    return $res;
}

$ipKey    = hash('sha256', $_SERVER['REMOTE_ADDR'] ?? 'unknown');
$error    = null;
$username = '';

if (isset($_GET['timeout'])) {
    $error = 'Sesi berakhir karena tidak ada aktivitas selama 15 menit. Silakan login kembali.';
}

if (isset($_POST['login'])) {
    csrf_require();
    $now      = time();
    $username = (string)($_POST['user'] ?? '');
    $password = (string)($_POST['pass'] ?? '');

    $lockedUntil = login_rate_with(static function (array &$d) use ($ipKey, $now): int {
        $until = (int)($d[$ipKey]['locked_until'] ?? 0);
        return $until > $now ? $until : 0;
    });

    if ($lockedUntil > 0) {
        $menit = (int)ceil(($lockedUntil - $now) / 60);
        $error = "Terlalu banyak percobaan login gagal. Coba lagi dalam {$menit} menit.";
    } else {
        $credFile  = __DIR__ . '/config/credentials.php';
        $cred      = is_file($credFile) ? require $credFile : null;
        $dummyHash = '$2y$12$1etZQZkQjcBBHAHYMK/ZKePQzVQ.6vreveEsjMvh.2Yq0nc8MLnBu';

        $userOk = is_array($cred) && hash_equals((string)($cred['username'] ?? ''), $username);
        $hash   = ($userOk && !empty($cred['password_hash'])) ? (string)$cred['password_hash'] : $dummyHash;
        $passOk = password_verify($password, $hash); // selalu dijalankan (anti timing attack)

        if ($userOk && $passOk) {
            login_rate_with(static function (array &$d) use ($ipKey): void {
                unset($d[$ipKey]);
            });
            session_regenerate_id(true);
            unset($_SESSION['csrf_token']);
            $_SESSION['status']        = 'login';
            $_SESSION['last_activity'] = time();
            redirect('dashboard.php');
        }

        $locked = login_rate_with(static function (array &$d) use ($ipKey, $now): bool {
            $entry = $d[$ipKey] ?? ['count' => 0, 'locked_until' => 0, 'last' => 0];
            $entry['count']++;
            $entry['last'] = $now;
            $isLocked      = false;
            if ($entry['count'] >= LOGIN_MAX_ATTEMPTS) {
                $entry['locked_until'] = $now + LOGIN_LOCK_SECONDS;
                $entry['count']        = 0;
                $isLocked              = true;
            }
            $d[$ipKey] = $entry;
            return $isLocked;
        });

        $error = $locked
            ? 'Terlalu banyak percobaan login gagal. Akun dikunci selama 15 menit.'
            : 'Username atau Password Salah!';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - TOKO ADI MOTOR</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Inter', sans-serif;
            min-height: 100vh;
            display: flex; align-items: center; justify-content: center;
            background: radial-gradient(ellipse at 20% 50%, #1e3a5f 0%, #0f172a 40%, #1a0a2e 100%);
            position: relative; overflow: hidden;
        }
        body::before {
            content: '';
            position: absolute; inset: 0;
            background:
                radial-gradient(circle at 10% 20%, rgba(249, 115, 22, .15) 0%, transparent 40%),
                radial-gradient(circle at 90% 80%, rgba(30, 58, 95, .4) 0%, transparent 40%);
            pointer-events: none;
        }
        .login-card {
            background: #fff;
            border-radius: 20px;
            padding: 40px 36px 32px;
            width: 340px;
            box-shadow: 0 25px 60px rgba(0, 0, 0, .4);
            position: relative; z-index: 1;
            animation: slideUp .5s ease;
        }
        @keyframes slideUp {
            from { opacity: 0; transform: translateY(20px); }
            to   { opacity: 1; transform: translateY(0); }
        }
        .login-logo { text-align: center; margin-bottom: 20px; }
        .login-logo .logo-icon {
            width: 56px; height: 56px;
            background: linear-gradient(135deg, #f97316, #ea580c);
            border-radius: 14px;
            display: inline-flex; align-items: center; justify-content: center;
            font-size: 24px; color: #fff;
            box-shadow: 0 8px 20px rgba(249, 115, 22, .4);
            margin-bottom: 12px;
        }
        .login-logo .logo-title { font-size: 20px; font-weight: 700; letter-spacing: 0.5px; color: #0f172a; }
        .login-logo .logo-title span { color: #f97316; }
        .login-logo .logo-sub {
            font-size: 10px; letter-spacing: 2px; text-transform: uppercase;
            color: #94a3b8; margin-top: 2px;
        }
        .input-group { margin-bottom: 16px; }
        .input-label {
            display: block; font-size: 10px; font-weight: 700;
            letter-spacing: 1.2px; text-transform: uppercase;
            color: #374151; margin-bottom: 6px;
        }
        .input-wrap {
            display: flex; align-items: center;
            border: 1.5px solid #e5e7eb; border-radius: 10px;
            overflow: hidden; background: #f9fafb;
            transition: border-color .2s, box-shadow .2s;
        }
        .input-wrap:focus-within {
            border-color: #f97316;
            box-shadow: 0 0 0 3px rgba(249, 115, 22, .12);
            background: #fff;
        }
        .input-wrap .input-icon { padding: 0 12px; color: #9ca3af; font-size: 14px; }
        .input-wrap input {
            flex: 1; border: none; background: transparent;
            padding: 11px 12px 11px 0;
            font-size: 13px; color: #0f172a; font-family: 'Inter', sans-serif;
            outline: none;
        }
        .input-wrap input::placeholder { color: #9ca3af; }
        .error-msg {
            background: #fee2e2; color: #dc2626;
            border-radius: 8px; padding: 9px 14px;
            font-size: 12px; text-align: center; margin-bottom: 14px;
            display: flex; align-items: center; gap: 6px; justify-content: center;
        }
        .btn-login {
            width: 100%; padding: 13px;
            background: #0f172a; color: #fff;
            border: none; border-radius: 10px;
            font-size: 13px; font-weight: 700;
            letter-spacing: 1px; text-transform: uppercase;
            cursor: pointer; margin-top: 6px;
            display: flex; align-items: center; justify-content: center; gap: 10px;
            transition: background .2s, transform .15s;
        }
        .btn-login:hover { background: #1e293b; transform: translateY(-1px); }
        .btn-login:active { transform: translateY(0); }
        .login-footer {
            text-align: center; margin-top: 22px;
            font-size: 11px; color: #94a3b8;
        }
        .login-footer span { color: #f97316; }
    </style>
</head>
<body>
    <div class="login-card">
        <div class="login-logo">
            <div class="logo-icon"><i class="fas fa-cog"></i></div>
            <div class="logo-title">TOKO <span>ADI MOTOR</span></div>
            <div class="logo-sub">Sistem Manajemen Bengkel</div>
        </div>

        <?php if ($error !== null): ?>
            <div class="error-msg">
                <i class="fas fa-exclamation-circle"></i>
                <span><?php echo e($error); ?></span>
            </div>
        <?php endif; ?>

        <form action="" method="post">
            <?php echo csrf_field(); ?>
            <div class="input-group">
                <label class="input-label" for="user">Username</label>
                <div class="input-wrap">
                    <span class="input-icon"><i class="fas fa-user"></i></span>
                    <input type="text" id="user" name="user" value="<?php echo e($username); ?>"
                           placeholder="Masukan username" autocomplete="username" required>
                </div>
            </div>
            <div class="input-group">
                <label class="input-label" for="pass">Password</label>
                <div class="input-wrap">
                    <span class="input-icon"><i class="fas fa-lock"></i></span>
                    <input type="password" id="pass" name="pass"
                           placeholder="••••••••" autocomplete="current-password" required>
                </div>
            </div>
            <button type="submit" name="login" class="btn-login">
                Masuk Sekarang <i class="fas fa-arrow-right"></i>
            </button>
        </form>

        <div class="login-footer">
            &copy; <?php echo date('Y'); ?> <span>Toko Adi Motor</span> Management System
        </div>
    </div>
</body>
</html>
