<?php

session_start();
include("../config.php");

if (
    !isset($_SESSION['user_id']) ||
    $_SESSION['role'] != "admin"
) {
    header("Location: ../index.php");
    exit();
}

if (!isset($_GET['id'])) {
    header("Location: students.php");
    exit();
}

$student_id = intval($_GET['id']);


/*
 * Get the user connected to the student
 */

$stmt = $conn->prepare("
    SELECT user_id
    FROM students
    WHERE student_id = ?
");

$stmt->bind_param("i", $student_id);
$stmt->execute();

$result = $stmt->get_result();
$student = $result->fetch_assoc();

if (!$student) {
    header("Location: students.php");
    exit();
}

$user_id = $student['user_id'];


/*
 * Start transaction
 */

$conn->begin_transaction();

try {

    /*
     * Delete assignment submissions
     */

    $stmt = $conn->prepare("
        DELETE FROM assignment_submissions
        WHERE student_id = ?
    ");

    $stmt->bind_param("i", $student_id);
    $stmt->execute();


    /*
     * Delete grades
     */

    $stmt = $conn->prepare("
        DELETE FROM grades
        WHERE student_id = ?
    ");

    $stmt->bind_param("i", $student_id);
    $stmt->execute();


    /*
     * Delete attendance records
     */

    $stmt = $conn->prepare("
        DELETE FROM attendance
        WHERE student_id = ?
    ");

    $stmt->bind_param("i", $student_id);
    $stmt->execute();


    /*
     * Delete student record
     */

    $stmt = $conn->prepare("
        DELETE FROM students
        WHERE student_id = ?
    ");

    $stmt->bind_param("i", $student_id);
    $stmt->execute();


    /*
     * Delete student's login account
     */

    $stmt = $conn->prepare("
        DELETE FROM users
        WHERE id = ?
        AND role = 'student'
    ");

    $stmt->bind_param("i", $user_id);
    $stmt->execute();


    /*
     * Save all changes
     */

    $conn->commit();

    echo "<script>
        alert('Student deleted successfully!');
        window.location='students.php';
    </script>";

    exit();

} catch (Exception $e) {

    $conn->rollback();

    echo "Error deleting student: " . $e->getMessage();
}

?>