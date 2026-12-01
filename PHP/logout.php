<?php
// Validate the logout form, clear authenticated data, and return to sign-in.
session_start();

// Accept logout only through the dashboard's form, not a direct GET request.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../PHP%20(HTML%20Structures)/staff.php', true, 303);
    exit;
}

$submittedToken = $_POST['csrf_token'] ?? '';
$sessionToken = $_SESSION['logout_token'] ?? '';

// Compare the form token with the session token to prevent forged logout requests.
if (!is_string($submittedToken) || !is_string($sessionToken) || $sessionToken === '' || !hash_equals($sessionToken, $submittedToken)) {
    http_response_code(403);
    exit('Invalid logout request.');
}

$selectedRole = $_SESSION['role'] ?? '';
$_SESSION = [];
if (in_array($selectedRole, ['admin', 'staff'], true)) {
    $_SESSION['selected_role'] = $selectedRole;
}

// Rotate the authenticated session while retaining only the non-sensitive role choice.
session_regenerate_id(true);
$loginPage = in_array($selectedRole, ['admin', 'staff'], true)
    ? 'Login.php'
    : 'index.php';
header('Location: ../PHP%20(HTML%20Structures)/' . $loginPage, true, 303);
exit;
