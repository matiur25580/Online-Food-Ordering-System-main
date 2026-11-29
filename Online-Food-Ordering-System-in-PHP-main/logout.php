<?php
require_once __DIR__ . '/connection/session.php';

$requestMethod = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if ($requestMethod === 'POST') {
    app_require_csrf_post();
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
    header('Location: login.php');
    exit;
}
if ($requestMethod !== 'GET' && $requestMethod !== 'HEAD') {
    http_response_code(405);
    header('Allow: GET, HEAD, POST');
    exit('Method not allowed.');
}

$token = htmlspecialchars(app_csrf_token(), ENT_QUOTES, 'UTF-8');
?><!DOCTYPE html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Sign out</title><link href="css/bootstrap.min.css" rel="stylesheet"><link href="css/style.css" rel="stylesheet"></head>
<body><main class="container m-t-30"><h1>Sign out</h1><p>Are you sure you want to sign out of your account?</p><form method="post" action="logout.php"><input type="hidden" name="csrf_token" value="<?php echo $token; ?>"><button class="btn btn-danger" type="submit">Sign out</button> <a class="btn btn-default" href="index.php">Cancel</a></form></main></body>
</html>
