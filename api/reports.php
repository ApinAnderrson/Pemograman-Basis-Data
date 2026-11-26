<?php
// Laporan revenue, transaksi, dan kinerja therapist (owner).
require_once __DIR__ . '/../includes/init.php';

require_login(['owner']);

// Total transaksi lunas pada rentang tanggal tertentu.
function revenue_between($startDate, $endDate)
{
    return fetch_one(
        "SELECT COALESCE(SUM(total_amount), 0) AS gross, COALESCE(SUM(net_revenue), 0) AS net,
                COALESCE(SUM(commission_amount), 0) AS commission, COALESCE(SUM(tax_amount), 0) AS tax,
                COUNT(*) AS tx_count
         FROM transactions
         WHERE payment_status = 'paid' AND deleted_at IS NULL
           AND DATE(paid_at) >= ? AND DATE(paid_at) <= ?",
        [$startDate, $endDate]
    );
}

function revenue_point($label, $row)
{
    return [
        'label' => $label,
        'gross_revenue' => (float) $row['gross'],
        'net_revenue' => (float) $row['net'],
        'commission' => (float) $row['commission'],
        'tax' => (float) $row['tax'],
        'transaction_count' => (int) $row['tx_count'],
    ];
}

// ---------------------------------------------------------------------------
// GET api/reports.php?action=revenue
// ---------------------------------------------------------------------------
if ($method === 'GET' && $action === 'revenue') {
    $startDate = get_param('start_date') ?? date('Y-m-01');
    $endDate = get_param('end_date') ?? date('Y-m-d');
    $period = get_param('period') ?? 'daily';

    $summary = revenue_between($startDate, $endDate);

    // Data per hari / minggu / bulan
    $dataPoints = [];
    $current = strtotime($startDate);
    $end = strtotime($endDate);
    if (!in_array($period, ['daily', 'weekly', 'monthly'])) {
        $current = $end + 1;
    }

    while ($current <= $end) {
        if ($period === 'daily') {
            $day = date('Y-m-d', $current);
            $dataPoints[] = revenue_point(date('d M Y', $current), revenue_between($day, $day));
            $current = strtotime('+1 day', $current);
        } elseif ($period === 'weekly') {
            $weekStart = date('Y-m-d', $current);
            $weekEnd = date('Y-m-d', min(strtotime('+6 days', $current), $end));
            $label = date('d M', $current) . ' - ' . date('d M', strtotime($weekEnd));
            $dataPoints[] = revenue_point($label, revenue_between($weekStart, $weekEnd));
            $current = strtotime('+7 days', $current);
        } else {
            $monthStart = date('Y-m-01', $current);
            $monthEnd = date('Y-m-t', $current);
            $dataPoints[] = revenue_point(date('M Y', $current), revenue_between($monthStart, $monthEnd));
            $current = strtotime('+1 month', $current);
        }
    }

    $result = [
        'summary' => [
            'total_gross' => (float) $summary['gross'],
            'total_net' => (float) $summary['net'],
            'total_commission' => (float) $summary['commission'],
            'total_tax' => (float) $summary['tax'],
            'transaction_count' => (int) $summary['tx_count'],
        ],
        'data' => $dataPoints,
    ];

    // Perbandingan dengan periode sebelumnya (hanya mode bulanan, lebih dari 1 bulan)
    if ($period === 'monthly' && date('Y-m', strtotime($startDate)) !== date('Y-m', strtotime($endDate))) {
        $daysDiff = (strtotime($endDate) - strtotime($startDate)) / 86400 + 1;
        $prevEnd = date('Y-m-d', strtotime('-1 day', strtotime($startDate)));
        $prevStart = date('Y-m-d', strtotime("-{$daysDiff} days", strtotime($startDate)));

        $currentRow = $summary;
        $prevRow = revenue_between($prevStart, $prevEnd);

        $result['comparison'] = [
            'current_period' => [
                'start_date' => $startDate,
                'end_date' => $endDate,
                'gross' => (float) $currentRow['gross'],
                'net' => (float) $currentRow['net'],
            ],
            'previous_period' => [
                'start_date' => $prevStart,
                'end_date' => $prevEnd,
                'gross' => (float) $prevRow['gross'],
                'net' => (float) $prevRow['net'],
            ],
            'change' => [
                'gross' => $prevRow['gross'] > 0
                    ? round(((float) $currentRow['gross'] - (float) $prevRow['gross']) / (float) $prevRow['gross'] * 100, 2)
                    : null,
                'net' => $prevRow['net'] > 0
                    ? round(((float) $currentRow['net'] - (float) $prevRow['net']) / (float) $prevRow['net'] * 100, 2)
                    : null,
            ],
        ];
    }

    json_response(['status' => true, 'message' => 'Revenue report retrieved.', 'data' => $result]);
}

// ---------------------------------------------------------------------------
// GET api/reports.php?action=transactions
// ---------------------------------------------------------------------------
if ($method === 'GET' && $action === 'transactions') {
    $page = max(1, (int) (get_param('page') ?? 1));
    $perPage = min(100, max(1, (int) (get_param('per_page') ?? 15)));

    $where = 'transactions.deleted_at IS NULL';
    $params = [];
    if (get_param('start_date')) {
        $where .= ' AND DATE(transactions.paid_at) >= ?';
        $params[] = get_param('start_date');
    }
    if (get_param('end_date')) {
        $where .= ' AND DATE(transactions.paid_at) <= ?';
        $params[] = get_param('end_date');
    }
    if (get_param('status')) {
        $where .= ' AND transactions.payment_status = ?';
        $params[] = get_param('status');
    }
    if (get_param('payment_method')) {
        $where .= ' AND transactions.payment_method = ?';
        $params[] = get_param('payment_method');
    }

    $summary = fetch_one(
        "SELECT COALESCE(SUM(total_amount), 0) AS total, COALESCE(AVG(total_amount), 0) AS average,
                COALESCE(MIN(total_amount), 0) AS min_amount, COALESCE(MAX(total_amount), 0) AS max_amount,
                COALESCE(SUM(tax_amount), 0) AS total_tax, COUNT(*) AS count
         FROM transactions WHERE $where",
        $params
    );

    $offset = ($page - 1) * $perPage;
    $rows = fetch_all(
        "SELECT transactions.*, customers.name AS customer_name, services.name AS service_name,
                therapists.name AS therapist_name, staff.full_name AS staff_name
         FROM transactions
         LEFT JOIN customers ON customers.id = transactions.customer_id
         LEFT JOIN services ON services.id = transactions.service_id
         LEFT JOIN therapists ON therapists.id = transactions.therapist_id
         LEFT JOIN users AS staff ON staff.id = transactions.staff_id
         WHERE $where
         ORDER BY transactions.paid_at DESC
         LIMIT $perPage OFFSET $offset",
        $params
    );

    $count = (int) $summary['count'];
    json_response([
        'status' => true,
        'message' => 'Transaction report retrieved.',
        'data' => [
            'summary' => [
                'total' => (float) $summary['total'],
                'average' => (float) $summary['average'],
                'min' => (float) $summary['min_amount'],
                'max' => (float) $summary['max_amount'],
                'total_tax' => (float) $summary['total_tax'],
                'count' => $count,
            ],
            'transactions' => $rows,
            'pagination' => [
                'page' => $page,
                'per_page' => $perPage,
                'total' => $count,
                'total_pages' => (int) ceil($count / $perPage),
            ],
        ],
    ]);
}

// ---------------------------------------------------------------------------
// GET api/reports.php?action=therapist-performance
// ---------------------------------------------------------------------------
if ($method === 'GET' && $action === 'therapist-performance') {
    $startDate = get_param('start_date') ?? date('Y-m-01');
    $endDate = get_param('end_date') ?? date('Y-m-d');

    $sql = 'SELECT id, name, specialty, commission_rate FROM therapists WHERE deleted_at IS NULL';
    $params = [];
    if (get_param('therapist_id')) {
        $sql .= ' AND id = ?';
        $params[] = get_param('therapist_id');
    }

    $performance = [];
    foreach (fetch_all($sql, $params) as $therapist) {
        $tid = $therapist['id'];

        $bookings = fetch_one(
            "SELECT SUM(b.status = 'completed') AS completed,
                    SUM(b.status != 'cancelled') AS total,
                    COALESCE(SUM(CASE WHEN b.status = 'completed' THEN s.duration_minutes END), 0) AS total_minutes
             FROM bookings b
             LEFT JOIN services s ON s.id = b.service_id
             WHERE b.therapist_id = ? AND b.booking_date >= ? AND b.booking_date <= ? AND b.deleted_at IS NULL",
            [$tid, $startDate, $endDate]
        );
        $revenue = fetch_one(
            "SELECT COALESCE(SUM(total_amount), 0) AS revenue, COALESCE(SUM(commission_amount), 0) AS commission,
                    COALESCE(SUM(tax_amount), 0) AS tax
             FROM transactions
             WHERE therapist_id = ? AND payment_status = 'paid' AND deleted_at IS NULL
               AND DATE(paid_at) >= ? AND DATE(paid_at) <= ?",
            [$tid, $startDate, $endDate]
        );
        $avgRating = (float) fetch_value(
            'SELECT AVG(rating) FROM ratings WHERE therapist_id = ? AND rated_at >= ? AND rated_at <= ?',
            [$tid, $startDate . ' 00:00:00', $endDate . ' 23:59:59']
        );

        $servicesHandled = (int) $bookings['completed'];
        $totalBookings = (int) $bookings['total'];

        $performance[] = [
            'therapist_id' => $tid,
            'name' => $therapist['name'],
            'specialty' => $therapist['specialty'],
            'commission_rate' => (float) $therapist['commission_rate'],
            'services_handled' => $servicesHandled,
            'hours_worked' => round((float) $bookings['total_minutes'] / 60, 2),
            'revenue_generated' => (float) $revenue['revenue'],
            'commission_earned' => (float) $revenue['commission'],
            'tax' => (float) $revenue['tax'],
            'avg_rating' => round($avgRating, 1),
            'completion_rate' => $totalBookings > 0 ? round(($servicesHandled / $totalBookings) * 100, 1) : 0.0,
        ];
    }

    // Urutkan dari revenue terbesar
    usort($performance, function ($a, $b) {
        return $b['revenue_generated'] <=> $a['revenue_generated'];
    });

    json_response(['status' => true, 'message' => 'Therapist performance report retrieved.', 'data' => $performance]);
}

not_found_route();
