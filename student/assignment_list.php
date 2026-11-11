```php
<?php

session_start();
include("../config.php");

if (
    !isset($_SESSION['user_id']) ||
    !isset($_SESSION['role']) ||
    $_SESSION['role'] != "student"
) {
    header("Location: ../index.php");
    exit();
}

$user_id = $_SESSION['user_id'];

$subject_id = isset($_GET['subject_id'])
    ? intval($_GET['subject_id'])
    : 0;

if ($subject_id <= 0) {
    die("Invalid subject.");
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

/* Verify student is assigned to this subject */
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

if (!$subject) {
    die("You are not assigned to this subject.");
}

/* Get assignments and submission status */
$stmt = $conn->prepare(
    "SELECT
        assignments.assignment_id,
        assignments.title,
        assignments.description,
        assignments.due_date,
        assignments.date_posted,
        assignment_submissions.submission_id,
        assignment_submissions.file_name,
        assignment_submissions.date_submitted
     FROM assignments
     LEFT JOIN assignment_submissions
        ON assignments.assignment_id =
           assignment_submissions.assignment_id
        AND assignment_submissions.student_id = ?
     WHERE assignments.subject_id = ?
     ORDER BY assignments.due_date ASC"
);

$stmt->bind_param("ii", $student_id, $subject_id);
$stmt->execute();

$assignments = $stmt->get_result();

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Assignments</title>

    <link rel="stylesheet" href="../css/dashboard.css">

    <style>
        .back-button {
            display: inline-block;
            margin-bottom: 20px;
            padding: 10px 15px;
            background: #0b5394;
            color: white;
            text-decoration: none;
            border-radius: 6px;
        }

        .assignment-card {
            background: white;
            padding: 20px;
            margin-bottom: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
        }

        .assignment-card h2 {
            margin-top: 0;
        }

        .assignment-card p {
            line-height: 1.5;
        }

        .due-date {
            font-weight: bold;
        }

        .submit-button {
            display: inline-block;
            margin-top: 15px;
            padding: 10px 16px;
            background: #0b5394;
            color: white;
            text-decoration: none;
            border-radius: 6px;
        }

        .submit-button:hover {
            background: #073763;
        }

        .submitted {
            display: inline-block;
            margin-top: 15px;
            padding: 10px 16px;
            background: #d1e7dd;
            color: #0f5132;
            border-radius: 6px;
            font-weight: bold;
        }

        .submitted-file {
            margin-top: 8px;
            color: #555;
            font-size: 14px;
        }

        .no-items {
            background: white;
            padding: 20px;
            border-radius: 10px;
        }
    </style>
</head>

<body>

<div class="sidebar">

    <h2>School Portal</h2>

    <a href="dashboard.php">Dashboard</a>
    <a href="grades.php">My Grades</a>
    <a href="subjects.php">My Subjects</a>
    <a href="assignments.php">Assignments</a>
    <a href="announcements.php">Announcements</a>
    <a href="profile.php">My Profile</a>
    <a href="../logout.php">Logout</a>

</div>

<div class="main">

    <a href="assignments.php" class="back-button">
        ← Back to Subjects
    </a>

    <h1>
        <?php echo htmlspecialchars($subject['subject_code']); ?>
    </h1>

    <h2>
        <?php echo htmlspecialchars($subject['subject_name']); ?>
        - Assignments
    </h2>

    <br>

    <?php if ($assignments->num_rows > 0) { ?>

        <?php while ($row = $assignments->fetch_assoc()) { ?>

            <div class="assignment-card">

                <h2>
                    <?php echo htmlspecialchars($row['title']); ?>
                </h2>

                <p>
                    <?php
                    echo nl2br(
                        htmlspecialchars($row['description'] ?? '')
                    );
                    ?>
                </p>

                <p class="due-date">
                    Due Date:
                    <?php
                    echo htmlspecialchars($row['due_date'] ?? '');
                    ?>
                </p>

                <small>
                    Posted:
                    <?php
                    echo htmlspecialchars($row['date_posted'] ?? '');
                    ?>
                </small>

                <?php if (!empty($row['submission_id'])) { ?>

                    <div class="submitted">
                        ✓ Submitted
                    </div>

                    <div class="submitted-file">

                        File:
                        <?php
                        echo htmlspecialchars($row['file_name'] ?? '');
                        ?>

                        <br>

                        Submitted:
                        <?php
                        echo htmlspecialchars($row['date_submitted'] ?? '');
                        ?>

                    </div>

                <?php } else { ?>

                    <a
                        href="submit_assignment.php?assignment_id=<?php
                            echo (int) $row['assignment_id'];
                        ?>&subject_id=<?php echo $subject_id; ?>"
                        class="submit-button"
                    >
                        Submit Assignment
                    </a>

                <?php } ?>

            </div>

        <?php } ?>

    <?php } else { ?>

        <div class="no-items">
            <p>No assignments available for this subject.</p>
        </div>

    <?php } ?>

</div>

</body>
</html>

<?php
$stmt->close();
?>
```