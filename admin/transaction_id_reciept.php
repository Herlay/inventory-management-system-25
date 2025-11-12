<?php
require_once __DIR__ . '/../core/helpers.php';
require_login();

$pdo = db();
$settings = $pdo->query("SELECT company_name, company_logo, company_address, company_phone FROM settings LIMIT 1")
               ->fetch(PDO::FETCH_ASSOC);

$company_name   = $settings['company_name'] ?? 'My Store';
$company_logo   = $settings['company_logo'] ?? '';
$company_address= $settings['company_address'] ?? '';
$company_phone  = $settings['company_phone'] ?? '';

// -------------------- GET PARAM --------------------
$transaction_id = $_GET['transaction_id'] ?? '';
$customer_phone = $_GET['phone'] ?? '';
$customer_name  = $_GET['name'] ?? '';

if ($transaction_id) {
    $stmt = $pdo->prepare("
        SELECT s.id, s.transaction_id, s.created_at, u.username,
               s.customer_name, s.customer_address, s.customer_phone, 
               s.payment_method, s.discount
        FROM sales s
        JOIN users u ON s.user_id = u.id
        WHERE s.transaction_id = ?
    ");
    $stmt->execute([$transaction_id]);
} elseif ($customer_phone) {
    $stmt = $pdo->prepare("
        SELECT s.id, s.transaction_id, s.created_at, u.username,
               s.customer_name, s.customer_address, s.customer_phone, 
               s.payment_method, s.discount
        FROM sales s
        JOIN users u ON s.user_id = u.id
        WHERE s.customer_phone = ?
        ORDER BY s.created_at DESC LIMIT 1
    ");
    $stmt->execute([$customer_phone]);
} elseif ($customer_name) {
    $stmt = $pdo->prepare("
        SELECT s.id, s.transaction_id, s.created_at, u.username,
               s.customer_name, s.customer_address, s.customer_phone, 
               s.payment_method, s.discount
        FROM sales s
        JOIN users u ON s.user_id = u.id
        WHERE s.customer_name LIKE ?
        ORDER BY s.created_at DESC LIMIT 1
    ");
    $stmt->execute(['%' . $customer_name . '%']);
} else {
    die("Invalid receipt request");
}

$sale = $stmt->fetch();
if (!$sale) die("Sale not found");

// -------------------- FETCH ITEMS --------------------
$stmtItems = $pdo->prepare("
    SELECT si.id, si.quantity, si.selling_price, p.name,
           COALESCE(SUM(r.quantity), 0) AS refunded_qty
    FROM sale_items si
    JOIN products p ON si.product_id = p.id
    LEFT JOIN refunds r ON si.id = r.sale_item_id
    WHERE si.sale_id = ?
    GROUP BY si.id
");
$stmtItems->execute([$sale['id']]);
$items = $stmtItems->fetchAll();

// Calculate totals excluding refunded qty
$total = 0;
foreach ($items as $key => $item) {
    $refundedQty = (int)$item['refunded_qty'];
    $availableQty = $item['quantity'] - $refundedQty;

    // Store values for display
    $items[$key]['available_qty'] = $availableQty;
    $items[$key]['refunded_qty'] = $refundedQty;
    $items[$key]['line_total'] = $availableQty * $item['selling_price'];

    $total += $items[$key]['line_total'];
}

// Apply flat discount
$discount = (float)($sale['discount'] ?? 0);
$final_total = max(0, $total - $discount);
?>
<!DOCTYPE html>
<html>
<head>
  <title>Receipt <?= htmlspecialchars($sale['transaction_id']) ?></title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"/>
  <style>
    body { 
      font-family: 'Helvetica', 'Arial', sans-serif; 
      max-width: 500px; 
      margin: 0 auto;  
      color: #333; 
      background: #f9f9f9; 
      padding: 20px;
    }
    .receipt { 
      background: #fff; 
      padding: 25px 30px; 
      border-radius: 10px;  
      color: black; 
      box-shadow: 0 5px 15px rgba(0,0,0,0.1); 
    }
    .header { text-align: center; margin-bottom: 20px; }
    .header img { max-width: 120px; max-height: 60px; margin-bottom: 10px; }
    .header h1 { font-size: 22px; margin: 0; font-weight: bold; color: #222; }
    .header h2 { font-size: 18px; margin: 5px 0 15px 0; color: #222; font-weight: bolder; }
    .company-info { font-size: 13px; color: #555; margin-bottom: 10px; }
    .txn-info, .customer-info { display: flex; justify-content: space-between; margin-bottom: 15px; font-size: 14px; }
    .customer-info div { width: 48%; }
    table { width: 100%; border-collapse: collapse; margin-bottom: 15px; }
    table th, table td { padding: 10px 8px; border-bottom: 1px solid #e0e0e0; font-size: 14px; }
    table th { background: #f1f1f1; font-weight: 600; text-align: left; }
    table td.right { text-align: right; }
    .total-row td { font-weight: bold; font-size: 16px; border-top: 2px solid #333; padding-top: 12px; }
    .discount-row td { font-weight: bold; color: #d00; }
    .final-row td { font-weight: bold; font-size: 17px; border-top: 2px solid #000; padding-top: 8px; }
    .refunded { color: #cc0000; font-weight: bolder; }
    .footer { text-align: center; font-size: 13px; color: #777; margin-top: 20px; }
    .footer p { margin: 5px 0; }
    @media print { 
      body { background: #fff; } 
      .receipt { box-shadow: none; border-radius: 0; padding: 0; } 
    }
  </style>
</head>
<body onload="window.print()">
  <div class="receipt">
    <div class="header">
      <?php if (!empty($company_logo)): ?>
        <img src="<?= BASE_URL . htmlspecialchars($company_logo) ?>" alt="Logo">
      <?php endif; ?>
      <h1><?= htmlspecialchars($company_name) ?></h1>
      <?php if ($company_address || $company_phone): ?>
        <div class="company-info">
          <i class="fas fa-map-marker-alt"></i> <?= htmlspecialchars($company_address) ?> 
          <?= $company_address && $company_phone ? ' | ' : '' ?>
          <i class="fas fa-phone"></i> <?= htmlspecialchars($company_phone) ?>
        </div>
      <?php endif; ?>
      <h2>Sales Receipt</h2>
    </div>

    <div class="txn-info">
      <div>
        <strong>Transaction ID:</strong> <?= htmlspecialchars($sale['transaction_id']) ?><br>
        <strong>Date:</strong> <?= date("d M Y H:i", strtotime($sale['created_at'])) ?>
      </div>
      <div>
        <strong>Cashier:</strong> <?= htmlspecialchars($sale['username']) ?><br>
        <strong>Payment:</strong> <?= htmlspecialchars($sale['payment_method']) ?>
      </div>
    </div>

    <div class="customer-info">
      <div>
        <strong>Customer Name:</strong><br><?= htmlspecialchars($sale['customer_name'] ?? 'N/A') ?><br>
        <strong>Address:</strong><br><?= htmlspecialchars($sale['customer_address'] ?? 'N/A') ?>
      </div>
      <div>
        <strong>Phone:</strong><br><?= htmlspecialchars($sale['customer_phone'] ?? 'N/A') ?>
      </div>
    </div>

    <table>
      <tr>
        <th>Item</th>
        <th>Qty × Price</th>
        <th class="right">Total</th>
      </tr>
      <?php foreach ($items as $item): ?>
        <tr>
          <td><?= htmlspecialchars($item['name']) ?></td>
          <td>
            <?= $item['available_qty'] ?> × ₦<?= number_format($item['selling_price'], 2) ?>
            <?php if ($item['refunded_qty'] > 0): ?>
              <br><span class="refunded">Refunded: <?= $item['refunded_qty'] ?></span>
            <?php endif; ?>
          </td>
          <td class="right">₦<?= number_format($item['line_total'], 2) ?></td>
        </tr>
      <?php endforeach; ?>
      <tr class="total-row">
        <td colspan="2">Subtotal</td>
        <td class="right">₦<?= number_format($total, 2) ?></td>
      </tr>
      <?php if ($discount > 0): ?>
      <tr class="discount-row">
        <td colspan="2">Discount</td>
        <td class="right">₦<?= number_format($discount, 2) ?></td>
      </tr>
      <?php endif; ?>
      <tr class="final-row">
        <td colspan="2">Total Amount Paid</td>
        <td class="right">₦<?= number_format($final_total, 2) ?></td>
      </tr>
    </table>

    <div class="footer">
      <p>Thank you for your purchase!</p>
      <p>Visit us again!</p>
    </div>
  </div>
</body>
</html>
