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

/* Get general announcements and announcements for assigned subjects */
$stmt = $conn->prepare(
    "SELECT DISTINCT
        announcements.announcement_id,
        announcements.title,
        announcements.message,
        announcements.subject_id,
        announcements.date_posted,
        subjects.subject_code,
        subjects.subject_name
     FROM announcements
     LEFT JOIN subjects
        ON announcements.subject_id = subjects.subject_id
     WHERE announcements.subject_id IS NULL
        OR announcements.subject_id IN (
            SELECT student_subjects.subject_id
            FROM student_subjects
            WHERE student_subjects.student_id = ?
        )
     ORDER BY announcements.date_posted DESC"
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

    <title>Announcements</title>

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
            margin-bottom: 25px;
            color: #222222;
        }

        .announcement-card {
            background: #ffffff;
            border: 1px solid #e0e0e0;
            border-radius: 10px;
            padding: 22px;
            margin-bottom: 20px;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.08);
            overflow-wrap: anywhere;
        }

        .announcement-card h2 {
            margin-top: 0;
            margin-bottom: 12px;
            color: #0b5394;
        }

        .announcement-subject {
            display: inline-block;
            margin-bottom: 12px;
            color: #0b5394;
            font-weight: 600;
        }

        .general-label {
            display: inline-block;
            margin-bottom: 12px;
            color: #38761d;
            font-weight: 600;
        }

        .announcement-message {
            color: #333333;
            line-height: 1.6;
            margin: 10px 0 18px;
        }

        .announcement-date {
            color: #777777;
            font-size: 13px;
        }

        .empty-message {
            background: #ffffff;
            padding: 22px;
            border-radius: 10px;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.08);
            color: #555555;
        }

        @media (max-width: 768px) {
            .main {
                margin-left: 0;
                width: 100%;
                padding: 20px 15px;
            }

            .announcement-card {
                padding: 18px;
            }
        }
    </style>

</head>

<body>

    <!-- Student Sidebar -->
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

    <!-- Main Content -->
    <div class="main">

        <h1>Announcements</h1>

        <?php if ($result->num_rows > 0) { ?>

            <?php while ($row = $result->fetch_assoc()) { ?>

                <div class="announcement-card">

                    <h2>
                        <?php
                        echo htmlspecialchars($row['title'] ?? '');
                        ?>
                    </h2>

                    <?php if ($row['subject_id'] !== null) { ?>

                        <div class="announcement-subject">

                            <?php
                            echo htmlspecialchars(
                                ($row['subject_code'] ?? '') . ' - ' .
                                ($row['subject_name'] ?? '')
                            );
                            ?>

                        </div>

                    <?php } else { ?>

                        <div class="general-label">
                            GENERAL ANNOUNCEMENT
                        </div>

                    <?php } ?>

                    <p class="announcement-message">
                        <?php
                        echo nl2br(
                            htmlspecialchars($row['message'] ?? '')
                        );
                        ?>
                    </p>

                    <small class="announcement-date">
                        Posted:
                        <?php
                        echo htmlspecialchars(
                            $row['date_posted'] ?? ''
                        );
                        ?>
                    </small>

                </div>

            <?php } ?>

        <?php } else { ?>

            <div class="empty-message">
                No announcements are available for your assigned subjects yet.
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