<?php
// Start session
session_start();

// Check if user is logged in as admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    die("Access denied. Admin access required.");
}

// Include database connection
require_once "includes/db_connect.php";

// Check if form was submitted
if ($_SERVER["METHOD"] !== "POST" && empty($_POST['user_id'])) {
    header("Location: check_database.php");
    exit;
}

// Get form data
$user_id = $_POST['user_id'];
$course_id = $_POST['course_id'];
$year_id = $_POST['year_id'];
$gender_id = $_POST['gender_id'];

// Update user data
$update_query = "UPDATE users SET 
                course_id = ?, 
                year_id = ?, 
                gender_id = ? 
                WHERE id = ?";

$stmt = $conn->prepare($update_query);
$stmt->bind_param("iiii", $course_id, $year_id, $gender_id, $user_id);

if ($stmt->execute()) {
    echo "<p style='color:green'>User profile updated successfully!</p>";
    
    // Get student_id for the link back
    $query = "SELECT student_id FROM users WHERE id = ?";
    $stmt = $conn->prepare($query);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->fetch();
    $student_id = $result['student_id'];
    
    echo "<p><a href='check_database.php?student_id=$student_id'>Return to User Details</a></p>";
} else {
    echo "<p style='color:red'>Error updating user profile: " . $stmt->error . "</p>";
    echo "<p><a href='check_database.php'>Return to Database Check</a></p>";
}

$stmt->close();
$conn->close();
?>
