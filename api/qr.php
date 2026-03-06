<?php
ini_set('display_errors', '0');
error_reporting(0);
define('DOING_API', true);
require_once dirname(__DIR__) . '/config/database.php';

$method = $_SERVER['REQUEST_METHOD'];

// GET — serve PNG directly
if ($method === 'GET' && !empty($_GET['equipment_id'])) {
    $id  = (int)$_GET['equipment_id'];
    $row = db_row("SELECT qr_code_path FROM equipment WHERE id = ? AND is_active = 1", [$id]);
    if (!$row || !$row['qr_code_path']) {
        http_response_code(404);
        exit;
    }
    $path = BASE_PATH . '/' . $row['qr_code_path'];
    if (!file_exists($path)) {
        http_response_code(404);
        exit;
    }
    header('Content-Type: image/png');
    header('Content-Length: ' . filesize($path));
    readfile($path);
    exit;
}

// POST — regenerate QR
header('Content-Type: application/json');

if ($method === 'POST') {
    $id = (int)($_POST['equipment_id'] ?? 0);
    if (!$id) { json_response(['success' => false, 'error' => 'Missing equipment_id'], 400); }

    $row = db_row("SELECT * FROM equipment WHERE id = ?", [$id]);
    if (!$row) { json_response(['success' => false, 'error' => 'Not found'], 404); }

    $new_hash = bin2hex(random_bytes(16));
    $qr_ok    = generate_qr($id, $new_hash);

    if (!$qr_ok) {
        json_response(['success' => false, 'error' => 'QR generation failed'], 500);
    }

    $rel_path = 'assets/qr_codes/equip_' . $id . '.png';
    db_execute(
        "UPDATE equipment SET qr_hash = ?, qr_code_path = ? WHERE id = ?",
        [$new_hash, $rel_path, $id]
    );

    log_activity($id, 'update',
        ['qr_hash' => $row['qr_hash']],
        ['qr_hash' => $new_hash, 'note' => 'QR regenerated']
    );

    json_response(['success' => true, 'qr_code_url' => qr_url($id)]);
}

json_response(['success' => false, 'error' => 'Method not allowed'], 405);
