<?php
// Login, logout, data user yang sedang login, dan ganti password.
require_once __DIR__ . '/../includes/init.php';

function user_data($user)
{
    return [
        'id' => $user['id'],
        'username' => $user['username'],
        'full_name' => $user['full_name'],
        'email' => $user['email'],
        'role' => $user['role'],
        'therapist_id' => $user['therapist_id'],
    ];
}

// POST api/auth.php?action=login
if ($method === 'POST' && $action === 'login') {
    start_session();

    $input = get_input();
    $username = is_string($input['username'] ?? null) ? $input['username'] : '';
    $password = is_string($input['password'] ?? null) ? $input['password'] : '';
    $recaptchaToken = is_string($input['recaptcha_token'] ?? null) ? $input['recaptcha_token'] : '';

    // Cek reCAPTCHA jika diaktifkan
    if (get_setting('recaptcha_enabled', '0') === '1') {
        $secretKey = get_setting('recaptcha_secret_key', '');
        if (!empty($secretKey) && empty($recaptchaToken)) {
            json_error('Verifikasi reCAPTCHA wajib dilakukan.', 422);
        }
        if (!empty($secretKey) && !verify_recaptcha($secretKey, $recaptchaToken)) {
            json_error('Verifikasi reCAPTCHA gagal. Silakan coba lagi.', 422);
        }
    }

    $errors = [];
    if (empty($username)) {
        $errors[] = 'Username wajib diisi.';
    } elseif (strlen($username) < 3) {
        $errors[] = 'Username minimal 3 karakter.';
    }
    if (empty($password)) {
        $errors[] = 'Password wajib diisi.';
    } elseif (strlen($password) < 8) {
        $errors[] = 'Password minimal 8 karakter.';
    }
    if ($errors) {
        json_error(implode(' ', $errors), 422, $errors);
    }

    $user = fetch_one('SELECT * FROM users WHERE username = ? AND deleted_at IS NULL LIMIT 1', [$username]);

    if (!$user || !password_verify($password, $user['password'])) {
        json_error('Username atau password salah. Pastikan Caps Lock tidak aktif dan periksa kembali data Anda.', 401);
    }
    if (!$user['is_active']) {
        json_error('Akun Anda dinonaktifkan. Silakan hubungi administrator untuk informasi lebih lanjut.', 403);
    }

    session_regenerate_id(true);
    $_SESSION = [
        'user_id' => $user['id'],
        'user_name' => $user['full_name'],
        'user_role' => $user['role'],
        'username' => $user['username'],
        'therapist_id' => $user['therapist_id'] ?? null,
    ];

    db_update('users', ['last_login' => now(), 'updated_at' => now()], $user['id']);
    log_audit('login', 'users', $user['id']);

    json_response([
        'status' => true,
        'message' => 'Login berhasil.',
        'data' => user_data($user),
    ]);
}

// Selain login, semua aksi wajib login
$user = require_login();

// POST api/auth.php?action=logout
if ($method === 'POST' && $action === 'logout') {
    log_audit('logout', 'users', $user['id']);
    clear_session();

    json_response(['status' => true, 'message' => 'Logout berhasil.']);
}

// GET api/auth.php?action=me
if ($method === 'GET' && $action === 'me') {
    json_response(['status' => true, 'data' => user_data($user)]);
}

// PUT api/auth.php?action=change-password
if ($method === 'PUT' && $action === 'change-password') {
    $input = get_input();
    $currentPassword = is_string($input['current_password'] ?? null) ? $input['current_password'] : '';
    $newPassword = is_string($input['new_password'] ?? null) ? $input['new_password'] : '';
    $confirmPassword = is_string($input['confirm_password'] ?? null) ? $input['confirm_password'] : '';

    if (empty($currentPassword) || empty($newPassword) || empty($confirmPassword)) {
        json_error('Semua field wajib diisi.', 422);
    }
    if (strlen($newPassword) < 8) {
        json_error('Password baru minimal 8 karakter.', 422);
    }
    if ($newPassword !== $confirmPassword) {
        json_error('Konfirmasi password tidak cocok.', 422);
    }
    if (!password_verify($currentPassword, $user['password'])) {
        json_error('Password lama salah.', 400);
    }

    db_update('users', [
        'password' => password_hash($newPassword, PASSWORD_DEFAULT),
        'updated_at' => now(),
    ], $user['id']);

    log_audit('update', 'users', $user['id'], null, ['action' => 'change_password']);

    json_response(['status' => true, 'message' => 'Password berhasil diubah.']);
}

not_found_route();
