
<?php
session_start();
include("../config.php");

// Allow Admin only
if (
    !isset($_SESSION['user_id']) ||
    $_SESSION['role'] != "admin"
) {
    header("Location: ../index.php");
    exit();
}

// Get grades with student and subject information
$sql = "SELECT
            grades.grade_id,
            students.fullname,
            subjects.subject_code,
            subjects.subject_name,
            grades.grade
        FROM grades
        INNER JOIN students
            ON grades.student_id = students.student_id
        INNER JOIN subjects
            ON grades.subject_id = subjects.subject_id
        ORDER BY grades.grade_id DESC";

$result = $conn->query($sql);

if (!$result) {
    die("Error loading grades: " . htmlspecialchars($conn->error));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Grades Management</title>

    <link rel="stylesheet" href="../css/dashboard.css">

    <style>
        .add-grade-btn {
            display: inline-block;
            padding: 10px 16px;
            margin-bottom: 20px;
            background: #0b5394;
            color: white;
            text-decoration: none;
            border-radius: 5px;
        }

        .add-grade-btn:hover {
            background: #073763;
        }

        .table-container {
            width: 100%;
            overflow-x: auto;
            background: white;
            border-radius: 8px;
        }

        .grade-table {
            width: 100%;
            border-collapse: collapse;
            background: white;
        }

        .grade-table th,
        .grade-table td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }

        .grade-table th {
            background: #0b5394;
            color: white;
            white-space: nowrap;
        }

        .grade-table tr:hover {
            background: #f2f6fa;
        }

        .grade-table a {
            color: #0b5394;
            text-decoration: none;
            font-weight: bold;
        }

        .grade-table a:hover {
            text-decoration: underline;
        }

        .passed {
            color: #198754;
            font-weight: bold;
        }

        .failed {
            color: #dc3545;
            font-weight: bold;
        }

        .empty-message {
            text-align: center;
            padding: 20px;
        }
    </style>
</head>

<body>

<div class="sidebar">
    <h2>School Portal</h2>
    <h3>Admin Panel</h3>
    
<a href="dashboard.php">Dashboard</a>
<a href="students.php">Students</a>
<a href="manage_student_subjects.php">Manage Student Subjects</a>
<a href="courses.php">Courses / Programs</a>
<a href="subjects.php">Subjects</a>
<a href="grades.php">Grades</a>
<a href="teachers.php">Teachers</a>
<a href="announcements.php">Announcements</a>
<a href="../logout.php">Logout</a>
</div>

<div class="main">

    <h1>Grades Management</h1>
    <p>View and manage student grades and remarks.</p>

    <a href="add_grade.php" class="add-grade-btn">
        + Add Grade
    </a>

    <div class="table-container">
        <table class="grade-table">
            <thead>
                <tr>
                    <th>Student</th>
                    <th>Subject</th>
                    <th>Grade</th>
                    <th>Remarks</th>
                    <th>Action</th>
                </tr>
            </thead>

            <tbody>
                <?php if ($result->num_rows > 0) { ?>

                    <?php while ($row = $result->fetch_assoc()) { ?>

                        <?php
                        $grade_value = (float) $row['grade'];
                        $remarks = ($grade_value >= 75) ? "Passed" : "Failed";
                        $remarks_class = ($grade_value >= 75) ? "passed" : "failed";
                        ?>

                        <tr>
                            <td>
                                <?php echo htmlspecialchars($row['fullname']); ?>
                            </td>

                            <td>
                                <?php
                                echo htmlspecialchars(
                                    $row['subject_code'] . " - " .
                                    $row['subject_name']
                                );
                                ?>
                            </td>

                            <td>
                                <?php echo number_format($grade_value, 2); ?>
                            </td>

                            <td>
                                <span class="<?php echo $remarks_class; ?>">
                                    <?php echo $remarks; ?>
                                </span>
                            </td>

                            <td>
                                <a href="edit_grade.php?id=<?php echo (int)$row['grade_id']; ?>">
                                    Edit
                                </a>
                                |
                                <a
                                    href="delete_grade.php?id=<?php echo (int)$row['grade_id']; ?>"
                                    onclick="return confirm('Are you sure you want to delete this grade?');"
                                >
                                    Delete
                                </a>
                            </td>
                        </tr>

                    <?php } ?>

                <?php } else { ?>

                    <tr>
                        <td colspan="5" class="empty-message">
                            No grades found. Click Add Grade to enter a grade.
                        </td>
                    </tr>

                <?php } ?>
            </tbody>
        </table>
    </div>

</div>

</body>
</html>
