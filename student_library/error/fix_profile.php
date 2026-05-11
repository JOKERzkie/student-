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

// Get user ID from session
$user_id = $_SESSION['user_id'];
$student_id = isset($_SESSION['student_id']) ? $_SESSION['student_id'] : '';
$first_name = isset($_SESSION['first_name']) ? $_SESSION['first_name'] : '';
$last_name = isset($_SESSION['last_name']) ? $_SESSION['last_name'] : '';

// Process form submission
$success_message = "";
$error_message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Get form data
    $course_id = isset($_POST['course_id']) ? intval($_POST['course_id']) : null;
    $year_id = isset($_POST['year_id']) ? intval($_POST['year_id']) : null;
    $gender_id = isset($_POST['gender_id']) ? intval($_POST['gender_id']) : null;
    
    // Debug information
    error_log("Updating profile for user ID: $user_id");
    error_log("Course ID: $course_id, Year ID: $year_id, Gender ID: $gender_id");
    
    // Validate inputs
    $errors = array();
    
    if (empty($course_id)) {
        $errors[] = "Please select a course.";
    }
    
    if (empty($year_id)) {
        $errors[] = "Please select a year level.";
    }
    
    if (empty($gender_id)) {
        $errors[] = "Please select your gender.";
    }
    
    // If no errors, update the database
    if (empty($errors)) {
        try {
            // Prepare the update statement
            $update_query = "UPDATE users SET course_id = ?, year_id = ?, gender_id = ? WHERE id = ?";
            $stmt = $conn->prepare($update_query);
            
            if ($stmt) {
                $stmt->bind_param("iiii", $course_id, $year_id, $gender_id, $user_id);
                
                if ($stmt->execute()) {
                    $success_message = "Your profile has been updated successfully!";
                    
                    // Log the successful update
                    error_log("Profile updated for user ID: $user_id - Course: $course_id, Year: $year_id, Gender: $gender_id");
                    
                    // Redirect after a short delay
                    header("refresh:2;url=welcome.php");
                } else {
                    $error_message = "Database error: " . $stmt->error;
                    error_log("Update failed for user ID: $user_id - " . $stmt->error);
                }
                
                $stmt->close();
            } else {
                $error_message = "Failed to prepare statement: " . $conn->error;
                error_log("Prepare statement failed: " . $conn->error);
            }
        } catch (Exception $e) {
            $error_message = "An error occurred: " . $e->getMessage();
            error_log("Exception in profile update: " . $e->getMessage());
        }
    } else {
        $error_message = implode("<br>", $errors);
    }
}

// Get current user data
$user_query = "SELECT * FROM users WHERE id = ?";
$stmt = $conn->prepare($user_query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

// Get courses for dropdown
$courses_query = "SELECT * FROM courses ORDER BY course_name";
$courses_result = $conn->query($courses_query);

// Get years for dropdown
$years_query = "SELECT * FROM years ORDER BY year_id";
$years_result = $conn->query($years_query);

// Get genders for dropdown
$genders_query = "SELECT * FROM genders";
$genders_result = $conn->query($genders_query);

// Check if tables have data
$has_courses = ($courses_result && $courses_result->num_rows > 0);
$has_years = ($years_result && $years_result->num_rows > 0);
$has_genders = ($genders_result && $genders_result->num_rows > 0);

// If database tables don't have data, create manual options
if (!$has_courses) {
    $manual_courses = [
        ['course_id' => 1, 'course_name' => 'BSIT'],
        ['course_id' => 2, 'course_name' => 'BSMB'],
        ['course_id' => 3, 'course_name' => 'BTLE'],
        ['course_id' => 4, 'course_name' => 'HE']
    ];
}

if (!$has_years) {
    $manual_years = [
        ['year_id' => 1, 'year_name' => '1st Year'],
        ['year_id' => 2, 'year_name' => '2nd Year'],
        ['year_id' => 3, 'year_name' => '3rd Year'],
        ['year_id' => 4, 'year_name' => '4th Year']
    ];
}

if (!$has_genders) {
    $manual_genders = [
        ['gender_id' => 1, 'gender' => 'Male'],
        ['gender_id' => 2, 'gender' => 'Female']
    ];
}

// Close connection
$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fix Your Profile - Student Semester Tracking System</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: rgb(18, 18, 18);
            color: white;
            margin: 0;
            padding: 20px;
            line-height: 1.6;
        }
        
        .container {
            max-width: 600px;
            margin: 0 auto;
            background-color: rgb(32, 32, 32);
            border-radius: 8px;
            padding: 20px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
        }
        
        h1 {
            color: #3498db;
            text-align: center;
            margin-bottom: 20px;
        }
        
        .profile-info {
            background-color: rgba(52, 152, 219, 0.1);
            border-left: 4px solid #3498db;
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 4px;
        }
        
        .profile-info p {
            margin: 5px 0;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
            color: #3498db;
        }
        
        select, input[type="text"] {
            width: 100%;
            padding: 10px;
            border-radius: 4px;
            border: 1px solid #444;
            background-color: #333;
            color: white;
            font-size: 16px;
        }
        
        .radio-group {
            display: flex;
            gap: 20px;
            margin-top: 5px;
        }
        
        .radio-label {
            display: flex;
            align-items: center;
        }
        
        .radio-label input {
            margin-right: 8px;
        }
        
        .btn {
            display: inline-block;
            background-color: #3498db;
            color: white;
            border: none;
            padding: 12px 20px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 16px;
            width: 100%;
            text-align: center;
            text-decoration: none;
        }
        
        .btn:hover {
            background-color: #2980b9;
        }
        
        .btn-secondary {
            background-color: #7f8c8d;
            margin-top: 10px;
        }
        
        .btn-secondary:hover {
            background-color: #95a5a6;
        }
        
        .success-message {
            background-color: rgba(46, 204, 113, 0.2);
            border: 1px solid #2ecc71;
            color: #2ecc71;
            padding: 10px;
            margin-bottom: 20px;
            border-radius: 4px;
            text-align: center;
        }
        
        .error-message {
            background-color: rgba(231, 76, 60, 0.2);
            border: 1px solid #e74c3c;
            color: #e74c3c;
            padding: 10px;
            margin-bottom: 20px;
            border-radius: 4px;
        }
        
        .required::after {
            content: " *";
            color: #e74c3c;
        }
        
        .missing {
            color: #e74c3c;
            font-style: italic;
        }
        
        .debug-info {
            margin-top: 30px;
            padding: 15px;
            background-color: rgba(0, 0, 0, 0.3);
            border-radius: 4px;
            font-family: monospace;
            font-size: 12px;
        }
        
        .debug-title {
            font-weight: bold;
            margin-bottom: 10px;
            color: #f39c12;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>Fix Your Profile</h1>
        
        <?php if (!empty($success_message)): ?>
            <div class="success-message"><?php echo $success_message; ?></div>
        <?php endif; ?>
        
        <?php if (!empty($error_message)): ?>
            <div class="error-message"><?php echo $error_message; ?></div>
        <?php endif; ?>
        
        <div class="profile-info">
            <p><strong>Student ID:</strong> <?php echo htmlspecialchars($student_id); ?></p>
            <p><strong>Name:</strong> <?php echo htmlspecialchars("$first_name $last_name"); ?></p>
            <p><strong>Current Status:</strong> Profile incomplete - missing course, year level, and/or gender information</p>
        </div>
        
        <form method="POST" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>">
            <div class="form-group">
                <label for="course_id" class="required">Select Your Course</label>
                <select id="course_id" name="course_id" required>
                    <option value="">-- Select Course --</option>
                    <?php 
                    if ($has_courses) {
                        // Use database results
                        $courses_result->data_seek(0);
                        while ($course = $courses_result->fetch_assoc()): 
                            $selected = ($user && $user['course_id'] == $course['course_id']) ? 'selected' : '';
                    ?>
                        <option value="<?php echo $course['course_id']; ?>" <?php echo $selected; ?>>
                            <?php echo htmlspecialchars($course['course_name']); ?>
                        </option>
                    <?php 
                        endwhile;
                    } else {
                        // Use manual courses as fallback
                        foreach($manual_courses as $course): 
                            $selected = ($user && $user['course_id'] == $course['course_id']) ? 'selected' : '';
                    ?>
                        <option value="<?php echo $course['course_id']; ?>" <?php echo $selected; ?>>
                            <?php echo htmlspecialchars($course['course_name']); ?>
                        </option>
                    <?php 
                        endforeach;
                    }
                    ?>
                </select>
            </div>
            
            <div class="form-group">
                <label for="year_id" class="required">Select Your Year Level</label>
                <select id="year_id" name="year_id" required>
                    <option value="">-- Select Year Level --</option>
                    <?php 
                    if ($has_years) {
                        // Use database results
                        $years_result->data_seek(0);
                        while ($year = $years_result->fetch_assoc()): 
                            $selected = ($user && $user['year_id'] == $year['year_id']) ? 'selected' : '';
                    ?>
                        <option value="<?php echo $year['year_id']; ?>" <?php echo $selected; ?>>
                            <?php echo htmlspecialchars($year['year_name']); ?>
                        </option>
                    <?php 
                        endwhile;
                    } else {
                        // Use manual years as fallback
                        foreach($manual_years as $year): 
                            $selected = ($user && $user['year_id'] == $year['year_id']) ? 'selected' : '';
                    ?>
                        <option value="<?php echo $year['year_id']; ?>" <?php echo $selected; ?>>
                            <?php echo htmlspecialchars($year['year_name']); ?>
                        </option>
                    <?php 
                        endforeach;
                    }
                    ?>
                </select>
            </div>
            
            <div class="form-group">
                <label class="required">Select Your Gender</label>
                <div class="radio-group">
                    <?php 
                    if ($has_genders) {
                        // Use database results
                        $genders_result->data_seek(0);
                        while ($gender = $genders_result->fetch_assoc()): 
                            $checked = ($user && $user['gender_id'] == $gender['gender_id']) ? 'checked' : '';
                    ?>
                        <label class="radio-label">
                            <input type="radio" name="gender_id" value="<?php echo $gender['gender_id']; ?>" <?php echo $checked; ?> required>
                            <?php echo htmlspecialchars($gender['gender']); ?>
                        </label>
                    <?php 
                        endwhile;
                    } else {
                        // Use manual genders as fallback
                        foreach($manual_genders as $gender): 
                            $checked = ($user && $user['gender_id'] == $gender['gender_id']) ? 'checked' : '';
                    ?>
                        <label class="radio-label">
                            <input type="radio" name="gender_id" value="<?php echo $gender['gender_id']; ?>" <?php echo $checked; ?> required>
                            <?php echo htmlspecialchars($gender['gender']); ?>
                        </label>
                    <?php 
                        endforeach;
                    }
                    ?>
                </div>
            </div>
            
            <button type="submit" class="btn">Update My Profile</button>
            <a href="welcome.php" class="btn btn-secondary">Back to Dashboard</a>
        </form>
    </div>

    <footer>
        © <?php echo date('Y'); ?> Student Semester Tracking System. All rights reserved.
    </footer>
</body>
</html>
