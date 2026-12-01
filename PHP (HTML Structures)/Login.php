<?php
// Render the shared sign-in form for the role selected on the welcome page.
session_start();

// Prevent cached authentication pages and send active sessions to their role dashboard.
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');

if (isset($_SESSION['user_id'])) {
    if (in_array($_SESSION['role'] ?? '', ['admin', 'staff'], true)) {
        $dashboard = $_SESSION['role'] === 'admin' ? 'admindashboard.php' : 'staff.php';
        header('Location: ' . $dashboard, true, 303);
        exit;
    }

    unset($_SESSION['user_id'], $_SESSION['user_firstname'], $_SESSION['user_username']);
    $_SESSION['login_error'] = 'Please log in again to refresh your account role.';
}

// Require the role chosen on the previous page; it is not accepted from the login form.
$selectedRole = $_SESSION['selected_role'] ?? '';
if (!in_array($selectedRole, ['admin', 'staff'], true)) {
    $_SESSION['role_selection_error'] = 'Please select Admin or Staff before continuing.';
    header('Location: index.php', true, 303);
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#67349a">
    <title>SERVE | Login</title>
    <link rel="stylesheet" href="../CSS/login.css?v=<?= filemtime(__DIR__ . '/../CSS/login.css'); ?>">
    <script src="../JavaScript/login.js" defer></script>
    <script src="../JavaScript/topbar.js" defer></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
</head>
<body>
    <div class="page-shell">
        <header class="site-header">
            <a class="brand" href="index.php" aria-label="SERVE role selection">SERVE</a>
            <button class="site-menu-toggle" type="button" data-menu-toggle aria-controls="site-navigation" aria-label="Open navigation menu" aria-expanded="false">
                <span></span><span></span><span></span>
            </button>
            <nav class="site-navigation" id="site-navigation" aria-label="Main navigation">
                <a href="index.php">Select Role</a>
                <a href="Login.php" aria-current="page">Log In</a>
                <a href="registration.php">Create Account</a>
            </nav>
        </header>

        <div class="login-brand-banner">
            <a href="index.php" aria-label="SERVE role selection">SERVE</a>
        </div>

        <main class="hero" id="home">
            <section class="welcome" aria-labelledby="welcome-title">
                <h1 id="welcome-title">Welcome!</h1>
                <p class="welcome-copy">Please sign in as <?= htmlspecialchars(ucfirst($selectedRole), ENT_QUOTES, 'UTF-8'); ?> to continue.</p>
            </section>

            <!-- Shared login form: show role selection and authentication feedback here. -->
            <section class="login-card" aria-labelledby="login-title">
                <h2 id="login-title">LOGIN</h2>
                <p class="card-tagline">Good food. Great Company</p>
                <p class="selected-role">Signing in as <strong><?= htmlspecialchars(ucfirst($selectedRole), ENT_QUOTES, 'UTF-8'); ?></strong> · <a href="index.php">Change role</a></p>

                <form class="login-form" action="../PHP/login.php" method="post">
                    <!-- Flash messages are stored by the PHP handlers and displayed once. -->
                    <?php if (isset($_SESSION['login_error'])): ?>
                        <p class="flash-message error"><?= htmlspecialchars($_SESSION['login_error']); ?></p>
                        <?php unset($_SESSION['login_error']); ?>
                    <?php endif; ?>

                    <?php if (isset($_SESSION['login_success'])): ?>
                        <p class="flash-message success"><?= htmlspecialchars($_SESSION['login_success']); ?></p>
                        <?php unset($_SESSION['login_success']); ?>
                    <?php endif; ?>

                    <?php if (isset($_SESSION['registration_success'])): ?>
                        <p class="flash-message success"><?= htmlspecialchars($_SESSION['registration_success']); ?></p>
                        <?php unset($_SESSION['registration_success']); ?>
                    <?php endif; ?>
                    <!-- These field names must match the PHP login handler. -->
                    <label class="input-box">
                        <i class="fa-solid fa-user" aria-hidden="true"></i>
                        <span class="sr-only">Username or email</span>
                        <input type="text" name="username" placeholder="Username/email" autocomplete="username" required>
                    </label>

                    <label class="input-box">
                        <i class="fa-solid fa-lock" aria-hidden="true"></i>
                        <span class="sr-only">Password</span>
                        <input type="password" name="password" placeholder="Password" autocomplete="current-password" required>
                        <i class="fa-solid fa-eye-slash password-eye" aria-hidden="true" tabindex="0" role="button"></i>
                    </label>

                    <div class="form-options">
                        <label class="remember-me"><input type="checkbox" name="remember"> <span>Remember me</span></label>
                    </div>

                    <button class="login-button" type="submit">Log In</button>
                    <p class="register-link">New Here? <a href="registration.php">Create an account as <?= htmlspecialchars(ucfirst($selectedRole), ENT_QUOTES, 'UTF-8'); ?></a></p>
                </form>
            </section>
        </main>

        <footer class="site-footer">
            <span>All rights reserved 2026.</span>
            <nav aria-label="Footer navigation">
                <a href="#about">About Us</a>
                <a href="#stores">Stores</a>
                <a href="#terms">Terms &amp; Conditions</a>
            </nav>
        </footer>
    </div>
</body>
</html>