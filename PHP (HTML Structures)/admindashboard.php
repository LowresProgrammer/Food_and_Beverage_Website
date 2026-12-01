<?php
// Render the administrator dashboard using the data prepared by its controller.
require_once __DIR__ . '/../PHP/admindashboard.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#67349a">
    <title>SERVE | Admin Dashboard</title>
    <link rel="stylesheet" href="../CSS/admindashboard.css?v=<?= filemtime(__DIR__ . '/../CSS/admindashboard.css'); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;800&family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="../JavaScript/admindashboard.js?v=<?= filemtime(__DIR__ . '/../JavaScript/admindashboard.js'); ?>" defer></script>
</head>

<body>
    <div class="admin-shell">
        <!-- Admin navigation, dashboard search, and protected logout action. -->
        <header class="admin-header">
            <a class="admin-brand" href="admindashboard.php" aria-label="SERVE admin dashboard">SERVE</a>
            <label class="admin-search">
                <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                <span class="sr-only">Search dashboard</span>
                <input id="dashboard-search" type="search" placeholder="Search..." autocomplete="off">
            </label>
            <button class="nav-toggle" type="button" aria-controls="admin-navigation" aria-expanded="false" aria-label="Open navigation">
                <i class="fa-solid fa-bars" aria-hidden="true"></i>
            </button>
            <nav class="admin-nav" id="admin-navigation" aria-label="Main navigation">
                <a href="admindashboard.php" aria-current="page">Dashboard</a>
                <a href="menumanagement.php">Menu</a>
                <a href="staffmanagement.php">Staff</a>
                <a href="recipeandingredient.php">Recipe</a>
                <a href="salesandreport.php">Sales</a>
                <form action="../PHP/logout.php" method="post">
                    <input type="hidden" name="csrf_token" value="<?= adminEscape($_SESSION['logout_token']); ?>">
                    <button class="admin-logout" type="submit">
                        <i class="fa-solid fa-right-from-bracket" aria-hidden="true"></i>
                        Log Out
                    </button>
                </form>
            </nav>
        </header>

        <main class="admin-main" id="dashboard">
            <!-- Top-level business metrics. -->
            <section class="welcome-panel" aria-labelledby="welcome-title">
                <h1 id="welcome-title">Welcome, Admin!</h1>
                <p>View and manage all sales transactions, customer information, and order history.</p>
                <div class="metric-grid">
                    <article class="metric-card" id="orders-overview">
                        <h2>Total Orders</h2>
                        <p><?= number_format($totalOrders); ?></p>
                    </article>
                    <article class="metric-card">
                        <h2>Revenue Today</h2>
                        <p><?= adminMoney($revenueToday); ?></p>
                    </article>
                    <article class="metric-card" id="customer-overview">
                        <h2>Customers</h2>
                        <p><?= number_format($customerCount); ?></p>
                    </article>
                </div>
            </section>

            <div class="dashboard-grid">
                <!-- Seven-day sales and order-status visualizations. -->
                <section class="dashboard-card sales-card" id="sales-overview" aria-labelledby="sales-title">
                    <div class="card-heading">
                        <div>
                            <h2 id="sales-title">Sales Overview</h2>
                            <p>Total sales for the last 7 days</p>
                        </div>
                        <strong class="sales-total">7-day total <?= adminMoney($salesPeriodTotal); ?></strong>
                    </div>
                    <div class="sales-chart" role="img" aria-label="Daily sales for the last seven days">
                        <?php foreach ($salesDays as $day): ?>
                            <div class="sales-column" title="<?= adminEscape($day['label'] . ': ' . adminMoney($day['amount'])); ?>">
                                <span class="sales-bar" style="--bar-height: <?= (int) $day['height']; ?>%"></span>
                                <span class="sales-day"><?= adminEscape($day['label']); ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </section>

                <section class="dashboard-card status-card" aria-labelledby="status-title">
                    <h2 id="status-title">Order Status</h2>
                    <div class="status-content">
                        <div class="status-donut" style="<?= adminEscape($statusChartStyle); ?>" role="img" aria-label="Order status breakdown"></div>
                        <ul class="status-legend">
                            <?php foreach ($statusCounts as $statusName => $count): ?>
                                <li class="status-<?= adminEscape(str_replace(' ', '-', $statusName)); ?>">
                                    <span aria-hidden="true"></span>
                                    <span><?= adminEscape(ucwords($statusName)); ?></span>
                                    <strong><?= number_format($count); ?></strong>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </section>

                <!-- Latest saved orders, including customer, items, total, status, and time. -->
                <section class="dashboard-card recent-card" id="recent-orders" aria-labelledby="recent-title">
                    <div class="card-heading">
                        <h2 id="recent-title">Recent Orders</h2>
                    </div>
                    <div class="table-scroll">
                        <table class="orders-table">
                            <thead>
                                <tr>
                                    <th scope="col">Order ID</th>
                                    <th scope="col">Customer</th>
                                    <th scope="col">Items</th>
                                    <th scope="col">Total</th>
                                    <th scope="col">Status</th>
                                    <th scope="col">Time</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($recentOrders): ?>
                                    <?php foreach ($recentOrders as $order): ?>
                                        <?php $customerName = trim($order['customer_first_name'] . ' ' . $order['customer_last_name']); ?>
                                        <tr data-searchable>
                                            <td>#<?= (int) $order['id']; ?></td>
                                            <td><?= adminEscape($customerName !== '' ? $customerName : 'Customer'); ?></td>
                                            <td class="order-items-cell" title="<?= adminEscape($order['items']); ?>"><?= adminEscape($order['items']); ?></td>
                                            <td><?= adminMoney($order['total']); ?></td>
                                            <td><span class="order-status <?= adminEscape(adminStatusClass($order['status'])); ?>"><?= adminEscape(ucwords($order['status'])); ?></span></td>
                                            <td><?= adminEscape(date('M j, g:i a', strtotime($order['created_at']))); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="6" class="empty-row">No orders have been recorded yet.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                        <p class="search-empty" hidden>No orders match your search.</p>
                    </div>
                </section>

            </div>
        </main>

        <footer class="admin-footer">
            <span>All rights reserved <?= date('Y'); ?>.</span>
            <a href="#about">About Us</a>
            <a href="#stores">Stores</a>
            <a href="#terms">Terms &amp; Conditions</a>
        </footer>
    </div>
</body>
</html>
