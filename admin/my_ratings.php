<?php
require_once __DIR__ . '/../includes/init.php';

$user = require_login(['mechanic']);
$mechanicId = (int) $user['mechanic_id'];

$average = mechanic_average_rating($mechanicId);
$result = paginate(
    'SELECT ratings.*, customers.name AS customer_name, orders.order_code
     FROM ratings
     LEFT JOIN customers ON customers.id = ratings.customer_id
     LEFT JOIN orders ON orders.id = ratings.order_id
     WHERE ratings.mechanic_id = ?',
    [$mechanicId],
    'rated_at DESC',
    get_param('page') ?? 1,
    20
);

$title = 'Rating Saya';
require __DIR__ . '/layout/header.php';
?>

<div class="max-w-3xl space-y-4">
    <div class="bg-white rounded-2xl shadow-sm p-6 flex items-center gap-6">
        <div class="text-4xl font-bold text-gray-800"><?= round($average, 1) ?></div>
        <div>
            <?= stars($average) ?>
            <p class="text-sm text-gray-500 mt-1">dari <?= $result['total'] ?> rating</p>
        </div>
    </div>

    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-5">
        <h3 class="text-base font-semibold text-gray-800 mb-4">Daftar Rating</h3>
        <?php if (!$result['data']): ?>
            <p class="text-center py-8 text-gray-400">Belum ada rating</p>
        <?php else: ?>
            <div class="divide-y divide-gray-100">
                <?php foreach ($result['data'] as $r): ?>
                    <div class="py-3">
                        <div class="flex items-center justify-between">
                            <span class="text-sm font-medium text-gray-800"><?= esc($r['customer_name'] ?? '-') ?></span>
                            <span class="text-xs text-gray-400"><?= tanggal($r['rated_at']) ?> &middot; <?= esc($r['order_code'] ?? '') ?></span>
                        </div>
                        <?= stars($r['rating']) ?>
                        <?php if ($r['comment']): ?><p class="text-sm text-gray-600 mt-1"><?= esc($r['comment']) ?></p><?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
            <?= pagination_links($result) ?>
        <?php endif; ?>
    </div>
</div>

<?php require __DIR__ . '/layout/footer.php'; ?>
