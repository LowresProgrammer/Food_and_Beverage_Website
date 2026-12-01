<?php
// Load staff order-queue data and handle permitted order status updates.
session_start();

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');

if (!isset($_SESSION['user_id'], $_SESSION['role'])) {
    $_SESSION['login_error'] = 'Please log in to access the order queue.';
    header('Location: ../PHP%20(HTML%20Structures)/Login.php', true, 303);
    exit;
}
if ($_SESSION['role'] !== 'staff') {
    header('Location: ../PHP%20(HTML%20Structures)/admindashboard.php', true, 303);
    exit;
}

if (empty($_SESSION['staff_order_token'])) {
    $_SESSION['staff_order_token'] = bin2hex(random_bytes(32));
}
if (empty($_SESSION['logout_token'])) {
    $_SESSION['logout_token'] = bin2hex(random_bytes(32));
}

require_once __DIR__ . '/database.php';

if (empty($_SESSION['staff_order_token'])) {
    $_SESSION['staff_order_token'] = bin2hex(random_bytes(32));
}
if (empty($_SESSION['logout_token'])) {
    $_SESSION['logout_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $submittedToken = $_POST['csrf_token'] ?? '';
    $orderToken = $_SESSION['staff_order_token'];
    $orderId = filter_var($_POST['order_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $action = $_POST['queue_action'] ?? '';

    if (!is_string($submittedToken) || !hash_equals($orderToken, $submittedToken)) {
        http_response_code(403);
        exit('Invalid order queue request.');
    }

    if ($orderId === false || !in_array($action, ['set_status', 'complete'], true)) {
        $_SESSION['staff_queue_error'] = 'The requested order action is invalid.';
        header('Location: staffqueue.php', true, 303);
        exit;
    }

    if ($action === 'set_status') {
        $selectedStatus = $_POST['next_status'] ?? '';
        $activeStatuses = [
            'new' => 'Pending',
            'preparing' => 'Preparing',
            'serving' => 'Serving',
        ];

        if (!is_string($selectedStatus) || !isset($activeStatuses[$selectedStatus])) {
            $_SESSION['staff_queue_error'] = 'The requested order status is invalid.';
            header('Location: staffqueue.php', true, 303);
            exit;
        }

        $updateStatus = $conn->prepare(
            "UPDATE orders SET status = ? WHERE id = ? AND status IN ('new', 'preparing', 'serving') AND status <> ?"
        );
        $updateStatus->bind_param('sis', $selectedStatus, $orderId, $selectedStatus);
        $updateStatus->execute();

        if ($updateStatus->affected_rows !== 1) {
            $currentStatusQuery = $conn->prepare('SELECT status FROM orders WHERE id = ?');
            $currentStatusQuery->bind_param('i', $orderId);
            $currentStatusQuery->execute();
            $currentStatus = $currentStatusQuery->get_result()->fetch_assoc();

            if ($currentStatus && strtolower(trim($currentStatus['status'])) === $selectedStatus) {
                $_SESSION['staff_queue_notice'] = 'Order #' . $orderId . ' remains ' . $activeStatuses[$selectedStatus] . '.';
            } else {
                $_SESSION['staff_queue_error'] = 'That order status has changed. Refresh the queue and try again.';
            }
        } else {
            $_SESSION['staff_queue_notice'] = 'Order #' . $orderId . ' status set to ' . $activeStatuses[$selectedStatus] . '.';
        }
    } else {
        $completeOrder = $conn->prepare(
            "UPDATE orders SET status = 'completed' WHERE id = ? AND status IN ('new', 'preparing', 'serving')"
        );
        $completeOrder->bind_param('i', $orderId);
        $completeOrder->execute();

        if ($completeOrder->affected_rows !== 1) {
            $_SESSION['staff_queue_error'] = 'That order is no longer active. Refresh the queue and try again.';
        } else {
            $_SESSION['staff_queue_notice'] = 'Order #' . $orderId . ' marked complete.';
        }
    }

    header('Location: staffqueue.php?order=' . $orderId, true, 303);
    exit;
}

$queueNotice = $_SESSION['staff_queue_notice'] ?? null;
$queueError = $_SESSION['staff_queue_error'] ?? null;
unset($_SESSION['staff_queue_notice'], $_SESSION['staff_queue_error']);

$orderRows = $conn->query(
    "SELECT o.id, o.customer_first_name, o.customer_last_name, o.table_number, o.order_type,
            o.total, o.status, o.created_at,
            oi.item_name, oi.quantity, oi.unit_price, oi.line_total
     FROM orders o
     LEFT JOIN order_items oi ON oi.order_id = o.id
     WHERE o.status IN ('new', 'preparing', 'serving')
     ORDER BY o.created_at ASC, o.id ASC, oi.id ASC"
);

$orders = [];
while ($row = $orderRows->fetch_assoc()) {
    $id = (int) $row['id'];
    if (!isset($orders[$id])) {
        $orders[$id] = [
            'id' => $id,
            'customer' => trim($row['customer_first_name'] . ' ' . $row['customer_last_name']),
            'table_number' => $row['table_number'],
            'order_type' => $row['order_type'],
            'total' => (float) $row['total'],
            'status' => strtolower(trim($row['status'])),
            'created_at' => $row['created_at'],
            'items' => [],
            'quantity' => 0,
        ];
    }

    if ($row['item_name'] !== null) {
        $quantity = (int) $row['quantity'];
        $orders[$id]['items'][] = [
            'name' => $row['item_name'],
            'quantity' => $quantity,
            'unit_price' => (float) $row['unit_price'],
            'line_total' => (float) $row['line_total'],
        ];
        $orders[$id]['quantity'] += $quantity;
    }
}

$requestedOrderId = filter_var($_GET['order'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$selectedOrder = $requestedOrderId !== false && isset($orders[$requestedOrderId])
    ? $orders[$requestedOrderId]
    : ($orders ? reset($orders) : null);

function staffQueueEscape($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function staffQueueMoney($amount): string
{
    return '₱' . number_format((float) $amount, 2);
}

function staffQueueDate($date): string
{
    return date('M j, Y', strtotime((string) $date));
}

function staffQueueTime($date): string
{
    return date('g:i A', strtotime((string) $date));
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#67349a">
    <title>SERVE | Order Queue</title>
    <link rel="stylesheet" href="../CSS/staff.css?v=<?= filemtime(__DIR__ . '/../CSS/staff.css'); ?>">
    <link rel="stylesheet" href="../CSS/staffqueue.css?v=<?= filemtime(__DIR__ . '/../CSS/staffqueue.css'); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
    <script src="../JavaScript/staffqueue.js?v=<?= filemtime(__DIR__ . '/../JavaScript/staffqueue.js'); ?>" defer></script>
</head>
<body>
    <div class="staff-queue-shell">
        <header class="staff-header queue-header">
            <a class="staff-brand" href="../PHP%20(HTML%20Structures)/staff.php">SERVE</a>
            <label class="header-search queue-search">
                <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                <span class="sr-only">Search orders</span>
                <input type="search" id="queue-search" placeholder="Search orders..." autocomplete="off">
            </label>
            <button class="staff-menu-toggle" type="button" aria-controls="queue-navigation" aria-expanded="false" aria-label="Open navigation">
                <i class="fa-solid fa-bars" aria-hidden="true"></i>
            </button>
            <nav class="staff-nav" id="queue-navigation" aria-label="Main navigation">
                <a href="../PHP%20(HTML%20Structures)/staff.php">Order Taking</a>
                <a href="#queue-list" aria-current="page">Orders</a>
                <a href="../PHP%20(HTML%20Structures)/staffrecipeandingredient.php">Recipes</a>
                <form action="logout.php" method="post">
                    <input type="hidden" name="csrf_token" value="<?= staffQueueEscape($_SESSION['logout_token']); ?>">
                    <button class="header-logout" type="submit">
                        <i class="fa-solid fa-right-from-bracket" aria-hidden="true"></i>
                        Log Out
                    </button>
                </form>
            </nav>
        </header>

        <main class="staff-queue-main">
            <h1 class="queue-title">Order Queue</h1>

            <?php if ($queueNotice !== null): ?>
                <p class="queue-notice success" role="status"><?= staffQueueEscape($queueNotice); ?></p>
            <?php endif; ?>
            <?php if ($queueError !== null): ?>
                <p class="queue-notice error" role="alert"><?= staffQueueEscape($queueError); ?></p>
            <?php endif; ?>

            <div class="queue-layout">
                <section class="queue-list-panel" id="queue-list" aria-label="Active orders">
                    <div class="queue-list-header" aria-hidden="true">
                        <span>Order No.</span>
                        <span>Order Items</span>
                        <span>Qty</span>
                        <span>Status</span>
                    </div>
                    <div class="queue-orders">
                        <?php if ($orders): ?>
                            <?php foreach ($orders as $order): ?>
                                <?php
                                $itemNames = array_map(
                                    static fn($item) => $item['name'] . ' ×' . $item['quantity'],
                                    $order['items']
                                );
                                $searchText = '#' . $order['id'] . ' ' . $order['customer'] . ' ' . implode(' ', $itemNames);
                                ?>
                                <article class="queue-order<?= $selectedOrder && $selectedOrder['id'] === $order['id'] ? ' is-selected' : ''; ?>" data-search="<?= staffQueueEscape(strtolower($searchText)); ?>">
                                    <span class="queue-order-number">#<?= $order['id']; ?></span>
                                    <span class="queue-order-items"><?= staffQueueEscape(implode(', ', $itemNames) ?: 'No items'); ?></span>
                                    <span class="queue-order-quantity"><?= $order['quantity']; ?></span>
                                    <?php
                                    $displayStatus = $order['status'] === 'new' ? 'pending' : $order['status'];
                                    ?>
                                    <form class="queue-status-form" action="staffqueue.php?order=<?= $order['id']; ?>" method="post" data-status-form>
                                        <input type="hidden" name="csrf_token" value="<?= staffQueueEscape($_SESSION['staff_order_token']); ?>">
                                        <input type="hidden" name="order_id" value="<?= $order['id']; ?>">
                                        <input type="hidden" name="queue_action" value="set_status">
                                        <label class="sr-only" for="order-status-<?= $order['id']; ?>">Status for order #<?= $order['id']; ?></label>
                                        <select class="queue-status <?= staffQueueEscape($displayStatus); ?>" id="order-status-<?= $order['id']; ?>" name="next_status" aria-label="Select status for order #<?= $order['id']; ?>">
                                            <option value="new" <?= $order['status'] === 'new' ? 'selected' : ''; ?>>Pending</option>
                                            <option value="preparing" <?= $order['status'] === 'preparing' ? 'selected' : ''; ?>>Preparing</option>
                                            <option value="serving" <?= $order['status'] === 'serving' ? 'selected' : ''; ?>>Serving</option>
                                        </select>
                                        <button class="queue-status-save" type="submit">Save</button>
                                    </form>
                                </article>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p class="queue-empty">There are no active orders in the queue.</p>
                        <?php endif; ?>
                    </div>
                    <p class="queue-search-empty" hidden>No orders match your search.</p>
                </section>

                <aside class="queue-details-panel" id="order-details" aria-labelledby="details-order-number">
                    <?php if ($selectedOrder): ?>
                        <div class="queue-order-meta">
                            <h2 id="details-order-number">Order No. #<?= $selectedOrder['id']; ?></h2>
                            <p><span>Date:</span> <?= staffQueueDate($selectedOrder['created_at']); ?></p>
                            <p><span>Time:</span> <?= staffQueueTime($selectedOrder['created_at']); ?></p>
                            <p><span>Customer:</span> <?= staffQueueEscape($selectedOrder['customer']); ?></p>
                            <p><span>Type:</span> <?= staffQueueEscape(ucfirst($selectedOrder['order_type'])); ?><?= $selectedOrder['table_number'] ? ' · Table ' . staffQueueEscape($selectedOrder['table_number']) : ''; ?></p>
                        </div>
                        <section class="queue-items-panel" aria-labelledby="queue-items-title">
                            <h3 id="queue-items-title">Order Items</h3>
                            <div class="queue-items-header" aria-hidden="true">
                                <span>Item</span><span>Qty</span><span>Price</span><span>Subtotal</span>
                            </div>
                            <div class="queue-item-list">
                                <?php foreach ($selectedOrder['items'] as $item): ?>
                                    <div class="queue-item">
                                        <span><?= staffQueueEscape($item['name']); ?></span>
                                        <span><?= $item['quantity']; ?></span>
                                        <span><?= staffQueueMoney($item['unit_price']); ?></span>
                                        <span><?= staffQueueMoney($item['line_total']); ?></span>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <p class="queue-total"><span>Total</span><strong><?= staffQueueMoney($selectedOrder['total']); ?></strong></p>
                        </section>
                        <form class="queue-complete-form" action="staffqueue.php" method="post" data-complete-form>
                            <input type="hidden" name="csrf_token" value="<?= staffQueueEscape($_SESSION['staff_order_token']); ?>">
                            <input type="hidden" name="order_id" value="<?= $selectedOrder['id']; ?>">
                            <input type="hidden" name="queue_action" value="complete">
                            <button class="queue-complete-button" type="submit">
                                <i class="fa-solid fa-check" aria-hidden="true"></i>
                                Order Complete
                            </button>
                        </form>
                    <?php else: ?>
                        <div class="queue-details-empty">
                            <i class="fa-regular fa-clipboard" aria-hidden="true"></i>
                            <h2>No order selected</h2>
                            <p>New active orders will appear here for review.</p>
                        </div>
                    <?php endif; ?>
                </aside>
            </div>
        </main>

        <footer class="staff-footer" id="contact">
            <span>All rights reserved 2026.</span>
            <a href="#about">About Us</a>
            <a href="#stores">Stores</a>
            <a href="#terms">Terms &amp; Conditions</a>
        </footer>
    </div>
</body>
</html>
