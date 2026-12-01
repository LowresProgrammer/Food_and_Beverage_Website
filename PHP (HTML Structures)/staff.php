<?php
// Render the staff order-taking interface using its server-side order data.
require_once __DIR__ . '/../PHP/staff.php';

// Escape values from the database before inserting them into HTML attributes or text.
function escapeHtml($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

// Build the category filters from the available menu items so they stay in sync.
$categories = ['All'];
foreach ($menuItems as $item) {
    if (!in_array($item['category'], $categories, true)) {
        $categories[] = $item['category'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#67349a">
    <title>SERVE | Staff Order Taking</title>
    <link rel="stylesheet" href="../CSS/staff.css?v=<?= filemtime(__DIR__ . '/../CSS/staff.css'); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
    <script src="../JavaScript/staff.js?v=<?= filemtime(__DIR__ . '/../JavaScript/staff.js'); ?>" defer></script>
</head>
<body>
    <div class="staff-shell">
        <!-- Staff navigation, menu search, and CSRF-protected logout form. -->
        <header class="staff-header">
            <a class="staff-brand" href="staff.php">SERVE</a>
            <label class="header-search">
                <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                <span class="sr-only">Search menu</span>
                <input type="search" id="menu-search" placeholder="Search menu..." autocomplete="off">
            </label>
            <button class="staff-menu-toggle" type="button" aria-controls="staff-navigation" aria-expanded="false" aria-label="Open navigation">
                <i class="fa-solid fa-bars" aria-hidden="true"></i>
            </button>
            <nav class="staff-nav" id="staff-navigation" aria-label="Main navigation">
                <a href="staff.php" aria-current="page">Order Taking</a>
                <a href="../PHP/staffqueue.php">Orders</a>
                <a href="staffrecipeandingredient.php">Recipes</a>
                <form action="../PHP/logout.php" method="post">
                    <input type="hidden" name="csrf_token" value="<?= escapeHtml($_SESSION['logout_token'] ?? ''); ?>">
                    <button class="header-logout" type="submit">
                        <i class="fa-solid fa-right-from-bracket" aria-hidden="true"></i>
                        Log Out
                    </button>
                </form>
            </nav>
        </header>

        <main class="staff-main">
            <?php if ($dashboardNotice !== null): ?>
                <p class="notice success" role="status"><?= escapeHtml($dashboardNotice); ?></p>
            <?php endif; ?>
            <?php if ($dashboardError !== null): ?>
                <p class="notice error" role="alert"><?= escapeHtml($dashboardError); ?></p>
            <?php endif; ?>

            <!-- Current order counts and greeting. -->
            <section class="overview-panel" aria-label="Staff overview">
                <div class="welcome-panel">
                    <h1>Welcome, Staff!</h1>
                    <p>Manage and process customer's order</p>
                </div>

                <section class="status-grid" aria-label="Order status summary">
                    <article class="status-card">
                        <span class="status-icon"><i class="fa-regular fa-clipboard" aria-hidden="true"></i></span>
                        <div><h2>Pending</h2><p><?= $statusCounts['new']; ?></p></div>
                    </article>
                    <article class="status-card">
                        <span class="status-icon"><i class="fa-solid fa-face-smile" aria-hidden="true"></i></span>
                        <div><h2>Preparing</h2><p><?= $statusCounts['preparing']; ?></p></div>
                    </article>
                    <article class="status-card">
                        <span class="status-icon"><i class="fa-solid fa-bell-concierge" aria-hidden="true"></i></span>
                        <div><h2>Serving</h2><p><?= $statusCounts['serving']; ?></p></div>
                    </article>
                    <article class="status-card">
                        <span class="status-icon"><i class="fa-solid fa-bell-concierge" aria-hidden="true"></i></span>
                        <div><h2>Serving</h2><p><?= $statusCounts['serving']; ?></p></div>
                    </article>
                    <article class="status-card">
                        <span class="status-icon"><i class="fa-solid fa-check" aria-hidden="true"></i></span>
                        <div><h2>Completed Orders</h2><p><?= $statusCounts['completed']; ?></p></div>
                    </article>
                </section>
            </section>

            <!-- The order form contains menu selection, customer details, and payment data. -->
            <form class="order-form" id="create-order-form" action="../PHP/staff.php" method="post">
                <input type="hidden" name="csrf_token" value="<?= escapeHtml($orderToken); ?>">
                <input type="hidden" name="order_items" id="order-items-input" value="">
                <p class="client-error" id="client-error" role="alert" hidden></p>

                <section class="create-panel" id="create-order" aria-labelledby="create-title">
                    <div class="section-heading">
                        <div class="heading-title">
                            <span class="heading-icon"><i class="fa-solid fa-circle-plus" aria-hidden="true"></i></span>
                            <h2 id="create-title">Create Order</h2>
                        </div>
                        <button class="menu-items-button" type="button" id="menu-items-button">Menu Items</button>
                    </div>

                    <!-- Search and category filters work with the menu-card list below. -->
                    <div class="menu-workspace">
                        <label class="menu-local-search">
                            <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                            <span class="sr-only">Search menu items</span>
                            <input type="search" id="local-menu-search" placeholder="Search menu items..." autocomplete="off">
                        </label>
                        <nav class="category-filter" aria-label="Filter menu categories">
                            <?php foreach ($categories as $index => $category): ?>
                                <button type="button" class="filter-button" data-category="<?= escapeHtml($category); ?>" aria-pressed="<?= $index === 0 ? 'true' : 'false'; ?>">
                                    <?= escapeHtml($category); ?>
                                </button>
                            <?php endforeach; ?>
                        </nav>

                        <div class="item-picker" aria-live="polite">
                            <?php foreach ($menuItems as $item): ?>
                                <article
                                    class="picker-card"
                                    data-category="<?= escapeHtml($item['category']); ?>"
                                    data-name="<?= escapeHtml(strtolower($item['name'])); ?>"
                                >
                                    <h3><?= escapeHtml($item['name']); ?></h3>
                                    <p><?= escapeHtml($item['description']); ?></p>
                                    <strong class="picker-price">&#8369;<?= number_format((float) $item['price'], 2); ?></strong>
                                    <div class="picker-controls">
                                        <button type="button" class="picker-minus" data-id="<?= (int) $item['id']; ?>" aria-label="Decrease <?= escapeHtml($item['name']); ?> quantity">−</button>
                                        <span data-quantity-for="<?= (int) $item['id']; ?>">0</span>
                                        <button type="button" class="picker-plus" data-id="<?= (int) $item['id']; ?>" data-name="<?= escapeHtml($item['name']); ?>" data-price="<?= number_format((float) $item['price'], 2, '.', ''); ?>" aria-label="Add <?= escapeHtml($item['name']); ?>">+</button>
                                    </div>
                                </article>
                            <?php endforeach; ?>
                            <?php if (empty($menuItems)): ?>
                                <p class="empty-menu">There are no available menu items.</p>
                            <?php endif; ?>
                        </div>
                    </div>

                </section>

                <div class="order-sidebar">
                    <section class="summary-panel" aria-labelledby="summary-title">
                        <div class="section-heading compact-heading">
                            <div class="heading-title">
                                <i class="fa-regular fa-clipboard" aria-hidden="true"></i>
                                <h2 id="summary-title">Order Items</h2>
                            </div>
                        </div>
                        <div class="selected-order-items" aria-live="polite">
                            <p class="summary-empty">No items selected yet.</p>
                        </div>
                        <div class="summary-totals">
                            <div><span>Subtotal</span><strong data-subtotal>&#8369;0.00</strong></div>
                            <div class="summary-total"><span>Total</span><strong data-total>&#8369;0.00</strong></div>
                        </div>
                        <button class="clear-order" type="button" id="clear-order">Clear Order</button>
                        <button class="checkout-button" type="button" data-open-checkout>Proceed to Checkout</button>
                    </section>
                </div>

                <div class="checkout-backdrop" data-checkout aria-hidden="true">
                    <section class="checkout-dialog" role="dialog" aria-modal="true" aria-labelledby="checkout-title">
                        <div class="checkout-heading">
                            <div>
                                <h2 id="checkout-title">Complete Order</h2>
                                <p>Enter customer details and payment to record this order.</p>
                            </div>
                            <button class="checkout-close" type="button" data-close-checkout aria-label="Close checkout"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
                        </div>

                        <section class="customer-panel" aria-labelledby="customer-title">
                            <h3 id="customer-title">Customer Details</h3>
                            <div class="customer-fields">
                                <label for="first-name">First Name</label>
                                <input id="first-name" name="first_name" type="text" maxlength="80" placeholder="Enter first name" required>
                                <label for="last-name">Last Name</label>
                                <input id="last-name" name="last_name" type="text" maxlength="80" placeholder="Enter last name" required>
                                <div class="customer-row">
                                    <div>
                                        <label for="table-number">Table No.</label>
                                        <input id="table-number" name="table_number" type="text" maxlength="20" placeholder="Enter table no.">
                                    </div>
                                    <div>
                                        <label for="order-type">Order Type</label>
                                        <select id="order-type" name="order_type" required>
                                            <option value="dine-in">Dine-in</option>
                                            <option value="takeout">Takeout</option>
                                            <option value="delivery">Delivery</option>
                                        </select>
                                    </div>
                                </div>
                                <label for="special-request">Special Request</label>
                                <textarea id="special-request" name="special_request" maxlength="1000" placeholder="Add notes (e.g. no onions, extra sauce, etc.)"></textarea>
                            </div>
                        </section>

                        <section class="payment-panel" aria-labelledby="payment-title">
                            <h3 id="payment-title">Payment</h3>
                            <label for="amount-received">Amount Received</label>
                            <div class="amount-input">
                                <span>&#8369;</span>
                                <input id="amount-received" name="amount_received" type="number" min="0" step="0.01" placeholder="0.00" required>
                            </div>
                            <p class="change-row">Change <strong data-change>&#8369;0.00</strong></p>
                        </section>
                        <div class="checkout-actions">
                            <button class="checkout-cancel" type="button" data-close-checkout>Back to Order</button>
                            <button class="confirm-order" type="submit">Review Order</button>
                        </div>
                    </section>
                </div>
            </form>
        </main>

        <!-- Footer navigation anchors for the staff page. -->
        <footer class="staff-footer" id="contact">
            <span>All rights reserved 2026.</span>
            <a href="#about">About Us</a>
            <a href="#stores">Stores</a>
            <a href="#terms">Terms &amp; Conditions</a>
        </footer>
    </div>
</body>
</html>
