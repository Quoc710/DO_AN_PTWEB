<?php
declare(strict_types=1);

/**
 * Module Tài Khoản - Giao diện Đăng nhập / Đăng ký & Hồ sơ cá nhân
 * Vị trí: frontend/src/modules/Tai_khoan/pages/index.php
 */
$view = (string) ($_GET['view'] ?? $_GET['action'] ?? '');

if ($view === 'dashboard' || $view === 'profile') {
    require __DIR__ . '/dashboard.html';
    exit;
}

if ($view === 'register' || $view === 'dang-ky') {
    require __DIR__ . '/register.html';
    exit;
}

// Mặc định hoặc view=auth: trang Đăng nhập riêng biệt
require __DIR__ . '/auth.html';

