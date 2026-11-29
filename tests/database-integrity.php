<?php
declare(strict_types=1);

mysqli_report(MYSQLI_REPORT_OFF);

function fail_test(string $message): void
{
    fwrite(STDERR, $message . PHP_EOL);
    exit(1);
}

function assert_true(bool $condition, string $message): void
{
    if (!$condition) {
        fail_test($message);
    }
}

$dbHost = getenv('DB_HOST') ?: '127.0.0.1';
$dbUser = getenv('DB_USER') ?: 'root';
$dbPassword = getenv('DB_PASSWORD') ?: '';
$dbName = getenv('DB_NAME') ?: 'food_order_ci';
$db = mysqli_connect($dbHost, $dbUser, $dbPassword, $dbName);
assert_true($db instanceof mysqli, 'Unable to connect to the CI MySQL service.');
assert_true(mysqli_set_charset($db, 'utf8mb4'), 'Unable to set the test database charset.');

$root = dirname(__DIR__);
require_once $root . '/Online-Food-Ordering-System-in-PHP-main/connection/cart.php';
require_once $root . '/Online-Food-Ordering-System-in-PHP-main/connection/checkout.php';
require_once $root . '/Online-Food-Ordering-System-in-PHP-main/connection/rate_limit.php';
require_once $root . '/Online-Food-Ordering-System-in-PHP-main/connection/session.php';
assert_true(app_csrf_request_is_valid('POST', 'csrf-token-value', 'csrf-token-value'), 'A matching POST CSRF token must be accepted.');
assert_true(!app_csrf_request_is_valid('GET', 'csrf-token-value', 'csrf-token-value'), 'A state-changing GET request must be rejected even with a matching token.');
assert_true(!app_csrf_request_is_valid('POST', 'attacker-token', 'csrf-token-value'), 'A mismatched CSRF token must be rejected.');
assert_true(!app_csrf_request_is_valid('POST', ['csrf-token-value'], 'csrf-token-value'), 'Non-string CSRF input must be rejected.');
assert_true(!app_csrf_request_is_valid('POST', 'csrf-token-value', ''), 'An absent CSRF session token must be rejected.');

$customerLoginSource = file_get_contents($root . '/Online-Food-Ordering-System-in-PHP-main/login.php');
$adminLoginSource = file_get_contents($root . '/Online-Food-Ordering-System-in-PHP-main/admin/index.php');
$registrationSource = file_get_contents($root . '/Online-Food-Ordering-System-in-PHP-main/registration.php');
assert_true(is_string($customerLoginSource) && str_contains($customerLoginSource, "app_require_auth_rate_limit(\$db, 'customer-login'"), 'Customer login must use the shared rate limiter.');
assert_true(is_string($adminLoginSource) && str_contains($adminLoginSource, "app_require_auth_rate_limit(\$db, 'admin-login'"), 'Admin login must use the shared rate limiter.');
assert_true(is_string($registrationSource) && str_contains($registrationSource, "app_require_auth_rate_limit(\$db, 'customer-registration'"), 'Customer registration must use the shared rate limiter.');

$adminMutationFiles = [
    'admin/delete_orders.php', 'admin/delete_menu.php', 'admin/delete_users.php',
    'admin/delete_category.php', 'admin/delete_restaurant.php', 'admin/order_update.php',
    'admin/add_category.php', 'admin/add_menu.php', 'admin/add_restaurant.php',
    'admin/update_category.php', 'admin/update_menu.php', 'admin/update_restaurant.php',
    'admin/update_users.php', 'admin/update_user_status.php', 'admin/logout.php',
];
foreach ($adminMutationFiles as $relativePath) {
    $source = file_get_contents($root . '/Online-Food-Ordering-System-in-PHP-main/' . $relativePath);
    assert_true(is_string($source), 'Unable to read protected admin mutation: ' . $relativePath);
    assert_true(str_contains($source, "require_once __DIR__ . '/auth_guard.php'"), 'Admin mutation must use the centralized identity guard: ' . $relativePath);
    assert_true(str_contains($source, 'admin_require_csrf_post()'), 'Admin mutation must require POST and CSRF: ' . $relativePath);
}
$adminReadOnlyPages = [
    'admin/all_menu.php', 'admin/all_orders.php', 'admin/all_restaurant.php',
    'admin/all_users.php', 'admin/dashboard.php', 'admin/view_order.php',
    'admin/userprofile.php',
];
foreach ($adminReadOnlyPages as $relativePath) {
    $source = file_get_contents($root . '/Online-Food-Ordering-System-in-PHP-main/' . $relativePath);
    assert_true(is_string($source) && str_contains($source, "require_once __DIR__ . '/auth_guard.php'"), 'Protected admin page must use the centralized identity guard: ' . $relativePath);
}
$adminGuardSource = file_get_contents($root . '/Online-Food-Ordering-System-in-PHP-main/admin/auth_guard.php');
assert_true(is_string($adminGuardSource) && str_contains($adminGuardSource, 'getimagesize(') && str_contains($adminGuardSource, 'new finfo(FILEINFO_MIME_TYPE)') && str_contains($adminGuardSource, 'move_uploaded_file('), 'Admin uploads must validate detected image content and use a generated destination.');
assert_true(str_contains($adminGuardSource, '1024 * 1024'), 'Admin image uploads must enforce the one-megabyte size limit.');
$customerDeleteSource = file_get_contents($root . '/Online-Food-Ordering-System-in-PHP-main/delete_orders.php');
assert_true(is_string($customerDeleteSource) && str_contains($customerDeleteSource, 'app_require_csrf_post()') && str_contains($customerDeleteSource, 'INPUT_POST'), 'Customer order cancellation must be POST-only and CSRF-protected.');



// A cart is bound to one restaurant; legacy ambiguous carts require clearing.
$cartState = [];
assert_true(app_cart_belongs_to_restaurant($cartState, 10), 'An empty cart should adopt its first restaurant.');
assert_true(($cartState['cart_restaurant_id'] ?? null) === 10, 'The cart restaurant context was not stored.');
$cartState['cart_item'][101] = ['d_id' => 101, 'quantity' => 1];
assert_true(app_cart_belongs_to_restaurant($cartState, 10), 'The current restaurant should be allowed to add to its cart.');
assert_true(!app_cart_belongs_to_restaurant($cartState, 11), 'A cart must reject items from a different restaurant.');
$legacyCartState = ['cart_item' => [202 => ['d_id' => 202, 'quantity' => 1]]];
assert_true(!app_cart_belongs_to_restaurant($legacyCartState, 10), 'A legacy cart without restaurant context must be rejected as ambiguous.');
app_cart_clear($cartState);
assert_true(!isset($cartState['cart_item']) && !isset($cartState['cart_restaurant_id']), 'Clearing a cart must remove both items and restaurant context.');
assert_true(app_cart_belongs_to_restaurant($cartState, 11), 'A cleared cart should be able to adopt a new restaurant.');

$sqlPath = $root . '/Online-Food-Ordering-System-in-PHP-main/DATABASE FILE/code_camp_bd_fos.sql';
$sql = file_get_contents($sqlPath);
assert_true(is_string($sql), 'Unable to read the SQL seed file.');
assert_true(mysqli_multi_query($db, $sql), 'Unable to import SQL seed: ' . mysqli_error($db));
do {
    $result = mysqli_store_result($db);
    if ($result instanceof mysqli_result) {
        mysqli_free_result($result);
    }
    if (!mysqli_more_results($db)) {
        break;
    }
    assert_true(mysqli_next_result($db), 'SQL seed import failed: ' . mysqli_error($db));
} while (true);

// Authentication throttling is persistent, bounded, windowed and privacy-preserving.
$rateLimitNow = new DateTimeImmutable('2026-11-29 12:00:00', new DateTimeZone('UTC'));
$rateLimitIdentifier = 'ci-rate-limit-' . bin2hex(random_bytes(8));
for ($attempt = 1; $attempt <= 3; $attempt++) {
    assert_true(
        app_rate_limit($db, 'ci-login', $rateLimitIdentifier, 3, 900, $rateLimitNow),
        'The configured number of authentication attempts should be allowed.'
    );
}
assert_true(
    !app_rate_limit($db, 'ci-login', $rateLimitIdentifier, 3, 900, $rateLimitNow),
    'Authentication attempts beyond the configured limit must be rejected.'
);
assert_true(
    app_rate_limit($db, 'ci-login', $rateLimitIdentifier, 3, 900, $rateLimitNow->modify('+901 seconds')),
    'A new authentication window should reset the attempt counter.'
);
$originalRemoteAddress = $_SERVER['REMOTE_ADDR'] ?? null;
$_SERVER['REMOTE_ADDR'] = '198.51.100.44';
$ipRateScope = 'ci-ip-limit';
$ipRateIdentifier = 'ci-ip-limit-account-' . bin2hex(random_bytes(8));
assert_true(app_auth_rate_limit($db, $ipRateScope, $ipRateIdentifier, 2, 900, $rateLimitNow), 'The first IP/account authentication attempt should be allowed.');
assert_true(app_auth_rate_limit($db, $ipRateScope, $ipRateIdentifier, 2, 900, $rateLimitNow), 'The second IP/account authentication attempt should be allowed.');
assert_true(!app_auth_rate_limit($db, $ipRateScope, $ipRateIdentifier, 2, 900, $rateLimitNow), 'The shared IP limit must reject attempts beyond its configured maximum.');
if ($originalRemoteAddress === null) {
    unset($_SERVER['REMOTE_ADDR']);
} else {
    $_SERVER['REMOTE_ADDR'] = $originalRemoteAddress;
}
$rateLimitHash = hash('sha256', 'ci-login' . "\0" . strtolower(trim($rateLimitIdentifier)));
$rateLimitLookup = mysqli_prepare($db, 'SELECT identifier_hash FROM auth_rate_limits WHERE scope = ? AND identifier_hash = ? LIMIT 1');
$rateLimitScope = 'ci-login';
mysqli_stmt_bind_param($rateLimitLookup, 'ss', $rateLimitScope, $rateLimitHash);
assert_true(mysqli_stmt_execute($rateLimitLookup), 'Unable to verify hashed authentication rate-limit identifiers.');
mysqli_stmt_bind_result($rateLimitLookup, $storedRateLimitHash);
assert_true(mysqli_stmt_fetch($rateLimitLookup), 'The authentication rate-limit record was not persisted.');
assert_true($storedRateLimitHash === $rateLimitHash, 'Authentication rate-limit identifiers must be stored as hashes.');
mysqli_stmt_close($rateLimitLookup);
$rateLimitCleanup = mysqli_prepare($db, 'DELETE FROM auth_rate_limits WHERE scope = ? AND identifier_hash = ?');
mysqli_stmt_bind_param($rateLimitCleanup, 'ss', $rateLimitScope, $rateLimitHash);
assert_true(mysqli_stmt_execute($rateLimitCleanup), 'Unable to clean up authentication rate-limit test data.');
mysqli_stmt_close($rateLimitCleanup);

$count = mysqli_query($db, 'SELECT COUNT(*) AS total FROM admin');
$countRow = $count ? mysqli_fetch_assoc($count) : null;
assert_true((int) ($countRow['total'] ?? -1) === 0, 'Fresh SQL seed must not contain a default admin.');

$environment = getenv();
assert_true(is_array($environment), 'Unable to read process environment.');
$environment['DB_HOST'] = $dbHost;
$environment['DB_USER'] = $dbUser;
$environment['DB_PASSWORD'] = $dbPassword;
$environment['DB_NAME'] = $dbName;
$environment['FOOD_ADMIN_USERNAME'] = 'ci_admin';
$environment['FOOD_ADMIN_EMAIL'] = 'ci_admin@example.test';
$environment['FOOD_ADMIN_PASSWORD'] = 'CI-only-Strong-Password-2026!';

function run_admin_bootstrap(string $root, array $environment): array
{
    $pipes = [];
    $process = proc_open(
        [PHP_BINARY, $root . '/scripts/create_initial_admin.php'],
        [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ],
        $pipes,
        $root,
        $environment
    );
    if (!is_resource($process)) {
        fail_test('Unable to start the initial-admin bootstrap process.');
    }
    fclose($pipes[0]);
    $stdout = stream_get_contents($pipes[1]);
    $stderr = stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    return [proc_close($process), (string) $stdout, (string) $stderr];
}

[$bootstrapExit, $bootstrapOutput, $bootstrapError] = run_admin_bootstrap($root, $environment);
assert_true($bootstrapExit === 0, 'Initial admin bootstrap failed: ' . $bootstrapError);
assert_true(str_contains($bootstrapOutput, 'Initial administrator created'), 'Bootstrap did not report success.');

$adminLookup = mysqli_prepare($db, 'SELECT username, password FROM admin WHERE username = ? LIMIT 1');
$adminUsername = $environment['FOOD_ADMIN_USERNAME'];
mysqli_stmt_bind_param($adminLookup, 's', $adminUsername);
assert_true(mysqli_stmt_execute($adminLookup), 'Unable to query the bootstrapped admin.');
mysqli_stmt_bind_result($adminLookup, $storedUsername, $storedHash);
assert_true(mysqli_stmt_fetch($adminLookup), 'Bootstrapped admin row was not created.');
assert_true(password_verify($environment['FOOD_ADMIN_PASSWORD'], $storedHash), 'Admin password was not stored as a verifiable password_hash.');
mysqli_stmt_close($adminLookup);

[$secondExit] = run_admin_bootstrap($root, $environment);
assert_true($secondExit !== 0, 'A second initial-admin bootstrap must be rejected.');

$adminDuplicate = mysqli_prepare($db, 'INSERT INTO admin (username, password, email, code) VALUES (?, ?, ?, ?)');
$duplicateAdminName = $adminUsername;
$duplicateAdminHash = password_hash('another-ci-password', PASSWORD_DEFAULT);
$duplicateAdminEmail = 'different@example.test';
$emptyCode = '';
mysqli_stmt_bind_param($adminDuplicate, 'ssss', $duplicateAdminName, $duplicateAdminHash, $duplicateAdminEmail, $emptyCode);
$adminDuplicateOk = mysqli_stmt_execute($adminDuplicate);
$adminDuplicateErrno = mysqli_stmt_errno($adminDuplicate);
mysqli_stmt_close($adminDuplicate);
assert_true(!$adminDuplicateOk && $adminDuplicateErrno === 1062, 'Admin username unique constraint was not enforced.');

$adminEmailDuplicate = mysqli_prepare($db, 'INSERT INTO admin (username, password, email, code) VALUES (?, ?, ?, ?)');
$otherAdminName = 'ci_admin_2';
$adminEmailDuplicateValue = 'ci_admin@example.test';
mysqli_stmt_bind_param($adminEmailDuplicate, 'ssss', $otherAdminName, $duplicateAdminHash, $adminEmailDuplicateValue, $emptyCode);
$adminEmailDuplicateOk = mysqli_stmt_execute($adminEmailDuplicate);
$adminEmailDuplicateErrno = mysqli_stmt_errno($adminEmailDuplicate);
mysqli_stmt_close($adminEmailDuplicate);
assert_true(!$adminEmailDuplicateOk && $adminEmailDuplicateErrno === 1062, 'Admin email unique constraint was not enforced.');

$userInsert = mysqli_prepare($db, 'INSERT INTO users (username, f_name, l_name, email, phone, password, address) VALUES (?, ?, ?, ?, ?, ?, ?)');
$userName = 'ci_customer';
$firstName = 'CI';
$lastName = 'Customer';
$email = 'ci_customer@example.test';
$phone = '+911234567890';
$userHash = password_hash('customer-ci-password', PASSWORD_DEFAULT);
$address = 'CI test address';
mysqli_stmt_bind_param($userInsert, 'sssssss', $userName, $firstName, $lastName, $email, $phone, $userHash, $address);
assert_true(mysqli_stmt_execute($userInsert), 'Unable to create the valid customer fixture.');
$userId = mysqli_insert_id($db);
mysqli_stmt_close($userInsert);

// A stale legacy-password upgrade must not overwrite a password changed concurrently.
$legacyHash = md5('legacy-password-for-ci');
$setLegacy = mysqli_prepare($db, 'UPDATE users SET password = ? WHERE u_id = ?');
mysqli_stmt_bind_param($setLegacy, 'si', $legacyHash, $userId);
assert_true(mysqli_stmt_execute($setLegacy), 'Unable to create legacy password fixture.');
mysqli_stmt_close($setLegacy);
$concurrentPassword = 'new-password-set-concurrently';
$concurrentHash = password_hash($concurrentPassword, PASSWORD_DEFAULT);
$setConcurrent = mysqli_prepare($db, 'UPDATE users SET password = ? WHERE u_id = ?');
mysqli_stmt_bind_param($setConcurrent, 'si', $concurrentHash, $userId);
assert_true(mysqli_stmt_execute($setConcurrent), 'Unable to simulate a concurrent password change.');
mysqli_stmt_close($setConcurrent);
$staleUpgradeHash = password_hash('legacy-password-for-ci', PASSWORD_DEFAULT);
$staleUpgrade = mysqli_prepare($db, 'UPDATE users SET password = ? WHERE u_id = ? AND password = ?');
mysqli_stmt_bind_param($staleUpgrade, 'sis', $staleUpgradeHash, $userId, $legacyHash);
$staleUpgradeOk = mysqli_stmt_execute($staleUpgrade);
$staleUpgradeAffected = mysqli_stmt_affected_rows($staleUpgrade);
mysqli_stmt_close($staleUpgrade);
assert_true($staleUpgradeOk && $staleUpgradeAffected === 0, 'A stale legacy password upgrade must not overwrite a concurrent password change.');

$duplicateUser = mysqli_prepare($db, 'INSERT INTO users (username, f_name, l_name, email, phone, password, address) VALUES (?, ?, ?, ?, ?, ?, ?)');
$duplicateUserName = $userName;
$otherFirst = 'Other';
$otherLast = 'Customer';
$otherEmail = 'other_customer@example.test';
$otherPhone = '+911234567891';
$otherHash = password_hash('another-customer-password', PASSWORD_DEFAULT);
mysqli_stmt_bind_param($duplicateUser, 'sssssss', $duplicateUserName, $otherFirst, $otherLast, $otherEmail, $otherPhone, $otherHash, $address);
$duplicateUserOk = mysqli_stmt_execute($duplicateUser);
$duplicateUserErrno = mysqli_stmt_errno($duplicateUser);
mysqli_stmt_close($duplicateUser);
assert_true(!$duplicateUserOk && $duplicateUserErrno === 1062, 'Customer username unique constraint was not enforced.');

$duplicateEmail = mysqli_prepare($db, 'INSERT INTO users (username, f_name, l_name, email, phone, password, address) VALUES (?, ?, ?, ?, ?, ?, ?)');
$otherUserName = 'ci_customer_2';
$duplicateEmailValue = $email;
mysqli_stmt_bind_param($duplicateEmail, 'sssssss', $otherUserName, $otherFirst, $otherLast, $duplicateEmailValue, $otherPhone, $otherHash, $address);
$duplicateEmailOk = mysqli_stmt_execute($duplicateEmail);
$duplicateEmailErrno = mysqli_stmt_errno($duplicateEmail);
mysqli_stmt_close($duplicateEmail);
assert_true(!$duplicateEmailOk && $duplicateEmailErrno === 1062, 'Customer email unique constraint was not enforced.');

$restaurantInsert = mysqli_prepare($db, 'INSERT INTO restaurant (c_id, title, email, phone, url, o_hr, c_hr, o_days, address, image) VALUES (1, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
$restaurantTitle = 'CI Test Restaurant';
$restaurantEmail = 'restaurant@example.test';
$restaurantPhone = '1234567890';
$restaurantUrl = 'https://example.test';
$opening = '9am';
$closing = '9pm';
$days = 'daily';
$restaurantAddress = 'Test address';
$image = 'ci-test.jpg';
mysqli_stmt_bind_param($restaurantInsert, 'sssssssss', $restaurantTitle, $restaurantEmail, $restaurantPhone, $restaurantUrl, $opening, $closing, $days, $restaurantAddress, $image);
assert_true(mysqli_stmt_execute($restaurantInsert), 'Unable to create valid restaurant fixture.');
$restaurantId = mysqli_insert_id($db);
mysqli_stmt_close($restaurantInsert);

$dishInsert = mysqli_prepare($db, 'INSERT INTO dishes (rs_id, title, slogan, price, img) VALUES (?, ?, ?, ?, ?)');
$dishTitle = 'CI Test Dish';
$dishSlogan = 'Integration fixture';
$dishPrice = 12.50;
mysqli_stmt_bind_param($dishInsert, 'issds', $restaurantId, $dishTitle, $dishSlogan, $dishPrice, $image);
assert_true(mysqli_stmt_execute($dishInsert), 'Unable to create valid dish fixture.');
$dishId = mysqli_insert_id($db);
mysqli_stmt_close($dishInsert);

$orderInsert = mysqli_prepare($db, 'INSERT INTO users_orders (u_id, title, quantity, price) VALUES (?, ?, ?, ?)');
$orderTitle = 'CI Test Dish';
$quantity = 1;
$orderPrice = 12.50;
mysqli_stmt_bind_param($orderInsert, 'isid', $userId, $orderTitle, $quantity, $orderPrice);
assert_true(mysqli_stmt_execute($orderInsert), 'Unable to create valid order fixture.');
$orderId = mysqli_insert_id($db);
mysqli_stmt_close($orderInsert);

// Checkout must not leave a partial order when a later row insert fails.
$engineResult = mysqli_query($db, "SELECT ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users_orders'");
$engineRow = $engineResult ? mysqli_fetch_assoc($engineResult) : null;
assert_true(strtoupper((string) ($engineRow['ENGINE'] ?? '')) === 'INNODB', 'Order storage must use InnoDB for checkout transaction atomicity.');

$triggerSql = "CREATE TRIGGER ci_fail_checkout_insert BEFORE INSERT ON users_orders FOR EACH ROW BEGIN IF NEW.title = 'CI forced checkout failure' THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Intentional checkout integration-test failure'; END IF; END";
assert_true(mysqli_query($db, $triggerSql), 'Unable to create checkout failure-injection trigger: ' . mysqli_error($db));
assert_true(mysqli_begin_transaction($db), 'Unable to begin checkout atomicity test transaction.');
$firstCheckoutTitle = 'CI checkout atomicity first row';
$firstCheckoutQuantity = 1;
$firstCheckoutPrice = 4.25;
$checkoutAtomicInsert = mysqli_prepare($db, 'INSERT INTO users_orders (u_id, title, quantity, price) VALUES (?, ?, ?, ?)');
assert_true($checkoutAtomicInsert instanceof mysqli_stmt, 'Unable to prepare checkout atomicity insert.');
mysqli_stmt_bind_param($checkoutAtomicInsert, 'isid', $userId, $firstCheckoutTitle, $firstCheckoutQuantity, $firstCheckoutPrice);
assert_true(mysqli_stmt_execute($checkoutAtomicInsert), 'The first checkout row should insert before the injected failure.');
$failedCheckoutTitle = 'CI forced checkout failure';
$failedCheckoutQuantity = 1;
$failedCheckoutPrice = 9.50;
mysqli_stmt_bind_param($checkoutAtomicInsert, 'isid', $userId, $failedCheckoutTitle, $failedCheckoutQuantity, $failedCheckoutPrice);
$secondCheckoutInsertOk = mysqli_stmt_execute($checkoutAtomicInsert);
mysqli_stmt_close($checkoutAtomicInsert);
assert_true(!$secondCheckoutInsertOk, 'The injected second checkout row should fail.');
assert_true(mysqli_rollback($db), 'Unable to roll back the failed checkout transaction.');
assert_true(mysqli_query($db, 'DROP TRIGGER ci_fail_checkout_insert'), 'Unable to remove checkout failure-injection trigger.');
$partialOrderCheck = mysqli_prepare($db, 'SELECT COUNT(*) FROM users_orders WHERE u_id = ? AND title = ?');
mysqli_stmt_bind_param($partialOrderCheck, 'is', $userId, $firstCheckoutTitle);
assert_true(mysqli_stmt_execute($partialOrderCheck), 'Unable to verify checkout rollback.');
mysqli_stmt_bind_result($partialOrderCheck, $partialOrderCount);
assert_true(mysqli_stmt_fetch($partialOrderCheck) && $partialOrderCount === 0, 'A failed checkout must not leave earlier order rows committed.');
mysqli_stmt_close($partialOrderCheck);

require_once $root . '/Online-Food-Ordering-System-in-PHP-main/connection/order_lifecycle.php';

// Customer cancellation must update the order and append its history atomically.
$pendingOrderInsert = mysqli_prepare($db, 'INSERT INTO users_orders (u_id, title, quantity, price) VALUES (?, ?, ?, ?)');
$pendingTitle = 'CI Pending Cancellation';
$pendingQuantity = 2;
$pendingPrice = 8.50;
mysqli_stmt_bind_param($pendingOrderInsert, 'isid', $userId, $pendingTitle, $pendingQuantity, $pendingPrice);
assert_true(mysqli_stmt_execute($pendingOrderInsert), 'Unable to create pending cancellation fixture.');
$pendingOrderId = mysqli_insert_id($db);
mysqli_stmt_close($pendingOrderInsert);
assert_true(customer_cancel_order($db, $userId, $pendingOrderId) === 'cancelled', "A customer pending order should be cancellable.");
$cancelledLookup = mysqli_prepare($db, 'SELECT status FROM users_orders WHERE o_id = ? AND u_id = ?');
mysqli_stmt_bind_param($cancelledLookup, 'ii', $pendingOrderId, $userId);
assert_true(mysqli_stmt_execute($cancelledLookup), 'Unable to verify customer cancellation status.');
mysqli_stmt_bind_result($cancelledLookup, $cancelledStatus);
assert_true(mysqli_stmt_fetch($cancelledLookup) && $cancelledStatus === 'rejected', 'Customer cancellation did not update the order status.');
mysqli_stmt_close($cancelledLookup);
$cancelHistory = mysqli_prepare($db, "SELECT COUNT(*) FROM remark WHERE frm_id = ? AND status = 'rejected' AND remark = 'Cancelled by customer.'");
mysqli_stmt_bind_param($cancelHistory, 'i', $pendingOrderId);
assert_true(mysqli_stmt_execute($cancelHistory), 'Unable to verify cancellation history.');
mysqli_stmt_bind_result($cancelHistory, $cancelHistoryCount);
assert_true(mysqli_stmt_fetch($cancelHistory) && $cancelHistoryCount === 1, 'Customer cancellation must append exactly one history entry.');
mysqli_stmt_close($cancelHistory);
assert_true(customer_cancel_order($db, $userId, $pendingOrderId) === 'not_cancellable', 'A cancelled order must not be cancellable a second time.');
assert_true(customer_cancel_order($db, $userId + 100000, $pendingOrderId) === 'not_cancellable', 'A different customer must not cancel another customer order.');

$remarkInsert = mysqli_prepare($db, 'INSERT INTO remark (frm_id, status, remark) VALUES (?, ?, ?)');
$status = 'in process';
$remarkText = 'CI order update';
mysqli_stmt_bind_param($remarkInsert, 'iss', $orderId, $status, $remarkText);
assert_true(mysqli_stmt_execute($remarkInsert), 'Unable to create valid order remark fixture.');
mysqli_stmt_close($remarkInsert);

function assert_foreign_key_rejects(mysqli $db, string $sql, string $types, array $values, string $message): void
{
    $statement = mysqli_prepare($db, $sql);
    assert_true($statement instanceof mysqli_stmt, 'Unable to prepare foreign-key test: ' . $message);
    $arguments = [$statement, $types];
    foreach ($values as $index => $value) {
        $values[$index] = $value;
        $arguments[] = &$values[$index];
    }
    assert_true(call_user_func_array('mysqli_stmt_bind_param', $arguments), 'Unable to bind foreign-key test parameters.');
    $ok = mysqli_stmt_execute($statement);
    $errno = mysqli_stmt_errno($statement);
    mysqli_stmt_close($statement);
    assert_true(!$ok && $errno === 1452, $message);
}

assert_foreign_key_rejects($db,
    'INSERT INTO restaurant (c_id, title, email, phone, url, o_hr, c_hr, o_days, address, image) VALUES (999, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
    'sssssssss',
    ['Orphan Restaurant', 'orphan@example.test', '1234567890', 'https://example.test', '9am', '9pm', 'daily', 'Address', 'orphan.jpg'],
    'Restaurant-to-category foreign key was not enforced.'
);
assert_foreign_key_rejects($db,
    'INSERT INTO dishes (rs_id, title, slogan, price, img) VALUES (999, ?, ?, ?, ?)',
    'ssds',
    ['Orphan Dish', 'Orphan fixture', 1.00, 'orphan.jpg'],
    'Dish-to-restaurant foreign key was not enforced.'
);
assert_foreign_key_rejects($db,
    'INSERT INTO users_orders (u_id, title, quantity, price) VALUES (999999, ?, ?, ?)',
    'sid',
    ['Orphan Order', 1, 1.00],
    'Order-to-customer foreign key was not enforced.'
);
assert_foreign_key_rejects($db,
    'INSERT INTO remark (frm_id, status, remark) VALUES (999999, ?, ?)',
    'ss',
    ['closed', 'Orphan remark'],
    'Remark-to-order foreign key was not enforced.'
);

$deleteRestaurant = mysqli_prepare($db, 'DELETE FROM restaurant WHERE rs_id = ?');
mysqli_stmt_bind_param($deleteRestaurant, 'i', $restaurantId);
$restaurantDeleteOk = mysqli_stmt_execute($deleteRestaurant);
$restaurantDeleteErrno = mysqli_stmt_errno($deleteRestaurant);
mysqli_stmt_close($deleteRestaurant);
assert_true(!$restaurantDeleteOk && $restaurantDeleteErrno === 1451, 'Restaurant deletion must be restricted while dishes reference it.');

// SQL injection-shaped category text must remain data when written through a prepared statement.
$injectionPayload = "CI'); DROP TABLE users; --";
$injectionInsert = mysqli_prepare($db, 'INSERT INTO res_category (c_name) VALUES (?)');
assert_true($injectionInsert instanceof mysqli_stmt, 'Unable to prepare the SQL injection regression fixture.');
mysqli_stmt_bind_param($injectionInsert, 's', $injectionPayload);
assert_true(mysqli_stmt_execute($injectionInsert), 'SQL injection-shaped category input should be stored as ordinary data.');
$injectionCategoryId = mysqli_insert_id($db);
mysqli_stmt_close($injectionInsert);
$injectionLookup = mysqli_prepare($db, 'SELECT c_name FROM res_category WHERE c_id = ? LIMIT 1');
mysqli_stmt_bind_param($injectionLookup, 'i', $injectionCategoryId);
assert_true(mysqli_stmt_execute($injectionLookup), 'Unable to verify SQL injection-shaped category data.');
mysqli_stmt_bind_result($injectionLookup, $storedInjectionPayload);
assert_true(mysqli_stmt_fetch($injectionLookup) && $storedInjectionPayload === $injectionPayload, 'SQL injection-shaped input must be preserved literally.');
mysqli_stmt_close($injectionLookup);
$injectionCleanup = mysqli_prepare($db, 'DELETE FROM res_category WHERE c_id = ?');
mysqli_stmt_bind_param($injectionCleanup, 'i', $injectionCategoryId);
assert_true(mysqli_stmt_execute($injectionCleanup), 'Unable to clean up SQL injection regression fixture.');
mysqli_stmt_close($injectionCleanup);
$usersTableCheck = mysqli_query($db, "SELECT COUNT(*) AS total FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users'");
$usersTableRow = $usersTableCheck ? mysqli_fetch_assoc($usersTableCheck) : null;
assert_true((int) ($usersTableRow['total'] ?? 0) === 1, 'SQL injection-shaped input must not alter database tables.');

$deleteCategory = mysqli_prepare($db, 'DELETE FROM res_category WHERE c_id = 1');
$categoryDeleteOk = mysqli_stmt_execute($deleteCategory);
$categoryDeleteErrno = mysqli_stmt_errno($deleteCategory);
mysqli_stmt_close($deleteCategory);
assert_true(!$categoryDeleteOk && $categoryDeleteErrno === 1451, 'Category deletion must be restricted while restaurants reference it.');

// Rebuild a legacy schema without the new indexes/foreign keys, then apply the
// documented migrations to prove the upgrade path works on an existing database.
assert_true(mysqli_query($db, 'CREATE DATABASE food_order_legacy_ci') !== false, 'Unable to create legacy migration test database.');
$legacyDb = mysqli_connect($dbHost, $dbUser, $dbPassword, 'food_order_legacy_ci');
assert_true($legacyDb instanceof mysqli, 'Unable to connect to the legacy migration test database.');
assert_true(mysqli_set_charset($legacyDb, 'utf8mb4'), 'Unable to set legacy test database charset.');

$legacySql = str_replace(
    "  ADD PRIMARY KEY (`adm_id`),\n  ADD UNIQUE KEY `uq_admin_username` (`username`),\n  ADD UNIQUE KEY `uq_admin_email` (`email`);",
    "  ADD PRIMARY KEY (`adm_id`);",
    $sql
);
$legacySql = str_replace('ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;', 'ENGINE=InnoDB DEFAULT CHARSET=latin1;', $legacySql);
$legacySql = str_replace(
    "  ADD PRIMARY KEY (`d_id`),\n  ADD KEY `idx_dishes_restaurant` (`rs_id`);",
    "  ADD PRIMARY KEY (`d_id`);",
    $legacySql
);
$legacySql = str_replace(
    "  ADD PRIMARY KEY (`id`),\n  ADD KEY `idx_remark_order_history` (`frm_id`, `remarkDate`, `id`);",
    "  ADD PRIMARY KEY (`id`);",
    $legacySql
);
$legacySql = str_replace(
    "  ADD PRIMARY KEY (`rs_id`),\n  ADD KEY `idx_restaurant_category` (`c_id`);",
    "  ADD PRIMARY KEY (`rs_id`);",
    $legacySql
);
$legacySql = str_replace(
    "  ADD PRIMARY KEY (`u_id`),\n  ADD UNIQUE KEY `uq_users_username` (`username`),\n  ADD UNIQUE KEY `uq_users_email` (`email`);",
    "  ADD PRIMARY KEY (`u_id`);",
    $legacySql
);
$legacySql = str_replace(
    "  ADD PRIMARY KEY (`o_id`),\n  ADD KEY `idx_users_orders_customer_date` (`u_id`, `date`, `o_id`);",
    "  ADD PRIMARY KEY (`o_id`);",
    $legacySql
);
$foreignKeys = "-- Enforce the relationships after all referenced primary keys exist.
ALTER TABLE `restaurant`
  ADD CONSTRAINT `fk_restaurant_category`
  FOREIGN KEY (`c_id`) REFERENCES `res_category` (`c_id`)
  ON UPDATE CASCADE ON DELETE RESTRICT;

ALTER TABLE `dishes`
  ADD CONSTRAINT `fk_dishes_restaurant`
  FOREIGN KEY (`rs_id`) REFERENCES `restaurant` (`rs_id`)
  ON UPDATE CASCADE ON DELETE RESTRICT;

ALTER TABLE `users_orders`
  ADD CONSTRAINT `fk_orders_customer`
  FOREIGN KEY (`u_id`) REFERENCES `users` (`u_id`)
  ON UPDATE CASCADE ON DELETE RESTRICT;

ALTER TABLE `remark`
  ADD CONSTRAINT `fk_remark_order`
  FOREIGN KEY (`frm_id`) REFERENCES `users_orders` (`o_id`)
  ON UPDATE CASCADE ON DELETE RESTRICT;

";
$legacySql = preg_replace(
    '/-- Persistent, privacy-preserving authentication rate-limit buckets\.\s*CREATE TABLE IF NOT EXISTS auth_rate_limits \(.*?\) ENGINE=InnoDB DEFAULT CHARSET=[^;]+;\s*/s',
    '',
    $legacySql,
    1
);
assert_true(is_string($legacySql), 'Unable to prepare the legacy schema without the new rate-limit table.');
$legacySql = str_replace($foreignKeys, '', $legacySql);
assert_true(mysqli_multi_query($legacyDb, $legacySql), 'Unable to import legacy SQL schema: ' . mysqli_error($legacyDb));
do {
    $legacyResult = mysqli_store_result($legacyDb);
    if ($legacyResult instanceof mysqli_result) {
        mysqli_free_result($legacyResult);
    }
    if (!mysqli_more_results($legacyDb)) {
        break;
    }
    assert_true(mysqli_next_result($legacyDb), 'Legacy SQL schema import failed: ' . mysqli_error($legacyDb));
} while (true);

foreach ([
    '/Online-Food-Ordering-System-in-PHP-main/DATABASE FILE/migrations/001_admin_username_unique.sql',
    '/Online-Food-Ordering-System-in-PHP-main/DATABASE FILE/migrations/002_relational_integrity.sql',
    '/Online-Food-Ordering-System-in-PHP-main/DATABASE FILE/migrations/003_auth_rate_limits.sql',
] as $migrationRelativePath) {
    $migrationSql = file_get_contents($root . $migrationRelativePath);
    assert_true(is_string($migrationSql), 'Unable to read migration ' . $migrationRelativePath);
    assert_true(mysqli_multi_query($legacyDb, $migrationSql), 'Migration failed (' . $migrationRelativePath . '): ' . mysqli_error($legacyDb));
    do {
        $migrationResult = mysqli_store_result($legacyDb);
        if ($migrationResult instanceof mysqli_result) {
            mysqli_free_result($migrationResult);
        }
        if (!mysqli_more_results($legacyDb)) {
            break;
        }
        assert_true(mysqli_next_result($legacyDb), 'Migration execution failed (' . $migrationRelativePath . '): ' . mysqli_error($legacyDb));
    } while (true);
}

$rateLimitTableResult = mysqli_query(
    $legacyDb,
    "SELECT COUNT(*) AS total FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'auth_rate_limits'"
);
$rateLimitTableRow = $rateLimitTableResult ? mysqli_fetch_assoc($rateLimitTableResult) : null;
assert_true((int) ($rateLimitTableRow['total'] ?? 0) === 1, 'The new auth rate-limit migration did not create its table on an existing database.');

$foreignKeyCountResult = mysqli_query(
    $legacyDb,
    "SELECT COUNT(*) AS total FROM information_schema.TABLE_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = DATABASE() AND CONSTRAINT_TYPE = 'FOREIGN KEY'"
);
$foreignKeyCountRow = $foreignKeyCountResult ? mysqli_fetch_assoc($foreignKeyCountResult) : null;
assert_true((int) ($foreignKeyCountRow['total'] ?? 0) === 4, 'Existing-database migration did not create all four foreign keys.');

$uniqueIndexCountResult = mysqli_query(
    $legacyDb,
    "SELECT COUNT(DISTINCT INDEX_NAME) AS total FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND NON_UNIQUE = 0 AND INDEX_NAME IN ('uq_admin_username', 'uq_admin_email', 'uq_users_username', 'uq_users_email')"
);
$uniqueIndexCountRow = $uniqueIndexCountResult ? mysqli_fetch_assoc($uniqueIndexCountResult) : null;
assert_true((int) ($uniqueIndexCountRow['total'] ?? 0) === 4, 'Existing-database migrations did not create all four unique admin/customer username/email indexes.');

$utf8TableCountResult = mysqli_query($legacyDb, "SELECT COUNT(*) AS total FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN ('admin', 'res_category', 'restaurant', 'dishes', 'users', 'users_orders', 'remark') AND TABLE_COLLATION = 'utf8mb4_unicode_ci'");
$utf8TableCountRow = $utf8TableCountResult ? mysqli_fetch_assoc($utf8TableCountResult) : null;
assert_true((int) ($utf8TableCountRow['total'] ?? 0) === 7, 'Existing-database migration did not convert all seven application tables to utf8mb4.');

// Checkout writes must be all-or-nothing against real InnoDB tables.
$engineResult = mysqli_query($db, "SELECT COUNT(*) AS total FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN ('dishes', 'users_orders') AND ENGINE = 'InnoDB'");
$engineRow = $engineResult ? mysqli_fetch_assoc($engineResult) : null;
assert_true((int) ($engineRow['total'] ?? 0) === 2, 'Checkout dish and order tables must both use InnoDB transactions.');

$successfulCheckout = app_place_customer_order($db, $userId, [
    ['d_id' => $dishId, 'quantity' => 2, 'title' => 'Forged Client Dish', 'price' => 0.01],
], $restaurantId);
assert_true($successfulCheckout === 'placed', 'A valid checkout should place its order rows.');
$checkoutVerification = mysqli_prepare($db, 'SELECT title, price, quantity FROM users_orders WHERE u_id = ? ORDER BY o_id DESC LIMIT 1');
mysqli_stmt_bind_param($checkoutVerification, 'i', $userId);
assert_true(mysqli_stmt_execute($checkoutVerification), 'Unable to verify server-calculated checkout values.');
mysqli_stmt_bind_result($checkoutVerification, $savedCheckoutTitle, $savedCheckoutPrice, $savedCheckoutQuantity);
assert_true(mysqli_stmt_fetch($checkoutVerification), 'The successful checkout row could not be loaded.');
assert_true($savedCheckoutTitle === $dishTitle && (float) $savedCheckoutPrice === 12.50 && (int) $savedCheckoutQuantity === 2, 'Checkout must ignore client-supplied dish title and price and use the current database values.');
mysqli_stmt_close($checkoutVerification);

function count_customer_orders_by_title(mysqli $db, int $userId, string $title): int
{
    $statement = mysqli_prepare($db, 'SELECT COUNT(*) FROM users_orders WHERE u_id = ? AND title = ?');
    assert_true($statement instanceof mysqli_stmt, 'Unable to prepare checkout atomicity count query.');
    mysqli_stmt_bind_param($statement, 'is', $userId, $title);
    assert_true(mysqli_stmt_execute($statement), 'Unable to execute checkout atomicity count query.');
    mysqli_stmt_bind_result($statement, $count);
    assert_true(mysqli_stmt_fetch($statement), 'Unable to fetch checkout atomicity count.');
    mysqli_stmt_close($statement);
    return (int) $count;
}

// If a later cart item is unavailable, an earlier inserted order row must roll back.
$validDishOrderCount = count_customer_orders_by_title($db, $userId, $dishTitle);
$unavailableCheckout = app_place_customer_order($db, $userId, [
    ['d_id' => $dishId, 'quantity' => 1],
    ['d_id' => 99999999, 'quantity' => 1],
], $restaurantId);
assert_true($unavailableCheckout === 'invalid', 'Checkout must reject a cart containing an unavailable dish.');
assert_true(
    count_customer_orders_by_title($db, $userId, $dishTitle) === $validDishOrderCount,
    'Checkout must roll back earlier order rows when a later cart item is unavailable.'
);

// Force the second INSERT to fail and prove that the first INSERT is rolled back too.
$failureDishInsert = mysqli_prepare($db, 'INSERT INTO dishes (rs_id, title, slogan, price, img) VALUES (?, ?, ?, ?, ?)');
$failureDishTitle = 'CI Trigger Failure Dish';
$failureDishSlogan = 'Checkout rollback fixture';
$failureDishPrice = 4.25;
mysqli_stmt_bind_param($failureDishInsert, 'issds', $restaurantId, $failureDishTitle, $failureDishSlogan, $failureDishPrice, $image);
assert_true(mysqli_stmt_execute($failureDishInsert), 'Unable to create checkout insert-failure dish fixture.');
$failureDishId = mysqli_insert_id($db);
mysqli_stmt_close($failureDishInsert);
assert_true(
    mysqli_query($db, "CREATE TRIGGER ci_fail_checkout_order_insert BEFORE INSERT ON users_orders FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'forced checkout insert failure'") !== false,
    'Unable to create deterministic checkout insert-failure trigger.'
);
$validDishOrderCount = count_customer_orders_by_title($db, $userId, $dishTitle);
$failedInsertCheckout = app_place_customer_order($db, $userId, [
    ['d_id' => $dishId, 'quantity' => 1],
    ['d_id' => $failureDishId, 'quantity' => 1],
], $restaurantId);
assert_true($failedInsertCheckout === 'error', 'A database insert failure must fail the checkout.');
assert_true(
    count_customer_orders_by_title($db, $userId, $dishTitle) === $validDishOrderCount,
    'Checkout must roll back earlier order rows when a later order insert fails.'
);
assert_true(mysqli_query($db, 'DROP TRIGGER ci_fail_checkout_order_insert') !== false, 'Unable to remove checkout test trigger.');
assert_true(
    count_customer_orders_by_title($db, $userId, $failureDishTitle) === 0,
    'A failed checkout must not leave a partial order for the failing dish.'
);

// The shared checkout service must retain the selected-dish row lock for the transaction.
$checkoutServiceSource = file_get_contents($root . '/Online-Food-Ordering-System-in-PHP-main/connection/checkout.php');
assert_true(is_string($checkoutServiceSource), 'Unable to read checkout service.');
assert_true(substr_count($checkoutServiceSource, 'LIMIT 1 FOR UPDATE') === 1, 'Checkout service must lock the selected dish row while validating and inserting its order.');

// Uploaded image directories must deny direct requests for executable script types.
foreach ([
    '/Online-Food-Ordering-System-in-PHP-main/admin/Res_img/.htaccess',
    '/Online-Food-Ordering-System-in-PHP-main/admin/Res_img/dishes/.htaccess',
] as $uploadRulesPath) {
    $uploadRules = file_get_contents($root . $uploadRulesPath);
    assert_true(is_string($uploadRules), 'Missing upload-directory server rules: ' . $uploadRulesPath);
    assert_true(str_contains($uploadRules, 'Require all denied'), 'Upload-directory rules must deny script requests: ' . $uploadRulesPath);
    assert_true((bool) preg_match('/<FilesMatch[^>]*php/i', $uploadRules), 'Upload-directory rules must cover PHP script extensions: ' . $uploadRulesPath);
}

mysqli_close($legacyDb);
mysqli_close($db);
fwrite(STDOUT, "Database schema, uniqueness, foreign-key and initial-admin bootstrap checks passed.\n");
