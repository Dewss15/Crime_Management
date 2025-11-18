<?php
/**
 * Authentication and Session Management
 */

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Check if user is logged in
 */
function is_logged_in() {
    return isset($_SESSION['user_id']) && isset($_SESSION['username']);
}

/**
 * Check if user has required role
 */
function has_role($required_role) {
    if (!is_logged_in()) {
        return false;
    }
    
    $user_role = $_SESSION['role'];
    
    // Admin has access to everything
    if ($user_role === 'admin') {
        return true;
    }
    
    // Check specific role
    if (is_array($required_role)) {
        return in_array($user_role, $required_role);
    }
    
    return $user_role === $required_role;
}

/**
 * Require login - redirect to login page if not authenticated
 */
function require_login() {
    if (!is_logged_in()) {
        header("Location: /Crime_Management/login.php?redirect=" . urlencode($_SERVER['REQUEST_URI']));
        exit();
    }
}

/**
 * Require specific role - redirect if user doesn't have permission
 */
function require_role($required_role) {
    require_login();
    
    if (!has_role($required_role)) {
        header("Location: /Crime_Management/dashboard.php?error=access_denied");
        exit();
    }
}

/**
 * Login user
 */
function login_user($user_id, $username, $role, $full_name, $officer_id = null) {
    $_SESSION['user_id'] = $user_id;
    $_SESSION['username'] = $username;
    $_SESSION['role'] = $role;
    $_SESSION['full_name'] = $full_name;
    $_SESSION['officer_id'] = $officer_id;
    $_SESSION['login_time'] = time();
    
    // Update last login time
    global $conn;
    $sql = "UPDATE users SET last_login = NOW() WHERE user_id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
}

/**
 * Logout user
 */
function logout_user() {
    // Unset all session variables
    $_SESSION = array();
    
    // Destroy the session cookie
    if (isset($_COOKIE[session_name()])) {
        setcookie(session_name(), '', time() - 3600, '/');
    }
    
    // Destroy the session
    session_destroy();
    
    // Redirect to login page
    header("Location: /Crime_Management/login.php?logout=success");
    exit();
}

/**
 * Get current user info
 * Renamed to avoid conflict with PHP's built-in get_current_user()
 */
function get_current_app_user() {
    if (!is_logged_in()) {
        return null;
    }
    
    return [
        'user_id' => $_SESSION['user_id'],
        'username' => $_SESSION['username'],
        'role' => $_SESSION['role'],
        'full_name' => $_SESSION['full_name'],
        'officer_id' => $_SESSION['officer_id'] ?? null
    ];
}

/**
 * Check session timeout (30 minutes)
 */
function check_session_timeout() {
    if (is_logged_in()) {
        $timeout_duration = 1800; // 30 minutes
        
        if (isset($_SESSION['login_time']) && (time() - $_SESSION['login_time']) > $timeout_duration) {
            logout_user();
        }
        
        // Update last activity time
        $_SESSION['login_time'] = time();
    }
}

// Check session timeout on every page load
check_session_timeout();
?>
