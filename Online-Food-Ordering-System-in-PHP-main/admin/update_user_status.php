<?php
declare(strict_types=1);

require_once __DIR__ . '/auth_guard.php';
require_once __DIR__ . '/../connection/connect.php';

admin_require_csrf_post();

$userId = filter_input(INPUT_POST, 'user_id', FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1],
]);
$targetValue = $_POST['status'] ?? null;
if (!$userId || !is_string($targetValue) || !in_array($targetValue, ['0', '1'], true)) {
    http_response_code(400);
    exit('Invalid customer status request.');
}
$targetStatus = (int) $targetValue;

$lookup = mysqli_prepare($db, 'SELECT status FROM users WHERE u_id = ? LIMIT 1');
if (!$lookup) {
    error_log('Admin customer status lookup prepare failed: ' . mysqli_error($db));
    http_response_code(500);
    exit('Unable to update this customer account right now.');
}
mysqli_stmt_bind_param($lookup, 'i', $userId);
if (!mysqli_stmt_execute($lookup)) {
    error_log('Admin customer status lookup failed: ' . mysqli_stmt_error($lookup));
    mysqli_stmt_close($lookup);
    http_response_code(500);
    exit('Unable to update this customer account right now.');
}
$result = mysqli_stmt_get_result($lookup);
$customer = $result ? mysqli_fetch_assoc($result) : null;
mysqli_stmt_close($lookup);

if (!$customer) {
    http_response_code(404);
    exit('Customer account not found.');
}
$currentStatus = (int) $customer['status'];
if (!in_array($currentStatus, [0, 1], true)) {
    http_response_code(409);
    exit('Customer account has an unsupported status and was not changed.');
}
if ($currentStatus !== $targetStatus) {
    $update = mysqli_prepare($db, 'UPDATE users SET status = ? WHERE u_id = ? AND status = ?');
    if (!$update) {
        error_log('Admin customer status update prepare failed: ' . mysqli_error($db));
        http_response_code(500);
        exit('Unable to update this customer account right now.');
    }
    mysqli_stmt_bind_param($update, 'iii', $targetStatus, $userId, $currentStatus);
    $saved = mysqli_stmt_execute($update);
    $changed = mysqli_stmt_affected_rows($update);
    if (!$saved) {
        error_log('Admin customer status update failed: ' . mysqli_stmt_error($update));
        mysqli_stmt_close($update);
        http_response_code(500);
        exit('Unable to update this customer account right now.');
    }
    mysqli_stmt_close($update);
    if ($changed !== 1) {
        http_response_code(409);
        exit('Customer account status changed concurrently. Refresh the list and try again.');
    }
}

header('Location: all_users.php', true, 303);
exit;
