<?php
// Start session
session_start();

// Check if user is logged in as admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit;
}

// Include database connection
require_once "includes/db_connect.php";

// Archive logins to a backup table
$conn->query("CREATE TABLE IF NOT EXISTS logins_archive LIKE logins");
$conn->query("INSERT INTO logins_archive SELECT * FROM logins");

// Clear current logins
$conn->query("DELETE FROM logins");

$conn->close();

// Set success message
$_SESSION['semester_success'] = true;

// Redirect back to admin dashboard
header("Location: admin_dashboard.php");
exit;
?>
