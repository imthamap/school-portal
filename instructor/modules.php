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

/* Get modules for teacher's assigned subjects */
$stmt = $conn->prepare(
    "SELECT
        modules.module_id,
        modules.title,
        modules.description,
        modules.date_posted,
        subjects.subject_code,
        subjects.subject_name

     FROM modules

     INNER JOIN subjects
        ON modules.subject_id = subjects.subject_id

     INNER JOIN teacher_subjects
        ON modules.subject_id = teacher_subjects.subject_id

     WHERE teacher_subjects.teacher_id = ?

     ORDER BY modules.date_posted DESC"
);

$stmt->bind_param("i", $teacher_id);
$stmt->execute();

$result = $stmt->get_result();

?>

<!DOCTYPE html>
<html>

<head>

<title>Modules</title>

<link rel="stylesheet" href="../css/dashboard.css">

<style>

.module-card {
    background: white;
    padding: 20px;
    margin-bottom: 20px;
    border-radius: 10px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.08);
}

.module-card h2 {
    margin-top: 0;
    margin-bottom: 10px;
}

.module-subject {
    font-weight: bold;
    color: #0b5394;
    margin-bottom: 12px;
}

.module-description {
    margin: 10px 0;
    line-height: 1.6;
}

.add-button {
    display: inline-block;
    background: #0b5394;
    color: white;
    padding: 10px 15px;
    text-decoration: none;
    border-radius: 6px;
    margin-bottom: 20px;
}

.add-button:hover {
    background: #073763;
}

.no-modules {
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
    <a href="modules.php">Modules</a>
    <a href="announcements.php">Announcements</a>
    <a href="../logout.php">Logout</a>

</div>

<div class="main">

    <h1>Modules</h1>

    <a href="add_module.php" class="add-button">
        + Add Module
    </a>

    <?php if ($result->num_rows > 0) { ?>

        <?php while ($row = $result->fetch_assoc()) { ?>

            <div class="module-card">

                <h2>
                    <?php
                    echo htmlspecialchars($row['title']);
                    ?>
                </h2>

                <div class="module-subject">

                    <?php
                    echo htmlspecialchars(
                        $row['subject_code']
                        . " - "
                        . $row['subject_name']
                    );
                    ?>

                </div>

                <div class="module-description">

                    <?php
                    echo nl2br(
                        htmlspecialchars($row['description'])
                    );
                    ?>

                </div>

                <small>

                    Posted:
                    <?php
                    echo htmlspecialchars(
                        $row['date_posted']
                    );
                    ?>

                </small>

            </div>

        <?php } ?>

    <?php } else { ?>

        <div class="no-modules">

            <p>No modules available yet.</p>

        </div>

    <?php } ?>

</div>

</body>

</html>