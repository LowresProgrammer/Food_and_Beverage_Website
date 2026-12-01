<?php
// Verify staff access and load the selected order for the order-details page.
session_start();

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');

if (!isset($_SESSION['user_id'], $_SESSION['role']) || $_SESSION['role'] !== 'staff') {
    $_SESSION['login_error'] = 'Please log in to review staff orders.';
    header('Location: ../PHP%20(HTML%20Structures)/Login.php', true, 303);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../PHP%20(HTML%20Structures)/staff.php', true, 303);
    exit;
}

$submittedToken = $_POST['csrf_token'] ?? '';
$orderToken = $_SESSION['staff_order_token'] ?? '';
if (!is_string($submittedToken) || !is_string($orderToken) || $orderToken === '' || !hash_equals($orderToken, $submittedToken)) {
    http_response_code(403);
    exit('Invalid order request.');
}

require_once __DIR__ . '/database.php';

function staffOrderDetailsEscape($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function staffOrderDetailsFail($message)
{
    $_SESSION['staff_order_error'] = $message;
    header('Location: ../PHP%20(HTML%20Structures)/staff.php', true, 303);
    exit;
}

$cartInput = $_POST['order_items'] ?? '';
$cartData = is_string($cartInput) ? json_decode($cartInput, true) : null;
if (!is_array($cartData) || count($cartData) === 0 || count($cartData) > 100) {
    staffOrderDetailsFail('Add at least one menu item to the order.');
}

$lookup = $conn->prepare(
    'SELECT name, price FROM menu_items WHERE id = ? AND is_available = 1 LIMIT 1'
);
$items = [];
$subtotal = 0.0;

foreach ($cartData as $cartItem) {
    if (!is_array($cartItem)) {
        staffOrderDetailsFail('An order item is invalid. Please try again.');
    }

    $itemId = filter_var($cartItem['id'] ?? null, FILTER_VALIDATE_INT);
    $quantity = filter_var($cartItem['quantity'] ?? null, FILTER_VALIDATE_INT);
    if ($itemId === false || $itemId < 1 || $quantity === false || $quantity < 1 || $quantity > 99) {
        staffOrderDetailsFail('An order item is invalid. Please try again.');
    }

    $lookup->bind_param('i', $itemId);
    $lookup->execute();
    $menuItem = $lookup->get_result()->fetch_assoc();
    if (!$menuItem) {
        staffOrderDetailsFail('A selected menu item is no longer available. Please review the order again.');
    }

    $unitPrice = (float) $menuItem['price'];
    $lineTotal = round($unitPrice * $quantity, 2);
    $subtotal += $lineTotal;
    $items[] = [
        'name' => $menuItem['name'],
        'unit_price' => $unitPrice,
        'quantity' => $quantity,
        'line_total' => $lineTotal,
    ];
}

$firstName = is_string($_POST['first_name'] ?? null) ? trim($_POST['first_name']) : '';
$lastName = is_string($_POST['last_name'] ?? null) ? trim($_POST['last_name']) : '';
$tableNumber = is_string($_POST['table_number'] ?? null) ? trim($_POST['table_number']) : '';
$orderType = is_string($_POST['order_type'] ?? null) ? $_POST['order_type'] : '';
$specialRequest = is_string($_POST['special_request'] ?? null) ? trim($_POST['special_request']) : '';
$amountReceived = filter_var($_POST['amount_received'] ?? null, FILTER_VALIDATE_FLOAT);

if ($firstName === '' || strlen($firstName) > 80 || $lastName === '' || strlen($lastName) > 80) {
    staffOrderDetailsFail('Enter a valid customer name before confirming the order.');
}
if (!in_array($orderType, ['dine-in', 'takeout', 'delivery'], true)) {
    staffOrderDetailsFail('Select a valid order type.');
}
if ($orderType === 'dine-in' && ($tableNumber === '' || strlen($tableNumber) > 20)) {
    staffOrderDetailsFail('Enter a table number for dine-in orders.');
}
if (strlen($specialRequest) > 1000) {
    staffOrderDetailsFail('Special requests must be 1000 characters or fewer.');
}
if ($amountReceived === false || $amountReceived < $subtotal) {
    staffOrderDetailsFail('Amount received must be at least the order total.');
}

$orderToken = staffOrderDetailsEscape($submittedToken);
$cartJson = staffOrderDetailsEscape(json_encode($cartData, JSON_THROW_ON_ERROR));
$firstName = staffOrderDetailsEscape($firstName);
$lastName = staffOrderDetailsEscape($lastName);
$tableNumber = staffOrderDetailsEscape($tableNumber);
$orderType = staffOrderDetailsEscape($orderType);
$specialRequest = staffOrderDetailsEscape($specialRequest);
$amountReceivedValue = number_format((float) $amountReceived, 2, '.', '');
$total = round($subtotal, 2);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#67349a">
    <title>SERVE | Order Details</title>
    <link rel="stylesheet" href="../CSS/staff.css?v=<?= filemtime(__DIR__ . '/../CSS/staff.css'); ?>">
    <link rel="stylesheet" href="../CSS/stafforderdetails.css?v=<?= filemtime(__DIR__ . '/../CSS/stafforderdetails.css'); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
</head>
<body>
    <div class="staff-details-shell">
        <header class="staff-header details-header">
            <a class="staff-brand" href="../PHP%20(HTML%20Structures)/staff.php">SERVE</a>
        </header>

        <main class="staff-details-main">
            <div class="details-page-heading">
                <h1>Order Details</h1>
                <p>Enter customer information and review the order before confirming.</p>
            </div>

            <form class="details-form" action="staff.php" method="post">
                <input type="hidden" name="csrf_token" value="<?= $orderToken; ?>">
                <input type="hidden" name="order_items" value="<?= $cartJson; ?>">

                <section class="details-customer-panel" aria-labelledby="details-customer-title">
                    <div class="details-section-heading">
                        <span class="details-heading-icon"><i class="fa-solid fa-user" aria-hidden="true"></i></span>
                        <h2 id="details-customer-title">Customer Details</h2>
                    </div>

                    <div class="details-fields">
                        <label for="first-name">First Name</label>
                        <input id="first-name" name="first_name" type="text" maxlength="80" value="<?= $firstName; ?>" placeholder="Enter first name" required>

                        <label for="last-name">Last Name</label>
                        <input id="last-name" name="last_name" type="text" maxlength="80" value="<?= $lastName; ?>" placeholder="Enter last name" required>

                        <div class="details-customer-row">
                            <div>
                                <label for="table-number">Table No.</label>
                                <input id="table-number" name="table_number" type="text" maxlength="20" value="<?= $tableNumber; ?>" placeholder="Enter table no." <?= $orderType !== 'dine-in' ? 'disabled' : 'required'; ?>>
                            </div>
                            <div>
                                <label for="order-type">Order Type</label>
                                <select id="order-type" name="order_type" required>
                                    <option value="dine-in" <?= $orderType === 'dine-in' ? 'selected' : ''; ?>>Dine-in</option>
                                    <option value="takeout" <?= $orderType === 'takeout' ? 'selected' : ''; ?>>Takeout</option>
                                    <option value="delivery" <?= $orderType === 'delivery' ? 'selected' : ''; ?>>Delivery</option>
                                </select>
                            </div>
                        </div>

                        <label for="special-request">Special Request</label>
                        <textarea id="special-request" name="special_request" maxlength="1000" placeholder="Add notes (e.g. no onions, extra sauce, etc.)"><?= $specialRequest; ?></textarea>
                    </div>
                </section>

                <section class="details-summary-panel" aria-labelledby="details-summary-title">
                    <h2 id="details-summary-title">Order Summary</h2>
                    <div class="details-summary-inner">
                        <div class="details-items-header" aria-hidden="true">
                            <span>Items</span><span>Qty</span><span>Price</span><span>Total</span>
                        </div>
                        <div class="details-items">
                            <?php foreach ($items as $item): ?>
                                <div class="details-item">
                                    <span><?= staffOrderDetailsEscape($item['name']); ?></span>
                                    <span><?= (int) $item['quantity']; ?></span>
                                    <span>&#8369;<?= number_format($item['unit_price'], 2); ?></span>
                                    <span>&#8369;<?= number_format($item['line_total'], 2); ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <div class="details-totals">
                            <div><span>Subtotal</span><strong>&#8369;<?= number_format($subtotal, 2); ?></strong></div>
                            <div class="details-grand-total"><span>Total</span><strong>&#8369;<?= number_format($total, 2); ?></strong></div>
                        </div>

                        <label class="details-amount-label" for="amount-received">Amount Received</label>
                        <div class="details-amount-input">
                            <span>&#8369;</span>
                            <input id="amount-received" name="amount_received" type="number" min="<?= number_format($total, 2, '.', ''); ?>" step="0.01" value="<?= $amountReceivedValue; ?>" required>
                        </div>
                        <p class="details-change">Change <strong>&#8369;<?= number_format((float) $amountReceived - $total, 2); ?></strong></p>

                        <div class="details-actions">
                            <a href="../PHP%20(HTML%20Structures)/staff.php" class="details-cancel">Cancel</a>
                            <button type="submit" class="details-confirm">Confirm Order</button>
                        </div>
                    </div>
                </section>
            </form>
        </main>

        <footer class="staff-footer">
            <span>All rights reserved 2026.</span>
            <a href="#about">About Us</a>
            <a href="#stores">Stores</a>
            <a href="#terms">Terms &amp; Conditions</a>
        </footer>
    </div>
    <script>
        const orderType = document.querySelector('#order-type');
        const tableNumber = document.querySelector('#table-number');
        const amountReceived = document.querySelector('#amount-received');
        const changeAmount = document.querySelector('.details-change strong');
        const orderTotal = <?= json_encode($total); ?>;

        orderType.addEventListener('change', function () {
            const dineIn = orderType.value === 'dine-in';
            tableNumber.disabled = !dineIn;
            tableNumber.required = dineIn;
            if (!dineIn) {
                tableNumber.value = '';
            }
        });

        amountReceived.addEventListener('input', function () {
            const change = Math.max(0, Number(amountReceived.value) - orderTotal);
            changeAmount.textContent = '\u20B1' + change.toLocaleString('en-PH', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });
        });
    </script>
</body>
</html>
