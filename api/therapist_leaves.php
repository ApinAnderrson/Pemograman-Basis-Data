<?php
// Data cuti therapist.
require_once __DIR__ . '/../includes/init.php';

require_login(['owner']);

function find_leave($id)
{
    return fetch_one(
        'SELECT therapist_leaves.*, therapists.name AS therapist_name
         FROM therapist_leaves
         LEFT JOIN therapists ON therapists.id = therapist_leaves.therapist_id
         WHERE therapist_leaves.deleted_at IS NULL AND therapist_leaves.id = ?',
        [$id]
    );
}

function leave_exists($therapistId, $leaveDate, $exceptId = 0)
{
    return (bool) fetch_one(
        'SELECT id FROM therapist_leaves
         WHERE therapist_id = ? AND leave_date = ? AND id != ? AND deleted_at IS NULL LIMIT 1',
        [$therapistId, $leaveDate, $exceptId]
    );
}

function therapist_exists($id)
{
    return (bool) fetch_one('SELECT id FROM therapists WHERE id = ? AND deleted_at IS NULL', [$id]);
}

// GET api/therapist_leaves.php
if ($method === 'GET') {
    $sql = 'SELECT therapist_leaves.*, therapists.name AS therapist_name
            FROM therapist_leaves
            LEFT JOIN therapists ON therapists.id = therapist_leaves.therapist_id
            WHERE therapist_leaves.deleted_at IS NULL';
    $params = [];

    if (get_param('therapist_id')) {
        $sql .= ' AND therapist_leaves.therapist_id = ?';
        $params[] = get_param('therapist_id');
    }
    if (get_param('date_from')) {
        $sql .= ' AND therapist_leaves.leave_date >= ?';
        $params[] = get_param('date_from');
    }
    if (get_param('date_to')) {
        $sql .= ' AND therapist_leaves.leave_date <= ?';
        $params[] = get_param('date_to');
    }

    $result = paginate($sql, $params, 'leave_date DESC', get_param('page') ?? 1, 20);

    json_response([
        'status' => true,
        'message' => 'Daftar cuti therapist berhasil diambil.',
        'data' => $result['data'],
        'pagination' => [
            'current_page' => $result['current_page'],
            'total_pages' => $result['total_pages'],
            'per_page' => $result['per_page'],
            'total' => $result['total'],
        ],
    ]);
}

// POST api/therapist_leaves.php
if ($method === 'POST') {
    $input = get_input();
    $errors = validate($input, [
        'therapist_id' => 'required|is_natural_no_zero',
        'leave_date' => 'required|valid_date',
        'reason' => 'permit_empty|max_length[255]',
    ]);
    if ($errors) {
        json_error('Validasi gagal.', 422, $errors);
    }

    $therapistId = (int) $input['therapist_id'];
    $leaveDate = $input['leave_date'];

    if (!therapist_exists($therapistId)) {
        json_error('Therapist tidak ditemukan.', 404);
    }
    if (leave_exists($therapistId, $leaveDate)) {
        json_error('Cuti pada tanggal ' . $leaveDate . ' untuk therapist ini sudah ada.', 400);
    }

    $data = [
        'therapist_id' => $therapistId,
        'leave_date' => $leaveDate,
        'reason' => $input['reason'] ?? null,
        'created_by' => $_SESSION['user_id'],
    ];
    $leaveId = db_insert('therapist_leaves', $data + ['created_at' => now(), 'updated_at' => now()]);

    log_audit('create', 'therapist_leaves', $leaveId, null, $data);

    json_response([
        'status' => true,
        'message' => 'Cuti therapist berhasil dibuat.',
        'data' => find_leave($leaveId),
    ], 201);
}

// PUT api/therapist_leaves.php?id=1
if ($method === 'PUT' && $id) {
    $leave = find_leave($id);
    if (!$leave) {
        json_error('Cuti therapist tidak ditemukan.', 404);
    }

    $input = get_input();
    $errors = validate($input, [
        'therapist_id' => 'permit_empty|is_natural_no_zero',
        'leave_date' => 'permit_empty|valid_date',
        'reason' => 'permit_empty|max_length[255]',
    ]);
    if ($errors) {
        json_error('Validasi gagal.', 422, $errors);
    }

    $newTherapistId = $input['therapist_id'] ?? null;
    $newLeaveDate = $input['leave_date'] ?? null;
    $newReason = $input['reason'] ?? null;

    $targetTherapistId = $newTherapistId ? (int) $newTherapistId : $leave['therapist_id'];
    $targetLeaveDate = $newLeaveDate ? $newLeaveDate : $leave['leave_date'];

    $changed = ($newTherapistId && (int) $newTherapistId != $leave['therapist_id'])
        || ($newLeaveDate && $newLeaveDate != $leave['leave_date']);
    if ($changed && leave_exists($targetTherapistId, $targetLeaveDate, $id)) {
        json_error('Cuti pada tanggal ' . $targetLeaveDate . ' untuk therapist ini sudah ada.', 400);
    }

    $data = [];
    if ($newTherapistId) {
        if (!therapist_exists((int) $newTherapistId)) {
            json_error('Therapist tidak ditemukan.', 404);
        }
        $data['therapist_id'] = (int) $newTherapistId;
    }
    if ($newLeaveDate) {
        $data['leave_date'] = $newLeaveDate;
    }
    if ($newReason !== null) {
        $data['reason'] = $newReason;
    }
    if (!$data) {
        json_error('Tidak ada data yang diupdate.', 400);
    }

    db_update('therapist_leaves', $data + ['updated_at' => now()], $id);
    log_audit('update', 'therapist_leaves', $id, $leave, $data);

    json_response([
        'status' => true,
        'message' => 'Cuti therapist berhasil diupdate.',
        'data' => find_leave($id),
    ]);
}

// DELETE api/therapist_leaves.php?id=1
if ($method === 'DELETE' && $id) {
    $leave = find_leave($id);
    if (!$leave) {
        json_error('Cuti therapist tidak ditemukan.', 404);
    }

    soft_delete('therapist_leaves', $id);
    log_audit('delete', 'therapist_leaves', $id, $leave, null);

    json_response(['status' => true, 'message' => 'Cuti therapist berhasil dihapus.']);
}

not_found_route();
