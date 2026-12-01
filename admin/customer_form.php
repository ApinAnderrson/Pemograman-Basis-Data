<?php
require_once __DIR__ . '/../includes/init.php';

require_login(['owner', 'staff']);

$id = (int) (get_param('id') ?? 0);
$customer = null;
if ($id) {
    $customer = fetch_one('SELECT * FROM customers WHERE id = ? AND deleted_at IS NULL', [$id]);
    if (!$customer) {
        set_flash('Customer tidak ditemukan.', 'error');
        redirect('customers.php');
    }
}

$errors = [];
$data = $customer ?? ['name' => '', 'phone' => '', 'email' => '', 'notes' => '', 'is_member' => 0];

if (is_post()) {
    $data = [
        'name' => post('name'),
        'phone' => post('phone'),
        'email' => post('email'),
        'notes' => post('notes'),
        'is_member' => post('is_member') === '1' ? 1 : 0,
    ];
    $errors = validate($data, [
        'name' => 'required|min_length[2]|max_length[100]',
        'phone' => 'permit_empty|max_length[20]',
        'email' => 'permit_empty|valid_email|max_length[100]',
        'notes' => 'permit_empty|max_length[1000]',
    ], [
        'name' => ['required' => 'Nama wajib diisi.', 'min_length' => 'Nama minimal 2 karakter.'],
        'phone' => ['max_length' => 'No. telepon maksimal 20 karakter.'],
        'email' => ['valid_email' => 'Format email tidak valid.'],
    ]);

    if (!$errors) {
        foreach (['phone', 'email', 'notes'] as $field) {
            $data[$field] = $data[$field] !== '' ? $data[$field] : null;
        }
        if ($id) {
            db_update('customers', $data + ['updated_at' => now()], $id);
            log_audit('update', 'customers', $id, $customer, $data);
            set_flash('Customer berhasil diperbarui.');
            redirect('customer_detail.php?id=' . $id);
        }

        $data += ['total_visits' => 0, 'loyalty_points' => 0];
        $newId = db_insert('customers', $data + ['created_at' => now(), 'updated_at' => now()]);
        log_audit('create', 'customers', $newId, null, $data);
        set_flash('Customer berhasil ditambahkan.');
        redirect('customers.php');
    }
}

$title = $id ? 'Edit Customer' : 'Customer Baru';
require __DIR__ . '/layout/header.php';
?>

<div class="mb-6">
    <a href="customers.php" class="text-sm text-gray-500 hover:text-gray-700">&larr; Kembali</a>
    <h1 class="text-2xl font-bold text-gray-800 mt-2"><?= $title ?></h1>
</div>

<div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 max-w-2xl">
    <form method="post" class="space-y-4">
        <?= csrf_field() ?>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Nama Lengkap <span class="text-red-500">*</span></label>
            <input type="text" name="name" value="<?= esc($data['name']) ?>" required placeholder="Masukkan nama lengkap" class="<?= $inputClass ?>">
            <?php if (isset($errors['name'])): ?><p class="text-red-500 text-xs mt-1"><?= esc($errors['name']) ?></p><?php endif; ?>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">No. Telepon</label>
                <input type="tel" name="phone" value="<?= esc($data['phone']) ?>" placeholder="08xxxxxxxxxx" class="<?= $inputClass ?>">
                <?php if (isset($errors['phone'])): ?><p class="text-red-500 text-xs mt-1"><?= esc($errors['phone']) ?></p><?php endif; ?>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Email</label>
                <input type="email" name="email" value="<?= esc($data['email']) ?>" placeholder="email@contoh.com" class="<?= $inputClass ?>">
                <?php if (isset($errors['email'])): ?><p class="text-red-500 text-xs mt-1"><?= esc($errors['email']) ?></p><?php endif; ?>
            </div>
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Catatan</label>
            <textarea name="notes" rows="3" placeholder="Catatan tambahan (alergi, preferensi, dll.)" class="<?= $inputClass ?>"><?= esc($data['notes']) ?></textarea>
        </div>
        <label class="flex items-center gap-3 cursor-pointer">
            <input type="checkbox" name="is_member" value="1" <?= $data['is_member'] ? 'checked' : '' ?> class="w-4 h-4 rounded border-gray-300 text-primary-600">
            <span class="text-sm text-gray-700">Member</span>
        </label>
        <div class="flex gap-3 pt-4 border-t border-gray-100">
            <button type="submit" class="bg-primary-600 hover:bg-primary-700 text-white font-medium py-2.5 px-6 rounded-xl text-sm"><?= $id ? 'Perbarui' : 'Simpan' ?></button>
            <a href="customers.php" class="px-6 py-2.5 text-sm font-medium text-gray-600 border border-gray-300 rounded-xl hover:bg-gray-50">Batal</a>
        </div>
    </form>
</div>

<?php require __DIR__ . '/layout/footer.php'; ?>
