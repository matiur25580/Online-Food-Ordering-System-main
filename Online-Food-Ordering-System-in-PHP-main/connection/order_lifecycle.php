<?php
declare(strict_types=1);

/**
 * Atomically cancel a customer's pending order and append an immutable history entry.
 *
 * @return string One of: cancelled, not_cancellable, error.
 */
function customer_cancel_order(mysqli $db, int $userId, int $orderId): string
{
    if ($userId < 1 || $orderId < 1 || !mysqli_begin_transaction($db)) {
        error_log('Unable to begin customer order cancellation transaction: ' . mysqli_error($db));
        return 'error';
    }

    try {
        $lookup = mysqli_prepare(
            $db,
            'SELECT status FROM users_orders WHERE o_id = ? AND u_id = ? FOR UPDATE'
        );
        if (!$lookup) {
            throw new RuntimeException('Order cancellation lookup preparation failed: ' . mysqli_error($db));
        }
        mysqli_stmt_bind_param($lookup, 'ii', $orderId, $userId);
        if (!mysqli_stmt_execute($lookup)) {
            throw new RuntimeException('Order cancellation lookup failed: ' . mysqli_stmt_error($lookup));
        }
        $result = mysqli_stmt_get_result($lookup);
        $order = $result ? mysqli_fetch_assoc($result) : null;
        mysqli_stmt_close($lookup);

        if (!$order) {
            mysqli_rollback($db);
            return 'not_cancellable';
        }

        $currentStatus = strtolower(trim((string) ($order['status'] ?? '')));
        if (!in_array($currentStatus, ['', 'null', 'pending'], true)) {
            mysqli_rollback($db);
            return 'not_cancellable';
        }

        $history = mysqli_prepare(
            $db,
            "INSERT INTO remark (frm_id, status, remark) VALUES (?, 'rejected', ?)"
        );
        if (!$history) {
            throw new RuntimeException('Order cancellation history preparation failed: ' . mysqli_error($db));
        }
        $message = 'Cancelled by customer.';
        mysqli_stmt_bind_param($history, 'is', $orderId, $message);
        if (!mysqli_stmt_execute($history)) {
            throw new RuntimeException('Order cancellation history insert failed: ' . mysqli_stmt_error($history));
        }
        mysqli_stmt_close($history);

        $update = mysqli_prepare(
            $db,
            "UPDATE users_orders SET status = 'rejected' WHERE o_id = ? AND u_id = ?"
        );
        if (!$update) {
            throw new RuntimeException('Order cancellation update preparation failed: ' . mysqli_error($db));
        }
        mysqli_stmt_bind_param($update, 'ii', $orderId, $userId);
        if (!mysqli_stmt_execute($update) || mysqli_stmt_affected_rows($update) !== 1) {
            throw new RuntimeException('Order cancellation update failed: ' . mysqli_stmt_error($update));
        }
        mysqli_stmt_close($update);

        if (!mysqli_commit($db)) {
            throw new RuntimeException('Order cancellation commit failed: ' . mysqli_error($db));
        }
        return 'cancelled';
    } catch (Throwable $error) {
        mysqli_rollback($db);
        error_log('Customer order cancellation failed: ' . $error->getMessage());
        return 'error';
    }
}
