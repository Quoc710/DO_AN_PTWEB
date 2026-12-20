<?php
declare(strict_types=1);

/**
 * Header của module Giỏ hàng & Thanh toán: dùng chung site_header.php của toàn site Aura Studio.
 */
$activeNav = in_array($activeNav ?? '', ['cart', 'checkout', 'success'], true) ? 'cart' : ($activeNav ?? 'cart');
require dirname(__DIR__, 3) . '/components/site_header.php';
