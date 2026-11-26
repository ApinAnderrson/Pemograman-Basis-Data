<?php
// Booking / reservasi treatment.
require_once __DIR__ . '/../includes/init.php';

function find_booking_row($id)
{
    return fetch_one('SELECT * FROM bookings WHERE id = ? AND deleted_at IS NULL', [$id]);
}

function find_service_row($id)
{
    return fetch_one('SELECT * FROM services WHERE id = ? AND deleted_at IS NULL', [$id]);
}

function notify_therapist($therapistId, $title, $message, $bookingId)
{
    if (!$therapistId) {
        return;
    }
    $therapistUser = therapist_user($therapistId);
    if ($therapistUser) {
        create_notification($therapistUser['id'], $title, $message, 'booking', $bookingId);
    }
}

// ---------------------------------------------------------------------------
// Therapist: update status / catatan treatment
// PUT api/bookings.php?id=1&action=treatment-status
// ---------------------------------------------------------------------------
if ($method === 'PUT' && $id && $action === 'treatment-status') {
    require_login(['therapist']);

    $booking = find_booking_row($id);
    if (!$booking) {
        json_error('Booking tidak ditemukan.', 404);
    }
    if ($booking['therapist_id'] != ($_SESSION['therapist_id'] ?? null)) {
        json_error('Anda tidak memiliki akses ke booking ini.', 403);
    }

    $input = get_input();
    $errors = validate($input, [
        'status' => 'if_exist|in_list[in_progress,awaiting_payment]',
        'treatment_notes' => 'permit_empty|max_length[2000]',
    ]);
    if ($errors) {
        json_error('Validasi gagal.', 422, $errors);
    }

    if (isset($input['status'])) {
        $allowedFrom = [
            'in_progress' => ['confirmed', 'pending'],
            'awaiting_payment' => ['in_progress'],
        ];
        if (!in_array($booking['status'], $allowedFrom[$input['status']] ?? [])) {
            json_error("Perubahan status dari '{$booking['status']}' ke '{$input['status']}' tidak diperbolehkan.", 400);
        }
    }

    $data = ['updated_by' => $_SESSION['user_id']];
    if (isset($input['status'])) {
        $data['status'] = $input['status'];
        if ($input['status'] === 'awaiting_payment') {
            $data['end_time'] = date('H:i:s');
        }
        if ($input['status'] === 'in_progress' && empty($booking['checked_in_at'])) {
            $data['checked_in_at'] = now();
        }
    }
    if (isset($input['treatment_notes'])) {
        $data['notes'] = $input['treatment_notes'];
    }

    db_update('bookings', $data + ['updated_at' => now()], $id);
    log_audit('update_treatment_status', 'bookings', $id, $booking, $data);

    json_response([
        'status' => true,
        'message' => 'Catatan treatment berhasil diupdate.',
        'data' => find_booking($id),
    ]);
}

// ---------------------------------------------------------------------------
// Detail booking (owner, staff, therapist)
// GET api/bookings.php?id=1
// ---------------------------------------------------------------------------
if ($method === 'GET' && $id) {
    require_login(['owner', 'staff', 'therapist']);

    $booking = find_booking($id);
    if (!$booking) {
        json_error('Booking tidak ditemukan.', 404);
    }

    $statusHistory = fetch_all(
        "SELECT * FROM audit_logs
         WHERE table_name = 'bookings' AND record_id = ?
           AND action IN ('create', 'update_status', 'check_in', 'check_out', 'update_treatment_status')
         ORDER BY created_at ASC",
        [$id]
    );

    json_response([
        'status' => true,
        'data' => $booking,
        'status_history' => $statusHistory,
    ]);
}

// Aksi di bawah ini hanya untuk owner dan staff
require_login(['owner', 'staff']);

// ---------------------------------------------------------------------------
// Daftar booking
// GET api/bookings.php
// ---------------------------------------------------------------------------
if ($method === 'GET') {
    $sql = booking_query();
    $params = [];

    $filters = [
        'date' => 'bookings.booking_date = ?',
        'date_from' => 'bookings.booking_date >= ?',
        'date_to' => 'bookings.booking_date <= ?',
        'status' => 'bookings.status = ?',
        'therapist_id' => 'bookings.therapist_id = ?',
        'source' => 'bookings.source = ?',
        'customer_id' => 'bookings.customer_id = ?',
    ];
    foreach ($filters as $key => $condition) {
        if (get_param($key)) {
            $sql .= " AND $condition";
            $params[] = get_param($key);
        }
    }

    $search = get_param('search');
    if ($search) {
        $sql .= " AND (bookings.booking_code LIKE ? ESCAPE '!' OR customers.name LIKE ? ESCAPE '!' OR services.name LIKE ? ESCAPE '!')";
        $params[] = like_value($search);
        $params[] = like_value($search);
        $params[] = like_value($search);
    }

    $result = paginate($sql, $params, 'bookings.booking_date DESC, bookings.start_time DESC', get_param('page') ?? 1, 20);

    json_response([
        'status' => true,
        'message' => 'Daftar booking berhasil diambil.',
        'data' => $result['data'],
        'pagination' => [
            'current_page' => $result['current_page'],
            'total_pages' => $result['total_pages'],
            'per_page' => $result['per_page'],
            'total' => $result['total'],
        ],
    ]);
}

// ---------------------------------------------------------------------------
// Buat booking baru
// POST api/bookings.php
// ---------------------------------------------------------------------------
if ($method === 'POST' && !$id) {
    $input = get_input();
    $errors = validate($input, [
        'customer_id' => 'required|is_natural_no_zero',
        'service_ids' => 'required',
        'booking_date' => 'required|valid_date',
        'start_time' => 'required',
        'source' => 'required|in_list[walk_in,whatsapp,phone,online]',
        'therapist_id' => 'permit_empty|is_natural_no_zero',
        'room_id' => 'permit_empty|is_natural_no_zero',
    ]);
    if ($errors) {
        json_error('Validasi gagal.', 422, $errors);
    }

    $customerId = (int) $input['customer_id'];
    $serviceIds = $input['service_ids'];
    $bookingDate = $input['booking_date'];
    $startTime = $input['start_time'];
    $source = $input['source'];
    $therapistId = !empty($input['therapist_id']) ? (int) $input['therapist_id'] : null;
    $roomId = !empty($input['room_id']) ? (int) $input['room_id'] : null;
    $notes = $input['notes'] ?? null;

    if (!is_array($serviceIds)) {
        $serviceIds = [$serviceIds];
    }
    if (!$serviceIds) {
        json_error('Pilih minimal 1 layanan.', 422);
    }

    $customer = fetch_one('SELECT * FROM customers WHERE id = ? AND deleted_at IS NULL', [$customerId]);
    if (!$customer) {
        json_error('Customer tidak ditemukan.', 404);
    }

    // Total durasi semua layanan untuk menghitung jam selesai
    $totalDuration = 0;
    foreach ($serviceIds as $serviceId) {
        $service = find_service_row((int) $serviceId);
        if (!$service) {
            json_error('Layanan tidak ditemukan.', 404);
        }
        $totalDuration += $service['duration_minutes'] ?? 60;
    }
    $endTime = date('H:i:s', strtotime($startTime) + $totalDuration * 60);

    if ($therapistId) {
        if (!fetch_one('SELECT id FROM therapists WHERE id = ? AND deleted_at IS NULL', [$therapistId])) {
            json_error('Therapist tidak ditemukan.', 404);
        }
        if (booking_overlap($therapistId, $bookingDate, $startTime, $endTime)) {
            json_error('Jadwal therapist bentrok pada waktu tersebut.', 400);
        }
    }

    $bookingCode = generate_booking_code($bookingDate);
    $data = [
        'booking_code' => $bookingCode,
        'customer_id' => $customerId,
        'therapist_id' => $therapistId,
        'room_id' => $roomId,
        'service_id' => (int) $serviceIds[0],
        'status' => 'pending',
        'booking_date' => $bookingDate,
        'start_time' => $startTime,
        'end_time' => $endTime,
        'source' => $source,
        'notes' => $notes,
        'created_by' => $_SESSION['user_id'],
    ];

    $bookingId = db_transaction(function () use ($data, $serviceIds) {
        $newId = db_insert('bookings', $data + ['created_at' => now(), 'updated_at' => now()]);
        save_booking_services($newId, $serviceIds);
        return $newId;
    });

    // Kirim notifikasi ke semua staff dan therapist yang dipilih
    $message = "Booking baru {$bookingCode} dari {$customer['name']} pada {$bookingDate}.";
    $staffUsers = fetch_all("SELECT id FROM users WHERE role = 'staff' AND is_active = 1 AND deleted_at IS NULL");
    foreach ($staffUsers as $staff) {
        create_notification($staff['id'], 'Booking Baru', $message, 'booking', $bookingId);
    }
    notify_therapist($therapistId, 'Booking Baru', $message, $bookingId);

    log_audit('create', 'bookings', $bookingId, null, $data);

    json_response([
        'status' => true,
        'message' => 'Booking berhasil dibuat.',
        'data' => find_booking($bookingId),
    ], 201);
}

// ---------------------------------------------------------------------------
// Ubah booking
// PUT api/bookings.php?id=1
// ---------------------------------------------------------------------------
if ($method === 'PUT' && $id && $action === '') {
    $booking = find_booking_row($id);
    if (!$booking) {
        json_error('Booking tidak ditemukan.', 404);
    }

    $input = get_input();
    $errors = validate($input, [
        'customer_id' => 'permit_empty|is_natural_no_zero',
        'booking_date' => 'permit_empty|valid_date',
        'source' => 'permit_empty|in_list[walk_in,whatsapp,phone,online]',
        'therapist_id' => 'permit_empty|is_natural_no_zero',
    ]);
    if ($errors) {
        json_error('Validasi gagal.', 422, $errors);
    }

    $bookingDate = $input['booking_date'] ?? $booking['booking_date'];
    $startTime = $input['start_time'] ?? $booking['start_time'];
    $therapistId = isset($input['therapist_id']) ? (int) $input['therapist_id'] : $booking['therapist_id'];

    // Jika layanan diganti, hitung ulang jam selesai
    $serviceIds = $input['service_ids'] ?? null;
    $servicesChanged = false;
    if ($serviceIds !== null) {
        if (!is_array($serviceIds)) {
            $serviceIds = [$serviceIds];
        }
        $servicesChanged = true;

        $totalDuration = 0;
        foreach ($serviceIds as $serviceId) {
            $service = find_service_row((int) $serviceId);
            if ($service) {
                $totalDuration += $service['duration_minutes'] ?? 60;
            }
        }
        $endTime = date('H:i:s', strtotime($startTime) + $totalDuration * 60);
    } else {
        $endTime = $input['end_time'] ?? $booking['end_time'];
    }

    $scheduleChanged = $therapistId != $booking['therapist_id']
        || $bookingDate != $booking['booking_date']
        || $startTime != $booking['start_time']
        || $servicesChanged;
    if ($therapistId && $scheduleChanged && booking_overlap($therapistId, $bookingDate, $startTime, $endTime, $id)) {
        json_error('Jadwal therapist bentrok pada waktu tersebut.', 400);
    }

    $data = [];
    if (!empty($serviceIds)) {
        $data['service_id'] = (int) $serviceIds[0];
        $data['end_time'] = $endTime;
    }
    if (!empty($input['customer_id'])) {
        $data['customer_id'] = (int) $input['customer_id'];
    }
    if (!empty($input['booking_date'])) {
        $data['booking_date'] = $bookingDate;
    }
    if (!empty($input['start_time'])) {
        $data['start_time'] = $startTime;
    }
    if (!empty($input['source'])) {
        $data['source'] = $input['source'];
    }
    if (isset($input['therapist_id'])) {
        $data['therapist_id'] = $therapistId ?: null;
    }
    if (isset($input['notes'])) {
        $data['notes'] = $input['notes'];
    }
    $data['updated_by'] = $_SESSION['user_id'];

    db_transaction(function () use ($id, $data, $serviceIds) {
        db_update('bookings', $data + ['updated_at' => now()], $id);
        if ($serviceIds) {
            save_booking_services($id, $serviceIds);
        }
    });

    log_audit('update', 'bookings', $id, $booking, $data);

    json_response([
        'status' => true,
        'message' => 'Booking berhasil diupdate.',
        'data' => find_booking($id),
    ]);
}

// ---------------------------------------------------------------------------
// Batalkan booking
// DELETE api/bookings.php?id=1
// ---------------------------------------------------------------------------
if ($method === 'DELETE' && $id) {
    $booking = find_booking_row($id);
    if (!$booking) {
        json_error('Booking tidak ditemukan.', 404);
    }

    if (in_array($booking['status'], ['completed', 'cancelled', 'no_show'])) {
        json_error('Booking dengan status ' . $booking['status'] . ' tidak dapat dibatalkan.', 400);
    }
    if ($_SESSION['user_role'] === 'staff' && $booking['status'] !== 'pending') {
        json_error('Staff hanya dapat membatalkan booking dengan status pending.', 403);
    }

    $txCount = (int) fetch_value('SELECT COUNT(*) FROM transactions WHERE booking_id = ? AND deleted_at IS NULL', [$id]);
    if ($txCount > 0) {
        json_error("Booking tidak dapat dibatalkan karena sudah memiliki {$txCount} transaksi.", 400);
    }
    $ratingCount = (int) fetch_value('SELECT COUNT(*) FROM ratings WHERE booking_id = ?', [$id]);
    if ($ratingCount > 0) {
        json_error("Booking tidak dapat dibatalkan karena sudah memiliki {$ratingCount} rating.", 400);
    }

    db_update('bookings', [
        'status' => 'cancelled',
        'updated_by' => $_SESSION['user_id'],
        'updated_at' => now(),
    ], $id);

    log_audit('delete', 'bookings', $id, $booking, ['status' => 'cancelled']);

    json_response(['status' => true, 'message' => 'Booking berhasil dibatalkan.']);
}

// ---------------------------------------------------------------------------
// Check in
// POST api/bookings.php?id=1&action=checkin
// ---------------------------------------------------------------------------
if ($method === 'POST' && $id && $action === 'checkin') {
    $booking = find_booking_row($id);
    if (!$booking) {
        json_error('Booking tidak ditemukan.', 404);
    }
    if (!in_array($booking['status'], ['confirmed', 'pending'])) {
        json_error('Booking dengan status ' . $booking['status'] . ' tidak dapat di-check in.', 400);
    }
    if (!empty($booking['checked_in_at'])) {
        json_error('Booking sudah di-check in sebelumnya.', 400);
    }

    $checkedInAt = now();
    db_update('bookings', [
        'status' => 'confirmed',
        'checked_in_at' => $checkedInAt,
        'updated_by' => $_SESSION['user_id'],
        'updated_at' => now(),
    ], $id);

    notify_therapist(
        $booking['therapist_id'],
        'Check In Booking',
        "Booking {$booking['booking_code']} sudah check in. Silakan mulai treatment.",
        $id
    );

    log_audit('check_in', 'bookings', $id, $booking, ['status' => 'confirmed', 'checked_in_at' => $checkedInAt]);

    json_response([
        'status' => true,
        'message' => 'Booking berhasil check in.',
        'data' => find_booking($id),
    ]);
}

// ---------------------------------------------------------------------------
// Check out
// POST api/bookings.php?id=1&action=checkout
// ---------------------------------------------------------------------------
if ($method === 'POST' && $id && $action === 'checkout') {
    $booking = find_booking_row($id);
    if (!$booking) {
        json_error('Booking tidak ditemukan.', 404);
    }
    if ($booking['status'] !== 'in_progress') {
        json_error('Booking harus dalam status in_progress untuk check out.', 400);
    }

    $checkedOutAt = now();
    db_update('bookings', [
        'status' => 'awaiting_payment',
        'checked_out_at' => $checkedOutAt,
        'updated_by' => $_SESSION['user_id'],
        'updated_at' => now(),
    ], $id);

    log_audit('check_out', 'bookings', $id, $booking, ['status' => 'awaiting_payment', 'checked_out_at' => $checkedOutAt]);

    json_response([
        'status' => true,
        'message' => 'Booking berhasil check out.',
        'data' => find_booking($id),
    ]);
}

// ---------------------------------------------------------------------------
// Ubah status booking
// PUT api/bookings.php?id=1&action=status
// ---------------------------------------------------------------------------
if ($method === 'PUT' && $id && $action === 'status') {
    $booking = find_booking_row($id);
    if (!$booking) {
        json_error('Booking tidak ditemukan.', 404);
    }

    $input = get_input();
    $errors = validate($input, [
        'status' => 'required|in_list[pending,confirmed,in_progress,awaiting_payment,completed,cancelled,no_show]',
    ]);
    if ($errors) {
        json_error('Validasi gagal.', 422, $errors);
    }

    // Perubahan status yang diperbolehkan
    $allowedTransitions = [
        'pending' => ['confirmed', 'cancelled', 'no_show'],
        'confirmed' => ['in_progress', 'cancelled', 'no_show', 'pending'],
        'in_progress' => ['awaiting_payment', 'cancelled'],
        'awaiting_payment' => ['completed', 'cancelled'],
        'completed' => [],
        'cancelled' => ['pending'],
        'no_show' => ['pending'],
    ];

    $currentStatus = $booking['status'];
    $newStatus = $input['status'];
    if (!in_array($newStatus, $allowedTransitions[$currentStatus] ?? [])) {
        json_error("Perubahan status dari '{$currentStatus}' ke '{$newStatus}' tidak diperbolehkan.", 400);
    }

    db_update('bookings', [
        'status' => $newStatus,
        'updated_by' => $_SESSION['user_id'],
        'updated_at' => now(),
    ], $id);

    if ($newStatus === 'completed' && $booking['customer_id']) {
        db_query('UPDATE customers SET total_visits = total_visits + 1 WHERE id = ? AND deleted_at IS NULL', [$booking['customer_id']]);
    }

    log_audit('update_status', 'bookings', $id, $booking, ['status' => $newStatus]);

    json_response([
        'status' => true,
        'message' => 'Status booking berhasil diupdate.',
        'data' => find_booking($id),
    ]);
}

not_found_route();
