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


if ($_SERVER["REQUEST_METHOD"] != "POST") {
    header("Location: attendance.php");
    exit();
}


$user_id = $_SESSION['user_id'];

$subject_id = (int)$_POST['subject_id'];
$attendance_date = $_POST['attendance_date'];

$status_list = $_POST['status'] ?? [];


/*
   Get teacher ID
*/

$stmt = $conn->prepare(
    "SELECT teacher_id
     FROM teachers
     WHERE user_id = ?"
);

$stmt->bind_param("i", $user_id);
$stmt->execute();

$result = $stmt->get_result();
$teacher = $result->fetch_assoc();

$stmt->close();

if (!$teacher) {
    die("Teacher account not found.");
}

$teacher_id = $teacher['teacher_id'];


/*
   Check if teacher is assigned to subject
*/

$stmt = $conn->prepare(
    "SELECT subject_id
     FROM teacher_subjects
     WHERE teacher_id = ?
     AND subject_id = ?"
);

$stmt->bind_param(
    "ii",
    $teacher_id,
    $subject_id
);

$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows == 0) {
    die("You are not assigned to this subject.");
}

$stmt->close();


/*
   Save attendance
*/

foreach ($status_list as $student_id => $status) {

    $student_id = (int)$student_id;

    if (
        $status != "Present" &&
        $status != "Absent"
    ) {
        continue;
    }


    /*
       Make sure student is enrolled
       in this subject
    */

    $check = $conn->prepare(
        "SELECT student_id
         FROM grades
         WHERE student_id = ?
         AND subject_id = ?
         LIMIT 1"
    );

    $check->bind_param(
        "ii",
        $student_id,
        $subject_id
    );

    $check->execute();

    $check_result = $check->get_result();

    if ($check_result->num_rows == 0) {
        $check->close();
        continue;
    }

    $check->close();


    /*
       Insert or update attendance
    */

    $stmt = $conn->prepare(
        "INSERT INTO attendance
        (
            student_id,
            subject_id,
            attendance_date,
            status
        )
        VALUES (?, ?, ?, ?)

        ON DUPLICATE KEY UPDATE
            status = VALUES(status)"
    );

    $stmt->bind_param(
        "iiss",
        $student_id,
        $subject_id,
        $attendance_date,
        $status
    );

    $stmt->execute();

    $stmt->close();

}


echo "<script>

    alert('Attendance saved successfully!');

    window.location.href =
        'attendance.php?subject_id=" .
        $subject_id .
        "&date=" .
        urlencode($attendance_date) .
        "';

</script>";

?>