<?php
require_once __DIR__ . '/../core/helpers.php';
require_login(); 
require_role(['sales','admin']);

$pdo = db();
$products = $pdo->query("SELECT id, name, selling_price, quantity FROM products ORDER BY name ASC")
                ->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Credit Sales</title>

<link rel="stylesheet" href="../public/css/styles.css">
<link rel="stylesheet" href="../public/css/sales.css">
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />

<style>
.sales-form label { display:block; margin-top:10px; color:black; }
#productSelect { width:100%; color: black;}
.select2-container--default .select2-results__option[aria-selected] { color: black; font-weight: bold; }
.select2-container--default .select2-results__option--highlighted { background-color: green; color: white; }
.checkout-table tbody tr:hover { background-color: #f0f0f0; }
.cart-total { margin-top: 15px; font-weight: bold; }
</style>
</head>
<body class="sales-body">
<?php include __DIR__ . '/../partials/header.php'; ?>
<div class="layout">
<?php include __DIR__ . '/../partials/sidebar.php'; ?>
<main class="content">
    <h2 style="color: green;">Credit Sales</h2>

    <div class="sales-form card" style="border-color: green;">
        <label for="productSelect">Select Product:</label>
        <select id="productSelect">
            <option value="">-- Choose a Product --</option>
            <?php foreach($products as $p): ?>
                <option value="<?= $p['id'] ?>" <?= $p['quantity'] <= 0 ? 'disabled' : '' ?>>
                    <?= htmlspecialchars($p['name']) ?> <?= $p['quantity'] <= 0 ? '(Out of stock)' : '' ?>
                </option>
            <?php endforeach; ?>
        </select>

        <label>Selling Price:</label>
        <input type="text" id="selling_price" readonly>

        <label>Stock Available:</label>
        <input type="text" id="stock" readonly>

        <label>Quantity:</label>
        <input type="number" id="qty" min="1" value="1">

        <button class="btn primary" onclick="addToCart()">Add to Cart</button>
    </div>

    <table class="checkout-table mt">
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

    <h3>Customer Details</h3>
    <div class="sales-form card" style="border-color: green;">
        <label for="customerName">Customer Name:</label>
        <input type="text" id="customerName" placeholder="Enter customer name" required>

        <label for="customerPhone">Customer Phone:</label>
        <input type="text" id="customerPhone" placeholder="Enter customer phone" required>
    </div>

    <button class="btn success w-100 mt" onclick="checkoutCredit()" style="border-color: green; background-color: green;">Confirm Credit</button>
</main>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<script>
let products = <?php echo json_encode($products); ?>;
products = products || [];
let cart = [];

// Initialize Select2
$('#productSelect').select2({ placeholder: "-- Choose a Product --", width: '100%' });

// Update product info on selection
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

// Add product to cart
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

// Update quantity
function updateQty(id, input) {
    const item = cart.find(i => i.id == id);
    if (!item) return;
    let value = parseInt(input.value) || 1;
    if (value > item.quantity) { alert("Exceeds stock!"); input.value = item.quantity; return; }
    item.qty = value;
    renderCart();
}

// Remove item from cart
function removeFromCart(id){
    cart = cart.filter(item => item.id !== id);
    renderCart();
}

// Render cart table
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

        // Attach quantity listener
        const qtyInput = tr.querySelector('input[type="number"]');
        qtyInput.addEventListener('input', () => updateQty(item.id, qtyInput));

        // Attach delete button listener
        const delBtn = tr.querySelector('button');
        delBtn.addEventListener('click', () => removeFromCart(item.id));

        tbody.appendChild(tr);
    });

    document.getElementById("cartTotal").innerText = total.toFixed(2);
}

// Checkout for credit
async function checkoutCredit() {
    if (!cart.length) { alert("Cart is empty!"); return; }

    const customerName = document.getElementById("customerName").value.trim();
    const customerPhone = document.getElementById("customerPhone").value.trim();
    if (!customerName || !customerPhone) { alert("Customer details are required!"); return; }

    try {
        const res = await fetch("credit_checkout.php", {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify({ cart, customer_name: customerName, customer_phone: customerPhone })
        });

        const data = await res.json();
        if (!data.success) return alert("Failed: " + data.message);

        alert("Credit recorded successfully!");
        cart = []; renderCart();

        document.getElementById("customerName").value = "";
        document.getElementById("customerPhone").value = "";

        // Update stock dynamically
        data.updated_stock.forEach(update => {
            const prod = products.find(p => p.id == update.id);
            if (prod) prod.quantity = update.new_qty;
        });

        window.open("credit_receipt.php?credit_id=" + data.credit_id, "_blank", "width=400,height=600");

    } catch(err) {
        alert("Error: " + err);
    }
}
</script>

</body>
</html>
