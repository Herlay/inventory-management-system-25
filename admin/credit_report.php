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
<title>Credit Reports</title>

<link rel="stylesheet" href="<?php echo BASE_URL; ?>public/css/styles.css">
<link rel="stylesheet" href="<?php echo BASE_URL; ?>public/css/report.css">

<!-- jsPDF & autoTable for PDF export -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.28/jspdf.plugin.autotable.min.js"></script>

<style>
/* Summary cards (optional) */
.sales-summary { display: flex; flex-wrap: wrap; gap: 1rem; margin-bottom: 1rem; }
.summary-card { flex: 1 1 200px; border-radius: 8px; padding: 1rem; text-align: center; color: white; cursor: pointer; transition: all 0.3s ease; }
.summary-card:hover { transform: translateY(-3px); box-shadow: 0 4px 6px rgba(0,0,0,0.15); }
.summary-total { background: #0d6efd; }

/* Table styling */
.top-credits { margin-top: 0.5rem; }
.top-credits table { width: 100%; border-collapse: collapse; }
.top-credits th, .top-credits td { border: 1px solid #ddd; padding: 8px; text-align: left; }
.top-credits th { background-color: #f2f2f2; font-weight: bold; }

/* Payment modal */
#paymentModal { display:none; position: fixed; top:50%; left:50%; transform: translate(-50%,-50%); background:white; padding:20px; border-radius:8px; box-shadow:0 4px 10px rgba(0,0,0,0.3); z-index: 1000; }
#paymentModal input { width:100%; padding:5px; margin-bottom:10px; }
#paymentModal button { margin-right:5px; }
.modal-overlay { display:none; position: fixed; top:0; left:0; width:100%; height:100%; background: rgba(0,0,0,0.5); z-index: 900; }

/* Loading spinner */
.spinner { border: 4px solid #f3f3f3; border-top: 4px solid #007bff; border-radius: 50%; width: 40px; height: 40px; animation: spin 1s linear infinite; margin: 2rem auto; }
@keyframes spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }
</style>
</head>
<body>
<?php include __DIR__ . '/../partials/header.php'; ?>
<div class="layout">
<?php include __DIR__ . '/../partials/sidebar.php'; ?>

<main class="content">
<h2>Credit Reports</h2>

<!-- Credit Report by Date -->
<section class="card p">
    <h3>Credit Report by Date</h3>
    <form class="row" onsubmit="generateCreditReport(event)">
        <label>
            From
            <input type="date" id="fromDate" required>
        </label>
        <label>
            To
            <input type="date" id="toDate" required>
        </label>
        <button type="submit" class="btn btn-primary">Generate</button>
        <a class="btn btn-success" id="exportCsvBtn" href="#">Export CSV</a>
        <button type="button" class="btn btn-warning" id="exportPdfBtn" onclick="exportPDF()">Export PDF</button>
    </form>
    <div id="creditReportContainer" class="mt"></div>
</section>

<!-- Search by Credit ID -->
<section class="card p mt">
    <h3>Search Credit by ID</h3>
    <form class="row" onsubmit="searchByCreditId(event)">
        <label>
            Credit ID
            <input type="text" id="creditIdSearch" placeholder="e.g. CR-20250911-001" required>
        </label>
        <button type="submit" class="btn btn-primary">Search</button>
    </form>
    <div id="creditByIdContainer" class="mt"></div>
</section>

</main>
</div>

<!-- Payment Modal -->
<div class="modal-overlay" id="modalOverlay"></div>
<div id="paymentModal">
    <h4>Record Payment</h4>
    <input type="hidden" id="paymentCreditId">
    <label>Amount to Pay:</label>
    <input type="number" id="paymentAmount" min="1">
    <button class="btn btn-success" onclick="submitPayment()">Submit</button>
    <button class="btn btn-danger" onclick="closeModal()">Cancel</button>
</div>

<script>
// Load report dynamically
async function loadReport(type, params={}, targetId){
    let url = `<?php echo BASE_URL; ?>api/reports.php?type=${type}`;
    if(Object.keys(params).length) url += '&'+ new URLSearchParams(params).toString();
    document.getElementById(targetId).innerHTML = '<div class="spinner"></div>';
    try {
        const res = await fetch(url);
        const html = await res.text();
        document.getElementById(targetId).innerHTML = html;
    } catch(err){
        document.getElementById(targetId).innerHTML = "<p style='color:red'>Error loading report</p>";
    }
}

// Generate report by date
function generateCreditReport(e){
    e.preventDefault();
    const from = document.getElementById('fromDate').value;
    const to = document.getElementById('toDate').value;
    if(!from || !to) return alert("Both dates are required.");
    loadReport('credit_by_date', {from,to}, 'creditReportContainer');

    document.getElementById('exportCsvBtn').href = `<?php echo BASE_URL; ?>api/reports.php?type=export_credit_csv&from=${from}&to=${to}`;
    const pdfBtn = document.getElementById('exportPdfBtn');
    pdfBtn.dataset.from = from;
    pdfBtn.dataset.to = to;
}

// Export PDF
async function exportPDF(){
    const pdfBtn = document.getElementById('exportPdfBtn');
    const from = pdfBtn.dataset.from;
    const to = pdfBtn.dataset.to;
    if(!from || !to) return alert("Please generate the report first.");
    const query = new URLSearchParams({from,to}).toString();
    const res = await fetch(`<?php echo BASE_URL; ?>api/reports.php?type=credit_by_date&${query}`);
    const htmlText = await res.text();
    const parser = new DOMParser();
    const doc = parser.parseFromString(htmlText,'text/html');
    const table = doc.querySelector('table');
    if(!table) return alert("No table data found to export.");
    const { jsPDF } = window.jspdf;
    const docPDF = new jsPDF('l','pt','a4');
    const headers = Array.from(table.querySelectorAll('thead th')).map(th=>th.innerText.trim());
    const data = Array.from(table.querySelectorAll('tbody tr')).map(tr=>Array.from(tr.querySelectorAll('td')).map(td=>td.innerText.trim()));
    docPDF.autoTable({ head:[headers], body:data, startY:20, theme:'grid', styles:{overflow:'linebreak',cellPadding:6,fontSize:10}, headStyles:{fillColor:[52,58,64],textColor:255,fontStyle:'bold'} });
    docPDF.save(`credit_report_${from}_to_${to}.pdf`);
}

// Search by Credit ID
function searchByCreditId(e){
    e.preventDefault();
    const creditId = document.getElementById('creditIdSearch').value.trim();
    if(!creditId) return alert("Enter a Credit ID.");
    loadReport('credit_by_id', {credit_id: creditId}, 'creditByIdContainer');
}

// Payment modal functions
function openPaymentModal(creditId){
    document.getElementById('paymentCreditId').value = creditId;
    document.getElementById('paymentAmount').value = '';
    document.getElementById('paymentModal').style.display = 'block';
    document.getElementById('modalOverlay').style.display = 'block';
}
function closeModal(){
    document.getElementById('paymentModal').style.display = 'none';
    document.getElementById('modalOverlay').style.display = 'none';
}

// Submit payment
async function submitPayment(){
    const creditId = document.getElementById('paymentCreditId').value;
    const amount = parseFloat(document.getElementById('paymentAmount').value);
    if(!amount || amount <=0){ alert('Enter valid amount'); return; }
    try {
        const res = await fetch('<?php echo BASE_URL; ?>api/credit_payment.php',{
            method:'POST',
            headers:{'Content-Type':'application/json'},
            body:JSON.stringify({credit_id:creditId,amount})
        });
        const data = await res.json();
        if(data.success){
            alert('Payment recorded. New Balance: ₦'+data.new_balance.toFixed(2));
            closeModal();
            // Refresh report
            const from = document.getElementById('fromDate').value;
            const to = document.getElementById('toDate').value;
            if(from && to) loadReport('credit_by_date',{from,to},'creditReportContainer');
        } else alert('Failed: '+data.message);
    } catch(err){ alert('Error: '+err); }
}
</script>
</body>
</html>
