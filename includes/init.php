<?php
// File ini di-include oleh setiap file di folder api/.

ini_set('display_errors', '0');
ini_set('log_errors', '1');
date_default_timezone_set('Asia/Jakarta');

require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/validation.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/queries.php';

header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

// Semua error diubah menjadi response JSON.
set_exception_handler(function ($e) {
    global $pdo;
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }

    if ($e instanceof InvalidArgumentException) {
        json_error($e->getMessage(), 400);
    }
    if ($e instanceof PDOException) {
        error_log($e->getMessage());
        if ($e->getCode() === '23000') {
            json_error('Data duplikat atau terkait dengan data lain.', 409);
        }
        json_error('Database gagal diakses. Periksa konfigurasi dan log PHP.', 500);
    }

    error_log((string) $e);
    json_error('Terjadi kesalahan pada server.', 500);
});

require_once __DIR__ . '/koneksi.php';

$method = $_SERVER['REQUEST_METHOD'];
$id = isset($_GET['id']) && ctype_digit((string) $_GET['id']) ? (int) $_GET['id'] : 0;
$action = get_param('action') ?? '';

// Tolak permintaan POST/PUT/DELETE dari situs lain.
if (in_array($method, ['POST', 'PUT', 'DELETE'], true)
    && ($_SERVER['HTTP_SEC_FETCH_SITE'] ?? '') === 'cross-site') {
    json_error('Permintaan lintas situs ditolak.', 403);
}
