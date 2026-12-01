<?php
require_once __DIR__ . '/../includes/init.php';

$user = require_login(['owner', 'staff', 'therapist']);
$isTherapist = $user['role'] === 'therapist';

$id = (int) (get_param('id') ?? 0);
$booking = find_booking($id);

// Terapis hanya boleh melihat booking miliknya sendiri
if (!$booking || ($isTherapist && $booking['therapist_id'] != $user['therapist_id'])) {
    set_flash('Booking tidak ditemukan.', 'error');
    redirect($isTherapist ? 'my_bookings.php' : 'bookings.php');
}

// ---------------------------------------------------------------------------
// Proses tombol aksi
// ---------------------------------------------------------------------------
if (is_post()) {
    $action = post('action');
    $old = $booking;
    $update = ['updated_by' => $user['id'], 'updated_at' => now()];

    if ($isTherapist && $action === 'start' && in_array($booking['status'], ['confirmed', 'pending'])) {
        $update['status'] = 'in_progress';
        if (empty($booking['checked_in_at'])) {
            $update['checked_in_at'] = now();
        }
        db_update('bookings', $update, $id);
        log_audit('update_treatment_status', 'bookings', $id, $old, ['status' => 'in_progress']);
        set_flash('Treatment dimulai.');
    } elseif ($isTherapist && $action === 'finish' && $booking['status'] === 'in_progress') {
        $update['status'] = 'awaiting_payment';
        $update['end_time'] = date('H:i:s');
        db_update('bookings', $update, $id);
        log_audit('update_treatment_status', 'bookings', $id, $old, ['status' => 'awaiting_payment']);
        set_flash('Treatment selesai. Menunggu pembayaran.');
    } elseif (!$isTherapist && in_array($action, ['checkin', 'status']) && post('status') !== 'cancelled' && empty($booking['therapist_id'])) {
        set_flash('Pilih terapis dulu lewat tombol Edit sebelum konfirmasi atau check-in.', 'error');
    } elseif (!$isTherapist && $action === 'checkin' && in_array($booking['status'], ['pending', 'confirmed']) && empty($booking['checked_in_at'])) {
        $update['status'] = 'confirmed';
        $update['checked_in_at'] = now();
        db_update('bookings', $update, $id);

        $therapistUser = $booking['therapist_id'] ? therapist_user($booking['therapist_id']) : null;
        if ($therapistUser) {
            create_notification($therapistUser['id'], 'Check In Booking', "Booking {$booking['booking_code']} sudah check in. Silakan mulai treatment.", 'booking', $id);
        }
        log_audit('check_in', 'bookings', $id, $old, ['status' => 'confirmed', 'checked_in_at' => $update['checked_in_at']]);
        set_flash('Check-in berhasil.');
    } elseif (!$isTherapist && $action === 'checkout' && $booking['status'] === 'in_progress') {
        $update['status'] = 'awaiting_payment';
        $update['checked_out_at'] = now();
        db_update('bookings', $update, $id);
        log_audit('check_out', 'bookings', $id, $old, ['status' => 'awaiting_payment', 'checked_out_at' => $update['checked_out_at']]);
        set_flash('Check-out berhasil. Menunggu pembayaran.');
    } elseif (!$isTherapist && $action === 'status') {
        // Perubahan status yang diperbolehkan dari halaman ini
        $allowed = ['pending' => ['confirmed', 'cancelled'], 'confirmed' => ['cancelled']];
        $newStatus = post('status');
        if (!in_array($newStatus, $allowed[$booking['status']] ?? [])) {
            set_flash("Perubahan status dari '" . status_label($booking['status']) . "' ke '" . status_label($newStatus) . "' tidak diperbolehkan.", 'error');
        } elseif ($newStatus === 'cancelled' && $user['role'] === 'staff' && $booking['status'] !== 'pending') {
            set_flash('Staff hanya dapat membatalkan booking dengan status pending.', 'error');
        } else {
            $update['status'] = $newStatus;
            db_update('bookings', $update, $id);
            log_audit('update_status', 'bookings', $id, $old, ['status' => $newStatus]);
            set_flash('Status berhasil diubah.');
        }
    } elseif (!$isTherapist && $action === 'room') {
        $roomId = (int) post('room_id');
        if ($roomId && fetch_one("SELECT id FROM rooms WHERE id = ? AND status = 'active' AND deleted_at IS NULL", [$roomId])) {
            $update['room_id'] = $roomId;
            db_update('bookings', $update, $id);
            log_audit('update', 'bookings', $id, $old, ['room_id' => $roomId]);
            set_flash('Ruangan berhasil diperbarui.');
        } else {
            set_flash('Ruangan tidak valid.', 'error');
        }
    } else {
        set_flash('Aksi tidak dapat dilakukan untuk status booking saat ini.', 'error');
    }

    redirect('booking_detail.php?id=' . $id);
}

// ---------------------------------------------------------------------------
// Data untuk tampilan
// ---------------------------------------------------------------------------

// Riwayat status dari audit log
$history = fetch_all(
    "SELECT * FROM audit_logs
     WHERE table_name = 'bookings' AND record_id = ?
       AND action IN ('create', 'update_status', 'check_in', 'check_out', 'update_treatment_status')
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
$currentIndex = array_search($booking['status'], $timelineStatuses);
$isCancelled = in_array($booking['status'], ['cancelled', 'no_show']);

$rooms = fetch_all("SELECT id, name FROM rooms WHERE status = 'active' AND deleted_at IS NULL ORDER BY name");
$transaction = fetch_one('SELECT * FROM transactions WHERE booking_id = ? AND deleted_at IS NULL ORDER BY id DESC LIMIT 1', [$id]);

$duration = $booking['total_duration'] ?: $booking['service_duration'];
$price = $booking['service_ids'] ? $booking['total_price'] : $booking['service_price'];
$services = $booking['service_names'] ?: $booking['service_name'];

// Pesan WhatsApp untuk customer
$waLink = '';
if ($booking['customer_phone'] && !in_array($booking['status'], ['confirmed', 'in_progress', 'awaiting_payment'])) {
    $phone = preg_replace('/[^0-9]/', '', $booking['customer_phone']);
    if (substr($phone, 0, 1) === '0') {
        $phone = '62' . substr($phone, 1);
    }

    $info = "Nama: {$booking['customer_name']}\n"
        . "Layanan: {$services}\n"
        . "Terapis: " . ($booking['therapist_name'] ?? '-') . "\n"
        . 'Hari/Tgl: ' . hari_tanggal($booking['booking_date']) . "\n"
        . 'Jam: ' . jam($booking['start_time']) . " WIB ({$duration} menit)\n"
        . 'Ruang: ' . ($booking['room_name'] ?? '-') . "\n"
        . 'Total: ' . rupiah($price);

    if ($booking['status'] === 'completed') {
        $message = "Serena Spa\nSTRUK BOOKING\n━━━━━━━━━━━━━━━━\nNo. Booking: {$booking['booking_code']}\n" . $info;
        if ($transaction) {
            $message .= "\n━━━━━━━━━━━━━━━━\nDETAIL PEMBAYARAN\n━━━━━━━━━━━━━━━━\n"
                . "No. Transaksi: {$transaction['transaction_code']}\n"
                . 'Subtotal: ' . rupiah($transaction['subtotal']) . "\n"
                . 'Diskon: ' . ($transaction['discount'] > 0 ? rupiah($transaction['discount']) : '-') . "\n"
                . ($transaction['tax_amount'] > 0 ? 'Pajak: ' . rupiah($transaction['tax_amount']) . "\n" : '')
                . 'TOTAL BAYAR: ' . rupiah($transaction['total_amount']) . "\n"
                . 'Metode: ' . payment_method_label($transaction['payment_method']);
        }
        $message .= "\n━━━━━━━━━━━━━━━━\nBagaimana pengalaman Anda?\nReview: " . app_url('rating.php?code=' . urlencode($booking['booking_code']))
            . "\n\nTerima kasih telah berkunjung di Serena Spa!";
    } else {
        $message = "Konfirmasi Booking — Serena Spa\n" . $info
            . "\n\nMohon hadir 5-10 menit sebelum jadwal. Hubungi kami jika ada perubahan.";
    }
    $waLink = 'https://wa.me/' . $phone . '?text=' . rawurlencode($message);
}

$buttonClass = 'inline-flex items-center gap-2 text-white font-medium py-2.5 px-5 rounded-xl text-sm';

$title = 'Detail Booking ' . $booking['booking_code'];
require __DIR__ . '/layout/header.php';
?>

<div class="space-y-4">
    <div class="flex items-center justify-between">
        <div>
            <a href="<?= $isTherapist ? 'my_bookings.php' : 'bookings.php' ?>" class="text-sm text-gray-500 hover:text-gray-700">&larr; Kembali</a>
            <h1 class="text-xl font-bold text-gray-800 mt-1">Detail Booking</h1>
            <p class="text-sm text-primary-600 font-mono font-semibold"><?= esc($booking['booking_code']) ?></p>
        </div>
        <?= badge($booking['status']) ?>
    </div>

    <?php if (!$isTherapist && $booking['source'] === 'online' && !$booking['therapist_id'] && $booking['status'] === 'pending'): ?>
        <div class="px-4 py-3 rounded-xl text-sm bg-amber-50 text-amber-800 border border-amber-200">
            Booking ini masuk dari website dan belum ada terapisnya.
            <a href="booking_form.php?id=<?= $id ?>" class="font-semibold underline">Pilih terapis &amp; ruangan</a>, lalu konfirmasi ke customer lewat WhatsApp.
        </div>
    <?php endif; ?>

    <!-- Informasi booking -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6 text-sm">
            <div>
                <p class="text-xs font-medium text-gray-400 uppercase mb-1">Customer</p>
                <p class="font-semibold text-gray-800"><?= esc($booking['customer_name'] ?? '-') ?></p>
                <p class="text-gray-500"><?= esc($booking['customer_phone'] ?: '-') ?></p>
            </div>
            <div>
                <p class="text-xs font-medium text-gray-400 uppercase mb-1">Layanan</p>
                <p class="font-semibold text-gray-800"><?= esc($services ?: '-') ?></p>
                <p class="text-gray-500"><?= $duration ? $duration . ' menit' : '-' ?> &middot; <?= rupiah($price) ?></p>
            </div>
            <div>
                <p class="text-xs font-medium text-gray-400 uppercase mb-1">Terapis</p>
                <p class="font-semibold text-gray-800"><?= esc($booking['therapist_name'] ?? '-') ?></p>
            </div>
            <div>
                <p class="text-xs font-medium text-gray-400 uppercase mb-1">Ruangan</p>
                <?php if ($booking['room_id'] || $isTherapist || !in_array($booking['status'], ['pending', 'confirmed', 'in_progress'])): ?>
                    <p class="font-semibold text-gray-800"><?= esc($booking['room_name'] ?? '-') ?></p>
                <?php else: ?>
                    <form method="post" class="flex gap-2">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="room">
                        <select name="room_id" required class="<?= $inputClass ?>">
                            <option value="">-- Pilih Ruangan --</option>
                            <?php foreach ($rooms as $room): ?>
                                <option value="<?= $room['id'] ?>"><?= esc($room['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" class="px-3 py-2 bg-gray-100 hover:bg-gray-200 rounded-xl text-sm">Simpan</button>
                    </form>
                <?php endif; ?>
            </div>
            <div>
                <p class="text-xs font-medium text-gray-400 uppercase mb-1">Tanggal & Waktu</p>
                <p class="font-semibold text-gray-800"><?= tanggal($booking['booking_date']) ?></p>
                <p class="text-gray-500"><?= jam($booking['start_time']) ?><?= $booking['end_time'] ? ' - ' . jam($booking['end_time']) : '' ?></p>
            </div>
            <?php if (!$isTherapist): ?>
                <div>
                    <p class="text-xs font-medium text-gray-400 uppercase mb-1">Sumber</p>
                    <p class="font-semibold text-gray-800"><?= esc(source_label($booking['source'])) ?></p>
                </div>
            <?php endif; ?>
            <?php if ($booking['notes']): ?>
                <div class="sm:col-span-2 lg:col-span-3">
                    <p class="text-xs font-medium text-gray-400 uppercase mb-1">Catatan</p>
                    <p class="text-gray-700"><?= nl2br(esc($booking['notes'])) ?></p>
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
            <p class="text-center text-sm text-red-500 mt-4 font-medium">Booking telah <?= strtolower(status_label($booking['status'])) ?></p>
        <?php endif; ?>
    </div>

    <!-- Tombol aksi -->
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-4">
        <div class="flex flex-wrap items-center gap-3">
            <?php if ($isTherapist): ?>
                <?php if ($booking['status'] === 'confirmed'): ?>
                    <form method="post" onsubmit="return confirm('Mulai treatment ini?')">
                        <?= csrf_field() ?><input type="hidden" name="action" value="start">
                        <button type="submit" class="<?= $buttonClass ?> bg-blue-600 hover:bg-blue-700">Mulai Treatment</button>
                    </form>
                <?php elseif ($booking['status'] === 'in_progress'): ?>
                    <form method="post" onsubmit="return confirm('Treatment sudah selesai?')">
                        <?= csrf_field() ?><input type="hidden" name="action" value="finish">
                        <button type="submit" class="<?= $buttonClass ?> bg-primary-500 hover:bg-primary-600">Selesai Treatment</button>
                    </form>
                <?php else: ?>
                    <p class="text-sm text-gray-400">Tidak ada aksi untuk status ini.</p>
                <?php endif; ?>
            <?php else: ?>
                <?php if (in_array($booking['status'], ['pending', 'confirmed']) && !$booking['checked_in_at']): ?>
                    <form method="post" onsubmit="return confirm('Check-in booking ini?')">
                        <?= csrf_field() ?><input type="hidden" name="action" value="checkin">
                        <button type="submit" class="<?= $buttonClass ?> bg-primary-500 hover:bg-primary-600">Check-in</button>
                    </form>
                <?php endif; ?>

                <?php if ($booking['status'] === 'in_progress'): ?>
                    <form method="post" onsubmit="return confirm('Check-out booking ini?')">
                        <?= csrf_field() ?><input type="hidden" name="action" value="checkout">
                        <button type="submit" class="<?= $buttonClass ?> bg-blue-600 hover:bg-blue-700">Check-out</button>
                    </form>
                <?php endif; ?>

                <?php if ($booking['status'] === 'awaiting_payment'): ?>
                    <a href="transaction_manual.php?booking_id=<?= $id ?>" class="<?= $buttonClass ?> bg-green-600 hover:bg-green-700">Input Pembayaran</a>
                <?php endif; ?>

                <?php if ($booking['status'] === 'pending'): ?>
                    <form method="post" onsubmit="return confirm('Ubah status menjadi Confirmed?')">
                        <?= csrf_field() ?><input type="hidden" name="action" value="status"><input type="hidden" name="status" value="confirmed">
                        <button type="submit" class="inline-flex items-center gap-2 border border-gray-300 text-gray-700 font-medium py-2.5 px-5 rounded-xl hover:bg-gray-50 text-sm">Confirm</button>
                    </form>
                <?php endif; ?>

                <?php if (in_array($booking['status'], ['pending', 'confirmed'])): ?>
                    <form method="post" onsubmit="return confirm('Batalkan booking ini?')">
                        <?= csrf_field() ?><input type="hidden" name="action" value="status"><input type="hidden" name="status" value="cancelled">
                        <button type="submit" class="inline-flex items-center gap-2 border border-red-300 text-red-600 font-medium py-2.5 px-5 rounded-xl hover:bg-red-50 text-sm">Cancel</button>
                    </form>
                <?php endif; ?>

                <?php if ($booking['status'] === 'pending'): ?>
                    <a href="booking_form.php?id=<?= $id ?>" class="inline-flex items-center gap-2 border border-gray-300 text-gray-700 font-medium py-2.5 px-5 rounded-xl hover:bg-gray-50 text-sm">Edit</a>
                <?php endif; ?>

                <?php if ($waLink): ?>
                    <a href="<?= esc($waLink) ?>" target="_blank" rel="noopener" class="<?= $buttonClass ?> bg-green-500 hover:bg-green-600">WhatsApp</a>
                <?php endif; ?>

                <?php if (in_array($booking['status'], ['pending', 'completed'])): ?>
                    <span class="text-sm text-gray-500 ml-2">Print struk:</span>
                    <?php foreach ([100, 80, 58] as $width): ?>
                        <a href="booking_print.php?id=<?= $id ?>&width=<?= $width ?>" target="_blank" class="inline-flex items-center bg-gray-700 hover:bg-gray-800 text-white font-medium py-2 px-3 rounded-xl text-sm"><?= $width ?>mm</a>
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
