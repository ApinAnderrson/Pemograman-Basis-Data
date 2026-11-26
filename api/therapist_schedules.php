<?php
// Jadwal kerja mingguan therapist.
require_once __DIR__ . '/../includes/init.php';

require_login(['owner']);

function add_day_name($schedule)
{
    $dayNames = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
    $schedule['day_name'] = $dayNames[$schedule['day_of_week']] ?? '';
    return $schedule;
}

function find_schedule($id)
{
    return fetch_one('SELECT * FROM therapist_schedules WHERE id = ?', [$id]);
}

function schedule_exists($therapistId, $dayOfWeek)
{
    return (bool) fetch_one(
        'SELECT id FROM therapist_schedules WHERE therapist_id = ? AND day_of_week = ? LIMIT 1',
        [$therapistId, $dayOfWeek]
    );
}

function therapist_exists($id)
{
    return (bool) fetch_one('SELECT id FROM therapists WHERE id = ? AND deleted_at IS NULL', [$id]);
}

// GET api/therapist_schedules.php
if ($method === 'GET') {
    $sql = 'SELECT therapist_schedules.*, therapists.name AS therapist_name
            FROM therapist_schedules
            LEFT JOIN therapists ON therapists.id = therapist_schedules.therapist_id
            WHERE 1 = 1';
    $params = [];

    foreach (['therapist_id', 'day_of_week', 'is_available'] as $filter) {
        $value = get_param($filter);
        if ($value !== null && $value !== '') {
            $sql .= " AND therapist_schedules.$filter = ?";
            $params[] = $value;
        }
    }
    $sql .= ' ORDER BY therapist_schedules.therapist_id ASC, therapist_schedules.day_of_week ASC, therapist_schedules.start_time ASC';

    json_response([
        'status' => true,
        'message' => 'Therapist schedules retrieved successfully.',
        'data' => array_map('add_day_name', fetch_all($sql, $params)),
    ]);
}

// POST api/therapist_schedules.php
if ($method === 'POST') {
    $input = get_input();
    $errors = validate($input, [
        'therapist_id' => 'required|is_natural_no_zero',
        'day_of_week' => 'required|is_natural|less_than[7]',
        'start_time' => 'required|valid_time',
        'end_time' => 'required|valid_time',
        'is_available' => 'permit_empty|in_list[0,1]',
    ]);
    if ($errors) {
        json_error('Validation failed.', 422, $errors);
    }

    $therapistId = (int) $input['therapist_id'];
    $dayOfWeek = (int) $input['day_of_week'];

    if (!therapist_exists($therapistId)) {
        json_error('Therapist not found.', 404);
    }
    if ($input['start_time'] >= $input['end_time']) {
        json_error('End time must be after start time.', 422);
    }
    if (schedule_exists($therapistId, $dayOfWeek)) {
        json_error('Therapist already has a schedule for this day. Please update the existing schedule instead.', 409);
    }

    $data = [
        'therapist_id' => $therapistId,
        'day_of_week' => $dayOfWeek,
        'start_time' => $input['start_time'],
        'end_time' => $input['end_time'],
        'is_available' => $input['is_available'] ?? 1,
    ];
    $newId = db_insert('therapist_schedules', $data + ['created_at' => now(), 'updated_at' => now()]);

    log_audit('create', 'therapist_schedules', $newId, null, $data);

    json_response([
        'status' => true,
        'message' => 'Therapist schedule created successfully.',
        'data' => add_day_name(find_schedule($newId)),
    ], 201);
}

// PUT api/therapist_schedules.php?id=1
if ($method === 'PUT' && $id) {
    $schedule = find_schedule($id);
    if (!$schedule) {
        json_error('Therapist schedule not found.', 404);
    }

    $input = get_input();
    $errors = validate($input, [
        'therapist_id' => 'permit_empty|is_natural_no_zero',
        'day_of_week' => 'permit_empty|is_natural|less_than[7]',
        'start_time' => 'permit_empty|valid_time',
        'end_time' => 'permit_empty|valid_time',
        'is_available' => 'permit_empty|in_list[0,1]',
    ]);
    if ($errors) {
        json_error('Validation failed.', 422, $errors);
    }

    $startTime = $input['start_time'] ?? $schedule['start_time'];
    $endTime = $input['end_time'] ?? $schedule['end_time'];
    if ($startTime >= $endTime) {
        json_error('End time must be after start time.', 422);
    }

    if (isset($input['day_of_week']) && $input['day_of_week'] != $schedule['day_of_week']
        && schedule_exists($schedule['therapist_id'], $input['day_of_week'])) {
        json_error('Therapist already has a schedule for this day.', 409);
    }

    if (isset($input['therapist_id'])) {
        if (!therapist_exists($input['therapist_id'])) {
            json_error('Therapist not found.', 404);
        }
        if ($input['therapist_id'] != $schedule['therapist_id']
            && schedule_exists($input['therapist_id'], $input['day_of_week'] ?? $schedule['day_of_week'])) {
            json_error('Therapist already has a schedule for this day.', 409);
        }
    }

    $updateData = [];
    foreach (['therapist_id', 'day_of_week', 'start_time', 'end_time', 'is_available'] as $field) {
        if (isset($input[$field])) {
            $updateData[$field] = $input[$field];
        }
    }
    if (!$updateData) {
        json_error('No data to update.', 400);
    }

    db_update('therapist_schedules', $updateData + ['updated_at' => now()], $id);
    log_audit('update', 'therapist_schedules', $id, $schedule, $updateData);

    json_response([
        'status' => true,
        'message' => 'Therapist schedule updated successfully.',
        'data' => add_day_name(find_schedule($id)),
    ]);
}

// DELETE api/therapist_schedules.php?id=1
if ($method === 'DELETE' && $id) {
    $schedule = find_schedule($id);
    if (!$schedule) {
        json_error('Therapist schedule not found.', 404);
    }

    log_audit('delete', 'therapist_schedules', $id, $schedule, null);
    db_query('DELETE FROM therapist_schedules WHERE id = ?', [$id]);

    json_response(['status' => true, 'message' => 'Therapist schedule deleted successfully.']);
}

not_found_route();
