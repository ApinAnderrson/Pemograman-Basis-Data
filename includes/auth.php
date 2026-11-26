<?php
// Session login dan pengecekan hak akses (owner, staff, therapist).

function start_session()
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    // Cookie berlaku untuk seluruh folder aplikasi, bukan hanya folder api/.
    $path = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/');
    if (substr($path, -4) === '/api') {
        $path = substr($path, 0, -4);
    }

    session_name('spa_native_session');
    $started = session_start([
        'use_strict_mode' => true,
        'use_only_cookies' => true,
        'cookie_path' => $path . '/',
        'cookie_httponly' => true,
        'cookie_secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'cookie_samesite' => 'Lax',
    ]);
    if (!$started) {
        json_error('Session PHP gagal dimulai.', 500);
    }
}

function clear_session()
{
    $_SESSION = [];
    if (session_status() === PHP_SESSION_ACTIVE) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires' => time() - 3600,
            'path' => $params['path'],
            'secure' => $params['secure'],
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_destroy();
    }
}

// Wajib login. Jika $roles diisi, hanya peran tersebut yang boleh mengakses.
function require_login($roles = [])
{
    start_session();

    $id = $_SESSION['user_id'] ?? null;
    $user = $id ? fetch_one('SELECT * FROM users WHERE id = ? AND deleted_at IS NULL', [$id]) : null;

    if (!$user || !$user['is_active']) {
        clear_session();
        json_error('Silakan masuk terlebih dahulu.', 401);
    }
    if ($roles && !in_array($user['role'], $roles, true)) {
        json_error('Anda tidak memiliki akses ke fitur ini.', 403);
    }

    $_SESSION['user_role'] = $user['role'];
    $_SESSION['user_name'] = $user['full_name'];
    $_SESSION['therapist_id'] = $user['therapist_id'];

    return $user;
}
