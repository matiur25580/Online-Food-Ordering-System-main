<?php
/**
 * Context-safe output helpers for customer-facing pages.
 */

function app_html_escape($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Build a local image URL from a database filename, rejecting path components
 * and unexpected characters before the value reaches an HTML attribute.
 */
function app_local_image_url(string $directory, $filename, string $fallback = 'images/logo.png'): string
{
    $filename = (string) $filename;
    $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    if (
        $filename === '' ||
        $filename === '.' ||
        $filename === '..' ||
        basename($filename) !== $filename ||
        !preg_match('/\A[a-zA-Z0-9][a-zA-Z0-9._-]{0,127}\z/', $filename) ||
        !in_array($extension, ['jpg', 'jpeg', 'png', 'gif'], true)
    ) {
        return $fallback;
    }

    return rtrim($directory, '/') . '/' . $filename;
}
