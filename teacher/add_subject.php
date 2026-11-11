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

    $code = trim($_POST['subject_code']);
    $name = trim($_POST['subject_name']);

    if (empty($code) || empty($name)) {

        $error = "Please fill in all fields.";

    } else {

        $stmt = $conn->prepare("
            INSERT INTO subjects(subject_code, subject_name)
            VALUES (?, ?)
        ");

        $stmt->bind_param("ss", $code, $name);

        if ($stmt->execute()) {

            echo "<script>
            alert('Subject added successfully!');
            window.location='subjects.php';
            </script>";

            exit();

        } else {

            $error = "Error adding subject: " . $conn->error;
        }

        $stmt->close();
    }
}
?>

<!DOCTYPE html>

<html>

<head>

<title>Add Subject</title>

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

<h1>Add Subject</h1>

<?php if (isset($error)) { ?>

<p style="color:red;">
    <?php echo htmlspecialchars($error); ?>
</p>

<?php } ?>

<form method="POST">

<label>
<strong>Subject Code</strong>
</label>

<br><br>

<input
    type="text"
    name="subject_code"
    required
>

<br><br>

<label>
<strong>Subject Name</strong>
</label>

<br><br>

<input
    type="text"
    name="subject_name"
    required
>

<br><br>

<button
    type="submit"
    name="save">
    Save Subject
</button>

</form>

</div>

</body>

</html>