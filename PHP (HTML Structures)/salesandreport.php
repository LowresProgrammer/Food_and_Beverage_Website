<?php
// Present sales summaries and recent order records prepared by the report controller.
require_once __DIR__ . '/../PHP/salesandreport.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#67349a">
    <title>SERVE | Sales and Report</title>
    <link rel="stylesheet" href="../CSS/staff.css?v=<?= filemtime(__DIR__ . '/../CSS/staff.css'); ?>">
    <link rel="stylesheet" href="../CSS/salesandreport.css?v=<?= filemtime(__DIR__ . '/../CSS/salesandreport.css'); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
    <script src="../JavaScript/salesandreport.js?v=<?= filemtime(__DIR__ . '/../JavaScript/salesandreport.js'); ?>" defer></script>
</head>
<body>
    <div class="sales-report-shell">
        <header class="staff-header sales-report-header">
            <a class="staff-brand" href="admindashboard.php">SERVE</a>
            <label class="header-search">
                <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                <span class="sr-only">Search report orders</span>
                <input type="search" id="header-report-search" value="<?= salesReportEscape($searchInput); ?>" placeholder="Search..." autocomplete="off">
            </label>
            <button class="staff-menu-toggle" type="button" aria-controls="sales-report-navigation" aria-expanded="false" aria-label="Open navigation">
                <i class="fa-solid fa-bars" aria-hidden="true"></i>
            </button>
            <nav class="staff-nav" id="sales-report-navigation" aria-label="Main navigation">
                <a href="admindashboard.php">Dashboard</a>
                <a href="menumanagement.php">Menu</a>
                <a href="staffmanagement.php">Staff</a>
                <a href="recipeandingredient.php">Recipe</a>
                <a href="salesandreport.php" aria-current="page">Sales</a>
                <form action="../PHP/logout.php" method="post">
                    <input type="hidden" name="csrf_token" value="<?= salesReportEscape($_SESSION['logout_token']); ?>">
                    <button class="header-logout" type="submit">
                        <i class="fa-solid fa-right-from-bracket" aria-hidden="true"></i>
                        Log Out
                    </button>
                </form>
            </nav>
        </header>

        <main class="sales-report-main">
            <div class="sales-report-heading">
                <div>
                    <h1>Sales and Report</h1>
                    <p>View order details, payment information, and generate sales reports.</p>
                </div>
                <form class="report-filters" method="get" action="salesandreport.php">
                    <label>
                        <span>From</span>
                        <input type="date" name="from" value="<?= salesReportEscape($fromDate); ?>">
                    </label>
                    <label>
                        <span>To</span>
                        <input type="date" name="to" value="<?= salesReportEscape($toDate); ?>">
                    </label>
                    <input type="hidden" name="search" value="<?= salesReportEscape($searchInput); ?>">
                    <button type="submit"><i class="fa-solid fa-filter" aria-hidden="true"></i> Apply</button>
                </form>
            </div>

            <?php if ($reportError !== null): ?>
                <p class="report-message" role="alert"><?= salesReportEscape($reportError); ?></p>
            <?php endif; ?>

            <div class="sales-report-grid">
                <section class="report-card daily-report" aria-labelledby="daily-report-title">
                    <div class="report-card-heading">
                        <h2 id="daily-report-title">Daily Sales Report</h2>
                        <span><?= $today->format('M j'); ?></span>
                    </div>
                    <div class="report-metric-grid">
                        <article>
                            <span>Total Sales</span>
                            <strong><?= salesReportMoney($daySummary['sales_total']); ?></strong>
                        </article>
                        <article>
                            <span>Total Orders</span>
                            <strong><?= number_format((int) $daySummary['order_count']); ?></strong>
                        </article>
                        <article>
                            <span>Avg. Order Value</span>
                            <strong><?= salesReportMoney($daySummary['average_order']); ?></strong>
                        </article>
                    </div>
                    <div class="report-subsection">
                        <h3>Sales Breakdown · Selected Period</h3>
                        <div class="sales-breakdown">
                            <?php if ($orderTypeTotals): ?>
                                <?php foreach ($orderTypeTotals as $index => $type): ?>
                                    <div class="breakdown-row">
                                        <span class="breakdown-dot dot-<?= $index % 4; ?>" aria-hidden="true"></span>
                                        <span><?= salesReportEscape(ucfirst($type['order_type'])); ?></span>
                                        <strong><?= (int) $type['order_count']; ?></strong>
                                        <span><?= salesReportMoney($type['sales_total']); ?></span>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <p class="report-empty">No sales for this period.</p>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="report-subsection daily-recent">
                        <h3>Recent Orders Today</h3>
                        <div class="mini-orders">
                            <?php
                            $todayOrdersQuery = $conn->prepare(
                                "SELECT o.id, o.created_at, o.total,
                                        COALESCE(GROUP_CONCAT(CONCAT(oi.item_name, ' ×', oi.quantity) ORDER BY oi.id SEPARATOR ', '), 'No items') AS items
                                 FROM orders o
                                 LEFT JOIN order_items oi ON oi.order_id = o.id
                                 WHERE o.created_at >= ? AND o.created_at < ?
                                 GROUP BY o.id, o.created_at, o.total
                                 ORDER BY o.created_at DESC, o.id DESC
                                 LIMIT 5"
                            );
                            $todayStart = $today->format('Y-m-d') . ' 00:00:00';
                            $todayOrdersEnd = $today->modify('+1 day')->format('Y-m-d') . ' 00:00:00';
                            $todayOrdersQuery->bind_param('ss', $todayStart, $todayOrdersEnd);
                            $todayOrdersQuery->execute();
                            $todayOrders = $todayOrdersQuery->get_result()->fetch_all(MYSQLI_ASSOC);
                            ?>
                            <?php if ($todayOrders): ?>
                                <?php foreach ($todayOrders as $todayOrder): ?>
                                    <div class="mini-order">
                                        <span>#<?= (int) $todayOrder['id']; ?></span>
                                        <span><?= date('g:i A', strtotime($todayOrder['created_at'])); ?></span>
                                        <span title="<?= salesReportEscape($todayOrder['items']); ?>"><?= salesReportEscape($todayOrder['items']); ?></span>
                                        <strong><?= salesReportMoney($todayOrder['total']); ?></strong>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <p class="report-empty">No orders placed today.</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </section>

                <section class="report-card weekly-report" aria-labelledby="weekly-report-title">
                    <div class="report-card-heading">
                        <h2 id="weekly-report-title">Weekly Sales Report</h2>
                        <span><?= salesReportMoney($weekSummary['sales_total']); ?></span>
                    </div>
                    <div class="report-metric-grid">
                        <article>
                            <span>Total Sales</span>
                            <strong><?= salesReportMoney($weekSummary['sales_total']); ?></strong>
                        </article>
                        <article>
                            <span>Total Orders</span>
                            <strong><?= number_format((int) $weekSummary['order_count']); ?></strong>
                        </article>
                        <article>
                            <span>Avg. Order Value</span>
                            <strong><?= salesReportMoney($weekSummary['average_order']); ?></strong>
                        </article>
                    </div>
                    <div class="report-subsection chart-subsection">
                        <h3>Sales Overview · Last 7 Days</h3>
                        <div class="bar-chart" role="img" aria-label="Daily sales for the last seven days">
                            <?php foreach ($weekDays as $day): ?>
                                <div class="bar-chart-column" title="<?= salesReportEscape($day['label'] . ': ' . salesReportMoney($day['amount'])); ?>">
                                    <span class="bar-value"><?= salesReportMoney($day['amount']); ?></span>
                                    <span class="bar-track"><span class="bar-fill" style="--bar-height: <?= (int) $day['height']; ?>%"></span></span>
                                    <span class="bar-label"><?= salesReportEscape($day['label']); ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <div class="report-subsection top-items-section">
                        <h3>Top Selling Items</h3>
                        <div class="top-items-table">
                            <div class="top-items-header"><span>Item</span><span>Qty Sold</span><span>Total Sales</span></div>
                            <?php if ($topItems): ?>
                                <?php foreach ($topItems as $item): ?>
                                    <div class="top-item-row">
                                        <span><?= salesReportEscape($item['item_name']); ?></span>
                                        <span><?= number_format((int) $item['quantity_sold']); ?></span>
                                        <span><?= salesReportMoney($item['sales_total']); ?></span>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <p class="report-empty">No items sold in this period.</p>
                            <?php endif; ?>
                        </div>
                    </div>
                </section>

                <section class="report-card monthly-report" aria-labelledby="monthly-report-title">
                    <div class="report-card-heading">
                        <h2 id="monthly-report-title">Monthly Sales Report</h2>
                        <span><?= $today->format('F Y'); ?></span>
                    </div>
                    <div class="report-metric-grid">
                        <article>
                            <span>Total Sales</span>
                            <strong><?= salesReportMoney($monthSummary['sales_total']); ?></strong>
                        </article>
                        <article>
                            <span>Total Orders</span>
                            <strong><?= number_format((int) $monthSummary['order_count']); ?></strong>
                        </article>
                        <article>
                            <span>Avg. Order Value</span>
                            <strong><?= salesReportMoney($monthSummary['average_order']); ?></strong>
                        </article>
                    </div>
                    <div class="report-subsection chart-subsection">
                        <h3>Sales Trend · Recent 4 Weeks</h3>
                        <div class="trend-chart" role="img" aria-label="Weekly sales trend for the recent four weeks">
                            <?php foreach ($monthlyWeeks as $week): ?>
                                <div class="trend-column" title="<?= salesReportEscape($week['label'] . ': ' . salesReportMoney($week['amount'])); ?>">
                                    <span class="trend-track"><span class="trend-fill" style="--bar-height: <?= (int) $week['height']; ?>%"></span></span>
                                    <span class="trend-label"><?= salesReportEscape($week['label']); ?></span>
                                    <span class="trend-value"><?= salesReportMoney($week['amount']); ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <div class="monthly-summary">
                        <i class="fa-solid fa-chart-line" aria-hidden="true"></i>
                        <p>Monthly totals include sales recorded from the first day of this month through today.</p>
                    </div>
                </section>
            </div>

            <section class="recent-sales-panel" aria-labelledby="recent-sales-title">
                <div class="recent-sales-heading">
                    <div>
                        <h2 id="recent-sales-title">Recent Sales Records</h2>
                        <p>Showing up to 100 orders from <?= salesReportEscape($fromDate); ?> to <?= salesReportEscape($toDate); ?>.</p>
                    </div>
                    <form class="sales-record-search" method="get" action="salesandreport.php">
                        <input type="hidden" name="from" value="<?= salesReportEscape($fromDate); ?>">
                        <input type="hidden" name="to" value="<?= salesReportEscape($toDate); ?>">
                        <label>
                            <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                            <span class="sr-only">Search by date, order, customer, or item</span>
                            <input type="search" id="sales-record-search" name="search" value="<?= salesReportEscape($searchInput); ?>" placeholder="Search date, order, or item...">
                        </label>
                        <button type="submit">Search</button>
                    </form>
                </div>
                <div class="recent-sales-table-wrap">
                    <table class="recent-sales-table">
                        <thead>
                            <tr>
                                <th scope="col">Date &amp; Time</th>
                                <th scope="col">Order #</th>
                                <th scope="col">Items</th>
                                <th scope="col">Total Amount</th>
                                <th scope="col">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($recentSales): ?>
                                <?php foreach ($recentSales as $sale): ?>
                                    <tr>
                                        <td><?= date('M j, Y · g:i A', strtotime($sale['created_at'])); ?></td>
                                        <td>#<?= (int) $sale['id']; ?></td>
                                        <td title="<?= salesReportEscape($sale['items']); ?>"><?= salesReportEscape($sale['items']); ?></td>
                                        <td><?= salesReportMoney($sale['total']); ?></td>
                                        <td><span class="report-status status-<?= salesReportEscape(salesReportStatusClass($sale['status'])); ?>"><?= salesReportEscape(ucwords($sale['status'])); ?></span></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td class="report-empty table-empty" colspan="5">No sales records found for the selected period.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        </main>

        <footer class="staff-footer">
            <span>All rights reserved 2026.</span>
            <a href="#about">About Us</a>
            <a href="#stores">Stores</a>
            <a href="#terms">Terms &amp; Conditions</a>
        </footer>
    </div>
</body>
</html>
