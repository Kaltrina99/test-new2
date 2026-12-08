<?php

session_start();
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit();
}

if (isset($_POST['register'])) {

    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $plain_password = $_POST['password'] ?? '';
    $name_length = preg_match_all('/./us', $name);

    if ($name === '' || $email === '' || $plain_password === '' || $name_length === false || $name_length > 120 || strlen($email) > 190) {
        $_SESSION['register_error'] = 'Please complete all fields and check that your name and email are within the allowed lengths.';
        $_SESSION['active_form'] = 'register';
        header("Location: index.php");
        exit();
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['register_error'] = 'Please enter a valid email address.';
        $_SESSION['active_form'] = 'register';
        header("Location: index.php");
        exit();
    }

    $password = password_hash($plain_password, PASSWORD_DEFAULT);

    $role = "user";

    $checkEmail = $conn->prepare("SELECT email FROM users WHERE email = ? LIMIT 1");
    $checkEmail->bind_param("s", $email);
    $checkEmail->execute();
    $email_result = $checkEmail->get_result();

    if($email_result->num_rows > 0) {

        $_SESSION['register_error'] = 'Email is already registered!';
        $_SESSION['active_form'] = 'register';

    } else {
        $insert = $conn->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)");
        $insert->bind_param("ssss", $name, $email, $password, $role);
        $insert->execute();
        $insert->close();

        // 🔥 FIX: pas register ktheje në login form
        $_SESSION['active_form'] = 'login';
    }

    $checkEmail->close();

    header("Location: index.php");
    exit();
}

if(isset($_POST['login'])) {

    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $_SESSION['login_error'] = 'Email and password are required.';
        $_SESSION['active_form'] = 'login';
        header("Location: index.php");
        exit();
    }

    $stmt = $conn->prepare("SELECT id, name, email, password, role, is_active FROM users WHERE email = ? LIMIT 1");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if($result->num_rows > 0) {

        $user = $result->fetch_assoc();

        if (password_verify($password, $user['password']) && (int)$user['is_active'] === 1) {
            session_regenerate_id(true);

            $_SESSION['name'] = $user['name'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['role'] = $user['role'];

            // 🔥 FIX: gjithmonë login state
            $_SESSION['active_form'] = 'login';

            if ($user['role'] === 'admin') {
                header("Location: admin_page.php");
            } else {
                header("Location: user_page.php");
            }
            exit();
        }
    }

    $stmt->close();

    $_SESSION['login_error'] = 'Incorrect email or password';
    $_SESSION['active_form'] = 'login';

    header("Location: index.php");
    exit();
}

header('Location: index.php');
exit();
