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

// Get course statistics (count distinct users who logged in, grouped by course)
$course_stats_query = "
    SELECT c.course_name, COUNT(DISTINCT u.id) AS student_count
    FROM courses c
    LEFT JOIN students u ON c.course_id = u.course_id
    LEFT JOIN logins l ON l.user_id = u.id
    GROUP BY c.course_id
";
$course_stats_result = $conn->query($course_stats_query);

//Get login count (distinct users who logged in per course and overall)
$total_query = "
    SELECT
        (SELECT COUNT(DISTINCT u.id)
         FROM students u
         JOIN logins l ON l.user_id = u.id
         WHERE u.course_id = 1) AS bsit_count,

        (SELECT COUNT(DISTINCT u.id)
         FROM students u
         JOIN logins l ON l.user_id = u.id
         WHERE u.course_id = 2) AS bsmb_count,

        (SELECT COUNT(DISTINCT u.id)
         FROM students u
         JOIN logins l ON l.user_id = u.id
         WHERE u.course_id = 3) AS btle_count, 

        (SELECT COUNT(DISTINCT u.id)
         FROM students u
         JOIN logins l ON l.user_id = u.id
         WHERE u.course_id = 4) AS he_count,

        (SELECT COUNT(DISTINCT u.id)
         FROM students u
         JOIN logins l ON l.user_id = u.id) AS total_count
";
$total_result = $conn->query($total_query);

// Default values used when query returns no rows or fails
$totals = [
    'bsit_count' => 0,
    'bsmb_count' => 0,
    'btle_count' => 0,
    'he_count' => 0,
    'total_count' => 0
];

if ($total_result) {
    $total_row = $total_result->fetch_assoc();
    if ($total_row) {
        $totals = $total_row;
    }
} else {
    error_log("admin_dashboard.php total_query failed: " . $conn->error);
}

// MONTHLY LOGIN DATA
$monthly_query = "SELECT MONTH(login_time) as month, COUNT(*) as login_count 
                  FROM logins 
                  WHERE YEAR(login_time) = YEAR(CURDATE())
                  GROUP BY MONTH(login_time)
                  ORDER BY month";
$monthly_result = $conn->query($monthly_query);

$months = [];
$login_counts = [];
if ($monthly_result && $monthly_result->num_rows > 0) {
    while ($row = $monthly_result->fetch_assoc()) {
        $month_name = date("M", mktime(0, 0, 0, $row['month'], 10));
        $months[] = $month_name;
        $login_counts[] = (int) $row['login_count'];
    }
} else {
    $months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
    $login_counts = [0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0];
}

// COURSE DISTRIBUTION DATA
$course_query = "
    SELECT c.course_name, COUNT(l.login_id) as student_count
    FROM courses c
    LEFT JOIN students u ON c.course_id = u.course_id
    LEFT JOIN logins l ON l.user_id = u.id
    WHERE l.login_id IS NOT NULL
    GROUP BY c.course_id
";

$course_result = $conn->query($course_query);

$courseLabels = [];
$courseData = [];
if ($course_result && $course_result->num_rows > 0) {
    while ($row = $course_result->fetch_assoc()) {
        $courseLabels[] = $row['course_name'];
        $courseData[] = (int) $row['student_count'];
    }
} else {
    $courseLabels = ['BSIT', 'BSMB', 'BTLE', 'HE'];
    $courseData = [0, 0, 0, 0];
}

// STUDENT TABLE DATA BY COURSE & YEAR
$courses = ["BSIT", "BSMB", "BTLE", "HE"];
$course_ids = [1, 2, 3, 4];
$table_data = [];
$year_totals = [0, 0, 0, 0]; // 1st to 4th year
$course_totals = [0, 0, 0, 0];
$grand_total = 0;

foreach ($course_ids as $index => $course_id) {
    $row_data = [$courses[$index]];
    $course_total = 0;

    for ($year = 1; $year <= 4; $year++) {
        $year_query = "SELECT COUNT(DISTINCT u.id) as count 
                       FROM logins l
                       JOIN students u ON l.user_id = u.id
                       WHERE u.course_id = $course_id AND u.year_id = $year";
        $year_result = $conn->query($year_query);

        if ($year_result) {
            $year_count = $year_result->fetch_assoc()['count'];
            $course_total += $year_count;
            $year_totals[$year - 1] += $year_count;
            $row_data[] = $year_count;
        } else {
            $row_data[] = 0;
        }
    }

    $row_data[] = $course_total;
    $course_totals[$index] = $course_total;
    $grand_total += $course_total;
    $table_data[] = $row_data;
}

// Get detailed student data grouped by course and year
$detailed_student_query = "SELECT 
    u.id, u.student_id, u.first_name, u.last_name, u.middle_initial,
    c.course_id, c.course_name, 
    y.year_id, y.year_name,
    u.gender
    FROM students u
    JOIN logins l ON l.user_id = u.id
    JOIN courses c ON u.course_id = c.course_id
    JOIN years y ON u.year_id = y.year_id
    GROUP BY u.id
    ORDER BY c.course_id, y.year_id, u.last_name, u.first_name";

$detailed_result = $conn->query($detailed_student_query);

// Organize data by course and year
$students_by_course_year = [];
$course_totals_detailed = [];
$overall_total = 0;

if ($detailed_result && $detailed_result->num_rows > 0) {
    while ($student = $detailed_result->fetch_assoc()) {
        $course_id = $student['course_id'];
        $year_id = $student['year_id'];
        
        if (!isset($students_by_course_year[$course_id])) {
            $students_by_course_year[$course_id] = [
                'name' => $student['course_name'],
                'years' => []
            ];
            $course_totals_detailed[$course_id] = 0;
        }
        
        if (!isset($students_by_course_year[$course_id]['years'][$year_id])) {
            $students_by_course_year[$course_id]['years'][$year_id] = [
                'name' => $student['year_name'],
                'students' => []
            ];
        }
        
        $students_by_course_year[$course_id]['years'][$year_id]['students'][] = $student;
        $course_totals_detailed[$course_id]++;
        $overall_total++;
    }
}

// Close the connection
$conn->close();
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Student Semester Tracking System</title>
    <link rel="stylesheet" href="css/addmn.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

    
    <!-- Include local Chart.js libraries -->
    <script src="js/chart.umd.min.js"></script>
    <script src="js/chartjs-plugin-datalabels.min.js"></script>
</head>
<body>
<div class="admin-container with-sidebar">
        <nav class="admin-navbar">
            <div class="logo">SSTS Admin</div>
            <div class="nav-links">
                <span class="welcome-text">Welcome, <?php echo htmlspecialchars($_SESSION['username']); ?></span>
                <a href="logout.php" class="nav-link">Logout</a>
                <a href="detailed_student_report.php" class="nav-link">Students list</a>
            </div>
        </nav>
    
        <div class="admin-dashboard">
            <h1>Admin Dashboard</h1>
            
            <!-- Course Summary Boxes -->
            <div class="course-summary">
    <div class="course-box" onclick="window.location.href='course_list.php?course=1'">
        <i class="fas fa-user-graduate student-icon"></i>
        <h3>BSIT Students</h3>
        <div class="count"><?php echo $totals['bsit_count']; ?></div>
    </div>

    <div class="course-box" onclick="window.location.href='course_list.php?course=2'">
        <i class="fas fa-user-graduate student-icon"></i>
        <h3>BSMB Students</h3>
        <div class="count"><?php echo $totals['bsmb_count']; ?></div>
    </div>

    <div class="course-box" onclick="window.location.href='course_list.php?course=3'">
        <i class="fas fa-user-graduate student-icon"></i>
        <h3>BTLE Students</h3>
        <div class="count"><?php echo $totals['btle_count']; ?></div>
    </div>

    <div class="course-box" onclick="window.location.href='course_list.php?course=4'">
        <i class="fas fa-user-graduate student-icon"></i>
        <h3>HE Students</h3>
        <div class="count"><?php echo $totals['he_count']; ?></div>
    </div>
</div>

            
            
            <!-- Charts Section -->
            <div class="charts-section">
                <!-- Pie Chart Section -->
                <div class="chart-container" style="text-align: center;">
                    <h3>Course Distribution</h3>
                    <div class="chart-wrapper" style="display: flex; justify-content: center;">
                        <canvas id="pieChart" width="300" height="300"></canvas>
                    </div>
                    <button class="btn btn-secondary mt-2" onclick="printChart('pieChart', 'Course Distribution')">Print Chart</button>
                </div>

                <!-- Bar Chart Section -->
                <div class="chart-container">
                    <h3>Monthly Login Averages</h3>
                    <div class="chart-wrapper">
                        <canvas id="barChart" width="400" height="300"></canvas>
                    </div>
                    <button class="btn btn-secondary" onclick="printChart('barChart', 'Monthly Login Averages')">Print Chart</button>
                </div>
            </div>
            
            <!-- Students Table -->
            <div class="students-table-section">
                <h3>Students Summary</h3>
                <div class="table-container">
                    <table class="students-table">
                        <thead>
                            <tr>
                                <th>Course</th>
                                <th>1st Year</th>
                                <th>2nd Year</th>
                                <th>3rd Year</th>
                                <th>4th Year</th>
                                <th>Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($table_data as $row): ?>
                                <tr>
                                    <?php foreach ($row as $cell): ?>
                                        <td><?php echo $cell; ?></td>
                                    <?php endforeach; ?>
                                </tr>
                            <?php endforeach; ?>
                            <tr class="total-row">
                                <td>Total</td>
                                <?php foreach ($year_totals as $total): ?>
                                    <td><?php echo $total; ?></td>
                                <?php endforeach; ?>
                                <td><?php echo $grand_total; ?></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <button class="btn btn-secondary" onclick="printTable()">Print Table</button>
            </div>
            

            
            <!-- Settings Panel -->
            <div class="settings-panel">
                <h3>Settings</h3>
                <div class="settings-buttons">
                    <button class="btn btn-danger" onclick="confirmReset()">Reset All Data</button>
                    <button class="btn btn-warning" onclick="startNewSemester()">Start New Semester</button>
                </div>
            </div>
        </div>
    </div>
    
    <script>
        // Directly embed chart data in the page
        const courseLabels = <?php echo json_encode($courseLabels); ?>;
        const courseData = <?php echo json_encode($courseData); ?>;
        const loginMonths = <?php echo json_encode($months); ?>;
        const loginCounts = <?php echo json_encode($login_counts); ?>;
        
        // Print chart function
        function printChart(chartId, chartTitle) {
            const canvas = document.getElementById(chartId);
            const dataUrl = canvas.toDataURL('image/png');
            
            const printWindow = window.open('', '_blank');
            printWindow.document.write(`
                <html>
                    <head>
                        <title>Print Chart</title>
                        <style>
                            body { font-family: Arial, sans-serif; text-align: center; }
                        </style>
                    </head>
                    <body>
                        <h2>${chartTitle}</h2>
                        <img src="${dataUrl}" />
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
        
        // Print table function
        function printTable() {
            const tableSection = document.querySelector('.students-table-section');
            const tableContent = tableSection.innerHTML;
            
            const printWindow = window.open('', '_blank');
            printWindow.document.write(`
                <html>
                    <head>
                        <title>Print Table</title>
                        <style>
                            body { font-family: Arial, sans-serif; }
                            table { border-collapse: collapse; width: 100%; }
                            th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
                            th { background-color: #f2f2f2; }
                            .total-row { font-weight: bold; }
                        </style>
                    </head>
                    <body>
                        ${tableContent}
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
        
        // Confirmation dialogs
        function confirmReset() {
            if (confirm('Are you sure you want to reset all data? This action cannot be undone.')) {
                window.location.href = 'reset_data.php';
            }
        }
        
        function startNewSemester() {
            if (confirm('Are you sure you want to start a new semester ? This will archive current semester data.')) {
                window.location.href = 'new_semester.php';
            }
        }

        function printDetailedReport() {
            window.print();
        }
        
        // Initialize charts when DOM is loaded
        document.addEventListener("DOMContentLoaded", function() {
            // Register Chart.js plugin
            Chart.register(ChartDataLabels);
            
            // Initialize Pie Chart
            const pieCtx = document.getElementById('pieChart');
            if (pieCtx) {
                new Chart(pieCtx, {
                    type: 'pie',
                    data: {
                        labels: courseLabels,
                        datasets: [{
                            label: 'Course Distribution',
                            data: courseData,
                            backgroundColor: ['#3498db', '#e74c3c', '#2ecc71', '#9b59b6']
                        }]
                    },
                    options: {
                        responsive: true,
                        plugins: {
                            legend: {
                                position: 'bottom',
                                labels: {
                                    boxWidth: 30,
                                    boxHeight: 20,
                                    font: {
                                        size: 16,
                                        weight: 'bold'
                                    },
                                    padding: 20
                                }
                            },
                            tooltip: {
                                callbacks: {
                                    label: function(context) {
                                        const label = context.label || '';
                                        const value = context.parsed;
                                        const total = context.chart.data.datasets[0].data.reduce((a, b) => a + b, 0);
                                        const percentage = ((value / total) * 100).toFixed(1);
                                        return `${label}: ${value} (${percentage}%)`;
                                    }
                                }
                            },
                            datalabels: {
                                formatter: (value, context) => {
                                    const data = context.chart.data.datasets[0].data;
                                    const total = data.reduce((a, b) => a + b, 0);
                                    const percentage = ((value / total) * 100).toFixed(1);
                                    return `${percentage}%`;
                                },
                                color: '#fff',
                                font: {
                                    weight: 'bold',
                                    size: 14
                                }
                            }
                        }
                    }
                });             
            }

            // Initialize Bar Chart
            const barCtx = document.getElementById('barChart');
            if (barCtx) {
                new Chart(barCtx, {
                    type: 'bar',
                    data: {
                        labels: loginMonths,
                        datasets: [{
                            label: 'Monthly Logins',
                            data: loginCounts,
                            backgroundColor: '#3498db'
                        }]
                    },
                    options: {
                        responsive: true,
                        scales: {
                            y: {
                                beginAtZero: true
                            }
                        }
                    }
                });
            }
        });
    </script>

    <!-- Place these BEFORE your chart scripts -->
<script src="js/chart.umd.js"></script>
<script src="js/chartjs-plugin-datalabels.min.js"></script>
</body>
</html>
