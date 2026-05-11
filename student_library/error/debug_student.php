<?php
// Start session
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'student') {
    header("Location: index.php");
    exit;
}

// Include database connection
require_once "includes/db_connect.php";

// Get student details
$user_id = $_SESSION['user_id'];
$sql = "SELECT u.first_name, u.last_name, c.course_name, y.year_name 
        FROM users u
        LEFT JOIN courses c ON u.course_id = c.course_id
        LEFT JOIN years y ON u.year_id = y.year_id
        WHERE u.id = ?";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$student = $result->fetch_assoc();

// Debug information - remove in production
if (!$student) {
    error_log("No student record found for user_id: $user_id");
}

// Set default values if student data is not found
if (!$student) {
    $student = [
        'first_name' => isset($_SESSION['first_name']) ? $_SESSION['first_name'] : 'Student',
        'last_name' => isset($_SESSION['last_name']) ? $_SESSION['last_name'] : '',
        'course_name' => 'Not Available',
        'year_name' => 'Not Available'
    ];
}

$stmt->close();
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Welcome - Student Semester Tracking System</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="container">
        <nav class="navbar">
            <div class="logo">SSTS</div>
            <div class="nav-links">
                <a href="update_profile.php" class="nav-link">Update Profile</a>
                <a href="logout.php" class="nav-link">Logout</a>
            </div>
        </nav>
        
        <div class="welcome-page">
            <div class="welcome-content">
                <h1 class="welcome-title">Welcome, <?php echo htmlspecialchars(isset($_SESSION['first_name']) ? $_SESSION['first_name'] : 'Student'); ?>!</h1>
                
                <div class="student-info">
                    <p><strong>Name:</strong> <?php echo htmlspecialchars($student['first_name'] . ' ' . $student['last_name']); ?></p>
                    <p><strong>Course:</strong> <?php echo htmlspecialchars($student['course_name']); ?></p>
                    <p><strong>Year:</strong> <?php echo htmlspecialchars($student['year_name']); ?></p>
                    
                    <?php if ($student['course_name'] === 'Not Available' || $student['year_name'] === 'Not Available'): ?>
                    <div class="warning-message">
                        <p>Some of your profile information is missing. Please update your profile.</p>
                    </div>
                    <?php endif; ?>
                </div>
                
                <div class="welcome-message">
                    <p>Your attendance has been recorded for today. Thank you for using the Student Semester Tracking System!</p>
                </div>
                
                <div class="feedback-form">
                    <h3>Leave Feedback</h3>
                    <?php if (isset($_SESSION['feedback_success'])): ?>
                        <div class="success-message">Your feedback has been submitted successfully. Thank you!</div>
                        <?php unset($_SESSION['feedback_success']); ?>
                    <?php endif; ?>
                    
                    <?php if (isset($_SESSION['feedback_error'])): ?>
                        <div class="error-message">There was an error submitting your feedback. Please try again.</div>
                        <?php unset($_SESSION['feedback_error']); ?>
                    <?php endif; ?>
                    
                    <form id="feedbackForm" action="submit_feedback.php" method="POST">
                        <textarea name="feedback_text" id="feedback_text" rows="4" placeholder="Share your thoughts or suggestions..." required></textarea>
                        <button type="submit" class="btn btn-primary">Submit Feedback</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
    
    <div class="background-animation"></div>
    
    <script src="js/welcome-animation.js"></script>
    
    <script>
    // Fix for feedback form disappearing when clicked
    document.addEventListener('DOMContentLoaded', function() {
        const feedbackForm = document.getElementById('feedbackForm');
        const feedbackText = document.getElementById('feedback_text');
        
        if (feedbackForm && feedbackText) {
            // Prevent form submission when clicking on the textarea
            feedbackText.addEventListener('click', function(e) {
                e.stopPropagation(); // Stop event from bubbling up
            });
            
            // Ensure the form only submits when the submit button is clicked
            feedbackForm.addEventListener('submit', function(e) {
                const text = feedbackText.value.trim();
                if (!text) {
                    e.preventDefault(); // Prevent submission if empty
                    alert('Please enter your feedback before submitting.');
                }
            });
        }
    });
    </script>
</body>
</html>
