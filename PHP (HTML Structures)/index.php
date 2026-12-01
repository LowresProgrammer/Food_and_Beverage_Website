<?php
// Let visitors choose an account role before opening the shared login or signup flow.
session_start();

// Send signed-in users to the dashboard that matches their saved account role.
if (isset($_SESSION['role'])) {
    $dashboard = $_SESSION['role'] === 'admin' ? 'admindashboard.php' : 'staff.php';
    header('Location: ' . $dashboard);
    exit;
}

// Save the selected role before opening the shared login and registration forms.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $role = $_POST['role'] ?? '';
    if (in_array($role, ['admin', 'staff'], true)) {
        $_SESSION['selected_role'] = $role;
        header('Location: Login.php', true, 303);
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SERVE | Select Role</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@400;500;700&family=Poppins:wght@600&family=Lora:wght@700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../CSS/role.css">
</head>
<body>

    <!-- Brand banner -->
    <div class="banner"><h1>SERVE</h1></div>

    <main class="container">
        <!-- Show an error if login or registration was opened without selecting a role. -->
        <?php if (isset($_SESSION['role_selection_error'])): ?>
            <p class="role-selection-error" role="alert"><?= htmlspecialchars($_SESSION['role_selection_error'], ENT_QUOTES, 'UTF-8'); ?></p>
            <?php unset($_SESSION['role_selection_error']); ?>
        <?php endif; ?>

        <div class="welcome">
            <h1>Welcome!</h1>
            <p>Please select your role to continue</p>
        </div>

        <h2 class="question">Are you a:</h2>

        <!-- Both role cards submit here; the selected value is stored in the session above. -->
        <form method="post" class="cards">

            <!-- Admin -->
            <button type="submit" name="role" value="admin" class="card card-admin">
                <span class="card-title">Admin</span>
                <svg class="avatar" viewBox="0 0 100 100" aria-hidden="true">
                    <circle cx="50" cy="30" r="18" fill="#66379a"/>
                    <path d="M18 100c0-22 14-36 32-36s32 14 32 36z" fill="#66379a"/>
                    <path d="M44 64l6 14 6-14z" fill="#fff"/>
                </svg>
                <span class="card-btn">Admin -&gt;</span>
            </button>

            <!-- Staff -->
            <button type="submit" name="role" value="staff" class="card card-staff">
                <span class="card-title">Staff</span>
                <svg class="avatar" viewBox="0 0 100 100" aria-hidden="true">
                    <circle cx="50" cy="30" r="18" fill="#66379a"/>
                    <path d="M18 100c0-22 14-36 32-36s32 14 32 36z" fill="#66379a"/>
                    <path d="M40 64l10 10 10-10" stroke="#fff" stroke-width="3" fill="none"/>
                </svg>
                <span class="card-btn">Staff -&gt;</span>
            </button>
        </form>

        <p class="secure">Secure Login for authorized User Only</p>
    </main>

    <footer class="footer">
        <span>All rights reserved <?= date('Y'); ?>.</span>
        <a href="about.php">About Us</a>
        <a href="stores.php">Stores</a>
        <a href="terms.php">Terms &amp; Conditions</a>
    </footer>

</body>
</html>