<?php
/**
 * Database Connection File
 * Establishes connection to MySQL database
 */

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Database configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'crime_db');

// Create connection
$conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Check connection
if (!$conn) {
    die("<div style='padding:20px;background:#fee;border:1px solid #f00;border-radius:8px;margin:20px;'>
         <h2 style='color:#c00;'>Database Connection Failed</h2>
         <p><strong>Error:</strong> " . mysqli_connect_error() . "</p>
         <p><strong>Solution:</strong> Make sure XAMPP MySQL is running and database 'crime_db' exists.</p>
         </div>");
}

// Set charset to UTF-8
mysqli_set_charset($conn, "utf8mb4");

/**
 * Function to sanitize input data
 */
function sanitize_input($data) {
    global $conn;
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    $data = mysqli_real_escape_string($conn, $data);
    return $data;
}

/**
 * Function to log audit trail
 */
function log_audit($action, $table_name, $record_id, $description) {
    global $conn;
    
    $user_role = isset($_SESSION['role']) ? $_SESSION['role'] : 'guest';
    $ip_address = $_SERVER['REMOTE_ADDR'];
    
    $sql = "INSERT INTO audit_log (user_role, action, table_name, record_id, description, ip_address) 
            VALUES (?, ?, ?, ?, ?, ?)";
    
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "sssiss", $user_role, $action, $table_name, $record_id, $description, $ip_address);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
}

/**
 * Function to get officer with least cases for auto-assignment
 */
function get_available_officer() {
    global $conn;
    
    $sql = "SELECT officer_id FROM officer 
            WHERE status = 'active' 
            ORDER BY assigned_cases ASC 
            LIMIT 1";
    
    $result = mysqli_query($conn, $sql);
    
    if ($result && mysqli_num_rows($result) > 0) {
        $row = mysqli_fetch_assoc($result);
        return $row['officer_id'];
    }
    
    return null;
}

/**
 * Function to increment officer case count
 */
function increment_officer_cases($officer_id) {
    global $conn;
    
    $sql = "UPDATE officer SET assigned_cases = assigned_cases + 1 WHERE officer_id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $officer_id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
}

/**
 * Function to decrement officer case count
 */
function decrement_officer_cases($officer_id) {
    global $conn;
    
    $sql = "UPDATE officer SET assigned_cases = GREATEST(assigned_cases - 1, 0) WHERE officer_id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $officer_id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
}
?>
