<?php
declare(strict_types=1);

/**
 * Enforce a single restaurant per active customer cart.
 *
 * Empty carts may adopt a restaurant. Existing carts without a recorded
 * restaurant are treated as legacy/ambiguous and must be cleared explicitly.
 */
function app_cart_belongs_to_restaurant(array &$session, int $restaurantId): bool
{
    if ($restaurantId < 1) {
        return false;
    }

    $items = $session['cart_item'] ?? [];
    if (!is_array($items)) {
        return false;
    }

    if ($items === []) {
        $session['cart_restaurant_id'] = $restaurantId;
        return true;
    }

    $cartRestaurantId = filter_var(
        $session['cart_restaurant_id'] ?? null,
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    );

    return $cartRestaurantId !== false
        && $cartRestaurantId !== null
        && $cartRestaurantId === $restaurantId;
}

function app_cart_clear(array &$session): void
{
    unset($session['cart_item'], $session['cart_restaurant_id']);
}
