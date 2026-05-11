<?php
// Start session
session_start();

// Check if user is logged in as admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit;
}

// Include database connection
require_once "includes/db_connect.php";

// Get course ID from URL
$course_id = isset($_GET['course']) ? intval($_GET['course']) : 0;

if ($course_id < 1 || $course_id > 4) {
    header("Location: admin_dashboard.php");
    exit;
}

// Get course name
$course_query = "SELECT course_name FROM courses WHERE course_id = ?";
$course_stmt = $conn->prepare($course_query);
$course_name = "Course";
if ($course_stmt) {
    $course_stmt->bind_param("i", $course_id);
    $course_stmt->execute();
    $course_result = $course_stmt->get_result();
    $course = $course_result ? $course_result->fetch_assoc() : null;
    if ($course && isset($course['course_name'])) {
        $course_name = $course['course_name'];
    }
    $course_stmt->close();
} else {
    error_log("course_list.php course query prepare failed: " . $conn->error);
}

// Get students in this course
$students_query = "SELECT u.student_id, u.last_name, u.first_name, u.middle_initial, 
                  y.year_name, u.gender, 
                  (SELECT COUNT(*) FROM logins l WHERE l.user_id = u.id) as login_count,
                  (SELECT MAX(login_time) FROM logins l WHERE l.user_id = u.id) as last_login
                  FROM students u
                  JOIN years y ON u.year_id = y.year_id
                  WHERE u.course_id = ?
                  ORDER BY u.last_name, u.first_name";


$students = [];
$students_stmt = $conn->prepare($students_query);
if ($students_stmt) {
    $students_stmt->bind_param("i", $course_id);
    $students_stmt->execute();
    $students_result = $students_stmt->get_result();
    if ($students_result) {
        while ($row = $students_result->fetch_assoc()) {
            $students[] = $row;
        }
    }
    $students_stmt->close();
} else {
    error_log("course_list.php students query prepare failed: " . $conn->error);
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $course_name; ?> Students - Student Semester Tracking System</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/admin.css">
</head>
<body>
    <div class="admin-container">
        <nav class="admin-navbar">
            <div class="logo">SSTS Admin</div>
            <div class="nav-links">
                <a href="admin_dashboard.php" class="nav-link">Dashboard</a>
                <a href="logout.php" class="nav-link">Logout</a>
            </div>
        </nav>
        
        <div class="course-list-page">
            <h1><?php echo $course_name; ?> Students</h1>
            
            <div class="course-stats">
                <p>Total Students: <strong><?php echo count($students); ?></strong></p>
            </div>
            
            <div class="table-container">
                <table class="students-table">
                    <thead>
                        <tr>
                            <th>Student ID</th>
                            <th>Name</th>
                            <th>Year Level</th>
                            <th>Gender</th>
                            <th>Login Count</th>
                            <th>Last Login</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($students as $student): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($student['student_id']); ?></td>
                                <td>
                                    <?php 
                                        echo htmlspecialchars($student['last_name'] . ', ' . 
                                             $student['first_name'] . ' ' . 
                                             $student['middle_initial']); 
                                    ?>
                                </td>
                                <td><?php echo htmlspecialchars($student['year_name']); ?></td>
                                <td><?php echo htmlspecialchars($student['gender']); ?></td>
                                <td><?php echo $student['login_count']; ?></td>
                                <td>
                                    <?php 
                                        echo $student['last_login'] 
                                            ? date('M d, Y h:i A', strtotime($student['last_login'])) 
                                            : 'Never'; 
                                    ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <div class="action-buttons">
                <button class="btn btn-primary" onclick="printList()">Print List</button>
                <a href="admin_dashboard.php" class="btn btn-secondary">Back to Dashboard</a>
            </div>
        </div>
    </div>
    
    <script>
        function printList() {
            const printWindow = window.open('', '_blank');
            const table = document.querySelector('.students-table').outerHTML;
            
            printWindow.document.write(`
                <html>
                <head>
                    <title><?php echo $course_name; ?> Students</title>
                    <style>
                        body { font-family: Arial, sans-serif; }
                        table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
                        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
                        th { background-color: #f2f2f2; }
                        h2 { text-align: center; }
                    </style>
                </head>
                <body>
                    <h2><?php echo $course_name; ?> Students</h2>
                    <p>Total Students: <strong><?php echo count($students); ?></strong></p>
                    ${table}
                    <p>Generated on ${new Date().toLocaleDateString()}</p>
                </body>
                </html>
            `);
            
            printWindow.document.close();
            printWindow.focus();
            setTimeout(() => {
                printWindow.print();
                printWindow.close();
            }, 500);
        }
    </script>
</body>
</html>
