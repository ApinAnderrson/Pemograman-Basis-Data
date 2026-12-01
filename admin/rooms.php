<?php
require_once __DIR__ . '/../includes/init.php';

require_login(['owner']);

// Hapus ruangan
if (is_post() && post('action') === 'delete') {
    $id = (int) post('id');
    $room = fetch_one('SELECT * FROM rooms WHERE id = ? AND deleted_at IS NULL', [$id]);
    $bookingCount = (int) fetch_value('SELECT COUNT(*) FROM bookings WHERE room_id = ? AND deleted_at IS NULL', [$id]);

    if (!$room) {
        set_flash('Ruangan tidak ditemukan.', 'error');
    } elseif ($bookingCount > 0) {
        set_flash("Ruangan tidak dapat dihapus karena masih digunakan oleh {$bookingCount} booking.", 'error');
    } else {
        soft_delete('rooms', $id);
        log_audit('delete', 'rooms', $id, $room, null);
        set_flash('Ruangan berhasil dihapus.');
    }
    redirect('rooms.php');
}

$search = get_param('search') ?? '';
$sql = 'SELECT * FROM rooms WHERE deleted_at IS NULL';
$params = [];
if ($search !== '') {
    $sql .= " AND name LIKE ? ESCAPE '!'";
    $params[] = like_value($search);
}
$result = paginate($sql, $params, 'name ASC', get_param('page') ?? 1, 15);

$title = 'Ruangan';
require __DIR__ . '/layout/header.php';
?>

<div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
    <div>
        <h1 class="text-xl md:text-2xl font-bold text-gray-800">Ruangan</h1>
        <p class="text-sm text-gray-500 mt-0.5">Kelola ruangan treatment spa</p>
    </div>
    <a href="room_form.php" class="inline-flex items-center justify-center bg-primary-600 hover:bg-primary-700 text-white font-medium py-2.5 px-5 rounded-xl text-sm">+ Tambah Ruangan</a>
</div>

<div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-4 md:p-6">
    <form method="get" class="mb-4 flex gap-2">
        <input type="text" name="search" value="<?= esc($search) ?>" placeholder="Cari ruangan..." class="<?= $inputClass ?> max-w-xs">
        <button type="submit" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 rounded-xl text-sm">Cari</button>
    </form>

    <?php if (!$result['data']): ?>
        <p class="text-center py-12 text-gray-400">Belum ada data ruangan</p>
    <?php else: ?>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 border-b border-gray-200 text-left text-xs font-semibold text-gray-500 uppercase">
                    <tr>
                        <th class="px-4 py-3">Nama Ruangan</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-gray-700">
                    <?php foreach ($result['data'] as $row): ?>
                        <tr>
                            <td class="px-4 py-3 font-medium text-gray-800"><?= esc($row['name']) ?></td>
                            <td class="px-4 py-3"><?= badge($row['status']) ?></td>
                            <td class="px-4 py-3">
                                <div class="flex gap-1">
                                    <a href="room_form.php?id=<?= $row['id'] ?>" class="text-gray-600 hover:bg-gray-100 text-xs font-medium px-2 py-1 rounded-lg">Edit</a>
                                    <form method="post" onsubmit="return confirm('Hapus ruangan &quot;<?= esc($row['name']) ?>&quot;?')">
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
