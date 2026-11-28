<?php
/**
 * Central authorization gate for the legacy administration area.
 * Include this file before any HTML or output in every protected admin page.
 */
if (session_status() !== PHP_SESSION_ACTIVE) {
    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params([
        'httponly' => true,
        'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off'),
        'samesite' => 'Lax',
        'path' => '/',
    ]);
    session_start();
}

if (!isset($_SESSION['adm_id']) || !ctype_digit((string) $_SESSION['adm_id']) || (int) $_SESSION['adm_id'] < 1) {
    http_response_code(401);
    header('Location: index.php');
    exit;
}

if (empty($_SESSION['admin_csrf_token'])) {
    $_SESSION['admin_csrf_token'] = bin2hex(random_bytes(32));
}

/** Reject state-changing admin requests without a same-session CSRF token. */
function admin_require_csrf_post(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        http_response_code(405);
        header('Allow: POST');
        exit('Method not allowed.');
    }
    $submitted = $_POST['csrf_token'] ?? '';
    $expected = $_SESSION['admin_csrf_token'] ?? '';
    if (!is_string($submitted) || !is_string($expected) || $expected === '' || !hash_equals($expected, $submitted)) {
        http_response_code(403);
        exit('Invalid security token. Please refresh and try again.');
    }
}

function admin_csrf_input(): string
{
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars($_SESSION['admin_csrf_token'], ENT_QUOTES, 'UTF-8') . '">';
}


/** Validate and store an uploaded raster image using its detected content type. */
function admin_store_image(array $upload, string $directory): ?string
{
    if (($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK ||
        empty($upload['tmp_name']) || !is_uploaded_file($upload['tmp_name'])) {
        return null;
    }
    $size = (int) ($upload['size'] ?? 0);
    if ($size < 1 || $size > 1024 * 1024) {
        return null;
    }
    $imageInfo = @getimagesize($upload['tmp_name']);
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($upload['tmp_name']);
    $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif'];
    if (!$imageInfo || !isset($extensions[$mime]) || ($imageInfo['mime'] ?? '') !== $mime) {
        return null;
    }
    $filename = bin2hex(random_bytes(16)) . '.' . $extensions[$mime];
    $target = rtrim($directory, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $filename;
    if (!is_dir($directory) || !is_writable($directory) || !move_uploaded_file($upload['tmp_name'], $target)) {
        return null;
    }
    return $filename;
}


/** Encode database values before rendering them in HTML text or attributes. */
function admin_escape($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
