
<?php

session_start();
include("../config.php");

// Admin access protection
if (
    !isset($_SESSION['user_id']) ||
    $_SESSION['role'] != "admin"
) {
    header("Location: ../index.php");
    exit();
}

$error = "";

// Load available courses for the dropdown
$course_options = $conn->query(
    "SELECT course_id, course_name
     FROM courses
     ORDER BY course_name ASC"
);

if (!$course_options) {
    die("Unable to load courses. Please make sure the courses table exists.");
}

// Save student
if (isset($_POST['save'])) {

    $fullname = trim($_POST['fullname']);
    $course_id = intval($_POST['course']);
    $year = trim($_POST['year_level']);
    $email = trim($_POST['email']);
    $gender = trim($_POST['gender']);
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    // Verify the selected course exists
    $course_stmt = $conn->prepare(
        "SELECT course_name FROM courses WHERE course_id = ?"
    );

    $course_stmt->bind_param("i", $course_id);
    $course_stmt->execute();
    $course_result = $course_stmt->get_result();

    if ($course_result->num_rows !== 1) {

        $error = "Please select a valid course or program.";

    } else {

        $selected_course = $course_result->fetch_assoc();
        $course_name = $selected_course['course_name'];

        $course_stmt->close();

        // Check for duplicate username
        $check = $conn->prepare(
            "SELECT id FROM users WHERE username = ?"
        );

        $check->bind_param("s", $username);
        $check->execute();
        $result = $check->get_result();

        if ($result->num_rows > 0) {

            $error = "Username already exists. Please choose another.";

        } else {

            $check->close();

            // Start transaction
            $conn->begin_transaction();

            try {

                // Create login account
                $stmt = $conn->prepare(
                    "INSERT INTO users (username, password, role)
                     VALUES (?, ?, 'student')"
                );

                $stmt->bind_param(
                    "ss",
                    $username,
                    $password
                );

                $stmt->execute();
                $user_id = $stmt->insert_id;
                $stmt->close();

                // Create student record without age
                $stmt = $conn->prepare(
                    "INSERT INTO students
                    (user_id, fullname, course, year_level, email,
                     gender, username, password)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
                );

                $stmt->bind_param(
                    "isssssss",
                    $user_id,
                    $fullname,
                    $course_name,
                    $year,
                    $email,
                    $gender,
                    $username,
                    $password
                );

                $stmt->execute();
                $stmt->close();

                // Save changes
                $conn->commit();

                echo "<script>
                    alert('Student account created successfully!');
                    window.location='students.php';
                </script>";

                exit();

            } catch (Throwable $e) {

                $conn->rollback();

                $error = "Error creating student: " . $e->getMessage();
            }
        }

        if (isset($check) && $check instanceof mysqli_stmt) {
            $check->close();
        }
    }

    if (isset($course_stmt) && $course_stmt instanceof mysqli_stmt) {
        $course_stmt->close();
    }

    // Reload courses after form submission
    $course_options = $conn->query(
        "SELECT course_id, course_name
         FROM courses
         ORDER BY course_name ASC"
    );
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Add Student</title>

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

    <h1>Add Student</h1>

    <?php if ($error !== ""): ?>
        <p style="color:red;">
            <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
        </p>
    <?php endif; ?>

    <form method="POST">

        <label>Full Name</label><br><br>

        <input
            type="text"
            name="fullname"
            placeholder="Enter full name"
            required
        >

        <br><br>

        <label>Course / Program</label><br><br>

        <select name="course" required>

            <option value="">Select Course / Program</option>

            <?php while ($course = $course_options->fetch_assoc()): ?>

                <option value="<?= (int)$course['course_id'] ?>"
                    <?= (isset($_POST['course']) &&
                        (int)$_POST['course'] === (int)$course['course_id'])
                        ? 'selected' : '' ?>>

                    <?= htmlspecialchars(
                        $course['course_name'],
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>

                </option>

            <?php endwhile; ?>

        </select>

        <br><br>

        <label>Year Level</label><br><br>

        <select name="year_level" required>

            <option value="">Select Year Level</option>
            <option value="1st Year">1st Year</option>
            <option value="2nd Year">2nd Year</option>
            <option value="3rd Year">3rd Year</option>
            <option value="4th Year">4th Year</option>

        </select>

        <br><br>

        <label>Email</label><br><br>

        <input
            type="email"
            name="email"
            placeholder="Enter email address"
            required
        >

        <br><br>

        <label>Gender</label><br><br>

        <select name="gender" required>

            <option value="">Select Gender</option>
            <option value="Male">Male</option>
            <option value="Female">Female</option>

        </select>

        <br><br>

        <label>Username</label><br><br>

        <input
            type="text"
            name="username"
            placeholder="Enter username"
            required
        >

        <br><br>

        <label>Password</label><br><br>

        <input
            type="password"
            name="password"
            placeholder="Enter password"
            required
        >

        <br><br>

        <button type="submit" name="save">
            Save Student
        </button>

    </form>

</div>

</body>
</html>
