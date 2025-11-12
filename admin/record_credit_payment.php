<?php
require_once __DIR__ . '/../core/helpers.php';
require_login();
require_role(['sales','admin']);

header('Content-Type: application/json'); // Always return JSON
$pdo = db();

// Read POST JSON
$data = json_decode(file_get_contents("php://input"), true);
$credit_id = $data['credit_id'] ?? 0;
$amount    = $data['amount'] ?? 0;
$method    = $data['method'] ?? '';

if (!$credit_id || $amount <= 0 || !$method) {
    echo json_encode(['success' => false, 'message' => 'Invalid request']);
    exit;
}

// Check if credit sale exists
$stmt = $pdo->prepare("SELECT id, total_amount, 
    (SELECT COALESCE(SUM(paid_amount),0) FROM credit_payments WHERE credit_id=cs.id) AS amount_paid
    FROM credit_sales cs WHERE id = ?");
$stmt->execute([$credit_id]);
$credit = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$credit) {
    echo json_encode(['success' => false, 'message' => 'Credit sale not found']);
    exit;
}

// Check balance
$balance = $credit['total_amount'] - $credit['amount_paid'];
if ($amount > $balance) {
    echo json_encode(['success' => false, 'message' => 'Payment exceeds remaining balance']);
    exit;
}

// Insert payment
$stmt = $pdo->prepare("INSERT INTO credit_payments (credit_id, paid_amount, payment_method) VALUES (?, ?, ?)");
$ok = $stmt->execute([$credit_id, $amount, $method]);

if (!$ok) {
    echo json_encode(['success' => false, 'message' => 'Failed to record payment']);
    exit;
}

// Update amount_paid in credit_sales (for quick lookup)
$stmt = $pdo->prepare("UPDATE credit_sales 
    SET amount_paid = (SELECT COALESCE(SUM(paid_amount),0) FROM credit_payments WHERE credit_id=?) 
    WHERE id=?");
$stmt->execute([$credit_id, $credit_id]);

echo json_encode(['success' => true, 'message' => 'Payment recorded successfully']);
