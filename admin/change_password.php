<?php
require_once __DIR__ . '/../includes/init.php';

$user = require_login();
$error = '';

if (is_post()) {
    $current = $_POST['current_password'] ?? '';
    $new = $_POST['new_password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    if ($current === '' || $new === '' || $confirm === '') {
        $error = 'Semua field wajib diisi.';
    } elseif (strlen($new) < 8) {
        $error = 'Password baru minimal 8 karakter.';
    } elseif ($new !== $confirm) {
        $error = 'Konfirmasi password tidak cocok.';
    } elseif (!password_verify($current, $user['password'])) {
        $error = 'Password lama salah.';
    } else {
        db_update('users', ['password' => password_hash($new, PASSWORD_DEFAULT), 'updated_at' => now()], $user['id']);
        log_audit('update', 'users', $user['id'], null, ['action' => 'change_password']);

        set_flash('Password berhasil diubah.');
        redirect(home_page($user['role']));
    }
}

$title = 'Ganti Password';
require __DIR__ . '/layout/header.php';
?>
<div class="max-w-md">
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
        <form method="post" class="space-y-4">
            <?= csrf_field() ?>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Password Lama</label>
                <input type="password" name="current_password" required class="w-full px-3 py-2.5 border border-gray-300 rounded-xl text-sm focus:ring-2 focus:ring-primary-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Password Baru</label>
                <input type="password" name="new_password" required minlength="8" class="w-full px-3 py-2.5 border border-gray-300 rounded-xl text-sm focus:ring-2 focus:ring-primary-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Ulangi Password Baru</label>
                <input type="password" name="confirm_password" required minlength="8" class="w-full px-3 py-2.5 border border-gray-300 rounded-xl text-sm focus:ring-2 focus:ring-primary-500">
            </div>
            <?php if ($error): ?>
                <div class="text-red-600 text-sm bg-red-50 p-3 rounded-xl"><?= esc($error) ?></div>
            <?php endif; ?>
            <button type="submit" class="bg-primary-600 hover:bg-primary-700 text-white font-medium py-2.5 px-5 rounded-xl text-sm">Simpan</button>
        </form>
    </div>
</div>
<?php require __DIR__ . '/layout/footer.php'; ?>
