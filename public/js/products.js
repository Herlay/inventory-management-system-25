const tableBody = document.querySelector('#productsTable tbody');
const search = document.querySelector('#productSearch');
const form = document.getElementById('productForm');
const modal = document.getElementById('productModal');
const title = document.getElementById('modalTitle');

const categorySelect = document.getElementById('p_category');
const supplierSelect = document.getElementById('p_supplier');
const categorySearch = document.getElementById('categorySearch');
const supplierSearch = document.getElementById('supplierSearch');

let searchTimeout;

function debounce(func, delay) {
  return function (...args) {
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
  }
}

// Load dropdown options
async function loadOptions(type) {
  try {
    const res = await fetch(`../api/${type}.php`);
    const data = await res.json();
    const select = type === 'categories' ? categorySelect : supplierSelect;
    select.innerHTML = `<option value="">Select ${type.slice(0,-1)}</option>`;
    data.forEach(item => {
      const option = document.createElement('option');
      option.value = item;
      option.textContent = item;
      select.appendChild(option);
    });
  } catch (err) { console.error(err); }
}

// Filter dropdown
function filterDropdown(input, select) {
  const filter = input.value.toLowerCase();
  Array.from(select.options).forEach(opt => {
    opt.style.display = opt.value.toLowerCase().includes(filter) || opt.value === '' ? '' : 'none';
  });
}

categorySearch.addEventListener('input', () => filterDropdown(categorySearch, categorySelect));
supplierSearch.addEventListener('input', () => filterDropdown(supplierSearch, supplierSelect));

// Save new category/supplier if typed
async function saveOption(type, value) {
  if (!value) return;
  try {
    const fd = new FormData();
    fd.append('name', value);
    fd.append('csrf', form.csrf.value);
    await fetch(`../api/${type}.php`, { method: 'POST', body: fd });
    await loadOptions(type);
  } catch (err) { console.error(err); }
}

// Submit form
form.addEventListener('submit', async e => {
  e.preventDefault();
  const fd = new FormData(form);

  // Save new category/supplier first
  await saveOption('categories', categorySearch.value.trim());
  await saveOption('suppliers', supplierSearch.value.trim());

  // Use typed value for product submission
  fd.set('category', categorySearch.value.trim());
  fd.set('supplier', supplierSearch.value.trim());

  try {
    const res = await fetch('../api/products.php', { method: 'POST', body: fd });
    const data = await res.json();
    if (data.error) return alert(data.error);

    modal.classList.remove('show');
    form.reset();
    title.textContent = 'Add Product';
    loadProducts(search.value);
  } catch (err) { console.error(err); }
});

// Edit/Delete buttons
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
    categorySearch.value = tr.dataset.category;
    supplierSearch.value = tr.dataset.supplier;
    loadOptions('categories').then(() => form.p_category.value = tr.dataset.category);
    loadOptions('suppliers').then(() => form.p_supplier.value = tr.dataset.supplier);
    modal.classList.add('show');
  }

  if (e.target.classList.contains('delete-btn')) {
    if (!confirm('Delete product?')) return;
    fetch(`../api/products.php?id=${tr.dataset.id}`, { method: 'DELETE' })
      .then(res => res.json())
      .then(() => loadProducts(search.value));
  }
});

// Search products
search.addEventListener('input', debounce(e => loadProducts(e.target.value), 500));

// Initialize
loadOptions('categories');
loadOptions('suppliers');
loadProducts();
