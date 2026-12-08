<?php
require_once __DIR__ . '/../includes/init.php';

require_login(['owner']);

$id = (int) (get_param('id') ?? 0);
$workbench = null;
if ($id) {
    $workbench = fetch_one('SELECT * FROM workbenches WHERE id = ? AND deleted_at IS NULL', [$id]);
    if (!$workbench) {
        set_flash('Stall Servis tidak ditemukan.', 'error');
        redirect('workbenches.php');
    }
}

$errors = [];
$data = $workbench ?? ['name' => '', 'status' => 'active'];

if (is_post()) {
    $data = [
        'name' => post('name'),
        'status' => post('status') === 'inactive' ? 'inactive' : 'active',
    ];
    $uniqueRule = $id ? "is_unique[workbenches.name,id,$id]" : 'is_unique[workbenches.name]';
    $errors = validate($data, [
        'name' => "required|max_length[100]|$uniqueRule",
    ], [
        'name' => ['required' => 'Nama stall servis wajib diisi.', 'is_unique' => 'Nama stall servis sudah dipakai.'],
    ]);

    if (!$errors) {
        if ($id) {
            db_update('workbenches', $data + ['updated_at' => now()], $id);
            log_audit('update', 'workbenches', $id, $workbench, $data);
            set_flash('Stall Servis berhasil diperbarui.');
        } else {
            $newId = db_insert('workbenches', $data + ['created_at' => now(), 'updated_at' => now()]);
            log_audit('create', 'workbenches', $newId, null, $data);
            set_flash('Stall Servis berhasil ditambahkan.');
        }
        redirect('workbenches.php');
    }
}

$title = $id ? 'Edit Stall Servis' : 'Stall Servis Baru';
require __DIR__ . '/layout/header.php';
?>

<div class="mb-6">
    <a href="workbenches.php" class="text-sm text-gray-500 hover:text-gray-700">&larr; Kembali</a>
    <h1 class="text-2xl font-bold text-gray-800 mt-2"><?= $title ?></h1>
</div>

<div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 max-w-2xl">
    <form method="post" class="space-y-4">
        <?= csrf_field() ?>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Nama Stall Servis <span class="text-red-500">*</span></label>
            <input type="text" name="name" value="<?= esc($data['name']) ?>" required placeholder="Contoh: Stall 1, Stall Spooring, Ruang Cat" class="<?= $inputClass ?>">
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
            <a href="workbenches.php" class="px-6 py-2.5 text-sm font-medium text-gray-600 border border-gray-300 rounded-xl hover:bg-gray-50">Batal</a>
        </div>
    </form>
</div>

<?php require __DIR__ . '/layout/footer.php'; ?>
