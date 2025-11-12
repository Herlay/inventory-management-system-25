<?php
require_once __DIR__ . '/../core/helpers.php';
require_login();
require_role(['admin']);

$pdo    = db();
$method = $_SERVER['REQUEST_METHOD'];

/**
 * GET  -> return JSON array of category names (for product datalists)
 * POST -> insert (then redirect back). No JSON body.
 * DELETE -> JSON {success:true} or {error:"..."} (so frontend can reload like stock delete)
 */

if ($method === 'GET') {
    $rows = $pdo->query("SELECT name FROM categories ORDER BY name ASC")->fetchAll(PDO::FETCH_COLUMN);
    json_response($rows);
}

if ($method === 'POST') {
    if (!verify_csrf($_POST['csrf'] ?? '')) {
        // Keep behavior simple; you can change to redirect if you prefer.
        http_response_code(400);
        exit('Invalid CSRF');
    }

    $name = trim($_POST['name'] ?? '');
    if ($name !== '') {
        // Prevent duplicates (case-insensitive)
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM categories WHERE LOWER(name)=LOWER(?)");
        $stmt->execute([$name]);
        if ((int)$stmt->fetchColumn() === 0) {
            $stmt = $pdo->prepare("INSERT INTO categories (name, created_at) VALUES (?, NOW())");
            $stmt->execute([$name]);
        }
    }
    // Redirect back to the page that submitted the form so the new row is visible immediately.
    $back = $_SERVER['HTTP_REFERER'] ?? (BASE_URL . 'admin/stock.php');
    header("Location: $back");
    exit;
}

if ($method === 'DELETE') {
    // Match your stock delete style: read id from query string and return JSON
    $id = (int)($_GET['id'] ?? 0);
    if ($id > 0) {
        $stmt = $pdo->prepare("DELETE FROM categories WHERE id=?");
        $stmt->execute([$id]);
        json_response(['success' => true]);
    }
    json_response(['error' => 'Invalid ID'], 400);
}

// Fallback
http_response_code(405);
json_response(['error' => 'Method not allowed'], 405);
