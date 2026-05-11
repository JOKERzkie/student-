<?php
// Start session
session_start();

// Include database connection
require_once "includes/db_connect.php";

// Initialize variables for messages
$message = '';
$message_type = '';

// Process form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $student_id = trim($_POST['student_id']);
    
    if (empty($student_id)) {
        $message = "Please enter your Student ID";
        $message_type = "error";
    } else {
        // Check if student exists
        $check_sql = "SELECT id, first_name, last_name FROM users WHERE student_id = ? AND role_id = (SELECT role_id FROM roles WHERE role_name = 'student')";
        $check_stmt = $conn->prepare($check_sql);
        $check_stmt->bind_param("s", $student_id);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        
        if ($check_result->num_rows > 0) {
            // Student exists, get their information
            $row = $check_result->fetch_assoc();
            $user_id = $row['id'];
            $first_name = $row['first_name'];
            $last_name = $row['last_name'];
            
            // Record login
            $login_sql = "INSERT INTO logins (user_id, login_time) VALUES (?, NOW())";
            $login_stmt = $conn->prepare($login_sql);
            $login_stmt->bind_param("i", $user_id);
            $login_stmt->execute();
            $login_stmt->close();
            
            // Set session variables
            $_SESSION['user_id'] = $user_id;
            $_SESSION['student_id'] = $student_id;
            $_SESSION['first_name'] = $first_name;
            $_SESSION['last_name'] = $last_name;
            $_SESSION['role'] = 'student';
            
            // Redirect to welcome page
            header("Location: welcome.php");
            exit;
        } else {
            $message = "Student ID not found. Please check your ID or contact an administrator.";
            $message_type = "error";
        }
        
        $check_stmt->close();
    }
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Login - Student Semester Tracking System</title>
    
    
        * {
            box-sizing: border-box;
        }
        
        body {
            font-family: Arial, sans-serif;
            background-color: white;
            color: black;
            margin: 0;
            padding: 0;
            display: flex;
            flex-direction: column;
            align-items: center;
            min-height: 100vh;
        }
        
        h1 {
            font-size: 2.5rem;
            font-weight: bold;
            margin-top: 40px;
            text-align: center;
        }
        
        .container {
            width: 100%;
            max-width: 600px;
            padding: 20px;
            margin-bottom: 40px;
        }
        
        .login-section {
            position: relative;
            background: linear-gradient(rgba(255, 255, 255, 0.9), rgba(255, 255, 255, 0.9)), 
                        url('img/student_bg.png') no-repeat center center;
            background-size: cover;
            padding: 30px;
            border-radius: 10px;
            margin: 20px 0;
            border: 3px solid #000;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }
        
        .form-group {
            margin-bottom: 15px;
        }
        
        label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
        }
        
        input[type="text"], select {
            width: 100%;
            padding: 10px;
            border-radius: 5px;
            border: 1px solid #ccc;
            background-color: rgba(255, 255, 255, 0.8);
        }
        
        select {
            appearance: none;
        }
        
        .form-row {
            display: flex;
            gap: 15px;
            margin-bottom: 0;
        }
        
        .form-col {
            flex: 1;
        }
        
        .radio-group {
            display: flex;
            gap: 20px;
            margin-top: 10px;
        }
        
        .radio-label {
            display: flex;
            align-items: center;
        }
        
        .radio-label input {
            margin-right: 5px;
        }
        
        .submit-button {
            text-align: center;
            margin-top: 25px;
        }
        
        button {
            background-color: #3498db;
            color: white;
            border: none;
            padding: 12px 25px;
            border-radius: 5px;
            font-size: 16px;
            cursor: pointer;
            font-weight: bold;
            transition: background-color 0.3s;
        }
        
        button:hover {
            background-color: #2980b9;
        }
        
        .back-link {
            margin-top: 20px;
            text-align: center;
        }
        
        a {
            color: #3498db;
            text-decoration: none;
            font-weight: bold;
        }
        
        a:hover {
            text-decoration: underline;
        }
        
        .form-title {
            text-align: center;
            margin-bottom: 25px;
        }
        
        .form-title h2 {
            margin-bottom: 10px;
            font-size: 1.8rem;
        }
        
        .form-title p {
            color: #555;
            margin: 0;
        }
        
        footer {
            margin-top: auto;
            padding: 20px 0;
            text-align: center;
            font-size: 14px;
            color: #777;
        }
    
</head>
<body>
    <h1>Student Semester Tracking System</h1>
    
    <div class="container">
        <div class="login-section">
            <div class="student-icon">
                <i class="fas fa-user-graduate"></i>
            </div>
            
            <div class="form-title">
                <h2>Student Login</h2>
                <p>Enter your Student ID to log your attendance</p>
            </div>
            
            <?php if (!empty($message)): ?>
                <div class="message <?php echo $message_type; ?>">
                    <?php echo $message; ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" id="studentLoginForm">
                <div class="form-group">
                    <label for="student_id">Student ID</label>
                    <input type="text" id="student_id" name="student_id" required autofocus>
                </div>
                
                <div class="submit-button">
                    <button type="submit">Sign In</button>
                </div>
            </form>
            
            <div class="back-link">
                <a href="index.php">Back to Home</a>
            </div>
        </div>
    </div>
    
    <footer>
        © <?php echo date('Y'); ?> Student Semester Tracking System. All rights reserved.
    </footer>
    
    <script>
        // Simple form validation
        document.getElementById('studentLoginForm').addEventListener('submit', function(e) {
            const studentId = document.getElementById('student_id').value.trim();
            
            // Validate Student ID (alphanumeric)
            if (!/^[a-zA-Z0-9-]+$/.test(studentId)) {
                alert("Student ID should contain only letters, numbers, and hyphens.");
                e.preventDefault();
                return;
            }
            
            if (studentId.length < 3) {
                alert("Student ID must be at least 3 characters long.");
                e.preventDefault();
                return;
            }
        });
    </script>
</body>
</html>
