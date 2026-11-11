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


/*
    Save grade
*/
if (isset($_POST['save'])) {

    $student = $_POST['student'];
    $subject = $_POST['subject'];
    $grade = $_POST['grade'];


    /*
        Insert the grade
    */
    $insert_sql = "
    INSERT INTO grades(student_id, subject_id, grade)
    VALUES (?, ?, ?)
    ";

    $insert_stmt = $conn->prepare($insert_sql);
    $insert_stmt->bind_param("iid", $student, $subject, $grade);


    if ($insert_stmt->execute()) {

        echo "<script>
        alert('Grade added successfully!');
        window.location='grades.php';
        </script>";

        exit();

    } else {

        echo "Error: " . $conn->error;

    }

    $insert_stmt->close();
}


/*
    Get all students
*/
$students = $conn->query("
    SELECT student_id, fullname
    FROM students
    ORDER BY fullname
");


/*
    Get all subjects
*/
$subjects = $conn->query("
    SELECT subject_id, subject_code, subject_name
    FROM subjects
    ORDER BY subject_name
");

?>

<!DOCTYPE html>
<html>

<head>

    <title>Add Grade</title>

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

    <h1>Add Grade</h1>


    <form method="POST">


        <p>
            <strong>Student</strong>
        </p>


        <select name="student" required>

            <option value="">Select Student</option>

            <?php while ($row = $students->fetch_assoc()) { ?>

                <option value="<?php echo $row['student_id']; ?>">

                    <?php echo htmlspecialchars($row['fullname']); ?>

                </option>

            <?php } ?>

        </select>


        <br><br>


        <p>
            <strong>Subject</strong>
        </p>


        <select name="subject" required>

            <option value="">Select Subject</option>

            <?php while ($row = $subjects->fetch_assoc()) { ?>

                <option value="<?php echo $row['subject_id']; ?>">

                    <?php echo htmlspecialchars($row['subject_code']); ?>
                    -
                    <?php echo htmlspecialchars($row['subject_name']); ?>

                </option>

            <?php } ?>

        </select>


        <br><br>


        <p>
            <strong>Grade</strong>
        </p>


        <input
            type="number"
            name="grade"
            min="0"
            max="100"
            step="0.01"
            required
        >


        <br><br>


        <button type="submit" name="save">
            Save Grade
        </button>


    </form>

</div>


</body>

</html>