<?php
require_once __DIR__ . '/../core/helpers.php';
require_once __DIR__ . '/../core/db.php';

require_login();
require_role(['admin','sales']);

$pdo = db();
$message = "";

// Handle form submission (add deposit)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add'])) {
    $name   = trim($_POST['customer_name'] ?? '');
    $phone  = trim($_POST['phone'] ?? '');
    $amount = (float) ($_POST['deposit_amount'] ?? 0);
    $method = trim($_POST['payment_method'] ?? '');
    $notes  = trim($_POST['notes'] ?? '');

    if (!empty($name) && $amount > 0) {
        $stmt = $pdo->prepare("
            INSERT INTO deposits (customer_name, phone, deposit_amount, payment_method, notes)
            VALUES (?,?,?,?,?)
        ");
        $stmt->execute([$name, $phone, $amount, $method, $notes]);

        header("Location: deposits.php?success=1");
        exit;
    }
}

// Handle delete
if (isset($_GET['delete'])) {
    $id = (int) $_GET['delete'];
    if ($id > 0) {
        $stmt = $pdo->prepare("DELETE FROM deposits WHERE id=?");
        $stmt->execute([$id]);
        header("Location: deposits.php?deleted=1");
        exit;
    }
}

// Messages
if (isset($_GET['success'])) {
    $message = "Deposit added successfully!";
}
if (isset($_GET['deleted'])) {
    $message = "Deposit deleted successfully!";
}

// Fetch deposits
$deposits = $pdo->query("SELECT * FROM deposits ORDER BY deposit_date DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Customer Deposits</title>

  <!-- CSS -->
  <link rel="stylesheet" href="<?php echo BASE_URL; ?>public/css/styles.css">
  <link rel="stylesheet" href="<?php echo BASE_URL; ?>public/css/deposits.css">

  <style>
    .msg {
        background: #dff0d8;
        color: #3c763d;
        padding: 12px;
        margin-bottom: 20px;
        border: 1px solid #d6e9c6;
        border-radius: 6px;
        font-weight: bold;
    }
    .form-container {
        background: #fff;
        padding: 20px;
        margin-bottom: 25px;
        border-radius: 8px;
        box-shadow: 0 2px 6px rgba(0,0,0,0.1);
        color: rgba(31,41,55,.9);
    }
    .form-container label {
        font-weight: bold;
        display: block;
        margin-top: 10px;
    }
    .form-container input,
    .form-container select,
    .form-container textarea,
    .form-container button {
        width: 100%;
        padding: 8px;
        margin-top: 5px;
        border-radius: 5px;
        border: 1px solid #ccc;
    }
    .form-container button {
        background: red;
        color: white;
        border: none;
        font-weight: bold;
        cursor: pointer;
        margin-top: 15px;
    }
    .form-container button:hover {
        background: rgba(185, 54, 54, 1);
        transition: .2s ease;
    }
    .table {
        width: 100%;
        border-collapse: collapse;
        background: #fff;
        border-radius: 8px;
        overflow: hidden;
        box-shadow: 0 2px 6px rgba(0,0,0,0.1);
        color: rgba(31,41,55,.9);
    }
    .table th, .table td {
        padding: 12px;
        text-align: left;
    }
    .table th {
        background: #007bff;
        color: white;
    }
    .table tr:nth-child(even) {
        background: #f9f9f9;
    }
    .table tr:hover {
        background: #f1f1f1;
    }
    .delete-btn {
        background-color: red;
        padding: 1px 20px;
        color: white;
        border-radius: 5px;
        text-decoration: none;
        font-weight: bold;
    }
    .delete-btn:hover {
       background-color: #dd1e1eff;
    }
  </style>
</head>
<body>
  <?php include __DIR__ . '/../partials/header.php'; ?>
  <div class="layout">
    <?php include __DIR__ . '/../partials/sidebar.php'; ?>

    <main class="content">
      <div class="content-header">
        <h2>Customer Deposits</h2>
      </div>

      <?php if ($message): ?>
        <div class="msg"><?= htmlspecialchars($message) ?></div>
      <?php endif; ?>

      <!-- Deposit Form -->
      <div class="form-container">
        <form method="POST">
            <input type="hidden" name="add" value="1">

            <label>Customer Name:</label>
            <input type="text" name="customer_name" required>

            <label>Phone:</label>
            <input type="text" name="phone">

            <label>Deposit Amount:</label>
            <input type="number" step="0.01" name="deposit_amount" required>

            <label>Payment Method:</label>
            <select name="payment_method">
                <option value="Cash">Cash</option>
                <option value="Bank Transfer">Bank Transfer</option>
                <option value="Card">Card</option>
            </select>

            <label>Purpose:</label>
            <input type="text" name="notes" maxlength="255">

            <button type="submit" style="background-color: #374151;">Add Deposit</button>
        </form>
      </div>

      <!-- Deposit List -->
      <h3>Deposits List</h3>
      <table class="table">
        <thead>
          <tr>
            <th>Name</th>
            <th>Phone</th>
            <th>Amount</th>
            <th>Method</th>
            <th>Date</th>
            <th>Purpose</th>
            <th>Created At</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($deposits as $d): ?>
          <tr>
            <td><?= htmlspecialchars($d['customer_name']) ?></td>
            <td><?= htmlspecialchars($d['phone']) ?></td>
            <td><?= number_format($d['deposit_amount'], 2) ?></td>
            <td><?= htmlspecialchars($d['payment_method']) ?></td>
            <td><?= htmlspecialchars($d['deposit_date']) ?></td>
            <td><?= htmlspecialchars($d['notes']) ?></td>
            <td><?= htmlspecialchars($d['created_at']) ?></td>
            <td>
              <a class="delete-btn" href="?delete=<?= $d['id'] ?>" onclick="return confirm('Delete this deposit?')">Delete</a>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </main>
  </div>
</body>
</html>
