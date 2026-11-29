<?php
require_once __DIR__ . '/auth_guard.php';

$requestMethod = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if ($requestMethod === 'POST') {
    admin_require_csrf_post();
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires' => time() - 42000,
            'path' => $params['path'] ?: '/',
            'domain' => $params['domain'] ?? '',
            'secure' => (bool) ($params['secure'] ?? false),
            'httponly' => (bool) ($params['httponly'] ?? true),
            'samesite' => $params['samesite'] ?? 'Lax',
        ]);
    }
    session_destroy();
    header('Location: index.php');
    exit;
} elseif (!in_array($requestMethod, ['GET', 'HEAD'], true)) {
    http_response_code(405);
    header('Allow: GET, HEAD, POST');
    exit('Method not allowed.');
}

$token = htmlspecialchars($_SESSION['admin_csrf_token'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?><!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Admin sign out</title><link rel="stylesheet" href="css/login.css"></head>
<body><main class="form"><h2>Sign out of the admin panel?</h2><form method="post" action="logout.php"><input type="hidden" name="csrf_token" value="<?php echo $token; ?>"><button type="submit">Sign out</button><a href="dashboard.php">Cancel</a></form></main></body></html>
