<?php
// config/db.php — Conexión MySQLi + helpers
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'studybuddy_db');
define('DB_PORT', 3308);

function db(): mysqli {
    static $conn = null;
    if ($conn === null) {
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        try {
            $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_PORT);
            $conn->set_charset('utf8mb4');
        } catch (mysqli_sql_exception $e) {
            error_log('DB Error: ' . $e->getMessage());
            die('Error de conexión con la base de datos. Verifica config/db.php');
        }
    }
    return $conn;
}

function query(string $sql, string $types = '', array $params = []): mysqli_result|bool {
    $conn = db();
    $stmt = $conn->prepare($sql);
    if ($types && $params) $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $r = $stmt->get_result();
    $stmt->close();
    return $r;
}

function execute(string $sql, string $types = '', array $params = []): int {
    $conn = db();
    $stmt = $conn->prepare($sql);
    if ($types && $params) $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $id = $stmt->insert_id ?: $conn->affected_rows;
    $stmt->close();
    return (int)$id;
}

function fetch_one(string $sql, string $types = '', array $params = []): ?array {
    $r = query($sql, $types, $params);
    return ($r && $row = $r->fetch_assoc()) ? $row : null;
}

function fetch_all(string $sql, string $types = '', array $params = []): array {
    $r = query($sql, $types, $params);
    return $r ? $r->fetch_all(MYSQLI_ASSOC) : [];
}
