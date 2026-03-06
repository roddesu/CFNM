<?php
ini_set('display_errors', '0');
error_reporting(0);
define('DOING_API', true);
require_once dirname(__DIR__) . '/config/database.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['success' => false, 'error' => 'POST required'], 405);
}

$qr_data = trim($_POST['qr_data'] ?? '');
if (!$qr_data) {
    json_response(['success' => false, 'reason' => 'missing_data', 'message' => 'No QR data provided']);
}

// ── Step 1: Validate QR payload format ──
$pattern = '/^CFNM:EQUIP:(\d+):([a-f0-9]{32})$/';
if (!preg_match($pattern, $qr_data, $matches)) {
    json_response([
        'success' => false,
        'reason'  => 'invalid_qr',
        'message' => 'This QR code does not belong to CFNM.',
    ]);
}

$equipment_id = (int)$matches[1];
$qr_hash      = $matches[2];

// ── Step 2: Look up by BOTH id AND hash (integrity) ──
$equipment = db_row(
    "SELECT e.*, pt.name AS port_type_name
     FROM equipment e
     LEFT JOIN port_types pt ON pt.id = e.port_type_id
     WHERE e.id = ? AND e.qr_hash = ?",
    [$equipment_id, $qr_hash]
);

if (!$equipment) {
    json_response([
        'success' => false,
        'reason'  => 'not_found',
        'message' => 'Equipment not found or QR code is invalid.',
    ]);
}

if (!(int)$equipment['is_active']) {
    json_response([
        'success'   => false,
        'reason'    => 'inactive',
        'message'   => 'This equipment has been decommissioned.',
        'equipment' => [
            'id'        => $equipment['id'],
            'unit_name' => $equipment['unit_name'],
            'brand'     => $equipment['brand'],
        ],
    ]);
}

// ── Step 3: Record update fields ──
$quantity   = max(0, (int)($_POST['quantity']   ?? 1));
$port_count = max(0, (int)($_POST['port_count'] ?? 0));
$room_id    = !empty($_POST['room_id']) ? (int)$_POST['room_id'] : null;
$rack_slot  = trim($_POST['rack_slot'] ?? '');
$logged_by  = trim($_POST['logged_by'] ?? 'Field User');
$notes      = trim($_POST['notes']     ?? '');

// Fetch previous inventory row for comparison
$prev = db_row(
    "SELECT * FROM inventory_log WHERE equipment_id = ? ORDER BY logged_at DESC LIMIT 1",
    [$equipment_id]
);

// ── Step 4: Insert inventory_log ──
$log_id = db_insert(
    "INSERT INTO inventory_log (equipment_id, quantity, port_count, room_id, rack_slot, logged_by, notes)
     VALUES (?, ?, ?, ?, ?, ?, ?)",
    [$equipment_id, $quantity, $port_count, $room_id, $rack_slot ?: null, $logged_by, $notes ?: null]
);

// ── Step 5: Log activity ──
log_activity(
    $equipment_id,
    'update',
    $prev ? ['quantity' => (int)$prev['quantity'], 'port_count' => (int)$prev['port_count']] : null,
    ['quantity' => $quantity, 'port_count' => $port_count, 'via' => 'scan'],
    $logged_by
);

json_response([
    'success'   => true,
    'log_id'    => (int)$log_id,
    'equipment' => [
        'id'             => $equipment['id'],
        'unit_name'      => $equipment['unit_name'],
        'brand'          => $equipment['brand'],
        'description'    => $equipment['description'],
        'port_type_name' => $equipment['port_type_name'],
        'is_active'      => (bool)$equipment['is_active'],
    ],
    'logged'    => [
        'quantity'   => $quantity,
        'port_count' => $port_count,
        'logged_by'  => $logged_by,
    ],
]);
