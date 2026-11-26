<?php
// Data therapist (dikelola owner).
require_once __DIR__ . '/../includes/init.php';

function find_therapist($id)
{
    return fetch_one('SELECT * FROM therapists WHERE id = ? AND deleted_at IS NULL', [$id]);
}

// GET api/therapists.php?action=list  (untuk pilihan di form, semua peran boleh)
if ($method === 'GET' && $action === 'list') {
    require_login();

    $sql = 'SELECT id, name, status FROM therapists WHERE deleted_at IS NULL';
    $params = [];
    $status = get_param('status');
    if ($status !== null && $status !== '') {
        $sql .= ' AND status = ?';
        $params[] = $status;
    }

    json_response([
        'status' => true,
        'message' => 'Therapist list retrieved successfully.',
        'data' => fetch_all("$sql ORDER BY name ASC", $params),
    ]);
}

require_login(['owner']);

// GET api/therapists.php?id=1&action=schedule
if ($method === 'GET' && $id && $action === 'schedule') {
    if (!find_therapist($id)) {
        json_error('Therapist not found.', 404);
    }

    $schedules = fetch_all(
        'SELECT * FROM therapist_schedules WHERE therapist_id = ? ORDER BY day_of_week ASC, start_time ASC',
        [$id]
    );

    $dayNames = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
    foreach ($schedules as $i => $schedule) {
        $schedules[$i]['day_name'] = $dayNames[$schedule['day_of_week']] ?? '';
    }

    json_response([
        'status' => true,
        'message' => 'Therapist schedule retrieved successfully.',
        'data' => $schedules,
    ]);
}

// GET api/therapists.php?id=1
if ($method === 'GET' && $id) {
    $therapist = find_therapist($id);
    if (!$therapist) {
        json_error('Therapist not found.', 404);
    }

    $avgRating = therapist_average_rating($id);
    $therapist['avg_rating'] = round($avgRating, 1);

    $bookingStats = fetch_one(
        "SELECT SUM(status = 'completed') AS completed,
                SUM(status = 'cancelled') AS cancelled,
                SUM(status = 'no_show') AS no_show
         FROM bookings WHERE therapist_id = ? AND deleted_at IS NULL",
        [$id]
    );
    $totalRevenue = fetch_value(
        "SELECT SUM(net_revenue) FROM transactions
         WHERE therapist_id = ? AND payment_status = 'paid' AND deleted_at IS NULL",
        [$id]
    );
    $totalRatings = (int) fetch_value('SELECT COUNT(*) FROM ratings WHERE therapist_id = ?', [$id]);

    json_response([
        'status' => true,
        'message' => 'Therapist retrieved successfully.',
        'data' => $therapist,
        'performance' => [
            'completed_bookings' => (int) $bookingStats['completed'],
            'cancelled_bookings' => (int) $bookingStats['cancelled'],
            'no_show_bookings' => (int) $bookingStats['no_show'],
            'total_revenue' => (float) $totalRevenue,
            'total_ratings' => $totalRatings,
            'avg_rating' => round($avgRating, 1),
        ],
    ]);
}

// GET api/therapists.php
if ($method === 'GET') {
    $sql = 'SELECT therapists.*,
                (SELECT AVG(rating) FROM ratings WHERE ratings.therapist_id = therapists.id) AS avg_rating
            FROM therapists WHERE therapists.deleted_at IS NULL';
    $params = [];

    $search = get_param('search');
    if ($search !== null && $search !== '') {
        $sql .= " AND therapists.name LIKE ? ESCAPE '!'";
        $params[] = like_value($search);
    }
    $status = get_param('status');
    if ($status !== null && $status !== '') {
        $sql .= ' AND therapists.status = ?';
        $params[] = $status;
    }

    $result = paginate($sql, $params, 'name ASC', get_param('page') ?? 1, get_param('per_page') ?? 15);

    json_response([
        'status' => true,
        'message' => 'Therapists retrieved successfully.',
        'data' => $result['data'],
        'pagination' => [
            'current_page' => $result['current_page'],
            'total_pages' => $result['total_pages'],
            'per_page' => $result['per_page'],
            'total' => $result['total'],
        ],
    ]);
}

$messages = [
    'name' => ['required' => 'Nama lengkap wajib diisi.', 'min_length' => 'Nama minimal 2 karakter.', 'max_length' => 'Nama maksimal 100 karakter.'],
    'phone' => ['max_length' => 'No. telepon maksimal 20 karakter.'],
    'specialty' => ['max_length' => 'Spesialisasi maksimal 200 karakter.'],
    'commission_rate' => ['decimal' => 'Komisi harus berupa angka desimal.', 'greater_than_equal_to' => 'Komisi minimal 0%.', 'less_than_equal_to' => 'Komisi maksimal 100%.'],
    'status' => ['required' => 'Status wajib dipilih.', 'in_list' => 'Status tidak valid.'],
    'username' => ['min_length' => 'Username minimal 3 karakter.', 'max_length' => 'Username maksimal 50 karakter.', 'regex_match' => 'Username hanya boleh huruf, angka, dan underscore.', 'is_unique' => 'Username sudah digunakan.'],
    'email' => ['valid_email' => 'Format email tidak valid.', 'max_length' => 'Email maksimal 100 karakter.', 'is_unique' => 'Email sudah terdaftar.'],
    'password' => ['min_length' => 'Password minimal 8 karakter.'],
];

// POST api/therapists.php
if ($method === 'POST') {
    $input = get_input();
    $errors = validate($input, [
        'name' => 'required|min_length[2]|max_length[100]',
        'phone' => 'permit_empty|max_length[20]',
        'specialty' => 'permit_empty|max_length[200]',
        'commission_rate' => 'permit_empty|decimal|greater_than_equal_to[0]|less_than_equal_to[100]',
        'status' => 'required|in_list[active,inactive,on_leave]',
        'avatar_path' => 'permit_empty|max_length[500]',
        'notes' => 'permit_empty|max_length[1000]',
        'create_user' => 'permit_empty|in_list[0,1]',
        'username' => 'permit_empty|min_length[3]|max_length[50]|regex_match[/^[a-zA-Z0-9_]+$/]|is_unique[users.username]',
        'email' => 'permit_empty|valid_email|max_length[100]|is_unique[users.email]',
        'password' => 'permit_empty|min_length[8]',
    ], $messages);
    if ($errors) {
        json_error('Validasi gagal.', 422, $errors);
    }

    $createUser = ($input['create_user'] ?? 0) == 1;
    if ($createUser) {
        $missing = [];
        if (empty($input['username'])) {
            $missing[] = 'Username';
        }
        if (empty($input['email'])) {
            $missing[] = 'Email';
        }
        if (empty($input['password'])) {
            $missing[] = 'Password';
        }
        if ($missing) {
            json_error(implode(', ', $missing) . ' wajib diisi untuk membuat akun login.', 422);
        }
    }

    $commissionRate = isset($input['commission_rate']) && $input['commission_rate'] !== ''
        ? (float) $input['commission_rate']
        : (float) get_setting('default_commission_rate', '0');

    $data = [
        'name' => $input['name'],
        'phone' => $input['phone'] ?? null,
        'specialty' => $input['specialty'] ?? null,
        'commission_rate' => $commissionRate,
        'status' => $input['status'],
        'avatar_path' => $input['avatar_path'] ?? null,
        'notes' => $input['notes'] ?? null,
    ];

    // Therapist dan akun login dibuat bersamaan
    $newId = db_transaction(function () use ($data, $input, $createUser) {
        $therapistId = db_insert('therapists', $data + ['created_at' => now(), 'updated_at' => now()]);

        if ($createUser) {
            $userId = db_insert('users', [
                'username' => $input['username'],
                'email' => $input['email'],
                'password' => password_hash($input['password'], PASSWORD_DEFAULT),
                'full_name' => $input['name'],
                'role' => 'therapist',
                'therapist_id' => $therapistId,
                'is_active' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            create_notification(
                $userId,
                'Akun Dibuat',
                'Akun Anda telah dibuat. Silakan login menggunakan kredensial yang diberikan.',
                'system',
                $therapistId
            );
        }

        return $therapistId;
    });

    log_audit('create', 'therapists', $newId, null, $data);

    json_response([
        'status' => true,
        'message' => 'Therapist created successfully.',
        'data' => find_therapist($newId),
    ], 201);
}

// PUT api/therapists.php?id=1
if ($method === 'PUT' && $id) {
    $therapist = find_therapist($id);
    if (!$therapist) {
        json_error('Therapist not found.', 404);
    }

    $input = get_input();
    $errors = validate($input, [
        'name' => 'permit_empty|min_length[2]|max_length[100]',
        'phone' => 'permit_empty|max_length[20]',
        'specialty' => 'permit_empty|max_length[200]',
        'commission_rate' => 'permit_empty|decimal|greater_than_equal_to[0]|less_than_equal_to[100]',
        'status' => 'permit_empty|in_list[active,inactive,on_leave]',
        'avatar_path' => 'permit_empty|max_length[500]',
        'notes' => 'permit_empty|max_length[1000]',
    ], $messages);
    if ($errors) {
        json_error('Validasi gagal.', 422, $errors);
    }

    $updateData = [];
    foreach (['name', 'phone', 'specialty', 'commission_rate', 'status', 'avatar_path', 'notes'] as $field) {
        if (isset($input[$field])) {
            $updateData[$field] = $input[$field];
        }
    }
    if (!$updateData) {
        json_error('No data to update.', 400);
    }
    if (isset($updateData['commission_rate']) && $updateData['commission_rate'] === '') {
        json_error('Validasi gagal.', 422, ['commission_rate' => 'Komisi harus berupa angka desimal.']);
    }

    db_update('therapists', $updateData + ['updated_at' => now()], $id);
    log_audit('update', 'therapists', $id, $therapist, $updateData);

    json_response([
        'status' => true,
        'message' => 'Therapist updated successfully.',
        'data' => find_therapist($id),
    ]);
}

// DELETE api/therapists.php?id=1
if ($method === 'DELETE' && $id) {
    $therapist = find_therapist($id);
    if (!$therapist) {
        json_error('Therapist not found.', 404);
    }

    $bookingCount = (int) fetch_value('SELECT COUNT(*) FROM bookings WHERE therapist_id = ? AND deleted_at IS NULL', [$id]);
    if ($bookingCount > 0) {
        json_error("Terapis tidak dapat dihapus karena masih memiliki {$bookingCount} booking.", 400);
    }
    $transactionCount = (int) fetch_value('SELECT COUNT(*) FROM transactions WHERE therapist_id = ? AND deleted_at IS NULL', [$id]);
    if ($transactionCount > 0) {
        json_error("Terapis tidak dapat dihapus karena masih memiliki {$transactionCount} transaksi.", 400);
    }
    $ratingCount = (int) fetch_value('SELECT COUNT(*) FROM ratings WHERE therapist_id = ?', [$id]);
    if ($ratingCount > 0) {
        json_error("Terapis tidak dapat dihapus karena masih memiliki {$ratingCount} rating.", 400);
    }

    log_audit('delete', 'therapists', $id, $therapist, null);
    soft_delete('therapists', $id);

    json_response(['status' => true, 'message' => 'Therapist deleted successfully.']);
}

not_found_route();
