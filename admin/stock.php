<?php
require_once __DIR__ . '/../core/helpers.php';
require_login(); 
require_role(['admin']);
$pdo = db();
$products = $pdo->query("SELECT id, name, quantity FROM products ORDER BY name")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Stock Management</title>

  <!-- CSS -->
  <link rel="stylesheet" href="<?php echo BASE_URL; ?>public/css/styles.css">
  <link rel="stylesheet" href="<?php echo BASE_URL; ?>public/css/stock.css">
  <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />

<style>
    .select2-container--default .select2-selection--single .select2-selection__rendered {
    color: black;
    font-weight: bold;
  }

  .select2-container--default .select2-results__option {
    color: black;
    font-weight: bold;
  }

  .select2-container--default .select2-results__option--highlighted {
    background-color: #0e1b2942;
    color: white;
  }
  </style>

  <!-- JS -->
  <script defer src="<?php echo BASE_URL; ?>public/js/app.js"></script>
</head>
<body>
  <?php include __DIR__ . '/../partials/header.php'; ?>
  <div class="layout">
    <?php include __DIR__ . '/../partials/sidebar.php'; ?>
    <main class="content">
      <div class="content-header">
        <h2>Stock Management (Increase or Decrease Products Quantity)</h2>
      </div>

      <!-- Stock Form Card -->
      <form class="stock-form" method="POST" action="<?php echo BASE_URL; ?>api/stock.php">
        <input type="hidden" name="csrf" value="<?php echo csrf_token(); ?>">
        <div class="form-grid">
          <div>
            <label>Product</label>
            <select id="productSelect" name="product_id" required>
              <option value="">-- Select --</option>
              <?php foreach ($products as $p): ?>
                <option value="<?php echo $p['id']; ?>">
                  <?php echo sanitize($p['name']); ?> (In stock: <?php echo (int)$p['quantity']; ?>)
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div>
            <label>Change Type</label>
            <select name="change_type" required>
              <option value="increase">Increase</option>
              <option value="decrease">Decrease</option>
            </select>
          </div>
          <div>
            <label>Quantity</label>
            <input type="number" name="quantity" min="1" required>
          </div>
        </div>
        <button class="btn primary mt-10">Apply</button>
      </form>

      <!-- Stock History Table -->
      <h3 class="mt">Stock History</h3>
      <div class="table-responsive">
        <table class="table">
          <thead>
            <tr>
              <th>Date</th>
              <th>Product</th>
              <th>Type</th>
              <th>Qty</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php
            $rows = $pdo->query("SELECT s.date, p.name, s.change_type, s.quantity_changed, s.id 
                                 FROM stock_log s 
                                 JOIN products p ON s.product_id=p.id 
                                 ORDER BY s.date DESC LIMIT 100")->fetchAll();
            if (!$rows) {
              echo '<tr class="no-products-row"><td colspan="5">No stock changes found</td></tr>';
            } else {
              foreach ($rows as $r) {
                echo "<tr>
                        <td>".sanitize($r['date'])."</td>
                        <td>".sanitize($r['name'])."</td>
                        <td>".sanitize($r['change_type'])."</td>
                        <td>".(int)$r['quantity_changed']."</td>
                        <td>
                          <button class='btn danger' onclick='deleteStock({$r['id']})'>Delete</button>
                        </td>
                      </tr>";
              }
            }
            ?>
          </tbody>
        </table>
      </div>
    </main>
  </div>

  <!-- jQuery + Select2 -->
  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

  <script>
    // Enable searchable dropdown
    $('#productSelect').select2({
      placeholder: "-- Select a Product --",
      width: '100%'
    });

    async function deleteStock(id){
      if(!confirm('Delete this stock record?')) return;
      const res = await fetch('<?php echo BASE_URL; ?>api/stock.php?id='+id, {method:'DELETE'});
      const data = await res.json();
      if(data.error) return alert(data.error);
      location.reload();
    }
  </script>
</body>
</html>
