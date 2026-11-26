<?php
// Data ruangan.
require_once __DIR__ . '/../includes/init.php';

function find_room($id)
{
    return fetch_one('SELECT * FROM rooms WHERE id = ? AND deleted_at IS NULL', [$id]);
}

// GET api/rooms.php?action=list  (untuk pilihan di form, semua peran boleh)
if ($method === 'GET' && $action === 'list') {
    require_login();

    $sql = 'SELECT id, name, status FROM rooms WHERE deleted_at IS NULL';
    $params = [];
    $status = get_param('status');
    if ($status !== null && $status !== '') {
        $sql .= ' AND status = ?';
        $params[] = $status;
    }

    json_response([
        'status' => true,
        'message' => 'Room list retrieved successfully.',
        'data' => fetch_all("$sql ORDER BY name ASC", $params),
    ]);
}

require_login(['owner']);

// GET api/rooms.php?id=1
if ($method === 'GET' && $id) {
    $room = find_room($id);
    if (!$room) {
        json_error('Room not found.', 404);
    }
    json_response(['status' => true, 'message' => 'Room retrieved successfully.', 'data' => $room]);
}

// GET api/rooms.php
if ($method === 'GET') {
    $sql = 'SELECT * FROM rooms WHERE deleted_at IS NULL';
    $params = [];

    $search = get_param('search');
    if ($search !== null && $search !== '') {
        $sql .= " AND name LIKE ? ESCAPE '!'";
        $params[] = like_value($search);
    }

    $status = get_param('status');
    if ($status !== null && $status !== '') {
        $sql .= ' AND status = ?';
        $params[] = $status;
    }

    $result = paginate($sql, $params, 'name ASC', get_param('page') ?? 1, get_param('per_page') ?? 15);

    json_response([
        'status' => true,
        'message' => 'Rooms retrieved successfully.',
        'data' => $result['data'],
        'pagination' => [
            'current_page' => $result['current_page'],
            'total_pages' => $result['total_pages'],
            'per_page' => $result['per_page'],
            'total' => $result['total'],
        ],
    ]);
}

// POST api/rooms.php
if ($method === 'POST') {
    $input = get_input();
    $errors = validate($input, [
        'name' => 'required|min_length[1]|max_length[100]|is_unique[rooms.name]',
        'status' => 'permit_empty|in_list[active,inactive]',
    ]);
    if ($errors) {
        json_error('Validation failed.', 422, $errors);
    }

    $data = [
        'name' => $input['name'],
        'status' => !empty($input['status']) ? $input['status'] : 'active',
    ];
    $newId = db_insert('rooms', $data + ['created_at' => now(), 'updated_at' => now()]);

    log_audit('create', 'rooms', $newId, null, $data);

    json_response([
        'status' => true,
        'message' => 'Room created successfully.',
        'data' => find_room($newId),
    ], 201);
}

// PUT api/rooms.php?id=1
if ($method === 'PUT' && $id) {
    $room = find_room($id);
    if (!$room) {
        json_error('Room not found.', 404);
    }

    $input = get_input();
    $errors = validate($input, [
        'name' => "permit_empty|min_length[1]|max_length[100]|is_unique[rooms.name,id,$id]",
        'status' => 'permit_empty|in_list[active,inactive]',
    ]);
    if ($errors) {
        json_error('Validation failed.', 422, $errors);
    }

    $updateData = [];
    foreach (['name', 'status'] as $field) {
        if (isset($input[$field])) {
            $updateData[$field] = $input[$field];
        }
    }
    if (!$updateData) {
        json_error('No data to update.', 400);
    }

    db_update('rooms', $updateData + ['updated_at' => now()], $id);
    log_audit('update', 'rooms', $id, $room, $updateData);

    json_response([
        'status' => true,
        'message' => 'Room updated successfully.',
        'data' => find_room($id),
    ]);
}

// DELETE api/rooms.php?id=1
if ($method === 'DELETE' && $id) {
    $room = find_room($id);
    if (!$room) {
        json_error('Room not found.', 404);
    }

    $bookingCount = (int) fetch_value('SELECT COUNT(*) FROM bookings WHERE room_id = ? AND deleted_at IS NULL', [$id]);
    if ($bookingCount > 0) {
        json_error("Ruangan tidak dapat dihapus karena masih digunakan oleh {$bookingCount} booking.", 400);
    }

    log_audit('delete', 'rooms', $id, $room, null);
    soft_delete('rooms', $id);

    json_response(['status' => true, 'message' => 'Room deleted successfully.']);
}

not_found_route();
