<?php
require_once __DIR__ . '/../includes/init.php';

require_login(['owner']);

$id = (int) (get_param('id') ?? 0);
$category = null;
if ($id) {
    $category = fetch_one('SELECT * FROM categories WHERE id = ? AND deleted_at IS NULL', [$id]);
    if (!$category) {
        set_flash('Kategori tidak ditemukan.', 'error');
        redirect('categories.php');
    }
}

$errors = [];
$data = $category ?? ['name' => '', 'description' => '', 'is_active' => 1];

if (is_post()) {
    $data = [
        'name' => post('name'),
        'description' => post('description'),
        'is_active' => post('is_active') === '0' ? 0 : 1,
    ];
    $uniqueRule = $id ? "is_unique[categories.name,id,$id]" : 'is_unique[categories.name]';
    $errors = validate($data, [
        'name' => "required|min_length[2]|max_length[100]|$uniqueRule",
        'description' => 'permit_empty|max_length[500]',
    ], [
        'name' => [
            'required' => 'Nama kategori wajib diisi.',
            'min_length' => 'Nama minimal 2 karakter.',
            'is_unique' => 'Nama kategori sudah dipakai.',
        ],
    ]);

    if (!$errors) {
        $data['description'] = $data['description'] !== '' ? $data['description'] : null;
        if ($id) {
            db_update('categories', $data + ['updated_at' => now()], $id);
            log_audit('update', 'categories', $id, $category, $data);
            set_flash('Kategori berhasil diperbarui.');
        } else {
            $newId = db_insert('categories', $data + ['created_at' => now(), 'updated_at' => now()]);
            log_audit('create', 'categories', $newId, null, $data);
            set_flash('Kategori berhasil ditambahkan.');
        }
        redirect('categories.php');
    }
}

$title = $id ? 'Edit Kategori' : 'Kategori Baru';
require __DIR__ . '/layout/header.php';
?>

<div class="mb-6">
    <a href="categories.php" class="text-sm text-gray-500 hover:text-gray-700">&larr; Kembali</a>
    <h1 class="text-2xl font-bold text-gray-800 mt-2"><?= $title ?></h1>
</div>

<div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 max-w-2xl">
    <form method="post" class="space-y-4">
        <?= csrf_field() ?>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Nama Kategori <span class="text-red-500">*</span></label>
            <input type="text" name="name" value="<?= esc($data['name']) ?>" required placeholder="Masukkan nama kategori" class="<?= $inputClass ?>">
            <?php if (isset($errors['name'])): ?><p class="text-red-500 text-xs mt-1"><?= esc($errors['name']) ?></p><?php endif; ?>
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Deskripsi</label>
            <textarea name="description" rows="3" class="<?= $inputClass ?>"><?= esc($data['description']) ?></textarea>
            <?php if (isset($errors['description'])): ?><p class="text-red-500 text-xs mt-1"><?= esc($errors['description']) ?></p><?php endif; ?>
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Status</label>
            <select name="is_active" class="<?= $inputClass ?>">
                <option value="1" <?= $data['is_active'] ? 'selected' : '' ?>>Aktif</option>
                <option value="0" <?= !$data['is_active'] ? 'selected' : '' ?>>Nonaktif</option>
            </select>
        </div>
        <div class="flex gap-3 pt-4 border-t border-gray-100">
            <button type="submit" class="bg-primary-600 hover:bg-primary-700 text-white font-medium py-2.5 px-6 rounded-xl text-sm"><?= $id ? 'Perbarui' : 'Simpan' ?></button>
            <a href="categories.php" class="px-6 py-2.5 text-sm font-medium text-gray-600 border border-gray-300 rounded-xl hover:bg-gray-50">Batal</a>
        </div>
    </form>
</div>

<?php require __DIR__ . '/layout/footer.php'; ?>
