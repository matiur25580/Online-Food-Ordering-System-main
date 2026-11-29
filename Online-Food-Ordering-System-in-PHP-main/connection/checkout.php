<?php
declare(strict_types=1);

/**
 * Convert a database decimal price to integer cents without floating-point math.
 */
function checkout_price_cents(string $price): ?int
{
    if (!preg_match('/^(0|[1-9][0-9]{0,7})(?:\\.([0-9]{1,2}))?$/', $price, $matches)) {
        return null;
    }
    $fraction = str_pad($matches[2] ?? '', 2, '0');
    return ((int) $matches[1] * 100) + (int) $fraction;
}

/**
 * Place every row in a customer's cart atomically.
 *
 * Returns: placed, invalid, or error. Dish rows are locked until commit/rollback.
 */
function app_place_customer_order(mysqli $db, int $userId, array $cart, ?int $restaurantId): string
{
    if ($userId < 1 || $restaurantId === null || $restaurantId < 1 || $cart === [] || count($cart) > 100) {
        return 'invalid';
    }

    if (!mysqli_begin_transaction($db)) {
        error_log('Unable to start checkout transaction: ' . mysqli_error($db));
        return 'error';
    }

    $dishQuery = null;
    $orderInsert = null;

    try {
        $dishQuery = mysqli_prepare(
            $db,
            'SELECT title, price, rs_id FROM dishes WHERE d_id = ? LIMIT 1 FOR UPDATE'
        );
        $orderInsert = mysqli_prepare(
            $db,
            'INSERT INTO users_orders (u_id, title, quantity, price) VALUES (?, ?, ?, ?)'
        );
        if (!$dishQuery || !$orderInsert) {
            throw new RuntimeException('Unable to prepare checkout statements: ' . mysqli_error($db));
        }

        foreach ($cart as $item) {
            if (!is_array($item)) {
                mysqli_rollback($db);
                return 'invalid';
            }

            $dishId = filter_var($item['d_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $quantity = filter_var($item['quantity'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 99]]);
            if ($dishId === false || $quantity === false) {
                mysqli_rollback($db);
                return 'invalid';
            }

            if (!mysqli_stmt_bind_param($dishQuery, 'i', $dishId) || !mysqli_stmt_execute($dishQuery)) {
                throw new RuntimeException('Checkout dish lookup failed: ' . mysqli_stmt_error($dishQuery));
            }
            if (!mysqli_stmt_bind_result($dishQuery, $dishTitle, $dishPrice, $dishRestaurantId)) {
                throw new RuntimeException('Checkout dish result binding failed: ' . mysqli_stmt_error($dishQuery));
            }
            $found = mysqli_stmt_fetch($dishQuery);
            if ($found === false && mysqli_stmt_errno($dishQuery) !== 0) {
                throw new RuntimeException('Checkout dish fetch failed: ' . mysqli_stmt_error($dishQuery));
            }
            mysqli_stmt_free_result($dishQuery);

            if (!$found || (int) $dishRestaurantId !== $restaurantId) {
                mysqli_rollback($db);
                return 'invalid';
            }

            $priceString = (string) $dishPrice;
            if (checkout_price_cents($priceString) === null) {
                mysqli_rollback($db);
                error_log('Checkout encountered an invalid dish price.');
                return 'invalid';
            }

            if (!mysqli_stmt_bind_param($orderInsert, 'isis', $userId, $dishTitle, $quantity, $priceString)
                || !mysqli_stmt_execute($orderInsert)) {
                throw new RuntimeException('Checkout order insert failed: ' . mysqli_stmt_error($orderInsert));
            }
        }

        if (!mysqli_commit($db)) {
            throw new RuntimeException('Checkout transaction commit failed: ' . mysqli_error($db));
        }
        return 'placed';
    } catch (Throwable $error) {
        mysqli_rollback($db);
        error_log('Customer checkout failed: ' . $error->getMessage());
        return 'error';
    } finally {
        if ($dishQuery instanceof mysqli_stmt) {
            mysqli_stmt_close($dishQuery);
        }
        if ($orderInsert instanceof mysqli_stmt) {
            mysqli_stmt_close($orderInsert);
        }
    }
}
