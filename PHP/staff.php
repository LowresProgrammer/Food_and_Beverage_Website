<?php
// Handle staff order-taking requests and prepare the data required by the order screen.
session_start();

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');

// Require an authenticated staff account before loading or accepting staff orders.
if (!isset($_SESSION['user_id'], $_SESSION['role'])) {
    $_SESSION['login_error'] = 'Please log in to access the staff dashboard.';
    header('Location: ../PHP%20(HTML%20Structures)/Login.php');
    exit;
}
if ($_SESSION['role'] !== 'staff') {
    header('Location: ../PHP%20(HTML%20Structures)/admindashboard.php', true, 303);
    exit;
}

require_once __DIR__ . '/database.php';

if (empty($_SESSION['staff_order_token'])) {
    $_SESSION['staff_order_token'] = bin2hex(random_bytes(32));
}
$orderToken = $_SESSION['staff_order_token'];

if (empty($_SESSION['logout_token'])) {
    $_SESSION['logout_token'] = bin2hex(random_bytes(32));
}

// Read one-time feedback messages created after a previous order submission.
$dashboardNotice = $_SESSION['staff_order_notice'] ?? null;
unset($_SESSION['staff_order_notice']);
$dashboardError = $_SESSION['staff_order_error'] ?? null;
unset($_SESSION['staff_order_error']);

// Validate and save a submitted staff order.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verify the request token before trusting any submitted order data.
    $submittedToken = $_POST['csrf_token'] ?? '';
    if (!is_string($submittedToken) || !hash_equals($orderToken, $submittedToken)) {
        http_response_code(403);
        exit('Invalid order request.');
    }

    // Normalize form values and decode the cart payload sent by the browser.
    $firstNameValue = $_POST['first_name'] ?? '';
    $lastNameValue = $_POST['last_name'] ?? '';
    $tableValueInput = $_POST['table_number'] ?? '';
    $orderTypeValue = $_POST['order_type'] ?? '';
    $specialRequestValue = $_POST['special_request'] ?? '';
    $firstName = is_string($firstNameValue) ? trim($firstNameValue) : '';
    $lastName = is_string($lastNameValue) ? trim($lastNameValue) : '';
    $tableNumber = is_string($tableValueInput) ? trim($tableValueInput) : '';
    $orderType = is_string($orderTypeValue) ? $orderTypeValue : '';
    $specialRequest = is_string($specialRequestValue) ? trim($specialRequestValue) : '';
    $amountReceived = filter_var($_POST['amount_received'] ?? null, FILTER_VALIDATE_FLOAT);
    $cartInput = $_POST['order_items'] ?? '';
    $cartData = is_string($cartInput) ? json_decode($cartInput, true) : null;
    $errors = [];

    // Validate customer details, order type, payment, and cart size on the server.
    if ($firstName === '' || strlen($firstName) > 80) {
        $errors[] = 'Enter a customer first name (up to 80 characters).';
    }
    if ($lastName === '' || strlen($lastName) > 80) {
        $errors[] = 'Enter a customer last name (up to 80 characters).';
    }
    if (!in_array($orderType, ['dine-in', 'takeout', 'delivery'], true)) {
        $errors[] = 'Select a valid order type.';
    }
    if ($orderType === 'dine-in' && ($tableNumber === '' || strlen($tableNumber) > 20)) {
        $errors[] = 'Enter a table number for dine-in orders.';
    }
    if ($specialRequest !== '' && strlen($specialRequest) > 1000) {
        $errors[] = 'Special requests must be 1000 characters or fewer.';
    }
    if (!is_array($cartData) || count($cartData) === 0 || count($cartData) > 100) {
        $errors[] = 'Add at least one menu item to the order.';
    }
    if ($amountReceived === false || $amountReceived < 0) {
        $errors[] = 'Enter a valid amount received.';
    }

    // Re-read current menu prices from the database instead of trusting browser prices.
    $verifiedItems = [];
    $subtotal = 0.0;
    if (empty($errors)) {
        $menuLookup = $conn->prepare(
            'SELECT name, price FROM menu_items WHERE id = ? AND is_available = 1 LIMIT 1'
        );

        foreach ($cartData as $cartItem) {
            if (!is_array($cartItem)) {
                $errors[] = 'An order item is invalid.';
                break;
            }

            $menuItemId = filter_var($cartItem['id'] ?? null, FILTER_VALIDATE_INT);
            $quantity = filter_var($cartItem['quantity'] ?? null, FILTER_VALIDATE_INT);
            if ($menuItemId === false || $menuItemId < 1 || $quantity === false || $quantity < 1 || $quantity > 99) {
                $errors[] = 'An order item is invalid.';
                break;
            }

            $menuLookup->bind_param('i', $menuItemId);
            $menuLookup->execute();
            $menuItem = $menuLookup->get_result()->fetch_assoc();
            if (!$menuItem) {
                $errors[] = 'A selected menu item is no longer available.';
                break;
            }

            $unitPrice = (float) $menuItem['price'];
            $lineTotal = round($unitPrice * $quantity, 2);
            $subtotal += $lineTotal;
            $verifiedItems[] = [
                'id' => $menuItemId,
                'name' => $menuItem['name'],
                'unit_price' => $unitPrice,
                'quantity' => $quantity,
                'line_total' => $lineTotal,
            ];
        }
    }

    // The customer pays only for the verified menu items; no service fee is added.
    $serviceFee = 0.00;
    $total = round($subtotal, 2);
    if (empty($errors) && $amountReceived < $total) {
        $errors[] = 'Amount received must be at least the order total.';
    }

    if (!empty($errors)) {
        $_SESSION['staff_order_error'] = implode(' ', $errors);
        header('Location: ../PHP%20(HTML%20Structures)/staff.php');
        exit;
    }

    // Save the order and all its items together so partial orders cannot be left behind.
    try {
        $conn->begin_transaction();
        $tableValue = $orderType === 'dine-in' ? $tableNumber : null;
        $changeDue = round($amountReceived - $total, 2);
        $insertOrder = $conn->prepare(
            'INSERT INTO orders (customer_first_name, customer_last_name, table_number, order_type, special_request, subtotal, service_fee, total, amount_received, change_due) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $insertOrder->bind_param(
            'sssssddddd',
            $firstName,
            $lastName,
            $tableValue,
            $orderType,
            $specialRequest,
            $subtotal,
            $serviceFee,
            $total,
            $amountReceived,
            $changeDue
        );
        $insertOrder->execute();
        $orderId = $conn->insert_id;

        $insertItem = $conn->prepare(
            'INSERT INTO order_items (order_id, menu_item_id, item_name, unit_price, quantity, line_total) VALUES (?, ?, ?, ?, ?, ?)'
        );
        foreach ($verifiedItems as $item) {
            $insertItem->bind_param(
                'iisdid',
                $orderId,
                $item['id'],
                $item['name'],
                $item['unit_price'],
                $item['quantity'],
                $item['line_total']
            );
            $insertItem->execute();
        }

        $conn->commit();
        $_SESSION['staff_queue_notice'] = 'Order #' . $orderId . ' added to the active order queue.';
    } catch (Throwable $exception) {
        $conn->rollback();
        throw $exception;
    }

    header('Location: staffqueue.php', true, 303);
    exit;
}

// Load available menu items and the current order dashboard data.
$menuQuery = $conn->prepare(
    'SELECT id, name, description, price, category FROM menu_items WHERE is_available = 1 ORDER BY id'
);
$menuQuery->execute();
$menuItems = $menuQuery->get_result()->fetch_all(MYSQLI_ASSOC);

// Count orders for the three status cards shown at the top of the staff page.
$statusCounts = ['new' => 0, 'preparing' => 0, 'serving' => 0, 'completed' => 0];
$statusResult = $conn->query("SELECT status, COUNT(*) AS order_count FROM orders WHERE status IN ('new', 'preparing', 'serving', 'completed') GROUP BY status");
while ($statusRow = $statusResult->fetch_assoc()) {
    $statusCounts[$statusRow['status']] = (int) $statusRow['order_count'];
}

// Load recent active orders and their item names for dashboard rendering.
$recentOrderItems = [];
$recentOrdersResult = $conn->query(
    "SELECT o.id, o.customer_first_name, o.customer_last_name, o.order_type, o.total, o.status, oi.item_name, oi.quantity
     FROM orders o
     INNER JOIN order_items oi ON oi.order_id = o.id
     WHERE o.status IN ('new', 'preparing', 'serving')
     ORDER BY o.created_at DESC, oi.id ASC
     LIMIT 10"
);
while ($recentOrder = $recentOrdersResult->fetch_assoc()) {
    $recentOrderItems[] = $recentOrder;
}
