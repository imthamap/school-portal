```php
<?php

session_start();
include("../config.php");

// Validate teacher login
if (
    !isset($_SESSION['user_id']) ||
    !isset($_SESSION['role']) ||
    $_SESSION['role'] != "teacher"
) {
    header("Location: ../index.php");
    exit();
}

$user_id = (int) $_SESSION['user_id'];

// Get teacher ID
$stmt = $conn->prepare(
    "SELECT teacher_id
     FROM teachers
     WHERE user_id = ?"
);

$stmt->bind_param("i", $user_id);
$stmt->execute();

$teacher = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$teacher) {
    die("Teacher account not found.");
}

$teacher_id = (int) $teacher['teacher_id'];

// Get subjects assigned to this teacher
$stmt = $conn->prepare(
    "SELECT
        subjects.subject_id,
        subjects.subject_code,
        subjects.subject_name
     FROM teacher_subjects
     INNER JOIN subjects
        ON teacher_subjects.subject_id = subjects.subject_id
     WHERE teacher_subjects.teacher_id = ?
     ORDER BY subjects.subject_code ASC"
);

$stmt->bind_param("i", $teacher_id);
$stmt->execute();

$subject_result = $stmt->get_result();
$subjects = [];

while ($subject = $subject_result->fetch_assoc()) {
    $subjects[] = $subject;
}

$stmt->close();

// Get grades for this teacher's assigned subjects
$stmt = $conn->prepare(
    "SELECT
        grades.grade_id,
        grades.subject_id,
        students.student_id,
        students.fullname,
        subjects.subject_code,
        subjects.subject_name,
        grades.grade
     FROM grades
     INNER JOIN students
        ON grades.student_id = students.student_id
     INNER JOIN subjects
        ON grades.subject_id = subjects.subject_id
     INNER JOIN teacher_subjects
        ON grades.subject_id = teacher_subjects.subject_id
     WHERE teacher_subjects.teacher_id = ?
     ORDER BY subjects.subject_code ASC, students.fullname ASC"
);

$stmt->bind_param("i", $teacher_id);
$stmt->execute();

$result = $stmt->get_result();

// Prepare grade records
$grades = [];
$student_names = [];
$subject_names = [];
$passed_count = 0;
$failed_count = 0;

while ($row = $result->fetch_assoc()) {

    $row['grade'] = (float) $row['grade'];

    $grades[] = $row;

    $student_names[$row['student_id']] = true;
    $subject_names[$row['subject_id']] = true;

    if ($row['grade'] >= 75) {
        $passed_count++;
    } else {
        $failed_count++;
    }
}

$stmt->close();

$total_records = count($grades);
$total_students = count($student_names);
$total_subjects = count($subject_names);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Grades | School Portal</title>

    <link rel="stylesheet" href="../css/dashboard.css">

    <style>
        .main {
            min-width: 0;
            box-sizing: border-box;
        }

        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            flex-wrap: wrap;
            margin-bottom: 25px;
        }

        .page-header h1 {
            margin: 0 0 6px;
        }

        .page-subtitle {
            color: #64748b;
            margin: 0;
            font-size: 14px;
        }

        .button-add {
            display: inline-block;
            background: #0b5394;
            color: white;
            text-decoration: none;
            padding: 11px 17px;
            border-radius: 6px;
            font-size: 14px;
            font-weight: bold;
            white-space: nowrap;
        }

        .button-add:hover {
            background: #073763;
        }

        .summary-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 18px;
            margin-bottom: 25px;
        }

        .summary-card {
            background: white;
            padding: 22px;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
            border: 1px solid #e8edf3;
        }

        .summary-label {
            color: #64748b;
            font-size: 14px;
            margin-bottom: 12px;
        }

        .summary-number {
            color: #0b5394;
            font-size: 29px;
            font-weight: bold;
        }

        .summary-note {
            color: #94a3b8;
            font-size: 12px;
            margin-top: 7px;
        }

        .grades-card {
            background: white;
            border-radius: 10px;
            padding: 24px;
            width: 100%;
            box-sizing: border-box;
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
            border: 1px solid #e8edf3;
        }

        .grades-card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            flex-wrap: wrap;
            margin-bottom: 20px;
        }

        .grades-card-header h2 {
            margin: 0;
            font-size: 19px;
            color: #1e293b;
        }

        .record-count {
            font-size: 13px;
            color: #64748b;
            margin-top: 6px;
        }

        .filter-controls {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            margin-bottom: 20px;
        }

        .search-input {
            flex: 1;
            min-width: 200px;
            padding: 11px 13px;
            border: 1px solid #d1d5db;
            border-radius: 6px;
            font-size: 14px;
            box-sizing: border-box;
        }

        .filter-select {
            padding: 11px 13px;
            border: 1px solid #d1d5db;
            border-radius: 6px;
            background: white;
            font-size: 14px;
            min-width: 160px;
            box-sizing: border-box;
        }

        .table-wrapper {
            width: 100%;
            overflow-x: auto;
        }

        .grades-table {
            width: 100%;
            border-collapse: collapse;
            border: none;
        }

        .grades-table th {
            background: #f4f7fb;
            color: #475569;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            font-weight: bold;
            text-align: left;
            padding: 15px;
            border-bottom: 1px solid #e2e8f0;
            white-space: nowrap;
        }

        .grades-table td {
            padding: 16px 15px;
            border-bottom: 1px solid #edf0f4;
            color: #334155;
            font-size: 14px;
            vertical-align: middle;
        }

        .grades-table tbody tr:hover {
            background: #f8fbff;
        }

        .grades-table tbody tr:last-child td {
            border-bottom: none;
        }

        .student-name {
            color: #1e293b;
            font-weight: bold;
        }

        .subject-name {
            line-height: 1.5;
            min-width: 200px;
        }

        .grade-value {
            color: #0b5394;
            font-size: 17px;
            font-weight: bold;
        }

        .status {
            display: inline-block;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
        }

        .status-passed {
            color: #166534;
            background: #dcfce7;
        }

        .status-failed {
            color: #991b1b;
            background: #fee2e2;
        }

        .edit-button {
            display: inline-block;
            padding: 7px 12px;
            border: 1px solid #bfdbfe;
            border-radius: 5px;
            color: #0b5394;
            text-decoration: none;
            font-size: 13px;
            font-weight: bold;
            white-space: nowrap;
        }

        .edit-button:hover {
            background: #eff6ff;
        }

        .empty-message {
            text-align: center;
            padding: 35px !important;
            color: #64748b !important;
        }

        @media (max-width: 900px) {
            .summary-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 600px) {
            .summary-grid {
                grid-template-columns: 1fr;
            }

            .grades-card {
                padding: 16px;
            }

            .page-header {
                align-items: flex-start;
            }

            .button-add {
                width: 100%;
                box-sizing: border-box;
                text-align: center;
            }

            .filter-controls {
                flex-direction: column;
            }

            .search-input,
            .filter-select {
                width: 100%;
                min-width: 0;
            }

            .grades-table {
                min-width: 650px;
            }
        }
    </style>

</head>

<body>

<div class="sidebar">

    <h2>School Portal</h2>
    <h3>Teacher Panel</h3>

    <a href="dashboard.php">Dashboard</a>
    <a href="subjects.php">My Subjects</a>
    <a href="assignments.php">Assignments</a>
    <a href="students.php">Students</a>
    <a href="attendance.php">Attendance</a>
    <a href="attendance_history.php">Attendance History</a>
    <a href="attendance_summary.php">Attendance Summary</a>
    <a href="grades.php">Grades</a>
    <a href="announcements.php">Announcements</a>
    <a href="../logout.php">Logout</a>

</div>

<div class="main">

    <div class="page-header">

        <div>
            <h1>Grades</h1>
            <p class="page-subtitle">
                Manage and review your students' academic performance.
            </p>
        </div>

        <a href="add_grade.php" class="button-add">
            + Add Grade
        </a>

    </div>

    <!-- Summary cards -->
    <div class="summary-grid">

        <div class="summary-card">
            <div class="summary-label">Students</div>
            <div class="summary-number" id="summaryStudents">
                <?php echo $total_students; ?>
            </div>
            <div class="summary-note">
                Students with visible grade records
            </div>
        </div>

        <div class="summary-card">
            <div class="summary-label">Subjects</div>
            <div class="summary-number" id="summarySubjects">
                <?php echo $total_subjects; ?>
            </div>
            <div class="summary-note">
                Subjects in the current view
            </div>
        </div>

        <div class="summary-card">
            <div class="summary-label">Grade Records</div>
            <div class="summary-number" id="summaryRecords">
                <?php echo $total_records; ?>
            </div>
            <div class="summary-note" id="summaryRemarks">
                <?php echo $passed_count; ?> passed ·
                <?php echo $failed_count; ?> failed
            </div>
        </div>

    </div>

    <!-- Grade records -->
    <div class="grades-card">

        <div class="grades-card-header">
            <div>
                <h2>Student Grade Records</h2>
                <div class="record-count" id="recordCount">
                    <?php echo $total_records; ?> records found
                </div>
            </div>
        </div>

        <!-- Filters -->
        <div class="filter-controls">

            <select
                id="subjectFilter"
                class="filter-select"
                aria-label="Filter by subject"
            >
                <option value="all">All Subjects</option>

                <?php foreach ($subjects as $subject) { ?>
                    <option value="<?php echo (int) $subject['subject_id']; ?>">
                        <?php
                        echo htmlspecialchars(
                            $subject['subject_code'] . " - " .
                            $subject['subject_name']
                        );
                        ?>
                    </option>
                <?php } ?>
            </select>

            <input
                type="search"
                id="gradeSearch"
                class="search-input"
                placeholder="Search student or subject..."
                aria-label="Search student or subject"
            >

            <select
                id="gradeFilter"
                class="filter-select"
                aria-label="Filter by remarks"
            >
                <option value="all">All Grades</option>
                <option value="passed">Passed</option>
                <option value="failed">Failed</option>
            </select>

        </div>

        <div class="table-wrapper">

            <table class="grades-table">

                <thead>
                    <tr>
                        <th>Student</th>
                        <th>Subject</th>
                        <th>Grade</th>
                        <th>Remarks</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody id="gradesTableBody">

                <?php if ($total_records > 0) { ?>

                    <?php foreach ($grades as $row) { ?>

                        <?php
                        $is_passed = $row['grade'] >= 75;
                        $status_text = $is_passed ? 'Passed' : 'Failed';
                        ?>

                        <tr
                            data-status="<?php echo $is_passed ? 'passed' : 'failed'; ?>"
                            data-subject="<?php echo (int) $row['subject_id']; ?>"
                            data-student="<?php echo (int) $row['student_id']; ?>"
                        >

                            <td>
                                <span class="student-name">
                                    <?php
                                    echo htmlspecialchars($row['fullname']);
                                    ?>
                                </span>
                            </td>

                            <td>
                                <div class="subject-name">
                                    <?php
                                    echo htmlspecialchars(
                                        $row['subject_code'] . " - " .
                                        $row['subject_name']
                                    );
                                    ?>
                                </div>
                            </td>

                            <td>
                                <span class="grade-value">
                                    <?php
                                    echo number_format($row['grade'], 2);
                                    ?>
                                </span>
                            </td>

                            <td>
                                <span class="status <?php
                                    echo $is_passed
                                        ? 'status-passed'
                                        : 'status-failed';
                                ?>">
                                    <?php echo $status_text; ?>
                                </span>
                            </td>

                            <td>
                                <a
                                    class="edit-button"
                                    href="edit_grade.php?id=<?php echo (int) $row['grade_id']; ?>"
                                >
                                    Edit
                                </a>
                            </td>

                        </tr>

                    <?php } ?>

                <?php } else { ?>

                    <tr>
                        <td colspan="5" class="empty-message">
                            No grades found for your assigned subjects.
                        </td>
                    </tr>

                <?php } ?>

                </tbody>

            </table>

        </div>

        <div
            id="noMatches"
            class="empty-message"
            style="display:none;"
        >
            No matching grade records found.
        </div>

    </div>

</div>

<script>
const searchInput = document.getElementById('gradeSearch');
const gradeFilter = document.getElementById('gradeFilter');
const subjectFilter = document.getElementById('subjectFilter');
const tableBody = document.getElementById('gradesTableBody');
const recordCount = document.getElementById('recordCount');
const noMatches = document.getElementById('noMatches');

const summaryStudents = document.getElementById('summaryStudents');
const summarySubjects = document.getElementById('summarySubjects');
const summaryRecords = document.getElementById('summaryRecords');
const summaryRemarks = document.getElementById('summaryRemarks');

function filterGrades() {

    const searchText = searchInput.value.toLowerCase().trim();
    const selectedStatus = gradeFilter.value;
    const selectedSubject = subjectFilter.value;

    const rows = tableBody.querySelectorAll('tr[data-status]');

    let visibleCount = 0;
    let passedCount = 0;
    let failedCount = 0;

    const studentIds = new Set();
    const subjectIds = new Set();

    rows.forEach(function(row) {

        const rowText = row.textContent.toLowerCase();
        const rowStatus = row.dataset.status;
        const rowSubject = row.dataset.subject;

        const matchesSearch = rowText.includes(searchText);

        const matchesStatus =
            selectedStatus === 'all' ||
            rowStatus === selectedStatus;

        const matchesSubject =
            selectedSubject === 'all' ||
            rowSubject === selectedSubject;

        if (matchesSearch && matchesStatus && matchesSubject) {

            row.style.display = '';
            visibleCount++;

            studentIds.add(row.dataset.student);
            subjectIds.add(rowSubject);

            if (rowStatus === 'passed') {
                passedCount++;
            } else {
                failedCount++;
            }

        } else {
            row.style.display = 'none';
        }

    });

    recordCount.textContent =
        visibleCount + (visibleCount === 1
            ? ' record found'
            : ' records found');

    summaryStudents.textContent = studentIds.size;
    summarySubjects.textContent = subjectIds.size;
    summaryRecords.textContent = visibleCount;

    summaryRemarks.textContent =
        passedCount + ' passed · ' + failedCount + ' failed';

    noMatches.style.display =
        visibleCount === 0 && rows.length > 0
            ? 'block'
            : 'none';
}

searchInput.addEventListener('input', filterGrades);
gradeFilter.addEventListener('change', filterGrades);
subjectFilter.addEventListener('change', filterGrades);
</script>

</body>
</html>

<?php
$conn->close();
?>
```