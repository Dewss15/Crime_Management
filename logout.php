<?php
session_start();
require_once 'includes/db_connect.php';

// Log audit before destroying session
if (isset($_SESSION['user_id'])) {
    log_audit('LOGOUT', 'users', $_SESSION['user_id'], 'User logged out: ' . $_SESSION['username']);
}

// Unset all session variables
$_SESSION = array();

// Destroy the session cookie
if (isset($_COOKIE[session_name()])) {
    setcookie(session_name(), '', time() - 3600, '/');
}

// Destroy the session
session_destroy();

// Redirect to login page
header("Location: login.php?logout=success");
exit();
?>
