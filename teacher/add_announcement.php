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


if (isset($_POST['save'])) {

    $title = $_POST['title'];
    $message = $_POST['message'];

    $stmt = $conn->prepare("
        INSERT INTO announcements (title, message, date_posted)
        VALUES (?, ?, NOW())
    ");

    $stmt->bind_param("ss", $title, $message);

    if ($stmt->execute()) {

        echo "<script>
        alert('Announcement added successfully!');
        window.location='announcements.php';
        </script>";

        exit();

    } else {

        echo "Error: " . $conn->error;

    }

    $stmt->close();
}

?>

<!DOCTYPE html>
<html>

<head>

<title>Add Announcement</title>

<link rel="stylesheet" href="../css/dashboard.css">

</head>

<body>


<div class="sidebar">

<h2>School Portal</h2>

<h3>Admin Panel</h3>

<a href="dashboard.php">Dashboard</a>
<a href="students.php">Students</a>
<a href="manage_student_subjects.php">Manage Student Subjects</a>
<a href="courses.php">Courses / Programs</a>
<a href="subjects.php">Subjects</a>
<a href="grades.php">Grades</a>
<a href="teachers.php">Teachers</a>
<a href="announcements.php">Announcements</a>
<a href="../logout.php">Logout</a>

</div>


<div class="main">

<h1>Add Announcement</h1>


<form method="POST">


<p>
<strong>Title</strong>
</p>

<input
    type="text"
    name="title"
    required
    style="width:100%; padding:10px;"
>


<br><br>


<p>
<strong>Message</strong>
</p>

<textarea
    name="message"
    rows="8"
    required
    style="width:100%; padding:10px;"
></textarea>


<br><br>


<button type="submit" name="save">
    Post Announcement
</button>


</form>


</div>


</body>

</html>