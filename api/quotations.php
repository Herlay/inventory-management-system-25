<?php
require_once __DIR__ . '/../core/helpers.php';
require_once __DIR__ . '/../core/db.php';
require_login();
require_role(['sales','admin']);

header('Content-Type: application/json; charset=utf-8');
$pdo = db();
$method = $_SERVER['REQUEST_METHOD'];

try {
    if ($method === 'GET') {
        // Fetch all quotations
        $stmt = $pdo->query("
            SELECT q.id, q.customer_name, q.customer_phone, q.total, q.created_at
            FROM quotations q
            ORDER BY q.id DESC
        ");
        echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
        exit;
    }

    if ($method === 'POST') {
        // Read payload (JSON or form-encoded)
        $raw = file_get_contents('php://input');
        $data = stripos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') !== false
            ? json_decode($raw, true)
            : $_POST;

        if (isset($data['items']) && is_string($data['items'])) {
            $items = json_decode($data['items'], true);
            if (is_array($items)) $data['items'] = $items;
        }

        $name  = trim($data['customer_name'] ?? '');
        $phone = trim($data['customer_phone'] ?? '');
        $items = $data['items'] ?? [];

        if (!$name || !is_array($items) || count($items) === 0) {
            http_response_code(400);
            echo json_encode(['error' => 'Customer name and at least one item required']);
            exit;
        }

        // Normalize items
        $normalized = [];
        $productIds = [];
        foreach ($items as $it) {
            $pid = (int)($it['product_id'] ?? $it['id'] ?? 0);
            $qty = (int)($it['quantity'] ?? $it['qty'] ?? 0);
            if ($pid <= 0 || $qty <= 0) continue;
            $normalized[] = ['product_id' => $pid, 'quantity' => $qty];
            $productIds[] = $pid;
        }

        if (empty($normalized)) {
            http_response_code(400);
            echo json_encode(['error' => 'No valid items provided']);
            exit;
        }

        // Fetch product prices
        $placeholders = implode(',', array_fill(0, count($productIds), '?'));
        $stmt = $pdo->prepare("SELECT id, selling_price FROM products WHERE id IN ($placeholders)");
        $stmt->execute($productIds);
        $priceMap = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $priceMap[(int)$r['id']] = (float)$r['selling_price'];
        }

        $total = 0;
        $validatedItems = [];
        foreach ($normalized as $it) {
            $pid = $it['product_id'];
            $qty = $it['quantity'];
            if (!isset($priceMap[$pid])) continue;
            $price = $priceMap[$pid];
            $lineTotal = $price * $qty;
            $total += $lineTotal;
            $validatedItems[] = [
                'product_id' => $pid,
                'quantity'   => $qty,
                'price'      => $price,
                'total'      => $lineTotal
            ];
        }

        if (empty($validatedItems)) {
            http_response_code(400);
            echo json_encode(['error' => 'No valid items after validation']);
            exit;
        }

        // Insert quotation & items inside transaction
        $pdo->beginTransaction();
        $stmt = $pdo->prepare("INSERT INTO quotations (customer_name, customer_phone, total, created_at) VALUES (?,?,?,NOW())");
        $stmt->execute([$name, $phone, $total]);
        $qid = $pdo->lastInsertId();

        $qi = $pdo->prepare("INSERT INTO quotation_items (quotation_id, product_id, quantity, price, total) VALUES (?,?,?,?,?)");
        foreach ($validatedItems as $it) {
            $qi->execute([$qid, $it['product_id'], $it['quantity'], $it['price'], $it['total']]);
        }
        $pdo->commit();

        echo json_encode([
            'success'  => true,
            'id'       => $qid,
            'redirect' => BASE_URL . "admin/print_quotation.php?id=" . $qid
        ]);
        exit;
    }

    if ($method === 'DELETE') {
        // Get ID from query string
        $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        if ($id <= 0) {
            http_response_code(400);
            echo json_encode(['error'=>'Invalid quotation ID']);
            exit;
        }

        // Delete quotation and items inside transaction
        $pdo->beginTransaction();
        $pdo->prepare("DELETE FROM quotation_items WHERE quotation_id = ?")->execute([$id]);
        $stmt = $pdo->prepare("DELETE FROM quotations WHERE id = ?");
        $stmt->execute([$id]);
        $pdo->commit();

        echo json_encode(['success'=>true]);
        exit;
    }

    http_response_code(405);
    echo json_encode(['error'=>'Method not allowed']);
    exit;

} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    http_response_code(500);
    echo json_encode(['error'=>'Database error: '.$e->getMessage()]);
    exit;
}
