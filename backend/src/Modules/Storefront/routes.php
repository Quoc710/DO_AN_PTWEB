<?php
declare(strict_types=1);

use App\Core\Router;
use App\Modules\Storefront\Controllers\StorefrontController;

require_once __DIR__ . '/Controllers/StorefrontController.php';

if (!function_exists('dispatchStorefrontModule')) {
    function dispatchStorefrontModule(): void
    {
        try {
            (new StorefrontController())->dispatch();
        } catch (Throwable $error) {
            http_response_code(500);
            header('Content-Type: text/html; charset=UTF-8');
            echo '<h1>Lỗi phân hệ Cửa hàng vải (Storefront)</h1>';
            echo '<p>' . htmlspecialchars($error->getMessage(), ENT_QUOTES, 'UTF-8') . '</p>';
        }
    }
}

// Đăng ký JSON API routes nếu file được nạp từ backend Router
if (isset($router) && $router instanceof Router) {
    $router->get('/api/storefront/fabrics', [StorefrontController::class, 'apiListFabrics']);
    $router->get('/api/storefront/fabrics/{id}', [StorefrontController::class, 'apiFabricDetail']);
}
