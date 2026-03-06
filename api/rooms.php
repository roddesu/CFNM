<?php
ini_set('display_errors', '0');
error_reporting(0);
define('DOING_API', true);
require_once dirname(__DIR__) . '/config/database.php';

header('Content-Type: application/json');
$method = $_SERVER['REQUEST_METHOD'];

// GET
if ($method === 'GET') {
    if (isset($_GET['action']) && $_GET['action'] === 'unassigned_equipment') {
        $equipment = db_rows(
            "SELECT e.id, e.unit_name, e.brand
             FROM equipment e
             WHERE e.is_active = 1 AND e.id NOT IN (SELECT equipment_id FROM rack_slots WHERE equipment_id IS NOT NULL)
             ORDER BY e.unit_name"
        );
        json_response(['success' => true, 'data' => $equipment]);
    }

    // Rack map for a specific room
    if (!empty($_GET['room_id'])) {
        $room_id = (int)$_GET['room_id'];
        $room    = db_row("SELECT * FROM rooms WHERE id = ?", [$room_id]);
        if (!$room) { json_response(['success' => false, 'error' => 'Room not found'], 404); }

        $slots = db_rows(
            "SELECT rs.id, rs.rack_id, rs.slot_number, rs.equipment_id, rs.assigned_at,
                    e.unit_name AS equipment_name, e.brand, 
                    CASE WHEN e.is_active = 1 THEN 'active' ELSE 'inactive' END AS status,
                    e.qr_code_path AS qr_code,
                    pt.name AS port_type
             FROM rack_slots rs
             LEFT JOIN equipment  e  ON e.id  = rs.equipment_id
             LEFT JOIN port_types pt ON pt.id = e.port_type_id
             WHERE rs.room_id = ?
             ORDER BY rs.rack_id, rs.slot_number",
            [$room_id]
        );

        $racks = [];
        foreach ($slots as $slot) {
            $racks[$slot['rack_id']][] = $slot;
        }

        json_response(['success' => true, 'room' => $room, 'racks' => $racks]);
    }

    // List all rooms
    $rooms = db_rows(
        "SELECT r.*, COUNT(rs.id) AS slot_count,
                SUM(CASE WHEN rs.equipment_id IS NOT NULL THEN 1 ELSE 0 END) AS occupied_slots
         FROM rooms r
         LEFT JOIN rack_slots rs ON rs.room_id = r.id
         GROUP BY r.id
         ORDER BY r.name"
    );
    json_response(['success' => true, 'data' => $rooms]);
}

// POST
if ($method === 'POST') {
    $action = $_POST['action'] ?? 'add_room';

    // Assign equipment to slot
    if ($action === 'assign') {
        $room_id      = (int)($_POST['room_id']      ?? 0);
        $rack_id      = trim($_POST['rack_id']       ?? '');
        $slot_number  = (int)($_POST['slot_number']  ?? 0);
        $equipment_id = (int)($_POST['equipment_id'] ?? 0);

        if (!$room_id || !$rack_id || !$slot_number || !$equipment_id) {
            json_response(['success' => false, 'error' => 'Missing fields'], 400);
        }

        // Check slot exists
        $slot = db_row(
            "SELECT id FROM rack_slots WHERE room_id=? AND rack_id=? AND slot_number=?",
            [$room_id, $rack_id, $slot_number]
        );

        if ($slot) {
            db_execute(
                "UPDATE rack_slots SET equipment_id=?, assigned_at=NOW() WHERE id=?",
                [$equipment_id, $slot['id']]
            );
        } else {
            db_insert(
                "INSERT INTO rack_slots (room_id, rack_id, slot_number, equipment_id, assigned_at)
                 VALUES (?, ?, ?, ?, NOW())",
                [$room_id, $rack_id, $slot_number, $equipment_id]
            );
        }
        json_response(['success' => true]);
    }

    // Unassign slot
    if ($action === 'unassign') {
        $room_id     = (int)($_POST['room_id']     ?? 0);
        $rack_id     = trim($_POST['rack_id']      ?? '');
        $slot_number = (int)($_POST['slot_number'] ?? 0);

        db_execute(
            "UPDATE rack_slots SET equipment_id=NULL, assigned_at=NULL
             WHERE room_id=? AND rack_id=? AND slot_number=?",
            [$room_id, $rack_id, $slot_number]
        );
        json_response(['success' => true]);
    }

    // Add rack (bulk slot creation)
    if ($action === 'add_rack') {
        $room_id = (int)($_POST['room_id'] ?? 0);
        $rack_id = strtoupper(trim($_POST['rack_id'] ?? ''));
        $slots   = max(1, min(42, (int)($_POST['slots'] ?? 12)));

        if (!$room_id || !$rack_id) {
            json_response(['success' => false, 'error' => 'room_id and rack_id required'], 400);
        }

        $added = 0;
        for ($s = 1; $s <= $slots; $s++) {
            $existing = db_row(
                "SELECT id FROM rack_slots WHERE room_id=? AND rack_id=? AND slot_number=?",
                [$room_id, $rack_id, $s]
            );
            if (!$existing) {
                db_insert(
                    "INSERT INTO rack_slots (room_id, rack_id, slot_number) VALUES (?,?,?)",
                    [$room_id, $rack_id, $s]
                );
                $added++;
            }
        }
        json_response(['success' => true, 'added' => $added]);
    }

    // Add room
    $name        = trim($_POST['name']        ?? '');
    $floor       = trim($_POST['floor']       ?? '');
    $description = trim($_POST['description'] ?? '');
    if (!$name || !$floor) {
        json_response(['success' => false, 'error' => 'name and floor are required'], 400);
    }
    $id = db_insert(
        "INSERT INTO rooms (name, floor, description) VALUES (?, ?, ?)",
        [$name, $floor, $description]
    );
    json_response(['success' => true, 'id' => (int)$id]);
}

json_response(['success' => false, 'error' => 'Method not allowed'], 405);
