<?php
declare(strict_types=1);

namespace App\Modules\CartCheckout\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Middleware\AuthMiddleware;
use App\Modules\CartCheckout\Models\CheckoutModel;
use InvalidArgumentException;
use Throwable;

require_once __DIR__ . '/../../../Config/database.php';

/**
 * API đơn hàng online + thanh toán VietQR ngân hàng.
 *
 * POST /api/gio-hang/dat-hang                 -> tạo đơn, trả QR VietQR
 * GET  /api/gio-hang/don-hang/{code}          -> tra cứu trạng thái đơn (polling)
 * POST /api/gio-hang/don-hang/{code}/xac-nhan -> xác nhận demo "đã chuyển khoản"
 * POST /api/gio-hang/webhook/chuyen-khoan     -> webhook ngân hàng (SePay/Casso)
 * GET  /api/gio-hang/cau-hinh                 -> thông tin tài khoản nhận tiền
 * GET  /api/gio-hang/voucher                  -> danh sách voucher đang hiệu lực
 * POST /api/gio-hang/voucher/kiem-tra         -> kiểm tra mã voucher + tính giảm giá
 */
class CheckoutController
{
    private CheckoutModel $model;

    public function __construct()
    {
        $this->model = new CheckoutModel();
    }

    public function create(): void
    {
        try {
            $body = Request::body();
            $customer = is_array($body['customer'] ?? null) ? $body['customer'] : [];
            // Bắt buộc đăng nhập tài khoản Khách hàng / Thợ may mới được đặt mua hàng
            $sessionUser = AuthMiddleware::optionalRole('customer');
            if (!is_array($sessionUser) || empty($sessionUser['MaKH'])) {
                $adminCheck = AuthMiddleware::optionalRole('admin');
                if (is_array($adminCheck) && !empty($adminCheck['MaTK'])) {
                    Response::error('Tài khoản Quản trị viên không dùng để đặt mua hàng.', 403);
                    return;
                }
                Response::error('Vui lòng đăng nhập tài khoản để đặt mua hàng.', 401);
                return;
            }
            // Gắn đơn với khách đã đăng nhập; không nhận MaKH do trình duyệt tự gửi.
            $customer['maKH'] = (int) $sessionUser['MaKH'];
            $items = is_array($body['items'] ?? null) ? $body['items'] : [];
            $shippingMethod = strtolower((string) ($body['shippingMethod'] ?? 'standard'));
            $method = strtolower((string) ($body['method'] ?? 'vietqr'));
            if ($method !== 'vietqr') {
                throw new InvalidArgumentException('Hiện cửa hàng chỉ hỗ trợ thanh toán trước qua chuyển khoản VietQR (không áp dụng COD).');
            }

            // Không tạo QR nếu chủ shop chưa nhập tài khoản nhận tiền của mình.
            $bank = $method === 'vietqr' ? $this->bankConfig() : [];
            if ($method === 'vietqr' && (
                $bank['bankId'] === '' || $bank['accountNo'] === '' || $bank['accountName'] === ''
            )) {
                throw new InvalidArgumentException(
                    'Chưa cấu hình ngân hàng nhận tiền. Hãy điền BANK_ID, BANK_ACCOUNT và BANK_ACCOUNT_NAME trong .env.docker.local rồi chạy: docker compose --env-file .env.docker.local --env-file .env.smtp.local up -d --force-recreate frontend backend.'
                );
            }

            $idempotencyKey = trim((string) (
                $_SERVER['HTTP_IDEMPOTENCY_KEY']
                ?? $_SERVER['HTTP_X_IDEMPOTENCY_KEY']
                ?? $body['idempotencyKey']
                ?? ''
            ));

            $order = $this->model->createOrder(
                $customer,
                $items,
                $method,
                (string) ($body['voucherCode'] ?? $body['voucher'] ?? ''),
                $shippingMethod,
                [
                    'loaiDon' => (string)($body['orderType'] ?? 'mua_vai'),
                    'maLookBook' => (int)($body['lookbookId'] ?? 0),
                    'sizeCode' => (string)($body['sizeCode'] ?? ''),
                    'quantity' => (int)($body['garmentQuantity'] ?? 1),
                    'tailoringItems' => is_array($body['tailoringItems'] ?? null) ? $body['tailoringItems'] : [],
                    'shippingDistanceKm' => (float)($body['shippingDistanceKm'] ?? -1),
                    'saveDefaultAddress' => !empty($body['saveDefaultAddress']),
                    'addressLatitude' => $body['addressLatitude'] ?? null,
                    'addressLongitude' => $body['addressLongitude'] ?? null,
                    'idempotencyKey' => $idempotencyKey,
                ]
            );
            if (!$order) {
                throw new \RuntimeException('Không đọc lại được đơn hàng vừa tạo.');
            }

            $qrUrl = $method === 'vietqr'
                ? $this->buildQrUrl((string) $order['MaDon'], (float) $order['TongThanhToan'], $bank)
                : null;

            Response::success([
                'order' => $this->publicOrder($order),
                'bank' => $bank,
                'qrUrl' => $qrUrl,
            ], 'Tạo đơn hàng thành công');
        } catch (InvalidArgumentException $error) {
            Response::error($error->getMessage(), 422);
        } catch (\RuntimeException $error) {
            $code = (int) $error->getCode();
            if ($code === 409) {
                Response::error($error->getMessage(), 409);
                return;
            }
            Response::error('Không tạo được đơn hàng: ' . $error->getMessage(), 500);
        } catch (Throwable $error) {
            Response::error('Không tạo được đơn hàng: ' . $error->getMessage(), 500);
        }
    }

    public function myOrders(): void
    {
        try {
            $user = AuthMiddleware::checkRole('customer');
            $maKH = (int) ($user['MaKH'] ?? 0);
            if ($maKH <= 0) {
                Response::error('Đăng nhập bằng tài khoản khách hàng để xem đơn mua.', 403);
                return;
            }
            Response::success([
                'orders' => $this->model->getOrdersByCustomer($maKH),
            ], 'Danh sách đơn hàng của bạn');
        } catch (Throwable $error) {
            Response::error('Không tải được đơn hàng: ' . $error->getMessage(), 500);
        }
    }

    public function adminOrders(): void
    {
        try {
            $this->requireAdmin();
            $this->model->syncMissingInvoices();
            $this->model->syncPendingTailorPayouts();
            Response::success(['orders' => $this->model->getAllOrdersForAdmin()], 'Danh sách đơn hàng online');
        } catch (Throwable $error) {
            Response::error('Không tải được đơn hàng online: ' . $error->getMessage(), 500);
        }
    }

    public function adminReceiveTailoring(string $code): void
    {
        try {
            $this->requireAdmin();
            Response::success(
                ['order' => $this->model->receiveTailoredAndPack($code)],
                'Kho Tiệm Vải Online đã nhận thành phẩm từ Thợ may và hoàn tất đóng gói.'
            );
        } catch (InvalidArgumentException $error) {
            Response::error($error->getMessage(), 422);
        } catch (Throwable $error) {
            Response::error('Không cập nhật được trạng thái nhận hàng từ thợ may: ' . $error->getMessage(), 500);
        }
    }

    public function adminPackOrder(string $code): void
    {
        try {
            $this->requireAdmin();
            Response::success(['order' => $this->model->packOrder($code)], 'Đã xác nhận cắt vải & đóng gói đơn hàng.');
        } catch (InvalidArgumentException $error) {
            Response::error($error->getMessage(), 422);
        } catch (Throwable $error) {
            Response::error('Không cập nhật được trạng thái đóng gói: ' . $error->getMessage(), 500);
        }
    }

    public function adminStartDelivery(string $code): void
    {
        try {
            $this->requireAdmin();
            $body = Request::body();
            $carrierName = trim((string) ($body['carrierName'] ?? $body['donViVanChuyen'] ?? ''));
            $trackingCode = trim((string) ($body['trackingCode'] ?? $body['maVanDon'] ?? ''));
            Response::success(
                ['order' => $this->model->startDelivery($code, $carrierName, $trackingCode)],
                'Đã bàn giao kiện hàng cho Đơn vị Vận chuyển và tạo Mã vận đơn.'
            );
        } catch (InvalidArgumentException $error) {
            Response::error($error->getMessage(), 422);
        } catch (Throwable $error) {
            Response::error('Không cập nhật được trạng thái giao hàng: ' . $error->getMessage(), 500);
        }
    }

    /**
     * Webhook nhận cập nhật hành trình tự động từ Đơn vị Vận chuyển (GHN / GHTK / Viettel Post / J&T).
     * POST /api/van-chuyen/webhook
     */
    public function carrierWebhook(): void
    {
        try {
            $body = Request::body();
            $proofUrl = trim((string) ($_POST['proofUrl'] ?? $body['proofUrl'] ?? ''));
            if (!empty($_FILES['proof_photo']['name']) && (int) ($_FILES['proof_photo']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
                $tmpPath = (string) $_FILES['proof_photo']['tmp_name'];
                $origName = (string) $_FILES['proof_photo']['name'];
                $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
                if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                    throw new InvalidArgumentException('Ảnh POD chỉ chấp nhận JPG, PNG hoặc WEBP.');
                }
                if ((int) ($_FILES['proof_photo']['size'] ?? 0) > 5 * 1024 * 1024) {
                    throw new InvalidArgumentException('Ảnh POD tối đa 5MB.');
                }
                $uploadDir = dirname(__DIR__, 5) . '/frontend/public/uploads/deliveries';
                if (!is_dir($uploadDir)) {
                    @mkdir($uploadDir, 0775, true);
                }
                $rawCode = (string) ($_POST['maDon'] ?? $body['maDon'] ?? $_POST['maVanDon'] ?? $body['maVanDon'] ?? 'POD');
                $safeCode = preg_replace('/[^A-Z0-9]/', '', strtoupper($rawCode)) ?: 'POD';
                $fileName = 'pod_' . $safeCode . '_' . time() . '.' . $ext;
                if (!move_uploaded_file($tmpPath, $uploadDir . '/' . $fileName)) {
                    throw new \RuntimeException('Không thể lưu ảnh POD lên máy chủ.');
                }
                $proofUrl = '/frontend/public/uploads/deliveries/' . $fileName;
            }

            $event = strtolower(trim((string) ($_POST['event'] ?? $body['event'] ?? '')));
            if ($event === 'delivered' && $proofUrl === '') {
                $proofUrl = '/hinhanh/fabric-cotton-beige.jpg';
            }

            $payload = [
                'maDon'      => (string) ($_POST['maDon'] ?? $body['maDon'] ?? ''),
                'maVanDon'   => (string) ($_POST['maVanDon'] ?? $body['maVanDon'] ?? ''),
                'event'      => $event,
                'location'   => (string) ($_POST['location'] ?? $body['location'] ?? ''),
                'note'       => (string) ($_POST['note'] ?? $body['note'] ?? ''),
                'proofImage' => $proofUrl,
            ];

            $order = $this->model->handleCarrierWebhook($payload);
            Response::success(['order' => $this->publicOrder($order)], 'Đã đồng bộ trạng thái vận đơn từ ĐVVC.');
        } catch (InvalidArgumentException $error) {
            Response::error($error->getMessage(), 422);
        } catch (Throwable $error) {
            Response::error('Lỗi đồng bộ webhook vận chuyển: ' . $error->getMessage(), 500);
        }
    }

    /** Tra cứu hành trình vận đơn theo Mã đơn hoặc Mã vận đơn: GET /api/van-chuyen/tra-cuu/{code} */
    public function trackOrder(string $code): void
    {
        try {
            $order = $this->model->getOrder($code);
            if (!$order) {
                Response::error('Không tìm thấy đơn hàng ' . $code . '.', 404);
                return;
            }
            Response::success([
                'maDon'          => $order['MaDon'],
                'trangThai'      => $order['TrangThai'],
                'donViVanChuyen' => $order['DonViVanChuyen'] ?? null,
                'maVanDon'       => $order['MaVanDon'] ?? null,
                'ngayGiaoDuKien' => $order['NgayGiaoDuKienText'] ?? $order['NgayGiaoDuKien'] ?? null,
                'anhGiaoHang'    => $order['AnhGiaoHang'] ?? null,
                'ghiChuShipper'  => $order['GhiChuShipper'] ?? null,
                'trackingEvents' => $order['trackingEvents'] ?? [],
            ], 'Tra cứu hành trình vận đơn thành công');
        } catch (Throwable $error) {
            Response::error('Lỗi tra cứu vận đơn: ' . $error->getMessage(), 500);
        }
    }

    public function adminBeginLastMileDelivery(string $code): void
    {
        try {
            $this->requireAdmin();
            Response::success(['order' => $this->model->startLastMileDelivery($code)], 'Đơn hàng đang được giao tới khách.');
        } catch (InvalidArgumentException $error) {
            Response::error($error->getMessage(), 422);
        } catch (Throwable $error) {
            Response::error('Không cập nhật được trạng thái giao hàng: ' . $error->getMessage(), 500);
        }
    }

    public function adminMarkCarrierDelivered(string $code): void
    {
        try {
            $this->requireAdmin();
            $body = Request::body();
            $proofUrl = trim((string) ($_POST['proofUrl'] ?? $body['proofUrl'] ?? ''));
            $shipperNote = trim((string) ($_POST['shipperNote'] ?? $body['shipperNote'] ?? ''));

            if (!empty($_FILES['proof_photo']['name']) && (int) ($_FILES['proof_photo']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
                $tmpPath = (string) $_FILES['proof_photo']['tmp_name'];
                $origName = (string) $_FILES['proof_photo']['name'];
                $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
                if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                    throw new InvalidArgumentException('Ảnh bằng chứng giao hàng chỉ chấp nhận JPG, PNG hoặc WEBP.');
                }
                if ((int) ($_FILES['proof_photo']['size'] ?? 0) > 5 * 1024 * 1024) {
                    throw new InvalidArgumentException('Ảnh bằng chứng giao hàng tối đa 5MB.');
                }
                $uploadDir = dirname(__DIR__, 5) . '/frontend/public/uploads/deliveries';
                if (!is_dir($uploadDir)) {
                    @mkdir($uploadDir, 0775, true);
                }
                $safeCode = preg_replace('/[^A-Z0-9]/', '', strtoupper($code)) ?: 'ORDER';
                $fileName = 'pod_' . $safeCode . '_' . time() . '.' . $ext;
                if (!move_uploaded_file($tmpPath, $uploadDir . '/' . $fileName)) {
                    throw new \RuntimeException('Không thể lưu ảnh bằng chứng giao hàng lên máy chủ.');
                }
                $proofUrl = '/frontend/public/uploads/deliveries/' . $fileName;
            }

            if ($proofUrl === '') {
                $proofUrl = '/hinhanh/fabric-cotton-beige.jpg';
            }

            Response::success(
                ['order' => $this->model->markCarrierDelivered($code, $proofUrl, $shipperNote)],
                'ĐVVC đã báo giao thành công kèm ảnh bằng chứng. Đơn chuyển sang chờ khách xác nhận (tự hoàn tất sau 3 ngày).'
            );
        } catch (InvalidArgumentException $error) {
            Response::error($error->getMessage(), 422);
        } catch (Throwable $error) {
            Response::error('Không cập nhật được bằng chứng giao hàng: ' . $error->getMessage(), 500);
        }
    }

    public function adminConfirmDelivery(string $code): void
    {
        try {
            $this->requireAdmin();
            Response::success(['order' => $this->model->confirmDelivered($code, 'admin')], 'Đã ghi nhận giao hàng thành công.');
        } catch (InvalidArgumentException $error) {
            Response::error($error->getMessage(), 422);
        } catch (Throwable $error) {
            Response::error('Không xác nhận được giao hàng: ' . $error->getMessage(), 500);
        }
    }

    public function customerConfirmDelivery(string $code): void
    {
        try {
            $user = AuthMiddleware::checkRole('customer');
            $maKH = (int) ($user['MaKH'] ?? 0);
            if ($maKH <= 0) Response::error('Chỉ tài khoản khách hàng sở hữu đơn mới xác nhận được.', 403);
            Response::success([
                'order' => $this->model->confirmDelivered($code, 'khach_hang', $maKH),
            ], 'Cảm ơn bạn đã xác nhận nhận hàng.');
        } catch (InvalidArgumentException $error) {
            Response::error($error->getMessage(), 422);
        } catch (Throwable $error) {
            Response::error('Không xác nhận được đơn hàng: ' . $error->getMessage(), 500);
        }
    }

    public function adminCancelUnpaid(string $code): void
    {
        try {
            $this->requireAdmin();
            $body = Request::body();
            $reason = (string) ($body['lyDo'] ?? $body['reason'] ?? '');
            Response::success(
                ['order' => $this->model->adminCancelUnpaidOrder($code, $reason)],
                'Đã hủy đơn chưa thanh toán VietQR và hoàn trả tồn kho vải + lượt Voucher ngay lập tức.'
            );
        } catch (InvalidArgumentException $error) {
            Response::error($error->getMessage(), 422);
        } catch (Throwable $error) {
            Response::error('Không hủy nhả kho được đơn hàng: ' . $error->getMessage(), 500);
        }
    }

    public function cancelUnpaidCheckout(string $code): void
    {
        try {
            $sessionUser = AuthMiddleware::optionalRole('customer');
            $maKH = is_array($sessionUser) && !empty($sessionUser['MaKH']) ? (int) $sessionUser['MaKH'] : 0;
            $body = Request::body();
            $sdt = (string) ($body['sdt'] ?? '');
            $reason = (string) ($body['lyDoHuy'] ?? $body['reason'] ?? '');
            Response::success(
                ['order' => $this->model->cancelUnpaidFromCheckout($code, $maKH, $sdt, $reason)],
                'Đã hủy đơn chờ thanh toán và hoàn lại tồn kho ngay lập tức.'
            );
        } catch (InvalidArgumentException $error) {
            Response::error($error->getMessage(), 422);
        } catch (Throwable $error) {
            Response::error('Không hủy được đơn chờ thanh toán: ' . $error->getMessage(), 500);
        }
    }

    public function customerCancelDelivery(string $code): void
    {
        try {
            $user = AuthMiddleware::checkRole('customer');
            $maKH = (int) ($user['MaKH'] ?? 0);
            if ($maKH <= 0) {
                Response::error('Chỉ tài khoản khách hàng sở hữu đơn mới được hủy.', 403);
                return;
            }
            $body = Request::body();
            $order = $this->model->cancelDelivery($code, $maKH, is_array($body) ? $body : []);
            $hasRefundReq = !empty($order['returnRequest']) && ($order['returnRequest']['TrangThai'] ?? '') === 'cho_duyet';
            $msg = $hasRefundReq
                ? 'Đã hủy đơn hàng, hoàn lại tồn kho & gửi yêu cầu hoàn tiền VietQR sang Admin xử lý.'
                : 'Đã hủy đơn hàng, hoàn lại tồn kho vải và lượt Voucher (nếu có).';
            Response::success(['order' => $order], $msg);
        } catch (InvalidArgumentException $error) {
            Response::error($error->getMessage(), 422);
        } catch (Throwable $error) {
            Response::error('Không hủy được đơn hàng: ' . $error->getMessage(), 500);
        }
    }

    /** Khách hàng gửi yêu cầu Trả hàng & Hoàn tiền / Đổi vải mới (hỗ trợ upload ảnh bằng chứng). */
    public function customerSubmitReturn(string $code): void
    {
        try {
            $user = AuthMiddleware::checkRole('customer');
            $maKH = (int) ($user['MaKH'] ?? 0);
            if ($maKH <= 0) {
                Response::error('Chỉ tài khoản khách hàng sở hữu đơn mới gửi được yêu cầu khiếu nại.', 403);
                return;
            }

            $body = Request::body();
            $proofUrl = trim((string) ($_POST['anhBangChung'] ?? $_POST['proofUrl'] ?? $body['anhBangChung'] ?? $body['proofUrl'] ?? ''));

            if (!empty($_FILES['proof_photo']['name']) && (int) ($_FILES['proof_photo']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
                $tmpPath = (string) $_FILES['proof_photo']['tmp_name'];
                $origName = (string) $_FILES['proof_photo']['name'];
                $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
                if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                    throw new InvalidArgumentException('Ảnh bằng chứng chỉ chấp nhận định dạng JPG, PNG hoặc WEBP.');
                }
                if ((int) ($_FILES['proof_photo']['size'] ?? 0) > 5 * 1024 * 1024) {
                    throw new InvalidArgumentException('Ảnh bằng chứng tối đa 5MB.');
                }
                $uploadDir = dirname(__DIR__, 5) . '/frontend/public/uploads/returns';
                if (!is_dir($uploadDir)) {
                    @mkdir($uploadDir, 0775, true);
                }
                $safeCode = preg_replace('/[^A-Z0-9]/', '', strtoupper($code)) ?: 'ORDER';
                $fileName = 'ret_' . $safeCode . '_' . time() . '_' . bin2hex(random_bytes(3)) . '.' . $ext;
                if (!move_uploaded_file($tmpPath, $uploadDir . '/' . $fileName)) {
                    throw new \RuntimeException('Không thể lưu ảnh bằng chứng lên máy chủ.');
                }
                $proofUrl = '/frontend/public/uploads/returns/' . $fileName;
            }

            $payload = [
                'loaiYeuCau'         => $_POST['loaiYeuCau'] ?? $_POST['requestType'] ?? $body['loaiYeuCau'] ?? $body['requestType'] ?? 'hoan_tien',
                'lyDo'               => $_POST['lyDo'] ?? $_POST['reason'] ?? $body['lyDo'] ?? $body['reason'] ?? '',
                'moTaChiTiet'        => $_POST['moTaChiTiet'] ?? $_POST['description'] ?? $body['moTaChiTiet'] ?? $body['description'] ?? '',
                'anhBangChung'       => $proofUrl,
                'hinhThucHoan'       => $_POST['hinhThucHoan'] ?? $_POST['refundMethod'] ?? $body['hinhThucHoan'] ?? $body['refundMethod'] ?? 'ngan_hang',
                'nganHangNhan'       => $_POST['nganHangNhan'] ?? $_POST['bankName'] ?? $body['nganHangNhan'] ?? $body['bankName'] ?? '',
                'soTaiKhoanNhan'     => $_POST['soTaiKhoanNhan'] ?? $_POST['accountNo'] ?? $body['soTaiKhoanNhan'] ?? $body['accountNo'] ?? '',
                'tenChuTaiKhoanNhan' => $_POST['tenChuTaiKhoanNhan'] ?? $_POST['accountHolder'] ?? $body['tenChuTaiKhoanNhan'] ?? $body['accountHolder'] ?? '',
            ];

            $order = $this->model->submitReturnRequest($code, $maKH, $payload);
            Response::success([
                'order' => $this->publicOrder($order),
            ], 'Đã gửi yêu cầu Khiếu nại / Trả hàng thành công. Hệ thống đã tạm dừng tự động hoàn tất đơn chờ Admin xử lý.');
        } catch (InvalidArgumentException $error) {
            Response::error($error->getMessage(), 422);
        } catch (Throwable $error) {
            Response::error('Không gửi được yêu cầu khiếu nại: ' . $error->getMessage(), 500);
        }
    }

    /** Admin: Danh sách yêu cầu Khiếu nại / Trả hàng - Hoàn tiền - Đổi vải. */
    public function adminListReturns(): void
    {
        try {
            $this->requireAdmin();
            $status = isset($_GET['status']) ? (string) $_GET['status'] : null;
            $requests = $this->model->getReturnRequestsForAdmin($status);
            $pendingCount = 0;
            foreach ($requests as $item) {
                if (($item['TrangThai'] ?? '') === 'cho_duyet') {
                    $pendingCount++;
                }
            }
            if ($status !== null && $status !== '' && $status !== 'all' && $status !== 'cho_duyet') {
                $pendingCount = count($this->model->getReturnRequestsForAdmin('cho_duyet'));
            }
            Response::success([
                'requests'        => $requests,
                'cancelledOrders' => $this->model->getCancelledOrdersForAdmin(),
                'pendingCount'    => $pendingCount,
            ], 'Danh sách yêu cầu khiếu nại, trả hàng & đơn đã hủy');
        } catch (Throwable $error) {
            Response::error('Không tải được danh sách khiếu nại: ' . $error->getMessage(), 500);
        }
    }

    /** Admin: Xử lý yêu cầu Khiếu nại (approve_refund | approve_exchange | reject). */
    public function adminResolveReturn(string $id): void
    {
        try {
            $this->requireAdmin();
            $body = Request::body();
            $decision = (string) ($body['decision'] ?? $body['quyetDinh'] ?? '');
            $result = $this->model->resolveReturnRequest((int) $id, $decision, [
                'phanHoiAdmin' => (string) ($body['phanHoiAdmin'] ?? $body['note'] ?? ''),
                'nhapLaiKho'   => !empty($body['nhapLaiKho']) || !empty($body['restock']),
                'refundVia'    => (string) ($body['refundVia'] ?? ''),
            ]);

            $msg = match ($result['decision']) {
                'approve_refund'   => !empty($result['voucherCode'])
                    ? ('Đã duyệt hoàn tiền bằng Voucher ' . $result['voucherCode'] . '.')
                    : 'Đã duyệt hoàn tiền thành công cho khách hàng.',
                'approve_exchange' => 'Đã duyệt đổi khúc vải mới và hoàn tất đơn hàng.',
                default            => 'Đã từ chối khiếu nại và đưa đơn về trạng thái chờ khách xác nhận.',
            };
            Response::success($result, $msg);
        } catch (InvalidArgumentException $error) {
            Response::error($error->getMessage(), 422);
        } catch (Throwable $error) {
            Response::error('Không xử lý được yêu cầu khiếu nại: ' . $error->getMessage(), 500);
        }
    }

    /** Admin: Dữ liệu Đối soát & Công nợ ĐVVC (chưa chốt + lịch sử các kỳ chốt). */
    public function adminCarrierReconciliation(): void
    {
        try {
            $this->requireAdmin();
            Response::success(
                $this->model->getCarrierReconciliationDashboard(),
                'Dữ liệu đối soát công nợ ĐVVC'
            );
        } catch (Throwable $error) {
            Response::error('Không tải được dữ liệu đối soát ĐVVC: ' . $error->getMessage(), 500);
        }
    }

    /** Admin: Chốt kỳ đối soát / Xác nhận thanh toán công nợ cho 1 hãng hoặc gom nhiều/tất cả hãng ĐVVC trong 1 lượt. */
    public function adminSettleCarrier(): void
    {
        try {
            $this->requireAdmin();
            $body = Request::body();
            $carrierName = trim((string) ($body['donViVanChuyen'] ?? $body['carrierName'] ?? ''));
            $carriers = $body['carriers'] ?? $body['donViVanChuyenList'] ?? null;
            $settleAll = !empty($body['settleAll']) || strtoupper($carrierName) === 'ALL' || is_array($carriers);
            $note = (string) ($body['ghiChu'] ?? $body['note'] ?? '');
            $txRef = (string) ($body['maGiaoDich'] ?? $body['txRef'] ?? '');

            if ($settleAll) {
                $carrierList = is_array($carriers) ? array_values($carriers) : [];
                $result = $this->model->settleMultipleCarriersDebt($carrierList, $note, $txRef);
                $soHang = (int) ($result['soHangDaChot'] ?? 1);
                $soDon = (int) ($result['soDonDaChot'] ?? 0);
                $msg = ($result['chieuThanhToan'] ?? '') === 'shop_tra_dvvc'
                    ? ('Đã thanh toán gộp nợ cước ' . number_format(abs((float) $result['soTienRong']), 0, ',', '.') . '₫ cho ' . $soHang . ' hãng ĐVVC (' . $soDon . ' đơn · Mã GD: ' . $result['maGiaoDich'] . ').')
                    : ('Đã gom chốt đối soát & nhận COD ròng ' . number_format((float) $result['soTienRong'], 0, ',', '.') . '₫ từ ' . $soHang . ' hãng ĐVVC (' . $soDon . ' đơn · Mã GD: ' . $result['maGiaoDich'] . ').');
                Response::success($result, $msg);
                return;
            }

            $result = $this->model->settleCarrierDebt($carrierName, $note, $txRef);
            $msg = ($result['chieuThanhToan'] ?? '') === 'shop_tra_dvvc'
                ? ('Đã xác nhận trả nợ cước ' . number_format(abs((float) $result['soTienRong']), 0, ',', '.') . '₫ cho ' . $result['donViVanChuyen'] . ' (Mã GD: ' . $result['maGiaoDich'] . ').')
                : ('Đã chốt kỳ đối soát & nhận COD ròng ' . number_format((float) $result['soTienRong'], 0, ',', '.') . '₫ từ ' . $result['donViVanChuyen'] . ' (Mã GD: ' . $result['maGiaoDich'] . ').');
            Response::success($result, $msg);
        } catch (InvalidArgumentException $error) {
            Response::error($error->getMessage(), 422);
        } catch (Throwable $error) {
            Response::error('Không chốt được đối soát ĐVVC: ' . $error->getMessage(), 500);
        }
    }

    private function requireAdmin(): array
    {
        $user = AuthMiddleware::checkRole('admin');
        $loaiTK = strtolower((string) ($user['LoaiTK'] ?? ''));
        $viTri = mb_strtolower((string) ($user['ViTri'] ?? ''), 'UTF-8');
        if (!in_array($loaiTK, ['admin', 'super_admin'], true) && !str_contains($viTri, 'quản trị')) {
            Response::error('Bạn không có quyền quản lý đơn hàng.', 403);
        }
        return $user;
    }

    public function show(string $code): void
    {
        try {
            $order = $this->model->getOrder($code);
            if (!$order) {
                Response::error('Không tìm thấy đơn hàng ' . $code . '.', 404);
            }
            $bank = $this->bankConfig();
            $qrUrl = null;
            if (
                strtolower((string) ($order['PhuongThucThanhToan'] ?? '')) === 'vietqr'
                && ($bank['bankId'] ?? '') !== ''
                && ($bank['accountNo'] ?? '') !== ''
                && ($bank['accountName'] ?? '') !== ''
            ) {
                $qrUrl = $this->buildQrUrl((string) $order['MaDon'], (float) $order['TongThanhToan'], $bank);
            }
            Response::success([
                'order' => $this->publicOrder($order),
                'bank' => $bank,
                'qrUrl' => $qrUrl,
                'demoConfirm' => strtolower((string) $this->env('PAYMENT_DEMO_CONFIRM', 'true')) !== 'false',
            ], 'Lấy thông tin đơn hàng thành công');
        } catch (Throwable $error) {
            Response::error('Lỗi tra cứu đơn hàng: ' . $error->getMessage(), 500);
        }
    }

    /**
     * Demo xác nhận chuyển khoản (dùng khi chưa cấu hình webhook ngân hàng).
     * Có thể tắt bằng biến môi trường PAYMENT_DEMO_CONFIRM=false.
     */
    public function confirm(string $code): void
    {
        try {
            if (strtolower((string) $this->env('PAYMENT_DEMO_CONFIRM', 'true')) === 'false') {
                Response::error('Chức năng xác nhận thủ công đang bị tắt.', 403);
            }
            // Chế độ demo: chỉ cần đúng mã đơn (không lộ khóa webhook ra trình duyệt).
            // Khi tắt PAYMENT_DEMO_CONFIRM, endpoint này bị khóa hoàn toàn.

            $order = $this->model->markPaid($code, 'DEMO-CONFIRM-' . date('YmdHis'));
            Response::success(['order' => $this->publicOrder($order)], 'Đã ghi nhận thanh toán cho đơn ' . $code . '.');
        } catch (InvalidArgumentException $error) {
            Response::error($error->getMessage(), 422);
        } catch (Throwable $error) {
            Response::error('Không xác nhận được thanh toán: ' . $error->getMessage(), 500);
        }
    }

    /**
     * Webhook ngân hàng: nhận nội dung chuyển khoản, tách mã AURxxxxxx và đánh dấu đã trả.
     * Tương thích payload SePay: { content, transferAmount, referenceCode }.
     */
    public function webhook(): void
    {
        try {
            $this->assertWebhookKey(
                Request::body()['key']
                    ?? Request::body()['apiKey']
                    ?? Request::query('key')
            );

            $body = Request::body();
            $content = (string) (
                $body['content']
                    ?? $body['description']
                    ?? $body['transferContent']
                    ?? $body['transaction_content']
                    ?? ''
            );
            $amount = (float) (
                $body['transferAmount']
                    ?? $body['amount']
                    ?? $body['transfer_amount']
                    ?? 0
            );
            $bankRef = (string) (
                $body['referenceCode']
                    ?? $body['transactionId']
                    ?? $body['reference_code']
                    ?? ('WEBHOOK-' . date('YmdHis'))
            );

            $code = $this->model->findOrderByContent($content);
            if (!$code) {
                Response::json(['success' => false, 'message' => 'Không tìm thấy mã đơn AUR trong nội dung chuyển khoản.'], 200);
            }

            $order = $this->model->markPaid($code, $bankRef, $amount > 0 ? $amount : null);
            Response::json([
                'success' => true,
                'message' => 'Đã xác nhận thanh toán đơn ' . $code . '.',
                'order' => $this->publicOrder($order),
            ], 200);
        } catch (InvalidArgumentException $error) {
            Response::json(['success' => false, 'message' => $error->getMessage()], 422);
        } catch (Throwable $error) {
            Response::json(['success' => false, 'message' => $error->getMessage()], 500);
        }
    }

    public function config(): void
    {
        Response::success([
            'bank' => $this->bankConfig(),
            'demoConfirm' => strtolower((string) $this->env('PAYMENT_DEMO_CONFIRM', 'true')) !== 'false',
        ], 'Cấu hình thanh toán');
    }

    /**
     * Danh sách voucher đang hiệu lực để khách hàng chọn nhanh.
     */
    public function vouchers(): void
    {
        try {
            Response::success([
                'vouchers' => $this->model->listActiveVouchers(),
            ], 'Danh sách voucher đang hiệu lực');
        } catch (Throwable $error) {
            Response::error('Không tải được danh sách voucher: ' . $error->getMessage(), 500);
        }
    }

    /**
     * Đánh giá toàn bộ voucher cho giỏ hàng thanh toán hiện tại (phân loại rõ dùng được / chưa đủ ĐK).
     */
    public function suggestVouchers(): void
    {
        try {
            $body = Request::body();
            $items = is_array($body['items'] ?? null) ? $body['items'] : [];
            $subtotal = (float) ($body['subtotal'] ?? 0);
            $sessionUser = AuthMiddleware::optionalRole('customer');
            $maKH = is_array($sessionUser) && !empty($sessionUser['MaKH']) ? (int) $sessionUser['MaKH'] : null;
            $context = [
                'loaiDon' => (string) ($body['orderType'] ?? $body['loaiDon'] ?? ''),
                'maKH'    => $maKH,
                'sdt'     => (string) ($body['sdt'] ?? ''),
            ];
            $vouchers = $this->model->evaluateVouchersForCart($items, $subtotal, $context);
            Response::success(['vouchers' => $vouchers], 'Danh sách voucher theo đơn hàng');
        } catch (Throwable $error) {
            Response::error('Không tải được danh sách voucher: ' . $error->getMessage(), 500);
        }
    }

    /**
     * Kiểm tra mã voucher khách nhập và trả về số tiền giảm trên tạm tính.
     */
    public function checkVoucher(): void
    {
        try {
            $body = Request::body();
            $code = (string) ($body['code'] ?? $body['voucherCode'] ?? '');
            $subtotal = (float) ($body['subtotal'] ?? 0);
            $sessionUser = AuthMiddleware::optionalRole('customer');
            $maKH = is_array($sessionUser) && !empty($sessionUser['MaKH']) ? (int) $sessionUser['MaKH'] : null;
            $context = [
                'loaiDon' => (string) ($body['orderType'] ?? $body['loaiDon'] ?? ''),
                'maKH'    => $maKH,
                'sdt'     => (string) ($body['sdt'] ?? ''),
                'items'   => is_array($body['items'] ?? null) ? $body['items'] : [],
            ];
            $voucher = $this->model->validateVoucher($code, $subtotal, $context);
            Response::success(['voucher' => $voucher], 'Áp dụng voucher thành công');
        } catch (InvalidArgumentException $error) {
            Response::error($error->getMessage(), 422);
        } catch (Throwable $error) {
            Response::error('Không kiểm tra được voucher: ' . $error->getMessage(), 500);
        }
    }

    private function publicOrder(array $order): array
    {
        unset($order['HoaHongDaCong']);
        return $order;
    }

    private function bankConfig(): array
    {
        $bankId = trim($this->env('BANK_ID', ''));
        $accountNo = trim($this->env('BANK_ACCOUNT', ''));
        $accountName = trim($this->env('BANK_ACCOUNT_NAME', ''));
        return [
            'bankId' => $bankId,
            'bankName' => (string) $this->env('BANK_NAME', $bankId),
            'accountNo' => $accountNo,
            'accountName' => $accountName,
            'template' => (string) $this->env('BANK_QR_TEMPLATE', 'compact2'),
        ];
    }

    private function buildQrUrl(string $orderCode, float $amount, array $bank): string
    {
        return 'https://img.vietqr.io/image/'
            . rawurlencode($bank['bankId']) . '-' . rawurlencode($bank['accountNo'])
            . '-' . rawurlencode($bank['template']) . '.png'
            . '?amount=' . (int) round($amount)
            . '&addInfo=' . rawurlencode($orderCode)
            . '&accountName=' . rawurlencode($bank['accountName']);
    }

    private function assertWebhookKey(mixed $provided): void
    {
        $expected = (string) $this->env('BANK_WEBHOOK_KEY', 'aura-demo-key');
        if ($expected === '') {
            return;
        }

        $provided = trim((string) ($provided ?? ''));
        if ($provided === '') {
            $auth = (string) ($_SERVER['HTTP_AUTHORIZATION'] ?? '');
            if (stripos($auth, 'Apikey ') === 0) {
                $provided = trim(substr($auth, 7));
            } elseif (stripos($auth, 'Bearer ') === 0) {
                $provided = trim(substr($auth, 7));
            }
        }
        $headerKey = (string) ($_SERVER['HTTP_X_WEBHOOK_KEY'] ?? '');
        if ($provided === '' && $headerKey !== '') {
            $provided = trim($headerKey);
        }

        if (!hash_equals($expected, $provided)) {
            throw new InvalidArgumentException('Sai khóa xác thực webhook thanh toán.');
        }
    }

    private function env(string $key, string $default): string
    {
        $value = getenv($key);
        if ($value === false || $value === '') {
            $value = $_ENV[$key] ?? $_SERVER[$key] ?? '';
        }
        return $value !== '' ? (string) $value : $default;
    }
}
