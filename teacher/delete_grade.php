<?php
session_start();
include("../config.php");

if (
    !isset($_SESSION['username']) ||
    !isset($_SESSION['role']) ||
    $_SESSION['role'] != "admin"
) {
    header("Location: ../index.php");
    exit();
}


if (isset($_GET['id'])) {

    $id = $_GET['id'];


    $stmt = $conn->prepare("
        DELETE FROM grades
        WHERE grade_id = ?
    ");

    $stmt->bind_param("i", $id);


    if ($stmt->execute()) {

        echo "<script>
        alert('Grade deleted successfully!');
        window.location='grades.php';
        </script>";

    } else {

        echo "Error deleting grade: " . $conn->error;

    }


    $stmt->close();

} else {

    header("Location: grades.php");
    exit();

}
?>