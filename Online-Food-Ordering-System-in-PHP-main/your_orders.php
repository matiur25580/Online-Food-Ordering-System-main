<?php
require_once __DIR__ . '/connection/session.php';
require_once __DIR__ . '/connection/connect.php';

$userId = app_require_active_customer($db);
$orderCancelNotice = $_SESSION['order_cancel_notice'] ?? '';
unset($_SESSION['order_cancel_notice']);
$orderSuccessNotice = $_SESSION['order_success_notice'] ?? '';
unset($_SESSION['order_success_notice']);
$csrfToken = app_csrf_token();

$stmt = mysqli_prepare(
    $db,
    'SELECT o.o_id, o.title, o.quantity, o.price, o.status, o.date, r.title AS restaurant_title
     FROM users_orders AS o
     LEFT JOIN restaurant AS r ON r.rs_id = o.rs_id
     WHERE o.u_id = ? ORDER BY o.date DESC, o.o_id DESC'
);
$orders = [];
$orderLoadFailed = false;
if (!$stmt) {
    error_log('Unable to prepare customer order history query: ' . mysqli_error($db));
    $orderLoadFailed = true;
} else {
    mysqli_stmt_bind_param($stmt, 'i', $userId);
    if (!mysqli_stmt_execute($stmt)) {
        error_log('Customer order history query failed: ' . mysqli_stmt_error($stmt));
        $orderLoadFailed = true;
    } else {
        $result = mysqli_stmt_get_result($stmt);
        if ($result) {
            while ($row = mysqli_fetch_assoc($result)) {
                $orders[] = $row;
            }
        } else {
            error_log('Unable to retrieve customer order history result: ' . mysqli_error($db));
            $orderLoadFailed = true;
        }
    }
    mysqli_stmt_close($stmt);
}

$orderRemarks = [];
if (!$orderLoadFailed && $orders !== []) {
    $remarkQuery = mysqli_prepare(
        $db,
        'SELECT r.frm_id, r.status, r.remark, r.remarkDate
         FROM remark AS r
         INNER JOIN users_orders AS o ON o.o_id = r.frm_id
         WHERE o.u_id = ?
         ORDER BY r.remarkDate DESC, r.id DESC'
    );
    if (!$remarkQuery) {
        error_log('Unable to prepare customer order update history query: ' . mysqli_error($db));
    } else {
        mysqli_stmt_bind_param($remarkQuery, 'i', $userId);
        if (mysqli_stmt_execute($remarkQuery)) {
            $remarkResult = mysqli_stmt_get_result($remarkQuery);
            if ($remarkResult) {
                while ($remark = mysqli_fetch_assoc($remarkResult)) {
                    $orderRemarks[(int) $remark['frm_id']][] = $remark;
                }
            }
        } else {
            error_log('Customer order update history query failed: ' . mysqli_stmt_error($remarkQuery));
        }
        mysqli_stmt_close($remarkQuery);
    }
}

function customer_order_status(?string $status): array
{
    $value = strtolower(trim((string) $status));
    if ($value === '' || $value === 'null' || $value === 'pending') {
        return ['Pending', 'info', true];
    }
    if ($value === 'in process') {
        return ['On the way', 'warning', false];
    }
    if ($value === 'closed') {
        return ['Delivered', 'success', false];
    }
    if ($value === 'rejected') {
        return ['Cancelled', 'danger', false];
    }
    return ['Status unavailable', 'secondary', false];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>My Orders</title>
    <link href="css/bootstrap.min.css" rel="stylesheet">
    <link href="css/font-awesome.min.css" rel="stylesheet">
    <link href="css/animsition.min.css" rel="stylesheet">
    <link href="css/animate.css" rel="stylesheet">
    <link href="css/style.css" rel="stylesheet">
</head>
<body>
<header id="header" class="header-scroll top-header headrom">
    <nav class="navbar navbar-dark">
        <div class="container">
            <a class="navbar-brand" href="index.php"><img class="img-rounded" src="images/logo.png" alt="Home" width="18%"></a>
            <ul class="nav navbar-nav">
                <li class="nav-item"><a class="nav-link" href="index.php">Home</a></li>
                <li class="nav-item"><a class="nav-link" href="restaurants.php">Restaurants</a></li>
                <li class="nav-item"><a class="nav-link active" href="your_orders.php">My Orders</a></li>
                <li class="nav-item"><a class="nav-link" href="profile.php">My Profile</a></li>
                <li class="nav-item"><a class="nav-link" href="logout.php">Logout</a></li>
            </ul>
        </div>
    </nav>
</header>
<div class="page-wrapper">
    <section class="restaurants-page">
        <div class="container m-t-30">
            <h2>My Orders</h2>
            <?php if ($orderSuccessNotice !== ''): ?>
                <div class="alert alert-success" role="status"><?php echo htmlspecialchars((string) $orderSuccessNotice, ENT_QUOTES, 'UTF-8'); ?></div>
            <?php endif; ?>
            <?php if ($orderCancelNotice !== ''): ?>
                <div class="alert alert-info" role="status"><?php echo htmlspecialchars((string) $orderCancelNotice, ENT_QUOTES, 'UTF-8'); ?></div>
            <?php endif; ?>
            <?php if ($orderLoadFailed): ?>
                <div class="alert alert-danger" role="alert">Unable to load your orders right now. Please try again later.</div>
            <?php elseif ($orders === []): ?>
                <div class="alert alert-info" role="status">You have no orders placed yet.</div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-bordered table-hover">
                        <thead><tr><th>Item</th><th>Restaurant</th><th>Quantity</th><th>Price</th><th>Status</th><th>Date</th><th>Order updates</th><th>Action</th></tr></thead>
                        <tbody>
                        <?php foreach ($orders as $order): ?>
                            <?php [$statusLabel, $statusStyle, $canCancel] = customer_order_status(isset($order['status']) ? (string) $order['status'] : null); ?>
                            <tr>
                                <td><?php echo htmlspecialchars((string) $order['title'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><?php echo htmlspecialchars((string) ($order['restaurant_title'] ?? 'Legacy / unassigned'), ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><?php echo (int) $order['quantity']; ?></td>
                                <td>$<?php echo htmlspecialchars(number_format((float) $order['price'], 2, '.', ''), ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><span class="label label-<?php echo htmlspecialchars($statusStyle, ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($statusLabel, ENT_QUOTES, 'UTF-8'); ?></span></td>
                                <td><?php echo htmlspecialchars((string) $order['date'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td>
                                    <?php
                                    $history = $orderRemarks[(int) $order['o_id']] ?? [];
                                    if ($history !== []):
                                    ?>
                                        <details>
                                            <summary>View updates (<?= count($history) ?>)</summary>
                                            <ul class="list-unstyled">
                                                <?php foreach ($history as $entry): ?>
                                                    <li class="m-t-10">
                                                        <strong><?= htmlspecialchars((string) ($entry['status'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></strong>
                                                        <small class="text-muted"><?= htmlspecialchars((string) ($entry['remarkDate'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></small>
                                                        <div><?= nl2br(htmlspecialchars((string) ($entry['remark'] ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')) ?></div>
                                                    </li>
                                                <?php endforeach; ?>
                                            </ul>
                                        </details>
                                    <?php else: ?>
                                        <span class="text-muted">No updates yet</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($canCancel): ?>
                                        <form action="delete_orders.php" method="post" onsubmit="return confirm('Are you sure you want to cancel this order?');">
                                            <input type="hidden" name="order_del" value="<?php echo (int) $order['o_id']; ?>">
                                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>">
                                            <button type="submit" class="btn btn-danger btn-xs" aria-label="Cancel order">Cancel</button>
                                        </form>
                                    <?php else: ?>
                                        <span aria-label="No action available">—</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
            <p><a href="restaurants.php">Order more food</a></p>
        </div>
    </section>
    <?php include __DIR__ . '/include/footer.php'; ?>
</div>
<script src="js/jquery.min.js"></script>
<script src="js/tether.min.js"></script>
<script src="js/bootstrap.min.js"></script>
<script src="js/animsition.min.js"></script>
<script src="js/foodpicky.min.js"></script>
</body>
</html>
