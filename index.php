<?php
declare(strict_types=1);

// 0. Chuyển tiếp các API request (/api/...) tới backend public router
$requestUri = (string) ($_SERVER['REQUEST_URI'] ?? '');
$path = (string) (parse_url($requestUri, PHP_URL_PATH) ?? '');
$queryUrl = (string) ($_GET['url'] ?? '');
if (str_starts_with($path, '/api/') || str_starts_with($queryUrl, 'api/')) {
    require __DIR__ . '/backend/public/index.php';
    exit;
}

$module = trim((string) ($_GET['module'] ?? ''));

// Hỗ trợ clean URL /admin
if ($module === '' && ($path === '/admin' || str_starts_with($path, '/admin/'))) {
    $module = 'admin';
}

// Giữ tương thích ngược cho các form/link cũ của Admin gửi ?action=... hoặc ?edit_id=... về index.php
$hasAdminLegacyParam = isset($_GET['action']) || isset($_POST['action']) || isset($_GET['edit_id']) || isset($_GET['filter_date']) || isset($_GET['filter_status']);
if ($module === '' && $hasAdminLegacyParam) {
    $module = 'admin';
}

// Mặc định trang chủ mở Cửa hàng vải (Storefront)
if ($module === '') {
    $module = 'storefront';
}

// 0b. Phân hệ Cửa hàng vải (Storefront)
if ($module === 'storefront' || $module === 'shop' || $module === 'home') {
    require_once __DIR__ . '/backend/src/Modules/Storefront/routes.php';
    dispatchStorefrontModule();
    exit;
}

// 1. Phân hệ Cửa hàng & Lookbook / Cổng Thợ May
if ($module === 'lookbook') {
    require_once __DIR__ . '/backend/src/Modules/Lookbook&Affiliate/routes.php';
    dispatchLookbookAffiliateModule();
    exit;
}

// 2. Phân hệ Tài khoản: Đăng nhập (auth/login) & Đăng ký (register) tách riêng 2 trang
if ($module === 'auth' || $module === 'login' || $module === 'dang-nhap') {
    if (($_GET['view'] ?? '') !== 'register' && ($_GET['mode'] ?? '') !== 'register') {
        $_GET['view'] = 'auth';
    } else {
        $_GET['view'] = 'register';
    }
    require __DIR__ . '/frontend/src/modules/Tai_khoan/pages/index.php';
    exit;
}
if ($module === 'register' || $module === 'dang-ky') {
    $_GET['view'] = 'register';
    require __DIR__ . '/frontend/src/modules/Tai_khoan/pages/index.php';
    exit;
}

// 3. Phân hệ Tài khoản: Hồ sơ cá nhân (dashboard)
if ($module === 'dashboard' || $module === 'profile') {
    $_GET['view'] = 'dashboard';
    require __DIR__ . '/frontend/src/modules/Tai_khoan/pages/index.php';
    exit;
}

// 4. Phân hệ Tài khoản chung
if ($module === 'tai-khoan' || $module === 'tai_khoan') {
    require __DIR__ . '/frontend/src/modules/Tai_khoan/pages/index.php';
    exit;
}

// 5. Phân hệ Đơn hàng của tôi
if ($module === 'don-hang' || $module === 'don_hang' || $module === 'orders') {
    require __DIR__ . '/frontend/src/modules/Don_hang/pages/index.php';
    exit;
}

// 6. Phân hệ Giỏ hàng & Thanh toán
if ($module === 'cart' || $module === 'gio-hang' || $module === 'gio_hang') {
    require __DIR__ . '/frontend/src/modules/Gio_hang&Thanh_toan/pages/cart.php';
    exit;
}
if ($module === 'checkout' || $module === 'thanh-toan' || $module === 'thanh_toan') {
    require __DIR__ . '/frontend/src/modules/Gio_hang&Thanh_toan/pages/checkout.php';
    exit;
}
if ($module === 'success' || $module === 'thanh-cong' || $module === 'dat-hang-thanh-cong') {
    require __DIR__ . '/frontend/src/modules/Gio_hang&Thanh_toan/pages/success.php';
    exit;
}

// 7. Mặc định: Trung tâm Quản trị Admin
require_once __DIR__ . '/backend/src/Modules/Admin/routes.php';
dispatchAdminModuleRoutes();
