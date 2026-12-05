<?php
header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

require_once __DIR__ . '/config/db_connect.php';

try {
    $stmt = $pdo->prepare("
        SELECT
            ServiceID,
            ServiceName,
            ServiceTier,
            FullDescription,
            BasePrice,
            AnimalType,
            ImagePath
        FROM services
        WHERE ActiveStatus = 1
          AND IsPackage = 0
        ORDER BY
            FIELD(AnimalType, 'Dog', 'Cat', 'Rabbit'),
            ServiceID ASC
    ");
    $stmt->execute();
    $rows = $stmt->fetchAll();

    $services = array_map(static function (array $row): array {
        return [
            'id' => (int) $row['ServiceID'],
            'name' => $row['ServiceName'],
            'tier' => $row['ServiceTier'],
            'category' => $row['AnimalType'],
            'price' => (float) $row['BasePrice'],
            'description' => $row['FullDescription'],
            'imgSrc' => $row['ImagePath'] ?: 'images/hero-pets.jpg',
        ];
    }, $rows);

    echo json_encode([
        'ok' => true,
        'services' => $services,
    ], JSON_UNESCAPED_SLASHES);
} catch (Throwable $e) {
    error_log($e->getMessage());
    http_response_code(500);
    echo json_encode([
        'ok' => false,
        'error' => 'Unable to load grooming services right now.',
        'services' => [],
    ]);
}
