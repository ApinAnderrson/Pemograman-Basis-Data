<?php
// Transaksi pembayaran.
require_once __DIR__ . '/../includes/init.php';

require_login(['owner', 'staff']);

// Hitung pajak, total, komisi therapist, dan pendapatan bersih.
function calculate_payment($subtotal, $discount, $therapistId)
{
    $afterDiscount = max(0, $subtotal - $discount);

    $taxAmount = 0;
    $taxRate = (float) get_setting('tax_rate', '0');
    if (get_setting('tax_enabled', '0') === '1' && $taxRate > 0) {
        $taxAmount = round($afterDiscount * $taxRate / 100, 2);
    }
    $totalAmount = $afterDiscount + $taxAmount;

    $commissionAmount = 0;
    $netRevenue = $totalAmount;
    if ($therapistId) {
        $therapist = fetch_one('SELECT commission_rate FROM therapists WHERE id = ? AND deleted_at IS NULL', [$therapistId]);
        if ($therapist) {
            $commissionAmount = round($afterDiscount * (float) $therapist['commission_rate'] / 100, 2);
            $netRevenue = round($totalAmount - $taxAmount - $commissionAmount, 2);
        }
    }

    return [
        'tax_amount' => $taxAmount,
        'total_amount' => $totalAmount,
        'commission_amount' => $commissionAmount,
        'net_revenue' => $netRevenue,
    ];
}

// ---------------------------------------------------------------------------
// Detail transaksi
// GET api/transactions.php?id=1
// ---------------------------------------------------------------------------
if ($method === 'GET' && $id) {
    $transaction = find_transaction($id);
    if (!$transaction) {
        json_error('Transaksi tidak ditemukan.', 404);
    }
    json_response(['status' => true, 'data' => $transaction]);
}

// ---------------------------------------------------------------------------
// Daftar transaksi
// GET api/transactions.php
// ---------------------------------------------------------------------------
if ($method === 'GET') {
    $sql = transaction_query();
    $params = [];

    if (get_param('date_from')) {
        $sql .= ' AND transactions.created_at >= ?';
        $params[] = get_param('date_from') . ' 00:00:00';
    }
    if (get_param('date_to')) {
        $sql .= ' AND transactions.created_at <= ?';
        $params[] = get_param('date_to') . ' 23:59:59';
    }

    $filters = ['payment_status', 'payment_method', 'booking_id', 'therapist_id', 'staff_id'];
    foreach ($filters as $filter) {
        if (get_param($filter)) {
            $sql .= " AND transactions.$filter = ?";
            $params[] = get_param($filter);
        }
    }

    $search = get_param('search');
    if ($search) {
        $sql .= " AND (transactions.transaction_code LIKE ? ESCAPE '!' OR customers.name LIKE ? ESCAPE '!')";
        $params[] = like_value($search);
        $params[] = like_value($search);
    }

    $result = paginate($sql, $params, 'transactions.created_at DESC', get_param('page') ?? 1, 20);

    json_response([
        'status' => true,
        'message' => 'Daftar transaksi berhasil diambil.',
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
// Bayar booking (buat transaksi dari booking)
// POST api/transactions.php?action=from-booking
// ---------------------------------------------------------------------------
if ($method === 'POST' && $action === 'from-booking') {
    $input = get_input();
    $errors = validate($input, [
        'booking_id' => 'required|is_natural_no_zero',
        'payment_method' => 'required|in_list[cash,transfer,qris,card,other]',
        'discount' => 'permit_empty|decimal|greater_than_equal_to[0]',
    ]);
    if ($errors) {
        json_error('Validasi gagal.', 422, $errors);
    }

    $bookingId = (int) $input['booking_id'];
    $paymentMethod = $input['payment_method'];
    $discount = (float) ($input['discount'] ?? 0);

    db()->beginTransaction();

    // Kunci baris booking supaya tidak dibayar dua kali secara bersamaan
    db_query('SELECT id FROM bookings WHERE id = ? FOR UPDATE', [$bookingId])->closeCursor();

    $booking = find_booking($bookingId);
    if (!$booking) {
        json_error('Booking tidak ditemukan.', 404);
    }
    if (!in_array($booking['status'], ['completed', 'awaiting_payment'])) {
        json_error('Transaksi hanya bisa dibuat dari booking yang sudah selesai (awaiting_payment).', 400);
    }
    if (fetch_one('SELECT id FROM transactions WHERE booking_id = ? AND deleted_at IS NULL LIMIT 1', [$bookingId])) {
        json_error('Transaksi untuk booking ini sudah ada.', 400);
    }

    // Harga dari semua layanan booking (booking lama hanya punya satu layanan)
    $subtotal = !empty($booking['service_ids'])
        ? (float) $booking['total_price']
        : (float) ($booking['service_price'] ?? 0);

    $data = [
        'transaction_code' => generate_transaction_code(),
        'booking_id' => $bookingId,
        'customer_id' => $booking['customer_id'],
        'staff_id' => $_SESSION['user_id'],
        'therapist_id' => $booking['therapist_id'],
        'service_id' => $booking['service_id'],
        'subtotal' => $subtotal,
        'discount' => $discount,
        'payment_method' => $paymentMethod,
        'payment_status' => 'paid',
        'paid_at' => now(),
        'created_by' => $_SESSION['user_id'],
    ];
    $data += calculate_payment($subtotal, $discount, $booking['therapist_id']);

    $transactionId = db_insert('transactions', $data + ['created_at' => now(), 'updated_at' => now()]);
    log_audit('create', 'transactions', $transactionId, null, $data);

    // Setelah dibayar, booking menjadi selesai
    if ($booking['status'] === 'awaiting_payment') {
        db_update('bookings', [
            'status' => 'completed',
            'updated_by' => $_SESSION['user_id'],
            'updated_at' => now(),
        ], $bookingId);
        log_audit('update_status', 'bookings', $bookingId, ['status' => 'awaiting_payment'], ['status' => 'completed']);

        if ($booking['customer_id']) {
            db_query('UPDATE customers SET total_visits = total_visits + 1 WHERE id = ? AND deleted_at IS NULL', [$booking['customer_id']]);
        }
    }

    db()->commit();

    json_response([
        'status' => true,
        'message' => 'Transaksi berhasil dibuat.',
        'data' => find_transaction($transactionId),
    ], 201);
}

// ---------------------------------------------------------------------------
// Transaksi manual tanpa booking
// POST api/transactions.php?action=manual
// ---------------------------------------------------------------------------
if ($method === 'POST' && $action === 'manual') {
    $input = get_input();
    $errors = validate($input, [
        'customer_id' => 'required|is_natural_no_zero',
        'therapist_id' => 'permit_empty|is_natural_no_zero',
        'service_id' => 'required|is_natural_no_zero',
        'payment_method' => 'required|in_list[cash,transfer,qris,card,other]',
        'total_amount' => 'required|decimal|greater_than_equal_to[0]',
        'discount' => 'permit_empty|decimal|greater_than_equal_to[0]',
    ]);
    if ($errors) {
        json_error('Validasi gagal.', 422, $errors);
    }

    $customerId = (int) $input['customer_id'];
    $therapistId = !empty($input['therapist_id']) ? (int) $input['therapist_id'] : null;
    $serviceId = (int) $input['service_id'];
    $subtotal = (float) $input['total_amount'];
    $discount = (float) ($input['discount'] ?? 0);

    if (!fetch_one('SELECT id FROM customers WHERE id = ? AND deleted_at IS NULL', [$customerId])) {
        json_error('Customer tidak ditemukan.', 404);
    }
    if (!fetch_one('SELECT id FROM services WHERE id = ? AND deleted_at IS NULL', [$serviceId])) {
        json_error('Layanan tidak ditemukan.', 404);
    }
    if ($therapistId && !fetch_one('SELECT id FROM therapists WHERE id = ? AND deleted_at IS NULL', [$therapistId])) {
        json_error('Therapist tidak ditemukan.', 404);
    }

    $data = [
        'transaction_code' => generate_transaction_code(),
        'booking_id' => null,
        'customer_id' => $customerId,
        'staff_id' => $_SESSION['user_id'],
        'therapist_id' => $therapistId,
        'service_id' => $serviceId,
        'subtotal' => $subtotal,
        'discount' => $discount,
        'payment_method' => $input['payment_method'],
        'payment_status' => 'paid',
        'paid_at' => now(),
        'created_by' => $_SESSION['user_id'],
    ];
    $data += calculate_payment($subtotal, $discount, $therapistId);

    $transactionId = db_insert('transactions', $data + ['created_at' => now(), 'updated_at' => now()]);
    log_audit('manual_create', 'transactions', $transactionId, null, $data);

    json_response([
        'status' => true,
        'message' => 'Transaksi manual berhasil dibuat.',
        'data' => find_transaction($transactionId),
    ], 201);
}

// ---------------------------------------------------------------------------
// Ubah diskon / metode pembayaran
// PUT api/transactions.php?id=1
// ---------------------------------------------------------------------------
if ($method === 'PUT' && $id) {
    $transaction = fetch_one('SELECT * FROM transactions WHERE id = ? AND deleted_at IS NULL', [$id]);
    if (!$transaction) {
        json_error('Transaksi tidak ditemukan.', 404);
    }

    $input = get_input();
    $errors = validate($input, [
        'discount' => 'permit_empty|decimal|greater_than_equal_to[0]',
        'payment_method' => 'permit_empty|in_list[cash,transfer,qris,card,other]',
    ]);
    if ($errors) {
        json_error('Validasi gagal.', 422, $errors);
    }

    $data = [];
    if (isset($input['discount'])) {
        $discount = (float) $input['discount'];
        $data['discount'] = $discount;
        $data += calculate_payment((float) $transaction['subtotal'], $discount, $transaction['therapist_id']);
    }
    if (isset($input['payment_method'])) {
        $data['payment_method'] = $input['payment_method'];
    }
    if (!$data) {
        json_error('Tidak ada data yang diupdate.', 400);
    }

    db_update('transactions', $data + ['updated_at' => now()], $id);
    log_audit('update', 'transactions', $id, $transaction, $data);

    json_response([
        'status' => true,
        'message' => 'Transaksi berhasil diupdate.',
        'data' => find_transaction($id),
    ]);
}

// ---------------------------------------------------------------------------
// Refund transaksi (hanya owner)
// DELETE api/transactions.php?id=1
// ---------------------------------------------------------------------------
if ($method === 'DELETE' && $id) {
    if ($_SESSION['user_role'] !== 'owner') {
        json_error('Hanya owner yang dapat menghapus transaksi.', 403);
    }

    $transaction = fetch_one('SELECT * FROM transactions WHERE id = ? AND deleted_at IS NULL', [$id]);
    if (!$transaction) {
        json_error('Transaksi tidak ditemukan.', 404);
    }
    if ($transaction['payment_status'] === 'refunded') {
        json_error('Transaksi sudah di-refund.', 400);
    }

    db_update('transactions', ['payment_status' => 'refunded', 'updated_at' => now()], $id);
    log_audit('delete', 'transactions', $id, $transaction, ['payment_status' => 'refunded']);

    json_response(['status' => true, 'message' => 'Transaksi berhasil di-refund.']);
}

not_found_route();
