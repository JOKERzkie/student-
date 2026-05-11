<?php
// Start session
session_start();

// Check if user is logged in as admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    die("Access denied. Admin access required.");
}

// Include database connection
require_once "includes/db_connect.php";

echo "<h1>Database Diagnostic Tool</h1>";

// Function to check if a table exists
function tableExists($conn, $tableName) {
    $result = $conn->query("SHOW TABLES LIKE '$tableName'");
    return $result->num_rows > 0;
}

// Function to check if a table has data
function tableHasData($conn, $tableName) {
    $result = $conn->query("SELECT COUNT(*) as count FROM $tableName");
    if ($result) {
        $row = $result->fetch_assoc();
        return $row['count'] > 0;
    }
    return false;
}

// Function to create a table if it doesn't exist
function createTableIfNotExists($conn, $tableName, $createSql) {
    if (!tableExists($conn, $tableName)) {
        echo "<p>Table '$tableName' does not exist. Attempting to create it...</p>";
        if ($conn->query($createSql)) {
            echo "<p style='color:green'>Successfully created table '$tableName'.</p>";
            return true;
        } else {
            echo "<p style='color:red'>Failed to create table '$tableName': " . $conn->error . "</p>";
            return false;
        }
    } else {
        echo "<p>Table '$tableName' exists.</p>";
        return true;
    }
}

// Function to insert default data if table is empty
function insertDefaultData($conn, $tableName, $insertSql) {
    if (!tableHasData($conn, $tableName)) {
        echo "<p>Table '$tableName' is empty. Inserting default data...</p>";
        if ($conn->multi_query($insertSql)) {
            echo "<p style='color:green'>Successfully inserted default data into '$tableName'.</p>";
            
            // Clear results to allow further queries
            while ($conn->more_results() && $conn->next_result()) {
                if ($result = $conn->store_result()) {
                    $result->free();
                }
            }
            
            return true;
        } else {
            echo "<p style='color:red'>Failed to insert data into '$tableName': " . $conn->error . "</p>";
            return false;
        }
    } else {
        echo "<p>Table '$tableName' already has data.</p>";
        return true;
    }
}

// Check and create tables if needed
echo "<h2>Checking Database Tables</h2>";

// Check roles table
$createRolesTable = "CREATE TABLE roles (
    role_id INT AUTO_INCREMENT PRIMARY KEY,
    role_name VARCHAR(50) NOT NULL
)";
$insertRoles = "INSERT INTO roles (role_name) VALUES ('admin'), ('student');";

createTableIfNotExists($conn, 'roles', $createRolesTable);
insertDefaultData($conn, 'roles', $insertRoles);

// Check courses table
$createCoursesTable = "CREATE TABLE courses (
    course_id INT AUTO_INCREMENT PRIMARY KEY,
    course_name VARCHAR(50) NOT NULL
)";
$insertCourses = "INSERT INTO courses (course_name) VALUES ('BSIT'), ('BSMB'), ('BTLE'), ('HE');";

createTableIfNotExists($conn, 'courses', $createCoursesTable);
insertDefaultData($conn, 'courses', $insertCourses);

// Check years table
$createYearsTable = "CREATE TABLE years (
    year_id INT AUTO_INCREMENT PRIMARY KEY,
    year_name VARCHAR(50) NOT NULL
)";
$insertYears = "INSERT INTO years (year_name) VALUES ('1st Year'), ('2nd Year'), ('3rd Year'), ('4th Year');";

createTableIfNotExists($conn, 'years', $createYearsTable);
insertDefaultData($conn, 'years', $insertYears);

// Check genders table
$createGendersTable = "CREATE TABLE genders (
    gender_id INT AUTO_INCREMENT PRIMARY KEY,
    gender VARCHAR(50) NOT NULL
)";
$insertGenders = "INSERT INTO genders (gender) VALUES ('Male'), ('Female');";

createTableIfNotExists($conn, 'genders', $createGendersTable);
insertDefaultData($conn, 'genders', $insertGenders);

// Check users table
$createUsersTable = "CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id VARCHAR(50) UNIQUE NOT NULL,
    last_name VARCHAR(100) NOT NULL,
    first_name VARCHAR(100) NOT NULL,
    middle_initial CHAR(1),
    course_id INT,
    year_id INT,
    gender_id INT,
    role_id INT,
    FOREIGN KEY (course_id) REFERENCES courses(course_id),
    FOREIGN KEY (year_id) REFERENCES years(year_id),
    FOREIGN KEY (gender_id) REFERENCES genders(gender_id),
    FOREIGN KEY (role_id) REFERENCES roles(role_id)
)";

createTableIfNotExists($conn, 'users', $createUsersTable);

// Check feedbacks table
$createFeedbacksTable = "CREATE TABLE IF NOT EXISTS feedbacks (
    feedback_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    feedback_text TEXT NOT NULL,
    submitted_at DATETIME NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users(id)
)";

createTableIfNotExists($conn, 'feedbacks', $createFeedbacksTable);

// Check logins table
$createLoginsTable = "CREATE TABLE IF NOT EXISTS logins (
    login_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    login_time DATETIME NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users(id)
)";

createTableIfNotExists($conn, 'logins', $createLoginsTable);

// Display table contents
echo "<h2>Table Contents</h2>";

// Display courses
echo "<h3>Courses Table</h3>";
$result = $conn->query("SELECT * FROM courses");
if ($result->num_rows > 0) {
    echo "<table border='1'>";
    echo "<tr><th>ID</th><th>Course Name</th></tr>";
    while ($row = $result->fetch_assoc()) {
        echo "<tr><td>{$row['course_id']}</td><td>{$row['course_name']}</td></tr>";
    }
    echo "</table>";
} else {
    echo "<p>No courses found.</p>";
}

// Display years
echo "<h3>Years Table</h3>";
$result = $conn->query("SELECT * FROM years");
if ($result->num_rows > 0) {
    echo "<table border='1'>";
    echo "<tr><th>ID</th><th>Year Name</th></tr>";
    while ($row = $result->fetch_assoc()) {
        echo "<tr><td>{$row['year_id']}</td><td>{$row['year_name']}</td></tr>";
    }
    echo "</table>";
} else {
    echo "<p>No years found.</p>";
}

// Display genders
echo "<h3>Genders Table</h3>";
$result = $conn->query("SELECT * FROM genders");
if ($result->num_rows > 0) {
    echo "<table border='1'>";
    echo "<tr><th>ID</th><th>Gender</th></tr>";
    while ($row = $result->fetch_assoc()) {
        echo "<tr><td>{$row['gender_id']}</td><td>{$row['gender']}</td></tr>";
    }
    echo "</table>";
} else {
    echo "<p>No genders found.</p>";
}

// Display specific user info if student_id is provided
if (isset($_GET['student_id']) && !empty($_GET['student_id'])) {
    $student_id = $conn->real_escape_string($_GET['student_id']);
    echo "<h3>User Information for Student ID: $student_id</h3>";
    
    $query = "SELECT u.*, c.course_name, y.year_name, g.gender, r.role_name 
              FROM users u
              LEFT JOIN courses c ON u.course_id = c.course_id
              LEFT JOIN years y ON u.year_id = y.year_id
              LEFT JOIN genders g ON u.gender_id = g.gender_id
              LEFT JOIN roles r ON u.role_id = r.role_id
              WHERE u.student_id = '$student_id'";
    
    $result = $conn->query($query);
    
    if ($result && $result->num_rows > 0) {
        $user = $result->fetch_assoc();
        echo "<table border='1'>";
        echo "<tr><th>Field</th><th>Value</th></tr>";
        echo "<tr><td>ID</td><td>{$user['id']}</td></tr>";
        echo "<tr><td>Student ID</td><td>{$user['student_id']}</td></tr>";
        echo "<tr><td>Name</td><td>{$user['first_name']} {$user['middle_initial']} {$user['last_name']}</td></tr>";
        echo "<tr><td>Course ID</td><td>" . ($user['course_id'] ? $user['course_id'] : '<span style="color:red">Not set</span>') . "</td></tr>";
        echo "<tr><td>Course Name</td><td>" . ($user['course_name'] ? $user['course_name'] : '<span style="color:red">Not set</span>') . "</td></tr>";
        echo "<tr><td>Year ID</td><td>" . ($user['year_id'] ? $user['year_id'] : '<span style="color:red">Not set</span>') . "</td></tr>";
        echo "<tr><td>Year</td><td>" . ($user['year_name'] ? $user['year_name'] : '<span style="color:red">Not set</span>') . "</td></tr>";
        echo "<tr><td>Gender ID</td><td>" . ($user['gender_id'] ? $user['gender_id'] : '<span style="color:red">Not set</span>') . "</td></tr>";
        echo "<tr><td>Gender</td><td>" . ($user['gender'] ? $user['gender'] : '<span style="color:red">Not set</span>') . "</td></tr>";
        echo "<tr><td>Role ID</td><td>{$user['role_id']}</td></tr>";
        echo "<tr><td>Role</td><td>{$user['role_name']}</td></tr>";
        echo "</table>";
        
        // Add a form to update the user's profile
        echo "<h3>Update User Profile</h3>";
        echo "<form method='POST' action='update_user.php'>";
        echo "<input type='hidden' name='user_id' value='{$user['id']}'>";
        
        // Course selection
        echo "<div style='margin-bottom: 10px;'>";
        echo "<label for='course_id'>Course:</label>";
        echo "<select name='course_id' id='course_id'>";
        $courses = $conn->query("SELECT * FROM courses ORDER BY course_name");
        while ($course = $courses->fetch_assoc()) {
            $selected = ($user['course_id'] == $course['course_id']) ? 'selected' : '';
            echo "<option value='{$course['course_id']}' $selected>{$course['course_name']}</option>";
        }
        echo "</select>";
        echo "</div>";
        
        // Year selection
        echo "<div style='margin-bottom: 10px;'>";
        echo "<label for='year_id'>Year Level:</label>";
        echo "<select name='year_id' id='year_id'>";
        $years = $conn->query("SELECT * FROM years ORDER BY year_id");
        while ($year = $years->fetch_assoc()) {
            $selected = ($user['year_id'] == $year['year_id']) ? 'selected' : '';
            echo "<option value='{$year['year_id']}' $selected>{$year['year_name']}</option>";
        }
        echo "</select>";
        echo "</div>";
        
        // Gender selection
        echo "<div style='margin-bottom: 10px;'>";
        echo "<label>Gender:</label><br>";
        $genders = $conn->query("SELECT * FROM genders");
        while ($gender = $genders->fetch_assoc()) {
            $checked = ($user['gender_id'] == $gender['gender_id']) ? 'checked' : '';
            echo "<label style='margin-right: 15px;'>";
            echo "<input type='radio' name='gender_id' value='{$gender['gender_id']}' $checked>";
            echo " {$gender['gender']}";
            echo "</label>";
        }
        echo "</div>";
        
        echo "<button type='submit' style='background-color: #3498db; color: white; border: none; padding: 8px 15px; cursor: pointer;'>Update User</button>";
        echo "</form>";
        
    } else {
        echo "<p>No user found with student ID: $student_id</p>";
    }
}

// Form to search for a specific student
echo "<h3>Search for Student</h3>";
echo "<form method='GET'>";
echo "<input type='text' name='student_id' placeholder='Enter Student ID' required>";
echo "<button type='submit' style='margin-left: 10px;'>Search</button>";
echo "</form>";

// Close connection
$conn->close();
?>

<p><a href="admin_dashboard.php" style="margin-top: 20px; display: inline-block;">Return to Dashboard</a></p>
