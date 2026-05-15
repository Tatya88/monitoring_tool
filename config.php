<?php
// config.php - Database configuration and connection
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}


$host = 'localhost';
$dbname = 'monitoring_tool';
$username = 'root';
$password = 'ebiztech99';

// Database configuration

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

// Function to check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// Function to check if user is admin
function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

// ========== NEW FUNCTIONS ADDED FOR USER ACTIVITY TRACKING ==========

// Function to log user activity (login/logout)
function logUserActivity($pdo, $user_id, $username, $action = 'login') {
    if ($action === 'login') {
        $ip_address = $_SERVER['REMOTE_ADDR'] ?? null;
        $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? null;
        
        $stmt = $pdo->prepare("INSERT INTO user_activity (user_id, username, login_time, ip_address, user_agent) VALUES (?, ?, NOW(), ?, ?)");
        $stmt->execute([$user_id, $username, $ip_address, $user_agent]);
        
        // Store activity id in session
        $_SESSION['activity_id'] = $pdo->lastInsertId();
    } elseif ($action === 'logout' && isset($_SESSION['activity_id'])) {
        $stmt = $pdo->prepare("UPDATE user_activity SET logout_time = NOW(), session_duration = TIMESTAMPDIFF(SECOND, login_time, NOW()) WHERE id = ?");
        $stmt->execute([$_SESSION['activity_id']]);
    }
}

// Function to get today's active users count
function getTodayActiveUsers($pdo) {
    $stmt = $pdo->query("SELECT COUNT(DISTINCT user_id) as count FROM user_activity WHERE DATE(login_time) = CURDATE()");
    $result = $stmt->fetch();
    return $result ? $result['count'] : 0;
}

// Function to get current online users (last 5 minutes)
function getOnlineUsers($pdo) {
    $stmt = $pdo->prepare("SELECT DISTINCT user_id, username, login_time FROM user_activity WHERE logout_time IS NULL AND login_time > DATE_SUB(NOW(), INTERVAL 5 MINUTE)");
    $stmt->execute();
    return $stmt->fetchAll();
}

// Function to get total visits count
function getTotalVisits($pdo) {
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM user_activity");
    $result = $stmt->fetch();
    return $result ? $result['total'] : 0;
}

// Function to get user visit statistics
function getUserVisitStats($pdo, $limit = 10) {
    $stmt = $pdo->prepare("
        SELECT u.username, 
               u.role,
               COUNT(ua.id) as visit_count,
               MAX(ua.login_time) as last_visit,
               AVG(ua.session_duration) as avg_duration
        FROM users u
        LEFT JOIN user_activity ua ON u.id = ua.user_id
        GROUP BY u.id
        ORDER BY visit_count DESC
        LIMIT ?
    ");
    $stmt->execute([$limit]);
    return $stmt->fetchAll();
}

// Function to get today's user activities
function getTodayActivities($pdo, $limit = 20) {
    $stmt = $pdo->prepare("
        SELECT ua.*, 
               TIMEDIFF(ua.logout_time, ua.login_time) as duration 
        FROM user_activity ua 
        WHERE DATE(ua.login_time) = CURDATE() 
        ORDER BY ua.login_time DESC 
        LIMIT ?
    ");
    $stmt->execute([$limit]);
    return $stmt->fetchAll();
}

// Function to get weekly activity stats
function getWeeklyActivity($pdo) {
    $stmt = $pdo->query("
        SELECT DATE(login_time) as date, 
               COUNT(DISTINCT user_id) as unique_users, 
               COUNT(*) as total_visits
        FROM user_activity
        WHERE login_time >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
        GROUP BY DATE(login_time)
        ORDER BY date DESC
    ");
    return $stmt->fetchAll();
}

// ========== END OF NEW FUNCTIONS ==========

?>