<?php
declare(strict_types=1);

/**
 * Persistent database-backed authentication throttling.
 * The raw username, email and IP are never stored; only scoped SHA-256 identifiers are kept.
 */
function app_rate_limit(
    mysqli $db,
    string $scope,
    string $identifier,
    int $maxAttempts = 10,
    int $windowSeconds = 900,
    ?DateTimeImmutable $now = null
): bool {
    if (!preg_match('/^[a-z0-9_-]{1,40}$/', $scope) ||
        $identifier === '' || strlen($identifier) > 512 ||
        $maxAttempts < 1 || $maxAttempts > 1000 ||
        $windowSeconds < 60 || $windowSeconds > 86400) {
        throw new InvalidArgumentException('Invalid authentication rate-limit parameters.');
    }

    $clock = $now ?? new DateTimeImmutable('now', new DateTimeZone('UTC'));
    $startedAt = $clock->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    $cutoff = $clock->modify('-' . $windowSeconds . ' seconds')
        ->setTimezone(new DateTimeZone('UTC'))
        ->format('Y-m-d H:i:s');
    $identifierHash = hash('sha256', $scope . "\0" . strtolower(trim($identifier)));

    $upsert = mysqli_prepare(
        $db,
        'INSERT INTO auth_rate_limits (scope, identifier_hash, window_started_at, attempts)
         VALUES (?, ?, ?, 1)
         ON DUPLICATE KEY UPDATE
           attempts = IF(window_started_at <= ?, 1, attempts + 1),
           window_started_at = IF(window_started_at <= ?, VALUES(window_started_at), window_started_at)'
    );
    if (!$upsert) {
        throw new RuntimeException('Unable to prepare authentication rate limit: ' . mysqli_error($db));
    }
    mysqli_stmt_bind_param($upsert, 'sssss', $scope, $identifierHash, $startedAt, $cutoff, $cutoff);
    if (!mysqli_stmt_execute($upsert)) {
        $error = mysqli_stmt_error($upsert);
        mysqli_stmt_close($upsert);
        throw new RuntimeException('Unable to update authentication rate limit: ' . $error);
    }
    mysqli_stmt_close($upsert);

    $lookup = mysqli_prepare($db, 'SELECT attempts FROM auth_rate_limits WHERE scope = ? AND identifier_hash = ? LIMIT 1');
    if (!$lookup) {
        throw new RuntimeException('Unable to prepare authentication rate limit lookup: ' . mysqli_error($db));
    }
    mysqli_stmt_bind_param($lookup, 'ss', $scope, $identifierHash);
    if (!mysqli_stmt_execute($lookup)) {
        $error = mysqli_stmt_error($lookup);
        mysqli_stmt_close($lookup);
        throw new RuntimeException('Unable to read authentication rate limit: ' . $error);
    }
    mysqli_stmt_bind_result($lookup, $attempts);
    $found = mysqli_stmt_fetch($lookup);
    mysqli_stmt_close($lookup);
    if (!$found) {
        throw new RuntimeException('Authentication rate limit record could not be read.');
    }
    return (int) $attempts <= $maxAttempts;
}

/** Apply the same limit to the client IP and the supplied account identifier. */
function app_auth_rate_limit(
    mysqli $db,
    string $scope,
    string $identifier,
    int $maxAttempts = 10,
    int $windowSeconds = 900,
    ?DateTimeImmutable $now = null
): bool {
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    if (!is_string($ip) || $ip === '') {
        $ip = 'unknown';
    }
    if (!app_rate_limit($db, $scope, 'ip:' . $ip, $maxAttempts, $windowSeconds, $now)) {
        return false;
    }
    return app_rate_limit($db, $scope, 'account:' . $identifier, $maxAttempts, $windowSeconds, $now);
}

/** Fail closed when the limiter is unavailable and return a generic response. */
function app_require_auth_rate_limit(
    mysqli $db,
    string $scope,
    string $identifier,
    int $maxAttempts = 10,
    int $windowSeconds = 900
): void {
    try {
        $allowed = app_auth_rate_limit($db, $scope, $identifier, $maxAttempts, $windowSeconds);
    } catch (Throwable $error) {
        error_log('Authentication rate limiter unavailable: ' . $error->getMessage());
        http_response_code(503);
        exit('Authentication is temporarily unavailable. Please try again later.');
    }
    if (!$allowed) {
        header('Retry-After: ' . $windowSeconds);
        http_response_code(429);
        exit('Too many attempts. Please wait before trying again.');
    }
}
