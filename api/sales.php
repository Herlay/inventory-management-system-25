<?php
require_once __DIR__ . '/../core/helpers.php';
require_login();
require_role(['sales','admin']); // optional

header('Content-Type: application/json');

if (session_status() !== PHP_SESSION_ACTIVE) session_start();

$action = $_GET['action'] ?? '';

function json_response($data, $status = 200) {
    http_response_code($status);
    echo json_encode($data);
    exit;
}

// ------------------- ADD TO CART -------------------
if ($action === 'add_cart') {
    $id = $_POST['id'] ?? null;
    $qty = max(1, (int)($_POST['qty'] ?? 1));

    if (!$id) json_response(['success' => false, 'message' => 'Invalid product ID']);

    $stmt = $pdo->prepare("SELECT id, name, selling_price, quantity FROM products WHERE id=?");
    $stmt->execute([$id]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$product) json_response(['success' => false, 'message' => 'Product not found']);
    if ($qty > $product['quantity']) json_response(['success' => false, 'message' => 'Not enough stock']);

    if (!isset($_SESSION['cart'])) $_SESSION['cart'] = [];
    $_SESSION['cart'][$id] = ($_SESSION['cart'][$id] ?? 0) + $qty;

    json_response(['success' => true, 'message' => 'Product added to cart']);
}

// ------------------- REMOVE FROM CART -------------------
if ($action === 'remove_cart') {
    $id = $_POST['id'] ?? null;

    if (!$id) json_response(['success' => false, 'message' => 'No product ID provided']);
    if (!isset($_SESSION['cart'][$id])) json_response(['success' => false, 'message' => 'Product not in cart']);

    unset($_SESSION['cart'][$id]);

    json_response(['success' => true, 'message' => 'Product removed from cart']);
}

// ------------------- GET CART -------------------
if ($action === 'get_cart') {
    $cartItems = [];
    $total = 0;

    if (!empty($_SESSION['cart'])) {
        $ids = array_keys($_SESSION['cart']);
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $pdo->prepare("SELECT id, name, selling_price FROM products WHERE id IN ($placeholders)");
        $stmt->execute($ids);
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($products as $p) {
            $qty = $_SESSION['cart'][$p['id']];
            $lineTotal = $qty * $p['selling_price'];
            $total += $lineTotal;
            $cartItems[] = [
                'id' => $p['id'],
                'name' => $p['name'],
                'qty' => $qty,
                'selling_price' => $p['selling_price'],
                'line_total' => $lineTotal
            ];
        }
    }

    json_response(['items' => $cartItems, 'total' => $total]);
}

// ------------------- CHECKOUT -------------------
if ($action === 'checkout') {
    if (empty($_SESSION['cart'])) json_response(['success' => false, 'message' => 'Cart is empty'], 400);

    $customerName    = trim($_POST['customer_name'] ?? '');
    $customerPhone   = trim($_POST['customer_phone'] ?? '');
    $customerAddress = trim($_POST['customer_address'] ?? '');

    $pdo->beginTransaction();
    try {
        $grandTotal = 0;
        $cartCopy = $_SESSION['cart'];

        foreach ($cartCopy as $pid => $qty) {
            $stmt = $pdo->prepare("SELECT id, selling_price, quantity FROM products WHERE id=? FOR UPDATE");
            $stmt->execute([$pid]);
            $product = $stmt->fetch();

            if (!$product) throw new Exception("Product missing (ID $pid)");
            if ($product['quantity'] < $qty) throw new Exception("Insufficient stock for product ID $pid");

            $lineTotal = $product['selling_price'] * $qty;
            $grandTotal += $lineTotal;

            // Insert sale
            $pdo->prepare("
                INSERT INTO sales (user_id, product_id, quantity_sold, total_price, sale_date, sold_by, created_at, total, customer_name, customer_address, customer_phone)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ")->execute([
                current_user()['id'], $pid, $qty, $lineTotal, date('Y-m-d H:i:s'),
                current_user()['id'], date('Y-m-d H:i:s'), $lineTotal,
                $customerName ?: 'N/A', $customerAddress ?: 'N/A', $customerPhone ?: 'N/A'
            ]);

            // Update stock
            $pdo->prepare("UPDATE products SET quantity = quantity - ? WHERE id=?")
                ->execute([$qty, $pid]);
        }

        // Update sales summary
        $sum = $pdo->query("
            SELECT COALESCE(SUM(total_price),0) AS t
            FROM sales
            WHERE DATE(sale_date)=CURDATE() AND sold_by=" . intval(current_user()['id'])
        )->fetch()['t'] ?? 0;

        $pdo->prepare("
            INSERT INTO sales_summary (total_amount, date, cashier_id)
            VALUES (?, ?, ?)
            ON DUPLICATE KEY UPDATE total_amount=VALUES(total_amount)
        ")->execute([$sum, date('Y-m-d'), current_user()['id']]);

        $_SESSION['cart'] = []; // clear cart
        $pdo->commit();

        json_response([
            'success' => true,
            'message' => 'Sale recorded',
            'receipt' => [
                'cart' => $cartCopy,
                'datetime' => date('c'),
                'cashier' => current_user()['username'],
                'customer' => [
                    'name' => $customerName ?: 'N/A',
                    'phone' => $customerPhone ?: 'N/A',
                    'address' => $customerAddress ?: 'N/A'
                ]
            ]
        ]);

    } catch (Exception $e) {
        $pdo->rollBack();
        json_response(['success' => false, 'error' => $e->getMessage()], 400);
    }
}

json_response(['success' => false, 'message' => 'Invalid action'], 400);
