<?php
require_once __DIR__ . '/config/auth.php';

$category = trim($_GET['category'] ?? '');
$service = $category;

$map = [
    'Catering Services' => 'Catering',
    'Catering' => 'Catering',
    'Decoration' => 'Decoration',
    'Photography' => 'Photography',
    'Venue Booking' => 'Venue Booking',
    'Music & DJ' => 'Music & DJ',
    'Makeup Artist' => 'Makeup Artist',
];

if (isset($map[$category])) {
    $service = $map[$category];
}

$params = [];
if ($service !== '') {
    $params['service'] = $service;
}
if (!empty($_GET['city'])) {
    $params['city'] = $_GET['city'];
}
if (!empty($_GET['event_id'])) {
    $params['event_id'] = (int)$_GET['event_id'];
}

$target = 'user/search_services.php';
if ($params) {
    $target .= '?' . http_build_query($params);
}

header('Location: ' . $target);
exit;
