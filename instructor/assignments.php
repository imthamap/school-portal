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

/* Get teacher's assigned subjects */
$stmt = $conn->prepare(
    "SELECT
        subjects.subject_id,
        subjects.subject_code,
        subjects.subject_name
     FROM subjects
     INNER JOIN teacher_subjects
        ON subjects.subject_id = teacher_subjects.subject_id
     WHERE teacher_subjects.teacher_id = ?
     ORDER BY subjects.subject_code ASC"
);

$stmt->bind_param("i", $teacher_id);
$stmt->execute();

$subjects = $stmt->get_result();

?>

<!DOCTYPE html>
<html>

<head>

<title>Assignments</title>

<link rel="stylesheet" href="../css/dashboard.css">

<style>

.subject-card {
    background: white;
    padding: 25px;
    margin-bottom: 20px;
    border-radius: 10px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.08);
}

.subject-card h2 {
    margin-top: 0;
    margin-bottom: 5px;
}

.subject-name {
    color: #555;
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
    color: white;
    text-decoration: none;
    border-radius: 6px;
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
    background: white;
    padding: 20px;
    border-radius: 10px;
}

</style>

</head>

<body>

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

<div class="main">

    <h1>Assignments & Modules</h1>

    <p>
        Select a subject to manage its assignments and modules.
    </p>

    <br>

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
                        href="assignment_list.php?subject_id=<?php echo $subject['subject_id']; ?>"
                        class="action-button"
                    >
                        Assignments
                    </a>

                    <a
                        href="module_list.php?subject_id=<?php echo $subject['subject_id']; ?>"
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
                You currently have no assigned subjects.
            </p>

        </div>

    <?php } ?>

</div>

</body>

</html>