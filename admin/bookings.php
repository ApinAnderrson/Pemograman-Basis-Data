<?php
require_once __DIR__ . '/../includes/init.php';

$user = require_login(['owner', 'staff']);

// Batalkan booking
if (is_post() && post('action') === 'delete') {
    $id = (int) post('id');
    $booking = fetch_one('SELECT * FROM bookings WHERE id = ? AND deleted_at IS NULL', [$id]);
    $txCount = (int) fetch_value('SELECT COUNT(*) FROM transactions WHERE booking_id = ? AND deleted_at IS NULL', [$id]);
    $ratingCount = (int) fetch_value('SELECT COUNT(*) FROM ratings WHERE booking_id = ?', [$id]);

    if (!$booking) {
        set_flash('Booking tidak ditemukan.', 'error');
    } elseif (in_array($booking['status'], ['completed', 'cancelled', 'no_show'])) {
        set_flash('Booking dengan status ' . status_label($booking['status']) . ' tidak dapat dibatalkan.', 'error');
    } elseif ($user['role'] === 'staff' && $booking['status'] !== 'pending') {
        set_flash('Staff hanya dapat membatalkan booking dengan status pending.', 'error');
    } elseif ($txCount > 0) {
        set_flash("Booking tidak dapat dibatalkan karena sudah memiliki {$txCount} transaksi.", 'error');
    } elseif ($ratingCount > 0) {
        set_flash("Booking tidak dapat dibatalkan karena sudah memiliki {$ratingCount} rating.", 'error');
    } else {
        db_update('bookings', ['status' => 'cancelled', 'updated_by' => $user['id'], 'updated_at' => now()], $id);
        log_audit('delete', 'bookings', $id, $booking, ['status' => 'cancelled']);
        set_flash('Booking berhasil dibatalkan.');
    }
    redirect('bookings.php');
}

$date = get_param('date') ?? '';
$status = get_param('status') ?? '';
$search = get_param('search') ?? '';

$sql = booking_query();
$params = [];
if ($date !== '') {
    $sql .= ' AND bookings.booking_date = ?';
    $params[] = $date;
}
if ($status !== '') {
    $sql .= ' AND bookings.status = ?';
    $params[] = $status;
}
if ($search !== '') {
    $sql .= " AND (bookings.booking_code LIKE ? ESCAPE '!' OR customers.name LIKE ? ESCAPE '!' OR services.name LIKE ? ESCAPE '!')";
    $params = array_merge($params, [like_value($search), like_value($search), like_value($search)]);
}
$result = paginate($sql, $params, 'bookings.booking_date DESC, bookings.start_time DESC', get_param('page') ?? 1, 20);

$statuses = ['pending', 'confirmed', 'in_progress', 'awaiting_payment', 'completed', 'cancelled', 'no_show'];

$title = 'Bookings';
require __DIR__ . '/layout/header.php';
?>

<div class="space-y-4">
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-4">
        <form method="get" class="flex flex-wrap gap-3 items-end">
            <div class="flex-1 min-w-[140px]">
                <label class="block text-xs font-medium text-gray-500 mb-1">Tanggal</label>
                <input type="date" name="date" value="<?= esc($date) ?>" class="<?= $inputClass ?>">
            </div>
            <div class="flex-1 min-w-[150px]">
                <label class="block text-xs font-medium text-gray-500 mb-1">Status</label>
                <select name="status" class="<?= $inputClass ?>">
                    <option value="">Semua Status</option>
                    <?php foreach ($statuses as $s): ?>
                        <option value="<?= $s ?>" <?= $status === $s ? 'selected' : '' ?>><?= status_label($s) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="flex-[2] min-w-[200px]">
                <label class="block text-xs font-medium text-gray-500 mb-1">Cari</label>
                <input type="text" name="search" value="<?= esc($search) ?>" placeholder="Cari kode, customer, layanan..." class="<?= $inputClass ?>">
            </div>
            <button type="submit" class="px-4 py-2.5 bg-gray-100 hover:bg-gray-200 rounded-xl text-sm">Filter</button>
            <a href="booking_form.php" class="bg-primary-600 hover:bg-primary-700 text-white font-medium py-2.5 px-4 rounded-xl text-sm whitespace-nowrap">+ Booking Baru</a>
        </form>
    </div>

    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-4">
        <?php if (!$result['data']): ?>
            <p class="text-center py-12 text-gray-400">Tidak ada booking ditemukan</p>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 border-b border-gray-200 text-left text-xs font-semibold text-gray-500 uppercase">
                        <tr>
                            <th class="px-4 py-3">Kode</th>
                            <th class="px-4 py-3">Customer</th>
                            <th class="px-4 py-3">Layanan</th>
                            <th class="px-4 py-3">Terapis</th>
                            <th class="px-4 py-3">Ruangan</th>
                            <th class="px-4 py-3">Tanggal</th>
                            <th class="px-4 py-3">Waktu</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3">Sumber</th>
                            <th class="px-4 py-3">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 text-gray-700">
                        <?php foreach ($result['data'] as $row): ?>
                            <tr class="hover:bg-gray-50">
                                <td class="px-4 py-3"><a href="booking_detail.php?id=<?= $row['id'] ?>" class="font-mono text-xs font-semibold text-primary-600"><?= esc($row['booking_code']) ?></a></td>
                                <td class="px-4 py-3"><?= esc($row['customer_name'] ?? '-') ?></td>
                                <td class="px-4 py-3"><?= esc($row['service_names'] ?: ($row['service_name'] ?? '-')) ?></td>
                                <td class="px-4 py-3"><?= $row['therapist_name'] ? esc($row['therapist_name']) : '<span class="text-amber-600 text-xs font-medium">Belum dipilih</span>' ?></td>
                                <td class="px-4 py-3"><?= esc($row['room_name'] ?? '-') ?></td>
                                <td class="px-4 py-3 whitespace-nowrap"><?= tanggal($row['booking_date']) ?></td>
                                <td class="px-4 py-3 whitespace-nowrap"><?= jam($row['start_time']) ?><?= $row['end_time'] ? ' - ' . jam($row['end_time']) : '' ?></td>
                                <td class="px-4 py-3"><?= badge($row['status']) ?></td>
                                <td class="px-4 py-3"><?= $row['source'] === 'online' ? '<span class="px-2 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-700">Website</span>' : esc(source_label($row['source'])) ?></td>
                                <td class="px-4 py-3">
                                    <div class="flex gap-1">
                                        <a href="booking_detail.php?id=<?= $row['id'] ?>" class="text-primary-600 hover:bg-primary-50 text-xs font-medium px-2 py-1 rounded-lg">Detail</a>
                                        <?php if ($row['status'] === 'pending'): ?>
                                            <a href="booking_form.php?id=<?= $row['id'] ?>" class="text-amber-600 hover:bg-amber-50 text-xs font-medium px-2 py-1 rounded-lg">Edit</a>
                                        <?php endif; ?>
                                        <?php if ($row['status'] === 'pending' || ($user['role'] === 'owner' && !in_array($row['status'], ['completed', 'cancelled', 'no_show']))): ?>
                                            <form method="post" onsubmit="return confirm('Batalkan booking <?= esc($row['booking_code']) ?>?')">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="id" value="<?= $row['id'] ?>">
                                                <button type="submit" class="text-red-600 hover:bg-red-50 text-xs font-medium px-2 py-1 rounded-lg">Batal</button>
                                            </form>
                                        <?php endif; ?>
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
</div>

<?php require __DIR__ . '/layout/footer.php'; ?>
