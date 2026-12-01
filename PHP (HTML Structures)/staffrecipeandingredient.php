<?php
// Show the staff recipe catalog or the selected recipe's preparation details.
require_once __DIR__ . '/../PHP/staffrecipeandingredient.php';

$searchQuery = $recipeSearch !== '' ? '&search=' . rawurlencode($recipeSearch) : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#67349a">
    <title>SERVE | Staff Recipes</title>
    <link rel="stylesheet" href="../CSS/staff.css?v=<?= filemtime(__DIR__ . '/../CSS/staff.css'); ?>">
    <link rel="stylesheet" href="../CSS/staffrecipeandingredient.css?v=<?= filemtime(__DIR__ . '/../CSS/staffrecipeandingredient.css'); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
    <script src="../JavaScript/staffrecipeandingredient.js?v=<?= filemtime(__DIR__ . '/../JavaScript/staffrecipeandingredient.js'); ?>" defer></script>
</head>
<body>
    <div class="staff-recipe-shell">
        <header class="staff-header staff-recipe-header">
            <a class="staff-brand" href="staff.php">SERVE</a>
            <label class="header-search staff-recipe-search">
                <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                <span class="sr-only">Search recipes</span>
                <input type="search" id="staff-recipe-search" value="<?= staffRecipeEscape($recipeSearch); ?>" placeholder="Search recipes..." autocomplete="off">
            </label>
            <button class="staff-menu-toggle" type="button" aria-controls="staff-recipe-navigation" aria-expanded="false" aria-label="Open navigation">
                <i class="fa-solid fa-bars" aria-hidden="true"></i>
            </button>
            <nav class="staff-nav" id="staff-recipe-navigation" aria-label="Main navigation">
                <a href="staff.php">Order Taking</a>
                <a href="../PHP/staffqueue.php">Orders</a>
                <a href="staffrecipeandingredient.php" aria-current="page">Recipes</a>
                <form action="../PHP/logout.php" method="post">
                    <input type="hidden" name="csrf_token" value="<?= staffRecipeEscape($_SESSION['logout_token'] ?? ''); ?>">
                    <button class="header-logout" type="submit">
                        <i class="fa-solid fa-right-from-bracket" aria-hidden="true"></i>
                        Log Out
                    </button>
                </form>
            </nav>
        </header>

        <main class="staff-recipe-main">
            <?php if ($staffRecipe): ?>
                <a class="staff-recipe-back" href="staffrecipeandingredient.php<?= $searchQuery; ?>">
                    <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
                    Back to All Recipes
                </a>

                <div class="staff-recipe-heading">
                    <div class="staff-recipe-title-group">
                        <h1><?= staffRecipeEscape($staffRecipe['name']); ?></h1>
                        <span class="staff-recipe-category"><?= staffRecipeEscape($staffRecipe['category']); ?></span>
                    </div>
                    <div class="staff-recipe-meta">
                        <span><i class="fa-solid fa-users" aria-hidden="true"></i> Portion Size</span>
                        <strong><?= staffRecipeEscape($staffRecipe['portion_size']); ?></strong>
                        <span><i class="fa-regular fa-clock" aria-hidden="true"></i> <?= (int) $staffRecipe['prep_time']; ?> min</span>
                    </div>
                </div>

                <?php if ($staffRecipeError !== null): ?>
                    <p class="staff-recipe-empty error" role="alert"><?= staffRecipeEscape($staffRecipeError); ?></p>
                <?php endif; ?>

                <div class="staff-recipe-detail-grid">
                    <section class="staff-ingredients-panel" aria-labelledby="staff-ingredients-title">
                        <h2 id="staff-ingredients-title">Ingredients</h2>
                        <?php if ($staffRecipeIngredients): ?>
                            <div class="staff-ingredients-table">
                                <div class="staff-ingredients-table-header" aria-hidden="true">
                                    <span>Ingredients</span>
                                    <span>Quantity</span>
                                </div>
                                <?php foreach ($staffRecipeIngredients as $ingredient): ?>
                                    <div class="staff-ingredient-row">
                                        <span><?= staffRecipeEscape($ingredient['name']); ?></span>
                                        <span><?= staffRecipeEscape($ingredient['amount']); ?></span>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <p class="staff-recipe-empty">No ingredient details are available. Please ask an administrator to update this recipe.</p>
                        <?php endif; ?>
                    </section>

                    <div class="staff-recipe-side-panels">
                        <section class="staff-instructions-panel" aria-labelledby="staff-instructions-title">
                            <h2 id="staff-instructions-title">Preparation Instructions</h2>
                            <?php if ($staffRecipeSteps): ?>
                                <ol class="staff-instruction-list">
                                    <?php foreach ($staffRecipeSteps as $index => $step): ?>
                                        <li>
                                            <span class="staff-step-number"><?= $index + 1; ?></span>
                                            <p><?= staffRecipeEscape(trim($step)); ?></p>
                                        </li>
                                    <?php endforeach; ?>
                                </ol>
                            <?php else: ?>
                                <p class="staff-recipe-empty">No preparation instructions are available. Please ask an administrator to update this recipe.</p>
                            <?php endif; ?>
                        </section>

                        <section class="staff-notes-panel" aria-labelledby="staff-notes-title">
                            <h2 id="staff-notes-title">
                                <i class="fa-regular fa-file-lines" aria-hidden="true"></i>
                                Notes
                            </h2>
                            <p><?= trim((string) $staffRecipe['notes']) !== '' ? nl2br(staffRecipeEscape($staffRecipe['notes'])) : 'No notes for this recipe.'; ?></p>
                        </section>
                    </div>
                </div>
            <?php elseif ($selectedRecipeId === false): ?>
                <div class="staff-recipe-catalog-heading">
                    <div>
                        <h1>All Recipes</h1>
                        <p>Browse ingredients and preparation instructions for each recipe.</p>
                    </div>
                    <label class="staff-recipe-catalog-search">
                        <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                        <span class="sr-only">Filter recipes</span>
                        <input type="search" id="staff-recipe-catalog-search" value="<?= staffRecipeEscape($recipeSearch); ?>" placeholder="Search recipes...">
                    </label>
                </div>

                <?php if ($staffRecipes): ?>
                    <div class="staff-recipe-catalog" id="staff-recipe-catalog">
                        <?php foreach ($staffRecipes as $recipe): ?>
                            <a
                                class="staff-recipe-card"
                                href="staffrecipeandingredient.php?recipe=<?= (int) $recipe['id']; ?><?= $searchQuery; ?>"
                                data-recipe-search="<?= staffRecipeEscape(strtolower($recipe['name'] . ' ' . $recipe['category'])); ?>"
                            >
                                <span class="staff-recipe-card-icon"><i class="fa-solid fa-utensils" aria-hidden="true"></i></span>
                                <span class="staff-recipe-card-content">
                                    <strong><?= staffRecipeEscape($recipe['name']); ?></strong>
                                    <span><?= staffRecipeEscape($recipe['category']); ?> · <?= staffRecipeEscape($recipe['portion_size']); ?></span>
                                </span>
                                <i class="fa-solid fa-chevron-right staff-recipe-card-arrow" aria-hidden="true"></i>
                            </a>
                        <?php endforeach; ?>
                    </div>
                    <p class="staff-recipe-empty staff-recipe-no-results" hidden>No recipes match your search.</p>
                <?php else: ?>
                    <p class="staff-recipe-empty">No recipes are available yet.</p>
                <?php endif; ?>
            <?php else: ?>
                <a class="staff-recipe-back" href="staffrecipeandingredient.php">
                    <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
                    Back to All Recipes
                </a>
                <p class="staff-recipe-empty error" role="alert">The selected recipe could not be found.</p>
            <?php endif; ?>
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
