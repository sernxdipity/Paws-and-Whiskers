<?php

declare(strict_types=1);

/**
 * Start the PHP session once and align the default timezone with Malaysia time.
 */
function startAppSession(): void
{
    date_default_timezone_set('Asia/Kuala_Lumpur');

    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}

/**
 * Escape output safely for HTML contexts.
 */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/**
 * Retrieve or generate a session CSRF token for the given token slot.
 */
function getCsrfToken(string $sessionKey = 'csrf_token'): string
{
    if (empty($_SESSION[$sessionKey]) || !is_string($_SESSION[$sessionKey])) {
        $_SESSION[$sessionKey] = bin2hex(random_bytes(32));
    }

    return $_SESSION[$sessionKey];
}

/**
 * Validate a submitted CSRF token against the session token in constant time.
 */
function verifyCsrfToken(mixed $submittedToken, string $sessionKey = 'csrf_token'): bool
{
    return is_string($submittedToken)
        && isset($_SESSION[$sessionKey])
        && is_string($_SESSION[$sessionKey])
        && hash_equals($_SESSION[$sessionKey], $submittedToken);
}

/**
 * Restrict post-login redirects to known local customer pages to prevent open redirects.
 */
function sanitizeLocalNextUrl(mixed $next): string
{
    if (!is_string($next)) {
        return '';
    }

    $next = trim($next);
    if ($next === '' || strlen($next) > 200 || preg_match('/[\r\n\\\\]/', $next)) {
        return '';
    }

    // Reject absolute URLs, scheme-relative URLs, or directory traversal.
    if (str_contains($next, '://') || str_starts_with($next, '//') || str_contains($next, '..')) {
        return '';
    }

    $parts = parse_url($next);
    if ($parts === false || isset($parts['scheme']) || isset($parts['host'])) {
        return '';
    }

    $path = ltrim($parts['path'] ?? '', '/');
    $allowedPages = [
        'index.html',
        'service.html',
        'packages.php',
        'groomers.html',
        'contact.html',
        'booking.php',
        'dashboard.php',
    ];

    if (!in_array($path, $allowedPages, true)) {
        return '';
    }

    if (!isset($parts['query']) || $parts['query'] === '') {
        return $path;
    }

    parse_str($parts['query'], $queryParams);
    $safeQuery = [];

    if ($path === 'booking.php' && isset($queryParams['service_id'])) {
        $serviceId = filter_var(
            $queryParams['service_id'],
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );
        if ($serviceId !== false) {
            $safeQuery['service_id'] = (int) $serviceId;
        }
    }

    if ($path === 'packages.php' && isset($queryParams['animal'])) {
        $animal = $queryParams['animal'];
        if (is_string($animal) && in_array($animal, ['Dog', 'Cat', 'Rabbit'], true)) {
            $safeQuery['animal'] = $animal;
        }
    }

    return empty($safeQuery) ? $path : ($path . '?' . http_build_query($safeQuery));
}

/**
 * Fetch the currently authenticated user record from MySQL, or null if invalid.
 */
function fetchAuthenticatedUser(PDO $pdo): ?array
{
    $userId = (int) ($_SESSION['user_id'] ?? 0);
    if ($userId <= 0) {
        return null;
    }

    $stmt = $pdo->prepare(
        'SELECT UserID, FullName, Email, PhoneNumber, Role, CreatedAt
         FROM users
         WHERE UserID = ?
         LIMIT 1'
    );
    $stmt->execute([$userId]);
    $user = $stmt->fetch();

    if (!$user) {
        unset($_SESSION['user_id']);
        return null;
    }

    return $user;
}

/**
 * Redirect an authenticated user to the appropriate portal based on role.
 */
function redirectAuthenticatedUser(string $role, string $safeNext = ''): never
{
    if ($role === 'Admin') {
        header('Location: admin.php');
        exit;
    }

    $target = $safeNext !== '' ? $safeNext : 'dashboard.php';
    header('Location: ' . $target);
    exit;
}

/**
 * Format stored pet age (total months in pets.Age) for human-friendly display.
 *
 * Note: pets.Age is an INT UNSIGNED column in MySQL; storing total months lets us
 * represent months-only, years-only, or full years + months without altering the schema.
 */
function formatPetAgeFromMonths(int $totalMonths): string
{
    if ($totalMonths <= 0) {
        return 'Under 1 month';
    }

    $years = intdiv($totalMonths, 12);
    $months = $totalMonths % 12;

    $parts = [];
    if ($years > 0) {
        $parts[] = $years . ($years === 1 ? ' year' : ' years');
    }
    if ($months > 0) {
        $parts[] = $months . ($months === 1 ? ' month' : ' months');
    }

    return implode(', ', $parts);
}
