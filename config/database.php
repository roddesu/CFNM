<?php
// ============================================================
//  CFNM — Core Configuration & Database
// ============================================================

define('BASE_PATH', dirname(__DIR__));
define('BASE_URL',  'http://localhost/CFNM');
define('APP_NAME',  'CFNM');

// Database
define('DB_HOST', 'localhost');
define('DB_NAME', 'cfnm');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_PORT', '3306');

// Java QR service
define('JAVA_BIN',     '"C:\\Program Files\\Eclipse Adoptium\\jdk-11.0.25.9-hotspot\\bin\\java.exe"');
define('QR_JAR_PATH',  BASE_PATH . '\\java\\qr-generator.jar');
define('QR_CODES_DIR', BASE_PATH . '\\assets\\qr_codes\\');
define('QR_CODES_URL', BASE_URL  . '/assets/qr_codes/');

// Timezone
date_default_timezone_set('Asia/Manila');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ============================================================
//  PDO Singleton
// ============================================================
class Database {
    private static ?PDO $instance = null;

    public static function getInstance(): PDO {
        if (self::$instance === null) {
            $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT
                 . ';dbname=' . DB_NAME . ';charset=utf8mb4';
            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ];
            try {
                self::$instance = new PDO($dsn, DB_USER, DB_PASS, $options);
            } catch (PDOException $e) {
                if (defined('DOING_API') && DOING_API) {
                    header('Content-Type: application/json');
                    echo json_encode(['success' => false, 'error' => 'Database connection failed']);
                    exit;
                }
                die('<h1>Database connection failed</h1><p>' . htmlspecialchars($e->getMessage()) . '</p>');
            }
        }
        return self::$instance;
    }
}

// ============================================================
//  Query Helpers
// ============================================================

function db_query(string $sql, array $params = []): PDOStatement {
    $stmt = Database::getInstance()->prepare($sql);
    $stmt->execute($params);
    return $stmt;
}

function db_row(string $sql, array $params = []): ?array {
    $row = db_query($sql, $params)->fetch();
    return $row ?: null;
}

function db_rows(string $sql, array $params = []): array {
    return db_query($sql, $params)->fetchAll();
}

function db_execute(string $sql, array $params = []): int {
    $stmt = db_query($sql, $params);
    return $stmt->rowCount();
}

function db_insert(string $sql, array $params = []): string {
    db_query($sql, $params);
    return Database::getInstance()->lastInsertId();
}

function db_count(string $sql, array $params = []): int {
    return (int) db_query($sql, $params)->fetchColumn();
}

// ============================================================
//  Utilities
// ============================================================

function json_response(array $data, int $status = 200): void {
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf(): void {
    $token = $_SERVER['HTTP_X_CSRF_TOKEN']
          ?? $_POST['_token']
          ?? '';
    if (!hash_equals(csrf_token(), $token)) {
        json_response(['success' => false, 'error' => 'Invalid CSRF token'], 403);
    }
}

function generate_qr(int $equipment_id, string $qr_hash): bool {
    $out_path = QR_CODES_DIR . 'equip_' . $equipment_id . '.png';
    $cmd = JAVA_BIN
         . ' -jar ' . escapeshellarg(QR_JAR_PATH)
         . ' ' . (int)$equipment_id
         . ' ' . escapeshellarg($qr_hash)
         . ' ' . escapeshellarg($out_path)
         . ' 2>&1';
    exec($cmd, $output, $exit_code);
    return $exit_code === 0;
}

function qr_url(int $equipment_id): string {
    return QR_CODES_URL . 'equip_' . $equipment_id . '.png';
}

function log_activity(
    ?int $equipment_id,
    string $action_type,
    ?array $old_value = null,
    ?array $new_value = null,
    string $performed_by = 'System'
): void {
    db_insert(
        "INSERT INTO activity_log (equipment_id, action_type, old_value, new_value, performed_by)
         VALUES (?, ?, ?, ?, ?)",
        [
            $equipment_id,
            $action_type,
            $old_value  ? json_encode($old_value)  : null,
            $new_value  ? json_encode($new_value)  : null,
            $performed_by,
        ]
    );
}
