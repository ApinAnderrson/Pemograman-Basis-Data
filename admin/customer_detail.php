<?php
require_once __DIR__ . '/../includes/init.php';

require_login(['owner', 'staff']);

$id = (int) (get_param('id') ?? 0);
$customer = fetch_one('SELECT * FROM customers WHERE id = ? AND deleted_at IS NULL', [$id]);
if (!$customer) {
    set_flash('Customer tidak ditemukan.', 'error');
    redirect('customers.php');
}

$tab = get_param('tab') === 'transactions' ? 'transactions' : 'orders';

$stats = fetch_one(
    "SELECT COUNT(*) AS total, SUM(status = 'completed') AS completed, SUM(status = 'cancelled') AS cancelled
     FROM orders WHERE customer_id = ? AND deleted_at IS NULL",
    [$id]
);
$totalSpending = fetch_value(
    "SELECT COALESCE(SUM(total_amount), 0) FROM transactions WHERE customer_id = ? AND payment_status = 'paid' AND deleted_at IS NULL",
    [$id]
);

if ($tab === 'orders') {
    $rows = fetch_all(
        order_query() . ' AND orders.customer_id = ? ORDER BY orders.order_date DESC, orders.start_time DESC LIMIT 50',
        [$id]
    );
} else {
    $rows = fetch_all(
        transaction_query() . ' AND transactions.customer_id = ? ORDER BY transactions.created_at DESC LIMIT 50',
        [$id]
    );
}

$title = 'Detail Customer';
require __DIR__ . '/layout/header.php';
?>

<div class="mb-6">
    <a href="customers.php" class="text-sm text-gray-500 hover:text-gray-700">&larr; Customers</a>
    <div class="flex items-center justify-between mt-2">
        <h1 class="text-2xl font-bold text-gray-800"><?= esc($customer['name']) ?></h1>
        <a href="customer_form.php?id=<?= $id ?>" class="bg-primary-600 hover:bg-primary-700 text-white font-medium py-2 px-4 rounded-xl text-sm">Edit</a>
    </div>
</div>

<div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 mb-6">
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 text-sm">
        <div>
            <p class="text-xs font-medium text-gray-400 uppercase mb-1">Telepon</p>
            <p class="text-gray-800"><?= esc($customer['phone'] ?: '-') ?></p>
        </div>
        <div>
            <p class="text-xs font-medium text-gray-400 uppercase mb-1">Email</p>
            <p class="text-gray-800"><?= esc($customer['email'] ?: '-') ?></p>
        </div>
        <div>
            <p class="text-xs font-medium text-gray-400 uppercase mb-1">Total Servis</p>
            <p class="text-gray-800 font-semibold"><?= (int) $customer['total_visits'] ?>x</p>
        </div>
        <div>
            <p class="text-xs font-medium text-gray-400 uppercase mb-1">Status Member</p>
            <?php if ($customer['is_member']): ?>
                <span class="px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-700">Member</span>
            <?php else: ?>
                <span class="px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-500">Non-Member</span>
            <?php endif; ?>
        </div>
        <div>
            <p class="text-xs font-medium text-gray-400 uppercase mb-1">Terdaftar</p>
            <p class="text-gray-800"><?= tanggal($customer['created_at']) ?></p>
        </div>
        <div>
            <p class="text-xs font-medium text-gray-400 uppercase mb-1">Order Selesai / Batal</p>
            <p class="text-gray-800"><?= (int) $stats['completed'] ?> / <?= (int) $stats['cancelled'] ?> dari <?= (int) $stats['total'] ?></p>
        </div>
        <div>
            <p class="text-xs font-medium text-gray-400 uppercase mb-1">Total Belanja</p>
            <p class="text-gray-800 font-semibold"><?= rupiah($totalSpending) ?></p>
        </div>
        <?php if ($customer['notes']): ?>
            <div class="sm:col-span-2 lg:col-span-4">
                <p class="text-xs font-medium text-gray-400 uppercase mb-1">Catatan</p>
                <p class="text-gray-600"><?= nl2br(esc($customer['notes'])) ?></p>
            </div>
        <?php endif; ?>
    </div>
</div>

<div class="bg-white rounded-2xl shadow-sm border border-gray-100">
    <nav class="flex border-b border-gray-100">
        <?php foreach (['orders' => 'Orders', 'transactions' => 'Transaksi'] as $key => $label): ?>
            <a href="customer_detail.php?id=<?= $id ?>&tab=<?= $key ?>"
                class="px-6 py-3 text-sm font-medium border-b-2 <?= $tab === $key ? 'border-primary-600 text-primary-600' : 'border-transparent text-gray-500 hover:text-gray-700' ?>"><?= $label ?></a>
        <?php endforeach; ?>
    </nav>
    <div class="p-6 overflow-x-auto">
        <?php if (!$rows): ?>
            <p class="text-center py-8 text-gray-400"><?= $tab === 'orders' ? 'Belum ada riwayat order' : 'Belum ada riwayat transaksi' ?></p>
        <?php elseif ($tab === 'orders'): ?>
            <table class="w-full text-sm">
                <thead class="bg-gray-50 text-left text-xs font-semibold text-gray-500 uppercase">
                    <tr><th class="px-4 py-3">Kode</th><th class="px-4 py-3">Tanggal</th><th class="px-4 py-3">Unit</th><th class="px-4 py-3">Layanan</th><th class="px-4 py-3">Mekanik</th><th class="px-4 py-3">Status</th></tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-gray-700">
                    <?php foreach ($rows as $row): ?>
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-3"><a href="order_detail.php?id=<?= $row['id'] ?>" class="font-mono text-xs font-semibold text-primary-600"><?= esc($row['order_code']) ?></a></td>
                            <td class="px-4 py-3"><?= tanggal($row['order_date']) ?> <?= jam($row['start_time']) ?></td>
                            <td class="px-4 py-3"><?= esc($row['unit_name'] ?: '-') ?></td>
                            <td class="px-4 py-3"><?= esc($row['service_names'] ?: $row['service_name']) ?></td>
                            <td class="px-4 py-3"><?= esc($row['mechanic_name'] ?? '-') ?></td>
                            <td class="px-4 py-3"><?= badge($row['status']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <table class="w-full text-sm">
                <thead class="bg-gray-50 text-left text-xs font-semibold text-gray-500 uppercase">
                    <tr><th class="px-4 py-3">Invoice</th><th class="px-4 py-3">Tanggal</th><th class="px-4 py-3">Total</th><th class="px-4 py-3">Status</th></tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-gray-700">
                    <?php foreach ($rows as $row): ?>
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-3"><a href="transaction_detail.php?id=<?= $row['id'] ?>" class="font-mono text-xs font-semibold text-primary-600"><?= esc($row['transaction_code']) ?></a></td>
                            <td class="px-4 py-3"><?= tanggal($row['created_at'], true) ?></td>
                            <td class="px-4 py-3 font-medium"><?= rupiah($row['total_amount']) ?></td>
                            <td class="px-4 py-3"><?= badge($row['payment_status']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>

<?php require __DIR__ . '/layout/footer.php'; ?>
