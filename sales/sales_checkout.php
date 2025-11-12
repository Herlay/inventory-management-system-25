<?php
require_once __DIR__ . '/../core/helpers.php';
require_login();

header("Content-Type: application/json; charset=UTF-8");

// --- PHP Error Reporting ---
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(E_ALL);

set_error_handler(function($severity, $message, $file, $line) {
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "PHP Error: $message in $file on line $line"
    ]);
    exit;
});

set_exception_handler(function($e) {
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "message" => "Exception: " . $e->getMessage()
    ]);
    exit;
});

// --- Set Nigeria Timezone ---
date_default_timezone_set('Africa/Lagos');

$db = db();

// --- Disable Strict Mode for this Session ---
$db->exec("SET SESSION sql_mode='NO_ENGINE_SUBSTITUTION'");

// --- Parse Input ---
$raw = file_get_contents("php://input");
$input = json_decode($raw, true);

if (json_last_error() === JSON_ERROR_NONE && is_array($input)) {
    $cart = $input['cart'] ?? [];
    $customerName = trim($input['customer_name'] ?? '');
    $customerAddress = trim($input['customer_address'] ?? '');
    $customerPhone = trim($input['customer_phone'] ?? '');
    $paymentMethod = trim($input['payment_method'] ?? 'Cash');
    $transactionId = trim($input['transaction_id'] ?? '');
    $discount = (float)($input['discount'] ?? 0);
} else {
    $cart = $_POST['cart'] ?? [];
    $customerName = trim($_POST['customer_name'] ?? '');
    $customerAddress = trim($_POST['customer_address'] ?? '');
    $customerPhone = trim($_POST['customer_phone'] ?? '');
    $paymentMethod = trim($_POST['payment_method'] ?? 'Cash');
    $transactionId = trim($_POST['transaction_id'] ?? '');
    $discount = (float)($_POST['discount'] ?? 0);
}

// --- Default Customer Info ---
if (empty($customerName)) $customerName = "Walk-in Customer";
$customerAddress = $customerAddress ?: null;
$customerPhone   = $customerPhone ?: null;

// --- Validate Payment Method ---
$validMethods = ['Cash', 'Transfer', 'Card'];
if (!in_array($paymentMethod, $validMethods)) $paymentMethod = 'Cash';

// --- Validate Cart ---
if (empty($cart)) {
    echo json_encode(["success" => false, "message" => "Cart is empty"]);
    exit;
}

$userId = $_SESSION['user']['id'];

try {
    $db->beginTransaction();

    // --- Prevent Duplicate Transactions ---
    if ($transactionId) {
        $stmt = $db->prepare("SELECT id FROM sales WHERE transaction_id = ?");
        $stmt->execute([$transactionId]);
        if ($stmt->fetch()) throw new Exception("Duplicate checkout detected. Please refresh.");
    }

    // --- Insert Main Sale using PHP datetime ---
    $createdAt = date('Y-m-d H:i:s'); // Nigeria time
    $stmt = $db->prepare("
        INSERT INTO sales (user_id, customer_name, customer_address, customer_phone, payment_method, transaction_id, created_at) 
        VALUES (?,?,?,?,?,?,?)
    ");
    $stmt->execute([$userId, $customerName, $customerAddress, $customerPhone, $paymentMethod, $transactionId ?: null, $createdAt]);
    $saleId = $db->lastInsertId();

    // --- Generate Unique Transaction ID ---
    $transactionId = 'TXN-' . date('Ymd') . '-' . str_pad($saleId, 4, '0', STR_PAD_LEFT);
    $stmt = $db->prepare("UPDATE sales SET transaction_id = ? WHERE id = ?");
    $stmt->execute([$transactionId, $saleId]);

    $total = 0;

    // --- Process Cart Items ---
    foreach ($cart as $item) {
        $productId = (int)($item['id'] ?? 0);
        $qty = (int)($item['qty'] ?? 0);
        $selling_price = (float)($item['selling_price'] ?? 0);

        if (!$productId || $qty <= 0 || $selling_price < 0) continue;

        // Check stock
        $stmtStock = $db->prepare("SELECT quantity FROM products WHERE id = ?");
        $stmtStock->execute([$productId]);
        $stock = (int)$stmtStock->fetchColumn();
        if ($qty > $stock) throw new Exception("Not enough stock for product ID $productId");

        $subtotal = $qty * $selling_price;
        $total += $subtotal;

        // Insert sale item
        $stmt = $db->prepare("
            INSERT INTO sale_items (sale_id, product_id, quantity, selling_price) 
            VALUES (?,?,?,?)
        ");
        $stmt->execute([$saleId, $productId, $qty, $selling_price]);

        // Reduce stock
        $stmt = $db->prepare("UPDATE products SET quantity = quantity - ? WHERE id = ?");
        $stmt->execute([$qty, $productId]);
    }

    // --- Apply Discount ---
    $discount = max(0, $discount);
    $finalTotal = max(0, $total - $discount);

    $stmt = $db->prepare("UPDATE sales SET total = ?, discount = ? WHERE id = ?");
    $stmt->execute([$finalTotal, $discount, $saleId]);

    $db->commit();

    echo json_encode([
        "success" => true,
        "message" => "Checkout successful",
        "sale_id" => $saleId,
        "transaction_id" => $transactionId,
        "payment_method" => $paymentMethod,
        "customer" => [
            "name" => $customerName,
            "address" => $customerAddress,
            "phone" => $customerPhone
        ],
        "total_before_discount" => $total,
        "discount" => $discount,
        "final_total" => $finalTotal
    ]);

} catch (Exception $e) {
    if ($db->inTransaction()) $db->rollBack();
    echo json_encode([
        "success" => false,
        "message" => $e->getMessage()
    ]);
}
