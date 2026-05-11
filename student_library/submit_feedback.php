<?php
// Start session
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

// Include database connection
require_once "includes/db_connect.php";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $user_id = $_SESSION['user_id'];
    $feedback_text = $_POST['feedback_text'];
    
    // Debug information
    error_log("Processing feedback submission for user_id: $user_id");
    error_log("Feedback text: $feedback_text");
    
    try {
        // Insert feedback into database
        $sql = "INSERT INTO feedbacks (user_id, feedback_text, submitted_at) VALUES (?, ?, NOW())";
        $stmt = $conn->prepare($sql);
        
        // Check if prepare was successful
        if (!$stmt) {
            throw new Exception("Prepare failed: " . $conn->error);
        }
        
        $stmt->bind_param("is", $user_id, $feedback_text);
        
        // Check if bind_param was successful
        if (!$stmt) {
            throw new Exception("Bind param failed: " . $stmt->error);
        }
        
        // Execute the statement
        $result = $stmt->execute();
        
        if ($result) {
            // Set success message
            $_SESSION['feedback_success'] = true;
            error_log("Feedback submitted successfully");
        } else {
            // Set error message
            $_SESSION['feedback_error'] = true;
            error_log("Error executing statement: " . $stmt->error);
        }
        
        $stmt->close();
    } catch (Exception $e) {
        $_SESSION['feedback_error'] = true;
        error_log("Exception in feedback submission: " . $e->getMessage());
    }
    
    $conn->close();
    
    // Redirect back to welcome page
    header("Location: welcome.php");
    exit;
} else {
    // If accessed directly without POST data, redirect to welcome page
    header("Location: welcome.php");
    exit;
}
?>
