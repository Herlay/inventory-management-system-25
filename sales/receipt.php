<?php
require_once __DIR__ . '/../core/helpers.php';
require_login();

// ================= LOAD SETTINGS =================
$pdo = db();
$settings = $pdo->query("SELECT company_name, company_logo, company_address, company_phone FROM settings LIMIT 1")->fetch(PDO::FETCH_ASSOC);

$company_name = $settings['company_name'] ?? 'My Store';
$company_logo = $settings['company_logo'] ?? '';
$company_address = $settings['company_address'] ?? '';
$company_phone = $settings['company_phone'] ?? '';

// ================= FETCH SALE =================
$transaction_id = $_GET['transaction_id'] ?? '';
if (!$transaction_id) die("Invalid receipt request");

// Sale info
$stmt = $pdo->prepare("
    SELECT s.id, s.transaction_id, s.created_at, u.username,
           s.customer_name, s.customer_address, s.customer_phone, 
           s.total, s.discount, s.payment_method
    FROM sales s
    JOIN users u ON s.user_id = u.id
    WHERE s.transaction_id = ?
");
$stmt->execute([$transaction_id]);
$sale = $stmt->fetch();
if (!$sale) die("Sale not found");

// Sale items
$stmtItems = $pdo->prepare("
    SELECT si.quantity, si.selling_price, p.name
    FROM sale_items si
    JOIN products p ON si.product_id = p.id
    WHERE si.sale_id = ?
");
$stmtItems->execute([$sale['id']]);
$items = $stmtItems->fetchAll();

// --- Compute totals ---
$discount = isset($sale['discount']) ? (float)$sale['discount'] : 0.00;
$grand_total = (float)$sale['total'];
$subtotal = $grand_total + $discount; // assume total = subtotal - discount
?>
<!DOCTYPE html>
<html>
<head>
  <title>Receipt <?= htmlspecialchars($sale['transaction_id']) ?></title>
   <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"/>
  <style>
    body { font-family: 'Helvetica', 'Arial', sans-serif; max-width: 500px; margin: 0 auto; color: #333; background: #f9f9f9; padding: 20px; }
    .receipt { background: #fff; padding: 25px 30px; border-radius: 10px; box-shadow: 0 5px 15px rgba(0,0,0,0.1); }
    .header { text-align: center; margin-bottom: 20px; }
    .header img { max-width: 120px; max-height: 60px; margin-bottom: 10px; }
    .header h1 { font-size: 22px; margin: 0; font-weight: bold; color: #222; }
    .header h2 { font-size: 16px; margin-top: 5px; color: #666; }
    .company-info { font-size: 13px; color: #555; margin-bottom: 10px; }
    .txn-info, .customer-info { display: flex; justify-content: space-between; margin-bottom: 15px; font-size: 14px; }
    .customer-info div { width: 48%; }
    table { width: 100%; border-collapse: collapse; margin-bottom: 15px; }
    table th, table td { padding: 10px 8px; border-bottom: 1px solid #e0e0e0; text-align: left; font-size: 14px; }
    table th { background: #f1f1f1; font-weight: 600; }
    table td:last-child { text-align: right; }
    .total-row td { font-weight: bold; font-size: 15px; padding-top: 8px; }
    .grand-total td { font-weight: bold; font-size: 16px; border-top: 2px solid #333; padding-top: 12px; }
    .footer { text-align: center; font-size: 13px; color: #777; margin-top: 20px; }
    .footer p { margin: 5px 0; }
    @media print { body { background: #fff; } .receipt { box-shadow: none; border-radius: 0; padding: 0; } }
  </style>
</head>
<body onload="window.print()">
  <div class="receipt">
    <div class="header">
      <?php if(!empty($company_logo)): ?>
        <img src="<?= BASE_URL . htmlspecialchars($company_logo) ?>" alt="Logo">
      <?php endif; ?>
      <h1><?= htmlspecialchars($company_name) ?></h1>
      <?php if($company_address || $company_phone): ?>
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
        <strong>Customer Name:</strong><br><?= htmlspecialchars($sale['customer_name'] ?? 'Walk-in Customer') ?><br>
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
        <th>Total</th>
      </tr>
      <?php foreach($items as $i): 
        $line = $i['quantity'] * $i['selling_price']; ?>
        <tr>
          <td><?= htmlspecialchars($i['name']) ?></td>
          <td><?= $i['quantity'] ?> × ₦<?= number_format($i['selling_price'], 2) ?></td>
          <td>₦<?= number_format($line, 2) ?></td>
        </tr>
      <?php endforeach; ?>

      <tr class="total-row">
        <td colspan="2">Subtotal</td>
        <td>₦<?= number_format($subtotal, 2) ?></td>
      </tr>
      <tr class="total-row">
        <td colspan="2">Discount</td>
        <td>- ₦<?= number_format($discount, 2) ?></td>
      </tr>
      <tr class="grand-total">
        <td colspan="2">Grand Total</td>
        <td>₦<?= number_format($grand_total, 2) ?></td>
      </tr>
    </table>

    <div class="footer">
      <p>Thank you for your purchase!</p>
      <p>Visit us again!</p>
    </div>
  </div>
</body>
</html>
