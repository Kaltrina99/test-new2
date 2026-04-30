<?php
session_start();

if (isset($_SESSION['email'], $_SESSION['role'])) {
    if ($_SESSION['role'] === 'admin') {
        header('Location: admin_page.php');
    } else {
        header('Location: user_page.php');
    }
    exit();
}

$errors = [
    'login' => $_SESSION['login_error'] ?? '',
    'register' => $_SESSION['register_error'] ?? ''
];

$activeForm = $_SESSION['active_form'] ?? 'login';

session_unset();

function showError($error) {
    return !empty($error) ? "<p class='error_message'>$error</p>" : '';
}

function isActiveForm($formName, $activeForm) {
    return $formName === $activeForm ? 'active' : '';
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
<meta charset="UTF-8">
<title>BML Cars Login</title>
<link rel="stylesheet" href="css/style.css">
</head>

<body class="auth-body">

<div class="container">

    <!-- LOGIN -->
    <div class="form-box <?=isActiveForm('login', $activeForm); ?>" id="login-form">

        <form action="login_register.php" method="post">

            <?= showError($errors['login']); ?>

            <h2>Login</h2>

            <input type="email" name="email" placeholder="Email" required autofocus>

            <input type="password" name="password" placeholder="Password" required>

            <button type="submit" name="login">Login</button>

            <p>
                Don't have account?
                <a href="#" onclick="showForm('register-form')">Register</a>
            </p>

        </form>

    </div>

    <!-- REGISTER -->
    <div class="form-box <?=isActiveForm('register', $activeForm); ?>" id="register-form">

        <form action="login_register.php" method="post">

            <?= showError($errors['register']); ?>

            <h2>Register</h2>

            <input type="text" name="name" placeholder="Name" required>

            <input type="email" name="email" placeholder="Email" required>

            <input type="password" name="password" placeholder="Password" required>

            <button type="submit" name="register">Register</button>

            <p>
                Already have account?
                <a href="#" onclick="showForm('login-form')">Login</a>
            </p>

        </form>

    </div>

</div>



<script src="js/script.js"></script>

</body>
</html>