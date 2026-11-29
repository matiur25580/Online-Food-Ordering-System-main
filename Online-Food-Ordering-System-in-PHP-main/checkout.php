<?php
require_once __DIR__ . '/connection/session.php';
require_once __DIR__ . '/connection/connect.php';

$userId = app_require_active_customer($db);
$cart = $_SESSION['cart_item'] ?? [];
$checkoutMessage = '';
$cartRows = [];
$totalCents = 0;

function checkout_price_cents(string $price): ?int
{
    if (!preg_match('/^(0|[1-9][0-9]{0,7})(?:\.([0-9]{1,2}))?$/', $price, $matches)) {
        return null;
    }
    $fraction = str_pad($matches[2] ?? '', 2, '0');
    return ((int) $matches[1] * 100) + (int) $fraction;
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    app_require_csrf_post();

    if (!is_array($cart) || $cart === [] || count($cart) > 100) {
        http_response_code(400);
        exit('Your cart is empty or contains too many items.');
    }

    if (!mysqli_begin_transaction($db)) {
        error_log('Unable to start checkout transaction: ' . mysqli_error($db));
        http_response_code(500);
        exit('Unable to place your order right now.');
    }

    $dishQuery = mysqli_prepare($db, 'SELECT d.title, d.price, d.rs_id, r.title AS restaurant_title FROM dishes AS d INNER JOIN restaurant AS r ON r.rs_id = d.rs_id WHERE d.d_id = ? LIMIT 1');
    $orderInsert = mysqli_prepare($db, 'INSERT INTO users_orders (u_id, rs_id, title, quantity, price) VALUES (?, ?, ?, ?, ?)');
    if (!$dishQuery || !$orderInsert) {
        mysqli_rollback($db);
        error_log('Unable to prepare checkout statements: ' . mysqli_error($db));
        http_response_code(500);
        exit('Unable to place your order right now.');
    }

    $valid = true;
    foreach ($cart as $item) {
        if (!is_array($item)) {
            $valid = false;
            break;
        }
        $dishId = filter_var($item['d_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $quantity = filter_var($item['quantity'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 99]]);
        if ($dishId === false || $quantity === false) {
            $valid = false;
            break;
        }

        mysqli_stmt_bind_param($dishQuery, 'i', $dishId);
        if (!mysqli_stmt_execute($dishQuery)) {
            $valid = false;
            error_log('Checkout dish lookup failed: ' . mysqli_stmt_error($dishQuery));
            break;
        }
        mysqli_stmt_bind_result($dishQuery, $dishTitle, $dishPrice, $dishRestaurantId, $restaurantTitle);
        if (!mysqli_stmt_fetch($dishQuery)) {
            mysqli_stmt_free_result($dishQuery);
            $valid = false;
            break;
        }
        mysqli_stmt_free_result($dishQuery);

        $restaurantId = (int) $dishRestaurantId;
        if ($restaurantId < 1 || (array_key_exists('rs_id', $item) &&
            filter_var($item['rs_id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) !== $restaurantId)) {
            $valid = false;
            error_log('Checkout encountered an invalid restaurant reference in the cart.');
            break;
        }

        $priceString = (string) $dishPrice;
        $priceCents = checkout_price_cents($priceString);
        if ($priceCents === null) {
            $valid = false;
            error_log('Checkout encountered an invalid dish price.');
            break;
        }

        mysqli_stmt_bind_param($orderInsert, 'iisis', $userId, $restaurantId, $dishTitle, $quantity, $priceString);
        if (!mysqli_stmt_execute($orderInsert)) {
            $valid = false;
            error_log('Checkout order insert failed: ' . mysqli_stmt_error($orderInsert));
            break;
        }
    }

    mysqli_stmt_close($dishQuery);
    mysqli_stmt_close($orderInsert);

    if (!$valid) {
        mysqli_rollback($db);
        http_response_code(400);
        exit('Your cart contains an invalid or unavailable item. Please review it and try again.');
    }

    if (!mysqli_commit($db)) {
        mysqli_rollback($db);
        error_log('Checkout transaction commit failed: ' . mysqli_error($db));
        http_response_code(500);
        exit('Unable to place your order right now.');
    }

    unset($_SESSION['cart_item']);
    unset($_SESSION['csrf_token']);
    app_csrf_token();
    $_SESSION['order_success_notice'] = 'Your order has been placed successfully.';
    header('Location: your_orders.php');
    exit;
}

if (!is_array($cart) || $cart === [] || count($cart) > 100) {
    $checkoutMessage = 'Your cart is empty. Please add menu items before checkout.';
} else {
    $dishQuery = mysqli_prepare($db, 'SELECT d.title, d.price, d.rs_id, r.title AS restaurant_title FROM dishes AS d INNER JOIN restaurant AS r ON r.rs_id = d.rs_id WHERE d.d_id = ? LIMIT 1');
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
            mysqli_stmt_bind_result($dishQuery, $dishTitle, $dishPrice, $dishRestaurantId, $restaurantTitle);
            if (!mysqli_stmt_fetch($dishQuery)) {
                mysqli_stmt_free_result($dishQuery);
                $checkoutMessage = 'A menu item in your cart is no longer available.';
                break;
            }
            mysqli_stmt_free_result($dishQuery);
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
                'restaurant_title' => (string) $restaurantTitle,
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
                        <thead><tr><th>Item</th><th>Restaurant</th><th>Quantity</th><th>Unit price</th><th>Subtotal</th></tr></thead>
                        <tbody>
                        <?php foreach ($cartRows as $row): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($row['title'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><?php echo htmlspecialchars($row['restaurant_title'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><?php echo (int) $row['quantity']; ?></td>
                                <td>$<?php echo checkout_money($row['unit_cents']); ?></td>
                                <td>$<?php echo checkout_money($row['line_cents']); ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                        <tfoot><tr><th colspan="4">Total</th><th>$<?php echo checkout_money($totalCents); ?></th></tr></tfoot>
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
