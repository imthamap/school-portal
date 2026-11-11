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

$user_id = (int) $_SESSION['user_id'];

// Get subject ID from URL
$subject_id = isset($_GET['subject_id'])
    ? filter_var($_GET['subject_id'], FILTER_VALIDATE_INT)
    : 0;

if (!$subject_id || $subject_id < 1) {
    header("Location: assignments.php");
    exit();
}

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

/* Verify student is assigned to the selected subject */
$stmt = $conn->prepare(
    "SELECT
        subjects.subject_id,
        subjects.subject_code,
        subjects.subject_name
     FROM student_subjects
     INNER JOIN subjects
        ON student_subjects.subject_id = subjects.subject_id
     WHERE student_subjects.student_id = ?
       AND student_subjects.subject_id = ?
     LIMIT 1"
);

$stmt->bind_param("ii", $student_id, $subject_id);
$stmt->execute();

$subject = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Prevent access to subjects not assigned to this student
if (!$subject) {
    $conn->close();
    die("You are not assigned to this subject.");
}

/* Get modules belonging to the selected subject */
$stmt = $conn->prepare(
    "SELECT
        module_id,
        title,
        description,
        date_posted
     FROM modules
     WHERE subject_id = ?
     ORDER BY date_posted DESC"
);

$stmt->bind_param("i", $subject_id);
$stmt->execute();

$modules = $stmt->get_result();

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Modules</title>

    <link rel="stylesheet" href="../css/dashboard.css">

    <style>
        .main {
            margin-left: 240px;
            padding: 30px;
            width: calc(100% - 240px);
            min-height: 100vh;
            box-sizing: border-box;
        }

        .main h1 {
            margin-top: 0;
            color: #0b5394;
        }

        .back-button {
            display: inline-block;
            margin-bottom: 20px;
            padding: 10px 15px;
            background: #0b5394;
            color: #ffffff;
            text-decoration: none;
            border-radius: 6px;
        }

        .back-button:hover {
            background: #073763;
        }

        .subject-heading {
            margin-top: 0;
            margin-bottom: 25px;
            color: #333333;
        }

        .module-card {
            background: #ffffff;
            padding: 22px;
            margin-bottom: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
            overflow-wrap: anywhere;
        }

        .module-card h2 {
            margin-top: 0;
            margin-bottom: 12px;
            color: #0b5394;
        }

        .module-description {
            line-height: 1.7;
            margin-bottom: 15px;
            color: #333333;
        }

        .module-date {
            color: #777777;
            font-size: 13px;
        }

        .no-items {
            background: #ffffff;
            padding: 22px;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
            color: #555555;
        }

        @media (max-width: 768px) {
            .main {
                margin-left: 0;
                width: 100%;
                padding: 20px 15px;
            }

            .module-card {
                padding: 18px;
            }
        }
    </style>

</head>

<body>

    <!-- Student Sidebar -->
    <div class="sidebar">

        <h2>School Portal</h2>

        <a href="dashboard.php">Dashboard</a>
        <a href="grades.php">My Grades</a>
        <a href="subjects.php">My Subjects</a>
        <a href="assignments.php">Assignments</a>
        <a href="announcements.php">Announcements</a>
        <a href="attendance.php">Attendance</a>
        <a href="profile.php">My Profile</a>
        <a href="../logout.php">Logout</a>

    </div>

    <!-- Main Content -->
    <div class="main">

        <a href="assignments.php" class="back-button">
            &larr; Back to Subjects
        </a>

        <h1>
            <?php
            echo htmlspecialchars($subject['subject_code']);
            ?>
        </h1>

        <h2 class="subject-heading">
            <?php
            echo htmlspecialchars($subject['subject_name']);
            ?> - Modules
        </h2>

        <?php if ($modules->num_rows > 0) { ?>

            <?php while ($row = $modules->fetch_assoc()) { ?>

                <div class="module-card">

                    <h2>
                        <?php
                        echo htmlspecialchars($row['title'] ?? '');
                        ?>
                    </h2>

                    <div class="module-description">
                        <?php
                        echo nl2br(
                            htmlspecialchars($row['description'] ?? '')
                        );
                        ?>
                    </div>

                    <small class="module-date">
                        Posted:
                        <?php
                        echo htmlspecialchars($row['date_posted'] ?? '');
                        ?>
                    </small>

                </div>

            <?php } ?>

        <?php } else { ?>

            <div class="no-items">
                <p>No modules are available for this subject yet.</p>
            </div>

        <?php } ?>

    </div>

</body>

</html>

<?php
$stmt->close();
$conn->close();
?>
```