<?php
require_once __DIR__ . '/../includes/init.php';

// Sudah login? langsung ke halaman utama
$user = current_user();
if ($user) {
    redirect(home_page($user['role']));
}

$recaptchaEnabled = get_setting('recaptcha_enabled', '0') === '1';
$recaptchaSiteKey = get_setting('recaptcha_site_key', '');
$recaptchaSecret = get_setting('recaptcha_secret_key', '');

$error = '';
$username = '';

if (is_post()) {
    $username = post('username');
    $password = $_POST['password'] ?? '';
    $token = post('g-recaptcha-response');

    if ($username === '' || $password === '') {
        $error = 'Username dan password wajib diisi.';
    } elseif (strlen($username) < 3) {
        $error = 'Username minimal 3 karakter.';
    } elseif (strlen($password) < 8) {
        $error = 'Password minimal 8 karakter.';
    } elseif ($recaptchaEnabled && $recaptchaSecret !== '' && $token === '') {
        $error = 'Silakan centang verifikasi reCAPTCHA terlebih dahulu.';
    } elseif ($recaptchaEnabled && $recaptchaSecret !== '' && !verify_recaptcha($recaptchaSecret, $token)) {
        $error = 'Verifikasi reCAPTCHA gagal. Silakan coba lagi.';
    } else {
        $row = fetch_one('SELECT * FROM users WHERE username = ? AND deleted_at IS NULL LIMIT 1', [$username]);

        if (!$row || !password_verify($password, $row['password'])) {
            $error = 'Username atau password salah. Pastikan Caps Lock tidak aktif dan periksa kembali data Anda.';
        } elseif (!$row['is_active']) {
            $error = 'Akun Anda dinonaktifkan. Silakan hubungi administrator untuk informasi lebih lanjut.';
        } else {
            session_regenerate_id(true);
            $_SESSION['user_id'] = $row['id'];
            $_SESSION['user_name'] = $row['full_name'];
            $_SESSION['user_role'] = $row['role'];
            $_SESSION['mechanic_id'] = $row['mechanic_id'];

            db_update('users', ['last_login' => now(), 'updated_at' => now()], $row['id']);
            log_audit('login', 'users', $row['id']);

            redirect(home_page($row['role']));
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - <?= esc(APP_NAME) ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = { theme: { extend: { colors: { primary: {
            50: '#fff4ef', 100: '#ffe4d8', 200: '#fec5ad', 300: '#fb9e78', 400: '#f27548',
            500: '#E4572E', 600: '#c8431f', 700: '#a3361a', 800: '#842e1b', 900: '#6b281a'
        } } } } }
    </script>
    <?php if ($recaptchaEnabled && $recaptchaSiteKey !== ''): ?>
        <script src="https://www.google.com/recaptcha/api.js" async defer></script>
    <?php endif; ?>
</head>
<body class="min-h-screen flex items-center justify-center bg-primary-500 p-4">
    <div class="w-full max-w-md">
        <div class="text-center mb-8">
            <h1 class="text-3xl font-bold text-white"><?= esc(APP_NAME) ?></h1>
            <p class="text-white/70 mt-2">Sistem Manajemen Bengkel Mobil</p>
        </div>

        <div class="bg-white rounded-2xl shadow-2xl p-8">
            <form method="post" class="space-y-5">
                <?= csrf_field() ?>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Username</label>
                    <input type="text" name="username" value="<?= esc($username) ?>" required minlength="3" autofocus
                        class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-primary-500 focus:border-primary-500"
                        placeholder="Masukkan username">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Password</label>
                    <input type="password" name="password" required minlength="8"
                        class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-primary-500 focus:border-primary-500"
                        placeholder="Masukkan password">
                </div>

                <?php if ($error): ?>
                    <div class="text-red-600 text-sm bg-red-50 p-3 rounded-xl"><?= esc($error) ?></div>
                <?php endif; ?>

                <?php if ($recaptchaEnabled && $recaptchaSiteKey !== ''): ?>
                    <div class="flex justify-center">
                        <div class="g-recaptcha" data-sitekey="<?= esc($recaptchaSiteKey) ?>"></div>
                    </div>
                <?php endif; ?>

                <button type="submit" class="w-full bg-primary-600 hover:bg-primary-700 text-white font-semibold py-3 px-4 rounded-xl transition shadow-lg">
                    Masuk
                </button>
            </form>
        </div>
    </div>
</body>
</html>
