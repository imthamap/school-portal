```php
<?php
session_start();
include("../config.php");

// Allow admin only
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != "admin") {
    header("Location: ../index.php");
    exit();
}

$message = "";
$error = "";

// Add new course
if (isset($_POST['add_course'])) {
    $course_name = trim($_POST['course_name']);

    if ($course_name === "") {
        $error = "Please enter a course name.";
    } else {
        $stmt = $conn->prepare(
            "INSERT INTO courses (course_name) VALUES (?)"
        );
        $stmt->bind_param("s", $course_name);

        if ($stmt->execute()) {
            header("Location: courses.php?status=added");
            exit();
        } else {
            $error = "Unable to add course. Please check if it already exists.";
        }

        $stmt->close();
    }
}

// Update existing course
if (isset($_POST['update_course'])) {
    $course_id = (int) $_POST['course_id'];
    $course_name = trim($_POST['course_name']);

    if ($course_name === "") {
        $error = "Please enter a course name.";
    } else {
        $conn->begin_transaction();

        try {
            // Get the old course name
            $stmt = $conn->prepare(
                "SELECT course_name FROM courses WHERE course_id = ?"
            );
            $stmt->bind_param("i", $course_id);
            $stmt->execute();
            $result = $stmt->get_result();
            $old_course = $result->fetch_assoc();
            $stmt->close();

            if (!$old_course) {
                throw new Exception("Course not found.");
            }

            $old_name = $old_course['course_name'];

            // Update the course name
            $stmt = $conn->prepare(
                "UPDATE courses SET course_name = ? WHERE course_id = ?"
            );
            $stmt->bind_param("si", $course_name, $course_id);

            if (!$stmt->execute()) {
                throw new Exception("Unable to update course.");
            }

            $stmt->close();

            // Update students using the old course name
            $stmt = $conn->prepare(
                "UPDATE students SET course = ? WHERE course = ?"
            );
            $stmt->bind_param("ss", $course_name, $old_name);

            if (!$stmt->execute()) {
                throw new Exception("Unable to update student course records.");
            }

            $stmt->close();

            $conn->commit();

            header("Location: courses.php?status=updated");
            exit();

        } catch (Throwable $e) {
            $conn->rollback();
            $error = "Unable to update course. Please check the course name and try again.";
        }
    }
}

// Delete course
if (isset($_POST['delete_course'])) {
    $course_id = (int) $_POST['course_id'];

    // Get the course name
    $stmt = $conn->prepare(
        "SELECT course_name FROM courses WHERE course_id = ?"
    );
    $stmt->bind_param("i", $course_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $course = $result->fetch_assoc();
    $stmt->close();

    if (!$course) {
        $error = "Course not found.";
    } else {
        $course_name = $course['course_name'];

        // Prevent deleting a course assigned to students
        $stmt = $conn->prepare(
            "SELECT COUNT(*) AS total FROM students WHERE course = ?"
        );
        $stmt->bind_param("s", $course_name);
        $stmt->execute();
        $result = $stmt->get_result();
        $student_count = $result->fetch_assoc()['total'];
        $stmt->close();

        if ($student_count > 0) {
            $error = "This course cannot be deleted because students are assigned to it.";
        } else {
            $stmt = $conn->prepare(
                "DELETE FROM courses WHERE course_id = ?"
            );
            $stmt->bind_param("i", $course_id);

            if ($stmt->execute()) {
                header("Location: courses.php?status=deleted");
                exit();
            } else {
                $error = "Unable to delete course.";
            }

            $stmt->close();
        }
    }
}

// Status messages after redirects
if (isset($_GET['status'])) {
    switch ($_GET['status']) {
        case 'added':
            $message = "Course added successfully.";
            break;
        case 'updated':
            $message = "Course updated successfully.";
            break;
        case 'deleted':
            $message = "Course deleted successfully.";
            break;
    }
}

// Load course for editing
$edit_course = null;

if (isset($_GET['edit'])) {
    $edit_id = (int) $_GET['edit'];

    $stmt = $conn->prepare(
        "SELECT course_id, course_name FROM courses WHERE course_id = ?"
    );
    $stmt->bind_param("i", $edit_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $edit_course = $result->fetch_assoc();
    $stmt->close();

    if (!$edit_course) {
        $error = "Course not found.";
    }
}

// Get all courses
$courses = $conn->query(
    "SELECT course_id, course_name FROM courses ORDER BY course_name ASC"
);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Courses / Programs</title>
    <link rel="stylesheet" href="../css/dashboard.css">

    <style>
        .main-content {
            margin-left: 240px;
            padding: 30px;
        }

        .content-card {
            background: #ffffff;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
            margin-bottom: 25px;
        }

        .form-group {
            margin-bottom: 15px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
        }

        .form-group input {
            width: 100%;
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 5px;
            box-sizing: border-box;
        }

        .btn {
            display: inline-block;
            padding: 9px 14px;
            border: none;
            border-radius: 5px;
            text-decoration: none;
            cursor: pointer;
            font-size: 14px;
        }

        .btn-primary {
            background: #0b5394;
            color: white;
        }

        .btn-primary:hover {
            background: #073763;
        }

        .btn-edit {
            background: #f0ad4e;
            color: white;
        }

        .btn-delete {
            background: #d9534f;
            color: white;
        }

        .btn-cancel {
            background: #777;
            color: white;
        }

        .message {
            background: #d4edda;
            color: #155724;
            padding: 12px;
            border-radius: 5px;
            margin-bottom: 15px;
        }

        .error {
            background: #f8d7da;
            color: #721c24;
            padding: 12px;
            border-radius: 5px;
            margin-bottom: 15px;
        }

        .table-container {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        table th,
        table td {
            padding: 12px;
            border-bottom: 1px solid #ddd;
            text-align: left;
        }

        table th {
            background: #0b5394;
            color: white;
        }

        .action-buttons {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
            align-items: center;
        }

        .action-buttons form {
            margin: 0;
        }

        @media (max-width: 768px) {
            .main-content {
                margin-left: 0;
                padding: 15px;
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

<div class="main-content">

    <h1>Courses / Programs Management</h1>

    <?php if ($message !== ""): ?>
        <div class="message">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <?php if ($error !== ""): ?>
        <div class="error">
            <?php echo htmlspecialchars($error); ?>
        </div>
    <?php endif; ?>

    <div class="content-card">
        <h2>
            <?php echo $edit_course ? "Edit Course" : "Add New Course"; ?>
        </h2>

        <form method="POST" action="courses.php<?php echo $edit_course ? '?edit=' . (int) $edit_course['course_id'] : ''; ?>">

            <?php if ($edit_course): ?>
                <input
                    type="hidden"
                    name="course_id"
                    value="<?php echo (int) $edit_course['course_id']; ?>"
                >
            <?php endif; ?>

            <div class="form-group">
                <label for="course_name">Course / Program Name</label>
                <input
                    type="text"
                    id="course_name"
                    name="course_name"
                    value="<?php echo htmlspecialchars($edit_course['course_name'] ?? ''); ?>"
                    maxlength="150"
                    required
                >
            </div>

            <?php if ($edit_course): ?>
                <button type="submit" name="update_course" class="btn btn-primary">
                    Update Course
                </button>

                <a href="courses.php" class="btn btn-cancel">
                    Cancel
                </a>
            <?php else: ?>
                <button type="submit" name="add_course" class="btn btn-primary">
                    Add Course
                </button>
            <?php endif; ?>

        </form>
    </div>

    <div class="content-card">
        <h2>Course List</h2>

        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Course / Program</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>
                    <?php if ($courses && $courses->num_rows > 0): ?>
                        <?php while ($row = $courses->fetch_assoc()): ?>
                            <tr>
                                <td>
                                    <?php echo htmlspecialchars($row['course_name']); ?>
                                </td>

                                <td>
                                    <div class="action-buttons">

                                        <a
                                            href="courses.php?edit=<?php echo (int) $row['course_id']; ?>"
                                            class="btn btn-edit"
                                        >
                                            Edit
                                        </a>

                                        <form
                                            method="POST"
                                            action="courses.php"
                                            onsubmit="return confirm('Are you sure you want to delete this course?');"
                                        >
                                            <input
                                                type="hidden"
                                                name="course_id"
                                                value="<?php echo (int) $row['course_id']; ?>"
                                            >

                                            <button
                                                type="submit"
                                                name="delete_course"
                                                class="btn btn-delete"
                                            >
                                                Delete
                                            </button>
                                        </form>

                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="2">No courses or programs found.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>

</body>
</html>
```