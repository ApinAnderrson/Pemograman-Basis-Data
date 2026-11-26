<?php
// Notifikasi untuk user yang sedang login.
require_once __DIR__ . '/../includes/init.php';

$user = require_login();
$userId = $user['id'];

// GET api/notifications.php?action=unread-count
if ($method === 'GET' && $action === 'unread-count') {
    $count = (int) fetch_value('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0', [$userId]);
    json_response(['status' => true, 'data' => ['unread_count' => $count]]);
}

// GET api/notifications.php
if ($method === 'GET') {
    $sql = 'SELECT * FROM notifications WHERE user_id = ?';
    $params = [$userId];

    $type = get_param('type');
    if ($type) {
        $sql .= ' AND type = ?';
        $params[] = $type;
    }

    $isRead = get_param('is_read');
    if ($isRead !== null && $isRead !== '') {
        $sql .= ' AND is_read = ?';
        $params[] = (int) $isRead;
    }

    $result = paginate($sql, $params, 'id DESC', get_param('page') ?? 1, 20);

    json_response([
        'status' => true,
        'message' => 'Daftar notifikasi berhasil diambil.',
        'data' => $result['data'],
        'pagination' => [
            'current_page' => $result['current_page'],
            'total_pages' => $result['total_pages'],
            'per_page' => $result['per_page'],
            'total' => $result['total'],
        ],
    ]);
}

// PUT api/notifications.php?action=read-all
if ($method === 'PUT' && $action === 'read-all') {
    db_query('UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0', [$userId]);
    json_response(['status' => true, 'message' => 'Semua notifikasi ditandai sebagai dibaca.']);
}

// PUT api/notifications.php?id=1&action=read
if ($method === 'PUT' && $id && $action === 'read') {
    $notification = fetch_one('SELECT * FROM notifications WHERE id = ?', [$id]);
    if (!$notification) {
        json_error('Notifikasi tidak ditemukan.', 404);
    }
    if ($notification['user_id'] != $userId) {
        json_error('Anda tidak memiliki akses ke notifikasi ini.', 403);
    }
    if ($notification['is_read'] == 1) {
        json_response([
            'status' => true,
            'message' => 'Notifikasi sudah ditandai sebagai dibaca.',
            'data' => $notification,
        ]);
    }

    db_query('UPDATE notifications SET is_read = 1 WHERE id = ?', [$id]);
    $notification['is_read'] = 1;

    json_response([
        'status' => true,
        'message' => 'Notifikasi ditandai sebagai dibaca.',
        'data' => $notification,
    ]);
}

not_found_route();
