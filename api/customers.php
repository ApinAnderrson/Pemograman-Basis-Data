<?php
// Data customer / pelanggan.
require_once __DIR__ . '/../includes/init.php';

require_login(['owner', 'staff']);

function find_customer($id)
{
    return fetch_one('SELECT * FROM customers WHERE id = ? AND deleted_at IS NULL', [$id]);
}

// GET api/customers.php?id=1&action=history
if ($method === 'GET' && $id && $action === 'history') {
    if (!find_customer($id)) {
        json_error('Customer not found.', 404);
    }

    $bookings = fetch_all(
        booking_query() . ' AND bookings.customer_id = ?
        ORDER BY bookings.booking_date DESC, bookings.start_time DESC LIMIT 50',
        [$id]
    );
    $transactions = fetch_all(
        transaction_query() . ' AND transactions.customer_id = ?
        ORDER BY transactions.created_at DESC LIMIT 50',
        [$id]
    );

    json_response([
        'status' => true,
        'message' => 'Customer history retrieved successfully.',
        'bookings' => $bookings,
        'transactions' => $transactions,
    ]);
}

// GET api/customers.php?id=1
if ($method === 'GET' && $id) {
    $customer = find_customer($id);
    if (!$customer) {
        json_error('Customer not found.', 404);
    }

    $bookingStats = fetch_one(
        "SELECT COUNT(*) AS total,
                SUM(status = 'completed') AS completed,
                SUM(status = 'cancelled') AS cancelled
         FROM bookings WHERE customer_id = ? AND deleted_at IS NULL",
        [$id]
    );
    $totalSpending = fetch_value(
        "SELECT SUM(total_amount) FROM transactions
         WHERE customer_id = ? AND payment_status = 'paid' AND deleted_at IS NULL",
        [$id]
    );

    json_response([
        'status' => true,
        'message' => 'Customer retrieved successfully.',
        'data' => $customer,
        'stats' => [
            'total_bookings' => (int) $bookingStats['total'],
            'completed_bookings' => (int) $bookingStats['completed'],
            'cancelled_bookings' => (int) $bookingStats['cancelled'],
            'total_spending' => (float) $totalSpending,
        ],
    ]);
}

// GET api/customers.php
if ($method === 'GET') {
    $sql = 'SELECT * FROM customers WHERE deleted_at IS NULL';
    $params = [];

    $search = get_param('search');
    if ($search !== null && $search !== '') {
        $sql .= " AND (name LIKE ? ESCAPE '!' OR phone LIKE ? ESCAPE '!' OR email LIKE ? ESCAPE '!')";
        $params[] = like_value($search);
        $params[] = like_value($search);
        $params[] = like_value($search);
    }
    $isMember = get_param('is_member');
    if ($isMember !== null && $isMember !== '') {
        $sql .= ' AND is_member = ?';
        $params[] = $isMember;
    }

    $result = paginate($sql, $params, 'name ASC', get_param('page') ?? 1, get_param('per_page') ?? 15);

    json_response([
        'status' => true,
        'message' => 'Customers retrieved successfully.',
        'data' => $result['data'],
        'pagination' => [
            'current_page' => $result['current_page'],
            'total_pages' => $result['total_pages'],
            'per_page' => $result['per_page'],
            'total' => $result['total'],
        ],
    ]);
}

$rules = [
    'name' => 'required|min_length[2]|max_length[100]',
    'phone' => 'permit_empty|max_length[20]',
    'email' => 'permit_empty|valid_email|max_length[100]',
    'notes' => 'permit_empty|max_length[1000]',
    'is_member' => 'permit_empty|in_list[0,1]',
];

// POST api/customers.php
if ($method === 'POST') {
    $input = get_input();
    $errors = validate($input, $rules);
    if ($errors) {
        json_error('Validation failed.', 422, $errors);
    }

    $data = [
        'name' => $input['name'],
        'phone' => $input['phone'] ?? null,
        'email' => $input['email'] ?? null,
        'notes' => $input['notes'] ?? null,
        'total_visits' => 0,
        'loyalty_points' => 0,
        'is_member' => $input['is_member'] ?? 0,
    ];
    $newId = db_insert('customers', $data + ['created_at' => now(), 'updated_at' => now()]);

    log_audit('create', 'customers', $newId, null, $data);

    json_response([
        'status' => true,
        'message' => 'Customer created successfully.',
        'data' => find_customer($newId),
    ], 201);
}

// PUT api/customers.php?id=1
if ($method === 'PUT' && $id) {
    $customer = find_customer($id);
    if (!$customer) {
        json_error('Customer not found.', 404);
    }

    $input = get_input();
    $rules['name'] = 'permit_empty|min_length[2]|max_length[100]';
    $errors = validate($input, $rules);
    if ($errors) {
        json_error('Validation failed.', 422, $errors);
    }

    $updateData = [];
    foreach (['name', 'phone', 'email', 'notes', 'is_member'] as $field) {
        if (isset($input[$field])) {
            $updateData[$field] = $input[$field];
        }
    }
    if (!$updateData) {
        json_error('No data to update.', 400);
    }
    // Nama tidak boleh dikosongkan
    if (array_key_exists('name', $updateData) && trim((string) $updateData['name']) === '') {
        json_error('Validation failed.', 422, ['name' => 'Nilai name tidak valid (required).']);
    }

    db_update('customers', $updateData + ['updated_at' => now()], $id);
    log_audit('update', 'customers', $id, $customer, $updateData);

    json_response([
        'status' => true,
        'message' => 'Customer updated successfully.',
        'data' => find_customer($id),
    ]);
}

// DELETE api/customers.php?id=1
if ($method === 'DELETE' && $id) {
    $customer = find_customer($id);
    if (!$customer) {
        json_error('Customer not found.', 404);
    }

    $bookingCount = (int) fetch_value('SELECT COUNT(*) FROM bookings WHERE customer_id = ? AND deleted_at IS NULL', [$id]);
    if ($bookingCount > 0) {
        json_error("Customer tidak dapat dihapus karena masih memiliki {$bookingCount} booking.", 400);
    }
    $transactionCount = (int) fetch_value('SELECT COUNT(*) FROM transactions WHERE customer_id = ? AND deleted_at IS NULL', [$id]);
    if ($transactionCount > 0) {
        json_error("Customer tidak dapat dihapus karena masih memiliki {$transactionCount} transaksi.", 400);
    }
    $ratingCount = (int) fetch_value('SELECT COUNT(*) FROM ratings WHERE customer_id = ?', [$id]);
    if ($ratingCount > 0) {
        json_error("Customer tidak dapat dihapus karena masih memiliki {$ratingCount} rating.", 400);
    }

    log_audit('delete', 'customers', $id, $customer, null);
    soft_delete('customers', $id);

    json_response(['status' => true, 'message' => 'Customer deleted successfully.']);
}

not_found_route();
