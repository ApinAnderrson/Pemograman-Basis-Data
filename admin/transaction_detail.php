<?php
require_once __DIR__ . '/../includes/init.php';

require_login(['owner', 'staff']);

$id = (int) (get_param('id') ?? 0);
$tx = find_transaction($id);
if (!$tx) {
    set_flash('Transaksi tidak ditemukan.', 'error');
    redirect('transactions.php');
}

$booking = $tx['booking_id'] ? fetch_one('SELECT id, booking_code FROM bookings WHERE id = ?', [$tx['booking_id']]) : null;

$title = 'Detail Transaksi';
require __DIR__ . '/layout/header.php';
?>

<div class="space-y-4 max-w-4xl">
    <div class="flex items-center justify-between">
        <div>
            <a href="transactions.php" class="text-sm text-gray-500 hover:text-gray-700">&larr; Transaksi</a>
            <h1 class="text-xl font-bold text-gray-800 mt-1">Detail Transaksi</h1>
            <p class="text-sm text-primary-600 font-mono font-semibold"><?= esc($tx['transaction_code']) ?></p>
        </div>
        <?= badge($tx['payment_status']) ?>
    </div>

    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6 text-sm">
            <div>
                <p class="text-xs font-medium text-gray-400 uppercase mb-1">Customer</p>
                <p class="font-semibold text-gray-800"><?= esc($tx['customer_name'] ?? '-') ?></p>
            </div>
            <div>
                <p class="text-xs font-medium text-gray-400 uppercase mb-1">Layanan</p>
                <p class="font-semibold text-gray-800"><?= esc($tx['service_name'] ?? '-') ?></p>
            </div>
            <div>
                <p class="text-xs font-medium text-gray-400 uppercase mb-1">Terapis</p>
                <p class="font-semibold text-gray-800"><?= esc($tx['therapist_name'] ?? '-') ?></p>
            </div>
            <div>
                <p class="text-xs font-medium text-gray-400 uppercase mb-1">Staff</p>
                <p class="font-semibold text-gray-800"><?= esc($tx['staff_name'] ?? '-') ?></p>
            </div>
            <div>
                <p class="text-xs font-medium text-gray-400 uppercase mb-1">Metode Pembayaran</p>
                <p class="font-semibold text-gray-800"><?= esc(payment_method_label($tx['payment_method'])) ?></p>
            </div>
            <div>
                <p class="text-xs font-medium text-gray-400 uppercase mb-1">Tanggal Transaksi</p>
                <p class="text-gray-800"><?= tanggal($tx['created_at'], true) ?></p>
            </div>
            <?php if ($tx['paid_at']): ?>
                <div>
                    <p class="text-xs font-medium text-gray-400 uppercase mb-1">Waktu Bayar</p>
                    <p class="text-gray-800"><?= tanggal($tx['paid_at'], true) ?></p>
                </div>
            <?php endif; ?>
            <?php if ($booking): ?>
                <div>
                    <p class="text-xs font-medium text-gray-400 uppercase mb-1">Booking</p>
                    <a href="booking_detail.php?id=<?= $booking['id'] ?>" class="font-mono text-primary-600 hover:underline"><?= esc($booking['booking_code']) ?></a>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
        <h3 class="text-sm font-semibold text-gray-700 mb-4">Rincian Pembayaran</h3>
        <div class="space-y-2 text-sm max-w-md">
            <div class="flex justify-between"><span class="text-gray-500">Subtotal</span><span class="text-gray-800"><?= rupiah($tx['subtotal']) ?></span></div>
            <div class="flex justify-between"><span class="text-gray-500">Diskon</span><span class="text-red-600">- <?= rupiah($tx['discount']) ?></span></div>
            <?php if ($tx['tax_amount'] > 0): ?>
                <div class="flex justify-between"><span class="text-gray-500">Pajak</span><span class="text-gray-800"><?= rupiah($tx['tax_amount']) ?></span></div>
            <?php endif; ?>
            <div class="flex justify-between border-t border-gray-100 pt-2 font-semibold"><span class="text-gray-700">Total</span><span class="text-lg text-primary-600"><?= rupiah($tx['total_amount']) ?></span></div>
            <div class="flex justify-between pt-2"><span class="text-gray-500">Komisi Terapis (<?= (float) ($tx['commission_rate'] ?? 0) ?>%)</span><span class="text-gray-800"><?= rupiah($tx['commission_amount']) ?></span></div>
            <div class="flex justify-between"><span class="text-gray-500">Pendapatan Bersih</span><span class="text-gray-800 font-semibold"><?= rupiah($tx['net_revenue']) ?></span></div>
        </div>
    </div>
</div>

<?php require __DIR__ . '/layout/footer.php'; ?>
