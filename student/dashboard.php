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
   Calendar
*/

$month = isset($_GET['month']) ? (int)$_GET['month'] : date('n');
$year = isset($_GET['year']) ? (int)$_GET['year'] : date('Y');


/*
   Previous month
*/

$previousMonth = $month - 1;
$previousYear = $year;

if ($previousMonth < 1) {
    $previousMonth = 12;
    $previousYear--;
}


/*
   Next month
*/

$nextMonth = $month + 1;
$nextYear = $year;

if ($nextMonth > 12) {
    $nextMonth = 1;
    $nextYear++;
}


/*
   Calendar information
*/

$firstDay = date(
    'w',
    strtotime("$year-$month-01")
);

$daysInMonth = cal_days_in_month(
    CAL_GREGORIAN,
    $month,
    $year
);

$monthName = date(
    'F',
    strtotime("$year-$month-01")
);

$today = date('Y-m-d');


/*
   Get student's assignments
*/

$assignments = [];

$stmt = $conn->prepare(
    "SELECT DISTINCT
        assignments.assignment_id,
        assignments.subject_id,
        assignments.title,
        assignments.due_date,
        subjects.subject_code
     FROM assignments
     INNER JOIN subjects
        ON assignments.subject_id = subjects.subject_id
     INNER JOIN grades
        ON grades.subject_id = subjects.subject_id
     WHERE grades.student_id = ?
     ORDER BY assignments.due_date ASC"
);

$stmt->bind_param("i", $student_id);
$stmt->execute();

$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {

    $assignmentDate = date(
        'Y-m-d',
        strtotime($row['due_date'])
    );

    $assignments[$assignmentDate][] = $row;
}

$stmt->close();

?>

<!DOCTYPE html>
<html>

<head>

    <title>Student Dashboard</title>

    <link rel="stylesheet" href="../css/dashboard.css">

    <style>

        .calendar-container {
            background: white;
            padding: 25px;
            margin-top: 25px;
            border-radius: 10px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.08);
        }

        .calendar-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .calendar-header h2 {
            margin: 0;
        }

        .calendar-buttons {
            display: flex;
            gap: 8px;
        }

        .calendar-button {
            background: #0b5394;
            color: white;
            text-decoration: none;
            padding: 8px 15px;
            border-radius: 5px;
        }

        .calendar-button:hover {
            background: #073763;
        }

        .calendar {
            display: grid;
            grid-template-columns: repeat(7, 1fr);
            border-top: 1px solid #ddd;
            border-left: 1px solid #ddd;
        }

        .day-name {
            background: #eef4fb;
            padding: 12px;
            text-align: center;
            font-weight: bold;
            border-right: 1px solid #ddd;
            border-bottom: 1px solid #ddd;
        }

        .day {
            min-height: 90px;
            padding: 10px;
            border-right: 1px solid #ddd;
            border-bottom: 1px solid #ddd;
            background: white;
        }

        .day-number {
            font-weight: bold;
            font-size: 15px;
            margin-bottom: 5px;
        }

        .empty {
            background: #f8f8f8;
        }

        .today {
            background: #d9ecff;
        }

        .today .day-number {
            color: #0b5394;
            font-weight: bold;
        }

        .assignment-event {
            display: block;
            background: #0b5394;
            color: white;
            padding: 5px;
            margin-top: 5px;
            border-radius: 4px;
            font-size: 12px;
            text-decoration: none;
            overflow: hidden;
            word-wrap: break-word;
        }

        .assignment-event:hover {
            background: #073763;
        }

        .assignment-subject {
            font-weight: bold;
        }

        @media (max-width: 700px) {

            .calendar-container {
                overflow-x: auto;
            }

            .calendar {
                min-width: 650px;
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

    <h1>
        Welcome, <?php echo htmlspecialchars($fullname); ?>
    </h1>

    <p>
        This is your dashboard.
    </p>


    <!-- CALENDAR -->

    <div class="calendar-container">

        <div class="calendar-header">

            <div class="calendar-buttons">

                <a
                    class="calendar-button"
                    href="dashboard.php?month=<?php echo $previousMonth; ?>&year=<?php echo $previousYear; ?>"
                >
                    Previous
                </a>

                <a
                    class="calendar-button"
                    href="dashboard.php"
                >
                    Today
                </a>

            </div>


            <h2>
                <?php echo $monthName . " " . $year; ?>
            </h2>


            <a
                class="calendar-button"
                href="dashboard.php?month=<?php echo $nextMonth; ?>&year=<?php echo $nextYear; ?>"
            >
                Next
            </a>

        </div>


        <div class="calendar">

            <!-- DAY NAMES -->

            <div class="day-name">Sun</div>
            <div class="day-name">Mon</div>
            <div class="day-name">Tue</div>
            <div class="day-name">Wed</div>
            <div class="day-name">Thu</div>
            <div class="day-name">Fri</div>
            <div class="day-name">Sat</div>


            <!-- EMPTY DAYS -->

            <?php

            for ($i = 0; $i < $firstDay; $i++) {

                echo '<div class="day empty"></div>';

            }


            /*
               DAYS OF THE MONTH
            */

            for ($day = 1; $day <= $daysInMonth; $day++) {

                $date = sprintf(
                    "%04d-%02d-%02d",
                    $year,
                    $month,
                    $day
                );


                $todayClass = ($date == $today)
                    ? " today"
                    : "";


                echo '<div class="day' . $todayClass . '">';


                echo '<div class="day-number">';
                echo $day;
                echo '</div>';


                /*
                   SHOW ASSIGNMENTS
                */

                if (isset($assignments[$date])) {

                    foreach (
                        $assignments[$date]
                        as $assignment
                    ) {

                        echo '<div class="assignment-event">';

                        echo '<div class="assignment-subject">';
                        echo htmlspecialchars(
                            $assignment['subject_code']
                        );
                        echo '</div>';

                        echo htmlspecialchars(
                            $assignment['title']
                        );

                        echo '</div>';

                    }

                }


                echo '</div>';

            }

            ?>

        </div>

    </div>

</div>

</body>

</html>