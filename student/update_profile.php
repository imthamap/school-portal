<?php

session_start();

include("../config.php");

if (
    !isset($_SESSION['user_id']) ||
    $_SESSION['role'] != "student"
) {
    header("Location: ../index.php");
    exit();
}

$user_id = $_SESSION['user_id'];

$email = $_POST['email'];
$course = $_POST['course'];
$year_level = $_POST['year_level'];

/*
   Only allow valid courses
*/

$allowed_courses = [
    "BSIT",
    "Bachelor of Science in Computer Science"
];

if (!in_array($course, $allowed_courses)) {
    die("Invalid course selected.");
}

/*
   Only allow valid year levels
*/

$allowed_year_levels = [
    "1st Year",
    "2nd Year",
    "3rd Year",
    "4th Year"
];

if (!in_array($year_level, $allowed_year_levels)) {
    die("Invalid year level selected.");
}

/*
   Update only:
   - Email
   - Course
   - Year Level

   Full name, gender, and age are NOT updated.
*/

$stmt = $conn->prepare(
    "UPDATE students
     SET email = ?,
         course = ?,
         year_level = ?
     WHERE user_id = ?"
);

$stmt->bind_param(
    "sssi",
    $email,
    $course,
    $year_level,
    $user_id
);

$stmt->execute();

$stmt->close();

header("Location: profile.php?updated=1");
exit();

?>