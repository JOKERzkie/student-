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

// Delete all logins
$conn->query("DELETE FROM logins");

// Delete all feedbacks
$conn->query("DELETE FROM feedbacks");

// Delete all users except admins
$conn->query("DELETE FROM users WHERE role_id = (SELECT role_id FROM roles WHERE role_name = 'student')");

$conn->close();

// Set success message
$_SESSION['reset_success'] = true;

// Redirect back to admin dashboard
header("Location: admin_dashboard.php");
exit;
?>
