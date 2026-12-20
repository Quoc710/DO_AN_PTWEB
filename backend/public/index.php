<?php

declare(strict_types=1);

require_once __DIR__ . '/../src/autoload.php';

use App\Config\Env;
use App\Core\Response;
use App\Core\Router;
use App\Core\Session;
use App\Middleware\CorsMiddleware;

// 1. Nạp biến môi trường
Env::load(__DIR__ . '/../.env');

// Authenticated bank transaction notification for outgoing withdrawal transfers.
$requestPath = (string)(parse_url((string)($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH) ?? '');
if ($requestPath === '/api/webhooks/sepay' && strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET')) === 'POST') {
    header('Content-Type: application/json; charset=UTF-8');
    $expectedKey = (string)Env::get('BANK_WEBHOOK_KEY', '');
    $authorization = trim((string)($_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? ''));
    $providedKey = (string)($_SERVER['HTTP_X_WEBHOOK_KEY'] ?? '');
    if (preg_match('/^Apikey\s+(.+)$/i', $authorization, $match)) $providedKey = trim($match[1]);
    if ($expectedKey === '' || $providedKey === '' || !hash_equals($expectedKey, $providedKey)) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Webhook authentication failed.']);
        exit;
    }

    $payload = json_decode((string)file_get_contents('php://input'), true);
    if (!is_array($payload)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid JSON payload.']);
        exit;
    }
    try {
        require_once __DIR__ . '/../src/Modules/Admin/Models/AdminOperationsModel.php';
        $result = (new AdminOperationsModel())->confirmOutgoingSePayTransfer($payload);
        http_response_code(200);
        echo json_encode(['success' => true, 'result' => $result]);
    } catch (Throwable $error) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Webhook processing failed.']);
    }
    exit;
}

// 2. Thiết lập CORS
CorsMiddleware::handle();

// 3. Khởi động Session
Session::init();

// 4. Khởi tạo Router
$router = new Router();

// Hàm điều hướng chung cho trang chủ hoặc các modules giao diện
$handleHomeOrLookbook = function () {
    $module = trim((string) ($_GET['module'] ?? ''));

    $hasAdminLegacyParam = isset($_GET['action']) || isset($_POST['action']) || isset($_GET['edit_id']) || isset($_GET['filter_date']) || isset($_GET['filter_status']);
    if ($module === '' && $hasAdminLegacyParam) {
        $module = 'admin';
    }

    if ($module === 'storefront' || $module === 'shop' || $module === 'home') {
        require_once __DIR__ . '/../src/Modules/Storefront/routes.php';
        dispatchStorefrontModule();
        exit;
    }

    if ($module === 'lookbook') {
        require_once __DIR__ . '/../src/Modules/Lookbook&Affiliate/routes.php';
        dispatchLookbookAffiliateModule();
        exit;
    }

    if ($module === 'auth' || $module === 'login') {
        $_GET['view'] = 'auth';
        require __DIR__ . '/../../frontend/src/modules/Tai_khoan/pages/index.php';
        exit;
    }

    if ($module === 'dashboard' || $module === 'profile') {
        $_GET['view'] = 'dashboard';
        require __DIR__ . '/../../frontend/src/modules/Tai_khoan/pages/index.php';
        exit;
    }

    if ($module === 'tai-khoan' || $module === 'tai_khoan') {
        require __DIR__ . '/../../frontend/src/modules/Tai_khoan/pages/index.php';
        exit;
    }

    if ($module === 'don-hang' || $module === 'don_hang' || $module === 'orders') {
        require __DIR__ . '/../../frontend/src/modules/Don_hang/pages/index.php';
        exit;
    }

    if ($module === 'cart' || $module === 'gio-hang' || $module === 'gio_hang') {
        require __DIR__ . '/../../frontend/src/modules/Gio_hang&Thanh_toan/pages/cart.php';
        exit;
    }

    if ($module === 'checkout' || $module === 'thanh-toan' || $module === 'thanh_toan') {
        require __DIR__ . '/../../frontend/src/modules/Gio_hang&Thanh_toan/pages/checkout.php';
        exit;
    }

    if ($module === 'success' || $module === 'thanh-cong' || $module === 'dat-hang-thanh-cong') {
        require __DIR__ . '/../../frontend/src/modules/Gio_hang&Thanh_toan/pages/success.php';
        exit;
    }

    if ($module === 'admin') {
        if (function_exists('dispatchAdminModuleRoutes')) {
            dispatchAdminModuleRoutes();
        } else {
            require_once __DIR__ . '/../src/Modules/Admin/routes.php';
            dispatchAdminModuleRoutes();
        }
        exit;
    }

    Response::json([
        'status' => 'ok',
        'message' => 'Backend Cửa hàng vải đang hoạt động.',
        'time' => date('Y-m-d H:i:s'),
    ]);
};

// Đăng ký cho cả route '/' và '/index.php'
$router->get('/', $handleHomeOrLookbook);
$router->get('/index.php', $handleHomeOrLookbook);
$router->post('/index.php', $handleHomeOrLookbook);

// Clean URL routes
$router->get('/auth', function () {
    $_GET['view'] = 'auth';
    require __DIR__ . '/../../frontend/src/modules/Tai_khoan/pages/index.php';
    exit;
});
$router->get('/don-hang', function () {
    require __DIR__ . '/../../frontend/src/modules/Don_hang/pages/index.php';
    exit;
});
$router->get('/dashboard', function () {
    $_GET['view'] = 'dashboard';
    require __DIR__ . '/../../frontend/src/modules/Tai_khoan/pages/index.php';
    exit;
});

$router->get('/api/status', function () {
    Response::json([
        'status' => 'ok',
        'app' => 'QuanLyCuaHangVai',
        'env' => Env::get('APP_ENV', 'local'),
    ]);
});

// Route mở trang Quản trị Admin (Module 4)
$router->get('/admin', function () {
    if (function_exists('dispatchAdminModuleRoutes')) {
        dispatchAdminModuleRoutes();
    } else {
        require_once __DIR__ . '/../src/Modules/Admin/routes.php';
        dispatchAdminModuleRoutes();
    }
    exit;
});

// 5. Nạp routes của các Modules
$moduleRoutes = [
    __DIR__ . '/../src/Modules/Tai_Khoan/routes.php',
    __DIR__ . '/../src/Modules/Admin/routes.php',
    __DIR__ . '/../src/Modules/Storefront/routes.php',
    __DIR__ . '/../src/Modules/Gio_hang&Thanh_toan/routes.php',
    __DIR__ . '/../src/Modules/Lookbook&Affiliate/routes.php',
    __DIR__ . '/../src/Modules/Don_hang/routes.php',
];

foreach ($moduleRoutes as $routeFile) {
    if (file_exists($routeFile)) {
        require_once $routeFile;
    }
}

// 6. Điều hướng Request
try {
    $router->dispatch();
} catch (\Throwable $e) {
    Response::error('Lỗi máy chủ nội bộ: ' . $e->getMessage(), 500);
}
