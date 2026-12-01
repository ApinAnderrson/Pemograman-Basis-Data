<?php
require_once __DIR__ . '/../includes/init.php';

require_login(['owner']);

$id = (int) (get_param('id') ?? 0);
$service = null;
if ($id) {
    $service = fetch_one('SELECT * FROM services WHERE id = ? AND deleted_at IS NULL', [$id]);
    if (!$service) {
        set_flash('Layanan tidak ditemukan.', 'error');
        redirect('services.php');
    }
}

$categories = fetch_all('SELECT id, name FROM categories WHERE deleted_at IS NULL ORDER BY name');

$errors = [];
$data = $service ?? ['name' => '', 'category_id' => '', 'duration_minutes' => '', 'price' => '', 'description' => '', 'is_active' => 1];

if (is_post()) {
    $data = [
        'name' => post('name'),
        'category_id' => post('category_id'),
        'duration_minutes' => post('duration_minutes'),
        'price' => post('price'),
        'description' => post('description'),
        'is_active' => post('is_active') === '0' ? 0 : 1,
    ];
    $errors = validate($data, [
        'name' => 'required|min_length[2]|max_length[150]',
        'category_id' => 'required|is_natural_no_zero',
        'duration_minutes' => 'required|is_natural_no_zero|less_than[480]',
        'price' => 'required|decimal|greater_than_equal_to[0]',
        'description' => 'permit_empty|max_length[1000]',
    ], [
        'name' => ['required' => 'Nama layanan wajib diisi.', 'min_length' => 'Nama minimal 2 karakter.'],
        'category_id' => ['required' => 'Kategori wajib dipilih.'],
        'duration_minutes' => ['required' => 'Durasi wajib diisi.', 'is_natural_no_zero' => 'Durasi harus angka lebih dari 0.', 'less_than' => 'Durasi maksimal 479 menit.'],
        'price' => ['required' => 'Harga wajib diisi.', 'decimal' => 'Harga harus berupa angka.'],
    ]);
    if (!$errors && !fetch_one('SELECT id FROM categories WHERE id = ? AND deleted_at IS NULL', [$data['category_id']])) {
        $errors['category_id'] = 'Kategori tidak ditemukan.';
    }

    if (!$errors) {
        $data['description'] = $data['description'] !== '' ? $data['description'] : null;
        if ($id) {
            db_update('services', $data + ['updated_at' => now()], $id);
            log_audit('update', 'services', $id, $service, $data);
            set_flash('Layanan berhasil diperbarui.');
        } else {
            $newId = db_insert('services', $data + ['created_at' => now(), 'updated_at' => now()]);
            log_audit('create', 'services', $newId, null, $data);
            set_flash('Layanan berhasil ditambahkan.');
        }
        redirect('services.php');
    }
}

$title = $id ? 'Edit Layanan' : 'Layanan Baru';
require __DIR__ . '/layout/header.php';
?>

<div class="mb-6">
    <a href="services.php" class="text-sm text-gray-500 hover:text-gray-700">&larr; Kembali</a>
    <h1 class="text-2xl font-bold text-gray-800 mt-2"><?= $title ?></h1>
</div>

<div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 max-w-2xl">
    <form method="post" class="space-y-4">
        <?= csrf_field() ?>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Nama Layanan <span class="text-red-500">*</span></label>
            <input type="text" name="name" value="<?= esc($data['name']) ?>" required placeholder="Masukkan nama layanan" class="<?= $inputClass ?>">
            <?php if (isset($errors['name'])): ?><p class="text-red-500 text-xs mt-1"><?= esc($errors['name']) ?></p><?php endif; ?>
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Kategori <span class="text-red-500">*</span></label>
            <select name="category_id" required class="<?= $inputClass ?>">
                <option value="">-- Pilih --</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= $cat['id'] ?>" <?= $data['category_id'] == $cat['id'] ? 'selected' : '' ?>><?= esc($cat['name']) ?></option>
                <?php endforeach; ?>
            </select>
            <?php if (isset($errors['category_id'])): ?><p class="text-red-500 text-xs mt-1"><?= esc($errors['category_id']) ?></p><?php endif; ?>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Durasi (menit) <span class="text-red-500">*</span></label>
                <input type="number" name="duration_minutes" value="<?= esc($data['duration_minutes']) ?>" required min="1" max="479" placeholder="60" class="<?= $inputClass ?>">
                <?php if (isset($errors['duration_minutes'])): ?><p class="text-red-500 text-xs mt-1"><?= esc($errors['duration_minutes']) ?></p><?php endif; ?>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Harga (Rp) <span class="text-red-500">*</span></label>
                <input type="number" name="price" value="<?= esc($data['price'] !== '' ? (float) $data['price'] : '') ?>" required min="0" placeholder="150000" class="<?= $inputClass ?>">
                <?php if (isset($errors['price'])): ?><p class="text-red-500 text-xs mt-1"><?= esc($errors['price']) ?></p><?php endif; ?>
            </div>
        </div>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Deskripsi</label>
            <textarea name="description" rows="3" class="<?= $inputClass ?>"><?= esc($data['description']) ?></textarea>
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
            <a href="services.php" class="px-6 py-2.5 text-sm font-medium text-gray-600 border border-gray-300 rounded-xl hover:bg-gray-50">Batal</a>
        </div>
    </form>
</div>

<?php require __DIR__ . '/layout/footer.php'; ?>
