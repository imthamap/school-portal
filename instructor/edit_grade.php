```php
<?php

session_start();

include("../config.php");

if (
    !isset($_SESSION['user_id']) ||
    $_SESSION['role'] != "teacher"
) {
    header("Location: ../index.php");
    exit();
}

$user_id = $_SESSION['user_id'];

/* Get grade ID */
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die("Invalid grade.");
}

$grade_id = intval($_GET['id']);

/* Get teacher ID */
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
   Get the grade only if the subject
   is assigned to this teacher.
*/
$stmt = $conn->prepare(
    "SELECT grades.grade_id,
            grades.grade,
            students.fullname,
            subjects.subject_code,
            subjects.subject_name

     FROM grades

     INNER JOIN students
     ON grades.student_id = students.student_id

     INNER JOIN subjects
     ON grades.subject_id = subjects.subject_id

     INNER JOIN teacher_subjects
     ON grades.subject_id = teacher_subjects.subject_id

     WHERE grades.grade_id = ?
     AND teacher_subjects.teacher_id = ?"
);

$stmt->bind_param(
    "ii",
    $grade_id,
    $teacher_id
);

$stmt->execute();

$grade_data = $stmt->get_result()->fetch_assoc();

$stmt->close();

if (!$grade_data) {
    die("You are not allowed to edit this grade.");
}

/* Update grade */
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    if (!isset($_POST['grade']) || !is_numeric($_POST['grade'])) {
        die("Invalid grade.");
    }

    $new_grade = floatval($_POST['grade']);

    /* Make sure grade is between 0 and 100 */
    if ($new_grade < 0 || $new_grade > 100) {
        die("Grade must be between 0 and 100.");
    }

    $stmt = $conn->prepare(
        "UPDATE grades

         INNER JOIN teacher_subjects
         ON grades.subject_id = teacher_subjects.subject_id

         SET grades.grade = ?

         WHERE grades.grade_id = ?
         AND teacher_subjects.teacher_id = ?"
    );

    $stmt->bind_param(
        "dii",
        $new_grade,
        $grade_id,
        $teacher_id
    );

    if ($stmt->execute()) {
        header("Location: grades.php");
        exit();
    } else {
        die("Unable to update grade.");
    }
}

?>

<!DOCTYPE html>
<html>

<head>

    <title>Edit Grade</title>

    <link rel="stylesheet" href="../css/dashboard.css">

</head>

<body>

<div class="sidebar">

    <h2>🏫 School Portal</h2>

    <a href="dashboard.php">Dashboard</a>

    <a href="subjects.php">My Subjects</a>

    <a href="students.php">Students</a>

    <a href="grades.php">Grades</a>

    <a href="announcements.php">Announcements</a>

    <a href="../logout.php">Logout</a>

</div>

<div class="main">

<h1>Edit Grade</h1>

<p>
    <strong>Student:</strong>
    <?php echo htmlspecialchars($grade_data['fullname']); ?>
</p>

<p>
    <strong>Subject:</strong>
    <?php echo htmlspecialchars($grade_data['subject_code']); ?>
    -
    <?php echo htmlspecialchars($grade_data['subject_name']); ?>
</p>

<form method="POST">

    <label>Grade</label>

    <br>

    <input
        type="number"
        name="grade"
        value="<?php echo htmlspecialchars($grade_data['grade']); ?>"
        min="0"
        max="100"
        step="0.01"
        required
    >

    <br><br>

    <button type="submit">
        Update Grade
    </button>

</form>

<br>

<a href="grades.php">
    ← Back to Grades
</a>

</div>

</body>

</html>
```
