<?php
// Display the role-specific registration form and any one-time validation feedback.
session_start();

// Preserve the role selected before opening the shared registration form.
$selectedRole = $_SESSION['selected_role'] ?? '';
if (!in_array($selectedRole, ['admin', 'staff'], true)) {
    $_SESSION['role_selection_error'] = 'Please select Admin or Staff before creating an account.';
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
    <title>SERVE | Sign Up</title>
    <link rel="stylesheet" href="../CSS/login.css?v=<?= filemtime(__DIR__ . '/../CSS/login.css'); ?>">
    <link rel="stylesheet" href="../CSS/registration.css?v=<?= filemtime(__DIR__ . '/../CSS/registration.css'); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&family=Playfair+Display:wght@700;800&display=swap" rel="stylesheet">
</head>
<body>
    <div class="page-shell signup-page">
        <header class="site-header">
            <a class="brand" href="index.php">SERVE</a>
        </header>

        <main class="signup-main">
            <h1>Create Your Account!</h1>
            <!-- The selected role is displayed here and saved by the registration handler. -->
            <section class="signup-card" aria-labelledby="signup-title">
                <h2 id="signup-title">SIGN UP</h2>
                <p class="selected-role">Creating an account as <strong><?= htmlspecialchars(ucfirst($selectedRole), ENT_QUOTES, 'UTF-8'); ?></strong> · <a href="index.php">Change role</a></p>

                <?php if (isset($_SESSION['registration_error'])): ?>
                    <p class="flash-message error"><?= htmlspecialchars($_SESSION['registration_error']); ?></p>
                    <?php unset($_SESSION['registration_error']); ?>
                <?php endif; ?>

                <!-- Field names must match the server-side registration handler. -->
                <form class="signup-form" action="../PHP/registration.php" method="post">
                    <label class="signup-field">
                        <span>Lastname</span>
                        <input type="text" name="lastname" placeholder="Enter your lastname" autocomplete="family-name" required>
                    </label>
                    <label class="signup-field">
                        <span>Firstname</span>
                        <input type="text" name="firstname" placeholder="Enter your firstname" autocomplete="given-name" required>
                    </label>
                    <label class="signup-field">
                        <span>Username</span>
                        <input type="text" name="username" placeholder="Create your username" autocomplete="username" required>
                    </label>
                    <label class="signup-field">
                        <span>Contact Number</span>
                        <input type="tel" name="contact" placeholder="Enter your contact number" autocomplete="tel" required>
                    </label>
                    <label class="signup-field">
                        <span>Password</span>
                        <input type="password" name="password" placeholder="Create password" autocomplete="new-password" required>
                    </label>
                    <label class="signup-field">
                        <span>Confirm Password</span>
                        <input type="password" name="confirm-password" placeholder="Confirm password" autocomplete="new-password" required>
                    </label>
                    <button class="signup-button" type="submit">Sign Up</button>
                    <p class="signin-prompt">Already have an account? <a href="Login.php">Sign In as <?= htmlspecialchars(ucfirst($selectedRole), ENT_QUOTES, 'UTF-8'); ?></a></p>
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
    <script src="../JavaScript/topbar.js" defer></script>
    <script src="../JavaScript/registration.js"></script>
</body>
</html>