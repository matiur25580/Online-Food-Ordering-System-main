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
mysqli_stmt_close($dishInsert);

$orderInsert = mysqli_prepare($db, 'INSERT INTO users_orders (u_id, rs_id, title, quantity, price) VALUES (?, ?, ?, ?, ?)');
$orderTitle = 'CI Test Dish';
$quantity = 1;
$orderPrice = 12.50;
mysqli_stmt_bind_param($orderInsert, 'iisis', $userId, $restaurantId, $orderTitle, $quantity, $orderPrice);
assert_true(mysqli_stmt_execute($orderInsert), 'Unable to create valid order fixture.');
$orderId = mysqli_insert_id($db);
mysqli_stmt_close($orderInsert);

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
    'INSERT INTO users_orders (u_id, rs_id, title, quantity, price) VALUES (?, 999999, ?, ?, ?)',
    'isis',
    [$userId, 'Orphan Restaurant Order', 1, 1.00],
    'Order-to-restaurant foreign key was not enforced.'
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
    "  `u_id` int NOT NULL,\n  `rs_id` int DEFAULT NULL,\n  `title` varchar(222) NOT NULL,",
    "  `u_id` int NOT NULL,\n  `title` varchar(222) NOT NULL,",
    $legacySql
);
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
    "  ADD PRIMARY KEY (`o_id`),\n  ADD KEY `idx_users_orders_customer_date` (`u_id`, `date`, `o_id`),\n  ADD KEY `idx_orders_restaurant_date` (`rs_id`, `date`, `o_id`);",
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
  ON UPDATE CASCADE ON DELETE RESTRICT,
  ADD CONSTRAINT `fk_orders_restaurant`
  FOREIGN KEY (`rs_id`) REFERENCES `restaurant` (`rs_id`)
  ON UPDATE CASCADE ON DELETE RESTRICT;

ALTER TABLE `remark`
  ADD CONSTRAINT `fk_remark_order`
  FOREIGN KEY (`frm_id`) REFERENCES `users_orders` (`o_id`)
  ON UPDATE CASCADE ON DELETE RESTRICT;

";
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

// Create legacy orders before migration 002. Only unambiguous title matches
// should receive a restaurant ID; duplicate titles must remain unassigned.
$legacyUserInsert = mysqli_prepare($legacyDb, 'INSERT INTO users (username, f_name, l_name, email, phone, password, address) VALUES (?, ?, ?, ?, ?, ?, ?)');
$legacyUsername = 'legacy_ci_customer';
$legacyFirst = 'Legacy';
$legacyLast = 'Customer';
$legacyEmail = 'legacy_ci_customer@example.test';
$legacyPhone = '+911234567899';
$legacyPasswordHash = password_hash('legacy-customer-password', PASSWORD_DEFAULT);
$legacyAddress = 'Legacy test address';
mysqli_stmt_bind_param($legacyUserInsert, 'sssssss', $legacyUsername, $legacyFirst, $legacyLast, $legacyEmail, $legacyPhone, $legacyPasswordHash, $legacyAddress);
assert_true(mysqli_stmt_execute($legacyUserInsert), 'Unable to create legacy migration customer.');
$legacyUserId = mysqli_insert_id($legacyDb);
mysqli_stmt_close($legacyUserInsert);

$uniqueDishResult = mysqli_query($legacyDb, 'SELECT title, MIN(rs_id) AS rs_id FROM dishes GROUP BY title HAVING COUNT(DISTINCT rs_id) = 1 LIMIT 1');
$uniqueDish = $uniqueDishResult ? mysqli_fetch_assoc($uniqueDishResult) : null;
assert_true(is_array($uniqueDish), 'Unable to find a unique dish title for legacy order backfill.');
$legacyOrderInsert = mysqli_prepare($legacyDb, 'INSERT INTO users_orders (u_id, title, quantity, price) VALUES (?, ?, 1, 5.00)');
$legacyUniqueTitle = (string) $uniqueDish['title'];
mysqli_stmt_bind_param($legacyOrderInsert, 'is', $legacyUserId, $legacyUniqueTitle);
assert_true(mysqli_stmt_execute($legacyOrderInsert), 'Unable to create legacy order fixture.');
$legacyUniqueOrderId = mysqli_insert_id($legacyDb);
mysqli_stmt_close($legacyOrderInsert);

$restaurantIdsResult = mysqli_query($legacyDb, 'SELECT rs_id FROM restaurant ORDER BY rs_id LIMIT 2');
$restaurantIds = [];
while ($restaurantIdsResult && ($restaurantRow = mysqli_fetch_assoc($restaurantIdsResult))) {
    $restaurantIds[] = (int) $restaurantRow['rs_id'];
}
assert_true(count($restaurantIds) === 2, 'Unable to find two restaurants for ambiguous title fixture.');
$ambiguousTitle = 'Ambiguous Legacy Dish';
$ambiguousSlogan = 'Migration fixture';
$ambiguousPrice = 4.00;
$ambiguousImage = 'legacy-ambiguous.jpg';
$ambiguousDishInsert = mysqli_prepare($legacyDb, 'INSERT INTO dishes (rs_id, title, slogan, price, img) VALUES (?, ?, ?, ?, ?)');
foreach ($restaurantIds as $restaurantIdForFixture) {
    mysqli_stmt_bind_param($ambiguousDishInsert, 'issds', $restaurantIdForFixture, $ambiguousTitle, $ambiguousSlogan, $ambiguousPrice, $ambiguousImage);
    assert_true(mysqli_stmt_execute($ambiguousDishInsert), 'Unable to create ambiguous dish fixture.');
}
mysqli_stmt_close($ambiguousDishInsert);
$ambiguousOrderInsert = mysqli_prepare($legacyDb, 'INSERT INTO users_orders (u_id, title, quantity, price) VALUES (?, ?, 1, 4.00)');
mysqli_stmt_bind_param($ambiguousOrderInsert, 'is', $legacyUserId, $ambiguousTitle);
assert_true(mysqli_stmt_execute($ambiguousOrderInsert), 'Unable to create ambiguous legacy order fixture.');
$ambiguousOrderId = mysqli_insert_id($legacyDb);
mysqli_stmt_close($ambiguousOrderInsert);

$attributionMigrationPath = $root . '/Online-Food-Ordering-System-in-PHP-main/DATABASE FILE/migrations/002_relational_integrity.sql';
$attributionMigration = file_get_contents($attributionMigrationPath);
assert_true(is_string($attributionMigration), 'Unable to read order restaurant attribution migration.');
assert_true(mysqli_multi_query($legacyDb, $attributionMigration), 'Relational-integrity/order-attribution migration failed: ' . mysqli_error($legacyDb));
do {
    $attributionResult = mysqli_store_result($legacyDb);
    if ($attributionResult instanceof mysqli_result) {
        mysqli_free_result($attributionResult);
    }
    if (!mysqli_more_results($legacyDb)) {
        break;
    }
    assert_true(mysqli_next_result($legacyDb), 'Relational-integrity/order-attribution migration execution failed: ' . mysqli_error($legacyDb));
} while (true);

$legacyBackfill = mysqli_prepare($legacyDb, 'SELECT rs_id FROM users_orders WHERE o_id = ? LIMIT 1');
mysqli_stmt_bind_param($legacyBackfill, 'i', $legacyUniqueOrderId);
assert_true(mysqli_stmt_execute($legacyBackfill), 'Unable to verify legacy order attribution.');
mysqli_stmt_bind_result($legacyBackfill, $backfilledRestaurantId);
assert_true(mysqli_stmt_fetch($legacyBackfill) && (int) $backfilledRestaurantId === (int) $uniqueDish['rs_id'], 'Unambiguous legacy order was not assigned to its restaurant.');
mysqli_stmt_close($legacyBackfill);

$ambiguousLookup = mysqli_prepare($legacyDb, 'SELECT rs_id FROM users_orders WHERE o_id = ? LIMIT 1');
mysqli_stmt_bind_param($ambiguousLookup, 'i', $ambiguousOrderId);
assert_true(mysqli_stmt_execute($ambiguousLookup), 'Unable to verify ambiguous legacy order attribution.');
mysqli_stmt_bind_result($ambiguousLookup, $ambiguousRestaurantId);
assert_true(mysqli_stmt_fetch($ambiguousLookup) && $ambiguousRestaurantId === null, 'Ambiguous legacy order must remain unassigned rather than guessing a restaurant.');
mysqli_stmt_close($ambiguousLookup);

$foreignKeyCountResult = mysqli_query(
    $legacyDb,
    "SELECT COUNT(*) AS total FROM information_schema.TABLE_CONSTRAINTS WHERE CONSTRAINT_SCHEMA = DATABASE() AND CONSTRAINT_TYPE = 'FOREIGN KEY'"
);
$foreignKeyCountRow = $foreignKeyCountResult ? mysqli_fetch_assoc($foreignKeyCountResult) : null;
assert_true((int) ($foreignKeyCountRow['total'] ?? 0) === 5, 'Existing-database migration did not create all five foreign keys.');

$uniqueIndexCountResult = mysqli_query(
    $legacyDb,
    "SELECT COUNT(DISTINCT INDEX_NAME) AS total FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND NON_UNIQUE = 0 AND INDEX_NAME IN ('uq_admin_username', 'uq_admin_email', 'uq_users_username', 'uq_users_email')"
);
$uniqueIndexCountRow = $uniqueIndexCountResult ? mysqli_fetch_assoc($uniqueIndexCountResult) : null;
assert_true((int) ($uniqueIndexCountRow['total'] ?? 0) === 4, 'Existing-database migrations did not create all four unique admin/customer username/email indexes.');

$utf8TableCountResult = mysqli_query($legacyDb, "SELECT COUNT(*) AS total FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN ('admin', 'res_category', 'restaurant', 'dishes', 'users', 'users_orders', 'remark') AND TABLE_COLLATION = 'utf8mb4_unicode_ci'");
$utf8TableCountRow = $utf8TableCountResult ? mysqli_fetch_assoc($utf8TableCountResult) : null;
assert_true((int) ($utf8TableCountRow['total'] ?? 0) === 7, 'Existing-database migration did not convert all seven application tables to utf8mb4.');

mysqli_close($legacyDb);
mysqli_close($db);
fwrite(STDOUT, "Database schema, uniqueness, foreign-key and initial-admin bootstrap checks passed.\n");
