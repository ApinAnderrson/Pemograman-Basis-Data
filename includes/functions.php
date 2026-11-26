<?php
// Fungsi-fungsi bantu yang dipakai oleh semua file di folder api/.

function esc($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function now()
{
    return date('Y-m-d H:i:s');
}

// ---------------------------------------------------------------------------
// Response JSON
// ---------------------------------------------------------------------------

function json_response($data, $status = 200)
{
    // Jika masih ada transaksi database yang belum di-commit, batalkan.
    global $pdo;
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }

    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

function json_error($message, $status = 400, $errors = null)
{
    $data = ['status' => false, 'message' => $message];
    if ($errors !== null) {
        $data['errors'] = $errors;
    }
    json_response($data, $status);
}

function not_found_route()
{
    json_error('Halaman atau endpoint tidak ditemukan.', 404);
}

// ---------------------------------------------------------------------------
// Input dari request
// ---------------------------------------------------------------------------

// Data dari body request (JSON) atau dari $_POST.
function get_input()
{
    static $input = null;
    if ($input !== null) {
        return $input;
    }

    $contentType = strtolower(trim(explode(';', $_SERVER['CONTENT_TYPE'] ?? '')[0]));
    if ($contentType !== 'application/json') {
        $input = $_POST;
        return $input;
    }

    $data = json_decode(file_get_contents('php://input'), true);
    if (!is_array($data)) {
        throw new InvalidArgumentException('Format JSON tidak valid.');
    }
    $input = $data;
    return $input;
}

// Nilai dari query string ($_GET), null jika tidak ada.
function get_param($key)
{
    $value = $_GET[$key] ?? null;
    return is_string($value) ? $value : null;
}

// ---------------------------------------------------------------------------
// Query database
// ---------------------------------------------------------------------------

function db_query($sql, $params = [])
{
    $stmt = db()->prepare($sql);
    $stmt->execute(array_values($params));
    return $stmt;
}

function fetch_one($sql, $params = [])
{
    $row = db_query($sql, $params)->fetch();
    return $row ?: null;
}

function fetch_all($sql, $params = [])
{
    return db_query($sql, $params)->fetchAll();
}

function fetch_value($sql, $params = [])
{
    return db_query($sql, $params)->fetchColumn();
}

// INSERT satu baris, mengembalikan id baru.
function db_insert($table, $data)
{
    $columns = '`' . implode('`, `', array_keys($data)) . '`';
    $placeholders = implode(', ', array_fill(0, count($data), '?'));
    db_query("INSERT INTO `$table` ($columns) VALUES ($placeholders)", array_values($data));
    return (int) db()->lastInsertId();
}

// UPDATE satu baris berdasarkan id.
function db_update($table, $data, $id)
{
    if (!$data) {
        return;
    }
    $sets = [];
    foreach (array_keys($data) as $column) {
        $sets[] = "`$column` = ?";
    }
    $params = array_values($data);
    $params[] = $id;
    db_query("UPDATE `$table` SET " . implode(', ', $sets) . ' WHERE id = ?', $params);
}

// Soft delete: isi kolom deleted_at.
function soft_delete($table, $id)
{
    db_query("UPDATE `$table` SET deleted_at = ? WHERE id = ? AND deleted_at IS NULL", [now(), $id]);
}

// Menjalankan beberapa query sekaligus dalam satu transaksi.
function db_transaction($callback)
{
    $pdo = db();
    if ($pdo->inTransaction()) {
        return $callback();
    }

    $pdo->beginTransaction();
    try {
        $result = $callback();
        $pdo->commit();
        return $result;
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

// Escape karakter % dan _ untuk pencarian LIKE ... ESCAPE '!'.
function like_value($value, $side = 'both')
{
    $value = strtr($value, ['!' => '!!', '%' => '!%', '_' => '!_']);
    return $side === 'after' ? $value . '%' : '%' . $value . '%';
}

// Membuat "?, ?, ?" untuk query IN (...).
function placeholders($values)
{
    return implode(', ', array_fill(0, count($values), '?'));
}

// Mengambil data per halaman.
// $sql adalah query SELECT tanpa ORDER BY / LIMIT, $orderBy ditambahkan setelah dihitung.
function paginate($sql, $params, $orderBy, $page, $perPage)
{
    $perPage = min(100, max(1, (int) $perPage));
    $total = (int) fetch_value("SELECT COUNT(*) FROM ($sql) AS hitung", $params);
    $totalPages = (int) ceil($total / $perPage);
    $page = min(max(1, (int) $page), max(1, $totalPages));
    $offset = ($page - 1) * $perPage;

    $rows = fetch_all("$sql ORDER BY $orderBy LIMIT $perPage OFFSET $offset", $params);

    return [
        'data' => $rows,
        'current_page' => $page,
        'total_pages' => $totalPages,
        'per_page' => $perPage,
        'total' => $total,
    ];
}

// ---------------------------------------------------------------------------
// Audit log, notifikasi, dan pengaturan
// ---------------------------------------------------------------------------

function log_audit($action, $tableName, $recordId, $oldValues = null, $newValues = null)
{
    db_insert('audit_logs', [
        'user_id' => $_SESSION['user_id'] ?? null,
        'user_name' => $_SESSION['user_name'] ?? null,
        'action' => $action,
        'table_name' => $tableName,
        'record_id' => $recordId,
        'old_values' => $oldValues ? json_encode($oldValues) : null,
        'new_values' => $newValues ? json_encode($newValues) : null,
        'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
        'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? null,
        'created_at' => now(),
    ]);
}

function create_notification($userId, $title, $message, $type = 'system', $referenceId = null)
{
    db_insert('notifications', [
        'user_id' => $userId,
        'title' => $title,
        'message' => $message,
        'type' => $type,
        'reference_id' => $referenceId,
        'created_at' => now(),
    ]);
}

function get_setting($key, $default = null)
{
    $row = fetch_one('SELECT value FROM settings WHERE `key` = ? LIMIT 1', [$key]);
    return $row ? $row['value'] : $default;
}

function set_setting($key, $value)
{
    $row = fetch_one('SELECT id FROM settings WHERE `key` = ? LIMIT 1', [$key]);
    if ($row) {
        db_update('settings', ['value' => $value, 'updated_at' => now()], $row['id']);
    } else {
        db_insert('settings', ['key' => $key, 'value' => $value, 'created_at' => now(), 'updated_at' => now()]);
    }
}

function verify_recaptcha($secret, $token)
{
    $ch = curl_init('https://www.google.com/recaptcha/api/siteverify');
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => http_build_query(['secret' => $secret, 'response' => $token]),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 8,
    ]);
    $body = curl_exec($ch);
    curl_close($ch);

    $result = is_string($body) ? json_decode($body, true) : null;
    return ($result['success'] ?? false) === true;
}
