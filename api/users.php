<?php
// Kelola akun user (owner, staff, therapist).
require_once __DIR__ . '/../includes/init.php';

require_login(['owner']);

function find_user($id)
{
    $user = fetch_one('SELECT * FROM users WHERE id = ? AND deleted_at IS NULL', [$id]);
    if ($user) {
        unset($user['password']);
    }
    return $user;
}

function therapist_exists($id)
{
    return (bool) fetch_one('SELECT id FROM therapists WHERE id = ? AND deleted_at IS NULL', [$id]);
}

// GET api/users.php?id=1
if ($method === 'GET' && $id) {
    $user = find_user($id);
    if (!$user) {
        json_error('User not found.', 404);
    }
    json_response(['status' => true, 'message' => 'User retrieved successfully.', 'data' => $user]);
}

// GET api/users.php
if ($method === 'GET') {
    $sql = 'SELECT id, username, email, full_name, role, therapist_id, is_active, last_login, created_at, updated_at
            FROM users WHERE deleted_at IS NULL';
    $params = [];

    $role = get_param('role');
    if ($role) {
        $sql .= ' AND role = ?';
        $params[] = $role;
    }

    $search = get_param('search');
    if ($search !== null && $search !== '') {
        $sql .= " AND (username LIKE ? ESCAPE '!' OR full_name LIKE ? ESCAPE '!' OR email LIKE ? ESCAPE '!')";
        $params[] = like_value($search);
        $params[] = like_value($search);
        $params[] = like_value($search);
    }

    $result = paginate($sql, $params, 'id ASC', get_param('page') ?? 1, get_param('per_page') ?? 15);

    json_response([
        'status' => true,
        'message' => 'Users retrieved successfully.',
        'data' => $result['data'],
        'pagination' => [
            'current_page' => $result['current_page'],
            'total_pages' => $result['total_pages'],
            'per_page' => $result['per_page'],
            'total' => $result['total'],
        ],
    ]);
}

// POST api/users.php
if ($method === 'POST' && !$id) {
    $input = get_input();
    $errors = validate($input, [
        'username' => 'required|min_length[3]|max_length[50]|regex_match[/^[a-zA-Z0-9_]+$/]|is_unique[users.username]',
        'email' => 'required|valid_email|max_length[100]|is_unique[users.email]',
        'password' => 'required|min_length[8]',
        'full_name' => 'required|min_length[2]|max_length[100]',
        'role' => 'required|in_list[owner,staff,therapist]',
        'is_active' => 'permit_empty|in_list[0,1]',
    ]);
    if ($errors) {
        json_error('Validation failed.', 422, $errors);
    }

    $data = [
        'username' => $input['username'],
        'email' => $input['email'],
        'password' => password_hash($input['password'], PASSWORD_DEFAULT),
        'full_name' => $input['full_name'],
        'role' => $input['role'],
        'is_active' => $input['is_active'] ?? 1,
        'created_at' => now(),
        'updated_at' => now(),
    ];

    if (isset($input['therapist_id'])) {
        if (!therapist_exists($input['therapist_id'])) {
            json_error('Therapist tidak ditemukan.', 422);
        }
        $data['therapist_id'] = $input['therapist_id'];
    }

    $newId = db_insert('users', $data);

    log_audit('create', 'users', $newId, null, [
        'username' => $data['username'],
        'full_name' => $data['full_name'],
        'role' => $data['role'],
    ]);

    json_response([
        'status' => true,
        'message' => 'User created successfully.',
        'data' => find_user($newId),
    ], 201);
}

// POST api/users.php?id=1&action=reset-password
if ($method === 'POST' && $id && $action === 'reset-password') {
    $user = find_user($id);
    if (!$user) {
        json_error('User not found.', 404);
    }

    $newPassword = bin2hex(random_bytes(4));
    db_update('users', [
        'password' => password_hash($newPassword, PASSWORD_DEFAULT),
        'updated_at' => now(),
    ], $id);

    log_audit('update', 'users', $id, null, ['action' => 'reset_password', 'username' => $user['username']]);

    json_response([
        'status' => true,
        'message' => "Password for user '{$user['username']}' has been reset.",
        'data' => [
            'username' => $user['username'],
            'default_password' => $newPassword,
        ],
    ]);
}

// PUT api/users.php?id=1
if ($method === 'PUT' && $id) {
    $user = find_user($id);
    if (!$user) {
        json_error('User not found.', 404);
    }

    $input = get_input();
    $errors = validate($input, [
        'username' => "permit_empty|min_length[3]|max_length[50]|regex_match[/^[a-zA-Z0-9_]+$/]|is_unique[users.username,id,$id]",
        'email' => "permit_empty|valid_email|max_length[100]|is_unique[users.email,id,$id]",
        'password' => 'permit_empty|min_length[8]',
        'full_name' => 'permit_empty|min_length[2]|max_length[100]',
        'role' => 'permit_empty|in_list[owner,staff,therapist]',
        'is_active' => 'permit_empty|in_list[0,1]',
    ]);
    if ($errors) {
        json_error('Validation failed.', 422, $errors);
    }

    $oldValues = [
        'username' => $user['username'],
        'full_name' => $user['full_name'],
        'email' => $user['email'],
        'role' => $user['role'],
        'is_active' => $user['is_active'],
    ];

    $updateData = [];
    foreach (['username', 'email', 'password', 'full_name', 'role', 'is_active'] as $field) {
        if (isset($input[$field])) {
            $updateData[$field] = $input[$field];
        }
    }

    if (isset($input['therapist_id'])) {
        if (!therapist_exists($input['therapist_id'])) {
            json_error('Therapist tidak ditemukan.', 422);
        }
        $updateData['therapist_id'] = $input['therapist_id'];
    }

    if (!$updateData) {
        json_error('No data to update.', 400);
    }

    // Password tidak dicatat di audit log
    $auditNewValues = $updateData;
    unset($auditNewValues['password']);

    if (!empty($updateData['password'])) {
        $updateData['password'] = password_hash($updateData['password'], PASSWORD_DEFAULT);
    } else {
        unset($updateData['password']);
    }
    $updateData['updated_at'] = now();
    db_update('users', $updateData, $id);

    log_audit('update', 'users', $id, $oldValues, $auditNewValues);

    json_response([
        'status' => true,
        'message' => 'User updated successfully.',
        'data' => find_user($id),
    ]);
}

// DELETE api/users.php?id=1
if ($method === 'DELETE' && $id) {
    $user = find_user($id);
    if (!$user) {
        json_error('User not found.', 404);
    }

    if ($id === (int) $_SESSION['user_id']) {
        json_error('Cannot delete your own account.', 400);
    }

    $bookingCount = (int) fetch_value('SELECT COUNT(*) FROM bookings WHERE created_by = ? AND deleted_at IS NULL', [$id]);
    $txStaffCount = (int) fetch_value('SELECT COUNT(*) FROM transactions WHERE staff_id = ? AND deleted_at IS NULL', [$id]);
    $txCreatedCount = (int) fetch_value('SELECT COUNT(*) FROM transactions WHERE created_by = ? AND deleted_at IS NULL', [$id]);

    $relations = [];
    if ($bookingCount > 0) {
        $relations[] = "{$bookingCount} booking";
    }
    if ($txStaffCount > 0) {
        $relations[] = "{$txStaffCount} transaksi (staff)";
    }
    if ($txCreatedCount > 0) {
        $relations[] = "{$txCreatedCount} transaksi (dibuat)";
    }
    if ($relations) {
        json_error('User tidak dapat dihapus karena masih memiliki: ' . implode(', ', $relations) . '.', 400);
    }

    log_audit('delete', 'users', $id, ['username' => $user['username'], 'full_name' => $user['full_name']], null);
    soft_delete('users', $id);

    json_response(['status' => true, 'message' => 'User deleted successfully.']);
}

not_found_route();
