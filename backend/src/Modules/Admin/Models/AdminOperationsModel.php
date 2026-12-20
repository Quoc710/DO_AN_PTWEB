<?php
declare(strict_types=1);

require_once __DIR__ . '/../../../Config/database.php';

/** Data access for Lookbook moderation and tailor withdrawals in the Admin module. */
class AdminOperationsModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
        $this->ensureWithdrawalWorkflowSchema();
        $this->ensureTransferSchema();
        $this->ensureLookbookReviewSchema();
    }

    private function ensureLookbookReviewSchema(): void
    {
        $columns = [
            'LyDoTuChoi' => 'VARCHAR(500) NULL',
            'NgayDuyet'  => 'DATETIME NULL',
        ];
        foreach ($columns as $name => $definition) {
            $stmt = $this->db->query("SHOW COLUMNS FROM LOOKBOOK LIKE " . $this->db->quote($name));
            if (!$stmt->fetch()) {
                $this->db->exec("ALTER TABLE LOOKBOOK ADD COLUMN {$name} {$definition}");
            }
        }
    }

    private function ensureWithdrawalWorkflowSchema(): void
    {
        $columns = [
            'MaGiaoDich' => 'VARCHAR(100) NULL',
            'LyDoTuChoi' => 'VARCHAR(500) NULL',
            'NgayDuyet' => 'DATETIME NULL',
            'NgayHoanTat' => 'DATETIME NULL',
            'NgayTuChoi' => 'DATETIME NULL',
            'NganHangNhan' => 'VARCHAR(100) NULL',
            'SoTaiKhoanNhan' => 'VARCHAR(50) NULL',
            'TenChuTaiKhoanNhan' => 'VARCHAR(150) NULL',
        ];
        foreach ($columns as $name => $definition) {
            $stmt = $this->db->query("SHOW COLUMNS FROM YEU_CAU_RUT_TIEN LIKE " . $this->db->quote($name));
            if (!$stmt->fetch()) {
                $this->db->exec("ALTER TABLE YEU_CAU_RUT_TIEN ADD COLUMN {$name} {$definition}");
            }
        }
    }

    private function ensureTransferSchema(): void
    {
        $this->db->exec("CREATE TABLE IF NOT EXISTS LICH_SU_CHUYEN_TIEN (
            MaChuyenTien BIGINT AUTO_INCREMENT PRIMARY KEY,
            MaYeuCau INT NOT NULL UNIQUE,
            NganHangNguon VARCHAR(100) NOT NULL,
            SoTaiKhoanNguon VARCHAR(50) NOT NULL,
            TenChuNguon VARCHAR(150) NOT NULL,
            NganHangNhan VARCHAR(100) NOT NULL,
            SoTaiKhoanNhan VARCHAR(50) NOT NULL,
            TenChuTaiKhoanNhan VARCHAR(150) NOT NULL,
            SoTien DECIMAL(18,2) NOT NULL,
            MaGiaoDich VARCHAR(100) NOT NULL UNIQUE,
            MaWebhookId VARCHAR(64) NULL,
            MaThamChieuNganHang VARCHAR(100) NULL,
            NgayXacNhan DATETIME NULL,
            TrangThai VARCHAR(30) NOT NULL DEFAULT 'Chờ xác nhận',
            NgayTao DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            CONSTRAINT FK_CHUYENTIEN_YEUCAU FOREIGN KEY (MaYeuCau) REFERENCES YEU_CAU_RUT_TIEN(MaYeuCau)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        foreach ([
            'MaWebhookId' => 'VARCHAR(64) NULL',
            'MaThamChieuNganHang' => 'VARCHAR(100) NULL',
            'NgayXacNhan' => 'DATETIME NULL',
        ] as $name => $definition) {
            $stmt = $this->db->query("SHOW COLUMNS FROM LICH_SU_CHUYEN_TIEN LIKE " . $this->db->quote($name));
            if (!$stmt->fetch()) $this->db->exec("ALTER TABLE LICH_SU_CHUYEN_TIEN ADD COLUMN {$name} {$definition}");
        }
        $index = $this->db->query("SHOW INDEX FROM LICH_SU_CHUYEN_TIEN WHERE Column_name = 'MaWebhookId' AND Non_unique = 0");
        if (!$index->fetch()) $this->db->exec('CREATE UNIQUE INDEX UX_CHUYENTIEN_WEBHOOK ON LICH_SU_CHUYEN_TIEN (MaWebhookId)');
    }

    public function getTransferHistory(): array
    {
        $sql = "SELECT lt.*, yc.HinhThuc, nv.TenNV, nv.TenTiemMay
                FROM LICH_SU_CHUYEN_TIEN lt
                JOIN YEU_CAU_RUT_TIEN yc ON yc.MaYeuCau = lt.MaYeuCau
                JOIN NHAN_VIEN nv ON nv.MaNV = yc.MaNV
                ORDER BY lt.MaChuyenTien DESC LIMIT 200";
        return $this->db->query($sql)->fetchAll();
    }

    private function normalizeLookbookImage(array $row): string
    {
        $candidates = [
            trim((string) ($row['URLHinhAnh'] ?? '')),
            trim((string) ($row['HinhAnhMacro'] ?? '')),
            trim((string) ($row['HinhAnh'] ?? '')),
        ];
        foreach ($candidates as $path) {
            if ($path === '') continue;
            if (preg_match('#^(https?://|data:image/)#i', $path)) return $path;
            $normalized = str_starts_with($path, '/') ? $path : ('/' . ltrim($path, '/'));
            if (is_file(dirname(__DIR__, 5) . $normalized)) {
                return $normalized;
            }
        }
        return '/hinhanh/fabric-cotton-beige.jpg';
    }

    private function attachLookbookSizeCharts(array &$rows): void
    {
        $ids = [];
        foreach ($rows as &$r) {
            $r['SizeChart'] = [];
            $id = (int) ($r['MaLookBook'] ?? 0);
            if ($id > 0) {
                $ids[$id] = $id;
            }
        }
        unset($r);
        if ($ids === []) {
            return;
        }
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $this->db->prepare(
            "SELECT MaLookBook, SizeCode, ChieuCaoTuCm, ChieuCaoDenCm, CanNangTuKg, CanNangDenKg, SoMetVai
             FROM LOOKBOOK_SIZE_CHART
             WHERE MaLookBook IN ({$placeholders})
             ORDER BY FIELD(SizeCode, 'XS', 'S', 'M', 'L', 'XL', 'XXL', 'XXXL'), SizeCode"
        );
        $stmt->execute(array_values($ids));
        $byId = [];
        foreach ($stmt->fetchAll() as $sz) {
            $byId[(int) $sz['MaLookBook']][] = $sz;
        }
        $baseByCategory = [
            'Đầm & Váy' => 2.8, 'Áo dài truyền thống' => 4.5,
            'Áo sơ mi & Áo kiểu' => 1.9, 'Áo sơ mi & Công sở' => 1.9,
            'Quần & Chân váy' => 2.1, 'Vest, Blazer & Áo khoác' => 3.5,
            'Vest & Blazer' => 3.5, 'Trang phục nam' => 2.8,
            'Trang phục trẻ em' => 1.3, 'Đồ bộ & Đồ ngủ' => 2.5,
            'Đồng phục' => 2.2, 'Phụ kiện' => 0.8,
        ];
        $sizeFactor = ['XS' => 0.90, 'S' => 0.95, 'M' => 1.00, 'L' => 1.08, 'XL' => 1.16, 'XXL' => 1.25];
        foreach ($rows as &$r) {
            $chart = $byId[(int) ($r['MaLookBook'] ?? 0)] ?? [];
            $width = 1.45;
            $widthDesc = (string) ($r['ChatLieuSize'] ?? '');
            if (preg_match('/(\d+)\s*m\s*(\d{2})/iu', $widthDesc, $m)) {
                $width = (float) $m[1] + ((float) $m[2] / 100);
            } elseif (preg_match('/(\d+)[.,](\d{2})\s*m/iu', $widthDesc, $m)) {
                $width = (float) $m[1] + ((float) $m[2] / 100);
            } elseif (preg_match('/(\d{3})\s*cm/iu', $widthDesc, $m)) {
                $width = (float) $m[1] / 100;
            }
            $widthFactor = $width < 1.2 ? 1.25 : ($width < 1.4 ? 1.15 : ($width < 1.45 ? 1.08 : ($width > 1.55 ? 0.96 : 1.0)));
            $catBase = $baseByCategory[(string) ($r['DanhMuc'] ?? '')] ?? 2.5;
            foreach ($chart as &$sz) {
                if ((float) ($sz['SoMetVai'] ?? 0) <= 0) {
                    $code = strtoupper((string) ($sz['SizeCode'] ?? 'M'));
                    $sz['SoMetVai'] = ceil(($catBase * ($sizeFactor[$code] ?? 1.0) * $widthFactor * 1.10) * 10) / 10;
                }
            }
            unset($sz);
            $r['SizeChart'] = $chart;
            if ($chart !== []) {
                $r['DinhLuongVai'] = implode(' · ', array_map(static function (array $sz): string {
                    return $sz['SizeCode'] . ': ' . number_format((float) $sz['SoMetVai'], 1, ',', '.') . 'm';
                }, $chart));
            }
        }
        unset($r);
    }

    public function getPendingLookbooks(): array
    {
        $sql = "SELECT lb.MaLookBook, lb.TenLookBook, lb.URLHinhAnh, lb.DinhLuongVai,
                       COALESCE(NULLIF(TRIM(lb.DanhMuc), ''), 'Lookbook') AS DanhMuc,
                       COALESCE(lb.GiaCongMay, 0) AS GiaCongMay,
                       COALESCE(lb.MoTa, '') AS MoTa,
                       lb.NgayDang, lb.MaBienThe,
                       COALESCE(NULLIF(TRIM(bt.MaVaiCode), ''), CONCAT('#', bt.MaSKU), '') AS MaVaiCode,
                       bt.MauSac, bt.ChatLieuSize, bt.TrangThaiWeb,
                       bt.HinhAnhMacro, bt.HinhAnh,
                       COALESCE(bg.DonGia, 0) AS DonGiaVai,
                       COALESCE(cv.SoMetTon, 0) AS SoMetTon,
                       sp.TenSP,
                       nv.MaNV, nv.TenNV, nv.TenTiemMay, nv.SDT, nv.CapBac, nv.AffiliateCode,
                       (SELECT COUNT(*) FROM NHANVIEN_LOOKBOOK nl2
                        JOIN LOOKBOOK lb2 ON lb2.MaLookBook = nl2.MaLookBook
                        WHERE nl2.MaNV = nv.MaNV AND lb2.TrangThaiDuyet = 'Đã duyệt') AS ApprovedCount
                FROM LOOKBOOK lb
                LEFT JOIN BIEN_THE_SP bt ON lb.MaBienThe = bt.MaBienThe
                LEFT JOIN SAN_PHAM sp ON bt.MaSP = sp.MaSP
                LEFT JOIN (
                    SELECT MaBienThe, MIN(DonGia) AS DonGia FROM BANG_GIA GROUP BY MaBienThe
                ) bg ON bt.MaBienThe = bg.MaBienThe
                LEFT JOIN (
                    SELECT MaBienThe, SUM(CASE WHEN DoDaiConLai > 0 THEN DoDaiConLai ELSE 0 END) AS SoMetTon FROM CUON_VAI GROUP BY MaBienThe
                ) cv ON bt.MaBienThe = cv.MaBienThe
                LEFT JOIN NHANVIEN_LOOKBOOK nvlb ON lb.MaLookBook = nvlb.MaLookBook
                LEFT JOIN NHAN_VIEN nv ON nvlb.MaNV = nv.MaNV
                WHERE lb.TrangThaiDuyet = 'Chờ duyệt'
                ORDER BY lb.MaLookBook DESC";
        $rows = $this->db->query($sql)->fetchAll();
        foreach ($rows as &$r) {
            $r['URLHinhAnh'] = $this->normalizeLookbookImage($r);
        }
        unset($r);
        $this->attachLookbookSizeCharts($rows);
        return $rows;
    }

    /** Lấy toàn bộ danh sách & lịch sử bài Lookbook thợ may đã đăng (Đã duyệt / Chờ duyệt / Từ chối). */
    public function getAllLookbooksHistory(int $limit = 200): array
    {
        $limit = max(1, min(500, $limit));
        $sql = "SELECT lb.MaLookBook, lb.TenLookBook, lb.URLHinhAnh, lb.DinhLuongVai,
                       COALESCE(NULLIF(TRIM(lb.DanhMuc), ''), 'Lookbook') AS DanhMuc,
                       COALESCE(lb.GiaCongMay, 0) AS GiaCongMay,
                       COALESCE(lb.MoTa, '') AS MoTa,
                       COALESCE(NULLIF(TRIM(lb.TrangThaiDuyet), ''), 'Đã duyệt') AS TrangThaiDuyet,
                       lb.LyDoTuChoi, lb.NgayDang, lb.NgayDuyet, lb.MaBienThe,
                       COALESCE(NULLIF(TRIM(bt.MaVaiCode), ''), CONCAT('#', bt.MaSKU), '') AS MaVaiCode,
                       bt.HinhAnhMacro, bt.HinhAnh, bt.ChatLieuSize,
                       COALESCE(bg.DonGia, 0) AS DonGiaVai,
                       COALESCE(cv.SoMetTon, 0) AS SoMetTon,
                       sp.TenSP, bt.MauSac,
                       nv.MaNV, nv.TenNV, nv.TenTiemMay, nv.SDT, nv.CapBac, nv.AffiliateCode
                FROM LOOKBOOK lb
                LEFT JOIN BIEN_THE_SP bt ON lb.MaBienThe = bt.MaBienThe
                LEFT JOIN SAN_PHAM sp ON bt.MaSP = sp.MaSP
                LEFT JOIN (
                    SELECT MaBienThe, MIN(DonGia) AS DonGia FROM BANG_GIA GROUP BY MaBienThe
                ) bg ON bt.MaBienThe = bg.MaBienThe
                LEFT JOIN (
                    SELECT MaBienThe, SUM(CASE WHEN DoDaiConLai > 0 THEN DoDaiConLai ELSE 0 END) AS SoMetTon FROM CUON_VAI GROUP BY MaBienThe
                ) cv ON bt.MaBienThe = cv.MaBienThe
                LEFT JOIN NHANVIEN_LOOKBOOK nvlb ON lb.MaLookBook = nvlb.MaLookBook
                LEFT JOIN NHAN_VIEN nv ON nvlb.MaNV = nv.MaNV
                ORDER BY lb.MaLookBook DESC
                LIMIT {$limit}";
        $rows = $this->db->query($sql)->fetchAll();
        foreach ($rows as &$r) {
            $r['URLHinhAnh'] = $this->normalizeLookbookImage($r);
        }
        unset($r);
        $this->attachLookbookSizeCharts($rows);
        return $rows;
    }

    public function updateLookbookStatus(int $lookbookId, string $status, string $reason = ''): void
    {
        if ($lookbookId < 1 || !in_array($status, ['Đã duyệt', 'Từ chối'], true)) {
            throw new InvalidArgumentException('Thông tin duyệt Lookbook không hợp lệ.');
        }

        $cleanReason = trim($reason);
        if ($status === 'Từ chối') {
            if ($cleanReason === '') {
                throw new InvalidArgumentException('Vui lòng nhập lý do từ chối bài Lookbook để thợ may biết và chỉnh sửa.');
            }
            if (mb_strlen($cleanReason, 'UTF-8') > 500) {
                $cleanReason = mb_substr($cleanReason, 0, 500, 'UTF-8');
            }
        } else {
            $cleanReason = '';
        }

        $stmt = $this->db->prepare(
            "UPDATE LOOKBOOK
             SET TrangThaiDuyet = :status,
                 LyDoTuChoi = :reason,
                 NgayDuyet = CURRENT_TIMESTAMP
             WHERE MaLookBook = :id AND TrangThaiDuyet = 'Chờ duyệt'"
        );
        $stmt->execute([
            ':status' => $status,
            ':reason' => $cleanReason !== '' ? $cleanReason : null,
            ':id'     => $lookbookId,
        ]);
        if ($stmt->rowCount() !== 1) {
            throw new RuntimeException('Bài Lookbook không tồn tại hoặc đã được xử lý.');
        }
    }

    public function getPendingWithdrawals(): array
    {
        $sql = "SELECT yc.MaYeuCau, yc.SoTien, yc.HinhThuc, yc.ThongTinNhan, yc.NgayTao,
                       nv.TenNV, nv.TenTiemMay, nv.SDT, nv.SoTaiKhoan, nv.NganHang, nv.TenChuTaiKhoan,
                       vhh.SoTienHoaHong
                FROM YEU_CAU_RUT_TIEN yc
                INNER JOIN NHAN_VIEN nv ON yc.MaNV = nv.MaNV
                LEFT JOIN VI_HOA_HONG vhh ON nv.MaNV = vhh.MaNV
                WHERE yc.TrangThai = 'Chờ duyệt'
                ORDER BY yc.MaYeuCau DESC";
        return $this->db->query($sql)->fetchAll();
    }

    public function getAwaitingTransferWithdrawals(): array
    {
        $sql = "SELECT yc.MaYeuCau, yc.SoTien, yc.HinhThuc, yc.ThongTinNhan,
                       COALESCE(yc.NganHangNhan, nv.NganHang) AS NganHangNhan,
                       COALESCE(yc.SoTaiKhoanNhan, nv.SoTaiKhoan) AS SoTaiKhoanNhan,
                       COALESCE(yc.TenChuTaiKhoanNhan, nv.TenChuTaiKhoan) AS TenChuTaiKhoanNhan,
                       yc.NgayTao, yc.NgayDuyet, lt.MaGiaoDich AS NoiDungChuyenKhoan,
                       nv.TenNV, nv.TenTiemMay, nv.SDT, nv.SoTaiKhoan, nv.NganHang, nv.TenChuTaiKhoan,
                       vhh.SoTienHoaHong
                FROM YEU_CAU_RUT_TIEN yc
                INNER JOIN NHAN_VIEN nv ON yc.MaNV = nv.MaNV
                LEFT JOIN VI_HOA_HONG vhh ON nv.MaNV = vhh.MaNV
                LEFT JOIN LICH_SU_CHUYEN_TIEN lt ON lt.MaYeuCau = yc.MaYeuCau
                WHERE yc.TrangThai = 'Chờ chuyển khoản'
                ORDER BY yc.MaYeuCau DESC";
        return $this->db->query($sql)->fetchAll();
    }

    public function getWithdrawalHistory(): array
    {
        $sql = "SELECT yc.MaYeuCau, yc.SoTien, yc.HinhThuc, yc.ThongTinNhan, yc.TrangThai,
                       yc.NgayTao, yc.NgayDuyet, yc.NgayHoanTat, yc.NgayTuChoi, yc.MaGiaoDich, yc.LyDoTuChoi,
                       nv.TenNV, nv.TenTiemMay
                FROM YEU_CAU_RUT_TIEN yc
                INNER JOIN NHAN_VIEN nv ON yc.MaNV = nv.MaNV
                ORDER BY yc.MaYeuCau DESC LIMIT 200";
        return $this->db->query($sql)->fetchAll();
    }

    public function approveWithdrawal(int $requestId): void
    {
        if ($requestId < 1) {
            throw new InvalidArgumentException('Mã yêu cầu rút tiền không hợp lệ.');
        }

        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare('SELECT yc.*, nv.NganHang, nv.SoTaiKhoan, nv.TenChuTaiKhoan FROM YEU_CAU_RUT_TIEN yc JOIN NHAN_VIEN nv ON nv.MaNV = yc.MaNV WHERE yc.MaYeuCau = :id FOR UPDATE');
            $stmt->execute([':id' => $requestId]);
            $request = $stmt->fetch();
            if (!$request || $request['TrangThai'] !== 'Chờ duyệt') {
                throw new RuntimeException('Yêu cầu không tồn tại hoặc đã được xử lý.');
            }

            $walletStmt = $this->db->prepare('SELECT SoTienHoaHong FROM VI_HOA_HONG WHERE MaNV = :employee FOR UPDATE');
            $walletStmt->execute([':employee' => $request['MaNV']]);
            $wallet = $walletStmt->fetch();
            $reservedStmt = $this->db->prepare("SELECT COALESCE(SUM(SoTien), 0) FROM YEU_CAU_RUT_TIEN WHERE MaNV = :employee AND TrangThai IN ('Chờ duyệt', 'Chờ chuyển khoản') AND MaYeuCau <> :id");
            $reservedStmt->execute([':employee' => $request['MaNV'], ':id' => $requestId]);
            $reservedOther = (float)$reservedStmt->fetchColumn();
            if (!$wallet || (float)$wallet['SoTienHoaHong'] - $reservedOther < (float)$request['SoTien']) {
                throw new RuntimeException('Số dư khả dụng không đủ vì đang có yêu cầu rút khác được giữ chỗ.');
            }

            // Hỗ trợ cả 2 hình thức: Đổi voucher mua vải (+10% bonus) và Rút về ngân hàng (VietQR)
            if ($request['HinhThuc'] === 'MuaVaiAura') {
                $voucherCode = 'TAILOR' . str_pad((string) $requestId, 4, '0', STR_PAD_LEFT);
                $bonusAmount = round((float) $request['SoTien'] * 1.10, 0);
                $this->db->prepare(
                    "UPDATE YEU_CAU_RUT_TIEN
                        SET TrangThai = 'Đã chuyển khoản', MaGiaoDich = :memo, NgayDuyet = CURRENT_TIMESTAMP, NgayHoanTat = CURRENT_TIMESTAMP
                      WHERE MaYeuCau = :id AND TrangThai = 'Chờ duyệt'"
                )->execute([':memo' => $voucherCode, ':id' => $requestId]);
                $this->db->prepare('UPDATE VI_HOA_HONG SET SoTienHoaHong = SoTienHoaHong - :amount WHERE MaNV = :employee')
                    ->execute([':amount' => $request['SoTien'], ':employee' => $request['MaNV']]);
                $this->db->prepare(
                    "INSERT IGNORE INTO LICH_SU_HOA_HONG (MaNV, MaDonHangCode, LoaiGiaoDich, SoTien, TrangThai)
                     VALUES (:employee, :code, :desc, :amount, 'Thành công')"
                )->execute([
                    ':employee' => $request['MaNV'],
                    ':code' => '#WD-' . $requestId,
                    ':desc' => 'Đổi voucher mua vải (+10%): ' . $voucherCode . ' (' . number_format($bonusAmount, 0, ',', '.') . '₫)',
                    ':amount' => -1 * (float) $request['SoTien'],
                ]);
                try {
                    $this->db->prepare(
                        "INSERT IGNORE INTO VOUCHER (GiaTriVoucher, HanSuDung, MaCode, TenChuongTrinh, MoTaDieuKien, LoaiGiam, GioiHanLuot, SoLuotDaDung, TrangThai, DonToiThieu, GiamToiDa, GioiHanMoiKhach, ApDungLoaiDon)
                         VALUES (:val, DATE_ADD(CURDATE(), INTERVAL 90 DAY), :code, :name, :desc, 'VNĐ', 1, 0, 1, 0, 0, 1, 'mua_vai')"
                    )->execute([
                        ':val'  => $bonusAmount,
                        ':code' => $voucherCode,
                        ':name' => 'Voucher Đổi Ví Thợ May (+10%)',
                        ':desc' => 'Đổi từ yêu cầu rút #' . $requestId . ' · Áp dụng 1 lần cho đơn Mua vải',
                    ]);
                } catch (Throwable $ignored) {}
                $this->db->commit();
                return;
            }

            if ($request['HinhThuc'] !== 'NganHang') throw new RuntimeException('Hình thức rút tiền không hợp lệ.');
            $request['NganHangNhan'] = $request['NganHangNhan'] ?: $request['NganHang'];
            $request['SoTaiKhoanNhan'] = $request['SoTaiKhoanNhan'] ?: $request['SoTaiKhoan'];
            $request['TenChuTaiKhoanNhan'] = $request['TenChuTaiKhoanNhan'] ?: $request['TenChuTaiKhoan'];
            if (empty($request['NganHangNhan']) || empty($request['SoTaiKhoanNhan']) || empty($request['TenChuTaiKhoanNhan'])) {
                throw new RuntimeException('Yêu cầu chưa có đủ tài khoản thụ hưởng của thợ may.');
            }
            $memo = 'AURAWD' . str_pad((string)$requestId, 8, '0', STR_PAD_LEFT);
            $this->db->prepare('UPDATE YEU_CAU_RUT_TIEN SET NganHangNhan = :bank, SoTaiKhoanNhan = :account, TenChuTaiKhoanNhan = :holder WHERE MaYeuCau = :id')
                ->execute([':bank' => $request['NganHangNhan'], ':account' => $request['SoTaiKhoanNhan'], ':holder' => $request['TenChuTaiKhoanNhan'], ':id' => $requestId]);

            $updateRequest = $this->db->prepare(
                "UPDATE YEU_CAU_RUT_TIEN SET TrangThai = 'Chờ chuyển khoản', MaGiaoDich = :memo, NgayDuyet = CURRENT_TIMESTAMP WHERE MaYeuCau = :id AND TrangThai = 'Chờ duyệt'"
            );
            $updateRequest->execute([':memo' => $memo, ':id' => $requestId]);
            if ($updateRequest->rowCount() !== 1) {
                throw new RuntimeException('Yêu cầu đã được xử lý bởi thao tác khác.');
            }

            $transfer = $this->db->prepare("INSERT INTO LICH_SU_CHUYEN_TIEN
                (MaYeuCau, NganHangNguon, SoTaiKhoanNguon, TenChuNguon, NganHangNhan, SoTaiKhoanNhan, TenChuTaiKhoanNhan, SoTien, MaGiaoDich, TrangThai)
                VALUES (:request, :sourceBank, :sourceAccount, :sourceHolder, :targetBank, :targetAccount, :targetHolder, :amount, :memo, 'Chờ xác nhận')");
            $transfer->execute([
                ':request' => $requestId, ':sourceBank' => 'Chờ giao dịch', ':sourceAccount' => '', ':sourceHolder' => 'Chủ cửa hàng',
                ':targetBank' => $request['NganHangNhan'], ':targetAccount' => $request['SoTaiKhoanNhan'], ':targetHolder' => $request['TenChuTaiKhoanNhan'], ':amount' => $request['SoTien'], ':memo' => $memo,
            ]);

            $this->db->commit();
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $error;
        }
    }

    public static function getVietQrBankCode(string $bankName): ?string
    {
        $name = strtolower(trim(iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $bankName) ?: $bankName));
        foreach ([
            'vietcombank' => 'Vietcombank', 'vcb' => 'Vietcombank',
            'mbbank' => 'MBBank', 'mb bank' => 'MBBank', 'quan doi' => 'MBBank',
            'vietinbank' => 'VietinBank', 'vietin bank' => 'VietinBank',
            'bidv' => 'BIDV', 'techcombank' => 'Techcombank', 'techcom' => 'Techcombank',
            'acb' => 'ACB', 'vpbank' => 'VPBank', 'tpbank' => 'TPBank',
            'agribank' => 'Agribank', 'sacombank' => 'Sacombank', 'vib' => 'VIB',
            'msb' => 'MSB', 'shb' => 'SHB', 'ocb' => 'OCB', 'hdbank' => 'HDBank',
            'seabank' => 'SeABank', 'lienvietpostbank' => 'LienVietPostBank', 'lpbank' => 'LPBank',
            'eximbank' => 'Eximbank', 'kienlongbank' => 'KienLongBank', 'bacabank' => 'BacABank',
            'abbank' => 'ABBANK', 'vietabank' => 'VietABank', 'pvcombank' => 'PVcomBank',
            'baovietbank' => 'BaoVietBank', 'shb' => 'SHB', 'publicbank' => 'PublicBank',
        ] as $needle => $code) {
            if (str_contains($name, $needle)) return $code;
        }
        return null;
    }

    public function prepareExistingWithdrawalTransfer(int $requestId): void
    {
        if ($requestId < 1) throw new InvalidArgumentException('Mã yêu cầu rút tiền không hợp lệ.');
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare('SELECT yc.*, nv.NganHang, nv.SoTaiKhoan, nv.TenChuTaiKhoan FROM YEU_CAU_RUT_TIEN yc JOIN NHAN_VIEN nv ON nv.MaNV = yc.MaNV WHERE yc.MaYeuCau = :id FOR UPDATE');
            $stmt->execute([':id' => $requestId]);
            $request = $stmt->fetch();
            if (!$request || $request['TrangThai'] !== 'Chờ chuyển khoản') {
                throw new RuntimeException('Yêu cầu không tồn tại hoặc chưa được Admin duyệt.');
            }
            $exists = $this->db->prepare('SELECT MaChuyenTien FROM LICH_SU_CHUYEN_TIEN WHERE MaYeuCau = :id FOR UPDATE');
            $exists->execute([':id' => $requestId]);
            if ($exists->fetchColumn()) { $this->db->commit(); return; }
            // Hỗ trợ cả 2 hình thức: Đổi voucher mua vải (+10% bonus) và Rút về ngân hàng (VietQR)
            if ($request['HinhThuc'] === 'MuaVaiAura') {
                $voucherCode = 'TAILOR' . str_pad((string) $requestId, 4, '0', STR_PAD_LEFT);
                $bonusAmount = round((float) $request['SoTien'] * 1.10, 0);
                $this->db->prepare(
                    "UPDATE YEU_CAU_RUT_TIEN
                        SET TrangThai = 'Đã chuyển khoản', MaGiaoDich = :memo, NgayDuyet = CURRENT_TIMESTAMP, NgayHoanTat = CURRENT_TIMESTAMP
                      WHERE MaYeuCau = :id AND TrangThai = 'Chờ duyệt'"
                )->execute([':memo' => $voucherCode, ':id' => $requestId]);
                $this->db->prepare('UPDATE VI_HOA_HONG SET SoTienHoaHong = SoTienHoaHong - :amount WHERE MaNV = :employee')
                    ->execute([':amount' => $request['SoTien'], ':employee' => $request['MaNV']]);
                $this->db->prepare(
                    "INSERT IGNORE INTO LICH_SU_HOA_HONG (MaNV, MaDonHangCode, LoaiGiaoDich, SoTien, TrangThai)
                     VALUES (:employee, :code, :desc, :amount, 'Thành công')"
                )->execute([
                    ':employee' => $request['MaNV'],
                    ':code' => '#WD-' . $requestId,
                    ':desc' => 'Đổi voucher mua vải (+10%): ' . $voucherCode . ' (' . number_format($bonusAmount, 0, ',', '.') . '₫)',
                    ':amount' => -1 * (float) $request['SoTien'],
                ]);
                try {
                    $this->db->prepare(
                        "INSERT IGNORE INTO VOUCHER (GiaTriVoucher, HanSuDung, MaCode, TenChuongTrinh, MoTaDieuKien, LoaiGiam, GioiHanLuot, SoLuotDaDung, TrangThai, DonToiThieu, GiamToiDa, GioiHanMoiKhach, ApDungLoaiDon)
                         VALUES (:val, DATE_ADD(CURDATE(), INTERVAL 90 DAY), :code, :name, :desc, 'VNĐ', 1, 0, 1, 0, 0, 1, 'mua_vai')"
                    )->execute([
                        ':val'  => $bonusAmount,
                        ':code' => $voucherCode,
                        ':name' => 'Voucher Đổi Ví Thợ May (+10%)',
                        ':desc' => 'Đổi từ yêu cầu rút #' . $requestId . ' · Áp dụng 1 lần cho đơn Mua vải',
                    ]);
                } catch (Throwable $ignored) {}
                $this->db->commit();
                return;
            }

            if ($request['HinhThuc'] !== 'NganHang') throw new RuntimeException('Hình thức rút tiền không hợp lệ.');
            if (empty($request['NganHangNhan']) || empty($request['SoTaiKhoanNhan']) || empty($request['TenChuTaiKhoanNhan'])) {
                $recipientStmt = $this->db->prepare('SELECT NganHang, SoTaiKhoan, TenChuTaiKhoan FROM NHAN_VIEN WHERE MaNV = :employee');
                $recipientStmt->execute([':employee' => $request['MaNV']]);
                $recipient = $recipientStmt->fetch() ?: [];
                $request['NganHangNhan'] = $request['NganHangNhan'] ?: ($recipient['NganHang'] ?? null);
                $request['SoTaiKhoanNhan'] = $request['SoTaiKhoanNhan'] ?: ($recipient['SoTaiKhoan'] ?? null);
                $request['TenChuTaiKhoanNhan'] = $request['TenChuTaiKhoanNhan'] ?: ($recipient['TenChuTaiKhoan'] ?? null);
                if (empty($request['NganHangNhan']) || empty($request['SoTaiKhoanNhan']) || empty($request['TenChuTaiKhoanNhan'])) {
                    throw new RuntimeException('Yêu cầu chưa có đủ tài khoản thụ hưởng. Hãy nhờ thợ may cập nhật rồi gửi lại yêu cầu.');
                }
            }
            $memo = 'AURAWD' . str_pad((string)$requestId, 8, '0', STR_PAD_LEFT);
            $this->db->prepare('UPDATE YEU_CAU_RUT_TIEN SET NganHangNhan = :bank, SoTaiKhoanNhan = :account, TenChuTaiKhoanNhan = :holder, MaGiaoDich = :memo WHERE MaYeuCau = :id')
                ->execute([':bank' => $request['NganHangNhan'], ':account' => $request['SoTaiKhoanNhan'], ':holder' => $request['TenChuTaiKhoanNhan'], ':memo' => $memo, ':id' => $requestId]);
            $transfer = $this->db->prepare("INSERT INTO LICH_SU_CHUYEN_TIEN
                (MaYeuCau, NganHangNguon, SoTaiKhoanNguon, TenChuNguon, NganHangNhan, SoTaiKhoanNhan, TenChuTaiKhoanNhan, SoTien, MaGiaoDich, TrangThai)
                VALUES (:request, :sourceBank, :sourceAccount, :sourceHolder, :targetBank, :targetAccount, :targetHolder, :amount, :memo, 'Chờ xác nhận')");
            $transfer->execute([
                ':request' => $requestId,
                ':sourceBank' => 'Chờ giao dịch',
                ':sourceAccount' => '',
                ':sourceHolder' => 'Chủ cửa hàng',
                ':targetBank' => $request['NganHangNhan'],
                ':targetAccount' => $request['SoTaiKhoanNhan'],
                ':targetHolder' => $request['TenChuTaiKhoanNhan'],
                ':amount' => $request['SoTien'],
                ':memo' => $memo,
            ]);
            $this->db->commit();
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $error;
        }
    }

    public function confirmOutgoingSePayTransfer(array $payload): string
    {
        if (strtolower((string)($payload['transferType'] ?? '')) !== 'out') return 'ignored';
        $sourceAccount = preg_replace('/\s+/', '', (string)($payload['accountNumber'] ?? '')) ?? '';
        $content = strtoupper((string)($payload['content'] ?? ''));
        $amount = (int)($payload['transferAmount'] ?? 0);
        $eventId = trim((string)($payload['id'] ?? ''));
        if ($sourceAccount === '' || $content === '' || $amount < 1 || $eventId === '') throw new InvalidArgumentException('Payload webhook thiếu thông tin giao dịch.');

        $this->db->beginTransaction();
        try {
            $duplicate = $this->db->prepare('SELECT MaWebhookId FROM LICH_SU_CHUYEN_TIEN WHERE MaWebhookId = :event FOR UPDATE');
            $duplicate->execute([':event' => $eventId]);
            if ($duplicate->fetchColumn()) { $this->db->commit(); return 'duplicate'; }

            $stmt = $this->db->prepare("SELECT lt.*, yc.MaNV FROM LICH_SU_CHUYEN_TIEN lt JOIN YEU_CAU_RUT_TIEN yc ON yc.MaYeuCau = lt.MaYeuCau WHERE lt.TrangThai = 'Chờ xác nhận' AND UPPER(lt.MaGiaoDich) = :memo FOR UPDATE");
            $stmt->execute([':memo' => (preg_match('/AURAWD[0-9]{8}/', $content, $match) ? $match[0] : '')]);
            $transfer = $stmt->fetch();
            if (!$transfer) { $this->db->commit(); return 'ignored'; }

            $bankReference = trim((string)($payload['referenceCode'] ?? ''));
            $valid = (int)round((float)$transfer['SoTien']) === $amount;
            if (!$valid) {
                $this->db->prepare("UPDATE LICH_SU_CHUYEN_TIEN SET TrangThai = 'Cần đối soát', NganHangNguon = :bank, SoTaiKhoanNguon = :account, MaWebhookId = :event, MaThamChieuNganHang = :reference, NgayXacNhan = CURRENT_TIMESTAMP WHERE MaChuyenTien = :id")
                    ->execute([':bank' => (string)($payload['gateway'] ?? 'Ngân hàng'), ':account' => $sourceAccount, ':event' => $eventId, ':reference' => $bankReference ?: null, ':id' => $transfer['MaChuyenTien']]);
                $this->db->commit();
                return 'review';
            }

            $walletStmt = $this->db->prepare('SELECT SoTienHoaHong FROM VI_HOA_HONG WHERE MaNV = :employee FOR UPDATE');
            $walletStmt->execute([':employee' => $transfer['MaNV']]);
            $wallet = $walletStmt->fetch();
            if (!$wallet || (float)$wallet['SoTienHoaHong'] < (float)$transfer['SoTien']) throw new RuntimeException('Không thể cập nhật ví: số dư hiện tại thấp hơn lệnh đã chuyển.');

            $this->db->prepare("UPDATE LICH_SU_CHUYEN_TIEN SET TrangThai = 'Đã xác nhận', NganHangNguon = :bank, SoTaiKhoanNguon = :account, MaWebhookId = :event, MaThamChieuNganHang = :reference, NgayXacNhan = CURRENT_TIMESTAMP WHERE MaChuyenTien = :id")
                ->execute([':bank' => (string)($payload['gateway'] ?? 'Ngân hàng'), ':account' => $sourceAccount, ':event' => $eventId, ':reference' => $bankReference ?: null, ':id' => $transfer['MaChuyenTien']]);
            $this->db->prepare("UPDATE YEU_CAU_RUT_TIEN SET TrangThai = 'Đã chuyển khoản', MaGiaoDich = :reference, NgayHoanTat = CURRENT_TIMESTAMP WHERE MaYeuCau = :id AND TrangThai = 'Chờ chuyển khoản'")
                ->execute([':reference' => $bankReference ?: $transfer['MaGiaoDich'], ':id' => $transfer['MaYeuCau']]);
            $this->db->prepare('UPDATE VI_HOA_HONG SET SoTienHoaHong = SoTienHoaHong - :amount WHERE MaNV = :employee')
                ->execute([':amount' => $transfer['SoTien'], ':employee' => $transfer['MaNV']]);
            $this->db->prepare("INSERT INTO LICH_SU_HOA_HONG (MaNV, MaDonHangCode, LoaiGiaoDich, SoTien, TrangThai) VALUES (:employee, :code, 'Rút hoa hồng về ngân hàng', :amount, 'Thành công')")
                ->execute([':employee' => $transfer['MaNV'], ':code' => '#WD-' . $transfer['MaYeuCau'], ':amount' => -1 * (float)$transfer['SoTien']]);
            $this->db->commit();
            return 'confirmed';
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $error;
        }
    }

    /**
     * Xác nhận thủ công / Demo đã chuyển khoản ngân hàng cho lệnh rút tiền đang 'Chờ chuyển khoản'.
     * Tự động cập nhật Sổ chuyển tiền, trừ ví Thợ may và ghi lịch sử biến động ví (idempotent).
     */
    public function confirmManualWithdrawalTransfer(int $requestId): string
    {
        if ($requestId < 1) {
            throw new InvalidArgumentException('Mã yêu cầu rút tiền không hợp lệ.');
        }

        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                "SELECT yc.*, lt.MaChuyenTien, lt.MaGiaoDich AS MemoCK, lt.TrangThai AS TrangThaiCK
                   FROM YEU_CAU_RUT_TIEN yc
                   LEFT JOIN LICH_SU_CHUYEN_TIEN lt ON lt.MaYeuCau = yc.MaYeuCau
                  WHERE yc.MaYeuCau = :id
                  FOR UPDATE"
            );
            $stmt->execute([':id' => $requestId]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$row) {
                throw new RuntimeException('Không tìm thấy yêu cầu rút tiền #' . $requestId . '.');
            }
            if ((string) ($row['TrangThai'] ?? '') === 'Đã chuyển khoản') {
                $this->db->commit();
                return (string) ($row['MaGiaoDich'] ?: ('AURAWD' . str_pad((string) $requestId, 8, '0', STR_PAD_LEFT)));
            }
            if ((string) ($row['TrangThai'] ?? '') !== 'Chờ chuyển khoản') {
                throw new RuntimeException('Chỉ xác nhận chuyển khoản cho yêu cầu đang ở trạng thái Chờ chuyển khoản.');
            }

            $walletStmt = $this->db->prepare('SELECT SoTienHoaHong FROM VI_HOA_HONG WHERE MaNV = :employee FOR UPDATE');
            $walletStmt->execute([':employee' => $row['MaNV']]);
            $wallet = $walletStmt->fetch(PDO::FETCH_ASSOC);
            if (!$wallet || (float) $wallet['SoTienHoaHong'] + 0.01 < (float) $row['SoTien']) {
                throw new RuntimeException('Số dư ví hiện tại của thợ may không đủ để khấu trừ lệnh này.');
            }

            $bankName = trim((string) (getenv('BANK_NAME') ?: ($_ENV['BANK_NAME'] ?? 'Ngân hàng Tiệm Vải Online')));
            $bankAcc = trim((string) (getenv('BANK_ACCOUNT') ?: ($_ENV['BANK_ACCOUNT'] ?? '0000000000')));
            $bankOwner = trim((string) (getenv('BANK_ACCOUNT_NAME') ?: ($_ENV['BANK_ACCOUNT_NAME'] ?? 'CHU TIEM VAI ONLINE')));
            $bankRef = 'BANK-' . date('YmdHis') . '-' . $requestId;
            $memo = (string) ($row['MemoCK'] ?: ('AURAWD' . str_pad((string) $requestId, 8, '0', STR_PAD_LEFT)));

            if (!empty($row['MaChuyenTien'])) {
                $this->db->prepare(
                    "UPDATE LICH_SU_CHUYEN_TIEN
                        SET TrangThai = 'Đã xác nhận',
                            NganHangNguon = :bank,
                            SoTaiKhoanNguon = :acc,
                            TenChuNguon = :owner,
                            MaThamChieuNganHang = :ref,
                            NgayXacNhan = CURRENT_TIMESTAMP
                      WHERE MaChuyenTien = :ctId"
                )->execute([
                    ':bank'  => mb_substr($bankName, 0, 100),
                    ':acc'   => mb_substr($bankAcc, 0, 50),
                    ':owner' => mb_substr($bankOwner, 0, 150),
                    ':ref'   => $bankRef,
                    ':ctId'  => (int) $row['MaChuyenTien'],
                ]);
            }

            $this->db->prepare(
                "UPDATE YEU_CAU_RUT_TIEN
                    SET TrangThai = 'Đã chuyển khoản', MaGiaoDich = :ref, NgayHoanTat = CURRENT_TIMESTAMP
                  WHERE MaYeuCau = :id AND TrangThai = 'Chờ chuyển khoản'"
            )->execute([':ref' => $bankRef, ':id' => $requestId]);

            $this->db->prepare('UPDATE VI_HOA_HONG SET SoTienHoaHong = GREATEST(0, SoTienHoaHong - :amount) WHERE MaNV = :employee')
                ->execute([':amount' => (float) $row['SoTien'], ':employee' => (int) $row['MaNV']]);

            $this->db->prepare(
                "INSERT IGNORE INTO LICH_SU_HOA_HONG (MaNV, MaDonHangCode, LoaiGiaoDich, SoTien, TrangThai)
                 VALUES (:employee, :code, :desc, :amount, 'Thành công')"
            )->execute([
                ':employee' => (int) $row['MaNV'],
                ':code'     => '#WD-' . $requestId,
                ':desc'     => 'Rút tiền về ' . ($row['NganHangNhan'] ?: 'ngân hàng') . ' (' . $memo . ')',
                ':amount'   => -1 * (float) $row['SoTien'],
            ]);

            $this->db->commit();
            return $bankRef;
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $error;
        }
    }

    public function rejectWithdrawal(int $requestId, string $reason = ''): void
    {
        if ($requestId < 1) {
            throw new InvalidArgumentException('Mã yêu cầu rút tiền không hợp lệ.');
        }
        $reason = trim($reason);
        if ($reason === '') throw new InvalidArgumentException('Cần ghi lý do từ chối để thợ may biết cách xử lý.');
        $stmt = $this->db->prepare(
            "UPDATE YEU_CAU_RUT_TIEN SET TrangThai = 'Từ chối', LyDoTuChoi = :reason, NgayTuChoi = CURRENT_TIMESTAMP WHERE MaYeuCau = :id AND TrangThai = 'Chờ duyệt'"
        );
        $stmt->execute([':reason' => mb_substr($reason, 0, 500), ':id' => $requestId]);
        if ($stmt->rowCount() !== 1) {
            throw new RuntimeException('Yêu cầu không tồn tại hoặc đã được xử lý.');
        }
    }
}
