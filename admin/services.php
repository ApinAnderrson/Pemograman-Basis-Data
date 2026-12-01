<?php
require_once __DIR__ . '/../includes/init.php';

require_login(['owner']);

// Hapus layanan
if (is_post() && post('action') === 'delete') {
    $id = (int) post('id');
    $service = fetch_one('SELECT * FROM services WHERE id = ? AND deleted_at IS NULL', [$id]);
    $bookingCount = (int) fetch_value('SELECT COUNT(*) FROM bookings WHERE service_id = ? AND deleted_at IS NULL', [$id]);
    $bookingServiceCount = (int) fetch_value('SELECT COUNT(*) FROM booking_services WHERE service_id = ?', [$id]);
    $transactionCount = (int) fetch_value('SELECT COUNT(*) FROM transactions WHERE service_id = ? AND deleted_at IS NULL', [$id]);

    if (!$service) {
        set_flash('Layanan tidak ditemukan.', 'error');
    } elseif ($bookingCount > 0 || $bookingServiceCount > 0) {
        set_flash('Layanan tidak dapat dihapus karena masih digunakan oleh ' . max($bookingCount, $bookingServiceCount) . ' booking.', 'error');
    } elseif ($transactionCount > 0) {
        set_flash("Layanan tidak dapat dihapus karena masih digunakan oleh {$transactionCount} transaksi.", 'error');
    } else {
        soft_delete('services', $id);
        log_audit('delete', 'services', $id, $service, null);
        set_flash('Layanan berhasil dihapus.');
    }
    redirect('services.php');
}

$search = get_param('search') ?? '';
$categoryId = get_param('category_id') ?? '';

$sql = 'SELECT services.*, categories.name AS category_name
        FROM services
        LEFT JOIN categories ON categories.id = services.category_id
        WHERE services.deleted_at IS NULL';
$params = [];
if ($search !== '') {
    $sql .= " AND services.name LIKE ? ESCAPE '!'";
    $params[] = like_value($search);
}
if ($categoryId !== '') {
    $sql .= ' AND services.category_id = ?';
    $params[] = $categoryId;
}
$result = paginate($sql, $params, 'name ASC', get_param('page') ?? 1, 15);

$categories = fetch_all('SELECT id, name FROM categories WHERE deleted_at IS NULL ORDER BY name');

$title = 'Layanan';
require __DIR__ . '/layout/header.php';
?>

<div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
    <div>
        <h1 class="text-xl md:text-2xl font-bold text-gray-800">Layanan</h1>
        <p class="text-sm text-gray-500 mt-0.5">Kelola daftar layanan spa</p>
    </div>
    <a href="service_form.php" class="inline-flex items-center justify-center bg-primary-600 hover:bg-primary-700 text-white font-medium py-2.5 px-5 rounded-xl text-sm">+ Tambah Layanan</a>
</div>

<div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-4 md:p-6">
    <form method="get" class="mb-4 flex flex-wrap gap-2">
        <input type="text" name="search" value="<?= esc($search) ?>" placeholder="Cari layanan..." class="<?= $inputClass ?> max-w-xs">
        <select name="category_id" class="<?= $inputClass ?> max-w-xs">
            <option value="">Semua Kategori</option>
            <?php foreach ($categories as $cat): ?>
                <option value="<?= $cat['id'] ?>" <?= $categoryId == $cat['id'] ? 'selected' : '' ?>><?= esc($cat['name']) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 rounded-xl text-sm">Filter</button>
    </form>

    <?php if (!$result['data']): ?>
        <p class="text-center py-12 text-gray-400">Belum ada data layanan</p>
    <?php else: ?>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 border-b border-gray-200 text-left text-xs font-semibold text-gray-500 uppercase">
                    <tr>
                        <th class="px-4 py-3">Nama Layanan</th>
                        <th class="px-4 py-3">Kategori</th>
                        <th class="px-4 py-3">Durasi</th>
                        <th class="px-4 py-3">Harga</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-gray-700">
                    <?php foreach ($result['data'] as $row): ?>
                        <tr>
                            <td class="px-4 py-3 font-medium text-gray-800"><?= esc($row['name']) ?></td>
                            <td class="px-4 py-3"><?= esc($row['category_name'] ?? '-') ?></td>
                            <td class="px-4 py-3"><?= (int) $row['duration_minutes'] ?> menit</td>
                            <td class="px-4 py-3"><?= rupiah($row['price']) ?></td>
                            <td class="px-4 py-3"><?= badge($row['is_active'] ? 'active' : 'inactive') ?></td>
                            <td class="px-4 py-3">
                                <div class="flex gap-1">
                                    <a href="service_form.php?id=<?= $row['id'] ?>" class="text-gray-600 hover:bg-gray-100 text-xs font-medium px-2 py-1 rounded-lg">Edit</a>
                                    <form method="post" onsubmit="return confirm('Hapus layanan &quot;<?= esc($row['name']) ?>&quot;?')">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="id" value="<?= $row['id'] ?>">
                                        <button type="submit" class="text-red-600 hover:bg-red-50 text-xs font-medium px-2 py-1 rounded-lg">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?= pagination_links($result) ?>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/layout/footer.php'; ?>
