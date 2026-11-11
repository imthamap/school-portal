<?php

session_start();
include("../config.php");

if (
    !isset($_SESSION['user_id']) ||
    !isset($_SESSION['role']) ||
    $_SESSION['role'] != "admin"
) {
    header("Location: ../index.php");
    exit();
}


if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $fullname = trim($_POST['fullname']);
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);


    if (
        empty($fullname) ||
        empty($username) ||
        empty($password)
    ) {

        $error = "Please fill in all fields.";

    } else {

        /*
            Check if username already exists
        */

        $check = $conn->prepare("
            SELECT id
            FROM users
            WHERE username = ?
        ");

        $check->bind_param("s", $username);
        $check->execute();

        $check_result = $check->get_result();

        if ($check_result->num_rows > 0) {

            $error = "Username already exists.";

        } else {

            /*
                Start transaction
            */

            $conn->begin_transaction();

            try {

                /*
                    Create teacher user account
                */

                $role = "teacher";

                $stmt = $conn->prepare("
                    INSERT INTO users (
                        username,
                        password,
                        role
                    )
                    VALUES (?, ?, ?)
                ");

                $stmt->bind_param(
                    "sss",
                    $username,
                    $password,
                    $role
                );

                $stmt->execute();

                $user_id = $stmt->insert_id;


                /*
                    Create teacher record
                */

                $teacher_stmt = $conn->prepare("
                    INSERT INTO teachers (
                        user_id,
                        fullname
                    )
                    VALUES (?, ?)
                ");

                $teacher_stmt->bind_param(
                    "is",
                    $user_id,
                    $fullname
                );

                $teacher_stmt->execute();


                /*
                    Save both changes
                */

                $conn->commit();

                header("Location: teachers.php");
                exit();

            } catch (Exception $e) {

                /*
                    Undo changes if something fails
                */

                $conn->rollback();

                $error = "Unable to create teacher account.";
            }
        }

        $check->close();
    }
}

?>

<!DOCTYPE html>
<html>

<head>

    <title>Add Teacher</title>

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

    <h1>Add Teacher</h1>


    <?php if (isset($error)) { ?>

        <p style="color:red;">
            <?php echo htmlspecialchars($error); ?>
        </p>

    <?php } ?>


    <form method="POST">

        <label>
            <strong>Full Name</strong>
        </label>

        <br>

        <input
            type="text"
            name="fullname"
            placeholder="Enter teacher's full name"
            required
        >

        <br><br>


        <label>
            <strong>Username</strong>
        </label>

        <br>

        <input
            type="text"
            name="username"
            placeholder="Enter username"
            required
        >

        <br><br>


        <label>
            <strong>Password</strong>
        </label>

        <br>

        <input
            type="password"
            name="password"
            placeholder="Enter password"
            required
        >

        <br><br>


        <button type="submit">
            Create Teacher
        </button>

        <a href="teachers.php">
            Cancel
        </a>

    </form>

</div>

</body>

</html>