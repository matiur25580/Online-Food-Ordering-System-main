<?php
require_once __DIR__ . '/connection/session.php';
require_once __DIR__ . '/connection/connect.php';
require_once __DIR__ . '/connection/cart.php';
require_once __DIR__ . '/connection/checkout.php';

$userId = app_require_active_customer($db);
$cart = $_SESSION['cart_item'] ?? [];
$cartRestaurantId = filter_var($_SESSION['cart_restaurant_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$checkoutMessage = '';
$cartRows = [];
$totalCents = 0;


if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    app_require_csrf_post();

    $result = app_place_customer_order(
        $db,
        $userId,
        is_array($cart) ? $cart : [],
        is_int($cartRestaurantId) ? $cartRestaurantId : null
    );

    if ($result !== 'placed') {
        http_response_code($result === 'invalid' ? 400 : 500);
        exit($result === 'invalid'
            ? 'Your cart contains an invalid or unavailable item. Please review it and try again.'
            : 'Unable to place your order right now.');
    }

    app_cart_clear($_SESSION);
    unset($_SESSION['csrf_token']);
    app_csrf_token();
    $_SESSION['order_success_notice'] = 'Your order has been placed successfully.';
    header('Location: your_orders.php', true, 303);
    exit;
}
if (!is_array($cart) || $cart === [] || count($cart) > 100 || $cartRestaurantId === false || $cartRestaurantId === null) {
    $checkoutMessage = 'Your cart is empty. Please add menu items before checkout.';
} else {
    $dishQuery = mysqli_prepare($db, 'SELECT title, price, rs_id FROM dishes WHERE d_id = ? LIMIT 1');
    if (!$dishQuery) {
        error_log('Unable to prepare checkout summary query: ' . mysqli_error($db));
        $checkoutMessage = 'Your cart is temporarily unavailable. Please try again later.';
    } else {
        foreach ($cart as $item) {
            if (!is_array($item)) {
                $checkoutMessage = 'Your cart contains an invalid item. Please review it.';
                break;
            }
            $dishId = filter_var($item['d_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $quantity = filter_var($item['quantity'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 99]]);
            if ($dishId === false || $quantity === false) {
                $checkoutMessage = 'Your cart contains an invalid item. Please review it.';
                break;
            }
            mysqli_stmt_bind_param($dishQuery, 'i', $dishId);
            if (!mysqli_stmt_execute($dishQuery)) {
                $checkoutMessage = 'Unable to load your cart right now.';
                error_log('Checkout summary lookup failed: ' . mysqli_stmt_error($dishQuery));
                break;
            }
            mysqli_stmt_bind_result($dishQuery, $dishTitle, $dishPrice, $dishRestaurantId);
            if (!mysqli_stmt_fetch($dishQuery)) {
                mysqli_stmt_free_result($dishQuery);
                $checkoutMessage = 'A menu item in your cart is no longer available.';
                break;
            }
            mysqli_stmt_free_result($dishQuery);
            if ((int) $dishRestaurantId !== (int) $cartRestaurantId) {
                $checkoutMessage = 'Your cart contains items from different restaurants. Please clear it and try again.';
                break;
            }
            $priceString = (string) $dishPrice;
            $priceCents = checkout_price_cents($priceString);
            if ($priceCents === null) {
                $checkoutMessage = 'A menu item has an invalid price. Please contact support.';
                break;
            }
            $lineTotal = $priceCents * $quantity;
            $totalCents += $lineTotal;
            $cartRows[] = [
                'title' => (string) $dishTitle,
                'quantity' => $quantity,
                'unit_cents' => $priceCents,
                'line_cents' => $lineTotal,
            ];
        }
        mysqli_stmt_close($dishQuery);
    }
}

$csrfToken = app_csrf_token();
function checkout_money(int $cents): string
{
    return number_format($cents / 100, 2, '.', '');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Checkout || Online Food Ordering System</title>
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
                <li class="nav-item"><a class="nav-link" href="your_orders.php">My Orders</a></li>
            </ul>
        </div>
    </nav>
</header>
<div class="page-wrapper">
    <section class="restaurants-page">
        <div class="container m-t-30">
            <h2>Review your order</h2>
            <?php if ($checkoutMessage !== ''): ?>
                <div class="alert alert-warning" role="alert"><?php echo htmlspecialchars($checkoutMessage, ENT_QUOTES, 'UTF-8'); ?></div>
            <?php elseif ($cartRows !== []): ?>
                <div class="table-responsive">
                    <table class="table table-bordered">
                        <thead><tr><th>Item</th><th>Quantity</th><th>Unit price</th><th>Subtotal</th></tr></thead>
                        <tbody>
                        <?php foreach ($cartRows as $row): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($row['title'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><?php echo (int) $row['quantity']; ?></td>
                                <td>$<?php echo checkout_money($row['unit_cents']); ?></td>
                                <td>$<?php echo checkout_money($row['line_cents']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                        <tfoot><tr><th colspan="3">Total</th><th>$<?php echo checkout_money($totalCents); ?></th></tr></tfoot>
                    </table>
                </div>
                <form action="checkout.php" method="post">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>">
                    <button type="submit" name="submit" value="1" class="btn btn-success btn-block" onclick="return confirm('Do you want to confirm this order?');">Place order (Cash on Delivery)</button>
                </form>
            <?php endif; ?>
            <p class="m-t-20"><a href="restaurants.php">Continue shopping</a></p>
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
