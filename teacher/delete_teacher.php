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
    header("Location: teachers.php");
    exit();
}

$teacher_id = intval($_GET['id']);

/*
 * Get the user connected to this teacher
 */

$stmt = $conn->prepare("
    SELECT user_id
    FROM teachers
    WHERE teacher_id = ?
");

$stmt->bind_param("i", $teacher_id);
$stmt->execute();

$result = $stmt->get_result();
$teacher = $result->fetch_assoc();

if (!$teacher) {
    header("Location: teachers.php");
    exit();
}

$user_id = $teacher['user_id'];

/*
 * Start transaction
 */

$conn->begin_transaction();

try {

    /*
     * Delete teacher-subject assignments first
     */

    $stmt = $conn->prepare("
        DELETE FROM teacher_subjects
        WHERE teacher_id = ?
    ");

    $stmt->bind_param("i", $teacher_id);
    $stmt->execute();


    /*
     * Delete teacher record
     */

    $stmt = $conn->prepare("
        DELETE FROM teachers
        WHERE teacher_id = ?
    ");

    $stmt->bind_param("i", $teacher_id);
    $stmt->execute();


    /*
     * Delete the teacher's login account
     */

    $stmt = $conn->prepare("
        DELETE FROM users
        WHERE id = ?
        AND role = 'teacher'
    ");

    $stmt->bind_param("i", $user_id);
    $stmt->execute();


    /*
     * Save all changes
     */

    $conn->commit();

    echo "<script>
        alert('Teacher deleted successfully!');
        window.location='teachers.php';
    </script>";

    exit();

} catch (Exception $e) {

    /*
     * Undo changes if something goes wrong
     */

    $conn->rollback();

    echo "Error deleting teacher: " . $e->getMessage();
}

?>