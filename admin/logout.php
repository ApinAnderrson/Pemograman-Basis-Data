<?php
require_once __DIR__ . '/../includes/init.php';

if (!empty($_SESSION['user_id'])) {
    log_audit('logout', 'users', $_SESSION['user_id']);
}
clear_session();
redirect('login.php');
