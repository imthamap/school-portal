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


if (!isset($_GET['id'])) {
    header("Location: teachers.php");
    exit();
}

$teacher_id = intval($_GET['id']);


/*
    Get teacher
*/

$stmt = $conn->prepare("
    SELECT
        teacher_id,
        fullname
    FROM teachers
    WHERE teacher_id = ?
");

$stmt->bind_param(
    "i",
    $teacher_id
);

$stmt->execute();

$teacher = $stmt->get_result()->fetch_assoc();

$stmt->close();


if (!$teacher) {
    die("Teacher not found.");
}


/*
    Add subject assignment
*/

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $subject_id = intval($_POST['subject_id']);


    /*
        Check if already assigned
    */

    $check = $conn->prepare("
        SELECT teacher_id, subject_id
        FROM teacher_subjects
        WHERE teacher_id = ?
        AND subject_id = ?
    ");

    $check->bind_param(
        "ii",
        $teacher_id,
        $subject_id
    );

    $check->execute();

    $existing = $check->get_result();


    if ($existing->num_rows > 0) {

        echo "<script>
        alert('This subject is already assigned to this teacher.');
        window.location='assign_subject.php?id=$teacher_id';
        </script>";

        exit();

    }


    /*
        Insert assignment
    */

    $stmt = $conn->prepare("
        INSERT INTO teacher_subjects (
            teacher_id,
            subject_id
        )
        VALUES (?, ?)
    ");

    $stmt->bind_param(
        "ii",
        $teacher_id,
        $subject_id
    );


    if ($stmt->execute()) {

        echo "<script>
        alert('Subject assigned successfully!');
        window.location='assign_subject.php?id=$teacher_id';
        </script>";

        exit();

    } else {

        echo "Error: " . $conn->error;

    }

    $stmt->close();
}


/*
    Remove assignment
*/

if (isset($_GET['remove_subject'])) {

    $subject_id = intval($_GET['remove_subject']);


    $stmt = $conn->prepare("
        DELETE FROM teacher_subjects
        WHERE teacher_id = ?
        AND subject_id = ?
    ");

    $stmt->bind_param(
        "ii",
        $teacher_id,
        $subject_id
    );


    if ($stmt->execute()) {

        echo "<script>
        alert('Subject removed successfully!');
        window.location='assign_subject.php?id=$teacher_id';
        </script>";

        exit();

    } else {

        echo "Error: " . $conn->error;

    }

    $stmt->close();
}


/*
    Get assigned subjects
*/

$stmt = $conn->prepare("
    SELECT
        teacher_subjects.subject_id,
        subjects.subject_code,
        subjects.subject_name
    FROM teacher_subjects

    INNER JOIN subjects
        ON teacher_subjects.subject_id =
           subjects.subject_id

    WHERE teacher_subjects.teacher_id = ?

    ORDER BY subjects.subject_code
");

$stmt->bind_param(
    "i",
    $teacher_id
);

$stmt->execute();

$assigned = $stmt->get_result();

$stmt->close();


/*
    Get all subjects
*/

$all_subjects = $conn->query("
    SELECT
        subject_id,
        subject_code,
        subject_name
    FROM subjects
    ORDER BY subject_code
");

?>

<!DOCTYPE html>

<html>

<head>

    <title>Assign Subjects</title>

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

    <h1>Assign Subjects</h1>


    <h2>
        Teacher:
        <?php echo htmlspecialchars($teacher['fullname']); ?>
    </h2>


    <hr>


    <h2>Assign New Subject</h2>


    <form method="POST">

        <select name="subject_id" required>

            <option value="">
                Select Subject
            </option>

            <?php while ($subject = $all_subjects->fetch_assoc()) { ?>

                <option value="<?php echo $subject['subject_id']; ?>">

                    <?php
                    echo htmlspecialchars(
                        $subject['subject_code']
                    );
                    ?>

                    -

                    <?php
                    echo htmlspecialchars(
                        $subject['subject_name']
                    );
                    ?>

                </option>

            <?php } ?>

        </select>


        <button type="submit">
            Assign Subject
        </button>

    </form>


    <br>


    <h2>Currently Assigned Subjects</h2>


    <table border="1" width="100%" cellpadding="10">

        <tr>

            <th>Subject Code</th>

            <th>Subject Name</th>

            <th>Action</th>

        </tr>


        <?php if ($assigned->num_rows > 0) { ?>

            <?php while ($row = $assigned->fetch_assoc()) { ?>

                <tr>

                    <td>

                        <?php
                        echo htmlspecialchars(
                            $row['subject_code']
                        );
                        ?>

                    </td>


                    <td>

                        <?php
                        echo htmlspecialchars(
                            $row['subject_name']
                        );
                        ?>

                    </td>


                    <td>

                        <a
                            href="assign_subject.php?id=<?php echo $teacher_id; ?>&remove_subject=<?php echo $row['subject_id']; ?>"
                            onclick="return confirm('Remove this subject from the teacher?');"
                        >
                            Remove
                        </a>

                    </td>

                </tr>

            <?php } ?>

        <?php } else { ?>

            <tr>

                <td colspan="3" align="center">

                    No subjects assigned.

                </td>

            </tr>

        <?php } ?>

    </table>


    <br>


    <a href="teachers.php">
        ← Back to Teachers
    </a>


</div>


</body>

</html>