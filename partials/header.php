<?php 
require_once __DIR__ . '/../core/helpers.php'; 
$settings = get_settings(); 
?>
<header class="topbar">
  <div class="brand">
    <?php if (!empty($settings['company_logo'])): ?>
      <img src="<?php echo BASE_URL . htmlspecialchars($settings['company_logo']); ?>" 
           alt="Company Logo" class="company-logo">
    <?php endif; ?>
    <span class="company-name"><?php echo htmlspecialchars($settings['company_name']); ?></span>
  </div>

  <div class="user-actions">
    <span>
      <?php echo sanitize(current_user()['username'] ?? ''); ?> 
      (<?php echo sanitize(current_user()['role'] ?? ''); ?>)
    </span>
    <a class="btn logout-btn" href="<?php echo BASE_URL; ?>logout.php">Logout</a>
  </div>

  <link rel="stylesheet" href="<?php echo BASE_URL; ?>public/css/header.css">
</header>

<style>
  .topbar {
    display: flex; 
    justify-content: space-between; 
    align-items: center; 
    padding: 10px 20px; 
    background: #162030ff; 
    color: #fff;
  }
  .brand {
    display: flex; 
    align-items: center;
    gap: 10px;
  }
  .brand img.company-logo {
    height: 40px; 
    border-radius: 6px;
  }
  .company-name {
    font-size: 1.2rem; 
    font-weight: 600;
  }
  .user-actions {
    display: flex; 
    align-items: center; 
    gap: 15px;
  }
  .logout-btn {
    background: #e74a3b;
    padding: 6px 12px;
    border-radius: 4px;
    color: #fff;
    text-decoration: none;
  }
  .logout-btn:hover {
    background: #c5302b;
  }
</style>
