<?php
declare(strict_types=1);

require_once __DIR__ . '/auth_guard.php';
require_once __DIR__ . '/../connection/connect.php';

$userIdValue = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST'
    ? ($_POST['user_id'] ?? null)
    : ($_GET['user_upd'] ?? null);
$userId = is_string($userIdValue) && ctype_digit($userIdValue) ? (int) $userIdValue : filter_var($userIdValue, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if (!$userId || $userId < 1) {
    http_response_code(400);
    exit('Invalid customer identifier.');
}

$error = '';
$updated = (($_GET['updated'] ?? '') === '1');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    admin_require_csrf_post();
    $username = $_POST['uname'] ?? null;
    $firstName = $_POST['fname'] ?? null;
    $lastName = $_POST['lname'] ?? null;
    $email = $_POST['email'] ?? null;
    $phone = $_POST['phone'] ?? null;
    $password = $_POST['password'] ?? null;

    if (!is_string($username) || !is_string($firstName) || !is_string($lastName) ||
        !is_string($email) || !is_string($phone) || !is_string($password)) {
        $error = 'Please submit valid customer details.';
    } else {
        $username = trim($username);
        $firstName = trim($firstName);
        $lastName = trim($lastName);
        $email = trim($email);
        $phone = trim($phone);

        if (!preg_match('/^[A-Za-z0-9_.-]{3,50}$/', $username) ||
            $firstName === '' || mb_strlen($firstName, 'UTF-8') > 100 ||
            $lastName === '' || mb_strlen($lastName, 'UTF-8') > 100 ||
            !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 222 ||
            !preg_match('/^[0-9+() .-]{7,20}$/', $phone) ||
            ($password !== '' && (strlen($password) < 12 || strlen($password) > 4096))) {
            $error = 'Customer details do not meet the allowed format or length.';
        } else {
            $duplicate = mysqli_prepare(
                $db,
                'SELECT u_id FROM users WHERE (username = ? OR email = ?) AND u_id <> ? LIMIT 1'
            );
            if (!$duplicate) {
                error_log('Admin customer duplicate check prepare failed: ' . mysqli_error($db));
                http_response_code(500);
                $error = 'Unable to update this customer right now.';
            } else {
                mysqli_stmt_bind_param($duplicate, 'ssi', $username, $email, $userId);
                $checked = mysqli_stmt_execute($duplicate);
                $duplicateResult = $checked ? mysqli_stmt_get_result($duplicate) : false;
                $duplicateRow = $duplicateResult ? mysqli_fetch_assoc($duplicateResult) : null;
                mysqli_stmt_close($duplicate);

                if (!$checked) {
                    error_log('Admin customer duplicate check failed.');
                    http_response_code(500);
                    $error = 'Unable to update this customer right now.';
                } elseif ($duplicateRow) {
                    $error = 'That username or email is already in use.';
                } else {
                    if ($password === '') {
                        $update = mysqli_prepare(
                            $db,
                            'UPDATE users SET username = ?, f_name = ?, l_name = ?, email = ?, phone = ? WHERE u_id = ?'
                        );
                        if ($update) {
                            mysqli_stmt_bind_param($update, 'sssssi', $username, $firstName, $lastName, $email, $phone, $userId);
                        }
                    } else {
                        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
                        if ($passwordHash === false) {
                            http_response_code(500);
                            $error = 'Unable to update this customer right now.';
                            $update = false;
                        } else {
                            $update = mysqli_prepare(
                            $db,
                            'UPDATE users SET username = ?, f_name = ?, l_name = ?, email = ?, phone = ?, password = ? WHERE u_id = ?'
                        );
                            if ($update) {
                                mysqli_stmt_bind_param($update, 'ssssssi', $username, $firstName, $lastName, $email, $phone, $passwordHash, $userId);
                            }
                        }
                    }

                    if (!$update && $error !== '') {
                        // Password hashing failed; retain the error and do not execute an update.
                    } elseif (!$update) {
                        error_log('Admin customer update prepare failed: ' . mysqli_error($db));
                        http_response_code(500);
                        $error = 'Unable to update this customer right now.';
                    } else {
                        $saved = mysqli_stmt_execute($update);
                        $affected = mysqli_stmt_affected_rows($update);
                        mysqli_stmt_close($update);
                        if (!$saved) {
                            error_log('Admin customer update failed.');
                            http_response_code(500);
                            $error = 'Unable to update this customer right now.';
                        } elseif ($affected < 0) {
                            $error = 'Unable to update this customer right now.';
                        } else {
                            header('Location: update_users.php?user_upd=' . $userId . '&updated=1', true, 303);
                            exit;
                        }
                    }
                }
            }
        }
    }
}

$stmt = mysqli_prepare(
    $db,
    'SELECT username, f_name, l_name, email, phone FROM users WHERE u_id = ? LIMIT 1'
);
if (!$stmt) {
    error_log('Admin customer profile prepare failed: ' . mysqli_error($db));
    http_response_code(500);
    exit('Unable to load this customer.');
}
mysqli_stmt_bind_param($stmt, 'i', $userId);
if (!mysqli_stmt_execute($stmt)) {
    error_log('Admin customer profile lookup failed: ' . mysqli_stmt_error($stmt));
    mysqli_stmt_close($stmt);
    http_response_code(500);
    exit('Unable to load this customer.');
}
$result = mysqli_stmt_get_result($stmt);
$customer = $result ? mysqli_fetch_assoc($result) : null;
mysqli_stmt_close($stmt);
if (!$customer) {
    http_response_code(404);
    exit('Customer not found.');
}

function admin_customer_edit_escape($value): string
{
    return htmlspecialchars(is_scalar($value) ? (string) $value : '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Edit Customer #<?= (int) $userId ?></title>
    <link href="css/lib/bootstrap/bootstrap.min.css" rel="stylesheet">
    <link href="css/helper.css" rel="stylesheet">
    <link href="css/style.css" rel="stylesheet">
</head>
<body>
<main class="container" style="padding:24px;max-width:760px;">
    <h1>Edit Customer</h1>
    <?php if ($updated): ?><div class="alert alert-success" role="status">Customer details updated.</div><?php endif; ?>
    <?php if ($error !== ''): ?><div class="alert alert-danger" role="alert"><?= admin_customer_edit_escape($error) ?></div><?php endif; ?>
    <form method="post" action="update_users.php?user_upd=<?= (int) $userId ?>">
        <?= admin_csrf_input() ?>
        <input type="hidden" name="user_id" value="<?= (int) $userId ?>">
        <div class="form-group"><label for="uname">Username</label><input class="form-control" id="uname" name="uname" maxlength="50" required value="<?= admin_customer_edit_escape($_POST['uname'] ?? $customer['username']) ?>"></div>
        <div class="form-group"><label for="fname">First name</label><input class="form-control" id="fname" name="fname" maxlength="100" required value="<?= admin_customer_edit_escape($_POST['fname'] ?? $customer['f_name']) ?>"></div>
        <div class="form-group"><label for="lname">Last name</label><input class="form-control" id="lname" name="lname" maxlength="100" required value="<?= admin_customer_edit_escape($_POST['lname'] ?? $customer['l_name']) ?>"></div>
        <div class="form-group"><label for="email">Email</label><input class="form-control" type="email" id="email" name="email" maxlength="222" required value="<?= admin_customer_edit_escape($_POST['email'] ?? $customer['email']) ?>"></div>
        <div class="form-group"><label for="phone">Phone</label><input class="form-control" id="phone" name="phone" maxlength="20" required value="<?= admin_customer_edit_escape($_POST['phone'] ?? $customer['phone']) ?>"></div>
        <div class="form-group"><label for="password">New password (optional)</label><input class="form-control" type="password" id="password" name="password" minlength="12" maxlength="4096" autocomplete="new-password"><small class="form-text text-muted">Leave blank to keep the current password. New passwords must contain at least 12 characters.</small></div>
        <button type="submit" class="btn btn-primary">Save changes</button>
        <a href="all_users.php" class="btn btn-secondary">Back to customers</a>
    </form>
</main>
</body>
</html>
