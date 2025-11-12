<?php 
require_once __DIR__ . '/../core/helpers.php';
require_login(); 
require_role(['admin']);
$pdo = db();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Products</title>

  <!-- CSS -->
  <link rel="stylesheet" href="<?php echo BASE_URL; ?>public/css/styles.css">
  <link rel="stylesheet" href="<?php echo BASE_URL; ?>public/css/products.css">

  <!-- JS -->
  <script defer src="<?php echo BASE_URL; ?>public/js/app.js"></script>

  <style>
    /* Scrollable modal lists */
    .scrollable-list {
      max-height: 250px;   /* adjust as needed */
      overflow-y: auto;
      border: 1px solid #ddd;
      border-radius: 6px;
    }
    .scrollable-list table {
      margin: 0;
    }
  </style>
</head>
<body>
  <?php include __DIR__ . '/../partials/header.php'; ?>
  <div class="layout">
    <?php include __DIR__ . '/../partials/sidebar.php'; ?>
    <main class="content">
      <div class="content-header">
        <h2>Products</h2>
        <div class="flex gap-10">
          <button class="btn primary" data-open-modal="#productModal">Add Product</button>
          <button class="btn" data-open-modal="#categoryModal" style="color:white; background-color:green;">Add Categories</button>
          <button class="btn" data-open-modal="#supplierModal" style="color:white; background-color:#374151;">Add Brands</button>
        </div>
      </div>

      <div class="table-actions">
        <input type="text" id="productSearch" placeholder="Search products...">
      </div>

      <!-- Product Table -->
       <div id="productSummary" class="summary" style="margin-bottom:30px; font-weight:bolder;">
 Total Quantity of Products Available: 0 | Total Cost of Products Available: ₦0.00
</div>
      <table class="table" id="productsTable">
        <thead>
          <tr>
            <th>ID</th>
            <th>Name</th>
            <th>Category</th>
            <th>Quantity</th>
            <th>Unit</th>
            <th>Cost Price</th>
            <th>Selling Price</th>
            <th>Brand</th>
            <th>Date Added</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody></tbody>
      </table>
    </main>
  </div>

  <!-- Product Modal -->
  <div class="modal" id="productModal">
    <div class="modal-content">
      <h3 id="modalTitle">Add New Product</h3>
      <form id="productForm">
        <input type="hidden" name="id" id="p_id">
        <input type="hidden" name="csrf" value="<?php echo csrf_token(); ?>">

        <div class="form-grid">
          <div>
            <label for="p_name">Name</label>
            <input name="name" id="p_name" required>
          </div>
          <div>
            <label for="p_category">Category</label>
            <select id="p_category" name="category">
              <option value="">-- Select Category --</option>
            </select>
          </div>
          <div>
            <label for="p_quantity">Quantity</label>
            <input type="text" name="quantity" id="p_quantity" min="0" required>
          </div>
          <div>
            <label for="p_unit">Unit</label>
            <select name="unit" id="p_unit">
              <option value="">Select Unit</option>
              <option value="Unit">Unit</option>
              <option value="Sets">Sets</option>
              <option value="Pair">Pair</option>
            </select>
          </div>
          <div>
            <label for="p_cost_price">Cost Price</label>
            <input type="number" step="0.01" name="cost_price" id="p_cost_price" required>
          </div>
          <div>
            <label for="p_selling_price">Selling Price</label>
            <input type="number" step="0.01" name="selling_price" id="p_selling_price" required>
          </div>
          <div>
            <label for="p_supplier">Brand</label>
            <select id="p_supplier" name="supplier">
              <option value="">-- Select Brand --</option>
            </select>
          </div>
        </div>

        <div class="modal-actions">
          <button type="button" class="btn" data-close-modal style="background-color: red;">Cancel</button>
          <button class="btn primary" type="submit">Save</button>
        </div>
      </form>
    </div>
  </div>

  <!-- Category Modal -->
  <div class="modal" id="categoryModal">
    <div class="modal-content">
      <h3>Manage Categories</h3>
      <form method="POST" action="<?php echo BASE_URL; ?>api/categories.php" class="stock-form">
        <input type="hidden" name="csrf" value="<?php echo csrf_token(); ?>">
        <div class="form-grid">
          <div>
            <label for="new_category">New Category</label>
            <input type="text" id="new_category" name="name" required>
          </div>
        </div>
        <div class="modal-actions">
          <button type="button" class="btn" data-close-modal style="background-color: red;">Close</button>
          <button class="btn primary">Add Category</button>
        </div>
      </form>
      <!-- Scrollable wrapper -->
      <div class="scrollable-list mt">
        <table class="table">
          <thead>
            <tr><th>Category Name</th><th>Actions</th></tr>
          </thead>
          <tbody>
            <?php
            $cats = $pdo->query("SELECT id, name FROM categories ORDER BY name ASC")->fetchAll();
            if (!$cats) {
              echo '<tr><td colspan="2">No categories found</td></tr>';
            } else {
              foreach ($cats as $c) {
                echo "<tr>
                        <td>".sanitize($c['name'])."</td>
                        <td><button class='btn danger' onclick='deleteCategory({$c['id']})'>Delete</button></td>
                      </tr>";
              }
            }
            ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <!-- Supplier Modal -->
  <div class="modal" id="supplierModal">
    <div class="modal-content">
      <h3>Manage Brands</h3>
      <form method="POST" action="<?php echo BASE_URL; ?>api/suppliers.php" class="stock-form">
        <input type="hidden" name="csrf" value="<?php echo csrf_token(); ?>">
        <div class="form-grid">
          <div>
            <label for="new_supplier">New Brand</label>
            <input type="text" id="new_supplier" name="name" required>
          </div>
        </div>
        <div class="modal-actions">
          <button type="button" class="btn" data-close-modal style="background-color: red;">Close</button>
          <button class="btn primary">Add Brand</button>
        </div>
      </form>
      <!-- Scrollable wrapper -->
      <div class="scrollable-list mt">
        <table class="table">
          <thead>
            <tr><th>Brand Name</th><th>Actions</th></tr>
          </thead>
          <tbody>
            <?php
            $sups = $pdo->query("SELECT id, name FROM suppliers ORDER BY name ASC")->fetchAll();
            if (!$sups) {
              echo '<tr><td colspan="2">No Brand found</td></tr>';
            } else {
              foreach ($sups as $s) {
                echo "<tr>
                        <td>".sanitize($s['name'])."</td>
                        <td><button class='btn danger' onclick='deleteSupplier({$s['id']})'>Delete</button></td>
                      </tr>";
              }
            }
            ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

<script>
const tableBody = document.querySelector('#productsTable tbody');
const search = document.getElementById('productSearch');
const form = document.getElementById('productForm');
const modal = document.getElementById('productModal');
const title = document.getElementById('modalTitle');

const categorySelect = document.getElementById('p_category');
const supplierSelect = document.getElementById('p_supplier');

let searchTimeout;

// Debounce helper
function debounce(func, delay) {
  return function(...args) {
    clearTimeout(searchTimeout);
    searchTimeout = setTimeout(() => func.apply(this, args), delay);
  };
}

// Load products
async function loadProducts(q = '') {
  tableBody.innerHTML = `<tr><td colspan="10">Loading...</td></tr>`;
  const summaryEl = document.getElementById('productSummary');

  try {
    const res = await fetch(`../api/products.php?q=${encodeURIComponent(q)}`);
    const products = await res.json();
    tableBody.innerHTML = '';

    let totalCost = 0;      // Total cost of all products
    let totalQuantity = 0;  // Total number of products available

    if (!products.length) {
      tableBody.innerHTML = `<tr><td colspan="10">No products found</td></tr>`;
      summaryEl.textContent = `Total Quantity of Products Available: 0 | Total Cost of Products Available: ₦0.00`;
      return;
    }

    // First, calculate totals
    products.forEach(p => {
      const qty = parseInt(p.quantity) || 0;
      const cost = parseFloat(p.cost_price) || 0;
      totalQuantity += qty;
      totalCost += qty * cost;
    });

    // Update the summary at the top
    summaryEl.textContent = `Total Quantity of Products Available: ${totalQuantity} | Total Cost of Products Available: ₦${totalCost.toLocaleString(undefined, {minimumFractionDigits:2, maximumFractionDigits:2})}`;

    // Populate table rows
    products.forEach((p, i) => {
      const tr = document.createElement('tr');
      tr.innerHTML = `
        <td>${i + 1}</td>
        <td>${p.name}</td>
        <td>${p.category}</td>
        <td>${p.quantity}</td>
        <td>${p.unit}</td>
        <td>₦${parseFloat(p.cost_price).toFixed(2)}</td>
        <td>₦${parseFloat(p.selling_price).toFixed(2)}</td>
        <td>${p.supplier}</td>
        <td>${p.date_added}</td>
        <td>
          <button class="btn edit-btn">Edit</button>
          <button class="btn delete-btn">Delete</button>
        </td>
      `;
      Object.assign(tr.dataset, {
        id: p.id,
        name: p.name,
        category: p.category,
        quantity: p.quantity,
        unit: p.unit,
        cost_price: p.cost_price,
        selling_price: p.selling_price,
        supplier: p.supplier
      });
      tableBody.appendChild(tr);
    });

  } catch (err) {
    console.error(err);
    tableBody.innerHTML = `<tr><td colspan="10">Error loading products</td></tr>`;
    summaryEl.textContent = `Total Products Available: 0 | Total Cost of Products: ₦0.00`;
  }
}


// Load categories or suppliers
async function loadOptions(type) {
  try {
    const res = await fetch(`../api/${type}.php`);
    const data = await res.json();
    const select = type === 'categories' ? categorySelect : supplierSelect;
    select.innerHTML = `<option value="">-- Select ${type === 'categories' ? 'Category' : 'Brand'} --</option>`;
    data.forEach(item => {
      const opt = document.createElement('option');
      opt.value = item;
      opt.textContent = item;
      select.appendChild(opt);
    });
  } catch(err) { console.error(err); }
}

// Submit product form
form.addEventListener('submit', async e => {
  e.preventDefault();
  const fd = new FormData(form);
  try {
    const res = await fetch('../api/products.php', { method: 'POST', body: fd });
    const data = await res.json();
    if (data.error) return alert(data.error);
    modal.classList.remove('show');
    form.reset();
    title.textContent = 'Add New Product';
    loadProducts(search.value);
  } catch(err) { console.error(err); }
});

// Table edit/delete
tableBody.addEventListener('click', e => {
  const tr = e.target.closest('tr');
  if (!tr) return;

  if (e.target.classList.contains('edit-btn')) {
    title.textContent = 'Edit Product';
    form.p_id.value = tr.dataset.id;
    form.p_name.value = tr.dataset.name;
    form.p_quantity.value = tr.dataset.quantity;
    form.p_unit.value = tr.dataset.unit;
    form.p_cost_price.value = tr.dataset.cost_price;
    form.p_selling_price.value = tr.dataset.selling_price;
    categorySelect.value = tr.dataset.category;
    supplierSelect.value = tr.dataset.supplier;
    modal.classList.add('show');
  }

  if (e.target.classList.contains('delete-btn')) {
    if (!confirm('Delete product?')) return;
    fetch(`../api/products.php?id=${tr.dataset.id}`, { method: 'DELETE' })
      .then(res => res.json())
      .then(() => loadProducts(search.value));
  }
});

// Modal open/close
document.addEventListener('click', e => {
  if (e.target.matches('[data-open-modal]')) {
    document.querySelector(e.target.dataset.openModal).classList.add('show');
  }
  if (e.target.matches('[data-close-modal]') || e.target.classList.contains('modal')) {
    const m = e.target.closest('.modal') || document.querySelector('.modal.show');
    if (m) {
      m.classList.remove('show');
      if (m.id === 'productModal') {
        form.reset();
        title.textContent = 'Add New Product';
      }
    }
  }
});

// Product search
search.addEventListener('input', debounce(e => loadProducts(e.target.value), 500));

// Initialize
loadOptions('categories');
loadOptions('suppliers');
loadProducts();

// Delete helpers
async function deleteCategory(id){
  if(!confirm('Delete this category?')) return;
  const res = await fetch('<?php echo BASE_URL; ?>api/categories.php?id='+id, {method:'DELETE'});
  const data = await res.json();
  if(data.error) return alert(data.error);
  location.reload();
}
async function deleteSupplier(id){
  if(!confirm('Delete this Brand?')) return;
  const res = await fetch('<?php echo BASE_URL; ?>api/suppliers.php?id='+id, {method:'DELETE'});
  const data = await res.json();
  if(data.error) return alert(data.error);
  location.reload();
}
</script>
</body>
</html>
