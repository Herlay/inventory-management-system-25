<?php
require_once __DIR__ . '/../core/helpers.php';
require_login();
require_role(['admin']);

$pdo    = db();
$method = $_SERVER['REQUEST_METHOD'];

/**
 * GET  -> return JSON array of supplier names (for product datalists)
 * POST -> insert (then redirect back). No JSON body.
 * DELETE -> JSON {success:true} or {error:"..."} (so frontend can reload like stock delete)
 */

if ($method === 'GET') {
    $rows = $pdo->query("SELECT name FROM suppliers ORDER BY name ASC")->fetchAll(PDO::FETCH_COLUMN);
    json_response($rows);
}

if ($method === 'POST') {
    if (!verify_csrf($_POST['csrf'] ?? '')) {
        http_response_code(400);
        exit('Invalid CSRF');
    }

    $name = trim($_POST['name'] ?? '');
    if ($name !== '') {
        // Prevent duplicates (case-insensitive)
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM suppliers WHERE LOWER(name)=LOWER(?)");
        $stmt->execute([$name]);
        if ((int)$stmt->fetchColumn() === 0) {
            $stmt = $pdo->prepare("INSERT INTO suppliers (name, created_at) VALUES (?, NOW())");
            $stmt->execute([$name]);
        }
    }
    $back = $_SERVER['HTTP_REFERER'] ?? (BASE_URL . 'admin/stock.php');
    header("Location: $back");
    exit;
}

if ($method === 'DELETE') {
    $id = (int)($_GET['id'] ?? 0);
    if ($id > 0) {
        $stmt = $pdo->prepare("DELETE FROM suppliers WHERE id=?");
        $stmt->execute([$id]);
        json_response(['success' => true]);
    }
    json_response(['error' => 'Invalid ID'], 400);
}

http_response_code(405);
json_response(['error' => 'Method not allowed'], 405);
