<?php
// Session login dan pengecekan hak akses (owner, staff, therapist).

function start_session()
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    // Satu session untuk seluruh aplikasi (website dan folder admin/)
    $path = app_folder();
    session_name('spa_native_session');
    session_start([
        'use_strict_mode' => true,
        'use_only_cookies' => true,
        'cookie_path' => $path . '/',
        'cookie_httponly' => true,
        'cookie_secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'cookie_samesite' => 'Lax',
    ]);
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

// Halaman pertama setelah login, sesuai peran.
function home_page($role)
{
    if ($role === 'staff') {
        return 'bookings.php';
    }
    if ($role === 'therapist') {
        return 'my_schedule.php';
    }
    return 'dashboard.php';
}

// User yang sedang login, atau null.
function current_user()
{
    static $user = false;
    if ($user !== false) {
        return $user;
    }

    $id = $_SESSION['user_id'] ?? null;
    $user = $id ? fetch_one('SELECT * FROM users WHERE id = ? AND deleted_at IS NULL', [$id]) : null;
    if ($user && !$user['is_active']) {
        $user = null;
    }
    return $user;
}

// Wajib login. Jika $roles diisi, hanya peran tersebut yang boleh membuka halaman.
function require_login($roles = [])
{
    $user = current_user();
    if (!$user) {
        clear_session();
        redirect('login.php');
    }

    if ($roles && !in_array($user['role'], $roles, true)) {
        http_response_code(403);
        $title = 'Akses Ditolak';
        require __DIR__ . '/../admin/layout/header.php';
        echo '<div class="text-center py-20"><h2 class="text-2xl font-bold text-gray-400">403</h2>'
            . '<p class="text-gray-500 mt-2">Anda tidak memiliki akses ke halaman ini</p></div>';
        require __DIR__ . '/../admin/layout/footer.php';
        exit;
    }

    $_SESSION['user_role'] = $user['role'];
    $_SESSION['user_name'] = $user['full_name'];
    $_SESSION['therapist_id'] = $user['therapist_id'];

    return $user;
}
