<?php
require_once __DIR__ . '/../includes/init.php';

$user = require_login(['owner', 'staff']);

$id = (int) (get_param('id') ?? 0);
$booking = null;
if ($id) {
    $booking = find_booking($id);
    if (!$booking) {
        set_flash('Booking tidak ditemukan.', 'error');
        redirect('bookings.php');
    }
    if ($booking['status'] !== 'pending') {
        set_flash('Hanya booking dengan status Pending yang bisa diedit.', 'error');
        redirect('booking_detail.php?id=' . $id);
    }
}

$customers = fetch_all('SELECT id, name, phone FROM customers WHERE deleted_at IS NULL ORDER BY name');
$services = fetch_all('SELECT id, name, duration_minutes, price FROM services WHERE deleted_at IS NULL AND is_active = 1 ORDER BY name');
$therapists = fetch_all("SELECT id, name FROM therapists WHERE deleted_at IS NULL AND status = 'active' ORDER BY name");
$rooms = fetch_all("SELECT id, name FROM rooms WHERE deleted_at IS NULL AND status = 'active' ORDER BY name");

$errors = [];
if ($booking) {
    $data = [
        'customer_id' => $booking['customer_id'],
        'service_ids' => $booking['service_ids'] ? explode(',', $booking['service_ids']) : [$booking['service_id']],
        'therapist_id' => $booking['therapist_id'],
        'room_id' => $booking['room_id'],
        'booking_date' => $booking['booking_date'],
        'start_time' => jam($booking['start_time']),
        'source' => $booking['source'],
        'notes' => $booking['notes'],
    ];
} else {
    $data = [
        'customer_id' => get_param('customer_id') ?? '',
        'service_ids' => [],
        'therapist_id' => '',
        'room_id' => '',
        'booking_date' => date('Y-m-d'),
        'start_time' => date('H:i'),
        'source' => 'walk_in',
        'notes' => '',
    ];
}

if (is_post()) {
    $data = [
        'customer_id' => post('customer_id'),
        'service_ids' => array_values(array_filter((array) ($_POST['service_ids'] ?? []), 'is_numeric')),
        'therapist_id' => post('therapist_id'),
        'room_id' => post('room_id'),
        'booking_date' => post('booking_date'),
        'start_time' => post('start_time'),
        'source' => post('source'),
        'notes' => post('notes'),
    ];

    $errors = validate($data, [
        'customer_id' => 'required|is_natural_no_zero',
        'booking_date' => 'required|valid_date',
        'start_time' => 'required|valid_time',
        'source' => 'required|in_list[walk_in,whatsapp,phone,online]',
        'therapist_id' => 'required|is_natural_no_zero',
        'room_id' => 'permit_empty|is_natural_no_zero',
    ], [
        'customer_id' => ['required' => 'Customer wajib dipilih.'],
        'booking_date' => ['required' => 'Tanggal wajib diisi.'],
        'start_time' => ['required' => 'Jam mulai wajib diisi.'],
        'therapist_id' => ['required' => 'Terapis wajib dipilih.'],
    ]);
    if (!$data['service_ids']) {
        $errors['service_ids'] = 'Pilih minimal 1 layanan.';
    }

    if (!$errors) {
        // Hitung jam selesai dari total durasi semua layanan
        $totalDuration = 0;
        foreach ($data['service_ids'] as $serviceId) {
            $service = fetch_one('SELECT duration_minutes FROM services WHERE id = ? AND deleted_at IS NULL', [$serviceId]);
            if (!$service) {
                $errors['service_ids'] = 'Layanan tidak ditemukan.';
                break;
            }
            $totalDuration += $service['duration_minutes'];
        }
        $endTime = date('H:i:s', strtotime($data['start_time']) + $totalDuration * 60);

        if (!$errors && booking_overlap($data['therapist_id'], $data['booking_date'], $data['start_time'], $endTime, $id ?: null)) {
            $errors['therapist_id'] = 'Jadwal terapis bentrok pada waktu tersebut.';
        }
    }

    if (!$errors) {
        $row = [
            'customer_id' => (int) $data['customer_id'],
            'therapist_id' => (int) $data['therapist_id'],
            'room_id' => $data['room_id'] !== '' ? (int) $data['room_id'] : null,
            'service_id' => (int) $data['service_ids'][0],
            'booking_date' => $data['booking_date'],
            'start_time' => $data['start_time'],
            'end_time' => $endTime,
            'source' => $data['source'],
            'notes' => $data['notes'] !== '' ? $data['notes'] : null,
        ];

        if ($id) {
            $row['updated_by'] = $user['id'];
            db_transaction(function () use ($id, $row, $data) {
                db_update('bookings', $row + ['updated_at' => now()], $id);
                save_booking_services($id, $data['service_ids']);
            });
            log_audit('update', 'bookings', $id, $booking, $row);
            set_flash('Booking berhasil diperbarui.');
            redirect('booking_detail.php?id=' . $id);
        }

        $row['booking_code'] = generate_booking_code($row['booking_date']);
        $row['status'] = 'pending';
        $row['created_by'] = $user['id'];

        $newId = db_transaction(function () use ($row, $data) {
            $newId = db_insert('bookings', $row + ['created_at' => now(), 'updated_at' => now()]);
            save_booking_services($newId, $data['service_ids']);
            return $newId;
        });

        // Notifikasi ke staff dan terapis
        $customer = fetch_one('SELECT name FROM customers WHERE id = ?', [$row['customer_id']]);
        $message = "Booking baru {$row['booking_code']} dari {$customer['name']} pada {$row['booking_date']}.";
        foreach (fetch_all("SELECT id FROM users WHERE role = 'staff' AND is_active = 1 AND deleted_at IS NULL") as $staff) {
            create_notification($staff['id'], 'Booking Baru', $message, 'booking', $newId);
        }
        $therapistUser = therapist_user($row['therapist_id']);
        if ($therapistUser) {
            create_notification($therapistUser['id'], 'Booking Baru', $message, 'booking', $newId);
        }

        log_audit('create', 'bookings', $newId, null, $row);
        set_flash('Booking berhasil dibuat.');
        redirect('booking_detail.php?id=' . $newId);
    }
}

$title = $id ? 'Edit Booking' : 'Booking Baru';
require __DIR__ . '/layout/header.php';
?>

<div class="mb-6">
    <a href="<?= $id ? 'booking_detail.php?id=' . $id : 'bookings.php' ?>" class="text-sm text-gray-500 hover:text-gray-700">&larr; Kembali</a>
    <h1 class="text-xl font-bold text-gray-800 mt-2"><?= $title ?></h1>
</div>

<div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 max-w-3xl">
    <form method="post" class="space-y-4">
        <?= csrf_field() ?>
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Customer <span class="text-red-500">*</span></label>
            <div class="flex gap-2">
                <select name="customer_id" required class="<?= $inputClass ?>">
                    <option value="">-- Pilih --</option>
                    <?php foreach ($customers as $c): ?>
                        <option value="<?= $c['id'] ?>" <?= $data['customer_id'] == $c['id'] ? 'selected' : '' ?>><?= esc($c['name'] . ($c['phone'] ? ' (' . $c['phone'] . ')' : '')) ?></option>
                    <?php endforeach; ?>
                </select>
                <a href="customer_form.php" class="px-3 py-2.5 border border-gray-300 rounded-xl text-sm whitespace-nowrap hover:bg-gray-50">+ Baru</a>
            </div>
            <?php if (isset($errors['customer_id'])): ?><p class="text-red-500 text-xs mt-1"><?= esc($errors['customer_id']) ?></p><?php endif; ?>
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Layanan <span class="text-red-500">*</span></label>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 border border-gray-200 rounded-xl p-3 max-h-60 overflow-y-auto">
                <?php foreach ($services as $s): ?>
                    <label class="flex items-center gap-2 text-sm text-gray-700 cursor-pointer">
                        <input type="checkbox" name="service_ids[]" value="<?= $s['id'] ?>" <?= in_array($s['id'], $data['service_ids']) ? 'checked' : '' ?> class="w-4 h-4 rounded border-gray-300 text-primary-600">
                        <span><?= esc($s['name']) ?> <span class="text-gray-400">(<?= $s['duration_minutes'] ?> min, <?= rupiah($s['price']) ?>)</span></span>
                    </label>
                <?php endforeach; ?>
            </div>
            <?php if (isset($errors['service_ids'])): ?><p class="text-red-500 text-xs mt-1"><?= esc($errors['service_ids']) ?></p><?php endif; ?>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Terapis <span class="text-red-500">*</span></label>
                <select name="therapist_id" required class="<?= $inputClass ?>">
                    <option value="">-- Pilih --</option>
                    <?php foreach ($therapists as $t): ?>
                        <option value="<?= $t['id'] ?>" <?= $data['therapist_id'] == $t['id'] ? 'selected' : '' ?>><?= esc($t['name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <?php if (isset($errors['therapist_id'])): ?><p class="text-red-500 text-xs mt-1"><?= esc($errors['therapist_id']) ?></p><?php endif; ?>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Ruangan</label>
                <select name="room_id" class="<?= $inputClass ?>">
                    <option value="">-- Pilih --</option>
                    <?php foreach ($rooms as $r): ?>
                        <option value="<?= $r['id'] ?>" <?= $data['room_id'] == $r['id'] ? 'selected' : '' ?>><?= esc($r['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Tanggal Booking <span class="text-red-500">*</span></label>
                <input type="date" name="booking_date" value="<?= esc($data['booking_date']) ?>" required class="<?= $inputClass ?>">
                <?php if (isset($errors['booking_date'])): ?><p class="text-red-500 text-xs mt-1"><?= esc($errors['booking_date']) ?></p><?php endif; ?>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Jam Mulai <span class="text-red-500">*</span></label>
                <input type="time" name="start_time" value="<?= esc($data['start_time']) ?>" required class="<?= $inputClass ?>">
                <?php if (isset($errors['start_time'])): ?><p class="text-red-500 text-xs mt-1"><?= esc($errors['start_time']) ?></p><?php endif; ?>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Sumber <span class="text-red-500">*</span></label>
                <select name="source" required class="<?= $inputClass ?>">
                    <?php foreach (['walk_in', 'whatsapp', 'phone', 'online'] as $source): ?>
                        <option value="<?= $source ?>" <?= $data['source'] === $source ? 'selected' : '' ?>><?= source_label($source) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Catatan</label>
            <textarea name="notes" rows="3" class="<?= $inputClass ?>"><?= esc($data['notes']) ?></textarea>
        </div>

        <div class="flex gap-3 pt-4 border-t border-gray-100">
            <button type="submit" class="bg-primary-600 hover:bg-primary-700 text-white font-medium py-2.5 px-6 rounded-xl text-sm">Simpan</button>
            <a href="bookings.php" class="px-6 py-2.5 text-sm font-medium text-gray-600 border border-gray-300 rounded-xl hover:bg-gray-50">Batal</a>
        </div>
    </form>
</div>

<?php require __DIR__ . '/layout/footer.php'; ?>
