<?php
require_once 'config/auth.php';
session_unset();
session_destroy();
header('Location: login.php?logout=1');
exit;