<?php
// Authenticate an account against its stored password, status, and selected role.
session_start();
require_once __DIR__ . '/database.php';

// A role must be selected before the shared login form can be submitted.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../PHP%20(HTML%20Structures)/index.php');
    exit;
}

$selectedRole = $_SESSION['selected_role'] ?? '';
if (!in_array($selectedRole, ['admin', 'staff'], true)) {
    $_SESSION['role_selection_error'] = 'Please select Admin or Staff before logging in.';
    header('Location: ../PHP%20(HTML%20Structures)/index.php', true, 303);
    exit;
}

// Verify credentials and ensure the selected role matches the stored account role.
$usernameInput = $_POST['username'] ?? '';
$username = is_string($usernameInput) ? trim($usernameInput) : '';
$passwordInput = $_POST['password'] ?? '';
$password = is_string($passwordInput) ? $passwordInput : '';

if ($username === '' || $password === '') {
    $_SESSION['login_error'] = 'Username and password are required.';
    header('Location: ../PHP%20(HTML%20Structures)/Login.php', true, 303);
    exit;
}

$stmt = $conn->prepare('SELECT id, firstname, username, password, role, is_active FROM users WHERE username = ? OR email = ? LIMIT 1');
$stmt->bind_param('ss', $username, $username);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 1) {
    $user = $result->fetch_assoc();

    if (password_verify($password, $user['password'])) {
        if (!(bool) $user['is_active']) {
            $_SESSION['login_error'] = 'This account is inactive. Please contact an administrator.';
            header('Location: ../PHP%20(HTML%20Structures)/Login.php', true, 303);
            exit;
        }

        if ($user['role'] !== $selectedRole) {
            $_SESSION['login_error'] = 'This account is registered as ' . ucfirst($user['role']) . '. Select the matching role and try again.';
            header('Location: ../PHP%20(HTML%20Structures)/Login.php', true, 303);
            exit;
        }

        // Store only the verified account identity and role in the authenticated session.
        session_regenerate_id(true);
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_firstname'] = $user['firstname'];
        $_SESSION['user_username'] = $user['username'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['login_success'] = 'Welcome back, ' . $user['firstname'] . '!';

        // Route the authenticated account to its role-specific dashboard.
        $dashboard = $user['role'] === 'admin' ? 'admindashboard.php' : 'staff.php';
        header('Location: ../PHP%20(HTML%20Structures)/' . $dashboard, true, 303);
        exit;
    }
}

$_SESSION['login_error'] = 'Invalid username or password.';
header('Location: ../PHP%20(HTML%20Structures)/Login.php');
exit;

?>