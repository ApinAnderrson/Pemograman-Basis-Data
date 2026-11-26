<?php
// Riwayat aktivitas user (audit log).
require_once __DIR__ . '/../includes/init.php';

require_login(['owner']);

// GET api/audit_logs.php?id=1
if ($method === 'GET' && $id) {
    $log = fetch_one('SELECT * FROM audit_logs WHERE id = ?', [$id]);
    if (!$log) {
        json_error('Audit log not found.', 404);
    }

    $log['old_values'] = $log['old_values'] ? json_decode($log['old_values'], true) : null;
    $log['new_values'] = $log['new_values'] ? json_decode($log['new_values'], true) : null;

    json_response([
        'status' => true,
        'message' => 'Audit log retrieved successfully.',
        'data' => $log,
    ]);
}

// GET api/audit_logs.php
if ($method === 'GET') {
    $page = max(1, (int) (get_param('page') ?? 1));
    $perPage = min(100, max(1, (int) (get_param('per_page') ?? 20)));

    $where = [];
    $params = [];
    if (get_param('user_id')) {
        $where[] = 'user_id = ?';
        $params[] = get_param('user_id');
    }
    if (get_param('action')) {
        $where[] = 'action = ?';
        $params[] = get_param('action');
    }
    if (get_param('table_name')) {
        $where[] = 'table_name = ?';
        $params[] = get_param('table_name');
    }
    if (get_param('start_date')) {
        $where[] = 'DATE(created_at) >= ?';
        $params[] = get_param('start_date');
    }
    if (get_param('end_date')) {
        $where[] = 'DATE(created_at) <= ?';
        $params[] = get_param('end_date');
    }
    $whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';

    $total = (int) fetch_value("SELECT COUNT(*) FROM audit_logs $whereSql", $params);
    $offset = ($page - 1) * $perPage;
    $data = fetch_all(
        "SELECT id, user_name, action, table_name, record_id, ip_address, created_at
         FROM audit_logs $whereSql
         ORDER BY created_at DESC
         LIMIT $perPage OFFSET $offset",
        $params
    );

    json_response([
        'status' => true,
        'message' => 'Audit logs retrieved successfully.',
        'data' => $data,
        'pagination' => [
            'page' => $page,
            'per_page' => $perPage,
            'total' => $total,
            'total_pages' => (int) ceil($total / $perPage),
        ],
    ]);
}

not_found_route();
