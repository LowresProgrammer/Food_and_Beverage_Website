<?php
// Restrict recipe browsing to staff and prepare recipe, ingredient, and search data.
session_start();

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');

if (!isset($_SESSION['user_id'], $_SESSION['role'])) {
    $_SESSION['login_error'] = 'Please log in to view recipes.';
    header('Location: ../PHP%20(HTML%20Structures)/Login.php', true, 303);
    exit;
}
if ($_SESSION['role'] !== 'staff') {
    header('Location: ../PHP%20(HTML%20Structures)/admindashboard.php', true, 303);
    exit;
}

if (empty($_SESSION['logout_token'])) {
    $_SESSION['logout_token'] = bin2hex(random_bytes(32));
}

require_once __DIR__ . '/database.php';

$recipeSearch = trim(is_string($_GET['search'] ?? null) ? $_GET['search'] : '');
$recipeSearch = substr($recipeSearch, 0, 100);
$selectedRecipeId = filter_var($_GET['recipe'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

if ($recipeSearch !== '') {
    $searchPattern = '%' . $recipeSearch . '%';
    $recipesQuery = $conn->prepare(
        'SELECT id, name, category, portion_size, prep_time
         FROM recipes
         WHERE name LIKE ? OR category LIKE ?
         ORDER BY name ASC'
    );
    $recipesQuery->bind_param('ss', $searchPattern, $searchPattern);
} else {
    $recipesQuery = $conn->prepare(
        'SELECT id, name, category, portion_size, prep_time FROM recipes ORDER BY name ASC'
    );
}
$recipesQuery->execute();
$staffRecipes = $recipesQuery->get_result()->fetch_all(MYSQLI_ASSOC);

$staffRecipe = null;
$staffRecipeIngredients = [];
$staffRecipeSteps = [];
$staffRecipeError = null;

if ($selectedRecipeId !== false) {
    $selectedQuery = $conn->prepare(
        'SELECT id, name, category, portion_size, prep_time, instructions, notes
         FROM recipes WHERE id = ? LIMIT 1'
    );
    $selectedQuery->bind_param('i', $selectedRecipeId);
    $selectedQuery->execute();
    $staffRecipe = $selectedQuery->get_result()->fetch_assoc() ?: null;

    if ($staffRecipe) {
        $ingredientQuery = $conn->prepare(
            'SELECT name, amount FROM recipe_ingredients WHERE recipe_id = ? ORDER BY sort_order, id'
        );
        $ingredientQuery->bind_param('i', $selectedRecipeId);
        $ingredientQuery->execute();
        $staffRecipeIngredients = $ingredientQuery->get_result()->fetch_all(MYSQLI_ASSOC);

        $staffRecipeSteps = preg_split('/\R/u', trim((string) $staffRecipe['instructions'])) ?: [];
        $staffRecipeSteps = array_values(array_filter($staffRecipeSteps, static fn($step) => trim($step) !== ''));

        $menuDescriptionQuery = $conn->prepare(
            'SELECT description FROM menu_items WHERE name = ? LIMIT 1'
        );
        $menuDescriptionQuery->bind_param('s', $staffRecipe['name']);
        $menuDescriptionQuery->execute();
        $menuDescription = $menuDescriptionQuery->get_result()->fetch_column();

        if ($menuDescription !== false) {
            if (!$staffRecipeIngredients && trim((string) $menuDescription) !== '') {
                $descriptionIngredients = preg_split('/[,;]+/', (string) $menuDescription) ?: [];
                foreach ($descriptionIngredients as $descriptionIngredient) {
                    $descriptionIngredient = trim($descriptionIngredient);
                    if ($descriptionIngredient !== '') {
                        $staffRecipeIngredients[] = [
                            'name' => $descriptionIngredient,
                            'amount' => 'Amount not specified',
                        ];
                    }
                }
            }

            if (trim((string) $staffRecipe['instructions']) === trim((string) $menuDescription)) {
                $staffRecipeSteps = [];
            }
        }
    } else {
        http_response_code(404);
        $staffRecipeError = 'The selected recipe could not be found.';
    }
}

function staffRecipeEscape($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
