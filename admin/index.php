<?php 
require_once __DIR__ . '/../core/helpers.php';
require_once __DIR__ . '/../core/db.php';

require_login();
require_role(['admin']);

$pdo = db();

// --- Fetch company settings ---
$settings = $pdo->query("SELECT * FROM settings LIMIT 1")->fetch(PDO::FETCH_ASSOC);
$companyName = $settings['company_name'] ?? 'My Company';
$companyLogo = $settings['company_logo'] ?? 'public/images/logo.png';

// --- Total Products ---
$totalProducts = $pdo->query("SELECT COUNT(*) AS c FROM products")->fetch()['c'] ?? 0;

// --- Today's Sales ---
$todaySalesStmt = $pdo->prepare("
    SELECT COALESCE(SUM(total),0) AS s
    FROM sales
    WHERE created_at >= :start_today 
      AND created_at < :start_tomorrow
");
$todaySalesStmt->execute([
    ':start_today' => date('Y-m-d 00:00:00'),
    ':start_tomorrow' => date('Y-m-d 00:00:00', strtotime('+1 day'))
]);
$todaySales = $todaySalesStmt->fetch()['s'] ?? 0;

// --- This Month's Sales ---
$monthSalesStmt = $pdo->prepare("
    SELECT COALESCE(SUM(total),0) AS s
    FROM sales
    WHERE created_at >= :start_month
      AND created_at < :start_next_month
");
$monthSalesStmt->execute([
    ':start_month' => date('Y-m-01 00:00:00'),
    ':start_next_month' => date('Y-m-01 00:00:00', strtotime('+1 month'))
]);
$monthSales = $monthSalesStmt->fetch()['s'] ?? 0;

// --- Stock Alerts ---
$lowStock = $pdo->query("SELECT COUNT(*) AS c FROM products WHERE quantity <= 5 AND quantity > 0")->fetch()['c'] ?? 0;
$outStock = $pdo->query("SELECT COUNT(*) AS c FROM products WHERE quantity <= 0")->fetch()['c'] ?? 0;

// --- Credit Sales Summary ---
$creditStmt = $pdo->prepare("
    SELECT 
        COALESCE(SUM(total_amount),0) AS total_credit,
        COALESCE(SUM(amount_paid),0) AS total_paid,
        COALESCE(SUM(total_amount - amount_paid),0) AS total_balance
    FROM credit_sales
    WHERE created_at >= :start_month
      AND created_at < :start_next_month
");
$creditStmt->execute([
    ':start_month' => date('Y-m-01 00:00:00'),
    ':start_next_month' => date('Y-m-01 00:00:00', strtotime('+1 month'))
]);
$creditSummary = $creditStmt->fetch(PDO::FETCH_ASSOC) ?: [
    'total_credit' => 0,
    'total_paid' => 0,
    'total_balance' => 0
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Dashboard</title>

<link rel="stylesheet" href="<?php echo BASE_URL; ?>public/css/styles.css">
<link rel="stylesheet" href="<?php echo BASE_URL; ?>public/css/header.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer" />
<script defer src="<?php echo BASE_URL; ?>public/js/app.js"></script>

<style>
body { background: #f4f6f9; font-family: 'Segoe UI', sans-serif; margin: 0; }
.layout { display: flex; min-height: 100vh; }
main.content { flex: 1; padding: 2.5rem; }

/* Dashboard header */
.dashboard-header { display: flex; align-items: center; gap: 15px; margin-bottom: 2rem; }
.dashboard-header img { height: 60px; border-radius: 8px; }
.dashboard-header h1 { font-size: 2rem; color: #333; margin: 0; font-weight: 700; }

/* Cards */
.cards { display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 2.5rem; margin-bottom: 3rem; }
.card { border-radius: 18px; padding: 3rem 1.5rem 2rem 1.5rem; color: #fff; text-align: center; position: relative; overflow: hidden; cursor: pointer; box-shadow: 0 10px 35px rgba(0,0,0,0.08); transition: transform 0.3s ease, box-shadow 0.3s ease; opacity: 0; transform: translateY(40px); animation: fadeSlideIn 0.8s ease forwards; }
.card:nth-child(1) { animation-delay: 0.2s; }
.card:nth-child(2) { animation-delay: 0.4s; }
.card:nth-child(3) { animation-delay: 0.6s; }
.card:nth-child(4) { animation-delay: 0.8s; }
.card:nth-child(5) { animation-delay: 1s; }
.card:nth-child(6) { animation-delay: 1.2s; }
@keyframes fadeSlideIn { from { opacity: 0; transform: translateY(40px); } to { opacity: 1; transform: translateY(0); } }
.card i { font-size: 5rem; position: absolute; top: 20px; right: 20px; opacity: 0.25; transform: rotate(15deg); transition: transform 0.3s ease, opacity 0.3s ease; }
.card h3 { font-size: 1.3rem; text-transform: uppercase; margin-bottom: 1rem; letter-spacing: 0.5px; color: #fff; }
.card p { font-size: 2.2rem; font-weight: 700; margin: 0; color: #fff; }
.card small { display:block; margin-top:0.5rem; font-size:1.3rem; font-weight:bolder; color:rgba(255,255,255,0.85); line-height:1.3; }
.card:hover { transform: translateY(-10px) scale(1.03); box-shadow: 0 18px 45px rgba(0,0,0,0.18); }
.card:hover i { opacity: 0.35; transform: rotate(0deg) scale(1.1); }
.card.products { background: linear-gradient(135deg, #5ac8fa, #4f86f7); }
.card.today    { background: linear-gradient(135deg, #95e4a7ff, #0b922aff); }
.card.month    { background: linear-gradient(135deg, #b59de2ff, #6f42c1); }
.card.warn     { background: linear-gradient(135deg, #e7c899ff, #e08b0bff); }
.card.danger   { background: linear-gradient(135deg, #e48e88ff, #f70000ff); }
.card.credit   { background: linear-gradient(135deg, #a00a2aff, #a326d4ff); }
@media (max-width: 768px) { .cards { gap: 2rem; } .card i { font-size: 4rem; top: 15px; right: 15px; } .card p { font-size: 2rem; } .card h3 { font-size: 1.1rem; } }
@media (max-width: 480px) { .cards { grid-template-columns: 1fr; gap: 1.5rem; } .card i { font-size: 3.5rem; top: 10px; right: 10px; } }
</style>
</head>
<body>
<?php include __DIR__ . '/../partials/header.php'; ?>
<div class="layout">
    <?php include __DIR__ . '/../partials/sidebar.php'; ?>
    <main class="content">

        <!-- Company Logo & Name -->
        <div class="dashboard-header">
            <img src="<?php echo BASE_URL . htmlspecialchars($companyLogo); ?>" alt="Company Logo">
            <h1><?php echo htmlspecialchars($companyName); ?></h1>
        </div>

        <div class="cards">
            <div class="card products" data-url="<?php echo BASE_URL; ?>admin/products.php" data-sidebar="products">
                <i class="fa-solid fa-boxes-stacked"></i>
                <h3>Total Products</h3>
                <p><?php echo (int)$totalProducts; ?></p>
            </div>
            <div class="card today" data-url="<?php echo BASE_URL; ?>admin/reports.php" data-sidebar="sales">
                <i class="fa-solid fa-sack-dollar"></i>
                <h3>Today’s Sales</h3>
                <p>₦<?php echo number_format($todaySales, 2); ?></p>
            </div>
            <div class="card month" data-url="<?php echo BASE_URL; ?>admin/reports.php" data-sidebar="sales">
                <i class="fa-solid fa-money-bill-wave"></i>
                <h3>This Month</h3>
                <p>₦<?php echo number_format($monthSales, 2); ?></p>
            </div>
            <div class="card credit" data-url="<?php echo BASE_URL; ?>admin/credit_management.php" data-sidebar="credit">
                <i class="fa-solid fa-file-invoice-dollar"></i>
                <h3>Credit This Month</h3>
                <p>₦<?php echo number_format($creditSummary['total_credit'], 2); ?></p>
                <small>
                    Paid: ₦<?php echo number_format($creditSummary['total_paid'], 2); ?><br>
                    Balance: ₦<?php echo number_format($creditSummary['total_balance'], 2); ?>
                </small>
            </div>
            <div class="card warn" data-url="<?php echo BASE_URL; ?>admin/reports.php" data-sidebar="stock">
                <i class="fa-solid fa-triangle-exclamation"></i>
                <h3>Low Stock</h3>
                <p><?php echo (int)$lowStock; ?></p>
            </div>
            <div class="card danger" data-url="<?php echo BASE_URL; ?>admin/reports.php" data-sidebar="stock">
                <i class="fa-solid fa-ban"></i>
                <h3>Out of Stock</h3>
                <p><?php echo (int)$outStock; ?></p>
            </div>
        </div>
    </main>
</div>

<script>
const cards = document.querySelectorAll('.card');
cards.forEach(card => {
    card.addEventListener('click', () => {
        const url = card.dataset.url;
        if(url) window.location.href = url;
        const sidebarKey = card.dataset.sidebar;
        sidebarLinks.forEach(link => {
            link.classList.remove('active');
            if(link.href.includes(sidebarKey)) link.classList.add('active');
        });
    });
});
sidebarLinks.forEach(link => {
    if(window.location.href.includes(link.getAttribute('href'))) link.classList.add('active');
});
</script>
</body>
</html>
