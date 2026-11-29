<?php
declare(strict_types=1);

/**
 * One-time initial administrator bootstrap.
 *
 * Run from the repository root with FOOD_ADMIN_USERNAME,
 * FOOD_ADMIN_EMAIL and FOOD_ADMIN_PASSWORD set in the process environment.
 * This script intentionally cannot be invoked through a web server.
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit("Not found.\n");
}

require_once __DIR__ . '/../Online-Food-Ordering-System-in-PHP-main/connection/connect.php';

$username = getenv('FOOD_ADMIN_USERNAME');
$email = getenv('FOOD_ADMIN_EMAIL');
$password = getenv('FOOD_ADMIN_PASSWORD');

if (!is_string($username) || !preg_match('/^[A-Za-z0-9_.-]{3,100}$/', $username) ||
    !is_string($email) || strlen($email) > 222 || !filter_var($email, FILTER_VALIDATE_EMAIL) ||
    !is_string($password) || strlen($password) < 16 || strlen($password) > 4096) {
    fwrite(STDERR, "Set a valid FOOD_ADMIN_USERNAME, FOOD_ADMIN_EMAIL and a FOOD_ADMIN_PASSWORD of 16-4096 characters.\n");
    exit(1);
}

$lockName = 'online_food_initial_admin_bootstrap';
$lockResult = mysqli_query($db, "SELECT GET_LOCK('online_food_initial_admin_bootstrap', 10) AS acquired");
$lockRow = $lockResult ? mysqli_fetch_assoc($lockResult) : null;
if ((int) ($lockRow['acquired'] ?? 0) !== 1) {
    fwrite(STDERR, "Could not acquire the administrator setup lock. Try again.\n");
    exit(1);
}

$exitCode = 0;
$message = '';
try {
    $countResult = mysqli_query($db, 'SELECT COUNT(*) AS admin_count FROM admin');
    if (!$countResult) {
        throw new RuntimeException('Unable to inspect the administrator table.');
    }
    $countRow = mysqli_fetch_assoc($countResult);
    mysqli_free_result($countResult);
    if ((int) ($countRow['admin_count'] ?? 0) !== 0) {
        throw new RuntimeException('An administrator already exists; bootstrap is allowed only once on an empty admin table.');
    }

    $passwordHash = password_hash($password, PASSWORD_DEFAULT);
    if (!is_string($passwordHash) || $passwordHash === '') {
        throw new RuntimeException('Password hashing failed.');
    }

    $insert = mysqli_prepare($db, 'INSERT INTO admin (username, password, email, code) VALUES (?, ?, ?, ?)');
    if (!$insert) {
        throw new RuntimeException('Unable to prepare the initial administrator record.');
    }
    $emptyCode = '';
    mysqli_stmt_bind_param($insert, 'ssss', $username, $passwordHash, $email, $emptyCode);
    $inserted = mysqli_stmt_execute($insert);
    $errorNumber = mysqli_stmt_errno($insert);
    mysqli_stmt_close($insert);
    if (!$inserted) {
        if ($errorNumber === 1062) {
            throw new RuntimeException('That administrator username is already in use.');
        }
        throw new RuntimeException('Unable to create the initial administrator.');
    }
    $message = 'Initial administrator created. Sign in through the admin login page.';
} catch (Throwable $error) {
    $exitCode = 1;
    $message = $error->getMessage();
} finally {
    mysqli_query($db, "SELECT RELEASE_LOCK('online_food_initial_admin_bootstrap')");
    mysqli_close($db);
}

if ($exitCode === 0) {
    fwrite(STDOUT, $message . "\n");
} else {
    fwrite(STDERR, $message . "\n");
}
exit($exitCode);
