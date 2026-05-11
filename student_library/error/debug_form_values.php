<?php
// Start session
session_start();

// Include database connection
require_once "includes/db_connect.php";

// Get courses, years, and genders for dropdowns
$courses_query = "SELECT * FROM courses";
$years_query = "SELECT * FROM years";
$genders_query = "SELECT * FROM genders";

$courses_result = $conn->query($courses_query);
$years_result = $conn->query($years_query);
$genders_result = $conn->query($genders_query);

// Debug database connection
if (!$courses_result || !$years_result || !$genders_result) {
    error_log("Database query failed in student_login.php: " . $conn->error);
}

// Process form submission
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $student_id = $_POST['student_id'];
    $last_name = $_POST['last_name'];
    $first_name = $_POST['first_name'];
    $middle_initial = $_POST['middle_initial'];
    $course_id = $_POST['course'];
    $year_id = $_POST['year'];
    $gender_id = $_POST['gender'];
    
    // Check if student exists
    $check_sql = "SELECT id FROM users WHERE student_id = ?";
    $check_stmt = $conn->prepare($check_sql);
    $check_stmt->bind_param("s", $student_id);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();
    
    if ($check_result->num_rows > 0) {
        // Student exists, update information
        $row = $check_result->fetch_assoc();
        $user_id = $row['id'];
        
        $update_sql = "UPDATE users SET last_name = ?, first_name = ?, middle_initial = ?, 
                      course_id = ?, year_id = ?, gender_id = ? WHERE id = ?";
        $update_stmt = $conn->prepare($update_sql);
        $update_stmt->bind_param("sssiiis", $last_name, $first_name, $middle_initial, 
                               $course_id, $year_id, $gender_id, $user_id);
        $update_stmt->execute();
        $update_stmt->close();
    } else {
        // New student, insert record
        $role_query = "SELECT role_id FROM roles WHERE role_name = 'student'";
        $role_result = $conn->query($role_query);
        $role_row = $role_result->fetch_assoc();
        $role_id = $role_row['role_id'];
        
        $insert_sql = "INSERT INTO users (student_id, last_name, first_name, middle_initial, 
                      course_id, year_id, gender_id, role_id) 
                      VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
        $insert_stmt = $conn->prepare($insert_sql);
        $insert_stmt->bind_param("ssssiiii", $student_id, $last_name, $first_name, 
                               $middle_initial, $course_id, $year_id, $gender_id, $role_id);
        $insert_stmt->execute();
        $user_id = $insert_stmt->insert_id;
        $insert_stmt->close();
    }
    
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
}

// If database query fails, manually define courses
$manual_courses = [
    ['course_id' => 1, 'course_name' => 'BSIT'],
    ['course_id' => 2, 'course_name' => 'BSMB'],
    ['course_id' => 3, 'course_name' => 'BTLE'],
    ['course_id' => 4, 'course_name' => 'HE']
];

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Login - Student Semester Tracking System</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: rgb(18, 18, 18);
            color: white;
            margin: 0;
            padding: 0;
            display: flex;
            flex-direction: column;
            align-items: center;
            min-height: 100vh;
        }
        
        h1, h2 {
            text-align: center;
        }
        
        .container {
            width: 100%;
            max-width: 800px;
            padding: 20px;
        }
        
        .login-section {
            background-color: rgb(32, 32, 32);
            padding: 20px;
            border-radius: 5px;
            margin: 20px 0;
        }
        
        .form-group {
            margin-bottom: 15px;
        }
        
        label {
            display: block;
            margin-bottom: 5px;
        }
        
        input[type="text"], select {
            width: 100%;
            padding: 10px;
            border-radius: 3px;
            border: 1px solid #444;
            background-color: rgb(50, 50, 50);
            color: white;
        }
        
        select {
            appearance: none;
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
            margin-top: 20px;
        }
        
        button {
            background-color: #3498db;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 3px;
            cursor: pointer;
        }
        
        .back-link {
            margin-top: 20px;
            text-align: center;
        }
        
        a {
            color: #3498db;
            text-decoration: none;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>Student Login</h1>
        
        <div class="login-section">
            <form method="POST" action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" id="studentLoginForm">
                <div class="form-group">
                    <label for="student_id">Student ID</label>
                    <input type="text" id="student_id" name="student_id" required>
                </div>
                
                <div class="form-group">
                    <label for="last_name">Last Name</label>
                    <input type="text" id="last_name" name="last_name" required>
                </div>
                
                <div class="form-group">
                    <label for="first_name">First Name</label>
                    <input type="text" id="first_name" name="first_name" required>
                </div>
                
                <div class="form-group">
                    <label for="middle_initial">M.I.</label>
                    <input type="text" id="middle_initial" name="middle_initial" maxlength="1">
                </div>
                
                <div class="form-group">
                    <label for="course">Course</label>
                    <select id="course" name="course" required>
                        <option value="">Select Course</option>
                        <?php 
                        // Try to use database results first
                        if ($courses_result && $courses_result->num_rows > 0) {
                            // Reset the pointer to the beginning
                            $courses_result->data_seek(0);
                            while($course = $courses_result->fetch_assoc()): 
                        ?>
                            <option value="<?php echo $course['course_id']; ?>">
                                <?php echo $course['course_name']; ?>
                            </option>
                        <?php 
                            endwhile;
                        } else {
                            // Use manual courses as fallback
                            foreach($manual_courses as $course): 
                        ?>
                            <option value="<?php echo $course['course_id']; ?>">
                                <?php echo $course['course_name']; ?>
                            </option>
                        <?php 
                            endforeach;
                        }
                        ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="year">Year Level</label>
                    <select id="year" name="year" required>
                        <option value="">Select Year</option>
                        <?php if ($years_result && $years_result->num_rows > 0): ?>
                            <?php while($year = $years_result->fetch_assoc()): ?>
                                <option value="<?php echo $year['year_id']; ?>">
                                    <?php echo $year['year_name']; ?>
                                </option>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <option value="1">1st Year</option>
                            <option value="2">2nd Year</option>
                            <option value="3">3rd Year</option>
                            <option value="4">4th Year</option>
                        <?php endif; ?>
                    </select>
                </div>

                <div class="form-group gender-group">
                    <label for="gender">Gender</label>
                    <select id="gender" name="gender" required>
                        <option value="">Select Gender</option>
                        <?php if ($genders_result && $genders_result->num_rows > 0): ?>
                            <?php while($gender = $genders_result->fetch_assoc()): ?>
                                <option value="<?php echo $gender['gender_id']; ?>">
                                    <?php echo $gender['gender']; ?>
                                </option>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <option value="1">Male</option>
                            <option value="2">Female</option>
                        <?php endif; ?>
                    </select>
                </div>
                
                <div class="submit-button">
                    <button type="submit">Submit</button>
                </div>
            </form>
            
            <div class="back-link">
                <a href="index.php">Back to Home</a>
            </div>
        </div>
    </div>
    
    <script>
        // Simple form validation
        document.getElementById('studentLoginForm').addEventListener('submit', function(e) {
            const studentId = document.getElementById('student_id').value;
            const lastName = document.getElementById('last_name').value;
            const firstName = document.getElementById('first_name').value;
            const middleInitial = document.getElementById('middle_initial').value;
            
            // Validate Student ID (alphanumeric)
            if (!/^[a-zA-Z0-9-]+$/.test(studentId)) {
                alert("Student ID should contain only letters, numbers, and hyphens.");
                e.preventDefault();
                return;
            }
            
            // Validate Names (letters, spaces, and some special characters)
            if (!/^[a-zA-Z\s\-'.]+$/.test(lastName) || !/^[a-zA-Z\s\-'.]+$/.test(firstName)) {
                alert("Names should contain only letters, spaces, hyphens, apostrophes, and periods.");
                e.preventDefault();
                return;
            }
            
            // Validate Middle Initial (single letter)
            if (middleInitial && !/^[a-zA-Z]$/.test(middleInitial)) {
                alert("Middle Initial should be a single letter.");
                e.preventDefault();
                return;
            }
        });
    </script>
</body>
</html>
