<?php
require_once __DIR__ . '/../core/helpers.php';
require_login();
require_role(['sales','admin']);

$pdo = db();
$credit_id = isset($_GET['credit_id']) ? (int)$_GET['credit_id'] : 0;

if ($credit_id <= 0) die("Invalid credit ID.");

// Fetch credit sale info
$stmt = $pdo->prepare("SELECT * FROM credit_sales WHERE id=?");
$stmt->execute([$credit_id]);
$credit = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$credit) die("Credit sale not found.");

// Generate Transaction ID: CRD-PAY-yymmdd-0<ID>
$txn_id = 'CRD-PAY-' . date('ymd', strtotime($credit['created_at'])) . '-0' . $credit['id'];

// Fetch items
$stmt = $pdo->prepare("SELECT product_name, quantity, unit_price, total FROM credit_sale_items WHERE credit_id=?");
$stmt->execute([$credit_id]);
$items = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch payments
$stmt = $pdo->prepare("SELECT paid_amount, payment_method, payment_date FROM credit_payments WHERE credit_id=? ORDER BY payment_date ASC");
$stmt->execute([$credit_id]);
$payments = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate balance
$paid_total = $credit['amount_paid'] ?? 0;
$balance = $credit['total_amount'] - $paid_total;

// Company settings
$settings = get_settings();
$company_name = $settings['company_name'] ?? 'My Store';
$company_logo = $settings['company_logo'] ?? '';
$company_address = $settings['company_address'] ?? '';
$company_phone = $settings['company_phone'] ?? '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Credit Payment Receipt</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"/>
<style>
body { font-family: 'Helvetica', 'Arial', sans-serif; max-width: 500px; margin:0 auto; padding:20px; color:#333; background:#f9f9f9; }
.receipt { background:#fff; padding:25px 30px; color:black; border-radius:10px; box-shadow:0 5px 15px rgba(0,0,0,0.1); }
.header { text-align:center; margin-bottom:20px; }
.header img { max-width:120px; max-height:60px; margin-bottom:10px; }
.header h1 { font-size:22px; margin:0; font-weight:bold; color:#222; }
.header h2 { font-size:14px; margin:3px 0 0 0; color:#666; font-weight:normal; }
.company-info { font-size:13px; color:#555; margin-bottom:10px; }
.txn-info, .customer-info { display:flex; justify-content:space-between; margin-bottom:15px; font-size:14px; flex-wrap:wrap; gap:10px; }
.customer-info div { flex:1 1 48%; }
table { width:100%; border-collapse:collapse; margin-bottom:15px; }
table th, table td { padding:10px 8px; border-bottom:1px solid #e0e0e0; text-align:left; font-size:14px; }
table th { background:#f1f1f1; font-weight:600; }
table td:last-child { text-align:right; }
.total-row td { font-weight:bold; font-size:16px; border-top:2px solid #333; padding-top:12px; }
.footer { text-align:center; font-size:13px; color:#777; margin-top:20px; }
.footer p { margin:5px 0; }
@media print { body { background:#fff; } .receipt { box-shadow:none; border-radius:0; padding:0; } }
</style>
</head>
<body onload="window.print()">
<div class="receipt">
    <div class="header">
      <?php if(!empty($company_logo)): ?>
        <img src="<?= BASE_URL . htmlspecialchars($company_logo) ?>" alt="Logo">
      <?php endif; ?>
      <h1 style="font-weight:bolder; color:black;"><?= htmlspecialchars($company_name) ?></h1>
      <?php if($company_address || $company_phone): ?>
        <div class="company-info" style="font-weight:bolder; color:black;">
          <?php if($company_address): ?><i class="fas fa-map-marker-alt"></i> <?= htmlspecialchars($company_address) ?><?php endif; ?>
          <?= $company_address && $company_phone ? ' | ' : '' ?>
          <?php if($company_phone): ?><i class="fas fa-phone"></i> <?= htmlspecialchars($company_phone) ?><?php endif; ?>
        </div>
      <?php endif; ?>
      <h2 style="font-weight:bolder; font-size:20px; color:black;">Credit Payment Receipt</h2>
    </div>

    <div class="txn-info customer-info">
      <div>
        <strong>Transaction ID:</strong><br><?= htmlspecialchars($txn_id) ?>
      </div>
      <div>
        <strong>Customer Name:</strong><br><?= htmlspecialchars($credit['customer_name']) ?>
      </div>
      <div>
        <strong>Phone:</strong><br><?= htmlspecialchars($credit['customer_phone']) ?>
      </div>
      <div>
        <strong>Date:</strong><br><?= date("d M Y H:i", strtotime($credit['created_at'])) ?>
      </div>
    </div>

    <!-- Items Table -->
    <table>
      <tr>
        <th>S/N</th>
        <th>Product</th>
        <th>Qty × Price</th>
        <th>Total</th>
      </tr>
      <?php foreach($items as $i => $item): ?>
      <tr>
        <td><?= $i+1 ?></td>
        <td><?= htmlspecialchars($item['product_name']) ?></td>
        <td><?= $item['quantity'] ?> × ₦<?= number_format($item['unit_price'],2) ?></td>
        <td>₦<?= number_format($item['total'],2) ?></td>
      </tr>
      <?php endforeach; ?>
      <tr class="total-row">
        <td colspan="3">TOTAL</td>
        <td>₦<?= number_format($credit['total_amount'],2) ?></td>
      </tr>
    </table>

    <!-- Payments Table -->
    <h3 style="text-align:left; margin:10px 0;">Payments</h3>
    <table>
      <tr>
        <th>S/N</th>
        <th>Amount</th>
        <th>Method</th>
        <th>Date</th>
      </tr>
      <?php if($payments): ?>
        <?php foreach($payments as $i => $p): ?>
        <tr>
          <td><?= $i+1 ?></td>
          <td>₦<?= number_format($p['paid_amount'],2) ?></td>
          <td><?= htmlspecialchars($p['payment_method']) ?></td>
          <td><?= date("d M Y H:i", strtotime($p['payment_date'])) ?></td>
        </tr>
        <?php endforeach; ?>
      <?php else: ?>
        <tr><td colspan="4" style="text-align:center;">No payments yet</td></tr>
      <?php endif; ?>
      <tr class="total-row">
        <td colspan="3">Paid</td>
        <td>₦<?= number_format($paid_total,2) ?></td>
      </tr>
      <tr class="total-row">
        <td colspan="3">Balance</td>
        <td>₦<?= number_format($balance,2) ?></td>
      </tr>
    </table>

    <div class="footer" style="color:black;">
      <p>Thank you for your payment!</p>
      <p>Visit us again!</p>
    </div>
</div>
</body>
</html>
