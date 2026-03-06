<?php
ini_set('display_errors', '0');
error_reporting(0);
define('DOING_API', true);
require_once dirname(__DIR__) . '/config/database.php';

header('Content-Type: application/json');
$method = $_SERVER['REQUEST_METHOD'];

// ── GET ──────────────────────────────────────────────────────
if ($method === 'GET') {
    // Single record
    if (!empty($_GET['id'])) {
        $row = db_row(
            "SELECT e.*, pt.name AS port_type_name
             FROM equipment e
             LEFT JOIN port_types pt ON pt.id = e.port_type_id
             WHERE e.id = ?",
            [(int)$_GET['id']]
        );
        if (!$row) { json_response(['success' => false, 'error' => 'Not found'], 404); }
        json_response(['success' => true, 'data' => $row]);
    }

    // List with optional filters
    $where  = [];
    $params = [];

    if (isset($_GET['active'])) {
        $where[]  = 'e.is_active = ?';
        $params[] = (int)$_GET['active'];
    }
    if (!empty($_GET['search'])) {
        $q        = '%' . $_GET['search'] . '%';
        $where[]  = '(e.unit_name LIKE ? OR e.brand LIKE ? OR e.description LIKE ?)';
        $params   = array_merge($params, [$q, $q, $q]);
    }

    $sql = "SELECT e.*, pt.name AS port_type_name
            FROM equipment e
            LEFT JOIN port_types pt ON pt.id = e.port_type_id";
    if ($where) { $sql .= ' WHERE ' . implode(' AND ', $where); }
    $sql .= ' ORDER BY e.created_at DESC';

    $rows = db_rows($sql, $params);
    json_response(['success' => true, 'data' => $rows, 'total' => count($rows)]);
}

// ── POST ─────────────────────────────────────────────────────
if ($method === 'POST') {
    $action = $_POST['action'] ?? 'register';

    // ── Deactivate ──
    if ($action === 'deactivate') {
        $id = (int)($_POST['id'] ?? 0);
        if (!$id) { json_response(['success' => false, 'error' => 'Missing id'], 400); }

        $old = db_row("SELECT * FROM equipment WHERE id = ?", [$id]);
        if (!$old) { json_response(['success' => false, 'error' => 'Not found'], 404); }

        db_execute("UPDATE equipment SET is_active = 0 WHERE id = ?", [$id]);
        log_activity($id, 'delete',
            ['is_active' => 1, 'unit_name' => $old['unit_name']],
            ['is_active' => 0],
            $_POST['performed_by'] ?? 'System'
        );
        json_response(['success' => true]);
    }

    // ── Activate ──
    if ($action === 'activate') {
        $id = (int)($_POST['id'] ?? 0);
        if (!$id) { json_response(['success' => false, 'error' => 'Missing id'], 400); }

        db_execute("UPDATE equipment SET is_active = 1 WHERE id = ?", [$id]);
        log_activity($id, 'update',
            ['is_active' => 0],
            ['is_active' => 1],
            $_POST['performed_by'] ?? 'System'
        );
        json_response(['success' => true]);
    }

    // ── Update / Rename ──
    if ($action === 'update') {
        $id = (int)($_POST['id'] ?? 0);
        if (!$id) { json_response(['success' => false, 'error' => 'Missing id'], 400); }

        $old = db_row("SELECT * FROM equipment WHERE id = ?", [$id]);
        if (!$old) { json_response(['success' => false, 'error' => 'Not found'], 404); }

        $unit_name    = trim($_POST['unit_name']    ?? $old['unit_name']);
        $brand        = trim($_POST['brand']         ?? $old['brand']);
        $description  = trim($_POST['description']  ?? $old['description']);
        $port_type_id = !empty($_POST['port_type_id']) ? (int)$_POST['port_type_id'] : $old['port_type_id'];

        if (!$unit_name || !$brand) {
            json_response(['success' => false, 'error' => 'unit_name and brand are required'], 400);
        }

        db_execute(
            "UPDATE equipment SET unit_name=?, brand=?, description=?, port_type_id=? WHERE id=?",
            [$unit_name, $brand, $description, $port_type_id, $id]
        );

        // Determine action type: rename if unit_name changed, otherwise update
        $action_type = ($unit_name !== $old['unit_name']) ? 'rename' : 'update';

        $old_val = array_filter([
            'unit_name'   => $old['unit_name'],
            'brand'       => $old['brand'],
            'description' => $old['description'],
        ]);
        $new_val = array_filter([
            'unit_name'   => $unit_name,
            'brand'       => $brand,
            'description' => $description,
        ]);

        log_activity($id, $action_type, $old_val, $new_val, $_POST['performed_by'] ?? 'System');
        json_response(['success' => true]);
    }

    // ── Register new equipment ──
    $unit_name   = trim($_POST['unit_name']   ?? '');
    $brand       = trim($_POST['brand']       ?? '');
    $description = trim($_POST['description'] ?? '');
    $port_type_id = !empty($_POST['port_type_id']) ? (int)$_POST['port_type_id'] : null;

    if (!$unit_name || !$brand) {
        json_response(['success' => false, 'error' => 'unit_name and brand are required'], 400);
    }

    // Generate unique QR hash
    $qr_hash = bin2hex(random_bytes(16));

    $new_id = db_insert(
        "INSERT INTO equipment (unit_name, brand, description, port_type_id, qr_hash)
         VALUES (?, ?, ?, ?, ?)",
        [$unit_name, $brand, $description, $port_type_id, $qr_hash]
    );
    $new_id = (int)$new_id;

    // Generate QR code via Java service
    $qr_ok = generate_qr($new_id, $qr_hash);

    if ($qr_ok) {
        $rel_path = 'assets/qr_codes/equip_' . $new_id . '.png';
        db_execute(
            "UPDATE equipment SET qr_code_path = ? WHERE id = ?",
            [$rel_path, $new_id]
        );
    }

    // Log activity
    log_activity($new_id, 'add', null, [
        'unit_name'   => $unit_name,
        'brand'       => $brand,
        'description' => $description,
    ], $_POST['performed_by'] ?? 'System');

    json_response([
        'success'     => true,
        'id'          => $new_id,
        'qr_code_url' => $qr_ok ? qr_url($new_id) : null,
        'qr_ok'       => $qr_ok,
    ]);
}

json_response(['success' => false, 'error' => 'Method not allowed'], 405);
