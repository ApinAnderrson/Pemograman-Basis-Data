<?php
// Halaman awal: arahkan ke dashboard sesuai peran, atau ke login.
require_once __DIR__ . '/../includes/init.php';

$user = current_user();
redirect($user ? home_page($user['role']) : 'login.php');
