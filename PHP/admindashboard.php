<?php
// Prepare administrator dashboard data and enforce the admin-only access boundary.
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');

// Require an authenticated admin account before loading administration data.
if (!isset($_SESSION['user_id'], $_SESSION['role'])) {
    $_SESSION['login_error'] = 'Please log in to access the admin dashboard.';
    header('Location: ../PHP%20(HTML%20Structures)/Login.php');
    exit;
}
if ($_SESSION['role'] !== 'admin') {
    header('Location: ../PHP%20(HTML%20Structures)/staff.php', true, 303);
    exit;
}

require_once __DIR__ . '/database.php';

if (empty($_SESSION['logout_token'])) {
    $_SESSION['logout_token'] = bin2hex(random_bytes(32));
}

// Summary cards: order count, today's revenue, and distinct customer count.
$summaryResult = $conn->query(
    "SELECT
        COUNT(*) AS total_orders,
        COALESCE(SUM(CASE WHEN DATE(created_at) = CURDATE() THEN total ELSE 0 END), 0) AS revenue_today
     FROM orders"
);
$summary = $summaryResult->fetch_assoc();
$totalOrders = (int) $summary['total_orders'];
$revenueToday = (float) $summary['revenue_today'];

$customersResult = $conn->query(
    "SELECT COUNT(DISTINCT CONCAT(LOWER(TRIM(customer_first_name)), '|', LOWER(TRIM(customer_last_name)))) AS customer_count
     FROM orders
     WHERE TRIM(customer_first_name) <> '' OR TRIM(customer_last_name) <> ''"
);
$customerCount = (int) $customersResult->fetch_assoc()['customer_count'];

// Sales chart: aggregate daily totals and prepare the last seven calendar days.
$salesByDate = [];
$salesResult = $conn->query(
    'SELECT DATE(created_at) AS sale_date, COALESCE(SUM(total), 0) AS daily_total
     FROM orders
     WHERE created_at >= CURDATE() - INTERVAL 6 DAY
       AND created_at < CURDATE() + INTERVAL 1 DAY
     GROUP BY DATE(created_at)'
);
while ($sale = $salesResult->fetch_assoc()) {
    $salesByDate[$sale['sale_date']] = (float) $sale['daily_total'];
}

$salesDays = [];
$salesPeriodTotal = 0.0;
$salesPeak = $salesByDate ? max($salesByDate) : 0.0;
for ($daysAgo = 6; $daysAgo >= 0; $daysAgo--) {
    $date = new DateTimeImmutable('-' . $daysAgo . ' days');
    $dateKey = $date->format('Y-m-d');
    $amount = $salesByDate[$dateKey] ?? 0.0;
    $salesDays[] = [
        'label' => $date->format('D'),
        'amount' => $amount,
        'height' => $amount > 0 ? max(8, (int) round(($amount / max(1, $salesPeak)) * 100)) : 4,
    ];
    $salesPeriodTotal += $amount;
}

// Order-status chart: count each supported status and build its donut segments.
$statusCounts = [
    'completed' => 0,
    'preparing' => 0,
    'new' => 0,
    'on hold' => 0,
    'cancelled' => 0,
];
$statusResult = $conn->query('SELECT LOWER(status) AS order_status, COUNT(*) AS status_count FROM orders GROUP BY LOWER(status)');
while ($status = $statusResult->fetch_assoc()) {
    $key = trim($status['order_status']);
    if (array_key_exists($key, $statusCounts)) {
        $statusCounts[$key] = (int) $status['status_count'];
    }
}

$statusTotal = array_sum($statusCounts);
$statusColors = [
    'completed' => '#32104f',
    'preparing' => '#5f3881',
    'new' => '#a88bc8',
    'on hold' => '#d9c9e8',
    'cancelled' => '#f1e9f8',
];
$statusSegments = [];
$statusOffset = 0.0;
if ($statusTotal > 0) {
    foreach ($statusCounts as $statusName => $count) {
        if ($count === 0) {
            continue;
        }
        $nextOffset = $statusOffset + ($count / $statusTotal * 100);
        $statusSegments[] = $statusColors[$statusName] . ' ' . number_format($statusOffset, 2, '.', '') . '% ' . number_format($nextOffset, 2, '.', '') . '%';
        $statusOffset = $nextOffset;
    }
}
$statusChartStyle = $statusSegments
    ? 'background: conic-gradient(' . implode(', ', $statusSegments) . ');'
    : 'background: conic-gradient(#eee6f4 0 100%);';

// Recent orders: include item names for the admin table and search.
$recentOrdersResult = $conn->query(
    "SELECT o.id, o.customer_first_name, o.customer_last_name, o.total, o.status, o.created_at,
            COALESCE(GROUP_CONCAT(CONCAT(oi.item_name, ' ×', oi.quantity) ORDER BY oi.id SEPARATOR ', '), 'No items') AS items
     FROM orders o
     LEFT JOIN order_items oi ON oi.order_id = o.id
     GROUP BY o.id, o.customer_first_name, o.customer_last_name, o.total, o.status, o.created_at
     ORDER BY o.created_at DESC, o.id DESC
     LIMIT 6"
);
$recentOrders = $recentOrdersResult->fetch_all(MYSQLI_ASSOC);

function adminEscape($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function adminMoney($amount)
{
    return '₱' . number_format((float) $amount, 2);
}

function adminStatusClass($status)
{
    $status = strtolower(trim((string) $status));
    return preg_match('/^[a-z ]+$/', $status) ? str_replace(' ', '-', $status) : 'unknown';
}
