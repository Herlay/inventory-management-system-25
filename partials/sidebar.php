<?php require_once __DIR__ . '/../core/helpers.php'; ?>
<aside class="sidebar">
  <nav>
    <?php if (is_admin()): ?>
      <a href="<?php echo BASE_URL; ?>sales/index.php">
        <i class="fa-solid fa-cash-register"></i> Sales
      </a>
      <a href="<?php echo BASE_URL; ?>admin/index.php">
        <i class="fa-solid fa-gauge-high"></i> Dashboard
      </a>
      <a href="<?php echo BASE_URL; ?>admin/products.php">
        <i class="fa-solid fa-boxes-stacked"></i> Products
      </a>
      <a href="<?php echo BASE_URL; ?>admin/quotations.php">
        <i class="fa-solid fa-file-invoice"></i> Quotations
      </a>
      <a href="<?php echo BASE_URL; ?>admin/stock.php">
        <i class="fa-solid fa-warehouse"></i> Stock
      </a>
      <a href="<?php echo BASE_URL; ?>admin/reports.php">
        <i class="fa-solid fa-chart-line"></i> Sales Reports
      </a>
      <a href="<?php echo BASE_URL; ?>admin/deposits.php">
        <i class="fa-solid fa-money-bill-wave"></i> Deposits
      </a>
      <a href="<?php echo BASE_URL; ?>admin/users.php">
        <i class="fa-solid fa-users"></i> Users
      </a>
      <a href="<?php echo BASE_URL; ?>admin/credits.php">
        <i class="fa-solid fa-hand-holding-dollar"></i> Credit
      </a>
      <a href="<?php echo BASE_URL; ?>admin/credit_management.php">
        <i class="fa-solid fa-money-check-dollar"></i> Credit Payment
      </a>
      <a href="<?php echo BASE_URL; ?>admin/settings.php">
        <i class="fa-solid fa-gear"></i> Settings
      </a>


    <?php else: ?>
      <a href="<?php echo BASE_URL; ?>sales/index.php">
        <i class="fa-solid fa-cash-register"></i> Sales Dashboard
      </a>
      <a href="<?php echo BASE_URL; ?>sales/sales_product.php">
        <i class="fa-solid fa-boxes-stacked"></i> Products
      </a>
      <a href="<?php echo BASE_URL; ?>admin/deposits.php">
        <i class="fa-solid fa-money-bill-wave"></i> Deposits
      </a>
      <a href="<?php echo BASE_URL; ?>admin/quotations.php">
        <i class="fa-solid fa-file-invoice"></i> Quotation
      </a>
      <a href="<?php echo BASE_URL; ?>admin/reports.php">
        <i class="fa-solid fa-chart-line"></i> Sales Reports
      </a>
      <a href="<?php echo BASE_URL; ?>admin/credits.php">
        <i class="fa-solid fa-hand-holding-dollar"></i> Sell Credit
      </a>
       <a href="<?php echo BASE_URL; ?>admin/credit_management.php">
        <i class="fa-solid fa-money-check-dollar"></i></i> Credit Payment
      </a>
    <?php endif; ?>
  </nav>
</aside>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer" />

<style>
.sidebar {
  background: #162030;
  min-height: 100vh;
  width: 220px;
  padding-top: 20px;
}

.sidebar nav a {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 12px 20px;
  text-decoration: none;
  color: #fff;
  font-size: 15px;
  transition: background 0.3s ease;
}

.sidebar nav a i {
  font-size: 18px;
  min-width: 22px;
  text-align: center;
}

.sidebar nav a:hover {
  background: #1d293b;
  border-radius: 6px;
}

.sidebar nav a.active {
  background: #007bff;
  color: #fff;
  border-radius: 6px;
}
</style>
