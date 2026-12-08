<?php
require_once __DIR__ . '/../includes/init.php';

$user = require_login(['owner', 'staff', 'mechanic']);
$isMechanic = $user['role'] === 'mechanic';

$id = (int) (get_param('id') ?? 0);
$order = find_order($id);

// Mekanik hanya boleh melihat order miliknya sendiri
if (!$order || ($isMechanic && $order['mechanic_id'] != $user['mechanic_id'])) {
    set_flash('Order tidak ditemukan.', 'error');
    redirect($isMechanic ? 'my_orders.php' : 'orders.php');
}

// ---------------------------------------------------------------------------
// Proses tombol aksi
// ---------------------------------------------------------------------------
if (is_post()) {
    $action = post('action');
    $old = $order;
    $update = ['updated_by' => $user['id'], 'updated_at' => now()];

    if ($isMechanic && $action === 'start' && in_array($order['status'], ['confirmed', 'pending'])) {
        $update['status'] = 'in_progress';
        if (empty($order['checked_in_at'])) {
            $update['checked_in_at'] = now();
        }
        db_update('orders', $update, $id);
        log_audit('update_work_status', 'orders', $id, $old, ['status' => 'in_progress']);
        set_flash('Pengerjaan dimulai.');
    } elseif ($isMechanic && $action === 'finish' && $order['status'] === 'in_progress') {
        $update['status'] = 'awaiting_payment';
        $update['end_time'] = date('H:i:s');
        db_update('orders', $update, $id);
        log_audit('update_work_status', 'orders', $id, $old, ['status' => 'awaiting_payment']);
        set_flash('Pengerjaan selesai. Kendaraan siap diambil setelah pembayaran.');
    } elseif (!$isMechanic && in_array($action, ['checkin', 'status']) && post('status') !== 'cancelled' && empty($order['mechanic_id'])) {
        set_flash('Pilih mekanik dulu lewat tombol Edit sebelum konfirmasi atau terima kendaraan.', 'error');
    } elseif (!$isMechanic && $action === 'checkin' && in_array($order['status'], ['pending', 'confirmed']) && empty($order['checked_in_at'])) {
        $update['status'] = 'confirmed';
        $update['checked_in_at'] = now();
        db_update('orders', $update, $id);

        $mechanicUser = $order['mechanic_id'] ? mechanic_user($order['mechanic_id']) : null;
        if ($mechanicUser) {
            create_notification($mechanicUser['id'], 'Kendaraan Diterima', "Kendaraan " . vehicle_text($order) . " untuk order {$order['order_code']} sudah masuk bengkel. Silakan mulai dikerjakan.", 'order', $id);
        }
        log_audit('check_in', 'orders', $id, $old, ['status' => 'confirmed', 'checked_in_at' => $update['checked_in_at']]);
        set_flash('Kendaraan diterima di bengkel.');
    } elseif (!$isMechanic && $action === 'checkout' && $order['status'] === 'in_progress') {
        $update['status'] = 'awaiting_payment';
        $update['checked_out_at'] = now();
        db_update('orders', $update, $id);
        log_audit('check_out', 'orders', $id, $old, ['status' => 'awaiting_payment', 'checked_out_at' => $update['checked_out_at']]);
        set_flash('Servis selesai. Menunggu pembayaran.');
    } elseif (!$isMechanic && $action === 'status') {
        // Perubahan status yang diperbolehkan dari halaman ini
        $allowed = ['pending' => ['confirmed', 'cancelled'], 'confirmed' => ['cancelled']];
        $newStatus = post('status');
        if (!in_array($newStatus, $allowed[$order['status']] ?? [])) {
            set_flash("Perubahan status dari '" . status_label($order['status']) . "' ke '" . status_label($newStatus) . "' tidak diperbolehkan.", 'error');
        } elseif ($newStatus === 'cancelled' && $user['role'] === 'staff' && $order['status'] !== 'pending') {
            set_flash('Staff hanya dapat membatalkan order dengan status pending.', 'error');
        } else {
            $update['status'] = $newStatus;
            db_update('orders', $update, $id);
            log_audit('update_status', 'orders', $id, $old, ['status' => $newStatus]);
            set_flash('Status berhasil diubah.');
        }
    } elseif (!$isMechanic && $action === 'workbench') {
        $workbenchId = (int) post('workbench_id');
        if ($workbenchId && fetch_one("SELECT id FROM workbenches WHERE id = ? AND status = 'active' AND deleted_at IS NULL", [$workbenchId])) {
            $update['workbench_id'] = $workbenchId;
            db_update('orders', $update, $id);
            log_audit('update', 'orders', $id, $old, ['workbench_id' => $workbenchId]);
            set_flash('Stall servis berhasil diperbarui.');
        } else {
            set_flash('Stall servis tidak valid.', 'error');
        }
    } else {
        set_flash('Aksi tidak dapat dilakukan untuk status order saat ini.', 'error');
    }

    redirect('order_detail.php?id=' . $id);
}

// ---------------------------------------------------------------------------
// Data untuk tampilan
// ---------------------------------------------------------------------------

// Riwayat status dari audit log
$history = fetch_all(
    "SELECT * FROM audit_logs
     WHERE table_name = 'orders' AND record_id = ?
       AND action IN ('create', 'update_status', 'check_in', 'check_out', 'update_work_status')
     ORDER BY created_at ASC",
    [$id]
);
$timelineStatuses = ['pending', 'confirmed', 'in_progress', 'awaiting_payment', 'completed'];
$historyMap = [];
foreach ($history as $entry) {
    $newValues = json_decode($entry['new_values'] ?? '', true) ?: [];
    if ($entry['action'] === 'create') {
        $status = 'pending';
    } elseif ($entry['action'] === 'check_in') {
        $status = 'confirmed';
    } elseif ($entry['action'] === 'check_out') {
        $status = 'awaiting_payment';
    } else {
        $status = $newValues['status'] ?? null;
    }
    if ($status && !isset($historyMap[$status])) {
        $historyMap[$status] = $entry;
    }
}
$currentIndex = array_search($order['status'], $timelineStatuses);
$isCancelled = in_array($order['status'], ['cancelled', 'no_show']);

$workbenches = fetch_all("SELECT id, name FROM workbenches WHERE status = 'active' AND deleted_at IS NULL ORDER BY name");
$transaction = fetch_one('SELECT * FROM transactions WHERE order_id = ? AND deleted_at IS NULL ORDER BY id DESC LIMIT 1', [$id]);

$duration = $order['total_duration'] ?: $order['service_duration'];
$price = $order['service_ids'] ? $order['total_price'] : $order['service_price'];
$services = $order['service_names'] ?: $order['service_name'];

// Pesan WhatsApp untuk customer
$waLink = '';
if ($order['customer_phone'] && !in_array($order['status'], ['confirmed', 'in_progress', 'awaiting_payment'])) {
    $phone = preg_replace('/[^0-9]/', '', $order['customer_phone']);
    if (substr($phone, 0, 1) === '0') {
        $phone = '62' . substr($phone, 1);
    }

    $info = "Nama: {$order['customer_name']}\n"
        . "Kendaraan: " . vehicle_text($order) . "\n"
        . "Layanan: {$services}\n"
        . "Mekanik: " . ($order['mechanic_name'] ?? '-') . "\n"
        . 'Hari/Tgl: ' . hari_tanggal($order['order_date']) . "\n"
        . 'Jam: ' . jam($order['start_time']) . " WIB ({$duration} menit)\n"
        . 'Stall: ' . ($order['workbench_name'] ?? '-') . "\n"
        . 'Total: ' . rupiah($price);

    if ($order['status'] === 'completed') {
        $message = APP_NAME . "\nSTRUK SERVIS\n━━━━━━━━━━━━━━━━\nNo. Order: {$order['order_code']}\n" . $info;
        if ($transaction) {
            $message .= "\n━━━━━━━━━━━━━━━━\nDETAIL PEMBAYARAN\n━━━━━━━━━━━━━━━━\n"
                . "No. Transaksi: {$transaction['transaction_code']}\n"
                . 'Subtotal: ' . rupiah($transaction['subtotal']) . "\n"
                . 'Diskon: ' . ($transaction['discount'] > 0 ? rupiah($transaction['discount']) : '-') . "\n"
                . ($transaction['tax_amount'] > 0 ? 'Pajak: ' . rupiah($transaction['tax_amount']) . "\n" : '')
                . 'TOTAL BAYAR: ' . rupiah($transaction['total_amount']) . "\n"
                . 'Metode: ' . payment_method_label($transaction['payment_method']);
        }
        $message .= "\n━━━━━━━━━━━━━━━━\nBagaimana pengalaman Anda?\nReview: " . app_url('rating.php?code=' . urlencode($order['order_code']))
            . "\n\nTerima kasih sudah servis di " . APP_NAME . "!";
    } else {
        $message = "Konfirmasi Order Servis — " . APP_NAME . "\n" . $info
            . "\n\nMohon hadir 5-10 menit sebelum jadwal. Hubungi kami jika ada perubahan.";
    }
    $waLink = 'https://wa.me/' . $phone . '?text=' . rawurlencode($message);
}

$buttonClass = 'inline-flex items-center gap-2 text-white font-medium py-2.5 px-5 rounded-xl text-sm';

$title = 'Detail Order ' . $order['order_code'];
require __DIR__ . '/layout/header.php';
?>

<div class="space-y-4">
    <div class="flex items-center justify-between">
        <div>
            <a href="<?= $isMechanic ? 'my_orders.php' : 'orders.php' ?>" class="text-sm text-gray-500 hover:text-gray-700">&larr; Kembali</a>
            <h1 class="text-xl font-bold text-gray-800 mt-1">Detail Order</h1>
            <p class="text-sm text-primary-600 font-mono font-semibold"><?= esc($order['order_code']) ?></p>
        </div>
        <?= badge($order['status']) ?>
    </div>

    <?php if (!$isMechanic && $order['source'] === 'online' && !$order['mechanic_id'] && $order['status'] === 'pending'): ?>
        <div class="px-4 py-3 rounded-xl text-sm bg-amber-50 text-amber-800 border border-amber-200">
            Order ini masuk dari website dan belum ada mekaniknya.
            <a href="order_form.php?id=<?= $id ?>" class="font-semibold underline">Pilih mekanik &amp; stall</a>, lalu konfirmasi ke customer lewat WhatsApp.
        </div>
    <?php endif; ?>

    <!-- Informasi order -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6 text-sm">
            <div>
                <p class="text-xs font-medium text-gray-400 uppercase mb-1">Customer</p>
                <p class="font-semibold text-gray-800"><?= esc($order['customer_name'] ?? '-') ?></p>
                <p class="text-gray-500"><?= esc($order['customer_phone'] ?: '-') ?></p>
            </div>
            <div>
                <p class="text-xs font-medium text-gray-400 uppercase mb-1">Kendaraan</p>
                <p class="font-semibold text-gray-800"><?= esc($order['unit_name'] ?: '-') ?></p>
                <p class="text-gray-500 font-mono"><?= esc($order['plate_number'] ?: '-') ?></p>
            </div>
            <div>
                <p class="text-xs font-medium text-gray-400 uppercase mb-1">Layanan</p>
                <p class="font-semibold text-gray-800"><?= esc($services ?: '-') ?></p>
                <p class="text-gray-500"><?= $duration ? $duration . ' menit' : '-' ?> &middot; <?= rupiah($price) ?></p>
            </div>
            <div>
                <p class="text-xs font-medium text-gray-400 uppercase mb-1">Mekanik</p>
                <p class="font-semibold text-gray-800"><?= esc($order['mechanic_name'] ?? '-') ?></p>
            </div>
            <div>
                <p class="text-xs font-medium text-gray-400 uppercase mb-1">Stall Servis</p>
                <?php if ($order['workbench_id'] || $isMechanic || !in_array($order['status'], ['pending', 'confirmed', 'in_progress'])): ?>
                    <p class="font-semibold text-gray-800"><?= esc($order['workbench_name'] ?? '-') ?></p>
                <?php else: ?>
                    <form method="post" class="flex gap-2">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="workbench">
                        <select name="workbench_id" required class="<?= $inputClass ?>">
                            <option value="">-- Pilih Stall --</option>
                            <?php foreach ($workbenches as $workbench): ?>
                                <option value="<?= $workbench['id'] ?>"><?= esc($workbench['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" class="px-3 py-2 bg-gray-100 hover:bg-gray-200 rounded-xl text-sm">Simpan</button>
                    </form>
                <?php endif; ?>
            </div>
            <div>
                <p class="text-xs font-medium text-gray-400 uppercase mb-1">Tanggal & Waktu</p>
                <p class="font-semibold text-gray-800"><?= tanggal($order['order_date']) ?></p>
                <p class="text-gray-500"><?= jam($order['start_time']) ?><?= $order['end_time'] ? ' - ' . jam($order['end_time']) : '' ?></p>
            </div>
            <?php if (!$isMechanic): ?>
                <div>
                    <p class="text-xs font-medium text-gray-400 uppercase mb-1">Sumber</p>
                    <p class="font-semibold text-gray-800"><?= esc(source_label($order['source'])) ?></p>
                </div>
            <?php endif; ?>
            <?php if ($order['notes']): ?>
                <div class="sm:col-span-2 lg:col-span-3">
                    <p class="text-xs font-medium text-gray-400 uppercase mb-1">Catatan</p>
                    <p class="text-gray-700"><?= nl2br(esc($order['notes'])) ?></p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Timeline status -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
        <h3 class="text-sm font-semibold text-gray-700 mb-4">Status Timeline</h3>
        <div class="grid grid-cols-1 sm:grid-cols-5 gap-4">
            <?php foreach ($timelineStatuses as $index => $status):
                $done = !$isCancelled && $currentIndex !== false && $index <= $currentIndex;
                $entry = $historyMap[$status] ?? null;
            ?>
                <div class="flex sm:flex-col items-center sm:text-center gap-3 sm:gap-1">
                    <div class="w-8 h-8 rounded-full flex items-center justify-center text-white text-sm <?= $done ? 'bg-primary-500' : ($isCancelled ? 'bg-red-300' : 'bg-gray-300') ?>">
                        <?= $done ? '&#10003;' : $index + 1 ?>
                    </div>
                    <div>
                        <p class="text-sm <?= $done ? 'text-primary-700 font-semibold' : 'text-gray-400' ?>"><?= status_label($status) ?></p>
                        <?php if ($entry): ?>
                            <p class="text-xs text-gray-500"><?= esc($entry['user_name'] ?? '-') ?></p>
                            <p class="text-[11px] text-gray-400"><?= tanggal($entry['created_at'], true) ?></p>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <?php if ($isCancelled): ?>
            <p class="text-center text-sm text-red-500 mt-4 font-medium">Order telah <?= strtolower(status_label($order['status'])) ?></p>
        <?php endif; ?>
    </div>

    <!-- Tombol aksi -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-4">
        <div class="flex flex-wrap items-center gap-3">
            <?php if ($isMechanic): ?>
                <?php if ($order['status'] === 'confirmed'): ?>
                    <form method="post" onsubmit="return confirm('Mulai kerjakan kendaraan ini?')">
                        <?= csrf_field() ?><input type="hidden" name="action" value="start">
                        <button type="submit" class="<?= $buttonClass ?> bg-blue-600 hover:bg-blue-700">Mulai Kerjakan</button>
                    </form>
                <?php elseif ($order['status'] === 'in_progress'): ?>
                    <form method="post" onsubmit="return confirm('Pengerjaan sudah selesai?')">
                        <?= csrf_field() ?><input type="hidden" name="action" value="finish">
                        <button type="submit" class="<?= $buttonClass ?> bg-primary-500 hover:bg-primary-600">Selesai Dikerjakan</button>
                    </form>
                <?php else: ?>
                    <p class="text-sm text-gray-400">Tidak ada aksi untuk status ini.</p>
                <?php endif; ?>
            <?php else: ?>
                <?php if (in_array($order['status'], ['pending', 'confirmed']) && !$order['checked_in_at']): ?>
                    <form method="post" onsubmit="return confirm('Kendaraan sudah masuk bengkel?')">
                        <?= csrf_field() ?><input type="hidden" name="action" value="checkin">
                        <button type="submit" class="<?= $buttonClass ?> bg-primary-500 hover:bg-primary-600">Terima Kendaraan</button>
                    </form>
                <?php endif; ?>

                <?php if ($order['status'] === 'in_progress'): ?>
                    <form method="post" onsubmit="return confirm('Servis kendaraan ini sudah selesai?')">
                        <?= csrf_field() ?><input type="hidden" name="action" value="checkout">
                        <button type="submit" class="<?= $buttonClass ?> bg-blue-600 hover:bg-blue-700">Selesai Servis</button>
                    </form>
                <?php endif; ?>

                <?php if ($order['status'] === 'awaiting_payment'): ?>
                    <a href="transaction_manual.php?order_id=<?= $id ?>" class="<?= $buttonClass ?> bg-green-600 hover:bg-green-700">Input Pembayaran</a>
                <?php endif; ?>

                <?php if ($order['status'] === 'pending'): ?>
                    <form method="post" onsubmit="return confirm('Konfirmasi order ini?')">
                        <?= csrf_field() ?><input type="hidden" name="action" value="status"><input type="hidden" name="status" value="confirmed">
                        <button type="submit" class="inline-flex items-center gap-2 border border-gray-300 text-gray-700 font-medium py-2.5 px-5 rounded-xl hover:bg-gray-50 text-sm">Konfirmasi</button>
                    </form>
                <?php endif; ?>

                <?php if (in_array($order['status'], ['pending', 'confirmed'])): ?>
                    <form method="post" onsubmit="return confirm('Batalkan order ini?')">
                        <?= csrf_field() ?><input type="hidden" name="action" value="status"><input type="hidden" name="status" value="cancelled">
                        <button type="submit" class="inline-flex items-center gap-2 border border-red-300 text-red-600 font-medium py-2.5 px-5 rounded-xl hover:bg-red-50 text-sm">Batalkan</button>
                    </form>
                <?php endif; ?>

                <?php if ($order['status'] === 'pending'): ?>
                    <a href="order_form.php?id=<?= $id ?>" class="inline-flex items-center gap-2 border border-gray-300 text-gray-700 font-medium py-2.5 px-5 rounded-xl hover:bg-gray-50 text-sm">Edit</a>
                <?php endif; ?>

                <?php if ($waLink): ?>
                    <a href="<?= esc($waLink) ?>" target="_blank" rel="noopener" class="<?= $buttonClass ?> bg-green-500 hover:bg-green-600">WhatsApp</a>
                <?php endif; ?>

                <?php if (in_array($order['status'], ['pending', 'completed'])): ?>
                    <span class="text-sm text-gray-500 ml-2">Print struk:</span>
                    <?php foreach ([100, 80, 58] as $width): ?>
                        <a href="order_print.php?id=<?= $id ?>&width=<?= $width ?>" target="_blank" class="inline-flex items-center bg-gray-700 hover:bg-gray-800 text-white font-medium py-2 px-3 rounded-xl text-sm"><?= $width ?>mm</a>
                    <?php endforeach; ?>
                <?php endif; ?>

                <?php if ($transaction): ?>
                    <a href="transaction_detail.php?id=<?= $transaction['id'] ?>" class="text-sm text-primary-600 hover:underline ml-auto">Lihat transaksi <?= esc($transaction['transaction_code']) ?> &rarr;</a>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require __DIR__ . '/layout/footer.php'; ?>
