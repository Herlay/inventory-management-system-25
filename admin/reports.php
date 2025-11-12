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
<title>Sales Reports</title>

<!-- CSS -->
<link rel="stylesheet" href="<?php echo BASE_URL; ?>public/css/styles.css">
<link rel="stylesheet" href="<?php echo BASE_URL; ?>public/css/report.css">

<!-- jsPDF & autoTable for PDF export -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.28/jspdf.plugin.autotable.min.js"></script>

<style>
/* ----- Existing Styles ----- */
.sales-summary { display: flex; flex-wrap: wrap; gap: 1rem; margin-bottom: 1rem; }
.summary-card { flex: 1 1 200px; border-radius: 8px; padding: 1rem; text-align: center; color: white; cursor: pointer; transition: all 0.3s ease; }
.summary-card:hover { transform: translateY(-3px); box-shadow: 0 4px 6px rgba(0,0,0,0.15); }
.summary-total-units { background: #6f42c1; }
.summary-total-sales { background: #0d6efd; }
.summary-total-cost { background: #fd7e14; }
.summary-total-profit { background: #198754; }
.top-products { margin-top: 0.5rem; padding-left: 0; }
.top-products h4 { color: rgba(31,41,55,.9); }
.top-products li { list-style: none; padding: 0.5rem 0.75rem; margin-bottom: 0.3rem; border-radius: 6px; background: white; box-shadow: 0 1px 3px rgba(0,0,0,0.1); display: flex; justify-content: space-between; font-weight: bold; cursor: pointer; transition: all 0.3s ease; color: rgba(31,41,55,.9); }
.top-products li:hover { background:#f8f9fa; }
.active-customer { background-color: #0d6efd !important; color: white !important; }

/* Loading spinner */
.spinner { border: 4px solid #f3f3f3; border-top: 4px solid #007bff; border-radius: 50%; width: 40px; height: 40px; animation: spin 1s linear infinite; margin: 2rem auto; }
@keyframes spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }

/* Refund Modal */
.modal { position: fixed; top:0; left:0; width:100%; height:100%; background: rgba(0,0,0,0.5); display:none; justify-content:center; align-items:center; z-index: 1000; }
.modal-content { background:white; padding:1rem; border-radius:8px; width:300px; }
.modal-content h3 { margin-top:0; }
.modal-content label { display:block; margin:0.5rem 0; }
.modal-content input { width:100%; padding:0.3rem; margin-top:0.2rem; }
.modal-content button { margin-top:0.5rem; margin-right:0.5rem; }
</style>

<script>
/* ----- Existing JS ----- */

// Load report dynamically
async function loadReport(type, params = {}, targetId) {
  let url = `<?php echo BASE_URL; ?>api/reports.php?type=${type}`;
  if (Object.keys(params).length) url += '&' + new URLSearchParams(params).toString();

  document.getElementById(targetId).innerHTML = '<div class="spinner"></div>';

  try {
    const res = await fetch(url);
    const html = await res.text();
    document.getElementById(targetId).innerHTML = html;
  } catch(err) {
    document.getElementById(targetId).innerHTML = "<p style='color:red' font-weight: bolder;>Error loading report</p>";
  }
}

// Generate report by date
function generateSalesReport(e) {
  e.preventDefault();
  const from = document.querySelector('input[name="from"]').value;
  const to = document.querySelector('input[name="to"]').value;
  if (!from || !to) return alert("Both dates are required.");

  loadReport('sales_by_date', { from, to }, 'salesReportContainer');
  document.getElementById('exportCsvBtn').href = `<?php echo BASE_URL; ?>api/reports.php?type=export_sales_csv&from=${from}&to=${to}`;

  const pdfBtn = document.getElementById('exportPdfBtn');
  pdfBtn.dataset.from = from;
  pdfBtn.dataset.to = to;
  delete pdfBtn.dataset.customer;
}

// Export report to PDF
async function exportPDF() {
  const pdfBtn = document.getElementById('exportPdfBtn');
  const from = pdfBtn.dataset.from;
  const to = pdfBtn.dataset.to;
  const customer = pdfBtn.dataset.customer || null;
  if (!from || !to) return alert("Please generate the report first.");

  const params = { from, to };
  if (customer) params.customer = customer;

  const query = new URLSearchParams(params).toString();
  const res = await fetch(`<?php echo BASE_URL; ?>api/reports.php?type=sales_by_date&${query}`);
  const htmlText = await res.text();

  const parser = new DOMParser();
  const doc = parser.parseFromString(htmlText, 'text/html');
  const table = doc.querySelector('table');
  if (!table) return alert("No table data found to export.");

  const { jsPDF } = window.jspdf;
  const docPDF = new jsPDF('l', 'pt', 'a4');

  const headers = Array.from(table.querySelectorAll('thead th')).map(th => th.innerText.trim());
  const data = Array.from(table.querySelectorAll('tbody tr')).map(tr => Array.from(tr.querySelectorAll('td')).map(td => td.innerText.trim()));

  docPDF.autoTable({ head: [headers], body: data, startY: 20, theme: 'grid', styles: { overflow: 'linebreak', cellPadding: 6, fontSize: 10 }, headStyles: { fillColor: [52, 58, 64], textColor: 255, fontStyle: 'bold' } });

  let filename = `sales_report_${from}_to_${to}`;
  if (customer) filename += `_${customer}`;
  docPDF.save(filename + '.pdf');
}

// Search sales by transaction ID and add Print Receipt button
async function searchSales(e) {
  e.preventDefault();

  const input = document.querySelector('input[name="search_query"]');
  const query = input.value.trim();
  const container = document.getElementById('salesByTransactionContainer');

  if (!query) {
    alert("Please enter a Transaction ID, Name, or Phone Number.");
    return;
  }

  container.innerHTML = '<div class="spinner"></div>';

  try {
    const response = await fetch(
      `<?php echo BASE_URL; ?>api/reports.php?type=sales_search&query=${encodeURIComponent(query)}`
    );
    const html = await response.text();
    container.innerHTML = html;

    if (html && !html.includes("No sales found")) {
      const printBtn = document.createElement("button");
      printBtn.className = "btn btn-dark";
      printBtn.style = "margin-top: 15px; margin-left: 350px; display: flex; align-items: center; gap: 6px;";
      printBtn.innerHTML = `<i class="fa fa-print"></i> Print Receipt`;

   printBtn.onclick = () => {
  let receiptUrl = "<?php echo BASE_URL; ?>admin/transaction_id_reciept.php?";

  if (query.startsWith("TXN-")) {
    receiptUrl += `transaction_id=${encodeURIComponent(query)}`;
  } else if (/^\d+$/.test(query)) { 
    // if query looks like phone number
    receiptUrl += `phone=${encodeURIComponent(query)}`;
  } else {
    // otherwise assume name
    receiptUrl += `name=${encodeURIComponent(query)}`;
  }

  window.open(receiptUrl, "_blank");
};



      container.appendChild(printBtn);
    }
  } catch (error) {
    console.error("Error loading sales report:", error);
    container.innerHTML = '<p style="color:red;">Failed to load sales details.</p>';
  }
}

/* ----- Refund Logic ----- */
let currentRefundItemId = null;

function openRefundModal(itemId) {
  currentRefundItemId = itemId;
  // Locate the table row of the clicked button
  const row = document.querySelector(`button[onclick="openRefundModal(${itemId})"]`).closest('tr');
  
  // Correct indices: 3 = Product Name, 4 = Qty column in your table
  const itemName = row.children[3].innerText; 
  const itemQty = row.children[4].innerText; 

  document.getElementById('refundItemInfo').innerText = `${itemName} (Available: ${itemQty})`;
  document.getElementById('refundQuantity').max = itemQty;
  document.getElementById('refundQuantity').value = 1;
  document.getElementById('refundModal').style.display = 'flex';
}

function closeRefundModal() {
  document.getElementById('refundModal').style.display = 'none';
  currentRefundItemId = null;
}

async function processRefund() {
  const qty = parseInt(document.getElementById('refundQuantity').value);
  if (!qty || qty <= 0) return alert('Invalid quantity');

  const res = await fetch(`<?php echo BASE_URL; ?>api/reports.php?type=refund`, {  // <-- fixed endpoint
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ item_id: currentRefundItemId, quantity: qty })
  });

  const data = await res.json();
  if (data.success) {
    alert('Refund processed successfully!');
    closeRefundModal();

    // Refresh transaction table if applicable
    const transactionIdInput = document.querySelector('input[name="transaction_id"]');
    if (transactionIdInput && transactionIdInput.value.trim()) {
      loadReport('sales_by_transaction', { transaction_id: transactionIdInput.value.trim() }, 'salesByTransactionContainer');
    } else {
      // Optional: refresh sales report table
      const from = document.querySelector('input[name="from"]').value;
      const to = document.querySelector('input[name="to"]').value;
      loadReport('sales_by_date', { from, to }, 'salesReportContainer');
    }
  } else {
    alert('Refund failed: ' + data.message);
  }
}


/* ----- Print Receipt Function ----- */
window.printReceipt = function(receiptElementId = 'receipt') { 
  const el = document.getElementById(receiptElementId);
  if (!el) { alert('Nothing to print (receipt not found).'); return; }

  const style = `<style>
    body { font-family: Arial, font-weight:bold; sans-serif; font-size: 13px; color: #000; margin: 0; padding: 8px; width: 72mm; }
    h3 { text-align: center; margin: 0 0 8px 0; font-size: 15px; }
    p { margin: 2px 0; font-size: 13px; }
    table { width: 100%; border-collapse: collapse; font-size: 13px; }
    th { border-bottom: 1px solid #000; padding: 4px 0; text-align: left; font-weight: bold; }
    td { padding: 4px 0; border-bottom: 1px dashed #aaa; }
    td:last-child, th:last-child { text-align: right; }
    .total-row td { font-weight: bold; border-top: 1px solid #000; border-bottom: none; }
    .footer { text-align: center; margin-top: 10px; font-size: 12px; }
    @page { size: auto; margin: 0; }
  </style>`;

  const printWindow = window.open('', '_blank', 'width=400,height=600');
  printWindow.document.open();
  printWindow.document.write('<html><head><title>Receipt</title>' + style + '</head><body>');
  printWindow.document.write(el.outerHTML);
  printWindow.document.write('</body></html>');
  printWindow.document.close();

  printWindow.focus();
  setTimeout(() => { printWindow.print(); }, 250);
};
</script>
</head>
<body>
<?php include __DIR__ . '/../partials/header.php'; ?>
<div class="layout">
<?php include __DIR__ . '/../partials/sidebar.php'; ?>
<main class="content">
<h2>Sales Reports</h2>

<!-- Sales Report by Date -->
<section class="card p">
<h3>Sales Report by Date</h3>
<form class="row" onsubmit="generateSalesReport(event)">
  <label>From<input type="date" name="from" required></label>
  <label>To<input type="date" name="to" required></label>
  <button type="submit" class="btn btn-primary">Generate</button>
  <a class="btn btn-success" id="exportCsvBtn" href="#">Export CSV</a>
  <button type="button" style="background-color: #0e192bff;" class="btn btn-warning" id="exportPdfBtn" onclick="exportPDF()">Export PDF</button>
</form>
<div id="salesReportContainer" class="mt"></div>
</section>

<!-- Search by Transaction ID -->
<section class="card p mt">
  <h3>Search Sales</h3>
  <form class="row" onsubmit="searchSales(event)">
    <label style="font-weight: bolder;">
     Search by Transaction ID / Name / Phone
      <input 
        type="text" 
        name="search_query" 
        placeholder="e.g. TXN-20250910-0025 or John Doe or 08012345678" 
        required
      >
    </label>
    <button type="submit" class="btn btn-primary" style="background-color: #374151;">
      Search
    </button>
  </form>
  <div id="salesByTransactionContainer" class="mt"></div>
</section>


<!-- Low Stock Report -->
<section class="card p mt">
<h3>Low Stock Report</h3>
<p style="font-weight: bolder;">Stocks that are 0 or less than 5 in the Store</p>
<button style="background-color: #374151;" class="btn btn-danger" onclick="loadReport('low_stock', {}, 'lowStockContainer')">View</button>
<div id="lowStockContainer" class="mt"></div>
</section>
</main>
</div>

<!-- Refund Modal -->
<div id="refundModal" class="modal">
  <div class="modal-content">
    <h3 style="color: #374151;">Process Refund</h3>
    <p id="refundItemInfo"></p>
    <label style="color: #374151; font-weight: bolder;">
      Quantity to Refund:
      <input type="number" id="refundQuantity" min="1" value="1">
    </label>
    <button onclick="processRefund()" class="btn btn-danger" style="background-color: #374151;">Confirm Refund</button>
    <button onclick="closeRefundModal()" class="btn btn-secondary">Cancel</button>
  </div>
</div>

</body>
</html>
