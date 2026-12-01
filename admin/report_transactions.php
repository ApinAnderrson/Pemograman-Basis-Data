<?php
require_once __DIR__ . '/../includes/init.php';

require_login(['owner']);

$startDate = get_param('start_date') ?: date('Y-m-01');
$endDate = get_param('end_date') ?: date('Y-m-d');
$status = get_param('status') ?? '';
$method = get_param('payment_method') ?? '';

$where = 'transactions.deleted_at IS NULL AND DATE(transactions.paid_at) >= ? AND DATE(transactions.paid_at) <= ?';
$params = [$startDate, $endDate];
if ($status !== '') {
    $where .= ' AND transactions.payment_status = ?';
    $params[] = $status;
}
if ($method !== '') {
    $where .= ' AND transactions.payment_method = ?';
    $params[] = $method;
}

$summary = fetch_one(
    "SELECT COALESCE(SUM(total_amount), 0) AS total, COALESCE(AVG(total_amount), 0) AS average,
            COALESCE(MIN(total_amount), 0) AS min_amount, COALESCE(MAX(total_amount), 0) AS max_amount,
            COALESCE(SUM(tax_amount), 0) AS total_tax, COUNT(*) AS count
     FROM transactions WHERE $where",
    $params
);

$result = paginate(
    "SELECT transactions.*, customers.name AS customer_name, services.name AS service_name, therapists.name AS therapist_name
     FROM transactions
     LEFT JOIN customers ON customers.id = transactions.customer_id
     LEFT JOIN services ON services.id = transactions.service_id
     LEFT JOIN therapists ON therapists.id = transactions.therapist_id
     WHERE $where",
    $params,
    'paid_at DESC',
    get_param('page') ?? 1,
    20
);

$exportQuery = http_build_query(['start_date' => $startDate, 'end_date' => $endDate, 'report' => 'transactions']);

$title = 'Laporan Transaksi';
require __DIR__ . '/layout/header.php';
?>

<div class="space-y-4">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-xl md:text-2xl font-bold text-gray-800">Laporan Transaksi</h1>
            <p class="text-sm text-gray-500">Laporan detail transaksi</p>
        </div>
        <div class="flex gap-2">
            <a href="export.php?format=pdf&<?= $exportQuery ?>" class="bg-red-600 hover:bg-red-700 text-white font-medium py-2 px-4 rounded-xl text-sm">Export PDF</a>
            <a href="export.php?format=excel&<?= $exportQuery ?>" class="bg-green-600 hover:bg-green-700 text-white font-medium py-2 px-4 rounded-xl text-sm">Export Excel</a>
        </div>
    </div>

    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-4">
        <form method="get" class="flex flex-wrap gap-3 items-end">
            <div>
                <label class="block text-xs font-medium text-gray-500 mb-1">Tanggal Mulai</label>
                <input type="date" name="start_date" value="<?= esc($startDate) ?>" class="<?= $inputClass ?>">
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-500 mb-1">Tanggal Akhir</label>
                <input type="date" name="end_date" value="<?= esc($endDate) ?>" class="<?= $inputClass ?>">
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-500 mb-1">Status</label>
                <select name="status" class="<?= $inputClass ?>">
                    <option value="">Semua Status</option>
                    <?php foreach (['paid', 'unpaid', 'refunded'] as $s): ?>
                        <option value="<?= $s ?>" <?= $status === $s ? 'selected' : '' ?>><?= status_label($s) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-500 mb-1">Metode Pembayaran</label>
                <select name="payment_method" class="<?= $inputClass ?>">
                    <option value="">Semua Metode</option>
                    <?php foreach (['cash', 'transfer', 'qris', 'card', 'other'] as $m): ?>
                        <option value="<?= $m ?>" <?= $method === $m ? 'selected' : '' ?>><?= payment_method_label($m) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit" class="px-4 py-2.5 bg-primary-600 hover:bg-primary-700 text-white rounded-xl text-sm">Tampilkan</button>
        </form>
    </div>

    <div class="grid grid-cols-2 lg:grid-cols-6 gap-4">
        <?php foreach ([['Total', rupiah($summary['total'])], ['Rata-rata', rupiah($summary['average'])], ['Minimum', rupiah($summary['min_amount'])], ['Maksimum', rupiah($summary['max_amount'])], ['Total Pajak', rupiah($summary['total_tax'])], ['Total Transaksi', $summary['count']]] as $card): ?>
            <div class="bg-white rounded-2xl shadow-sm p-4">
                <p class="text-xs text-gray-500"><?= $card[0] ?></p>
                <p class="text-base font-bold text-gray-800 mt-1"><?= $card[1] ?></p>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5">
        <?php if (!$result['data']): ?>
            <p class="text-center py-12 text-gray-400">Tidak ada transaksi pada periode ini</p>
        <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 text-left text-xs font-semibold text-gray-500 uppercase">
                        <tr><th class="px-4 py-3">Kode</th><th class="px-4 py-3">Tanggal</th><th class="px-4 py-3">Customer</th><th class="px-4 py-3">Layanan</th><th class="px-4 py-3">Total</th><th class="px-4 py-3">Pajak</th><th class="px-4 py-3">Metode</th><th class="px-4 py-3">Status</th></tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 text-gray-700">
                        <?php foreach ($result['data'] as $row): ?>
                            <tr>
                                <td class="px-4 py-2.5"><a href="transaction_detail.php?id=<?= $row['id'] ?>" class="font-mono text-xs font-semibold text-primary-600"><?= esc($row['transaction_code']) ?></a></td>
                                <td class="px-4 py-2.5 whitespace-nowrap"><?= tanggal($row['paid_at'], true) ?></td>
                                <td class="px-4 py-2.5"><?= esc($row['customer_name'] ?? '-') ?></td>
                                <td class="px-4 py-2.5"><?= esc($row['service_name'] ?? '-') ?></td>
                                <td class="px-4 py-2.5 font-medium"><?= rupiah($row['total_amount']) ?></td>
                                <td class="px-4 py-2.5"><?= rupiah($row['tax_amount']) ?></td>
                                <td class="px-4 py-2.5"><?= esc(payment_method_label($row['payment_method'])) ?></td>
                                <td class="px-4 py-2.5"><?= badge($row['payment_status']) ?></td>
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
