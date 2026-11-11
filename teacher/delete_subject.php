<?php

session_start();

include("../config.php");

if (
    !isset($_SESSION['username']) ||
    $_SESSION['role'] != "admin"
) {
    header("Location: ../index.php");
    exit();
}

if (isset($_GET['id'])) {

    $id = intval($_GET['id']);

    $stmt = $conn->prepare(
        "DELETE FROM subjects WHERE subject_id = ?"
    );

    $stmt->bind_param("i", $id);

    if ($stmt->execute()) {

        echo "<script>
        alert('Subject deleted successfully!');
        window.location='subjects.php';
        </script>";

    } else {

        echo "Error: " . $conn->error;

    }

} else {

    header("Location: subjects.php");
    exit();

}

?>