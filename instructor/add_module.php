```php
<?php

session_start();
include("../config.php");

// Validate teacher login
if (
    !isset($_SESSION['user_id']) ||
    !isset($_SESSION['role']) ||
    $_SESSION['role'] != "teacher"
) {
    header("Location: ../index.php");
    exit();
}

$user_id = $_SESSION['user_id'];

// Get teacher ID
$stmt = $conn->prepare(
    "SELECT teacher_id
     FROM teachers
     WHERE user_id = ?"
);

$stmt->bind_param("i", $user_id);
$stmt->execute();

$teacher = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$teacher) {
    die("Teacher account not found.");
}

$teacher_id = (int) $teacher['teacher_id'];

// Get selected subject
$subject_id = isset($_GET['subject_id'])
    ? (int) $_GET['subject_id']
    : 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $subject_id = isset($_POST['subject_id'])
        ? (int) $_POST['subject_id']
        : 0;
}

// Verify teacher assignment to subject
$stmt = $conn->prepare(
    "SELECT
        subjects.subject_id,
        subjects.subject_code,
        subjects.subject_name
     FROM subjects
     INNER JOIN teacher_subjects
        ON subjects.subject_id = teacher_subjects.subject_id
     WHERE subjects.subject_id = ?
       AND teacher_subjects.teacher_id = ?
     LIMIT 1"
);

$stmt->bind_param("ii", $subject_id, $teacher_id);
$stmt->execute();

$subject = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$subject) {
    die("You are not assigned to this subject.");
}

$error = "";

// Allowed file extensions
$allowed_extensions = [
    'pdf',
    'jpg', 'jpeg', 'png', 'gif', 'webp',
    'doc', 'docx',
    'ppt', 'pptx',
    'xls', 'xlsx',
    'txt'
];

// Maximum file size: 10 MB
$max_file_size = 10 * 1024 * 1024;

// Process module form
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save'])) {

    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');

    if ($title === '' || $description === '') {
        $error = "Please complete all required fields.";
    }

    $attachment_path = null;
    $uploaded_absolute_path = null;

    // Process optional attachment
    if ($error === '' && isset($_FILES['attachment'])) {

        $file = $_FILES['attachment'];

        if ($file['error'] !== UPLOAD_ERR_NO_FILE) {

            if ($file['error'] !== UPLOAD_ERR_OK) {
                $error = "The file could not be uploaded. Please try again.";
            } elseif ($file['size'] > $max_file_size) {
                $error = "The file is too large. Maximum size is 10 MB.";
            } elseif (!is_uploaded_file($file['tmp_name'])) {
                $error = "Invalid uploaded file.";
            } else {

                $extension = strtolower(
                    pathinfo($file['name'], PATHINFO_EXTENSION)
                );

                if (!in_array($extension, $allowed_extensions, true)) {
                    $error = "Unsupported file type.";
                } else {

                    // Verify actual file MIME type
                    $finfo = new finfo(FILEINFO_MIME_TYPE);
                    $mime_type = $finfo->file($file['tmp_name']);

                    $allowed_mime_types = [
                        'pdf' => ['application/pdf'],
                        'jpg' => ['image/jpeg'],
                        'jpeg' => ['image/jpeg'],
                        'png' => ['image/png'],
                        'gif' => ['image/gif'],
                        'webp' => ['image/webp'],

                        'doc' => [
                            'application/msword',
                            'application/x-ole-storage'
                        ],

                        'docx' => [
                            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                            'application/zip',
                            'application/octet-stream'
                        ],

                        'ppt' => [
                            'application/vnd.ms-powerpoint',
                            'application/x-ole-storage'
                        ],

                        'pptx' => [
                            'application/vnd.openxmlformats-officedocument.presentationml.presentation',
                            'application/zip',
                            'application/octet-stream'
                        ],

                        'xls' => [
                            'application/vnd.ms-excel',
                            'application/x-ole-storage'
                        ],

                        'xlsx' => [
                            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                            'application/zip',
                            'application/octet-stream'
                        ],

                        'txt' => ['text/plain']
                    ];

                    if (
                        $mime_type === false ||
                        !in_array(
                            $mime_type,
                            $allowed_mime_types[$extension],
                            true
                        )
                    ) {
                        $error = "The file content does not match its file type.";
                    } else {

                        // Create upload directory if needed
                        $upload_directory = __DIR__
                            . "/../uploads/modules/";

                        if (
                            !is_dir($upload_directory) &&
                            !mkdir($upload_directory, 0755, true)
                        ) {
                            $error = "Could not create the upload folder.";
                        } elseif (!is_writable($upload_directory)) {
                            $error = "The upload folder is not writable.";
                        } else {

                            try {
                                // Generate a unique filename
                                $new_filename = bin2hex(random_bytes(16))
                                    . "." . $extension;

                                $uploaded_absolute_path =
                                    $upload_directory . $new_filename;

                                $attachment_path =
                                    "uploads/modules/" . $new_filename;

                                if (
                                    !move_uploaded_file(
                                        $file['tmp_name'],
                                        $uploaded_absolute_path
                                    )
                                ) {
                                    $error = "Failed to save the uploaded file.";
                                    $uploaded_absolute_path = null;
                                    $attachment_path = null;
                                }

                            } catch (Throwable $e) {
                                $error = "Could not generate a file name.";
                                $uploaded_absolute_path = null;
                                $attachment_path = null;
                            }
                        }
                    }
                }
            }
        }
    }

    // Insert module into database
    if ($error === '') {

        $stmt = $conn->prepare(
            "INSERT INTO modules
                (subject_id, title, description, attachment)
             VALUES (?, ?, ?, ?)"
        );

        $stmt->bind_param(
            "isss",
            $subject_id,
            $title,
            $description,
            $attachment_path
        );

        if ($stmt->execute()) {

            $stmt->close();

            echo "<script>
                alert('Module added successfully!');
                window.location = 'module_list.php?subject_id="
                    . $subject_id . "';
            </script>";

            exit();

        } else {

            // Remove uploaded file if database insert fails
            if (
                $uploaded_absolute_path !== null &&
                is_file($uploaded_absolute_path)
            ) {
                unlink($uploaded_absolute_path);
            }

            $error = "Error adding module. Please try again.";
            $stmt->close();
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Add Module</title>

    <link rel="stylesheet" href="../css/dashboard.css">

    <style>
        .form-box {
            background: white;
            padding: 25px;
            width: 100%;
            max-width: 700px;
            box-sizing: border-box;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
        }

        .subject-display {
            background: #eef4fb;
            padding: 15px;
            border-radius: 6px;
            margin-bottom: 20px;
        }

        .form-group {
            margin-bottom: 18px;
        }

        .form-group label {
            display: block;
            margin-bottom: 7px;
            font-weight: bold;
        }

        .form-group input,
        .form-group textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 6px;
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        .form-group textarea {
            height: 180px;
            resize: vertical;
        }

        .file-note {
            display: block;
            margin-top: 7px;
            color: #666;
            font-size: 13px;
            line-height: 1.5;
        }

        .error-message {
            background: #fff0f0;
            color: #a61b1b;
            border: 1px solid #f0caca;
            padding: 12px;
            border-radius: 6px;
            margin-bottom: 18px;
        }

        .save-button {
            background: #0b5394;
            color: white;
            border: none;
            padding: 11px 18px;
            border-radius: 6px;
            cursor: pointer;
        }

        .save-button:hover {
            background: #073763;
        }

        .back-button {
            display: inline-block;
            margin-bottom: 20px;
            padding: 10px 15px;
            background: #0b5394;
            color: white;
            text-decoration: none;
            border-radius: 6px;
        }

        .back-button:hover {
            background: #073763;
        }
    </style>

</head>

<body>

<div class="sidebar">

    <h2>School Portal</h2>

    <a href="dashboard.php">Dashboard</a>
    <a href="subjects.php">My Subjects</a>
    <a href="students.php">Students</a>
    <a href="grades.php">Grades</a>
    <a href="assignments.php">Assignments</a>
    <a href="announcements.php">Announcements</a>
    <a href="../logout.php">Logout</a>

</div>

<div class="main">

    <a
        href="module_list.php?subject_id=<?php echo $subject_id; ?>"
        class="back-button"
    >
        &larr; Back to Modules
    </a>

    <h1>Add Module</h1>

    <div class="form-box">

        <div class="subject-display">

            <strong>Subject:</strong>

            <?php
            echo htmlspecialchars(
                $subject['subject_code']
                . " - "
                . $subject['subject_name']
            );
            ?>

        </div>

        <?php if ($error !== '') { ?>
            <div class="error-message">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php } ?>

        <form method="POST" enctype="multipart/form-data">

            <input
                type="hidden"
                name="subject_id"
                value="<?php echo $subject_id; ?>"
            >

            <div class="form-group">

                <label for="title">Module Title</label>

                <input
                    type="text"
                    id="title"
                    name="title"
                    placeholder="Enter module title"
                    value="<?php echo htmlspecialchars($_POST['title'] ?? ''); ?>"
                    required
                >

            </div>

            <div class="form-group">

                <label for="description">Description</label>

                <textarea
                    id="description"
                    name="description"
                    placeholder="Enter module description or lesson content"
                    required
                ><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>

            </div>

            <div class="form-group">

                <label for="attachment">Module File (Optional)</label>

                <input
                    type="file"
                    id="attachment"
                    name="attachment"
                    accept=".pdf,.jpg,.jpeg,.png,.gif,.webp,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.txt"
                >

                <small class="file-note">
                    Accepted formats: PDF, JPG, PNG, GIF, WEBP,
                    Word, PowerPoint, Excel, and TXT.
                    Maximum file size: 10 MB.
                </small>

            </div>

            <button
                type="submit"
                name="save"
                class="save-button"
            >
                Add Module
            </button>

        </form>

    </div>

</div>

</body>
</html>
```