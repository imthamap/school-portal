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

/* Get assignment ID */
if (!isset($_GET['assignment_id'])) {
    die("Assignment not selected.");
}

$assignment_id = intval($_GET['assignment_id']);

/*
   Get assignment and make sure
   it belongs to the teacher's subject.
*/
$stmt = $conn->prepare(
    "SELECT
        assignments.assignment_id,
        assignments.subject_id,
        assignments.title,
        assignments.description,
        assignments.due_date,
        subjects.subject_code,
        subjects.subject_name
     FROM assignments
     INNER JOIN subjects
        ON assignments.subject_id = subjects.subject_id
     INNER JOIN teacher_subjects
        ON assignments.subject_id = teacher_subjects.subject_id
     WHERE assignments.assignment_id = ?
       AND teacher_subjects.teacher_id = ?
     LIMIT 1"
);

$stmt->bind_param("ii", $assignment_id, $teacher_id);
$stmt->execute();

$assignment = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$assignment) {
    die("You are not allowed to view this assignment.");
}

$subject_id = $assignment['subject_id'];

/*
   Get all students enrolled in this subject.
*/
$stmt = $conn->prepare(
    "SELECT DISTINCT
        students.student_id,
        students.fullname,
        students.course,
        students.year_level,
        assignment_submissions.submission_id,
        assignment_submissions.file_name,
        assignment_submissions.file_path,
        assignment_submissions.date_submitted

     FROM students

     INNER JOIN grades
        ON students.student_id = grades.student_id

     LEFT JOIN assignment_submissions
        ON students.student_id = assignment_submissions.student_id
        AND assignment_submissions.assignment_id = ?

     WHERE grades.subject_id = ?

     ORDER BY students.fullname ASC"
);

$stmt->bind_param(
    "ii",
    $assignment_id,
    $subject_id
);

$stmt->execute();

$students = $stmt->get_result();

?>

<!DOCTYPE html>
<html>

<head>

<title>Assignment Submissions</title>

<link rel="stylesheet" href="../css/dashboard.css">

<style>

.assignment-info {
    background: white;
    padding: 20px;
    margin-bottom: 25px;
    border-radius: 10px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.08);
}

.assignment-info h1 {
    margin-top: 0;
}

.student-card {
    background: white;
    padding: 20px;
    margin-bottom: 15px;
    border-radius: 10px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.08);
}

.student-card h3 {
    margin-top: 0;
    color: #0b5394;
}

.info {
    margin: 7px 0;
}

.status {
    display: inline-block;
    padding: 7px 12px;
    border-radius: 6px;
    font-weight: bold;
    margin-top: 10px;
}

.submitted {
    background: #d1e7dd;
    color: #0f5132;
}

.late {
    background: #fff3cd;
    color: #664d03;
}

.not-submitted {
    background: #f8d7da;
    color: #842029;
}

.download-button {
    display: inline-block;
    margin-top: 12px;
    padding: 10px 15px;
    background: #0b5394;
    color: white;
    text-decoration: none;
    border-radius: 6px;
}

.download-button:hover {
    background: #073763;
}

.back-button {
    display: inline-block;
    margin-bottom: 20px;
    padding: 10px 15px;
    background: #0b5394;
    color: white;
    text-decoration: none;
    border-radius: 6px;
}

.back-button:hover {
    background: #073763;
}

.no-students {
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
<a href="students.php">Students</a>
<a href="grades.php">Grades</a>
<a href="assignments.php">Assignments</a>
<a href="announcements.php">Announcements</a>
<a href="../logout.php">Logout</a>

</div>

<div class="main">

<a href="assignments.php" class="back-button">
    ← Back to Assignments
</a>

<div class="assignment-info">

    <h1>
        <?php echo htmlspecialchars($assignment['title']); ?>
    </h1>

    <p>
        <strong>Subject:</strong>
        <?php echo htmlspecialchars($assignment['subject_code']); ?>
        -
        <?php echo htmlspecialchars($assignment['subject_name']); ?>
    </p>

    <p>
        <strong>Due Date:</strong>
        <?php echo htmlspecialchars($assignment['due_date']); ?>
    </p>

    <p>
        <?php echo nl2br(
            htmlspecialchars($assignment['description'])
        ); ?>
    </p>

</div>

<h2>Student Submissions</h2>

<?php if ($students->num_rows > 0) { ?>

    <?php while ($row = $students->fetch_assoc()) { ?>

        <div class="student-card">

            <h3>
                <?php echo htmlspecialchars($row['fullname']); ?>
            </h3>

            <div class="info">
                <strong>Course:</strong>
                <?php echo htmlspecialchars($row['course']); ?>
            </div>

            <div class="info">
                <strong>Year Level:</strong>
                <?php echo htmlspecialchars($row['year_level']); ?>
            </div>

            <?php if ($row['submission_id']) { ?>

                <?php
                /*
                   Compare the submission date with
                   the assignment due date.

                   The assignment due date is treated
                   as the end of that calendar day.
                */
                $due_timestamp = strtotime(
                    $assignment['due_date'] . ' 23:59:59'
                );

                $submitted_timestamp = strtotime(
                    $row['date_submitted']
                );

                if ($submitted_timestamp > $due_timestamp) {
                    $is_late = true;
                } else {
                    $is_late = false;
                }
                ?>

                <?php if ($is_late) { ?>

                    <div class="status late">
                        ⚠ Submitted Late
                    </div>

                <?php } else { ?>

                    <div class="status submitted">
                        ✓ Submitted
                    </div>

                <?php } ?>

                <div class="info">
                    <strong>File:</strong>
                    <?php echo htmlspecialchars($row['file_name']); ?>
                </div>

                <div class="info">
                    <strong>Date Submitted:</strong>
                    <?php echo htmlspecialchars($row['date_submitted']); ?>
                </div>

                <a
                    href="../<?php echo htmlspecialchars($row['file_path']); ?>"
                    target="_blank"
                    class="download-button"
                >
                    View / Download File
                </a>

            <?php } else { ?>

                <div class="status not-submitted">
                    ✗ Not Submitted
                </div>

            <?php } ?>

        </div>

    <?php } ?>

<?php } else { ?>

    <div class="no-students">

        <p>
            No students are currently enrolled in this subject.
        </p>

    </div>

<?php } ?>

</div>

</body>

</html>