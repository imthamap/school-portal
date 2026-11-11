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

$stmt = $conn->prepare(
    "SELECT teacher_id, fullname
     FROM teachers
     WHERE user_id = ?"
);

$stmt->bind_param("i", $user_id);
$stmt->execute();

$result = $stmt->get_result();
$teacher = $result->fetch_assoc();

if (!$teacher) {
    die("Teacher account not found.");
}

$teacher_id = $teacher['teacher_id'];


// ======================================
// GET ASSIGNMENTS FOR CALENDAR
// ======================================

$assignment_stmt = $conn->prepare(
    "SELECT
        assignments.assignment_id,
        assignments.title,
        assignments.due_date,
        subjects.subject_code
     FROM assignments
     INNER JOIN subjects
        ON assignments.subject_id = subjects.subject_id
     INNER JOIN teacher_subjects
        ON subjects.subject_id = teacher_subjects.subject_id
     WHERE teacher_subjects.teacher_id = ?
     ORDER BY assignments.due_date ASC"
);

$assignment_stmt->bind_param("i", $teacher_id);
$assignment_stmt->execute();

$assignment_result = $assignment_stmt->get_result();

$calendar_events = [];

while ($assignment = $assignment_result->fetch_assoc()) {

    $calendar_events[] = [
        "date" => $assignment['due_date'],
        "title" => $assignment['title'],
        "subject" => $assignment['subject_code']
    ];

}

?>

<!DOCTYPE html>
<html>

<head>

    <title>Teacher Dashboard</title>

    <link rel="stylesheet" href="../css/dashboard.css">

    <style>

        .calendar-container {
            background: white;
            padding: 25px;
            margin-top: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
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

        .calendar-buttons button {
            border: none;
            background: #0b5394;
            color: white;
            padding: 8px 14px;
            border-radius: 5px;
            cursor: pointer;
            margin-left: 5px;
        }

        .calendar-buttons button:hover {
            background: #073763;
        }

        .calendar {
            display: grid;
            grid-template-columns: repeat(7, 1fr);
            border-left: 1px solid #ddd;
            border-top: 1px solid #ddd;
        }

        .day-name {
            background: #0b5394;
            color: white;
            text-align: center;
            padding: 10px;
            font-weight: bold;
            border-right: 1px solid #ddd;
            border-bottom: 1px solid #ddd;
        }

        .day {
            min-height: 90px;
            padding: 8px;
            border-right: 1px solid #ddd;
            border-bottom: 1px solid #ddd;
            background: white;
        }

        .day-number {
            font-weight: bold;
            margin-bottom: 5px;
        }

        .empty-day {
            background: #f5f5f5;
        }

        .today {
            background: #eaf3ff;
        }

        .assignment-event {
            display: block;
            background: #0b5394;
            color: white;
            padding: 4px 6px;
            margin-top: 4px;
            border-radius: 4px;
            font-size: 12px;
        }

        @media (max-width: 700px) {

            .day {
                min-height: 70px;
                padding: 5px;
            }

            .assignment-event {
                font-size: 10px;
            }

            .day-name {
                font-size: 12px;
            }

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

    <h1>
        Welcome, <?php echo htmlspecialchars($teacher['fullname']); ?>!
    </h1>

    <p>
        You are logged in as a teacher.
    </p>


    <!-- CALENDAR -->

    <div class="calendar-container">

        <div class="calendar-header">

            <h2 id="calendar-title"></h2>

            <div class="calendar-buttons">

                <button onclick="previousMonth()">
                    Previous
                </button>

                <button onclick="todayMonth()">
                    Today
                </button>

                <button onclick="nextMonth()">
                    Next
                </button>

            </div>

        </div>


        <div class="calendar">

            <div class="day-name">Sun</div>
            <div class="day-name">Mon</div>
            <div class="day-name">Tue</div>
            <div class="day-name">Wed</div>
            <div class="day-name">Thu</div>
            <div class="day-name">Fri</div>
            <div class="day-name">Sat</div>

            <div id="calendar-days" style="display: contents;"></div>

        </div>

    </div>

</div>


<script>

const assignments =
    <?php echo json_encode($calendar_events); ?>;


let currentDate = new Date();


function displayCalendar() {

    const year = currentDate.getFullYear();

    const month = currentDate.getMonth();

    const firstDay =
        new Date(year, month, 1).getDay();

    const daysInMonth =
        new Date(year, month + 1, 0).getDate();


    const monthNames = [
        "January",
        "February",
        "March",
        "April",
        "May",
        "June",
        "July",
        "August",
        "September",
        "October",
        "November",
        "December"
    ];


    document.getElementById("calendar-title").innerText =
        monthNames[month] + " " + year;


    const calendarDays =
        document.getElementById("calendar-days");

    calendarDays.innerHTML = "";


    // Empty spaces before the first day

    for (let i = 0; i < firstDay; i++) {

        const emptyDay =
            document.createElement("div");

        emptyDay.className =
            "day empty-day";

        calendarDays.appendChild(emptyDay);

    }


    // Create calendar days

    for (let day = 1; day <= daysInMonth; day++) {

        const dayElement =
            document.createElement("div");

        dayElement.className = "day";


        const numberElement =
            document.createElement("div");

        numberElement.className =
            "day-number";

        numberElement.innerText = day;

        dayElement.appendChild(numberElement);


        // Highlight today

        const today = new Date();

        if (
            day === today.getDate() &&
            month === today.getMonth() &&
            year === today.getFullYear()
        ) {

            dayElement.classList.add("today");

        }


        // Create YYYY-MM-DD

        const monthNumber =
            String(month + 1).padStart(2, "0");

        const dayNumber =
            String(day).padStart(2, "0");

        const dateString =
            year + "-" +
            monthNumber + "-" +
            dayNumber;


        // Display assignments

        assignments.forEach(function(assignment) {

            if (assignment.date === dateString) {

                const event =
                    document.createElement("div");

                event.className =
                    "assignment-event";

                event.innerText =
                    assignment.subject +
                    ": " +
                    assignment.title;

                dayElement.appendChild(event);

            }

        });


        calendarDays.appendChild(dayElement);

    }

}


// Previous month

function previousMonth() {

    currentDate.setMonth(
        currentDate.getMonth() - 1
    );

    displayCalendar();

}


// Next month

function nextMonth() {

    currentDate.setMonth(
        currentDate.getMonth() + 1
    );

    displayCalendar();

}


// Return to current month

function todayMonth() {

    currentDate = new Date();

    displayCalendar();

}


displayCalendar();

</script>

</body>

</html>