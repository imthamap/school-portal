<?php

session_start();
include("../config.php");

if (
    !isset($_SESSION['user_id']) ||
    $_SESSION['role'] != "admin"
) {
    header("Location: ../index.php");
    exit();
}

if (!isset($_GET['id'])) {
    header("Location: teachers.php");
    exit();
}

$teacher_id = intval($_GET['id']);

/*
 * Get teacher information
 */

$stmt = $conn->prepare("
    SELECT
        teachers.teacher_id,
        teachers.fullname,
        teachers.user_id,
        users.username
    FROM teachers
    INNER JOIN users
        ON teachers.user_id = users.id
    WHERE teachers.teacher_id = ?
");

$stmt->bind_param("i", $teacher_id);
$stmt->execute();

$teacher = $stmt->get_result()->fetch_assoc();

if (!$teacher) {
    die("Teacher not found.");
}


/*
 * Update teacher
 */

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $fullname = trim($_POST['fullname']);
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);


    /*
     * Check if username already exists
     */

    $check = $conn->prepare("
        SELECT id
        FROM users
        WHERE username = ?
        AND id != ?
    ");

    $check->bind_param(
        "si",
        $username,
        $teacher['user_id']
    );

    $check->execute();

    $existing = $check->get_result();


    if ($existing->num_rows > 0) {

        $error = "Username already exists.";

    } else {

        /*
         * Update teacher name
         */

        $stmt = $conn->prepare("
            UPDATE teachers
            SET fullname = ?
            WHERE teacher_id = ?
        ");

        $stmt->bind_param(
            "si",
            $fullname,
            $teacher_id
        );

        $stmt->execute();


        /*
         * Update username
         */

        $stmt = $conn->prepare("
            UPDATE users
            SET username = ?
            WHERE id = ?
        ");

        $stmt->bind_param(
            "si",
            $username,
            $teacher['user_id']
        );

        $stmt->execute();


        /*
         * Update password only if a new password was entered
         */

        if (!empty($password)) {

            $stmt = $conn->prepare("
                UPDATE users
                SET password = ?
                WHERE id = ?
            ");

            $stmt->bind_param(
                "si",
                $password,
                $teacher['user_id']
            );

            $stmt->execute();
        }


        echo "<script>
            alert('Teacher updated successfully!');
            window.location='teachers.php';
        </script>";

        exit();
    }
}

?>

<!DOCTYPE html>
<html>

<head>

    <title>Edit Teacher</title>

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

    <h1>Edit Teacher</h1>

    <?php if (isset($error)) { ?>

        <p style="color:red;">
            <?php echo htmlspecialchars($error); ?>
        </p>

    <?php } ?>

    <form method="POST">

        <label>Full Name</label>

        <br><br>

        <input
            type="text"
            name="fullname"
            value="<?php echo htmlspecialchars($teacher['fullname']); ?>"
            required
        >

        <br><br>

        <label>Username</label>

        <br><br>

        <input
            type="text"
            name="username"
            value="<?php echo htmlspecialchars($teacher['username']); ?>"
            required
        >

        <br><br>

        <label>New Password</label>

        <br><br>

        <input
            type="password"
            name="password"
            placeholder="Leave blank to keep current password"
        >

        <br><br>

        <button type="submit">
            Save Changes
        </button>

        <a href="teachers.php">
            Cancel
        </a>

    </form>

</div>

</body>

</html>