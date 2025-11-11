<?php
define('DB_HOST','localhost');
define('DB_NAME','convenience_store_db');
define('DB_USER','root');
define('DB_PASS','');

try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (Exception $e) {
    die("Database Connection Failed: " . $e->getMessage());
}

function addAuditLog($pdo, $employeeId, $action, $description) {
    $stmt = $pdo->prepare("INSERT INTO audit_log (employee_id, action, description, timestamp) VALUES (?, ?, ?, NOW())");
    $stmt->execute([$employeeId, $action, $description]);
}

?>

