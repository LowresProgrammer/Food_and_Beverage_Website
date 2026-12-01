<?php
// Display the administrator recipe catalog and the selected recipe's details.
require_once __DIR__ . '/../PHP/recipeandingredient.php';

$activeFilters = '&search=' . rawurlencode($search) . '&category=' . rawurlencode($categoryFilter);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#67349a">
    <title>SERVE | Recipes &amp; Ingredients</title>
    <link rel="stylesheet" href="../CSS/recipeandingredient.css?v=<?= filemtime(__DIR__ . '/../CSS/recipeandingredient.css'); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;800&family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="../JavaScript/recipeandingredient.js?v=<?= filemtime(__DIR__ . '/../JavaScript/recipeandingredient.js'); ?>" defer></script>
</head>
<body>
    <div class="recipe-shell">
        <header class="recipe-header">
            <a class="recipe-brand" href="admindashboard.php">SERVE</a>
            <label class="header-search">
                <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                <span class="sr-only">Search recipes</span>
                <input id="header-recipe-search" type="search" value="<?= recipeEscape($search); ?>" placeholder="Search recipes...">
            </label>
            <button class="recipe-menu-toggle" type="button" aria-controls="recipe-navigation" aria-expanded="false" aria-label="Open navigation">
                <i class="fa-solid fa-bars" aria-hidden="true"></i>
            </button>
            <nav class="recipe-navigation" id="recipe-navigation" aria-label="Main navigation">
                <a href="admindashboard.php">Dashboard</a>
                <a href="menumanagement.php">Menu</a>
                <a href="staffmanagement.php">Staff</a>
                <a href="recipeandingredient.php" aria-current="page">Recipe</a>
                <a href="salesandreport.php">Sales</a>
                <form action="../PHP/logout.php" method="post">
                    <input type="hidden" name="csrf_token" value="<?= recipeEscape($_SESSION['logout_token']); ?>">
                    <button type="submit"><i class="fa-solid fa-right-from-bracket" aria-hidden="true"></i> Log Out</button>
                </form>
            </nav>
        </header>

        <main class="recipe-main">
            <div class="recipe-toolbar">
                <form class="recipe-filters" id="recipe-filters" method="get">
                    <label class="recipe-search">
                        <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                        <span class="sr-only">Search recipes</span>
                        <input id="recipe-search-input" type="search" name="search" value="<?= recipeEscape($search); ?>" placeholder="Search recipes...">
                    </label>
                    <label class="sr-only" for="category-filter">Filter by category</label>
                    <select id="category-filter" name="category">
                        <option value="all" <?= $categoryFilter === 'all' ? 'selected' : ''; ?>>All Categories</option>
                        <?php foreach ($categories as $category): ?>
                            <option value="<?= recipeEscape($category); ?>" <?= $categoryFilter === $category ? 'selected' : ''; ?>><?= recipeEscape($category); ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" class="filter-submit">Filter</button>
                </form>
                <div class="recipe-title-row">
                    <div class="recipe-title">
                        <h1>All Recipes</h1>
                        <span><?= number_format($totalRecipes); ?> recipes</span>
                    </div>
                    <a class="add-recipe-button" href="recipeadd.php"><i class="fa-solid fa-plus" aria-hidden="true"></i> Add Recipe</a>
                </div>
            </div>

            <?php if ($notice !== ''): ?>
                <p class="recipe-message success" role="status"><?= recipeEscape($notice); ?></p>
            <?php endif; ?>
            <?php if ($error !== ''): ?>
                <p class="recipe-message error" role="alert"><?= recipeEscape($error); ?></p>
            <?php endif; ?>

            <div class="recipe-layout<?= ($isAdding || $editId) ? ' has-editor' : ''; ?>">
                <section class="recipe-list-panel" id="recipes-list" aria-label="Recipes">
                    <div class="recipe-table-scroll">
                        <table class="recipe-table">
                            <thead>
                                <tr>
                                    <th scope="col">Recipe Name</th>
                                    <th scope="col">Category</th>
                                    <th scope="col">Portion Size</th>
                                    <th scope="col">Prep Time</th>
                                    <th scope="col">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($recipes): ?>
                                    <?php foreach ($recipes as $recipe): ?>
                                        <?php $editUrl = 'recipeedit.php?edit=' . (int) $recipe['id'] . '&page=' . $page . $activeFilters; ?>
                                        <tr class="<?= (int) $recipe['id'] === $formRecipeId ? 'selected-recipe' : ''; ?>">
                                            <td><a href="<?= recipeEscape($editUrl); ?>"><?= recipeEscape($recipe['name']); ?></a></td>
                                            <td><?= recipeEscape($recipe['category']); ?></td>
                                            <td><?= recipeEscape($recipe['portion_size']); ?></td>
                                            <td><?= (int) $recipe['prep_time']; ?> min</td>
                                            <td>
                                                <div class="recipe-actions">
                                                    <a class="icon-action edit-action" href="<?= recipeEscape($editUrl); ?>" aria-label="Edit <?= recipeEscape($recipe['name']); ?>"><i class="fa-solid fa-pen" aria-hidden="true"></i></a>
                                                    <form action="recipeandingredient.php" method="post" data-delete-recipe data-recipe-name="<?= recipeEscape($recipe['name']); ?>">
                                                        <input type="hidden" name="csrf_token" value="<?= recipeEscape($_SESSION['recipe_token']); ?>">
                                                        <input type="hidden" name="action" value="delete">
                                                        <input type="hidden" name="recipe_id" value="<?= (int) $recipe['id']; ?>">
                                                        <button class="icon-action delete-action" type="submit" aria-label="Delete <?= recipeEscape($recipe['name']); ?>"><i class="fa-solid fa-trash-can" aria-hidden="true"></i></button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr><td class="empty-recipes" colspan="5">No recipes match this search. Add a recipe to get started.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="recipe-list-footer">
                        <span>Showing <?= $rangeStart; ?>–<?= $rangeEnd; ?> of <?= $totalRecipes; ?> recipes</span>
                        <nav class="recipe-pagination" aria-label="Recipe pages">
                            <a href="<?= recipeEscape(recipePageUrl(max(1, $page - 1), $search, $categoryFilter)); ?>" aria-label="Previous page" class="<?= $page <= 1 ? 'disabled' : ''; ?>"><i class="fa-solid fa-chevron-left" aria-hidden="true"></i></a>
                            <?php for ($pageNumber = 1; $pageNumber <= $totalPages; $pageNumber++): ?>
                                <a href="<?= recipeEscape(recipePageUrl($pageNumber, $search, $categoryFilter)); ?>" aria-current="<?= $pageNumber === $page ? 'page' : 'false'; ?>"><?= $pageNumber; ?></a>
                            <?php endfor; ?>
                            <a href="<?= recipeEscape(recipePageUrl(min($totalPages, $page + 1), $search, $categoryFilter)); ?>" aria-label="Next page" class="<?= $page >= $totalPages ? 'disabled' : ''; ?>"><i class="fa-solid fa-chevron-right" aria-hidden="true"></i></a>
                        </nav>
                    </div>
                </section>

                <?php if ($isAdding || $editId): ?>
                <section class="recipe-editor-panel" aria-labelledby="recipe-editor-title">
                    <div class="editor-heading">
                        <span class="editor-icon"><i class="fa-solid fa-utensils" aria-hidden="true"></i></span>
                        <div>
                            <h2 id="recipe-editor-title"><?= $formRecipeId ? 'Edit Recipe' : 'Add Recipe'; ?></h2>
                            <p>Recipe details and ingredients</p>
                        </div>
                    </div>

                    <form class="recipe-editor-form" action="recipeandingredient.php" method="post">
                        <input type="hidden" name="csrf_token" value="<?= recipeEscape($_SESSION['recipe_token']); ?>">
                        <input type="hidden" name="action" value="save">
                        <input type="hidden" name="recipe_id" value="<?= $formRecipeId ?: ''; ?>">

                        <label class="recipe-field">
                            <span>Recipe Name</span>
                            <input type="text" name="name" maxlength="100" value="<?= recipeEscape($formRecipe['name']); ?>" placeholder="Enter recipe name" required>
                        </label>
                        <label class="recipe-field">
                            <span>Category</span>
                            <input type="text" name="category" maxlength="50" list="recipe-category-options" value="<?= recipeEscape($formRecipe['category']); ?>" placeholder="e.g. Main Dishes" required>
                            <datalist id="recipe-category-options">
                                <?php foreach ($categories as $category): ?>
                                    <option value="<?= recipeEscape($category); ?>"></option>
                                <?php endforeach; ?>
                            </datalist>
                        </label>
                        <div class="recipe-field-row">
                            <label class="recipe-field">
                                <span>Portion Size</span>
                                <input type="text" name="portion_size" maxlength="50" value="<?= recipeEscape($formRecipe['portion_size']); ?>" placeholder="e.g. 4 servings" required>
                            </label>
                            <label class="recipe-field">
                                <span>Prep Time (minutes)</span>
                                <input type="number" name="prep_time" min="1" max="1440" value="<?= recipeEscape($formRecipe['prep_time']); ?>" required>
                            </label>
                        </div>
                        <div class="ingredients-editor">
                            <div class="ingredients-title">
                                <div><h3>Ingredients</h3><p>Add ingredient amounts for this recipe</p></div>
                                <button class="add-ingredient-button" type="button"><i class="fa-solid fa-plus" aria-hidden="true"></i> Add</button>
                            </div>
                            <div class="ingredient-rows">
                                <?php foreach ($formRecipe['ingredients'] as $ingredient): ?>
                                    <div class="ingredient-row">
                                        <div class="ingredient-input">
                                            <input type="text" name="ingredient_name[]" maxlength="100" value="<?= recipeEscape($ingredient['name']); ?>" placeholder="Ingredient" aria-label="Ingredient name">
                                        </div>
                                        <div class="ingredient-input">
                                            <input type="text" name="ingredient_amount[]" maxlength="60" value="<?= recipeEscape($ingredient['amount']); ?>" placeholder="Amount" aria-label="Ingredient amount">
                                        </div>
                                        <button class="remove-ingredient-button" type="button" aria-label="Remove ingredient"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <label class="recipe-field instructions-field">
                            <span>Preparation Instructions</span>
                            <textarea name="instructions" maxlength="10000" rows="3" placeholder="Describe how to prepare this recipe"><?= recipeEscape($formRecipe['instructions']); ?></textarea>
                        </label>
                        <label class="recipe-field instructions-field">
                            <span>Notes</span>
                            <textarea name="notes" maxlength="5000" rows="3" placeholder="Add any additional notes"><?= recipeEscape($formRecipe['notes'] ?? ''); ?></textarea>
                        </label>
                        <div class="recipe-editor-actions">
                            <a class="cancel-button" href="recipeandingredient.php">Cancel</a>
                            <button class="save-recipe-button" type="submit"><?= $formRecipeId ? 'Save Changes' : 'Save Recipe'; ?></button>
                        </div>
                    </form>
                </section>
                <?php endif; ?>
            </div>
        </main>

        <footer class="recipe-footer">
            <span>All rights reserved <?= date('Y'); ?>.</span>
            <a href="about.php">About Us</a>
            <a href="stores.php">Stores</a>
            <a href="terms.php">Terms &amp; Conditions</a>
        </footer>
    </div>
</body>
</html>
