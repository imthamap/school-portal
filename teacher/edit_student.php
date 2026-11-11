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
    header("Location: students.php");
    exit();
}

$id = intval($_GET['id']);

/*
 * Get student information
 */

$stmt = $conn->prepare("
    SELECT *
    FROM students
    WHERE student_id = ?
");

$stmt->bind_param("i", $id);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows == 0) {
    die("Student not found.");
}

$row = $result->fetch_assoc();
$stmt->close();

/*
 * Get all available courses.
 * Change the table or column names here
 * if your database uses different names.
 */

$courses = [];

$course_result = $conn->query("
    SELECT course_id, course_name
    FROM courses
    ORDER BY course_name ASC
");

if (!$course_result) {
    die("Unable to load courses. Please check your courses table and column names.");
}

while ($course = $course_result->fetch_assoc()) {
    $courses[] = $course;
}

/*
 * Update student
 */

$error_message = "";

if (isset($_POST['update'])) {

    $fullname = trim($_POST['fullname'] ?? '');
    $course = trim($_POST['course'] ?? '');
    $year = trim($_POST['year_level'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $gender = $_POST['gender'] ?? '';

    $valid_years = [
        "1st Year",
        "2nd Year",
        "3rd Year",
        "4th Year"
    ];

    $valid_genders = ["Male", "Female"];

    // Verify the selected course exists in the database.
    $valid_course = false;

    foreach ($courses as $available_course) {
        if ((string) $available_course['course_id'] === $course) {
            $valid_course = true;
            break;
        }
    }

    if (
        $fullname === '' ||
        !$valid_course ||
        !in_array($year, $valid_years, true) ||
        $email === '' ||
        !in_array($gender, $valid_genders, true)
    ) {
        $error_message = "Please complete all fields using valid options.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_message = "Please enter a valid email address.";
    } else {

        // Store the selected course name in students.course.
        $selected_course_name = '';

        foreach ($courses as $available_course) {
            if ((string) $available_course['course_id'] === $course) {
                $selected_course_name = $available_course['course_name'];
                break;
            }
        }

        $stmt = $conn->prepare("
            UPDATE students
            SET
                fullname = ?,
                course = ?,
                year_level = ?,
                email = ?,
                gender = ?
            WHERE student_id = ?
        ");

        $stmt->bind_param(
            "sssssi",
            $fullname,
            $selected_course_name,
            $year,
            $email,
            $gender,
            $id
        );

        if ($stmt->execute()) {
            $stmt->close();

            header("Location: students.php?updated=1");
            exit();
        } else {
            $error_message = "Unable to update student information.";
        }

        $stmt->close();
    }

    // Keep submitted values visible if validation fails.
    $row['fullname'] = $fullname;
    $row['course'] = $course;
    $row['year_level'] = $year;
    $row['email'] = $email;
    $row['gender'] = $gender;
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Edit Student</title>

    <link rel="stylesheet" href="../css/dashboard.css">

    <style>
        .edit-student-card {
            max-width: 650px;
            padding: 25px;
            background: #fff;
            border-radius: 10px;
            box-shadow: 0 3px 12px rgba(0, 0, 0, 0.08);
        }

        .edit-student-card label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
        }

        .edit-student-card input,
        .edit-student-card select {
            width: 100%;
            box-sizing: border-box;
            padding: 11px;
            margin-bottom: 18px;
            border: 1px solid #ccd6e0;
            border-radius: 5px;
            background: #fff;
        }

        .edit-student-card input:focus,
        .edit-student-card select:focus {
            outline: none;
            border-color: #0b5394;
        }

        .edit-student-card button {
            padding: 11px 20px;
            border: none;
            border-radius: 5px;
            background: #0b5394;
            color: white;
            cursor: pointer;
        }

        .edit-student-card button:hover {
            background: #073763;
        }

        .error-message {
            margin-bottom: 18px;
            padding: 12px;
            background: #fdeaea;
            color: #a61b1b;
            border-radius: 5px;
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

    <h1>Edit Student</h1>

    <div class="edit-student-card">

        <?php if ($error_message !== ''): ?>
            <div class="error-message">
                <?php echo htmlspecialchars($error_message); ?>
            </div>
        <?php endif; ?>

        <form method="POST">

            <label for="fullname">Full Name</label>
            <input
                type="text"
                id="fullname"
                name="fullname"
                value="<?php echo htmlspecialchars($row['fullname']); ?>"
                required
            >

            <label for="course">Course</label>
            <select id="course" name="course" required>

                <option value="">Select Course</option>

                <?php foreach ($courses as $available_course): ?>

                    <?php
                    $course_id = (string) $available_course['course_id'];
                    $course_name = $available_course['course_name'];

                    $selected = (
                        (string) $row['course'] === $course_id ||
                        $row['course'] === $course_name
                    ) ? 'selected' : '';
                    ?>

                    <option
                        value="<?php echo htmlspecialchars($course_id); ?>"
                        <?php echo $selected; ?>
                    >
                        <?php echo htmlspecialchars($course_name); ?>
                    </option>

                <?php endforeach; ?>

            </select>

            <label for="year_level">Year Level</label>
            <select id="year_level" name="year_level" required>

                <?php
                $year_levels = [
                    "1st Year",
                    "2nd Year",
                    "3rd Year",
                    "4th Year"
                ];
                ?>

                <?php foreach ($year_levels as $year_level): ?>

                    <option
                        value="<?php echo htmlspecialchars($year_level); ?>"
                        <?php
                        echo ($row['year_level'] === $year_level)
                            ? 'selected'
                            : '';
                        ?>
                    >
                        <?php echo htmlspecialchars($year_level); ?>
                    </option>

                <?php endforeach; ?>

            </select>

            <label for="email">Email</label>
            <input
                type="email"
                id="email"
                name="email"
                value="<?php echo htmlspecialchars($row['email'] ?? ''); ?>"
                required
            >

            <label for="gender">Gender</label>
            <select id="gender" name="gender" required>

                <option
                    value="Male"
                    <?php echo (($row['gender'] ?? '') === 'Male') ? 'selected' : ''; ?>
                >
                    Male
                </option>

                <option
                    value="Female"
                    <?php echo (($row['gender'] ?? '') === 'Female') ? 'selected' : ''; ?>
                >
                    Female
                </option>

            </select>

            <button type="submit" name="update">
                Update Student
            </button>

        </form>

    </div>

</div>

</body>
</html>