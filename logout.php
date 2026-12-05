<?php
require_once __DIR__ . '/includes/helpers.php';
startAppSession();
require_once __DIR__ . '/config/db_connect.php';

$redirectTarget = 'login.php?logged_out=1';
$currentUser = fetchAuthenticatedUser($pdo);

if ($currentUser !== null && $currentUser['Role'] === 'Admin') {
    $redirectTarget = 'admin_login.php?logged_out=1';
}

// Clear all session variables and expire the session cookie completely.
$_SESSION = [];

if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params['path'],
        $params['domain'],
        $params['secure'],
        $params['httponly']
    );
}

session_destroy();

header('Location: ' . $redirectTarget);
exit;
