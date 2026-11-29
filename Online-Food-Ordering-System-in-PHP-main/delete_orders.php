<?php
require_once __DIR__ . '/connection/session.php';
require_once __DIR__ . '/connection/connect.php';

if (empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

app_require_csrf_post();

$orderId = filter_input(INPUT_POST, 'order_del', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$orderId) {
    http_response_code(400);
    exit('Invalid order reference.');
}

$stmt = mysqli_prepare(
    $db,
    "UPDATE users_orders SET status = 'rejected' WHERE o_id = ? AND u_id = ? AND (status IS NULL OR status = '' OR status = 'pending' OR status = 'NULL')"
);
if (!$stmt) {
    error_log('Unable to prepare customer order cancellation: ' . mysqli_error($db));
    http_response_code(500);
    exit('Unable to cancel this order right now.');
}

$userId = (int) $_SESSION['user_id'];
mysqli_stmt_bind_param($stmt, 'ii', $orderId, $userId);
if (!mysqli_stmt_execute($stmt)) {
    error_log('Customer order cancellation failed: ' . mysqli_stmt_error($stmt));
    mysqli_stmt_close($stmt);
    http_response_code(500);
    exit('Unable to cancel this order right now.');
}
$affectedRows = mysqli_stmt_affected_rows($stmt);
mysqli_stmt_close($stmt);

$_SESSION['order_cancel_notice'] = $affectedRows === 1
    ? 'Your cancellation was recorded. The order remains in your history.'
    : 'This order is no longer available for cancellation.';
header('Location: your_orders.php');
exit;
