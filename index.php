<?php
require_once __DIR__ . '/config/database.php';

$page = $_GET['page'] ?? 'dashboard';

$allowed_pages = [
    'dashboard', 'register-equipment', 'scanner',
    'inventory-log', 'activity-log', 'rack-map', 'equipment-hub',
];

if (!in_array($page, $allowed_pages, true)) {
    $page = 'dashboard';
}

$page_file = __DIR__ . '/pages/' . $page . '.php';

if (!file_exists($page_file)) {
    $page = 'dashboard';
    $page_file = __DIR__ . '/pages/dashboard.php';
}

$page_slug = $page;

require_once $page_file;
