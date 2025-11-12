<?php 
require_once __DIR__ . '/../core/helpers.php';
require_login();
require_role(['sales','admin']);

$pdo = db();

// Get search term
$searchTerm = trim($_GET['search'] ?? '');

if ($searchTerm) {
    // Search by transaction ID, customer name, or phone
    $stmt = $pdo->prepare("
        SELECT * FROM credit_sales 
        WHERE 
            CONCAT('CRD-PAY-', DATE_FORMAT(created_at, '%y%m%d'), '-0', id) LIKE ? 
            OR customer_name LIKE ? 
            OR customer_phone LIKE ?
        ORDER BY created_at DESC
    ");
    $like = "%$searchTerm%";
    $stmt->execute([$like, $like, $like]);
    $credits = $stmt->fetchAll(PDO::FETCH_ASSOC);
} else {
    // Default: fetch all
    $credits = $pdo->query("SELECT * FROM credit_sales ORDER BY created_at DESC")->fetchAll(PDO::FETCH_ASSOC);
}

// Process each credit record
foreach ($credits as &$credit) {
    // Items
    $stmt = $pdo->prepare("SELECT product_name, quantity, unit_price, total FROM credit_sale_items WHERE credit_id=?");
    $stmt->execute([$credit['id']]);
    $credit['items'] = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Payments
    $stmt2 = $pdo->prepare("SELECT SUM(paid_amount) as total_paid FROM credit_payments WHERE credit_id=?");
    $stmt2->execute([$credit['id']]);
    $payment = $stmt2->fetch(PDO::FETCH_ASSOC);
    $credit['amount_paid'] = $payment['total_paid'] ?? 0;
    $credit['balance'] = $credit['total_amount'] - $credit['amount_paid'];

    // Status
    if ($credit['amount_paid'] <= 0) {
        $credit['status'] = 'not_paid';
    } elseif ($credit['amount_paid'] < $credit['total_amount']) {
        $credit['status'] = 'partial';
    } else {
        $credit['status'] = 'paid';
    }

    // Transaction ID
    $credit['txn_id'] = 'CRD-PAY-' . date('ymd', strtotime($credit['created_at'])) . '-0' . $credit['id'];
}

// Split into debtors and fully paid
$debtors = array_filter($credits, fn($c) => $c['status'] !== 'paid');
$paid    = array_filter($credits, fn($c) => $c['status'] === 'paid');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Credit Management</title>

<link rel="stylesheet" href="../public/css/styles.css">
<link rel="stylesheet" href="../public/css/products.css">

<style>
/* Your existing styles unchanged */
body { font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif; color: #333; }
.table { width: 100%; border-collapse: collapse; margin-top: 15px; font-size: 14px; background: #fff; box-shadow: 0 1px 3px rgba(0,0,0,0.1); border-radius: 6px; overflow: hidden; }
.table thead { background: #2c3e50; color: #fff; }
.table th, .table td { padding: 5px 10px; text-align: left; vertical-align: top; border-bottom: 1px solid #eaeaea; }
.table tbody tr:nth-child(even) { background: #f9f9f9; }
.table tbody tr:hover { background: #f1f7fd; }
.scrollable-list { max-height: 120px; overflow-y: auto; }
.scrollable-list p { margin: 3px 0; font-size: 13px; }
.status-badge { padding: 4px 10px; border-radius: 4px; font-weight: 600; text-transform: capitalize; font-size: 13px; }
.not_paid { color: #e74c3c; font-weight: bolder; font-size: 15px;}
.partial  { color: #f39c12; font-weight: bolder; font-size: 15px;}
.paid     { color: #27ae60; font-weight: bolder; font-size: 15px;}
.btn { padding: 6px 12px; font-size: 13px; border: none; border-radius: 4px; cursor: pointer; margin: 2px; }
.btn:hover { opacity: 0.9; }
.btn.primary { background: #091b27ff; color: #fff; }
.btn.danger { background: #e74c3c; color: #fff; }
.btn.success { background: #27ae60; color: #fff; }
#searchCredits { width: 320px; padding: 8px 10px; border: 1px solid #ccc; border-radius: 4px; margin-bottom: 12px; font-size: 14px; }
.modal { display: none; position: fixed; top:0; left:0; width:100%; height:100%; background: rgba(0,0,0,0.5); justify-content: center; align-items: center; z-index:1000; }
.modal-content { background: #fff; padding: 20px; border-radius: 8px; width: 340px; box-shadow: 0 2px 12px rgba(0,0,0,0.3); }
.modal-content h3 { margin-top: 0; font-size: 18px; }
.modal-content label { font-weight: 600; font-size: 14px; display: block; margin-bottom: 6px; }
.modal-content input, .modal-content select { width: 100%; padding: 8px; margin: 8px 0 14px 0; border: 1px solid #ccc; border-radius: 4px; font-size: 14px; }
.modal-actions { text-align: right; }
.modal-actions button { margin-left: 5px; }
.balance-info { background: #f4f6f9; padding: 8px 10px; border-radius: 4px; margin-bottom: 12px; font-weight: 600; }
#modalMessage { display:none; margin-bottom:10px; padding:8px; border-radius:4px; font-size:13px; }
</style>
</head>
<body>
<?php include __DIR__ . '/../partials/header.php'; ?>
<div class="layout">
<?php include __DIR__ . '/../partials/sidebar.php'; ?>

<main class="content">
<div class="content-header">
    <h2>Credit Management</h2>
</div>

<!-- Search form -->
<form method="GET" style="margin-bottom:12px;">
    <input type="text" id="searchCredits" name="search" 
           placeholder="Search by Transaction ID, Customer Name, or Phone" 
           value="<?= htmlspecialchars($searchTerm) ?>">
    <button type="submit" class="btn primary">Search</button>
    <?php if($searchTerm): ?>
        <a href="credit_management.php" class="btn danger">Reset</a>
    <?php endif; ?>
</form>

<!-- Debtors Table -->
<h3>Debtors (Unpaid & Partial)</h3>
<table class="table">
<thead>
<tr>
    <th>S/N</th>
    <th>Transaction ID</th>
    <th>Customer</th>
    <th>Phone</th>
    <th>Products</th>
    <th>Total</th>
    <th>Paid</th>
    <th>Balance</th>
    <th>Status</th>
    <th>Actions</th>
</tr>
</thead>
<tbody>
<?php $sn = 1; foreach($debtors as $c): ?>
<tr>
    <td><?= $sn++ ?></td>
    <td><?= $c['txn_id'] ?></td>
    <td><?= htmlspecialchars($c['customer_name']) ?></td>
    <td><?= htmlspecialchars($c['customer_phone']) ?></td>
    <td class="scrollable-list">
        <?php foreach($c['items'] as $item): ?>
            <p><?= htmlspecialchars($item['product_name']) ?> (<?= $item['quantity'] ?> × ₦<?= number_format($item['unit_price'],2) ?> = ₦<?= number_format($item['total'],2) ?>)</p>
        <?php endforeach; ?>
    </td>
    <td>₦<?= number_format($c['total_amount'],2) ?></td>
    <td>₦<?= number_format($c['amount_paid'],2) ?></td>
    <td>₦<?= number_format($c['balance'],2) ?></td>
    <td style="text-align:center;"><span class="status-badge <?= $c['status'] ?>"><?= str_replace('_',' ',$c['status']) ?></span></td>
    <td>
        <button class="btn primary" onclick="openPaymentModal(<?= $c['id'] ?>, <?= $c['balance'] ?>)">Pay</button>
        <button class="btn success" onclick="window.open('credit_payment_receipt.php?credit_id=<?= $c['id'] ?>','_blank','width=400,height=600')">Receipt</button>
    </td>
</tr>
<?php endforeach; ?>
</tbody>
</table>

<!-- Fully Paid Table -->
<h3>Fully Paid Customers</h3>
<table class="table">
<thead>
<tr>
    <th>S/N</th>
    <th>Transaction ID</th>
    <th>Customer</th>
    <th>Phone</th>
    <th>Products</th>
    <th>Total</th>
    <th>Paid</th>
    <th>Balance</th>
    <th>Status</th>
    <th>Actions</th>
</tr>
</thead>
<tbody>
<?php $sn = 1; foreach($paid as $c): ?>
<tr>
    <td><?= $sn++ ?></td>
    <td><?= $c['txn_id'] ?></td>
    <td><?= htmlspecialchars($c['customer_name']) ?></td>
    <td><?= htmlspecialchars($c['customer_phone']) ?></td>
    <td class="scrollable-list">
        <?php foreach($c['items'] as $item): ?>
            <p><?= htmlspecialchars($item['product_name']) ?> (<?= $item['quantity'] ?> × ₦<?= number_format($item['unit_price'],2) ?> = ₦<?= number_format($item['total'],2) ?>)</p>
        <?php endforeach; ?>
    </td>
    <td>₦<?= number_format($c['total_amount'],2) ?></td>
    <td>₦<?= number_format($c['amount_paid'],2) ?></td>
    <td>₦<?= number_format($c['balance'],2) ?></td>
    <td style="text-align:center;"><span class="status-badge <?= $c['status'] ?>"><?= str_replace('_',' ',$c['status']) ?></span></td>
    <td>
        <button class="btn success" onclick="window.open('credit_payment_receipt.php?credit_id=<?= $c['id'] ?>','_blank','width=400,height=600')">Receipt</button>
    </td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
<!-- Payment Modal -->
<div class="modal" id="paymentModal">
  <div class="modal-content">
      <h3>Record Payment</h3>
      <input type="hidden" id="modalCreditId">
      <div id="modalBalance" class="balance-info" style="color: red; font-weight: bolder;"></div>

      <div id="modalMessage"></div>

      <label>Payment Amount:</label>
      <input type="number" id="modalAmount" min="1">
      <label>Payment Method:</label>
      <select id="modalMethod">
          <option value="Cash">Cash</option>
          <option value="Bank Transfer">Bank Transfer</option>
          <option value="Other">Other</option>
      </select>
      <div class="modal-actions">
          <button class="btn primary" onclick="recordPayment()">Submit</button>
          <button class="btn danger" onclick="closePaymentModal()">Cancel</button>
      </div>
  </div>
</div>
</main>
</div>

<script>
function openPaymentModal(id, balance){
    document.getElementById('modalCreditId').value = id;
    document.getElementById('modalBalance').innerText = "Outstanding Balance: ₦" + balance.toLocaleString();
    document.getElementById('modalAmount').value = "";
    document.getElementById('modalMessage').style.display = "none";
    document.getElementById('paymentModal').style.display = 'flex';
}
function closePaymentModal(){
    document.getElementById('paymentModal').style.display = 'none';
}

async function recordPayment(){
    const credit_id = document.getElementById('modalCreditId').value;
    const amount = parseFloat(document.getElementById('modalAmount').value);
    const method = document.getElementById('modalMethod').value;
    const msgBox = document.getElementById('modalMessage');

    if(amount <= 0 || isNaN(amount)){ 
        msgBox.style.display = 'block';
        msgBox.style.background = '#f8d7da';
        msgBox.style.color = '#721c24';
        msgBox.innerText = "❌ Enter a valid amount.";
        return;
    }

    try {
        const res = await fetch('record_credit_payment.php', {
            method:'POST',
            headers:{'Content-Type':'application/json'},
            body: JSON.stringify({credit_id, amount, method})
        });
        const data = await res.json();

        if(data.success){
            msgBox.style.display = 'block';
            msgBox.style.background = '#d4edda';
            msgBox.style.color = '#155724';
            msgBox.innerText = "✅ Payment recorded successfully!";
            setTimeout(()=> location.reload(), 1200);
        }else{
            msgBox.style.display = 'block';
            msgBox.style.background = '#f8d7da';
            msgBox.style.color = '#721c24';
            msgBox.innerText = "❌ " + data.message;
        }
    } catch(err){
        msgBox.style.display = 'block';
        msgBox.style.background = '#f8d7da';
        msgBox.style.color = '#721c24';
        msgBox.innerText = "❌ Network/Server error: "+err;
    }
}
</script>
</body>
</html>
