<?php
// Data ringkasan untuk dashboard owner.
require_once __DIR__ . '/../includes/init.php';

require_login(['owner']);

// GET api/dashboard.php?action=summary
if ($method === 'GET' && $action === 'summary') {
    $today = date('Y-m-d');

    $revenue = fetch_one(
        "SELECT COALESCE(SUM(total_amount), 0) AS total_revenue, COUNT(*) AS total_transactions
         FROM transactions
         WHERE payment_status = 'paid' AND DATE(paid_at) = ? AND deleted_at IS NULL",
        [$today]
    );
    $activeBookings = (int) fetch_value(
        "SELECT COUNT(*) FROM bookings
         WHERE booking_date = ? AND status IN ('confirmed', 'in_progress') AND deleted_at IS NULL",
        [$today]
    );
    $pendingBookings = (int) fetch_value(
        "SELECT COUNT(*) FROM bookings WHERE booking_date = ? AND status = 'pending' AND deleted_at IS NULL",
        [$today]
    );
    $totalCustomers = (int) fetch_value('SELECT COUNT(*) FROM customers WHERE deleted_at IS NULL');
    $activeTherapists = (int) fetch_value("SELECT COUNT(*) FROM therapists WHERE status = 'active' AND deleted_at IS NULL");

    json_response([
        'status' => true,
        'message' => 'Dashboard summary retrieved.',
        'data' => [
            'total_revenue' => (float) $revenue['total_revenue'],
            'total_transactions' => (int) $revenue['total_transactions'],
            'active_bookings' => $activeBookings,
            'total_customers' => $totalCustomers,
            'active_therapists' => $activeTherapists,
            'pending_bookings' => $pendingBookings,
        ],
    ]);
}

// GET api/dashboard.php?action=revenue-chart&period=daily|weekly|monthly
if ($method === 'GET' && $action === 'revenue-chart') {
    $period = get_param('period') ?? 'daily';
    $sql = "SELECT COALESCE(SUM(total_amount), 0) AS gross, COALESCE(SUM(net_revenue), 0) AS net
            FROM transactions WHERE payment_status = 'paid' AND deleted_at IS NULL";
    $data = [];

    if ($period === 'daily') {
        // 7 hari terakhir
        for ($i = 6; $i >= 0; $i--) {
            $date = date('Y-m-d', strtotime("-{$i} days"));
            $row = fetch_one("$sql AND DATE(paid_at) = ?", [$date]);
            $data[] = [
                'label' => date('d M', strtotime($date)),
                'gross_revenue' => (float) $row['gross'],
                'net_revenue' => (float) $row['net'],
            ];
        }
    } elseif ($period === 'weekly') {
        // 4 minggu terakhir
        for ($i = 3; $i >= 0; $i--) {
            $weekStart = date('Y-m-d', strtotime("monday this week -{$i} weeks"));
            $weekEnd = date('Y-m-d', strtotime("sunday this week -{$i} weeks"));
            $row = fetch_one("$sql AND DATE(paid_at) >= ? AND DATE(paid_at) <= ?", [$weekStart, $weekEnd]);
            $data[] = [
                'label' => date('d M', strtotime($weekStart)) . ' - ' . date('d M', strtotime($weekEnd)),
                'gross_revenue' => (float) $row['gross'],
                'net_revenue' => (float) $row['net'],
            ];
        }
    } elseif ($period === 'monthly') {
        // 12 bulan terakhir
        for ($i = 11; $i >= 0; $i--) {
            $month = date('Y-m', strtotime("-{$i} months"));
            $row = fetch_one("$sql AND DATE_FORMAT(paid_at, '%Y-%m') = ?", [$month]);
            $data[] = [
                'label' => date('M Y', strtotime($month)),
                'gross_revenue' => (float) $row['gross'],
                'net_revenue' => (float) $row['net'],
            ];
        }
    }

    json_response(['status' => true, 'message' => 'Revenue chart data retrieved.', 'data' => $data]);
}

// GET api/dashboard.php?action=booking-stats
if ($method === 'GET' && $action === 'booking-stats') {
    $startDate = get_param('start_date') ?? date('Y-m-d');
    $endDate = get_param('end_date') ?? date('Y-m-d');

    $byStatus = array_fill_keys(['pending', 'confirmed', 'in_progress', 'completed', 'cancelled', 'no_show', 'awaiting_payment'], 0);
    $bySource = array_fill_keys(['walk_in', 'whatsapp', 'phone', 'online'], 0);

    $rows = fetch_all(
        'SELECT status, source, COUNT(*) AS total FROM bookings
         WHERE booking_date >= ? AND booking_date <= ? AND deleted_at IS NULL
         GROUP BY status, source',
        [$startDate, $endDate]
    );
    foreach ($rows as $row) {
        if (isset($byStatus[$row['status']])) {
            $byStatus[$row['status']] += (int) $row['total'];
        }
        if (isset($bySource[$row['source']])) {
            $bySource[$row['source']] += (int) $row['total'];
        }
    }

    json_response([
        'status' => true,
        'message' => 'Booking stats retrieved.',
        'data' => ['by_status' => $byStatus, 'by_source' => $bySource],
    ]);
}

// GET api/dashboard.php?action=popular-services
if ($method === 'GET' && $action === 'popular-services') {
    $rows = fetch_all(
        'SELECT services.id, services.name, COUNT(bookings.id) AS booking_count
         FROM bookings
         LEFT JOIN services ON services.id = bookings.service_id
         WHERE bookings.booking_date >= ? AND bookings.booking_date <= ?
           AND bookings.deleted_at IS NULL AND bookings.service_id IS NOT NULL
         GROUP BY services.id, services.name
         ORDER BY booking_count DESC
         LIMIT 5',
        [date('Y-m-01'), date('Y-m-t')]
    );

    json_response(['status' => true, 'message' => 'Popular services retrieved.', 'data' => $rows]);
}

not_found_route();
