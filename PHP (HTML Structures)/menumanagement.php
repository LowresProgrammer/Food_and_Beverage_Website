<?php
// Render the administrator menu catalog and its add, edit, and delete controls.
require_once __DIR__ . '/../PHP/menumanagement.php';

$activeFilters = '&search=' . rawurlencode($search) . '&category=' . rawurlencode($categoryFilter);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#67349a">
    <title>SERVE | Menu Management</title>
    <link rel="stylesheet" href="../CSS/menumanagement.css?v=<?= filemtime(__DIR__ . '/../CSS/menumanagement.css'); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;800&family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="../JavaScript/menumanagement.js?v=<?= filemtime(__DIR__ . '/../JavaScript/menumanagement.js'); ?>" defer></script>
</head>
<body>
    <div class="menu-shell">
        <header class="menu-header">
            <a class="menu-brand" href="admindashboard.php" aria-label="SERVE admin dashboard">SERVE</a>
            <label class="menu-header-search">
                <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                <span class="sr-only">Search menu items</span>
                <input id="header-menu-search" type="search" value="<?= menuManagementEscape($search); ?>" placeholder="Search...">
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

        <main class="menu-main">
            <div class="menu-heading">
                <div>
                    <h1>Menu Management</h1>
                    <p>Manage your cafe's menu items</p>
                </div>
                <form class="menu-search-form" id="menu-filters" method="get">
                    <label class="menu-search">
                        <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                        <span class="sr-only">Search menu items</span>
                        <input id="menu-search-input" type="search" name="search" value="<?= menuManagementEscape($search); ?>" placeholder="Search menu items...">
                    </label>
                    <input type="hidden" name="category" value="<?= menuManagementEscape($categoryFilter); ?>">
                </form>
                <a class="add-menu-button" href="menumanagementaddingitems.php">
                    <i class="fa-solid fa-plus" aria-hidden="true"></i> Add Menu Items
                </a>
            </div>

            <?php if ($notice !== ''): ?>
                <p class="menu-message success" role="status"><?= menuManagementEscape($notice); ?></p>
            <?php endif; ?>
            <?php if ($error !== ''): ?>
                <p class="menu-message error" role="alert"><?= menuManagementEscape($error); ?></p>
            <?php endif; ?>

            <div class="category-tabs" role="group" aria-label="Filter menu by category">
                <a class="<?= $categoryFilter === 'all' ? 'active' : ''; ?>" href="?search=<?= rawurlencode($search); ?>&amp;category=all">All</a>
                <?php foreach ($categories as $category): ?>
                    <a class="<?= $categoryFilter === $category ? 'active' : ''; ?>" href="?search=<?= rawurlencode($search); ?>&amp;category=<?= rawurlencode($category); ?>"><?= menuManagementEscape($category); ?></a>
                <?php endforeach; ?>
            </div>

            <section class="menu-table-panel" aria-label="Menu items">
                <div class="menu-table-scroll">
                    <table class="menu-table">
                        <thead>
                            <tr><th scope="col">Name</th><th scope="col">Category</th><th scope="col">Price</th><th scope="col">Status</th><th scope="col">Action</th></tr>
                        </thead>
                        <tbody>
                            <?php if ($menuItems): ?>
                                <?php foreach ($menuItems as $item): ?>
                                    <?php $editUrl = 'menumanagement.php?edit=' . (int) $item['id'] . '&page=' . $page . $activeFilters; ?>
                                    <tr>
                                        <td class="menu-item-name"><?= menuManagementEscape($item['name']); ?></td>
                                        <td><span class="menu-category-badge"><?= menuManagementEscape($item['category']); ?></span></td>
                                        <td class="menu-price">₱ <?= number_format((float) $item['price'], 2); ?></td>
                                        <td>
                                            <form action="menumanagement.php" method="post" class="availability-form">
                                                <input type="hidden" name="csrf_token" value="<?= menuManagementEscape($_SESSION['menu_management_token']); ?>">
                                                <input type="hidden" name="action" value="availability">
                                                <input type="hidden" name="menu_item_id" value="<?= (int) $item['id']; ?>">
                                                <input type="hidden" name="is_available" value="<?= $item['is_available'] ? '0' : '1'; ?>">
                                                <button class="menu-status <?= $item['is_available'] ? 'available' : 'unavailable'; ?>" type="submit" aria-label="Set <?= menuManagementEscape($item['name']); ?> <?= $item['is_available'] ? 'out of stock' : 'available'; ?>">
                                                    <?= $item['is_available'] ? 'Available' : 'Out of Stock'; ?>
                                                </button>
                                            </form>
                                        </td>
                                        <td>
                                            <div class="menu-row-actions">
                                                <a class="menu-icon-button edit" href="<?= menuManagementEscape($editUrl); ?>" aria-label="Edit <?= menuManagementEscape($item['name']); ?>"><i class="fa-regular fa-pen-to-square" aria-hidden="true"></i></a>
                                                <form action="menumanagement.php" method="post" data-delete-menu-item data-item-name="<?= menuManagementEscape($item['name']); ?>">
                                                    <input type="hidden" name="csrf_token" value="<?= menuManagementEscape($_SESSION['menu_management_token']); ?>">
                                                    <input type="hidden" name="action" value="delete">
                                                    <input type="hidden" name="menu_item_id" value="<?= (int) $item['id']; ?>">
                                                    <button class="menu-icon-button delete" type="submit" aria-label="Delete <?= menuManagementEscape($item['name']); ?>"><i class="fa-regular fa-trash-can" aria-hidden="true"></i></button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td colspan="5" class="empty-menu">No menu items match your search.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
                <div class="menu-table-footer">
                    <span>Showing <?= $rangeStart; ?>-<?= $rangeEnd; ?> out of <?= number_format($totalItems); ?> items</span>
                    <nav class="menu-pagination" aria-label="Menu pages">
                        <?php if ($page > 1): ?>
                            <a href="?page=<?= $page - 1; ?><?= $activeFilters; ?>" aria-label="Previous page"><i class="fa-solid fa-chevron-left" aria-hidden="true"></i></a>
                        <?php else: ?>
                            <span class="disabled" aria-hidden="true"><i class="fa-solid fa-chevron-left"></i></span>
                        <?php endif; ?>
                        <?php for ($pageNumber = 1; $pageNumber <= $totalPages; $pageNumber++): ?>
                            <a class="<?= $pageNumber === $page ? 'active' : ''; ?>" href="?page=<?= $pageNumber; ?><?= $activeFilters; ?>" aria-label="Page <?= $pageNumber; ?>" <?= $pageNumber === $page ? 'aria-current="page"' : ''; ?>><?= $pageNumber; ?></a>
                        <?php endfor; ?>
                        <?php if ($page < $totalPages): ?>
                            <a href="?page=<?= $page + 1; ?><?= $activeFilters; ?>" aria-label="Next page"><i class="fa-solid fa-chevron-right" aria-hidden="true"></i></a>
                        <?php else: ?>
                            <span class="disabled" aria-hidden="true"><i class="fa-solid fa-chevron-right"></i></span>
                        <?php endif; ?>
                    </nav>
                </div>
            </section>
        </main>

        <footer class="menu-footer">
            <span>All rights reserved <?= date('Y'); ?>.</span>
            <a href="#about">About Us</a>
            <a href="#stores">Stores</a>
            <a href="#terms">Terms &amp; Conditions</a>
        </footer>
    </div>

    <div class="menu-editor-backdrop<?= $showEditor ? ' is-visible' : ''; ?>" data-menu-editor aria-hidden="<?= $showEditor ? 'false' : 'true'; ?>">
        <section class="menu-editor" role="dialog" aria-modal="true" aria-labelledby="menu-editor-title">
            <div class="menu-editor-heading">
                <h2 id="menu-editor-title"><?= $formItemId ? 'Edit Menu Item' : 'Add Menu Item'; ?></h2>
                <button type="button" class="menu-editor-close" data-close-menu-editor aria-label="Close dialog"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
            </div>
            <form action="menumanagement.php" method="post" class="menu-editor-form">
                <input type="hidden" name="csrf_token" value="<?= menuManagementEscape($_SESSION['menu_management_token']); ?>">
                <input type="hidden" name="action" value="save">
                <input type="hidden" name="menu_item_id" value="<?= $formItemId; ?>">
                <label><span>Item Name</span><input type="text" name="name" maxlength="100" value="<?= menuManagementEscape($formItem['name']); ?>" required></label>
                <label><span>Category</span><input type="text" name="category" maxlength="50" list="menu-categories" value="<?= menuManagementEscape($formItem['category']); ?>" required><datalist id="menu-categories"><?php foreach ($categories as $category): ?><option value="<?= menuManagementEscape($category); ?>"><?php endforeach; ?></datalist></label>
                <label><span>Price (₱)</span><input type="number" name="price" min="0" max="99999999.99" step="0.01" value="<?= menuManagementEscape($formItem['price']); ?>" required></label>
                <label><span>Description</span><textarea name="description" maxlength="255" rows="3"><?= menuManagementEscape($formItem['description']); ?></textarea></label>
                <label class="menu-availability-choice"><input type="checkbox" name="is_available" value="1" <?= !empty($formItem['is_available']) ? 'checked' : ''; ?>><span>Available for orders</span></label>
                <div class="menu-editor-actions">
                    <button type="button" class="menu-cancel-button" data-close-menu-editor>Cancel</button>
                    <button type="submit" class="menu-save-button"><?= $formItemId ? 'Save Changes' : 'Add Menu Item'; ?></button>
                </div>
            </form>
        </section>
    </div>
</body>
</html>