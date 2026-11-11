```php
<?php
session_start();
include("../config.php");

// Allow teachers only
if (
    !isset($_SESSION['user_id']) ||
    $_SESSION['role'] != "teacher"
) {
    header("Location: ../index.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Get the instructor's teacher ID
$stmt = $conn->prepare(
    "SELECT teacher_id FROM teachers WHERE user_id = ?"
);

$stmt->bind_param("i", $user_id);
$stmt->execute();

$result = $stmt->get_result();
$teacher = $result->fetch_assoc();

$stmt->close();

if (!$teacher) {
    die("Teacher account not found.");
}

$teacher_id = (int) $teacher['teacher_id'];

// Get subjects assigned to this instructor
$stmt = $conn->prepare(
    "SELECT s.subject_id, s.subject_code, s.subject_name
     FROM subjects s
     INNER JOIN teacher_subjects ts
         ON s.subject_id = ts.subject_id
     WHERE ts.teacher_id = ?
     ORDER BY s.subject_code ASC"
);

$stmt->bind_param("i", $teacher_id);
$stmt->execute();

$subjects = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Subjects</title>

    <link rel="stylesheet" href="../css/dashboard.css">

    <style>
        /* Main page layout */
        .main-content {
            margin-left: 240px;
            padding: 30px;
            width: calc(100% - 240px);
            min-height: 100vh;
            box-sizing: border-box;
        }

        /* Page heading */
        .main-content h1 {
            margin-top: 0;
            margin-bottom: 25px;
            font-size: 30px;
        }

        /* White content card */
        .content-card {
            background: #ffffff;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
            width: 100%;
            box-sizing: border-box;
        }

        .content-card h2 {
            margin-top: 0;
            margin-bottom: 20px;
            font-size: 22px;
        }

        /* Full-width table */
        .table-container {
            width: 100%;
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            table-layout: auto;
        }

        th,
        td {
            padding: 18px 20px;
            text-align: left;
            border-bottom: 1px solid #dddddd;
            font-size: 16px;
        }

        th {
            background: #0b5394;
            color: #ffffff;
            font-size: 17px;
            font-weight: bold;
        }

        tbody tr:hover {
            background: #f2f6fb;
        }

        tbody tr:last-child td {
            border-bottom: none;
        }

        .empty-message {
            text-align: center;
            padding: 25px;
            color: #666666;
        }

        /* Responsive layout */
        @media (max-width: 768px) {
            .main-content {
                margin-left: 0;
                width: 100%;
                padding: 20px 15px;
            }

            .main-content h1 {
                font-size: 25px;
            }

            .content-card {
                padding: 15px;
            }

            th,
            td {
                padding: 12px;
                font-size: 14px;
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

    <!-- Main Content -->
    <div class="main-content">

        <h1>My Subjects</h1>

        <div class="content-card">

            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Subject Code</th>
                            <th>Subject Name</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php if ($subjects->num_rows > 0): ?>

                            <?php while ($row = $subjects->fetch_assoc()): ?>
                                <tr>
                                    <td>
                                        <?php
                                        echo htmlspecialchars(
                                            $row['subject_code']
                                        );
                                        ?>
                                    </td>

                                    <td>
                                        <?php
                                        echo htmlspecialchars(
                                            $row['subject_name']
                                        );
                                        ?>
                                    </td>
                                </tr>
                            <?php endwhile; ?>

                        <?php else: ?>

                            <tr>
                                <td colspan="2" class="empty-message">
                                    You don't have any assigned subjects yet.
                                </td>
                            </tr>

                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

        </div>

    </div>

</body>
</html>

<?php
$stmt->close();
$conn->close();
?>
```