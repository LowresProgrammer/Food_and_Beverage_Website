<?php
// Protect menu administration and process the administrator's menu item actions.
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');

if (!isset($_SESSION['user_id'], $_SESSION['role'])) {
    $_SESSION['login_error'] = 'Please log in to manage menu items.';
    header('Location: ../PHP%20(HTML%20Structures)/Login.php', true, 303);
    exit;
}
if ($_SESSION['role'] !== 'admin') {
    header('Location: ../PHP%20(HTML%20Structures)/Staff/staff.php', true, 303);
    exit;
}

require_once __DIR__ . '/database.php';

if (empty($_SESSION['logout_token'])) {
    $_SESSION['logout_token'] = bin2hex(random_bytes(32));
}
if (empty($_SESSION['menu_management_token'])) {
    $_SESSION['menu_management_token'] = bin2hex(random_bytes(32));
}

function menuManagementEscape($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function menuManagementBind(mysqli_stmt $statement, string $types, array &$values): void
{
    $arguments = [$types];
    foreach ($values as &$value) {
        $arguments[] = &$value;
    }
    unset($value);
    call_user_func_array([$statement, 'bind_param'], $arguments);
}

function menuManagementRedirect(string $query = '', ?string $page = null): void
{
    $page = $page ?? 'menumanagement.php';
    header('Location: ../PHP%20(HTML%20Structures)/' . $page . $query, true, 303);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || !hash_equals($_SESSION['menu_management_token'], $token)) {
        http_response_code(403);
        exit('Invalid request token. Reload the page and try again.');
    }

    $action = $_POST['action'] ?? '';
    $itemId = filter_var($_POST['menu_item_id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

    if ($action === 'delete') {
        if (!$itemId) {
            $_SESSION['menu_management_error'] = 'Select a valid menu item to delete.';
            menuManagementRedirect();
        }
        $delete = $conn->prepare('DELETE FROM menu_items WHERE id = ?');
        $delete->bind_param('i', $itemId);
        $delete->execute();
        $_SESSION['menu_management_notice'] = $delete->affected_rows
            ? 'Menu item deleted successfully.'
            : 'That menu item no longer exists.';
        menuManagementRedirect();
    }

    if ($action === 'availability') {
        if (!$itemId) {
            $_SESSION['menu_management_error'] = 'Select a valid menu item.';
            menuManagementRedirect();
        }
        $availability = filter_var($_POST['is_available'] ?? null, FILTER_VALIDATE_INT);
        if (!in_array($availability, [0, 1], true)) {
            $_SESSION['menu_management_error'] = 'Choose a valid availability status.';
            menuManagementRedirect();
        }
        $update = $conn->prepare('UPDATE menu_items SET is_available = ? WHERE id = ?');
        $update->bind_param('ii', $availability, $itemId);
        $update->execute();
        $_SESSION['menu_management_notice'] = 'Menu item availability updated.';
        menuManagementRedirect();
    }

    if ($action !== 'save') {
        $_SESSION['menu_management_error'] = 'Choose a valid menu action.';
        menuManagementRedirect();
    }

    $name = isset($_POST['name']) && is_string($_POST['name']) ? trim($_POST['name']) : '';
    $category = isset($_POST['category']) && is_string($_POST['category']) ? trim($_POST['category']) : '';
    $description = isset($_POST['description']) && is_string($_POST['description']) ? trim($_POST['description']) : '';
    $priceInput = $_POST['price'] ?? '';
    $price = is_string($priceInput) && $priceInput !== '' ? filter_var($priceInput, FILTER_VALIDATE_FLOAT) : false;
    $isAvailable = isset($_POST['is_available']) && $_POST['is_available'] === '1' ? 1 : 0;
    $errors = [];

    if ($name === '' || strlen($name) > 100) {
        $errors[] = 'Item name is required and must be 100 characters or fewer.';
    }
    if ($category === '' || strlen($category) > 50) {
        $errors[] = 'Category is required and must be 50 characters or fewer.';
    }
    $descriptionRequired = basename($_SERVER['SCRIPT_NAME']) === 'menumanagementaddingitems.php';
    if ($descriptionRequired && $description === '') {
        $errors[] = 'Description is required.';
    } elseif (strlen($description) > 255) {
        $errors[] = 'Description must be 255 characters or fewer.';
    }
    if ($price === false || $price < 0 || $price > 99999999.99) {
        $errors[] = 'Enter a valid price between 0 and 99,999,999.99.';
    }

    if ($errors) {
        $_SESSION['menu_management_error'] = implode(' ', $errors);
        $_SESSION['menu_management_old'] = [
            'id' => $itemId ?: 0,
            'name' => $name,
            'category' => $category,
            'description' => $description,
            'price' => is_string($priceInput) ? $priceInput : '',
            'is_available' => $isAvailable,
        ];
        if ($descriptionRequired) {
            menuManagementRedirect('', 'menumanagementaddingitems.php');
        }
        menuManagementRedirect($itemId ? '?edit=' . (int) $itemId : '?add=1');
    }

    if ($itemId) {
        $save = $conn->prepare(
            'UPDATE menu_items SET name = ?, description = ?, price = ?, category = ?, is_available = ? WHERE id = ?'
        );
        $save->bind_param('ssdsii', $name, $description, $price, $category, $isAvailable, $itemId);
        $save->execute();
        $_SESSION['menu_management_notice'] = 'Menu item updated successfully.';
    } else {
        $save = $conn->prepare(
            'INSERT INTO menu_items (name, description, price, category, is_available) VALUES (?, ?, ?, ?, ?)'
        );
        $save->bind_param('ssdsi', $name, $description, $price, $category, $isAvailable);
        $save->execute();
        $_SESSION['menu_management_notice'] = 'Menu item added successfully.';
    }
    menuManagementRedirect();
}

$search = isset($_GET['search']) && is_string($_GET['search']) ? trim($_GET['search']) : '';
$categoryFilter = isset($_GET['category']) && is_string($_GET['category']) ? trim($_GET['category']) : 'all';
$page = max(1, (int) ($_GET['page'] ?? 1));
$pageSize = 8;
$where = [];
$values = [];
$types = '';
if ($search !== '') {
    $where[] = '(name LIKE ? OR category LIKE ? OR description LIKE ?)';
    $pattern = '%' . $search . '%';
    $values = [$pattern, $pattern, $pattern];
    $types = 'sss';
}
if ($categoryFilter !== 'all') {
    $where[] = 'category = ?';
    $values[] = $categoryFilter;
    $types .= 's';
}
$whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';
$countQuery = $conn->prepare('SELECT COUNT(*) AS total FROM menu_items' . $whereSql);
if ($values) {
    menuManagementBind($countQuery, $types, $values);
}
$countQuery->execute();
$totalItems = (int) $countQuery->get_result()->fetch_assoc()['total'];
$totalPages = max(1, (int) ceil($totalItems / $pageSize));
$page = min($page, $totalPages);
$offset = ($page - 1) * $pageSize;

$listValues = $values;
$listTypes = $types;
$listValues[] = $pageSize;
$listValues[] = $offset;
$listTypes .= 'ii';
$itemsQuery = $conn->prepare(
    'SELECT id, name, description, price, category, is_available FROM menu_items' .
    $whereSql . ' ORDER BY name ASC LIMIT ? OFFSET ?'
);
menuManagementBind($itemsQuery, $listTypes, $listValues);
$itemsQuery->execute();
$menuItems = $itemsQuery->get_result()->fetch_all(MYSQLI_ASSOC);
$categoriesResult = $conn->query('SELECT DISTINCT category FROM menu_items ORDER BY category');
$categories = array_column($categoriesResult->fetch_all(MYSQLI_ASSOC), 'category');

$editId = filter_var($_GET['edit'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$isAdding = isset($_GET['add']);
$selectedItem = null;
if ($editId) {
    $selectedQuery = $conn->prepare(
        'SELECT id, name, description, price, category, is_available FROM menu_items WHERE id = ?'
    );
    $selectedQuery->bind_param('i', $editId);
    $selectedQuery->execute();
    $selectedItem = $selectedQuery->get_result()->fetch_assoc() ?: null;
    if (!$selectedItem) {
        $_SESSION['menu_management_error'] = 'The selected menu item could not be found.';
        menuManagementRedirect();
    }
}
$oldValues = $_SESSION['menu_management_old'] ?? [];
unset($_SESSION['menu_management_old']);
if ($oldValues) {
    $selectedItem = array_merge($selectedItem ?? [], $oldValues);
}
$notice = $_SESSION['menu_management_notice'] ?? '';
$error = $_SESSION['menu_management_error'] ?? '';
unset($_SESSION['menu_management_notice'], $_SESSION['menu_management_error']);
$formItem = $selectedItem ?? [
    'name' => '',
    'description' => '',
    'price' => '',
    'category' => '',
    'is_available' => 1,
];
$formItemId = isset($formItem['id']) ? (int) $formItem['id'] : 0;
$showEditor = $isAdding || (bool) $editId || (bool) $oldValues;
$rangeStart = $totalItems === 0 ? 0 : $offset + 1;
$rangeEnd = min($offset + $pageSize, $totalItems);
$filterQuery = '&search=' . rawurlencode($search) . '&category=' . rawurlencode($categoryFilter);
?>