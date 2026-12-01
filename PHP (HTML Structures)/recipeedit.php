<?php
// Render the edit form for the recipe selected by the recipe-management controller.
require_once __DIR__ . '/../PHP/recipeandingredient.php';

$stepValues = preg_split('/\R/u', (string) $formRecipe['instructions']) ?: [];
$stepValues = $stepValues ?: [''];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#67349a">
    <title>SERVE | Edit Recipe</title>
    <link rel="stylesheet" href="../CSS/recipeadd.css?v=<?= filemtime(__DIR__ . '/../CSS/recipeadd.css'); ?>">
    <link rel="stylesheet" href="../CSS/recipeedit.css?v=<?= filemtime(__DIR__ . '/../CSS/recipeedit.css'); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;800&family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="../JavaScript/recipeadd.js?v=<?= filemtime(__DIR__ . '/../JavaScript/recipeadd.js'); ?>" defer></script>
</head>
<body>
    <div class="recipe-add-shell recipe-edit-shell">
        <header class="recipe-add-header">
            <a class="recipe-add-brand" href="admindashboard.php">SERVE</a>
            <label class="recipe-add-header-search">
                <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                <span class="sr-only">Search recipes</span>
                <input type="search" placeholder="Search recipes..." aria-label="Search recipes">
            </label>
            <button class="recipe-add-menu-toggle" type="button" aria-controls="recipe-add-navigation" aria-expanded="false" aria-label="Open navigation">
                <i class="fa-solid fa-bars" aria-hidden="true"></i>
            </button>
            <nav class="recipe-add-navigation" id="recipe-add-navigation" aria-label="Main navigation">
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

        <main class="recipe-add-main recipe-edit-main">
            <h1>Edit Recipe</h1>
            <?php if ($error !== ''): ?>
                <p class="recipe-add-message error" role="alert"><?= recipeEscape($error); ?></p>
            <?php endif; ?>

            <form class="recipe-add-form recipe-edit-form" action="recipeedit.php?edit=<?= $formRecipeId; ?>" method="post" id="recipe-add-form">
                <input type="hidden" name="csrf_token" value="<?= recipeEscape($_SESSION['recipe_token']); ?>">
                <input type="hidden" name="action" value="save">
                <input type="hidden" name="recipe_id" value="<?= $formRecipeId; ?>">
                <input type="hidden" name="instructions" id="recipe-instructions" value="<?= recipeEscape($formRecipe['instructions']); ?>">

                <div class="recipe-details-card recipe-edit-details">
                    <label class="recipe-add-field">
                        <span>Recipe Name <b>*</b></span>
                        <input type="text" name="name" maxlength="100" value="<?= recipeEscape($formRecipe['name']); ?>" placeholder="Enter recipe name" required>
                    </label>
                    <label class="recipe-add-field">
                        <span>Category <b>*</b></span>
                        <select name="category" required>
                            <option value="" disabled <?= $formRecipe['category'] === '' ? 'selected' : ''; ?>>Select Category</option>
                            <?php foreach ($categories as $category): ?>
                                <option value="<?= recipeEscape($category); ?>" <?= $formRecipe['category'] === $category ? 'selected' : ''; ?>><?= recipeEscape($category); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <div class="recipe-add-field-row">
                        <label class="recipe-add-field">
                            <span>Portion Size <b>*</b></span>
                            <input type="text" name="portion_size" maxlength="50" value="<?= recipeEscape($formRecipe['portion_size']); ?>" placeholder="e.g. 4 servings" required>
                        </label>
                        <label class="recipe-add-field">
                            <span>Preparation Time <b>*</b></span>
                            <input type="number" name="prep_time" min="1" max="1440" value="<?= recipeEscape($formRecipe['prep_time']); ?>" placeholder="e.g. 20 min" required>
                        </label>
                    </div>
                    <section class="ingredients-card" aria-labelledby="ingredients-title">
                        <div class="card-heading">
                            <h2 id="ingredients-title">Ingredients</h2>
                            <button class="add-ingredient-button" type="button"><i class="fa-solid fa-plus" aria-hidden="true"></i> Add Ingredient</button>
                        </div>
                        <div class="ingredient-table">
                            <div class="ingredient-table-heading" aria-hidden="true">
                                <span>Ingredient Name</span>
                                <span>Quantity</span>
                                <span></span>
                            </div>
                            <div class="ingredient-rows">
                                <?php foreach ($formRecipe['ingredients'] as $ingredient): ?>
                                    <div class="ingredient-row">
                                        <input type="text" name="ingredient_name[]" maxlength="100" value="<?= recipeEscape($ingredient['name']); ?>" placeholder="e.g. Chicken" aria-label="Ingredient name">
                                        <input type="text" name="ingredient_amount[]" maxlength="60" value="<?= recipeEscape($ingredient['amount']); ?>" placeholder="e.g. 500 g" aria-label="Ingredient quantity">
                                        <button class="remove-ingredient-button" type="button" aria-label="Remove ingredient"><i class="fa-solid fa-trash-can" aria-hidden="true"></i></button>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </section>
                    <section class="instructions-card" aria-labelledby="instructions-title">
                        <h2 id="instructions-title">Instructions</h2>
                        <div class="instruction-steps">
                            <?php foreach ($stepValues as $index => $step): ?>
                                <div class="instruction-step">
                                    <span class="step-number"><?= $index + 1; ?></span>
                                    <textarea class="instruction-input" maxlength="2000" rows="1" placeholder="Enter step-by-step instructions..." aria-label="Instruction step <?= $index + 1; ?>"><?= recipeEscape($step); ?></textarea>
                                    <button class="remove-step-button" type="button" aria-label="Remove step"><i class="fa-solid fa-trash-can" aria-hidden="true"></i></button>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <button class="add-step-button" type="button"><i class="fa-solid fa-plus" aria-hidden="true"></i> Add Step</button>
                    </section>
                    <label class="recipe-add-field notes-field">
                        <span>Notes</span>
                        <textarea name="notes" maxlength="5000" rows="3" placeholder="Add any additional notes..."><?= recipeEscape($formRecipe['notes'] ?? ''); ?></textarea>
                    </label>
                </div>
            </form>

            <div class="recipe-edit-actions">
                <form action="recipeedit.php?edit=<?= $formRecipeId; ?>" method="post" data-delete-recipe data-recipe-name="<?= recipeEscape($formRecipe['name']); ?>">
                    <input type="hidden" name="csrf_token" value="<?= recipeEscape($_SESSION['recipe_token']); ?>">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="recipe_id" value="<?= $formRecipeId; ?>">
                    <button class="remove-recipe-button" type="submit"><i class="fa-solid fa-trash-can" aria-hidden="true"></i> Remove Recipe</button>
                </form>
                <div class="recipe-add-actions">
                    <a class="cancel-recipe-button" href="recipeandingredient.php">Cancel</a>
                    <button class="save-recipe-button" type="submit" form="recipe-add-form"><i class="fa-solid fa-floppy-disk" aria-hidden="true"></i> Update Recipe</button>
                </div>
            </div>
        </main>

        <footer class="recipe-add-footer">
            <span>All rights reserved <?= date('Y'); ?>.</span>
            <a href="about.php">About Us</a>
            <a href="stores.php">Stores</a>
            <a href="terms.php">Terms &amp; Conditions</a>
        </footer>
    </div>
</body>
</html>
