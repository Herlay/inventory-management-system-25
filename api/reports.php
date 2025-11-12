<?php 
require_once __DIR__ . '/../core/helpers.php';
require_login(); 
require_role(['sales','admin']);

$pdo = db();
$type = $_GET['type'] ?? 'sales_by_date';

//  Get refunded quantity for a sale item
function getRefundedQty($sale_item_id) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(quantity),0) FROM refunds WHERE sale_item_id = ?");
    $stmt->execute([$sale_item_id]);
    return (int)$stmt->fetchColumn();
}

// ----- SALES BY DATE -----
if ($type === 'sales_by_date') {
    $from = $_GET['from'] ?? date('Y-m-01');
    $to   = $_GET['to'] ?? date('Y-m-d');
    $customerFilter = $_GET['customer'] ?? null;

    // Fetch sales with discount included
    $sql = "
        SELECT s.id AS sale_id,
               s.transaction_id,
               s.created_at AS sale_date,
               s.discount,
               p.name AS product_name,
               si.id AS sale_item_id,
               si.quantity AS quantity_sold,
               p.cost_price,
               si.selling_price,
               s.customer_name,
               s.customer_phone,
               COALESCE(u.username, s.user_id) AS sold_by
        FROM sale_items si
        JOIN sales s ON si.sale_id = s.id
        JOIN products p ON si.product_id = p.id
        LEFT JOIN users u ON s.user_id = u.id
        WHERE DATE(s.created_at) BETWEEN ? AND ?
    ";
    $params = [$from, $to];
    if ($customerFilter) { $sql .= " AND s.customer_name = ?"; $params[] = $customerFilter; }
    $sql .= " ORDER BY s.created_at DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $totalCost = $totalSales = $totalProfit = $totalUnits = 0;
    $productSales = [];

    foreach ($rows as $r) {
        $refunded = getRefundedQty($r['sale_item_id']);
        $netQty = max(0, $r['quantity_sold'] - $refunded);

        // Calculate discounted price per product
        $discountedPrice = $r['discount'] > 0 
            ? max(0, $r['selling_price'] - $r['discount'])
            : $r['selling_price'];

        $profit = ($discountedPrice - $r['cost_price']) * $netQty;
        $totalCost += $r['cost_price'] * $netQty;
        $totalSales += $discountedPrice * $netQty;
        $totalProfit += $profit;
        $totalUnits += $netQty;

        if (!isset($productSales[$r['product_name']])) $productSales[$r['product_name']] = 0;
        $productSales[$r['product_name']] += $netQty;
    }

    arsort($productSales);
    $topProducts = array_slice($productSales, 0, 5, true);

    echo "<section class='sales-summary'>";
    echo "<div class='summary-card summary-total-units'><h4>Total Units Sold</h4><p>$totalUnits</p></div>";
    echo "<div class='summary-card summary-total-sales'><h4>Total Sales</h4><p>₦" . number_format($totalSales, 2) . "</p></div>";
    echo "<div class='summary-card summary-total-cost'><h4>Total Cost</h4><p>₦" . number_format($totalCost, 2) . "</p></div>";
    echo "<div class='summary-card summary-total-profit'><h4>Total Profit</h4><p>₦" . number_format($totalProfit, 2) . "</p></div>";
    echo "</section>";

    if (!empty($topProducts)) {
        echo "<div class='card p mt'><h1>Top Products Sold</h1><ul class='top-products'>";
        foreach ($topProducts as $product => $qty) {
            echo "<li><span>" . sanitize($product) . "</span><span>$qty units</span></li>";
        }
        echo "</ul></div>";
    }

    // --- UPDATED TABLE WITH REFUNDED QTY ---
    echo "<h3>Sales from " . sanitize($from) . " to " . sanitize($to) . "</h3>";
    echo "<table class='table' style='border-collapse: collapse; width: 100%;'>
            <thead>
              <tr style='background: #f8f9fa;'>
                <th>#</th>
                <th>Transaction ID</th>
                <th>Sale Date</th>
                <th>Product Name</th>
                <th>Qty</th>
                <th>Cost Price</th>
                <th>Selling Price</th>
                <th>Profit</th>
                <th>Customer Name</th>
                <th>Customer Phone</th>
                <th>Sold By</th>
                <th>Refunded Qty</th>
              </tr>
            </thead>
            <tbody>";

    if ($rows) {
        $sn = 1;
        foreach ($rows as $r) {
            $refunded = getRefundedQty($r['sale_item_id']);
            $netQty = max(0, $r['quantity_sold'] - $refunded);
            $discountedPrice = $r['discount'] > 0 ? max(0, $r['selling_price'] - $r['discount']) : $r['selling_price'];
            $profit = ($discountedPrice - $r['cost_price']) * $netQty;
            $soldBy = $r['sold_by'] ?: 'Unknown User';

            $rowStyle = $refunded > 0 ? "style='background:#fff3cd;'" : "";

            echo "<tr $rowStyle>
                    <td>" . $sn++ . "</td>
                    <td>" . sanitize($r['transaction_id']) . "</td>
                    <td>" . sanitize(date('Y-m-d H:i', strtotime($r['sale_date']))) . "</td>
                    <td>" . sanitize($r['product_name']) . "</td>
                    <td style='text-align:center;'>" . $netQty . "</td>
                    <td style='text-align:right;'>₦" . number_format($r['cost_price'], 2) . "</td>
                    <td style='text-align:right;'>₦" . number_format($discountedPrice, 2) . "</td>
                    <td style='text-align:right;'>₦" . number_format($profit, 2) . "</td>
                    <td>" . sanitize($r['customer_name']) . "</td>
                    <td>" . sanitize($r['customer_phone']) . "</td>
                    <td>" . sanitize($soldBy) . "</td>
                    <td style='text-align:center;'>" . $refunded . "</td>
                  </tr>";
        }

        echo "<tr style='font-weight:bold; background:#e9ecef;'>
                <td colspan='5' style='text-align:center;'>TOTAL</td>
                <td style='text-align:right;'>Total Cost Price <br />₦" . number_format($totalCost, 2) . "</td>
                <td style='text-align:right;'>Total Sales Price <br />₦" . number_format($totalSales, 2) . "</td>
                <td style='text-align:right;'>Total Profit Made <br />₦" . number_format($totalProfit, 2) . "</td>
                <td colspan='3'></td>
                <td style='text-align:center;'>Number of Items Returned <br />" . array_sum(array_map(fn($r) => getRefundedQty($r['sale_item_id']), $rows)) . "</td>
              </tr>";
    } else {
        echo "<tr class='no-products-row'><td colspan='12' style='text-align:center; font-weight: bolder; color: red;'>No sales data available for this period</td></tr>";
    }

    echo "</tbody></table>";
    echo "<a class='btn btn-success mt-2' href='" . BASE_URL . "api/reports.php?type=export_sales_csv&from=$from&to=$to'>Export CSV</a>";
    exit;
}


// ----- SALES BY TRANSACTION REPORT -----
if ($type === 'sales_search') {
    $query = $_GET['query'] ?? '';
    if (!$query) { 
        echo "<p style='color:black; text-align:center;'>Please enter Transaction ID, Name, or Phone number.</p>"; 
        exit; 
    }

    $stmt = $pdo->prepare("
        SELECT si.id AS item_id,
               s.transaction_id,
               s.created_at AS sale_date,
               s.payment_method,
               s.discount,
               p.name AS product_name,
               si.quantity AS quantity_sold,
               si.selling_price,
               s.customer_name,
               s.customer_phone,
               COALESCE(u.username, s.user_id) AS sold_by
        FROM sale_items si
        JOIN sales s ON si.sale_id = s.id
        JOIN products p ON si.product_id = p.id
        LEFT JOIN users u ON s.user_id = u.id
        WHERE s.transaction_id = :tid
           OR s.customer_name LIKE :like
           OR s.customer_phone LIKE :like
        ORDER BY s.created_at ASC
    ");
    $stmt->execute([
        ':tid' => $query,
        ':like' => "%$query%"
    ]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (!$rows) { 
        echo "<p style='text-align:center; font-weight: bolder; color: red;'>No sales found matching your search.</p>"; 
        exit; 
    }

    // Customer details (first row)
    $first = $rows[0];
    echo "<div id='receipt' style='max-width:700px; margin:auto; font-family: Arial, sans-serif;'>";
    echo "<div style='margin-bottom:15px; color:black; padding:10px; border:1px solid #ccc; border-radius:5px;'>";
    echo "<h3>Store</h3><h4>Transaction Receipt</h4>";
    echo "<p><strong>Transaction ID:</strong> " . sanitize($first['transaction_id']) . "</p>";
    echo "<p><strong>Customer:</strong> " . sanitize($first['customer_name']) . " (" . sanitize($first['customer_phone']) . ")</p>";
    echo "<p><strong>Date:</strong> " . sanitize(date('Y-m-d H:i', strtotime($first['sale_date']))) . "</p>";
    echo "<p><strong>Payment Method:</strong> " . sanitize($first['payment_method']) . "</p>";
    echo "<p><strong>Sold By:</strong> " . sanitize($first['sold_by']) . "</p>";
    echo "</div>";

    echo "<table class='table' style='border-collapse: collapse; width:100%;'>";
    echo "<thead><tr style='background:#f8f9fa;'>
            <th>#</th>
            <th>Sale Date</th>
            <th>Product Sold</th>
            <th style='text-align:right;'>Selling Price</th>
            <th style='text-align:right;'>Total</th>
            <th>Action</th>
          </tr></thead><tbody>";

    $sn = 1; 
    $grandTotal = 0;
    foreach ($rows as $r) {
        $refunded = getRefundedQty($r['item_id']);
        $netQty = max(0, $r['quantity_sold'] - $refunded);
        $lineTotal = $netQty * $r['selling_price']; 
        $grandTotal += $lineTotal;

        echo "<tr style='border-bottom:1px solid #ddd;'>";
        echo "<td>" . $sn++ . "</td>";
        echo "<td>" . sanitize(date('Y-m-d H:i', strtotime($r['sale_date']))) . "</td>";
        echo "<td>" . sanitize($r['product_name']) . " (x" . $netQty . ")</td>";
        echo "<td style='text-align:right;'>₦" . number_format($r['selling_price'], 2) . "</td>";
        echo "<td style='text-align:right;'>₦" . number_format($lineTotal, 2) . "</td>";
        echo "<td style='text-align:center;'>";
        if ($netQty > 0) {
            echo "<button onclick='openRefundModal(" . $r['item_id'] . ")' class='btn btn-danger btn-sm'>Refund</button>";
        } else {
            echo "<span style='color:gray;'>Refunded</span>";
        }
        echo "</td></tr>";
    }

    // Calculate discount and final total
    $discount = isset($first['discount']) ? (float)$first['discount'] : 0;
    $finalTotal = $grandTotal - $discount;

    // Show totals with discount
    echo "<tr style='font-weight:bold; background:#f8f9fa;'>
            <td colspan='4' style='text-align:center;'>Subtotal</td>
            <td style='text-align:right;'>₦" . number_format($grandTotal, 2) . "</td>
            <td></td>
          </tr>";

    echo "<tr style='font-weight:bold; background:#f8f9fa;'>
            <td colspan='4' style='text-align:center;'>Discount</td>
            <td style='text-align:right;'>₦" . number_format($discount, 2) . "</td>
            <td></td>
          </tr>";

    echo "<tr style='font-weight:bold; background:#e9ecef;'>
            <td colspan='4' style='text-align:center;'>Total After Discount</td>
            <td style='text-align:right;'>₦" . number_format($finalTotal, 2) . "</td>
            <td></td>
          </tr>";

    echo "</tbody></table></div>";

    exit;
}


// ----- REFUND API -----
if ($type === 'refund') {
    header('Content-Type: application/json');
    $data = json_decode(file_get_contents('php://input'), true);

    $item_id = $data['item_id'] ?? 0;
    $quantity = $data['quantity'] ?? 0;

    if (!$item_id || !$quantity) { 
        echo json_encode(['success'=>false, 'message'=>'Invalid request']); 
        exit; 
    }

    try {
        $pdo->beginTransaction();

        // Fetch sale item
        $stmt = $pdo->prepare("SELECT product_id, quantity AS sold_qty FROM sale_items WHERE id = ? FOR UPDATE");
        $stmt->execute([$item_id]);
        $item = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$item) throw new Exception('Sale item not found');

        // Check refunded quantity
        $stmt = $pdo->prepare("SELECT COALESCE(SUM(quantity),0) FROM refunds WHERE sale_item_id = ?");
        $stmt->execute([$item_id]);
        $refundedQty = (int)$stmt->fetchColumn();

        if ($quantity > ($item['sold_qty'] - $refundedQty)) throw new Exception('Refund quantity exceeds available quantity');

        // Insert refund
        $stmt = $pdo->prepare("INSERT INTO refunds (sale_item_id, quantity) VALUES (?, ?)");
        $stmt->execute([$item_id, $quantity]);

        // Update product stock
        $stmt = $pdo->prepare("UPDATE products SET quantity = quantity + ? WHERE id = ?");
        $stmt->execute([$quantity, $item['product_id']]);

        $pdo->commit();
        echo json_encode(['success'=>true, 'message'=>'Refund processed successfully']);
    } catch (Exception $e) {
        $pdo->rollBack();
        echo json_encode(['success'=>false, 'message'=>$e->getMessage()]);
    }
    exit;
}
// ====== LOW STOCK REPORT ======
if ($type === 'low_stock') {
    $stmt = $pdo->prepare("SELECT id, name, quantity FROM products WHERE quantity < 5 ORDER BY quantity ASC");
    $stmt->execute();
    $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

    if (!$products) {
        echo "<p style='font-weight: bolder;'>No low stock products found.</p>";
        exit;
    }

    echo "<table class='table' style='border-collapse: collapse; width: 100%;'>
            <thead>
              <tr style='background: #f8f9fa;'>
                <th>#</th>
                <th>Product Name</th>
                <th>Quantity Left</th>
              </tr>
            </thead>
            <tbody>";

    $sn = 1;
    foreach ($products as $p) {
        $highlight = $p['quantity'] <= 2 ? "style='color:red; font-weight:bold;'" : "";
        echo "<tr $highlight>
                <td>".$sn++."</td>
                <td>".sanitize($p['name'])."</td>
                <td style='text-align:center;'>".$p['quantity']."</td>
              </tr>";
    }

    echo "</tbody></table>";
    exit;
}

