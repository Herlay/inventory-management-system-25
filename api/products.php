<?php
require_once __DIR__ . '/../core/helpers.php';
require_login(); 
require_role(['admin','sales']);

$pdo = db();
$method = $_SERVER['REQUEST_METHOD'];

// --- GET PRODUCTS ---
if ($method === 'GET') {
    $q = trim($_GET['q'] ?? '');
    $stmt = $pdo->prepare("
        SELECT * FROM products 
        WHERE name LIKE ? OR category LIKE ? OR supplier LIKE ?
        ORDER BY id ASC
    ");
    $stmt->execute(['%' . $q . '%', '%' . $q . '%', '%' . $q . '%']);
    json_response($stmt->fetchAll());
}

// --- CREATE / UPDATE PRODUCT ---
if ($method === 'POST') {
    if (!verify_csrf($_POST['csrf'] ?? '')) {
        json_response(['error'=>'Invalid CSRF'], 400);
    }

    $id = $_POST['id'] ?? '';
    $data = [
        'name'          => trim($_POST['name'] ?? ''),
        'category'      => trim($_POST['category'] ?? ''),
        'quantity'      => (int)($_POST['quantity'] ?? 0),
        'unit'          => trim($_POST['unit'] ?? ''),   
        'cost_price'    => (float)($_POST['cost_price'] ?? 0),
        'selling_price' => (float)($_POST['selling_price'] ?? 0),
        'supplier'      => trim($_POST['supplier'] ?? '')
    ];

    // Updating an existing product
    if ($id) {
        $stmt = $pdo->prepare("UPDATE products 
                               SET name=?, category=?, quantity=?, unit=?, cost_price=?, selling_price=?, supplier=? 
                               WHERE id=?");
        $stmt->execute([
            $data['name'], $data['category'], $data['quantity'], 
            $data['unit'], $data['cost_price'], $data['selling_price'], 
            $data['supplier'], $id
        ]);
        json_response(['success'=>true,'message'=>'Updated']);
    } else {
        // Check for duplicate product (same name + category + supplier)
        $stmt = $pdo->prepare("SELECT id FROM products WHERE name=? AND category=? AND supplier=? LIMIT 1");
        $stmt->execute([$data['name'], $data['category'], $data['supplier']]);
        $existing = $stmt->fetch();

        if ($existing) {
            
            json_response([
                'error'=>"Product already exists",
                'existing_id'=>$existing['id']
            ], 400);
        }

      
        $stmt = $pdo->prepare("INSERT INTO products 
                               (name, category, quantity, unit, cost_price, selling_price, supplier, date_added) 
                               VALUES (?,?,?,?,?,?,?,NOW())");
        $stmt->execute([
            $data['name'], $data['category'], $data['quantity'], 
            $data['unit'], $data['cost_price'], $data['selling_price'], 
            $data['supplier']
        ]);
        json_response([
            'success'=>true,
            'message'=>'Created',
            'id'=>$pdo->lastInsertId()
        ]);
    }
}

// --- DELETE PRODUCT ---
if ($method === 'DELETE') {
    parse_str(file_get_contents("php://input"), $del);
    $id = (int)($del['id'] ?? $_GET['id'] ?? 0);
    if ($id > 0) {
        $stmt = $pdo->prepare("DELETE FROM products WHERE id=?");
        $stmt->execute([$id]);
        json_response(['success'=>true]);
    }
    json_response(['error'=>'Invalid ID'], 400);
}
