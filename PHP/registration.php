<?php
// Validate a new account and store its selected role and one-way password hash.
session_start();
require_once __DIR__ . '/database.php';

// Only allow registration after a supported role was selected on the role page.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../PHP%20(HTML%20Structures)/registration.php');
    exit;
}

$selectedRole = $_SESSION['selected_role'] ?? '';
if (!in_array($selectedRole, ['admin', 'staff'], true)) {
    $_SESSION['role_selection_error'] = 'Please select Admin or Staff before creating an account.';
    header('Location: ../PHP%20(HTML%20Structures)/index.php', true, 303);
    exit;
}

// Read and validate account fields before inserting a new user.
$lastname = trim($_POST['lastname'] ?? '');
$firstname = trim($_POST['firstname'] ?? '');
$username = trim($_POST['username'] ?? '');
$contact = trim($_POST['contact'] ?? '');
$password = $_POST['password'] ?? '';
$confirmPassword = $_POST['confirm-password'] ?? '';

$errors = [];

if ($lastname === '') {
    $errors[] = 'Lastname is required.';
}

if ($firstname === '') {
    $errors[] = 'Firstname is required.';
}

if ($username === '') {
    $errors[] = 'Username is required.';
} elseif (strlen($username) < 3) {
    $errors[] = 'Username must be at least 3 characters.';
}

if ($contact === '') {
    $errors[] = 'Contact number is required.';
} elseif (!preg_match('/^[\d\s\-\+\(\)]+$/', $contact)) {
    $errors[] = 'Invalid contact number format.';
}

if ($password === '') {
    $errors[] = 'Password is required.';
} elseif (strlen($password) < 6) {
    $errors[] = 'Password must be at least 6 characters.';
}

if ($confirmPassword === '') {
    $errors[] = 'Please confirm your password.';
} elseif ($password !== $confirmPassword) {
    $errors[] = 'Passwords do not match.';
}

if (empty($errors)) {
    $checkUsername = $conn->prepare('SELECT id FROM users WHERE username = ? LIMIT 1');
    $checkUsername->bind_param('s', $username);
    $checkUsername->execute();
    $checkUsername->store_result();

    if ($checkUsername->num_rows > 0) {
        $errors[] = 'Username is already taken.';
    }

    $checkContact = $conn->prepare('SELECT id FROM users WHERE contact = ? LIMIT 1');
    $checkContact->bind_param('s', $contact);
    $checkContact->execute();
    $checkContact->store_result();

    if ($checkContact->num_rows > 0) {
        $errors[] = 'Contact number is already registered.';
    }

}

if (!empty($errors)) {
    $_SESSION['registration_error'] = implode(' ', $errors);
    header('Location: ../PHP%20(HTML%20Structures)/registration.php');
    exit;
}

// Save the selected role with a one-way hash of the new account password.
$hashedPassword = password_hash($password, PASSWORD_DEFAULT);

$stmt = $conn->prepare('INSERT INTO users (lastname, firstname, username, contact, role, password) VALUES (?, ?, ?, ?, ?, ?)');
$stmt->bind_param('ssssss', $lastname, $firstname, $username, $contact, $selectedRole, $hashedPassword);

if ($stmt->execute()) {
    $_SESSION['registration_success'] = 'Account created successfully! Please log in.';
    header('Location: ../PHP%20(HTML%20Structures)/Login.php');
    exit;
}

$_SESSION['registration_error'] = 'Unable to create your account. Please try again.';
header('Location: ../PHP%20(HTML%20Structures)/registration.php');
exit;

?>