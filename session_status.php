<?php
header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

require_once __DIR__ . '/includes/helpers.php';
startAppSession();

try {
    require_once __DIR__ . '/config/db_connect.php';
    $user = fetchAuthenticatedUser($pdo);

    if ($user === null) {
        echo json_encode(['authenticated' => false]);
        exit;
    }

    echo json_encode([
        'authenticated' => true,
        'role' => $user['Role'],
        'fullName' => $user['FullName'],
    ]);
} catch (Throwable $e) {
    error_log($e->getMessage());
    echo json_encode(['authenticated' => false]);
}
