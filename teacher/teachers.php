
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

// Get teachers and their assigned subjects
$sql = "SELECT
            teachers.teacher_id,
            teachers.fullname,
            users.username,
            GROUP_CONCAT(
                DISTINCT CONCAT(
                    subjects.subject_code,
                    ' - ',
                    subjects.subject_name
                )
                ORDER BY subjects.subject_code ASC
                SEPARATOR '|||'
            ) AS assigned_subjects
        FROM teachers
        INNER JOIN users
            ON teachers.user_id = users.id
        LEFT JOIN teacher_subjects
            ON teachers.teacher_id = teacher_subjects.teacher_id
        LEFT JOIN subjects
            ON teacher_subjects.subject_id = subjects.subject_id
        GROUP BY
            teachers.teacher_id,
            teachers.fullname,
            users.username
        ORDER BY teachers.fullname ASC";

$result = $conn->query($sql);

if (!$result) {
    die("Error loading teachers: " . htmlspecialchars($conn->error));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Teacher Management</title>

    <link rel="stylesheet" href="../css/dashboard.css">

    <style>
        .add-teacher-btn {
            display: inline-block;
            padding: 10px 16px;
            margin-bottom: 20px;
            background: #0b5394;
            color: white;
            text-decoration: none;
            border-radius: 5px;
        }

        .add-teacher-btn:hover {
            background: #073763;
        }

        .table-container {
            width: 100%;
            overflow-x: auto;
            background: white;
            border-radius: 8px;
        }

        .teacher-table {
            width: 100%;
            border-collapse: collapse;
            background: white;
        }

        .teacher-table th,
        .teacher-table td {
            padding: 12px;
            text-align: left;
            vertical-align: top;
            border-bottom: 1px solid #ddd;
        }

        .teacher-table th {
            background: #0b5394;
            color: white;
            white-space: nowrap;
        }

        .teacher-table tr:hover {
            background: #f2f6fa;
        }

        .teacher-table a {
            color: #0b5394;
            text-decoration: none;
            font-weight: bold;
            white-space: nowrap;
        }

        .teacher-table a:hover {
            text-decoration: underline;
        }

        .subject-list {
            line-height: 1.8;
        }

        .empty-message {
            text-align: center;
            padding: 20px;
        }

        .no-subjects {
            color: #777;
            font-style: italic;
        }

        .actions {
            white-space: nowrap;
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

    <h1>Teacher Management</h1>
    <p>View teachers and manage their assigned subjects.</p>

    <a href="add_teacher.php" class="add-teacher-btn">
        + Add Teacher
    </a>

    <div class="table-container">
        <table class="teacher-table">
            <thead>
                <tr>
                    <th>Full Name</th>
                    <th>Username</th>
                    <th>Assigned Subjects</th>
                    <th>Action</th>
                </tr>
            </thead>

            <tbody>
                <?php if ($result->num_rows > 0) { ?>

                    <?php while ($row = $result->fetch_assoc()) { ?>
                        <tr>
                            <td>
                                <?php echo htmlspecialchars($row['fullname']); ?>
                            </td>

                            <td>
                                <?php echo htmlspecialchars($row['username']); ?>
                            </td>

                            <td>
                                <?php
                                if (!empty($row['assigned_subjects'])) {
                                    $subjects = explode(
                                        '|||',
                                        $row['assigned_subjects']
                                    );

                                    echo '<div class="subject-list">';

                                    foreach ($subjects as $subject) {
                                        echo htmlspecialchars($subject) . '<br>';
                                    }

                                    echo '</div>';
                                } else {
                                    echo '<span class="no-subjects">No subjects assigned</span>';
                                }
                                ?>
                            </td>

                            <td class="actions">
                                <a href="assign_subject.php?id=<?php echo (int)$row['teacher_id']; ?>">
                                    Assign Subject
                                </a>
                                |
                                <a href="edit_teacher.php?id=<?php echo (int)$row['teacher_id']; ?>">
                                    Edit
                                </a>
                                |
                                <a
                                    href="delete_teacher.php?id=<?php echo (int)$row['teacher_id']; ?>"
                                    onclick="return confirm('Are you sure you want to delete this teacher?');"
                                >
                                    Delete
                                </a>
                            </td>
                        </tr>
                    <?php } ?>

                <?php } else { ?>

                    <tr>
                        <td colspan="4" class="empty-message">
                            No teachers found. Click Add Teacher to register a teacher.
                        </td>
                    </tr>

                <?php } ?>
            </tbody>
        </table>
    </div>

</div>

</body>
</html>
