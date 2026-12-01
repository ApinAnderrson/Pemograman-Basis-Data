<?php
require_once __DIR__ . '/../includes/init.php';

require_login(['owner']);

$startDate = get_param('start_date') ?: date('Y-m-01');
$endDate = get_param('end_date') ?: date('Y-m-d');
$therapistId = get_param('therapist_id') ?? '';

$therapists = fetch_all('SELECT id, name FROM therapists WHERE deleted_at IS NULL ORDER BY name');

$sql = 'SELECT id, name, specialty, commission_rate FROM therapists WHERE deleted_at IS NULL';
$params = [];
if ($therapistId !== '') {
    $sql .= ' AND id = ?';
    $params[] = $therapistId;
}

$rows = [];
foreach (fetch_all($sql, $params) as $t) {
    $bookings = fetch_one(
        "SELECT SUM(b.status = 'completed') AS completed, SUM(b.status != 'cancelled') AS total,
                COALESCE(SUM(CASE WHEN b.status = 'completed' THEN s.duration_minutes END), 0) AS minutes
         FROM bookings b
         LEFT JOIN services s ON s.id = b.service_id
         WHERE b.therapist_id = ? AND b.booking_date >= ? AND b.booking_date <= ? AND b.deleted_at IS NULL",
        [$t['id'], $startDate, $endDate]
    );
    $revenue = fetch_one(
        "SELECT COALESCE(SUM(total_amount), 0) AS revenue, COALESCE(SUM(commission_amount), 0) AS commission, COALESCE(SUM(tax_amount), 0) AS tax
         FROM transactions
         WHERE therapist_id = ? AND payment_status = 'paid' AND deleted_at IS NULL AND DATE(paid_at) >= ? AND DATE(paid_at) <= ?",
        [$t['id'], $startDate, $endDate]
    );
    $rating = (float) fetch_value(
        'SELECT AVG(rating) FROM ratings WHERE therapist_id = ? AND rated_at >= ? AND rated_at <= ?',
        [$t['id'], $startDate . ' 00:00:00', $endDate . ' 23:59:59']
    );

    $rows[] = [
        'name' => $t['name'],
        'services' => (int) $bookings['completed'],
        'hours' => round($bookings['minutes'] / 60, 2),
        'revenue' => (float) $revenue['revenue'],
        'commission' => (float) $revenue['commission'],
        'tax' => (float) $revenue['tax'],
        'rating' => round($rating, 1),
        'completion' => $bookings['total'] > 0 ? round($bookings['completed'] / $bookings['total'] * 100, 1) : 0,
    ];
}
// Urutkan dari pendapatan terbesar
usort($rows, function ($a, $b) {
    return $b['revenue'] <=> $a['revenue'];
});

$exportQuery = http_build_query(['start_date' => $startDate, 'end_date' => $endDate, 'report' => 'therapist']);

$title = 'Laporan Kinerja Terapis';
require __DIR__ . '/layout/header.php';
?>

<div class="space-y-4">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-xl md:text-2xl font-bold text-gray-800">Laporan Kinerja Terapis</h1>
            <p class="text-sm text-gray-500">Analisis performa terapis</p>
        </div>
        <div class="flex gap-2">
            <a href="export.php?format=pdf&<?= $exportQuery ?>" class="bg-red-600 hover:bg-red-700 text-white font-medium py-2 px-4 rounded-xl text-sm">Export PDF</a>
            <a href="export.php?format=excel&<?= $exportQuery ?>" class="bg-green-600 hover:bg-green-700 text-white font-medium py-2 px-4 rounded-xl text-sm">Export Excel</a>
        </div>
    </div>

    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-4">
        <form method="get" class="flex flex-wrap gap-3 items-end">
            <div>
                <label class="block text-xs font-medium text-gray-500 mb-1">Tanggal Mulai</label>
                <input type="date" name="start_date" value="<?= esc($startDate) ?>" class="<?= $inputClass ?>">
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-500 mb-1">Tanggal Akhir</label>
                <input type="date" name="end_date" value="<?= esc($endDate) ?>" class="<?= $inputClass ?>">
            </div>
            <div>
                <label class="block text-xs font-medium text-gray-500 mb-1">Terapis</label>
                <select name="therapist_id" class="<?= $inputClass ?>">
                    <option value="">Semua Terapis</option>
                    <?php foreach ($therapists as $t): ?>
                        <option value="<?= $t['id'] ?>" <?= $therapistId == $t['id'] ? 'selected' : '' ?>><?= esc($t['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit" class="px-4 py-2.5 bg-primary-600 hover:bg-primary-700 text-white rounded-xl text-sm">Tampilkan</button>
        </form>
    </div>

    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5 overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 text-left text-xs font-semibold text-gray-500 uppercase">
                <tr><th class="px-4 py-3">Nama</th><th class="px-4 py-3">Layanan Ditangani</th><th class="px-4 py-3">Jam Kerja</th><th class="px-4 py-3">Pendapatan</th><th class="px-4 py-3">Komisi</th><th class="px-4 py-3">Pajak</th><th class="px-4 py-3">Rating</th><th class="px-4 py-3">Completion Rate</th></tr>
            </thead>
            <tbody class="divide-y divide-gray-100 text-gray-700">
                <?php foreach ($rows as $row): ?>
                    <tr>
                        <td class="px-4 py-2.5 font-medium text-gray-800"><?= esc($row['name']) ?></td>
                        <td class="px-4 py-2.5"><?= $row['services'] ?></td>
                        <td class="px-4 py-2.5"><?= $row['hours'] ?> jam</td>
                        <td class="px-4 py-2.5"><?= rupiah($row['revenue']) ?></td>
                        <td class="px-4 py-2.5"><?= rupiah($row['commission']) ?></td>
                        <td class="px-4 py-2.5"><?= rupiah($row['tax']) ?></td>
                        <td class="px-4 py-2.5"><?= $row['rating'] ? $row['rating'] . ' &#9733;' : '-' ?></td>
                        <td class="px-4 py-2.5"><?= $row['completion'] ?>%</td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require __DIR__ . '/layout/footer.php'; ?>
