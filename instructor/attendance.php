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

/*
   Get teacher information
*/

$stmt = $conn->prepare(
    "SELECT teacher_id, fullname
     FROM teachers
     WHERE user_id = ?"
);

$stmt->bind_param("i", $user_id);
$stmt->execute();

$result = $stmt->get_result();
$teacher = $result->fetch_assoc();

$stmt->close();

if (!$teacher) {
    die("Teacher account not found.");
}

$teacher_id = $teacher['teacher_id'];


/*
   Get teacher's assigned subjects
*/

$stmt = $conn->prepare(
    "SELECT
        subjects.subject_id,
        subjects.subject_code,
        subjects.subject_name
     FROM teacher_subjects
     INNER JOIN subjects
        ON teacher_subjects.subject_id = subjects.subject_id
     WHERE teacher_subjects.teacher_id = ?
     ORDER BY subjects.subject_code ASC"
);

$stmt->bind_param("i", $teacher_id);
$stmt->execute();

$subjects = $stmt->get_result();

$stmt->close();


/*
   Selected subject and date
*/

$selected_subject = isset($_GET['subject_id'])
    ? (int)$_GET['subject_id']
    : 0;

$selected_date = isset($_GET['date'])
    ? $_GET['date']
    : date('Y-m-d');


/*
   Verify selected subject belongs to teacher
*/

if ($selected_subject > 0) {

    $check = $conn->prepare(
        "SELECT subject_id
         FROM teacher_subjects
         WHERE teacher_id = ?
         AND subject_id = ?"
    );

    $check->bind_param(
        "ii",
        $teacher_id,
        $selected_subject
    );

    $check->execute();

    $check_result = $check->get_result();

    if ($check_result->num_rows == 0) {
        $selected_subject = 0;
    }

    $check->close();
}


/*
   Get students and existing attendance
*/

$students = null;

if ($selected_subject > 0) {

    $stmt = $conn->prepare(
        "SELECT DISTINCT
            students.student_id,
            students.fullname,
            attendance.status
         FROM students

         INNER JOIN grades
            ON students.student_id = grades.student_id

         LEFT JOIN attendance
            ON attendance.student_id = students.student_id
            AND attendance.subject_id = grades.subject_id
            AND attendance.attendance_date = ?

         WHERE grades.subject_id = ?

         ORDER BY students.fullname ASC"
    );

    $stmt->bind_param(
        "si",
        $selected_date,
        $selected_subject
    );

    $stmt->execute();

    $students = $stmt->get_result();

    $stmt->close();
}

?>

<!DOCTYPE html>
<html>

<head>

    <title>Attendance</title>

    <link rel="stylesheet" href="../css/dashboard.css">

    <style>

        .attendance-container {
            background: white;
            padding: 25px;
            margin-top: 25px;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
        }

        .filter-form {
            display: flex;
            gap: 15px;
            align-items: end;
            flex-wrap: wrap;
            margin-bottom: 25px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
        }

        .form-group label {
            margin-bottom: 6px;
            font-weight: bold;
        }

        .form-group select,
        .form-group input {
            padding: 9px;
            border: 1px solid #ccc;
            border-radius: 5px;
            min-width: 220px;
        }

        .view-button {
            background: #0b5394;
            color: white;
            border: none;
            padding: 10px 18px;
            border-radius: 5px;
            cursor: pointer;
        }

        .view-button:hover {
            background: #073763;
        }

        .attendance-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }

        .attendance-table th {
            background: #0b5394;
            color: white;
            padding: 12px;
            text-align: left;
        }

        .attendance-table td {
            padding: 12px;
            border-bottom: 1px solid #ddd;
        }

        .attendance-table tr:hover {
            background: #f5f8fc;
        }

        .status-select {
            padding: 8px;
            border: 1px solid #ccc;
            border-radius: 5px;
        }

        .save-button {
            margin-top: 20px;
            background: #38761d;
            color: white;
            border: none;
            padding: 11px 20px;
            border-radius: 5px;
            cursor: pointer;
        }

        .save-button:hover {
            background: #274e13;
        }

        .no-students {
            padding: 15px;
            background: #f8f8f8;
            border-radius: 5px;
            color: #666;
        }

    </style>

</head>

<body>

<div class="sidebar">

    <h2>School Portal</h2>
    <h3>Teacher Panel</h3>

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

    <h1>Attendance</h1>

    <p>
        Select a subject and date to manage attendance.
    </p>


    <div class="attendance-container">

        <form
            method="GET"
            action="attendance.php"
            class="filter-form"
        >

            <div class="form-group">

                <label>Subject</label>

                <select name="subject_id" required>

                    <option value="">
                        Select Subject
                    </option>

                    <?php while ($subject = $subjects->fetch_assoc()) { ?>

                        <option
                            value="<?php echo $subject['subject_id']; ?>"
                            <?php
                            if (
                                $selected_subject ==
                                $subject['subject_id']
                            ) {
                                echo "selected";
                            }
                            ?>
                        >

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

            </div>


            <div class="form-group">

                <label>Date</label>

                <input
                    type="date"
                    name="date"
                    value="<?php echo htmlspecialchars($selected_date); ?>"
                    required
                >

            </div>


            <button
                type="submit"
                class="view-button"
            >
                View Students
            </button>

        </form>


        <?php if ($selected_subject > 0) { ?>

            <h2>
                Attendance for
                <?php
                echo htmlspecialchars($selected_date);
                ?>
            </h2>


            <?php if ($students && $students->num_rows > 0) { ?>

                <form
                    method="POST"
                    action="save_attendance.php"
                >

                    <input
                        type="hidden"
                        name="subject_id"
                        value="<?php echo $selected_subject; ?>"
                    >

                    <input
                        type="hidden"
                        name="attendance_date"
                        value="<?php echo htmlspecialchars($selected_date); ?>"
                    >


                    <table class="attendance-table">

                        <tr>

                            <th>
                                Student Name
                            </th>

                            <th>
                                Status
                            </th>

                        </tr>


                        <?php while ($student = $students->fetch_assoc()) { ?>

                            <tr>

                                <td>

                                    <?php
                                    echo htmlspecialchars(
                                        $student['fullname']
                                    );
                                    ?>

                                </td>


                                <td>

                                    <select
                                        name="status[<?php echo $student['student_id']; ?>]"
                                        class="status-select"
                                    >

                                        <option
                                            value="Present"
                                            <?php
                                            if (
                                                $student['status'] === null ||
                                                $student['status'] == "Present"
                                            ) {
                                                echo "selected";
                                            }
                                            ?>
                                        >
                                            Present
                                        </option>


                                        <option
                                            value="Absent"
                                            <?php
                                            if (
                                                $student['status'] == "Absent"
                                            ) {
                                                echo "selected";
                                            }
                                            ?>
                                        >
                                            Absent
                                        </option>

                                    </select>

                                </td>

                            </tr>

                        <?php } ?>

                    </table>


                    <button
                        type="submit"
                        class="save-button"
                    >
                        Save Attendance
                    </button>

                </form>


            <?php } else { ?>

                <div class="no-students">

                    No students are enrolled in this subject yet.

                </div>

            <?php } ?>

        <?php } ?>

    </div>

</div>

</body>

</html>