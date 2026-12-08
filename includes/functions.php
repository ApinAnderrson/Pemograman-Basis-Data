<?php
// Fungsi-fungsi bantu yang dipakai oleh semua halaman.

function esc($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function now()
{
    return date('Y-m-d H:i:s');
}

// ---------------------------------------------------------------------------
// Request, redirect, dan pesan flash
// ---------------------------------------------------------------------------

// Nilai dari query string ($_GET), null jika tidak ada.
function get_param($key)
{
    $value = $_GET[$key] ?? null;
    return is_string($value) ? $value : null;
}

// Nilai dari form ($_POST) yang sudah di-trim.
function post($key, $default = '')
{
    $value = $_POST[$key] ?? $default;
    return is_string($value) ? trim($value) : $value;
}

function is_post()
{
    return $_SERVER['REQUEST_METHOD'] === 'POST';
}

function redirect($url)
{
    header('Location: ' . $url);
    exit;
}

// Simpan pesan yang ditampilkan sekali di halaman berikutnya.
function set_flash($message, $type = 'success')
{
    $_SESSION['flash'] = ['message' => $message, 'type' => $type];
}

function get_flash()
{
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $flash;
}

// Token untuk mencegah form dikirim dari situs lain (CSRF).
function csrf_token()
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field()
{
    return '<input type="hidden" name="csrf_token" value="' . csrf_token() . '">';
}

function check_csrf()
{
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || !hash_equals(csrf_token(), $token)) {
        $message = 'Sesi form sudah kedaluwarsa. Silakan muat ulang halaman dan coba lagi.';
        http_response_code(419);
        // Form order di website mengirim lewat fetch dan menunggu JSON
        if (strpos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false) {
            header('Content-Type: application/json; charset=utf-8');
            die(json_encode(['ok' => false, 'message' => $message]));
        }
        die($message);
    }
}

// URL halaman sekarang dengan sebagian parameter GET diganti.
function url_with($changes)
{
    $params = array_merge($_GET, $changes);
    $params = array_filter($params, function ($v) {
        return $v !== null && $v !== '';
    });
    $path = basename($_SERVER['SCRIPT_NAME']);
    return $path . ($params ? '?' . http_build_query($params) : '');
}

// Folder aplikasi di server, misalnya /bengkel (tanpa /admin di belakangnya).
function app_folder()
{
    $folder = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/');
    if (substr($folder, -6) === '/admin') {
        $folder = substr($folder, 0, -6);
    }
    return $folder;
}

// Alamat lengkap aplikasi, misalnya http://localhost/bengkel/rating.php
function app_url($path)
{
    $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    return ($https ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . app_folder() . '/' . $path;
}

// ---------------------------------------------------------------------------
// Format tampilan
// ---------------------------------------------------------------------------

function rupiah($value)
{
    return 'Rp ' . number_format((float) $value, 0, ',', '.');
}

function tanggal($date, $withTime = false)
{
    if (!$date) {
        return '-';
    }
    $bulan = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $time = strtotime($date);
    $text = date('d', $time) . ' ' . $bulan[date('n', $time) - 1] . ' ' . date('Y', $time);
    if ($withTime) {
        $text .= ' ' . date('H:i', $time);
    }
    return $text;
}

// Contoh: Senin, 01 Des 2026
function hari_tanggal($date)
{
    return day_name(date('w', strtotime($date))) . ', ' . tanggal($date);
}

function jam($time)
{
    return $time ? substr($time, 0, 5) : '-';
}

function status_label($status)
{
    $labels = [
        'pending' => 'Menunggu',
        'confirmed' => 'Dikonfirmasi',
        'in_progress' => 'Dikerjakan',
        'awaiting_payment' => 'Menunggu Bayar',
        'completed' => 'Selesai',
        'cancelled' => 'Batal',
        'no_show' => 'Tidak Datang',
        'active' => 'Aktif',
        'inactive' => 'Nonaktif',
        'on_leave' => 'Cuti',
        'paid' => 'Lunas',
        'unpaid' => 'Belum Bayar',
        'refunded' => 'Refund',
    ];
    return $labels[$status] ?? $status;
}

// Label berwarna untuk status (warna ada di assets/css/custom.css).
function badge($status)
{
    return '<span class="badge badge-' . esc($status) . '">' . esc(status_label($status)) . '</span>';
}

function source_label($source)
{
    $labels = ['walk_in' => 'Walk-in', 'whatsapp' => 'WhatsApp', 'phone' => 'Telepon', 'online' => 'Website'];
    return $labels[$source] ?? $source;
}

function payment_method_label($method)
{
    $labels = ['cash' => 'Cash', 'transfer' => 'Transfer', 'qris' => 'QRIS', 'card' => 'Kartu', 'other' => 'Lainnya'];
    return $labels[$method] ?? $method;
}

function role_label($role)
{
    $labels = ['owner' => 'Owner', 'staff' => 'Staff', 'mechanic' => 'Mekanik'];
    return $labels[$role] ?? $role;
}

function day_name($day)
{
    $days = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
    return $days[$day] ?? '';
}

// Bintang rating 1-5.
function stars($rating)
{
    $html = '<span class="stars">';
    for ($i = 1; $i <= 5; $i++) {
        $html .= '<span class="star' . ($i <= round($rating) ? ' filled' : '') . '">&#9733;</span>';
    }
    return $html . '</span>';
}

// Rapikan plat nomor: huruf besar dan satu spasi, misalnya "b 1234  abc" -> "B 1234 ABC".
function format_plate($plate)
{
    return strtoupper(trim(preg_replace('/\s+/', ' ', (string) $plate)));
}

// Kendaraan + plat nomor, misalnya "Toyota Avanza 2019 (B 1234 ABC)".
function vehicle_text($row)
{
    $text = $row['unit_name'] ?: '-';
    if (!empty($row['plate_number'])) {
        $text .= ' (' . $row['plate_number'] . ')';
    }
    return $text;
}

// Pesan error di bawah input form.
function field_error($errors, $field)
{
    return isset($errors[$field]) ? '<p class="text-red-500 text-xs mt-1">' . esc($errors[$field]) . '</p>' : '';
}

// Tombol halaman sebelumnya / berikutnya di bawah tabel.
function pagination_links($result)
{
    if ($result['total_pages'] <= 1) {
        return '';
    }
    $page = $result['current_page'];
    $html = '<div class="flex items-center justify-between mt-4 text-sm text-gray-500">';
    $html .= '<span>Hal. ' . $page . ' dari ' . $result['total_pages'] . ' (' . $result['total'] . ' data)</span>';
    $html .= '<div class="flex gap-1">';
    if ($page > 1) {
        $html .= '<a href="' . esc(url_with(['page' => $page - 1])) . '" class="px-3 py-1.5 border rounded-lg hover:bg-gray-50">Prev</a>';
    }
    if ($page < $result['total_pages']) {
        $html .= '<a href="' . esc(url_with(['page' => $page + 1])) . '" class="px-3 py-1.5 border rounded-lg hover:bg-gray-50">Next</a>';
    }
    return $html . '</div></div>';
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
