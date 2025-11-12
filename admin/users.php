<?php
require_once __DIR__ . '/../core/helpers.php';
require_login(); 
require_role(['admin']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Users</title>

  <!-- CSS -->
  <link rel="stylesheet" href="<?php echo BASE_URL; ?>public/css/styles.css">
  <link rel="stylesheet" href="<?php echo BASE_URL; ?>public/css/users.css">
  <link rel="stylesheet" href="<?php echo BASE_URL; ?>public/css/header.css">

  <!-- JS -->
  <script defer src="<?php echo BASE_URL; ?>public/js/app.js"></script>
  <script defer src="<?php echo BASE_URL; ?>public/js/users.js"></script>
</head>
<body>
  <?php include __DIR__ . '/../partials/header.php'; ?>
  <div class="layout">
    <?php include __DIR__ . '/../partials/sidebar.php'; ?>

    <!-- Main Content -->
    <main class="content">
      <div class="content-header">
        <h2>Users</h2>
        <button class="btn primary" data-open-modal="#userModal">+ Add User</button>
      </div>

      <!-- Users Table -->
      <table class="table" id="usersTable">
        <thead>
          <tr>
            <th>ID</th>
            <th>Username</th>
            <th>Role</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <!-- JS will populate here -->
          <tr class="no-products-row"><td colspan="4">No users found</td></tr>
        </tbody>
      </table>
    </main>
  </div>

  <!-- User Modal -->
  <div class="modal" id="userModal">
    <div class="modal-content">
      <h3 id="userModalTitle">Add User</h3>
      <form id="userForm">
        <input type="hidden" name="id" id="u_id">
        <input type="hidden" name="csrf" value="<?php echo csrf_token(); ?>">

        <div class="form-grid">
          <div class="col-2">
            <label for="u_username">Username</label>
            <input name="username" id="u_username" required>
          </div>

          <div>
            <label for="u_password">Password</label>
            <input type="password" name="password" id="u_password">
          </div>

          <div>
            <label for="u_role">Role</label>
            <select name="role" id="u_role" required>
              <option value="sales">Sales</option>
              <option value="admin">Admin</option>
            </select>
          </div>
        </div>

        <div class="modal-actions">
          <button type="button" class="btn" data-close-modal>Cancel</button>
          <button class="btn primary" type="submit">Save</button>
        </div>
      </form>
    </div>
  </div>
</body>
</html>
