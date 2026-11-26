<?php
// Portal therapist: jadwal, booking, rating, dan performa milik therapist yang login.
require_once __DIR__ . '/../includes/init.php';

require_login(['therapist']);

$therapistId = $_SESSION['therapist_id'] ?? null;
if (!$therapistId) {
    json_error('Akun Anda tidak terhubung ke therapist.', 403);
}

// GET api/therapist.php?action=my-schedule
if ($method === 'GET' && $action === 'my-schedule') {
    $sql = booking_query() . " AND bookings.therapist_id = ? AND bookings.status NOT IN ('cancelled', 'no_show')";
    $params = [$therapistId];
    if (get_param('start_date')) {
        $sql .= ' AND bookings.booking_date >= ?';
        $params[] = get_param('start_date');
    }
    if (get_param('end_date')) {
        $sql .= ' AND bookings.booking_date <= ?';
        $params[] = get_param('end_date');
    }
    $sql .= ' ORDER BY bookings.booking_date ASC, bookings.start_time ASC';

    $data = [];
    foreach (fetch_all($sql, $params) as $b) {
        $data[] = [
            'id' => $b['id'],
            'booking_date' => $b['booking_date'],
            'start_time' => $b['start_time'],
            'end_time' => $b['end_time'],
            'status' => $b['status'],
            'customer_name' => $b['customer_name'],
            'service_name' => $b['service_name'],
        ];
    }

    json_response([
        'status' => true,
        'message' => 'My schedule retrieved successfully.',
        'data' => $data,
    ]);
}

// GET api/therapist.php?action=my-bookings
if ($method === 'GET' && $action === 'my-bookings') {
    $sql = booking_query() . ' AND bookings.therapist_id = ?';
    $params = [$therapistId];

    $filters = [
        'date' => 'bookings.booking_date = ?',
        'status' => 'bookings.status = ?',
        'date_from' => 'bookings.booking_date >= ?',
        'date_to' => 'bookings.booking_date <= ?',
    ];
    foreach ($filters as $key => $condition) {
        if (get_param($key)) {
            $sql .= " AND $condition";
            $params[] = get_param($key);
        }
    }

    $result = paginate($sql, $params, 'bookings.booking_date DESC, bookings.start_time DESC', get_param('page') ?? 1, 20);

    json_response([
        'status' => true,
        'message' => 'Daftar booking therapist berhasil diambil.',
        'data' => $result['data'],
        'pagination' => [
            'current_page' => $result['current_page'],
            'total_pages' => $result['total_pages'],
            'per_page' => $result['per_page'],
            'total' => $result['total'],
        ],
    ]);
}

// GET api/therapist.php?action=my-ratings
if ($method === 'GET' && $action === 'my-ratings') {
    $sql = 'SELECT ratings.*, customers.name AS customer_name, therapists.name AS therapist_name
            FROM ratings
            LEFT JOIN customers ON customers.id = ratings.customer_id
            LEFT JOIN therapists ON therapists.id = ratings.therapist_id
            WHERE ratings.therapist_id = ?';

    $result = paginate($sql, [$therapistId], 'rated_at DESC', get_param('page') ?? 1, 20);

    json_response([
        'status' => true,
        'message' => 'Daftar rating therapist berhasil diambil.',
        'data' => $result['data'],
        'pagination' => [
            'current_page' => $result['current_page'],
            'total_pages' => $result['total_pages'],
            'per_page' => $result['per_page'],
            'total' => $result['total'],
        ],
    ]);
}

// GET api/therapist.php?action=my-performance
if ($method === 'GET' && $action === 'my-performance') {
    $completedBookings = (int) fetch_value(
        "SELECT COUNT(*) FROM bookings WHERE therapist_id = ? AND status = 'completed' AND deleted_at IS NULL",
        [$therapistId]
    );
    $totalBookings = (int) fetch_value(
        "SELECT COUNT(*) FROM bookings WHERE therapist_id = ? AND status NOT IN ('cancelled', 'no_show') AND deleted_at IS NULL",
        [$therapistId]
    );
    $completionRate = $totalBookings > 0 ? round(($completedBookings / $totalBookings) * 100, 0) : 0;

    $totalMinutes = (float) fetch_value(
        "SELECT SUM(TIME_TO_SEC(TIMEDIFF(end_time, start_time)) / 60) FROM bookings
         WHERE therapist_id = ? AND status = 'completed' AND deleted_at IS NULL",
        [$therapistId]
    );
    $totalRevenue = (float) fetch_value(
        "SELECT SUM(net_revenue) FROM transactions
         WHERE therapist_id = ? AND payment_status = 'paid' AND deleted_at IS NULL",
        [$therapistId]
    );
    $totalRatings = (int) fetch_value('SELECT COUNT(*) FROM ratings WHERE therapist_id = ?', [$therapistId]);

    // Data 4 minggu terakhir
    $weeks = [];
    for ($i = 3; $i >= 0; $i--) {
        $weekStart = date('Y-m-d', strtotime("monday this week -{$i} weeks"));
        $weekEnd = date('Y-m-d', strtotime("sunday this week -{$i} weeks"));

        $week = fetch_one(
            "SELECT COUNT(*) AS total_services,
                    SUM(TIME_TO_SEC(TIMEDIFF(end_time, start_time)) / 60) AS total_minutes
             FROM bookings
             WHERE therapist_id = ? AND status = 'completed' AND deleted_at IS NULL
               AND booking_date >= ? AND booking_date <= ?",
            [$therapistId, $weekStart, $weekEnd]
        );
        $revenue = (float) fetch_value(
            "SELECT SUM(net_revenue) FROM transactions
             WHERE therapist_id = ? AND payment_status = 'paid' AND deleted_at IS NULL
               AND created_at >= ? AND created_at <= ?",
            [$therapistId, $weekStart . ' 00:00:00', $weekEnd . ' 23:59:59']
        );

        $weeks[] = [
            'label' => date('d M', strtotime($weekStart)) . ' - ' . date('d M', strtotime($weekEnd)),
            'total_services' => (int) $week['total_services'],
            'total_hours' => round((float) $week['total_minutes'] / 60, 1),
            'revenue' => $revenue,
        ];
    }

    json_response([
        'status' => true,
        'message' => 'My performance retrieved successfully.',
        'data' => [
            'therapist_id' => (int) $therapistId,
            'services_handled' => $completedBookings,
            'hours_worked' => round($totalMinutes / 60, 1),
            'revenue_generated' => $totalRevenue,
            'avg_rating' => round(therapist_average_rating($therapistId), 1),
            'total_ratings' => $totalRatings,
            'completion_rate' => $completionRate,
            'weekly_data' => $weeks,
        ],
    ]);
}

not_found_route();
