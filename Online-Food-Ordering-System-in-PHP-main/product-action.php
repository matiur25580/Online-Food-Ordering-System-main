<?php
// Cart state changes are POST-only and protected by a per-session CSRF token.
$action = $_GET['action'] ?? '';
$allowedActions = ['add', 'remove', 'empty', 'check'];
if (!is_string($action) || !in_array($action, $allowedActions, true)) {
    http_response_code(400);
    exit('Invalid cart action.');
}

if ($action === 'check') {
    $restaurantId = filter_input(INPUT_GET, 'res_id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if (!$restaurantId) {
        http_response_code(400);
        exit('Invalid restaurant reference.');
    }
    header('Location: checkout.php?res_id=' . $restaurantId);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Method not allowed.');
}

$submittedToken = $_POST['csrf_token'] ?? '';
$sessionToken = $_SESSION['cart_csrf_token'] ?? '';
if (!is_string($submittedToken) || !is_string($sessionToken) || $sessionToken === '' ||
    !hash_equals($sessionToken, $submittedToken)) {
    http_response_code(403);
    exit('Invalid request token.');
}

if ($action === 'empty') {
    unset($_SESSION['cart_item']);
} else {
    $productId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if (!$productId) {
        http_response_code(400);
        exit('Invalid product reference.');
    }

    if (!isset($_SESSION['cart_item']) || !is_array($_SESSION['cart_item'])) {
        $_SESSION['cart_item'] = [];
    }

    if ($action === 'remove') {
        unset($_SESSION['cart_item'][$productId]);
    } elseif ($action === 'add') {
        $quantity = filter_input(INPUT_POST, 'quantity', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 99]]);
        if (!$quantity) {
            http_response_code(400);
            exit('Quantity must be between 1 and 99.');
        }

        $stmt = mysqli_prepare($db, 'SELECT d_id, title, price FROM dishes WHERE d_id = ? LIMIT 1');
        if (!$stmt) {
            error_log('Unable to prepare cart product lookup: ' . mysqli_error($db));
            http_response_code(500);
            exit('Unable to update your cart.');
        }
        mysqli_stmt_bind_param($stmt, 'i', $productId);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $product = $result ? mysqli_fetch_assoc($result) : null;
        mysqli_stmt_close($stmt);
        if (!$product) {
            http_response_code(404);
            exit('This menu item is no longer available.');
        }

        $existingQuantity = (int) ($_SESSION['cart_item'][$productId]['quantity'] ?? 0);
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

$restaurantId = filter_input(INPUT_GET, 'res_id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($restaurantId) {
    header('Location: dishes.php?res_id=' . $restaurantId);
} else {
    header('Location: restaurants.php');
}
exit;
?>