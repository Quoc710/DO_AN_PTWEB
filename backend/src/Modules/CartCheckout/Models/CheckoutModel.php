<?php
declare(strict_types=1);

namespace App\Modules\CartCheckout\Models;

use InvalidArgumentException;
use PDO;
use Throwable;

/**
 * Model đơn hàng online cho module Giỏ hàng & Thanh toán.
 * Tự tạo bảng nếu chưa có để chạy được trên volume MySQL cũ.
 */
class CheckoutModel
{
    private const CODE_ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    private const SHIPPING_OPTIONS = [
        'economy' => ['label' => 'Tiết kiệm', 'base' => 12000, 'perKm' => 800, 'minimum' => 15000],
        'standard' => ['label' => 'Tiêu chuẩn', 'base' => 20000, 'perKm' => 1200, 'minimum' => 25000],
    ];

    private PDO $db;

    public function __construct()
    {
        $this->db = \Database::getConnection();
        $this->ensureSchema();
        $this->ensureVoucherColumns();
        $this->ensureShippingColumn();
        $this->ensureDeliveryColumns();
        $this->ensureTailoringColumns();
        $this->ensureWorkflowAndInvoiceSchema();
        $this->ensureCustomerAddressColumns();
    }

    private function ensureWorkflowAndInvoiceSchema(): void
    {
        try {
            foreach ([
                'NgayGiaoDuKien'     => 'DATE NULL',
                'NgayGiaoDuKienText' => 'VARCHAR(80) NULL',
                'NgayNhanTuThoMay'   => 'DATETIME NULL',
                'NgayDongGoi'        => 'DATETIME NULL',
                'NgayBanGiaoVC'      => 'DATETIME NULL',
                'DonViVanChuyen'     => 'VARCHAR(50) NULL',
                'MaVanDon'           => 'VARCHAR(60) NULL',
                'NgayShipperGiao'    => 'DATETIME NULL',
                'AnhGiaoHang'        => 'VARCHAR(500) NULL',
                'GhiChuShipper'      => 'VARCHAR(255) NULL',
                'SoHoaDon'           => 'VARCHAR(32) NULL',
                'NgayXuatHoaDon'     => 'DATETIME NULL',
                'IdempotencyKey'     => 'VARCHAR(80) NULL',
                'TonKhoDaTru'        => 'TINYINT(1) NOT NULL DEFAULT 0',
            ] as $column => $definition) {
                if (!$this->hasColumn('DON_HANG_ONLINE', $column)) {
                    $this->db->exec("ALTER TABLE DON_HANG_ONLINE ADD COLUMN {$column} {$definition}");
                }
            }

            try {
                $idx = $this->db->query("SHOW INDEX FROM DON_HANG_ONLINE WHERE Key_name = 'uq_dhonline_idempotency'")->fetch(PDO::FETCH_ASSOC);
                if (!$idx) {
                    $this->db->exec('ALTER TABLE DON_HANG_ONLINE ADD UNIQUE KEY uq_dhonline_idempotency (IdempotencyKey)');
                }
            } catch (Throwable $ignored) {}

            $this->db->exec(
                "CREATE TABLE IF NOT EXISTS LICH_SU_VAN_DON (
                    MaSuKien INT AUTO_INCREMENT PRIMARY KEY,
                    MaDon VARCHAR(20) NOT NULL,
                    MaVanDon VARCHAR(60) NULL,
                    DonViVanChuyen VARCHAR(50) NULL,
                    MaTrangThai VARCHAR(40) NOT NULL,
                    MoTa VARCHAR(255) NOT NULL,
                    ViTri VARCHAR(160) NULL,
                    AnhBangChung VARCHAR(500) NULL,
                    ThoiGian DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    INDEX idx_lsvd_madon (MaDon),
                    INDEX idx_lsvd_mavandon (MaVanDon),
                    CONSTRAINT FK_LSVD_DONHANG FOREIGN KEY (MaDon) REFERENCES DON_HANG_ONLINE(MaDon) ON DELETE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
            );

            foreach ([
                'DonToiThieu'      => 'DECIMAL(18,2) NOT NULL DEFAULT 0',
                'GiamToiDa'        => 'DECIMAL(18,2) NOT NULL DEFAULT 0',
                'GioiHanMoiKhach'  => 'INT NOT NULL DEFAULT 1',
                'ApDungLoaiDon'    => "VARCHAR(20) NOT NULL DEFAULT 'all'",
                'ApDungSanPham'    => 'VARCHAR(255) NULL DEFAULT NULL',
            ] as $column => $definition) {
                if (!$this->hasColumn('VOUCHER', $column)) {
                    $this->db->exec("ALTER TABLE VOUCHER ADD COLUMN {$column} {$definition}");
                }
            }

            $this->db->exec(
                "CREATE TABLE IF NOT EXISTS LICH_SU_VOUCHER (
                    MaLS INT AUTO_INCREMENT PRIMARY KEY,
                    MaVoucher INT NOT NULL,
                    MaDon VARCHAR(20) NOT NULL UNIQUE,
                    MaKH INT NULL,
                    SDT VARCHAR(20) NULL,
                    NgayDung DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    INDEX idx_lsv_voucher_kh (MaVoucher, MaKH),
                    INDEX idx_lsv_voucher_sdt (MaVoucher, SDT)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
            );

            $this->db->exec(
                "CREATE TABLE IF NOT EXISTS HOA_DON_BAN_HANG (
                    MaHoaDon INT AUTO_INCREMENT PRIMARY KEY,
                    SoHoaDon VARCHAR(32) NOT NULL UNIQUE,
                    MaDon VARCHAR(20) NOT NULL UNIQUE,
                    MaKH INT NULL,
                    TenKH VARCHAR(100) NOT NULL,
                    SDT VARCHAR(20) NOT NULL,
                    DiaChi VARCHAR(255) NOT NULL,
                    LoaiDon VARCHAR(20) NOT NULL DEFAULT 'mua_vai',
                    PhuongThucTT VARCHAR(20) NOT NULL DEFAULT 'vietqr',
                    TongTienHang DECIMAL(18,2) NOT NULL DEFAULT 0,
                    ChietKhau DECIMAL(18,2) NOT NULL DEFAULT 0,
                    Voucher DECIMAL(18,2) NOT NULL DEFAULT 0,
                    PhiVanChuyen DECIMAL(18,2) NOT NULL DEFAULT 0,
                    TongThanhToan DECIMAL(18,2) NOT NULL DEFAULT 0,
                    XacNhanBoi VARCHAR(20) NULL,
                    NgayXuatHoaDon DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    CONSTRAINT FK_HOADON_DONHANG FOREIGN KEY (MaDon) REFERENCES DON_HANG_ONLINE(MaDon) ON DELETE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
            );

            $this->db->exec(
                "CREATE TABLE IF NOT EXISTS YEU_CAU_TRA_HANG (
                    MaYeuCau INT AUTO_INCREMENT PRIMARY KEY,
                    MaDon VARCHAR(20) NOT NULL,
                    MaKH INT NULL,
                    LoaiYeuCau VARCHAR(20) NOT NULL DEFAULT 'hoan_tien',
                    LyDo VARCHAR(120) NOT NULL,
                    MoTaChiTiet TEXT NULL,
                    AnhBangChung VARCHAR(500) NULL,
                    HinhThucHoan VARCHAR(20) NOT NULL DEFAULT 'ngan_hang',
                    NganHangNhan VARCHAR(100) NULL,
                    SoTaiKhoanNhan VARCHAR(50) NULL,
                    TenChuTaiKhoanNhan VARCHAR(120) NULL,
                    SoTienHoan DECIMAL(18,2) NOT NULL DEFAULT 0,
                    TrangThai VARCHAR(30) NOT NULL DEFAULT 'cho_duyet',
                    NhapLaiKho TINYINT(1) NOT NULL DEFAULT 0,
                    SoMetNhapKho DECIMAL(10,2) NOT NULL DEFAULT 0,
                    MaVoucherHoan VARCHAR(50) NULL,
                    PhanHoiAdmin VARCHAR(500) NULL,
                    NgayTao DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    NgayXuLy DATETIME NULL,
                    INDEX idx_ycth_madon (MaDon),
                    INDEX idx_ycth_trangthai (TrangThai),
                    INDEX idx_ycth_makh (MaKH),
                    CONSTRAINT FK_YCTH_DONHANG FOREIGN KEY (MaDon) REFERENCES DON_HANG_ONLINE(MaDon) ON DELETE CASCADE
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
            );
        } catch (Throwable $ignored) {
            // Không làm gián đoạn nếu DB cũ không cho ALTER
        }
    }

    /** Tính ngày dự kiến giao tới khách hàng dựa trên phương thức giao, quãng đường và loại đơn. */
    private function estimateDeliveryWindow(string $shippingMethod, float $distanceKm, string $loaiDon): array
    {
        if ($shippingMethod === 'economy') {
            $minDays = $distanceKm <= 25 ? 2 : ($distanceKm <= 250 ? 3 : 4);
            $maxDays = $distanceKm <= 25 ? 3 : ($distanceKm <= 250 ? 5 : 6);
        } else {
            $minDays = $distanceKm <= 25 ? 1 : ($distanceKm <= 250 ? 2 : 3);
            $maxDays = $distanceKm <= 25 ? 2 : ($distanceKm <= 250 ? 3 : 4);
        }

        // Đơn đặt may thành phẩm cần thêm 3 ngày công may tại tiệm
        if ($loaiDon === 'dat_may') {
            $minDays += 3;
            $maxDays += 3;
        }

        $tz = new \DateTimeZone('Asia/Ho_Chi_Minh');
        $start = (new \DateTimeImmutable('now', $tz))->modify("+{$minDays} days");
        $end = (new \DateTimeImmutable('now', $tz))->modify("+{$maxDays} days");

        return [
            'date' => $end->format('Y-m-d'),
            'text' => $start->format('d/m') . ' – ' . $end->format('d/m/Y'),
        ];
    }

    private function ensureCustomerAddressColumns(): void
    {
        foreach ([
            'DiaChiMacDinh' => 'VARCHAR(500) NULL',
            'DiaChiViDo' => 'DECIMAL(10,7) NULL',
            'DiaChiKinhDo' => 'DECIMAL(10,7) NULL',
        ] as $column => $definition) {
            if (!$this->hasColumn('KHACH_HANG', $column)) {
                $this->db->exec("ALTER TABLE KHACH_HANG ADD COLUMN {$column} {$definition}");
            }
        }
    }

    private function ensureSchema(): void
    {
        $this->db->exec(
            "CREATE TABLE IF NOT EXISTS DON_HANG_ONLINE (
                MaDon VARCHAR(20) NOT NULL PRIMARY KEY,
                MaKH INT NULL,
                TenKH VARCHAR(100) NOT NULL,
                SDT VARCHAR(20) NOT NULL,
                Email VARCHAR(120) NULL,
                DiaChi VARCHAR(255) NOT NULL,
                GhiChu VARCHAR(255) NULL,
                TongTienHang DECIMAL(18,2) NOT NULL DEFAULT 0,
                ChietKhau DECIMAL(18,2) NOT NULL DEFAULT 0,
                Voucher DECIMAL(18,2) NOT NULL DEFAULT 0,
                MaVoucher INT NULL,
                MaCodeVoucher VARCHAR(50) NULL,
                PhiVanChuyen DECIMAL(18,2) NOT NULL DEFAULT 0,
                MaVanChuyen VARCHAR(30) NOT NULL DEFAULT 'standard',
                TongThanhToan DECIMAL(18,2) NOT NULL DEFAULT 0,
                PhuongThucThanhToan VARCHAR(20) NOT NULL DEFAULT 'vietqr',
                TrangThai VARCHAR(30) NOT NULL DEFAULT 'cho_thanh_toan',
                MaGiaoDichNH VARCHAR(120) NULL,
                NoiDungCK VARCHAR(120) NULL,
                NgayBatDauGiao DATETIME NULL,
                NgayGiaoThanhCong DATETIME NULL,
                XacNhanGiaoBoi VARCHAR(20) NULL,
                HoaHongDaCong TINYINT(1) NOT NULL DEFAULT 0,
                LoaiDon VARCHAR(20) NOT NULL DEFAULT 'mua_vai',
                MaThoMay INT NULL,
                MaLookBook INT NULL,
                SizeCode VARCHAR(10) NULL,
                NgayTao DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                NgayCapNhat DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_dhonline_trangthai (TrangThai),
                INDEX idx_dhonline_sdt (SDT)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );

        $this->db->exec(
            "CREATE TABLE IF NOT EXISTS CT_DON_HANG_ONLINE (
                MaCT INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
                MaDon VARCHAR(20) NOT NULL,
                MaVai VARCHAR(60) NULL,
                TenSP VARCHAR(255) NOT NULL,
                SoMet DECIMAL(10,2) NOT NULL,
                DonGia DECIMAL(18,2) NOT NULL,
                ChietKhau DECIMAL(18,2) NOT NULL DEFAULT 0,
                ThanhTien DECIMAL(18,2) NOT NULL,
                RefCode VARCHAR(60) NULL,
                HinhAnh TEXT NULL,
                DinhLuong VARCHAR(120) NULL,
                MauSac VARCHAR(120) NULL,
                KhoVai VARCHAR(120) NULL,
                LoaiHang VARCHAR(20) NOT NULL DEFAULT 'vai',
                SoLuong DECIMAL(10,2) NOT NULL DEFAULT 1,
                DonViTinh VARCHAR(20) NOT NULL DEFAULT 'm',
                SizeCode VARCHAR(10) NULL,
                MaBienThe INT NULL,
                MaLookBook INT NULL,
                CONSTRAINT FK_CTDHONLINE_DON FOREIGN KEY (MaDon)
                    REFERENCES DON_HANG_ONLINE(MaDon) ON DELETE CASCADE,
                CONSTRAINT CK_CTDHONLINE_SOMET CHECK (SoMet > 0),
                CONSTRAINT CK_CTDHONLINE_DONGIA CHECK (DonGia >= 0)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
    }

    /**
     * Bổ sung cột voucher cho bảng đã tồn tại trên volume MySQL cũ.
     */
    private function ensureVoucherColumns(): void
    {
        try {
            $columns = $this->db->query('SHOW COLUMNS FROM DON_HANG_ONLINE')
                ->fetchAll(PDO::FETCH_COLUMN);
            if (!in_array('MaVoucher', $columns, true)) {
                $this->db->exec('ALTER TABLE DON_HANG_ONLINE ADD COLUMN MaVoucher INT NULL AFTER Voucher');
            }
            if (!in_array('MaCodeVoucher', $columns, true)) {
                $this->db->exec('ALTER TABLE DON_HANG_ONLINE ADD COLUMN MaCodeVoucher VARCHAR(50) NULL AFTER MaVoucher');
            }
        } catch (Throwable $ignored) {
            // Không chặn luồng thanh toán nếu tài khoản DB không có quyền ALTER.
        }
    }

    private function ensureShippingColumn(): void
    {
        try {
            $columns = $this->db->query('SHOW COLUMNS FROM DON_HANG_ONLINE')
                ->fetchAll(PDO::FETCH_COLUMN);
            if (!in_array('MaVanChuyen', $columns, true)) {
                $this->db->exec("ALTER TABLE DON_HANG_ONLINE ADD COLUMN MaVanChuyen VARCHAR(30) NOT NULL DEFAULT 'standard' AFTER PhiVanChuyen");
            }
            $extraShipCols = [
                'PhiShipGoc'     => 'DECIMAL(18,2) NOT NULL DEFAULT 0 AFTER PhiVanChuyen',
                'TroGiaShipShop' => 'DECIMAL(18,2) NOT NULL DEFAULT 0 AFTER PhiShipGoc',
                'CuocDVVC'       => 'DECIMAL(18,2) NOT NULL DEFAULT 0 AFTER TroGiaShipShop',
                'PhiShipHoan'    => 'DECIMAL(18,2) NOT NULL DEFAULT 0 AFTER CuocDVVC',
                'MaDoiSoatDVVC'  => 'INT NULL AFTER PhiShipHoan',
            ];
            foreach ($extraShipCols as $col => $def) {
                if (!in_array($col, $columns, true)) {
                    $this->db->exec("ALTER TABLE DON_HANG_ONLINE ADD COLUMN {$col} {$def}");
                }
            }
            $this->db->exec(
                "CREATE TABLE IF NOT EXISTS DOI_SOAT_DVVC (
                    MaDoiSoat INT AUTO_INCREMENT PRIMARY KEY,
                    DonViVanChuyen VARCHAR(80) NOT NULL,
                    SoDonHoanTat INT NOT NULL DEFAULT 0,
                    SoDonHoanTra INT NOT NULL DEFAULT 0,
                    TongCODThuHo DECIMAL(18,2) NOT NULL DEFAULT 0,
                    TongCuocChieuDi DECIMAL(18,2) NOT NULL DEFAULT 0,
                    TongCuocHoanTra DECIMAL(18,2) NOT NULL DEFAULT 0,
                    TongCuocDVVC DECIMAL(18,2) NOT NULL DEFAULT 0,
                    SoTienRong DECIMAL(18,2) NOT NULL DEFAULT 0,
                    ChieuThanhToan VARCHAR(30) NOT NULL DEFAULT 'dvvc_tra_shop',
                    MaGiaoDich VARCHAR(80) NULL,
                    GhiChu VARCHAR(500) NULL,
                    TrangThai VARCHAR(30) NOT NULL DEFAULT 'da_chot',
                    NgayChot DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    INDEX idx_dsdvvc_carrier (DonViVanChuyen, NgayChot)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
            );
        } catch (Throwable $ignored) {
            // Giữ luồng thanh toán chạy được trên DB cũ nếu không có quyền ALTER.
        }
    }

    /** Thông tin tài khoản thanh toán công nợ của các hãng ĐVVC (dùng tạo mã VietQR trả nợ). */
    public static function getCarrierBankInfo(string $carrierName): array
    {
        if (stripos($carrierName, 'GHTK') !== false || stripos($carrierName, 'Tiết Kiệm') !== false) {
            return ['bank' => 'Techcombank', 'bankCode' => 'TCB', 'account' => '1903002233', 'holder' => 'CTY CP GIAO HANG TIET KIEM'];
        }
        if (stripos($carrierName, 'Viettel') !== false) {
            return ['bank' => 'MB Bank', 'bankCode' => 'MB', 'account' => '000011223344', 'holder' => 'TONG CONG TY BUU CHINH VIETTEL'];
        }
        if (stripos($carrierName, 'J&T') !== false) {
            return ['bank' => 'ACB', 'bankCode' => 'ACB', 'account' => '8899001122', 'holder' => 'CTY TNHH CHUYEN PHAT NHANH J&T'];
        }
        return ['bank' => 'Vietcombank', 'bankCode' => 'VCB', 'account' => '1049001122', 'holder' => 'CTY CP DICH VU GIAO HANG NHANH'];
    }

    /** Tài khoản cổng đối soát tập trung khi thanh toán gộp nhiều ĐVVC cùng lúc (1 lượt). */
    public static function getBatchClearingBankInfo(): array
    {
        return [
            'bank'     => 'Vietcombank',
            'bankCode' => 'VCB',
            'account'  => '1049888999',
            'holder'   => 'CONG DOI SOAT TIEM VAI ONLINE',
        ];
    }

    /** Tên rút gọn của hãng ĐVVC để ghép nhãn đợt chốt gộp. */
    public static function shortCarrierLabel(string $carrierName): string
    {
        if (stripos($carrierName, 'GHN') !== false || stripos($carrierName, 'Nhanh') !== false) {
            return 'GHN';
        }
        if (stripos($carrierName, 'GHTK') !== false || stripos($carrierName, 'Tiết Kiệm') !== false) {
            return 'GHTK';
        }
        if (stripos($carrierName, 'Viettel') !== false) {
            return 'VTP';
        }
        if (stripos($carrierName, 'J&T') !== false) {
            return 'J&T';
        }
        return $carrierName;
    }

    /** Hệ số cước theo từng ĐVVC thực tế (so với cước gốc theo khoảng cách). */
    public static function getCarrierRateMultiplier(string $carrierName): float
    {
        if (stripos($carrierName, 'GHTK') !== false || stripos($carrierName, 'Tiết Kiệm') !== false) {
            return 0.92; // Rẻ hơn ~8%
        }
        if (stripos($carrierName, 'J&T') !== false) {
            return 0.95; // Rẻ hơn ~5%
        }
        if (stripos($carrierName, 'Viettel') !== false) {
            return 1.05; // Nhỉnh hơn 5%, phủ sóng toàn quốc
        }
        return 1.00; // GHN / Chuẩn 100%
    }

    private function ensureDeliveryColumns(): void
    {
        try {
            $columns = $this->db->query('SHOW COLUMNS FROM DON_HANG_ONLINE')
                ->fetchAll(PDO::FETCH_COLUMN);
            $definitions = [
                'NgayBatDauGiao' => 'DATETIME NULL',
                'NgayGiaoThanhCong' => 'DATETIME NULL',
                'XacNhanGiaoBoi' => 'VARCHAR(20) NULL',
                'LyDoHuy' => 'VARCHAR(500) NULL',
                'NgayHuy' => 'DATETIME NULL',
            ];
            foreach ($definitions as $column => $definition) {
                if (!in_array($column, $columns, true)) {
                    $this->db->exec("ALTER TABLE DON_HANG_ONLINE ADD COLUMN {$column} {$definition}");
                }
            }
        } catch (Throwable $ignored) {
            // Không làm hỏng luồng cửa hàng khi DB cũ không cho phép cập nhật schema.
        }
    }

    private function ensureTailoringColumns(): void
    {
        foreach ([
            'LoaiDon' => "VARCHAR(20) NOT NULL DEFAULT 'mua_vai'",
            'MaThoMay' => 'INT NULL',
            'MaLookBook' => 'INT NULL',
            'SizeCode' => 'VARCHAR(10) NULL',
        ] as $column => $definition) {
            if (!$this->hasColumn('DON_HANG_ONLINE', $column)) {
                $this->db->exec("ALTER TABLE DON_HANG_ONLINE ADD COLUMN {$column} {$definition}");
            }
        }
        foreach ([
            'LoaiHang' => "VARCHAR(20) NOT NULL DEFAULT 'vai'",
            'SoLuong' => 'DECIMAL(10,2) NOT NULL DEFAULT 1',
            'DonViTinh' => "VARCHAR(20) NOT NULL DEFAULT 'm'",
            'SizeCode' => 'VARCHAR(10) NULL',
            'MaBienThe' => 'INT NULL',
            'MaLookBook' => 'INT NULL',
        ] as $column => $definition) {
            if (!$this->hasColumn('CT_DON_HANG_ONLINE', $column)) {
                $this->db->exec("ALTER TABLE CT_DON_HANG_ONLINE ADD COLUMN {$column} {$definition}");
            }
        }
    }

    private function hasColumn(string $table, string $column): bool
    {
        $stmt = $this->db->prepare('SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :tableName AND COLUMN_NAME = :columnName LIMIT 1');
        $stmt->execute([':tableName' => $table, ':columnName' => $column]);
        return (bool)$stmt->fetchColumn();
    }

    /**
     * @return array{MaDon:string,TongTienHang:float,ChietKhau:float,Voucher:float,PhiVanChuyen:float,TongThanhToan:float,PhuongThucThanhToan:string,TrangThai:string,NgayTao:string}
     */
    public function createOrder(array $customer, array $items, string $method, string $voucherCode = '', string $shippingMethod = 'standard', array $orderMeta = []): array
    {
        // Tự động hủy & hoàn tồn kho các đơn VietQR quá hạn thanh toán 15 phút trước khi kiểm tra tồn kho
        $this->releaseExpiredUnpaidOrders(15);

        $tenKH = trim((string) ($customer['tenKH'] ?? $customer['TenKH'] ?? ''));
        $sdt = trim((string) ($customer['sdt'] ?? $customer['SDT'] ?? ''));
        $diaChi = trim((string) ($customer['diaChi'] ?? $customer['DiaChi'] ?? ''));
        $email = trim((string) ($customer['email'] ?? $customer['Email'] ?? ''));
        $ghiChu = trim((string) ($customer['ghiChu'] ?? $customer['GhiChu'] ?? ''));
        $maKH = (int) ($customer['maKH'] ?? $customer['MaKH'] ?? 0);

        if ($tenKH === '' || mb_strlen($tenKH) < 2) {
            throw new InvalidArgumentException('Vui lòng nhập họ tên người nhận.');
        }
        if (!preg_match('/^[0-9+().\-\s]{8,20}$/', $sdt)) {
            throw new InvalidArgumentException('Số điện thoại chưa hợp lệ.');
        }
        if (mb_strlen($diaChi) < 8) {
            throw new InvalidArgumentException('Vui lòng nhập địa chỉ nhận hàng chi tiết.');
        }

        $method = strtolower(trim($method));
        if ($method !== 'vietqr') {
            throw new InvalidArgumentException('Hiện cửa hàng chỉ hỗ trợ thanh toán trước qua chuyển khoản VietQR (không áp dụng COD).');
        }

        if (($orderMeta['loaiDon'] ?? 'mua_vai') === 'dat_may') {
            if ($maKH <= 0) throw new InvalidArgumentException('Đăng nhập tài khoản khách hàng để đặt may thành phẩm.');
            if ($method !== 'vietqr') throw new InvalidArgumentException('Đơn đặt may cần thanh toán VietQR trước khi thợ bắt đầu làm.');
            $tailoringItems = is_array($orderMeta['tailoringItems'] ?? null) ? $orderMeta['tailoringItems'] : [];
            if ($tailoringItems === [] && !empty($orderMeta['maLookBook'])) {
                $tailoringItems[] = [
                    'lookbookId' => $orderMeta['maLookBook'],
                    'sizeCode' => $orderMeta['sizeCode'] ?? '',
                    'garmentQuantity' => $orderMeta['quantity'] ?? 1,
                ];
            }
            if ($tailoringItems === []) throw new InvalidArgumentException('Giỏ chưa có mẫu may thành phẩm hợp lệ.');

            $fabricItems = array_values(array_filter($items, static function ($item): bool {
                return is_array($item) && ($item['orderType'] ?? '') !== 'dat_may' && ($item['loaiHang'] ?? '') !== 'dat_may';
            }));
            $tailoringLines = [];
            $assignedTailor = 0;
            foreach ($tailoringItems as $tailoringItem) {
                if (!is_array($tailoringItem)) continue;
                $lineMeta = [
                    'maLookBook' => (int)($tailoringItem['lookbookId'] ?? 0),
                    'sizeCode' => (string)($tailoringItem['sizeCode'] ?? ''),
                    'quantity' => (int)($tailoringItem['garmentQuantity'] ?? 1),
                    'refCode' => (string)($tailoringItem['refCode'] ?? ''),
                ];
                $lines = $this->buildTailoringLines($lineMeta, $maKH);
                if ($assignedTailor > 0 && $assignedTailor !== (int)$lineMeta['maThoMay']) {
                    throw new InvalidArgumentException('Mỗi đơn may chỉ nhận mẫu từ cùng một tiệm. Hãy thanh toán mẫu của tiệm khác thành đơn riêng.');
                }
                $assignedTailor = (int)$lineMeta['maThoMay'];
                $orderMeta['maThoMay'] = $assignedTailor;
                if (empty($orderMeta['maLookBook'])) {
                    foreach (['maLookBook', 'sizeCode', 'quantity'] as $key) $orderMeta[$key] = $lineMeta[$key];
                }
                $tailoringLines = array_merge($tailoringLines, $lines);
            }
            $items = array_merge($fabricItems, $tailoringLines);
        }
        $normalized = $this->normalizeItems($items);

        $tongHang = 0.0;
        $chietKhau = 0.0;
        foreach ($normalized as $item) {
            $tongHang += $item['thanhTien'] + $item['chietKhau'];
            $chietKhau += $item['chietKhau'];
        }
        $tongHang = round($tongHang, 2);
        $chietKhau = round($chietKhau, 2);

        $subtotal = round(max(0, $tongHang - $chietKhau), 2);
        $loaiDonVal = ($orderMeta['loaiDon'] ?? 'mua_vai') === 'dat_may' ? 'dat_may' : 'mua_vai';
        $voucherAmount = 0.0;
        $voucherId = null;
        $voucherCodeStored = null;
        $voucherCode = strtoupper(trim($voucherCode));
        $idempotencyKey = mb_substr(trim((string) ($orderMeta['idempotencyKey'] ?? '')), 0, 80);
        if ($idempotencyKey !== '') {
            $existingByKey = $this->findOrderCodeByIdempotencyKey($idempotencyKey);
            if ($existingByKey !== null) {
                $existingOrder = $this->getOrder($existingByKey);
                if ($existingOrder) {
                    return $existingOrder;
                }
            }
        }

        $voucherContext = [
            'loaiDon' => $loaiDonVal,
            'maKH'    => $maKH > 0 ? $maKH : null,
            'sdt'     => $sdt,
            'items'   => $normalized,
        ];
        if ($voucherCode !== '') {
            $voucher = $this->validateVoucher($voucherCode, $subtotal, $voucherContext);
            $voucherAmount = (float) $voucher['discount'];
            $voucherId = (int) $voucher['maVoucher'];
            $voucherCodeStored = (string) $voucher['maCode'];
        }

        if (!isset(self::SHIPPING_OPTIONS[$shippingMethod])) {
            $shippingMethod = 'standard';
        }
        $distanceKm = filter_var($orderMeta['shippingDistanceKm'] ?? null, FILTER_VALIDATE_FLOAT);
        if ($distanceKm === false || $distanceKm < 0 || $distanceKm > 2000) {
            // Fallback khoảng cách tiêu chuẩn khi bản đồ không định vị được địa chỉ ngắn
            $distanceKm = 12.0;
        }
        $totalFabricMeters = 0.0;
        foreach ($normalized as $item) {
            if (($item['loaiHang'] ?? 'vai') === 'vai') {
                $totalFabricMeters += (float) ($item['soMet'] ?? 0);
            }
        }
        $shipping = self::SHIPPING_OPTIONS[$shippingMethod];
        $baseShippingFee = (float) (ceil(max($shipping['minimum'], $shipping['base'] + $distanceKm * $shipping['perKm']) / 1000) * 1000);
        // Đơn sỉ từ 15m vải được giảm 25% phí vận chuyển (Shop trợ giá 25%, không miễn phí hoàn toàn)
        $phiVanChuyen = $totalFabricMeters >= 15.0
            ? (float) round($baseShippingFee * 0.75, 0)
            : $baseShippingFee;
        $troGiaShipShop = max(0.0, round($baseShippingFee - $phiVanChuyen, 0));
        $cuocDVVC = $baseShippingFee;
        $tongThanhToan = round(max(0, $subtotal - $voucherAmount + $phiVanChuyen), 2);

        $code = $this->generateCode();
        $deliveryEst = $this->estimateDeliveryWindow($shippingMethod, (float) $distanceKm, $loaiDonVal);

        $maxAttempts = 3;
        for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
            $this->db->beginTransaction();
            try {
                // 1. Chống gửi trùng (double-click / network retry) bằng Idempotency-Key
                if ($idempotencyKey !== '') {
                    $existingCode = $this->findOrderCodeByIdempotencyKey($idempotencyKey, true);
                    if ($existingCode !== null) {
                        $this->db->commit();
                        return $this->getOrder($existingCode) ?? [];
                    }
                }

                // 2. Xử lý Race Condition tồn kho vải: Khóa hàng BIEN_THE_SP & CUON_VAI theo thứ tự ID tăng dần (tránh Deadlock) rồi trừ kho nguyên tử
                $this->lockAndDeductInventory($normalized, $maKH);

                // 3. Xử lý Race Condition Voucher: Khóa dòng VOUCHER (FOR UPDATE) & kiểm tra lại lượt dùng cuối cùng trong Transaction
                if ($voucherId !== null && $voucherId > 0) {
                    $lockedVoucher = $this->lockAndRevalidateVoucher($voucherId, $voucherCode, $subtotal, $voucherContext);
                    $voucherAmount = (float) $lockedVoucher['discount'];
                    $tongThanhToan = round(max(0, $subtotal - $voucherAmount + $phiVanChuyen), 2);
                }

                $stmt = $this->db->prepare(
                    'INSERT INTO DON_HANG_ONLINE
                        (MaDon, MaKH, TenKH, SDT, Email, DiaChi, GhiChu, TongTienHang, ChietKhau, Voucher,
                         MaVoucher, MaCodeVoucher, PhiVanChuyen, PhiShipGoc, TroGiaShipShop, CuocDVVC, MaVanChuyen, TongThanhToan, PhuongThucThanhToan, TrangThai, NoiDungCK, LoaiDon, MaThoMay, MaLookBook, SizeCode, NgayGiaoDuKien, NgayGiaoDuKienText, IdempotencyKey, TonKhoDaTru)
                     VALUES
                        (:maDon, :maKH, :tenKH, :sdt, :email, :diaChi, :ghiChu, :tongHang, :chietKhau, :voucher,
                         :maVoucher, :maCodeVoucher, :phiVanChuyen, :phiShipGoc, :troGiaShip, :cuocDVVC, :maVanChuyen, :tongThanhToan, :method, :trangThai, :noiDung, :loaiDon, :maThoMay, :maLookBook, :sizeCode, :ngayGiaoDuKien, :ngayGiaoDuKienText, :idempotencyKey, 1)'
                );
                $stmt->execute([
                    ':maDon' => $code,
                    ':maKH' => $maKH > 0 ? $maKH : null,
                    ':tenKH' => mb_substr($tenKH, 0, 100),
                    ':sdt' => mb_substr($sdt, 0, 20),
                    ':email' => $email !== '' ? mb_substr($email, 0, 120) : null,
                    ':diaChi' => mb_substr($diaChi, 0, 255),
                    ':ghiChu' => $ghiChu !== '' ? mb_substr($ghiChu, 0, 255) : null,
                    ':tongHang' => $tongHang,
                    ':chietKhau' => $chietKhau,
                    ':voucher' => $voucherAmount,
                    ':maVoucher' => $voucherId,
                    ':maCodeVoucher' => $voucherCodeStored,
                    ':phiVanChuyen' => $phiVanChuyen,
                    ':phiShipGoc' => $baseShippingFee,
                    ':troGiaShip' => $troGiaShipShop,
                    ':cuocDVVC' => $cuocDVVC,
                    ':maVanChuyen' => $shippingMethod,
                    ':tongThanhToan' => $tongThanhToan,
                    ':method' => $method === 'cod' ? 'cod' : 'vietqr',
                    ':trangThai' => $method === 'cod' ? 'dang_xu_ly' : 'cho_thanh_toan',
                    ':noiDung' => 'Thanh toan don ' . $code,
                    ':loaiDon' => $loaiDonVal,
                    ':maThoMay' => !empty($orderMeta['maThoMay']) ? (int)$orderMeta['maThoMay'] : null,
                    ':maLookBook' => !empty($orderMeta['maLookBook']) ? (int)$orderMeta['maLookBook'] : null,
                    ':sizeCode' => !empty($orderMeta['sizeCode']) ? (string)$orderMeta['sizeCode'] : null,
                    ':ngayGiaoDuKien' => $deliveryEst['date'],
                    ':ngayGiaoDuKienText' => $deliveryEst['text'],
                    ':idempotencyKey' => $idempotencyKey !== '' ? $idempotencyKey : null,
                ]);

                $itemStmt = $this->db->prepare(
                    'INSERT INTO CT_DON_HANG_ONLINE
                        (MaDon, MaVai, TenSP, SoMet, DonGia, ChietKhau, ThanhTien, RefCode, HinhAnh, DinhLuong, MauSac, KhoVai, LoaiHang, SoLuong, DonViTinh, SizeCode, MaBienThe, MaLookBook)
                     VALUES
                        (:maDon, :maVai, :tenSP, :soMet, :donGia, :chietKhau, :thanhTien, :refCode, :hinhAnh, :dinhLuong, :mauSac, :khoVai, :loaiHang, :soLuong, :donViTinh, :sizeCode, :maBienThe, :maLookBook)'
                );
                foreach ($normalized as $item) {
                    $itemStmt->execute([
                        ':maDon' => $code,
                        ':maVai' => $item['maVai'] !== '' ? $item['maVai'] : null,
                        ':tenSP' => $item['tenSP'],
                        ':soMet' => $item['soMet'],
                        ':donGia' => $item['donGia'],
                        ':chietKhau' => $item['chietKhau'],
                        ':thanhTien' => $item['thanhTien'],
                        ':refCode' => $item['refCode'] !== '' ? $item['refCode'] : null,
                        ':hinhAnh' => $item['hinhAnh'] !== '' ? $item['hinhAnh'] : null,
                        ':dinhLuong' => $item['dinhLuong'] !== '' ? $item['dinhLuong'] : null,
                        ':mauSac' => $item['mauSac'] !== '' ? $item['mauSac'] : null,
                        ':khoVai' => $item['khoVai'] !== '' ? $item['khoVai'] : null,
                        ':loaiHang' => $item['loaiHang'],
                        ':soLuong' => $item['soLuong'],
                        ':donViTinh' => $item['donViTinh'],
                        ':sizeCode' => $item['sizeCode'] !== '' ? $item['sizeCode'] : null,
                        ':maBienThe' => $item['maBienThe'] > 0 ? $item['maBienThe'] : null,
                        ':maLookBook' => $item['maLookBook'] > 0 ? $item['maLookBook'] : null,
                    ]);
                }

                if ($voucherId !== null && $voucherId > 0) {
                    $this->recordVoucherUsage($voucherId, $code, $maKH > 0 ? $maKH : null, $sdt);
                }

                if ($maKH > 0 && !empty($orderMeta['saveDefaultAddress'])) {
                    $latitude = filter_var($orderMeta['addressLatitude'] ?? null, FILTER_VALIDATE_FLOAT);
                    $longitude = filter_var($orderMeta['addressLongitude'] ?? null, FILTER_VALIDATE_FLOAT);
                    if ($latitude !== false && $longitude !== false && $latitude >= -90 && $latitude <= 90 && $longitude >= -180 && $longitude <= 180) {
                        $saveAddress = $this->db->prepare('UPDATE KHACH_HANG SET TenKH = :tenKH, SDT = :sdt, Email = COALESCE(:email, Email), DiaChiMacDinh = :diaChi, DiaChiViDo = :viDo, DiaChiKinhDo = :kinhDo WHERE MaKH = :maKH');
                        $saveAddress->execute([
                            ':tenKH' => mb_substr($tenKH, 0, 100),
                            ':sdt' => mb_substr($sdt, 0, 20),
                            ':email' => $email !== '' ? mb_substr($email, 0, 120) : null,
                            ':diaChi' => mb_substr($diaChi, 0, 500),
                            ':viDo' => $latitude,
                            ':kinhDo' => $longitude,
                            ':maKH' => $maKH,
                        ]);
                    }
                }

                $this->db->commit();
                break;
            } catch (Throwable $error) {
                if ($this->db->inTransaction()) {
                    $this->db->rollBack();
                }

                // Nếu 2 request gửi cùng IdempotencyKey va chạm Unique Index -> trả lại đơn đã tạo
                if ($idempotencyKey !== '' && $this->isDuplicateIdempotencyError($error)) {
                    $existingCode = $this->findOrderCodeByIdempotencyKey($idempotencyKey);
                    if ($existingCode !== null) {
                        return $this->getOrder($existingCode) ?? [];
                    }
                }

                // Tự động thử lại tối đa 3 lần khi InnoDB gặp Deadlock (1213) / Lock Wait Timeout (1205)
                if ($attempt < $maxAttempts && $this->isRetryableDeadlock($error)) {
                    usleep(random_int(30000, 90000));
                    $code = $this->generateCode();
                    continue;
                }

                throw $error;
            }
        }

        return $this->getOrder($code) ?? [];
    }

    /** @return array<int, array<string, mixed>> */
    public function getOrdersByCustomer(int $maKH): array
    {
        $this->releaseExpiredUnpaidOrders(15);
        $this->autoConfirmExpiredDeliveries();
        $stmt = $this->db->prepare(
            'SELECT * FROM DON_HANG_ONLINE WHERE MaKH = :maKH ORDER BY NgayTao DESC, MaDon DESC'
        );
        $stmt->execute([':maKH' => $maKH]);
        $orders = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        foreach ($orders as &$order) {
            $items = $this->db->prepare('SELECT * FROM CT_DON_HANG_ONLINE WHERE MaDon = :code ORDER BY MaCT ASC');
            $items->execute([':code' => $order['MaDon']]);
            $order['items'] = $items->fetchAll(PDO::FETCH_ASSOC) ?: [];
            $order['trackingEvents'] = $this->getTrackingEvents((string) $order['MaDon']);
            $order['returnRequest'] = $this->getLatestReturnRequestByOrder((string) $order['MaDon']);
            foreach (['TongTienHang', 'ChietKhau', 'Voucher', 'PhiVanChuyen', 'TongThanhToan'] as $amount) {
                $order[$amount] = (float) ($order[$amount] ?? 0);
            }
        }
        unset($order);
        return $orders;
    }

    /** Orders for the tailor assigned from the approved design — only tailored garment lines & tailor's own expected earnings. */
    public function getTailoringOrdersForTailor(int $maNV): array
    {
        $stmt = $this->db->prepare("SELECT * FROM DON_HANG_ONLINE WHERE LoaiDon = 'dat_may' AND MaThoMay = :maNV ORDER BY NgayTao DESC, MaDon DESC");
        $stmt->execute([':maNV' => $maNV]);
        $orders = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        foreach ($orders as &$order) {
            $itemsStmt = $this->db->prepare('SELECT * FROM CT_DON_HANG_ONLINE WHERE MaDon = :code ORDER BY MaCT ASC');
            $itemsStmt->execute([':code' => $order['MaDon']]);
            $allItems = $itemsStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

            // Chỉ giữ lại các dòng thuộc mẫu đặt may của thợ (không lộ các mẫu vải khác khách mua kèm trong cùng đơn)
            $tailoringItems = [];
            $laborTotal = 0.0;
            $fabricCommissionTotal = 0.0;
            $garmentSummaries = [];

            foreach ($allItems as $it) {
                $lineType = (string) ($it['LoaiHang'] ?? 'vai');
                $hasLookbook = !empty($it['MaLookBook']) && (int) $it['MaLookBook'] > 0;
                $tenSP = (string) ($it['TenSP'] ?? '');
                $isTailorFabricLine = $lineType === 'vai' && ($hasLookbook || str_starts_with($tenSP, 'Vải cho mẫu:'));

                if ($lineType === 'cong_may') {
                    $tailoringItems[] = $it;
                    $fee = (float) ($it['ThanhTien'] ?? 0);
                    if ($fee <= 0) {
                        $qty = (float) ($it['SoLuong'] ?? $it['SoMet'] ?? 1);
                        $fee = round($qty * (float) ($it['DonGia'] ?? 0), 2);
                    }
                    $laborTotal += $fee;

                    $cleanTitle = trim(preg_replace('/^Công may:\s*/iu', '', $tenSP) ?? $tenSP);
                    $qtyVal = (int) max(1, round((float) ($it['SoLuong'] ?? $it['SoMet'] ?? 1)));
                    $sizeTag = !empty($it['SizeCode']) ? ('Size ' . $it['SizeCode']) : (!empty($order['SizeCode']) ? ('Size ' . $order['SizeCode']) : '');
                    $garmentSummaries[] = trim($cleanTitle . ($sizeTag !== '' ? ' · ' . $sizeTag : '') . ' × ' . $qtyVal . ' bộ');
                } elseif ($isTailorFabricLine) {
                    $tailoringItems[] = $it;
                    $fabricCommissionTotal += round((float) ($it['SoMet'] ?? 0) * (float) ($it['DonGia'] ?? 0) * 0.05, 2);
                }
            }

            $order['items'] = $tailoringItems;
            $order['garmentSummaries'] = $garmentSummaries;
            $order['CongMayDuKien'] = round($laborTotal, 0);
            $order['HoaHongVaiDuKien'] = round($fabricCommissionTotal, 0);
            $order['TongDuKienNhan'] = round($laborTotal + $fabricCommissionTotal, 0);
        }
        unset($order);
        return $orders;
    }

    public function updateTailoringStatus(int $maNV, string $code, string $action): array
    {
        $code = strtoupper(trim($code));
        $allowed = $action === 'start'
            ? ['from' => 'da_thanh_toan', 'to' => 'dang_xu_ly']
            : ($action === 'finish' ? ['from' => 'dang_xu_ly', 'to' => 'da_may_xong'] : null);
        if (!$allowed) throw new InvalidArgumentException('Thao tác tiến độ may không hợp lệ.');
        $stmt = $this->db->prepare("UPDATE DON_HANG_ONLINE SET TrangThai = :toStatus, NgayCapNhat = NOW() WHERE MaDon = :code AND MaThoMay = :maNV AND LoaiDon = 'dat_may' AND TrangThai = :fromStatus");
        $stmt->execute([':toStatus' => $allowed['to'], ':code' => $code, ':maNV' => $maNV, ':fromStatus' => $allowed['from']]);
        if ($stmt->rowCount() !== 1) throw new InvalidArgumentException('Đơn chưa thanh toán, không thuộc tiệm của bạn hoặc đã đổi trạng thái.');
        return $this->getOrder($code) ?? [];
    }

    /** Bước Admin cho đơn đặt may: Nhận thành phẩm từ Thợ may & đóng gói sẵn sàng giao ĐVVC. */
    public function receiveTailoredAndPack(string $code): array
    {
        $code = strtoupper(trim($code));
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare('SELECT TrangThai, LoaiDon FROM DON_HANG_ONLINE WHERE MaDon = :code FOR UPDATE');
            $stmt->execute([':code' => $code]);
            $orderRow = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$orderRow) {
                throw new InvalidArgumentException('Không tìm thấy đơn hàng ' . $code . '.');
            }
            if (($orderRow['LoaiDon'] ?? 'mua_vai') !== 'dat_may') {
                throw new InvalidArgumentException('Chỉ áp dụng nhận hàng từ Thợ may cho đơn đặt may thành phẩm.');
            }
            $status = (string) ($orderRow['TrangThai'] ?? '');
            if ($status === 'dang_dong_goi') {
                $this->db->commit();
                return $this->getOrder($code) ?? [];
            }
            if ($status !== 'da_may_xong') {
                throw new InvalidArgumentException('Thợ may chưa xác nhận hoàn tất may cho đơn này.');
            }
            $this->db->prepare(
                "UPDATE DON_HANG_ONLINE
                    SET TrangThai = 'dang_dong_goi',
                        NgayNhanTuThoMay = NOW(),
                        NgayDongGoi = NOW(),
                        NgayCapNhat = NOW()
                  WHERE MaDon = :code"
            )->execute([':code' => $code]);
            $this->db->commit();
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $error;
        }
        return $this->getOrder($code) ?? [];
    }

    /** Bước 1 của Admin: Xác nhận cắt vải & đóng gói kiện hàng (đơn mua vải). */
    public function packOrder(string $code): array
    {
        $code = strtoupper(trim($code));
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare('SELECT TrangThai, LoaiDon FROM DON_HANG_ONLINE WHERE MaDon = :code FOR UPDATE');
            $stmt->execute([':code' => $code]);
            $orderRow = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$orderRow) {
                throw new InvalidArgumentException('Không tìm thấy đơn hàng ' . $code . '.');
            }
            $status = (string) ($orderRow['TrangThai'] ?? '');
            if ($status === 'dang_dong_goi') {
                $this->db->commit();
                return $this->getOrder($code) ?? [];
            }
            if (($orderRow['LoaiDon'] ?? 'mua_vai') === 'dat_may') {
                throw new InvalidArgumentException('Đơn đặt may cần Thợ may hoàn tất và Kho Tiệm Vải Online xác nhận nhận thành phẩm từ thợ.');
            }
            if (!in_array($status, ['da_thanh_toan', 'dang_xu_ly'], true)) {
                throw new InvalidArgumentException('Chỉ có thể đóng gói đơn đã thanh toán hoặc đơn COD đang chờ xử lý.');
            }
            $this->db->prepare(
                "UPDATE DON_HANG_ONLINE SET TrangThai = 'dang_dong_goi', NgayDongGoi = NOW(), NgayCapNhat = NOW() WHERE MaDon = :code"
            )->execute([':code' => $code]);
            $this->db->commit();
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $error;
        }
        return $this->getOrder($code) ?? [];
    }

    /** @return array<int, array<string, mixed>> */
    public function getAllOrdersForAdmin(): array
    {
        $this->releaseExpiredUnpaidOrders(15);
        $this->autoConfirmExpiredDeliveries();
        $orders = $this->db->query(
            'SELECT * FROM DON_HANG_ONLINE ORDER BY NgayTao DESC, MaDon DESC LIMIT 500'
        )->fetchAll(PDO::FETCH_ASSOC) ?: [];
        foreach ($orders as &$order) {
            $items = $this->db->prepare('SELECT * FROM CT_DON_HANG_ONLINE WHERE MaDon = :code ORDER BY MaCT ASC');
            $items->execute([':code' => $order['MaDon']]);
            $order['items'] = $items->fetchAll(PDO::FETCH_ASSOC) ?: [];
            $order['trackingEvents'] = $this->getTrackingEvents((string) $order['MaDon']);
            $order['returnRequest'] = $this->getLatestReturnRequestByOrder((string) $order['MaDon']);
            foreach (['TongTienHang', 'ChietKhau', 'Voucher', 'PhiVanChuyen', 'TongThanhToan'] as $amount) {
                $order[$amount] = (float) ($order[$amount] ?? 0);
            }
        }
        unset($order);
        return $orders;
    }

    /** Bước 2 của Admin: Bàn giao kiện hàng đã đóng gói cho Đơn vị Vận chuyển kèm Mã vận đơn. */
    public function startDelivery(string $code, string $carrierName = '', string $trackingCode = ''): array
    {
        $code = strtoupper(trim($code));
        $carrierName = trim($carrierName);
        if ($carrierName === '') {
            $carrierName = 'Giao Hàng Nhanh (GHN)';
        }
        $trackingCode = strtoupper(preg_replace('/\s+/', '', trim($trackingCode)) ?? '');
        if ($trackingCode === '') {
            $prefix = 'GHN';
            if (stripos($carrierName, 'GHTK') !== false || stripos($carrierName, 'Tiết Kiệm') !== false) $prefix = 'GHTK';
            elseif (stripos($carrierName, 'Viettel') !== false) $prefix = 'VTP';
            elseif (stripos($carrierName, 'J&T') !== false) $prefix = 'JT';
            $trackingCode = $prefix . date('ymd') . $code;
        }

        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare('SELECT TrangThai, LoaiDon, MaVanDon, DonViVanChuyen, PhiVanChuyen, PhiShipGoc FROM DON_HANG_ONLINE WHERE MaDon = :code FOR UPDATE');
            $stmt->execute([':code' => $code]);
            $orderRow = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$orderRow) {
                throw new InvalidArgumentException('Không tìm thấy đơn hàng ' . $code . '.');
            }
            $status = (string) ($orderRow['TrangThai'] ?? '');
            if ($status === 'da_van_chuyen' || $status === 'dang_giao') {
                $this->db->commit();
                return $this->getOrder($code) ?? [];
            }
            $isTailoring = (($orderRow['LoaiDon'] ?? 'mua_vai') === 'dat_may');
            if ($isTailoring && $status !== 'dang_dong_goi') {
                throw new InvalidArgumentException('Đơn đặt may cần Thợ may hoàn tất và Kho Tiệm Vải Online xác nhận nhận thành phẩm + đóng gói trước khi bàn giao ĐVVC.');
            }
            if (!$isTailoring && !in_array($status, ['dang_dong_goi', 'da_thanh_toan', 'dang_xu_ly'], true)) {
                throw new InvalidArgumentException('Chỉ có thể bàn giao vận chuyển đơn đã đóng gói hoặc đã xác nhận.');
            }
            $baseFee = (float) ($orderRow['PhiShipGoc'] ?? 0);
            if ($baseFee <= 0) {
                $baseFee = (float) ($orderRow['PhiVanChuyen'] ?? 0);
            }
            $carrierMult = self::getCarrierRateMultiplier($carrierName);
            $cuocDVVC = $baseFee > 0 ? (float) (round(($baseFee * $carrierMult) / 1000) * 1000) : 0.0;
            $this->db->prepare(
                "UPDATE DON_HANG_ONLINE
                    SET TrangThai = 'da_van_chuyen',
                        NgayDongGoi = COALESCE(NgayDongGoi, NOW()),
                        NgayBanGiaoVC = NOW(),
                        DonViVanChuyen = :carrier,
                        MaVanDon = :tracking,
                        PhiShipGoc = :baseFee,
                        CuocDVVC = :cuocDVVC,
                        NgayGiaoThanhCong = NULL,
                        XacNhanGiaoBoi = NULL
                  WHERE MaDon = :code"
            )->execute([
                ':carrier'  => mb_substr($carrierName, 0, 50),
                ':tracking' => mb_substr($trackingCode, 0, 60),
                ':baseFee'  => $baseFee,
                ':cuocDVVC' => $cuocDVVC,
                ':code'     => $code,
            ]);
            $this->addTrackingEvent(
                $code,
                $trackingCode,
                $carrierName,
                'handed_over',
                'Kho Tiệm Vải Online đã bàn giao kiện hàng cho ' . $carrierName . ' (Mã vận đơn: ' . $trackingCode . ' · Cước ĐVVC: ' . number_format($cuocDVVC, 0, ',', '.') . '₫)',
                'Kho Tiệm Vải Online · TP. Thủ Đức, TP.HCM'
            );
            $this->db->commit();
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $error;
        }
        return $this->getOrder($code) ?? [];
    }

    /**
     * Webhook cập nhật trạng thái tự động từ Đơn vị Vận chuyển (GHN / GHTK / Viettel Post / J&T).
     * Các sự kiện: picked_up | in_transit | out_for_delivery | delivered
     */
    public function handleCarrierWebhook(array $payload): array
    {
        $trackingCode = strtoupper(trim((string) ($payload['maVanDon'] ?? $payload['trackingCode'] ?? '')));
        $orderCode = strtoupper(trim((string) ($payload['maDon'] ?? $payload['orderCode'] ?? '')));
        $event = strtolower(trim((string) ($payload['event'] ?? $payload['status'] ?? '')));
        $location = trim((string) ($payload['location'] ?? ''));
        $note = trim((string) ($payload['note'] ?? ''));
        $proofImage = trim((string) ($payload['proofImage'] ?? $payload['proofUrl'] ?? ''));

        if ($orderCode === '' && $trackingCode !== '') {
            $find = $this->db->prepare('SELECT MaDon FROM DON_HANG_ONLINE WHERE MaVanDon = :tk LIMIT 1');
            $find->execute([':tk' => $trackingCode]);
            $orderCode = (string) ($find->fetchColumn() ?: '');
        }
        if ($orderCode === '') {
            throw new InvalidArgumentException('Không tìm thấy đơn hàng khớp mã vận đơn / mã đơn.');
        }

        $allowedEvents = ['picked_up', 'in_transit', 'out_for_delivery', 'delivered'];
        if (!in_array($event, $allowedEvents, true)) {
            throw new InvalidArgumentException('Sự kiện webhook vận chuyển không hợp lệ: ' . $event);
        }

        $order = $this->getOrder($orderCode);
        if (!$order) {
            throw new InvalidArgumentException('Không tìm thấy đơn hàng ' . $orderCode . '.');
        }
        $currentStatus = (string) ($order['TrangThai'] ?? '');
        if (in_array($currentStatus, ['da_giao', 'hoan_tat', 'da_huy'], true)) {
            throw new InvalidArgumentException('Đơn hàng đã kết thúc, không thể cập nhật thêm hành trình vận chuyển.');
        }
        if (!in_array($currentStatus, ['da_van_chuyen', 'dang_giao', 'cho_khach_xac_nhan'], true)) {
            throw new InvalidArgumentException('Đơn hàng chưa được bàn giao cho Đơn vị Vận chuyển.');
        }

        $carrier = (string) ($order['DonViVanChuyen'] ?: 'ĐVVC Đối tác');
        $maVD = (string) ($order['MaVanDon'] ?: ($trackingCode ?: ('VD-' . $orderCode)));

        if ($event === 'picked_up') {
            $desc = $note !== '' ? $note : ($carrier . ' đã lấy kiện hàng thành công khỏi Kho Tiệm Vải Online');
            $loc = $location !== '' ? $location : 'Bưu cục lấy hàng TP. Thủ Đức';
            $this->addTrackingEvent($orderCode, $maVD, $carrier, 'picked_up', $desc, $loc);
            return $this->getOrder($orderCode) ?? [];
        }

        if ($event === 'in_transit') {
            $desc = $note !== '' ? $note : 'Kiện hàng đã đến kho trung chuyển và đang trên tuyến vận chuyển tới khu vực người nhận';
            $loc = $location !== '' ? $location : 'Trung tâm khai thác & phân loại vùng';
            $this->addTrackingEvent($orderCode, $maVD, $carrier, 'in_transit', $desc, $loc);
            return $this->getOrder($orderCode) ?? [];
        }

        if ($event === 'out_for_delivery') {
            $this->db->prepare(
                "UPDATE DON_HANG_ONLINE
                    SET TrangThai = 'dang_giao',
                        NgayBatDauGiao = COALESCE(NgayBatDauGiao, NOW()),
                        NgayCapNhat = NOW()
                  WHERE MaDon = :code AND TrangThai IN ('da_van_chuyen', 'dang_giao')"
            )->execute([':code' => $orderCode]);
            $desc = $note !== '' ? $note : 'Bưu tá đang trên đường giao kiện hàng tới địa chỉ người nhận';
            $loc = $location !== '' ? $location : 'Bưu cục giao hàng khu vực khách';
            $this->addTrackingEvent($orderCode, $maVD, $carrier, 'out_for_delivery', $desc, $loc);
            return $this->getOrder($orderCode) ?? [];
        }

        // event === 'delivered' -> chuyển sang cho_khach_xac_nhan kèm ảnh POD
        $updated = $this->markCarrierDelivered($orderCode, $proofImage, $note);
        $desc = $note !== '' ? $note : 'Shipper đã giao kiện hàng tận tay người nhận (có ảnh POD)';
        $loc = $location !== '' ? $location : 'Địa chỉ người nhận';
        $this->addTrackingEvent($orderCode, $maVD, $carrier, 'delivered', $desc, $loc, $proofImage);
        return $updated;
    }

    /** Ghi 1 mốc hành trình vận đơn vào bảng LICH_SU_VAN_DON. */
    private function addTrackingEvent(
        string $code,
        string $maVanDon,
        string $carrier,
        string $statusCode,
        string $description,
        string $location = '',
        string $proofImage = ''
    ): void {
        try {
            $this->db->prepare(
                'INSERT INTO LICH_SU_VAN_DON (MaDon, MaVanDon, DonViVanChuyen, MaTrangThai, MoTa, ViTri, AnhBangChung)
                 VALUES (:maDon, :maVD, :carrier, :st, :moTa, :viTri, :anh)'
            )->execute([
                ':maDon'   => strtoupper(trim($code)),
                ':maVD'    => $maVanDon !== '' ? mb_substr($maVanDon, 0, 60) : null,
                ':carrier' => $carrier !== '' ? mb_substr($carrier, 0, 50) : null,
                ':st'      => mb_substr($statusCode, 0, 40),
                ':moTa'    => mb_substr($description, 0, 255),
                ':viTri'   => $location !== '' ? mb_substr($location, 0, 160) : null,
                ':anh'     => $proofImage !== '' ? mb_substr($proofImage, 0, 500) : null,
            ]);
        } catch (Throwable $ignored) {}
    }

    /** Lấy danh sách mốc hành trình vận đơn theo thứ tự mới nhất trước. */
    public function getTrackingEvents(string $code): array
    {
        try {
            $stmt = $this->db->prepare(
                'SELECT MaSuKien, MaDon, MaVanDon, DonViVanChuyen, MaTrangThai, MoTa, ViTri, AnhBangChung, ThoiGian
                   FROM LICH_SU_VAN_DON
                  WHERE MaDon = :code
                  ORDER BY ThoiGian DESC, MaSuKien DESC'
            );
            $stmt->execute([':code' => strtoupper(trim($code))]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable $ignored) {
            return [];
        }
    }

    /** Mark a dispatched parcel as out for delivery; the delivery timer starts here. */
    public function startLastMileDelivery(string $code): array
    {
        $code = strtoupper(trim($code));
        $stmt = $this->db->prepare(
            "UPDATE DON_HANG_ONLINE SET TrangThai = 'dang_giao', NgayBatDauGiao = NOW(), NgayGiaoThanhCong = NULL, XacNhanGiaoBoi = NULL WHERE MaDon = :code AND TrangThai = 'da_van_chuyen'"
        );
        $stmt->execute([':code' => $code]);
        if ($stmt->rowCount() !== 1) {
            $current = $this->db->prepare('SELECT TrangThai FROM DON_HANG_ONLINE WHERE MaDon = ?');
            $current->execute([$code]);
            if ($current->fetchColumn() !== 'dang_giao') {
                throw new InvalidArgumentException('Chỉ có thể bắt đầu giao hàng chặng cuối khi đơn đã vận chuyển.');
            }
        }
        return $this->getOrder($code) ?? [];
    }

    /** ĐVVC/Shipper báo đã giao hàng tới khách kèm ảnh bằng chứng (POD) -> Chờ khách xác nhận trong 3 ngày (kiểu Shopee). */
    public function markCarrierDelivered(string $code, string $proofImage = '', string $shipperNote = ''): array
    {
        $code = strtoupper(trim($code));
        $proofImage = mb_substr(trim($proofImage), 0, 500);
        $shipperNote = mb_substr(trim($shipperNote), 0, 255);

        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare('SELECT TrangThai FROM DON_HANG_ONLINE WHERE MaDon = :code FOR UPDATE');
            $stmt->execute([':code' => $code]);
            $status = (string) ($stmt->fetchColumn() ?: '');
            if ($status === '') {
                throw new InvalidArgumentException('Không tìm thấy đơn hàng ' . $code . '.');
            }
            if ($status === 'da_giao' || $status === 'hoan_tat') {
                $this->db->commit();
                return $this->getOrder($code) ?? [];
            }
            if (!in_array($status, ['da_van_chuyen', 'dang_giao', 'cho_khach_xac_nhan'], true)) {
                throw new InvalidArgumentException('Chỉ có thể cập nhật ĐVVC đã giao khi đơn đang ở trạng thái vận chuyển hoặc đang giao hàng.');
            }

            $noteFinal = $shipperNote !== '' ? $shipperNote : 'Shipper đã giao kiện hàng tận tay người nhận';
            $this->db->prepare(
                "UPDATE DON_HANG_ONLINE
                    SET TrangThai = 'cho_khach_xac_nhan',
                        NgayShipperGiao = COALESCE(NgayShipperGiao, NOW()),
                        AnhGiaoHang = CASE WHEN :anh1 <> '' THEN :anh2 ELSE AnhGiaoHang END,
                        GhiChuShipper = :ghiChu,
                        NgayCapNhat = NOW()
                  WHERE MaDon = :code"
            )->execute([
                ':anh1'   => $proofImage,
                ':anh2'   => $proofImage,
                ':ghiChu' => $noteFinal,
                ':code'   => $code,
            ]);
            $this->db->commit();
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $error;
        }
        return $this->getOrder($code) ?? [];
    }

    public function confirmDelivered(string $code, string $confirmedBy, ?int $maKH = null): array
    {
        $code = strtoupper(trim($code));
        $this->db->beginTransaction();
        try {
            $sql = 'SELECT TrangThai, PhuongThucThanhToan, MaVoucher, MaKH, SDT FROM DON_HANG_ONLINE WHERE MaDon = :code';
            if ($maKH !== null) $sql .= ' AND MaKH = :maKH';
            $sql .= ' FOR UPDATE';
            $stmt = $this->db->prepare($sql);
            $params = [':code' => $code];
            if ($maKH !== null) $params[':maKH'] = $maKH;
            $stmt->execute($params);
            $orderState = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$orderState) {
                throw new InvalidArgumentException($maKH === null
                    ? 'Không tìm thấy đơn hàng ' . $code . '.'
                    : 'Không tìm thấy đơn hàng thuộc tài khoản của bạn.');
            }
            $status = (string) $orderState['TrangThai'];
            if ($status === 'da_giao') {
                $this->db->commit();
            } elseif (!in_array($status, ['cho_khach_xac_nhan', 'dang_giao'], true)) {
                throw new InvalidArgumentException('Đơn hàng chưa ở trạng thái đang giao hoặc chờ xác nhận nhận hàng.');
            } else {
                $confirmedBy = in_array($confirmedBy, ['admin', 'khach_hang', 'tu_dong'], true) ? $confirmedBy : 'admin';
                $this->db->prepare(
                    "UPDATE DON_HANG_ONLINE
                        SET TrangThai = 'da_giao',
                            NgayShipperGiao = COALESCE(NgayShipperGiao, NOW()),
                            NgayGiaoThanhCong = NOW(),
                            XacNhanGiaoBoi = :actor
                      WHERE MaDon = :code"
                )->execute([':actor' => $confirmedBy, ':code' => $code]);
                if (!empty($orderState['MaVoucher'])) {
                    $this->recordVoucherUsage(
                        (int) $orderState['MaVoucher'],
                        $code,
                        !empty($orderState['MaKH']) ? (int) $orderState['MaKH'] : null,
                        (string) ($orderState['SDT'] ?? '')
                    );
                }
                $this->db->commit();
            }
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $error;
        }
        $this->issueInvoice($code);
        $this->awardCommissions($code);
        $this->addTrackingEvent(
            $code,
            '',
            '',
            'completed',
            'Đơn hàng đã hoàn tất (' . ($confirmedBy === 'khach_hang' ? 'Khách hàng xác nhận' : ($confirmedBy === 'tu_dong' ? 'Tự động xác nhận sau 3 ngày' : 'Admin xác nhận')) . ') & xuất Hóa đơn chính thức'
        );
        return $this->getOrder($code) ?? [];
    }

    /** Phát hành & lưu Hóa đơn bán hàng chính thức vào bảng HOA_DON_BAN_HANG (idempotent). */
    public function issueInvoice(string $code): ?string
    {
        $code = strtoupper(trim($code));
        try {
            $stmt = $this->db->prepare('SELECT * FROM DON_HANG_ONLINE WHERE MaDon = :code LIMIT 1');
            $stmt->execute([':code' => $code]);
            $order = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$order || !in_array((string) ($order['TrangThai'] ?? ''), ['da_giao', 'hoan_tat'], true)) {
                return null;
            }

            if (!empty($order['SoHoaDon'])) {
                return (string) $order['SoHoaDon'];
            }

            $existing = $this->db->prepare('SELECT SoHoaDon, NgayXuatHoaDon FROM HOA_DON_BAN_HANG WHERE MaDon = :code LIMIT 1');
            $existing->execute([':code' => $code]);
            $inv = $existing->fetch(PDO::FETCH_ASSOC);
            if ($inv) {
                $this->db->prepare('UPDATE DON_HANG_ONLINE SET SoHoaDon = :soHD, NgayXuatHoaDon = :ngayHD WHERE MaDon = :code')
                    ->execute([':soHD' => $inv['SoHoaDon'], ':ngayHD' => $inv['NgayXuatHoaDon'], ':code' => $code]);
                return (string) $inv['SoHoaDon'];
            }

            $dateRef = !empty($order['NgayGiaoThanhCong']) ? strtotime((string) $order['NgayGiaoThanhCong']) : time();
            $soHoaDon = 'HD-' . date('Ymd', $dateRef ?: time()) . '-' . substr(preg_replace('/[^A-Z0-9]/', '', $code), -6);
            $ngayXuat = !empty($order['NgayGiaoThanhCong']) ? (string) $order['NgayGiaoThanhCong'] : date('Y-m-d H:i:s');

            $insert = $this->db->prepare(
                'INSERT IGNORE INTO HOA_DON_BAN_HANG
                    (SoHoaDon, MaDon, MaKH, TenKH, SDT, DiaChi, LoaiDon, PhuongThucTT,
                     TongTienHang, ChietKhau, Voucher, PhiVanChuyen, TongThanhToan, XacNhanBoi, NgayXuatHoaDon)
                 VALUES
                    (:soHD, :maDon, :maKH, :tenKH, :sdt, :diaChi, :loaiDon, :pttt,
                     :tongHang, :chietKhau, :voucher, :phiShip, :tongTT, :xacNhan, :ngayXuat)'
            );
            $insert->execute([
                ':soHD'      => $soHoaDon,
                ':maDon'     => $code,
                ':maKH'      => !empty($order['MaKH']) ? (int) $order['MaKH'] : null,
                ':tenKH'     => (string) ($order['TenKH'] ?? ''),
                ':sdt'       => (string) ($order['SDT'] ?? ''),
                ':diaChi'    => (string) ($order['DiaChi'] ?? ''),
                ':loaiDon'   => (string) ($order['LoaiDon'] ?? 'mua_vai'),
                ':pttt'      => (string) ($order['PhuongThucThanhToan'] ?? 'vietqr'),
                ':tongHang'  => (float) ($order['TongTienHang'] ?? 0),
                ':chietKhau' => (float) ($order['ChietKhau'] ?? 0),
                ':voucher'   => (float) ($order['Voucher'] ?? 0),
                ':phiShip'   => (float) ($order['PhiVanChuyen'] ?? 0),
                ':tongTT'    => (float) ($order['TongThanhToan'] ?? 0),
                ':xacNhan'   => $order['XacNhanGiaoBoi'] ?? null,
                ':ngayXuat'  => $ngayXuat,
            ]);

            $this->db->prepare('UPDATE DON_HANG_ONLINE SET SoHoaDon = :soHD, NgayXuatHoaDon = :ngayHD WHERE MaDon = :code')
                ->execute([':soHD' => $soHoaDon, ':ngayHD' => $ngayXuat, ':code' => $code]);

            return $soHoaDon;
        } catch (Throwable $ignored) {
            return null;
        }
    }

    /** Tự động đồng bộ lưu hóa đơn cho các đơn đã hoàn tất trước đó chưa có SoHoaDon. */
    public function syncMissingInvoices(): void
    {
        try {
            $missing = $this->db->query(
                "SELECT MaDon FROM DON_HANG_ONLINE WHERE TrangThai IN ('da_giao', 'hoan_tat') AND (SoHoaDon IS NULL OR SoHoaDon = '') LIMIT 100"
            )->fetchAll(PDO::FETCH_COLUMN);
            foreach ($missing as $code) {
                $this->issueInvoice((string) $code);
            }
        } catch (Throwable $ignored) {}
    }

    public function cancelDelivery(string $code, int $maKH, array $payload = []): array
    {
        $code = strtoupper(trim($code));
        $this->autoConfirmExpiredDeliveries();

        $lyDoChinh = trim((string) ($payload['lyDoHuy'] ?? $payload['reason'] ?? ''));
        $chiTiet = trim((string) ($payload['chiTietHuy'] ?? $payload['note'] ?? ''));
        $lyDoHuy = $lyDoChinh;
        if ($chiTiet !== '') {
            $lyDoHuy = $lyDoHuy !== '' ? ($lyDoHuy . ' — ' . $chiTiet) : $chiTiet;
        }
        if ($lyDoHuy === '') {
            throw new InvalidArgumentException('Vui lòng chọn hoặc nhập lý do hủy đơn hàng.');
        }
        $lyDoHuy = mb_substr($lyDoHuy, 0, 500, 'UTF-8');

        $hinhThucHoan = strtolower(trim((string) ($payload['hinhThucHoan'] ?? 'ngan_hang')));
        if (!in_array($hinhThucHoan, ['ngan_hang', 'voucher'], true)) {
            $hinhThucHoan = 'ngan_hang';
        }
        $nganHangNhan = trim((string) ($payload['nganHangNhan'] ?? ''));
        $soTaiKhoanNhan = preg_replace('/\s+/', '', (string) ($payload['soTaiKhoanNhan'] ?? '')) ?? '';
        $tenChuTaiKhoanNhan = trim((string) ($payload['tenChuTaiKhoanNhan'] ?? ''));

        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                'SELECT TrangThai, LoaiDon, TonKhoDaTru, PhuongThucThanhToan, TongThanhToan, MaVanDon, DonViVanChuyen, TenKH
                   FROM DON_HANG_ONLINE
                  WHERE MaDon = :code AND MaKH = :maKH
                  FOR UPDATE'
            );
            $stmt->execute([':code' => $code, ':maKH' => $maKH]);
            $orderRow = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$orderRow) {
                throw new InvalidArgumentException('Không tìm thấy đơn hàng thuộc tài khoản của bạn.');
            }
            $status = (string) ($orderRow['TrangThai'] ?? '');
            $isTailoring = (($orderRow['LoaiDon'] ?? 'mua_vai') === 'dat_may');
            // Chỉ cho phép hủy TRƯỚC khi bàn giao ĐVVC (và với đơn đặt may: trước khi thợ bắt đầu may)
            $allowedCancel = $isTailoring
                ? ['cho_thanh_toan', 'da_thanh_toan']
                : ['cho_thanh_toan', 'da_thanh_toan', 'dang_xu_ly', 'dang_dong_goi'];
            if (!in_array($status, $allowedCancel, true)) {
                throw new InvalidArgumentException($isTailoring
                    ? 'Đơn đặt may đã được thợ bắt đầu may hoặc đã bàn giao vận chuyển, không thể hủy.'
                    : 'Đơn hàng đã bàn giao đơn vị vận chuyển hoặc đã hoàn tất, không thể hủy tự động.');
            }

            $paymentMethod = strtolower(trim((string) ($orderRow['PhuongThucThanhToan'] ?? '')));
            $isPaidVietQr = $paymentMethod === 'vietqr'
                && in_array($status, ['da_thanh_toan', 'dang_xu_ly', 'dang_dong_goi'], true)
                && (float) ($orderRow['TongThanhToan'] ?? 0) > 0;

            if ($isPaidVietQr && $hinhThucHoan === 'ngan_hang') {
                if ($nganHangNhan === '' || mb_strlen($nganHangNhan, 'UTF-8') > 100) {
                    throw new InvalidArgumentException('Đơn đã thanh toán VietQR: vui lòng nhập tên ngân hàng nhận tiền hoàn.');
                }
                if (!preg_match('/^[0-9]{6,30}$/', $soTaiKhoanNhan)) {
                    throw new InvalidArgumentException('Số tài khoản nhận tiền hoàn phải gồm 6–30 chữ số.');
                }
                if ($tenChuTaiKhoanNhan === '') {
                    $tenChuTaiKhoanNhan = mb_strtoupper((string) ($orderRow['TenKH'] ?? 'KHACH HANG'), 'UTF-8');
                }
            }

            $restockedMeters = 0.0;
            $this->db->prepare(
                "UPDATE DON_HANG_ONLINE
                    SET TrangThai = 'da_huy',
                        LyDoHuy = :lyDo,
                        NgayHuy = NOW(),
                        CuocDVVC = 0,
                        XacNhanGiaoBoi = NULL,
                        TonKhoDaTru = 0,
                        NgayCapNhat = NOW()
                  WHERE MaDon = :code"
            )->execute([
                ':lyDo' => $lyDoHuy,
                ':code' => $code,
            ]);

            if ((int) ($orderRow['TonKhoDaTru'] ?? 0) === 1) {
                $restockedMeters = $this->restockOrderFabricItems($code);
            }
            $this->releaseVoucherUsage($code);

            $this->addTrackingEvent(
                $code,
                (string) ($orderRow['MaVanDon'] ?? ''),
                (string) ($orderRow['DonViVanChuyen'] ?? ''),
                'order_cancelled',
                'Khách hàng đã hủy đơn hàng. Lý do: ' . mb_substr($lyDoHuy, 0, 180, 'UTF-8'),
                'Khách hàng'
            );

            // Nếu khách đã chuyển khoản VietQR -> tự động tạo yêu cầu hoàn tiền chảy sang Admin (#khieu-nai-tra-hang)
            if ($isPaidVietQr) {
                $soTienHoan = round((float) ($orderRow['TongThanhToan'] ?? 0), 2);
                $this->db->prepare(
                    "INSERT INTO YEU_CAU_TRA_HANG
                        (MaDon, MaKH, LoaiYeuCau, LyDo, MoTaChiTiet, AnhBangChung,
                         HinhThucHoan, NganHangNhan, SoTaiKhoanNhan, TenChuTaiKhoanNhan,
                         SoTienHoan, NhapLaiKho, SoMetNhapKho, TrangThai)
                     VALUES
                        (:code, :maKH, 'hoan_tien', :lyDo, :moTa, '',
                         :hinhThuc, :bank, :stk, :chuTK,
                         :soTien, 1, :meters, 'cho_duyet')"
                )->execute([
                    ':code'     => $code,
                    ':maKH'     => $maKH,
                    ':lyDo'     => 'Hủy đơn đã thanh toán VietQR',
                    ':moTa'     => $lyDoHuy,
                    ':hinhThuc' => $hinhThucHoan,
                    ':bank'     => $hinhThucHoan === 'ngan_hang' ? $nganHangNhan : null,
                    ':stk'      => $hinhThucHoan === 'ngan_hang' ? $soTaiKhoanNhan : null,
                    ':chuTK'    => $hinhThucHoan === 'ngan_hang' ? mb_strtoupper($tenChuTaiKhoanNhan, 'UTF-8') : null,
                    ':soTien'   => $soTienHoan,
                    ':meters'   => $restockedMeters,
                ]);

                $methodDesc = $hinhThucHoan === 'voucher'
                    ? 'Voucher mua vải Tiệm Vải Online'
                    : ($nganHangNhan . ' - ' . $soTaiKhoanNhan);
                $this->addTrackingEvent(
                    $code,
                    (string) ($orderRow['MaVanDon'] ?? ''),
                    (string) ($orderRow['DonViVanChuyen'] ?? ''),
                    'cancel_refund_requested',
                    'Đã gửi yêu cầu hoàn tiền VietQR ' . number_format($soTienHoan, 0, ',', '.') . '₫ (' . $methodDesc . ') cho Admin xử lý.',
                    'Hệ thống Tiệm Vải Online'
                );
            }

            $this->db->commit();
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $error;
        }
        return $this->getOrder($code) ?? [];
    }

    /**
     * Tự động hủy các đơn VietQR chưa thanh toán quá hạn giữ chỗ (mặc định 15 phút),
     * hoàn lại toàn bộ số mét vải vào CUON_VAI + TON_KHO và hoàn lượt Voucher để không khóa chết tồn kho.
     */
    public function releaseExpiredUnpaidOrders(int $ttlMinutes = 15): int
    {
        $ttlMinutes = max(1, $ttlMinutes);
        $released = 0;
        try {
            $stmt = $this->db->prepare(
                "SELECT MaDon
                   FROM DON_HANG_ONLINE
                  WHERE TrangThai = 'cho_thanh_toan'
                    AND LOWER(COALESCE(PhuongThucThanhToan, '')) = 'vietqr'
                    AND NgayTao < DATE_SUB(NOW(), INTERVAL :ttl MINUTE)
                  LIMIT 50"
            );
            $stmt->bindValue(':ttl', $ttlMinutes, PDO::PARAM_INT);
            $stmt->execute();
            $codes = $stmt->fetchAll(PDO::FETCH_COLUMN) ?: [];

            foreach ($codes as $code) {
                $code = strtoupper((string) $code);
                $this->db->beginTransaction();
                try {
                    $chk = $this->db->prepare(
                        "SELECT TrangThai, TonKhoDaTru, MaVanDon, DonViVanChuyen
                           FROM DON_HANG_ONLINE
                          WHERE MaDon = :code
                          FOR UPDATE"
                    );
                    $chk->execute([':code' => $code]);
                    $row = $chk->fetch(PDO::FETCH_ASSOC);
                    if (!$row || (string) ($row['TrangThai'] ?? '') !== 'cho_thanh_toan') {
                        $this->db->commit();
                        continue;
                    }
                    $reason = 'Tự động hủy do quá hạn thanh toán VietQR (' . $ttlMinutes . ' phút)';
                    $this->db->prepare(
                        "UPDATE DON_HANG_ONLINE
                            SET TrangThai = 'da_huy',
                                LyDoHuy = :reason,
                                NgayHuy = NOW(),
                                CuocDVVC = 0,
                                TonKhoDaTru = 0,
                                NgayCapNhat = NOW()
                          WHERE MaDon = :code"
                    )->execute([':reason' => $reason, ':code' => $code]);

                    if ((int) ($row['TonKhoDaTru'] ?? 0) === 1) {
                        $this->restockOrderFabricItems($code);
                    }
                    $this->releaseVoucherUsage($code);
                    $this->addTrackingEvent(
                        $code,
                        (string) ($row['MaVanDon'] ?? ''),
                        (string) ($row['DonViVanChuyen'] ?? ''),
                        'payment_expired',
                        $reason . '. Hệ thống đã tự động hoàn tồn kho vải & lượt Voucher.',
                        'Hệ thống Tiệm Vải Online'
                    );
                    $this->db->commit();
                    $released++;
                } catch (Throwable $inner) {
                    if ($this->db->inTransaction()) {
                        $this->db->rollBack();
                    }
                }
            }
        } catch (Throwable $ignored) {
            // Không chặn luồng chính nếu gặp lỗi tạm thời khi quét đơn hết hạn.
        }
        return $released;
    }

    /** Admin chủ động hủy & nhả tồn kho ngay cho đơn VietQR đang ở trạng thái Chờ thanh toán. */
    public function adminCancelUnpaidOrder(string $code, string $reason = ''): array
    {
        $code = strtoupper(trim($code));
        $reason = trim($reason) !== '' ? mb_substr(trim($reason), 0, 500, 'UTF-8') : 'Admin hủy đơn chưa thanh toán VietQR để nhả tồn kho';

        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                'SELECT TrangThai, TonKhoDaTru, MaVanDon, DonViVanChuyen FROM DON_HANG_ONLINE WHERE MaDon = :code FOR UPDATE'
            );
            $stmt->execute([':code' => $code]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$row) {
                throw new InvalidArgumentException('Không tìm thấy đơn hàng ' . $code . '.');
            }
            if ((string) ($row['TrangThai'] ?? '') !== 'cho_thanh_toan') {
                throw new InvalidArgumentException('Chỉ có thể hủy nhả kho nhanh đối với đơn đang ở trạng thái Chờ thanh toán.');
            }
            $this->db->prepare(
                "UPDATE DON_HANG_ONLINE
                    SET TrangThai = 'da_huy',
                        LyDoHuy = :reason,
                        NgayHuy = NOW(),
                        CuocDVVC = 0,
                        TonKhoDaTru = 0,
                        NgayCapNhat = NOW()
                  WHERE MaDon = :code"
            )->execute([':reason' => $reason, ':code' => $code]);

            if ((int) ($row['TonKhoDaTru'] ?? 0) === 1) {
                $this->restockOrderFabricItems($code);
            }
            $this->releaseVoucherUsage($code);
            $this->addTrackingEvent(
                $code,
                (string) ($row['MaVanDon'] ?? ''),
                (string) ($row['DonViVanChuyen'] ?? ''),
                'admin_release_stock',
                $reason . '. Đã hoàn tồn kho vải & lượt Voucher.',
                'Quản trị Tiệm Vải Online'
            );
            $this->db->commit();
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $error;
        }
        return $this->getOrder($code) ?? [];
    }

    /** Hủy đơn chờ thanh toán VietQR ngay tại màn hình Checkout (hỗ trợ cả khách chưa đăng nhập nếu khớp SĐT). */
    public function cancelUnpaidFromCheckout(string $code, int $maKH, string $sdt = '', string $reason = ''): array
    {
        $code = strtoupper(trim($code));
        $reason = trim($reason) !== '' ? mb_substr(trim($reason), 0, 500, 'UTF-8') : 'Khách hủy đơn chưa thanh toán tại bước VietQR';

        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                'SELECT TrangThai, MaKH, SDT, TonKhoDaTru, MaVanDon, DonViVanChuyen FROM DON_HANG_ONLINE WHERE MaDon = :code FOR UPDATE'
            );
            $stmt->execute([':code' => $code]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$row) {
                throw new InvalidArgumentException('Không tìm thấy đơn hàng ' . $code . '.');
            }
            if ((string) ($row['TrangThai'] ?? '') !== 'cho_thanh_toan') {
                throw new InvalidArgumentException('Đơn hàng không còn ở trạng thái Chờ thanh toán.');
            }
            $rowMaKH = (int) ($row['MaKH'] ?? 0);
            $cleanSdt = preg_replace('/\D+/', '', $sdt) ?? '';
            $rowSdt = preg_replace('/\D+/', '', (string) ($row['SDT'] ?? '')) ?? '';
            $ownerMatch = ($maKH > 0 && $rowMaKH === $maKH)
                || ($rowMaKH === 0 && $cleanSdt !== '' && $cleanSdt === $rowSdt);
            if (!$ownerMatch) {
                throw new InvalidArgumentException('Bạn không có quyền hủy đơn hàng này.');
            }

            $this->db->prepare(
                "UPDATE DON_HANG_ONLINE
                    SET TrangThai = 'da_huy',
                        LyDoHuy = :reason,
                        NgayHuy = NOW(),
                        CuocDVVC = 0,
                        TonKhoDaTru = 0,
                        NgayCapNhat = NOW()
                  WHERE MaDon = :code"
            )->execute([':reason' => $reason, ':code' => $code]);

            if ((int) ($row['TonKhoDaTru'] ?? 0) === 1) {
                $this->restockOrderFabricItems($code);
            }
            $this->releaseVoucherUsage($code);
            $this->addTrackingEvent(
                $code,
                (string) ($row['MaVanDon'] ?? ''),
                (string) ($row['DonViVanChuyen'] ?? ''),
                'order_cancelled',
                $reason . '. Đã hoàn tồn kho vải & lượt Voucher ngay lập tức.',
                'Khách hàng'
            );
            $this->db->commit();
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $error;
        }
        return $this->getOrder($code) ?? [];
    }

    public function autoConfirmExpiredDeliveries(): int
    {
        // 1. Kiểu Shopee: ĐVVC đã giao (có POD) -> tự động hoàn tất sau 3 ngày nếu khách không bấm xác nhận
        $stmtPod = $this->db->prepare(
            "UPDATE DON_HANG_ONLINE
                SET TrangThai = 'da_giao', NgayGiaoThanhCong = NOW(), XacNhanGiaoBoi = 'tu_dong'
              WHERE TrangThai = 'cho_khach_xac_nhan'
                AND NgayShipperGiao IS NOT NULL
                AND DATE_ADD(NgayShipperGiao, INTERVAL 3 DAY) <= NOW()"
        );
        $stmtPod->execute();
        $updated = $stmtPod->rowCount();

        // 2. Fallback: Đơn đang giao quá thời hạn vận chuyển SLA
        $stmt = $this->db->prepare(
            "UPDATE DON_HANG_ONLINE
                SET TrangThai = 'da_giao', NgayGiaoThanhCong = NOW(), XacNhanGiaoBoi = 'tu_dong'
              WHERE TrangThai = 'dang_giao'
                AND NgayBatDauGiao IS NOT NULL
                AND CASE MaVanChuyen
                    WHEN 'economy' THEN DATE_ADD(NgayBatDauGiao, INTERVAL 6 DAY)
                    WHEN 'express' THEN DATE_ADD(NgayBatDauGiao, INTERVAL 2 DAY)
                    ELSE DATE_ADD(NgayBatDauGiao, INTERVAL 4 DAY)
                END <= NOW()"
        );
        $stmt->execute();
        $updated += $stmt->rowCount();

        if ($updated > 0) {
            $pending = $this->db->query(
                "SELECT MaDon FROM DON_HANG_ONLINE WHERE TrangThai = 'da_giao' AND XacNhanGiaoBoi = 'tu_dong' AND (HoaHongDaCong = 0 OR SoHoaDon IS NULL OR SoHoaDon = '')"
            )->fetchAll(PDO::FETCH_COLUMN);
            foreach ($pending as $code) {
                $this->issueInvoice((string) $code);
                $this->awardCommissions((string) $code);
            }
        }
        return $updated;
    }

    public function getOrder(string $code): ?array
    {
        $this->releaseExpiredUnpaidOrders(15);
        $this->autoConfirmExpiredDeliveries();
        $code = strtoupper(trim($code));
        $stmt = $this->db->prepare('SELECT * FROM DON_HANG_ONLINE WHERE MaDon = :code LIMIT 1');
        $stmt->execute([':code' => $code]);
        $order = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$order) {
            return null;
        }

        $items = $this->db->prepare('SELECT * FROM CT_DON_HANG_ONLINE WHERE MaDon = :code ORDER BY MaCT ASC');
        $items->execute([':code' => $code]);
        $order['items'] = $items->fetchAll(PDO::FETCH_ASSOC) ?: [];
        $order['trackingEvents'] = $this->getTrackingEvents($code);
        $order['returnRequest'] = $this->getLatestReturnRequestByOrder($code);
        $order['TongTienHang'] = (float) $order['TongTienHang'];
        $order['ChietKhau'] = (float) $order['ChietKhau'];
        $order['Voucher'] = (float) $order['Voucher'];
        $order['PhiVanChuyen'] = (float) $order['PhiVanChuyen'];
        $order['TongThanhToan'] = (float) $order['TongThanhToan'];
        return $order;
    }

    public function findOrderByContent(string $content): ?string
    {
        $upper = strtoupper($content);
        if (!preg_match('/AUR[0-9A-Z]{6}/', $upper, $match)) {
            return null;
        }
        $code = $match[0];
        $stmt = $this->db->prepare('SELECT MaDon FROM DON_HANG_ONLINE WHERE MaDon = :code LIMIT 1');
        $stmt->execute([':code' => $code]);
        $found = $stmt->fetchColumn();
        return $found ? (string) $found : null;
    }

    /**
     * Danh sách voucher đang hiệu lực để khách hàng chọn.
     *
     * @return array<int, array<string, mixed>>
     */
    public function listActiveVouchers(): array
    {
        try {
            $stmt = $this->db->query(
                "SELECT MaVoucher, MaCode, TenChuongTrinh, MoTaDieuKien, LoaiGiam,
                        GiaTriVoucher, HanSuDung, GioiHanLuot, SoLuotDaDung,
                        COALESCE(DonToiThieu, 0) AS DonToiThieu,
                        COALESCE(GiamToiDa, 0) AS GiamToiDa,
                        COALESCE(GioiHanMoiKhach, 1) AS GioiHanMoiKhach,
                        COALESCE(ApDungLoaiDon, 'all') AS ApDungLoaiDon,
                        COALESCE(ApDungSanPham, '') AS ApDungSanPham
                   FROM VOUCHER
                  WHERE TrangThai = 1
                    AND (HanSuDung IS NULL OR HanSuDung >= CURDATE())
                    AND SoLuotDaDung < GioiHanLuot
                  ORDER BY MaVoucher DESC"
            );
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
            return array_map(fn (array $row): array => $this->formatVoucher($row), $rows);
        } catch (Throwable $ignored) {
            return [];
        }
    }

    /**
     * Đánh giá toàn bộ voucher đang kích hoạt theo giỏ hàng hiện tại (chuẩn Shopee):
     * - Phân loại rõ voucher DÙNG ĐƯỢC (eligible=true, sắp xếp tiết kiệm cao nhất lên đầu)
     *   và voucher KHÔNG DÙNG ĐƯỢC (eligible=false, ghi rõ lý do: sai sản phẩm/nhóm vải,
     *   chưa đủ đơn tối thiểu, sai loại đơn, đã hết lượt hoặc đã dùng hết giới hạn cá nhân).
     *
     * @param array<int, array<string, mixed>> $items
     * @param array<string, mixed> $context
     * @return array<int, array<string, mixed>>
     */
    public function evaluateVouchersForCart(array $items, float $subtotal, array $context = []): array
    {
        try {
            $stmt = $this->db->query(
                "SELECT MaVoucher, MaCode, TenChuongTrinh, MoTaDieuKien, LoaiGiam,
                        GiaTriVoucher, HanSuDung, GioiHanLuot, SoLuotDaDung, TrangThai,
                        COALESCE(DonToiThieu, 0) AS DonToiThieu,
                        COALESCE(GiamToiDa, 0) AS GiamToiDa,
                        COALESCE(GioiHanMoiKhach, 1) AS GioiHanMoiKhach,
                        COALESCE(ApDungLoaiDon, 'all') AS ApDungLoaiDon,
                        COALESCE(ApDungSanPham, '') AS ApDungSanPham
                   FROM VOUCHER
                  WHERE TrangThai = 1
                  ORDER BY MaVoucher DESC"
            );
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable $ignored) {
            return [];
        }

        $today = date('Y-m-d');
        $orderType = trim((string) ($context['loaiDon'] ?? ''));
        $maKH = !empty($context['maKH']) ? (int) $context['maKH'] : 0;
        $normPhone = $this->normalizePhone((string) ($context['sdt'] ?? ''));
        $enrichedItems = $this->enrichItemsForVoucherMatching($items);

        $evaluated = [];
        foreach ($rows as $row) {
            $formatted = $this->formatVoucher($row);
            $eligible = true;
            $reason = '';
            $reasonCode = '';
            $matchedSubtotal = max(0.0, round($subtotal, 2));

            $expiry = trim((string) ($row['HanSuDung'] ?? ''));
            $limit = (int) ($row['GioiHanLuot'] ?? 0);
            $used = (int) ($row['SoLuotDaDung'] ?? 0);
            $apDung = trim((string) ($row['ApDungLoaiDon'] ?? 'all')) ?: 'all';
            $donToiThieu = (float) ($row['DonToiThieu'] ?? 0);
            $perCustomerLimit = (int) ($row['GioiHanMoiKhach'] ?? 1);

            if ($expiry !== '' && $expiry < $today) {
                $eligible = false;
                $reason = 'Mã đã hết hạn sử dụng (' . date('d/m/Y', strtotime($expiry)) . ').';
                $reasonCode = 'expired';
            } elseif ($limit > 0 && $used >= $limit) {
                $eligible = false;
                $reason = 'Mã đã hết lượt phát hành.';
                $reasonCode = 'depleted';
            } elseif ($apDung !== 'all' && $orderType !== '' && $apDung !== $orderType) {
                $eligible = false;
                $scopeLabel = $apDung === 'dat_may' ? 'đơn Đặt may thành phẩm' : 'đơn Mua vải';
                $reason = 'Chỉ áp dụng cho ' . $scopeLabel . '.';
                $reasonCode = 'order_type';
            } else {
                // Kiểm tra phạm vi sản phẩm / nhóm vải (ApDungSanPham)
                $matchInfo = $this->computeMatchedSubtotalForVoucher($row, $enrichedItems, $subtotal);
                $matchedSubtotal = (float) $matchInfo['subtotal'];
                if (!$matchInfo['matched']) {
                    $eligible = false;
                    $reason = 'Chỉ áp dụng cho sản phẩm: ' . $matchInfo['scopeText'] . ' (đơn hiện tại chưa có sản phẩm phù hợp).';
                    $reasonCode = 'product_mismatch';
                } elseif ($donToiThieu > 0 && $matchedSubtotal + 0.01 < $donToiThieu) {
                    $eligible = false;
                    $missing = ceil($donToiThieu - $matchedSubtotal);
                    $scopeHint = $matchInfo['scopeText'] !== '' ? (' sản phẩm áp dụng (' . $matchInfo['scopeText'] . ')') : '';
                    $reason = 'Mua thêm ' . number_format($missing, 0, ',', '.') . '₫' . $scopeHint . ' để dùng mã (tối thiểu ' . number_format($donToiThieu, 0, ',', '.') . '₫).';
                    $reasonCode = 'min_order';
                } elseif ($perCustomerLimit > 0 && ($maKH > 0 || $normPhone !== '')) {
                    $usedByCustomer = $this->countCustomerVoucherUsage((int) $row['MaVoucher'], $maKH > 0 ? $maKH : null, $normPhone);
                    if ($usedByCustomer >= $perCustomerLimit) {
                        $eligible = false;
                        $reason = 'Bạn đã dùng hết lượt cho mã này (' . $usedByCustomer . '/' . $perCustomerLimit . ').';
                        $reasonCode = 'customer_limit';
                    }
                }
            }

            $applied = $eligible && $matchedSubtotal > 0 ? $this->applyVoucher($row, $matchedSubtotal) : $formatted;
            $formatted['eligible'] = $eligible;
            $formatted['reason'] = $reason;
            $formatted['reasonCode'] = $reasonCode;
            $formatted['matchedSubtotal'] = $matchedSubtotal;
            $formatted['estimatedDiscount'] = $eligible ? (float) ($applied['discount'] ?? 0) : 0.0;
            $formatted['discount'] = $formatted['estimatedDiscount'];
            $evaluated[] = $formatted;
        }

        usort($evaluated, static function (array $a, array $b): int {
            if ($a['eligible'] !== $b['eligible']) {
                return $a['eligible'] ? -1 : 1;
            }
            if ($a['eligible'] && $b['eligible']) {
                $diff = ($b['estimatedDiscount'] ?? 0) <=> ($a['estimatedDiscount'] ?? 0);
                if ($diff !== 0) return $diff;
            }
            return ($b['maVoucher'] ?? 0) <=> ($a['maVoucher'] ?? 0);
        });

        return $evaluated;
    }

    /**
     * Làm giàu danh sách item trong giỏ (tra thêm NhomSP & MaSKU từ DB theo MaVai) để so khớp voucher theo sản phẩm.
     *
     * @param array<int, array<string, mixed>> $items
     * @return array<int, array<string, mixed>>
     */
    private function enrichItemsForVoucherMatching(array $items): array
    {
        if ($items === []) {
            return [];
        }

        // Lấy map MaVaiCode / MaSKU -> NhomSP, TenSP
        $catalogMap = [];
        try {
            $rows = $this->db->query(
                "SELECT bt.MaVaiCode, bt.MaSKU, sp.TenSP, sp.NhomSP
                   FROM BIEN_THE_SP bt
                   LEFT JOIN SAN_PHAM sp ON sp.MaSP = bt.MaSP"
            )->fetchAll(PDO::FETCH_ASSOC) ?: [];
            foreach ($rows as $r) {
                foreach ([(string) ($r['MaVaiCode'] ?? ''), (string) ($r['MaSKU'] ?? '')] as $rawCode) {
                    $norm = strtoupper(ltrim(trim($rawCode), '#'));
                    if ($norm !== '') {
                        $catalogMap[$norm] = [
                            'nhomSP' => (string) ($r['NhomSP'] ?? ''),
                            'tenSP'  => (string) ($r['TenSP'] ?? ''),
                        ];
                    }
                }
            }
        } catch (Throwable $ignored) {}

        $out = [];
        foreach ($items as $item) {
            if (!is_array($item)) continue;
            $maVai = (string) ($item['maVai'] ?? $item['MaVai'] ?? '');
            $normCode = strtoupper(ltrim(trim($maVai), '#'));
            $meta = $catalogMap[$normCode] ?? ['nhomSP' => '', 'tenSP' => ''];

            $tenSP = (string) ($item['tenSP'] ?? $item['TenSP'] ?? $meta['tenSP']);
            $loaiHang = (string) ($item['loaiHang'] ?? $item['LoaiHang'] ?? 'vai');
            $soMet = (float) ($item['soMet'] ?? $item['SoMet'] ?? $item['soLuong'] ?? $item['SoLuong'] ?? 1);
            $donGia = (float) ($item['donGia'] ?? $item['DonGia'] ?? 0);
            $lineTotal = isset($item['thanhTien'])
                ? (float) $item['thanhTien']
                : (isset($item['ThanhTien'])
                    ? (float) $item['ThanhTien']
                    : (isset($item['lineTotal']) ? (float) $item['lineTotal'] : round($soMet * $donGia, 2)));

            // Áp chiết khấu sỉ 10% nếu mua >= 15m (trừ khi đã truyền thành tiền sau chiết khấu)
            if (!isset($item['thanhTien']) && !isset($item['ThanhTien']) && !isset($item['lineTotal']) && $loaiHang !== 'cong_may' && $soMet >= 15.0) {
                $lineTotal = round($lineTotal * 0.9, 2);
            }

            $out[] = [
                'maVai'     => $maVai,
                'normCode'  => $normCode,
                'tenSP'     => $tenSP,
                'nhomSP'    => (string) ($item['nhomSP'] ?? $meta['nhomSP']),
                'loaiHang'  => $loaiHang,
                'thanhTien' => max(0.0, $lineTotal),
            ];
        }
        return $out;
    }

    /**
     * So khớp phạm vi sản phẩm (ApDungSanPham) của voucher với giỏ hàng hiện tại.
     *
     * @param array<string, mixed> $voucher
     * @param array<int, array<string, mixed>> $enrichedItems
     * @return array{matched:bool, subtotal:float, scopeText:string}
     */
    private function computeMatchedSubtotalForVoucher(array $voucher, array $enrichedItems, float $fallbackSubtotal): array
    {
        $rawScope = trim((string) ($voucher['ApDungSanPham'] ?? ''));
        if ($rawScope === '' || strtolower($rawScope) === 'all') {
            return ['matched' => true, 'subtotal' => max(0.0, round($fallbackSubtotal, 2)), 'scopeText' => ''];
        }

        $tokens = array_values(array_filter(array_map('trim', preg_split('/[,;|]+/', $rawScope) ?: [])));
        if ($tokens === []) {
            return ['matched' => true, 'subtotal' => max(0.0, round($fallbackSubtotal, 2)), 'scopeText' => ''];
        }
        $scopeText = implode(', ', $tokens);

        if ($enrichedItems === []) {
            return ['matched' => false, 'subtotal' => 0.0, 'scopeText' => $scopeText];
        }

        $matchedSum = 0.0;
        $matchedAny = false;
        foreach ($enrichedItems as $item) {
            $itemCode = (string) ($item['normCode'] ?? '');
            $haystack = mb_strtolower(
                trim(($item['tenSP'] ?? '') . ' ' . ($item['nhomSP'] ?? '') . ' ' . ($item['maVai'] ?? '')),
                'UTF-8'
            );
            $itemMatched = false;
            foreach ($tokens as $tok) {
                $tokCleanCode = strtoupper(ltrim($tok, '#'));
                $tokLower = mb_strtolower($tok, 'UTF-8');
                if (($itemCode !== '' && $tokCleanCode !== '' && ($itemCode === $tokCleanCode || str_contains($itemCode, $tokCleanCode)))
                    || ($tokLower !== '' && str_contains($haystack, $tokLower))) {
                    $itemMatched = true;
                    break;
                }
            }
            if ($itemMatched) {
                $matchedAny = true;
                $matchedSum += (float) ($item['thanhTien'] ?? 0);
            }
        }

        return [
            'matched'   => $matchedAny,
            'subtotal'  => round(min($matchedSum, max(0.0, $fallbackSubtotal)), 2),
            'scopeText' => $scopeText,
        ];
    }

    /**
     * Kiểm tra mã voucher chặt chẽ (sản phẩm áp dụng, đơn tối thiểu, trần giảm tối đa, loại đơn, giới hạn mỗi khách) và tính số tiền giảm.
     *
     * @param array<string, mixed> $context ['loaiDon' => 'mua_vai'|'dat_may', 'maKH' => int|null, 'sdt' => string, 'items' => array]
     * @return array<string, mixed>
     */
    public function validateVoucher(string $code, float $subtotal, array $context = []): array
    {
        $code = strtoupper(trim($code));
        if ($code === '') {
            throw new InvalidArgumentException('Vui lòng nhập mã voucher.');
        }

        $stmt = $this->db->prepare('SELECT * FROM VOUCHER WHERE UPPER(MaCode) = :code LIMIT 1');
        $stmt->execute([':code' => $code]);
        $voucher = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$voucher) {
            throw new InvalidArgumentException('Mã voucher "' . $code . '" không tồn tại.');
        }
        if ((int) ($voucher['TrangThai'] ?? 0) !== 1) {
            throw new InvalidArgumentException('Mã voucher "' . $code . '" đang tạm ngưng.');
        }
        $expiry = trim((string) ($voucher['HanSuDung'] ?? ''));
        if ($expiry !== '' && $expiry < date('Y-m-d')) {
            throw new InvalidArgumentException('Mã voucher "' . $code . '" đã hết hạn sử dụng.');
        }
        $limit = (int) ($voucher['GioiHanLuot'] ?? 0);
        $used = (int) ($voucher['SoLuotDaDung'] ?? 0);
        if ($limit > 0 && $used >= $limit) {
            throw new InvalidArgumentException('Mã voucher "' . $code . '" đã hết lượt sử dụng.');
        }
        if ($subtotal <= 0) {
            throw new InvalidArgumentException('Chưa có sản phẩm để áp dụng voucher.');
        }

        // 1. Kiểm tra phạm vi loại đơn (all / mua_vai / dat_may)
        $apDung = trim((string) ($voucher['ApDungLoaiDon'] ?? 'all')) ?: 'all';
        $orderType = trim((string) ($context['loaiDon'] ?? ''));
        if ($apDung !== 'all' && $orderType !== '' && $apDung !== $orderType) {
            $scopeLabel = $apDung === 'dat_may' ? 'đơn Đặt may thành phẩm' : 'đơn Mua vải';
            throw new InvalidArgumentException('Mã "' . $code . '" chỉ áp dụng cho ' . $scopeLabel . '.');
        }

        // 2. Kiểm tra phạm vi sản phẩm / nhóm vải áp dụng (ApDungSanPham - logic Shopee)
        $effectiveSubtotal = $subtotal;
        $rawItems = is_array($context['items'] ?? null) ? $context['items'] : [];
        $enrichedItems = $this->enrichItemsForVoucherMatching($rawItems);
        $matchInfo = $this->computeMatchedSubtotalForVoucher($voucher, $enrichedItems, $subtotal);
        if (!$matchInfo['matched']) {
            throw new InvalidArgumentException(
                'Mã "' . $code . '" chỉ áp dụng cho sản phẩm: ' . $matchInfo['scopeText'] . '. Giỏ hàng hiện tại chưa có sản phẩm phù hợp.'
            );
        }
        $effectiveSubtotal = (float) $matchInfo['subtotal'];

        // 3. Kiểm tra giá trị đơn tối thiểu (tính trên phần sản phẩm hợp lệ)
        $donToiThieu = (float) ($voucher['DonToiThieu'] ?? 0);
        if ($donToiThieu > 0 && $effectiveSubtotal + 0.01 < $donToiThieu) {
            $missing = ceil($donToiThieu - $effectiveSubtotal);
            $scopeNote = $matchInfo['scopeText'] !== '' ? (' nhóm ' . $matchInfo['scopeText']) : '';
            throw new InvalidArgumentException(
                'Mã "' . $code . '" yêu cầu tối thiểu ' . number_format($donToiThieu, 0, ',', '.') . '₫' . $scopeNote . ' (còn thiếu ' . number_format($missing, 0, ',', '.') . '₫).'
            );
        }

        // 4. Kiểm tra giới hạn lượt dùng mỗi khách hàng (theo MaKH hoặc SDT chuẩn hóa)
        $perCustomerLimit = (int) ($voucher['GioiHanMoiKhach'] ?? 1);
        $maKH = !empty($context['maKH']) ? (int) $context['maKH'] : 0;
        $normPhone = $this->normalizePhone((string) ($context['sdt'] ?? ''));
        if ($perCustomerLimit > 0 && ($maKH > 0 || $normPhone !== '')) {
            $usedByCustomer = $this->countCustomerVoucherUsage((int) $voucher['MaVoucher'], $maKH > 0 ? $maKH : null, $normPhone);
            if ($usedByCustomer >= $perCustomerLimit) {
                throw new InvalidArgumentException(
                    'Bạn đã dùng hết lượt cho mã "' . $code . '" (tối đa ' . $perCustomerLimit . ' lượt/khách).'
                );
            }
        }

        $result = $this->applyVoucher($voucher, $effectiveSubtotal);
        $result['matchedSubtotal'] = $effectiveSubtotal;
        return $result;
    }

    private function normalizePhone(string $sdt): string
    {
        return preg_replace('/\D+/', '', trim($sdt)) ?? '';
    }

    private function countCustomerVoucherUsage(int $maVoucher, ?int $maKH, string $normPhone): int
    {
        try {
            if ($maKH !== null && $maKH > 0 && $normPhone !== '') {
                $stmt = $this->db->prepare(
                    'SELECT COUNT(*) FROM LICH_SU_VOUCHER WHERE MaVoucher = :mv AND (MaKH = :kh OR SDT = :sdt)'
                );
                $stmt->execute([':mv' => $maVoucher, ':kh' => $maKH, ':sdt' => $normPhone]);
            } elseif ($maKH !== null && $maKH > 0) {
                $stmt = $this->db->prepare(
                    'SELECT COUNT(*) FROM LICH_SU_VOUCHER WHERE MaVoucher = :mv AND MaKH = :kh'
                );
                $stmt->execute([':mv' => $maVoucher, ':kh' => $maKH]);
            } elseif ($normPhone !== '') {
                $stmt = $this->db->prepare(
                    'SELECT COUNT(*) FROM LICH_SU_VOUCHER WHERE MaVoucher = :mv AND SDT = :sdt'
                );
                $stmt->execute([':mv' => $maVoucher, ':sdt' => $normPhone]);
            } else {
                return 0;
            }
            return (int) $stmt->fetchColumn();
        } catch (Throwable $ignored) {
            return 0;
        }
    }

    /** Ghi nhận lượt sử dụng voucher idempotent theo MaDon. */
    private function recordVoucherUsage(int $maVoucher, string $code, ?int $maKH, string $sdt): void
    {
        try {
            $stmt = $this->db->prepare(
                'INSERT IGNORE INTO LICH_SU_VOUCHER (MaVoucher, MaDon, MaKH, SDT) VALUES (:mv, :maDon, :maKH, :sdt)'
            );
            $stmt->execute([
                ':mv'    => $maVoucher,
                ':maDon' => strtoupper(trim($code)),
                ':maKH'  => ($maKH !== null && $maKH > 0) ? $maKH : null,
                ':sdt'   => $this->normalizePhone($sdt) ?: null,
            ]);
            if ($stmt->rowCount() === 1) {
                $this->db->prepare('UPDATE VOUCHER SET SoLuotDaDung = SoLuotDaDung + 1 WHERE MaVoucher = :id')
                    ->execute([':id' => $maVoucher]);
            }
        } catch (Throwable $ignored) {}
    }

    /** Hoàn trả lượt sử dụng voucher khi đơn hàng bị hủy. */
    private function releaseVoucherUsage(string $code): void
    {
        try {
            $code = strtoupper(trim($code));
            $stmt = $this->db->prepare('SELECT MaVoucher FROM LICH_SU_VOUCHER WHERE MaDon = :maDon LIMIT 1');
            $stmt->execute([':maDon' => $code]);
            $maVoucher = (int) ($stmt->fetchColumn() ?: 0);
            if ($maVoucher > 0) {
                $del = $this->db->prepare('DELETE FROM LICH_SU_VOUCHER WHERE MaDon = :maDon');
                $del->execute([':maDon' => $code]);
                if ($del->rowCount() > 0) {
                    $this->db->prepare('UPDATE VOUCHER SET SoLuotDaDung = GREATEST(0, SoLuotDaDung - 1) WHERE MaVoucher = :id')
                        ->execute([':id' => $maVoucher]);
                }
            }
        } catch (Throwable $ignored) {}
    }

    /**
     * @param array<string, mixed> $voucher
     * @return array<string, mixed>
     */
    private function applyVoucher(array $voucher, float $subtotal): array
    {
        $formatted = $this->formatVoucher($voucher);
        $subtotal = round(max(0, $subtotal), 2);

        if ($formatted['loaiGiam'] === '%') {
            $discount = $subtotal * ($formatted['giaTri'] / 100);
            if ($formatted['giamToiDa'] > 0) {
                $discount = min($discount, $formatted['giamToiDa']);
            }
        } else {
            $discount = $formatted['giaTri'];
        }

        $formatted['discount'] = round(min($discount, $subtotal), 2);
        return $formatted;
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private function formatVoucher(array $row): array
    {
        $type = (string) ($row['LoaiGiam'] ?? '%') === '%' ? '%' : 'VND';
        return [
            'maVoucher' => (int) ($row['MaVoucher'] ?? 0),
            'maCode' => (string) ($row['MaCode'] ?? ''),
            'tenChuongTrinh' => (string) ($row['TenChuongTrinh'] ?? ''),
            'moTaDieuKien' => (string) ($row['MoTaDieuKien'] ?? ''),
            'loaiGiam' => $type,
            'giaTri' => (float) ($row['GiaTriVoucher'] ?? 0),
            'hanSuDung' => $row['HanSuDung'] ?? null,
            'gioiHanLuot' => (int) ($row['GioiHanLuot'] ?? 0),
            'soLuotDaDung' => (int) ($row['SoLuotDaDung'] ?? 0),
            'donToiThieu' => (float) ($row['DonToiThieu'] ?? 0),
            'giamToiDa' => (float) ($row['GiamToiDa'] ?? 0),
            'gioiHanMoiKhach' => (int) ($row['GioiHanMoiKhach'] ?? 1),
            'apDungLoaiDon' => (string) ($row['ApDungLoaiDon'] ?? 'all'),
            'apDungSanPham' => trim((string) ($row['ApDungSanPham'] ?? '')),
            'discount' => 0.0,
        ];
    }

    /**
     * Đánh dấu đã thanh toán (idempotent) và cộng hoa hồng affiliate.
     */
    public function markPaid(string $code, string $bankRef = '', ?float $paidAmount = null): array
    {
        $code = strtoupper(trim($code));
        $shouldAwardCommission = true;
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare('SELECT * FROM DON_HANG_ONLINE WHERE MaDon = :code FOR UPDATE');
            $stmt->execute([':code' => $code]);
            $order = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$order) {
                throw new InvalidArgumentException('Không tìm thấy đơn hàng ' . $code . '.');
            }
            if ($order['TrangThai'] === 'da_huy') {
                $shouldAwardCommission = false;
                $this->db->commit();
            } elseif (in_array($order['TrangThai'], ['da_thanh_toan', 'dang_giao', 'da_giao', 'hoan_tat'], true)) {
                // Retry hoa hồng nếu lần xử lý thanh toán trước gặp lỗi.
                $this->db->commit();
            } else {
                if ($paidAmount !== null && $paidAmount > 0 && $paidAmount + 0.5 < (float) $order['TongThanhToan']) {
                    throw new InvalidArgumentException(
                        'Số tiền chuyển khoản (' . number_format($paidAmount, 0, ',', '.') . 'đ) nhỏ hơn giá trị đơn hàng.'
                    );
                }

                $update = $this->db->prepare(
                    "UPDATE DON_HANG_ONLINE
                        SET TrangThai = 'da_thanh_toan', MaGiaoDichNH = :bankRef, NgayCapNhat = NOW()
                      WHERE MaDon = :code"
                );
                $update->execute([
                    ':bankRef' => $bankRef !== '' ? mb_substr($bankRef, 0, 120) : ('BANK-' . date('YmdHis')),
                    ':code' => $code,
                ]);

                // Ghi nhận lượt voucher idempotent (nếu đơn tạo trước khi bật lịch sử)
                if (!empty($order['MaVoucher'])) {
                    $this->recordVoucherUsage(
                        (int) $order['MaVoucher'],
                        $code,
                        !empty($order['MaKH']) ? (int) $order['MaKH'] : null,
                        (string) ($order['SDT'] ?? '')
                    );
                }
                $this->db->commit();
            }
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $error;
        }

        // Chỉ cộng hoa hồng & tiền công may khi đơn hoàn tất (da_giao / hoan_tat), không cộng sớm ở bước vừa chuyển khoản.
        return $this->getOrder($code) ?? [];
    }

    /**
     * Cộng tiền hoa hồng Affiliate (5% tiền vải) VÀ tiền công may thành phẩm (100% tiền công may)
     * cho Thợ may khi đơn hàng hoàn tất (da_giao / hoan_tat). Chạy idempotent, không cộng trùng.
     */
    public function awardCommissions(string $code, bool $forceCheck = false): void
    {
        $order = $this->getOrder($code);
        if (!$order) {
            return;
        }
        // Chỉ thanh toán vào ví Thợ may khi đơn đã hoàn tất giao hàng
        if (!in_array((string) ($order['TrangThai'] ?? ''), ['da_giao', 'hoan_tat'], true)) {
            return;
        }
        if (!$forceCheck && (int) ($order['HoaHongDaCong'] ?? 0) === 1) {
            return;
        }

        $isTailoring = (($order['LoaiDon'] ?? 'mua_vai') === 'dat_may');
        $maThoMay = !empty($order['MaThoMay']) ? (int) $order['MaThoMay'] : 0;

        // Nếu đơn đặt may thiếu RefCode trên dòng vải -> lấy AffiliateCode của Thợ may sở hữu mẫu
        $tailorAffiliateCode = '';
        if ($isTailoring && $maThoMay > 0) {
            try {
                $st = $this->db->prepare('SELECT AffiliateCode FROM NHAN_VIEN WHERE MaNV = :id LIMIT 1');
                $st->execute([':id' => $maThoMay]);
                $tailorAffiliateCode = trim((string) ($st->fetchColumn() ?: ''));
            } catch (Throwable $ignored) {}
        }

        // 1. Gom hoa hồng 5% cho các dòng vải có mã giới thiệu Affiliate (hoặc trực tiếp theo MaThoMay trên đơn đặt may)
        $byReferral = [];
        $directTailorFabricCommission = 0.0;
        // 2. Gom tổng tiền công may cho đơn đặt may thành phẩm
        $tailoringFeeTotal = 0.0;
        foreach ($order['items'] as $item) {
            $lineType = (string) ($item['LoaiHang'] ?? 'vai');
            if ($lineType === 'cong_may') {
                $fee = (float) ($item['ThanhTien'] ?? 0);
                if ($fee <= 0) {
                    $qty = (float) ($item['SoLuong'] ?? $item['SoMet'] ?? 1);
                    $fee = round($qty * (float) ($item['DonGia'] ?? 0), 2);
                }
                $tailoringFeeTotal += $fee;
                continue;
            }
            if ($lineType !== 'vai') {
                continue;
            }
            $amount = round((float) $item['SoMet'] * (float) $item['DonGia'] * 0.05, 2);
            if ($amount <= 0) continue;

            $refCode = trim((string) ($item['RefCode'] ?? ''));
            if ($refCode === '' && $isTailoring && $tailorAffiliateCode !== '') {
                $refCode = $tailorAffiliateCode;
            }
            if ($refCode !== '') {
                $key = mb_strtolower($refCode);
                if (!isset($byReferral[$key])) {
                    $byReferral[$key] = ['refCode' => $refCode, 'commission' => 0.0];
                }
                $byReferral[$key]['commission'] += $amount;
            } elseif ($isTailoring && $maThoMay > 0) {
                $directTailorFabricCommission += $amount;
            }
        }
        $tailoringFeeTotal = round($tailoringFeeTotal, 2);
        $directTailorFabricCommission = round($directTailorFabricCommission, 2);

        if ($byReferral === [] && $directTailorFabricCommission <= 0 && ($tailoringFeeTotal <= 0 || $maThoMay <= 0)) {
            $this->db->prepare('UPDATE DON_HANG_ONLINE SET HoaHongDaCong = 1 WHERE MaDon = :code')
                ->execute([':code' => $code]);
            return;
        }

        try {
            require_once __DIR__ . '/../../../Config/database.php';
            require_once __DIR__ . '/../../Lookbook&Affiliate/Models/AffiliateModel.php';
            $affiliate = new \App\Modules\LookbookAffiliate\Models\AffiliateModel();

            // 1a. Cộng hoa hồng giới thiệu vải 5% theo mã Affiliate (MaDonHangCode = $code)
            foreach ($byReferral as $commission) {
                $affiliate->awardOrderCommission(
                    $commission['refCode'],
                    $code,
                    round((float) $commission['commission'], 2)
                );
            }

            // 1b. Cộng hoa hồng 5% tiền vải trực tiếp cho Thợ may sở hữu mẫu đặt may (nếu chưa có AffiliateCode)
            if ($directTailorFabricCommission > 0 && $maThoMay > 0) {
                $affiliate->awardOrderCommissionByEmployee(
                    $maThoMay,
                    $code,
                    $directTailorFabricCommission
                );
            }

            // 2. Cộng tiền công may thành phẩm cho Thợ may (MaDonHangCode = 'MAY-' . $code)
            if ($isTailoring && $maThoMay > 0 && $tailoringFeeTotal > 0) {
                $affiliate->awardTailoringFee(
                    $maThoMay,
                    $code,
                    $tailoringFeeTotal,
                    'Tiền công may thành phẩm đơn ' . $code
                );
            }

            $this->db->prepare('UPDATE DON_HANG_ONLINE SET HoaHongDaCong = 1 WHERE MaDon = :code')
                ->execute([':code' => $code]);
        } catch (Throwable $error) {
            error_log('Không cộng được hoa hồng/tiền công may cho đơn ' . $code . ': ' . $error->getMessage());
        }
    }

    /**
     * Tự động rà soát & bù tiền công may + hoa hồng cho các đơn đã hoàn tất trước đó
     * nhưng chưa được cộng vào ví Thợ may (chạy idempotent an toàn).
     */
    public function syncPendingTailorPayouts(): void
    {
        try {
            $stmt = $this->db->query(
                "SELECT MaDon FROM DON_HANG_ONLINE
                  WHERE TrangThai IN ('da_giao', 'hoan_tat')
                  ORDER BY NgayGiaoThanhCong DESC, NgayTao DESC
                  LIMIT 100"
            );
            $codes = $stmt->fetchAll(PDO::FETCH_COLUMN) ?: [];
            foreach ($codes as $code) {
                $this->awardCommissions((string) $code, true);
            }
        } catch (Throwable $ignored) {}
    }

    private function normalizeItems(array $items): array
    {
        $result = [];
        foreach ($items as $raw) {
            if (!is_array($raw)) {
                continue;
            }
            $lineType = ($raw['loaiHang'] ?? 'vai') === 'cong_may' ? 'cong_may' : 'vai';
            $soMet = round((float) ($raw['soMet'] ?? 0), 2);
            $donGia = round((float) ($raw['donGia'] ?? 0), 2);
            if ($soMet < ($lineType === 'cong_may' ? 1 : 0.5) || $donGia <= 0) {
                continue;
            }

            $threshold = (float) ($raw['wholesaleThreshold'] ?? 15);
            $discount = (float) ($raw['wholesaleDiscount'] ?? 0.10);
            if ($threshold <= 0) {
                $threshold = 15;
            }
            $discount = $lineType === 'vai' ? max(0, min(0.6, $discount)) : 0;

            $rawTotal = $soMet * $donGia;
            $thanhTien = $soMet >= $threshold ? $rawTotal * (1 - $discount) : $rawTotal;
            $thanhTien = round($thanhTien, 2);

            $result[] = [
                'maVai' => mb_substr(trim((string) ($raw['maVai'] ?? '')), 0, 60),
                'tenSP' => mb_substr(trim((string) ($raw['tenSP'] ?? 'Vải Tiệm Vải Online')), 0, 255),
                'soMet' => $soMet,
                'donGia' => $donGia,
                'chietKhau' => round($rawTotal - $thanhTien, 2),
                'thanhTien' => $thanhTien,
                'refCode' => mb_substr(trim((string) ($raw['refCode'] ?? '')), 0, 60),
                'hinhAnh' => mb_substr(trim((string) ($raw['img'] ?? $raw['hinhAnh'] ?? '')), 0, 2000),
                'dinhLuong' => mb_substr(trim((string) ($raw['dinhLuong'] ?? '')), 0, 120),
                'mauSac' => mb_substr(trim((string) ($raw['mauSac'] ?? '')), 0, 120),
                'khoVai' => mb_substr(trim((string) ($raw['khoVai'] ?? $raw['chatLieuSize'] ?? '')), 0, 120),
                'loaiHang' => $lineType,
                'soLuong' => round((float)($raw['soLuong'] ?? ($lineType === 'cong_may' ? $soMet : 1)), 2),
                'donViTinh' => mb_substr(trim((string)($raw['donViTinh'] ?? ($lineType === 'cong_may' ? 'bộ' : 'm'))), 0, 20),
                'sizeCode' => mb_substr(trim((string)($raw['sizeCode'] ?? '')), 0, 10),
                'maBienThe' => (int)($raw['maBienThe'] ?? 0),
                'maLookBook' => (int)($raw['maLookBook'] ?? 0),
            ];
        }

        if (!$result) {
            throw new InvalidArgumentException('Giỏ hàng không có sản phẩm hợp lệ (số mét tối thiểu 0.5m).');
        }
        if (count($result) > 50) {
            throw new InvalidArgumentException('Một đơn hàng tối đa 50 dòng sản phẩm.');
        }
        return $result;
    }

    /** Build server-priced fabric and sewing lines from an approved Lookbook design. */
    private function buildTailoringLines(array &$orderMeta, int $maKH): array
    {
        require_once __DIR__ . '/../../Lookbook&Affiliate/Models/LookbookModel.php';
        $lookbookId = (int)($orderMeta['maLookBook'] ?? 0);
        $sizeCode = strtoupper(trim((string)($orderMeta['sizeCode'] ?? '')));
        $quantity = (int)($orderMeta['quantity'] ?? 1);
        if ($lookbookId <= 0 || !in_array($sizeCode, ['XS', 'S', 'M', 'L', 'XL', 'XXL'], true) || $quantity < 1 || $quantity > 10) {
            throw new InvalidArgumentException('Mẫu, size hoặc số lượng đặt may không hợp lệ.');
        }

        $designStmt = $this->db->prepare("SELECT lb.MaLookBook, lb.TenLookBook, lb.DanhMuc, lb.GiaCongMay, lb.URLHinhAnh,
                nv.MaNV, nv.AffiliateCode, bt.MaBienThe, bt.MaVaiCode, bt.MaSKU, bt.MauSac, bt.ChatLieuSize, sp.TenSP,
                bg.GiaVai, cv.SoMetTon
            FROM LOOKBOOK lb
            JOIN NHANVIEN_LOOKBOOK nvlb ON nvlb.MaLookBook = lb.MaLookBook
            JOIN NHAN_VIEN nv ON nv.MaNV = nvlb.MaNV
            JOIN BIEN_THE_SP bt ON bt.MaBienThe = lb.MaBienThe
            JOIN SAN_PHAM sp ON sp.MaSP = bt.MaSP
            LEFT JOIN (SELECT MaBienThe, MIN(DonGia) AS GiaVai FROM BANG_GIA WHERE LoaiKhach IN ('Khách lẻ', 'Bán lẻ Web') GROUP BY MaBienThe) bg ON bg.MaBienThe = bt.MaBienThe
            LEFT JOIN (SELECT MaBienThe, SUM(CASE WHEN DoDaiConLai > 0 THEN DoDaiConLai ELSE 0 END) AS SoMetTon FROM CUON_VAI GROUP BY MaBienThe) cv ON cv.MaBienThe = bt.MaBienThe
            WHERE lb.MaLookBook = ? AND lb.TrangThaiDuyet = 'Đã duyệt'
            LIMIT 1");
        $designStmt->execute([$lookbookId]);
        $design = $designStmt->fetch(PDO::FETCH_ASSOC);
        if (!$design || (float)$design['GiaCongMay'] <= 0) {
            throw new InvalidArgumentException('Mẫu này chưa mở nhận đặt may.');
        }

        // Chặn thợ may tự đặt may thành phẩm từ chính mẫu Lookbook của mình đăng
        if ($maKH > 0 && (int) ($design['MaNV'] ?? 0) > 0) {
            $ownerStmt = $this->db->prepare('SELECT MaNV FROM KHACH_HANG WHERE MaKH = ? LIMIT 1');
            $ownerStmt->execute([$maKH]);
            $customerMaNV = (int) ($ownerStmt->fetchColumn() ?: 0);
            if ($customerMaNV > 0 && $customerMaNV === (int) $design['MaNV']) {
                throw new InvalidArgumentException('Bạn không thể tự đặt may thành phẩm từ mẫu Lookbook do chính mình đăng tải.');
            }
        }

        $sizeStmt = $this->db->prepare('SELECT 1 FROM LOOKBOOK_SIZE_CHART WHERE MaLookBook = ? AND SizeCode = ?');
        $sizeStmt->execute([$lookbookId, $sizeCode]);
        if (!$sizeStmt->fetchColumn()) throw new InvalidArgumentException('Size này hiện không có trong bảng size của mẫu.');

        $maBienThe = (int)$design['MaBienThe'];
        $metMoiBo = \App\Modules\LookbookAffiliate\Models\LookbookModel::estimateFabricMeters(
            (string)$design['DanhMuc'], $sizeCode, self::parseFabricWidth((string)$design['ChatLieuSize'])
        );
        $totalMeters = round($metMoiBo * $quantity, 1);
        if ((float)$design['SoMetTon'] < $totalMeters) {
            throw new InvalidArgumentException('Kho không đủ vải cho số lượng và size đã chọn. Cần khoảng ' . number_format($totalMeters, 1, ',', '.') . 'm.');
        }
        if ((float)$design['GiaVai'] <= 0) throw new InvalidArgumentException('Loại vải này chưa có giá bán lẻ.');

        $orderMeta['maThoMay'] = (int)$design['MaNV'];
        $orderMeta['maLookBook'] = $lookbookId;
        $orderMeta['sizeCode'] = $sizeCode;
        $orderMeta['quantity'] = $quantity;
        $orderMeta['metMoiBo'] = $metMoiBo;
        $orderMeta['soMetVai'] = $totalMeters;

        $resolvedRefCode = trim((string) ($orderMeta['refCode'] ?? ''));
        if ($resolvedRefCode === '') {
            $resolvedRefCode = trim((string) ($design['AffiliateCode'] ?? ''));
        }

        return [
            [
                'loaiHang' => 'vai', 'maVai' => (string)($design['MaVaiCode'] ?: ('#' . $design['MaSKU'])),
                'tenSP' => 'Vải cho mẫu: ' . $design['TenLookBook'], 'soMet' => $totalMeters,
                'donGia' => (float)$design['GiaVai'], 'img' => (string)$design['URLHinhAnh'],
                'dinhLuong' => "Size {$sizeCode}, {$quantity} bộ × {$metMoiBo}m/bộ", 'mauSac' => (string)$design['MauSac'],
                'khoVai' => (string)$design['ChatLieuSize'], 'maBienThe' => $maBienThe,
                'maLookBook' => $lookbookId, 'sizeCode' => $sizeCode, 'soLuong' => $totalMeters,
                'refCode' => $resolvedRefCode,
            ],
            [
                'loaiHang' => 'cong_may', 'tenSP' => 'Công may: ' . $design['TenLookBook'],
                'soMet' => $quantity, 'donGia' => (float)$design['GiaCongMay'],
                'img' => (string)$design['URLHinhAnh'], 'dinhLuong' => "Size {$sizeCode}",
                'maBienThe' => 0, 'maLookBook' => $lookbookId, 'sizeCode' => $sizeCode,
                'soLuong' => $quantity, 'donViTinh' => 'bộ',
            ],
        ];
    }

    private static function parseFabricWidth(string $description): float
    {
        if (preg_match('/(\d+)\s*m\s*(\d{2})/iu', $description, $match)) return (float)$match[1] + (float)$match[2] / 100;
        if (preg_match('/(\d+)[.,](\d{2})\s*m/iu', $description, $match)) return (float)$match[1] + (float)$match[2] / 100;
        if (preg_match('/(\d{3})\s*cm/iu', $description, $match)) return (float)$match[1] / 100;
        return 1.45;
    }

    /**
     * =====================================================================
     * LUỒNG 8: KHIẾU NẠI / TRẢ HÀNG - HOÀN TIỀN - ĐỔI VẢI LỖI (CHỈ ĐƠN MUA VẢI)
     * =====================================================================
     */

    public function getLatestReturnRequestByOrder(string $code): ?array
    {
        try {
            $stmt = $this->db->prepare(
                'SELECT * FROM YEU_CAU_TRA_HANG WHERE MaDon = :code ORDER BY MaYeuCau DESC LIMIT 1'
            );
            $stmt->execute([':code' => strtoupper(trim($code))]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$row) {
                return null;
            }
            $row['MaYeuCau'] = (int) $row['MaYeuCau'];
            $row['SoTienHoan'] = (float) ($row['SoTienHoan'] ?? 0);
            $row['NhapLaiKho'] = (int) ($row['NhapLaiKho'] ?? 0);
            $row['SoMetNhapKho'] = (float) ($row['SoMetNhapKho'] ?? 0);
            return $row;
        } catch (Throwable $ignored) {
            return null;
        }
    }

    /**
     * Khách hàng gửi yêu cầu Trả hàng & Hoàn tiền hoặc Đổi khúc vải mới.
     * Chỉ áp dụng cho đơn Mua vải (mua_vai) đang ở trạng thái chờ khách xác nhận (trong cửa sổ 3 ngày sau POD).
     */
    public function submitReturnRequest(string $code, int $maKH, array $data): array
    {
        $code = strtoupper(trim($code));
        $this->autoConfirmExpiredDeliveries();

        $loaiYeuCau = strtolower(trim((string) ($data['loaiYeuCau'] ?? $data['requestType'] ?? 'hoan_tien')));
        if (!in_array($loaiYeuCau, ['hoan_tien', 'doi_vai'], true)) {
            throw new InvalidArgumentException('Loại yêu cầu không hợp lệ (chọn Trả hàng & Hoàn tiền hoặc Đổi vải mới).');
        }

        $lyDo = trim((string) ($data['lyDo'] ?? $data['reason'] ?? ''));
        if ($lyDo === '') {
            throw new InvalidArgumentException('Vui lòng chọn lý do khiếu nại / trả hàng.');
        }

        $moTa = trim((string) ($data['moTaChiTiet'] ?? $data['description'] ?? ''));
        $anhBangChung = trim((string) ($data['anhBangChung'] ?? $data['proofUrl'] ?? ''));

        $hinhThucHoan = $loaiYeuCau === 'doi_vai'
            ? 'doi_vai'
            : strtolower(trim((string) ($data['hinhThucHoan'] ?? $data['refundMethod'] ?? 'ngan_hang')));
        if ($loaiYeuCau === 'hoan_tien' && !in_array($hinhThucHoan, ['ngan_hang', 'voucher'], true)) {
            throw new InvalidArgumentException('Hình thức hoàn tiền không hợp lệ (chọn Chuyển khoản ngân hàng hoặc Voucher).');
        }

        $nganHang = trim((string) ($data['nganHangNhan'] ?? $data['bankName'] ?? ''));
        $soTK = preg_replace('/\s+/', '', trim((string) ($data['soTaiKhoanNhan'] ?? $data['accountNo'] ?? ''))) ?? '';
        $chuTK = trim((string) ($data['tenChuTaiKhoanNhan'] ?? $data['accountHolder'] ?? ''));

        if ($loaiYeuCau === 'hoan_tien' && $hinhThucHoan === 'ngan_hang') {
            if ($nganHang === '' || $soTK === '' || $chuTK === '') {
                throw new InvalidArgumentException('Vui lòng nhập đầy đủ Ngân hàng, Số tài khoản và Tên chủ tài khoản để nhận hoàn tiền.');
            }
        } else {
            $nganHang = '';
            $soTK = '';
            $chuTK = '';
        }

        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                'SELECT MaDon, MaKH, LoaiDon, TrangThai, TongThanhToan, TongTienHang, ChietKhau, Voucher, DonViVanChuyen, MaVanDon
                   FROM DON_HANG_ONLINE
                  WHERE MaDon = :code AND MaKH = :maKH
                  FOR UPDATE'
            );
            $stmt->execute([':code' => $code, ':maKH' => $maKH]);
            $order = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$order) {
                throw new InvalidArgumentException('Không tìm thấy đơn hàng thuộc tài khoản của bạn.');
            }

            if (($order['LoaiDon'] ?? 'mua_vai') !== 'mua_vai') {
                throw new InvalidArgumentException('Chính sách Trả hàng / Đổi vải chỉ áp dụng cho đơn Mua vải. Đơn Đặt may riêng theo số đo không hỗ trợ trả hàng.');
            }

            $status = (string) ($order['TrangThai'] ?? '');
            if ($status !== 'cho_khach_xac_nhan') {
                throw new InvalidArgumentException('Chỉ có thể gửi yêu cầu Trả hàng / Đổi vải khi đơn đã giao tới bạn và đang trong thời gian chờ xác nhận (3 ngày).');
            }

            $dupStmt = $this->db->prepare(
                "SELECT MaYeuCau FROM YEU_CAU_TRA_HANG WHERE MaDon = :code AND TrangThai = 'cho_duyet' LIMIT 1 FOR UPDATE"
            );
            $dupStmt->execute([':code' => $code]);
            if ($dupStmt->fetchColumn()) {
                throw new InvalidArgumentException('Đơn hàng này đã có yêu cầu khiếu nại đang chờ Admin xử lý.');
            }

            // Số tiền hoàn = Tổng thanh toán của đơn (hoặc 0 nếu chỉ đổi vải)
            $soTienHoan = $loaiYeuCau === 'hoan_tien' ? max(0.0, (float) ($order['TongThanhToan'] ?? 0)) : 0.0;

            $insert = $this->db->prepare(
                "INSERT INTO YEU_CAU_TRA_HANG
                    (MaDon, MaKH, LoaiYeuCau, LyDo, MoTaChiTiet, AnhBangChung,
                     HinhThucHoan, NganHangNhan, SoTaiKhoanNhan, TenChuTaiKhoanNhan,
                     SoTienHoan, TrangThai)
                 VALUES
                    (:maDon, :maKH, :loaiYC, :lyDo, :moTa, :anh,
                     :hinhThuc, :nganHang, :soTK, :chuTK,
                     :soTien, 'cho_duyet')"
            );
            $insert->execute([
                ':maDon'    => $code,
                ':maKH'     => $maKH,
                ':loaiYC'   => $loaiYeuCau,
                ':lyDo'     => mb_substr($lyDo, 0, 120),
                ':moTa'     => $moTa !== '' ? mb_substr($moTa, 0, 2000) : null,
                ':anh'      => $anhBangChung !== '' ? mb_substr($anhBangChung, 0, 500) : null,
                ':hinhThuc' => $hinhThucHoan,
                ':nganHang' => $nganHang !== '' ? mb_substr($nganHang, 0, 100) : null,
                ':soTK'     => $soTK !== '' ? mb_substr($soTK, 0, 50) : null,
                ':chuTK'    => $chuTK !== '' ? mb_substr($chuTK, 0, 120) : null,
                ':soTien'   => $soTienHoan,
            ]);

            $this->db->prepare(
                "UPDATE DON_HANG_ONLINE SET TrangThai = 'khieu_nai', NgayCapNhat = NOW() WHERE MaDon = :code"
            )->execute([':code' => $code]);

            $actionLabel = $loaiYeuCau === 'doi_vai' ? 'Đổi khúc vải mới' : 'Trả hàng & Hoàn tiền';
            $this->addTrackingEvent(
                $code,
                (string) ($order['MaVanDon'] ?? ''),
                (string) ($order['DonViVanChuyen'] ?? ''),
                'return_requested',
                'Khách hàng gửi yêu cầu ' . $actionLabel . ' · Lý do: ' . mb_substr($lyDo, 0, 100) . ' (Đã tạm dừng tự động hoàn tất 3 ngày)',
                'Cổng Khách hàng Tiệm Vải Online',
                $anhBangChung
            );

            $this->db->commit();
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $error;
        }

        return $this->getOrder($code) ?? [];
    }

    /**
     * Danh sách yêu cầu Khiếu nại / Trả hàng cho Admin kèm chi tiết sản phẩm & mã VietQR hoàn tiền.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getReturnRequestsForAdmin(?string $status = null): array
    {
        $sql = "SELECT yc.*,
                       dh.TenKH, dh.SDT, dh.DiaChi, dh.LoaiDon, dh.PhuongThucThanhToan,
                       dh.TongTienHang, dh.TongThanhToan, dh.TrangThai AS TrangThaiDon,
                       dh.TonKhoDaTru, dh.LyDoHuy,
                       dh.NgayTao AS NgayDatDon, dh.AnhGiaoHang, dh.MaVanDon, dh.DonViVanChuyen
                  FROM YEU_CAU_TRA_HANG yc
                  JOIN DON_HANG_ONLINE dh ON dh.MaDon = yc.MaDon";
        $params = [];
        $status = $status !== null ? strtolower(trim($status)) : '';
        if ($status !== '' && $status !== 'all') {
            $sql .= ' WHERE yc.TrangThai = :st';
            $params[':st'] = $status;
        }
        $sql .= " ORDER BY CASE WHEN yc.TrangThai = 'cho_duyet' THEN 0 ELSE 1 END, yc.NgayTao DESC, yc.MaYeuCau DESC LIMIT 200";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        foreach ($rows as &$row) {
            $row['MaYeuCau'] = (int) $row['MaYeuCau'];
            $row['SoTienHoan'] = (float) ($row['SoTienHoan'] ?? 0);
            $row['TongThanhToan'] = (float) ($row['TongThanhToan'] ?? 0);
            $row['NhapLaiKho'] = (int) ($row['NhapLaiKho'] ?? 0);
            $row['SoMetNhapKho'] = (float) ($row['SoMetNhapKho'] ?? 0);

            $itStmt = $this->db->prepare('SELECT * FROM CT_DON_HANG_ONLINE WHERE MaDon = :code ORDER BY MaCT ASC');
            $itStmt->execute([':code' => $row['MaDon']]);
            $row['items'] = $itStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

            $row['VietQrUrl'] = null;
            $row['RefundMemo'] = 'AURARF' . str_pad((string) $row['MaYeuCau'], 5, '0', STR_PAD_LEFT);
            if (
                $row['LoaiYeuCau'] === 'hoan_tien'
                && $row['HinhThucHoan'] === 'ngan_hang'
                && !empty($row['NganHangNhan'])
                && !empty($row['SoTaiKhoanNhan'])
                && $row['SoTienHoan'] > 0
            ) {
                $row['VietQrUrl'] = $this->buildRefundVietQrUrl(
                    (string) $row['NganHangNhan'],
                    (string) $row['SoTaiKhoanNhan'],
                    (string) ($row['TenChuTaiKhoanNhan'] ?? $row['TenKH'] ?? ''),
                    (float) $row['SoTienHoan'],
                    $row['RefundMemo']
                );
            }
        }
        unset($row);

        return $rows;
    }


    /**
     * Danh sách toàn bộ đơn hàng đã hủy (COD, VietQR chưa trả, VietQR đã trả kèm trạng thái hoàn tiền) cho Admin.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getCancelledOrdersForAdmin(int $limit = 200): array
    {
        $limit = max(1, min(500, $limit));
        $sql = "SELECT dh.MaDon, dh.MaKH, dh.TenKH, dh.SDT, dh.DiaChi, dh.LoaiDon,
                       dh.PhuongThucThanhToan, dh.TongTienHang, dh.ChietKhau, dh.Voucher,
                       dh.MaCodeVoucher, dh.PhiVanChuyen, dh.TongThanhToan, dh.TrangThai,
                       dh.LyDoHuy, dh.NgayHuy, dh.NgayTao, dh.NgayCapNhat, dh.TonKhoDaTru
                  FROM DON_HANG_ONLINE dh
                 WHERE dh.TrangThai = 'da_huy'
                    OR (dh.TrangThai = 'da_hoan_tien' AND dh.LyDoHuy IS NOT NULL AND TRIM(dh.LyDoHuy) <> '')
                 ORDER BY COALESCE(dh.NgayHuy, dh.NgayCapNhat, dh.NgayTao) DESC
                 LIMIT {$limit}";
        $rows = $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $itemStmt = $this->db->prepare('SELECT TenSP, MaVai, SoMet, SoLuong, DonViTinh, LoaiHang, ThanhTien FROM CT_DON_HANG_ONLINE WHERE MaDon = :code ORDER BY MaCT ASC');
        $refStmt = $this->db->prepare('SELECT MaYeuCau, TrangThai, HinhThucHoan, SoTienHoan, MaVoucherHoan, NgayXuLy FROM YEU_CAU_TRA_HANG WHERE MaDon = :code ORDER BY MaYeuCau DESC LIMIT 1');

        foreach ($rows as &$row) {
            $row['TongThanhToan'] = (float) ($row['TongThanhToan'] ?? 0);
            $row['PhiVanChuyen'] = (float) ($row['PhiVanChuyen'] ?? 0);
            $itemStmt->execute([':code' => $row['MaDon']]);
            $items = $itemStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
            $row['items'] = $items;
            $meters = 0.0;
            foreach ($items as $it) {
                if (($it['LoaiHang'] ?? 'vai') === 'vai') {
                    $meters += (float) ($it['SoMet'] ?? 0);
                }
            }
            $row['TongMetHoanKho'] = round($meters, 2);

            $refStmt->execute([':code' => $row['MaDon']]);
            $row['refundRequest'] = $refStmt->fetch(PDO::FETCH_ASSOC) ?: null;
        }
        unset($row);

        return $rows;
    }

    /**
     * Dữ liệu trang Điều hành Đối soát & Thanh toán Công nợ ĐVVC (chưa chốt kỳ + lịch sử các kỳ đã chốt).
     */
    public function getCarrierReconciliationDashboard(): array
    {
        $defaultCarriers = [
            'Giao Hàng Nhanh (GHN)',
            'Giao Hàng Tiết Kiệm (GHTK)',
            'Viettel Post',
            'J&T Express',
        ];

        // Lấy các đơn chưa chốt kỳ đối soát (MaDoiSoatDVVC IS NULL) đã phát sinh giao dịch với ĐVVC
        $sql = "SELECT MaDon, TenKH, SDT, PhuongThucThanhToan, TrangThai, DonViVanChuyen, MaVanDon,
                       TongThanhToan, PhiVanChuyen, PhiShipGoc, TroGiaShipShop,
                       COALESCE(NULLIF(CuocDVVC, 0), CASE WHEN TrangThai IN ('da_giao', 'hoan_tat') THEN PhiVanChuyen ELSE 0 END) AS CuocDiEff,
                       COALESCE(PhiShipHoan, 0) AS PhiShipHoanEff,
                       NgayTao, NgayGiaoThanhCong, NgayHuy, NgayCapNhat
                  FROM DON_HANG_ONLINE
                 WHERE MaDoiSoatDVVC IS NULL
                   AND (
                       TrangThai IN ('da_van_chuyen', 'dang_giao', 'cho_khach_xac_nhan', 'da_giao', 'hoan_tat')
                       OR (TrangThai IN ('da_hoan_tien', 'da_huy') AND (DonViVanChuyen IS NOT NULL AND TRIM(DonViVanChuyen) <> ''))
                   )
                 ORDER BY NgayCapNhat DESC, NgayTao DESC";
        $orders = $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $buckets = [];
        foreach ($defaultCarriers as $dc) {
            $buckets[$dc] = $this->makeEmptyCarrierBucket($dc);
        }

        foreach ($orders as $ord) {
            $carrier = trim((string) ($ord['DonViVanChuyen'] ?? ''));
            if ($carrier === '') {
                $carrier = 'Chưa gắn ĐVVC';
            }
            if (!isset($buckets[$carrier])) {
                $buckets[$carrier] = $this->makeEmptyCarrierBucket($carrier);
            }
            $st = (string) ($ord['TrangThai'] ?? '');
            $isCod = strtolower((string) ($ord['PhuongThucThanhToan'] ?? '')) === 'cod';
            $isDelivered = in_array($st, ['da_giao', 'hoan_tat'], true);
            $isReturnOrCancelShip = in_array($st, ['da_hoan_tien', 'da_huy'], true);
            $isInTransit = in_array($st, ['da_van_chuyen', 'dang_giao', 'cho_khach_xac_nhan'], true);

            if ($isInTransit) {
                $buckets[$carrier]['inTransitCount']++;
                continue;
            }

            $cuocDi = (float) ($ord['CuocDiEff'] ?? 0);
            $cuocHoan = (float) ($ord['PhiShipHoanEff'] ?? 0);
            // Nếu là đơn trả hàng / hủy sau bàn giao cũ chưa có PhiShipHoan nhưng có CuocDi -> ước tính 50% chiều hoàn
            if ($isReturnOrCancelShip && $cuocDi > 0 && $cuocHoan <= 0) {
                $cuocHoan = (float) (round(($cuocDi * 0.50) / 1000) * 1000);
            }
            if (!$isDelivered && !$isReturnOrCancelShip) {
                continue;
            }
            if ($isReturnOrCancelShip && $cuocDi <= 0 && $cuocHoan <= 0) {
                continue;
            }

            $codAmt = ($isDelivered && $isCod) ? (float) ($ord['TongThanhToan'] ?? 0) : 0.0;
            $custShip = $isDelivered ? (float) ($ord['PhiVanChuyen'] ?? 0) : 0.0;
            $subsidy = $isDelivered ? (float) ($ord['TroGiaShipShop'] ?? 0) : 0.0;

            if ($isDelivered) {
                $buckets[$carrier]['completedCount']++;
                if ($cuocHoan > 0) {
                    // Đơn đổi vải: hoàn tất nhưng có thêm phí ship gửi bù
                    $buckets[$carrier]['returnShipCount']++;
                }
            } else {
                $buckets[$carrier]['returnShipCount']++;
            }

            $buckets[$carrier]['codCollected']     = round($buckets[$carrier]['codCollected'] + $codAmt, 2);
            $buckets[$carrier]['customerShipPaid'] = round($buckets[$carrier]['customerShipPaid'] + $custShip, 2);
            $buckets[$carrier]['outboundFee']      = round($buckets[$carrier]['outboundFee'] + $cuocDi, 2);
            $buckets[$carrier]['returnFee']        = round($buckets[$carrier]['returnFee'] + $cuocHoan, 2);
            $buckets[$carrier]['totalCarrierFee']  = round($buckets[$carrier]['outboundFee'] + $buckets[$carrier]['returnFee'], 2);
            $buckets[$carrier]['wholesaleSubsidy'] = round($buckets[$carrier]['wholesaleSubsidy'] + $subsidy, 2);
            $buckets[$carrier]['unsettledOrders'][] = [
                'MaDon'        => $ord['MaDon'],
                'TenKH'        => $ord['TenKH'],
                'TrangThai'    => $st,
                'PhuongThuc'   => $isCod ? 'COD' : 'VietQR',
                'CODThuHo'     => $codAmt,
                'CuocChieuDi'  => $cuocDi,
                'CuocHoanTra'  => $cuocHoan,
                'TongCuoc'     => round($cuocDi + $cuocHoan, 2),
                'NgayCapNhat'  => $ord['NgayGiaoThanhCong'] ?: $ord['NgayHuy'] ?: $ord['NgayCapNhat'] ?: $ord['NgayTao'],
            ];
        }

        $summary = [
            'unsettledCod'           => 0.0,
            'unsettledOutbound'      => 0.0,
            'unsettledReturnFee'     => 0.0,
            'unsettledTotalFee'      => 0.0,
            'unsettledNet'           => 0.0,
            'totalDebtToCarriers'    => 0.0,
            'totalReceivableCod'     => 0.0,
            'unsettledCarriersCount' => 0,
            'unsettledOrdersCount'   => 0,
            'batchBankInfo'          => self::getBatchClearingBankInfo(),
            'batchMemo'              => 'AURADVVCALL' . date('ymd'),
            'batchVietQrUrl'         => null,
            'settledBatches'         => 0,
            'settledPaidToDvvc'      => 0.0,
            'settledRecvFromDvvc'    => 0.0,
        ];

        $carrierList = [];
        foreach ($buckets as $cName => $b) {
            $b['netSettlement'] = round($b['codCollected'] - $b['totalCarrierFee'], 2);
            $b['direction'] = $b['netSettlement'] < 0 ? 'shop_tra_dvvc' : 'dvvc_tra_shop';
            $b['eligibleCount'] = count($b['unsettledOrders']);
            $b['memo'] = 'AURADVVC' . date('ymd') . strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $cName) ?: 'CAR', 0, 4));
            $b['vietQrUrl'] = null;
            if ($b['netSettlement'] < 0 && !empty($b['bankInfo']['bank']) && !empty($b['bankInfo']['account'])) {
                $b['vietQrUrl'] = $this->buildRefundVietQrUrl(
                    $b['bankInfo']['bank'],
                    $b['bankInfo']['account'],
                    $b['bankInfo']['holder'],
                    abs($b['netSettlement']),
                    $b['memo']
                );
            }

            if ($b['eligibleCount'] > 0) {
                $summary['unsettledCarriersCount']++;
                $summary['unsettledOrdersCount'] += $b['eligibleCount'];
            }
            $summary['unsettledCod']       = round($summary['unsettledCod'] + $b['codCollected'], 2);
            $summary['unsettledOutbound']  = round($summary['unsettledOutbound'] + $b['outboundFee'], 2);
            $summary['unsettledReturnFee'] = round($summary['unsettledReturnFee'] + $b['returnFee'], 2);
            $summary['unsettledTotalFee']  = round($summary['unsettledTotalFee'] + $b['totalCarrierFee'], 2);
            if ($b['netSettlement'] < 0) {
                $summary['totalDebtToCarriers'] = round($summary['totalDebtToCarriers'] + abs($b['netSettlement']), 2);
            } elseif ($b['netSettlement'] > 0) {
                $summary['totalReceivableCod'] = round($summary['totalReceivableCod'] + $b['netSettlement'], 2);
            }
            $carrierList[] = $b;
        }
        $summary['unsettledNet'] = round($summary['unsettledCod'] - $summary['unsettledTotalFee'], 2);
        if ($summary['unsettledNet'] < 0) {
            $bb = $summary['batchBankInfo'];
            $summary['batchVietQrUrl'] = $this->buildRefundVietQrUrl(
                $bb['bank'],
                $bb['account'],
                $bb['holder'],
                abs($summary['unsettledNet']),
                $summary['batchMemo']
            );
        }

        $history = $this->db->query('SELECT * FROM DOI_SOAT_DVVC ORDER BY MaDoiSoat DESC LIMIT 100')->fetchAll(PDO::FETCH_ASSOC) ?: [];
        foreach ($history as &$h) {
            $h['MaDoiSoat']       = (int) $h['MaDoiSoat'];
            $h['SoDonHoanTat']    = (int) $h['SoDonHoanTat'];
            $h['SoDonHoanTra']    = (int) $h['SoDonHoanTra'];
            $h['TongCODThuHo']    = (float) $h['TongCODThuHo'];
            $h['TongCuocChieuDi'] = (float) $h['TongCuocChieuDi'];
            $h['TongCuocHoanTra'] = (float) $h['TongCuocHoanTra'];
            $h['TongCuocDVVC']    = (float) $h['TongCuocDVVC'];
            $h['SoTienRong']      = (float) $h['SoTienRong'];
            $summary['settledBatches']++;
            if ($h['SoTienRong'] < 0) {
                $summary['settledPaidToDvvc'] = round($summary['settledPaidToDvvc'] + abs($h['SoTienRong']), 2);
            } else {
                $summary['settledRecvFromDvvc'] = round($summary['settledRecvFromDvvc'] + $h['SoTienRong'], 2);
            }
        }
        unset($h);

        return [
            'summary'  => $summary,
            'carriers' => $carrierList,
            'history'  => $history,
        ];
    }

    private function makeEmptyCarrierBucket(string $carrierName): array
    {
        $mult = self::getCarrierRateMultiplier($carrierName);
        $rateLabel = $mult < 1.0
            ? ('-' . (int) round((1 - $mult) * 100) . '% cước')
            : ($mult > 1.0 ? ('+' . (int) round(($mult - 1) * 100) . '% cước') : 'Cước chuẩn 100%');
        return [
            'carrierName'      => $carrierName,
            'rateLabel'        => $rateLabel,
            'bankInfo'         => self::getCarrierBankInfo($carrierName),
            'completedCount'   => 0,
            'returnShipCount'  => 0,
            'inTransitCount'   => 0,
            'eligibleCount'    => 0,
            'codCollected'     => 0.0,
            'customerShipPaid' => 0.0,
            'outboundFee'      => 0.0,
            'returnFee'        => 0.0,
            'totalCarrierFee'  => 0.0,
            'wholesaleSubsidy' => 0.0,
            'netSettlement'    => 0.0,
            'direction'        => 'dvvc_tra_shop',
            'vietQrUrl'        => null,
            'memo'             => '',
            'unsettledOrders'  => [],
        ];
    }

    /**
     * Admin chốt kỳ đối soát / xác nhận thanh toán công nợ với 1 hãng ĐVVC.
     */
    public function settleCarrierDebt(string $carrierName, string $note = '', string $txRef = ''): array
    {
        $carrierName = trim($carrierName);
        if ($carrierName === '') {
            throw new InvalidArgumentException('Vui lòng chọn hãng ĐVVC cần chốt đối soát.');
        }
        $note = mb_substr(trim($note), 0, 500, 'UTF-8');
        $txRef = mb_substr(strtoupper(trim($txRef)), 0, 80, 'UTF-8');

        $this->db->beginTransaction();
        try {
            $matchUnassigned = ($carrierName === 'Chưa gắn ĐVVC');
            $whereCarrier = $matchUnassigned
                ? "(DonViVanChuyen IS NULL OR TRIM(DonViVanChuyen) = '')"
                : "TRIM(DonViVanChuyen) = :carrier";

            $sql = "SELECT MaDon, PhuongThucThanhToan, TrangThai, TongThanhToan, PhiVanChuyen,
                           COALESCE(NULLIF(CuocDVVC, 0), CASE WHEN TrangThai IN ('da_giao', 'hoan_tat') THEN PhiVanChuyen ELSE 0 END) AS CuocDiEff,
                           COALESCE(PhiShipHoan, 0) AS PhiShipHoanEff
                      FROM DON_HANG_ONLINE
                     WHERE MaDoiSoatDVVC IS NULL
                       AND {$whereCarrier}
                       AND (
                           TrangThai IN ('da_giao', 'hoan_tat')
                           OR (TrangThai IN ('da_hoan_tien', 'da_huy') AND DonViVanChuyen IS NOT NULL AND TRIM(DonViVanChuyen) <> '')
                       )
                     FOR UPDATE";
            $stmt = $this->db->prepare($sql);
            $stmt->execute($matchUnassigned ? [] : [':carrier' => $carrierName]);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

            $orderCodes = [];
            $soDonHoanTat = 0;
            $soDonHoanTra = 0;
            $tongCod = 0.0;
            $tongCuocDi = 0.0;
            $tongCuocHoan = 0.0;

            foreach ($rows as $r) {
                $st = (string) ($r['TrangThai'] ?? '');
                $isDel = in_array($st, ['da_giao', 'hoan_tat'], true);
                $isRet = in_array($st, ['da_hoan_tien', 'da_huy'], true);
                $cuocDi = (float) ($r['CuocDiEff'] ?? 0);
                $cuocHoan = (float) ($r['PhiShipHoanEff'] ?? 0);
                if ($isRet && $cuocDi > 0 && $cuocHoan <= 0) {
                    $cuocHoan = (float) (round(($cuocDi * 0.50) / 1000) * 1000);
                }
                if ($isRet && $cuocDi <= 0 && $cuocHoan <= 0) {
                    continue;
                }
                $orderCodes[] = (string) $r['MaDon'];
                if ($isDel) {
                    $soDonHoanTat++;
                    if ($cuocHoan > 0) $soDonHoanTra++;
                    if (strtolower((string) ($r['PhuongThucThanhToan'] ?? '')) === 'cod') {
                        $tongCod = round($tongCod + (float) ($r['TongThanhToan'] ?? 0), 2);
                    }
                } else {
                    $soDonHoanTra++;
                }
                $tongCuocDi = round($tongCuocDi + $cuocDi, 2);
                $tongCuocHoan = round($tongCuocHoan + $cuocHoan, 2);
            }

            if ($orderCodes === []) {
                throw new InvalidArgumentException('Hãng ' . $carrierName . ' hiện không có đơn hàng nào chưa chốt đối soát.');
            }

            $tongCuoc = round($tongCuocDi + $tongCuocHoan, 2);
            $soTienRong = round($tongCod - $tongCuoc, 2);
            $chieu = $soTienRong < 0 ? 'shop_tra_dvvc' : 'dvvc_tra_shop';
            if ($txRef === '') {
                $txRef = 'DSDVVC-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
            }
            if ($note === '') {
                $note = $chieu === 'shop_tra_dvvc'
                    ? ('Shop đã thanh toán nợ cước ' . number_format(abs($soTienRong), 0, ',', '.') . '₫ cho ' . $carrierName . '.')
                    : ('Đã chốt đối soát & nhận ' . number_format($soTienRong, 0, ',', '.') . '₫ COD ròng từ ' . $carrierName . '.');
            }

            $ins = $this->db->prepare(
                "INSERT INTO DOI_SOAT_DVVC
                    (DonViVanChuyen, SoDonHoanTat, SoDonHoanTra, TongCODThuHo,
                     TongCuocChieuDi, TongCuocHoanTra, TongCuocDVVC, SoTienRong,
                     ChieuThanhToan, MaGiaoDich, GhiChu, TrangThai)
                 VALUES
                    (:carrier, :doneCnt, :retCnt, :cod, :outFee, :retFee, :totFee, :net, :dir, :txRef, :note, 'da_chot')"
            );
            $ins->execute([
                ':carrier' => mb_substr($carrierName, 0, 80),
                ':doneCnt' => $soDonHoanTat,
                ':retCnt'  => $soDonHoanTra,
                ':cod'     => $tongCod,
                ':outFee'  => $tongCuocDi,
                ':retFee'  => $tongCuocHoan,
                ':totFee'  => $tongCuoc,
                ':net'     => $soTienRong,
                ':dir'     => $chieu,
                ':txRef'   => $txRef,
                ':note'    => $note,
            ]);
            $batchId = (int) $this->db->lastInsertId();

            $placeholders = implode(',', array_fill(0, count($orderCodes), '?'));
            $upd = $this->db->prepare("UPDATE DON_HANG_ONLINE SET MaDoiSoatDVVC = ? WHERE MaDon IN ({$placeholders})");
            $upd->execute(array_merge([$batchId], $orderCodes));

            $this->db->commit();

            return [
                'maDoiSoat'      => $batchId,
                'donViVanChuyen' => $carrierName,
                'soDonDaChot'    => count($orderCodes),
                'soTienRong'     => $soTienRong,
                'chieuThanhToan' => $chieu,
                'maGiaoDich'     => $txRef,
                'ghiChu'         => $note,
            ];
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $error;
        }
    }

    /**
     * Admin gom chốt kỳ đối soát / thanh toán công nợ GỘP nhiều (hoặc tất cả) hãng ĐVVC trong 1 lượt duy nhất.
     *
     * @param array<int, string> $carrierNames Danh sách tên hãng cần gom chốt; rỗng = gom tất cả các hãng còn nợ/chưa chốt.
     */
    public function settleMultipleCarriersDebt(array $carrierNames = [], string $note = '', string $txRef = ''): array
    {
        $cleanCarriers = [];
        $includeUnassigned = false;
        foreach ($carrierNames as $cn) {
            $trimmed = trim((string) $cn);
            if ($trimmed === '' || strtoupper($trimmed) === 'ALL') {
                continue;
            }
            if ($trimmed === 'Chưa gắn ĐVVC') {
                $includeUnassigned = true;
            } else {
                $cleanCarriers[$trimmed] = $trimmed;
            }
        }
        $filterByList = ($cleanCarriers !== [] || $includeUnassigned);

        $note = mb_substr(trim($note), 0, 500, 'UTF-8');
        $txRef = mb_substr(strtoupper(trim($txRef)), 0, 80, 'UTF-8');

        $this->db->beginTransaction();
        try {
            $params = [];
            $whereCarrier = '1 = 1';
            if ($filterByList) {
                $conds = [];
                if ($cleanCarriers !== []) {
                    $phs = implode(',', array_fill(0, count($cleanCarriers), '?'));
                    $conds[] = "TRIM(DonViVanChuyen) IN ({$phs})";
                    foreach ($cleanCarriers as $c) {
                        $params[] = $c;
                    }
                }
                if ($includeUnassigned) {
                    $conds[] = "(DonViVanChuyen IS NULL OR TRIM(DonViVanChuyen) = '')";
                }
                $whereCarrier = '(' . implode(' OR ', $conds) . ')';
            }

            $sql = "SELECT MaDon, DonViVanChuyen, PhuongThucThanhToan, TrangThai, TongThanhToan, PhiVanChuyen,
                           COALESCE(NULLIF(CuocDVVC, 0), CASE WHEN TrangThai IN ('da_giao', 'hoan_tat') THEN PhiVanChuyen ELSE 0 END) AS CuocDiEff,
                           COALESCE(PhiShipHoan, 0) AS PhiShipHoanEff
                      FROM DON_HANG_ONLINE
                     WHERE MaDoiSoatDVVC IS NULL
                       AND {$whereCarrier}
                       AND (
                           TrangThai IN ('da_giao', 'hoan_tat')
                           OR (TrangThai IN ('da_hoan_tien', 'da_huy') AND DonViVanChuyen IS NOT NULL AND TRIM(DonViVanChuyen) <> '')
                       )
                     FOR UPDATE";
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

            $orderCodes = [];
            $soDonHoanTat = 0;
            $soDonHoanTra = 0;
            $tongCod = 0.0;
            $tongCuocDi = 0.0;
            $tongCuocHoan = 0.0;
            $perCarrier = [];

            foreach ($rows as $r) {
                $st = (string) ($r['TrangThai'] ?? '');
                $isDel = in_array($st, ['da_giao', 'hoan_tat'], true);
                $isRet = in_array($st, ['da_hoan_tien', 'da_huy'], true);
                $cuocDi = (float) ($r['CuocDiEff'] ?? 0);
                $cuocHoan = (float) ($r['PhiShipHoanEff'] ?? 0);
                if ($isRet && $cuocDi > 0 && $cuocHoan <= 0) {
                    $cuocHoan = (float) (round(($cuocDi * 0.50) / 1000) * 1000);
                }
                if ($isRet && $cuocDi <= 0 && $cuocHoan <= 0) {
                    continue;
                }

                $cName = trim((string) ($r['DonViVanChuyen'] ?? ''));
                if ($cName === '') {
                    $cName = 'Chưa gắn ĐVVC';
                }
                if (!isset($perCarrier[$cName])) {
                    $perCarrier[$cName] = [
                        'orderCodes' => [],
                        'doneCnt'    => 0,
                        'retCnt'     => 0,
                        'cod'        => 0.0,
                        'outFee'     => 0.0,
                        'retFee'     => 0.0,
                    ];
                }

                $maDon = (string) $r['MaDon'];
                $orderCodes[] = $maDon;
                $perCarrier[$cName]['orderCodes'][] = $maDon;
                $codAmt = 0.0;
                if ($isDel) {
                    $soDonHoanTat++;
                    $perCarrier[$cName]['doneCnt']++;
                    if ($cuocHoan > 0) {
                        $soDonHoanTra++;
                        $perCarrier[$cName]['retCnt']++;
                    }
                    if (strtolower((string) ($r['PhuongThucThanhToan'] ?? '')) === 'cod') {
                        $codAmt = (float) ($r['TongThanhToan'] ?? 0);
                        $tongCod = round($tongCod + $codAmt, 2);
                    }
                } else {
                    $soDonHoanTra++;
                    $perCarrier[$cName]['retCnt']++;
                }
                $tongCuocDi = round($tongCuocDi + $cuocDi, 2);
                $tongCuocHoan = round($tongCuocHoan + $cuocHoan, 2);
                $perCarrier[$cName]['cod'] = round($perCarrier[$cName]['cod'] + $codAmt, 2);
                $perCarrier[$cName]['outFee'] = round($perCarrier[$cName]['outFee'] + $cuocDi, 2);
                $perCarrier[$cName]['retFee'] = round($perCarrier[$cName]['retFee'] + $cuocHoan, 2);
            }

            if ($orderCodes === []) {
                throw new InvalidArgumentException('Hiện không có đơn hàng ĐVVC nào chưa chốt đối soát.');
            }

            $includedNames = array_keys($perCarrier);
            $soHang = count($includedNames);
            $tongCuoc = round($tongCuocDi + $tongCuocHoan, 2);
            $soTienRong = round($tongCod - $tongCuoc, 2);
            $chieu = $soTienRong < 0 ? 'shop_tra_dvvc' : 'dvvc_tra_shop';

            if ($txRef === '') {
                $prefix = $soHang > 1 ? 'DSDVVC-GOP-' : 'DSDVVC-';
                $txRef = $prefix . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
            }

            $ins = $this->db->prepare(
                "INSERT INTO DOI_SOAT_DVVC
                    (DonViVanChuyen, SoDonHoanTat, SoDonHoanTra, TongCODThuHo,
                     TongCuocChieuDi, TongCuocHoanTra, TongCuocDVVC, SoTienRong,
                     ChieuThanhToan, MaGiaoDich, GhiChu, TrangThai)
                 VALUES
                    (:carrier, :doneCnt, :retCnt, :cod, :outFee, :retFee, :totFee, :net, :dir, :txRef, :note, 'da_chot')"
            );

            $batchIds = [];
            foreach ($perCarrier as $cn => $stat) {
                $cTotFee = round($stat['outFee'] + $stat['retFee'], 2);
                $cNet = round($stat['cod'] - $cTotFee, 2);
                $cDir = $cNet < 0 ? 'shop_tra_dvvc' : 'dvvc_tra_shop';
                $cNote = $note;
                if ($cNote === '') {
                    $cNote = $cDir === 'shop_tra_dvvc'
                        ? ('Trả nợ cước ' . number_format(abs($cNet), 0, ',', '.') . '₫ cho ' . $cn)
                        : ('Chốt đối soát & nhận COD ròng ' . number_format($cNet, 0, ',', '.') . '₫ từ ' . $cn);
                    if ($soHang > 1) {
                        $cNote .= ' (Chốt gộp ' . $soHang . ' ĐVVC cùng 1 lượt)';
                    }
                } elseif ($soHang > 1) {
                    $cNote = mb_substr($cNote . ' (Chốt gộp ' . $soHang . ' ĐVVC cùng 1 lượt)', 0, 500, 'UTF-8');
                }

                $ins->execute([
                    ':carrier' => mb_substr($cn, 0, 80, 'UTF-8'),
                    ':doneCnt' => $stat['doneCnt'],
                    ':retCnt'  => $stat['retCnt'],
                    ':cod'     => $stat['cod'],
                    ':outFee'  => $stat['outFee'],
                    ':retFee'  => $stat['retFee'],
                    ':totFee'  => $cTotFee,
                    ':net'     => $cNet,
                    ':dir'     => $cDir,
                    ':txRef'   => $txRef,
                    ':note'    => mb_substr($cNote, 0, 500, 'UTF-8'),
                ]);
                $cBatchId = (int) $this->db->lastInsertId();
                $batchIds[] = $cBatchId;

                $cOrders = $stat['orderCodes'];
                $phs = implode(',', array_fill(0, count($cOrders), '?'));
                $upd = $this->db->prepare("UPDATE DON_HANG_ONLINE SET MaDoiSoatDVVC = ? WHERE MaDon IN ({$phs})");
                $upd->execute(array_merge([$cBatchId], $cOrders));
            }

            $this->db->commit();

            return [
                'maDoiSoat'        => $batchIds[0] ?? 0,
                'batchIds'         => $batchIds,
                'donViVanChuyen'   => $soHang === 1 ? $includedNames[0] : ('Tất cả ' . $soHang . ' ĐVVC'),
                'carriersIncluded' => $includedNames,
                'soHangDaChot'     => $soHang,
                'soDonDaChot'      => count($orderCodes),
                'tongCod'          => $tongCod,
                'tongCuocChieuDi'  => $tongCuocDi,
                'tongCuocHoanTra'  => $tongCuocHoan,
                'tongCuocDVVC'     => $tongCuoc,
                'soTienRong'       => $soTienRong,
                'chieuThanhToan'   => $chieu,
                'maGiaoDich'       => $txRef,
                'ghiChu'           => $note,
            ];
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $error;
        }
    }

    /**
     * Admin xử lý yêu cầu Khiếu nại / Trả hàng với 3 quyết định:
     * - approve_refund   : Duyệt Hoàn tiền (Bank VietQR hoặc phát hành Voucher REFUNDxxxx), tuỳ chọn nhập lại kho CUON_VAI, hoàn lượt voucher gốc, đơn -> da_hoan_tien (không cộng hoa hồng, không tính doanh thu hoàn tất).
     * - approve_exchange : Duyệt Đổi khúc vải mới -> đơn hoàn tất (da_giao), xuất Hóa đơn chính thức & cộng hoa hồng bình thường.
     * - reject           : Từ chối khiếu nại (bắt buộc nhập lý do) -> đưa đơn về cho_khach_xac_nhan (gia hạn lại 3 ngày).
     */
    public function resolveReturnRequest(int $requestId, string $decision, array $options = []): array
    {
        if ($requestId <= 0) {
            throw new InvalidArgumentException('Mã yêu cầu khiếu nại không hợp lệ.');
        }
        $decision = strtolower(trim($decision));
        if (!in_array($decision, ['approve_refund', 'approve_exchange', 'reject'], true)) {
            throw new InvalidArgumentException('Quyết định xử lý không hợp lệ.');
        }

        $phanHoi = trim((string) ($options['phanHoiAdmin'] ?? $options['note'] ?? ''));
        $nhapLaiKho = !empty($options['nhapLaiKho']) || !empty($options['restock']);
        $refundVia = strtolower(trim((string) ($options['refundVia'] ?? '')));

        if ($decision === 'reject' && $phanHoi === '') {
            throw new InvalidArgumentException('Vui lòng nhập lý do từ chối khiếu nại để khách hàng nắm rõ.');
        }

        $maDon = '';
        $voucherCodeCreated = null;
        $restockedMeters = 0.0;

        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare('SELECT * FROM YEU_CAU_TRA_HANG WHERE MaYeuCau = :id FOR UPDATE');
            $stmt->execute([':id' => $requestId]);
            $req = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$req) {
                throw new InvalidArgumentException('Không tìm thấy yêu cầu khiếu nại #' . $requestId . '.');
            }
            if ((string) $req['TrangThai'] !== 'cho_duyet') {
                throw new InvalidArgumentException('Yêu cầu khiếu nại #' . $requestId . ' đã được xử lý trước đó.');
            }

            $maDon = strtoupper((string) $req['MaDon']);
            $ordStmt = $this->db->prepare('SELECT * FROM DON_HANG_ONLINE WHERE MaDon = :code FOR UPDATE');
            $ordStmt->execute([':code' => $maDon]);
            $order = $ordStmt->fetch(PDO::FETCH_ASSOC);
            if (!$order) {
                throw new InvalidArgumentException('Không tìm thấy đơn hàng ' . $maDon . '.');
            }

            if ($decision === 'approve_refund') {
                $soTienHoan = (float) ($req['SoTienHoan'] ?? 0);
                if ($soTienHoan <= 0) {
                    $soTienHoan = max(0.0, (float) ($order['TongThanhToan'] ?? 0));
                }

                $effectiveMethod = in_array($refundVia, ['ngan_hang', 'voucher'], true)
                    ? $refundVia
                    : (in_array((string) $req['HinhThucHoan'], ['ngan_hang', 'voucher'], true) ? (string) $req['HinhThucHoan'] : 'ngan_hang');

                if ($effectiveMethod === 'voucher' && $soTienHoan > 0) {
                    $voucherCodeCreated = 'REFUND' . str_pad((string) $requestId, 4, '0', STR_PAD_LEFT);
                    $this->db->prepare(
                        "INSERT IGNORE INTO VOUCHER
                            (GiaTriVoucher, HanSuDung, MaCode, TenChuongTrinh, MoTaDieuKien, LoaiGiam,
                             GioiHanLuot, SoLuotDaDung, TrangThai, DonToiThieu, GiamToiDa, GioiHanMoiKhach, ApDungLoaiDon)
                         VALUES
                            (:val, DATE_ADD(CURDATE(), INTERVAL 90 DAY), :code, :name, :desc, 'VNĐ',
                             1, 0, 1, 0, 0, 1, 'mua_vai')"
                    )->execute([
                        ':val'  => round($soTienHoan, 0),
                        ':code' => $voucherCodeCreated,
                        ':name' => 'Voucher Hoàn tiền đơn ' . $maDon,
                        ':desc' => 'Hoàn tiền khiếu nại #' . $requestId . ' · Áp dụng 1 lần cho đơn Mua vải (Hiệu lực 90 ngày)',
                    ]);
                }

                $alreadyRestockedOnCancel = ((string) ($order['TrangThai'] ?? '') === 'da_huy')
                    && ((int) ($order['TonKhoDaTru'] ?? 0) === 0);
                if ($nhapLaiKho && !$alreadyRestockedOnCancel && (int) ($order['TonKhoDaTru'] ?? 1) === 1) {
                    $restockedMeters = $this->restockOrderFabricItems($maDon);
                } elseif ($alreadyRestockedOnCancel) {
                    $restockedMeters = (float) ($req['SoMetNhapKho'] ?? 0);
                    $nhapLaiKho = true;
                }

                // Hoàn trả lượt dùng voucher gốc của đơn hàng (nếu có)
                $this->releaseVoucherUsage($maDon);

                $defaultNote = $voucherCodeCreated
                    ? ('Đã duyệt hoàn tiền bằng Voucher ' . $voucherCodeCreated . ' trị giá ' . number_format($soTienHoan, 0, ',', '.') . '₫.')
                    : ('Đã duyệt hoàn tiền chuyển khoản ' . number_format($soTienHoan, 0, ',', '.') . '₫.');
                if (!$alreadyRestockedOnCancel && $nhapLaiKho && $restockedMeters > 0) {
                    $defaultNote .= ' Đã nhập lại ' . number_format($restockedMeters, 1, ',', '.') . 'm vải vào kho.';
                }
                $finalNote = $phanHoi !== '' ? $phanHoi : $defaultNote;

                $this->db->prepare(
                    "UPDATE YEU_CAU_TRA_HANG
                        SET TrangThai = 'da_hoan_tien',
                            HinhThucHoan = :method,
                            SoTienHoan = :amount,
                            NhapLaiKho = :restock,
                            SoMetNhapKho = :meters,
                            MaVoucherHoan = :vcode,
                            PhanHoiAdmin = :note,
                            NgayXuLy = NOW()
                      WHERE MaYeuCau = :id"
                )->execute([
                    ':method'  => $effectiveMethod,
                    ':amount'  => $soTienHoan,
                    ':restock' => $nhapLaiKho ? 1 : 0,
                    ':meters'  => $restockedMeters,
                    ':vcode'   => $voucherCodeCreated,
                    ':note'    => mb_substr($finalNote, 0, 500),
                    ':id'      => $requestId,
                ]);

                // Nếu đơn đã từng bàn giao ĐVVC (trả hàng lỗi sau khi giao), Shop chịu cước chiều đi + 50% cước hoàn về ĐVVC
                $hadCarrier = trim((string) ($order['DonViVanChuyen'] ?? '')) !== '' || trim((string) ($order['MaVanDon'] ?? '')) !== '';
                $outboundCarrierFee = 0.0;
                $returnShipFee = 0.0;
                if ($hadCarrier && !$alreadyRestockedOnCancel) {
                    $outboundCarrierFee = (float) ($order['CuocDVVC'] ?? 0);
                    if ($outboundCarrierFee <= 0) {
                        $outboundCarrierFee = (float) ($order['PhiVanChuyen'] ?? 0);
                    }
                    $returnShipFee = $outboundCarrierFee > 0
                        ? (float) (round(($outboundCarrierFee * 0.50) / 1000) * 1000)
                        : 0.0;
                }

                $this->db->prepare(
                    "UPDATE DON_HANG_ONLINE
                        SET TrangThai = 'da_hoan_tien',
                            CuocDVVC = CASE WHEN :hadCar = 1 THEN :outFee ELSE 0 END,
                            PhiShipHoan = :retFee,
                            TonKhoDaTru = 0,
                            NgayCapNhat = NOW()
                      WHERE MaDon = :code"
                )->execute([
                    ':hadCar' => ($hadCarrier && !$alreadyRestockedOnCancel) ? 1 : 0,
                    ':outFee' => $outboundCarrierFee,
                    ':retFee' => $returnShipFee,
                    ':code'   => $maDon,
                ]);

                $this->addTrackingEvent(
                    $maDon,
                    (string) ($order['MaVanDon'] ?? ''),
                    (string) ($order['DonViVanChuyen'] ?? ''),
                    'return_refunded',
                    'Admin đã duyệt Hoàn tiền: ' . mb_substr($finalNote, 0, 180),
                    'Bộ phận CSKH Tiệm Vải Online'
                );

                $this->db->commit();
            } elseif ($decision === 'approve_exchange') {
                $finalNote = $phanHoi !== '' ? $phanHoi : 'Kho Tiệm Vải Online đã xác nhận cắt & gửi bù khúc vải mới cho khách hàng.';

                $this->db->prepare(
                    "UPDATE YEU_CAU_TRA_HANG
                        SET TrangThai = 'da_doi_vai',
                            HinhThucHoan = 'doi_vai',
                            PhanHoiAdmin = :note,
                            NgayXuLy = NOW()
                      WHERE MaYeuCau = :id"
                )->execute([
                    ':note' => mb_substr($finalNote, 0, 500),
                    ':id'   => $requestId,
                ]);

                // Đơn đổi vải mới: Shop chịu thêm 1 chiều cước gửi khúc vải mới bù cho khách
                $exchangeOutbound = (float) ($order['CuocDVVC'] ?? 0);
                if ($exchangeOutbound <= 0) {
                    $exchangeOutbound = (float) ($order['PhiVanChuyen'] ?? 0);
                }
                $this->db->prepare(
                    "UPDATE DON_HANG_ONLINE
                        SET TrangThai = 'da_giao',
                            PhiShipHoan = :exchShip,
                            NgayShipperGiao = COALESCE(NgayShipperGiao, NOW()),
                            NgayGiaoThanhCong = NOW(),
                            XacNhanGiaoBoi = 'admin',
                            NgayCapNhat = NOW()
                      WHERE MaDon = :code"
                )->execute([
                    ':exchShip' => $exchangeOutbound,
                    ':code'     => $maDon,
                ]);

                $this->addTrackingEvent(
                    $maDon,
                    (string) ($order['MaVanDon'] ?? ''),
                    (string) ($order['DonViVanChuyen'] ?? ''),
                    'return_exchanged',
                    'Admin đã duyệt Đổi khúc vải mới & hoàn tất đơn: ' . mb_substr($finalNote, 0, 180),
                    'Bộ phận CSKH Tiệm Vải Online'
                );

                $this->db->commit();

                // Đơn đổi vải vẫn tính hoàn tất bình thường -> xuất Hóa đơn & cộng hoa hồng Affiliate
                $this->issueInvoice($maDon);
                $this->awardCommissions($maDon);
            } else {
                // reject: nếu đơn là đơn đã hủy VietQR thì giữ nguyên da_huy; ngược lại trả về cho_khach_xac_nhan
                $this->db->prepare(
                    "UPDATE YEU_CAU_TRA_HANG
                        SET TrangThai = 'tu_choi',
                            PhanHoiAdmin = :note,
                            NgayXuLy = NOW()
                      WHERE MaYeuCau = :id"
                )->execute([
                    ':note' => mb_substr($phanHoi, 0, 500),
                    ':id'   => $requestId,
                ]);

                if ((string) ($order['TrangThai'] ?? '') !== 'da_huy') {
                    $this->db->prepare(
                        "UPDATE DON_HANG_ONLINE
                            SET TrangThai = 'cho_khach_xac_nhan',
                                NgayShipperGiao = NOW(),
                                NgayCapNhat = NOW()
                          WHERE MaDon = :code"
                    )->execute([':code' => $maDon]);
                }

                $this->addTrackingEvent(
                    $maDon,
                    (string) ($order['MaVanDon'] ?? ''),
                    (string) ($order['DonViVanChuyen'] ?? ''),
                    'return_rejected',
                    'Admin từ chối yêu cầu khiếu nại: ' . mb_substr($phanHoi, 0, 180),
                    'Bộ phận CSKH Tiệm Vải Online'
                );

                $this->db->commit();
            }
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $error;
        }

        $updatedOrder = $this->getOrder($maDon);
        return [
            'requestId'      => $requestId,
            'decision'       => $decision,
            'maDon'          => $maDon,
            'voucherCode'    => $voucherCodeCreated,
            'restockedMeters'=> $restockedMeters,
            'order'          => $updatedOrder,
            'returnRequest'  => $updatedOrder['returnRequest'] ?? null,
        ];
    }

    /** Cộng lại số mét vải của đơn mua vải vào bảng CUON_VAI khi Admin tick "Nhập lại kho vải". */
    private function restockOrderFabricItems(string $code): float
    {
        $totalRestocked = 0.0;
        $stmt = $this->db->prepare(
            "SELECT MaVai, MaBienThe, SoMet, LoaiHang FROM CT_DON_HANG_ONLINE WHERE MaDon = :code"
        );
        $stmt->execute([':code' => $code]);
        $items = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        foreach ($items as $item) {
            if (($item['LoaiHang'] ?? 'vai') !== 'vai') {
                continue;
            }
            $soMet = round((float) ($item['SoMet'] ?? 0), 2);
            if ($soMet <= 0) {
                continue;
            }
            $maBienThe = (int) ($item['MaBienThe'] ?? 0);
            if ($maBienThe <= 0 && !empty($item['MaVai'])) {
                $rawCode = trim((string) $item['MaVai']);
                $stripped = ltrim($rawCode, '#');
                $btStmt = $this->db->prepare(
                    'SELECT MaBienThe FROM BIEN_THE_SP WHERE MaSKU = :sku OR MaSKU = :raw LIMIT 1'
                );
                $btStmt->execute([':sku' => $stripped, ':raw' => $rawCode]);
                $maBienThe = (int) ($btStmt->fetchColumn() ?: 0);
                if ($maBienThe <= 0 && $this->hasColumn('BIEN_THE_SP', 'MaVaiCode')) {
                    $btStmt2 = $this->db->prepare(
                        'SELECT MaBienThe FROM BIEN_THE_SP WHERE MaVaiCode = :raw OR MaVaiCode = :sku LIMIT 1'
                    );
                    $btStmt2->execute([':raw' => $rawCode, ':sku' => $stripped]);
                    $maBienThe = (int) ($btStmt2->fetchColumn() ?: 0);
                }
            }
            if ($maBienThe <= 0) {
                continue;
            }

            $rollStmt = $this->db->prepare(
                'SELECT MaCuonVai, DoDaiBanDau, DoDaiConLai FROM CUON_VAI WHERE MaBienThe = :bt ORDER BY MaCuonVai DESC LIMIT 1 FOR UPDATE'
            );
            $rollStmt->execute([':bt' => $maBienThe]);
            $roll = $rollStmt->fetch(PDO::FETCH_ASSOC);
            if ($roll) {
                $newRemaining = round((float) $roll['DoDaiConLai'] + $soMet, 2);
                $newInitial = max((float) $roll['DoDaiBanDau'], $newRemaining);
                $this->db->prepare(
                    'UPDATE CUON_VAI SET DoDaiBanDau = :init, DoDaiConLai = :rem WHERE MaCuonVai = :id'
                )->execute([
                    ':init' => $newInitial,
                    ':rem'  => $newRemaining,
                    ':id'   => (int) $roll['MaCuonVai'],
                ]);
                $this->syncRollTonKho((int) $roll['MaCuonVai'], $newRemaining);
            } else {
                $this->db->prepare(
                    'INSERT INTO CUON_VAI (MaBienThe, DoDaiBanDau, DoDaiConLai) VALUES (:bt, :len, :len)'
                )->execute([':bt' => $maBienThe, ':len' => $soMet]);
                $newRollId = (int) $this->db->lastInsertId();
                if ($newRollId > 0) {
                    $this->syncRollTonKho($newRollId, $soMet);
                }
            }
            $totalRestocked = round($totalRestocked + $soMet, 2);
            $this->syncVariantWebStockStatus($maBienThe);
        }

        return $totalRestocked;
    }

    /**
     * =====================================================================
     * XỬ LÝ RACE CONDITION TRONG LUỒNG ĐẶT HÀNG (PESSIMISTIC LOCKING + IDEMPOTENCY)
     * =====================================================================
     */

    private function findOrderCodeByIdempotencyKey(string $key, bool $forUpdate = false): ?string
    {
        try {
            $sql = 'SELECT MaDon FROM DON_HANG_ONLINE WHERE IdempotencyKey = :key LIMIT 1' . ($forUpdate ? ' FOR UPDATE' : '');
            $stmt = $this->db->prepare($sql);
            $stmt->execute([':key' => $key]);
            $found = $stmt->fetchColumn();
            return $found ? (string) $found : null;
        } catch (Throwable $ignored) {
            return null;
        }
    }

    private function isDuplicateIdempotencyError(Throwable $e): bool
    {
        if (!$e instanceof \PDOException) {
            return false;
        }
        $driverCode = (int) ($e->errorInfo[1] ?? 0);
        return $driverCode === 1062 && str_contains($e->getMessage(), 'uq_dhonline_idempotency');
    }

    private function isRetryableDeadlock(Throwable $e): bool
    {
        if (!$e instanceof \PDOException) {
            return false;
        }
        $sqlState = (string) ($e->errorInfo[0] ?? $e->getCode());
        $driverCode = (int) ($e->errorInfo[1] ?? 0);
        return $sqlState === '40001' || $driverCode === 1213 || $driverCode === 1205;
    }

    /** Tra cứu MaBienThe từ item đặt hàng (MaBienThe, MaSKU hoặc MaVaiCode). */
    private function resolveVariantIdForItem(array $item): int
    {
        $maBienThe = (int) ($item['maBienThe'] ?? $item['MaBienThe'] ?? 0);
        if ($maBienThe > 0) {
            return $maBienThe;
        }
        $rawCode = trim((string) ($item['maVai'] ?? $item['MaVai'] ?? ''));
        if ($rawCode === '') {
            return 0;
        }
        $stripped = ltrim($rawCode, '#');
        $stmt = $this->db->prepare('SELECT MaBienThe FROM BIEN_THE_SP WHERE MaSKU = :sku OR MaSKU = :raw LIMIT 1');
        $stmt->execute([':sku' => $stripped, ':raw' => $rawCode]);
        $found = (int) ($stmt->fetchColumn() ?: 0);
        if ($found > 0) {
            return $found;
        }
        if ($this->hasColumn('BIEN_THE_SP', 'MaVaiCode')) {
            $stmt2 = $this->db->prepare('SELECT MaBienThe FROM BIEN_THE_SP WHERE MaVaiCode = :raw OR MaVaiCode = :sku LIMIT 1');
            $stmt2->execute([':raw' => $rawCode, ':sku' => $stripped]);
            $found = (int) ($stmt2->fetchColumn() ?: 0);
            if ($found > 0) {
                return $found;
            }
        }
        if (preg_match('/^#?VAI-(\d+)$/i', $rawCode, $m)) {
            $candidateId = (int) $m[1];
            $chk = $this->db->prepare('SELECT MaBienThe FROM BIEN_THE_SP WHERE MaBienThe = :id LIMIT 1');
            $chk->execute([':id' => $candidateId]);
            return (int) ($chk->fetchColumn() ?: 0);
        }
        return 0;
    }

    /**
     * Khóa hàng BIEN_THE_SP & CUON_VAI bằng SELECT ... FOR UPDATE theo thứ tự MaBienThe tăng dần
     * (chống Deadlock vòng tròn) và trừ tồn kho nguyên tử trong Transaction.
     */
    private function lockAndDeductInventory(array &$normalized, int $maKH = 0): void
    {
        $neededByVariant = [];
        foreach ($normalized as $idx => $item) {
            if (($item['loaiHang'] ?? 'vai') !== 'vai') {
                continue;
            }
            $soMet = round((float) ($item['soMet'] ?? 0), 2);
            if ($soMet <= 0) {
                continue;
            }
            $maBienThe = $this->resolveVariantIdForItem($item);
            if ($maBienThe <= 0) {
                continue;
            }
            $normalized[$idx]['maBienThe'] = $maBienThe;
            if (!isset($neededByVariant[$maBienThe])) {
                $neededByVariant[$maBienThe] = [
                    'meters' => 0.0,
                    'label'  => (string) ($item['tenSP'] ?? ('Mã #' . $maBienThe)),
                ];
            }
            $neededByVariant[$maBienThe]['meters'] = round($neededByVariant[$maBienThe]['meters'] + $soMet, 2);
        }

        if ($neededByVariant === []) {
            return;
        }

        // Luôn khóa theo thứ tự MaBienThe tăng dần để tránh Deadlock khi 2 đơn đặt cùng tập vải theo thứ tự ngược nhau
        ksort($neededByVariant, SORT_NUMERIC);

        foreach ($neededByVariant as $maBienThe => $req) {
            $needed = (float) $req['meters'];

            // 1. Khóa dòng sản phẩm biến thể trước
            $btStmt = $this->db->prepare(
                'SELECT bt.MaBienThe, bt.TrangThaiWeb, bt.MauSac, sp.TenSP
                   FROM BIEN_THE_SP bt
                   LEFT JOIN SAN_PHAM sp ON sp.MaSP = bt.MaSP
                  WHERE bt.MaBienThe = :bt
                  FOR UPDATE'
            );
            $btStmt->execute([':bt' => $maBienThe]);
            $variant = $btStmt->fetch(PDO::FETCH_ASSOC);
            if (!$variant) {
                continue;
            }

            $displayName = trim((string) ($variant['TenSP'] ?? $req['label']));
            if (!empty($variant['MauSac']) && !str_contains(mb_strtolower($displayName, 'UTF-8'), mb_strtolower((string) $variant['MauSac'], 'UTF-8'))) {
                $displayName .= ' - ' . $variant['MauSac'];
            }

            $statusWeb = mb_strtolower(trim((string) ($variant['TrangThaiWeb'] ?? '')), 'UTF-8');
            if ($statusWeb === 'tạm hết hàng') {
                throw new \RuntimeException('Sản phẩm "' . $displayName . '" hiện đang tạm hết hàng.', 409);
            }

            // 2. Khóa toàn bộ các cuộn vải còn tồn kho của biến thể này (ưu tiên cắt cuộn ngắn trước để tối ưu vải lẻ)
            $rollStmt = $this->db->prepare(
                'SELECT MaCuonVai, DoDaiConLai
                   FROM CUON_VAI
                  WHERE MaBienThe = :bt AND DoDaiConLai > 0
                  ORDER BY DoDaiConLai ASC, MaCuonVai ASC
                  FOR UPDATE'
            );
            $rollStmt->execute([':bt' => $maBienThe]);
            $rolls = $rollStmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

            $available = 0.0;
            foreach ($rolls as $r) {
                $available = round($available + (float) $r['DoDaiConLai'], 2);
            }

            if ($available + 0.001 < $needed) {
                // Kiểm tra xem chính khách này có đang có đơn VietQR 'cho_thanh_toan' giữ chỗ sản phẩm này không
                $selfHoldHint = '';
                if ($maKH > 0) {
                    $holdStmt = $this->db->prepare(
                        "SELECT dh.MaDon, COALESCE(SUM(ct.SoMet), 0) AS HeldMet
                           FROM DON_HANG_ONLINE dh
                           JOIN CT_DON_HANG_ONLINE ct ON ct.MaDon = dh.MaDon
                          WHERE dh.MaKH = :maKH
                            AND dh.TrangThai = 'cho_thanh_toan'
                            AND dh.TonKhoDaTru = 1
                            AND ct.MaBienThe = :bt
                          GROUP BY dh.MaDon
                          ORDER BY dh.NgayTao DESC
                          LIMIT 1"
                    );
                    $holdStmt->execute([':maKH' => $maKH, ':bt' => $maBienThe]);
                    $holdRow = $holdStmt->fetch(PDO::FETCH_ASSOC);
                    if ($holdRow && !empty($holdRow['MaDon'])) {
                        $heldFmt = rtrim(rtrim(number_format((float) $holdRow['HeldMet'], 2, '.', ''), '0'), '.');
                        $selfHoldHint = ' Lưu ý: Đơn #' . $holdRow['MaDon'] . ' của bạn đang chờ thanh toán VietQR và giữ chỗ ' . $heldFmt . 'm (tự nhả kho sau 15 phút) — hãy vào Đơn hàng của tôi để thanh toán tiếp hoặc hủy đơn đó để nhả kho ngay.';
                    }
                }
                if ($available <= 0.001) {
                    $this->syncVariantWebStockStatus($maBienThe);
                    throw new \RuntimeException(
                        'Sản phẩm "' . $displayName . '" vừa tạm hết hàng (đã có đơn khác giữ hết cuộn cuối cùng).' . ($selfHoldHint !== '' ? $selfHoldHint : ' Vui lòng kiểm tra lại giỏ hàng.'),
                        409
                    );
                }
                throw new \RuntimeException(
                    'Sản phẩm "' . $displayName . '" hiện không đủ số lượng bạn chọn.' . ($selfHoldHint !== '' ? $selfHoldHint : ' Có thể khách khác vừa đặt trước bạn — vui lòng giảm số mét hoặc chọn mẫu khác.'),
                    409
                );
            }

            // 3. Trừ tồn kho nguyên tử trên các cuộn đã khóa (đồng bộ cả CUON_VAI lẫn TON_KHO)
            $remainingToDeduct = $needed;
            $updateRollStmt = $this->db->prepare('UPDATE CUON_VAI SET DoDaiConLai = :rem WHERE MaCuonVai = :id');
            foreach ($rolls as $r) {
                if ($remainingToDeduct <= 0.001) {
                    break;
                }
                $rollLen = round((float) $r['DoDaiConLai'], 2);
                $take = min($rollLen, $remainingToDeduct);
                $newLen = max(0.0, round($rollLen - $take, 2));
                $rollId = (int) $r['MaCuonVai'];
                $updateRollStmt->execute([
                    ':rem' => $newLen,
                    ':id'  => $rollId,
                ]);
                $this->syncRollTonKho($rollId, $newLen);
                $remainingToDeduct = round($remainingToDeduct - $take, 2);
            }

            // 4. Nếu vừa cắt hết cuộn cuối cùng -> tự động chuyển TrangThaiWeb = 'Tạm hết hàng'
            $this->syncVariantWebStockStatus($maBienThe);
        }
    }

    /** Đồng bộ bảng TON_KHO theo đúng DoDaiConLai của từng cuộn vải trong CUON_VAI. */
    private function syncRollTonKho(int $maCuonVai, float $newLen): void
    {
        if ($maCuonVai <= 0) {
            return;
        }
        try {
            $upd = $this->db->prepare('UPDATE TON_KHO SET SoLuongTon = :len WHERE MaCuonVai = :id');
            $upd->execute([':len' => $newLen, ':id' => $maCuonVai]);
            if ($upd->rowCount() === 0) {
                $chk = $this->db->prepare('SELECT 1 FROM TON_KHO WHERE MaCuonVai = :id LIMIT 1');
                $chk->execute([':id' => $maCuonVai]);
                if (!$chk->fetchColumn()) {
                    $this->db->prepare('INSERT INTO TON_KHO (MaCuonVai, SoLuongTon) VALUES (:id, :len)')
                        ->execute([':id' => $maCuonVai, ':len' => $newLen]);
                }
            }
        } catch (Throwable $ignored) {
            // Không làm gián đoạn giao dịch nếu DB không có bảng TON_KHO.
        }
    }

    /** Khóa dòng VOUCHER (FOR UPDATE) trong Transaction để chống tranh chấp lượt sử dụng cuối cùng. */
    private function lockAndRevalidateVoucher(int $voucherId, string $voucherCode, float $subtotal, array $context): array
    {
        $stmt = $this->db->prepare('SELECT * FROM VOUCHER WHERE MaVoucher = :id FOR UPDATE');
        $stmt->execute([':id' => $voucherId]);
        $voucher = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$voucher || (int) ($voucher['TrangThai'] ?? 0) !== 1) {
            throw new \RuntimeException('Mã voucher "' . $voucherCode . '" đã tạm ngưng hoặc không còn hiệu lực.', 409);
        }
        $limit = (int) ($voucher['GioiHanLuot'] ?? 0);
        $used = (int) ($voucher['SoLuotDaDung'] ?? 0);
        if ($limit > 0 && $used >= $limit) {
            throw new \RuntimeException('Mã voucher "' . $voucherCode . '" vừa hết lượt sử dụng cuối cùng (khách khác đã áp dụng trước bạn).', 409);
        }

        $perCustomerLimit = (int) ($voucher['GioiHanMoiKhach'] ?? 1);
        $maKH = !empty($context['maKH']) ? (int) $context['maKH'] : 0;
        $normPhone = $this->normalizePhone((string) ($context['sdt'] ?? ''));
        if ($perCustomerLimit > 0 && ($maKH > 0 || $normPhone !== '')) {
            $usedByCustomer = $this->countCustomerVoucherUsage($voucherId, $maKH > 0 ? $maKH : null, $normPhone);
            if ($usedByCustomer >= $perCustomerLimit) {
                throw new \RuntimeException('Bạn đã sử dụng hết lượt cho mã voucher "' . $voucherCode . '".', 409);
            }
        }

        $rawItems = is_array($context['items'] ?? null) ? $context['items'] : [];
        $enrichedItems = $this->enrichItemsForVoucherMatching($rawItems);
        $matchInfo = $this->computeMatchedSubtotalForVoucher($voucher, $enrichedItems, $subtotal);
        return $this->applyVoucher($voucher, (float) $matchInfo['subtotal']);
    }

    /** Đồng bộ trạng thái BIEN_THE_SP.TrangThaiWeb ('Tạm hết hàng' <-> 'Đang bán Web') theo tổng mét tồn kho CUON_VAI. */
    private function syncVariantWebStockStatus(int $maBienThe): float
    {
        if ($maBienThe <= 0) {
            return 0.0;
        }
        try {
            $sumStmt = $this->db->prepare('SELECT COALESCE(SUM(CASE WHEN DoDaiConLai > 0 THEN DoDaiConLai ELSE 0 END), 0) FROM CUON_VAI WHERE MaBienThe = :bt');
            $sumStmt->execute([':bt' => $maBienThe]);
            $totalRemaining = round((float) $sumStmt->fetchColumn(), 2);

            $curStmt = $this->db->prepare('SELECT TrangThaiWeb FROM BIEN_THE_SP WHERE MaBienThe = :bt LIMIT 1');
            $curStmt->execute([':bt' => $maBienThe]);
            $curStatus = trim((string) ($curStmt->fetchColumn() ?: ''));
            $curLower = mb_strtolower($curStatus, 'UTF-8');

            if ($curStatus === 'Chỉ đồng bộ ERP') {
                return $totalRemaining;
            }
            if ($totalRemaining <= 0.001 && $curLower !== 'tạm hết hàng') {
                $this->db->prepare("UPDATE BIEN_THE_SP SET TrangThaiWeb = 'Tạm hết hàng' WHERE MaBienThe = :bt")
                    ->execute([':bt' => $maBienThe]);
            } elseif ($totalRemaining > 0.001 && $curLower === 'tạm hết hàng') {
                $this->db->prepare("UPDATE BIEN_THE_SP SET TrangThaiWeb = 'Đang bán Web' WHERE MaBienThe = :bt")
                    ->execute([':bt' => $maBienThe]);
            }
            return $totalRemaining;
        } catch (Throwable $ignored) {
            return 0.0;
        }
    }

    private function buildRefundVietQrUrl(string $bankName, string $accountNo, string $holder, float $amount, string $memo): ?string
    {
        if (!class_exists(\AdminOperationsModel::class, false)) {
            $opsPath = dirname(__DIR__, 2) . '/Admin/Models/AdminOperationsModel.php';
            if (is_file($opsPath)) {
                require_once $opsPath;
            }
        }
        $bankCode = class_exists(\AdminOperationsModel::class, false)
            ? \AdminOperationsModel::getVietQrBankCode($bankName)
            : null;
        if (!$bankCode) {
            // Nếu khách nhập trực tiếp mã ngân hàng ngắn không dấu (vd: MB, VCB, ACB, TPB...)
            $clean = preg_replace('/[^A-Za-z0-9]/', '', $bankName) ?? '';
            if ($clean === '') {
                return null;
            }
            $bankCode = $clean;
        }
        return 'https://img.vietqr.io/image/'
            . rawurlencode($bankCode) . '-' . rawurlencode($accountNo) . '-compact2.png'
            . '?amount=' . (int) round($amount)
            . '&addInfo=' . rawurlencode($memo)
            . '&accountName=' . rawurlencode($holder);
    }

    private function generateCode(): string
    {
        for ($attempt = 0; $attempt < 8; $attempt++) {
            $code = 'AUR';
            for ($i = 0; $i < 6; $i++) {
                $code .= self::CODE_ALPHABET[random_int(0, strlen(self::CODE_ALPHABET) - 1)];
            }
            $stmt = $this->db->prepare('SELECT 1 FROM DON_HANG_ONLINE WHERE MaDon = :code LIMIT 1');
            $stmt->execute([':code' => $code]);
            if (!$stmt->fetchColumn()) {
                return $code;
            }
        }
        return 'AUR' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 6));
    }
}
