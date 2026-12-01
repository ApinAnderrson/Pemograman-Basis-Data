<?php
require_once __DIR__ . '/../includes/init.php';

require_login(['owner']);

$id = (int) (get_param('id') ?? 0);
$therapist = null;
if ($id) {
    $therapist = fetch_one('SELECT * FROM therapists WHERE id = ? AND deleted_at IS NULL', [$id]);
    if (!$therapist) {
        set_flash('Terapis tidak ditemukan.', 'error');
        redirect('therapists.php');
    }
}

$defaultCommission = get_setting('default_commission_rate', '0');

$errors = [];
$data = $therapist ?? ['name' => '', 'phone' => '', 'specialty' => '', 'commission_rate' => '', 'status' => 'active', 'notes' => ''];
$data += ['username' => '', 'email' => ''];

if (is_post()) {
    $data = [
        'name' => post('name'),
        'phone' => post('phone'),
        'specialty' => post('specialty'),
        'commission_rate' => post('commission_rate'),
        'status' => post('status'),
        'notes' => post('notes'),
        'username' => post('username'),
        'email' => post('email'),
        'password' => $_POST['password'] ?? '',
    ];

    $rules = [
        'name' => 'required|min_length[2]|max_length[100]',
        'phone' => 'permit_empty|max_length[20]',
        'specialty' => 'permit_empty|max_length[200]',
        'commission_rate' => 'permit_empty|decimal|greater_than_equal_to[0]|less_than_equal_to[100]',
        'status' => 'required|in_list[active,inactive,on_leave]',
        'notes' => 'permit_empty|max_length[1000]',
    ];
    // Terapis baru langsung dibuatkan akun login
    if (!$id) {
        $rules += [
            'username' => 'required|min_length[3]|max_length[50]|regex_match[/^[a-zA-Z0-9_]+$/]|is_unique[users.username]',
            'email' => 'required|valid_email|max_length[100]|is_unique[users.email]',
            'password' => 'required|min_length[8]',
        ];
    }
    $errors = validate($data, $rules, [
        'name' => ['required' => 'Nama lengkap wajib diisi.', 'min_length' => 'Nama minimal 2 karakter.'],
        'commission_rate' => ['decimal' => 'Komisi harus berupa angka.', 'greater_than_equal_to' => 'Komisi minimal 0%.', 'less_than_equal_to' => 'Komisi maksimal 100%.'],
        'username' => ['required' => 'Username wajib diisi.', 'min_length' => 'Username minimal 3 karakter.', 'regex_match' => 'Username hanya boleh huruf, angka, dan underscore.', 'is_unique' => 'Username sudah digunakan.'],
        'email' => ['required' => 'Email wajib diisi.', 'valid_email' => 'Format email tidak valid.', 'is_unique' => 'Email sudah terdaftar.'],
        'password' => ['required' => 'Password wajib diisi.', 'min_length' => 'Password minimal 8 karakter.'],
    ]);

    if (!$errors) {
        $row = [
            'name' => $data['name'],
            'phone' => $data['phone'] !== '' ? $data['phone'] : null,
            'specialty' => $data['specialty'] !== '' ? $data['specialty'] : null,
            'commission_rate' => $data['commission_rate'] !== '' ? (float) $data['commission_rate'] : (float) $defaultCommission,
            'status' => $data['status'],
            'notes' => $data['notes'] !== '' ? $data['notes'] : null,
        ];

        if ($id) {
            db_update('therapists', $row + ['updated_at' => now()], $id);
            log_audit('update', 'therapists', $id, $therapist, $row);
            set_flash('Terapis berhasil diperbarui.');
            redirect('therapist_detail.php?id=' . $id);
        }

        $newId = db_transaction(function () use ($row, $data) {
            $therapistId = db_insert('therapists', $row + ['created_at' => now(), 'updated_at' => now()]);
            $userId = db_insert('users', [
                'username' => $data['username'],
                'email' => $data['email'],
                'password' => password_hash($data['password'], PASSWORD_DEFAULT),
                'full_name' => $data['name'],
                'role' => 'therapist',
                'therapist_id' => $therapistId,
                'is_active' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            create_notification($userId, 'Akun Dibuat', 'Akun Anda telah dibuat. Silakan login menggunakan kredensial yang diberikan.', 'system', $therapistId);
            return $therapistId;
        });

        log_audit('create', 'therapists', $newId, null, $row);
        set_flash('Terapis berhasil ditambahkan.');
        redirect('therapist_detail.php?id=' . $newId);
    }
}

$title = $id ? 'Edit Terapis' : 'Terapis Baru';
require __DIR__ . '/layout/header.php';
?>

<div class="mb-6">
    <a href="therapists.php" class="text-sm text-gray-500 hover:text-gray-700">&larr; Kembali</a>
    <h1 class="text-2xl font-bold text-gray-800 mt-2"><?= $title ?></h1>
</div>

<div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 max-w-2xl">
    <form method="post" class="space-y-4">
        <?= csrf_field() ?>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Nama Lengkap <span class="text-red-500">*</span></label>
            <input type="text" name="name" value="<?= esc($data['name']) ?>" required class="<?= $inputClass ?>">
            <?= field_error($errors, 'name') ?>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">No. Telepon</label>
                <input type="tel" name="phone" value="<?= esc($data['phone']) ?>" class="<?= $inputClass ?>">
                <?= field_error($errors, 'phone') ?>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Spesialisasi</label>
                <input type="text" name="specialty" value="<?= esc($data['specialty']) ?>" placeholder="Contoh: Pijat, Facial" class="<?= $inputClass ?>">
                <?= field_error($errors, 'specialty') ?>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Komisi (%)</label>
                <input type="number" step="0.01" min="0" max="100" name="commission_rate" value="<?= esc($data['commission_rate'] !== '' ? (float) $data['commission_rate'] : '') ?>" placeholder="<?= esc($defaultCommission) ?>" class="<?= $inputClass ?>">
                <?php if (!$id): ?><p class="text-xs text-gray-400 mt-1">Kosongkan untuk memakai komisi default (<?= esc($defaultCommission) ?>%).</p><?php endif; ?>
                <?= field_error($errors, 'commission_rate') ?>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Status <span class="text-red-500">*</span></label>
                <select name="status" class="<?= $inputClass ?>">
                    <?php foreach (['active', 'inactive', 'on_leave'] as $status): ?>
                        <option value="<?= $status ?>" <?= $data['status'] === $status ? 'selected' : '' ?>><?= status_label($status) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Catatan</label>
            <textarea name="notes" rows="3" class="<?= $inputClass ?>"><?= esc($data['notes']) ?></textarea>
        </div>

        <?php if (!$id): ?>
            <div class="pt-4 border-t border-gray-100 space-y-4">
                <h3 class="text-sm font-semibold text-gray-700">Akun Login</h3>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Username <span class="text-red-500">*</span></label>
                    <input type="text" name="username" value="<?= esc($data['username']) ?>" required placeholder="Username untuk login" class="<?= $inputClass ?>">
                    <?= field_error($errors, 'username') ?>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Email <span class="text-red-500">*</span></label>
                    <input type="email" name="email" value="<?= esc($data['email']) ?>" required placeholder="email@contoh.com" class="<?= $inputClass ?>">
                    <?= field_error($errors, 'email') ?>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Password <span class="text-red-500">*</span></label>
                    <input type="password" name="password" required minlength="8" placeholder="Minimal 8 karakter" class="<?= $inputClass ?>">
                    <?= field_error($errors, 'password') ?>
                </div>
            </div>
        <?php endif; ?>

        <div class="flex gap-3 pt-4 border-t border-gray-100">
            <button type="submit" class="bg-primary-600 hover:bg-primary-700 text-white font-medium py-2.5 px-6 rounded-xl text-sm"><?= $id ? 'Perbarui' : 'Simpan' ?></button>
            <a href="therapists.php" class="px-6 py-2.5 text-sm font-medium text-gray-600 border border-gray-300 rounded-xl hover:bg-gray-50">Batal</a>
        </div>
    </form>
</div>

<?php require __DIR__ . '/layout/footer.php'; ?>
