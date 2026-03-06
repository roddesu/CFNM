<?php
ini_set('display_errors', '0');
error_reporting(0);
define('DOING_API', true);
require_once dirname(__DIR__) . '/config/database.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    json_response(['success' => false, 'error' => 'GET required'], 405);
}

$action_type = $_GET['action_type'] ?? 'all';
$date_from   = $_GET['date_from']   ?? date('Y-m-d', strtotime('-30 days'));
$date_to     = $_GET['date_to']     ?? date('Y-m-d');
$equip_id    = !empty($_GET['equipment_id']) ? (int)$_GET['equipment_id'] : null;
$search      = $_GET['search']      ?? '';
$page        = max(1, (int)($_GET['page'] ?? 1));
$per_page    = 25;
$offset      = ($page - 1) * $per_page;

$where  = ["al.performed_at BETWEEN ? AND ?"];
$params = [$date_from . ' 00:00:00', $date_to . ' 23:59:59'];

if ($action_type !== 'all') {
    $where[]  = 'al.action_type = ?';
    $params[] = $action_type;
}
if ($equip_id) {
    $where[]  = 'al.equipment_id = ?';
    $params[] = $equip_id;
}
if ($search) {
    $q        = '%' . $search . '%';
    $where[]  = '(e.unit_name LIKE ? OR e.brand LIKE ?)';
    $params[] = $q;
    $params[] = $q;
}

$where_sql = 'WHERE ' . implode(' AND ', $where);

$base_sql = "
    SELECT
        al.id,
        al.equipment_id,
        al.action_type,
        al.old_value,
        al.new_value,
        al.performed_at,
        al.performed_by,
        e.unit_name,
        e.brand
    FROM activity_log al
    LEFT JOIN equipment e ON e.id = al.equipment_id
    $where_sql
    ORDER BY al.performed_at DESC
";

$count_sql = "SELECT COUNT(*) FROM activity_log al LEFT JOIN equipment e ON e.id = al.equipment_id $where_sql";

try {
    $total = db_count($count_sql, $params);
    $rows  = db_rows($base_sql . " LIMIT $per_page OFFSET $offset", $params);
    json_response([
        'success'  => true,
        'data'     => $rows,
        'total'    => $total,
        'page'     => $page,
        'per_page' => $per_page,
        'pages'    => (int)ceil($total / $per_page),
    ]);
} catch (Throwable $e) {
    json_response(['success' => false, 'error' => 'Query failed', 'data' => []], 500);
}
