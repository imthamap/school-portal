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

$user_id = $_SESSION['user_id'];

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

// Get selected subject from dropdown
$selected_subject_id = filter_input(
    INPUT_GET,
    'subject_id',
    FILTER_VALIDATE_INT
);

if (!$selected_subject_id || $selected_subject_id < 1) {
    $selected_subject_id = 0;
}

// Verify selected subject belongs to this teacher
$valid_subject = false;

foreach ($subjects as $subject) {
    if ((int) $subject['subject_id'] === $selected_subject_id) {
        $valid_subject = true;
        break;
    }
}

if (!$valid_subject) {
    $selected_subject_id = 0;
}

// Get students assigned to the selected subject
$students = [];

if ($selected_subject_id > 0) {

    $stmt = $conn->prepare(
        "SELECT DISTINCT
            students.student_id,
            students.fullname,
            students.course,
            students.year_level,
            students.email
         FROM students
         INNER JOIN student_subjects
            ON students.student_id = student_subjects.student_id
         INNER JOIN teacher_subjects
            ON student_subjects.subject_id = teacher_subjects.subject_id
         WHERE teacher_subjects.teacher_id = ?
           AND student_subjects.subject_id = ?
         ORDER BY students.fullname ASC"
    );

    $stmt->bind_param(
        "ii",
        $teacher_id,
        $selected_subject_id
    );

    $stmt->execute();

    $student_result = $stmt->get_result();

    while ($row = $student_result->fetch_assoc()) {
        $students[] = $row;
    }

    $stmt->close();
}

// Get selected subject details
$selected_subject = null;

foreach ($subjects as $subject) {
    if ((int) $subject['subject_id'] === $selected_subject_id) {
        $selected_subject = $subject;
        break;
    }
}

$student_count = count($students);

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Students</title>

    <link rel="stylesheet" href="../css/dashboard.css">

    <style>
        /* Main content layout */
        .main {
            margin-left: 240px;
            padding: 30px;
            width: calc(100% - 240px);
            min-height: 100vh;
            box-sizing: border-box;
        }

        .main h1 {
            margin-top: 0;
            margin-bottom: 25px;
            color: #222222;
        }

        /* Student list card */
        .students-card {
            display: block;
            width: 100%;
            min-height: 350px;
            box-sizing: border-box;
            background: #ffffff;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
            overflow-x: auto;
        }

        .students-card h2 {
            margin-top: 0;
            margin-bottom: 20px;
            color: #0b5394;
        }

        /* Subject filter */
        .filter-section {
            display: flex;
            align-items: flex-end;
            flex-wrap: wrap;
            gap: 12px;
            width: 100%;
            box-sizing: border-box;
            margin-bottom: 25px;
        }

        .filter-group {
            flex: 1;
            min-width: 220px;
        }

        .filter-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #333333;
        }

        .filter-group select {
            display: block;
            width: 100%;
            box-sizing: border-box;
            padding: 11px 12px;
            border: 1px solid #d1d5db;
            border-radius: 6px;
            background: #ffffff;
            font-size: 14px;
        }

        .filter-button {
            padding: 11px 20px;
            background: #0b5394;
            color: #ffffff;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 14px;
            white-space: nowrap;
        }

        .filter-button:hover {
            background: #073763;
        }

        /* Selected subject heading and student count */
        .subject-info {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
            width: 100%;
            box-sizing: border-box;
            margin-bottom: 18px;
        }

        .subject-info h3 {
            margin: 0;
            color: #0b5394;
            font-size: 18px;
        }

        .student-count {
            color: #555555;
            font-size: 14px;
        }

        /* Students table */
        .students-table {
            width: 100%;
            min-width: 600px;
            table-layout: auto;
            border-collapse: collapse;
            border: none;
        }

        .students-table th,
        .students-table td {
            padding: 14px 16px;
            text-align: left;
            border-bottom: 1px solid #e5e7eb;
        }

        .students-table th {
            background: #0b5394;
            color: #ffffff;
            font-weight: 600;
            white-space: nowrap;
        }

        .students-table tbody tr:hover {
            background: #f3f7fc;
        }

        .students-table tbody tr:last-child td {
            border-bottom: none;
        }

        .empty-message {
            text-align: center !important;
            padding: 30px !important;
            color: #666666;
        }

        /* Notices */
        .notice {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 100%;
            min-height: 180px;
            box-sizing: border-box;
            padding: 25px;
            border-radius: 6px;
            background: #f3f7fc;
            color: #555555;
            text-align: center;
        }

        /* Responsive layout */
        @media (max-width: 768px) {
            .main {
                margin-left: 0;
                width: 100%;
                padding: 20px 15px;
            }

            .students-card {
                padding: 15px;
                min-height: 300px;
            }

            .filter-group {
                min-width: 100%;
            }

            .filter-button {
                width: 100%;
            }

            .students-table {
                min-width: 600px;
            }
        }
    </style>
</head>

<body>

    <!-- Sidebar -->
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

    <!-- Main content -->
    <div class="main">

        <h1>My Students</h1>

        <div class="students-card">

            <h2>Student List</h2>

            <!-- Subject filter -->
            <form
                method="GET"
                action="students.php"
                class="filter-section"
            >

                <div class="filter-group">

                    <label for="subject_id">Select Subject</label>

                    <select
                        name="subject_id"
                        id="subject_id"
                        required
                    >

                        <option value="">
                            -- Choose a subject --
                        </option>

                        <?php foreach ($subjects as $subject) { ?>

                            <option
                                value="<?php echo (int) $subject['subject_id']; ?>"
                                <?php
                                echo (
                                    $selected_subject_id ==
                                    (int) $subject['subject_id']
                                ) ? 'selected' : '';
                                ?>
                            >
                                <?php
                                echo htmlspecialchars(
                                    $subject['subject_code'] . ' - ' .
                                    $subject['subject_name']
                                );
                                ?>
                            </option>

                        <?php } ?>

                    </select>

                </div>

                <button type="submit" class="filter-button">
                    Show Students
                </button>

            </form>

            <?php if (empty($subjects)) { ?>

                <div class="notice">
                    No subjects are currently assigned to your account.
                </div>

            <?php } elseif ($selected_subject_id === 0) { ?>

                <div class="notice">
                    Please select a subject above to view its students.
                </div>

            <?php } else { ?>

                <!-- Selected subject information -->
                <div class="subject-info">

                    <h3>
                        <?php
                        echo htmlspecialchars(
                            $selected_subject['subject_code'] . ' - ' .
                            $selected_subject['subject_name']
                        );
                        ?>
                    </h3>

                    <span class="student-count">
                        Total students: <?php echo $student_count; ?>
                    </span>

                </div>

                <!-- Student table -->
                <table class="students-table">

                    <thead>
                        <tr>
                            <th>Full Name</th>
                            <th>Course</th>
                            <th>Year Level</th>
                            <th>Email</th>
                        </tr>
                    </thead>

                    <tbody>

                        <?php if ($student_count > 0) { ?>

                            <?php foreach ($students as $row) { ?>

                                <tr>

                                    <td>
                                        <?php
                                        echo htmlspecialchars(
                                            $row['fullname'] ?? ''
                                        );
                                        ?>
                                    </td>

                                    <td>
                                        <?php
                                        echo htmlspecialchars(
                                            $row['course'] ?? ''
                                        );
                                        ?>
                                    </td>

                                    <td>
                                        <?php
                                        echo htmlspecialchars(
                                            $row['year_level'] ?? ''
                                        );
                                        ?>
                                    </td>

                                    <td>
                                        <?php
                                        echo htmlspecialchars(
                                            $row['email'] ?? ''
                                        );
                                        ?>
                                    </td>

                                </tr>

                            <?php } ?>

                        <?php } else { ?>

                            <tr>
                                <td colspan="4" class="empty-message">
                                    No students have been assigned to this subject yet.
                                </td>
                            </tr>

                        <?php } ?>

                    </tbody>

                </table>

            <?php } ?>

        </div>

    </div>

</body>
</html>

<?php
$conn->close();
?>
```