<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/../config.php';

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_lifetime', 0);
    ini_set('session.gc_maxlifetime', 1800);
    session_start();
}

// Handle session timeout (30 min)
function handle_session_timeout(): void {
    if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > 1800)) {
        session_unset();
        session_destroy();
        redirect('login.php');
    }
}

handle_session_timeout();
$_SESSION['last_activity'] = time();

// --- User functions ---
function is_logged_in(): bool {
    return isset($_SESSION['user']);
}

function current_user(): ?array {
    return $_SESSION['user'] ?? null;
}

function is_admin(): bool {
    return is_logged_in() && ($_SESSION['user']['role'] === 'admin');
}

function is_sales(): bool {
    return is_logged_in() && in_array($_SESSION['user']['role'], ['sales', 'admin']);
    // For strict sales-only: return is_logged_in() && $_SESSION['user']['role'] === 'sales';
}

function require_login(): void {
    if (!is_logged_in()) {
        redirect('login.php');
    }
}

function require_role(array $roles = []): void {
    if (!is_logged_in() || !in_array($_SESSION['user']['role'], $roles)) {
        http_response_code(403);
        echo "<h2>Forbidden</h2>";
        exit;
    }
}

// --- Utility functions ---
function redirect(string $path): void {
    $url = rtrim(BASE_URL, '/') . '/' . ltrim($path, '/');
    header("Location: $url");
    exit;
}

function json_response($data, int $code = 200): void {
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

function sanitize(?string $str): string {
    return htmlspecialchars($str ?? '', ENT_QUOTES, 'UTF-8');
}

function csrf_token(): string {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function verify_csrf(string $token): bool {
    return isset($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $token);
}

function get_settings() {
    $pdo = db();
    $stmt = $pdo->query("SELECT * FROM settings LIMIT 1");
    $settings = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$settings) {
        $settings = [
            'company_name' => 'My Company',
            'company_logo' => ''
        ];
    }

    return $settings;
}
