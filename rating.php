<?php
// Form rating untuk customer, dibuka dari QR code di struk (tanpa login).
require_once __DIR__ . '/includes/init.php';

$code = get_param('code') ?? '';
$order = $code !== '' ? fetch_one(order_query() . ' AND orders.order_code = ? LIMIT 1', [$code]) : null;

$error = '';
$success = false;

if (!$order) {
    $error = 'Order tidak ditemukan.';
} elseif ($order['status'] !== 'completed') {
    $error = 'Rating hanya bisa diberikan untuk order yang sudah selesai.';
} elseif (fetch_one('SELECT id FROM ratings WHERE order_id = ?', [$order['id']])) {
    $error = 'Order ini sudah diberi rating. Terima kasih!';
} elseif (empty($order['mechanic_id'])) {
    $error = 'Order ini belum memiliki mekanik.';
}

// Jika ada $error di sini, form tidak ditampilkan
$blocked = $error !== '';

if (!$blocked && is_post()) {
    $rating = (int) post('rating');
    $comment = post('comment');

    if ($rating < 1 || $rating > 5) {
        $error = 'Silakan pilih rating 1 sampai 5 bintang.';
    } elseif (mb_strlen($comment) > 1000) {
        $error = 'Komentar maksimal 1000 karakter.';
    } else {
        $data = [
            'order_id' => $order['id'],
            'customer_id' => $order['customer_id'],
            'mechanic_id' => $order['mechanic_id'],
            'rating' => $rating,
            'comment' => $comment !== '' ? $comment : null,
            'rated_at' => now(),
        ];
        $ratingId = db_insert('ratings', $data + ['created_at' => now(), 'updated_at' => now()]);
        log_audit('public_submit', 'ratings', $ratingId, null, $data);

        $mechanicUser = mechanic_user($order['mechanic_id']);
        if ($mechanicUser) {
            create_notification($mechanicUser['id'], 'Rating Baru', "Anda mendapat rating {$rating} bintang untuk order {$order['order_code']}.", 'rating', $order['id']);
        }
        $success = true;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Beri Rating - <?= esc(APP_NAME) ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = { theme: { extend: { colors: { primary: {
            50: '#fff4ef', 100: '#ffe4d8', 500: '#E4572E', 600: '#c8431f', 700: '#a3361a'
        } } } } }
    </script>
    <style>
        /* Bintang rating tanpa JavaScript: radio button + label */
        .star-input { display: flex; flex-direction: row-reverse; justify-content: center; gap: 6px; }
        .star-input input { display: none; }
        .star-input label { font-size: 40px; color: #d1d5db; cursor: pointer; line-height: 1; }
        .star-input input:checked ~ label,
        .star-input label:hover,
        .star-input label:hover ~ label { color: #f59e0b; }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center bg-primary-500 p-4">
    <div class="w-full max-w-md bg-white rounded-2xl shadow-2xl p-8 text-center">
        <?php if ($success): ?>
            <div class="text-5xl mb-4">&#127881;</div>
            <h2 class="text-xl font-bold text-gray-800 mb-2">Terima kasih!</h2>
            <p class="text-sm text-gray-500">Rating Anda sudah kami terima.</p>
        <?php elseif ($blocked): ?>
            <h2 class="text-xl font-bold text-gray-800 mb-2"><?= esc(APP_NAME) ?></h2>
            <p class="text-gray-600"><?= esc($error) ?></p>
        <?php else: ?>
            <h2 class="text-xl font-bold text-gray-800 mb-1">Bagaimana pengalaman Anda?</h2>
            <p class="text-sm text-gray-500 mb-6">Beri rating untuk layanan kami</p>

            <div class="bg-gray-50 rounded-xl p-4 mb-6 text-left space-y-2 text-sm">
                <div class="flex justify-between"><span class="text-gray-500">Customer</span><span class="font-medium text-gray-800"><?= esc($order['customer_name']) ?></span></div>
                <div class="flex justify-between"><span class="text-gray-500">Unit</span><span class="font-medium text-gray-800"><?= esc($order['unit_name'] ?: '-') ?></span></div>
                <div class="flex justify-between"><span class="text-gray-500">Layanan</span><span class="font-medium text-gray-800"><?= esc($order['service_names'] ?: $order['service_name']) ?></span></div>
                <div class="flex justify-between"><span class="text-gray-500">Mekanik</span><span class="font-medium text-gray-800"><?= esc($order['mechanic_name'] ?? '-') ?></span></div>
                <div class="flex justify-between"><span class="text-gray-500">Tanggal</span><span class="font-medium text-gray-800"><?= tanggal($order['order_date']) ?></span></div>
            </div>

            <form method="post">
                <?= csrf_field() ?>
                <p class="text-sm font-medium text-gray-700 mb-2">Rating</p>
                <div class="star-input mb-6">
                    <?php for ($i = 5; $i >= 1; $i--): ?>
                        <input type="radio" name="rating" id="star<?= $i ?>" value="<?= $i ?>" <?= (int) post('rating') === $i ? 'checked' : '' ?> required>
                        <label for="star<?= $i ?>" title="<?= $i ?> bintang">&#9733;</label>
                    <?php endfor; ?>
                </div>
                <div class="mb-6 text-left">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Komentar (opsional)</label>
                    <textarea name="comment" rows="3" maxlength="1000" placeholder="Tulis komentar Anda..." class="w-full px-3 py-2 border border-gray-300 rounded-xl text-sm focus:ring-2 focus:ring-primary-500"><?= esc(post('comment')) ?></textarea>
                </div>
                <?php if ($error): ?>
                    <div class="mb-4 text-sm text-red-500"><?= esc($error) ?></div>
                <?php endif; ?>
                <button type="submit" class="w-full bg-primary-600 hover:bg-primary-700 text-white font-medium py-2.5 rounded-xl text-sm">Kirim Rating</button>
            </form>
        <?php endif; ?>
    </div>
</body>
</html>
