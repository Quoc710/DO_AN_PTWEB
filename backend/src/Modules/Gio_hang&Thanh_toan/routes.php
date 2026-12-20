<?php

use App\Core\Router;
use App\Modules\CartCheckout\Controllers\CheckoutController;

/**
 * Routes module Giỏ hàng & Thanh toán.
 * Controller đặt tại backend/src/Modules/CartCheckout (namespace hợp lệ, không chứa '&').
 *
 * @var Router $router
 */
$router->post('/api/gio-hang/dat-hang', [CheckoutController::class, 'create']);
$router->get('/api/gio-hang/don-hang/{code}', [CheckoutController::class, 'show']);
$router->post('/api/gio-hang/don-hang/{code}/xac-nhan', [CheckoutController::class, 'confirm']);
$router->post('/api/gio-hang/webhook/chuyen-khoan', [CheckoutController::class, 'webhook']);
$router->get('/api/gio-hang/cau-hinh', [CheckoutController::class, 'config']);
$router->get('/api/gio-hang/don-hang-cua-toi', [CheckoutController::class, 'myOrders']);
$router->post('/api/gio-hang/don-hang/{code}/khach-xac-nhan-giao', [CheckoutController::class, 'customerConfirmDelivery']);
$router->post('/api/gio-hang/don-hang/{code}/khach-huy', [CheckoutController::class, 'customerCancelDelivery']);
$router->post('/api/gio-hang/don-hang/{code}/huy-cho-thanh-toan', [CheckoutController::class, 'cancelUnpaidCheckout']);
$router->post('/api/gio-hang/don-hang/{code}/khieu-nai', [CheckoutController::class, 'customerSubmitReturn']);
$router->get('/api/admin/don-hang-online', [CheckoutController::class, 'adminOrders']);
$router->get('/api/admin/khieu-nai', [CheckoutController::class, 'adminListReturns']);
$router->post('/api/admin/khieu-nai/{id}/xu-ly', [CheckoutController::class, 'adminResolveReturn']);
$router->get('/api/admin/doi-soat-dvvc', [CheckoutController::class, 'adminCarrierReconciliation']);
$router->post('/api/admin/doi-soat-dvvc/chot', [CheckoutController::class, 'adminSettleCarrier']);
$router->post('/api/admin/don-hang-online/{code}/nhan-hang-tho-may', [CheckoutController::class, 'adminReceiveTailoring']);
$router->post('/api/admin/don-hang-online/{code}/dong-goi', [CheckoutController::class, 'adminPackOrder']);
$router->post('/api/admin/don-hang-online/{code}/bat-dau-giao', [CheckoutController::class, 'adminStartDelivery']);
$router->post('/api/admin/don-hang-online/{code}/dang-giao', [CheckoutController::class, 'adminBeginLastMileDelivery']);
$router->post('/api/admin/don-hang-online/{code}/dvvc-da-giao', [CheckoutController::class, 'adminMarkCarrierDelivered']);
$router->post('/api/admin/don-hang-online/{code}/xac-nhan-giao', [CheckoutController::class, 'adminConfirmDelivery']);
$router->post('/api/admin/don-hang-online/{code}/huy-nha-kho', [CheckoutController::class, 'adminCancelUnpaid']);
$router->post('/api/van-chuyen/webhook', [CheckoutController::class, 'carrierWebhook']);
$router->get('/api/van-chuyen/tra-cuu/{code}', [CheckoutController::class, 'trackOrder']);
$router->get('/api/gio-hang/voucher', [CheckoutController::class, 'vouchers']);
$router->post('/api/gio-hang/voucher/goi-y', [CheckoutController::class, 'suggestVouchers']);
$router->post('/api/gio-hang/voucher/kiem-tra', [CheckoutController::class, 'checkVoucher']);
