<?php
require_once '../config/auth.php';

requireAdmin();

$_SESSION['user_role'] = 'admin';
$_SESSION['user_id'] = $_SESSION['user_id'] ?? 0;
$_SESSION['user_name'] = $_SESSION['user_name'] ?? ($_SESSION['admin_username'] ?? 'Admin');

header('Location: ../dashboard.php');
exit;
