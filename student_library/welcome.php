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
$sql = "SELECT s.student_id, s.first_name, s.last_name, s.middle_initial, 
               c.course_name, y.year_name, s.gender,
               s.course_id, s.year_id
        FROM students s
        LEFT JOIN courses c ON s.course_id = c.course_id
        LEFT JOIN years y ON s.year_id = y.year_id
        WHERE s.id = ?";


$student = null;
$stmt = $conn->prepare($sql);
if ($stmt) {
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $student = $result ? $result->fetch_assoc() : null;
} else {
    error_log("welcome.php student details prepare failed: " . $conn->error);
}

// Debug information - remove in production
if (!$student) {
    error_log("No student record found for user_id: $user_id");
}

// Set default values if student data is not found
if (!$student) {
    $student = [
        'student_id' => isset($_SESSION['student_id']) ? $_SESSION['student_id'] : 'Not Available',
        'first_name' => isset($_SESSION['first_name']) ? $_SESSION['first_name'] : 'Student',
        'last_name' => isset($_SESSION['last_name']) ? $_SESSION['last_name'] : '',
        'middle_initial' => '',
        'course_name' => 'Not Available',
        'year_name' => 'Not Available',
        'gender' => 'Not Available',
        'course_id' => null,
        'year_id' => null,
        'gender_id' => null
    ];
}

if ($stmt) {
    $stmt->close();
}

// Check if profile is incomplete
$profile_incomplete = empty($student['course_id']) || empty($student['year_id']) || empty($student['gender']);

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Welcome - Student Semester Tracking System</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .profile-alert {
            background-color: rgba(243, 156, 18, 0.2);
            border: 1px solid #f39c12;
            color: #f39c12;
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 4px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        
        .profile-alert-button {
            background-color: #f39c12;
            color: white;
            border: none;
            padding: 8px 15px;
            border-radius: 4px;
            cursor: pointer;
            text-decoration: none;
            font-weight: bold;
        }
        
        .profile-alert-button:hover {
            background-color: #e67e22;
        }
        
        .info-label {
            font-weight: bold;
            color: #3498db;
            min-width: 100px;
            display: inline-block;
        }
        
        .missing-value {
            color: #e74c3c;
            font-style: italic;
        }
    </style>
</head>
<body>
    <div class="container">
        <nav class="navbar">
            <div class="logo">SSTS</div>
            <div class="nav-links">
                <a href="logout.php" class="nav-link">Logout</a>
            </div>
        </nav>
        
        <div class="welcome-page">
            <div class="welcome-content">
                <h1 class="welcome-title">Welcome, <?php echo htmlspecialchars(isset($_SESSION['first_name']) ? $_SESSION['first_name'] : 'Student'); ?>!</h1>
                
                <?php if ($profile_incomplete): ?>
                <div class="profile-alert">
                    <div>
                        <strong>Your profile is incomplete!</strong> Please update your course, year level, and gender information.
                    </div>
                    <a href="direct_profile_fix.php" class="profile-alert-button">Fix Now</a>
                </div>
                <?php endif; ?>
                
                <div class="student-info">
                    <p><span class="info-label">Student ID:</span> <?php echo htmlspecialchars($student['student_id']); ?></p>
                    <p><span class="info-label">Name:</span> <?php 
                        echo htmlspecialchars($student['first_name'] . ' ');
                        if (!empty($student['middle_initial'])) {
                            echo htmlspecialchars($student['middle_initial'] . '. ');
                        }
                        echo htmlspecialchars($student['last_name']); 
                    ?></p>
                    <p><span class="info-label">Course:</span> 
                        <?php if ($student['course_name'] === 'Not Available'): ?>
                            <span class="missing-value">Not Available</span>
                        <?php else: ?>
                            <?php echo htmlspecialchars($student['course_name']); ?>
                        <?php endif; ?>
                    </p>
                    <p><span class="info-label">Year Level:</span> 
                        <?php if ($student['year_name'] === 'Not Available'): ?>
                            <span class="missing-value">Not Available</span>
                        <?php else: ?>
                            <?php echo htmlspecialchars($student['year_name']); ?>
                        <?php endif; ?>
                    </p>
                    <p><span class="info-label">Gender:</span> 
                        <?php if ($student['gender'] === 'Not Available'): ?>
                            <span class="missing-value">Not Available</span>
                        <?php else: ?>
                            <?php echo htmlspecialchars($student['gender']); ?>
                        <?php endif; ?>
                    </p>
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
