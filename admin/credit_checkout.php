<?php
require_once __DIR__ . '/../core/helpers.php';
require_login();
require_role(['sales','admin']);

header('Content-Type: application/json');

$data = json_decode(file_get_contents('php://input'), true);

$cart = $data['cart'] ?? [];
$customer_name = trim($data['customer_name'] ?? '');
$customer_phone = trim($data['customer_phone'] ?? '');

if (!$cart || !$customer_name || !$customer_phone) {
    echo json_encode(['success'=>false,'message'=>'Invalid input.']);
    exit;
}

// Get logged-in user
$user = current_user();
if (!$user) {
    echo json_encode(['success'=>false,'message'=>'Logged-in user not found.']);
    exit;
}
$user_id = $user['id'];

$pdo = db();

try {
    $pdo->beginTransaction();

    // Calculate total
    $total_amount = array_sum(array_map(fn($i) => $i['selling_price'] * $i['qty'], $cart));

    // Generate transaction ID in format CRD-yymmdd-0ID
    $datePrefix = date('ymd');
    $lastCredit = $pdo->query("SELECT id FROM credit_sales ORDER BY id DESC LIMIT 1")->fetchColumn();
    $nextId = $lastCredit ? $lastCredit + 1 : 1;
    $transaction_id = 'CRD-' . $datePrefix . '-0' . $nextId;

    // Insert into credit_sales including user_id
    $stmtCredit = $pdo->prepare("
        INSERT INTO credit_sales (user_id, transaction_id, customer_name, customer_phone, total_amount, created_at)
        VALUES (?, ?, ?, ?, ?, NOW())
    ");
    $stmtCredit->execute([$user_id, $transaction_id, $customer_name, $customer_phone, $total_amount]);
    $credit_id = $pdo->lastInsertId();

    // Insert credit_sale_items and update product stock
    $stmtItem = $pdo->prepare("
        INSERT INTO credit_sale_items (credit_id, product_id, product_name, unit_price, quantity, total, created_at)
        VALUES (?, ?, ?, ?, ?, ?, NOW())
    ");
    $stmtStock = $pdo->prepare("UPDATE products SET quantity = quantity - ? WHERE id = ?");

    $updated_stock = [];
    foreach ($cart as $item) {
        $lineTotal = $item['selling_price'] * $item['qty'];
        $stmtItem->execute([$credit_id, $item['id'], $item['name'], $item['selling_price'], $item['qty'], $lineTotal]);
        $stmtStock->execute([$item['qty'], $item['id']]);
        $updated_stock[] = [
            'id' => $item['id'],
            'new_qty' => $item['quantity'] - $item['qty']
        ];
    }

    $pdo->commit();

    echo json_encode([
        'success' => true,
        'credit_id' => $credit_id,
        'transaction_id' => $transaction_id,
        'updated_stock' => $updated_stock
    ]);

} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
