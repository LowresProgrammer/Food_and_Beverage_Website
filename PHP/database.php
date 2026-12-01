<?php
// Open the application database and create or upgrade the tables used by Serve.

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$db_server = "localhost";
$db_user = "root";
$db_pass = "";
$db_name = "serve";

try {
    $connection = new mysqli($db_server, $db_user, $db_pass, $db_name);
} catch (mysqli_sql_exception $e) {
    $connection = new mysqli($db_server, $db_user, $db_pass);
    if ($connection->connect_error) {
        throw new RuntimeException("Database connection failed: " . $connection->connect_error);
    }

    $createDb = "CREATE DATABASE IF NOT EXISTS `$db_name`";
    if (!$connection->query($createDb)) {
        throw new RuntimeException("Failed to create database: " . $connection->error);
    }

    $connection->select_db($db_name);
}

$connection->set_charset('utf8mb4');

// Store each account role for login validation and dashboard access checks.
$sql = "CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    lastname VARCHAR(50) NOT NULL,
    firstname VARCHAR(50) NOT NULL,
    username VARCHAR(50) NOT NULL UNIQUE,
    contact VARCHAR(20) NOT NULL UNIQUE,
    email VARCHAR(120) NULL,
    role ENUM('admin', 'staff') NOT NULL DEFAULT 'staff',
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";

if (!$connection->query($sql)) {
    throw new RuntimeException("Failed to create users table: " . $connection->error);
}

// Upgrade existing user tables and normalize unsupported legacy role values.
$usersColumns = [];
$usersColumnResult = $connection->query('SHOW COLUMNS FROM users');
while ($column = $usersColumnResult->fetch_assoc()) {
    $usersColumns[$column['Field']] = $column;
}
if (!isset($usersColumns['role'])) {
    $connection->query("ALTER TABLE users ADD COLUMN role ENUM('admin', 'staff') NOT NULL DEFAULT 'staff' AFTER contact");
} else {
    $connection->query("UPDATE users SET role = 'staff' WHERE role IS NULL OR role NOT IN ('admin', 'staff')");
    if (
        $usersColumns['role']['Type'] !== "enum('admin','staff')" ||
        $usersColumns['role']['Null'] !== 'NO' ||
        $usersColumns['role']['Default'] !== 'staff'
    ) {
        $connection->query("ALTER TABLE users MODIFY COLUMN role ENUM('admin', 'staff') NOT NULL DEFAULT 'staff'");
    }
}
if (isset($usersColumns['email']) && $usersColumns['email']['Null'] !== 'YES') {
    $connection->query("UPDATE users SET email = NULL WHERE TRIM(email) = ''");
    $connection->query('ALTER TABLE users MODIFY COLUMN email VARCHAR(120) DEFAULT NULL');
} elseif (!isset($usersColumns['email'])) {
    $connection->query('ALTER TABLE users ADD COLUMN email VARCHAR(120) DEFAULT NULL AFTER contact');
}

if (!isset($usersColumns['is_active'])) {
    $connection->query('ALTER TABLE users ADD COLUMN is_active TINYINT(1) NOT NULL DEFAULT 1 AFTER role');
} else {
    $connection->query('UPDATE users SET is_active = 1 WHERE is_active IS NULL');
    if (
        $usersColumns['is_active']['Type'] !== 'tinyint(1)' ||
        $usersColumns['is_active']['Null'] !== 'NO' ||
        $usersColumns['is_active']['Default'] !== '1'
    ) {
        $connection->query('ALTER TABLE users MODIFY COLUMN is_active TINYINT(1) NOT NULL DEFAULT 1');
    }
}

// Create the menu catalog used by both the staff order screen and admin alerts.
$menuItemsSql = "CREATE TABLE IF NOT EXISTS menu_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description VARCHAR(255) NOT NULL DEFAULT '',
    price DECIMAL(10, 2) NOT NULL,
    category VARCHAR(50) NOT NULL,
    is_available TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";

if (!$connection->query($menuItemsSql)) {
    throw new RuntimeException("Failed to create menu_items table: " . $connection->error);
}

// Add starter menu entries only to a completely empty menu table.
$countResult = $connection->query('SELECT COUNT(*) AS item_count FROM menu_items');
$menuItemCount = (int) $countResult->fetch_assoc()['item_count'];

if ($menuItemCount === 0) {
    $seedItems = [
        ['Chicken Adobo', 'Chicken, soy sauce, garlic', 185.00, 'Main Dishes'],
        ['Beef Kare-Kare', 'Beef, peanut sauce, vegetables', 245.00, 'Main Dishes'],
        ['Pancit Bihon', 'Rice noodles, vegetables, chicken', 160.00, 'Main Dishes'],
        ['Mango Shake', 'Fresh mango, milk, ice', 95.00, 'Beverages'],
        ['Leche Flan', 'Creamy caramel custard', 85.00, 'Desserts'],
        ['Lumpia Shanghai', 'Crispy pork spring rolls', 120.00, 'Snacks'],
    ];

    $insertMenuItem = $connection->prepare(
        'INSERT INTO menu_items (name, description, price, category) VALUES (?, ?, ?, ?)'
    );

    foreach ($seedItems as [$name, $description, $price, $category]) {
        $insertMenuItem->bind_param('ssds', $name, $description, $price, $category);
        $insertMenuItem->execute();
    }
}

// Store recipes separately from the sellable menu so each dish can have prep details and ingredients.
$recipesSql = "CREATE TABLE IF NOT EXISTS recipes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    category VARCHAR(50) NOT NULL,
    portion_size VARCHAR(50) NOT NULL DEFAULT '1 serving',
    prep_time SMALLINT UNSIGNED NOT NULL DEFAULT 15,
    instructions TEXT NOT NULL,
    notes TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
)";
if (!$connection->query($recipesSql)) {
    throw new RuntimeException("Failed to create recipes table: " . $connection->error);
}
$recipeColumns = [];
$recipeColumnResult = $connection->query('SHOW COLUMNS FROM recipes');
while ($column = $recipeColumnResult->fetch_assoc()) {
    $recipeColumns[$column['Field']] = $column;
}
if (!isset($recipeColumns['notes'])) {
    $connection->query("ALTER TABLE recipes ADD COLUMN notes TEXT NOT NULL AFTER instructions");
}

$recipeIngredientsSql = "CREATE TABLE IF NOT EXISTS recipe_ingredients (
    id INT AUTO_INCREMENT PRIMARY KEY,
    recipe_id INT NOT NULL,
    name VARCHAR(100) NOT NULL,
    amount VARCHAR(60) NOT NULL,
    sort_order SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_recipe_ingredients_recipe
        FOREIGN KEY (recipe_id) REFERENCES recipes(id) ON DELETE CASCADE
)";
if (!$connection->query($recipeIngredientsSql)) {
    throw new RuntimeException("Failed to create recipe_ingredients table: " . $connection->error);
}

// Seed the recipe catalog from menu data when the recipe table is empty.
$recipeCountResult = $connection->query('SELECT COUNT(*) AS recipe_count FROM recipes');
if ((int) $recipeCountResult->fetch_assoc()['recipe_count'] === 0) {
    $connection->query(
        "INSERT INTO recipes (name, category, portion_size, prep_time, instructions, notes)
         SELECT name, category, '1 serving', 15, description, '' FROM menu_items"
    );
}

// Store one customer transaction, its calculated totals, payment, and workflow status.
$ordersSql = "CREATE TABLE IF NOT EXISTS orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    customer_first_name VARCHAR(80) NOT NULL,
    customer_last_name VARCHAR(80) NOT NULL,
    table_number VARCHAR(20) DEFAULT NULL,
    order_type VARCHAR(20) NOT NULL,
    special_request TEXT NOT NULL,
    subtotal DECIMAL(10, 2) NOT NULL,
    service_fee DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    total DECIMAL(10, 2) NOT NULL,
    amount_received DECIMAL(10, 2) NOT NULL,
    change_due DECIMAL(10, 2) NOT NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'new',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";

if (!$connection->query($ordersSql)) {
    throw new RuntimeException("Failed to create orders table: " . $connection->error);
}

// Add columns required by the current app to older orders tables without dropping data.
$ordersColumns = [];
$ordersColumnResult = $connection->query('SHOW COLUMNS FROM orders');
while ($column = $ordersColumnResult->fetch_assoc()) {
    $ordersColumns[$column['Field']] = $column;
}

$orderColumnDefinitions = [
    'customer_first_name' => "VARCHAR(80) NOT NULL DEFAULT ''",
    'customer_last_name' => "VARCHAR(80) NOT NULL DEFAULT ''",
    'table_number' => 'VARCHAR(20) DEFAULT NULL',
    'special_request' => "TEXT NOT NULL",
    'amount_received' => 'DECIMAL(10, 2) NOT NULL DEFAULT 0.00',
    'change_due' => 'DECIMAL(10, 2) NOT NULL DEFAULT 0.00',
];

foreach ($orderColumnDefinitions as $columnName => $definition) {
    if (!isset($ordersColumns[$columnName])) {
        $connection->query("ALTER TABLE orders ADD COLUMN `$columnName` $definition");
    }
}

// Keep the legacy fee column for older orders, but default future orders to no fee.
if (
    isset($ordersColumns['service_fee']) &&
    $ordersColumns['service_fee']['Default'] !== '0.00'
) {
    $connection->query('ALTER TABLE orders MODIFY COLUMN service_fee DECIMAL(10, 2) NOT NULL DEFAULT 0.00');
}

// Older versions required fields the current staff form does not collect; make them optional.
$legacyOrderColumns = [
    'order_no' => 'VARCHAR(20) NULL',
    'order_date' => 'DATE NULL',
    'order_time' => 'TIME NULL',
    'first_name' => 'VARCHAR(60) NULL',
    'last_name' => 'VARCHAR(60) NULL',
    'first_name, last_name' => 'VARCHAR(60) NULL',
    'email' => 'VARCHAR(120) NULL',
    'contact' => 'VARCHAR(20) NULL',
];

foreach ($legacyOrderColumns as $columnName => $definition) {
    if (isset($ordersColumns[$columnName]) && $ordersColumns[$columnName]['Null'] !== 'YES') {
        $connection->query("ALTER TABLE orders MODIFY COLUMN `$columnName` $definition");
    }
}

// Copy customer names from the old fields into the current first/last-name columns.
if (isset($ordersColumns['first_name'], $ordersColumns['last_name'])) {
    $connection->query(
        "UPDATE orders
         SET customer_first_name = CASE
                 WHEN customer_first_name = '' THEN COALESCE(first_name, '')
                 ELSE customer_first_name
             END,
             customer_last_name = CASE
                 WHEN customer_last_name = '' THEN COALESCE(last_name, '')
                 ELSE customer_last_name
             END"
    );
}

if ($ordersColumns['order_type']['Type'] !== 'varchar(20)') {
    $connection->query('ALTER TABLE orders MODIFY COLUMN order_type VARCHAR(20) NOT NULL');
}
if (
    $ordersColumns['status']['Type'] !== 'varchar(20)' ||
    $ordersColumns['status']['Null'] !== 'NO' ||
    $ordersColumns['status']['Default'] !== 'new'
) {
    $connection->query("ALTER TABLE orders MODIFY COLUMN status VARCHAR(20) NOT NULL DEFAULT 'new'");
}

// Convert legacy title-case statuses to the lowercase values used by the dashboards.
$legacyStatusResult = $connection->query(
    "SELECT 1 FROM orders WHERE BINARY status <> BINARY LOWER(status) LIMIT 1"
);
if ($legacyStatusResult->num_rows > 0) {
    $connection->query("UPDATE orders SET status = LOWER(status)");
}

// Store each purchased item separately so an order can contain multiple menu entries.
$orderItemsSql = "CREATE TABLE IF NOT EXISTS order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    menu_item_id INT DEFAULT NULL,
    item_name VARCHAR(100) NOT NULL,
    unit_price DECIMAL(10, 2) NOT NULL,
    quantity INT NOT NULL,
    line_total DECIMAL(10, 2) NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (menu_item_id) REFERENCES menu_items(id) ON DELETE SET NULL
)";

if (!$connection->query($orderItemsSql)) {
    throw new RuntimeException("Failed to create order_items table: " . $connection->error);
}

// Add current item fields to older order_items tables and retain their previous columns.
$orderItemsColumns = [];
$orderItemsColumnResult = $connection->query('SHOW COLUMNS FROM order_items');
while ($column = $orderItemsColumnResult->fetch_assoc()) {
    $orderItemsColumns[$column['Field']] = $column;
}

$orderItemColumnDefinitions = [
    'item_name' => "VARCHAR(100) NOT NULL DEFAULT ''",
    'unit_price' => 'DECIMAL(10, 2) NOT NULL DEFAULT 0.00',
    'quantity' => 'INT NOT NULL DEFAULT 1',
    'line_total' => 'DECIMAL(10, 2) NOT NULL DEFAULT 0.00',
];

foreach ($orderItemColumnDefinitions as $columnName => $definition) {
    if (!isset($orderItemsColumns[$columnName])) {
        $connection->query("ALTER TABLE order_items ADD COLUMN `$columnName` $definition");
    }
}

// Copy item name, price, and quantity from the legacy column names when present.
if (isset($orderItemsColumns['name'], $orderItemsColumns['price'], $orderItemsColumns['qty'])) {
    $connection->query(
        'UPDATE order_items
         SET item_name = COALESCE(name, item_name),
             unit_price = COALESCE(price, unit_price),
             quantity = COALESCE(qty, quantity),
             line_total = COALESCE(price * qty, line_total)'
    );
    if ($orderItemsColumns['name']['Null'] !== 'YES') {
        $connection->query('ALTER TABLE order_items MODIFY COLUMN `name` VARCHAR(100) NULL');
    }
    if ($orderItemsColumns['price']['Null'] !== 'YES') {
        $connection->query('ALTER TABLE order_items MODIFY COLUMN `price` DECIMAL(10, 2) NULL');
    }
    if ($orderItemsColumns['qty']['Null'] !== 'YES') {
        $connection->query('ALTER TABLE order_items MODIFY COLUMN `qty` INT NULL');
    }
}

$conn = $connection;

?>