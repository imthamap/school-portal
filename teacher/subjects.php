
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

// Get subjects from the database
$sql = "SELECT subject_id, subject_code, subject_name
        FROM subjects
        ORDER BY subject_code ASC";

$result = $conn->query($sql);

if (!$result) {
    die("Error loading subjects: " . htmlspecialchars($conn->error));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Subject Management</title>

    <link rel="stylesheet" href="../css/dashboard.css">

    <style>
        .add-subject-btn {
            display: inline-block;
            padding: 10px 16px;
            margin-bottom: 20px;
            background: #0b5394;
            color: white;
            text-decoration: none;
            border-radius: 5px;
        }

        .add-subject-btn:hover {
            background: #073763;
        }

        .table-container {
            width: 100%;
            overflow-x: auto;
            background: white;
            border-radius: 8px;
        }

        .subject-table {
            width: 100%;
            border-collapse: collapse;
            background: white;
        }

        .subject-table th,
        .subject-table td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }

        .subject-table th {
            background: #0b5394;
            color: white;
        }

        .subject-table tr:hover {
            background: #f2f6fa;
        }

        .subject-table a {
            color: #0b5394;
            text-decoration: none;
            font-weight: bold;
        }

        .subject-table a:hover {
            text-decoration: underline;
        }

        .empty-message {
            text-align: center;
            padding: 20px;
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

    <h1>Subject Management</h1>
    <p>View and manage the subjects offered in your school.</p>

    <a href="add_subject.php" class="add-subject-btn">
        + Add Subject
    </a>

    <div class="table-container">
        <table class="subject-table">
            <thead>
                <tr>
                    <th>Subject Code</th>
                    <th>Subject Name</th>
                    <th>Action</th>
                </tr>
            </thead>

            <tbody>
                <?php if ($result->num_rows > 0) { ?>

                    <?php while ($row = $result->fetch_assoc()) { ?>
                        <tr>
                            <td>
                                <?php echo htmlspecialchars($row['subject_code']); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($row['subject_name']); ?>
                            </td>

                            <td>
                                <a href="edit_subject.php?id=<?php echo (int)$row['subject_id']; ?>">
                                    Edit
                                </a>

                                |

                                <a
                                    href="delete_subject.php?id=<?php echo (int)$row['subject_id']; ?>"
                                    onclick="return confirm('Are you sure you want to delete this subject?');"
                                >
                                    Delete
                                </a>
                            </td>
                        </tr>
                    <?php } ?>

                <?php } else { ?>

                    <tr>
                        <td colspan="3" class="empty-message">
                            No subjects found. Click Add Subject to create one.
                        </td>
                    </tr>

                <?php } ?>
            </tbody>
        </table>
    </div>

</div>

</body>
</html>
