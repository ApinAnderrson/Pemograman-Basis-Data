<?php
// Query SELECT yang dipakai di beberapa file api/.

// Booking beserta nama customer, layanan, therapist, dan ruangan.
// Tambahkan kondisi sendiri setelah "WHERE bookings.deleted_at IS NULL".
function booking_query()
{
    return "SELECT bookings.*, customers.name AS customer_name, customers.phone AS customer_phone,
            services.name AS service_name, services.duration_minutes AS service_duration, services.price AS service_price,
            therapists.name AS therapist_name, rooms.name AS room_name,
            (SELECT GROUP_CONCAT(bs.service_id) FROM booking_services bs WHERE bs.booking_id = bookings.id) AS service_ids,
            (SELECT GROUP_CONCAT(s2.name SEPARATOR ', ') FROM booking_services bs2 LEFT JOIN services s2 ON s2.id = bs2.service_id WHERE bs2.booking_id = bookings.id) AS service_names,
            (SELECT COALESCE(SUM(s3.duration_minutes), 0) FROM booking_services bs3 LEFT JOIN services s3 ON s3.id = bs3.service_id WHERE bs3.booking_id = bookings.id) AS total_duration,
            (SELECT COALESCE(SUM(s4.price), 0) FROM booking_services bs4 LEFT JOIN services s4 ON s4.id = bs4.service_id WHERE bs4.booking_id = bookings.id) AS total_price
        FROM bookings
        LEFT JOIN customers ON customers.id = bookings.customer_id
        LEFT JOIN services ON services.id = bookings.service_id
        LEFT JOIN therapists ON therapists.id = bookings.therapist_id
        LEFT JOIN rooms ON rooms.id = bookings.room_id
        WHERE bookings.deleted_at IS NULL";
}

// Transaksi beserta nama customer, layanan, therapist, dan staff.
function transaction_query()
{
    return "SELECT transactions.*, customers.name AS customer_name,
            services.name AS service_name, therapists.name AS therapist_name,
            therapists.commission_rate, staff.full_name AS staff_name
        FROM transactions
        LEFT JOIN customers ON customers.id = transactions.customer_id
        LEFT JOIN services ON services.id = transactions.service_id
        LEFT JOIN therapists ON therapists.id = transactions.therapist_id
        LEFT JOIN users AS staff ON staff.id = transactions.staff_id
        WHERE transactions.deleted_at IS NULL";
}

function find_booking($id)
{
    return fetch_one(booking_query() . ' AND bookings.id = ?', [$id]);
}

function find_transaction($id)
{
    return fetch_one(transaction_query() . ' AND transactions.id = ?', [$id]);
}

// Layanan yang dipilih pada sebuah booking.
function booking_services($bookingId)
{
    return fetch_all(
        'SELECT booking_services.*, services.name AS service_name, services.duration_minutes, services.price
         FROM booking_services
         LEFT JOIN services ON services.id = booking_services.service_id
         WHERE booking_id = ?',
        [$bookingId]
    );
}

// Simpan ulang daftar layanan sebuah booking.
function save_booking_services($bookingId, $serviceIds)
{
    db_transaction(function () use ($bookingId, $serviceIds) {
        db_query('DELETE FROM booking_services WHERE booking_id = ?', [$bookingId]);
        foreach (array_unique($serviceIds) as $serviceId) {
            if (!ctype_digit((string) $serviceId) || (int) $serviceId <= 0) {
                throw new InvalidArgumentException('Layanan booking tidak valid.');
            }
            db_insert('booking_services', [
                'booking_id' => $bookingId,
                'service_id' => (int) $serviceId,
                'created_at' => now(),
            ]);
        }
    });
}

// Kode booking: BK-20250101-0001
function generate_booking_code($date)
{
    $prefix = 'BK-' . str_replace('-', '', $date) . '-';
    $last = fetch_one(
        "SELECT booking_code FROM bookings WHERE booking_code LIKE ? ESCAPE '!' AND deleted_at IS NULL ORDER BY id DESC LIMIT 1",
        [like_value($prefix, 'after')]
    );

    $next = 1;
    if ($last) {
        $next = (int) substr(strrchr($last['booking_code'], '-'), 1) + 1;
    }
    return $prefix . str_pad($next, 4, '0', STR_PAD_LEFT);
}

// Kode transaksi: TX-20250101-0001
function generate_transaction_code()
{
    $prefix = 'TX-' . date('Ymd') . '-';
    $last = fetch_one(
        "SELECT transaction_code FROM transactions WHERE transaction_code LIKE ? ESCAPE '!' AND deleted_at IS NULL ORDER BY id DESC LIMIT 1",
        [like_value($prefix, 'after')]
    );

    $next = 1;
    if ($last) {
        $next = (int) substr(strrchr($last['transaction_code'], '-'), 1) + 1;
    }
    return $prefix . str_pad($next, 4, '0', STR_PAD_LEFT);
}

// Cek apakah jadwal therapist bentrok dengan booking lain.
function booking_overlap($therapistId, $date, $startTime, $endTime, $excludeId = null)
{
    if (empty($endTime)) {
        return false;
    }

    $sql = "SELECT COUNT(*) FROM bookings
            WHERE deleted_at IS NULL AND therapist_id = ? AND booking_date = ?
              AND end_time IS NOT NULL
              AND status NOT IN ('cancelled', 'no_show', 'awaiting_payment', 'completed')
              AND start_time < ? AND end_time > ?";
    $params = [$therapistId, $date, $endTime, $startTime];
    if ($excludeId) {
        $sql .= ' AND id != ?';
        $params[] = $excludeId;
    }
    return (int) fetch_value($sql, $params) > 0;
}

// Akun user milik seorang therapist (untuk kirim notifikasi).
function therapist_user($therapistId)
{
    return fetch_one(
        'SELECT * FROM users WHERE therapist_id = ? AND is_active = 1 AND deleted_at IS NULL LIMIT 1',
        [$therapistId]
    );
}

function therapist_average_rating($therapistId)
{
    return (float) fetch_value('SELECT AVG(rating) FROM ratings WHERE therapist_id = ?', [$therapistId]);
}

// Hitung pajak, total, komisi terapis, dan pendapatan bersih sebuah transaksi.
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
        $rate = fetch_value('SELECT commission_rate FROM therapists WHERE id = ? AND deleted_at IS NULL', [$therapistId]);
        if ($rate !== false) {
            $commissionAmount = round($afterDiscount * (float) $rate / 100, 2);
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
