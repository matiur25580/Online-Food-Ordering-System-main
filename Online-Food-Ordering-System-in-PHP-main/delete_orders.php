<?php
require_once __DIR__ . '/connection/session.php';
require_once __DIR__ . '/connection/connect.php';
require_once __DIR__ . '/connection/order_lifecycle.php';

$userId = app_require_active_customer($db);
app_require_csrf_post();

$orderId = filter_input(INPUT_POST, 'order_del', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$orderId) {
    http_response_code(400);
    exit('Invalid order reference.');
}

$result = customer_cancel_order($db, $userId, $orderId);
if ($result === 'error') {
    http_response_code(500);
    exit('Unable to cancel this order right now.');
}

$_SESSION['order_cancel_notice'] = $result === 'cancelled'
    ? 'Your cancellation was recorded in the order history.'
    : 'This order is no longer available for cancellation.';
header('Location: your_orders.php', true, 303);
exit;
