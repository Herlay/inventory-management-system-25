<?php
require_once __DIR__ . '/../core/helpers.php';
require_login();
require_role(['sales','admin']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Quotations</title>
  <link rel="stylesheet" href="<?php echo BASE_URL; ?>public/css/styles.css">
  <style>
    /* --- Body & Layout --- */
    body {
      font-family: 'Segoe UI', sans-serif;
      background: #f5f6fa;
      color: #333;
      margin: 0;
    }

    .layout { display: flex; }
    main.content { flex: 1; padding: 30px; }

    /* --- Content Header --- */
    .content-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 20px;
      color: #333;
    }
    .content-header h2 { margin: 0; font-size: 1.8rem; font-weight: 600; }

    /* --- Table --- */
    .table {
      width: 100%;
      border-collapse: collapse;
      background: #fff;
      border-radius: 10px;
      overflow: hidden;
      box-shadow: 0 2px 10px rgba(0,0,0,0.05);
    }
    .table th, .table td {
      padding: 12px 10px;
      text-align: left;
      border-bottom: 1px solid #eee;
      font-size: 0.95rem;
      color: #333;
    }
    .table th {
      background: #4e73df;
      color: #fff;
      font-weight: 600;
    }
    .table tbody tr:hover { background: #f1f3f6; }

    /* --- Buttons --- */
    .btn {
      border: none;
      cursor: pointer;
      font-size: 0.95rem;
      font-weight: 500;
      transition: all 0.2s ease-in-out;
      border-radius: 6px;
      padding: 8px 16px;
      color: #fff;
      background: #6c757d;
      box-shadow: 0 2px 5px rgba(0,0,0,0.1);
    }
    .btn:hover {
      transform: translateY(-2px);
      box-shadow: 0 4px 10px rgba(0,0,0,0.15);
    }
    .btn.primary { background: #162030ff; }
    .btn.primary:hover { background: #162030ff; }
    .btn.success { background: #374151; }
    .btn.success:hover { background: #484d53; }
    .btn.danger { background: #e74a3b; }
    .btn.danger:hover { background: #c5302b; }

    /* Table action buttons */
    .table-actions-btn { display: flex; gap: 8px; justify-content: center; }
    .edit-btn { background: #162030ff; }
    .edit-btn:hover { background: #162030ff;transform: translateY(-1px); }
    .delete-btn { background: #e74a3b; }
    .delete-btn:hover { background: #c5302b; transform: translateY(-1px); }

    /* --- Modal --- */
    .modal {
      position: fixed;
      top: 0; left: 0;
      width: 100%; height: 100%;
      background: rgba(0,0,0,0.4);
      display: none;
      justify-content: center; align-items: center;
      z-index: 100;
    }
    .modal.show { display: flex; }
    .modal-content {
      background: #fff;
      padding: 25px 30px;
      border-radius: 10px;
      max-width: 700px;
      width: 100%;
      box-shadow: 0 5px 20px rgba(0,0,0,0.2);
      display: flex; flex-direction: column;
      max-height: 90vh;
      overflow-y: auto;
    }
    .modal-content h3 { margin-top: 0; font-size: 1.5rem; margin-bottom: 20px; }

    /* --- Form Grid --- */
    .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; }
    .form-grid .col-2 { grid-column: span 2; }
    .form-grid label { display: block; margin-bottom: 5px; font-weight: 500; }
    .form-grid input, .form-grid select {
      width: 100%; padding: 8px 10px; border-radius: 6px; border: 1px solid #ccc;
      font-size: 0.95rem;
    }

    /* --- Items Table in Modal --- */
    #itemsTable { margin-bottom: 15px; }
    #itemsTable th, #itemsTable td { text-align: left; }
    #itemsTable tbody tr:hover { background: #f1f3f6; }
    #itemsTable .remove {
      padding: 4px 10px; font-size: 0.85rem; border-radius: 5px;
      background: #e74a3b; color: #fff; border: none; cursor: pointer;
      transition: all 0.2s;
    }
    #itemsTable .remove:hover { background: #c5302b; transform: translateY(-1px); }

    /* --- Modal actions --- */
    .modal-actions { margin-top: 20px; display: flex; justify-content: flex-end; gap: 10px; }

    /* --- Responsive --- */
    @media (max-width: 768px) {
      .form-grid { grid-template-columns: 1fr; }
      .content-header { flex-direction: column; align-items: flex-start; gap: 10px; }
    }
/* Modal Base */
.modal {
  position: fixed;
  top: 0;
  left: 0;
  width: 100%;
  height: 100%;
  background: rgba(0,0,0,0.5);
  display: none;
  justify-content: center;
  align-items: center;
  z-index: 1000;
}

.modal.show {
  display: flex;
}

.modal-content {
  background: #fff;
  border-radius: 12px;
  width: 90%;
  max-width: 800px;
  padding: 30px;
  box-shadow: 0 8px 24px rgba(0,0,0,0.2);
  position: relative;
  animation: fadeIn 0.3s ease-out;
}

/* Titles */
.modal-title {
  font-size: 1.8rem;
  margin-bottom: 20px;
  color: #111;
}

.section-title {
  font-size: 1.4rem;
  margin: 25px 0 10px;
  color: #333;
}

.grand-total {
  text-align: right;
  font-size: 1.5rem;
  margin-top: 15px;
  color: #162030ff;
  font-weight: 600;
}

/* Form Grid */
.form-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
  gap: 20px;
  margin-bottom: 20px;
}

.form-grid label {
  display: block;
  font-weight: 500;
  margin-bottom: 5px;
  color: #555;
}

.form-grid input {
  width: 100%;
  padding: 10px 12px;
  border: 1px solid #ccc;
  border-radius: 8px;
  font-size: 1rem;
  transition: all 0.2s;
}

.form-grid input:focus {
  border-color: #162030ff;
  box-shadow: 0 0 5px rgba(26,115,232,0.3);
  outline: none;
}

/* Table */
.table-wrapper {
  overflow-x: auto;
}

.modern-table {
  width: 100%;
  border-collapse: collapse;
  margin-bottom: 10px;
}

.modern-table th, .modern-table td {
  padding: 12px 15px;
  text-align: left;
}

.modern-table thead {
  background-color: #f3f4f6;
  font-weight: 600;
  color: #111;
}

.modern-table tbody tr {
  border-bottom: 1px solid #eee;
}

.modern-table tbody tr:nth-child(even) {
  background-color: #fafafa;
}

/* Buttons */
.btn {
  display: inline-block;
  padding: 10px 20px;
  font-weight: 500;
  border-radius: 8px;
  border: none;
  cursor: pointer;
  transition: all 0.2s;
}

.btn.primary {
  background-color: #1a73e8;
  color: #fff;
}

.btn.primary:hover {
  background-color: #1669c1;
}

.btn.success {
  background-color: #162030ff;
  color: #fff;
}

.btn.success:hover {
  background-color: #218838;
}

.btn.danger {
  background-color: red;
  color: #fff;
}

.btn.danger:hover {
  background-color: red;
}

.btn-add {
  margin: 10px 0 20px;
}

/* Modal Actions */
.modal-actions {
  display: flex;
  justify-content: flex-end;
  gap: 10px;
  margin-top: 20px;
}

/* Animations */
@keyframes fadeIn {
  from {opacity: 0; transform: translateY(-20px);}
  to {opacity: 1; transform: translateY(0);}
}

  </style>
</head>
<body>
<?php include __DIR__ . '/../partials/header.php'; ?>
<div class="layout">
  <?php include __DIR__ . '/../partials/sidebar.php'; ?>
  <main class="content">
    <div class="content-header">
      <h2>Quotations</h2>
      <button class="btn primary" data-open-modal="#quotationModal">+ New Quotation</button>
    </div>

    <table class="table">
      <thead>
        <tr>
          <th>S/N</th>
          <th>Customer Name</th>
          <th>Phone Number</th>
          <th>Total</th>
          <th>Date</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody id="quotationList"></tbody>
    </table>
  </main>
</div>


<!-- Modal for New Quotation -->
<div class="modal" id="quotationModal">
  <div class="modal-content">
    <h3 class="modal-title">New Quotation</h3>
    <form id="quotationForm">
      <!-- Customer Info -->
      <div class="form-grid">
        <div class="col-2">
          <label>Customer Name</label>
          <input type="text" name="customer_name" placeholder="Enter customer name" required>
        </div>
        <div class="col-2">
          <label>Phone</label>
          <input type="text" name="customer_phone" placeholder="Enter phone number">
        </div>
      </div>

      <!-- Items Table -->
      <h3 class="section-title">Items</h3>
      <div class="table-wrapper">
        <table id="itemsTable" class="table modern-table">
          <thead>
            <tr>
              <th>Product</th>
              <th>Qty</th>
              <th>Price</th>
              <th>Total</th>
              <th></th>
            </tr>
          </thead>
          <tbody></tbody>
        </table>
      </div>
      <button type="button" id="addItem" class="btn primary btn-add">+ Add Item</button>

      <!-- Grand Total -->
      <h3 class="grand-total">Grand Total: ₦<span id="grandTotal">0.00</span></h3>

      <!-- Actions -->
      <div class="modal-actions">
        <button type="button" class="btn danger" data-close-modal>Cancel</button>
        <button type="submit" class="btn success">Save & Print</button>
      </div>
    </form>
  </div>
</div>

<script>
let products = [];

// Load products
async function loadProducts(){
  const res = await fetch('<?php echo BASE_URL; ?>api/products.php');
  products = await res.json().catch(()=>[]);
}
loadProducts();

// Load quotations
async function loadQuotations(){
  const res = await fetch('<?php echo BASE_URL; ?>api/quotations.php');
  const data = await res.json().catch(()=>[]);
  const tbody = document.getElementById('quotationList');
  tbody.innerHTML = '';
  if(!data.length){
    tbody.innerHTML = `<tr><td colspan="6" style="text-align:center;font-style:italic;color:#ca1303;">No quotations found</td></tr>`;
    return;
  }
  data.forEach((q,index)=>{
    tbody.innerHTML += `
      <tr>
        <td>${index+1}</td>
        <td>${q.customer_name}</td>
        <td>${q.customer_phone||''}</td>
        <td>₦${parseFloat(q.total).toFixed(2)}</td>
        <td>${q.created_at}</td>
        <td class="table-actions-btn">
          <button class="btn success" onclick="window.open('<?php echo BASE_URL; ?>admin/print_quotation.php?id=${q.id}','_blank')">Print</button>
          <button class="btn danger" onclick="deleteQuotation(${q.id})">Delete</button>
        </td>
      </tr>`;
  });
}
loadQuotations();

// Delete quotation
async function deleteQuotation(id){
  if(!confirm("Are you sure you want to delete this quotation?")) return;
  const res = await fetch('<?php echo BASE_URL; ?>api/quotations.php?id='+id, { method:'DELETE' });
  const result = await res.json().catch(()=>({success:false,error:'Invalid server response'}));
  if(result.success){ alert("Quotation deleted successfully"); loadQuotations(); }
  else alert("Error: "+(result.error||'Unknown'));
}

// Add item row
document.getElementById('addItem').addEventListener('click',()=>{
  const tbody=document.querySelector('#itemsTable tbody');
  const row=document.createElement('tr');
  const options=products.map(p=>`<option value="${p.id}" data-price="${p.selling_price}">${p.name} - ₦${parseFloat(p.selling_price).toFixed(2)}</option>`).join('');
  row.innerHTML=`
    <td><select class="productSelect" required><option value="">-- Select --</option>${options}</select></td>
    <td><input type="number" class="qty" min="1" value="1"></td>
    <td><input type="number" class="price" readonly></td>
    <td><span class="rowTotal">0.00</span></td>
    <td><button type="button" class="remove">X</button></td>`;
  tbody.appendChild(row);
});

// Update totals
function updateTotals(){
  let total=0;
  document.querySelectorAll('#itemsTable tbody tr').forEach(r=>{
    const sel=r.querySelector('.productSelect');
    const price=r.querySelector('.price');
    const qty=r.querySelector('.qty');
    const rowTotal=r.querySelector('.rowTotal');
    if(sel.value){
      const p=parseFloat(sel.selectedOptions[0].dataset.price)||0;
      const q=parseInt(qty.value)||1;
      price.value=p.toFixed(2);
      const t=p*q;
      rowTotal.textContent=t.toFixed(2);
      total+=t;
    }
  });
  document.getElementById('grandTotal').textContent=total.toFixed(2);
}

document.querySelector('#itemsTable tbody').addEventListener('input',updateTotals);
document.querySelector('#itemsTable tbody').addEventListener('change',updateTotals);
document.querySelector('#itemsTable tbody').addEventListener('click',e=>{
  if(e.target.classList.contains('remove')){ e.target.closest('tr').remove(); updateTotals(); }
});

// Save form
document.getElementById('quotationForm').addEventListener('submit',async e=>{
  e.preventDefault(); updateTotals();
  const fd=new FormData(e.target);
  const items=[];
  document.querySelectorAll('#itemsTable tbody tr').forEach(r=>{
    const id=r.querySelector('.productSelect').value;
    const qty=r.querySelector('.qty').value;
    if(id) items.push({product_id:id, quantity:qty});
  });
  if(!fd.get('customer_name')||!items.length){ alert("Enter customer and items"); return; }
  const res=await fetch('<?php echo BASE_URL; ?>api/quotations.php',{
    method:'POST',
    headers:{ 'Content-Type':'application/x-www-form-urlencoded' },
    body:new URLSearchParams({
      customer_name:fd.get('customer_name'),
      customer_phone:fd.get('customer_phone'),
      items:JSON.stringify(items)
    })
  });
  const result=await res.json().catch(()=>({success:false,error:"Invalid server response"}));
  if(result.success){
    window.open(result.redirect,'_blank');
    e.target.reset();
    document.querySelector('#itemsTable tbody').innerHTML='';
    document.getElementById('grandTotal').textContent='0.00';
    document.querySelector('#quotationModal').classList.remove('show');
    loadQuotations();
  } else alert("Error: "+(result.error||'Unknown'));
});

// Modal open/close
document.addEventListener('click',e=>{
  if(e.target.closest('[data-open-modal]')) document.querySelector(e.target.closest('[data-open-modal]').dataset.openModal).classList.add('show');
  if(e.target.matches('[data-close-modal]')||e.target.classList.contains('modal')) e.target.closest('.modal').classList.remove('show');
});
</script>
</body>
</html>
