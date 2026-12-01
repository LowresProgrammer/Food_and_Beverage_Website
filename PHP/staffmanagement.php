<?php
// Process admin-only staff account changes and load the filtered account list.
// Start the session so this page can check the signed-in account and show one-time messages.
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

// Staff lists and account details should always be loaded fresh.
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');

// Only administrators may view or change user accounts.
if (!isset($_SESSION['user_id'], $_SESSION['role'])) {
    $_SESSION['login_error'] = 'Please log in to manage staff accounts.';
    header('Location: ../PHP%20(HTML%20Structures)/Login.php', true, 303);
    exit;
}
if ($_SESSION['role'] !== 'admin') {
    header('Location: ../PHP%20(HTML%20Structures)/staff.php', true, 303);
    exit;
}

require_once __DIR__ . '/database.php';

// Create separate request tokens for the shared logout handler and this page's account forms.
if (empty($_SESSION['logout_token'])) {
    $_SESSION['logout_token'] = bin2hex(random_bytes(32));
}
if (empty($_SESSION['staff_management_token'])) {
    $_SESSION['staff_management_token'] = bin2hex(random_bytes(32));
}

function staffManagementEscape($value)
{
    // Escape database and form values before placing them in HTML.
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function staffManagementBind(mysqli_stmt $statement, string $types, array &$values): void
{
    // Bind a variable number of filter values to a prepared database statement.
    $arguments = [$types];
    foreach ($values as $key => &$value) {
        $arguments[] = &$value;
    }
    call_user_func_array([$statement, 'bind_param'], $arguments);
}

function staffManagementRedirect(string $query = ''): void
{
    // Post/Redirect/Get avoids accidentally repeating account changes on refresh.
    header('Location: ../PHP%20(HTML%20Structures)/staffmanagement.php' . $query, true, 303);
    exit;
}

// Process create, edit, and delete requests before rendering the management page.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Reject forged form submissions before performing any account changes.
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || !hash_equals($_SESSION['staff_management_token'], $token)) {
        http_response_code(403);
        exit('Invalid request token. Reload the page and try again.');
    }

    $action = $_POST['action'] ?? '';
    $userId = filter_var($_POST['user_id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

    if ($action === 'delete') {
        // Prevent malformed IDs and protect the administrator from deleting their own account.
        if (!$userId) {
            $_SESSION['staff_management_error'] = 'Select a valid account to delete.';
            staffManagementRedirect();
        }
        if ((int) $userId === (int) $_SESSION['user_id']) {
            $_SESSION['staff_management_error'] = 'You cannot delete the account you are currently using.';
            staffManagementRedirect('?edit=' . (int) $userId);
        }

        $delete = $conn->prepare('DELETE FROM users WHERE id = ?');
        $delete->bind_param('i', $userId);
        $delete->execute();
        $_SESSION['staff_management_notice'] = $delete->affected_rows
            ? 'Account deleted successfully.'
            : 'That account no longer exists.';
        staffManagementRedirect();
    }

    if ($action !== 'save') {
        $_SESSION['staff_management_error'] = 'Choose a valid account action.';
        staffManagementRedirect();
    }

    // Read account form values and normalize them before validation.
    $lastname = isset($_POST['lastname']) && is_string($_POST['lastname']) ? trim($_POST['lastname']) : '';
    $firstname = isset($_POST['firstname']) && is_string($_POST['firstname']) ? trim($_POST['firstname']) : '';
    $username = isset($_POST['username']) && is_string($_POST['username']) ? trim($_POST['username']) : '';
    $contact = isset($_POST['contact']) && is_string($_POST['contact']) ? trim($_POST['contact']) : '';
    $email = isset($_POST['email']) && is_string($_POST['email']) ? trim($_POST['email']) : '';
    $role = $_POST['role'] ?? '';
    $role = is_string($role) ? $role : '';
    $password = isset($_POST['password']) && is_string($_POST['password']) ? $_POST['password'] : '';
    $isActive = isset($_POST['is_active']) && $_POST['is_active'] === '1' ? 1 : 0;

    // Validate account details here as well as in the browser; client-side checks can be bypassed.
    $errors = [];
    if ($firstname === '' || strlen($firstname) > 50) {
        $errors[] = 'First name is required and must be 50 characters or fewer.';
    }
    if ($lastname === '' || strlen($lastname) > 50) {
        $errors[] = 'Last name is required and must be 50 characters or fewer.';
    }
    if ($username === '' || strlen($username) < 3 || strlen($username) > 50) {
        $errors[] = 'Username must be between 3 and 50 characters.';
    }
    if ($contact === '' || strlen($contact) > 20 || !preg_match('/^[\d\s\-\+\(\)]+$/', $contact)) {
        $errors[] = 'Enter a valid contact number of 20 characters or fewer.';
    }
    if ($email !== '' && (strlen($email) > 120 || !filter_var($email, FILTER_VALIDATE_EMAIL))) {
        $errors[] = 'Enter a valid email address or leave it blank.';
    }
    if (!in_array($role, ['admin', 'staff'], true)) {
        $errors[] = 'Select a valid account role.';
    }
    if (!$userId && strlen($password) < 6) {
        $errors[] = 'A password with at least 6 characters is required for a new account.';
    } elseif ($password !== '' && strlen($password) < 6) {
        $errors[] = 'A new password must contain at least 6 characters.';
    }
    if ($userId && (int) $userId === (int) $_SESSION['user_id'] && $isActive === 0) {
        $errors[] = 'You cannot deactivate the account you are currently using.';
    }
    if ($userId && (int) $userId === (int) $_SESSION['user_id'] && $role !== 'admin') {
        $errors[] = 'You cannot remove administrator access from the account you are currently using.';
    }

    // Ensure unique account identifiers do not conflict with another user.
    if (!$errors) {
        $checkUsername = $conn->prepare('SELECT id FROM users WHERE username = ? AND id <> ? LIMIT 1');
        $excludeId = $userId ? (int) $userId : 0;
        $checkUsername->bind_param('si', $username, $excludeId);
        $checkUsername->execute();
        if ($checkUsername->get_result()->num_rows > 0) {
            $errors[] = 'That username is already in use.';
        }

        $checkContact = $conn->prepare('SELECT id FROM users WHERE contact = ? AND id <> ? LIMIT 1');
        $checkContact->bind_param('si', $contact, $excludeId);
        $checkContact->execute();
        if ($checkContact->get_result()->num_rows > 0) {
            $errors[] = 'That contact number is already in use.';
        }

        if ($email !== '') {
            $checkEmail = $conn->prepare('SELECT id FROM users WHERE email = ? AND id <> ? LIMIT 1');
            $checkEmail->bind_param('si', $email, $excludeId);
            $checkEmail->execute();
            if ($checkEmail->get_result()->num_rows > 0) {
                $errors[] = 'That email address is already in use.';
            }
        }
    }

    // Keep entered values in the session so the form can be restored after validation errors.
    if ($errors) {
        $_SESSION['staff_management_error'] = implode(' ', $errors);
        $_SESSION['staff_management_old'] = [
            'firstname' => $firstname,
            'lastname' => $lastname,
            'username' => $username,
            'contact' => $contact,
            'email' => $email,
            'role' => in_array($role, ['admin', 'staff'], true) ? $role : 'staff',
            'is_active' => $isActive,
        ];
        staffManagementRedirect($userId ? '?edit=' . (int) $userId : '?add=1');
    }

    // Save an existing account, changing its password only when a new one was supplied.
    $emailValue = $email === '' ? null : $email;
    if ($userId) {
        if ($password !== '') {
            // New accounts always store a one-way password hash, never the raw password.
            $passwordHash = password_hash($password, PASSWORD_DEFAULT);
            $save = $conn->prepare(
                'UPDATE users SET firstname = ?, lastname = ?, username = ?, contact = ?, email = ?, role = ?, is_active = ?, password = ? WHERE id = ?'
            );
            $save->bind_param('ssssssisi', $firstname, $lastname, $username, $contact, $emailValue, $role, $isActive, $passwordHash, $userId);
        } else {
            $save = $conn->prepare(
                'UPDATE users SET firstname = ?, lastname = ?, username = ?, contact = ?, email = ?, role = ?, is_active = ? WHERE id = ?'
            );
            $save->bind_param('ssssssii', $firstname, $lastname, $username, $contact, $emailValue, $role, $isActive, $userId);
        }
        $save->execute();
        $_SESSION['staff_management_notice'] = 'Account details saved successfully.';
        staffManagementRedirect('?edit=' . (int) $userId);
    }

    $passwordHash = password_hash($password, PASSWORD_DEFAULT);
    $save = $conn->prepare(
        'INSERT INTO users (firstname, lastname, username, contact, email, role, is_active, password) VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $save->bind_param('ssssssis', $firstname, $lastname, $username, $contact, $emailValue, $role, $isActive, $passwordHash);
    $save->execute();
    $createdId = $conn->insert_id;
    $_SESSION['staff_management_notice'] = 'Account created successfully.';
    staffManagementRedirect('?edit=' . $createdId);
}

// Read and validate list controls before building the filtered staff query.
$search = trim((string) ($_GET['search'] ?? ''));
$roleFilter = $_GET['role'] ?? 'all';
$statusFilter = $_GET['status'] ?? 'all';
$roleFilter = in_array($roleFilter, ['all', 'admin', 'staff'], true) ? $roleFilter : 'all';
$statusFilter = in_array($statusFilter, ['all', 'active', 'inactive'], true) ? $statusFilter : 'all';
$page = max(1, (int) ($_GET['page'] ?? 1));
$pageSize = 6;
$where = [];
$values = [];
$types = '';

if ($search !== '') {
    $where[] = '(firstname LIKE ? OR lastname LIKE ? OR username LIKE ? OR email LIKE ?)';
    $pattern = '%' . $search . '%';
    array_push($values, $pattern, $pattern, $pattern, $pattern);
    $types .= 'ssss';
}
if ($roleFilter !== 'all') {
    $where[] = 'role = ?';
    $values[] = $roleFilter;
    $types .= 's';
}
if ($statusFilter !== 'all') {
    $where[] = 'is_active = ?';
    $values[] = $statusFilter === 'active' ? 1 : 0;
    $types .= 'i';
}
// Reuse the same filters for the total count and the visible page of accounts.
$whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';

// Count matching accounts first so the page links and result range are accurate.
$count = $conn->prepare('SELECT COUNT(*) AS total FROM users' . $whereSql);
if ($values) {
    staffManagementBind($count, $types, $values);
}
$count->execute();
$totalUsers = (int) $count->get_result()->fetch_assoc()['total'];
$totalPages = max(1, (int) ceil($totalUsers / $pageSize));
$page = min($page, $totalPages);
$offset = ($page - 1) * $pageSize;

// Fetch only one page at a time to keep the table responsive for larger user lists.
$listValues = $values;
$listValues[] = $pageSize;
$listValues[] = $offset;
$list = $conn->prepare(
    'SELECT id, firstname, lastname, username, contact, email, role, is_active FROM users' .
    $whereSql . ' ORDER BY id ASC LIMIT ? OFFSET ?'
);
staffManagementBind($list, $types . 'ii', $listValues);
$list->execute();
$staffUsers = $list->get_result()->fetch_all(MYSQLI_ASSOC);

// Load the account selected for editing, or choose an initial account for the side panel.
$editId = filter_var($_GET['edit'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$isAdding = isset($_GET['add']);
$selectedUser = null;
if ($editId) {
    $edit = $conn->prepare('SELECT id, firstname, lastname, username, contact, email, role, is_active FROM users WHERE id = ?');
    $edit->bind_param('i', $editId);
    $edit->execute();
    $selectedUser = $edit->get_result()->fetch_assoc() ?: null;
    if (!$selectedUser) {
        $_SESSION['staff_management_error'] = 'The selected account could not be found.';
    }
} elseif (!$isAdding) {
    foreach ($staffUsers as $staffUser) {
        if ($staffUser['role'] === 'staff') {
            $selectedUser = $staffUser;
            break;
        }
    }
    if (!$selectedUser && $staffUsers) {
        $selectedUser = $staffUsers[0];
    }
}

// Restore form values after an error, then consume the one-time notices for this page load.
$oldValues = $_SESSION['staff_management_old'] ?? [];
unset($_SESSION['staff_management_old']);
if ($oldValues) {
    $selectedUser = array_merge($selectedUser ?? [], $oldValues);
}
$notice = $_SESSION['staff_management_notice'] ?? '';
$error = $_SESSION['staff_management_error'] ?? '';
unset($_SESSION['staff_management_notice'], $_SESSION['staff_management_error']);
$formUser = $selectedUser ?? [
    'firstname' => '',
    'lastname' => '',
    'username' => '',
    'contact' => '',
    'email' => '',
    'role' => 'staff',
    'is_active' => 1,
];
$formUserId = isset($selectedUser['id']) ? (int) $selectedUser['id'] : 0;
$rangeStart = $totalUsers === 0 ? 0 : $offset + 1;
$rangeEnd = min($offset + $pageSize, $totalUsers);

// Keep current filters when the administrator moves between result pages.
function staffManagementPageUrl(int $targetPage, string $search, string $role, string $status): string
{
    return '?page=' . $targetPage . '&search=' . rawurlencode($search) .
        '&role=' . rawurlencode($role) . '&status=' . rawurlencode($status);
}
?>
