```php
<?php

session_start();
include("../config.php");

/* Validate student login */
if (
    !isset($_SESSION['user_id']) ||
    !isset($_SESSION['role']) ||
    $_SESSION['role'] != "student"
) {
    header("Location: ../index.php");
    exit();
}

$user_id = (int) $_SESSION['user_id'];

/* Get student ID */
$stmt = $conn->prepare(
    "SELECT student_id
     FROM students
     WHERE user_id = ?"
);

$stmt->bind_param("i", $user_id);
$stmt->execute();

$student = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$student) {
    die("Student account not found.");
}

$student_id = (int) $student['student_id'];

/* Get grades */
$stmt = $conn->prepare(
    "SELECT
        subjects.subject_code,
        subjects.subject_name,
        grades.grade
     FROM grades
     LEFT JOIN subjects
        ON grades.subject_id = subjects.subject_id
     WHERE grades.student_id = ?
     ORDER BY subjects.subject_code ASC"
);

$stmt->bind_param("i", $student_id);
$stmt->execute();

$result = $stmt->get_result();

/* Prepare grade records and summary */
$grades = [];
$total_grades = 0;
$grade_sum = 0;

while ($row = $result->fetch_assoc()) {
    $grades[] = $row;

    if ($row['grade'] !== null && $row['grade'] !== '') {
        $total_grades++;
        $grade_sum += (float) $row['grade'];
    }
}

$stmt->close();

$average_grade = $total_grades > 0
    ? $grade_sum / $total_grades
    : null;

$subject_count = count($grades);

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Grades</title>

    <link rel="stylesheet" href="../css/dashboard.css">

    <style>
        * {
            box-sizing: border-box;
        }

        .main {
            min-width: 0;
        }

        .page-header {
            margin-bottom: 25px;
        }

        .page-header h1 {
            margin: 0 0 8px;
            color: #222;
            font-size: 28px;
        }

        .page-header p {
            margin: 0;
            color: #666;
            line-height: 1.6;
        }

        .summary-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 20px;
            margin-bottom: 25px;
        }

        .summary-card {
            background: #fff;
            padding: 22px;
            border-radius: 10px;
            border: 1px solid #e5eaf0;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04);
        }

        .summary-label {
            color: #666;
            font-size: 14px;
            margin-bottom: 12px;
        }

        .summary-value {
            color: #0b5394;
            font-size: 28px;
            font-weight: 700;
        }

        .summary-note {
            margin-top: 8px;
            color: #777;
            font-size: 12px;
        }

        .grades-panel {
            background: #fff;
            border: 1px solid #e5eaf0;
            border-radius: 10px;
            padding: 24px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04);
        }

        .panel-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            flex-wrap: wrap;
            margin-bottom: 20px;
        }

        .panel-header h2 {
            margin: 0 0 6px;
            color: #222;
            font-size: 20px;
        }

        .panel-header p {
            margin: 0;
            color: #777;
            font-size: 13px;
        }

        .search-input {
            width: 260px;
            max-width: 100%;
            padding: 11px 14px;
            border: 1px solid #d5dce5;
            border-radius: 7px;
            font-size: 14px;
            outline: none;
        }

        .search-input:focus {
            border-color: #0b5394;
            box-shadow: 0 0 0 2px rgba(11, 83, 148, 0.1);
        }

        .table-wrapper {
            width: 100%;
            overflow-x: auto;
        }

        .grades-table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
        }

        .grades-table th {
            padding: 14px 16px;
            background: #f3f6fa;
            color: #445064;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            font-weight: 600;
            white-space: nowrap;
        }

        .grades-table td {
            padding: 17px 16px;
            border-bottom: 1px solid #edf0f4;
            color: #333;
            font-size: 14px;
        }

        .grades-table tbody tr:hover {
            background: #f8fbff;
        }

        .subject-code {
            display: block;
            margin-bottom: 5px;
            color: #0b5394;
            font-size: 12px;
            font-weight: 700;
        }

        .subject-name {
            font-weight: 500;
            color: #252525;
        }

        .grade-value {
            color: #0b5394;
            font-size: 17px;
            font-weight: 700;
        }

        .status {
            display: inline-block;
            padding: 6px 11px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            white-space: nowrap;
        }

        .status-passed {
            background: #e7f5ec;
            color: #247442;
        }

        .status-failed {
            background: #fdecec;
            color: #b42318;
        }

        .status-pending {
            background: #fff4d6;
            color: #875d00;
        }

        .empty-state {
            padding: 45px 20px;
            text-align: center;
            color: #777;
        }

        .empty-state h3 {
            margin: 0 0 8px;
            color: #333;
            font-size: 17px;
        }

        .empty-state p {
            margin: 0;
            font-size: 14px;
            line-height: 1.6;
        }

        .table-footer {
            margin-top: 16px;
            color: #777;
            font-size: 12px;
        }

        @media (max-width: 768px) {
            .summary-grid {
                grid-template-columns: 1fr;
                gap: 12px;
            }

            .grades-panel {
                padding: 16px;
            }

            .panel-header {
                align-items: stretch;
                flex-direction: column;
            }

            .search-input {
                width: 100%;
            }

            .grades-table th,
            .grades-table td {
                padding: 12px;
            }
        }
    </style>

</head>

<body>

<div class="sidebar">

    <h2>Student Panel</h2>

    <a href="dashboard.php">Dashboard</a>
    <a href="grades.php">My Grades</a>
    <a href="subjects.php">My Subjects</a>
    <a href="assignments.php">Assignments</a>
    <a href="announcements.php">Announcements</a>
    <a href="attendance.php">Attendance</a>
    <a href="profile.php">My Profile</a>
    <a href="../logout.php">Logout</a>

</div>

<div class="main">

    <div class="page-header">
        <h1>My Grades</h1>
        <p>View your recorded grades and academic performance by subject.</p>
    </div>

    <!-- Grade Summary -->
    <div class="summary-grid">

        <div class="summary-card">
            <div class="summary-label">Subjects with Recorded Grades</div>

            <div class="summary-value">
                <?php echo $total_grades; ?>
            </div>

            <div class="summary-note">
                Out of <?php echo $subject_count; ?> subject grade records
            </div>
        </div>

        <div class="summary-card">
            <div class="summary-label">Average Grade</div>

            <div class="summary-value">
                <?php
                echo $average_grade !== null
                    ? number_format($average_grade, 2)
                    : '—';
                ?>
            </div>

            <div class="summary-note">
                Based on recorded numeric grades only
            </div>
        </div>

    </div>

    <!-- Grades Table -->
    <div class="grades-panel">

        <div class="panel-header">

            <div>
                <h2>Subject Grades</h2>
                <p>Your grades for each subject</p>
            </div>

            <input
                type="text"
                id="gradeSearch"
                class="search-input"
                placeholder="Search subject..."
                aria-label="Search subject grades"
            >

        </div>

        <?php if ($subject_count > 0) { ?>

            <div class="table-wrapper">

                <table class="grades-table">

                    <thead>
                        <tr>
                            <th>Subject</th>
                            <th>Grade</th>
                            <th>Remarks</th>
                        </tr>
                    </thead>

                    <tbody id="gradesTableBody">

                        <?php foreach ($grades as $row) { ?>

                            <tr class="grade-row">

                                <td>
                                    <?php if (!empty($row['subject_code'])) { ?>
                                        <span class="subject-code">
                                            <?php
                                            echo htmlspecialchars(
                                                $row['subject_code']
                                            );
                                            ?>
                                        </span>
                                    <?php } ?>

                                    <span class="subject-name">
                                        <?php
                                        echo htmlspecialchars(
                                            $row['subject_name'] ?? 'Unknown Subject'
                                        );
                                        ?>
                                    </span>
                                </td>

                                <td>
                                    <?php if (
                                        $row['grade'] !== null &&
                                        $row['grade'] !== ''
                                    ) { ?>

                                        <span class="grade-value">
                                            <?php
                                            echo number_format(
                                                (float) $row['grade'],
                                                2
                                            );
                                            ?>
                                        </span>

                                    <?php } else { ?>

                                        <span style="color: #888;">
                                            Not yet graded
                                        </span>

                                    <?php } ?>
                                </td>

                                <td>

                                    <?php if (
                                        $row['grade'] === null ||
                                        $row['grade'] === ''
                                    ) { ?>

                                        <span class="status status-pending">
                                            Pending
                                        </span>

                                    <?php } elseif ((float) $row['grade'] >= 75) { ?>

                                        <span class="status status-passed">
                                            Passed
                                        </span>

                                    <?php } else { ?>

                                        <span class="status status-failed">
                                            Failed
                                        </span>

                                    <?php } ?>

                                </td>

                            </tr>

                        <?php } ?>

                    </tbody>

                </table>

            </div>

            <div id="noSearchResults" class="empty-state" style="display: none;">
                <h3>No matching subjects</h3>
                <p>Try searching with a different subject name or code.</p>
            </div>

            <div class="table-footer" id="gradeCount">
                Showing <?php echo $subject_count; ?>
                subject grade record(s).
            </div>

        <?php } else { ?>

            <div class="empty-state">
                <h3>No grades available yet</h3>
                <p>Your grades will appear here once your teacher records them.</p>
            </div>

        <?php } ?>

    </div>

</div>

<script>
const searchInput = document.getElementById("gradeSearch");

if (searchInput) {
    searchInput.addEventListener("input", function () {
        const searchTerm = this.value.toLowerCase().trim();
        const rows = document.querySelectorAll(".grade-row");
        const noResults = document.getElementById("noSearchResults");
        const countLabel = document.getElementById("gradeCount");

        let visibleCount = 0;

        rows.forEach(function (row) {
            const matches = row.textContent
                .toLowerCase()
                .includes(searchTerm);

            row.style.display = matches ? "" : "none";

            if (matches) {
                visibleCount++;
            }
        });

        noResults.style.display =
            visibleCount === 0 ? "block" : "none";

        countLabel.textContent =
            "Showing " + visibleCount + " of " +
            rows.length + " subject grade record(s).";
    });
}
</script>

</body>
</html>

<?php
$conn->close();
?>
```