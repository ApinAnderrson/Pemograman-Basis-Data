<?php
// Pengaturan koneksi MySQL. Default XAMPP: host 127.0.0.1, port 3306, user root, password kosong.
// Jika MySQL di XAMPP kamu memakai port lain (lihat XAMPP Control Panel), ubah 'port'.

return [
    'host'     => getenv('SPA_DB_HOST') ?: '127.0.0.1',
    'port'     => getenv('SPA_DB_PORT') ?: '3306',
    'database' => getenv('SPA_DB_NAME') ?: 'bengkel_rc',
    'username' => getenv('SPA_DB_USER') ?: 'root',
    'password' => getenv('SPA_DB_PASSWORD') ?: '',
];
