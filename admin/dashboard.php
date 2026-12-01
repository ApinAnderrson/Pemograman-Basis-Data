<?php
require_once __DIR__ . '/../includes/init.php';

require_login(['owner']);

$today = date('Y-m-d');

// Kartu ringkasan
$revenue = fetch_one(
    "SELECT COALESCE(SUM(total_amount), 0) AS total_revenue, COUNT(*) AS total_transactions
     FROM transactions
     WHERE payment_status = 'paid' AND DATE(paid_at) = ? AND deleted_at IS NULL",
    [$today]
);
$activeBookings = fetch_value(
    "SELECT COUNT(*) FROM bookings WHERE booking_date = ? AND status IN ('confirmed', 'in_progress') AND deleted_at IS NULL",
    [$today]
);
$pendingBookings = fetch_value(
    "SELECT COUNT(*) FROM bookings WHERE booking_date = ? AND status = 'pending' AND deleted_at IS NULL",
    [$today]
);
$totalCustomers = fetch_value('SELECT COUNT(*) FROM customers WHERE deleted_at IS NULL');
$activeTherapists = fetch_value("SELECT COUNT(*) FROM therapists WHERE status = 'active' AND deleted_at IS NULL");

// Grafik pendapatan 7 hari terakhir
$chartLabels = [];
$chartGross = [];
$chartNet = [];
for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-{$i} days"));
    $row = fetch_one(
        "SELECT COALESCE(SUM(total_amount), 0) AS gross, COALESCE(SUM(net_revenue), 0) AS net
         FROM transactions WHERE payment_status = 'paid' AND deleted_at IS NULL AND DATE(paid_at) = ?",
        [$date]
    );
    $chartLabels[] = date('d M', strtotime($date));
    $chartGross[] = (float) $row['gross'];
    $chartNet[] = (float) $row['net'];
}

// Booking hari ini per status
$statusRows = fetch_all(
    "SELECT status, COUNT(*) AS total FROM bookings WHERE booking_date = ? AND deleted_at IS NULL GROUP BY status",
    [$today]
);
$statusLabels = [];
$statusCounts = [];
foreach ($statusRows as $row) {
    $statusLabels[] = status_label($row['status']);
    $statusCounts[] = (int) $row['total'];
}

// Layanan paling sering dipesan bulan ini
$popular = fetch_all(
    'SELECT services.name, COUNT(bookings.id) AS booking_count
     FROM bookings
     LEFT JOIN services ON services.id = bookings.service_id
     WHERE bookings.booking_date >= ? AND bookings.booking_date <= ?
       AND bookings.deleted_at IS NULL AND bookings.service_id IS NOT NULL
     GROUP BY services.id, services.name
     ORDER BY booking_count DESC
     LIMIT 5',
    [date('Y-m-01'), date('Y-m-t')]
);

$cards = [
    ['Total Pendapatan', rupiah($revenue['total_revenue']), 'border-primary-500'],
    ['Transaksi Hari Ini', $revenue['total_transactions'], 'border-blue-500'],
    ['Booking Aktif', $activeBookings, 'border-purple-500'],
    ['Booking Pending', $pendingBookings, 'border-yellow-500'],
    ['Total Customer', $totalCustomers, 'border-teal-500'],
    ['Terapis Aktif', $activeTherapists, 'border-primary-500'],
];

$title = 'Dashboard';
require __DIR__ . '/layout/header.php';
?>

<div class="grid grid-cols-2 sm:grid-cols-3 gap-3 md:gap-4 mb-6">
    <?php foreach ($cards as $card): ?>
        <div class="bg-white rounded-2xl shadow-sm p-4 border-l-4 <?= $card[2] ?>">
            <p class="text-lg md:text-2xl font-bold text-gray-800 truncate"><?= esc($card[1]) ?></p>
            <p class="text-xs md:text-sm text-gray-500 truncate"><?= esc($card[0]) ?></p>
        </div>
    <?php endforeach; ?>
</div>

<div class="bg-white rounded-2xl shadow-sm p-5 mb-6">
    <h3 class="text-base font-semibold text-gray-800 mb-4">Pendapatan 7 Hari Terakhir</h3>
    <div style="height: 220px;"><canvas id="revenue-chart"></canvas></div>
</div>

<div class="grid grid-cols-1 md:grid-cols-2 gap-6">
    <div class="bg-white rounded-2xl shadow-sm p-5">
        <h3 class="text-base font-semibold text-gray-800 mb-4">Booking Hari Ini Berdasarkan Status</h3>
        <?php if ($statusCounts): ?>
            <div style="height: 220px;"><canvas id="status-chart"></canvas></div>
        <?php else: ?>
            <p class="text-sm text-gray-400 py-16 text-center">Belum ada booking hari ini</p>
        <?php endif; ?>
    </div>
    <div class="bg-white rounded-2xl shadow-sm p-5">
        <h3 class="text-base font-semibold text-gray-800 mb-4">Layanan Populer Bulan Ini</h3>
        <?php if ($popular): ?>
            <div style="height: 220px;"><canvas id="popular-chart"></canvas></div>
        <?php else: ?>
            <p class="text-sm text-gray-400 py-16 text-center">Belum ada data</p>
        <?php endif; ?>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
    function formatRupiah(value) {
        return 'Rp ' + new Intl.NumberFormat('id-ID').format(value);
    }

    new Chart(document.getElementById('revenue-chart'), {
        type: 'line',
        data: {
            labels: <?= json_encode($chartLabels) ?>,
            datasets: [
                { label: 'Gross', data: <?= json_encode($chartGross) ?>, borderColor: '#A4AA26', backgroundColor: 'rgba(164,170,38,0.1)', fill: true, tension: 0.3 },
                { label: 'Net', data: <?= json_encode($chartNet) ?>, borderColor: '#3b82f6', backgroundColor: 'rgba(59,130,246,0.1)', fill: true, tension: 0.3 }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: { y: { beginAtZero: true, ticks: { callback: formatRupiah } } },
            plugins: { tooltip: { callbacks: { label: function (ctx) { return ctx.dataset.label + ': ' + formatRupiah(ctx.parsed.y); } } } }
        }
    });

    <?php if ($statusCounts): ?>
    new Chart(document.getElementById('status-chart'), {
        type: 'doughnut',
        data: {
            labels: <?= json_encode($statusLabels) ?>,
            datasets: [{ data: <?= json_encode($statusCounts) ?>, backgroundColor: ['#f59e0b', '#3b82f6', '#8b5cf6', '#f97316', '#A4AA26', '#ef4444', '#6b7280'] }]
        },
        options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } } }
    });
    <?php endif; ?>

    <?php if ($popular): ?>
    new Chart(document.getElementById('popular-chart'), {
        type: 'bar',
        data: {
            labels: <?= json_encode(array_column($popular, 'name')) ?>,
            datasets: [{ label: 'Booking', data: <?= json_encode(array_map('intval', array_column($popular, 'booking_count'))) ?>, backgroundColor: '#A4AA26', borderRadius: 6 }]
        },
        options: {
            indexAxis: 'y',
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: { x: { beginAtZero: true, ticks: { stepSize: 1 } } }
        }
    });
    <?php endif; ?>
</script>

<?php require __DIR__ . '/layout/footer.php'; ?>
