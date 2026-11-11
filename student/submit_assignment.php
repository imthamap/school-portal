<?php
session_start();
include("../config.php");

if (!isset($_SESSION['user_id']) || $_SESSION['role'] != "student") {
    header("Location: ../index.php");
    exit();
}

$user_id = $_SESSION['user_id'];

/* Get student ID */
$stmt = $conn->prepare("SELECT student_id FROM students WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows != 1) {
    die("Student account not found.");
}

$student = $result->fetch_assoc();
$student_id = $student['student_id'];
$stmt->close();

/* Get assignment */
if (!isset($_GET['assignment_id'])) {
    die("Assignment not selected.");
}

$assignment_id = intval($_GET['assignment_id']);

$stmt = $conn->prepare("
    SELECT 
        assignments.assignment_id,
        assignments.title,
        assignments.description,
        assignments.due_date,
        subjects.subject_code,
        subjects.subject_name
    FROM assignments
    INNER JOIN subjects
        ON assignments.subject_id = subjects.subject_id
    INNER JOIN grades
        ON assignments.subject_id = grades.subject_id
    WHERE assignments.assignment_id = ?
      AND grades.student_id = ?
    LIMIT 1
");

$stmt->bind_param("ii", $assignment_id, $student_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows != 1) {
    die("You are not enrolled in this assignment's subject.");
}

$assignment = $result->fetch_assoc();
$stmt->close();

/* Check if already submitted */
$stmt = $conn->prepare("
    SELECT submission_id, file_name, date_submitted
    FROM assignment_submissions
    WHERE assignment_id = ?
      AND student_id = ?
");

$stmt->bind_param("ii", $assignment_id, $student_id);
$stmt->execute();
$submission_result = $stmt->get_result();
$submission = $submission_result->fetch_assoc();
$stmt->close();

$error = "";

/* Upload submission */
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    if ($submission) {
        $error = "You have already submitted this assignment.";
    } elseif (!isset($_FILES['assignment_file']) || $_FILES['assignment_file']['error'] != 0) {
        $error = "Please select a file.";
    } else {

        $file = $_FILES['assignment_file'];

       $allowed_extensions = [
    "pdf",
    "doc",
    "docx",
    "ppt",
    "pptx",
    "xls",
    "xlsx",
    "zip",
    "jpg",
    "jpeg",
    "png"
];

        $file_extension = strtolower(
            pathinfo($file['name'], PATHINFO_EXTENSION)
        );

        if (!in_array($file_extension, $allowed_extensions)) {

            $error = "Invalid file type. Allowed files: PDF, DOC, DOCX, PPT, PPTX, XLS, XLSX, ZIP, JPG, JPEG, PNG.";

        } elseif ($file['size'] > 10 * 1024 * 1024) {

            $error = "File is too large. Maximum file size is 10MB.";

        } else {

            $upload_folder = "../uploads/assignments/";

            if (!is_dir($upload_folder)) {
                mkdir($upload_folder, 0777, true);
            }

            $safe_name = preg_replace(
                "/[^A-Za-z0-9._-]/",
                "_",
                basename($file['name'])
            );

            $new_file_name =
                $student_id . "_" .
                $assignment_id . "_" .
                time() . "_" .
                $safe_name;

            $file_path = $upload_folder . $new_file_name;

            if (move_uploaded_file($file['tmp_name'], $file_path)) {

                $database_path =
                    "uploads/assignments/" . $new_file_name;

                $stmt = $conn->prepare("
                    INSERT INTO assignment_submissions
                    (assignment_id, student_id, file_name, file_path)
                    VALUES (?, ?, ?, ?)
                ");

                $stmt->bind_param(
                    "iiss",
                    $assignment_id,
                    $student_id,
                    $safe_name,
                    $database_path
                );

                if ($stmt->execute()) {

                    echo "<script>
                        alert('Assignment submitted successfully!');
                        window.location='assignment_list.php?subject_id=" .
                        $_GET['subject_id'] . "';
                    </script>";

                    exit();

                } else {

                    if (file_exists($file_path)) {
                        unlink($file_path);
                    }

                    $error = "Error saving submission: " . $stmt->error;
                }

                $stmt->close();

            } else {

                $error = "Failed to upload the file.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Submit Assignment</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #eef4fb;
        }

        .sidebar {
            width: 240px;
            height: 100vh;
            position: fixed;
            background: #0b5394;
            color: white;
            padding-top: 20px;
        }

        .sidebar h2 {
            text-align: center;
            margin-bottom: 30px;
        }

        .sidebar a {
            display: block;
            color: white;
            text-decoration: none;
            padding: 14px 25px;
        }

        .sidebar a:hover {
            background: #073763;
        }

        .main {
            margin-left: 240px;
            padding: 30px;
        }

        .card {
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.1);
            max-width: 700px;
        }

        h1 {
            margin-top: 0;
            color: #0b5394;
        }

        .subject {
            color: #666;
            margin-bottom: 20px;
        }

        .description {
            background: #f5f7fa;
            padding: 15px;
            border-radius: 8px;
            margin: 15px 0;
        }

        .due {
            margin-bottom: 25px;
            font-weight: bold;
        }

        input[type="file"] {
            width: 100%;
            padding: 12px;
            border: 1px solid #ccc;
            border-radius: 6px;
            margin-bottom: 15px;
        }

        button {
            background: #0b5394;
            color: white;
            border: none;
            padding: 12px 20px;
            border-radius: 6px;
            cursor: pointer;
        }

        button:hover {
            background: #073763;
        }

        .error {
            background: #f8d7da;
            color: #842029;
            padding: 12px;
            border-radius: 6px;
            margin-bottom: 15px;
        }

        .info {
            background: #d1e7dd;
            color: #0f5132;
            padding: 15px;
            border-radius: 6px;
        }
    </style>
</head>

<body>

<div class="sidebar">

    <h2>Student Portal</h2>

    <a href="dashboard.php">Dashboard</a>
    <a href="grades.php">My Grades</a>
    <a href="subjects.php">My Subjects</a>
    <a href="assignments.php">Assignments</a>
    <a href="announcements.php">Announcements</a>
    <a href="profile.php">My Profile</a>
    <a href="../logout.php">Logout</a>

</div>

<div class="main">

    <div class="card">

        <h1>Submit Assignment</h1>

        <div class="subject">
            <?php echo htmlspecialchars($assignment['subject_code']); ?>
            -
            <?php echo htmlspecialchars($assignment['subject_name']); ?>
        </div>

        <h2>
            <?php echo htmlspecialchars($assignment['title']); ?>
        </h2>

        <div class="description">
            <?php echo nl2br(htmlspecialchars($assignment['description'])); ?>
        </div>

        <div class="due">
            Due Date:
            <?php echo htmlspecialchars($assignment['due_date']); ?>
        </div>

        <?php if ($submission): ?>

            <div class="info">
                <strong>Assignment Submitted</strong><br><br>

                File:
                <?php echo htmlspecialchars($submission['file_name']); ?><br>

                Date Submitted:
                <?php echo htmlspecialchars($submission['date_submitted']); ?>
            </div>

        <?php else: ?>

            <?php if ($error != ""): ?>
                <div class="error">
                    <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <form method="POST" enctype="multipart/form-data">

                <label><strong>Select your assignment file:</strong></label>

                <input
                    type="file"
                    name="assignment_file"
                    required
                >

                <p>
                    Allowed: PDF, DOC, DOCX, PPT, PPTX, XLS, XLSX, ZIP, JPG, JPEG, PNG
                    <br>
                    Maximum size: 10MB
                </p>

                <button type="submit">
                    Submit Assignment
                </button>

            </form>

        <?php endif; ?>

    </div>

</div>

</body>
</html>