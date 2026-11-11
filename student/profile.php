<?php

session_start();

include("../config.php");

if (
    !isset($_SESSION['user_id']) ||
    $_SESSION['role'] != "student"
) {
    header("Location: ../index.php");
    exit();
}

$user_id = $_SESSION['user_id'];

/*
   Get student information
*/

$stmt = $conn->prepare(
    "SELECT *
     FROM students
     WHERE user_id = ?"
);

$stmt->bind_param("i", $user_id);
$stmt->execute();

$student = $stmt->get_result()->fetch_assoc();

$stmt->close();

if (!$student) {
    die("Student account not found.");
}

/*
   Get username from users table
*/

$stmt = $conn->prepare(
    "SELECT username
     FROM users
     WHERE id = ?"
);

$stmt->bind_param("i", $user_id);
$stmt->execute();

$user = $stmt->get_result()->fetch_assoc();

$stmt->close();

$fullname = $student['fullname'] ?? '';
$username = $user['username'] ?? 'N/A';
$email = $student['email'] ?? '';
$course = $student['course'] ?? '';
$year_level = $student['year_level'] ?? '';

/*
   Gender is displayed only if the column exists
   in the retrieved student record.
*/

$gender = $student['gender'] ?? 'Not provided';

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Profile</title>

    <link rel="stylesheet" href="../css/dashboard.css">

    <style>
        .profile-card {
            background: #ffffff;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 3px 12px rgba(0, 0, 0, 0.08);
            max-width: 900px;
        }

        .profile-header {
            display: flex;
            align-items: center;
            gap: 20px;
            margin: 25px 0;
        }

        .profile-avatar {
            width: 75px;
            height: 75px;
            border-radius: 50%;
            background: #0b5394;
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 30px;
            font-weight: bold;
            flex-shrink: 0;
        }

        .profile-info h2 {
            margin: 0 0 10px;
        }

        .profile-info p {
            margin: 6px 0;
            color: #555;
        }

        .profile-card hr {
            border: 0;
            border-top: 1px solid #e5e7eb;
            margin: 30px 0;
        }

        .profile-card h2.section-title {
            color: #0b5394;
            margin-bottom: 20px;
        }

        .personal-info-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 20px;
        }

        .info-item label {
            display: block;
            font-weight: bold;
            margin-bottom: 8px;
            color: #444;
        }

        .info-value {
            padding: 12px 14px;
            background: #f5f8fc;
            border: 1px solid #dce4ee;
            border-radius: 6px;
            min-height: 20px;
            overflow-wrap: anywhere;
        }

        .profile-card form label {
            display: block;
            font-weight: bold;
            margin: 15px 0 8px;
        }

        .profile-card form input {
            width: 100%;
            box-sizing: border-box;
            padding: 12px;
            border: 1px solid #ccd6e0;
            border-radius: 6px;
            font-size: 14px;
        }

        .profile-card form input:focus {
            outline: none;
            border-color: #0b5394;
        }

        .profile-card button {
            margin-top: 20px;
            padding: 12px 20px;
            background: #0b5394;
            color: white;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            font-size: 14px;
        }

        .profile-card button:hover {
            background: #073763;
        }

        .success-message {
            background: #e6f4ea;
            color: #216e39;
            padding: 12px;
            border-radius: 6px;
            margin: 15px 0;
        }

        .error-message {
            background: #fdeaea;
            color: #a61b1b;
            padding: 12px;
            border-radius: 6px;
            margin: 15px 0;
        }

        @media (max-width: 650px) {
            .personal-info-grid {
                grid-template-columns: 1fr;
            }

            .profile-header {
                align-items: flex-start;
            }

            .profile-card {
                padding: 20px;
            }
        }
    </style>
</head>

<body>

<div class="sidebar">

    <h2>Student Panel</h2>

    <a href="dashboard.php">Dashboard</a>
    <a href="grades.php">My Grades</a>
    <a href="subjects.php">My Subjects</a>
    <a href="assignments.php">Assignments</a>
    <a href="announcements.php">Announcements</a>
    <a href="attendance.php">Attendance</a>
    <a href="profile.php">My Profile</a>
    <a href="../logout.php">Logout</a>

</div>

<div class="main">

    <div class="profile-card">

        <h1>My Profile</h1>

        <?php if (isset($_GET['password'])): ?>
            <div class="success-message">
                Password changed successfully!
            </div>
        <?php endif; ?>

        <?php if (isset($_GET['error'])): ?>

            <?php if ($_GET['error'] == "current"): ?>
                <div class="error-message">
                    Current password is incorrect.
                </div>
            <?php elseif ($_GET['error'] == "match"): ?>
                <div class="error-message">
                    New passwords do not match.
                </div>
            <?php elseif ($_GET['error'] == "empty"): ?>
                <div class="error-message">
                    Please complete all password fields.
                </div>
            <?php endif; ?>

        <?php endif; ?>

        <div class="profile-header">

            <div class="profile-avatar">
                <?php
                echo htmlspecialchars(
                    strtoupper(substr($fullname, 0, 1))
                );
                ?>
            </div>

            <div class="profile-info">

                <h2>
                    <?php echo htmlspecialchars($fullname); ?>
                </h2>

                <p>
                    <strong>Student ID:</strong>
                    <?php echo htmlspecialchars((string) $student['student_id']); ?>
                </p>

                <p>
                    <strong>Username:</strong>
                    <?php echo htmlspecialchars($username); ?>
                </p>

                <p>
                    <strong>Role:</strong> Student
                </p>

            </div>

        </div>

        <hr>

        <h2 class="section-title">Personal Information</h2>

        <div class="personal-info-grid">

            <div class="info-item">
                <label>Full Name</label>
                <div class="info-value">
                    <?php echo htmlspecialchars($fullname ?: 'Not provided'); ?>
                </div>
            </div>

            <div class="info-item">
                <label>Email</label>
                <div class="info-value">
                    <?php echo htmlspecialchars($email ?: 'Not provided'); ?>
                </div>
            </div>

            <div class="info-item">
                <label>Course</label>
                <div class="info-value">
                    <?php echo htmlspecialchars($course ?: 'Not assigned'); ?>
                </div>
            </div>

            <div class="info-item">
                <label>Year Level</label>
                <div class="info-value">
                    <?php echo htmlspecialchars($year_level ?: 'Not assigned'); ?>
                </div>
            </div>

            <div class="info-item">
                <label>Gender</label>
                <div class="info-value">
                    <?php echo htmlspecialchars($gender); ?>
                </div>
            </div>

        </div>

        <hr>

        <h2 class="section-title">Account Security</h2>

        <form action="change_password.php" method="POST">

            <label for="current_password">Current Password</label>
            <input
                type="password"
                id="current_password"
                name="current_password"
                autocomplete="current-password"
                required
            >

            <label for="new_password">New Password</label>
            <input
                type="password"
                id="new_password"
                name="new_password"
                autocomplete="new-password"
                required
            >

            <label for="confirm_password">Confirm New Password</label>
            <input
                type="password"
                id="confirm_password"
                name="confirm_password"
                autocomplete="new-password"
                required
            >

            <button type="submit">
                Change Password
            </button>

        </form>

    </div>

</div>

</body>
</html>