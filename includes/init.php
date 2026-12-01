<?php
// File ini di-include di baris paling atas setiap halaman.

ini_set('display_errors', '0');
ini_set('log_errors', '1');
date_default_timezone_set('Asia/Jakarta');

require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/validation.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/queries.php';

// Tampilkan pesan sederhana jika terjadi error yang tidak tertangani.
set_exception_handler(function ($e) {
    global $pdo;
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log((string) $e);

    if ($e instanceof InvalidArgumentException) {
        $message = $e->getMessage();
    } elseif ($e instanceof PDOException && strpos($e->getMessage(), "'created_by' cannot be null") !== false) {
        $message = 'Database masih versi lama. Jalankan database/update_booking_website.sql di phpMyAdmin supaya booking dari website bisa disimpan.';
    } elseif ($e instanceof PDOException && $e->getCode() === '23000') {
        $message = 'Data duplikat atau masih terkait dengan data lain.';
    } elseif ($e instanceof PDOException) {
        // Pesan sesuai penyebab yang paling sering terjadi
        $code = $e->errorInfo[1] ?? $e->getCode();
        if ($code == 2002) {
            $message = 'Tidak bisa terhubung ke MySQL. Pastikan MySQL sudah di-Start di XAMPP dan port di config/database.php sama dengan port MySQL (biasanya 3306).';
        } elseif ($code == 1049 || $code == 1044) {
            $message = 'Database belum ada (atau user MySQL tidak punya akses). Buat database "smpdb" di phpMyAdmin lalu impor database/smpdb.sql.';
        } elseif ($code == 1045) {
            $message = 'Username atau password MySQL salah. Periksa config/database.php.';
        } elseif ($code == 1146 || $code == 1054) {
            $message = 'Tabel database belum lengkap. Impor database/smpdb.sql, atau jalankan database/update_booking_website.sql untuk database lama.';
        } else {
            $message = 'Database gagal diakses. Periksa config/database.php dan pastikan MySQL berjalan.';
        }
    } else {
        $message = 'Terjadi kesalahan pada server.';
    }

    http_response_code(500);

    // Form booking website mengirim lewat fetch dan menunggu JSON
    if (strpos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok' => false, 'message' => $message]);
        return;
    }

    echo '<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><title>Error</title>'
        . '<script src="https://cdn.tailwindcss.com"></script></head>'
        . '<body class="bg-gray-50 min-h-screen flex items-center justify-center p-4">'
        . '<div class="bg-white rounded-2xl shadow-sm p-8 max-w-md text-center">'
        . '<h1 class="text-xl font-bold text-gray-800 mb-2">Terjadi Kesalahan</h1>'
        . '<p class="text-gray-600 mb-6">' . esc($message) . '</p>'
        . '<a href="javascript:history.back()" class="text-sm text-gray-500 hover:underline">&larr; Kembali</a>'
        . '</div></body></html>';
});

require_once __DIR__ . '/koneksi.php';

start_session();

// Semua form POST wajib membawa token CSRF.
if (is_post()) {
    check_csrf();
}
