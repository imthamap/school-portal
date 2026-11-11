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

/* Get teacher ID */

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

/*
   Get announcements for subjects
   assigned to this teacher.
*/

$stmt = $conn->prepare(
    "SELECT
        announcements.announcement_id,
        announcements.title,
        announcements.message,
        announcements.date_posted,
        subjects.subject_code,
        subjects.subject_name

     FROM announcements

     INNER JOIN teacher_subjects
        ON announcements.subject_id = teacher_subjects.subject_id

     INNER JOIN subjects
        ON announcements.subject_id = subjects.subject_id

     WHERE teacher_subjects.teacher_id = ?

     ORDER BY announcements.date_posted DESC"
);

$stmt->bind_param("i", $teacher_id);
$stmt->execute();

$result = $stmt->get_result();

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Announcements</title>

    <link rel="stylesheet" href="../css/dashboard.css">

    <style>
        /* Main announcement heading */

        .announcement-heading {
            max-width: 1100px;
            width: 100%;
            box-sizing: border-box;
            margin: 0 auto 35px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 18px;
        }

        .announcement-heading h1 {
            margin: 0 0 10px;
            font-size: 32px;
            color: #1e293b;
        }

        .announcement-subtitle {
            margin: 0;
            color: #64748b;
            font-size: 15px;
            line-height: 1.6;
        }

        /* New announcement button */

        .button-add {
            display: inline-block;
            background: #0b5394;
            color: #ffffff;
            padding: 13px 20px;
            border-radius: 6px;
            text-decoration: none;
            font-size: 15px;
            font-weight: 600;
            white-space: nowrap;
            transition: background 0.2s ease;
        }

        .button-add:hover {
            background: #073763;
        }

        /* Centered announcement list */

        .announcement-list {
            max-width: 1000px;
            width: 100%;
            box-sizing: border-box;
            margin: 0 auto;
            display: grid;
            grid-template-columns: 1fr;
            gap: 25px;
        }

        /* Announcement card */

        .announcement-card {
            position: relative;
            width: 100%;
            box-sizing: border-box;
            background: #ffffff;
            border: 1px solid #e1e8f0;
            border-radius: 12px;
            padding: 35px;
            box-shadow: 0 4px 14px rgba(0, 0, 0, 0.06);
            overflow-wrap: anywhere;
        }

        .announcement-card::before {
            content: "";
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 5px;
            background: #0b5394;
            border-radius: 12px 12px 0 0;
        }

        /* Announcement title */

        .announcement-title {
            font-size: 28px;
            color: #1e293b;
            margin: 5px 0 20px;
            line-height: 1.4;
            overflow-wrap: anywhere;
        }

        /* Subject label */

        .subject-label {
            display: inline-block;
            background: #eaf2fb;
            color: #0b5394;
            padding: 10px 15px;
            border-radius: 6px;
            font-size: 14px;
            font-weight: 600;
            line-height: 1.5;
        }

        /* Announcement message */

        .announcement-message {
            color: #475569;
            line-height: 1.9;
            font-size: 17px;
            margin: 28px 0;
            white-space: normal;
            overflow-wrap: anywhere;
        }

        /* Posting date */

        .announcement-footer {
            border-top: 1px solid #edf0f4;
            padding-top: 20px;
            margin-top: 25px;
            color: #64748b;
            font-size: 14px;
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 8px;
        }

        /* Empty announcement state */

        .empty-state {
            max-width: 900px;
            width: 100%;
            box-sizing: border-box;
            margin: 0 auto;
            background: #ffffff;
            border: 1px dashed #cbd5e1;
            border-radius: 12px;
            padding: 60px 30px;
            text-align: center;
        }

        .empty-state h2 {
            color: #334155;
            font-size: 22px;
            margin: 0 0 12px;
        }

        .empty-state p {
            color: #64748b;
            font-size: 15px;
            line-height: 1.7;
            margin: 0;
        }

        /* Responsive layout */

        @media (max-width: 900px) {
            .announcement-heading,
            .announcement-list,
            .empty-state {
                max-width: 100%;
            }

            .announcement-card {
                padding: 28px;
            }
        }

        @media (max-width: 600px) {
            .announcement-heading {
                align-items: flex-start;
                flex-direction: column;
            }

            .announcement-heading h1 {
                font-size: 26px;
            }

            .announcement-card {
                padding: 22px;
            }

            .announcement-title {
                font-size: 23px;
            }

            .announcement-message {
                font-size: 15px;
            }

            .empty-state {
                padding: 40px 20px;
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

    <div class="announcement-heading">

        <div>
            <h1>My Announcements</h1>

            <p class="announcement-subtitle">
                View announcements for your assigned subjects.
            </p>
        </div>

        <a href="add_announcement.php" class="button-add">
            + New Announcement
        </a>

    </div>

    <?php if ($result->num_rows > 0): ?>

        <div class="announcement-list">

            <?php while ($row = $result->fetch_assoc()): ?>

                <article class="announcement-card">

                    <h2 class="announcement-title">
                        <?php echo htmlspecialchars($row['title']); ?>
                    </h2>

                    <div class="subject-label">
                        <?php
                        echo htmlspecialchars(
                            $row['subject_code'] . ' - ' . $row['subject_name']
                        );
                        ?>
                    </div>

                    <div class="announcement-message"><?php
                        echo nl2br(htmlspecialchars($row['message']));
                    ?></div>

                    <div class="announcement-footer">

                        <span>Posted:</span>

                        <time datetime="<?php echo htmlspecialchars($row['date_posted']); ?>">
                            <?php
                            $timestamp = strtotime($row['date_posted']);

                            echo $timestamp !== false
                                ? date("M j, Y \\a\\t g:i A", $timestamp)
                                : htmlspecialchars($row['date_posted']);
                            ?>
                        </time>

                    </div>

                </article>

            <?php endwhile; ?>

        </div>

    <?php else: ?>

        <div class="empty-state">

            <h2>No announcements yet</h2>

            <p>
                You haven't posted any announcements for your assigned
                subjects. Click New Announcement to create one.
            </p>

        </div>

    <?php endif; ?>

    <?php
    $stmt->close();
    ?>

</div>

</body>
</html>