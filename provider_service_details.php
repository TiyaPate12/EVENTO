<?php
require_once '../config/auth.php';

requireLogin();
requireProvider();

header('Location: Manage_services.php');
exit;
