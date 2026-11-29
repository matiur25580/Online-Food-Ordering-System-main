<?php
// This file is an include-only cart controller. The parent page initializes
// the shared session, database connection, restaurant ID, and context marker.
if (!defined('APP_DISHES_CART_CONTEXT') || !isset($db) || !($db instanceof mysqli)) {
    http_response_code(404);
    exit('Not found.');
}

require_once __DIR__ . '/connection/cart.php';

// The controller is included on every menu page request; no action means render normally.
if (!array_key_exists('action', $_GET)) {
    return;
}

$action = $_GET['action'] ?? '';
$allowedActions = ['add', 'remove', 'empty', 'check'];
if (!is_string($action) || !in_array($action, $allowedActions, true)) {
    http_response_code(400);
    exit('Invalid cart action.');
}

$restaurantId = filter_var(
    $_GET['res_id'] ?? null,
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);
if ($restaurantId === false || $restaurantId === null) {
    http_response_code(400);
    exit('Invalid restaurant reference.');
}

// This compatibility action only redirects; it does not modify cart state.
if ($action === 'check') {
    header('Location: checkout.php');
    exit;
}

app_require_csrf_post();

if (!isset($_SESSION['cart_item']) || !is_array($_SESSION['cart_item'])) {
    $_SESSION['cart_item'] = [];
}

if ($action === 'empty') {
    app_cart_clear($_SESSION);
} else {
    $productId = filter_var(
        $_GET['id'] ?? null,
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    );
    if ($productId === false || $productId === null) {
        http_response_code(400);
        exit('Invalid product reference.');
    }

    if ($action === 'remove') {
        if (!app_cart_belongs_to_restaurant($_SESSION, $restaurantId)) {
            http_response_code(409);
            exit('Your cart belongs to another restaurant or needs to be cleared.');
        }
        unset($_SESSION['cart_item'][$productId]);
        if ($_SESSION['cart_item'] === []) {
            app_cart_clear($_SESSION);
        }
    } elseif ($action === 'add') {
        $quantity = filter_var(
            $_POST['quantity'] ?? null,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1, 'max_range' => 99]]
        );
        if ($quantity === false || $quantity === null) {
            http_response_code(400);
            exit('Quantity must be between 1 and 99.');
        }

        // A menu item can only be added from the restaurant currently being viewed.
        $stmt = mysqli_prepare(
            $db,
            'SELECT d_id, title, price FROM dishes WHERE d_id = ? AND rs_id = ? LIMIT 1'
        );
        if (!$stmt) {
            error_log('Unable to prepare cart product lookup: ' . mysqli_error($db));
            http_response_code(500);
            exit('Unable to update your cart.');
        }
        mysqli_stmt_bind_param($stmt, 'ii', $productId, $restaurantId);
        if (!mysqli_stmt_execute($stmt)) {
            error_log('Cart product lookup failed: ' . mysqli_stmt_error($stmt));
            mysqli_stmt_close($stmt);
            http_response_code(500);
            exit('Unable to update your cart.');
        }
        $result = mysqli_stmt_get_result($stmt);
        $product = $result ? mysqli_fetch_assoc($result) : null;
        mysqli_stmt_close($stmt);

        if (!$product) {
            http_response_code(404);
            exit('This menu item is not available at the selected restaurant.');
        }

        if (!app_cart_belongs_to_restaurant($_SESSION, $restaurantId)) {
            http_response_code(409);
            exit('Your cart already contains items from another restaurant. Clear your cart before ordering here.');
        }

        $existingItem = $_SESSION['cart_item'][$productId] ?? null;
        $existingQuantity = 0;
        if ($existingItem !== null) {
            if (!is_array($existingItem)) {
                http_response_code(400);
                exit('Your cart contains invalid data. Please clear it and try again.');
            }
            $existingQuantity = filter_var(
                $existingItem['quantity'] ?? null,
                FILTER_VALIDATE_INT,
                ['options' => ['min_range' => 1, 'max_range' => 99]]
            );
            if ($existingQuantity === false || $existingQuantity === null) {
                http_response_code(400);
                exit('Your cart contains invalid data. Please clear it and try again.');
            }
        }

        if ($existingQuantity + $quantity > 99) {
            http_response_code(400);
            exit('A maximum of 99 units per item can be added.');
        }

        $_SESSION['cart_item'][$productId] = [
            'title' => (string) $product['title'],
            'd_id' => (int) $product['d_id'],
            'quantity' => $existingQuantity + $quantity,
            'price' => (string) $product['price'],
        ];
    }
}

header('Location: dishes.php?res_id=' . (int) $restaurantId);
exit;
