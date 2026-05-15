<?php
// auth.php - Authentication handling
require_once 'config.php';

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit();
    }
}

function requireAdmin() {
    requireLogin();
    if (!isAdmin()) {
        header('Location: user_dashboard.php');
        exit();
    }
}

function getDynamicColumns($pdo) {
    $stmt = $pdo->query("SHOW COLUMNS FROM records");
    $columns = [];
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        if ($row['Field'] !== 'id' && $row['Field'] !== 'created_at' && $row['Field'] !== 'updated_at') {
            $columns[] = $row['Field'];
        }
    }
    return $columns;
}

function addColumnIfNotExists($pdo, $columnName, $columnType = 'VARCHAR(255)') {
    try {
        $pdo->exec("ALTER TABLE `records` ADD COLUMN `$columnName` $columnType");
        return true;
    } catch (PDOException $e) {
        return false;
    }
}
?>