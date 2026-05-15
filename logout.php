<?php
// logout.php
require_once 'config.php'; // ADDED: Include config for activity tracking

session_start();

// ADDED: Log user activity before destroying session
if (isset($_SESSION['user_id']) && isset($_SESSION['username'])) {
    logUserActivity($pdo, $_SESSION['user_id'], $_SESSION['username'], 'logout');
}

// Clear all session variables
$_SESSION = array();

// Destroy the session cookie
if (isset($_COOKIE[session_name()])) {
    setcookie(session_name(), '', time()-3600, '/');
}

// Destroy the session
session_destroy();

// Clear remember me cookie if exists
if (isset($_COOKIE['remember_token'])) {
    setcookie('remember_token', '', time()-3600, '/');
}

// Redirect to login page
header('Location: login.php');
exit();
?>