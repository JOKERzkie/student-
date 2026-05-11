<?php
// Start session
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    die("Please log in first.");
}

// Include database connection
require_once "includes/db_connect.php";

// Get student ID from session or parameter
$user_id = $_SESSION['user_id'];
$student_id = isset($_GET['student_id']) ? $_GET['student_id'] : null;

echo "<h1>Student Profile Diagnostic</h1>";

// If student_id is provided and user is admin, check that specific student
if ($student_id && isset($_SESSION['role']) && $_SESSION['role'] === 'admin') {
    $user_query = "SELECT id FROM users WHERE student_id = ?";
    $stmt = $conn->prepare($user_query);
    $stmt->bind_param("s", $student_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $user_id = $result->fetch_assoc()['id'];
        echo "<p>Checking profile for student ID: $student_id (User ID: $user_id)</p>";
    } else {
        echo "<p style='color:red'>No user found with student ID: $student_id</p>";
        exit;
    }
    $stmt->close();
} else {
    echo "<p>Checking your own profile (User ID: $user_id)</p>";
}

// Check user record
$user_query = "SELECT * FROM users WHERE id = ?";
$stmt = $conn->prepare($user_query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    echo "<p style='color:red'>ERROR: No user record found with ID $user_id</p>";
    exit;
}

$user = $result->fetch_assoc();
$stmt->close();

echo "<h2>User Record:</h2>";
echo "<table border='1'>";
echo "<tr><th>Field</th><th>Value</th><th>Status</th></tr>";

// Check student_id
echo "<tr>";
echo "<td>Student ID</td>";
echo "<td>" . htmlspecialchars($user['student_id']) . "</td>";
echo "<td>" . (empty($user['student_id']) ? "<span style='color:red'>Missing</span>" : "<span style='color:green'>OK</span>") . "</td>";
echo "</tr>";

// Check name fields
echo "<tr>";
echo "<td>First Name</td>";
echo "<td>" . htmlspecialchars($user['first_name']) . "</td>";
echo "<td>" . (empty($user['first_name']) ? "<span style='color:red'>Missing</span>" : "<span style='color:green'>OK</span>") . "</td>";
echo "</tr>";

echo "<tr>";
echo "<td>Last Name</td>";
echo "<td>" . htmlspecialchars($user['last_name']) . "</td>";
echo "<td>" . (empty($user['last_name']) ? "<span style='color:red'>Missing</span>" : "<span style='color:green'>OK</span>") . "</td>";
echo "</tr>";

echo "<tr>";
echo "<td>Middle Initial</td>";
echo "<td>" . htmlspecialchars($user['middle_initial']) . "</td>";
echo "<td>" . (empty($user['middle_initial']) ? "<span style='color:orange'>Optional</span>" : "<span style='color:green'>OK</span>") . "</td>";
echo "</tr>";

// Check course_id
echo "<tr>";
echo "<td>Course ID</td>";
echo "<td>" . $user['course_id'] . "</td>";
echo "<td>";
if (empty($user['course_id'])) {
    echo "<span style='color:red'>Missing</span>";
} else {
    // Check if course exists
    $course_query = "SELECT course_name FROM courses WHERE course_id = ?";
    $stmt = $conn->prepare($course_query);
    $stmt->bind_param("i", $user['course_id']);
    $stmt->execute();
    $course_result = $stmt->get_result();
    
    if ($course_result->num_rows === 0) {
        echo "<span style='color:red'>Invalid (Course not found)</span>";
    } else {
        $course = $course_result->fetch_assoc();
        echo "<span style='color:green'>OK - " . htmlspecialchars($course['course_name']) . "</span>";
    }
    $stmt->close();
}
echo "</td>";
echo "</tr>";

// Check year_id
echo "<tr>";
echo "<td>Year ID</td>";
echo "<td>" . $user['year_id'] . "</td>";
echo "<td>";
if (empty($user['year_id'])) {
    echo "<span style='color:red'>Missing</span>";
} else {
    // Check if year exists
    $year_query = "SELECT year_name FROM years WHERE year_id = ?";
    $stmt = $conn->prepare($year_query);
    $stmt->bind_param("i", $user['year_id']);
    $stmt->execute();
    $year_result = $stmt->get_result();
    
    if ($year_result->num_rows === 0) {
        echo "<span style='color:red'>Invalid (Year not found)</span>";
    } else {
        $year = $year_result->fetch_assoc();
        echo "<span style='color:green'>OK - " . htmlspecialchars($year['year_name']) . "</span>";
    }
    $stmt->close();
}
echo "</td>";
echo "</tr>";

// Check gender_id
echo "<tr>";
echo "<td>Gender ID</td>";
echo "<td>" . $user['gender_id'] . "</td>";
echo "<td>";
if (empty($user['gender_id'])) {
    echo "<span style='color:red'>Missing</span>";
} else {
    // Check if gender exists
    $gender_query = "SELECT gender FROM genders WHERE gender_id = ?";
    $stmt = $conn->prepare($gender_query);
    $stmt->bind_param("i", $user['gender_id']);
    $stmt->execute();
    $gender_result = $stmt->get_result();
    
    if ($gender_result->num_rows === 0) {
        echo "<span style='color:red'>Invalid (Gender not found)</span>";
    } else {
        $gender = $gender_result->fetch_assoc();
        echo "<span style='color:green'>OK - " . htmlspecialchars($gender['gender']) . "</span>";
    }
    $stmt->close();
}
echo "</td>";
echo "</tr>";

echo "</table>";

// Show available courses
echo "<h2>Available Courses:</h2>";
$courses_query = "SELECT * FROM courses ORDER BY course_name";
$courses_result = $conn->query($courses_query);

if ($courses_result->num_rows > 0) {
    echo "<ul>";
    while ($course = $courses_result->fetch_assoc()) {
        echo "<li>ID: " . $course['course_id'] . " - " . htmlspecialchars($course['course_name']) . "</li>";
    }
    echo "</ul>";
} else {
    echo "<p style='color:red'>No courses found in the database!</p>";
}

// Show available years
echo "<h2>Available Years:</h2>";
$years_query = "SELECT * FROM years ORDER BY year_id";
$years_result = $conn->query($years_query);

if ($years_result->num_rows > 0) {
    echo "<ul>";
    while ($year = $years_result->fetch_assoc()) {
        echo "<li>ID: " . $year['year_id'] . " - " . htmlspecialchars($year['year_name']) . "</li>";
    }
    echo "</ul>";
} else {
    echo "<p style='color:red'>No years found in the database!</p>";
}

// Show available genders
echo "<h2>Available Genders:</h2>";
$genders_query = "SELECT * FROM genders";
$genders_result = $conn->query($genders_query);

if ($genders_result->num_rows > 0) {
    echo "<ul>";
    while ($gender = $genders_result->fetch_assoc()) {
        echo "<li>ID: " . $gender['gender_id'] . " - " . htmlspecialchars($gender['gender']) . "</li>";
    }
    echo "</ul>";
} else {
    echo "<p style='color:red'>No genders found in the database!</p>";
}

// Provide a quick fix form
echo "<h2>Quick Fix Form:</h2>";
echo "<p>Use this form to update your profile information directly:</p>";

echo "<form method='POST' action='apply_profile_fix.php'>";
echo "<input type='hidden' name='user_id' value='$user_id'>";

// Course selection
echo "<div style='margin-bottom: 15px;'>";
echo "<label for='course_id' style='display: block; margin-bottom: 5px;'>Course:</label>";
echo "<select id='course_id' name='course_id' style='padding: 8px; width: 100%;' required>";
echo "<option value=''>Select Course</option>";

$courses_result->data_seek(0); // Reset pointer
while ($course = $courses_result->fetch_assoc()) {
    $selected = ($user['course_id'] == $course['course_id']) ? 'selected' : '';
    echo "<option value='" . $course['course_id'] . "' $selected>" . htmlspecialchars($course['course_name']) . "</option>";
}
echo "</select>";
echo "</div>";

// Year selection
echo "<div style='margin-bottom: 15px;'>";
echo "<label for='year_id' style='display: block; margin-bottom: 5px;'>Year Level:</label>";
echo "<select id='year_id' name='year_id' style='padding: 8px; width: 100%;' required>";
echo "<option value=''>Select Year Level</option>";

$years_result->data_seek(0); // Reset pointer
while ($year = $years_result->fetch_assoc()) {
    $selected = ($user['year_id'] == $year['year_id']) ? 'selected' : '';
    echo "<option value='" . $year['year_id'] . "' $selected>" . htmlspecialchars($year['year_name']) . "</option>";
}
echo "</select>";
echo "</div>";

// Gender selection
echo "<div style='margin-bottom: 15px;'>";
echo "<label style='display: block; margin-bottom: 5px;'>Gender:</label>";
echo "<div style='display: flex; gap: 20px;'>";

$genders_result->data_seek(0); // Reset pointer
while ($gender = $genders_result->fetch_assoc()) {
    $checked = ($user['gender_id'] == $gender['gender_id']) ? 'checked' : '';
    echo "<label style='display: flex; align-items: center;'>";
    echo "<input type='radio' name='gender_id' value='" . $gender['gender_id'] . "' $checked required style='margin-right: 5px;'>";
    echo htmlspecialchars($gender['gender']);
    echo "</label>";
}
echo "</div>";
echo "</div>";

echo "<button type='submit' style='background-color: #3498db; color: white; border: none; padding: 10px 15px; border-radius: 4px; cursor: pointer;'>Update Profile</button>";
echo "</form>";

// Close connection
$conn->close();
?>

<p><a href="welcome.php" style="display: inline-block; margin-top: 20px; color: #3498db;">Return to Welcome Page</a></p>
