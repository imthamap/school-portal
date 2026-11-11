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

$result = $conn->query("
    SELECT *
    FROM announcements
    ORDER BY date_posted DESC
");
?>

<!DOCTYPE html>
<html>

<head>

<title>Announcements</title>

<link rel="stylesheet" href="../css/dashboard.css">

<style>

.card {
    background: white;
    padding: 20px;
    margin-bottom: 20px;
    border-radius: 10px;
    box-shadow: 0 0 10px rgba(0,0,0,.1);
}

.card h2 {
    margin: 0;
}

.card p {
    margin-top: 10px;
}

</style>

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

<h1>School Announcements</h1>


<a href="add_announcement.php">

<button>Add Announcement</button>

</a>


<br><br>


<?php

if ($result && $result->num_rows > 0) {

    while ($row = $result->fetch_assoc()) {

?>

<div class="card">

<h2>
<?php echo htmlspecialchars($row['title']); ?>
</h2>


<small>

Posted:

<?php echo htmlspecialchars($row['date_posted']); ?>

</small>


<p>

<?php
echo nl2br(htmlspecialchars($row['message']));
?>

</p>


<a href="edit_announcement.php?id=<?php echo $row['announcement_id']; ?>">

Edit

</a>

|

<a
href="delete_announcement.php?id=<?php echo $row['announcement_id']; ?>"
onclick="return confirm('Delete announcement?');">

Delete

</a>

</div>

<?php

    }

} else {

    echo "<h3>No announcements yet.</h3>";

}

?>

</div>

</body>

</html>