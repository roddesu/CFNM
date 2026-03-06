<?php
ini_set('display_errors', '0');
error_reporting(0);
define('DOING_API', true);
require_once dirname(__DIR__) . '/config/database.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    json_response(['success' => false, 'error' => 'GET required'], 405);
}

$date_from   = $_GET['date_from']   ?? date('Y-m-d', strtotime('-30 days'));
$date_to     = $_GET['date_to']     ?? date('Y-m-d');
$room_id     = !empty($_GET['room_id']) ? (int)$_GET['room_id'] : null;
$status      = $_GET['status']      ?? 'all';   // all | active | inactive
$search      = $_GET['search']      ?? '';
$equip_id    = !empty($_GET['equipment_id']) ? (int)$_GET['equipment_id'] : null;
$format      = $_GET['format']      ?? 'json';
$page        = max(1, (int)($_GET['page'] ?? 1));
$per_page    = 25;
$offset      = ($page - 1) * $per_page;

// Build status CASE expression for SQL
// Active  = equipment.is_active=1 AND has a log row in the date range
// Inactive = equipment.is_active=0 OR no log row in range
$where  = ["il.logged_at BETWEEN ? AND ?"];
$params = [$date_from . ' 00:00:00', $date_to . ' 23:59:59'];

if ($room_id) {
    $where[]  = 'il.room_id = ?';
    $params[] = $room_id;
}
if ($equip_id) {
    $where[]  = 'e.id = ?';
    $params[] = $equip_id;
}
if ($search) {
    $q        = '%' . $search . '%';
    $where[]  = '(e.unit_name LIKE ? OR e.brand LIKE ?)';
    $params[] = $q;
    $params[] = $q;
}

$where_sql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

// Status filter applied after subquery via HAVING / outer WHERE
$status_sql = '';
if ($status === 'active') {
    $status_sql = 'AND e.is_active = 1';
} elseif ($status === 'inactive') {
    $status_sql = 'AND e.is_active = 0';
}

$base_sql = "
    SELECT
        il.id            AS log_id,
        il.equipment_id,
        il.quantity,
        il.port_count,
        il.rack_slot,
        il.logged_at,
        il.logged_by,
        il.notes,
        e.unit_name,
        e.brand,
        e.is_active,
        e.qr_code_path,
        r.name           AS room_name,
        pt.name          AS port_type_name,
        CASE WHEN e.is_active = 1 THEN 'active' ELSE 'inactive' END AS status
    FROM inventory_log il
    JOIN equipment   e  ON e.id  = il.equipment_id
    LEFT JOIN rooms  r  ON r.id  = il.room_id
    LEFT JOIN port_types pt ON pt.id = e.port_type_id
    $where_sql
    $status_sql
    ORDER BY il.logged_at DESC
";

// CSV export
if ($format === 'csv') {
    $rows = db_rows($base_sql, $params);
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="inventory-' . date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['Log ID','Equipment ID','Unit Name','Brand','Quantity','Port Count','Room','Rack Slot','Logged At','Logged By','Status']);
    foreach ($rows as $r) {
        fputcsv($out, [
            $r['log_id'], $r['equipment_id'], $r['unit_name'], $r['brand'],
            $r['quantity'], $r['port_count'], $r['room_name'], $r['rack_slot'],
            $r['logged_at'], $r['logged_by'], $r['status'],
        ]);
    }
    fclose($out);
    exit;
}

// Count for pagination
$count_sql  = "SELECT COUNT(*) FROM inventory_log il JOIN equipment e ON e.id = il.equipment_id LEFT JOIN rooms r ON r.id = il.room_id $where_sql $status_sql";

try {
    $total  = db_count($count_sql, $params);
    $rows   = db_rows($base_sql . " LIMIT $per_page OFFSET $offset", $params);
    json_response([
        'success'    => true,
        'data'       => $rows,
        'total'      => $total,
        'page'       => $page,
        'per_page'   => $per_page,
        'pages'      => (int)ceil($total / $per_page),
    ]);
} catch (Throwable $e) {
    json_response(['success' => false, 'error' => 'Query failed', 'data' => []], 500);
}
