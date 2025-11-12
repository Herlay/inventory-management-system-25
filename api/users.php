<?php
require_once __DIR__ . '/../core/helpers.php';
require_login(); 
require_role(['admin']);

$pdo = db();
$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $rows = $pdo->query("SELECT id, username, role FROM users ORDER BY id ASC")->fetchAll();
    json_response($rows);
}

if ($method === 'POST') {
    if (!verify_csrf($_POST['csrf'] ?? '')) {
        json_response(['error' => 'Invalid CSRF'], 400);
    }

    $id = (int)($_POST['id'] ?? 0);
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? 'sales';

    if ($id > 0) {
        // Update existing user
        if ($password) {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE users SET username=?, role=?, password=? WHERE id=?");
            $stmt->execute([$username, $role, $hash, $id]);
        } else {
            $stmt = $pdo->prepare("UPDATE users SET username=?, role=? WHERE id=?");
            $stmt->execute([$username, $role, $id]);
        }
        json_response(['success' => true]);
    } else {
        // Insert new user
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO users (username,password,role) VALUES (?,?,?)");
        $stmt->execute([$username, $hash, $role]);

        $newId = $pdo->lastInsertId();
        $user = $pdo->prepare("SELECT id, username, role FROM users WHERE id=?");
        $user->execute([$newId]);
        json_response(['success' => true, 'user' => $user->fetch()]);
    }
}

if ($method === 'DELETE') {
    $input = json_decode(file_get_contents("php://input"), true);
    $id = (int)($input['id'] ?? 0);

    if ($id > 0) {
        $stmt = $pdo->prepare("DELETE FROM users WHERE id=?");
        $stmt->execute([$id]);
        json_response(['success' => true]);
    } else {
        json_response(['error' => 'Invalid ID'], 400);
    }
}

?>
