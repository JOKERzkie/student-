<?php
// Start session
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    die("Please log in first.");
}

// Include database connection
require_once "includes/db_connect.php";

// Get user ID from session
$user_id = $_SESSION['user_id'];

// Set default values for course, year, and gender
$course_id = 1; // BSIT
$year_id = 1;   // 1st Year
$gender_id = 1; // Male

// Update user data directly
$update_query = "UPDATE users SET course_id = ?, year_id = ?, gender_id = ? WHERE id = ?";
$stmt = $conn->prepare($update_query);
$stmt->bind_param("iiii", $course_id, $year_id, $gender_id, $user_id);

if ($stmt->execute()) {
    echo "<h1>Profile Fixed!</h1>";
    echo "<p>Your profile has been updated with default values:</p>";
    echo "<ul>";
    echo "<li>Course: BSIT (ID: 1)</li>";
    echo "<li>Year Level: 1st Year (ID: 1)</li>";
    echo "<li>Gender: Male (ID: 1)</li>";
    echo "</ul>";
    echo "<p>You can change these values later by going to the Update Profile page.</p>";
    echo "<p><a href='welcome.php'>Return to Welcome Page</a></p>";
} else {
    echo "<h1>Error</h1>";
    echo "<p>There was an error updating your profile: " . $stmt->error . "</p>";
    echo "<p><a href='fix_profile.php'>Try Again</a> | <a href='welcome.php'>Return to Welcome Page</a></p>";
}

$stmt->close();
$conn->close();
?>
