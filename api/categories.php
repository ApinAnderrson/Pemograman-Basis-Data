<?php
// Kategori layanan.
require_once __DIR__ . '/../includes/init.php';

require_login(['owner']);

function find_category($id)
{
    return fetch_one('SELECT * FROM categories WHERE id = ? AND deleted_at IS NULL', [$id]);
}

// GET api/categories.php?id=1
if ($method === 'GET' && $id) {
    $category = find_category($id);
    if (!$category) {
        json_error('Category not found.', 404);
    }
    json_response(['status' => true, 'message' => 'Category retrieved successfully.', 'data' => $category]);
}

// GET api/categories.php
if ($method === 'GET') {
    $sql = 'SELECT * FROM categories WHERE deleted_at IS NULL';
    $params = [];

    $search = get_param('search');
    if ($search !== null && $search !== '') {
        $sql .= " AND name LIKE ? ESCAPE '!'";
        $params[] = like_value($search);
    }

    $isActive = get_param('is_active');
    if ($isActive !== null && $isActive !== '') {
        $sql .= ' AND is_active = ?';
        $params[] = $isActive;
    }

    $result = paginate($sql, $params, 'name ASC', get_param('page') ?? 1, get_param('per_page') ?? 15);

    json_response([
        'status' => true,
        'message' => 'Categories retrieved successfully.',
        'data' => $result['data'],
        'pagination' => [
            'current_page' => $result['current_page'],
            'total_pages' => $result['total_pages'],
            'per_page' => $result['per_page'],
            'total' => $result['total'],
        ],
    ]);
}

// POST api/categories.php
if ($method === 'POST') {
    $input = get_input();
    $errors = validate($input, [
        'name' => 'required|min_length[2]|max_length[100]|is_unique[categories.name]',
        'description' => 'permit_empty|max_length[500]',
        'is_active' => 'permit_empty|in_list[0,1]',
    ]);
    if ($errors) {
        json_error('Validation failed.', 422, $errors);
    }

    $data = [
        'name' => $input['name'],
        'description' => $input['description'] ?? null,
        'is_active' => $input['is_active'] ?? 1,
    ];
    $newId = db_insert('categories', $data + ['created_at' => now(), 'updated_at' => now()]);

    log_audit('create', 'categories', $newId, null, $data);

    json_response([
        'status' => true,
        'message' => 'Category created successfully.',
        'data' => find_category($newId),
    ], 201);
}

// PUT api/categories.php?id=1
if ($method === 'PUT' && $id) {
    $category = find_category($id);
    if (!$category) {
        json_error('Category not found.', 404);
    }

    $input = get_input();
    $errors = validate($input, [
        'name' => "permit_empty|min_length[2]|max_length[100]|is_unique[categories.name,id,$id]",
        'description' => 'permit_empty|max_length[500]',
        'is_active' => 'permit_empty|in_list[0,1]',
    ]);
    if ($errors) {
        json_error('Validation failed.', 422, $errors);
    }

    $updateData = [];
    foreach (['name', 'description', 'is_active'] as $field) {
        if (isset($input[$field])) {
            $updateData[$field] = $input[$field];
        }
    }
    if (!$updateData) {
        json_error('No data to update.', 400);
    }

    db_update('categories', $updateData + ['updated_at' => now()], $id);
    log_audit('update', 'categories', $id, $category, $updateData);

    json_response([
        'status' => true,
        'message' => 'Category updated successfully.',
        'data' => find_category($id),
    ]);
}

// DELETE api/categories.php?id=1
if ($method === 'DELETE' && $id) {
    $category = find_category($id);
    if (!$category) {
        json_error('Category not found.', 404);
    }

    $serviceCount = (int) fetch_value('SELECT COUNT(*) FROM services WHERE category_id = ? AND deleted_at IS NULL', [$id]);
    if ($serviceCount > 0) {
        json_error("Kategori tidak dapat dihapus karena masih digunakan oleh {$serviceCount} layanan.", 400);
    }

    log_audit('delete', 'categories', $id, $category, null);
    soft_delete('categories', $id);

    json_response(['status' => true, 'message' => 'Category deleted successfully.']);
}

not_found_route();
