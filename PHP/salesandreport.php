<?php
// Build date-filtered sales summaries and order records for the admin report page.
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');

if (!isset($_SESSION['user_id'], $_SESSION['role'])) {
    $_SESSION['login_error'] = 'Please log in to view sales reports.';
    header('Location: ../PHP%20(HTML%20Structures)/Login.php', true, 303);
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

$today = new DateTimeImmutable('today');
$defaultFrom = $today->modify('-29 days')->format('Y-m-d');
$defaultTo = $today->format('Y-m-d');
$fromInput = is_string($_GET['from'] ?? null) ? $_GET['from'] : $defaultFrom;
$toInput = is_string($_GET['to'] ?? null) ? $_GET['to'] : $defaultTo;
$searchInput = is_string($_GET['search'] ?? null) ? trim($_GET['search']) : '';
$searchInput = substr($searchInput, 0, 100);
$datePattern = '/^\d{4}-\d{2}-\d{2}$/';
$fromCandidate = preg_match($datePattern, $fromInput) ? DateTimeImmutable::createFromFormat('!Y-m-d', $fromInput) : false;
$fromErrors = DateTimeImmutable::getLastErrors();
$toCandidate = preg_match($datePattern, $toInput) ? DateTimeImmutable::createFromFormat('!Y-m-d', $toInput) : false;
$toErrors = DateTimeImmutable::getLastErrors();
$fromDate = $fromCandidate && ($fromErrors === false || ($fromErrors['warning_count'] === 0 && $fromErrors['error_count'] === 0))
    ? $fromCandidate->format('Y-m-d')
    : $defaultFrom;
$toDate = $toCandidate && ($toErrors === false || ($toErrors['warning_count'] === 0 && $toErrors['error_count'] === 0))
    ? $toCandidate->format('Y-m-d')
    : $defaultTo;
$reportError = null;
if ($fromDate > $toDate) {
    $reportError = 'Start date must be before or the same as the end date.';
    $fromDate = $defaultFrom;
    $toDate = $defaultTo;
}
$rangeStart = $fromDate . ' 00:00:00';
$rangeEnd = (new DateTimeImmutable($toDate))->modify('+1 day')->format('Y-m-d') . ' 00:00:00';

function salesReportSummary(mysqli $conn, string $start, string $end): array
{
    $statement = $conn->prepare(
        'SELECT COUNT(*) AS order_count,
                COALESCE(SUM(total), 0) AS sales_total,
                COALESCE(AVG(total), 0) AS average_order
         FROM orders
         WHERE created_at >= ? AND created_at < ?'
    );
    $statement->bind_param('ss', $start, $end);
    $statement->execute();
    return $statement->get_result()->fetch_assoc();
}

$daySummary = salesReportSummary(
    $conn,
    $today->format('Y-m-d') . ' 00:00:00',
    $today->modify('+1 day')->format('Y-m-d') . ' 00:00:00'
);
$weekStart = $today->modify('monday this week')->format('Y-m-d') . ' 00:00:00';
$weekSummary = salesReportSummary(
    $conn,
    $weekStart,
    $today->modify('+1 day')->format('Y-m-d') . ' 00:00:00'
);
$monthStart = $today->modify('first day of this month')->format('Y-m-d') . ' 00:00:00';
$monthSummary = salesReportSummary(
    $conn,
    $monthStart,
    $today->modify('+1 day')->format('Y-m-d') . ' 00:00:00'
);

$weeklySales = [];
$weeklyQuery = $conn->prepare(
    'SELECT DATE(created_at) AS sale_date, COALESCE(SUM(total), 0) AS sales_total
     FROM orders
     WHERE created_at >= ? AND created_at < ?
     GROUP BY DATE(created_at)'
);
$sevenDayStart = $today->modify('-6 days')->format('Y-m-d') . ' 00:00:00';
$todayEnd = $today->modify('+1 day')->format('Y-m-d') . ' 00:00:00';
$weeklyQuery->bind_param('ss', $sevenDayStart, $todayEnd);
$weeklyQuery->execute();
$weeklyResult = $weeklyQuery->get_result();
while ($row = $weeklyResult->fetch_assoc()) {
    $weeklySales[$row['sale_date']] = (float) $row['sales_total'];
}

$weekDays = [];
$weeklyPeak = $weeklySales ? max($weeklySales) : 0.0;
for ($daysBack = 6; $daysBack >= 0; $daysBack--) {
    $date = $today->modify('-' . $daysBack . ' days');
    $amount = $weeklySales[$date->format('Y-m-d')] ?? 0.0;
    $weekDays[] = [
        'label' => $date->format('D'),
        'amount' => $amount,
        'height' => $amount > 0 ? max(6, (int) round($amount / max(1, $weeklyPeak) * 100)) : 3,
    ];
}

$monthlyWeeks = [];
for ($weeksBack = 3; $weeksBack >= 0; $weeksBack--) {
    $end = $today->modify('-' . ($weeksBack * 7) . ' days')->modify('+1 day')->format('Y-m-d') . ' 00:00:00';
    $start = (new DateTimeImmutable(substr($end, 0, 10)))->modify('-7 days')->format('Y-m-d') . ' 00:00:00';
    $summary = salesReportSummary($conn, $start, $end);
    $monthlyWeeks[] = [
        'label' => 'Week ' . (4 - $weeksBack),
        'amount' => (float) $summary['sales_total'],
    ];
}
$monthlyPeak = $monthlyWeeks ? max(array_column($monthlyWeeks, 'amount')) : 0.0;
foreach ($monthlyWeeks as &$week) {
    $week['height'] = $week['amount'] > 0 ? max(8, (int) round($week['amount'] / max(1, $monthlyPeak) * 100)) : 4;
}
unset($week);

$topItemsQuery = $conn->prepare(
    'SELECT oi.item_name, SUM(oi.quantity) AS quantity_sold, SUM(oi.line_total) AS sales_total
     FROM order_items oi
     INNER JOIN orders o ON o.id = oi.order_id
     WHERE o.created_at >= ? AND o.created_at < ?
     GROUP BY oi.item_name
     ORDER BY quantity_sold DESC, sales_total DESC, oi.item_name ASC
     LIMIT 8'
);
$topItemsQuery->bind_param('ss', $rangeStart, $rangeEnd);
$topItemsQuery->execute();
$topItems = $topItemsQuery->get_result()->fetch_all(MYSQLI_ASSOC);

$typeQuery = $conn->prepare(
    'SELECT order_type, COUNT(*) AS order_count, COALESCE(SUM(total), 0) AS sales_total
     FROM orders
     WHERE created_at >= ? AND created_at < ?
     GROUP BY order_type
     ORDER BY sales_total DESC'
);
$typeQuery->bind_param('ss', $rangeStart, $rangeEnd);
$typeQuery->execute();
$orderTypeTotals = $typeQuery->get_result()->fetch_all(MYSQLI_ASSOC);

$dateConditions = 'o.created_at >= ? AND o.created_at < ?';
$itemSearch = '%' . $searchInput . '%';
$orderSearch = '%' . $searchInput . '%';
$recentOrdersQuery = $conn->prepare(
    "SELECT o.id, o.created_at, o.customer_first_name, o.customer_last_name, o.total, o.status,
            COALESCE(GROUP_CONCAT(CONCAT(oi.item_name, ' ×', oi.quantity) ORDER BY oi.id SEPARATOR ', '), 'No items') AS items
     FROM orders o
     LEFT JOIN order_items oi ON oi.order_id = o.id
     WHERE $dateConditions
       AND (
            ? = ''
            OR CAST(o.id AS CHAR) LIKE ?
            OR DATE_FORMAT(o.created_at, '%Y-%m-%d %H:%i') LIKE ?
            OR o.customer_first_name LIKE ?
            OR o.customer_last_name LIKE ?
            OR EXISTS (
                SELECT 1 FROM order_items searched_items
                WHERE searched_items.order_id = o.id AND searched_items.item_name LIKE ?
            )
       )
     GROUP BY o.id, o.created_at, o.customer_first_name, o.customer_last_name, o.total, o.status
     ORDER BY o.created_at DESC, o.id DESC
     LIMIT 100"
);
$recentOrdersQuery->bind_param('ssssssss', $rangeStart, $rangeEnd, $searchInput, $orderSearch, $orderSearch, $orderSearch, $orderSearch, $itemSearch);
$recentOrdersQuery->execute();
$recentSales = $recentOrdersQuery->get_result()->fetch_all(MYSQLI_ASSOC);

function salesReportEscape($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function salesReportMoney($value): string
{
    return '₱' . number_format((float) $value, 2);
}

function salesReportStatusClass($status): string
{
    $status = strtolower(trim((string) $status));
    return preg_match('/^[a-z ]+$/', $status) ? str_replace(' ', '-', $status) : 'unknown';
}
