```php
<?php

session_start();

include("../config.php");


/*
    Check teacher login
*/

if (
    !isset($_SESSION['user_id']) ||
    $_SESSION['role'] != "teacher"
) {
    header("Location: ../index.php");
    exit();
}


$user_id = $_SESSION['user_id'];


/*
    Get teacher ID
*/

$stmt = $conn->prepare(
    "SELECT teacher_id
     FROM teachers
     WHERE user_id = ?"
);

$stmt->bind_param("i", $user_id);
$stmt->execute();

$teacher = $stmt->get_result()->fetch_assoc();

if (!$teacher) {
    die("Teacher account not found.");
}

$teacher_id = $teacher['teacher_id'];

$stmt->close();


/*
    Add Grade
*/

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $student_id = $_POST['student_id'];
    $subject_id = $_POST['subject_id'];
    $grade = $_POST['grade'];


    /*
        Check if the selected subject
        belongs to this teacher
    */

    $check = $conn->prepare(
        "SELECT subject_id
         FROM teacher_subjects
         WHERE teacher_id = ?
         AND subject_id = ?"
    );

    $check->bind_param(
        "ii",
        $teacher_id,
        $subject_id
    );

    $check->execute();

    $allowed = $check->get_result();


    if ($allowed->num_rows == 0) {

        die("You are not allowed to add a grade for this subject.");

    }


    $check->close();


    /*
        Insert grade
    */

    $stmt = $conn->prepare(
        "INSERT INTO grades(student_id, subject_id, grade)
         VALUES (?, ?, ?)"
    );

    $stmt->bind_param(
        "iid",
        $student_id,
        $subject_id,
        $grade
    );


    if ($stmt->execute()) {

        header("Location: grades.php");
        exit();

    } else {

        $error = "Unable to add grade.";

    }

    $stmt->close();
}


/*
    Get all students
*/

$students = $conn->query(
    "SELECT student_id, fullname
     FROM students
     ORDER BY fullname"
);


/*
    Get only subjects assigned
    to this teacher
*/

$stmt = $conn->prepare(
    "SELECT subjects.subject_id,
            subjects.subject_code,
            subjects.subject_name

     FROM subjects

     INNER JOIN teacher_subjects
     ON subjects.subject_id =
        teacher_subjects.subject_id

     WHERE teacher_subjects.teacher_id = ?

     ORDER BY subjects.subject_name"
);

$stmt->bind_param("i", $teacher_id);
$stmt->execute();

$subjects = $stmt->get_result();

?>

<!DOCTYPE html>
<html>

<head>

    <title>Add Grade</title>

    <link rel="stylesheet" href="../css/dashboard.css">

</head>


<body>


<div class="sidebar">

    <h2> School Portal</h2>
    <h3> Teacher Panel</h3>

    <a href="dashboard.php">Dashboard</a>
    <a href="subjects.php">My Subjects</a>
    <a href="assignments.php">Assignments</a>
    <a href="students.php">Students</a>
    <a href="attendance.php">Attendance</a>
    <a href="attendance_history.php">Attendance History</a>
    <a href="attendance_summary.php">Attendance Summary</a>
    <a href="grades.php">Grades</a>
    <a href="announcements.php">Announcements</a>
    <a href="../logout.php">Logout</a>
</div>


<div class="main">

    <h1>Add Grade</h1>


    <?php if(isset($error)){ ?>

        <p style="color:red;">
            <?php echo $error; ?>
        </p>

    <?php } ?>


    <form method="POST">


        <label>Student</label>

        <br>


        <select name="student_id" required>

            <option value="">
                Select Student
            </option>


            <?php while($student = $students->fetch_assoc()){ ?>

                <option value="<?php echo $student['student_id']; ?>">

                    <?php echo htmlspecialchars($student['fullname']); ?>

                </option>

            <?php } ?>


        </select>


        <br><br>


        <label>Subject</label>

        <br>


        <select name="subject_id" required>

            <option value="">
                Select Subject
            </option>


            <?php while($subject = $subjects->fetch_assoc()){ ?>

                <option value="<?php echo $subject['subject_id']; ?>">

                    <?php echo htmlspecialchars($subject['subject_code']); ?>
                    -
                    <?php echo htmlspecialchars($subject['subject_name']); ?>

                </option>

            <?php } ?>


        </select>


        <br><br>


        <label>Grade</label>

        <br>


        <input
            type="number"
            name="grade"
            min="0"
            max="100"
            step="0.01"
            required
        >


        <br><br>


        <button type="submit">
            Save Grade
        </button>


    </form>


</div>


</body>

</html>
```
