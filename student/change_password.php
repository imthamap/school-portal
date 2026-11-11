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

$current_password = $_POST['current_password'];
$new_password = $_POST['new_password'];
$confirm_password = $_POST['confirm_password'];


/*
   Get current password from users table
*/

$stmt = $conn->prepare(
    "SELECT password
     FROM users
     WHERE id = ?"
);

$stmt->bind_param("i", $user_id);
$stmt->execute();

$result = $stmt->get_result();
$user = $result->fetch_assoc();

$stmt->close();


if (!$user) {
    die("User account not found.");
}


/*
   Check current password
*/

if ($user['password'] != $current_password) {

    header("Location: profile.php?error=current");
    exit();

}


/*
   Check new password confirmation
*/

if ($new_password != $confirm_password) {

    header("Location: profile.php?error=match");
    exit();

}


/*
   Update password in users table
*/

$stmt = $conn->prepare(
    "UPDATE users
     SET password = ?
     WHERE id = ?"
);

$stmt->bind_param(
    "si",
    $new_password,
    $user_id
);

$stmt->execute();

$stmt->close();


header("Location: profile.php?password=changed");
exit();

?>