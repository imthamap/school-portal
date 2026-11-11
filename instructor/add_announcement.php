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


/* Create announcement */
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $title = trim($_POST['title']);
    $message = trim($_POST['message']);
    $subject_id = intval($_POST['subject_id']);

    /* Basic validation */
    if ($title == "" || $message == "" || $subject_id <= 0) {
        die("Please complete all fields.");
    }


    /*
       Security check:
       Make sure the selected subject
       is assigned to this teacher.
    */

    $check = $conn->prepare(
        "SELECT teacher_id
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
        die("You are not assigned to this subject.");
    }

    $check->close();


    /*
       Insert announcement.

       Notice:
       We only use the columns that actually
       exist in your announcements table.
    */

    $stmt = $conn->prepare(
        "INSERT INTO announcements (
            title,
            message,
            subject_id
        )
        VALUES (?, ?, ?)"
    );

    $stmt->bind_param(
        "ssi",
        $title,
        $message,
        $subject_id
    );

    if ($stmt->execute()) {

        header("Location: announcements.php");
        exit();

    } else {

        die("Unable to post announcement.");

    }
}


/* Get teacher's assigned subjects */

$stmt = $conn->prepare(
    "SELECT subjects.subject_id,
            subjects.subject_code,
            subjects.subject_name

     FROM subjects

     INNER JOIN teacher_subjects
     ON subjects.subject_id =
        teacher_subjects.subject_id

     WHERE teacher_subjects.teacher_id = ?

     ORDER BY subjects.subject_code"
);

$stmt->bind_param(
    "i",
    $teacher_id
);

$stmt->execute();

$subjects = $stmt->get_result();

?>

<!DOCTYPE html>
<html>

<head>

    <title>Add Announcement</title>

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

<h1>New Announcement</h1>

<form method="POST">

    <label>Subject</label>

    <br>

    <select name="subject_id" required>

        <option value="">
            Select Subject
        </option>

        <?php while ($subject = $subjects->fetch_assoc()) { ?>

            <option value="<?php echo $subject['subject_id']; ?>">

                <?php echo htmlspecialchars($subject['subject_code']); ?>
                -
                <?php echo htmlspecialchars($subject['subject_name']); ?>

            </option>

        <?php } ?>

    </select>

    <br><br>

    <label>Title</label>

    <br>

    <input
        type="text"
        name="title"
        required
    >

    <br><br>

    <label>Message</label>

    <br>

    <textarea
        name="message"
        rows="6"
        cols="50"
        required
    ></textarea>

    <br><br>

    <button type="submit">
        Post Announcement
    </button>

</form>

</div>

</body>

</html>
```
