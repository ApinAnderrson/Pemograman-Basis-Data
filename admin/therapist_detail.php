<?php
require_once __DIR__ . '/../includes/init.php';

require_login(['owner']);

$id = (int) (get_param('id') ?? 0);
$therapist = fetch_one('SELECT * FROM therapists WHERE id = ? AND deleted_at IS NULL', [$id]);
if (!$therapist) {
    set_flash('Terapis tidak ditemukan.', 'error');
    redirect('therapists.php');
}

$avgRating = therapist_average_rating($id);
$totalRatings = (int) fetch_value('SELECT COUNT(*) FROM ratings WHERE therapist_id = ?', [$id]);
$bookingStats = fetch_one(
    "SELECT SUM(status = 'completed') AS completed, SUM(status = 'cancelled') AS cancelled, SUM(status = 'no_show') AS no_show
     FROM bookings WHERE therapist_id = ? AND deleted_at IS NULL",
    [$id]
);
$totalRevenue = fetch_value(
    "SELECT COALESCE(SUM(net_revenue), 0) FROM transactions WHERE therapist_id = ? AND payment_status = 'paid' AND deleted_at IS NULL",
    [$id]
);
$schedules = fetch_all('SELECT * FROM therapist_schedules WHERE therapist_id = ? ORDER BY day_of_week', [$id]);
$account = fetch_one('SELECT username, email, is_active FROM users WHERE therapist_id = ? AND deleted_at IS NULL LIMIT 1', [$id]);
$ratings = fetch_all(
    'SELECT ratings.*, customers.name AS customer_name FROM ratings
     LEFT JOIN customers ON customers.id = ratings.customer_id
     WHERE ratings.therapist_id = ? ORDER BY rated_at DESC LIMIT 5',
    [$id]
);

$title = 'Detail Terapis';
require __DIR__ . '/layout/header.php';
?>

<div class="mb-6">
    <a href="therapists.php" class="text-sm text-gray-500 hover:text-gray-700">&larr; Terapis</a>
    <div class="flex flex-wrap items-center justify-between gap-3 mt-2">
        <div class="flex items-center gap-3">
            <h1 class="text-2xl font-bold text-gray-800"><?= esc($therapist['name']) ?></h1>
            <?= badge($therapist['status']) ?>
        </div>
        <div class="flex gap-2">
            <a href="therapist_schedule.php?id=<?= $id ?>" class="border border-gray-300 text-gray-700 font-medium py-2 px-4 rounded-xl text-sm hover:bg-gray-50">Kelola Jadwal</a>
            <a href="therapist_form.php?id=<?= $id ?>" class="bg-primary-600 hover:bg-primary-700 text-white font-medium py-2 px-4 rounded-xl text-sm">Edit</a>
        </div>
    </div>
</div>

<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <div class="bg-white rounded-2xl shadow-sm p-4 border-l-4 border-primary-500">
        <p class="text-2xl font-bold text-gray-800"><?= (int) $bookingStats['completed'] ?></p>
        <p class="text-sm text-gray-500">Booking Selesai</p>
    </div>
    <div class="bg-white rounded-2xl shadow-sm p-4 border-l-4 border-yellow-500">
        <p class="text-2xl font-bold text-gray-800"><?= round($avgRating, 1) ?> <span class="text-sm font-normal text-gray-400">(<?= $totalRatings ?>)</span></p>
        <p class="text-sm text-gray-500">Rating Rata-rata</p>
    </div>
    <div class="bg-white rounded-2xl shadow-sm p-4 border-l-4 border-blue-500">
        <p class="text-lg font-bold text-gray-800"><?= rupiah($totalRevenue) ?></p>
        <p class="text-sm text-gray-500">Total Pendapatan</p>
    </div>
    <div class="bg-white rounded-2xl shadow-sm p-4 border-l-4 border-red-400">
        <p class="text-2xl font-bold text-gray-800"><?= (int) $bookingStats['cancelled'] ?> / <?= (int) $bookingStats['no_show'] ?></p>
        <p class="text-sm text-gray-500">Batal / No Show</p>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
        <h3 class="text-sm font-semibold text-gray-700 mb-4">Informasi</h3>
        <dl class="grid grid-cols-2 gap-4 text-sm">
            <div><dt class="text-xs text-gray-400 uppercase">Telepon</dt><dd class="text-gray-800"><?= esc($therapist['phone'] ?: '-') ?></dd></div>
            <div><dt class="text-xs text-gray-400 uppercase">Spesialisasi</dt><dd class="text-gray-800"><?= esc($therapist['specialty'] ?: '-') ?></dd></div>
            <div><dt class="text-xs text-gray-400 uppercase">Komisi</dt><dd class="text-gray-800"><?= (float) $therapist['commission_rate'] ?>%</dd></div>
            <div><dt class="text-xs text-gray-400 uppercase">Akun Login</dt><dd class="text-gray-800"><?= $account ? esc($account['username']) . ($account['is_active'] ? '' : ' (nonaktif)') : '-' ?></dd></div>
            <?php if ($therapist['notes']): ?>
                <div class="col-span-2"><dt class="text-xs text-gray-400 uppercase">Catatan</dt><dd class="text-gray-600"><?= nl2br(esc($therapist['notes'])) ?></dd></div>
            <?php endif; ?>
        </dl>
    </div>

    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6">
        <h3 class="text-sm font-semibold text-gray-700 mb-4">Jadwal Mingguan</h3>
        <?php if (!$schedules): ?>
            <p class="text-sm text-gray-400">Jadwal belum diatur. <a href="therapist_schedule.php?id=<?= $id ?>" class="text-primary-600 hover:underline">Atur sekarang</a></p>
        <?php else: ?>
            <table class="w-full text-sm">
                <?php foreach ($schedules as $s): ?>
                    <tr class="border-b border-gray-50">
                        <td class="py-2 font-medium text-gray-700"><?= day_name($s['day_of_week']) ?></td>
                        <td class="py-2 text-gray-600"><?= jam($s['start_time']) ?> - <?= jam($s['end_time']) ?></td>
                        <td class="py-2 text-right">
                            <?= $s['is_available']
                                ? '<span class="px-2.5 py-0.5 rounded-full text-xs bg-green-100 text-green-700">Tersedia</span>'
                                : '<span class="px-2.5 py-0.5 rounded-full text-xs bg-gray-100 text-gray-500">Tidak Tersedia</span>' ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </table>
        <?php endif; ?>
    </div>

    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-6 lg:col-span-2">
        <h3 class="text-sm font-semibold text-gray-700 mb-4">Rating Terbaru</h3>
        <?php if (!$ratings): ?>
            <p class="text-sm text-gray-400">Belum ada rating</p>
        <?php else: ?>
            <div class="space-y-3">
                <?php foreach ($ratings as $r): ?>
                    <div class="border-b border-gray-50 pb-3">
                        <div class="flex items-center justify-between">
                            <span class="text-sm font-medium text-gray-800"><?= esc($r['customer_name'] ?? '-') ?></span>
                            <span class="text-xs text-gray-400"><?= tanggal($r['rated_at']) ?></span>
                        </div>
                        <?= stars($r['rating']) ?>
                        <?php if ($r['comment']): ?><p class="text-sm text-gray-600 mt-1"><?= esc($r['comment']) ?></p><?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require __DIR__ . '/layout/footer.php'; ?>
