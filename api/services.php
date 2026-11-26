<?php
// Data layanan spa.
require_once __DIR__ . '/../includes/init.php';

function find_service($id)
{
    return fetch_one(
        'SELECT services.*, categories.name AS category_name
         FROM services
         LEFT JOIN categories ON categories.id = services.category_id
         WHERE services.deleted_at IS NULL AND services.id = ?',
        [$id]
    );
}

function category_exists($id)
{
    return (bool) fetch_one('SELECT id FROM categories WHERE id = ? AND deleted_at IS NULL', [$id]);
}

// GET api/services.php?action=list  (untuk pilihan di form, semua peran boleh)
if ($method === 'GET' && $action === 'list') {
    require_login();

    $sql = 'SELECT id, name, price, duration_minutes FROM services WHERE deleted_at IS NULL';
    $params = [];

    $isActive = get_param('is_active');
    if ($isActive !== null && $isActive !== '') {
        $sql .= ' AND is_active = ?';
        $params[] = $isActive;
    }
    $categoryId = get_param('category_id');
    if ($categoryId !== null && $categoryId !== '') {
        $sql .= ' AND category_id = ?';
        $params[] = $categoryId;
    }
    $sql .= ' AND is_active = 1 ORDER BY name ASC';

    json_response([
        'status' => true,
        'message' => 'Service list retrieved successfully.',
        'data' => fetch_all($sql, $params),
    ]);
}

require_login(['owner']);

// GET api/services.php?id=1
if ($method === 'GET' && $id) {
    $service = find_service($id);
    if (!$service) {
        json_error('Service not found.', 404);
    }
    json_response(['status' => true, 'message' => 'Service retrieved successfully.', 'data' => $service]);
}

// GET api/services.php
if ($method === 'GET') {
    $sql = 'SELECT services.*, categories.name AS category_name
            FROM services
            LEFT JOIN categories ON categories.id = services.category_id
            WHERE services.deleted_at IS NULL';
    $params = [];

    $search = get_param('search');
    if ($search !== null && $search !== '') {
        $sql .= " AND services.name LIKE ? ESCAPE '!'";
        $params[] = like_value($search);
    }
    $categoryId = get_param('category_id');
    if ($categoryId !== null && $categoryId !== '') {
        $sql .= ' AND services.category_id = ?';
        $params[] = $categoryId;
    }
    $isActive = get_param('is_active');
    if ($isActive !== null && $isActive !== '') {
        $sql .= ' AND services.is_active = ?';
        $params[] = $isActive;
    }

    $result = paginate($sql, $params, 'name ASC', get_param('page') ?? 1, get_param('per_page') ?? 15);

    json_response([
        'status' => true,
        'message' => 'Services retrieved successfully.',
        'data' => $result['data'],
        'pagination' => [
            'current_page' => $result['current_page'],
            'total_pages' => $result['total_pages'],
            'per_page' => $result['per_page'],
            'total' => $result['total'],
        ],
    ]);
}

// POST api/services.php
if ($method === 'POST') {
    $input = get_input();
    $errors = validate($input, [
        'name' => 'required|min_length[2]|max_length[150]',
        'category_id' => 'required|is_natural_no_zero',
        'description' => 'permit_empty|max_length[1000]',
        'duration_minutes' => 'required|is_natural_no_zero|less_than[480]',
        'price' => 'required|decimal',
        'is_active' => 'permit_empty|in_list[0,1]',
    ]);
    if ($errors) {
        json_error('Validation failed.', 422, $errors);
    }
    if (!category_exists($input['category_id'])) {
        json_error('Category not found.', 404);
    }

    $data = [
        'name' => $input['name'],
        'category_id' => $input['category_id'],
        'description' => $input['description'] ?? null,
        'duration_minutes' => $input['duration_minutes'],
        'price' => $input['price'],
        'is_active' => $input['is_active'] ?? 1,
    ];
    $newId = db_insert('services', $data + ['created_at' => now(), 'updated_at' => now()]);

    log_audit('create', 'services', $newId, null, $data);

    json_response([
        'status' => true,
        'message' => 'Service created successfully.',
        'data' => find_service($newId),
    ], 201);
}

// PUT api/services.php?id=1
if ($method === 'PUT' && $id) {
    $service = fetch_one('SELECT * FROM services WHERE id = ? AND deleted_at IS NULL', [$id]);
    if (!$service) {
        json_error('Service not found.', 404);
    }

    $input = get_input();
    $errors = validate($input, [
        'name' => 'permit_empty|min_length[2]|max_length[150]',
        'category_id' => 'permit_empty|is_natural_no_zero',
        'description' => 'permit_empty|max_length[1000]',
        'duration_minutes' => 'permit_empty|is_natural_no_zero|less_than[480]',
        'price' => 'permit_empty|decimal',
        'is_active' => 'permit_empty|in_list[0,1]',
    ]);
    if ($errors) {
        json_error('Validation failed.', 422, $errors);
    }
    if (isset($input['category_id']) && !category_exists($input['category_id'])) {
        json_error('Category not found.', 404);
    }

    $updateData = [];
    foreach (['name', 'category_id', 'description', 'duration_minutes', 'price', 'is_active'] as $field) {
        if (isset($input[$field])) {
            $updateData[$field] = $input[$field];
        }
    }
    if (!$updateData) {
        json_error('No data to update.', 400);
    }

    db_update('services', $updateData + ['updated_at' => now()], $id);
    log_audit('update', 'services', $id, $service, $updateData);

    json_response([
        'status' => true,
        'message' => 'Service updated successfully.',
        'data' => find_service($id),
    ]);
}

// DELETE api/services.php?id=1
if ($method === 'DELETE' && $id) {
    $service = fetch_one('SELECT * FROM services WHERE id = ? AND deleted_at IS NULL', [$id]);
    if (!$service) {
        json_error('Service not found.', 404);
    }

    $bookingCount = (int) fetch_value('SELECT COUNT(*) FROM bookings WHERE service_id = ? AND deleted_at IS NULL', [$id]);
    if ($bookingCount > 0) {
        json_error("Layanan tidak dapat dihapus karena masih digunakan oleh {$bookingCount} booking.", 400);
    }

    $bookingServiceCount = (int) fetch_value('SELECT COUNT(*) FROM booking_services WHERE service_id = ?', [$id]);
    if ($bookingServiceCount > 0) {
        json_error("Layanan tidak dapat dihapus karena masih digunakan oleh {$bookingServiceCount} booking service.", 400);
    }

    $transactionCount = (int) fetch_value('SELECT COUNT(*) FROM transactions WHERE service_id = ? AND deleted_at IS NULL', [$id]);
    if ($transactionCount > 0) {
        json_error("Layanan tidak dapat dihapus karena masih digunakan oleh {$transactionCount} transaksi.", 400);
    }

    log_audit('delete', 'services', $id, $service, null);
    soft_delete('services', $id);

    json_response(['status' => true, 'message' => 'Service deleted successfully.']);
}

not_found_route();
