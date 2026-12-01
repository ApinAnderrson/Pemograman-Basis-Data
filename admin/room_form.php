<?php
require_once __DIR__ . '/../includes/init.php';

require_login(['owner']);

$id = (int) (get_param('id') ?? 0);
$room = null;
if ($id) {
    $room = fetch_one('SELECT * FROM rooms WHERE id = ? AND deleted_at IS NULL', [$id]);
    if (!$room) {
        set_flash('Ruangan tidak ditemukan.', 'error');
        redirect('rooms.php');
    }
}

$errors = [];
$data = $room ?? ['name' => '', 'status' => 'active'];

if (is_post()) {
    $data = [
        'name' => post('name'),
        'status' => post('status') === 'inactive' ? 'inactive' : 'active',
    ];
    $uniqueRule = $id ? "is_unique[rooms.name,id,$id]" : 'is_unique[rooms.name]';
    $errors = validate($data, [
        'name' => "required|max_length[100]|$uniqueRule",
    ], [
        'name' => ['required' => 'Nama ruangan wajib diisi.', 'is_unique' => 'Nama ruangan sudah dipakai.'],
    ]);

    if (!$errors) {
        if ($id) {
            db_update('rooms', $data + ['updated_at' => now()], $id);
            log_audit('update', 'rooms', $id, $room, $data);
            set_flash('Ruangan berhasil diperbarui.');
        } else {
            $newId = db_insert('rooms', $data + ['created_at' => now(), 'updated_at' => now()]);
            log_audit('create', 'rooms', $newId, null, $data);
            set_flash('Ruangan berhasil ditambahkan.');
        }
        redirect('rooms.php');
    }
}

$title = $id ? 'Edit Ruangan' : 'Ruangan Baru';
require __DIR__ . '/layout/header.php';
?>

<div class="mb-6">
    <a href="rooms.php" class="text-sm text-gray-500 hover:text-gray-700">&larr; Kembali</a>
    <h1 class="text-2xl font-bold text-gray-800 mt-2"><?= $title ?></h1>
</div>

<div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 max-w-2xl">
    <form method="post" class="space-y-4">
        <?= csrf_field() ?>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Nama Ruangan <span class="text-red-500">*</span></label>
            <input type="text" name="name" value="<?= esc($data['name']) ?>" required placeholder="Contoh: Ruang 1, VIP, Facial" class="<?= $inputClass ?>">
            <?php if (isset($errors['name'])): ?><p class="text-red-500 text-xs mt-1"><?= esc($errors['name']) ?></p><?php endif; ?>
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Status</label>
            <select name="status" class="<?= $inputClass ?>">
                <option value="active" <?= $data['status'] === 'active' ? 'selected' : '' ?>>Aktif</option>
                <option value="inactive" <?= $data['status'] === 'inactive' ? 'selected' : '' ?>>Nonaktif</option>
            </select>
        </div>
        <div class="flex gap-3 pt-4 border-t border-gray-100">
            <button type="submit" class="bg-primary-600 hover:bg-primary-700 text-white font-medium py-2.5 px-6 rounded-xl text-sm"><?= $id ? 'Perbarui' : 'Simpan' ?></button>
            <a href="rooms.php" class="px-6 py-2.5 text-sm font-medium text-gray-600 border border-gray-300 rounded-xl hover:bg-gray-50">Batal</a>
        </div>
    </form>
</div>

<?php require __DIR__ . '/layout/footer.php'; ?>
