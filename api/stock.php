<?php
require_once __DIR__ . '/../core/helpers.php';
require_login();
require_role(['admin']);
$pdo = db();

// Handle DELETE request for deleting stock log
if ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
    parse_str($_SERVER['QUERY_STRING'], $params);
    $id = (int)($params['id'] ?? 0);
    if ($id) {
        $pdo->prepare("DELETE FROM stock_log WHERE id=?")->execute([$id]);
        json_response(['success' => true]);
    }
    json_response(['error' => 'Invalid ID'], 400);
}

// Handle fetching low stock products
if ($_SERVER['REQUEST_METHOD'] === 'GET' && ($_GET['low_stock'] ?? '') === '1') {
    $stmt = $pdo->query("SELECT id, name, quantity FROM products WHERE quantity <= 5 ORDER BY quantity ASC");
    $rows = $stmt->fetchAll();
    json_response($rows);
}

// Handle stock increase/decrease
if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_response(['error'=>'Invalid'],405);
if (!verify_csrf($_POST['csrf'] ?? '')) json_response(['error'=>'Invalid CSRF'],400);

$product_id = (int)($_POST['product_id'] ?? 0);
$type = $_POST['change_type'] ?? 'increase';
$qty = (int)($_POST['quantity'] ?? 0);

$pdo->beginTransaction();
try {
    $stmt = $pdo->prepare("SELECT quantity FROM products WHERE id=? FOR UPDATE");
    $stmt->execute([$product_id]);
    $row = $stmt->fetch();
    if (!$row) throw new Exception("Product not found");

    $newQty = $row['quantity'] + ($type === 'increase' ? $qty : -$qty);
    if ($newQty < 0) throw new Exception("Insufficient stock");

    $pdo->prepare("UPDATE products SET quantity=? WHERE id=?")->execute([$newQty, $product_id]);
    $pdo->prepare("INSERT INTO stock_log (product_id, change_type, quantity_changed, date) VALUES (?,?,?,NOW())")
        ->execute([$product_id, $type, $qty]);

    $pdo->commit();
    header("Location: ../admin/stock.php");
    exit;
} catch (Exception $e) {
    $pdo->rollBack();
    echo "<p class='alert alert-danger'>Error: " . sanitize($e->getMessage()) . "</p>";
}
?>
<?php
require_once __DIR__ . '/../core/helpers.php';
require_login();
require_role(['admin']);
$pdo = db();

// Handle DELETE request for deleting stock log
if ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
    parse_str($_SERVER['QUERY_STRING'], $params);
    $id = (int)($params['id'] ?? 0);
    if ($id) {
        $pdo->prepare("DELETE FROM stock_log WHERE id=?")->execute([$id]);
        json_response(['success' => true]);
    }
    json_response(['error' => 'Invalid ID'], 400);
}

// Handle fetching low stock products
if ($_SERVER['REQUEST_METHOD'] === 'GET' && ($_GET['low_stock'] ?? '') === '1') {
    $stmt = $pdo->query("SELECT id, name, quantity FROM products WHERE quantity <= 5 ORDER BY quantity ASC");
    $rows = $stmt->fetchAll();
    json_response($rows);
}

// Handle stock increase/decrease
if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_response(['error'=>'Invalid'],405);
if (!verify_csrf($_POST['csrf'] ?? '')) json_response(['error'=>'Invalid CSRF'],400);

$product_id = (int)($_POST['product_id'] ?? 0);
$type = $_POST['change_type'] ?? 'increase';
$qty = (int)($_POST['quantity'] ?? 0);

$pdo->beginTransaction();
try {
    $stmt = $pdo->prepare("SELECT quantity FROM products WHERE id=? FOR UPDATE");
    $stmt->execute([$product_id]);
    $row = $stmt->fetch();
    if (!$row) throw new Exception("Product not found");

    $newQty = $row['quantity'] + ($type === 'increase' ? $qty : -$qty);
    if ($newQty < 0) throw new Exception("Insufficient stock");

    $pdo->prepare("UPDATE products SET quantity=? WHERE id=?")->execute([$newQty, $product_id]);
    $pdo->prepare("INSERT INTO stock_log (product_id, change_type, quantity_changed, date) VALUES (?,?,?,NOW())")
        ->execute([$product_id, $type, $qty]);

    $pdo->commit();
    header("Location: ../admin/stock.php");
    exit;
} catch (Exception $e) {
    $pdo->rollBack();
    echo "<p class='alert alert-danger'>Error: " . sanitize($e->getMessage()) . "</p>";
}
?>
