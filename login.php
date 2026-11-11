<?php

session_start();

include("config.php");

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $username = $_POST['username'];
    $password = $_POST['password'];

    $stmt = $conn->prepare(
        "SELECT id, username, password, role
         FROM users
         WHERE username = ?"
    );

    $stmt->bind_param("s", $username);
    $stmt->execute();

    $result = $stmt->get_result();

    if ($result->num_rows == 1) {

        $user = $result->fetch_assoc();

        // Check password
        if ($password === $user['password']) {

            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];

            // ADMIN
            if ($user['role'] == "admin") {

                header("Location: teacher/dashboard.php");
                exit();

            }

            // TEACHER
            elseif ($user['role'] == "teacher") {

                header("Location: instructor/dashboard.php");
                exit();

            }

            // STUDENT
            elseif ($user['role'] == "student") {

                header("Location: student/dashboard.php");
                exit();

            }

            // Unknown role
            else {

                echo "Invalid account role.";
                exit();

            }

        } else {

            header("Location: index.php?error=wrong_password");
            exit();

        }

    } else {

        header("Location: index.php?error=username_not_found");
        exit();

    }

} else {

    header("Location: index.php");
    exit();

}

?>