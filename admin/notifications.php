<?php
require_once __DIR__ . '/../includes/init.php';

$user = require_login();

if (is_post()) {
    if (post('action') === 'read_all') {
        db_query('UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0', [$user['id']]);
        set_flash('Semua notifikasi ditandai sudah dibaca.');
        redirect('notifications.php');
    }

    // Tandai satu notifikasi dibaca, lalu buka booking terkait jika ada
    $notification = fetch_one('SELECT * FROM notifications WHERE id = ? AND user_id = ?', [(int) post('id'), $user['id']]);
    if ($notification) {
        db_query('UPDATE notifications SET is_read = 1 WHERE id = ?', [$notification['id']]);
        if ($notification['type'] === 'booking' && $notification['reference_id']) {
            redirect('booking_detail.php?id=' . $notification['reference_id']);
        }
    }
    redirect('notifications.php');
}

$result = paginate('SELECT * FROM notifications WHERE user_id = ?', [$user['id']], 'id DESC', get_param('page') ?? 1, 20);

$title = 'Notifikasi';
require __DIR__ . '/layout/header.php';
?>

<div class="max-w-3xl">
    <div class="flex items-center justify-between mb-4">
        <h1 class="text-xl font-bold text-gray-800">Notifikasi</h1>
        <?php if ($unreadCount > 0): ?>
            <form method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="read_all">
                <button type="submit" class="text-sm text-primary-600 hover:underline">Tandai semua dibaca</button>
            </form>
        <?php endif; ?>
    </div>

    <div class="bg-white rounded-2xl shadow-sm border border-gray-100 divide-y divide-gray-100">
        <?php if (!$result['data']): ?>
            <p class="text-center py-12 text-gray-400">Tidak ada notifikasi</p>
        <?php endif; ?>
        <?php foreach ($result['data'] as $n): ?>
            <form method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= $n['id'] ?>">
                <button type="submit" class="w-full text-left px-5 py-4 hover:bg-gray-50 flex gap-3 <?= $n['is_read'] ? '' : 'bg-primary-50/50' ?>">
                    <span class="mt-1.5 w-2 h-2 rounded-full flex-shrink-0 <?= $n['is_read'] ? 'bg-transparent' : 'bg-primary-500' ?>"></span>
                    <span class="flex-1">
                        <span class="block text-sm <?= $n['is_read'] ? 'text-gray-700' : 'font-semibold text-gray-900' ?>"><?= esc($n['title']) ?></span>
                        <span class="block text-sm text-gray-500 mt-0.5"><?= esc($n['message']) ?></span>
                        <span class="block text-xs text-gray-400 mt-1"><?= tanggal($n['created_at'], true) ?></span>
                    </span>
                </button>
            </form>
        <?php endforeach; ?>
    </div>
    <?= pagination_links($result) ?>
</div>

<?php require __DIR__ . '/layout/footer.php'; ?>
