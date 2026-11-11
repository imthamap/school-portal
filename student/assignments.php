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

/* Get subjects assigned to the student */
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

$subjects = $stmt->get_result();

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Assignments & Modules</title>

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
            margin-bottom: 15px;
            color: #222222;
        }

        .page-description {
            color: #555555;
            margin-bottom: 25px;
        }

        .subject-card {
            background: #ffffff;
            padding: 25px;
            margin-bottom: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
            box-sizing: border-box;
        }

        .subject-card h2 {
            margin-top: 0;
            margin-bottom: 8px;
            color: #0b5394;
        }

        .subject-name {
            color: #555555;
            margin-bottom: 20px;
        }

        .button-group {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
        }

        .action-button {
            display: inline-block;
            padding: 10px 16px;
            background: #0b5394;
            color: #ffffff;
            text-decoration: none;
            border-radius: 6px;
            transition: background 0.2s ease;
        }

        .action-button:hover {
            background: #073763;
        }

        .module-button {
            background: #38761d;
        }

        .module-button:hover {
            background: #274e13;
        }

        .no-subjects {
            background: #ffffff;
            padding: 25px;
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

            .subject-card {
                padding: 20px;
            }

            .button-group {
                flex-direction: column;
            }

            .action-button {
                text-align: center;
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

        <h1>Assignments & Modules</h1>

        <p class="page-description">
            Select a subject to view its assignments and learning modules.
        </p>

        <?php if ($subjects->num_rows > 0) { ?>

            <?php while ($subject = $subjects->fetch_assoc()) { ?>

                <div class="subject-card">

                    <h2>
                        <?php
                        echo htmlspecialchars(
                            $subject['subject_code']
                        );
                        ?>
                    </h2>

                    <div class="subject-name">
                        <?php
                        echo htmlspecialchars(
                            $subject['subject_name']
                        );
                        ?>
                    </div>

                    <div class="button-group">

                        <a
                            href="assignment_list.php?subject_id=<?php echo (int) $subject['subject_id']; ?>"
                            class="action-button"
                        >
                            Assignments
                        </a>

                        <a
                            href="module_list.php?subject_id=<?php echo (int) $subject['subject_id']; ?>"
                            class="action-button module-button"
                        >
                            Modules
                        </a>

                    </div>

                </div>

            <?php } ?>

        <?php } else { ?>

            <div class="no-subjects">
                <p>
                    You have no assigned subjects yet. Please contact your school administrator.
                </p>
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