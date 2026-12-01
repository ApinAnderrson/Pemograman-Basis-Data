<?php
require_once __DIR__ . '/../includes/init.php';

$user = require_login(['mechanic']);
$mechanicId = $user['mechanic_id'];

// Minggu yang ditampilkan (Senin - Minggu), bisa digeser dengan ?week=YYYY-MM-DD
$week = get_param('week');
$monday = $week && is_valid_date($week) ? strtotime($week) : time();
$monday = strtotime('monday this week', $monday);
$sunday = strtotime('+6 days', $monday);

$orders = [];
if ($mechanicId) {
    $rows = fetch_all(
        order_query() . " AND orders.mechanic_id = ? AND orders.status NOT IN ('cancelled', 'no_show')
          AND orders.order_date BETWEEN ? AND ?
        ORDER BY orders.order_date, orders.start_time",
        [$mechanicId, date('Y-m-d', $monday), date('Y-m-d', $sunday)]
    );
    foreach ($rows as $row) {
        $orders[$row['order_date']][] = $row;
    }
}

$colors = ['completed' => 'border-green-500', 'pending' => 'border-yellow-500', 'confirmed' => 'border-blue-500', 'in_progress' => 'border-purple-500', 'awaiting_payment' => 'border-orange-500'];

$title = 'Jadwal Saya';
require __DIR__ . '/layout/header.php';
?>

<div class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-bold text-gray-800">Jadwal Saya</h1>
        <div class="flex items-center gap-2">
            <a href="my_schedule.php?week=<?= date('Y-m-d', strtotime('-7 days', $monday)) ?>" class="px-3 py-2 rounded-lg border border-gray-300 hover:bg-gray-50 text-gray-600">&larr;</a>
            <span class="text-sm font-medium text-gray-700 min-w-[200px] text-center"><?= tanggal(date('Y-m-d', $monday)) ?> - <?= tanggal(date('Y-m-d', $sunday)) ?></span>
            <a href="my_schedule.php?week=<?= date('Y-m-d', strtotime('+7 days', $monday)) ?>" class="px-3 py-2 rounded-lg border border-gray-300 hover:bg-gray-50 text-gray-600">&rarr;</a>
        </div>
    </div>

    <?php if (!$mechanicId): ?>
        <p class="text-gray-500">Akun Anda belum terhubung ke data mekanik. Hubungi owner.</p>
    <?php endif; ?>

    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
        <?php for ($i = 0; $i < 7; $i++):
            $date = date('Y-m-d', strtotime("+{$i} days", $monday));
            $isToday = $date === date('Y-m-d');
        ?>
            <div class="bg-white rounded-2xl shadow-sm border <?= $isToday ? 'border-primary-400' : 'border-gray-100' ?> p-4">
                <div class="flex items-center justify-between mb-3">
                    <h3 class="font-semibold text-gray-800"><?= day_name(date('w', strtotime($date))) ?></h3>
                    <span class="text-xs text-gray-500"><?= tanggal($date) ?></span>
                </div>
                <?php if (empty($orders[$date])): ?>
                    <p class="text-sm text-gray-400">Tidak ada jadwal</p>
                <?php else: ?>
                    <div class="space-y-2">
                        <?php foreach ($orders[$date] as $b): ?>
                            <a href="order_detail.php?id=<?= $b['id'] ?>" class="block border-l-4 <?= $colors[$b['status']] ?? 'border-gray-300' ?> bg-gray-50 hover:bg-gray-100 rounded-lg px-3 py-2">
                                <div class="flex items-center justify-between">
                                    <span class="text-sm font-semibold text-gray-800"><?= jam($b['start_time']) ?> - <?= jam($b['end_time']) ?></span>
                                    <?= badge($b['status']) ?>
                                </div>
                                <p class="text-sm text-gray-700"><?= esc($b['customer_name']) ?></p>
                                <p class="text-xs text-gray-700"><?= esc($b['unit_name'] ?: '-') ?></p>
                                <p class="text-xs text-gray-500"><?= esc($b['service_names'] ?: $b['service_name']) ?></p>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        <?php endfor; ?>
    </div>
</div>

<?php require __DIR__ . '/layout/footer.php'; ?>
