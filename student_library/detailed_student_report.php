<?php
require_once "includes/db_connect.php";

// Query students who have at least one login
$detailed_student_query = "
SELECT 
    u.id, u.student_id, u.first_name, u.last_name, u.middle_initial,
    c.course_id, c.course_name,
    y.year_id, y.year_name,
    u.gender,
    MAX(l.login_time) AS last_login
FROM logins l
JOIN students u ON l.user_id = u.id
JOIN courses c ON u.course_id = c.course_id
JOIN years y ON u.year_id = y.year_id
GROUP BY u.id, u.student_id, u.first_name, u.last_name, u.middle_initial, 
         c.course_id, c.course_name, y.year_id, y.year_name, u.gender
ORDER BY c.course_id, y.year_id, u.last_name, u.first_name
";



$detailed_result = $conn->query($detailed_student_query);

// Organize data
$students_by_course_year = [];
$course_totals = [];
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
            $course_totals[$course_id] = 0;
        }

        if (!isset($students_by_course_year[$course_id]['years'][$year_id])) {
            $students_by_course_year[$course_id]['years'][$year_id] = [
                'name' => $student['year_name'],
                'students' => []
            ];
        }

        $students_by_course_year[$course_id]['years'][$year_id]['students'][] = $student;
        $course_totals[$course_id]++;
        $overall_total++;
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detailed Student Listing</title>
    <link rel="stylesheet" href="css/overall.css">
</head>

<body>
    <div class="detailed-student-section">
    <div class="report-header">
        <div>
            <h3>Detailed Student Listing</h3>
            <p class="report-subtitle">Student activity grouped by course and year level</p>
        </div>
        <div class="report-actions">
            <button class="back-button" onclick="window.history.back()">Back</button>
            <button class="btn btn-secondary" onclick="printDetailedReport()">Print Report</button>
        </div>
    </div>

    <div class="overview-card">
        <span class="overview-label">Overall Students with Logins</span>
        <span class="overview-value"><?php echo $overall_total; ?></span>
    </div>

    <div id="detailed-report">
        <?php
        if (!empty($students_by_course_year)) {
            foreach ($students_by_course_year as $course_id => $course_data) {
                echo '<div class="course-section">';
                echo '<h4 class="course-header">Course: ' . htmlspecialchars($course_data['name']) . '</h4>';

                foreach ($course_data['years'] as $year_id => $year_data) {
                    echo '<div class="year-section">';
                    echo '<h5 class="year-header">Year: ' . htmlspecialchars($year_data['name']) . '</h5>';

                    if (count($year_data['students']) > 0) {
                        echo '<div class="table-container">';
echo '<table class="students-table">';
echo '<thead><tr>
        <th>Student ID</th>
        <th>Last Name</th>
        <th>First Name</th>
        <th>M.I.</th>
        <th>Gender</th>
        <th>Last Login</th> <!-- Added column -->
    </tr></thead>';
echo '<tbody>';

foreach ($year_data['students'] as $student) {
    echo '<tr>';
    echo '<td>' . htmlspecialchars($student['student_id']) . '</td>';
    echo '<td>' . htmlspecialchars($student['last_name']) . '</td>';
    echo '<td>' . htmlspecialchars($student['first_name']) . '</td>';
    echo '<td>' . htmlspecialchars($student['middle_initial']) . '</td>';
    echo '<td>' . htmlspecialchars($student['gender']) . '</td>';
    $last_login_display = !empty($student['last_login']) ? date('M d, Y h:i A', strtotime($student['last_login'])) : 'Never';
    echo '<td>' . htmlspecialchars($last_login_display) . '</td>';
    echo '</tr>';
}

echo '</tbody>';
echo '</table>';

                        echo '</div>';
                        echo '<p class="year-total">Total students in ' . htmlspecialchars($year_data['name']) . ': ' . count($year_data['students']) . '</p>';
                    } else {
                        echo '<p class="no-students">No students found for this year.</p>';
                    }

                    echo '</div>'; // End year-section
                }

                echo '<p class="course-total">Total students in ' . htmlspecialchars($course_data['name']) . ': ' . $course_totals[$course_id] . '</p>';
                echo '</div>'; // End course-section
            }
        } else {
            echo '<p class="no-students">No student data available.</p>';
        }
        ?>
    </div>
</div>

<script>
function printDetailedReport() {
    const reportContent = document.getElementById('detailed-report').innerHTML;

    const printWindow = window.open('', '_blank');
    printWindow.document.write(`
        <html>
            <head>
                <title>Print Detailed Student Report</title>
                <style>
                    body { font-family: Arial, sans-serif; padding: 20px; }
                    table { border-collapse: collapse; width: 100%; margin-bottom: 20px; }
                    th, td { border: 1px solid #ccc; padding: 8px; text-align: left; }
                    th { background-color: #f2f2f2; }
                    h4, h5 { margin-top: 20px; }
                    .course-total, .year-total, .overall-total {
                        font-weight: bold;
                        margin-top: 10px;
                    }
                </style>
            </head>
            <body>
                <h2>Detailed Student Listing</h2>
                ${reportContent}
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