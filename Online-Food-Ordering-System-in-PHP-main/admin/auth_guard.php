<?php
/**
 * Central authorization and CSRF gate for protected administration pages.
 * Include before any response output.
 */
require_once __DIR__ . '/../connection/session.php';

$adminSessionId = $_SESSION['adm_id'] ?? null;
if ((!is_int($adminSessionId) && !(is_string($adminSessionId) && ctype_digit($adminSessionId))) ||
    (int) $adminSessionId < 1) {
    header('Location: index.php');
    exit;
}

require_once __DIR__ . '/../connection/connect.php';

$adminSessionId = (int) $adminSessionId;
$adminLookup = mysqli_prepare($db, 'SELECT adm_id, password FROM admin WHERE adm_id = ? LIMIT 1');
if (!$adminLookup) {
    error_log('Admin session validation prepare failed: ' . mysqli_error($db));
    http_response_code(500);
    exit('Unable to verify the administration session right now.');
}
mysqli_stmt_bind_param($adminLookup, 'i', $adminSessionId);
if (!mysqli_stmt_execute($adminLookup)) {
    error_log('Admin session validation failed: ' . mysqli_stmt_error($adminLookup));
    mysqli_stmt_close($adminLookup);
    http_response_code(500);
    exit('Unable to verify the administration session right now.');
}
$adminResult = mysqli_stmt_get_result($adminLookup);
$adminRecord = $adminResult ? mysqli_fetch_assoc($adminResult) : null;
mysqli_stmt_close($adminLookup);

$storedFingerprint = $_SESSION['admin_password_fingerprint'] ?? null;
$currentFingerprint = $adminRecord && is_string($adminRecord['password'] ?? null)
    ? hash('sha256', $adminRecord['password'])
    : '';
if (!$adminRecord || !is_string($storedFingerprint) || strlen($storedFingerprint) !== 64 ||
    !hash_equals($currentFingerprint, $storedFingerprint)) {
    unset($_SESSION['adm_id'], $_SESSION['admin_csrf_token'], $_SESSION['admin_password_fingerprint']);
    session_regenerate_id(true);
    header('Location: index.php?session=expired', true, 303);
    exit;
}

if (!isset($_SESSION['admin_csrf_token']) || !is_string($_SESSION['admin_csrf_token']) ||
    !preg_match('/^[a-f0-9]{64}$/', $_SESSION['admin_csrf_token'])) {
    $_SESSION['admin_csrf_token'] = bin2hex(random_bytes(32));
}

function admin_html_escape($value): string
{
    return htmlspecialchars(is_scalar($value) ? (string) $value : '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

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
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars($_SESSION['admin_csrf_token'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '">';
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
