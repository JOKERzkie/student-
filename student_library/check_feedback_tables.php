<?php
// Start session
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    die("Please log in first.");
}

// Include database connection
require_once "includes/db_connect.php";

echo "<h1>Database Tables Check</h1>";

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

// Check required tables
$requiredTables = ['users', 'courses', 'years', 'genders', 'roles'];
$missingTables = [];
$emptyTables = [];

foreach ($requiredTables as $table) {
    if (!tableExists($conn, $table)) {
        $missingTables[] = $table;
    } elseif (!tableHasData($conn, $table)) {
        $emptyTables[] = $table;
    }
}

if (!empty($missingTables)) {
    echo "<p style='color:red'>Missing tables: " . implode(", ", $missingTables) . "</p>";
} else {
    echo "<p style='color:green'>All required tables exist.</p>";
}

if (!empty($emptyTables)) {
    echo "<p style='color:orange'>Empty tables: " . implode(", ", $emptyTables) . "</p>";
}

// Check user record
$user_id = $_SESSION['user_id'];
echo "<h2>Your User Record (ID: $user_id)</h2>";

$user_query = "SELECT u.*, c.course_name, y.year_name, g.gender 
              FROM users u
              LEFT JOIN courses c ON u.course_id = c.course_id
              LEFT JOIN years y ON u.year_id = y.year_id
              LEFT JOIN genders g ON u.gender_id = g.gender_id
              WHERE u.id = ?";
$stmt = $conn->prepare($user_query);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $user = $result->fetch_assoc();
    echo "<table border='1'>";
    echo "<tr><th>Field</th><th>Value</th><th>Status</th></tr>";
    
    echo "<tr><td>ID</td><td>{$user['id']}</td><td>OK</td></tr>";
    echo "<tr><td>Student ID</td><td>{$user['student_id']}</td><td>OK</td></tr>";
    echo "<tr><td>Name</td><td>{$user['first_name']} {$user['last_name']}</td><td>OK</td></tr>";
    
    echo "<tr><td>Course ID</td><td>" . ($user['course_id'] ? $user['course_id'] : 'NULL') . "</td>";
    echo "<td>" . ($user['course_id'] ? 'OK' : '<span style="color:red">Missing</span>') . "</td></tr>";
    
    echo "<tr><td>Course Name</td><td>" . ($user['course_name'] ? $user['course_name'] : 'NULL') . "</td>";
    echo "<td>" . ($user['course_name'] ? 'OK' : '<span style="color:red">Missing</span>') . "</td></tr>";
    
    echo "<tr><td>Year ID</td><td>" . ($user['year_id'] ? $user['year_id'] : 'NULL') . "</td>";
    echo "<td>" . ($user['year_id'] ? 'OK' : '<span style="color:red">Missing</span>') . "</td></tr>";
    
    echo "<tr><td>Year Name</td><td>" . ($user['year_name'] ? $user['year_name'] : 'NULL') . "</td>";
    echo "<td>" . ($user['year_name'] ? 'OK' : '<span style="color:red">Missing</span>') . "</td></tr>";
    
    echo "<tr><td>Gender ID</td><td>" . ($user['gender_id'] ? $user['gender_id'] : 'NULL') . "</td>";
    echo "<td>" . ($user['gender_id'] ? 'OK' : '<span style="color:red">Missing</span>') . "</td></tr>";
    
    echo "<tr><td>Gender</td><td>" . ($user['gender'] ? $user['gender'] : 'NULL') . "</td>";
    echo "<td>" . ($user['gender'] ? 'OK' : '<span style="color:red">Missing</span>') . "</td></tr>";
    
    echo "</table>";
} else {
    echo "<p style='color:red'>No user record found with ID $user_id</p>";
}

// Display table contents
echo "<h2>Database Tables Content</h2>";

// Display courses
echo "<h3>Courses Table</h3>";
$courses_query = "SELECT * FROM courses";
$courses_result = $conn->query($courses_query);

if ($courses_result && $courses_result->num_rows > 0) {
    echo "<table border='1'>";
    echo "<tr><th>ID</th><th>Course Name</th></tr>";
    while ($row = $courses_result->fetch_assoc()) {
        echo "<tr><td>{$row['course_id']}</td><td>{$row['course_name']}</td></tr>";
    }
    echo "</table>";
} else {
    echo "<p style='color:red'>No courses found or table doesn't exist.</p>";
    
    // Create courses table if it doesn't exist
    echo "<h4>Creating Courses Table</h4>";
    $create_courses = "CREATE TABLE IF NOT EXISTS courses (
        course_id INT AUTO_INCREMENT PRIMARY KEY,
        course_name VARCHAR(50) NOT NULL
    )";
    
    if ($conn->query($create_courses)) {
        echo "<p style='color:green'>Courses table created successfully.</p>";
        
        // Insert default courses
        $insert_courses = "INSERT INTO courses (course_name) VALUES 
            ('BSIT'), ('BSMB'), ('BTLE'), ('HE')";
        
        if ($conn->query($insert_courses)) {
            echo "<p style='color:green'>Default courses added successfully.</p>";
        } else {
            echo "<p style='color:red'>Error adding default courses: " . $conn->error . "</p>";
        }
    } else {
        echo "<p style='color:red'>Error creating courses table: " . $conn->error . "</p>";
    }
}

// Display years
echo "<h3>Years Table</h3>";
$years_query = "SELECT * FROM years";
$years_result = $conn->query($years_query);

if ($years_result && $years_result->num_rows > 0) {
    echo "<table border='1'>";
    echo "<tr><th>ID</th><th>Year Name</th></tr>";
    while ($row = $years_result->fetch_assoc()) {
        echo "<tr><td>{$row['year_id']}</td><td>{$row['year_name']}</td></tr>";
    }
    echo "</table>";
} else {
    echo "<p style='color:red'>No years found or table doesn't exist.</p>";
    
    // Create years table if it doesn't exist
    echo "<h4>Creating Years Table</h4>";
    $create_years = "CREATE TABLE IF NOT EXISTS years (
        year_id INT AUTO_INCREMENT PRIMARY KEY,
        year_name VARCHAR(50) NOT NULL
    )";
    
    if ($conn->query($create_years)) {
        echo "<p style='color:green'>Years table created successfully.</p>";
        
        // Insert default years
        $insert_years = "INSERT INTO years (year_name) VALUES 
            ('1st Year'), ('2nd Year'), ('3rd Year'), ('4th Year')";
        
        if ($conn->query($insert_years)) {
            echo "<p style='color:green'>Default years added successfully.</p>";
        } else {
            echo "<p style='color:red'>Error adding default years: " . $conn->error . "</p>";
        }
    } else {
        echo "<p style='color:red'>Error creating years table: " . $conn->error . "</p>";
    }
}

// Display genders
echo "<h3>Genders Table</h3>";
$genders_query = "SELECT * FROM genders";
$genders_result = $conn->query($genders_query);

if ($genders_result && $genders_result->num_rows > 0) {
    echo "<table border='1'>";
    echo "<tr><th>ID</th><th>Gender</th></tr>";
    while ($row = $genders_result->fetch_assoc()) {
        echo "<tr><td>{$row['gender_id']}</td><td>{$row['gender']}</td></tr>";
    }
    echo "</table>";
} else {
    echo "<p style='color:red'>No genders found or table doesn't exist.</p>";
    
    // Create genders table if it doesn't exist
    echo "<h4>Creating Genders Table</h4>";
    $create_genders = "CREATE TABLE IF NOT EXISTS genders (
        gender_id INT AUTO_INCREMENT PRIMARY KEY,
        gender VARCHAR(50) NOT NULL
    )";
    
    if ($conn->query($create_genders)) {
        echo "<p style='color:green'>Genders table created successfully.</p>";
        
        // Insert default genders
        $insert_genders = "INSERT INTO genders (gender) VALUES ('Male'), ('Female')";
        
        if ($conn->query($insert_genders)) {
            echo "<p style='color:green'>Default genders added successfully.</p>";
        } else {
            echo "<p style='color:red'>Error adding default genders: " . $conn->error . "</p>";
        }
    } else {
        echo "<p style='color:red'>Error creating genders table: " . $conn->error . "</p>";
    }
}

// Close connection
$conn->close();
?>

<p><a href="fix_profile.php" style="display: inline-block; margin-top: 20px; color: #3498db;">Go to Fix Profile Page</a></p>
<p><a href="welcome.php" style="display: inline-block; margin-top: 10px; color: #3498db;">Return to Welcome Page</a></p>
