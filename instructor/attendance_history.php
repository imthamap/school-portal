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
   Selected subject
*/

$selected_subject = isset($_GET['subject_id'])
    ? (int)$_GET['subject_id']
    : 0;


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
   Get attendance history
*/

$attendance = null;

if ($selected_subject > 0) {

    $stmt = $conn->prepare(
        "SELECT
            attendance.attendance_date,
            students.fullname,
            attendance.status
         FROM attendance

         INNER JOIN students
            ON attendance.student_id = students.student_id

         WHERE attendance.subject_id = ?

         ORDER BY
            attendance.attendance_date DESC,
            students.fullname ASC"
    );

    $stmt->bind_param(
        "i",
        $selected_subject
    );

    $stmt->execute();

    $attendance = $stmt->get_result();

    $stmt->close();
}

?>

<!DOCTYPE html>
<html>

<head>

    <title>Attendance History</title>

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

        .form-group select {
            padding: 9px;
            border: 1px solid #ccc;
            border-radius: 5px;
            min-width: 280px;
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

        .present {
            color: #38761d;
            font-weight: bold;
        }

        .absent {
            color: #cc0000;
            font-weight: bold;
        }

        .no-records {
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

    <h1>Attendance History</h1>

    <p>
        View previously recorded attendance for your subjects.
    </p>


    <div class="attendance-container">

        <form
            method="GET"
            action="attendance_history.php"
            class="filter-form"
        >

            <div class="form-group">

                <label>Subject</label>

                <select
                    name="subject_id"
                    required
                >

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


            <button
                type="submit"
                class="view-button"
            >
                View History
            </button>

        </form>


        <?php if ($selected_subject > 0) { ?>

            <h2>Attendance Records</h2>


            <?php if ($attendance && $attendance->num_rows > 0) { ?>

                <table class="attendance-table">

                    <tr>

                        <th>Date</th>

                        <th>Student Name</th>

                        <th>Status</th>

                    </tr>


                    <?php while ($record = $attendance->fetch_assoc()) { ?>

                        <tr>

                            <td>
                                <?php
                                echo htmlspecialchars(
                                    $record['attendance_date']
                                );
                                ?>
                            </td>

                            <td>
                                <?php
                                echo htmlspecialchars(
                                    $record['fullname']
                                );
                                ?>
                            </td>

                            <td>

                                <?php if ($record['status'] == "Present") { ?>

                                    <span class="present">
                                        Present
                                    </span>

                                <?php } else { ?>

                                    <span class="absent">
                                        Absent
                                    </span>

                                <?php } ?>

                            </td>

                        </tr>

                    <?php } ?>

                </table>


            <?php } else { ?>

                <div class="no-records">

                    No attendance records found for this subject.

                </div>

            <?php } ?>

        <?php } ?>

    </div>

</div>

</body>

</html>