<?php
require_once __DIR__ . '/../includes/init.php';

require_login(['owner', 'staff']);

// Hapus customer
if (is_post() && post('action') === 'delete') {
    $id = (int) post('id');
    $customer = fetch_one('SELECT * FROM customers WHERE id = ? AND deleted_at IS NULL', [$id]);
    $bookingCount = (int) fetch_value('SELECT COUNT(*) FROM bookings WHERE customer_id = ? AND deleted_at IS NULL', [$id]);
    $transactionCount = (int) fetch_value('SELECT COUNT(*) FROM transactions WHERE customer_id = ? AND deleted_at IS NULL', [$id]);
    $ratingCount = (int) fetch_value('SELECT COUNT(*) FROM ratings WHERE customer_id = ?', [$id]);

    if (!$customer) {
        set_flash('Customer tidak ditemukan.', 'error');
    } elseif ($bookingCount > 0) {
        set_flash("Customer tidak dapat dihapus karena masih memiliki {$bookingCount} booking.", 'error');
    } elseif ($transactionCount > 0) {
        set_flash("Customer tidak dapat dihapus karena masih memiliki {$transactionCount} transaksi.", 'error');
    } elseif ($ratingCount > 0) {
        set_flash("Customer tidak dapat dihapus karena masih memiliki {$ratingCount} rating.", 'error');
    } else {
        soft_delete('customers', $id);
        log_audit('delete', 'customers', $id, $customer, null);
        set_flash('Customer berhasil dihapus.');
    }
    redirect('customers.php');
}

$search = get_param('search') ?? '';
$sql = 'SELECT * FROM customers WHERE deleted_at IS NULL';
$params = [];
if ($search !== '') {
    $sql .= " AND (name LIKE ? ESCAPE '!' OR phone LIKE ? ESCAPE '!' OR email LIKE ? ESCAPE '!')";
    $params = [like_value($search), like_value($search), like_value($search)];
}
$result = paginate($sql, $params, 'name ASC', get_param('page') ?? 1, 15);

$title = 'Customers';
require __DIR__ . '/layout/header.php';
?>

<div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
    <div>
        <h1 class="text-xl md:text-2xl font-bold text-gray-800">Customers</h1>
        <p class="text-sm text-gray-500 mt-0.5">Kelola data pelanggan</p>
    </div>
    <a href="customer_form.php" class="inline-flex items-center justify-center bg-primary-600 hover:bg-primary-700 text-white font-medium py-2.5 px-5 rounded-xl text-sm">+ Tambah Customer</a>
</div>

<div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-4 md:p-6">
    <form method="get" class="mb-4 flex gap-2">
        <input type="text" name="search" value="<?= esc($search) ?>" placeholder="Cari nama, telepon, email..." class="<?= $inputClass ?> max-w-sm">
        <button type="submit" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 rounded-xl text-sm">Cari</button>
    </form>

    <?php if (!$result['data']): ?>
        <p class="text-center py-12 text-gray-400">Belum ada data customer</p>
    <?php else: ?>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 border-b border-gray-200 text-left text-xs font-semibold text-gray-500 uppercase">
                    <tr>
                        <th class="px-4 py-3">Nama</th>
                        <th class="px-4 py-3">Telepon</th>
                        <th class="px-4 py-3">Email</th>
                        <th class="px-4 py-3">Kunjungan</th>
                        <th class="px-4 py-3">Member</th>
                        <th class="px-4 py-3">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-gray-700">
                    <?php foreach ($result['data'] as $row): ?>
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-3"><a href="customer_detail.php?id=<?= $row['id'] ?>" class="font-medium text-gray-800 hover:text-primary-600"><?= esc($row['name']) ?></a></td>
                            <td class="px-4 py-3"><?= esc($row['phone'] ?: '-') ?></td>
                            <td class="px-4 py-3"><?= esc($row['email'] ?: '-') ?></td>
                            <td class="px-4 py-3"><?= (int) $row['total_visits'] ?>x</td>
                            <td class="px-4 py-3">
                                <?php if ($row['is_member']): ?>
                                    <span class="px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-700">Member</span>
                                <?php else: ?>
                                    <span class="px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-500">Non-Member</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex gap-1">
                                    <a href="customer_detail.php?id=<?= $row['id'] ?>" class="text-primary-600 hover:bg-primary-50 text-xs font-medium px-2 py-1 rounded-lg">Detail</a>
                                    <a href="customer_form.php?id=<?= $row['id'] ?>" class="text-gray-600 hover:bg-gray-100 text-xs font-medium px-2 py-1 rounded-lg">Edit</a>
                                    <form method="post" onsubmit="return confirm('Hapus customer &quot;<?= esc($row['name']) ?>&quot;?')">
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
