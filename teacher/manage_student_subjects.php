```php
<?php

session_start();
include("../config.php");

// Allow admin access only.
// Your project uses the teacher folder for the admin panel.
if (
    !isset($_SESSION['user_id']) ||
    !isset($_SESSION['role']) ||
    $_SESSION['role'] != "admin"
) {
    header("Location: ../index.php");
    exit();
}

$message = "";
$message_type = "";

// Get all students
$students = [];

$result = $conn->query(
    "SELECT student_id, fullname, course, year_level
     FROM students
     ORDER BY fullname ASC"
);

if ($result) {
    while ($row = $result->fetch_assoc()) {
        $students[] = $row;
    }
}

// Get all subjects
$subjects = [];

$result = $conn->query(
    "SELECT subject_id, subject_code, subject_name
     FROM subjects
     ORDER BY subject_code ASC"
);

if ($result) {
    while ($row = $result->fetch_assoc()) {
        $subjects[] = $row;
    }
}

// Get selected student
$selected_student_id = filter_input(
    INPUT_GET,
    'student_id',
    FILTER_VALIDATE_INT
);

if (!$selected_student_id || $selected_student_id < 1) {
    $selected_student_id = 0;
}

// Verify selected student exists
$valid_student = false;

foreach ($students as $student) {
    if ((int)$student['student_id'] === $selected_student_id) {
        $valid_student = true;
        break;
    }
}

if (!$valid_student) {
    $selected_student_id = 0;
}

// Save subject assignments
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $selected_student_id = filter_input(
        INPUT_POST,
        'student_id',
        FILTER_VALIDATE_INT
    );

    if (!$selected_student_id || $selected_student_id < 1) {
        $selected_student_id = 0;
    }

    $valid_student = false;

    foreach ($students as $student) {
        if ((int)$student['student_id'] === $selected_student_id) {
            $valid_student = true;
            break;
        }
    }

    if (!$valid_student) {

        $message = "Please select a valid student.";
        $message_type = "error";

    } else {

        $selected_subject_ids = $_POST['subject_ids'] ?? [];

        if (!is_array($selected_subject_ids)) {
            $selected_subject_ids = [];
        }

        // Convert subject IDs to unique positive integers.
        $selected_subject_ids = array_values(
            array_unique(
                array_filter(
                    array_map('intval', $selected_subject_ids),
                    function ($id) {
                        return $id > 0;
                    }
                )
            )
        );

        // Validate that every submitted subject exists.
        $valid_subject_ids = array_map(
            function ($subject) {
                return (int)$subject['subject_id'];
            },
            $subjects
        );

        $all_subjects_valid = true;

        foreach ($selected_subject_ids as $subject_id) {
            if (!in_array($subject_id, $valid_subject_ids, true)) {
                $all_subjects_valid = false;
                break;
            }
        }

        if (!$all_subjects_valid) {

            $message = "One or more selected subjects are invalid.";
            $message_type = "error";

        } else {

            $conn->begin_transaction();

            try {

                // Replace this student's subject assignments
                // with the selected subjects.
                $stmt = $conn->prepare(
                    "DELETE FROM student_subjects
                     WHERE student_id = ?"
                );

                $stmt->bind_param("i", $selected_student_id);
                $stmt->execute();
                $stmt->close();

                // Insert the selected subjects.
                if (!empty($selected_subject_ids)) {

                    $stmt = $conn->prepare(
                        "INSERT INTO student_subjects
                            (student_id, subject_id)
                         VALUES (?, ?)"
                    );

                    foreach ($selected_subject_ids as $subject_id) {

                        $stmt->bind_param(
                            "ii",
                            $selected_student_id,
                            $subject_id
                        );

                        $stmt->execute();
                    }

                    $stmt->close();
                }

                $conn->commit();

                $message = "Student subject assignments saved successfully.";
                $message_type = "success";

            } catch (Throwable $e) {

                $conn->rollback();

                error_log("Student subject assignment error: " . $e->getMessage());

                $message = "Unable to save assignments. Please check the database and try again.";
                $message_type = "error";
            }
        }
    }
}

// Get currently assigned subjects
$assigned_subject_ids = [];

if ($selected_student_id > 0) {

    $stmt = $conn->prepare(
        "SELECT subject_id
         FROM student_subjects
         WHERE student_id = ?"
    );

    $stmt->bind_param("i", $selected_student_id);
    $stmt->execute();

    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $assigned_subject_ids[] = (int)$row['subject_id'];
    }

    $stmt->close();
}

// Get selected student's details
$selected_student = null;

foreach ($students as $student) {
    if ((int)$student['student_id'] === $selected_student_id) {
        $selected_student = $student;
        break;
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Manage Student Subjects</title>

    <link rel="stylesheet" href="../css/dashboard.css">

    <style>
        .main {
            margin-left: 240px;
            padding: 30px;
            width: calc(100% - 240px);
            min-height: 100vh;
            box-sizing: border-box;
        }

        .main h1 {
            margin-top: 0;
            margin-bottom: 25px;
        }

        .content-card {
            width: 100%;
            box-sizing: border-box;
            padding: 25px;
            background: #ffffff;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
            margin-bottom: 25px;
        }

        .content-card h2 {
            color: #0b5394;
            margin-top: 0;
            margin-bottom: 20px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            font-weight: 600;
            margin-bottom: 8px;
            color: #333333;
        }

        .form-group select {
            width: 100%;
            padding: 12px;
            box-sizing: border-box;
            border: 1px solid #d1d5db;
            border-radius: 6px;
            background: #ffffff;
            font-size: 14px;
        }

        .student-details {
            padding: 15px;
            margin-bottom: 20px;
            background: #f3f7fc;
            border-radius: 6px;
            line-height: 1.8;
        }

        .subject-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 15px;
            margin-top: 15px;
            margin-bottom: 25px;
        }

        .subject-option {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            padding: 16px;
            border: 1px solid #dce3eb;
            border-radius: 8px;
            background: #ffffff;
            cursor: pointer;
            transition: background 0.2s, border-color 0.2s;
        }

        .subject-option:hover {
            background: #f3f7fc;
            border-color: #0b5394;
        }

        .subject-option input {
            margin-top: 4px;
            width: 16px;
            height: 16px;
            flex-shrink: 0;
            accent-color: #0b5394;
        }

        .subject-details {
            display: flex;
            flex-direction: column;
            gap: 5px;
        }

        .subject-code {
            font-weight: 700;
            color: #0b5394;
        }

        .subject-name {
            color: #555555;
            font-size: 14px;
        }

        .primary-button {
            display: inline-block;
            padding: 12px 20px;
            background: #0b5394;
            color: #ffffff;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 14px;
            text-decoration: none;
        }

        .primary-button:hover {
            background: #073763;
        }

        .message {
            padding: 14px 16px;
            border-radius: 6px;
            margin-bottom: 20px;
        }

        .message.success {
            background: #e8f5e9;
            color: #256029;
        }

        .message.error {
            background: #fdecea;
            color: #a12622;
        }

        .empty-message {
            padding: 25px;
            background: #f3f7fc;
            color: #555555;
            border-radius: 6px;
            text-align: center;
        }

        .section-heading {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
            margin-bottom: 15px;
        }

        .section-heading h2 {
            margin-bottom: 0;
        }

        @media (max-width: 768px) {
            .main {
                margin-left: 0;
                width: 100%;
                padding: 20px 15px;
            }

            .content-card {
                padding: 18px;
            }

            .subject-grid {
                grid-template-columns: 1fr;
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

    <h1>Manage Student Subjects</h1>

    <?php if ($message !== "") { ?>
        <div class="message <?php echo htmlspecialchars($message_type); ?>">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php } ?>

    <div class="content-card">

        <h2>Select Student</h2>

        <form method="GET" action="manage_student_subjects.php">

            <div class="form-group">

                <label for="student_id">Choose a Student</label>

                <select
                    name="student_id"
                    id="student_id"
                    onchange="this.form.submit()"
                    required
                >

                    <option value="">-- Select a student --</option>

                    <?php foreach ($students as $student) { ?>

                        <option
                            value="<?php echo (int)$student['student_id']; ?>"
                            <?php
                            echo (
                                $selected_student_id ==
                                (int)$student['student_id']
                            ) ? 'selected' : '';
                            ?>
                        >
                            <?php
                            echo htmlspecialchars(
                                $student['fullname'] . ' - ' .
                                $student['course'] . ' - ' .
                                $student['year_level']
                            );
                            ?>
                        </option>

                    <?php } ?>

                </select>

            </div>

        </form>

        <?php if (empty($students)) { ?>

            <div class="empty-message">
                No students have been registered yet.
            </div>

        <?php } ?>

    </div>

    <?php if ($selected_student !== null) { ?>

        <div class="content-card">

            <h2>Assign Subjects</h2>

            <div class="student-details">
                <strong>Student:</strong>
                <?php echo htmlspecialchars($selected_student['fullname']); ?>
                <br>

                <strong>Course:</strong>
                <?php echo htmlspecialchars($selected_student['course'] ?? 'N/A'); ?>
                <br>

                <strong>Year Level:</strong>
                <?php echo htmlspecialchars($selected_student['year_level'] ?? 'N/A'); ?>
            </div>

            <?php if (empty($subjects)) { ?>

                <div class="empty-message">
                    No subjects are available. Please add subjects first.
                </div>

            <?php } else { ?>

                <form method="POST" action="manage_student_subjects.php?student_id=<?php echo $selected_student_id; ?>">

                    <input
                        type="hidden"
                        name="student_id"
                        value="<?php echo $selected_student_id; ?>"
                    >

                    <p>
                        Select all subjects this student should take.
                        Existing selections will be saved when you click
                        <strong>Save Assignments</strong>.
                    </p>

                    <div class="subject-grid">

                        <?php foreach ($subjects as $subject) { ?>

                            <label class="subject-option">

                                <input
                                    type="checkbox"
                                    name="subject_ids[]"
                                    value="<?php echo (int)$subject['subject_id']; ?>"
                                    <?php
                                    echo in_array(
                                        (int)$subject['subject_id'],
                                        $assigned_subject_ids,
                                        true
                                    ) ? 'checked' : '';
                                    ?>
                                >

                                <span class="subject-details">

                                    <span class="subject-code">
                                        <?php echo htmlspecialchars($subject['subject_code']); ?>
                                    </span>

                                    <span class="subject-name">
                                        <?php echo htmlspecialchars($subject['subject_name']); ?>
                                    </span>

                                </span>

                            </label>

                        <?php } ?>

                    </div>

                    <button type="submit" class="primary-button">
                        Save Assignments
                    </button>

                </form>

            <?php } ?>

        </div>

        <div class="content-card">

            <div class="section-heading">
                <h2>Current Assigned Subjects</h2>
            </div>

            <?php

            $assigned_subjects = [];

            $stmt = $conn->prepare(
                "SELECT subjects.subject_code, subjects.subject_name
                 FROM student_subjects
                 INNER JOIN subjects
                    ON student_subjects.subject_id = subjects.subject_id
                 WHERE student_subjects.student_id = ?
                 ORDER BY subjects.subject_code ASC"
            );

            $stmt->bind_param("i", $selected_student_id);
            $stmt->execute();

            $assigned_result = $stmt->get_result();

            while ($row = $assigned_result->fetch_assoc()) {
                $assigned_subjects[] = $row;
            }

            $stmt->close();

            ?>

            <?php if (empty($assigned_subjects)) { ?>

                <div class="empty-message">
                    This student has no assigned subjects yet.
                </div>

            <?php } else { ?>

                <div class="subject-grid">

                    <?php foreach ($assigned_subjects as $assigned) { ?>

                        <div class="subject-option">

                            <div class="subject-details">

                                <span class="subject-code">
                                    <?php echo htmlspecialchars($assigned['subject_code']); ?>
                                </span>

                                <span class="subject-name">
                                    <?php echo htmlspecialchars($assigned['subject_name']); ?>
                                </span>

                            </div>

                        </div>

                    <?php } ?>

                </div>

            <?php } ?>

        </div>

    <?php } ?>

</div>

</body>
</html>

<?php
$conn->close();
?>
```