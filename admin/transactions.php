<?php
require_once __DIR__ . '/../includes/init.php';

$user = require_login(['owner', 'staff']);

// Refund transaksi (hanya owner)
if (is_post() && post('action') === 'refund') {
    $id = (int) post('id');
    $transaction = fetch_one('SELECT * FROM transactions WHERE id = ? AND deleted_at IS NULL', [$id]);

    if ($user['role'] !== 'owner') {
        set_flash('Hanya owner yang dapat me-refund transaksi.', 'error');
    } elseif (!$transaction) {
        set_flash('Transaksi tidak ditemukan.', 'error');
    } elseif ($transaction['payment_status'] === 'refunded') {
        set_flash('Transaksi sudah di-refund.', 'error');
    } else {
        db_update('transactions', ['payment_status' => 'refunded', 'updated_at' => now()], $id);
        log_audit('delete', 'transactions', $id, $transaction, ['payment_status' => 'refunded']);
        set_flash('Transaksi berhasil di-refund.');
    }
    redirect('transactions.php');
}

$filters = [
    'start_date' => get_param('start_date') ?? '',
    'end_date' => get_param('end_date') ?? '',
    'payment_status' => get_param('payment_status') ?? '',
    'payment_method' => get_param('payment_method') ?? '',
    'search' => get_param('search') ?? '',
];

$sql = transaction_query();
$params = [];
if ($filters['start_date'] !== '') {
    $sql .= ' AND transactions.created_at >= ?';
    $params[] = $filters['start_date'] . ' 00:00:00';
}
if ($filters['end_date'] !== '') {
    $sql .= ' AND transactions.created_at <= ?';
    $params[] = $filters['end_date'] . ' 23:59:59';
}
if ($filters['payment_status'] !== '') {
    $sql .= ' AND transactions.payment_status = ?';
    $params[] = $filters['payment_status'];
}
if ($filters['payment_method'] !== '') {
    $sql .= ' AND transactions.payment_method = ?';
    $params[] = $filters['payment_method'];
}
if ($filters['search'] !== '') {
    $sql .= " AND (transactions.transaction_code LIKE ? ESCAPE '!' OR customers.name LIKE ? ESCAPE '!' OR services.name LIKE ? ESCAPE '!')";
    $params = array_merge($params, [like_value($filters['search']), like_value($filters['search']), like_value($filters['search'])]);
}
$result = paginate($sql, $params, 'transactions.created_at DESC', get_param('page') ?? 1, 20);

$title = 'Transaksi';
require __DIR__ . '/layout/header.php';
?>

<div class="space-y-4">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-xl md:text-2xl font-bold text-gray-800">Transaksi</h1>
            <p class="text-sm text-gray-500 mt-0.5">Riwayat pembayaran</p>
        </div>
        <a href="transaction_manual.php" class="inline-flex items-center justify-center bg-primary-600 hover:bg-primary-700 text-white font-medium py-2.5 px-5 rounded-xl text-sm">+ Pembayaran Manual</a>
    </div>

    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-4">
        <form method="get" class="flex flex-wrap gap-3 items-end">
            <div>
                <label class="block text-xs font-medium text-gray-500 mb-1">Tanggal Mulai</label>
                <input type="date" name="start_date" value="<?= esc($filters['start_date']) ?>" class="<?= $inputClass ?>">
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-500 mb-1">Tanggal Akhir</label>
                <input type="date" name="end_date" value="<?= esc($filters['end_date']) ?>" class="<?= $inputClass ?>">
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-500 mb-1">Status Bayar</label>
                <select name="payment_status" class="<?= $inputClass ?>">
                    <option value="">Semua Status</option>
                    <?php foreach (['unpaid', 'paid', 'refunded'] as $s): ?>
                        <option value="<?= $s ?>" <?= $filters['payment_status'] === $s ? 'selected' : '' ?>><?= status_label($s) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-500 mb-1">Metode Bayar</label>
                <select name="payment_method" class="<?= $inputClass ?>">
                    <option value="">Semua Metode</option>
                    <?php foreach (['cash', 'transfer', 'qris', 'card', 'other'] as $m): ?>
                        <option value="<?= $m ?>" <?= $filters['payment_method'] === $m ? 'selected' : '' ?>><?= payment_method_label($m) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="flex-1 min-w-[180px]">
                <label class="block text-xs font-medium text-gray-500 mb-1">Cari</label>
                <input type="text" name="search" value="<?= esc($filters['search']) ?>" placeholder="Cari kode, customer, layanan..." class="<?= $inputClass ?>">
            </div>
            <button type="submit" class="px-4 py-2.5 bg-gray-100 hover:bg-gray-200 rounded-xl text-sm">Filter</button>
        </form>
    </div>

    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-4">
        <?php if (!$result['data']): ?>
            <p class="text-center py-12 text-gray-400">Tidak ada transaksi ditemukan</p>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 border-b border-gray-200 text-left text-xs font-semibold text-gray-500 uppercase">
                        <tr>
                            <th class="px-4 py-3">Kode</th>
                            <th class="px-4 py-3">Customer</th>
                            <th class="px-4 py-3">Layanan</th>
                            <th class="px-4 py-3">Terapis</th>
                            <th class="px-4 py-3">Jumlah</th>
                            <th class="px-4 py-3">Metode</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3">Tanggal</th>
                            <th class="px-4 py-3">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 text-gray-700">
                        <?php foreach ($result['data'] as $row): ?>
                            <tr class="hover:bg-gray-50">
                                <td class="px-4 py-3"><a href="transaction_detail.php?id=<?= $row['id'] ?>" class="font-mono text-xs font-semibold text-primary-600"><?= esc($row['transaction_code']) ?></a></td>
                                <td class="px-4 py-3"><?= esc($row['customer_name'] ?? '-') ?></td>
                                <td class="px-4 py-3"><?= esc($row['service_name'] ?? '-') ?></td>
                                <td class="px-4 py-3"><?= esc($row['therapist_name'] ?? '-') ?></td>
                                <td class="px-4 py-3 font-semibold whitespace-nowrap"><?= rupiah($row['total_amount']) ?></td>
                                <td class="px-4 py-3"><?= esc(payment_method_label($row['payment_method'])) ?></td>
                                <td class="px-4 py-3"><?= badge($row['payment_status']) ?></td>
                                <td class="px-4 py-3 whitespace-nowrap"><?= tanggal($row['created_at'], true) ?></td>
                                <td class="px-4 py-3">
                                    <div class="flex gap-1">
                                        <a href="transaction_detail.php?id=<?= $row['id'] ?>" class="text-primary-600 hover:bg-primary-50 text-xs font-medium px-2 py-1 rounded-lg">Detail</a>
                                        <?php if ($user['role'] === 'owner' && $row['payment_status'] !== 'refunded'): ?>
                                            <form method="post" onsubmit="return confirm('Refund transaksi <?= esc($row['transaction_code']) ?>?')">
                                                <?= csrf_field() ?>
                                                <input type="hidden" name="action" value="refund">
                                                <input type="hidden" name="id" value="<?= $row['id'] ?>">
                                                <button type="submit" class="text-red-600 hover:bg-red-50 text-xs font-medium px-2 py-1 rounded-lg">Refund</button>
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
