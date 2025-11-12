<?php
// Ensure nothing is output before JSON
ob_start();
header("Content-Type: application/json");

ini_set('display_errors', 0);
error_reporting(E_ALL);

require_once __DIR__ . '/../core/helpers.php';
require_login();

// Get logged-in user ID
$userId = $_SESSION['user']['id'] ?? null;
if (!$userId) {
    echo json_encode(["success" => false, "message" => "User not logged in"]);
    exit;
}

// Get JSON input
$input = json_decode(file_get_contents("php://input"), true);
if (!$input || empty($input['cart'])) {
    echo json_encode(["success" => false, "message" => "Cart is empty"]);
    exit;
}

$cart = $input['cart'];

try {
    $db = db();
    $db->beginTransaction();

    // Insert sale
    $stmt = $db->prepare("INSERT INTO sales (user_id, created_at) VALUES (?, NOW())");
    $stmt->execute([$userId]);
    $saleId = $db->lastInsertId();

    $total = 0;

    foreach ($cart as $item) {
        $productId = (int)$item['id'];
        $qty       = (int)$item['qty'];

        // Fetch latest product info
        $stmt = $db->prepare("SELECT name, selling_price, quantity FROM products WHERE id = ?");
        $stmt->execute([$productId]);
        $product = $stmt->fetch();

        if (!$product) {
            throw new Exception("Product not found (ID: $productId)");
        }

        if ($product['quantity'] < $qty) {
            throw new Exception("Product '{$product['name']}' is out of stock (Available: {$product['quantity']})");
        }

        $price    = $product['selling_price'];
        $subtotal = $price * $qty;
        $total   += $subtotal;

        // Insert sale item
        $stmt = $db->prepare("INSERT INTO sale_items (sale_id, product_id, quantity, price) VALUES (?,?,?,?)");
        $stmt->execute([$saleId, $productId, $qty, $price]);

        // Deduct stock
        $stmt = $db->prepare("UPDATE products SET quantity = quantity - ? WHERE id = ?");
        $stmt->execute([$qty, $productId]);
    }

    // Update total in sales table
    $stmt = $db->prepare("UPDATE sales SET total = ? WHERE id = ?");
    $stmt->execute([$total, $saleId]);

    $db->commit();

    echo json_encode([
        "success" => true,
        "message" => "Checkout successful",
        "sale_id" => $saleId,
        "total"   => $total
    ]);
    exit;

} catch (Exception $e) {
    if ($db->inTransaction()) $db->rollBack();
    echo json_encode(["success" => false, "message" => $e->getMessage()]);
    exit;
}
