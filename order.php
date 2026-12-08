<?php
// Menerima form order dari website (index.php) dan menyimpannya
// langsung ke database sistem bengkel sebagai order servis baru (status pending, sumber online).
//
// - Customer dicari berdasarkan nomor WhatsApp, kalau belum ada dibuat baru.
// - Staff dan owner mendapat notifikasi di panel admin.
// - Pengunjung diarahkan ke WhatsApp admin dengan kode order.
require_once __DIR__ . '/includes/init.php';
require_once __DIR__ . '/config/website.php';

$wantsJson = strpos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false;

function respond($ok, $message, $extra = [], $code = 200)
{
    global $wantsJson;
    if ($wantsJson) {
        http_response_code($code);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => $ok, 'message' => $message] + $extra);
    } else {
        // Jika JavaScript mati, kembali ke halaman utama
        header('Location: index.php?order=' . ($ok ? 'success' : 'error') . '#order');
    }
    exit;
}

// Ubah nomor ke format 08xxx supaya customer yang sama tidak tercatat dua kali
function normalize_phone($phone)
{
    $phone = preg_replace('/[^0-9]/', '', $phone);
    if (substr($phone, 0, 2) === '62') {
        $phone = '0' . substr($phone, 2);
    }
    return $phone;
}

if (!is_post()) {
    respond(false, 'Metode tidak diizinkan.', [], 405);
}

// Honeypot: field tersembunyi, biasanya hanya diisi oleh bot
if (!empty($_POST['website'])) {
    respond(true, 'Terima kasih!');
}

$name = post('name');
$phone = normalize_phone(post('phone'));
$unitName = post('unit_name');
$plate = format_plate(post('plate_number'));
$serviceId = (int) post('service_id');
$date = post('date');
$time = post('time');
$note = post('note');

$service = fetch_one('SELECT * FROM services WHERE id = ? AND is_active = 1 AND deleted_at IS NULL', [$serviceId]);

$errors = [];
if (mb_strlen($name) < 2 || mb_strlen($name) > 80) {
    $errors[] = 'Nama wajib diisi.';
}
if ($unitName === '' || mb_strlen($unitName) > 150) {
    $errors[] = 'Isi merk dan tipe mobil yang mau diservis.';
}
if (!preg_match('/^[A-Z0-9 ]{3,15}$/', $plate)) {
    $errors[] = 'Plat nomor tidak valid.';
}
if (!preg_match('/^08[0-9]{7,12}$/', $phone)) {
    $errors[] = 'Nomor WhatsApp tidak valid.';
}
if (!$service) {
    $errors[] = 'Pilih layanan yang tersedia.';
}
if (!is_valid_date($date) || $date < date('Y-m-d')) {
    $errors[] = 'Tanggal tidak valid.';
}
if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $time) || $time < '08:00' || $time > '16:00') {
    $errors[] = 'Jam kedatangan antara 08.00 - 16.00.';
} elseif ($date === date('Y-m-d') && $time <= date('H:i')) {
    $errors[] = 'Jam order hari ini sudah lewat.';
}
if (mb_strlen($note) > 500) {
    $errors[] = 'Catatan terlalu panjang.';
}
if ($errors) {
    respond(false, implode(' ', $errors), ['errors' => $errors], 422);
}

$endTime = date('H:i:s', strtotime($time) + $service['duration_minutes'] * 60);

$order = db_transaction(function () use ($name, $phone, $unitName, $plate, $service, $date, $time, $endTime, $note) {
    // Cari customer dengan nomor yang sama, atau buat baru
    $customer = fetch_one(
        'SELECT * FROM customers WHERE deleted_at IS NULL AND phone IN (?, ?, ?) ORDER BY id LIMIT 1',
        [$phone, '62' . substr($phone, 1), '+62' . substr($phone, 1)]
    );
    if (!$customer) {
        $customerId = db_insert('customers', [
            'name' => $name,
            'phone' => $phone,
            'notes' => 'Daftar lewat website',
            'total_visits' => 0,
            'loyalty_points' => 0,
            'is_member' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $customer = ['id' => $customerId, 'name' => $name];
    }

    $row = [
        'order_code' => generate_order_code($date),
        'customer_id' => $customer['id'],
        'mechanic_id' => null,      // mekanik dipilih staff saat konfirmasi
        'workbench_id' => null,
        'service_id' => $service['id'],
        'unit_name' => $unitName,
        'plate_number' => $plate,
        'status' => 'pending',
        'order_date' => $date,
        'start_time' => $time,
        'end_time' => $endTime,
        'source' => 'online',
        'notes' => $note !== '' ? $note : null,
        'created_by' => null,        // dibuat oleh pengunjung website, bukan user admin
    ];
    $orderId = db_insert('orders', $row + ['created_at' => now(), 'updated_at' => now()]);
    save_order_services($orderId, [$service['id']]);

    // Catat di audit log sebagai "Website"
    db_insert('audit_logs', [
        'user_id' => null,
        'user_name' => 'Website',
        'action' => 'create',
        'table_name' => 'orders',
        'record_id' => $orderId,
        'new_values' => json_encode($row),
        'ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
        'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? null,
        'created_at' => now(),
    ]);

    // Notifikasi ke owner dan staff
    $message = "Order servis online {$row['order_code']} dari {$customer['name']}: {$unitName} {$plate} ({$service['name']}) pada "
        . tanggal($date) . ' jam ' . $time . '. Pilih mekanik lalu konfirmasi.';
    foreach (fetch_all("SELECT id FROM users WHERE role IN ('owner', 'staff') AND is_active = 1 AND deleted_at IS NULL") as $user) {
        create_notification($user['id'], 'Order Online Baru', $message, 'order', $orderId);
    }

    return $row + ['id' => $orderId];
});

// (Opsional) email ke admin, aktif jika server mendukung mail()
$body = "Order baru {$order['order_code']}\n\nNama: $name\nWA: $phone\nMobil: $unitName ($plate)\nLayanan: {$service['name']}\n"
    . 'Jadwal: ' . tanggal($date) . ", $time\nCatatan: " . ($note ?: '-');
@mail($site['email'], "Order Baru {$order['order_code']} - {$service['name']}", $body, 'Content-Type: text/plain; charset=UTF-8');

// Link WhatsApp ke admin dengan pesan otomatis
$waText = "Halo {$site['name']}, saya ingin booking servis mobil:\n"
    . "• Nama: $name\n• Mobil: $unitName\n• Plat: $plate\n• Layanan: {$service['name']}\n• Jadwal: " . tanggal($date) . ", jam $time\n"
    . ($note ? "• Keluhan: $note\n" : '')
    . "Kode order: {$order['order_code']}";
$waLink = 'https://wa.me/' . $site['whatsapp'] . '?text=' . rawurlencode($waText);

respond(true, "Booking {$order['order_code']} terkirim! Kamu akan diarahkan ke WhatsApp untuk konfirmasi.", [
    'id' => $order['order_code'],
    'whatsapp' => $waLink,
    'csrf' => csrf_token(),
]);
