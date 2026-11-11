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

$id = $_GET['id'];


/*
    Update grade
*/
if (isset($_POST['update'])) {

    $grade = $_POST['grade'];

    $stmt = $conn->prepare("
        UPDATE grades
        SET grade = ?
        WHERE grade_id = ?
    ");

    $stmt->bind_param("di", $grade, $id);

    if ($stmt->execute()) {

        echo "<script>
        alert('Grade updated successfully!');
        window.location='grades.php';
        </script>";

        exit();

    } else {

        echo "Error updating grade: " . $conn->error;
    }

    $stmt->close();
}


/*
    Get grade information
*/
$stmt = $conn->prepare("
    SELECT grades.grade_id,
           grades.grade,
           students.fullname,
           subjects.subject_code,
           subjects.subject_name
    FROM grades
    LEFT JOIN students
        ON grades.student_id = students.student_id
    LEFT JOIN subjects
        ON grades.subject_id = subjects.subject_id
    WHERE grades.grade_id = ?
");

$stmt->bind_param("i", $id);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows == 0) {

    echo "Grade not found.";
    exit();

}

$row = $result->fetch_assoc();

$stmt->close();

?>

<!DOCTYPE html>
<html>

<head>

    <title>Edit Grade</title>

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

    <h1>Edit Grade</h1>


    <p>
        <strong>Student:</strong>
        <?php echo htmlspecialchars($row['fullname']); ?>
    </p>


    <p>
        <strong>Subject:</strong>
        <?php
        echo htmlspecialchars(
            $row['subject_code'] . " - " . $row['subject_name']
        );
        ?>
    </p>


    <form method="POST">

        <label>
            <strong>Grade</strong>
        </label>

        <br><br>

        <input
            type="number"
            name="grade"
            min="0"
            max="100"
            step="0.01"
            value="<?php echo htmlspecialchars($row['grade']); ?>"
            required
        >

        <br><br>

        <button
            type="submit"
            name="update">
            Update Grade
        </button>

    </form>


</div>


</body>

</html>