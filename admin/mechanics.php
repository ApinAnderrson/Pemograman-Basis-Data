<?php
require_once __DIR__ . '/../includes/init.php';

require_login(['owner']);

// Hapus mekanik
if (is_post() && post('action') === 'delete') {
    $id = (int) post('id');
    $mechanic = fetch_one('SELECT * FROM mechanics WHERE id = ? AND deleted_at IS NULL', [$id]);
    $orderCount = (int) fetch_value('SELECT COUNT(*) FROM orders WHERE mechanic_id = ? AND deleted_at IS NULL', [$id]);
    $transactionCount = (int) fetch_value('SELECT COUNT(*) FROM transactions WHERE mechanic_id = ? AND deleted_at IS NULL', [$id]);
    $ratingCount = (int) fetch_value('SELECT COUNT(*) FROM ratings WHERE mechanic_id = ?', [$id]);

    if (!$mechanic) {
        set_flash('Mekanik tidak ditemukan.', 'error');
    } elseif ($orderCount > 0) {
        set_flash("Mekanik tidak dapat dihapus karena masih memiliki {$orderCount} order.", 'error');
    } elseif ($transactionCount > 0) {
        set_flash("Mekanik tidak dapat dihapus karena masih memiliki {$transactionCount} transaksi.", 'error');
    } elseif ($ratingCount > 0) {
        set_flash("Mekanik tidak dapat dihapus karena masih memiliki {$ratingCount} rating.", 'error');
    } else {
        soft_delete('mechanics', $id);
        log_audit('delete', 'mechanics', $id, $mechanic, null);
        set_flash('Mekanik berhasil dihapus.');
    }
    redirect('mechanics.php');
}

$search = get_param('search') ?? '';
$sql = 'SELECT mechanics.*,
            (SELECT AVG(rating) FROM ratings WHERE ratings.mechanic_id = mechanics.id) AS avg_rating
        FROM mechanics WHERE deleted_at IS NULL';
$params = [];
if ($search !== '') {
    $sql .= " AND (name LIKE ? ESCAPE '!' OR specialty LIKE ? ESCAPE '!')";
    $params = [like_value($search), like_value($search)];
}
$result = paginate($sql, $params, 'name ASC', get_param('page') ?? 1, 15);

$title = 'Mekanik';
require __DIR__ . '/layout/header.php';
?>

<div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
    <div>
        <h1 class="text-xl md:text-2xl font-bold text-gray-800">Mekanik</h1>
        <p class="text-sm text-gray-500 mt-0.5">Kelola data mekanik</p>
    </div>
    <a href="mechanic_form.php" class="inline-flex items-center justify-center bg-primary-600 hover:bg-primary-700 text-white font-medium py-2.5 px-5 rounded-xl text-sm">+ Tambah Mekanik</a>
</div>

<div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-4 md:p-6">
    <form method="get" class="mb-4 flex gap-2">
        <input type="text" name="search" value="<?= esc($search) ?>" placeholder="Cari nama, spesialisasi..." class="<?= $inputClass ?> max-w-sm">
        <button type="submit" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 rounded-xl text-sm">Cari</button>
    </form>

    <?php if (!$result['data']): ?>
        <p class="text-center py-12 text-gray-400">Belum ada data mekanik</p>
    <?php else: ?>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 border-b border-gray-200 text-left text-xs font-semibold text-gray-500 uppercase">
                    <tr>
                        <th class="px-4 py-3">Nama</th>
                        <th class="px-4 py-3">Telepon</th>
                        <th class="px-4 py-3">Spesialisasi</th>
                        <th class="px-4 py-3">Komisi (%)</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Rating</th>
                        <th class="px-4 py-3">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-gray-700">
                    <?php foreach ($result['data'] as $row): ?>
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-3"><a href="mechanic_detail.php?id=<?= $row['id'] ?>" class="font-medium text-gray-800 hover:text-primary-600"><?= esc($row['name']) ?></a></td>
                            <td class="px-4 py-3"><?= esc($row['phone'] ?: '-') ?></td>
                            <td class="px-4 py-3"><?= esc($row['specialty'] ?: '-') ?></td>
                            <td class="px-4 py-3"><?= (float) $row['commission_rate'] ?>%</td>
                            <td class="px-4 py-3"><?= badge($row['status']) ?></td>
                            <td class="px-4 py-3"><?= $row['avg_rating'] ? stars($row['avg_rating']) . ' <span class="text-xs text-gray-500">' . round($row['avg_rating'], 1) . '</span>' : '-' ?></td>
                            <td class="px-4 py-3">
                                <div class="flex gap-1">
                                    <a href="mechanic_detail.php?id=<?= $row['id'] ?>" class="text-primary-600 hover:bg-primary-50 text-xs font-medium px-2 py-1 rounded-lg">Detail</a>
                                    <a href="mechanic_schedule.php?id=<?= $row['id'] ?>" class="text-blue-600 hover:bg-blue-50 text-xs font-medium px-2 py-1 rounded-lg">Jadwal</a>
                                    <a href="mechanic_form.php?id=<?= $row['id'] ?>" class="text-gray-600 hover:bg-gray-100 text-xs font-medium px-2 py-1 rounded-lg">Edit</a>
                                    <form method="post" onsubmit="return confirm('Hapus mekanik &quot;<?= esc($row['name']) ?>&quot;?')">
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
