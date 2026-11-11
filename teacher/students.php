
<?php
session_start();
include("../config.php");

// Allow Admin only
if (
    !isset($_SESSION['user_id']) ||
    $_SESSION['role'] != "admin"
) {
    header("Location: ../index.php");
    exit();
}

// Get filters from the page
$search = trim($_GET['search'] ?? '');
$selected_course = trim($_GET['course'] ?? '');
$selected_year = trim($_GET['year_level'] ?? '');

// Load course names from the Courses / Programs page
$course_options = [];

$course_result = $conn->query(
    "SELECT course_name FROM courses ORDER BY course_name ASC"
);

if ($course_result) {
    while ($course_row = $course_result->fetch_assoc()) {
        $course_options[] = $course_row['course_name'];
    }
}

// Also include course names already assigned to existing students
$existing_courses = $conn->query(
    "SELECT DISTINCT course
     FROM students
     WHERE course IS NOT NULL AND course <> ''"
);

if ($existing_courses) {
    while ($course_row = $existing_courses->fetch_assoc()) {
        if (!in_array($course_row['course'], $course_options, true)) {
            $course_options[] = $course_row['course'];
        }
    }
}

// Sort course names alphabetically
natcasesort($course_options);
$course_options = array_values($course_options);

// FIXED: Show each year level only once
$year_options = [
    "1st Year",
    "2nd Year",
    "3rd Year",
    "4th Year"
];

// Search and filter students
$sql = "SELECT student_id, fullname, course, year_level, email, gender
        FROM students
        WHERE (? = '' OR course = ?)
        AND (? = '' OR year_level = ?)
        AND (? = '' OR fullname LIKE ?)
        ORDER BY course ASC, year_level ASC, fullname ASC";

$stmt = $conn->prepare($sql);

if (!$stmt) {
    die("Error preparing student search: " . htmlspecialchars($conn->error));
}

$search_pattern = "%" . $search . "%";

$stmt->bind_param(
    "ssssss",
    $selected_course,
    $selected_course,
    $selected_year,
    $selected_year,
    $search,
    $search_pattern
);

$stmt->execute();
$result = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Manage Students</title>

    <link rel="stylesheet" href="../css/dashboard.css">

    <style>
        .filter-card {
            background: white;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
        }

        .filter-form {
            display: flex;
            flex-wrap: wrap;
            align-items: end;
            gap: 15px;
        }

        .filter-group {
            display: flex;
            flex-direction: column;
            gap: 7px;
            flex: 1;
            min-width: 180px;
        }

        .filter-group label {
            font-weight: bold;
            color: #333;
        }

        .filter-group input,
        .filter-group select {
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 5px;
            width: 100%;
            box-sizing: border-box;
        }

        .filter-btn,
        .reset-btn,
        .add-student-btn {
            display: inline-block;
            padding: 10px 16px;
            border: none;
            border-radius: 5px;
            text-decoration: none;
            cursor: pointer;
            font-size: 14px;
        }

        .filter-btn,
        .add-student-btn {
            background: #0b5394;
            color: white;
        }

        .reset-btn {
            background: #e5e7eb;
            color: #333;
        }

        .table-container {
            width: 100%;
            overflow-x: auto;
            background: white;
            border-radius: 8px;
        }

        .student-table {
            width: 100%;
            border-collapse: collapse;
            background: white;
        }

        .student-table th,
        .student-table td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }

        .student-table th {
            background: #0b5394;
            color: white;
            white-space: nowrap;
        }

        .student-table tr:hover {
            background: #f2f6fa;
        }

        .student-table a {
            color: #0b5394;
            text-decoration: none;
            font-weight: bold;
        }

        .student-table a:hover {
            text-decoration: underline;
        }

        .table-info {
            margin: 15px 0;
            color: #555;
        }

        .empty-message {
            text-align: center;
            padding: 20px;
        }

        @media (max-width: 600px) {
            .filter-group {
                min-width: 100%;
            }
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

    <h1>Manage Students</h1>
    <p>Search and organize students by name, course, and year level.</p>

    <a href="add_student.php" class="add-student-btn">
        + Add Student
    </a>

    <div class="filter-card">
        <form method="GET" action="students.php" class="filter-form">

            <div class="filter-group">
                <label for="search">Search Student Name</label>
                <input
                    type="text"
                    id="search"
                    name="search"
                    placeholder="Enter student name"
                    value="<?php echo htmlspecialchars($search); ?>"
                >
            </div>

            <div class="filter-group">
                <label for="course">Course / Program</label>
                <select id="course" name="course">
                    <option value="">All Courses</option>

                    <?php foreach ($course_options as $course_name) { ?>
                        <option
                            value="<?php echo htmlspecialchars($course_name); ?>"
                            <?php echo ($selected_course === $course_name) ? 'selected' : ''; ?>
                        >
                            <?php echo htmlspecialchars($course_name); ?>
                        </option>
                    <?php } ?>
                </select>
            </div>

            <div class="filter-group">
                <label for="year_level">Year Level</label>
                <select id="year_level" name="year_level">
                    <option value="">All Year Levels</option>

                    <?php foreach ($year_options as $year) { ?>
                        <option
                            value="<?php echo htmlspecialchars($year); ?>"
                            <?php echo ($selected_year === $year) ? 'selected' : ''; ?>
                        >
                            <?php echo htmlspecialchars($year); ?>
                        </option>
                    <?php } ?>
                </select>
            </div>

            <button type="submit" class="filter-btn">
                Apply Filters
            </button>

            <a href="students.php" class="reset-btn">
                Reset
            </a>

        </form>
    </div>

    <p class="table-info">
        Students found:
        <strong><?php echo $result->num_rows; ?></strong>
    </p>

    <div class="table-container">
        <table class="student-table">
            <thead>
                <tr>
                    <th>Full Name</th>
                    <th>Course / Program</th>
                    <th>Year Level</th>
                    <th>Email</th>
                    <th>Gender</th>
                    <th>Action</th>
                </tr>
            </thead>

            <tbody>
                <?php if ($result->num_rows > 0) { ?>

                    <?php while ($row = $result->fetch_assoc()) { ?>
                        <tr>
                            <td>
                                <?php echo htmlspecialchars($row['fullname'] ?? ''); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($row['course'] ?? ''); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($row['year_level'] ?? ''); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($row['email'] ?? ''); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($row['gender'] ?? ''); ?>
                            </td>

                            <td>
                                <a href="edit_student.php?id=<?php echo (int)$row['student_id']; ?>">
                                    Edit
                                </a>
                                |
                                <a
                                    href="delete_student.php?id=<?php echo (int)$row['student_id']; ?>"
                                    onclick="return confirm('Are you sure you want to delete this student?');"
                                >
                                    Delete
                                </a>
                            </td>
                        </tr>
                    <?php } ?>

                <?php } else { ?>

                    <tr>
                        <td colspan="6" class="empty-message">
                            No students found. Try changing your filters.
                        </td>
                    </tr>

                <?php } ?>
            </tbody>
        </table>
    </div>

</div>

</body>
</html>
