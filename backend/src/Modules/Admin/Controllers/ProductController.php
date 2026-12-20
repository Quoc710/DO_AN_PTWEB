<?php
declare(strict_types=1);

require_once __DIR__ . '/../Models/ProductModel.php';
require_once __DIR__ . '/../Models/AdminOperationsModel.php';

/**
 * ProductController - Điều phối toàn bộ luồng nghiệp vụ cho Module 4 (Aura Admin Portal)
 * Vị trí: backend/src/Modules/Admin/Controllers/ProductController.php
 */
class ProductController
{
    private ProductModel $productModel;
    private AdminOperationsModel $adminOperationsModel;
    private string $projectRoot;

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $this->projectRoot = dirname(__DIR__, 5);
        $this->productModel = new ProductModel();
        $this->adminOperationsModel = new AdminOperationsModel();
    }

    /**
     * Hiển thị trang Dashboard Trung tâm Điều hành (Module 4)
     * Lấy toàn bộ dữ liệu: 4 thẻ thống kê, đơn hàng Odoo, mẫu vải CRUD, voucher, đánh giá
     */
    public function index(): void
    {
        try {
            $revenueFilters = [
                'from_date'      => $_GET['from_date'] ?? '',
                'to_date'        => $_GET['to_date'] ?? '',
                'order_status'   => $_GET['order_status'] ?? 'completed',
                'range'          => $_GET['range'] ?? 'all',
                'order_type'     => $_GET['order_type'] ?? 'all',
                'payment_method' => $_GET['payment_method'] ?? 'all',
                'q'              => $_GET['q'] ?? '',
            ];

            $reviewFilter = (string) ($_GET['review_filter'] ?? 'all');

            // Lấy dữ liệu từ ProductModel
            $stats         = $this->productModel->getDashboardStats();
            $revenueReport = $this->productModel->getRevenueReport($revenueFilters);
            $analytics     = $this->productModel->getBusinessAnalytics();
            $orders        = $revenueReport['orders'];
            $fabrics       = $this->productModel->getAllFabrics();
            $vouchers     = $this->productModel->getAllVouchers();
            $reviews      = $this->productModel->getAllReviews($reviewFilter);
            $reviewCounts = $this->productModel->getReviewCounts();
            $pendingLookbooks = $this->adminOperationsModel->getPendingLookbooks();
            $lookbookHistory  = $this->adminOperationsModel->getAllLookbooksHistory();
            $pendingWithdrawals = $this->adminOperationsModel->getPendingWithdrawals();
            $awaitingTransferWithdrawals = $this->adminOperationsModel->getAwaitingTransferWithdrawals();
            $withdrawalHistory = $this->adminOperationsModel->getWithdrawalHistory();
            $transferHistory = $this->adminOperationsModel->getTransferHistory();

            // Nếu đang chọn sửa 1 mẫu vải cụ thể trên giao diện
            $editingFabric = null;
            if (!empty($_GET['edit_id'])) {
                $editingFabric = $this->productModel->getFabricById((int) $_GET['edit_id']);
            }

            // Xác định trang chức năng Admin đang mở (mỗi chức năng 1 view riêng, không cuộn chung)
            $rawSection = (string) ($_GET['section'] ?? $_GET['page'] ?? $_GET['tab'] ?? '');
            if ($rawSection !== '') {
                $activeAdminPage = $this->resolveAdminPage($rawSection);
            } elseif (!empty($_GET['edit_id'])) {
                $activeAdminPage = 'quan-ly-vai';
            } elseif (
                isset($_GET['range']) || isset($_GET['from_date']) || isset($_GET['to_date'])
                || isset($_GET['order_status']) || isset($_GET['order_type'])
                || isset($_GET['payment_method']) || isset($_GET['q'])
            ) {
                $activeAdminPage = 'bao-cao-doanh-thu';
            } else {
                $activeAdminPage = 'admin-overview';
            }

            // Lấy thông báo Flash từ Session (nếu có)
            $flashSuccess = $_SESSION['flash_success'] ?? null;
            $flashError   = $_SESSION['flash_error'] ?? null;
            unset($_SESSION['flash_success'], $_SESSION['flash_error']);

            // Truyền dữ liệu sang View tại frontend/src/modules/Admin/pages/index.php
            $viewFile = $this->projectRoot . '/frontend/src/modules/Admin/pages/index.php';
            if (file_exists($viewFile)) {
                require $viewFile;
            } else {
                require $this->projectRoot . '/code.html';
            }
        } catch (Throwable $e) {
            $this->handleError('Lỗi tải dữ liệu trang quản trị: ' . $e->getMessage());
        }
    }

    /**
     * Xử lý thêm mẫu vải mới (POST ?action=storeFabric)
     */
    public function storeFabric(): void
    {
        try {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new RuntimeException('Phương thức truy cập không hợp lệ (Yêu cầu POST).');
            }

            $hinhAnhMacro = trim((string) ($_POST['hinh_anh_macro'] ?? 'linen_macroscopic_ivory.jpg'));
            if (!empty($_FILES['macro_file']['name']) && $_FILES['macro_file']['error'] === UPLOAD_ERR_OK) {
                $uploadDir = $this->projectRoot . '/frontend/public/uploads/fabrics/';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0775, true);
                }
                $safeFileName = time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '_', basename((string) $_FILES['macro_file']['name']));
                if (move_uploaded_file((string) $_FILES['macro_file']['tmp_name'], $uploadDir . $safeFileName)) {
                    $hinhAnhMacro = '/frontend/public/uploads/fabrics/' . $safeFileName;
                }
            }

            $payload = [
                'ma_sku'         => $_POST['ma_sku'] ?? '',
                'ten_sp'         => $_POST['ten_sp'] ?? '',
                'kho_vai'        => $_POST['kho_vai'] ?? '1m50',
                'dinh_luong_gsm' => $_POST['dinh_luong_gsm'] ?? '220 gsm',
                'mau_sac'        => $_POST['mau_sac'] ?? 'Be Mộc',
                'ma_mau_hex'     => $_POST['ma_mau_hex'] ?? '#e8dec8',
                'don_gia'        => $_POST['don_gia'] ?? 0,
                'so_luong_ton'   => $_POST['so_luong_ton'] ?? 0,
                'trang_thai_web' => $_POST['trang_thai_web'] ?? null,
                'hinh_anh_macro' => $hinhAnhMacro
            ];

            $newId = $this->productModel->createFabric($payload);

            $this->respondSuccess(
                sprintf('Đã thêm mẫu vải mới (SKU: %s, ID: #%d) và đồng bộ lên Web Store!', htmlspecialchars((string) $payload['ma_sku']), $newId),
                '#quan-ly-vai',
                ['ma_bien_the' => $newId]
            );
        } catch (Throwable $e) {
            $this->respondError($e->getMessage(), '#quan-ly-vai');
        }
    }

    /**
     * Xử lý cập nhật mẫu vải (POST ?action=updateFabric)
     */
    public function updateFabric(): void
    {
        try {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new RuntimeException('Phương thức truy cập không hợp lệ (Yêu cầu POST).');
            }

            $maBienThe = (int) ($_POST['ma_bien_the'] ?? $_GET['id'] ?? 0);
            if ($maBienThe <= 0) {
                throw new InvalidArgumentException('Thiếu mã định danh mẫu vải (MaBienThe) cần cập nhật.');
            }

            $payload = [
                'ma_sku'         => $_POST['ma_sku'] ?? null,
                'ten_sp'         => $_POST['ten_sp'] ?? null,
                'kho_vai'        => $_POST['kho_vai'] ?? null,
                'dinh_luong_gsm' => $_POST['dinh_luong_gsm'] ?? null,
                'mau_sac'        => $_POST['mau_sac'] ?? null,
                'ma_mau_hex'     => $_POST['ma_mau_hex'] ?? null,
                'don_gia'        => $_POST['don_gia'] ?? null,
                'so_luong_ton'   => $_POST['so_luong_ton'] ?? null,
                'trang_thai_web' => $_POST['trang_thai_web'] ?? null,
                'hinh_anh_macro' => $_POST['hinh_anh_macro'] ?? null
            ];

            if (!empty($_FILES['macro_file']['name']) && $_FILES['macro_file']['error'] === UPLOAD_ERR_OK) {
                $uploadDir = $this->projectRoot . '/frontend/public/uploads/fabrics/';
                if (!is_dir($uploadDir)) {
                    mkdir($uploadDir, 0775, true);
                }
                $safeFileName = time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '_', basename((string) $_FILES['macro_file']['name']));
                if (move_uploaded_file((string) $_FILES['macro_file']['tmp_name'], $uploadDir . $safeFileName)) {
                    $payload['hinh_anh_macro'] = '/frontend/public/uploads/fabrics/' . $safeFileName;
                }
            }

            // Loại bỏ các phần tử null để giữ nguyên dữ liệu cũ nếu không truyền lên
            $filteredPayload = array_filter($payload, static fn($val) => $val !== null);

            $this->productModel->updateFabric($maBienThe, $filteredPayload);

            $this->respondSuccess(
                sprintf('Đã cập nhật thông số mẫu vải #%d thành công!', $maBienThe),
                '#quan-ly-vai',
                ['ma_bien_the' => $maBienThe]
            );
        } catch (Throwable $e) {
            $this->respondError($e->getMessage(), '#quan-ly-vai');
        }
    }

    /**
     * Xử lý xóa mẫu vải (POST/GET ?action=deleteFabric)
     */
    public function deleteFabric(): void
    {
        try {
            $maBienThe = (int) ($_POST['ma_bien_the'] ?? $_GET['id'] ?? 0);
            if ($maBienThe <= 0) {
                throw new InvalidArgumentException('Không xác định được mẫu vải cần xóa.');
            }

            $this->productModel->deleteFabric($maBienThe);

            $this->respondSuccess(
                sprintf('Đã xóa mẫu vải #%d khỏi danh mục Web Store.', $maBienThe),
                '#quan-ly-vai',
                ['ma_bien_the' => $maBienThe]
            );
        } catch (Throwable $e) {
            $this->respondError($e->getMessage(), '#quan-ly-vai');
        }
    }

    /**
     * Xuất file .csv (UTF-8 BOM mở trực tiếp bằng Microsoft Excel không lỗi font tiếng Việt)
     * Chuẩn cấu trúc sales.order của Odoo ERP:
     * External ID, Order Reference, Customer, Phone, Order Date, Order Lines/Product SKU, Order Lines/Quantity (m), Total Amount
     */
    /** Approve a pending partner Lookbook post. */
    public function approveLookbook(): void
    {
        $this->processLookbookDecision('Đã duyệt');
    }

    /** Reject a pending partner Lookbook post. */
    public function rejectLookbook(): void
    {
        $this->processLookbookDecision('Từ chối');
    }

    private function processLookbookDecision(string $status): void
    {
        try {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new RuntimeException('Thao tác duyệt Lookbook cần dùng POST.');
            }
            $lookbookId = (int) ($_POST['ma_lookbook'] ?? 0);
            $reason = trim((string) ($_POST['ly_do_tu_choi'] ?? ''));
            $this->adminOperationsModel->updateLookbookStatus($lookbookId, $status, $reason);
            $message = $status === 'Đã duyệt'
                ? "Đã duyệt bài Lookbook #{$lookbookId} hiển thị lên Lookbook."
                : "Đã từ chối bài Lookbook #{$lookbookId} kèm lý do gửi tới thợ may.";
            $this->respondSuccess($message, '#admin-overview');
        } catch (Throwable $e) {
            $this->respondError($e->getMessage(), '#admin-overview');
        }
    }

    /** Approve a withdrawal and atomically update the wallet and ledger. */
    public function approveWithdrawal(): void
    {
        $this->processWithdrawalDecision(true);
    }

    /** Reject a withdrawal request. */
    public function rejectWithdrawal(): void
    {
        $this->processWithdrawalDecision(false);
    }

    public function prepareWithdrawalQr(): void
    {
        try {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new RuntimeException('Tạo mã QR cần dùng POST.');
            }
            $requestId = (int)($_POST['ma_yeu_cau'] ?? 0);
            $this->adminOperationsModel->prepareExistingWithdrawalTransfer($requestId);
            $this->respondSuccess("Đã tạo QR chuyển khoản cho yêu cầu #{$requestId}.", '#bang-cho-chuyen');
        } catch (Throwable $e) {
            $this->respondError($e->getMessage(), '#bang-cho-chuyen');
        }
    }

    /** Xác nhận đã chuyển khoản ngân hàng cho lệnh rút tiền thợ may (Demo / Đối soát thủ công). */
    public function confirmWithdrawalTransfer(): void
    {
        try {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new RuntimeException('Xác nhận chuyển khoản cần dùng POST.');
            }
            $requestId = (int) ($_POST['ma_yeu_cau'] ?? 0);
            $ref = $this->adminOperationsModel->confirmManualWithdrawalTransfer($requestId);
            $this->respondSuccess(
                "Đã xác nhận chuyển khoản hoàn tất cho lệnh #{$requestId} (Mã GD: {$ref}), tự động trừ ví Thợ may và lưu vào Sổ chuyển tiền!",
                '#lich-su-chuyen-tien'
            );
        } catch (Throwable $e) {
            $this->respondError($e->getMessage(), '#bang-cho-chuyen');
        }
    }

    /** Xuất báo cáo Thống kê hiệu suất & chi trả Thợ may ra CSV/Excel (UTF-8 BOM). */
    public function exportTailorReport(): void
    {
        try {
            $analytics = $this->productModel->getBusinessAnalytics();
            $tailors = $analytics['tailors'] ?? [];
            $fin = $analytics['financial'] ?? [];
            $fileName = 'BAO_CAO_THO_MAY_TIEMVAIONLINE_' . date('Ymd_His') . '.csv';

            if (ob_get_level() > 0) {
                ob_end_clean();
            }
            header('Content-Type: text/csv; charset=UTF-8');
            header('Content-Disposition: attachment; filename="' . $fileName . '"');
            header('Pragma: no-cache');
            header('Expires: 0');

            $out = fopen('php://output', 'wb');
            if ($out === false) {
                throw new RuntimeException('Không thể khởi tạo luồng xuất CSV.');
            }
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, [
                'Mã NV',
                'Họ tên Thợ may',
                'Tên Tiệm may',
                'Mã Affiliate',
                'SĐT',
                'Ngân hàng',
                'Mẫu Lookbook đã duyệt',
                'Đơn đặt may hoàn tất',
                'Tổng Hoa hồng Affiliate (VNĐ)',
                'Tổng Tiền công may (VNĐ)',
                'Tổng Thu nhập phát sinh (VNĐ)',
                'Tổng Đã rút tiền (VNĐ)',
                'Số dư ví còn lại (VNĐ)',
            ]);
            foreach ($tailors as $t) {
                $aff = (float) ($t['AffiliateCommissionTotal'] ?? 0);
                $may = (float) ($t['TailoringFeeTotal'] ?? 0);
                fputcsv($out, [
                    (int) $t['MaNV'],
                    (string) ($t['TenNV'] ?? ''),
                    (string) ($t['TenTiemMay'] ?? ''),
                    (string) ($t['AffiliateCode'] ?? ''),
                    (string) ($t['SDT'] ?? ''),
                    (string) ($t['NganHang'] ?? ''),
                    (int) ($t['ApprovedLookbooks'] ?? 0),
                    (int) ($t['CompletedTailoringOrders'] ?? 0),
                    (int) round($aff),
                    (int) round($may),
                    (int) round($aff + $may),
                    (int) round((float) ($t['TotalWithdrawn'] ?? 0)),
                    (int) round((float) ($t['CurrentBalance'] ?? 0)),
                ]);
            }
            fputcsv($out, []);
            fputcsv($out, [
                'TỔNG CỘNG',
                count($tailors) . ' đối tác Thợ may',
                '', '', '', '',
                (int) ($fin['approved_lookbooks'] ?? 0),
                '',
                (int) round((float) ($fin['total_affiliate_earned'] ?? 0)),
                (int) round((float) ($fin['total_tailoring_earned'] ?? 0)),
                (int) round((float) ($fin['total_affiliate_earned'] ?? 0) + (float) ($fin['total_tailoring_earned'] ?? 0)),
                (int) round((float) ($fin['total_withdrawn_bank'] ?? 0) + (float) ($fin['total_withdrawn_voucher'] ?? 0)),
                (int) round((float) ($fin['wallet_liability'] ?? 0)),
            ]);
            fputcsv($out, []);
            fputcsv($out, ['TÓM TẮT HOÀN TIỀN KHÁCH HÀNG', 'Số đơn', 'Tổng tiền (VNĐ)', 'Chuyển khoản VietQR (VNĐ)', 'Voucher Hoàn (VNĐ)', 'Đang chờ duyệt (VNĐ)']);
            fputcsv($out, [
                'Tổng Hoàn tiền (Hủy VietQR + Trả hàng lỗi)',
                (int) ($fin['total_refunded_count'] ?? 0),
                (int) round((float) ($fin['total_refunded_amount'] ?? 0)),
                (int) round((float) ($fin['total_refunded_bank'] ?? 0)),
                (int) round((float) ($fin['total_refunded_voucher'] ?? 0)),
                (int) round((float) ($fin['pending_refund_amount'] ?? 0)),
            ]);
            fputcsv($out, []);
            fputcsv($out, ['ĐỐI SOÁT VẬN CHUYỂN & CÔNG NỢ ĐVVC', 'Đơn giao xong', 'Đang giao', 'COD ĐVVC thu hộ (VNĐ)', 'Khách trả ship (VNĐ)', 'Cước ĐVVC (VNĐ)', 'Trợ giá sỉ 25% (VNĐ)', 'Đối soát ròng COD-Cước (VNĐ)']);
            foreach (($analytics['carriers'] ?? []) as $car) {
                fputcsv($out, [
                    (string) ($car['carrier_name'] ?? ''),
                    (int) ($car['completed_count'] ?? 0),
                    (int) ($car['in_transit_count'] ?? 0),
                    (int) round((float) ($car['cod_collected'] ?? 0)),
                    (int) round((float) ($car['customer_ship_paid'] ?? 0)),
                    (int) round((float) ($car['carrier_fee'] ?? 0)),
                    (int) round((float) ($car['wholesale_subsidy'] ?? 0)),
                    (int) round((float) ($car['net_settlement'] ?? 0)),
                ]);
            }
            fputcsv($out, [
                'TỔNG VẬN CHUYỂN ĐVVC',
                (int) ($fin['completed_orders'] ?? 0),
                '',
                (int) round((float) ($fin['cod_collected_by_carriers'] ?? 0)),
                (int) round((float) ($fin['shipping_collected'] ?? 0)),
                (int) round((float) ($fin['total_carrier_fee'] ?? 0)),
                (int) round((float) ($fin['wholesale_shipping_subsidy'] ?? 0)),
                (int) round((float) ($fin['carrier_net_settlement'] ?? 0)),
            ]);
            fclose($out);
            exit;
        } catch (Throwable $e) {
            $this->respondError('Lỗi xuất báo cáo Thợ may: ' . $e->getMessage(), '#thong-ke-tho-may');
        }
    }

    private function processWithdrawalDecision(bool $approved): void
    {
        try {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new RuntimeException('Thao tác xử lý rút tiền cần dùng POST.');
            }
            $requestId = (int) ($_POST['ma_yeu_cau'] ?? 0);
            if ($approved) {
                $this->adminOperationsModel->approveWithdrawal($requestId);
                $message = "Đã duyệt lệnh #{$requestId}. Nếu rút ngân hàng, mã VietQR đã sẵn sàng ở bảng QR cần chuyển ngay bên dưới; nếu đổi voucher vải, hệ thống đã tự xuất mã giảm giá (+10%).";
            } else {
                $reason = trim((string)($_POST['ly_do_tu_choi'] ?? ''));
                $this->adminOperationsModel->rejectWithdrawal($requestId, $reason);
                $message = "Đã từ chối lệnh rút tiền #{$requestId}.";
            }
            $this->respondSuccess($message, $approved ? '#bang-cho-chuyen' : '#quan-ly-rut-tien');
        } catch (Throwable $e) {
            $this->respondError($e->getMessage(), '#quan-ly-rut-tien');
        }
    }
    public function exportRevenue(): void
    {
        try {
            $filters = [
                'from_date'      => $_GET['from_date'] ?? $_POST['from_date'] ?? '',
                'to_date'        => $_GET['to_date'] ?? $_POST['to_date'] ?? '',
                'order_status'   => $_GET['order_status'] ?? $_POST['order_status'] ?? 'completed',
                'range'          => $_GET['range'] ?? $_POST['range'] ?? 'all',
                'order_type'     => $_GET['order_type'] ?? $_POST['order_type'] ?? 'all',
                'payment_method' => $_GET['payment_method'] ?? $_POST['payment_method'] ?? 'all',
                'q'              => $_GET['q'] ?? $_POST['q'] ?? '',
            ];

            $report = $this->productModel->getRevenueReport($filters);
            $orders = $report['orders'];
            $summary = $report['summary'];
            $dateStamp = date('Ymd_His');
            $fileName = "BAO_CAO_DOANH_THU_TIEMVAIONLINE_{$dateStamp}.csv";

            if (ob_get_level() > 0) {
                ob_end_clean();
            }

            header('Content-Type: text/csv; charset=UTF-8');
            header('Content-Disposition: attachment; filename="' . $fileName . '"');
            header('Pragma: no-cache');
            header('Expires: 0');

            $output = fopen('php://output', 'wb');
            if ($output === false) {
                throw new RuntimeException('Không thể khởi tạo luồng xuất file báo cáo.');
            }

            // UTF-8 BOM để Microsoft Excel mở hiển thị đúng tiếng Việt
            fwrite($output, "\xEF\xBB\xBF");

            $statusLabels = [
                'cho_thanh_toan'     => 'Chờ thanh toán',
                'da_thanh_toan'      => 'Đã thanh toán',
                'dang_xu_ly'         => 'Đang xử lý',
                'da_may_xong'        => 'Thợ đã may xong',
                'dang_dong_goi'      => 'Đang đóng gói',
                'da_van_chuyen'      => 'Đã bàn giao ĐVVC',
                'dang_giao'          => 'Đang giao',
                'cho_khach_xac_nhan' => 'ĐVVC đã giao · Chờ khách',
                'da_giao'            => 'Đã giao thành công',
                'hoan_tat'           => 'Hoàn tất',
                'da_huy'             => 'Đã hủy',
            ];
            $actorLabels = [
                'admin'      => 'Admin',
                'khach_hang' => 'Khách hàng',
                'tu_dong'    => 'Tự động',
            ];

            fputcsv($output, [
                'Số hóa đơn',
                'Mã đơn',
                'Ngày đặt',
                'Ngày hoàn tất',
                'Khách hàng',
                'Số điện thoại',
                'Loại đơn',
                'Phương thức thanh toán',
                'Trạng thái',
                'Chi tiết sản phẩm',
                'Tổng mét vải (m)',
                'Tiền hàng (VNĐ)',
                'Chiết khấu sỉ (VNĐ)',
                'Voucher (VNĐ)',
                'Phí vận chuyển (VNĐ)',
                'Doanh thu thực thu (VNĐ)',
                'Hoa hồng Affiliate (VNĐ)',
                'Xác nhận giao bởi',
                'Ghi chú',
            ]);

            foreach ($orders as $row) {
                $statusKey = (string) ($row['TrangThai'] ?? '');
                $actorKey = (string) ($row['XacNhanGiaoBoi'] ?? '');
                fputcsv($output, [
                    (string) ($row['SoHoaDon'] ?? ''),
                    (string) ($row['MaDon'] ?? ''),
                    (string) ($row['NgayTao'] ?? ''),
                    (string) ($row['NgayGiaoThanhCong'] ?? ''),
                    (string) ($row['TenKH'] ?? ''),
                    (string) ($row['SDT'] ?? ''),
                    (($row['LoaiDon'] ?? 'mua_vai') === 'dat_may') ? 'Đặt may thành phẩm' : 'Mua vải',
                    strtolower((string) ($row['PhuongThucThanhToan'] ?? '')) === 'cod' ? 'COD' : 'VietQR',
                    $statusLabels[$statusKey] ?? $statusKey,
                    (string) ($row['TomTatSanPham'] ?? ''),
                    number_format((float) ($row['TongMetVai'] ?? 0), 1, '.', ''),
                    (int) round((float) ($row['TongTienHang'] ?? 0)),
                    (int) round((float) ($row['ChietKhau'] ?? 0)),
                    (int) round((float) ($row['Voucher'] ?? 0)),
                    (int) round((float) ($row['PhiVanChuyen'] ?? 0)),
                    (int) round((float) ($row['TongThanhToan'] ?? 0)),
                    (int) round((float) ($row['HoaHongAffiliate'] ?? 0)),
                    $actorLabels[$actorKey] ?? '',
                    (string) ($row['GhiChu'] ?? ''),
                ]);
            }

            // Dòng tổng cộng cuối báo cáo
            fputcsv($output, []);
            fputcsv($output, [
                'TỔNG CỘNG',
                $summary['total_orders'] . ' đơn hàng',
                '',
                '',
                '',
                '',
                'Mua vải: ' . $summary['fabric_orders'] . ' | Đặt may: ' . $summary['tailoring_orders'],
                'VietQR: ' . number_format($summary['vietqr_revenue'], 0, ',', '.') . 'đ | COD: ' . number_format($summary['cod_revenue'], 0, ',', '.') . 'đ',
                '',
                '',
                number_format((float) $summary['total_meters'], 1, '.', ''),
                (int) round((float) $summary['gross_revenue']),
                (int) round((float) $summary['total_discount']),
                (int) round((float) $summary['total_voucher']),
                (int) round((float) $summary['total_shipping']),
                (int) round((float) $summary['net_revenue']),
                (int) round((float) $summary['commission_total']),
                '',
                '',
            ]);

            fclose($output);
            exit;
        } catch (Throwable $e) {
            $this->respondError('Lỗi khi xuất báo cáo doanh thu CSV: ' . $e->getMessage(), '#bao-cao-doanh-thu');
        }
    }

    /** Alias tương thích ngược cho action exportOdoo cũ -> chuyển sang xuất báo cáo doanh thu. */
    public function exportOdoo(): void
    {
        $this->exportRevenue();
    }

    /**
     * Xử lý tạo mã giảm giá Voucher mới (POST ?action=storeVoucher)
     */
    public function storeVoucher(): void
    {
        try {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new RuntimeException('Phương thức truy cập không hợp lệ (Yêu cầu POST).');
            }

            $payload = [
                'ma_code'            => $_POST['ma_code'] ?? '',
                'gia_tri'            => $_POST['gia_tri'] ?? 0,
                'loai_giam'          => $_POST['loai_giam'] ?? '%',
                'gioi_han_luot'      => $_POST['gioi_han_luot'] ?? 100,
                'han_su_dung'        => $_POST['han_su_dung'] ?? date('Y-m-d', strtotime('+30 days')),
                'don_toi_thieu'      => $_POST['don_toi_thieu'] ?? 0,
                'giam_toi_da'        => $_POST['giam_toi_da'] ?? 0,
                'gioi_han_moi_khach' => $_POST['gioi_han_moi_khach'] ?? 1,
                'ap_dung_loai_don'   => $_POST['ap_dung_loai_don'] ?? 'all',
                'ap_dung_san_pham'   => $_POST['ap_dung_san_pham'] ?? '',
                'ten_chuong_trinh'   => $_POST['ten_chuong_trinh'] ?? null,
                'mo_ta_dieu_kien'    => $_POST['mo_ta_dieu_kien'] ?? null,
            ];

            $voucherId = $this->productModel->createVoucher($payload);

            $this->respondSuccess(
                sprintf('Đã lưu & kích hoạt mã giảm giá %s thành công!', strtoupper(trim((string) $payload['ma_code']))),
                '#voucher-khuyen-mai',
                ['ma_voucher' => $voucherId]
            );
        } catch (Throwable $e) {
            $this->respondError($e->getMessage(), '#voucher-khuyen-mai');
        }
    }

    /** Bật/Tắt trạng thái mã giảm giá (POST ?action=toggleVoucher) */
    public function toggleVoucher(): void
    {
        try {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new RuntimeException('Yêu cầu phương thức POST.');
            }
            $id = (int) ($_POST['ma_voucher'] ?? $_GET['id'] ?? 0);
            $nextState = $this->productModel->toggleVoucher($id);
            $msg = $nextState === 1 ? "Đã kích hoạt lại mã Voucher #{$id}." : "Đã tạm ngưng mã Voucher #{$id}.";
            $this->respondSuccess($msg, '#voucher-khuyen-mai');
        } catch (Throwable $e) {
            $this->respondError($e->getMessage(), '#voucher-khuyen-mai');
        }
    }

    /** Xóa mã giảm giá (POST ?action=deleteVoucher) */
    public function deleteVoucher(): void
    {
        try {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new RuntimeException('Yêu cầu phương thức POST.');
            }
            $id = (int) ($_POST['ma_voucher'] ?? $_GET['id'] ?? 0);
            $this->productModel->deleteVoucher($id);
            $this->respondSuccess("Đã xóa mã Voucher #{$id} khỏi hệ thống.", '#voucher-khuyen-mai');
        } catch (Throwable $e) {
            $this->respondError($e->getMessage(), '#voucher-khuyen-mai');
        }
    }

    /**
     * Xử lý kiểm duyệt đánh giá khách hàng (POST/GET ?action=moderateReview)
     * Hỗ trợ 4 thao tác: approve (Duyệt hiển thị), hide (Ẩn đánh giá), delete (Xóa vĩnh viễn), pin (Ghim lên đầu)
     */
    public function moderateReview(): void
    {
        try {
            $maDanhGia = (int) ($_POST['ma_danh_gia'] ?? $_GET['id'] ?? 0);
            $modAction = trim((string) ($_POST['mod_action'] ?? $_GET['mod_action'] ?? ''));

            if ($maDanhGia <= 0 || $modAction === '') {
                throw new InvalidArgumentException('Thiếu thông tin mã đánh giá hoặc hành động kiểm duyệt.');
            }

            $this->productModel->moderateReview($maDanhGia, $modAction);

            $messages = [
                'approve' => 'Đã duyệt hiển thị đánh giá #' . $maDanhGia . ' lên trang sản phẩm.',
                'hide'    => 'Đã ẩn đánh giá #' . $maDanhGia . ' khỏi trang Web.',
                'delete'  => 'Đã xóa vĩnh viễn đánh giá vi phạm #' . $maDanhGia . ' khỏi cơ sở dữ liệu.',
                'pin'     => 'Đã cập nhật trạng thái ghim đánh giá #' . $maDanhGia . ' lên đầu.'
            ];

            $message = $messages[$modAction] ?? 'Đã cập nhật trạng thái đánh giá thành công.';

            $this->respondSuccess(
                $message,
                '#kiem-duyet-danh-gia',
                ['ma_danh_gia' => $maDanhGia, 'mod_action' => $modAction]
            );
        } catch (Throwable $e) {
            $this->respondError($e->getMessage(), '#kiem-duyet-danh-gia');
        }
    }

    /* =====================================================================
       CÁC HÀM HỖ TRỢ PHẢN HỒI HTTP / JSON / REDIRECT
       ===================================================================== */

    /** Chuẩn hóa tên trang / anchor Admin về đúng 1 trong 9 trang chức năng riêng biệt. */
    private function resolveAdminPage(string $raw): string
    {
        $key = strtolower(ltrim(trim($raw), '#'));
        $map = [
            'admin-overview'       => 'admin-overview',
            'tong-quan'            => 'admin-overview',
            'bang-lookbook'        => 'admin-overview',
            'don-hang-online'      => 'don-hang-online',
            'khieu-nai-tra-hang'   => 'khieu-nai-tra-hang',
            'quan-ly-dvvc'         => 'quan-ly-dvvc',
            'doi-soat-dvvc'        => 'quan-ly-dvvc',
            'bao-cao-doanh-thu'    => 'bao-cao-doanh-thu',
            'dong-bo-odoo'         => 'bao-cao-doanh-thu',
            'thong-ke-tho-may'     => 'thong-ke-tho-may',
            'quan-ly-rut-tien'     => 'quan-ly-rut-tien',
            'bang-rut-tien'        => 'quan-ly-rut-tien',
            'bang-cho-chuyen'      => 'quan-ly-rut-tien',
            'lich-su-rut-tien'     => 'quan-ly-rut-tien',
            'lich-su-chuyen-tien'  => 'quan-ly-rut-tien',
            'quan-ly-vai'          => 'quan-ly-vai',
            'voucher-khuyen-mai'   => 'voucher-khuyen-mai',
            'duyet-affiliate'      => 'duyet-affiliate',
        ];
        return $map[$key] ?? 'admin-overview';
    }

    /**
     * Lấy đường dẫn script điều hướng hiện tại (hỗ trợ cả chạy từ gốc hoặc từ backend/public)
     */
    private function getRedirectScript(string $anchor = ''): string
    {
        $scriptName = (string) ($_SERVER['SCRIPT_NAME'] ?? 'index.php');
        $base = $scriptName !== '' ? $scriptName : 'index.php';
        $url = $base . '?module=admin';
        if ($anchor !== '') {
            $section = $this->resolveAdminPage($anchor);
            $url .= '&section=' . rawurlencode($section);
        }
        $reqAcct = trim((string) ($_POST['_as'] ?? $_GET['_as'] ?? ''));
        if ($reqAcct !== '' && preg_match('/^(tk|kh)_[0-9]+$/', $reqAcct)) {
            $url .= '&_as=' . rawurlencode($reqAcct);
        }
        return $url;
    }

    /**
     * Kiểm tra request có phải là AJAX / Fetch JSON hay không
     */
    private function isAjaxRequest(): bool
    {
        $requestedWith = strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? ''));
        $accept = strtolower((string) ($_SERVER['HTTP_ACCEPT'] ?? ''));
        return $requestedWith === 'xmlhttprequest' || strpos($accept, 'application/json') !== false;
    }

    /**
     * Trả kết quả thành công (JSON cho AJAX hoặc Redirect kèm Flash Session cho Form)
     *
     * @param string $message
     * @param string $anchor
     * @param array<string, mixed> $extraData
     */
    private function respondSuccess(string $message, string $anchor = '', array $extraData = []): void
    {
        if ($this->isAjaxRequest()) {
            header('Content-Type: application/json; charset=UTF-8');
            echo json_encode(array_merge([
                'success' => true,
                'message' => $message
            ], $extraData), JSON_UNESCAPED_UNICODE);
            exit;
        }

        $_SESSION['flash_success'] = $message;
        header('Location: ' . $this->getRedirectScript($anchor) . $anchor);
        exit;
    }

    /**
     * Trả kết quả lỗi (JSON cho AJAX hoặc Redirect kèm Flash Error cho Form)
     *
     * @param string $errorMessage
     * @param string $anchor
     */
    private function respondError(string $errorMessage, string $anchor = ''): void
    {
        if ($this->isAjaxRequest()) {
            http_response_code(400);
            header('Content-Type: application/json; charset=UTF-8');
            echo json_encode([
                'success' => false,
                'message' => $errorMessage
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $_SESSION['flash_error'] = $errorMessage;
        header('Location: ' . $this->getRedirectScript($anchor) . $anchor);
        exit;
    }

    /**
     * Hiển thị thông báo lỗi hệ thống thân thiện nếu kết nối DB gặp sự cố
     */
    private function handleError(string $message): void
    {
        http_response_code(500);
        echo '<!DOCTYPE html><html lang="vi"><head><meta charset="utf-8"><title>Lỗi Hệ Thống - Tiệm Vải Online</title>';
        echo '<script src="https://cdn.tailwindcss.com"></script></head>';
        echo '<body class="bg-slate-50 min-h-screen flex items-center justify-center p-6">';
        echo '<div class="max-w-lg w-full bg-white border border-rose-200 rounded-xl p-6 shadow-sm space-y-4">';
        echo '<div class="flex items-center space-x-3 text-rose-600 font-bold text-lg">';
        echo '<span>Cảnh báo Kết nối Hệ thống</span></div>';
        echo '<p class="text-sm text-slate-600 leading-relaxed">' . htmlspecialchars($message) . '</p>';
        echo '<div class="text-xs text-slate-500 bg-slate-50 p-3 rounded-lg border border-slate-200">';
        echo 'Hãy đảm bảo dịch vụ MySQL trong XAMPP đang chạy và bạn đã nạp file <code>backend/database/migrations/schema_mysql.sql</code>.';
        echo '</div>';
        echo '<a href="' . htmlspecialchars($this->getRedirectScript()) . '" class="inline-block px-4 py-2 bg-slate-900 text-white text-xs font-semibold rounded-lg">Thử tải lại trang</a>';
        echo '</div></body></html>';
        exit;
    }
}

