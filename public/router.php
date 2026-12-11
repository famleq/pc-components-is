<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/database.php';

spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $relative = substr($class, strlen($prefix));
    $file = dirname(__DIR__) . '/src/' . str_replace('\\', '/', $relative) . '.php';
    if (is_file($file)) {
        require_once $file;
    }
});

use App\Compatibility\CompatibilityChecker;
use App\Controllers\AdminController;
use App\Controllers\BuildController;
use App\Controllers\CatalogController;
use App\Controllers\OrderController;
use App\Repositories\BuildRepository;
use App\Repositories\ComponentRepository;
use App\Repositories\OrderRepository;

$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/';
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$file = __DIR__ . $path;

if ($path !== '/' && is_file($file)) {
    return false;
}
if ($path === '/' && is_file(__DIR__ . '/index.html') && filesize(__DIR__ . '/index.html') > 0) {
    return false;
}

header('Content-Type: application/json; charset=utf-8');

try {
    $pdo = getPdo();
    $componentRepo = new ComponentRepository($pdo);
    $buildRepo = new BuildRepository($pdo);
    $orderRepo = new OrderRepository($pdo);
    $checker = new CompatibilityChecker();

    if ($path === '/api/health' && $method === 'GET') {
        echo json_encode([
            'status' => 'ok',
            'driver' => $pdo->getAttribute(PDO::ATTR_DRIVER_NAME),
            'sqlite_version' => $pdo->query('SELECT sqlite_version()')->fetchColumn(),
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($path === '/api/categories' && $method === 'GET') {
        echo json_encode((new CatalogController($componentRepo))->categories(), JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($path === '/api/components' && $method === 'GET') {
        echo json_encode((new CatalogController($componentRepo))->list($_GET), JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($path === '/api/builds' && $method === 'GET') {
        echo json_encode((new BuildController($componentRepo, $buildRepo, $checker))->index(), JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($path === '/api/builds/check' && $method === 'POST') {
        $payload = json_decode((string)file_get_contents('php://input'), true) ?: [];
        echo json_encode((new BuildController($componentRepo, $buildRepo, $checker))->check($payload), JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($path === '/api/builds' && $method === 'POST') {
        $payload = json_decode((string)file_get_contents('php://input'), true) ?: [];
        http_response_code(201);
        echo json_encode((new BuildController($componentRepo, $buildRepo, $checker))->store($payload), JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($path === '/api/orders' && $method === 'GET') {
        echo json_encode((new OrderController($orderRepo))->index(), JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($path === '/api/orders' && $method === 'POST') {
        $payload = json_decode((string)file_get_contents('php://input'), true) ?: [];
        http_response_code(201);
        echo json_encode((new OrderController($orderRepo))->store($payload), JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($path === '/api/admin/components' && $method === 'POST') {
        $payload = json_decode((string)file_get_contents('php://input'), true) ?: [];
        http_response_code(201);
        echo json_encode((new AdminController($componentRepo, $orderRepo))->addComponent($payload), JSON_UNESCAPED_UNICODE);
        exit;
    }

    if (preg_match('#^/api/admin/components/(\d+)$#', $path, $matches) === 1 && in_array($method, ['PATCH', 'POST'], true)) {
        $payload = json_decode((string)file_get_contents('php://input'), true) ?: [];
        echo json_encode((new AdminController($componentRepo, $orderRepo))->updateComponent((int)$matches[1], $payload), JSON_UNESCAPED_UNICODE);
        exit;
    }

    if (preg_match('#^/api/admin/orders/(\d+)/status$#', $path, $matches) === 1 && in_array($method, ['PATCH', 'POST'], true)) {
        $payload = json_decode((string)file_get_contents('php://input'), true) ?: [];
        echo json_encode((new AdminController($componentRepo, $orderRepo))->updateOrderStatus((int)$matches[1], $payload), JSON_UNESCAPED_UNICODE);
        exit;
    }

    http_response_code(404);
    echo json_encode(['error' => 'Маршрут не знайдено'], JSON_UNESCAPED_UNICODE);
} catch (InvalidArgumentException $e) {
    http_response_code(422);
    echo json_encode(['error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Внутрішня помилка сервера: ' . $e->getMessage()], JSON_UNESCAPED_UNICODE);
}