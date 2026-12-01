<?php
// Render the form for creating or editing a menu item using the menu controller.
require_once __DIR__ . '/../PHP/menumanagement.php';
$menuFormCategories = array_values(array_unique(array_merge($categories, ['Appetizer'])));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#67349a">
    <title>SERVE | Add Menu Item</title>
    <link rel="stylesheet" href="../CSS/menumanagement.css?v=<?= filemtime(__DIR__ . '/../CSS/menumanagement.css'); ?>">
    <link rel="stylesheet" href="../CSS/menumanagementaddingitems.css?v=<?= filemtime(__DIR__ . '/../CSS/menumanagementaddingitems.css'); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;800&family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="../JavaScript/menumanagement.js?v=<?= filemtime(__DIR__ . '/../JavaScript/menumanagement.js'); ?>" defer></script>
</head>
<body>
    <div class="menu-shell menu-adding-shell">
        <header class="menu-header">
            <a class="menu-brand" href="admindashboard.php" aria-label="SERVE admin dashboard">SERVE</a>
            <label class="menu-header-search">
                <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                <span class="sr-only">Search menu items</span>
                <input id="header-menu-search" type="search" placeholder="Search...">
            </label>
            <button class="menu-nav-toggle" type="button" aria-controls="menu-navigation" aria-expanded="false" aria-label="Open navigation">
                <i class="fa-solid fa-bars" aria-hidden="true"></i>
            </button>
            <nav class="menu-navigation" id="menu-navigation" aria-label="Main navigation">
                <a href="admindashboard.php">Dashboard</a>
                <a href="menumanagement.php" aria-current="page">Menu</a>
                <a href="staffmanagement.php">Staff</a>
                <a href="recipeandingredient.php">Recipe</a>
                <a href="salesandreport.php">Sales</a>
                <form action="../PHP/logout.php" method="post">
                    <input type="hidden" name="csrf_token" value="<?= menuManagementEscape($_SESSION['logout_token']); ?>">
                    <button type="submit"><i class="fa-solid fa-right-from-bracket" aria-hidden="true"></i> Log Out</button>
                </form>
            </nav>
        </header>

        <main class="menu-add-main">
            <div class="menu-add-page-heading">
                <a class="menu-add-back" href="menumanagement.php" aria-label="Back to menu management">
                    <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
                </a>
                <div>
                    <h1>Add Menu Items</h1>
                    <p>Create a menu item and set up details, price, availability, and category.</p>
                </div>
            </div>

            <?php if ($error !== ''): ?>
                <p class="menu-message error" role="alert"><?= menuManagementEscape($error); ?></p>
            <?php endif; ?>

            <section class="menu-add-card" aria-labelledby="menu-add-details-title">
                <h2 id="menu-add-details-title"><i class="fa-solid fa-file-lines" aria-hidden="true"></i> Item Details</h2>
                <form action="menumanagementaddingitems.php" method="post" class="menu-add-form">
                    <input type="hidden" name="csrf_token" value="<?= menuManagementEscape($_SESSION['menu_management_token']); ?>">
                    <input type="hidden" name="action" value="save">
                    <input type="hidden" name="menu_item_id" value="">

                    <label class="menu-add-field">
                        <span>Item Name <b>*</b></span>
                        <input type="text" name="name" maxlength="100" value="<?= menuManagementEscape($formItem['name']); ?>" placeholder="Enter item name" required>
                    </label>
                    <label class="menu-add-field">
                        <span>Category <b>*</b></span>
                        <select name="category" required>
                            <option value="" disabled <?= $formItem['category'] === '' ? 'selected' : ''; ?>>Select Category</option>
                            <?php foreach ($menuFormCategories as $category): ?>
                                <option value="<?= menuManagementEscape($category); ?>" <?= $formItem['category'] === $category ? 'selected' : ''; ?>><?= menuManagementEscape($category); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label class="menu-add-field">
                        <span>Price <b>*</b></span>
                        <input type="number" name="price" min="0" max="99999999.99" step="0.01" value="<?= menuManagementEscape($formItem['price']); ?>" placeholder="₱ 0.00" required>
                    </label>
                    <label class="menu-add-field">
                        <span>Status <b>*</b></span>
                        <select name="is_available" required>
                            <option value="1" <?= !empty($formItem['is_available']) ? 'selected' : ''; ?>>Available</option>
                            <option value="0" <?= empty($formItem['is_available']) ? 'selected' : ''; ?>>Out of Stock</option>
                        </select>
                    </label>
                    <label class="menu-add-field menu-add-description">
                        <span>Description <b>*</b></span>
                        <textarea name="description" maxlength="255" rows="4" placeholder="Enter product description" required><?= menuManagementEscape($formItem['description']); ?></textarea>
                    </label>
                    <div class="menu-add-actions">
                        <a class="menu-add-cancel" href="menumanagement.php">Cancel</a>
                        <button class="menu-add-submit" type="submit">Save Menu Item</button>
                    </div>
                </form>
            </section>
        </main>

        <footer class="menu-footer">
            <span>All rights reserved <?= date('Y'); ?>.</span>
            <a href="#about">About Us</a>
            <a href="#stores">Stores</a>
            <a href="#terms">Terms &amp; Conditions</a>
        </footer>
    </div>
</body>
</html>