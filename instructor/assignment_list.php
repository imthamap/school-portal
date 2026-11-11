<?php

session_start();
include("../config.php");

if (
    !isset($_SESSION['user_id']) ||
    $_SESSION['role'] != "teacher"
) {
    header("Location: ../index.php");
    exit();
}

$user_id = $_SESSION['user_id'];

$subject_id = isset($_GET['subject_id'])
    ? intval($_GET['subject_id'])
    : 0;

/* Get teacher ID */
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

$teacher_id = $teacher['teacher_id'];

/* Verify teacher is assigned to subject */
$stmt = $conn->prepare(
    "SELECT
        subjects.subject_code,
        subjects.subject_name
     FROM subjects
     INNER JOIN teacher_subjects
        ON subjects.subject_id = teacher_subjects.subject_id
     WHERE subjects.subject_id = ?
       AND teacher_subjects.teacher_id = ?
     LIMIT 1"
);

$stmt->bind_param("ii", $subject_id, $teacher_id);
$stmt->execute();

$subject = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$subject) {
    die("You are not assigned to this subject.");
}

/* Get assignments */
$stmt = $conn->prepare(
    "SELECT
        assignment_id,
        title,
        description,
        due_date,
        date_posted
     FROM assignments
     WHERE subject_id = ?
     ORDER BY due_date ASC"
);

$stmt->bind_param("i", $subject_id);
$stmt->execute();

$assignments = $stmt->get_result();

?>

<!DOCTYPE html>
<html>

<head>

<title>Subject Assignments</title>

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

.add-button {
    display: inline-block;
    margin-bottom: 20px;
    margin-left: 8px;
    padding: 10px 15px;
    background: #38761d;
    color: white;
    text-decoration: none;
    border-radius: 6px;
}

.assignment-card {
    background: white;
    padding: 20px;
    margin-bottom: 18px;
    border-radius: 10px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.08);
}

.assignment-card h2 {
    margin-top: 0;
}

.assignment-card p {
    line-height: 1.5;
}

.view-button {
    display: inline-block;
    margin-top: 12px;
    padding: 9px 14px;
    background: #0b5394;
    color: white;
    text-decoration: none;
    border-radius: 6px;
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
    <a href="subjects.php">My Subjects</a>
 <a href="assignments.php">Assignments</a>
    <a href="students.php">Students</a>
    <a href="grades.php">Grades</a>
    <a href="announcements.php">Announcements</a>
    <a href="../logout.php">Logout</a>

</div>

<div class="main">

    <a href="assignments.php" class="back-button">
        ← Back
    </a>

    <a
        href="add_assignment.php?subject_id=<?php echo $subject_id; ?>"
        class="add-button"
    >
        + Add Assignment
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
                        htmlspecialchars($row['description'])
                    );
                    ?>
                </p>

                <p>
                    <strong>Due Date:</strong>
                    <?php echo htmlspecialchars($row['due_date']); ?>
                </p>

                <small>
                    Posted:
                    <?php echo htmlspecialchars($row['date_posted']); ?>
                </small>

                <br>

                <a
                    href="assignment_submissions.php?assignment_id=<?php echo $row['assignment_id']; ?>"
                    class="view-button"
                >
                    View Submissions
                </a>

            </div>

        <?php } ?>

    <?php } else { ?>

        <div class="no-items">

            <p>
                No assignments have been added for this subject yet.
            </p>

        </div>

    <?php } ?>

</div>

</body>

</html>