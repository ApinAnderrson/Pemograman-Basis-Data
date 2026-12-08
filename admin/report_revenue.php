<?php
require_once __DIR__ . '/../includes/init.php';

require_login(['owner']);

$startDate = get_param('start_date') ?: date('Y-m-01');
$endDate = get_param('end_date') ?: date('Y-m-d');
$period = in_array(get_param('period'), ['daily', 'weekly', 'monthly']) ? get_param('period') : 'daily';
if (!is_valid_date($startDate) || !is_valid_date($endDate) || $startDate > $endDate) {
    set_flash('Periode laporan tidak valid.', 'error');
    $startDate = date('Y-m-01');
    $endDate = date('Y-m-d');
}

// Total transaksi lunas di antara dua tanggal
function revenue_between($start, $end)
{
    return fetch_one(
        "SELECT COALESCE(SUM(total_amount), 0) AS gross, COALESCE(SUM(net_revenue), 0) AS net,
                COALESCE(SUM(commission_amount), 0) AS commission, COALESCE(SUM(tax_amount), 0) AS tax,
                COUNT(*) AS tx_count
         FROM transactions
         WHERE payment_status = 'paid' AND deleted_at IS NULL
           AND DATE(paid_at) >= ? AND DATE(paid_at) <= ?",
        [$start, $end]
    );
}

$summary = revenue_between($startDate, $endDate);

// Data per hari / minggu / bulan
$rows = [];
$current = strtotime($startDate);
$end = strtotime($endDate);
while ($current <= $end) {
    if ($period === 'daily') {
        $day = date('Y-m-d', $current);
        $rows[] = ['label' => tanggal($day)] + revenue_between($day, $day);
        $current = strtotime('+1 day', $current);
    } elseif ($period === 'weekly') {
        $weekEnd = date('Y-m-d', min(strtotime('+6 days', $current), $end));
        $rows[] = ['label' => date('d M', $current) . ' - ' . date('d M', strtotime($weekEnd))] + revenue_between(date('Y-m-d', $current), $weekEnd);
        $current = strtotime('+7 days', $current);
    } else {
        $rows[] = ['label' => date('M Y', $current)] + revenue_between(date('Y-m-01', $current), date('Y-m-t', $current));
        $current = strtotime(date('Y-m-01', $current) . ' +1 month');
    }
}

$exportQuery = http_build_query(['start_date' => $startDate, 'end_date' => $endDate, 'report' => 'revenue']);

$title = 'Laporan Pendapatan';
require __DIR__ . '/layout/header.php';
?>

<div class="space-y-4">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-xl md:text-2xl font-bold text-gray-800">Laporan Pendapatan</h1>
            <p class="text-sm text-gray-500">Analisis pendapatan bisnis</p>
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
                <label class="block text-xs font-medium text-gray-500 mb-1">Periode</label>
                <select name="period" class="<?= $inputClass ?>">
                    <option value="daily" <?= $period === 'daily' ? 'selected' : '' ?>>Harian</option>
                    <option value="weekly" <?= $period === 'weekly' ? 'selected' : '' ?>>Mingguan</option>
                    <option value="monthly" <?= $period === 'monthly' ? 'selected' : '' ?>>Bulanan</option>
                </select>
            </div>
            <button type="submit" class="px-4 py-2.5 bg-primary-600 hover:bg-primary-700 text-white rounded-xl text-sm">Tampilkan</button>
        </form>
    </div>

    <div class="grid grid-cols-2 lg:grid-cols-5 gap-4">
        <?php foreach ([['Total Gross', rupiah($summary['gross'])], ['Total Net', rupiah($summary['net'])], ['Total Komisi', rupiah($summary['commission'])], ['Total Pajak', rupiah($summary['tax'])], ['Jumlah Transaksi', $summary['tx_count']]] as $card): ?>
            <div class="bg-white rounded-2xl shadow-sm p-4">
                <p class="text-xs text-gray-500"><?= $card[0] ?></p>
                <p class="text-lg font-bold text-gray-800 mt-1"><?= $card[1] ?></p>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5">
        <h3 class="text-base font-semibold text-gray-800 mb-4">Grafik Pendapatan</h3>
        <div style="height: 280px;"><canvas id="revenue-chart"></canvas></div>
    </div>

    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5">
        <h3 class="text-base font-semibold text-gray-800 mb-4">Detail Per Periode</h3>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 text-left text-xs font-semibold text-gray-500 uppercase">
                    <tr><th class="px-4 py-3">Periode</th><th class="px-4 py-3">Gross</th><th class="px-4 py-3">Net</th><th class="px-4 py-3">Komisi</th><th class="px-4 py-3">Pajak</th><th class="px-4 py-3">Transaksi</th></tr>
                </thead>
                <tbody class="divide-y divide-gray-100 text-gray-700">
                    <?php foreach ($rows as $row): ?>
                        <tr>
                            <td class="px-4 py-2.5"><?= esc($row['label']) ?></td>
                            <td class="px-4 py-2.5"><?= rupiah($row['gross']) ?></td>
                            <td class="px-4 py-2.5"><?= rupiah($row['net']) ?></td>
                            <td class="px-4 py-2.5"><?= rupiah($row['commission']) ?></td>
                            <td class="px-4 py-2.5"><?= rupiah($row['tax']) ?></td>
                            <td class="px-4 py-2.5"><?= (int) $row['tx_count'] ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
    new Chart(document.getElementById('revenue-chart'), {
        type: 'bar',
        data: {
            labels: <?= json_encode(array_column($rows, 'label')) ?>,
            datasets: [
                { label: 'Gross', data: <?= json_encode(array_map('floatval', array_column($rows, 'gross'))) ?>, backgroundColor: '#E4572E', borderRadius: 4 },
                { label: 'Net', data: <?= json_encode(array_map('floatval', array_column($rows, 'net'))) ?>, backgroundColor: '#3b82f6', borderRadius: 4 }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: { y: { beginAtZero: true, ticks: { callback: function (v) { return 'Rp ' + v.toLocaleString('id-ID'); } } } }
        }
    });
</script>

<?php require __DIR__ . '/layout/footer.php'; ?>
