<?php
// Load recipe and ingredient data and process administrator recipe-management actions.
// Start the session so recipes are protected by the signed-in administrator role.
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');

if (!isset($_SESSION['user_id'], $_SESSION['role'])) {
    $_SESSION['login_error'] = 'Please log in to manage recipes and ingredients.';
    header('Location: ../Login.php', true, 303);
    exit;
}
if ($_SESSION['role'] !== 'admin') {
    header('Location: ../Staff/staff.php', true, 303);
    exit;
}

require_once __DIR__ . '/database.php';

if (empty($_SESSION['logout_token'])) {
    $_SESSION['logout_token'] = bin2hex(random_bytes(32));
}
if (empty($_SESSION['recipe_token'])) {
    $_SESSION['recipe_token'] = bin2hex(random_bytes(32));
}

function recipeEscape($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function recipeBind(mysqli_stmt $statement, string $types, array &$values): void
{
    // Bind any number of filter parameters to the prepared statement.
    $arguments = [$types];
    foreach ($values as &$value) {
        $arguments[] = &$value;
    }
    call_user_func_array([$statement, 'bind_param'], $arguments);
}

function recipeRedirect(string $query = ''): void
{
    // Redirect after every update so refreshing cannot repeat the action.
    $sourcePage = basename($_SERVER['SCRIPT_NAME']);
    if ($sourcePage === 'recipeedit.php' && $query === '') {
        $page = 'recipeandingredient.php';
    } elseif ($sourcePage === 'recipeadd.php' && str_starts_with($query, '?edit=')) {
        $page = 'recipeedit.php';
    } elseif (in_array($sourcePage, ['recipeadd.php', 'recipeedit.php'], true)) {
        $page = $sourcePage;
    } else {
        $page = 'recipeandingredient.php';
    }
    header('Location: ' . $page . $query, true, 303);
    exit;
}

// Handle recipe creation, updates, and deletion before querying the display list.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || !hash_equals($_SESSION['recipe_token'], $token)) {
        http_response_code(403);
        exit('Invalid request token. Reload the page and try again.');
    }

    $action = $_POST['action'] ?? '';
    $recipeId = filter_var($_POST['recipe_id'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

    if (basename($_SERVER['SCRIPT_NAME']) === 'recipeedit.php' && !$recipeId) {
        $_SESSION['recipe_error'] = 'The selected recipe could not be found.';
        recipeRedirect();
    }

    if ($action === 'delete') {
        if (!$recipeId) {
            $_SESSION['recipe_error'] = 'Select a valid recipe to delete.';
            recipeRedirect();
        }

        $delete = $conn->prepare('DELETE FROM recipes WHERE id = ?');
        $delete->bind_param('i', $recipeId);
        $delete->execute();
        $_SESSION['recipe_notice'] = $delete->affected_rows
            ? 'Recipe and its ingredients deleted successfully.'
            : 'That recipe no longer exists.';
        recipeRedirect();
    }

    if ($action !== 'save') {
        $_SESSION['recipe_error'] = 'Choose a valid recipe action.';
        recipeRedirect();
    }

    $name = isset($_POST['name']) && is_string($_POST['name']) ? trim($_POST['name']) : '';
    $category = isset($_POST['category']) && is_string($_POST['category']) ? trim($_POST['category']) : '';
    $portionSize = isset($_POST['portion_size']) && is_string($_POST['portion_size']) ? trim($_POST['portion_size']) : '';
    $prepTime = filter_var($_POST['prep_time'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 1440]]);
    $instructions = isset($_POST['instructions']) && is_string($_POST['instructions']) ? trim($_POST['instructions']) : '';
    $notes = isset($_POST['notes']) && is_string($_POST['notes']) ? trim($_POST['notes']) : '';
    $ingredientNames = $_POST['ingredient_name'] ?? [];
    $ingredientAmounts = $_POST['ingredient_amount'] ?? [];
    $errors = [];

    if ($name === '' || strlen($name) > 100) {
        $errors[] = 'Recipe name is required and must be 100 characters or fewer.';
    }
    if ($category === '' || strlen($category) > 50) {
        $errors[] = 'Category is required and must be 50 characters or fewer.';
    }
    if ($portionSize === '' || strlen($portionSize) > 50) {
        $errors[] = 'Portion size is required and must be 50 characters or fewer.';
    }
    if ($prepTime === false) {
        $errors[] = 'Preparation time must be between 1 and 1440 minutes.';
    }
    if (strlen($instructions) > 10000) {
        $errors[] = 'Instructions must be 10,000 characters or fewer.';
    }
    if (strlen($notes) > 5000) {
        $errors[] = 'Notes must be 5,000 characters or fewer.';
    }
    if (!is_array($ingredientNames) || !is_array($ingredientAmounts) || count($ingredientNames) !== count($ingredientAmounts) || count($ingredientNames) > 50) {
        $errors[] = 'Recipe ingredients are invalid. Add no more than 50 ingredients.';
        $ingredientNames = [];
        $ingredientAmounts = [];
    }

    $ingredients = [];
    $ingredientFormRows = [];
    foreach ($ingredientNames as $index => $ingredientName) {
        $ingredientName = is_string($ingredientName) ? trim($ingredientName) : '';
        $amount = $ingredientAmounts[$index] ?? '';
        $amount = is_string($amount) ? trim($amount) : '';
        $ingredientFormRows[] = ['name' => $ingredientName, 'amount' => $amount];
        if ($ingredientName === '' && $amount === '') {
            continue;
        }
        if ($ingredientName === '' || $amount === '' || strlen($ingredientName) > 100 || strlen($amount) > 60) {
            $errors[] = 'Each ingredient needs a name and amount within the field limits.';
            continue;
        }
        $ingredients[] = ['name' => $ingredientName, 'amount' => $amount];
    }

    if (!$errors) {
        // Check recipe names without preventing the selected recipe from keeping its current name.
        $check = $conn->prepare('SELECT id FROM recipes WHERE name = ? AND category = ? AND id <> ? LIMIT 1');
        $excludeId = $recipeId ? (int) $recipeId : 0;
        $check->bind_param('ssi', $name, $category, $excludeId);
        $check->execute();
        if ($check->get_result()->num_rows > 0) {
            $errors[] = 'A recipe with that name already exists in this category.';
        }
    }

    if ($errors) {
        $_SESSION['recipe_error'] = implode(' ', $errors);
        $_SESSION['recipe_old'] = [
            'name' => $name,
            'category' => $category,
            'portion_size' => $portionSize,
            'prep_time' => $prepTime === false ? '' : $prepTime,
            'instructions' => $instructions,
            'notes' => $notes,
            'ingredients' => $ingredientFormRows,
        ];
        recipeRedirect($recipeId ? '?edit=' . (int) $recipeId : '?add=1');
    }

    // Save recipe data and replace its ingredient list atomically.
    $conn->begin_transaction();
    try {
        if ($recipeId) {
            $recipeId = (int) $recipeId;
            $save = $conn->prepare(
                'UPDATE recipes SET name = ?, category = ?, portion_size = ?, prep_time = ?, instructions = ?, notes = ? WHERE id = ?'
            );
            $save->bind_param('sssissi', $name, $category, $portionSize, $prepTime, $instructions, $notes, $recipeId);
            $save->execute();
            $deleteIngredients = $conn->prepare('DELETE FROM recipe_ingredients WHERE recipe_id = ?');
            $deleteIngredients->bind_param('i', $recipeId);
            $deleteIngredients->execute();
        } else {
            $save = $conn->prepare(
                'INSERT INTO recipes (name, category, portion_size, prep_time, instructions, notes) VALUES (?, ?, ?, ?, ?, ?)'
            );
            $save->bind_param('sssiss', $name, $category, $portionSize, $prepTime, $instructions, $notes);
            $save->execute();
            $recipeId = $conn->insert_id;
        }

        $insertIngredient = $conn->prepare(
            'INSERT INTO recipe_ingredients (recipe_id, name, amount, sort_order) VALUES (?, ?, ?, ?)'
        );
        foreach ($ingredients as $index => $ingredient) {
            $sortOrder = $index + 1;
            $insertIngredient->bind_param('issi', $recipeId, $ingredient['name'], $ingredient['amount'], $sortOrder);
            $insertIngredient->execute();
        }
        $conn->commit();
    } catch (Throwable $exception) {
        $conn->rollback();
        throw $exception;
    }

    $_SESSION['recipe_notice'] = 'Recipe saved successfully.';
    recipeRedirect('?edit=' . (int) $recipeId);
}

// Build category and search filters for both the count query and recipe list.
$search = isset($_GET['search']) && is_string($_GET['search']) ? trim($_GET['search']) : '';
$categoryFilter = isset($_GET['category']) && is_string($_GET['category']) ? trim($_GET['category']) : 'all';
$page = max(1, (int) ($_GET['page'] ?? 1));
$pageSize = 8;
$where = [];
$values = [];
$types = '';
if ($search !== '') {
    $where[] = '(name LIKE ? OR category LIKE ? OR instructions LIKE ?)';
    $pattern = '%' . $search . '%';
    $values = [$pattern, $pattern, $pattern];
    $types = 'sss';
}
if ($categoryFilter !== 'all') {
    $where[] = 'category = ?';
    $values[] = $categoryFilter;
    $types .= 's';
}
$whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';

$count = $conn->prepare('SELECT COUNT(*) AS total FROM recipes' . $whereSql);
if ($values) {
    recipeBind($count, $types, $values);
}
$count->execute();
$totalRecipes = (int) $count->get_result()->fetch_assoc()['total'];
$totalPages = max(1, (int) ceil($totalRecipes / $pageSize));
$page = min($page, $totalPages);
$offset = ($page - 1) * $pageSize;

// Load a single page of recipes and the distinct categories for the filter menu.
$listValues = $values;
$listValues[] = $pageSize;
$listValues[] = $offset;
$recipesQuery = $conn->prepare(
    'SELECT id, name, category, portion_size, prep_time, instructions, notes FROM recipes' .
    $whereSql . ' ORDER BY name ASC LIMIT ? OFFSET ?'
);
recipeBind($recipesQuery, $types . 'ii', $listValues);
$recipesQuery->execute();
$recipes = $recipesQuery->get_result()->fetch_all(MYSQLI_ASSOC);
$categoryResult = $conn->query('SELECT DISTINCT category FROM recipes ORDER BY category');
$categories = array_column($categoryResult->fetch_all(MYSQLI_ASSOC), 'category');

// Load a recipe into the editor only when the user requests add or edit.
$editId = filter_var($_GET['edit'] ?? '', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$isAdding = isset($_GET['add']);
$selectedRecipe = null;
if ($editId) {
    $selected = $conn->prepare('SELECT id, name, category, portion_size, prep_time, instructions, notes FROM recipes WHERE id = ?');
    $selected->bind_param('i', $editId);
    $selected->execute();
    $selectedRecipe = $selected->get_result()->fetch_assoc() ?: null;
    if ($selectedRecipe) {
        $ingredientQuery = $conn->prepare(
            'SELECT name, amount FROM recipe_ingredients WHERE recipe_id = ? ORDER BY sort_order, id'
        );
        $ingredientQuery->bind_param('i', $editId);
        $ingredientQuery->execute();
        $selectedRecipe['ingredients'] = $ingredientQuery->get_result()->fetch_all(MYSQLI_ASSOC);
    } else {
        $_SESSION['recipe_error'] = 'The selected recipe could not be found.';
    }
}

if (basename($_SERVER['SCRIPT_NAME']) === 'recipeedit.php' && !$selectedRecipe) {
    $_SESSION['recipe_error'] = 'The selected recipe could not be found.';
    recipeRedirect();
}

// Restore an unsuccessful form submission and consume feedback once.
$oldValues = $_SESSION['recipe_old'] ?? [];
unset($_SESSION['recipe_old']);
if ($oldValues) {
    $selectedRecipe = array_merge($selectedRecipe ?? [], $oldValues);
}
$notice = $_SESSION['recipe_notice'] ?? '';
$error = $_SESSION['recipe_error'] ?? '';
unset($_SESSION['recipe_notice'], $_SESSION['recipe_error']);
$formRecipe = $selectedRecipe ?? [
    'name' => '',
    'category' => '',
    'portion_size' => '1 serving',
    'prep_time' => 15,
    'instructions' => '',
    'notes' => '',
    'ingredients' => [],
];
$formRecipeId = isset($selectedRecipe['id']) ? (int) $selectedRecipe['id'] : 0;
if (empty($formRecipe['ingredients'])) {
    $formRecipe['ingredients'] = [['name' => '', 'amount' => '']];
}
$rangeStart = $totalRecipes === 0 ? 0 : $offset + 1;
$rangeEnd = min($offset + $pageSize, $totalRecipes);

function recipePageUrl(int $targetPage, string $search, string $category): string
{
    return '?page=' . $targetPage . '&search=' . rawurlencode($search) .
        '&category=' . rawurlencode($category);
}
?>
