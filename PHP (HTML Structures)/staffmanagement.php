<?php
// Render the admin staff directory, filters, account editor, and management notices.
require_once __DIR__ . '/../PHP/staffmanagement.php';

$selectedFilters = '&search=' . rawurlencode($search) .
    '&role=' . rawurlencode($roleFilter) . '&status=' . rawurlencode($statusFilter);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#67349a">
    <title>SERVE | Staff Management</title>
    <link rel="stylesheet" href="../CSS/staffmanagement.css?v=<?= filemtime(__DIR__ . '/../CSS/staffmanagement.css'); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;800&family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="../JavaScript/staffmanagement.js?v=<?= filemtime(__DIR__ . '/../JavaScript/staffmanagement.js'); ?>" defer></script>
</head>
<body>
    <div class="management-shell">
        <header class="management-header">
            <a class="management-brand" href="admindashboard.php">SERVE</a>
            <label class="management-search">
                <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                <span class="sr-only">Search staff</span>
                <input id="header-staff-search" type="search" value="<?= staffManagementEscape($search); ?>" placeholder="Search staff...">
            </label>
            <button class="management-menu-toggle" type="button" aria-controls="management-navigation" aria-expanded="false" aria-label="Open navigation">
                <i class="fa-solid fa-bars" aria-hidden="true"></i>
            </button>
            <nav class="management-navigation" id="management-navigation" aria-label="Main navigation">
               <a href="admindashboard.php">Dashboard</a>
               <a href="menumanagement.php">Menu</a>
                <a href="staffmanagement.php" aria-current="page">Staff</a>
                <a href="recipeandingredient.php">Recipe</a>
                <a href="salesandreport.php">Sales</a>
                <form action="../PHP/logout.php" method="post">
                    <input type="hidden" name="csrf_token" value="<?= staffManagementEscape($_SESSION['logout_token']); ?>">
                    <button type="submit"><i class="fa-solid fa-right-from-bracket" aria-hidden="true"></i> Log Out</button>
                </form>
            </nav>
        </header>

        <main class="management-main">
            <div class="page-heading">
                <div>
                    <h1>Manage Staff</h1>
                    <p>View, add, and manage staff accounts and their roles</p>
                </div>
                <a class="add-staff-button" href="?add=1"><i class="fa-solid fa-plus" aria-hidden="true"></i> Add Staff</a>
            </div>

            <?php if ($notice !== ''): ?>
                <p class="management-alert success" role="status"><?= staffManagementEscape($notice); ?></p>
            <?php endif; ?>
            <?php if ($error !== ''): ?>
                <p class="management-alert error" role="alert"><?= staffManagementEscape($error); ?></p>
            <?php endif; ?>

            <div class="management-layout">
                <section class="staff-list-panel" aria-label="Staff accounts">
                    <form class="staff-filters" id="staff-filters" method="get">
                        <label class="filter-search">
                            <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                            <span class="sr-only">Search staff</span>
                            <input id="staff-search" type="search" name="search" value="<?= staffManagementEscape($search); ?>" placeholder="Search staff">
                        </label>
                        <label class="sr-only" for="role-filter">Filter by role</label>
                        <select id="role-filter" name="role">
                            <option value="all" <?= $roleFilter === 'all' ? 'selected' : ''; ?>>All Roles</option>
                            <option value="staff" <?= $roleFilter === 'staff' ? 'selected' : ''; ?>>Staff</option>
                            <option value="admin" <?= $roleFilter === 'admin' ? 'selected' : ''; ?>>Admin</option>
                        </select>
                        <label class="sr-only" for="status-filter">Filter by status</label>
                        <select id="status-filter" name="status">
                            <option value="all" <?= $statusFilter === 'all' ? 'selected' : ''; ?>>All Status</option>
                            <option value="active" <?= $statusFilter === 'active' ? 'selected' : ''; ?>>Active</option>
                            <option value="inactive" <?= $statusFilter === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                        </select>
                        <button class="filter-submit" type="submit">Filter</button>
                    </form>

                    <div class="table-scroll">
                        <table class="staff-table">
                            <thead>
                                <tr>
                                    <th scope="col">Name</th>
                                    <th scope="col">Username</th>
                                    <th scope="col">Role</th>
                                    <th scope="col">Status</th>
                                    <th scope="col">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($staffUsers): ?>
                                    <?php foreach ($staffUsers as $user): ?>
                                        <?php
                                        $name = trim($user['firstname'] . ' ' . $user['lastname']);
                                        $initials = strtoupper(substr($user['firstname'], 0, 1) . substr($user['lastname'], 0, 1));
                                        $userUrl = '?edit=' . (int) $user['id'] . '&page=' . $page . $selectedFilters;
                                        ?>
                                        <tr class="<?= (int) $user['id'] === $formUserId ? 'selected-row' : ''; ?>">
                                            <td>
                                                <a class="staff-name" href="<?= staffManagementEscape($userUrl); ?>">
                                                    <span class="staff-avatar" aria-hidden="true"><?= staffManagementEscape($initials); ?></span>
                                                    <span><strong><?= staffManagementEscape($name !== '' ? $name : 'Unnamed user'); ?></strong><small><?= staffManagementEscape($user['email'] ?: $user['contact']); ?></small></span>
                                                </a>
                                            </td>
                                            <td><?= staffManagementEscape($user['username']); ?></td>
                                            <td><span class="role-badge <?= staffManagementEscape($user['role']); ?>"><?= staffManagementEscape(ucfirst($user['role'])); ?></span></td>
                                            <td><span class="status-badge <?= $user['is_active'] ? 'active' : 'inactive'; ?>"><?= $user['is_active'] ? 'Active' : 'Inactive'; ?></span></td>
                                            <td>
                                                <div class="row-actions">
                                                    <a class="icon-button edit-button" href="<?= staffManagementEscape($userUrl); ?>" aria-label="Edit <?= staffManagementEscape($name); ?>"><i class="fa-regular fa-pen-to-square" aria-hidden="true"></i></a>
                                                    <?php if ((int) $user['id'] !== (int) $_SESSION['user_id']): ?>
                                                        <form action="../PHP/staffmanagement.php" method="post" data-delete-form data-user-name="<?= staffManagementEscape($name); ?>">
                                                            <input type="hidden" name="csrf_token" value="<?= staffManagementEscape($_SESSION['staff_management_token']); ?>">
                                                            <input type="hidden" name="action" value="delete">
                                                            <input type="hidden" name="user_id" value="<?= (int) $user['id']; ?>">
                                                            <button class="icon-button delete-button" type="submit" aria-label="Delete <?= staffManagementEscape($name); ?>"><i class="fa-regular fa-trash-can" aria-hidden="true"></i></button>
                                                        </form>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr><td class="empty-table" colspan="5">No accounts match these filters.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="table-footer">
                        <span>Showing <?= $rangeStart; ?>–<?= $rangeEnd; ?> of <?= $totalUsers; ?> accounts</span>
                        <nav class="pagination" aria-label="Staff list pages">
                            <a href="<?= staffManagementEscape(staffManagementPageUrl(max(1, $page - 1), $search, $roleFilter, $statusFilter)); ?>" aria-label="Previous page" class="<?= $page <= 1 ? 'disabled' : ''; ?>"><i class="fa-solid fa-chevron-left" aria-hidden="true"></i></a>
                            <?php for ($pageNumber = 1; $pageNumber <= $totalPages; $pageNumber++): ?>
                                <a href="<?= staffManagementEscape(staffManagementPageUrl($pageNumber, $search, $roleFilter, $statusFilter)); ?>" aria-current="<?= $pageNumber === $page ? 'page' : 'false'; ?>"><?= $pageNumber; ?></a>
                            <?php endfor; ?>
                            <a href="<?= staffManagementEscape(staffManagementPageUrl(min($totalPages, $page + 1), $search, $roleFilter, $statusFilter)); ?>" aria-label="Next page" class="<?= $page >= $totalPages ? 'disabled' : ''; ?>"><i class="fa-solid fa-chevron-right" aria-hidden="true"></i></a>
                        </nav>
                    </div>
                </section>

                <section class="staff-editor-panel" aria-labelledby="editor-title">
                    <div class="editor-heading">
                        <span class="editor-avatar"><i class="fa-solid fa-user-pen" aria-hidden="true"></i></span>
                        <h2 id="editor-title"><?= $isAdding || !$formUserId ? 'Add Staff' : 'Edit Staff'; ?></h2>
                    </div>
                    <form class="staff-editor-form" action="../PHP/staffmanagement.php" method="post">
                        <input type="hidden" name="csrf_token" value="<?= staffManagementEscape($_SESSION['staff_management_token']); ?>">
                        <input type="hidden" name="action" value="save">
                        <input type="hidden" name="user_id" value="<?= $formUserId ?: ''; ?>">

                        <label class="editor-field">
                            <span>First Name</span>
                            <input type="text" name="firstname" maxlength="50" value="<?= staffManagementEscape($formUser['firstname']); ?>" placeholder="Enter first name" autocomplete="given-name" required>
                        </label>
                        <label class="editor-field">
                            <span>Last Name</span>
                            <input type="text" name="lastname" maxlength="50" value="<?= staffManagementEscape($formUser['lastname']); ?>" placeholder="Enter last name" autocomplete="family-name" required>
                        </label>
                        <label class="editor-field">
                            <span>Username</span>
                            <input type="text" name="username" minlength="3" maxlength="50" value="<?= staffManagementEscape($formUser['username']); ?>" placeholder="Choose username" autocomplete="username" required>
                        </label>
                        <label class="editor-field">
                            <span>Email</span>
                            <input type="email" name="email" maxlength="120" value="<?= staffManagementEscape($formUser['email'] ?? ''); ?>" placeholder="name@example.com" autocomplete="email">
                        </label>
                        <label class="editor-field">
                            <span>Contact Number</span>
                            <input type="tel" name="contact" maxlength="20" value="<?= staffManagementEscape($formUser['contact']); ?>" placeholder="Enter contact number" autocomplete="tel" required>
                        </label>
                        <label class="editor-field">
                            <span>Role</span>
                            <select name="role" required>
                                <option value="staff" <?= $formUser['role'] === 'staff' ? 'selected' : ''; ?>>Staff</option>
                                <option value="admin" <?= $formUser['role'] === 'admin' ? 'selected' : ''; ?>>Admin</option>
                            </select>
                        </label>
                        <label class="editor-field">
                            <span>Password <small><?= $formUserId ? '(leave blank to keep current)' : '(minimum 6 characters)'; ?></small></span>
                            <span class="password-control">
                                <input type="password" name="password" minlength="6" placeholder="<?= $formUserId ? 'Leave blank to keep current' : 'Create a password'; ?>" autocomplete="new-password" <?= $formUserId ? '' : 'required'; ?>>
                                <button type="button" class="password-toggle" aria-label="Show password"><i class="fa-regular fa-eye" aria-hidden="true"></i></button>
                            </span>
                        </label>
                        <div class="editor-status">
                            <span>Status</span>
                            <label class="status-toggle">
                                <input type="hidden" name="is_active" value="0">
                                <input type="checkbox" name="is_active" value="1" <?= !empty($formUser['is_active']) ? 'checked' : ''; ?>>
                                <span class="toggle-track" aria-hidden="true"></span>
                                <span class="toggle-text"><?= !empty($formUser['is_active']) ? 'Active' : 'Inactive'; ?></span>
                            </label>
                        </div>
                        <div class="editor-actions">
                            <a class="cancel-button" href="staffmanagement.php">Cancel</a>
                            <button class="save-button" type="submit"><?= $formUserId ? 'Save Changes' : 'Create Account'; ?></button>
                        </div>
                    </form>
                </section>
            </div>
        </main>

        <footer class="management-footer">
            <span>All rights reserved <?= date('Y'); ?>.</span>
            <a href="about.php">About Us</a>
            <a href="stores.php">Stores</a>
            <a href="terms.php">Terms &amp; Conditions</a>
        </footer>
    </div>
</body>
</html>
