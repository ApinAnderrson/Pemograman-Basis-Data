<?php
// Rating / penilaian customer untuk therapist.
require_once __DIR__ . '/../includes/init.php';

function rating_query()
{
    return 'SELECT ratings.*, customers.name AS customer_name, therapists.name AS therapist_name
            FROM ratings
            LEFT JOIN customers ON customers.id = ratings.customer_id
            LEFT JOIN therapists ON therapists.id = ratings.therapist_id
            WHERE 1 = 1';
}

function find_rating($id)
{
    return fetch_one(rating_query() . ' AND ratings.id = ?', [$id]);
}

function booking_has_rating($bookingId)
{
    return (bool) fetch_one('SELECT id FROM ratings WHERE booking_id = ? LIMIT 1', [$bookingId]);
}

function save_rating($booking, $customerId, $rating, $comment)
{
    if (empty($booking['therapist_id'])) {
        json_error('Booking ini belum memiliki therapist, rating tidak dapat disimpan.', 400);
    }

    $data = [
        'booking_id' => $booking['id'],
        'customer_id' => $customerId,
        'therapist_id' => $booking['therapist_id'],
        'rating' => $rating,
        'comment' => $comment,
        'rated_at' => now(),
    ];
    $ratingId = db_insert('ratings', $data + ['created_at' => now(), 'updated_at' => now()]);

    return [$ratingId, $data];
}

// ---------------------------------------------------------------------------
// Form rating publik lewat QR code (tanpa login)
// GET api/ratings.php?action=public-form&code=BK-20250101-0001
// ---------------------------------------------------------------------------
if ($method === 'GET' && $action === 'public-form') {
    $code = get_param('code');
    if (!$code) {
        json_error('Booking code diperlukan.', 400);
    }

    $booking = fetch_one(booking_query() . ' AND bookings.booking_code = ? LIMIT 1', [$code]);
    if (!$booking) {
        json_error('Booking tidak ditemukan.', 404);
    }
    if ($booking['status'] !== 'completed') {
        json_error('Rating hanya bisa diberikan untuk booking yang sudah selesai.', 400);
    }
    if (booking_has_rating($booking['id'])) {
        json_error('Booking ini sudah diberi rating.', 400);
    }

    json_response([
        'status' => true,
        'data' => [
            'booking_code' => $booking['booking_code'],
            'customer_name' => $booking['customer_name'],
            'service_name' => $booking['service_name'],
            'therapist_name' => $booking['therapist_name'],
            'booking_date' => $booking['booking_date'],
        ],
    ]);
}

// POST api/ratings.php?action=public-submit
if ($method === 'POST' && $action === 'public-submit') {
    $input = get_input();
    $errors = validate($input, [
        'booking_code' => 'required|min_length[3]|max_length[20]',
        'rating' => 'required|is_natural_no_zero|less_than_equal_to[5]',
        'comment' => 'permit_empty|max_length[1000]',
    ]);
    if ($errors) {
        json_error('Validasi gagal.', 422, $errors);
    }

    $booking = fetch_one('SELECT * FROM bookings WHERE booking_code = ? AND deleted_at IS NULL LIMIT 1', [$input['booking_code']]);
    if (!$booking) {
        json_error('Booking tidak ditemukan.', 404);
    }
    if ($booking['status'] !== 'completed') {
        json_error('Rating hanya bisa diberikan untuk booking yang sudah selesai.', 400);
    }
    if (booking_has_rating($booking['id'])) {
        json_error('Booking ini sudah diberi rating.', 400);
    }

    $rating = (int) $input['rating'];
    list($ratingId, $data) = save_rating($booking, $booking['customer_id'], $rating, $input['comment'] ?? null);
    log_audit('public_submit', 'ratings', $ratingId, null, $data);

    json_response([
        'status' => true,
        'message' => 'Terima kasih! Rating berhasil disimpan.',
        'data' => ['id' => $ratingId, 'rating' => $rating],
    ]);
}

// Selain form publik, wajib login sebagai owner atau staff
require_login(['owner', 'staff']);

// GET api/ratings.php?id=1
if ($method === 'GET' && $id) {
    $rating = find_rating($id);
    if (!$rating) {
        json_error('Rating tidak ditemukan.', 404);
    }
    json_response(['status' => true, 'data' => $rating]);
}

// GET api/ratings.php
if ($method === 'GET') {
    $sql = rating_query();
    $params = [];
    if (get_param('therapist_id')) {
        $sql .= ' AND ratings.therapist_id = ?';
        $params[] = get_param('therapist_id');
    }
    if (get_param('rating')) {
        $sql .= ' AND ratings.rating = ?';
        $params[] = get_param('rating');
    }

    $result = paginate($sql, $params, 'rated_at DESC', get_param('page') ?? 1, 20);

    json_response([
        'status' => true,
        'message' => 'Daftar rating berhasil diambil.',
        'data' => $result['data'],
        'pagination' => [
            'current_page' => $result['current_page'],
            'total_pages' => $result['total_pages'],
            'per_page' => $result['per_page'],
            'total' => $result['total'],
        ],
    ]);
}

// POST api/ratings.php  (staff mengisi rating saat checkout)
if ($method === 'POST') {
    $input = get_input();
    $errors = validate($input, [
        'booking_id' => 'required|is_natural_no_zero',
        'customer_id' => 'required|is_natural_no_zero',
        'rating' => 'required|is_natural_no_zero|less_than_equal_to[5]',
        'comment' => 'permit_empty|max_length[1000]',
    ]);
    if ($errors) {
        json_error('Validasi gagal.', 422, $errors);
    }

    $booking = fetch_one('SELECT * FROM bookings WHERE id = ? AND deleted_at IS NULL', [(int) $input['booking_id']]);
    if (!$booking) {
        json_error('Booking tidak ditemukan.', 404);
    }
    if (booking_has_rating($booking['id'])) {
        json_error('Rating untuk booking ini sudah ada.', 400);
    }

    list($ratingId, $data) = save_rating($booking, (int) $input['customer_id'], (int) $input['rating'], $input['comment'] ?? null);
    log_audit('create', 'ratings', $ratingId, null, $data);

    json_response([
        'status' => true,
        'message' => 'Rating berhasil dibuat.',
        'data' => find_rating($ratingId),
    ], 201);
}

not_found_route();
