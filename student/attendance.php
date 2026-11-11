```php
<?php

session_start();
include("../config.php");

if (
    !isset($_SESSION['user_id']) ||
    $_SESSION['role'] != "student"
) {
    header("Location: ../index.php");
    exit();
}

$user_id = $_SESSION['user_id'];


/*
   Get student's information
*/

$stmt = $conn->prepare(
    "SELECT student_id, fullname
     FROM students
     WHERE user_id = ?"
);

$stmt->bind_param("i", $user_id);
$stmt->execute();

$result = $stmt->get_result();
$student = $result->fetch_assoc();

$stmt->close();

if (!$student) {
    die("Student account not found.");
}

$student_id = $student['student_id'];
$fullname = $student['fullname'];


/*
   Get attendance summary by subject
*/

$stmt = $conn->prepare(
    "SELECT
        subjects.subject_code,
        subjects.subject_name,

        COUNT(attendance.attendance_id) AS total,

        SUM(
            CASE
                WHEN attendance.status = 'Present'
                THEN 1
                ELSE 0
            END
        ) AS present,

        SUM(
            CASE
                WHEN attendance.status = 'Absent'
                THEN 1
                ELSE 0
            END
        ) AS absent

     FROM attendance

     INNER JOIN subjects
        ON attendance.subject_id = subjects.subject_id

     WHERE attendance.student_id = ?

     GROUP BY
        subjects.subject_id,
        subjects.subject_code,
        subjects.subject_name

     ORDER BY subjects.subject_code ASC"
);

$stmt->bind_param("i", $student_id);
$stmt->execute();

$subject_attendance = $stmt->get_result();

$stmt->close();


/*
   Get attendance records
*/

$stmt = $conn->prepare(
    "SELECT
        attendance.attendance_date,
        attendance.status,
        subjects.subject_code,
        subjects.subject_name

     FROM attendance

     INNER JOIN subjects
        ON attendance.subject_id = subjects.subject_id

     WHERE attendance.student_id = ?

     ORDER BY
        attendance.attendance_date DESC,
        subjects.subject_code ASC"
);

$stmt->bind_param("i", $student_id);
$stmt->execute();

$attendance = $stmt->get_result();

$stmt->close();

?>

<!DOCTYPE html>
<html>

<head>

    <title>My Attendance</title>

    <link rel="stylesheet" href="../css/dashboard.css">

    <style>

        /* =========================
           ATTENDANCE BY SUBJECT
        ========================= */

        .subject-attendance-container {
            background: white;
            padding: 20px 25px;
            margin-top: 25px;
            border-radius: 8px;
            box-shadow: 0 1px 5px rgba(0,0,0,0.06);
        }

        .subject-attendance-container h2 {
            margin: 0;
            font-size: 18px;
            color: #333;
        }

        .subject-attendance-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }

        .subject-attendance-table th {
            background: #f3f6fa;
            color: #444;
            padding: 10px;
            text-align: left;
            font-size: 14px;
            font-weight: 600;
        }

        .subject-attendance-table td {
            padding: 11px 10px;
            border-bottom: 1px solid #eee;
            font-size: 14px;
        }

        .subject-attendance-table tr:last-child td {
            border-bottom: none;
        }

        .subject-attendance-table small {
            color: #777;
        }

        .no-subject-attendance {
            color: #777;
            font-size: 14px;
        }


        /* =========================
           ATTENDANCE RECORDS
        ========================= */

        .attendance-container {
            background: white;
            padding: 25px;
            margin-top: 20px;
            border-radius: 8px;
            box-shadow: 0 1px 5px rgba(0,0,0,0.06);
        }

        .attendance-container h2 {
            margin-top: 0;
            font-size: 18px;
            color: #333;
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

        .no-attendance {
            background: #f8f8f8;
            padding: 15px;
            border-radius: 5px;
            color: #666;
        }


        /* =========================
           RESPONSIVE
        ========================= */

        @media (max-width: 700px) {

            .subject-attendance-container,
            .attendance-container {
                overflow-x: auto;
            }

            .subject-attendance-table,
            .attendance-table {
                min-width: 600px;
            }

        }

    </style>

</head>

<body>

<div class="sidebar">

    <h2>Student Panel</h2>

    <a href="dashboard.php">Dashboard</a>

    <a href="grades.php">My Grades</a>

    <a href="subjects.php">My Subjects</a>

    <a href="assignments.php">Assignments</a>

    <a href="announcements.php">Announcements</a>

    <a href="attendance.php">Attendance</a>

    <a href="profile.php">My Profile</a>

    <a href="../logout.php">Logout</a>

</div>


<div class="main">

    <h1>My Attendance</h1>

    <p>
        View your attendance by subject and attendance records.
    </p>


    <!-- =========================
         ATTENDANCE BY SUBJECT
    ========================== -->

    <div class="subject-attendance-container">

        <h2>Attendance by Subject</h2>


        <?php if ($subject_attendance->num_rows > 0) { ?>

            <table class="subject-attendance-table">

                <tr>

                    <th>Subject</th>

                    <th>Present</th>

                    <th>Absent</th>

                    <th>Total</th>

                    <th>Rate</th>

                </tr>


                <?php while ($row = $subject_attendance->fetch_assoc()) { ?>

                    <?php

                    $subject_total = $row['total'];
                    $subject_present = $row['present'];
                    $subject_absent = $row['absent'];

                    if ($subject_total > 0) {

                        $subject_rate =
                            ($subject_present / $subject_total) * 100;

                    } else {

                        $subject_rate = 0;

                    }

                    ?>


                    <tr>

                        <td>

                            <strong>

                                <?php

                                echo htmlspecialchars(
                                    $row['subject_code']
                                );

                                ?>

                            </strong>

                            <br>

                            <small>

                                <?php

                                echo htmlspecialchars(
                                    $row['subject_name']
                                );

                                ?>

                            </small>

                        </td>


                        <td>

                            <?php echo $subject_present; ?>

                        </td>


                        <td>

                            <?php echo $subject_absent; ?>

                        </td>


                        <td>

                            <?php echo $subject_total; ?>

                        </td>


                        <td>

                            <?php

                            echo number_format(
                                $subject_rate,
                                0
                            );

                            ?>%

                        </td>

                    </tr>

                <?php } ?>

            </table>

        <?php } else { ?>

            <p class="no-subject-attendance">

                No subject attendance records yet.

            </p>

        <?php } ?>

    </div>


    <!-- =========================
         ATTENDANCE RECORDS
    ========================== -->

    <div class="attendance-container">

        <h2>Attendance Records</h2>


        <?php if ($attendance->num_rows > 0) { ?>

            <table class="attendance-table">

                <tr>

                    <th>
                        Date
                    </th>

                    <th>
                        Subject
                    </th>

                    <th>
                        Status
                    </th>

                </tr>


                <?php while ($row = $attendance->fetch_assoc()) { ?>

                    <tr>

                        <td>

                            <?php

                            echo date(
                                "F d, Y",
                                strtotime(
                                    $row['attendance_date']
                                )
                            );

                            ?>

                        </td>


                        <td>

                            <?php

                            echo htmlspecialchars(
                                $row['subject_code']
                            );

                            ?>

                            -

                            <?php

                            echo htmlspecialchars(
                                $row['subject_name']
                            );

                            ?>

                        </td>


                        <td>

                            <?php if ($row['status'] == "Present") { ?>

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

            <div class="no-attendance">

                You don't have any attendance records yet.

            </div>

        <?php } ?>

    </div>

</div>

</body>

</html>
```
