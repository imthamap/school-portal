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

if (!isset($_GET['id'])) {
    header("Location: subjects.php");
    exit();
}

$id = intval($_GET['id']);

if (isset($_POST['update'])) {

    $code = $_POST['subject_code'];
    $name = $_POST['subject_name'];

    $stmt = $conn->prepare(
        "UPDATE subjects
         SET subject_code = ?,
             subject_name = ?
         WHERE subject_id = ?"
    );

    $stmt->bind_param("ssi", $code, $name, $id);

    if ($stmt->execute()) {

        echo "<script>
        alert('Subject updated successfully!');
        window.location='subjects.php';
        </script>";

        exit();

    } else {

        echo "Error: " . $conn->error;

    }
}

$stmt = $conn->prepare(
    "SELECT * FROM subjects WHERE subject_id = ?"
);

$stmt->bind_param("i", $id);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows == 0) {
    echo "Subject not found.";
    exit();
}

$row = $result->fetch_assoc();

?>

<!DOCTYPE html>
<html>

<head>

<title>Edit Subject</title>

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

<h1>Edit Subject</h1>

<form method="POST">

<label>Subject Code</label>

<br><br>

<input
    type="text"
    name="subject_code"
    value="<?php echo htmlspecialchars($row['subject_code']); ?>"
    required
>

<br><br>

<label>Subject Name</label>

<br><br>

<input
    type="text"
    name="subject_name"
    value="<?php echo htmlspecialchars($row['subject_name']); ?>"
    required
>

<br><br>

<button
    type="submit"
    name="update"
>
    Update Subject
</button>

</form>

</div>

</body>

</html>