```php
<?php

session_start();

include("../config.php");

// Validate student login
if (
    !isset($_SESSION['user_id']) ||
    !isset($_SESSION['role']) ||
    $_SESSION['role'] != "student"
) {
    header("Location: ../index.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Get student ID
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

// Get subjects assigned to this student by the admin
$stmt = $conn->prepare(
    "SELECT
        subjects.subject_id,
        subjects.subject_code,
        subjects.subject_name
     FROM student_subjects
     INNER JOIN subjects
        ON student_subjects.subject_id = subjects.subject_id
     WHERE student_subjects.student_id = ?
     ORDER BY subjects.subject_code ASC"
);

$stmt->bind_param("i", $student_id);
$stmt->execute();

$result = $stmt->get_result();

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Subjects</title>

    <link rel="stylesheet" href="../css/dashboard.css">

    <style>
        .main {
            box-sizing: border-box;
        }

        .subjects-card {
            width: 100%;
            box-sizing: border-box;
            padding: 25px;
            background: #ffffff;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
            overflow-x: auto;
        }

        .subjects-card h2 {
            margin-top: 0;
            margin-bottom: 20px;
            color: #0b5394;
        }

        .subjects-table {
            width: 100%;
            border-collapse: collapse;
            background: #ffffff;
        }

        .subjects-table th,
        .subjects-table td {
            padding: 14px 16px;
            text-align: left;
            border-bottom: 1px solid #e5e7eb;
        }

        .subjects-table th {
            background: #0b5394;
            color: #ffffff;
            font-weight: 600;
        }

        .subjects-table tbody tr:hover {
            background: #f3f7fc;
        }

        .subjects-table tbody tr:last-child td {
            border-bottom: none;
        }

        .empty-message {
            text-align: center !important;
            padding: 30px !important;
            color: #666666;
        }

        .subject-count {
            margin-bottom: 18px;
            color: #555555;
            font-size: 14px;
        }

        @media (max-width: 600px) {
            .subjects-card {
                padding: 15px;
            }

            .subjects-table {
                min-width: 400px;
            }
        }
    </style>

</head>

<body>

    <!-- Sidebar -->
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

    <!-- Main content -->
    <div class="main">

        <h1>My Subjects</h1>

        <div class="subjects-card">

            <h2>Enrolled Subjects</h2>

            <p class="subject-count">
                Subjects assigned to you:
                <strong><?php echo $result->num_rows; ?></strong>
            </p>

            <table class="subjects-table">

                <thead>
                    <tr>
                        <th>Subject Code</th>
                        <th>Subject Name</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if ($result->num_rows > 0) { ?>

                        <?php while ($row = $result->fetch_assoc()) { ?>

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

                        <?php } ?>

                    <?php } else { ?>

                        <tr>
                            <td colspan="2" class="empty-message">
                                No subjects have been assigned to you yet.
                                Please contact your school administrator.
                            </td>
                        </tr>

                    <?php } ?>

                </tbody>

            </table>

        </div>

    </div>

</body>

</html>

<?php

$stmt->close();
$conn->close();

?>
```