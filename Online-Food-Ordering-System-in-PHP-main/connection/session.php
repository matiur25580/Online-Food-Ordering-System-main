<?php
/**
 * Shared hardened session and CSRF primitives for customer authentication.
 * Include before any response output.
 */
if (session_status() !== PHP_SESSION_ACTIVE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_trans_sid', '0');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    if (!session_start()) {
        http_response_code(500);
        exit('Unable to initialize a secure session.');
    }
}

function app_csrf_token(): string
{
    if (!isset($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token']) || strlen($_SESSION['csrf_token']) !== 64) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function app_csrf_request_is_valid($method, $submitted, $expected): bool
{
    return $method === 'POST' && is_string($submitted) && is_string($expected)
        && $expected !== '' && hash_equals($expected, $submitted);
}

function app_require_csrf_post(): void
{
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    if ($method !== 'POST') {
        http_response_code(405);
        header('Allow: POST');
        exit('Method not allowed.');
    }
    $submitted = $_POST['csrf_token'] ?? '';
    $expected = $_SESSION['csrf_token'] ?? '';
    if (!app_csrf_request_is_valid($method, $submitted, $expected)) {
        http_response_code(403);
        exit('Invalid request token.');
    }
}
function app_require_active_customer(mysqli $db): int
{
    $userId = $_SESSION['user_id'] ?? null;
    if (!is_int($userId) && !(is_string($userId) && ctype_digit($userId))) {
        header('Location: login.php');
        exit;
    }
    $userId = (int) $userId;
    if ($userId < 1) {
        unset($_SESSION['user_id']);
        header('Location: login.php');
        exit;
    }

    $stmt = mysqli_prepare($db, 'SELECT status FROM users WHERE u_id = ? LIMIT 1');
    if (!$stmt) {
        error_log('Active customer session check preparation failed: ' . mysqli_error($db));
        http_response_code(500);
        exit('Unable to verify your account right now.');
    }
    mysqli_stmt_bind_param($stmt, 'i', $userId);
    if (!mysqli_stmt_execute($stmt)) {
        error_log('Active customer session check failed: ' . mysqli_stmt_error($stmt));
        mysqli_stmt_close($stmt);
        http_response_code(500);
        exit('Unable to verify your account right now.');
    }
    $result = mysqli_stmt_get_result($stmt);
    $row = $result ? mysqli_fetch_assoc($result) : null;
    mysqli_stmt_close($stmt);

    if (!$row || (int) ($row['status'] ?? 0) !== 1) {
        unset($_SESSION['user_id']);
        session_regenerate_id(true);
        header('Location: login.php?account=unavailable', true, 303);
        exit;
    }
    return $userId;
}
