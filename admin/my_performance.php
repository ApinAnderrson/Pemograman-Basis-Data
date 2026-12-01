<?php
require_once __DIR__ . '/../includes/init.php';

$user = require_login(['therapist']);
$therapistId = (int) $user['therapist_id'];

$completed = (int) fetch_value("SELECT COUNT(*) FROM bookings WHERE therapist_id = ? AND status = 'completed' AND deleted_at IS NULL", [$therapistId]);
$total = (int) fetch_value("SELECT COUNT(*) FROM bookings WHERE therapist_id = ? AND status NOT IN ('cancelled', 'no_show') AND deleted_at IS NULL", [$therapistId]);
$minutes = (float) fetch_value(
    "SELECT SUM(TIME_TO_SEC(TIMEDIFF(end_time, start_time)) / 60) FROM bookings WHERE therapist_id = ? AND status = 'completed' AND deleted_at IS NULL",
    [$therapistId]
);
$revenue = (float) fetch_value(
    "SELECT SUM(net_revenue) FROM transactions WHERE therapist_id = ? AND payment_status = 'paid' AND deleted_at IS NULL",
    [$therapistId]
);
$average = therapist_average_rating($therapistId);
$completionRate = $total > 0 ? round($completed / $total * 100) : 0;

// Data 4 minggu terakhir untuk grafik
$weeks = [];
for ($i = 3; $i >= 0; $i--) {
    $start = date('Y-m-d', strtotime("monday this week -{$i} weeks"));
    $end = date('Y-m-d', strtotime("sunday this week -{$i} weeks"));
    $row = fetch_one(
        "SELECT COUNT(*) AS services, COALESCE(SUM(TIME_TO_SEC(TIMEDIFF(end_time, start_time)) / 3600), 0) AS hours
         FROM bookings WHERE therapist_id = ? AND status = 'completed' AND deleted_at IS NULL AND booking_date BETWEEN ? AND ?",
        [$therapistId, $start, $end]
    );
    $weeks[] = [
        'label' => date('d M', strtotime($start)) . ' - ' . date('d M', strtotime($end)),
        'services' => (int) $row['services'],
        'hours' => round($row['hours'], 1),
    ];
}

$title = 'Performa';
require __DIR__ . '/layout/header.php';
?>

<div class="grid grid-cols-2 lg:grid-cols-5 gap-4 mb-6">
    <?php foreach ([
        ['Layanan Selesai', $completed],
        ['Total Jam', round($minutes / 60, 1) . ' jam'],
        ['Pendapatan', rupiah($revenue)],
        ['Rating', round($average, 1) . ' / 5'],
        ['Tingkat Penyelesaian', $completionRate . '%'],
    ] as $card): ?>
        <div class="bg-white rounded-2xl shadow-sm p-4">
            <p class="text-xs text-gray-500"><?= $card[0] ?></p>
            <p class="text-lg font-bold text-gray-800 mt-1"><?= $card[1] ?></p>
        </div>
    <?php endforeach; ?>
</div>

<div class="bg-white rounded-2xl shadow-sm p-5">
    <h3 class="text-base font-semibold text-gray-800 mb-4">4 Minggu Terakhir</h3>
    <div style="height: 260px;"><canvas id="weekly-chart"></canvas></div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
    new Chart(document.getElementById('weekly-chart'), {
        type: 'bar',
        data: {
            labels: <?= json_encode(array_column($weeks, 'label')) ?>,
            datasets: [
                { label: 'Layanan', data: <?= json_encode(array_column($weeks, 'services')) ?>, backgroundColor: '#A4AA26', borderRadius: 6 },
                { label: 'Jam Kerja', data: <?= json_encode(array_column($weeks, 'hours')) ?>, backgroundColor: '#3b82f6', borderRadius: 6 }
            ]
        },
        options: { responsive: true, maintainAspectRatio: false, scales: { y: { beginAtZero: true } } }
    });
</script>

<?php require __DIR__ . '/layout/footer.php'; ?>
