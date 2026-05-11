<?php
session_start();
require_once "includes/db_connect.php";

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] === 'admin') {
        header("Location: admin_dashboard.php");
        exit;
    } else {
        header("Location: welcome.php");
        exit;
    }
}

// Messages
$admin_error = '';
$student_message = '';
$student_message_type = '';

// Admin Login Handler
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['username'])) {
    $username = $_POST['username'];
    $password = $_POST['password'];

    if ($username === 'admin' && $password === 'admin123') {
        $_SESSION['user_id'] = 1;
        $_SESSION['username'] = 'admin';
        $_SESSION['role'] = 'admin';
        header("Location: admin_dashboard.php");
        exit;
    } else {
        $admin_error = "Invalid username or password";
    }
}

// Student Login Handler
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['student_id'])) {
    $student_id = trim($_POST['student_id']);

    if (empty($student_id)) {
        $student_message = "Please enter your Student ID";
        $student_message_type = "error";
    } else {
        $student_user_id = null;
        $first_name = '';
        $last_name = '';

        // Lookup in students table (matches current DB schema).
        $check_sql = "SELECT id, first_name, last_name FROM students WHERE student_id = ? LIMIT 1";
        $check_stmt = $conn->prepare($check_sql);

        if ($check_stmt) {
            $check_stmt->bind_param("s", $student_id);
            $check_stmt->execute();
            $check_result = $check_stmt->get_result();

            if ($check_result && $check_result->num_rows > 0) {
                $row = $check_result->fetch_assoc();
                $student_user_id = $row['id'];
                $first_name = $row['first_name'];
                $last_name = $row['last_name'];
            }
            $check_stmt->close();
        } else {
            error_log("index.php student lookup prepare failed: " . $conn->error);
        }

        if (!empty($student_user_id)) {
            $login_sql = "INSERT INTO logins (user_id, login_time) VALUES (?, NOW())";
            $login_stmt = $conn->prepare($login_sql);

            if ($login_stmt) {
                $login_stmt->bind_param("i", $student_user_id);
                $login_stmt->execute();
                $login_stmt->close();
            } else {
                error_log("index.php login insert prepare failed: " . $conn->error);
            }

            $_SESSION['user_id'] = $student_user_id;
            $_SESSION['student_id'] = $student_id;
            $_SESSION['first_name'] = $first_name;
            $_SESSION['last_name'] = $last_name;
            $_SESSION['role'] = 'student';

            header("Location: welcome.php");
            exit;
        } else {
            $student_message = "Student ID not found. Please check your ID or contact an administrator.";
            $student_message_type = "error";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Semester Tracking System</title>
    <link rel="stylesheet" href="css/bg.css">
        
</head>
<body class="login-page">
    <header class="landing-header">
        <p class="tag">SSTS // ACCESS PORTAL</p>
        <h1>Student Semester Tracking System</h1>
        <p class="description">Track attendance and semester progress. Choose your role below to enter the system.</p>
    </header>

    <div class="main-container">
        <!-- Admin Login -->
        <div class="card admin-card">
            <h2>Admin Login</h2>
            <p>Access the administrative dashboard</p>
            <div class="card-image">
                <img src="img/admin.png" alt="Admin">
            </div>
            <?php if (!empty($admin_error)): ?>
                <div class="error-message"><?php echo $admin_error; ?></div>
            <?php endif; ?>
            <form method="POST" action="">
                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" name="username" id="username" required>
                </div>
                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" name="password" id="password" required>
                </div>
                <button type="submit" class="button">Login</button>
            </form>
        </div>

        <!-- Student Login -->
        <div class="card student-card">
            <h2>Student Access</h2>
            <p>Log your attendance<br>and track your<br>semester progress</p>
            <div class="card-image">
                <img src="img/student.png" alt="Students">
            </div><br>

            <?php if (!empty($student_message)): ?>
                <div class="message <?php echo $student_message_type; ?>">
                    <?php echo $student_message; ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="" id="studentLoginForm">
                <div class="form-group">
                    <label for="student_id">Student ID</label>
                    <input type="text" id="student_id" name="student_id" required>
                </div>
                <div class="submit-button">
                    <button type="submit" class="button">Login</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Validation for student form
        document.getElementById('studentLoginForm').addEventListener('submit', function(e) {
            const studentId = document.getElementById('student_id').value.trim();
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
