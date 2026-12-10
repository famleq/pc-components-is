<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/database.php';

$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/';
$file = __DIR__ . $path;

if ($path !== '/' && is_file($file)) {
    return false;
}

if ($path === '/api/health') {
    $pdo = getPdo();
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'status' => 'ok',
        'driver' => $pdo->getAttribute(PDO::ATTR_DRIVER_NAME),
        'sqlite_version' => $pdo->query('SELECT sqlite_version()')->fetchColumn(),
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

http_response_code(404);
header('Content-Type: application/json; charset=utf-8');
echo json_encode(['error' => 'Маршрут не знайдено'], JSON_UNESCAPED_UNICODE);