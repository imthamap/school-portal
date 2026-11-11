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
        DELETE FROM announcements
        WHERE announcement_id = ?
    ");

    $stmt->bind_param("i", $id);


    if ($stmt->execute()) {

        echo "<script>
        alert('Announcement deleted successfully!');
        window.location='announcements.php';
        </script>";

    } else {

        echo "Error deleting announcement: " . $conn->error;
    }


    $stmt->close();

} else {

    header("Location: announcements.php");
    exit();

}
?>