<?php 
require_once __DIR__ . '/../core/helpers.php';
require_login(); 
require_role(['sales','admin']);

$pdo = db();

// Fetch products
$stmt = $pdo->query("SELECT id, name, selling_price, quantity FROM products ORDER BY name ASC");
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch unique customers from sales table
$custStmt = $pdo->query("
    SELECT 
        MIN(id) as id,
        customer_name as name,
        customer_phone as phone,
        customer_address as address
    FROM sales
    WHERE customer_name IS NOT NULL AND customer_name <> ''
    GROUP BY customer_name, customer_phone, customer_address
    ORDER BY customer_name ASC
    LIMIT 100
");
$customers = $custStmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Sales Dashboard</title>

<link rel="stylesheet" href="../public/css/styles.css">
<link rel="stylesheet" href="../public/css/sales.css">
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />

<style>
.sales-form label { display:block; margin-top:10px; color:black; }
#productSelect, #customerSelect { width:100%; color:black; }
.select2-container--default .select2-results__option[aria-selected] { color:black; font-weight:bolder; }
.select2-container--default .select2-results__option--highlighted { background-color:#0e1b2942; color:white; }
.checkout-table tbody tr:hover { background-color:#f0f0f0; }
.discount-box label{
  display: flex;
  flex-direction: column;
  margin: 10px 0 20px 0;
  color: red;
  font-weight: bolder;
}

.discount-box input
{
      font-weight: bolder;
    border: 2px solid red;
    width:100px;
}



</style>
</head>
<body class="sales-body">
<?php include __DIR__ . '/../partials/header.php'; ?>
<div class="layout">
<?php include __DIR__ . '/../partials/sidebar.php'; ?>
<main class="content">
    <h2>Sales</h2>

    <!-- Product Selection -->
    <div class="sales-form card">
        <label for="productSelect">Select Product:</label>
        <select id="productSelect" name="product_id">
            <option value="">-- Choose a Product --</option>
            <?php foreach($products as $p): ?>
                <option value="<?= $p['id'] ?>" <?= $p['quantity'] <= 0 ? 'disabled' : '' ?>>
                    <?= htmlspecialchars($p['name']) ?> <?= $p['quantity'] <= 0 ? '(Out of Stock)' : '' ?>
                </option>
            <?php endforeach; ?>
        </select>

        <label for="selling_price">Selling Price:</label>
        <input type="text" id="selling_price" name="selling_price" readonly>

        <label for="stock">Stock Available:</label>
        <input type="text" id="stock" name="stock" readonly>

        <label for="qty">Quantity:</label>
        <input type="number" id="qty" name="qty" min="1" value="1">

        <button class="btn primary" onclick="addToCart()">Add to Cart</button>
    </div>

    <!-- Cart Table -->
    <table class="checkout-table">
        <thead>
            <tr>
                <th>Product</th>
                <th>Unit Price</th>
                <th>Qty</th>
                <th>Total</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody id="cartBody"></tbody>
    </table>

    <div class="cart-total">Grand Total: ₦<span id="cartTotal">0.00</span></div>

    <!-- Checkout Section -->
    <h3>Checkout</h3>
    <div class="sales-form card">

      <!-- Discount -->
<div class="discount-box">
  <label for="discount" class="discount-label">Discount (₦)</label>
  <div class="discount-input-wrapper">
    <input 
      type="number" 
      id="discount" 
      name="discount" 
      step="0.01" 
      min="0" 
      value="0" 
      placeholder="0.00"
      class="discount-input"
    >
  </div>
</div>

        <label for="paymentMethod">Payment Method:</label>
        <select id="paymentMethod" name="payment_method">
            <option value="Cash">Cash</option>
            <option value="Transfer">Transfer</option>
            <option value="Card">Card</option>
        </select>

        <label for="customerSelect">Customer:</label>
        <select id="customerSelect" name="customer_name"></select>

        <label for="customerAddress">Customer Address (optional):</label>
        <input type="text" id="customerAddress" name="customer_address" placeholder="Enter customer address">

        <label for="customerPhone">Customer Phone (optional):</label>
        <input type="text" id="customerPhone" name="customer_phone" placeholder="Enter customer phone">
    </div>

    <button id="checkoutBtn" class="btn success w-100 mt" onclick="checkout()">Confirm Checkout</button>
</main>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<script>
let products = <?php echo json_encode($products ?? []); ?>;
let customers = <?php echo json_encode($customers ?? []); ?>;
let cart = [];

// Init product select
$('#productSelect').select2({ placeholder:"-- Choose a Product --", width:'100%' });

// Product info update
$('#productSelect').on('change', function() {
    const productId = $(this).val();
    const product = products.find(p => p.id == productId);
    const qtyInput = document.getElementById("qty");
    if (!product) return;

    if (product.quantity <= 0) {
        alert(product.name + " is OUT OF STOCK!");
        $('#productSelect').val(null).trigger('change');
        return;
    }
    document.getElementById("selling_price").value = product.selling_price;
    document.getElementById("stock").value = product.quantity;
    qtyInput.value = 1;
    qtyInput.disabled = false;
});

// Add to cart
function addToCart() {
    const productId = $('#productSelect').val();
    const qty = parseInt(document.getElementById("qty").value);
    const product = products.find(p => p.id == productId);
    if (!product || qty <= 0) return;
    if (qty > product.quantity) { alert("Not enough stock!"); return; }

    const existing = cart.find(i => i.id == product.id);
    if (existing) {
        if (existing.qty + qty > product.quantity) { alert("Exceeds stock!"); return; }
        existing.qty += qty;
    } else {
        cart.push({ ...product, qty });
    }
    renderCart();
}

// Render cart
function renderCart() {
    const tbody = document.getElementById("cartBody");
    tbody.innerHTML = "";
    let total = 0;

    cart.forEach(item => {
        const lineTotal = item.selling_price * item.qty;
        total += lineTotal;
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td>${item.name}</td>
            <td>₦${item.selling_price}</td>
            <td><input type="number" min="1" value="${item.qty}"></td>
            <td>₦${lineTotal.toFixed(2)}</td>
            <td><button class="btn danger">Delete</button></td>
        `;
        tr.querySelector('input').addEventListener('input', e => updateQty(item.id, e.target));
        tr.querySelector('button').addEventListener('click', () => removeFromCart(item.id));
        tbody.appendChild(tr);
    });
//adding discount
    const discount = parseFloat(document.getElementById("discount")?.value) || 0; 
    const finalTotal = Math.max(0, total - discount);

    document.getElementById("cartTotal").innerText = finalTotal.toFixed(2);
}

function updateQty(id, input) {
    const item = cart.find(i => i.id == id);
    if (!item) return;
    let value = parseInt(input.value) || 1;
    if (value > item.quantity) { alert("Exceeds stock!"); input.value = item.quantity; return; }
    item.qty = value;
    renderCart();
}

function removeFromCart(id) { cart = cart.filter(i => i.id != id); renderCart(); }

//Discount
document.getElementById("discount").addEventListener("input", renderCart);

// Init Select2 for customers (with tags = free entry allowed)
$('#customerSelect').select2({
    placeholder: "Enter or select customer",
    tags: true,
    data: [
        { id: 0, text: "Walk-in Customer", phone: null, address: null }, 
        ...customers.map(c => ({
            id: c.id,
            text: c.name,
            phone: c.phone,
            address: c.address
        }))
    ]
});

// Set default selection to "Walk-in Customer"
$('#customerSelect').val(0).trigger('change');

// Autofill when existing customer chosen
$('#customerSelect').on('select2:select', function(e) {
    let data = e.params.data;
    document.getElementById("customerPhone").value = data.phone || "";
    document.getElementById("customerAddress").value = data.address || "";
});

// Checkout
async function checkout() {
    const btn = document.getElementById("checkoutBtn");
    if (!cart.length) { alert("Cart is empty!"); return; }

    btn.disabled = true; btn.innerText = "Processing...";

    let selectedCustomer = $('#customerSelect').select2('data')[0];
    let customerName = selectedCustomer ? selectedCustomer.text : "Walk-in Customer";
    const customerPhone = document.getElementById("customerPhone").value.trim() || 'Nill';
    const customerAddress = document.getElementById("customerAddress").value.trim() || 'Nill';
    const paymentMethod = document.getElementById("paymentMethod").value;
    const discount = parseFloat(document.getElementById("discount").value) || 0; // ✅ added

    try {
        const res = await fetch("sales_checkout.php", {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify({ 
                cart, 
                customer_name: customerName, 
                customer_address: customerAddress,
                customer_phone: customerPhone, 
                payment_method: paymentMethod,
                transaction_id: Date.now().toString(),
                discount // send discount to backend
            })
        });

        const data = await res.json();
        if (!data.success) {
            alert("Checkout failed: " + data.message);
            btn.disabled = false; btn.innerText = "Confirm Checkout"; return;
        }

        alert("Checkout successful!");
        cart = []; renderCart();
        document.getElementById("discount").value = "0"; // ✅ reset discount
        $('#customerSelect').val(0).trigger('change'); 
        document.getElementById("customerAddress").value = "";
        document.getElementById("customerPhone").value = "";
        document.getElementById("paymentMethod").value = "Cash";

        window.open("receipt.php?transaction_id=" + data.transaction_id, "_blank", "width=400,height=600");
        btn.disabled = false; btn.innerText = "Confirm Checkout";

    } catch(err) {
        alert("Error: " + err);
        btn.disabled = false; btn.innerText = "Confirm Checkout";
    }
}
</script>
</body>
</html>
