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


if (!isset($_GET['id'])) {
    header("Location: announcements.php");
    exit();
}

$id = $_GET['id'];


/*
    Update announcement
*/
if (isset($_POST['update'])) {

    $title = $_POST['title'];
    $message = $_POST['message'];

    $stmt = $conn->prepare("
        UPDATE announcements
        SET title = ?, message = ?
        WHERE announcement_id = ?
    ");

    $stmt->bind_param("ssi", $title, $message, $id);

    if ($stmt->execute()) {

        echo "<script>
        alert('Announcement updated successfully!');
        window.location='announcements.php';
        </script>";

        exit();

    } else {

        echo "Error: " . $conn->error;
    }

    $stmt->close();
}


/*
    Get announcement
*/
$stmt = $conn->prepare("
    SELECT announcement_id, title, message
    FROM announcements
    WHERE announcement_id = ?
");

$stmt->bind_param("i", $id);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows == 0) {

    echo "Announcement not found.";
    exit();

}

$row = $result->fetch_assoc();

$stmt->close();

?>

<!DOCTYPE html>
<html>

<head>

<title>Edit Announcement</title>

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

<h1>Edit Announcement</h1>


<form method="POST">


<p>
<strong>Title</strong>
</p>

<input
    type="text"
    name="title"
    value="<?php echo htmlspecialchars($row['title']); ?>"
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
><?php echo htmlspecialchars($row['message']); ?></textarea>


<br><br>


<button type="submit" name="update">
    Update Announcement
</button>


</form>


</div>

</body>

</html>