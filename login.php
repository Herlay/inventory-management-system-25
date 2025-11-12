<?php
require_once __DIR__ . '/core/helpers.php';
require_once __DIR__ . '/core/db.php';

// Redirect if already logged in
if (is_logged_in()) {
    if (is_admin()) {
        redirect('admin/index.php');
    } else {
        redirect('sales/index.php');
    }
}

$error = '';

// Handle login submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!$username || !$password) {
        $error = "Username and password are required.";
    } else {
        $stmt = db()->prepare("SELECT * FROM users WHERE username = ? LIMIT 1");
        $stmt->execute([$username]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC); // Fetch as associative array

        if ($user && password_verify($password, $user['password'])) {
            // Store username and role as strings to session
            $_SESSION['user'] = [
                'id' => $user['id'],
                'username' => (string) $user['username'],
                'role' => (string) $user['role']
            ];
            $_SESSION['last_activity'] = time();

            // Redirect based on role
            if ($user['role'] === 'admin') {
                redirect('admin/index.php');
            } else {
                redirect('sales/index.php');
            }
        } else {
            $error = "Invalid credentials.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Login - <?php echo APP_NAME; ?></title>
  <link rel="stylesheet" href="<?php echo BASE_URL; ?>public/css/login.css">
</head>
<body class="auth-body">
  <div class="auth-card">
    <h1>Login</h1>

    <?php if ($error): ?>
      <div class="alert alert-danger"><?php echo sanitize($error); ?></div>
    <?php endif; ?>

    <form method="POST" action="">
      <div class="form-group">
        <label>Username</label>
        <input type="text" name="username" required>
      </div>
      <div class="form-group">
        <label>Password</label>
        <input type="password" name="password" required>
      </div>
      <button type="submit" class="btn primary w-100">Sign in</button>
    </form>
  </div>
</body>
</html>
