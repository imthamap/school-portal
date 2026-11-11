<?php

session_start();

include("../config.php");

if (
    !isset($_SESSION['username']) ||
    !isset($_SESSION['role']) ||
    $_SESSION['role'] != "admin"
) {
    header("Location: ../index.php");
    exit();
}

date_default_timezone_set("Asia/Manila");


/*
 * Dashboard Counts
 */

$result = $conn->query("
    SELECT COUNT(*) AS total
    FROM students
");

$students = $result->fetch_assoc()['total'];


$result = $conn->query("
    SELECT COUNT(*) AS total
    FROM teachers
");

$teachers = $result->fetch_assoc()['total'];


$result = $conn->query("
    SELECT COUNT(*) AS total
    FROM subjects
");

$subjects = $result->fetch_assoc()['total'];


$result = $conn->query("
    SELECT COUNT(*) AS total
    FROM announcements
");

$announcements = $result->fetch_assoc()['total'];


/*
 * Calendar
 */

$month = isset($_GET['month']) ? intval($_GET['month']) : date('n');
$year = isset($_GET['year']) ? intval($_GET['year']) : date('Y');


if ($month < 1) {
    $month = 12;
    $year--;
}

if ($month > 12) {
    $month = 1;
    $year++;
}


$first_day = mktime(0, 0, 0, $month, 1, $year);

$days_in_month = date('t', $first_day);

$start_day = date('w', $first_day);

$month_name = date('F', $first_day);


/*
 * Previous Month
 */

$previous_month = $month - 1;
$previous_year = $year;

if ($previous_month < 1) {
    $previous_month = 12;
    $previous_year--;
}


/*
 * Next Month
 */

$next_month = $month + 1;
$next_year = $year;

if ($next_month > 12) {
    $next_month = 1;
    $next_year++;
}

?>

<!DOCTYPE html>
<html>

<head>

<title>Admin Dashboard</title>

<link rel="stylesheet" href="../css/dashboard.css">

<style>

.calendar-box {
    background: white;
    padding: 25px;
    border-radius: 10px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.08);
    margin-top: 25px;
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

.calendar-header a {
    text-decoration: none;
    background: #0b5394;
    color: white;
    padding: 8px 14px;
    border-radius: 5px;
}

.calendar-header a:hover {
    background: #073763;
}

.calendar-table {
    width: 100%;
    border-collapse: collapse;
    table-layout: fixed;
}

.calendar-table th {
    background: #0b5394;
    color: white;
    padding: 10px;
}

.calendar-table td {
    border: 1px solid #ddd;
    height: 70px;
    vertical-align: top;
    padding: 8px;
}

.calendar-table td.empty {
    background: #f5f5f5;
}

.calendar-table td.today {
    background: #d9ecff;
    font-weight: bold;
}

.date-number {
    font-size: 16px;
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


<div class="topbar">

<h2>
Welcome,
<?php echo htmlspecialchars($_SESSION['username']); ?>
</h2>

<p>
<?php echo date("F d, Y"); ?>
</p>

</div>


<!-- Dashboard Cards -->

<div class="cards">


<div class="card">

<h1>
<?php echo $students; ?>
</h1>

<h3>Students</h3>

<p>Manage Students</p>

</div>


<div class="card">

<h1>
<?php echo $teachers; ?>
</h1>

<h3>Teachers</h3>

<p>Manage Teachers</p>

</div>


<div class="card">

<h1>
<?php echo $subjects; ?>
</h1>

<h3>Subjects</h3>

<p>Manage Subjects</p>

</div>


<div class="card">

<h1>
<?php echo $announcements; ?>
</h1>

<h3>Announcements</h3>

<p>Manage Announcements</p>

</div>


</div>


<!-- Admin Calendar -->

<div class="calendar-box">

<div class="calendar-header">

<a href="dashboard.php?month=<?php echo $previous_month; ?>&year=<?php echo $previous_year; ?>">
Previous
</a>

<h2>
<?php echo $month_name . " " . $year; ?>
</h2>

<a href="dashboard.php?month=<?php echo $next_month; ?>&year=<?php echo $next_year; ?>">
Next
</a>

</div>


<table class="calendar-table">

<tr>

<th>Sun</th>
<th>Mon</th>
<th>Tue</th>
<th>Wed</th>
<th>Thu</th>
<th>Fri</th>
<th>Sat</th>

</tr>


<tr>

<?php

/*
 * Empty cells before first day
 */

for ($i = 0; $i < $start_day; $i++) {

    echo '<td class="empty"></td>';

}


/*
 * Calendar dates
 */

for ($day = 1; $day <= $days_in_month; $day++) {

    $current_date = sprintf(
        "%04d-%02d-%02d",
        $year,
        $month,
        $day
    );

    $today = date("Y-m-d");

    $class = ($current_date == $today)
        ? "today"
        : "";


    echo '<td class="' . $class . '">';

    echo '<div class="date-number">';
    echo $day;
    echo '</div>';

    echo '</td>';


    /*
     * Start new row every Saturday
     */

    if (($day + $start_day) % 7 == 0) {

        echo '</tr>';

        if ($day != $days_in_month) {
            echo '<tr>';
        }

    }

}


/*
 * Empty cells after last day
 */

$remaining = (7 - (($days_in_month + $start_day) % 7)) % 7;

for ($i = 0; $i < $remaining; $i++) {

    echo '<td class="empty"></td>';

}

?>

</tr>

</table>

</div>


<!-- Welcome -->

<div class="welcome">

<h2>Welcome to Admin Dashboard</h2>

<p>
Use the menu on the left to manage students, teachers, subjects,
grades and announcements.
</p>

</div>


</div>

</body>

</html>