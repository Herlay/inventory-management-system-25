<?php
require_once __DIR__ . '/../core/helpers.php';
require_once __DIR__ . '/../core/db.php';

require_login();
require_role(['admin']);

$pdo = db();

// ================== LOAD SETTINGS ==================
$stmt = $pdo->query("SELECT * FROM settings LIMIT 1");
$settings = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$settings) {
    $settings = [
        'company_name' => 'My Company',
        'company_logo' => '',
        'company_address' => '',
        'company_phone' => ''
    ];
}

// ================== UPDATE GENERAL SETTINGS ==================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_settings'])) {
    $company_name = trim($_POST['company_name'] ?? '');
    $company_address = trim($_POST['company_address'] ?? '');
    $company_phone = trim($_POST['company_phone'] ?? '');
    $company_logo = $settings['company_logo'];

    // --- File Upload ---
    if (!empty($_FILES['company_logo']['name'])) {
        $uploadDir = __DIR__ . '/../uploads/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }

        $fileName   = time() . '_' . basename($_FILES['company_logo']['name']);
        $targetFile = $uploadDir . $fileName;

        $allowedTypes = ['image/jpeg', 'image/png', 'image/jpg', 'image/gif'];
        if (in_array($_FILES['company_logo']['type'], $allowedTypes)) {
            if (move_uploaded_file($_FILES['company_logo']['tmp_name'], $targetFile)) {
                $company_logo = 'uploads/' . $fileName;
            }
        }
    }

    // --- Delete Logo ---
    if (!empty($_POST['delete_logo']) && $_POST['delete_logo'] == '1') {
        $company_logo = '';
    }

    $exists = $pdo->query("SELECT COUNT(*) FROM settings")->fetchColumn();
    if ($exists) {
        $stmt = $pdo->prepare("UPDATE settings SET company_name=?, company_logo=?, company_address=?, company_phone=? WHERE id=1");
        $stmt->execute([$company_name, $company_logo, $company_address, $company_phone]);
    } else {
        $stmt = $pdo->prepare("INSERT INTO settings (id, company_name, company_logo, company_address, company_phone) VALUES (1, ?, ?, ?, ?)");
        $stmt->execute([$company_name, $company_logo, $company_address, $company_phone]);
    }

    header("Location: settings.php?success=1");
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Settings</title>
<link rel="stylesheet" href="<?php echo BASE_URL; ?>public/css/styles.css">
<style>
body { font-family: 'Segoe UI', sans-serif; background: #f5f6fa; color: #333; margin: 0; }
.layout { display: flex; }
main.content { flex: 1; padding: 30px; }
.content-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
.content-header h2 { margin: 0; font-size: 1.8rem; font-weight: 600; }
.settings-card {
    background: #fff; border-radius: 10px; padding: 25px 30px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.05); max-width: 100%; margin-bottom: 30px;
}
.form-grid { display: grid; grid-template-columns: 1fr; gap: 20px; }
.form-grid label { display: block; margin-bottom: 5px; font-weight: bold; }
.form-grid input[type="text"], .form-grid input[type="file"] {
    width: 100%; padding: 10px 12px; border-radius: 6px;
    border: 1px solid #ccc; font-size: 0.95rem;
}
.form-grid input:focus { border-color: #162030ff; box-shadow: 0 0 5px rgba(26,115,232,0.3); outline: none; }
.btn { border: none; cursor: pointer; font-size: 0.95rem; font-weight: 500;
    transition: all 0.2s ease-in-out; border-radius: 6px; padding: 10px 18px;
    color: #fff; background: #6c757d; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
.btn.success { background: #162030ff; }
.btn.success:hover { background: #1d293b; }
.btn.danger { background: #e74a3b; }
.btn.danger:hover { background: #c5302b; }
.settings-logo-preview img { max-height: 60px; margin-top: 10px; border-radius: 6px; }
.section-title { font-size: 1.4rem; margin-bottom: 15px; font-weight: 600; }
.delete-logo { margin-top: 10px; display: block; }
</style>
</head>
<body>
<?php include __DIR__ . '/../partials/header.php'; ?>
<div class="layout">
  <?php include __DIR__ . '/../partials/sidebar.php'; ?>
  <main class="content">
    <div class="content-header">
      <h2>Settings</h2>
    </div>

    <?php if (isset($_GET['success'])): ?>
      <p style="color: green; margin-bottom: 15px;">✅ Settings updated successfully!</p>
    <?php endif; ?>

    <div class="settings-card">
      <h3 class="section-title">General Settings</h3>
      <form method="POST" class="form-grid" enctype="multipart/form-data">
        <div>
          <label>Company Name</label>
          <input type="text" name="company_name" value="<?= htmlspecialchars($settings['company_name']); ?>" required>
        </div>
        <div>
          <label>Company Logo (Upload)</label>
          <input type="file" name="company_logo" accept="image/*">
          <?php if (!empty($settings['company_logo'])): ?>
            <div class="settings-logo-preview">
              <img src="<?= BASE_URL . htmlspecialchars($settings['company_logo']); ?>" alt="Company Logo">
              <label class="delete-logo">
                <input type="checkbox" name="delete_logo" value="1"> Remove Logo
              </label>
            </div>
          <?php endif; ?>
        </div>
        <div>
          <label>Company Address</label>
          <input type="text" name="company_address" value="<?= htmlspecialchars($settings['company_address'] ?? ''); ?>">
        </div>
        <div>
          <label>Company Phone Number</label>
          <input type="text" name="company_phone" value="<?= htmlspecialchars($settings['company_phone'] ?? ''); ?>">
        </div>
        <button type="submit" name="update_settings" class="btn success">💾 Save Settings</button>
      </form>
    </div>
  </main>
</div>
</body>
</html>
