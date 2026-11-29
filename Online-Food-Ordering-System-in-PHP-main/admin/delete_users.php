<?php
require_once __DIR__ . '/auth_guard.php';

admin_require_csrf_post();

// Customer rows are retained because historical orders reference their user IDs.
// Use the explicit block/unblock workflow instead of hard-deleting customer data.
http_response_code(410);
exit('Customer records are retained to preserve order history. Use the account status control to block or unblock access.');
