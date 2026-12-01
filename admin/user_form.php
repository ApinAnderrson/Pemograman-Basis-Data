<?php
require_once __DIR__ . '/../includes/init.php';

require_login(['owner']);

$id = (int) (get_param('id') ?? 0);
$target = null;
if ($id) {
    $target = fetch_one('SELECT * FROM users WHERE id = ? AND deleted_at IS NULL', [$id]);
    if (!$target) {
        set_flash('User tidak ditemukan.', 'error');
        redirect('users.php');
    }
}

$therapists = fetch_all('SELECT id, name FROM therapists WHERE deleted_at IS NULL ORDER BY name');

$errors = [];
$data = $target ?? ['username' => '', 'email' => '', 'full_name' => '', 'role' => 'staff', 'therapist_id' => '', 'is_active' => 1];

if (is_post()) {
    $data = [
        'username' => post('username'),
        'email' => post('email'),
        'full_name' => post('full_name'),
        'role' => post('role'),
        'therapist_id' => post('therapist_id'),
        'is_active' => post('is_active') === '1' ? 1 : 0,
        'password' => $_POST['password'] ?? '',
    ];
    $ignore = $id ? ",id,$id" : '';
    $errors = validate($data, [
        'username' => "required|min_length[3]|max_length[50]|regex_match[/^[a-zA-Z0-9_]+$/]|is_unique[users.username$ignore]",
        'email' => "required|valid_email|max_length[100]|is_unique[users.email$ignore]",
        'full_name' => 'required|min_length[2]|max_length[100]',
        'role' => 'required|in_list[owner,staff,therapist]',
        'therapist_id' => 'permit_empty|is_natural_no_zero',
        'password' => ($id ? 'permit_empty' : 'required') . '|min_length[8]',
    ], [
        'username' => ['required' => 'Username wajib diisi.', 'regex_match' => 'Username hanya boleh huruf, angka, dan underscore.', 'is_unique' => 'Username sudah digunakan.'],
        'email' => ['required' => 'Email wajib diisi.', 'valid_email' => 'Format email tidak valid.', 'is_unique' => 'Email sudah terdaftar.'],
        'full_name' => ['required' => 'Nama lengkap wajib diisi.'],
        'password' => ['required' => 'Password wajib diisi.', 'min_length' => 'Password minimal 8 karakter.'],
    ]);
    if (!$errors && $data['role'] === 'therapist' && $data['therapist_id'] === '') {
        $errors['therapist_id'] = 'Pilih data terapis untuk akun dengan role Terapis.';
    }
    if ($id === (int) $_SESSION['user_id'] && (!$data['is_active'] || $data['role'] !== 'owner')) {
        $errors['role'] = 'Anda tidak bisa menonaktifkan atau mengubah role akun sendiri.';
    }

    if (!$errors) {
        $row = [
            'username' => $data['username'],
            'email' => $data['email'],
            'full_name' => $data['full_name'],
            'role' => $data['role'],
            'therapist_id' => $data['role'] === 'therapist' ? (int) $data['therapist_id'] : null,
            'is_active' => $data['is_active'],
        ];
        $audit = $row;
        if ($data['password'] !== '') {
            $row['password'] = password_hash($data['password'], PASSWORD_DEFAULT);
        }

        if ($id) {
            db_update('users', $row + ['updated_at' => now()], $id);
            log_audit('update', 'users', $id, [
                'username' => $target['username'], 'full_name' => $target['full_name'], 'email' => $target['email'],
                'role' => $target['role'], 'is_active' => $target['is_active'],
            ], $audit);
            set_flash('User berhasil diperbarui.');
        } else {
            $newId = db_insert('users', $row + ['created_at' => now(), 'updated_at' => now()]);
            log_audit('create', 'users', $newId, null, $audit);
            set_flash('User berhasil ditambahkan.');
        }
        redirect('users.php');
    }
}

$title = $id ? 'Edit User' : 'User Baru';
require __DIR__ . '/layout/header.php';
?>

<div class="mb-6">
    <a href="users.php" class="text-sm text-gray-500 hover:text-gray-700">&larr; Kembali</a>
    <h1 class="text-2xl font-bold text-gray-800 mt-2"><?= $title ?></h1>
</div>

<div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 max-w-2xl">
    <form method="post" class="space-y-4">
        <?= csrf_field() ?>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Username <span class="text-red-500">*</span></label>
                <input type="text" name="username" value="<?= esc($data['username']) ?>" required class="<?= $inputClass ?>">
                <?= field_error($errors, 'username') ?>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Email <span class="text-red-500">*</span></label>
                <input type="email" name="email" value="<?= esc($data['email']) ?>" required class="<?= $inputClass ?>">
                <?= field_error($errors, 'email') ?>
            </div>
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Nama Lengkap <span class="text-red-500">*</span></label>
            <input type="text" name="full_name" value="<?= esc($data['full_name']) ?>" required class="<?= $inputClass ?>">
            <?= field_error($errors, 'full_name') ?>
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Password <?= $id ? '' : '<span class="text-red-500">*</span>' ?></label>
            <input type="password" name="password" <?= $id ? '' : 'required' ?> minlength="8" placeholder="<?= $id ? 'Kosongkan jika tidak diubah' : 'Minimal 8 karakter' ?>" class="<?= $inputClass ?>">
            <?= field_error($errors, 'password') ?>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Role <span class="text-red-500">*</span></label>
                <select name="role" class="<?= $inputClass ?>">
                    <?php foreach (['owner', 'staff', 'therapist'] as $r): ?>
                        <option value="<?= $r ?>" <?= $data['role'] === $r ? 'selected' : '' ?>><?= role_label($r) ?></option>
                    <?php endforeach; ?>
                </select>
                <?= field_error($errors, 'role') ?>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Data Terapis <span class="text-xs text-gray-400">(untuk role Terapis)</span></label>
                <select name="therapist_id" class="<?= $inputClass ?>">
                    <option value="">-- Tidak ada --</option>
                    <?php foreach ($therapists as $t): ?>
                        <option value="<?= $t['id'] ?>" <?= $data['therapist_id'] == $t['id'] ? 'selected' : '' ?>><?= esc($t['name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <?= field_error($errors, 'therapist_id') ?>
            </div>
        </div>
        <label class="flex items-center gap-3 cursor-pointer">
            <input type="checkbox" name="is_active" value="1" <?= $data['is_active'] ? 'checked' : '' ?> class="w-4 h-4 rounded border-gray-300 text-primary-600">
            <span class="text-sm text-gray-700">Akun aktif</span>
        </label>
        <div class="flex gap-3 pt-4 border-t border-gray-100">
            <button type="submit" class="bg-primary-600 hover:bg-primary-700 text-white font-medium py-2.5 px-6 rounded-xl text-sm"><?= $id ? 'Perbarui' : 'Simpan' ?></button>
            <a href="users.php" class="px-6 py-2.5 text-sm font-medium text-gray-600 border border-gray-300 rounded-xl hover:bg-gray-50">Batal</a>
        </div>
    </form>
</div>

<?php require __DIR__ . '/layout/footer.php'; ?>
