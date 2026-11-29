<?php
require_once __DIR__ . '/auth_guard.php';

admin_require_csrf_post();

// Orders and their remarks form the customer's purchase history.
// Preserve that history; use the order status workflow for cancellation or rejection.
http_response_code(410);
exit('Order history is retained. Use the order status workflow to cancel or reject an order.');
