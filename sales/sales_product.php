<?php 
require_once __DIR__ . '/../core/helpers.php';
require_login(); 
require_role(['sales','admin']);?>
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
</head>
<body>
  <?php include __DIR__ . '/../partials/header.php'; ?>
  <div class="layout">
    <?php include __DIR__ . '/../partials/sidebar.php'; ?>
    <main class="content">
      <div class="content-header">
        <h2>Products</h2>
              </div>

      <div class="table-actions">
        <input type="text" id="productSearch" placeholder="Search products...">
      </div>

      <!-- Product Table -->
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
          
          </tr>
        </thead>
        <tbody></tbody>
      </table>
    </main>
  </div>

  <!-- Modal -->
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
            <input list="categoryOptions" id="p_category" name="category" placeholder="Type or select category" required>
            <datalist id="categoryOptions"></datalist>
          </div>
          <div>
            <label for="p_quantity">Quantity</label>
            <input type="number" name="quantity" id="p_quantity" min="0" required>
          </div>
          <div>
            <label for="p_unit">Unit</label>
            <select name="unit" id="p_unit" required>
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
            <input list="supplierOptions" id="p_supplier" name="supplier" placeholder="Type or select Brand" required>
            <datalist id="supplierOptions"></datalist>
          </div>
        </div>

        <div class="modal-actions">
          <button type="button" class="btn" data-close-modal>Cancel</button>
          <button class="btn primary" type="submit">Save</button>
        </div>
      </form>
    </div>
  </div>

<script>
const tableBody = document.querySelector('#productsTable tbody');
const search = document.getElementById('productSearch');
const form = document.getElementById('productForm');
const modal = document.getElementById('productModal');
const title = document.getElementById('modalTitle');

const categoryInput = document.getElementById('p_category');
const supplierInput = document.getElementById('p_supplier');
const categoryDataList = document.getElementById('categoryOptions');
const supplierDataList = document.getElementById('supplierOptions');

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
  try {
    const res = await fetch(`../api/products.php?q=${encodeURIComponent(q)}`);
    const products = await res.json();
    tableBody.innerHTML = '';
    if (!products.length) {
      tableBody.innerHTML = `<tr><td colspan="10">No products found</td></tr>`;
      return;
    }
    products.forEach((p, i) => {
      const tr = document.createElement('tr');
      tr.innerHTML = `
        <td>${i+1}</td>
        <td>${p.name}</td>
        <td>${p.category}</td>
        <td>${p.quantity}</td>
        <td>${p.unit}</td>
        <td>₦${parseFloat(p.cost_price).toFixed(2)}</td>
        <td>₦${parseFloat(p.selling_price).toFixed(2)}</td>
        <td>${p.supplier}</td>
        <td>${p.date_added}</td>
      
      `;
      Object.assign(tr.dataset, {
        id: p.id, name: p.name, category: p.category, quantity: p.quantity,
        unit: p.unit, cost_price: p.cost_price, selling_price: p.selling_price, supplier: p.supplier
      });
      tableBody.appendChild(tr);
    });
  } catch(err) { console.error(err); }
}

// Load categories or suppliers
async function loadOptions(type) {
  try {
    const res = await fetch(`../api/${type}.php`);
    const data = await res.json();
    const datalist = type === 'categories' ? categoryDataList : supplierDataList;
    datalist.innerHTML = '';
    data.forEach(item => {
      const option = document.createElement('option');
      option.value = item;
      datalist.appendChild(option);
    });
  } catch(err) { console.error(err); }
}

// Save new category or supplier
async function saveOption(type, value) {
  if (!value) return;
  try {
    const fd = new FormData();
    fd.append('name', value);
    fd.append('csrf', form.csrf.value);
    await fetch(`../api/${type}.php`, { method: 'POST', body: fd });
    await loadOptions(type);
  } catch(err) { console.error(err); }
}

// Submit product form
form.addEventListener('submit', async e => {
  e.preventDefault();
  await saveOption('categories', categoryInput.value.trim());
  await saveOption('suppliers', supplierInput.value.trim());

  const fd = new FormData(form);
  fd.set('category', categoryInput.value.trim());
  fd.set('supplier', supplierInput.value.trim());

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
    categoryInput.value = tr.dataset.category;
    supplierInput.value = tr.dataset.supplier;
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
      form.reset();
      title.textContent = 'Add New Product';
    }
  }
});

// Product search
search.addEventListener('input', debounce(e => loadProducts(e.target.value), 500));

// Initialize
loadOptions('categories');
loadOptions('suppliers');
loadProducts();
</script>
</body>
</html>
