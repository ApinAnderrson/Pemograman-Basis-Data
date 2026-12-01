<?php
require_once __DIR__ . '/../includes/init.php';

$user = require_login(['mechanic']);

$date = get_param('date') ?? '';
$status = get_param('status') ?? '';

$sql = order_query() . ' AND orders.mechanic_id = ?';
$params = [(int) $user['mechanic_id']];
if ($date !== '') {
    $sql .= ' AND orders.order_date = ?';
    $params[] = $date;
}
if ($status !== '') {
    $sql .= ' AND orders.status = ?';
    $params[] = $status;
}
$result = paginate($sql, $params, 'orders.order_date DESC, orders.start_time DESC', get_param('page') ?? 1, 20);

$title = 'Order Saya';
require __DIR__ . '/layout/header.php';
?>

<div class="space-y-4">
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-4">
        <form method="get" class="flex flex-wrap gap-3 items-end">
            <div>
                <label class="block text-xs font-medium text-gray-500 mb-1">Tanggal</label>
                <input type="date" name="date" value="<?= esc($date) ?>" class="<?= $inputClass ?>">
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-500 mb-1">Status</label>
                <select name="status" class="<?= $inputClass ?>">
                    <option value="">Semua Status</option>
                    <?php foreach (['pending', 'confirmed', 'in_progress', 'awaiting_payment', 'completed', 'cancelled', 'no_show'] as $s): ?>
                        <option value="<?= $s ?>" <?= $status === $s ? 'selected' : '' ?>><?= status_label($s) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit" class="px-4 py-2.5 bg-gray-100 hover:bg-gray-200 rounded-xl text-sm">Filter</button>
        </form>
    </div>

    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-4">
        <?php if (!$result['data']): ?>
            <p class="text-center py-12 text-gray-400">Belum ada order</p>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 border-b border-gray-200 text-left text-xs font-semibold text-gray-500 uppercase">
                        <tr><th class="px-4 py-3">Kode</th><th class="px-4 py-3">Customer</th><th class="px-4 py-3">Unit</th><th class="px-4 py-3">Layanan</th><th class="px-4 py-3">Tanggal</th><th class="px-4 py-3">Waktu</th><th class="px-4 py-3">Status</th><th class="px-4 py-3">Aksi</th></tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 text-gray-700">
                        <?php foreach ($result['data'] as $row): ?>
                            <tr>
                                <td class="px-4 py-3 font-mono text-xs font-semibold text-primary-600"><?= esc($row['order_code']) ?></td>
                                <td class="px-4 py-3"><?= esc($row['customer_name'] ?? '-') ?></td>
                                <td class="px-4 py-3"><?= esc($row['unit_name'] ?: '-') ?></td>
                                <td class="px-4 py-3"><?= esc($row['service_names'] ?: $row['service_name']) ?></td>
                                <td class="px-4 py-3 whitespace-nowrap"><?= tanggal($row['order_date']) ?></td>
                                <td class="px-4 py-3 whitespace-nowrap"><?= jam($row['start_time']) ?> - <?= jam($row['end_time']) ?></td>
                                <td class="px-4 py-3"><?= badge($row['status']) ?></td>
                                <td class="px-4 py-3">
                                    <div class="flex gap-1">
                                        <a href="order_detail.php?id=<?= $row['id'] ?>" class="text-primary-600 hover:bg-primary-50 text-xs font-medium px-2 py-1 rounded-lg">Detail</a>
                                        <?php if (in_array($row['status'], ['confirmed', 'in_progress'])): ?>
                                            <form method="post" action="order_detail.php?id=<?= $row['id'] ?>" onsubmit="return confirm('Lanjutkan?')">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="action" value="<?= $row['status'] === 'confirmed' ? 'start' : 'finish' ?>">
                                                <button type="submit" class="text-blue-600 hover:bg-blue-50 text-xs font-medium px-2 py-1 rounded-lg"><?= $row['status'] === 'confirmed' ? 'Mulai Kerjakan' : 'Selesai Dikerjakan' ?></button>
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
