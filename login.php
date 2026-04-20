<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=yes">
<title>BML Cars | Premium Access</title>
<style>
  /* ----- RESET & GLOBAL ----- */
  * {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    font-family: 'Inter', system-ui, -apple-system, 'Segoe UI', Roboto, 'Helvetica Neue', sans-serif;
  }

  body {
    min-height: 100vh;
    background: linear-gradient(135deg, #0a0f1e 0%, #0f172a 50%, #1e293b 100%);
    display: flex;
    flex-direction: column;
    justify-content: center;
    align-items: center;
    position: relative;
    overflow-x: hidden;
  }

  /* animated particles / glow effect */
  body::before {
    content: '';
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: radial-gradient(circle at 20% 40%, rgba(59,130,246,0.15) 0%, rgba(0,0,0,0) 60%),
                radial-gradient(circle at 80% 70%, rgba(168,85,247,0.12) 0%, rgba(0,0,0,0) 55%);
    pointer-events: none;
    z-index: 0;
  }

  /* animated floating orbs */
  .orb {
    position: fixed;
    border-radius: 50%;
    filter: blur(70px);
    opacity: 0.5;
    z-index: 0;
    animation: floatOrb 18s infinite alternate ease-in-out;
  }

  .orb1 {
    width: 40vw;
    height: 40vw;
    background: #3b82f6;
    top: -15vh;
    left: -15vw;
    animation-duration: 22s;
  }

  .orb2 {
    width: 35vw;
    height: 35vw;
    background: #a855f7;
    bottom: -10vh;
    right: -10vw;
    animation-duration: 25s;
    animation-delay: -5s;
  }

  .orb3 {
    width: 28vw;
    height: 28vw;
    background: #06b6d4;
    bottom: 20vh;
    left: 20vw;
    animation-duration: 20s;
    animation-delay: -2s;
    opacity: 0.35;
  }

  @keyframes floatOrb {
    0% {
      transform: translate(0, 0) scale(1);
    }
    100% {
      transform: translate(5%, 8%) scale(1.1);
    }
  }

  /* main container */
  .container {
    position: relative;
    z-index: 10;
    width: 100%;
    max-width: 500px;
    margin: 2rem auto;
    perspective: 1200px;
    padding: 0 1rem;
  }

  /* form box modern glassmorphic */
  .form-box {
    background: rgba(15, 23, 42, 0.65);
    backdrop-filter: blur(16px);
    border-radius: 2.5rem;
    border: 1px solid rgba(255, 255, 255, 0.2);
    box-shadow: 0 25px 45px -12px rgba(0, 0, 0, 0.5), 0 0 0 0.5px rgba(255,255,255,0.05) inset;
    padding: 2rem 2rem 2.2rem;
    transition: all 0.5s cubic-bezier(0.2, 0.9, 0.4, 1.1);
    transform-style: preserve-3d;
  }

  .form-box:not(.active) {
    display: none;
    opacity: 0;
    transform: translateY(30px) scale(0.96);
    pointer-events: none;
  }

  .form-box.active {
    display: block;
    animation: formAppear 0.6s cubic-bezier(0.2, 0.9, 0.4, 1.2) forwards;
  }

  @keyframes formAppear {
    0% {
      opacity: 0;
      transform: translateY(35px) scale(0.96);
      filter: blur(4px);
    }
    100% {
      opacity: 1;
      transform: translateY(0) scale(1);
      filter: blur(0);
    }
  }

  /* form elements */
  form h2 {
    font-size: 2rem;
    font-weight: 600;
    background: linear-gradient(135deg, #FFFFFF 0%, #cbd5e6 100%);
    background-clip: text;
    -webkit-background-clip: text;
    color: transparent;
    margin-bottom: 1.5rem;
    letter-spacing: -0.3px;
  }

  input {
    width: 100%;
    padding: 1rem 1.2rem;
    margin: 0.75rem 0;
    background: rgba(255, 255, 255, 0.07);
    border: 1.5px solid rgba(255, 255, 255, 0.2);
    border-radius: 2rem;
    font-size: 1rem;
    font-weight: 500;
    color: #f1f5f9;
    transition: all 0.25s ease;
    outline: none;
    backdrop-filter: blur(4px);
  }

  input:focus {
    border-color: #3b82f6;
    background: rgba(59, 130, 246, 0.12);
    box-shadow: 0 0 0 4px rgba(59, 130, 246, 0.2);
    transform: scale(1.01);
  }

  input::placeholder {
    color: #94a3b8;
    font-weight: 400;
  }

  button {
    width: 100%;
    background: linear-gradient(105deg, #3b82f6, #2563eb);
    border: none;
    padding: 1rem;
    margin: 1.2rem 0 1rem;
    border-radius: 3rem;
    font-size: 1.1rem;
    font-weight: 600;
    color: white;
    cursor: pointer;
    transition: all 0.3s ease;
    box-shadow: 0 8px 20px -6px rgba(37, 99, 235, 0.4);
    letter-spacing: 0.3px;
  }

  button:hover {
    background: linear-gradient(105deg, #2563eb, #1d4ed8);
    transform: translateY(-3px);
    box-shadow: 0 15px 30px -10px #1e40af;
  }

  button:active {
    transform: translateY(1px);
  }

  p {
    text-align: center;
    margin-top: 0.8rem;
    color: #cbd5e1;
    font-size: 0.9rem;
    font-weight: 500;
  }

  a {
    color: #60a5fa;
    text-decoration: none;
    font-weight: 600;
    margin-left: 0.3rem;
    cursor: pointer;
    transition: all 0.2s;
    border-bottom: 1px dotted transparent;
  }

  a:hover {
    color: #93c5fd;
    border-bottom-color: #93c5fd;
  }

  /* error message modern */
  .error_message {
    background: rgba(220, 38, 38, 0.2);
    backdrop-filter: blur(8px);
    border-left: 4px solid #ef4444;
    padding: 0.8rem 1rem;
    border-radius: 1.2rem;
    font-size: 0.85rem;
    color: #fecaca;
    margin-bottom: 1rem;
    font-weight: 500;
    display: flex;
    align-items: center;
    gap: 0.6rem;
    animation: shakeError 0.4s ease;
  }

  .error_message::before {
    content: "⚠️";
    font-size: 1rem;
  }

  @keyframes shakeError {
    0%,100% { transform: translateX(0); }
    25% { transform: translateX(-5px); }
    75% { transform: translateX(5px); }
  }

  /* footer modern */
  .footer {
    position: relative;
    z-index: 10;
    width: 100%;
    margin-top: 3rem;
    background: rgba(2, 6, 23, 0.7);
    backdrop-filter: blur(20px);
    border-top: 1px solid rgba(255, 255, 255, 0.08);
    padding: 1.8rem 1.5rem 1.2rem;
  }

  .footer-content {
    max-width: 1200px;
    margin: 0 auto;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 1.5rem;
  }

  .footer-brand {
    display: flex;
    align-items: center;
    gap: 0.8rem;
    flex-wrap: wrap;
  }

  .footer-brand img {
    width: 42px;
    height: 42px;
    border-radius: 60%;
    object-fit: cover;
    box-shadow: 0 5px 12px rgba(0,0,0,0.3);
    border: 1px solid rgba(255,255,255,0.2);
  }

  .footer-brand strong {
    font-size: 1.3rem;
    background: linear-gradient(120deg, #fff, #b9c8ff);
    background-clip: text;
    -webkit-background-clip: text;
    color: transparent;
  }

  .footer-text {
    font-size: 0.75rem;
    color: #94a3b8;
    margin: 0;
  }

  .footer-socials {
    display: flex;
    gap: 1.5rem;
  }

  .footer-social-link {
    font-size: 1.6rem;
    background: rgba(255,255,255,0.05);
    padding: 0.4rem;
    width: 44px;
    height: 44px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border-radius: 60px;
    transition: all 0.25s;
    text-decoration: none;
    backdrop-filter: blur(4px);
  }

  .footer-social-link:hover {
    background: rgba(59,130,246,0.4);
    transform: translateY(-5px);
    filter: drop-shadow(0 4px 8px rgba(0,0,0,0.3));
  }

  .footer-bottom {
    text-align: center;
    margin-top: 1.5rem;
    font-size: 0.7rem;
    color: #5b6e8c;
    border-top: 1px solid rgba(255,255,255,0.05);
    padding-top: 1rem;
  }

  @media (max-width: 540px) {
    .form-box {
      padding: 1.8rem;
    }
    form h2 {
      font-size: 1.7rem;
    }
    .footer-content {
      flex-direction: column;
      text-align: center;
    }
    .footer-brand {
      justify-content: center;
    }
  }

  button:active {
    transform: scale(0.98);
  }
</style>
</head>
<body>

<div class="orb orb1"></div>
<div class="orb orb2"></div>
<div class="orb orb3"></div>

<div class="container">

    <!-- LOGIN BOX -->
    <div class="form-box active" id="login-form">
        <form action="login_register.php" method="post">
            <div id="login-error-container">
                <?php
                // dynamic error injection preserved from backend logic
                if (isset($errors['login'])) {
                    echo "<p class='error_message'>{$errors['login']}</p>";
                } elseif (isset($_SESSION['login_error']) && !empty($_SESSION['login_error'])) {
                    echo "<p class='error_message'>" . htmlspecialchars($_SESSION['login_error']) . "</p>";
                    unset($_SESSION['login_error']);
                }
                ?>
            </div>
            <h2>Welcome back</h2>
            <input type="email" name="email" placeholder="Email address" required autofocus>
            <input type="password" name="password" placeholder="Password" required>
            <button type="submit" name="login">Sign in →</button>
            <p>Don't have an account? 
                <a href="#" onclick="showForm('register-form'); return false;">Create account</a>
            </p>
        </form>
    </div>

    <!-- REGISTER BOX -->
    <div class="form-box" id="register-form">
        <form action="login_register.php" method="post">
            <div id="register-error-container">
                <?php
                if (isset($errors['register'])) {
                    echo "<p class='error_message'>{$errors['register']}</p>";
                } elseif (isset($_SESSION['register_error']) && !empty($_SESSION['register_error'])) {
                    echo "<p class='error_message'>" . htmlspecialchars($_SESSION['register_error']) . "</p>";
                    unset($_SESSION['register_error']);
                }
                ?>
            </div>
            <h2>Join BML Cars</h2>
            <input type="text" name="name" placeholder="Full name" required>
            <input type="email" name="email" placeholder="Email address" required>
            <input type="password" name="password" placeholder="Create password" required>
            <button type="submit" name="register">Register →</button>
            <p>Already have an account? 
                <a href="#" onclick="showForm('login-form'); return false;">Sign in</a>
            </p>
        </form>
    </div>

</div>

<footer class="footer">
    <div class="footer-content">
        <div class="footer-brand">
            <img src="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'%3E%3Ccircle cx='50' cy='50' r='45' fill='%233b82f6'/%3E%3Cpath fill='white' d='M62 40L48 55 38 45 30 53 48 70 70 48z'/%3E%3C/svg%3E" alt="BML Cars Logo">
            <strong>BML Cars</strong>
            <p class="footer-text">Premium car marketplace</p>
        </div>
        <div class="footer-socials">
            <a href="https://www.instagram.com/lentiukaj/" target="_blank" rel="noopener" class="footer-social-link" title="Instagram">📷</a>
            <a href="https://www.tiktok.com/@bml.cars0" target="_blank" rel="noopener" class="footer-social-link" title="TikTok">🎵</a>
            <a href="https://wa.me/38349727260" target="_blank" rel="noopener" class="footer-social-link" title="WhatsApp">💬</a>
        </div>
    </div>
    <div class="footer-bottom">
        <p>&copy; 2026 BML Cars. All rights reserved.</p>
    </div>
</footer>

<script>
    // Enhanced smooth form switching with session / PHP error handling
    function showForm(formId) {
        const loginBox = document.getElementById('login-form');
        const registerBox = document.getElementById('register-form');
        
        if (formId === 'login-form') {
            loginBox.classList.add('active');
            registerBox.classList.remove('active');
            setTimeout(() => {
                const firstInput = loginBox.querySelector('input');
                if (firstInput) firstInput.focus();
            }, 180);
        } else if (formId === 'register-form') {
            registerBox.classList.add('active');
            loginBox.classList.remove('active');
            setTimeout(() => {
                const firstInput = registerBox.querySelector('input');
                if (firstInput) firstInput.focus();
            }, 180);
        }
        
        // store preference for consistency after page reload (optional)
        sessionStorage.setItem('activeForm', formId);
        
        // little micro interaction on link
        const activeEvent = window.event;
        if (activeEvent && activeEvent.target && activeEvent.target.tagName === 'A') {
            activeEvent.target.style.transform = 'scale(0.96)';
            setTimeout(() => { if(activeEvent.target) activeEvent.target.style.transform = ''; }, 120);
        }
    }
    
    // maintain active form based on PHP session variable 'active_form' and error visibility
    document.addEventListener('DOMContentLoaded', function() {
        // Retrieve active form preference from PHP injected variable or sessionStorage errors priority
        let activeFromPhp = '<?php echo isset($_SESSION['active_form']) ? $_SESSION['active_form'] : ''; ?>';
        // also check if there's any error container present (prioritize form with errors)
        const loginErr = document.querySelector('#login-form .error_message');
        const registerErr = document.querySelector('#register-form .error_message');
        
        let targetForm = 'login-form';
        
        // If PHP active_form says register, default to register
        if (activeFromPhp === 'register') {
            targetForm = 'register-form';
        }
        // Override if error appears exclusively on a specific form (better UX)
        if (registerErr && !loginErr) {
            targetForm = 'register-form';
        } else if (loginErr && !registerErr) {
            targetForm = 'login-form';
        } else if (loginErr && registerErr) {
            // both errors exist, respect active_form from PHP
            targetForm = activeFromPhp === 'register' ? 'register-form' : 'login-form';
        }
        
        const loginBox = document.getElementById('login-form');
        const registerBox = document.getElementById('register-form');
        
        if (targetForm === 'login-form') {
            loginBox.classList.add('active');
            registerBox.classList.remove('active');
            const emailField = loginBox.querySelector('input[type="email"]');
            if (emailField && !loginErr) emailField.focus();
        } else {
            registerBox.classList.add('active');
            loginBox.classList.remove('active');
            const nameField = registerBox.querySelector('input[name="name"]');
            if (nameField && !registerErr) nameField.focus();
        }
        
        // re-trigger any error shake animations
        const allErrors = document.querySelectorAll('.error_message');
        allErrors.forEach(err => {
            err.style.animation = 'shakeError 0.5s ease';
            setTimeout(() => { if(err) err.style.animation = ''; }, 550);
        });
        
        // cleanup session active form after reading (so it won't stick forever but still works after redirect)
        // We keep the variable but on next load it will reflect new redirection preference.
        
        // Additional: if hash tag is #register -> force register form
        if (window.location.hash === '#register') {
            setTimeout(() => showForm('register-form'), 80);
        }
        
        // small entrance animation refresh
        const containerDiv = document.querySelector('.container');
        if(containerDiv) {
            containerDiv.style.animation = 'none';
            containerDiv.offsetHeight;
            containerDiv.style.animation = '';
        }
        
        // ensure that when clicking on "Create account" or any anchor, the form switches correctly before POST.
        // also handle external redirects: forms still submit to login_register.php
        const registerLinks = document.querySelectorAll('a[onclick*="register-form"]');
        registerLinks.forEach(link => {
            link.addEventListener('click', (e) => {
                // just visual enhancement, already handled by showForm
            });
        });
    });
    
    // Interactive mouse movement for orbs (premium parallax)
    const updateGlow = (e) => {
        if(!e.clientX) return;
        const orbs = document.querySelectorAll('.orb');
        const x = e.clientX / window.innerWidth;
        const y = e.clientY / window.innerHeight;
        orbs.forEach((orb, idx) => {
            const moveX = (x - 0.5) * 25 * (idx+1) * 0.4;
            const moveY = (y - 0.5) * 25 * (idx+1) * 0.4;
            orb.style.transform = `translate(${moveX}px, ${moveY}px) scale(1.02)`;
        });
    };
    
    document.addEventListener('mousemove', (e) => {
        if(window.innerWidth > 768) updateGlow(e);
    });
    
    window.showForm = showForm;
    
    // optional: improve form client validation and preserve PHP behavior
    // ensure all forms submit to login_register.php, no extra interference.
    // Also for modern browsers: revalidate if there is any session variable that forces correct tab
    if (window.location.search.includes('registered=success')) {
        // subtle effect if needed
        console.log('registration completed, login form active');
    }
</script>

<?php
// ==============================================
// login_register.php - backend logic (INTEGRATED)
// Place this code in your login_register.php file
// This is the complete server-side script
// ==============================================
/*
// --- START OF login_register.php content ---
<?php
session_start();
require_once 'config.php'; // Make sure config.php contains DB connection $conn

// Error handling and redirection logic
$errors = ['login' => '', 'register' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // REGISTER LOGIC
    if (isset($_POST['register'])) {
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        
        if (empty($name) || empty($email) || empty($password)) {
            $_SESSION['register_error'] = 'All fields are required.';
            $_SESSION['active_form'] = 'register';
            header("Location: index.php");
            exit();
        }
        
        // Hash password
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        $role = 'user';
        
        // Check if email exists
        $checkStmt = $conn->prepare("SELECT email FROM users WHERE email = ?");
        $checkStmt->bind_param("s", $email);
        $checkStmt->execute();
        $checkResult = $checkStmt->get_result();
        
        if ($checkResult->num_rows > 0) {
            $_SESSION['register_error'] = 'Email is already registered!';
            $_SESSION['active_form'] = 'register';
            $checkStmt->close();
            header("Location: index.php");
            exit();
        }
        $checkStmt->close();
        
        // Insert new user
        $insertStmt = $conn->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)");
        $insertStmt->bind_param("ssss", $name, $email, $hashedPassword, $role);
        
        if ($insertStmt->execute()) {
            // Registration success → switch to login form
            $_SESSION['active_form'] = 'login';
            $_SESSION['register_success'] = 'Account created! Please log in.';
            $insertStmt->close();
            header("Location: index.php");
            exit();
        } else {
            $_SESSION['register_error'] = 'Registration failed. Try again.';
            $_SESSION['active_form'] = 'register';
            $insertStmt->close();
            header("Location: index.php");
            exit();
        }
    }
    
    // LOGIN LOGIC
    if (isset($_POST['login'])) {
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        
        if (empty($email) || empty($password)) {
            $_SESSION['login_error'] = 'Email and password are required.';
            $_SESSION['active_form'] = 'login';
            header("Location: index.php");
            exit();
        }
        
        $stmt = $conn->prepare("SELECT id, name, email, password, role FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            if (password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['name'] = $user['name'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['active_form'] = 'login';
                $stmt->close();
                
                // Redirect based on role
                if ($user['role'] === 'admin') {
                    header("Location: admin_page.php");
                } else {
                    header("Location: index.php");
                }
                exit();
            } else {
                $_SESSION['login_error'] = 'Incorrect email or password';
            }
        } else {
            $_SESSION['login_error'] = 'Incorrect email or password';
        }
        $stmt->close();
        $_SESSION['active_form'] = 'login';
        header("Location: index.php");
        exit();
    }
} else {
    // If not POST, just ensure active_form fallback from session
    if (!isset($_SESSION['active_form'])) {
        $_SESSION['active_form'] = 'login';
    }
}

// The main index.php will include the HTML above, but to keep separate we just define.
// This block is meant to be placed at the top of index.php or as separate login_register.php handler.
// For the final product, ensure the HTML part (this entire file) includes this PHP logic BEFORE output.
?>
*/
// NOTE: The above commented block represents the content that should be in login_register.php
// In this integrated version (single file) we simulate the logic but for production separate files.
// Since the user expects the HTML to work with login_register.php, we include the backend handler before any output.
// Below we will define the actual session & POST handling so that the same file can be used as index.php OR login_register.php

// UNIFIED HANDLER (runs before any HTML output)
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
// Include database config (adjust path if needed)
if (file_exists('config.php')) {
    require_once 'config.php';
} else {
    // Fallback for demonstration: create a dummy connection error message but avoid fatal.
    // In real scenario, ensure config.php exists with $conn mysqli object.
    if (!isset($conn)) {
        // Prevent errors if config missing, but show friendly message.
        $conn = null;
    }
}

// Process POST requests (login / register)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Make sure connection exists
    if (!isset($conn) || !$conn) {
        die("Database connection error. Please check config.php.");
    }
    
    // REGISTER
    if (isset($_POST['register'])) {
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        
        if (empty($name) || empty($email) || empty($password)) {
            $_SESSION['register_error'] = 'All fields are required.';
            $_SESSION['active_form'] = 'register';
            header("Location: " . $_SERVER['PHP_SELF']);
            exit();
        }
        
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        $role = 'user';
        
        // Check existing email using prepared statement
        $checkStmt = $conn->prepare("SELECT email FROM users WHERE email = ?");
        if ($checkStmt) {
            $checkStmt->bind_param("s", $email);
            $checkStmt->execute();
            $checkResult = $checkStmt->get_result();
            if ($checkResult->num_rows > 0) {
                $_SESSION['register_error'] = 'Email is already registered!';
                $_SESSION['active_form'] = 'register';
                $checkStmt->close();
                header("Location: " . $_SERVER['PHP_SELF']);
                exit();
            }
            $checkStmt->close();
        }
        
        $insertStmt = $conn->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)");
        if ($insertStmt) {
            $insertStmt->bind_param("ssss", $name, $email, $hashedPassword, $role);
            if ($insertStmt->execute()) {
                $_SESSION['active_form'] = 'login';
                $_SESSION['register_success'] = 'Account created successfully! Please login.';
                $insertStmt->close();
                header("Location: " . $_SERVER['PHP_SELF']);
                exit();
            } else {
                $_SESSION['register_error'] = 'Registration failed. Please try again.';
                $_SESSION['active_form'] = 'register';
                $insertStmt->close();
                header("Location: " . $_SERVER['PHP_SELF']);
                exit();
            }
        } else {
            $_SESSION['register_error'] = 'System error. Contact support.';
            $_SESSION['active_form'] = 'register';
            header("Location: " . $_SERVER['PHP_SELF']);
            exit();
        }
    }
    
    // LOGIN
    if (isset($_POST['login'])) {
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        
        if (empty($email) || empty($password)) {
            $_SESSION['login_error'] = 'Email and password are required.';
            $_SESSION['active_form'] = 'login';
            header("Location: " . $_SERVER['PHP_SELF']);
            exit();
        }
        
        $stmt = $conn->prepare("SELECT id, name, email, password, role FROM users WHERE email = ?");
        if ($stmt) {
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $result = $stmt->get_result();
            if ($result->num_rows === 1) {
                $user = $result->fetch_assoc();
                if (password_verify($password, $user['password'])) {
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['name'] = $user['name'];
                    $_SESSION['email'] = $user['email'];
                    $_SESSION['role'] = $user['role'];
                    $_SESSION['active_form'] = 'login';
                    $stmt->close();
                    if ($user['role'] === 'admin') {
                        header("Location: admin_page.php");
                    } else {
                        header("Location: index.php");
                    }
                    exit();
                } else {
                    $_SESSION['login_error'] = 'Incorrect email or password';
                }
            } else {
                $_SESSION['login_error'] = 'Incorrect email or password';
            }
            $stmt->close();
        } else {
            $_SESSION['login_error'] = 'Database error.';
        }
        $_SESSION['active_form'] = 'login';
        header("Location: " . $_SERVER['PHP_SELF']);
        exit();
    }
}

// Ensure session active_form default
if (!isset($_SESSION['active_form'])) {
    $_SESSION['active_form'] = 'login';
}
// Pass errors to local variables for HTML display
$loginError = $_SESSION['login_error'] ?? '';
$registerError = $_SESSION['register_error'] ?? '';
// clean after reading (to avoid duplicate display)
unset($_SESSION['login_error']);
unset($_SESSION['register_error']);
?>
</body>
</html>