<?php
declare(strict_types=1);

require_once __DIR__ . '/auth_guard.php';
require_once __DIR__ . '/../connection/connect.php';

$orderId = filter_input(INPUT_GET, 'form_id', FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1],
]);
if (!$orderId) {
    http_response_code(400);
    exit('Invalid order identifier.');
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    admin_require_csrf_post();

    $status = $_POST['status'] ?? null;
    $remark = $_POST['remark'] ?? null;
    if (!is_string($status) || !is_string($remark)) {
        http_response_code(422);
        exit('Invalid order update.');
    }
    $remark = trim($remark);
    if (!in_array($status, ['in process', 'closed', 'rejected'], true) ||
        $remark === '' || mb_strlen($remark, 'UTF-8') > 5000) {
        http_response_code(422);
        exit('Choose a valid status and provide a message of at most 5000 characters.');
    }

    if (!mysqli_begin_transaction($db)) {
        error_log('Unable to begin admin order update transaction: ' . mysqli_error($db));
        http_response_code(500);
        exit('Unable to update this order. Please try again.');
    }

    try {
        $check = mysqli_prepare($db, 'SELECT status FROM users_orders WHERE o_id = ? FOR UPDATE');
        if (!$check) {
            throw new RuntimeException('Order lookup preparation failed: ' . mysqli_error($db));
        }
        mysqli_stmt_bind_param($check, 'i', $orderId);
        if (!mysqli_stmt_execute($check)) {
            throw new RuntimeException('Order lookup failed: ' . mysqli_stmt_error($check));
        }
        $result = mysqli_stmt_get_result($check);
        $order = $result ? mysqli_fetch_assoc($result) : null;
        mysqli_stmt_close($check);
        if (!$order) {
            mysqli_rollback($db);
            http_response_code(404);
            exit('Order not found.');
        }

        $current = strtolower(trim((string) ($order['status'] ?? '')));
        if ($current === '' || $current === 'null' || $current === 'pending') {
            $allowedNext = ['in process', 'rejected'];
        } elseif ($current === 'in process') {
            $allowedNext = ['closed', 'rejected'];
        } else {
            $allowedNext = [];
        }
        if (!in_array($status, $allowedNext, true)) {
            mysqli_rollback($db);
            http_response_code(409);
            exit('This order can no longer transition to the selected status.');
        }

        $remarkStmt = mysqli_prepare($db, 'INSERT INTO remark (frm_id, status, remark) VALUES (?, ?, ?)');
        if (!$remarkStmt) {
            throw new RuntimeException('Remark preparation failed: ' . mysqli_error($db));
        }
        mysqli_stmt_bind_param($remarkStmt, 'iss', $orderId, $status, $remark);
        if (!mysqli_stmt_execute($remarkStmt)) {
            throw new RuntimeException('Remark insert failed: ' . mysqli_stmt_error($remarkStmt));
        }
        mysqli_stmt_close($remarkStmt);

        $update = mysqli_prepare($db, 'UPDATE users_orders SET status = ? WHERE o_id = ?');
        if (!$update) {
            throw new RuntimeException('Order update preparation failed: ' . mysqli_error($db));
        }
        mysqli_stmt_bind_param($update, 'si', $status, $orderId);
        if (!mysqli_stmt_execute($update) || mysqli_stmt_affected_rows($update) !== 1) {
            throw new RuntimeException('Order status update failed: ' . mysqli_stmt_error($update));
        }
        mysqli_stmt_close($update);

        if (!mysqli_commit($db)) {
            throw new RuntimeException('Order update commit failed: ' . mysqli_error($db));
        }
        header('Location: view_order.php?user_upd=' . $orderId, true, 303);
        exit;
    } catch (Throwable $error) {
        mysqli_rollback($db);
        error_log('Admin order update failed: ' . $error->getMessage());
        http_response_code(500);
        exit('Unable to update this order. Please try again.');
    }
}

$check = mysqli_prepare($db, 'SELECT status FROM users_orders WHERE o_id = ? LIMIT 1');
if (!$check) {
    error_log('Admin order form lookup prepare failed: ' . mysqli_error($db));
    http_response_code(500);
    exit('Unable to load this order.');
}
mysqli_stmt_bind_param($check, 'i', $orderId);
if (!mysqli_stmt_execute($check)) {
    error_log('Admin order form lookup failed: ' . mysqli_stmt_error($check));
    mysqli_stmt_close($check);
    http_response_code(500);
    exit('Unable to load this order.');
}
$result = mysqli_stmt_get_result($check);
$order = $result ? mysqli_fetch_assoc($result) : null;
mysqli_stmt_close($check);
if (!$order) {
    http_response_code(404);
    exit('Order not found.');
}
$current = strtolower(trim((string) ($order['status'] ?? '')));
$allowedNext = ($current === '' || $current === 'null' || $current === 'pending')
    ? ['in process', 'rejected']
    : (($current === 'in process') ? ['closed', 'rejected'] : []);
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Update Order #<?= (int) $orderId ?></title>
    <link href="css/lib/bootstrap/bootstrap.min.css" rel="stylesheet">
    <link href="css/helper.css" rel="stylesheet">
    <link href="css/style.css" rel="stylesheet">
</head>
<body>
<main class="container" style="padding:24px;">
    <h1>Update Order #<?= (int) $orderId ?></h1>
    <?php if ($allowedNext === []): ?>
        <div class="alert alert-info">This order is in a final state and cannot be changed.</div>
    <?php else: ?>
        <form method="post">
            <?= admin_csrf_input() ?>
            <div class="form-group">
                <label for="status">New status</label>
                <select class="form-control" id="status" name="status" required>
                    <option value="">Select status</option>
                    <?php foreach ($allowedNext as $next): ?>
                        <option value="<?= htmlspecialchars($next, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>"><?= htmlspecialchars(ucwords($next), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="remark">Customer message</label>
                <textarea class="form-control" id="remark" name="remark" rows="6" maxlength="5000" required></textarea>
                <small class="form-text text-muted">Maximum 5000 characters. The message is saved in the order history.</small>
            </div>
            <button type="submit" class="btn btn-primary">Save update</button>
            <a class="btn btn-secondary" href="view_order.php?user_upd=<?= (int) $orderId ?>">Cancel</a>
        </form>
    <?php endif; ?>
</main>
</body>
</html>
