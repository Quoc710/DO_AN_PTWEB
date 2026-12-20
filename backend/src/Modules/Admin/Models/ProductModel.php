<?php
declare(strict_types=1);

require_once __DIR__ . '/../../../Config/database.php';

/**
 * ProductModel - Xử lý toàn bộ nghiệp vụ CSDL cho Module 4 (Aura Admin Portal)
 * Bao gồm: Thống kê Dashboard thực tế, CRUD Mẫu Vải, Đồng bộ Đơn hàng Odoo, Quản lý Voucher, Kiểm duyệt Đánh giá
 */
class ProductModel
{
    private PDO $db;
    private string $projectRoot;

    public function __construct()
    {
        $this->db = Database::getConnection();
        $this->projectRoot = dirname(__DIR__, 5);
        $this->ensureRichSeedData();
        $this->ensureVoucherRuleColumns();
    }

    private function ensureVoucherRuleColumns(): void
    {
        try {
            $cols = $this->db->query('SHOW COLUMNS FROM VOUCHER')->fetchAll(PDO::FETCH_COLUMN);
            foreach ([
                'DonToiThieu'     => 'DECIMAL(18,2) NOT NULL DEFAULT 0',
                'GiamToiDa'       => 'DECIMAL(18,2) NOT NULL DEFAULT 0',
                'GioiHanMoiKhach' => 'INT NOT NULL DEFAULT 1',
                'ApDungLoaiDon'   => "VARCHAR(20) NOT NULL DEFAULT 'all'",
                'ApDungSanPham'   => 'VARCHAR(255) NULL DEFAULT NULL',
            ] as $col => $def) {
                if (!in_array($col, $cols, true)) {
                    $this->db->exec("ALTER TABLE VOUCHER ADD COLUMN {$col} {$def}");
                }
            }
        } catch (Throwable $ignored) {}
    }

    /** Chuẩn hóa URL ảnh thật cho mẫu vải (khớp hoàn toàn với StorefrontModel). */
    public function resolveFabricImage(array $row): string
    {
        $candidates = [
            trim((string) ($row['HinhAnhMacro'] ?? '')),
            trim((string) ($row['HinhAnh'] ?? '')),
        ];

        foreach ($candidates as $candidate) {
            if ($candidate === '') {
                continue;
            }
            if (preg_match('#^(https?://|data:image/)#i', $candidate)) {
                return $candidate;
            }
            if (str_starts_with($candidate, '/') && is_file($this->projectRoot . $candidate)) {
                return $candidate;
            }
            foreach ([
                '/frontend/public/uploads/fabrics/' . ltrim($candidate, '/'),
                '/hinhanh/' . ltrim($candidate, '/'),
                '/frontend/public/assets/images/' . ltrim($candidate, '/'),
                '/frontend/public/uploads/' . ltrim($candidate, '/'),
            ] as $webPath) {
                if (is_file($this->projectRoot . $webPath)) {
                    return $webPath;
                }
            }
        }

        $haystack = mb_strtolower(
            trim((string) (($row['NhomSP'] ?? '') . ' ' . ($row['TenSP'] ?? '') . ' ' . ($row['MauSac'] ?? ''))),
            'UTF-8'
        );
        if (preg_match('/nhung|velvet|dạ|tweed|denim|gấm|brocade/u', $haystack)) {
            return '/hinhanh/fabric-velvet.jpg';
        }
        if (preg_match('/lụa|lua|silk|satin|voan|chiffon|organza/u', $haystack)) {
            return '/hinhanh/fabric-silk-gloss.jpg';
        }
        if (preg_match('/cotton|tencel|hàn|ai cập/u', $haystack)) {
            return '/hinhanh/fabric-cotton-shimmer.jpg';
        }
        return '/hinhanh/fabric-cotton-beige.jpg';
    }

    /* =====================================================================
       0. TỰ ĐỘNG BỔ SUNG DỮ LIỆU MẪU PHONG PHÚ (ĐỂ TEST CUỘN & THỐNG KÊ THẬT)
       ===================================================================== */

    /**
     * Tự động kiểm tra và nạp bổ sung dữ liệu mẫu (Mẫu vải, Đơn hàng, Voucher, Đánh giá)
     * nếu CSDL hiện tại chỉ mới có bộ dữ liệu tối thiểu ban đầu.
     */
    private function ensureRichSeedData(): void
    {
        try {
            // Kiểm tra xem đã nạp bộ dữ liệu mở rộng chưa dựa trên mã SKU VAI-COTTON-04
            $stmtCheck = $this->db->prepare("SELECT COUNT(*) FROM BIEN_THE_SP WHERE MaSKU = 'VAI-COTTON-04'");
            $stmtCheck->execute();
            if ((int) $stmtCheck->fetchColumn() > 0) {
                return;
            }

            $this->db->beginTransaction();

            // 1. Bổ sung thêm 7 Mẫu Vải CRUD (Tổng cộng 10 mẫu vải trên bảng CRUD)
            $extraFabrics = [
                ['Cotton Lụa Ai Cập Dệt Mật Độ Cao', 'Vải Cotton', 'VAI-COTTON-04', 'Khổ 1m60', '165 gsm', 'Xanh Navy', '#1e3a8a', 'fa-solid fa-shirt', 'bg-blue-50 border-blue-200 text-blue-700', 'cotton_egypt_navy.jpg', 'Đang bán Web', 240000, 315.0],
                ['Nhung Tuyết Pháp Ánh Kim Cổ Điển', 'Vải Nhung', 'VAI-VELVET-05', 'Khổ 1m50', '340 gsm', 'Đỏ Rượu Vang', '#881337', 'fa-solid fa-crown', 'bg-rose-50 border-rose-200 text-rose-700', 'velvet_burgundy.jpg', 'Đang bán Web', 390000, 85.5],
                ['Denim Selvedge Nhật Bản Nguyên Bản', 'Vải Denim', 'VAI-DENIM-06', 'Khổ 1m50', '410 gsm', 'Chàm Đậm', '#1e293b', 'fa-solid fa-layer-group', 'bg-slate-100 border-slate-300 text-slate-700', 'denim_selvedge_indigo.jpg', 'Đang bán Web', 295000, 14.5],
                ['Voan Tơ Chiffon Hàn Quốc Rủ Mềm', 'Vải Voan', 'VAI-CHIFFON-07', 'Khổ 1m48', '95 gsm', 'Hồng Phấn', '#fce7f3', 'fa-solid fa-wind', 'bg-pink-50 border-pink-200 text-pink-700', 'chiffon_pastel_pink.jpg', 'Đang bán Web', 155000, 260.0],
                ['Gấm Hoa Văn Hoàng Gia Dệt Nổi', 'Vải Gấm', 'VAI-BROCADE-09', 'Khổ 1m55', '310 gsm', 'Vàng Đồng', '#d97706', 'fa-solid fa-gem', 'bg-amber-50 border-amber-200 text-amber-700', 'brocade_royal_gold.jpg', 'Đang bán Web', 480000, 12.0],
                ['Sợi Khuynh Diệp Tencel Sinh Học Mát Lạnh', 'Vải Tencel', 'VAI-TENCEL-10', 'Khổ 1m60', '180 gsm', 'Xanh Bạc Hà', '#a7f3d0', 'fa-solid fa-leaf', 'bg-emerald-50 border-emerald-200 text-emerald-700', 'tencel_mint_eco.jpg', 'Đang bán Web', 265000, 190.0],
                ['Organza Ánh Ngọc Trai Dựng Phom Váy Cưới', 'Vải Organza', 'VAI-ORGANZA-11', 'Khổ 1m50', '110 gsm', 'Kem Tuyết', '#fffbeb', 'fa-solid fa-wand-magic-sparkles', 'bg-purple-50 border-purple-200 text-purple-700', 'organza_pearl_bridal.jpg', 'Tạm Hết Hàng', 350000, 0.0],
            ];

            $stmtSP = $this->db->prepare("INSERT INTO SAN_PHAM (TenSP, NhomSP) VALUES (:tenSP, :nhomSP)");
            $stmtBT = $this->db->prepare(
                "INSERT INTO BIEN_THE_SP (MaSP, DonViTinh, MauSac, ChatLieuSize, MaSKU, KhoVai, DinhLuongGSM, MaMauHex, IconClass, BadgeMauClass, HinhAnhMacro, TrangThaiWeb)
                 VALUES (:maSP, 'Mét', :mauSac, :chatLieuSize, :maSKU, :khoVai, :dinhLuongGSM, :maMauHex, :iconClass, :badgeMauClass, :hinhAnhMacro, :trangThaiWeb)"
            );
            $stmtBG = $this->db->prepare("INSERT INTO BANG_GIA (MaBienThe, LoaiKhach, DonGia) VALUES (:maBienThe, 'Bán lẻ Web', :donGia)");
            $stmtCV = $this->db->prepare("INSERT INTO CUON_VAI (MaBienThe, DoDaiBanDau, DoDaiConLai) VALUES (:maBienThe, :banDau, :conLai)");
            $stmtTK = $this->db->prepare("INSERT INTO TON_KHO (MaCuonVai, SoLuongTon) VALUES (:maCuonVai, :ton)");

            $newBienTheMap = [];
            foreach ($extraFabrics as $f) {
                $stmtSP->execute([':tenSP' => $f[0], ':nhomSP' => $f[1]]);
                $maSP = (int) $this->db->lastInsertId();

                $stmtBT->execute([
                    ':maSP'          => $maSP,
                    ':mauSac'        => $f[5],
                    ':chatLieuSize'  => $f[0] . ' • ' . $f[3] . ' • ' . $f[4],
                    ':maSKU'         => $f[2],
                    ':khoVai'        => $f[3],
                    ':dinhLuongGSM'  => $f[4],
                    ':maMauHex'      => $f[6],
                    ':iconClass'     => $f[7],
                    ':badgeMauClass' => $f[8],
                    ':hinhAnhMacro'  => $f[9],
                    ':trangThaiWeb'  => $f[10]
                ]);
                $maBienThe = (int) $this->db->lastInsertId();

            // Đồng bộ cột HinhAnh (nếu có trong schema) để Storefront và Admin dùng chung ảnh
            try {
                $colsBt = $this->db->query('SHOW COLUMNS FROM BIEN_THE_SP')->fetchAll(PDO::FETCH_COLUMN);
                if (in_array('HinhAnh', $colsBt, true)) {
                    $this->db->prepare('UPDATE BIEN_THE_SP SET HinhAnh = :img WHERE MaBienThe = :id')
                        ->execute([':img' => $hinhAnhMacro, ':id' => $maBienThe]);
                }
            } catch (Throwable $ignored) {}
                $newBienTheMap[$f[2]] = $maBienThe;

                $stmtBG->execute([':maBienThe' => $maBienThe, ':donGia' => $f[11]]);

                $banDau = max((float) $f[12], 100.0);
                $stmtCV->execute([':maBienThe' => $maBienThe, ':banDau' => $banDau, ':conLai' => $f[12]]);
                $maCuonVai = (int) $this->db->lastInsertId();

                $stmtTK->execute([':maCuonVai' => $maCuonVai, ':ton' => $f[12]]);
            }

            // 2. Bổ sung thêm Khách hàng & Đơn hàng Odoo (Tổng cộng 7 đơn hàng)
            $extraCustomers = [
                ['Đặng Ngọc Minh Châu', '0945222333', 'Đối tác Nhà may'],
                ['Phạm Quốc Bảo', '0977888999', 'Khách VIP'],
                ['Hoàng Mai Linh', '0903444555', 'Khách thân thiết'],
                ['Trịnh Gia Huy', '0918666777', 'Khách lẻ']
            ];
            $stmtKH = $this->db->prepare("INSERT INTO KHACH_HANG (TenKH, SDT, LoaiKhach, TongNo) VALUES (:ten, :sdt, :loai, 0)");
            $customerIds = [];
            foreach ($extraCustomers as $c) {
                $stmtKH->execute([':ten' => $c[0], ':sdt' => $c[1], ':loai' => $c[2]]);
                $customerIds[] = (int) $this->db->lastInsertId();
            }

            $extraOrders = [
                [$customerIds[0], '2025-05-20', 4800000.00, '#ORD-9879', '09:52:18', 'Sẵn sàng xuất', $newBienTheMap['VAI-COTTON-04'], 20.0, 240000.00],
                [$customerIds[1], '2025-05-20', 5850000.00, '#ORD-9878', '09:30:44', 'Sẵn sàng xuất', $newBienTheMap['VAI-VELVET-05'], 15.0, 390000.00],
                [$customerIds[2], '2025-05-19', 3100000.00, '#ORD-9877', '16:45:10', 'Sẵn sàng xuất', $newBienTheMap['VAI-CHIFFON-07'], 20.0, 155000.00],
                [$customerIds[3], '2025-05-18', 4800000.00, '#ORD-9876', '14:15:00', 'Đã đồng bộ Odoo', $newBienTheMap['VAI-BROCADE-09'], 10.0, 480000.00]
            ];

            $stmtPB = $this->db->prepare(
                "INSERT INTO PHIEU_BAN (MaKH, NgayBan, TongTien, MaDonCode, ThoiGianBan, TrangThaiERP)
                 VALUES (:maKH, :ngayBan, :tongTien, :maDonCode, :thoiGianBan, :trangThaiERP)"
            );
            $stmtCTPB = $this->db->prepare(
                "INSERT INTO CT_PHIEU_BAN (MaPhieuBan, MaBienThe, SoLuongBan, DonGiaBan)
                 VALUES (:maPB, :maBT, :soLuong, :donGia)"
            );

            foreach ($extraOrders as $o) {
                $stmtPB->execute([
                    ':maKH'         => $o[0],
                    ':ngayBan'      => $o[1],
                    ':tongTien'     => $o[2],
                    ':maDonCode'    => $o[3],
                    ':thoiGianBan'  => $o[4],
                    ':trangThaiERP' => $o[5]
                ]);
                $maPB = (int) $this->db->lastInsertId();
                $stmtCTPB->execute([
                    ':maPB'    => $maPB,
                    ':maBT'    => $o[6],
                    ':soLuong' => $o[7],
                    ':donGia'  => $o[8]
                ]);
            }

            // 3. Bổ sung thêm 4 Mã Voucher (Tổng cộng 6 mã Voucher)
            $extraVouchers = [
                [50000.00, '2025-08-15', 'LINEN50K', 'Giảm 50.000₫ cho đơn từ 300k', 'Hạn dùng: Đến 15/08/2025 • Áp dụng dòng Linen & Cotton', 'VNĐ', 200, 145, 1],
                [30.00, '2025-09-30', 'VIPTAILOR30', 'Chiết khấu 30% Đối tác Nhà may', 'Hạn dùng: Đến 30/09/2025 • Đơn sỉ từ 20 mét trở lên', '%', 50, 42, 1],
                [15.00, '2025-07-31', 'SUMMER15', 'Ưu đãi Bộ sưu tập Hè 15%', 'Hạn dùng: Đến 31/07/2025 • Áp dụng Tencel & Voan Chiffon', '%', 300, 189, 1],
                [150000.00, '2025-12-31', 'BRIDAL150K', 'Giảm 150.000₫ dòng Vải Cưới & Gấm', 'Hạn dùng: Đến 31/12/2025 • Đơn từ 1.500.000₫', 'VNĐ', 100, 28, 1]
            ];

            $stmtVoucher = $this->db->prepare(
                "INSERT IGNORE INTO VOUCHER (GiaTriVoucher, HanSuDung, MaCode, TenChuongTrinh, MoTaDieuKien, LoaiGiam, GioiHanLuot, SoLuotDaDung, TrangThai)
                 VALUES (:giaTri, :han, :code, :ten, :moTa, :loai, :gioiHan, :daDung, :trangThai)"
            );
            foreach ($extraVouchers as $v) {
                $stmtVoucher->execute([
                    ':giaTri'    => $v[0],
                    ':han'       => $v[1],
                    ':code'      => $v[2],
                    ':ten'       => $v[3],
                    ':moTa'      => $v[4],
                    ':loai'      => $v[5],
                    ':gioiHan'   => $v[6],
                    ':daDung'    => $v[7],
                    ':trangThai' => $v[8]
                ]);
            }

            // 4. Bổ sung thêm Đánh giá khách hàng (Đảm bảo có cả đánh giá Spam và đánh giá hợp lệ có ảnh để cuộn)
            // Khôi phục đánh giá Spam mẫu số 1 nếu trước đó người dùng đã bấm xóa khi test
            $stmtCheckSpam1 = $this->db->query("SELECT COUNT(*) FROM DANH_GIA_KHACH_HANG WHERE LoaiDanhGia LIKE '%Spam%'");
            if ((int) $stmtCheckSpam1->fetchColumn() === 0) {
                $this->db->exec(
                    "INSERT INTO DANH_GIA_KHACH_HANG (MaKH, SoSao, NoiDung, NgayDanhGia, MaBienThe, IPKhach, LoaiDanhGia, TrangThaiDuyet, IsGhim, SoAnhDinhKem)
                     VALUES (4, 1, 'Vải dở ẹc, mọi người qua trang bit.ly/mua-vai-re này xem hàng chuẩn hơn gấp trăm lần nha...', '2025-05-20', 2, '118.69.•••', 'Spam Link / Thô tục', 'Vi phạm', 0, 0)"
                );
            }

            $extraReviews = [
                [$customerIds[0], 5, 'Mình đặt 20m Cotton Lụa Ai Cập về may sơ mi cho khách, mình vải mịn mát, độ bóng tự nhiên cực kỳ sang.', '2025-05-20', $newBienTheMap['VAI-COTTON-04'], '113.161.44.12', 'Đã mua hàng thật', 'Đã duyệt', 1, 3],
                [4, 1, 'Nhận làm bằng giả, chạy quảng cáo giá rẻ liên hệ zalo 0999xxx ngay nhé http://spam-ads-link.xyz', '2025-05-20', $newBienTheMap['VAI-VELVET-05'], '171.244.•••', 'Spam Link / Thô tục', 'Vi phạm', 0, 0],
                [$customerIds[1], 5, 'Nhung tuyết Pháp lên đầm dạ hội đứng phom xuất sắc, tuyết nhung mịn đều, cắt không bị rụng lông.', '2025-05-19', $newBienTheMap['VAI-VELVET-05'], '27.72.88.101', 'Đã mua hàng thật', 'Chờ duyệt', 0, 2],
                [$customerIds[2], 4, 'Voan Chiffon Hàn màu hồng phấn ngọt nhẹ, vải mềm rủ, đóng gói cuộn cây rất kỹ không bị gãy nếp.', '2025-05-19', $newBienTheMap['VAI-CHIFFON-07'], '14.232.19.55', 'Đã mua hàng thật', 'Chờ duyệt', 0, 1],
                [4, 2, 'Shop làm ăn chán quá, bấm vào link t.me/nhom_vai_lau_gia_si để lấy sỉ rẻ bằng nửa giá shop!', '2025-05-18', $newBienTheMap['VAI-DENIM-06'], '42.112.•••', 'Spam Link / Thô tục', 'Vi phạm', 0, 0],
                [$customerIds[3], 5, 'Vải Tencel sinh học sờ mát lạnh tay, may bộ chăn ga khách khen tấm tắc. Sẽ ủng hộ kho dài lâu!', '2025-05-18', $newBienTheMap['VAI-TENCEL-10'], '115.78.12.90', 'Đã mua hàng thật', 'Đã duyệt', 0, 2],
                [2, 5, 'Gấm hoa văn dệt nổi sắc nét từng chi tiết, lên áo dài truyền thống cực kỳ tôn dáng.', '2025-05-17', $newBienTheMap['VAI-BROCADE-09'], '125.235.4.18', 'Đã mua hàng thật', 'Đã duyệt', 0, 0]
            ];

            $stmtDG = $this->db->prepare(
                "INSERT INTO DANH_GIA_KHACH_HANG (MaKH, SoSao, NoiDung, NgayDanhGia, MaBienThe, IPKhach, LoaiDanhGia, TrangThaiDuyet, IsGhim, SoAnhDinhKem)
                 VALUES (:maKH, :soSao, :noiDung, :ngay, :maBT, :ip, :loai, :trangThai, :isGhim, :soAnh)"
            );

            foreach ($extraReviews as $r) {
                $stmtDG->execute([
                    ':maKH'      => $r[0],
                    ':soSao'     => $r[1],
                    ':noiDung'   => $r[2],
                    ':ngay'      => $r[3],
                    ':maBT'      => $r[4],
                    ':ip'        => $r[5],
                    ':loai'      => $r[6],
                    ':trangThai' => $r[7],
                    ':isGhim'    => $r[8],
                    ':soAnh'     => $r[9]
                ]);
            }

            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
        }
    }

    /* =====================================================================
       1. THỐNG KÊ TỔNG QUAN (TOP STATS CARDS) - ĐÚNG 100% DỮ LIỆU THẬT TRONG DB
       ===================================================================== */

    /**
     * Lấy 4 chỉ số thống kê trên Top Stats Cards khớp chính xác 100% với số lượng thực tế trong CSDL
     *
     * @return array<string, mixed>
     */
    public function getDashboardStats(): array
    {
        try {
            // 1. Doanh thu & số đơn thực tế từ bảng DON_HANG_ONLINE (ưu tiên đơn hoàn tất)
            $soDonDb = 0;
            $donHoanTat = 0;
            $donDangXuLy = 0;
            $tongDoanhThuHoanTat = 0.0;
            try {
                $sqlOnline = "SELECT
                                COUNT(*) AS tong_don,
                                SUM(CASE WHEN TrangThai IN ('da_giao', 'hoan_tat') THEN 1 ELSE 0 END) AS don_hoan_tat,
                                SUM(CASE WHEN TrangThai IN ('cho_thanh_toan', 'da_thanh_toan', 'dang_xu_ly', 'da_may_xong', 'dang_dong_goi', 'da_van_chuyen', 'dang_giao', 'cho_khach_xac_nhan') THEN 1 ELSE 0 END) AS don_dang_xu_ly,
                                COALESCE(SUM(CASE WHEN TrangThai IN ('da_giao', 'hoan_tat') THEN TongThanhToan ELSE 0 END), 0) AS doanh_thu_hoan_tat
                              FROM DON_HANG_ONLINE";
                $onlineRow = $this->db->query($sqlOnline)->fetch() ?: [];
                $soDonDb = (int) ($onlineRow['tong_don'] ?? 0);
                $donHoanTat = (int) ($onlineRow['don_hoan_tat'] ?? 0);
                $donDangXuLy = (int) ($onlineRow['don_dang_xu_ly'] ?? 0);
                $tongDoanhThuHoanTat = (float) ($onlineRow['doanh_thu_hoan_tat'] ?? 0);
            } catch (Throwable $ignored) {
                // Nếu chưa có bảng DON_HANG_ONLINE thì giữ giá trị 0 an toàn
            }

            // 2. Thống kê mẫu vải Web & tồn kho cảnh báo thực tế
            $sqlFabrics = "SELECT 
                            COUNT(bt.MaBienThe) AS total_web_db,
                            SUM(CASE WHEN bt.TrangThaiWeb = 'Đang bán Web' AND COALESCE(tk.TongTon, 0) > 0 THEN 1 ELSE 0 END) AS online_web_db,
                            SUM(CASE WHEN bt.TrangThaiWeb != 'Đang bán Web' OR COALESCE(tk.TongTon, 0) <= 0 THEN 1 ELSE 0 END) AS out_of_stock_db,
                            SUM(CASE WHEN COALESCE(tk.TongTon, 0) < 20 THEN 1 ELSE 0 END) AS low_stock_db
                           FROM BIEN_THE_SP bt
                           LEFT JOIN (
                               SELECT cv.MaBienThe, SUM(CASE WHEN cv.DoDaiConLai > 0 THEN cv.DoDaiConLai ELSE 0 END) AS TongTon
                               FROM CUON_VAI cv
                               GROUP BY cv.MaBienThe
                           ) tk ON bt.MaBienThe = tk.MaBienThe
                           WHERE bt.TrangThaiWeb IS NULL OR bt.TrangThaiWeb != 'Chỉ đồng bộ ERP'";
            $fabricRow = $this->db->query($sqlFabrics)->fetch() ?: [
                'total_web_db'    => 0,
                'online_web_db'   => 0,
                'out_of_stock_db' => 0,
                'low_stock_db'    => 0
            ];

            $totalWebDb = (int) $fabricRow['total_web_db'];
            $onlineWebDb = (int) $fabricRow['online_web_db'];
            $outOfStockDb = (int) $fabricRow['out_of_stock_db'];
            $lowStockDb = (int) $fabricRow['low_stock_db'];
            $tyLeOnline = $totalWebDb > 0 ? round(($onlineWebDb / $totalWebDb) * 100, 1) : 0.0;

            return [
                'doanh_thu_hom_nay'       => $tongDoanhThuHoanTat,
                'doanh_thu_formatted'     => number_format($tongDoanhThuHoanTat, 0, ',', '.') . '₫',
                'doanh_thu_thuc_db'       => $tongDoanhThuHoanTat,
                'don_hang_moi'            => $soDonDb,
                'don_hang_thuc_db'        => $soDonDb,
                'don_hoan_tat'            => $donHoanTat,
                'don_cho_duyet'           => $donDangXuLy,
                'ton_kho_canh_bao'        => $lowStockDb,
                'ton_kho_canh_bao_label'  => str_pad((string) $lowStockDb, 2, '0', STR_PAD_LEFT) . ' SKU',
                'tong_mau_vai_online'     => $onlineWebDb,
                'tong_mau_vai'            => $totalWebDb,
                'so_mau_het_hang'         => $outOfStockDb,
                'ty_le_online'            => $tyLeOnline
            ];
        } catch (PDOException $e) {
            throw new RuntimeException('Lỗi khi truy vấn thống kê Dashboard: ' . $e->getMessage(), 0, $e);
        }
    }

    /* =====================================================================
       2. QUẢN LÝ MẪU VẢI MỚI - CRUD (SAN_PHAM, BIEN_THE_SP, BANG_GIA, CUON_VAI, TON_KHO)
       ===================================================================== */

    /**
     * Lấy danh sách mẫu vải hiển thị trên bảng CRUD
     * JOIN giữa SAN_PHAM, BIEN_THE_SP, BANG_GIA, CUON_VAI, TON_KHO
     *
     * @return array<int, array<string, mixed>>
     */
    public function getAllFabrics(): array
    {
        try {
            try {
                require_once __DIR__ . '/../../CartCheckout/Models/CheckoutModel.php';
                (new \App\Modules\CartCheckout\Models\CheckoutModel())->releaseExpiredUnpaidOrders(15);
            } catch (Throwable $ignored) {}
            $sql = "SELECT 
                        bt.MaBienThe,
                        bt.MaSP,
                        sp.TenSP,
                        sp.NhomSP,
                        bt.DonViTinh,
                        bt.MauSac,
                        bt.ChatLieuSize,
                        bt.MaSKU,
                        bt.KhoVai,
                        bt.DinhLuongGSM,
                        bt.MaMauHex,
                        bt.IconClass,
                        bt.BadgeMauClass,
                        bt.HinhAnhMacro,
                        bt.TrangThaiWeb,
                        COALESCE(bg.DonGia, 0) AS DonGia,
                        COALESCE(SUM(cv.DoDaiBanDau), 0) AS DoDaiBanDau,
                        COALESCE(SUM(cv.DoDaiConLai), 0) AS DoDaiConLai,
                        COALESCE(SUM(cv.DoDaiConLai), 0) AS SoLuongTon
                    FROM BIEN_THE_SP bt
                    INNER JOIN SAN_PHAM sp ON bt.MaSP = sp.MaSP
                    LEFT JOIN BANG_GIA bg ON bt.MaBienThe = bg.MaBienThe AND bg.LoaiKhach = 'Bán lẻ Web'
                    LEFT JOIN CUON_VAI cv ON bt.MaBienThe = cv.MaBienThe
                    WHERE bt.TrangThaiWeb IS NULL OR bt.TrangThaiWeb != 'Chỉ đồng bộ ERP'
                    GROUP BY 
                        bt.MaBienThe, bt.MaSP, sp.TenSP, sp.NhomSP, bt.DonViTinh,
                        bt.MauSac, bt.ChatLieuSize, bt.MaSKU, bt.KhoVai, bt.DinhLuongGSM,
                        bt.MaMauHex, bt.IconClass, bt.BadgeMauClass, bt.HinhAnhMacro,
                        bt.TrangThaiWeb, bg.DonGia
                    ORDER BY bt.MaBienThe ASC";

            $stmt = $this->db->query($sql);
            $rows = $stmt->fetchAll();
            foreach ($rows as &$r) {
                $r['ImageUrl'] = $this->resolveFabricImage($r);
            }
            unset($r);
            return $rows;
        } catch (PDOException $e) {
            throw new RuntimeException('Lỗi khi lấy danh sách mẫu vải: ' . $e->getMessage(), 0, $e);
        }
    }

    /**
     * Lấy chi tiết 1 mẫu vải theo MaBienThe
     *
     * @param int $maBienThe
     * @return array<string, mixed>|null
     */
    public function getFabricById(int $maBienThe): ?array
    {
        try {
            $sql = "SELECT 
                        bt.MaBienThe,
                        bt.MaSP,
                        sp.TenSP,
                        sp.NhomSP,
                        bt.DonViTinh,
                        bt.MauSac,
                        bt.ChatLieuSize,
                        bt.MaSKU,
                        bt.KhoVai,
                        bt.DinhLuongGSM,
                        bt.MaMauHex,
                        bt.IconClass,
                        bt.BadgeMauClass,
                        bt.HinhAnhMacro,
                        bt.TrangThaiWeb,
                        COALESCE(bg.DonGia, 0) AS DonGia,
                        COALESCE(SUM(cv.DoDaiConLai), 0) AS SoLuongTon
                    FROM BIEN_THE_SP bt
                    INNER JOIN SAN_PHAM sp ON bt.MaSP = sp.MaSP
                    LEFT JOIN BANG_GIA bg ON bt.MaBienThe = bg.MaBienThe AND bg.LoaiKhach = 'Bán lẻ Web'
                    LEFT JOIN CUON_VAI cv ON bt.MaBienThe = cv.MaBienThe
                    WHERE bt.MaBienThe = :maBienThe
                    GROUP BY 
                        bt.MaBienThe, bt.MaSP, sp.TenSP, sp.NhomSP, bt.DonViTinh,
                        bt.MauSac, bt.ChatLieuSize, bt.MaSKU, bt.KhoVai, bt.DinhLuongGSM,
                        bt.MaMauHex, bt.IconClass, bt.BadgeMauClass, bt.HinhAnhMacro,
                        bt.TrangThaiWeb, bg.DonGia";

            $stmt = $this->db->prepare($sql);
            $stmt->execute([':maBienThe' => $maBienThe]);
            $row = $stmt->fetch();

            if ($row !== false) {
                $row['ImageUrl'] = $this->resolveFabricImage($row);
                return $row;
            }
            return null;
        } catch (PDOException $e) {
            throw new RuntimeException('Lỗi khi lấy thông tin mẫu vải: ' . $e->getMessage(), 0, $e);
        }
    }

    /**
     * Thêm mẫu vải mới vào đầy đủ 5 bảng: SAN_PHAM, BIEN_THE_SP, BANG_GIA, CUON_VAI, TON_KHO
     * Sử dụng PDO Transaction để đảm bảo tính toàn vẹn dữ liệu
     *
     * @param array<string, mixed> $data
     * @return int MaBienThe vừa tạo
     */
    public function createFabric(array $data): int
    {
        $tenSP = trim((string) ($data['ten_sp'] ?? ''));
        $maSKU = strtoupper(trim((string) ($data['ma_sku'] ?? '')));
        $khoVai = trim((string) ($data['kho_vai'] ?? '1m50'));
        $dinhLuongGSM = trim((string) ($data['dinh_luong_gsm'] ?? '220 gsm'));
        $mauSac = trim((string) ($data['mau_sac'] ?? 'Be Mộc'));
        $maMauHex = trim((string) ($data['ma_mau_hex'] ?? '#e8dec8'));
        $donGia = max(0.0, (float) ($data['don_gia'] ?? 0));
        $soLuongTon = max(0.0, (float) ($data['so_luong_ton'] ?? 0));
        $hinhAnhMacro = trim((string) ($data['hinh_anh_macro'] ?? 'linen_macroscopic_ivory.jpg'));

        if ($tenSP === '') {
            throw new InvalidArgumentException('Tên mẫu vải & chất liệu không được để trống.');
        }

        if ($maSKU === '') {
            $maSKU = 'VAI-' . strtoupper(substr(md5(uniqid('', true)), 0, 6));
        }

        if ($khoVai !== '' && stripos($khoVai, 'Khổ') === false) {
            $khoVai = 'Khổ ' . $khoVai;
        }
        if ($dinhLuongGSM !== '' && stripos($dinhLuongGSM, 'gsm') === false) {
            $dinhLuongGSM .= ' gsm';
        }

        $nhomSP = $this->detectFabricGroup($tenSP);
        [$iconClass, $badgeMauClass] = $this->detectIconAndBadge($tenSP, $data);
        $trangThaiWeb = !empty($data['trang_thai_web'])
            ? trim((string) $data['trang_thai_web'])
            : ($soLuongTon > 0 ? 'Đang bán Web' : 'Tạm Hết Hàng');
        $chatLieuSize = sprintf('%s • %s • %s', $tenSP, $khoVai, $dinhLuongGSM);

        try {
            $this->db->beginTransaction();

            $stmtSP = $this->db->prepare(
                "INSERT INTO SAN_PHAM (TenSP, NhomSP) VALUES (:tenSP, :nhomSP)"
            );
            $stmtSP->execute([
                ':tenSP'  => $tenSP,
                ':nhomSP' => $nhomSP
            ]);
            $maSP = (int) $this->db->lastInsertId();

            $stmtBT = $this->db->prepare(
                "INSERT INTO BIEN_THE_SP (
                    MaSP, DonViTinh, MauSac, ChatLieuSize,
                    MaSKU, KhoVai, DinhLuongGSM, MaMauHex, IconClass, BadgeMauClass, HinhAnhMacro, TrangThaiWeb
                ) VALUES (
                    :maSP, 'Mét', :mauSac, :chatLieuSize,
                    :maSKU, :khoVai, :dinhLuongGSM, :maMauHex, :iconClass, :badgeMauClass, :hinhAnhMacro, :trangThaiWeb
                )"
            );
            $stmtBT->execute([
                ':maSP'          => $maSP,
                ':mauSac'        => $mauSac,
                ':chatLieuSize'  => $chatLieuSize,
                ':maSKU'         => $maSKU,
                ':khoVai'        => $khoVai,
                ':dinhLuongGSM'  => $dinhLuongGSM,
                ':maMauHex'      => $maMauHex,
                ':iconClass'     => $iconClass,
                ':badgeMauClass' => $badgeMauClass,
                ':hinhAnhMacro'  => $hinhAnhMacro,
                ':trangThaiWeb'  => $trangThaiWeb
            ]);
            $maBienThe = (int) $this->db->lastInsertId();

            // Đồng bộ cột HinhAnh (nếu có trong schema) để Storefront và Admin dùng chung ảnh
            try {
                $colsBt = $this->db->query('SHOW COLUMNS FROM BIEN_THE_SP')->fetchAll(PDO::FETCH_COLUMN);
                if (in_array('HinhAnh', $colsBt, true)) {
                    $this->db->prepare('UPDATE BIEN_THE_SP SET HinhAnh = :img WHERE MaBienThe = :id')
                        ->execute([':img' => $hinhAnhMacro, ':id' => $maBienThe]);
                }
            } catch (Throwable $ignored) {}

            $stmtBG = $this->db->prepare(
                "INSERT INTO BANG_GIA (MaBienThe, LoaiKhach, DonGia)
                 VALUES (:maBienThe, 'Bán lẻ Web', :donGia)"
            );
            $stmtBG->execute([
                ':maBienThe' => $maBienThe,
                ':donGia'    => $donGia
            ]);

            $doDaiBanDau = max($soLuongTon, 100.00);
            $stmtCV = $this->db->prepare(
                "INSERT INTO CUON_VAI (MaBienThe, DoDaiBanDau, DoDaiConLai)
                 VALUES (:maBienThe, :doDaiBanDau, :doDaiConLai)"
            );
            $stmtCV->execute([
                ':maBienThe'   => $maBienThe,
                ':doDaiBanDau' => $doDaiBanDau,
                ':doDaiConLai' => $soLuongTon
            ]);
            $maCuonVai = (int) $this->db->lastInsertId();

            $stmtTK = $this->db->prepare(
                "INSERT INTO TON_KHO (MaCuonVai, SoLuongTon)
                 VALUES (:maCuonVai, :soLuongTon)"
            );
            $stmtTK->execute([
                ':maCuonVai'  => $maCuonVai,
                ':soLuongTon' => $soLuongTon
            ]);

            $this->db->commit();
            return $maBienThe;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw new RuntimeException('Không thể thêm mẫu vải mới: ' . $e->getMessage(), 0, $e);
        }
    }

    /**
     * Cập nhật thông tin mẫu vải trên cả 5 bảng bằng Transaction
     *
     * @param int $maBienThe
     * @param array<string, mixed> $data
     * @return bool
     */
    public function updateFabric(int $maBienThe, array $data): bool
    {
        $existing = $this->getFabricById($maBienThe);
        if ($existing === null) {
            throw new InvalidArgumentException('Không tìm thấy mẫu vải cần cập nhật (ID: ' . $maBienThe . ').');
        }

        $maSP = (int) $existing['MaSP'];
        $tenSP = trim((string) ($data['ten_sp'] ?? $existing['TenSP']));
        $maSKU = strtoupper(trim((string) ($data['ma_sku'] ?? $existing['MaSKU'])));
        $khoVai = trim((string) ($data['kho_vai'] ?? $existing['KhoVai']));
        $dinhLuongGSM = trim((string) ($data['dinh_luong_gsm'] ?? $existing['DinhLuongGSM']));
        $mauSac = trim((string) ($data['mau_sac'] ?? $existing['MauSac']));
        $maMauHex = trim((string) ($data['ma_mau_hex'] ?? $existing['MaMauHex']));
        $donGia = isset($data['don_gia']) ? max(0.0, (float) $data['don_gia']) : (float) $existing['DonGia'];
        $soLuongTon = isset($data['so_luong_ton']) ? max(0.0, (float) $data['so_luong_ton']) : (float) $existing['SoLuongTon'];
        $hinhAnhMacro = trim((string) ($data['hinh_anh_macro'] ?? $existing['HinhAnhMacro']));

        if ($khoVai !== '' && stripos($khoVai, 'Khổ') === false) {
            $khoVai = 'Khổ ' . $khoVai;
        }
        if ($dinhLuongGSM !== '' && stripos($dinhLuongGSM, 'gsm') === false) {
            $dinhLuongGSM .= ' gsm';
        }

        $nhomSP = $this->detectFabricGroup($tenSP);
        $trangThaiWeb = !empty($data['trang_thai_web'])
            ? trim((string) $data['trang_thai_web'])
            : ($soLuongTon > 0 ? 'Đang bán Web' : 'Tạm Hết Hàng');
        $chatLieuSize = sprintf('%s • %s • %s', $tenSP, $khoVai, $dinhLuongGSM);

        try {
            $this->db->beginTransaction();

            $stmtSP = $this->db->prepare(
                "UPDATE SAN_PHAM SET TenSP = :tenSP, NhomSP = :nhomSP WHERE MaSP = :maSP"
            );
            $stmtSP->execute([
                ':tenSP'  => $tenSP,
                ':nhomSP' => $nhomSP,
                ':maSP'   => $maSP
            ]);

            $stmtBT = $this->db->prepare(
                "UPDATE BIEN_THE_SP
                 SET MauSac       = :mauSac,
                     ChatLieuSize = :chatLieuSize,
                     MaSKU        = :maSKU,
                     KhoVai       = :khoVai,
                     DinhLuongGSM = :dinhLuongGSM,
                     MaMauHex     = :maMauHex,
                     HinhAnhMacro = :hinhAnhMacro,
                     TrangThaiWeb = :trangThaiWeb
                 WHERE MaBienThe = :maBienThe"
            );
            $stmtBT->execute([
                ':mauSac'       => $mauSac,
                ':chatLieuSize' => $chatLieuSize,
                ':maSKU'        => $maSKU,
                ':khoVai'       => $khoVai,
                ':dinhLuongGSM' => $dinhLuongGSM,
                ':maMauHex'     => $maMauHex,
                ':hinhAnhMacro' => $hinhAnhMacro,
                ':trangThaiWeb' => $trangThaiWeb,
                ':maBienThe'    => $maBienThe
            ]);

            // Đồng bộ cột HinhAnh (nếu tồn tại)
            try {
                $colsBt = $this->db->query('SHOW COLUMNS FROM BIEN_THE_SP')->fetchAll(PDO::FETCH_COLUMN);
                if (in_array('HinhAnh', $colsBt, true)) {
                    $this->db->prepare('UPDATE BIEN_THE_SP SET HinhAnh = :img WHERE MaBienThe = :id')
                        ->execute([':img' => $hinhAnhMacro, ':id' => $maBienThe]);
                }
            } catch (Throwable $ignored) {}

            $stmtCheckBG = $this->db->prepare(
                "SELECT MaBangGia FROM BANG_GIA WHERE MaBienThe = :maBienThe AND LoaiKhach = 'Bán lẻ Web' LIMIT 1"
            );
            $stmtCheckBG->execute([':maBienThe' => $maBienThe]);
            $bgRow = $stmtCheckBG->fetch();

            if ($bgRow) {
                $stmtUpdateBG = $this->db->prepare(
                    "UPDATE BANG_GIA SET DonGia = :donGia WHERE MaBangGia = :maBangGia"
                );
                $stmtUpdateBG->execute([
                    ':donGia'    => $donGia,
                    ':maBangGia' => $bgRow['MaBangGia']
                ]);
            } else {
                $stmtInsertBG = $this->db->prepare(
                    "INSERT INTO BANG_GIA (MaBienThe, LoaiKhach, DonGia) VALUES (:maBienThe, 'Bán lẻ Web', :donGia)"
                );
                $stmtInsertBG->execute([
                    ':maBienThe' => $maBienThe,
                    ':donGia'    => $donGia
                ]);
            }

            $stmtCheckCV = $this->db->prepare(
                "SELECT MaCuonVai, DoDaiBanDau FROM CUON_VAI WHERE MaBienThe = :maBienThe ORDER BY MaCuonVai ASC LIMIT 1"
            );
            $stmtCheckCV->execute([':maBienThe' => $maBienThe]);
            $cvRow = $stmtCheckCV->fetch();

            if ($cvRow) {
                $maCuonVai = (int) $cvRow['MaCuonVai'];
                $doDaiBanDau = max((float) $cvRow['DoDaiBanDau'], $soLuongTon, 100.00);

                $stmtUpdateCV = $this->db->prepare(
                    "UPDATE CUON_VAI 
                     SET DoDaiBanDau = :doDaiBanDau, DoDaiConLai = :doDaiConLai 
                     WHERE MaCuonVai = :maCuonVai"
                );
                $stmtUpdateCV->execute([
                    ':doDaiBanDau' => $doDaiBanDau,
                    ':doDaiConLai' => $soLuongTon,
                    ':maCuonVai'   => $maCuonVai
                ]);

                $stmtUpdateTK = $this->db->prepare(
                    "UPDATE TON_KHO SET SoLuongTon = :soLuongTon WHERE MaCuonVai = :maCuonVai"
                );
                $stmtUpdateTK->execute([
                    ':soLuongTon' => $soLuongTon,
                    ':maCuonVai'  => $maCuonVai
                ]);
            } else {
                $doDaiBanDau = max($soLuongTon, 100.00);
                $stmtInsertCV = $this->db->prepare(
                    "INSERT INTO CUON_VAI (MaBienThe, DoDaiBanDau, DoDaiConLai) VALUES (:maBienThe, :doDaiBanDau, :doDaiConLai)"
                );
                $stmtInsertCV->execute([
                    ':maBienThe'   => $maBienThe,
                    ':doDaiBanDau' => $doDaiBanDau,
                    ':doDaiConLai' => $soLuongTon
                ]);
                $maCuonVai = (int) $this->db->lastInsertId();

                $stmtInsertTK = $this->db->prepare(
                    "INSERT INTO TON_KHO (MaCuonVai, SoLuongTon) VALUES (:maCuonVai, :soLuongTon)"
                );
                $stmtInsertTK->execute([
                    ':maCuonVai'  => $maCuonVai,
                    ':soLuongTon' => $soLuongTon
                ]);
            }

            $this->db->commit();
            return true;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw new RuntimeException('Không thể cập nhật mẫu vải: ' . $e->getMessage(), 0, $e);
        }
    }

    /**
     * Xóa mẫu vải khỏi hệ thống bằng Transaction
     *
     * @param int $maBienThe
     * @return bool
     */
    public function deleteFabric(int $maBienThe): bool
    {
        $existing = $this->getFabricById($maBienThe);
        if ($existing === null) {
            throw new InvalidArgumentException('Mẫu vải không tồn tại hoặc đã bị xóa.');
        }

        $maSP = (int) $existing['MaSP'];

        try {
            $this->db->beginTransaction();

            $stmtUnlinkReviews = $this->db->prepare(
                "UPDATE DANH_GIA_KHACH_HANG SET MaBienThe = NULL WHERE MaBienThe = :maBienThe"
            );
            $stmtUnlinkReviews->execute([':maBienThe' => $maBienThe]);

            $stmtDeleteTK = $this->db->prepare(
                "DELETE tk FROM TON_KHO tk
                 INNER JOIN CUON_VAI cv ON tk.MaCuonVai = cv.MaCuonVai
                 WHERE cv.MaBienThe = :maBienThe"
            );
            $stmtDeleteTK->execute([':maBienThe' => $maBienThe]);

            $stmtDeleteCV = $this->db->prepare("DELETE FROM CUON_VAI WHERE MaBienThe = :maBienThe");
            $stmtDeleteCV->execute([':maBienThe' => $maBienThe]);

            $stmtDeleteBG = $this->db->prepare("DELETE FROM BANG_GIA WHERE MaBienThe = :maBienThe");
            $stmtDeleteBG->execute([':maBienThe' => $maBienThe]);

            $stmtDeleteBT = $this->db->prepare("DELETE FROM BIEN_THE_SP WHERE MaBienThe = :maBienThe");
            $stmtDeleteBT->execute([':maBienThe' => $maBienThe]);

            $stmtCountBT = $this->db->prepare("SELECT COUNT(*) FROM BIEN_THE_SP WHERE MaSP = :maSP");
            $stmtCountBT->execute([':maSP' => $maSP]);
            if ((int) $stmtCountBT->fetchColumn() === 0) {
                $stmtDeleteSP = $this->db->prepare("DELETE FROM SAN_PHAM WHERE MaSP = :maSP");
                $stmtDeleteSP->execute([':maSP' => $maSP]);
            }

            $this->db->commit();
            return true;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw new RuntimeException('Không thể xóa mẫu vải: ' . $e->getMessage(), 0, $e);
        }
    }

    /* =====================================================================
       3. ĐỒNG BỘ ĐƠN HÀNG & XUẤT EXCEL/CSV CHUẨN ODOO ERP
       ===================================================================== */

    /**
     * Lấy danh sách đơn hàng hiển thị ở bảng đồng bộ Odoo (có hỗ trợ lọc ngày & trạng thái)
     *
     * @param array<string, mixed> $filters
     * @return array<int, array<string, mixed>>
     */
    public function getOdooOrders(array $filters = []): array
    {
        try {
            $where = [];
            $params = [];

            if (!empty($filters['from_date'])) {
                $where[] = 'pb.NgayBan >= :from_date';
                $params[':from_date'] = $filters['from_date'];
            }
            if (!empty($filters['to_date'])) {
                $where[] = 'pb.NgayBan <= :to_date';
                $params[':to_date'] = $filters['to_date'];
            }

            $statusFilter = $filters['status'] ?? 'all';
            if ($statusFilter === 'ready') {
                $where[] = "pb.TrangThaiERP = 'Sẵn sàng xuất'";
            } elseif ($statusFilter === 'voucher_only') {
                $where[] = 'EXISTS (SELECT 1 FROM PHIEU_BAN_VOUCHER pbv WHERE pbv.MaPhieuBan = pb.MaPhieuBan)';
            }

            $whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

            $sql = "SELECT 
                        pb.MaPhieuBan,
                        pb.MaDonCode,
                        pb.NgayBan,
                        pb.ThoiGianBan,
                        pb.TongTien,
                        pb.TrangThaiERP,
                        kh.MaKH,
                        kh.TenKH,
                        kh.SDT,
                        ctpb.MaCTPhieuBan,
                        ctpb.SoLuongBan,
                        ctpb.DonGiaBan,
                        bt.MaBienThe,
                        bt.MaSKU,
                        sp.TenSP
                    FROM PHIEU_BAN pb
                    INNER JOIN KHACH_HANG kh ON pb.MaKH = kh.MaKH
                    INNER JOIN CT_PHIEU_BAN ctpb ON pb.MaPhieuBan = ctpb.MaPhieuBan
                    INNER JOIN BIEN_THE_SP bt ON ctpb.MaBienThe = bt.MaBienThe
                    INNER JOIN SAN_PHAM sp ON bt.MaSP = sp.MaSP
                    {$whereClause}
                    ORDER BY pb.MaPhieuBan ASC";

            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            $rows = $stmt->fetchAll();

            foreach ($rows as &$row) {
                $row['SDT_Masked'] = $this->maskPhoneNumber((string) ($row['SDT'] ?? ''));
            }
            unset($row);

            return $rows;
        } catch (PDOException $e) {
            throw new RuntimeException('Lỗi khi lấy danh sách đơn hàng Odoo: ' . $e->getMessage(), 0, $e);
        }
    }

    /**
     * Lấy dữ liệu chuẩn cấu trúc sales.order của Odoo ERP để xuất file CSV/Excel
     *
     * @param array<string, mixed> $filters
     * @return array<int, array<string, mixed>>
     */
    public function getOdooExportData(array $filters = []): array
    {
        $orders = $this->getOdooOrders($filters);
        $exportRows = [];

        foreach ($orders as $order) {
            $rawCode = ltrim((string) $order['MaDonCode'], '#');
            $externalId = 'aura_sale_' . strtolower(str_replace('-', '_', $rawCode));

            $exportRows[] = [
                'External ID'              => $externalId,
                'Order Reference'          => (string) $order['MaDonCode'],
                'Customer'                 => (string) $order['TenKH'],
                'Phone'                    => (string) $order['SDT'],
                'Order Date'               => trim((string) $order['NgayBan'] . ' ' . (string) $order['ThoiGianBan']),
                'Order Lines/Product SKU'  => (string) $order['MaSKU'],
                'Order Lines/Quantity (m)' => number_format((float) $order['SoLuongBan'], 1, '.', ''),
                'Total Amount'             => number_format((float) $order['TongTien'], 0, '.', '')
            ];
        }

        return $exportRows;
    }

    /* =====================================================================
       4. QUẢN LÝ VOUCHER & KHUYẾN MÃI (VOUCHER)
       ===================================================================== */

    /**
     * Lấy danh sách tất cả các mã Voucher đang có
     *
     * @return array<int, array<string, mixed>>
     */
    public function getAllVouchers(): array
    {
        try {
            $sql = "SELECT 
                        MaVoucher,
                        GiaTriVoucher,
                        HanSuDung,
                        MaCode,
                        TenChuongTrinh,
                        MoTaDieuKien,
                        LoaiGiam,
                        GioiHanLuot,
                        SoLuotDaDung,
                        TrangThai,
                        COALESCE(DonToiThieu, 0) AS DonToiThieu,
                        COALESCE(GiamToiDa, 0) AS GiamToiDa,
                        COALESCE(GioiHanMoiKhach, 1) AS GioiHanMoiKhach,
                        COALESCE(ApDungLoaiDon, 'all') AS ApDungLoaiDon,
                        COALESCE(ApDungSanPham, '') AS ApDungSanPham
                    FROM VOUCHER
                    ORDER BY MaVoucher DESC";
            $stmt = $this->db->query($sql);
            $vouchers = $stmt->fetchAll();

            $today = date('Y-m-d');
            foreach ($vouchers as &$voucher) {
                $gioiHan = max(1, (int) $voucher['GioiHanLuot']);
                $daDung = (int) $voucher['SoLuotDaDung'];
                $voucher['PhanTramDaDung'] = min(100, round(($daDung / $gioiHan) * 100, 1));
                $expiry = trim((string) ($voucher['HanSuDung'] ?? ''));
                $voucher['IsExpired'] = ($expiry !== '' && $expiry < $today);
                $voucher['IsDepleted'] = ($daDung >= $gioiHan);
            }
            unset($voucher);

            return $vouchers;
        } catch (PDOException $e) {
            throw new RuntimeException('Lỗi khi lấy danh sách Voucher: ' . $e->getMessage(), 0, $e);
        }
    }

    /**
     * Tạo mã giảm giá (Voucher) mới với đầy đủ điều kiện chặt chẽ
     *
     * @param array<string, mixed> $data
     * @return int MaVoucher vừa tạo
     */
    public function createVoucher(array $data): int
    {
        $maCode = strtoupper(preg_replace('/\s+/', '', trim((string) ($data['ma_code'] ?? ''))) ?? '');
        $giaTri = (float) ($data['gia_tri'] ?? 0);
        $loaiGiam = trim((string) ($data['loai_giam'] ?? '%'));
        $gioiHanLuot = max(1, (int) ($data['gioi_han_luot'] ?? 100));
        $hanSuDung = !empty($data['han_su_dung']) ? trim((string) $data['han_su_dung']) : null;
        $donToiThieu = max(0.0, (float) ($data['don_toi_thieu'] ?? 0));
        $giamToiDa = max(0.0, (float) ($data['giam_toi_da'] ?? 0));
        $gioiHanMoiKhach = max(1, (int) ($data['gioi_han_moi_khach'] ?? 1));
        $apDungLoaiDon = trim((string) ($data['ap_dung_loai_don'] ?? 'all'));
        if (!in_array($apDungLoaiDon, ['all', 'mua_vai', 'dat_may'], true)) {
            $apDungLoaiDon = 'all';
        }
        $apDungSanPham = trim((string) ($data['ap_dung_san_pham'] ?? ''));
        if (strtolower($apDungSanPham) === 'all') {
            $apDungSanPham = '';
        }
        $apDungSanPham = mb_substr($apDungSanPham, 0, 255);

        if ($maCode === '' || !preg_match('/^[A-Z0-9_-]{3,32}$/', $maCode)) {
            throw new InvalidArgumentException('Mã Code Voucher phải từ 3–32 ký tự chữ in hoa, số hoặc gạch ngang/dưới.');
        }
        if ($giaTri <= 0) {
            throw new InvalidArgumentException('Mức giảm giá phải lớn hơn 0.');
        }

        if (!in_array($loaiGiam, ['%', 'VNĐ'], true)) {
            $loaiGiam = $giaTri > 100 ? 'VNĐ' : '%';
        }
        if ($loaiGiam === '%' && $giaTri > 90) {
            throw new InvalidArgumentException('Mức giảm theo phần trăm không được vượt quá 90%.');
        }
        if ($loaiGiam !== '%') {
            $giamToiDa = 0.0;
        }

        if (!empty($data['ten_chuong_trinh'])) {
            $tenChuongTrinh = trim((string) $data['ten_chuong_trinh']);
        } else {
            $tenChuongTrinh = $loaiGiam === '%'
                ? sprintf('Giảm %s%% đơn hàng Tiệm Vải Online', rtrim(rtrim(number_format($giaTri, 2, '.', ''), '0'), '.'))
                : sprintf('Giảm trực tiếp %s₫', number_format($giaTri, 0, ',', '.'));
        }

        if (!empty($data['mo_ta_dieu_kien'])) {
            $moTaDieuKien = trim((string) $data['mo_ta_dieu_kien']);
        } else {
            $parts = [];
            if ($donToiThieu > 0) {
                $parts[] = 'Đơn từ ' . number_format($donToiThieu, 0, ',', '.') . '₫';
            }
            if ($loaiGiam === '%' && $giamToiDa > 0) {
                $parts[] = 'Giảm tối đa ' . number_format($giamToiDa, 0, ',', '.') . '₫';
            }
            $parts[] = 'Tối đa ' . $gioiHanMoiKhach . ' lần/khách';
            if ($apDungLoaiDon === 'mua_vai') {
                $parts[] = 'Chỉ đơn Mua vải';
            } elseif ($apDungLoaiDon === 'dat_may') {
                $parts[] = 'Chỉ đơn Đặt may';
            }
            if ($apDungSanPham !== '') {
                $parts[] = 'Áp dụng SP: ' . $apDungSanPham;
            }
            if ($hanSuDung !== null && $hanSuDung !== '') {
                $parts[] = 'HSD ' . date('d/m/Y', strtotime($hanSuDung));
            } else {
                $hanSuDung = null;
            }
            $moTaDieuKien = implode(' • ', $parts);
        }

        try {
            $sql = "INSERT INTO VOUCHER (
                        GiaTriVoucher, HanSuDung, MaCode, TenChuongTrinh,
                        MoTaDieuKien, LoaiGiam, GioiHanLuot, SoLuotDaDung, TrangThai,
                        DonToiThieu, GiamToiDa, GioiHanMoiKhach, ApDungLoaiDon, ApDungSanPham
                    ) VALUES (
                        :giaTri, :hanSuDung, :maCode, :tenChuongTrinh,
                        :moTaDieuKien, :loaiGiam, :gioiHanLuot, 0, 1,
                        :donToiThieu, :giamToiDa, :gioiHanMoiKhach, :apDungLoaiDon, :apDungSanPham
                    )";
            $stmt = $this->db->prepare($sql);
            $stmt->execute([
                ':giaTri'          => $giaTri,
                ':hanSuDung'       => $hanSuDung,
                ':maCode'          => $maCode,
                ':tenChuongTrinh'  => $tenChuongTrinh,
                ':moTaDieuKien'    => $moTaDieuKien,
                ':loaiGiam'        => $loaiGiam,
                ':gioiHanLuot'     => $gioiHanLuot,
                ':donToiThieu'     => $donToiThieu,
                ':giamToiDa'       => $giamToiDa,
                ':gioiHanMoiKhach' => $gioiHanMoiKhach,
                ':apDungLoaiDon'   => $apDungLoaiDon,
                ':apDungSanPham'   => $apDungSanPham !== '' ? $apDungSanPham : null,
            ]);

            return (int) $this->db->lastInsertId();
        } catch (PDOException $e) {
            throw new RuntimeException('Không thể tạo mã Voucher mới (Mã có thể đã tồn tại): ' . $e->getMessage(), 0, $e);
        }
    }

    /** Bật/Tắt trạng thái hoạt động của một mã Voucher. */
    public function toggleVoucher(int $maVoucher): int
    {
        if ($maVoucher <= 0) {
            throw new InvalidArgumentException('Mã Voucher không hợp lệ.');
        }
        $stmt = $this->db->prepare('SELECT TrangThai FROM VOUCHER WHERE MaVoucher = :id LIMIT 1');
        $stmt->execute([':id' => $maVoucher]);
        $current = $stmt->fetchColumn();
        if ($current === false) {
            throw new InvalidArgumentException('Không tìm thấy mã Voucher.');
        }
        $next = ((int) $current === 1) ? 0 : 1;
        $this->db->prepare('UPDATE VOUCHER SET TrangThai = :next WHERE MaVoucher = :id')
            ->execute([':next' => $next, ':id' => $maVoucher]);
        return $next;
    }

    /** Xóa mã Voucher khỏi hệ thống. */
    public function deleteVoucher(int $maVoucher): bool
    {
        if ($maVoucher <= 0) {
            throw new InvalidArgumentException('Mã Voucher không hợp lệ.');
        }
        try {
            $this->db->prepare('DELETE FROM LICH_SU_VOUCHER WHERE MaVoucher = :id')->execute([':id' => $maVoucher]);
        } catch (Throwable $ignored) {}
        $stmt = $this->db->prepare('DELETE FROM VOUCHER WHERE MaVoucher = :id');
        $stmt->execute([':id' => $maVoucher]);
        if ($stmt->rowCount() === 0) {
            throw new InvalidArgumentException('Không tìm thấy mã Voucher để xóa.');
        }
        return true;
    }

    /* =====================================================================
       5. DUYỆT ĐÁNH GIÁ & KIỂM DUYỆT BÌNH LUẬN (DANH_GIA_KHACH_HANG)
       ===================================================================== */

    /**
     * Đếm chính xác số lượng đánh giá theo từng phân loại (Tất cả, Nghi vấn Spam, Có ảnh thật, Cần xem)
     *
     * @return array<string, int>
     */
    public function getReviewCounts(): array
    {
        try {
            $sql = "SELECT 
                        COUNT(*) AS total_count,
                        SUM(CASE WHEN (LoaiDanhGia LIKE '%Spam%' OR TrangThaiDuyet = 'Vi phạm' OR SoSao <= 2) THEN 1 ELSE 0 END) AS spam_count,
                        SUM(CASE WHEN SoAnhDinhKem > 0 THEN 1 ELSE 0 END) AS photo_count,
                        SUM(CASE WHEN TrangThaiDuyet IN ('Chờ duyệt', 'Vi phạm') THEN 1 ELSE 0 END) AS pending_count
                    FROM DANH_GIA_KHACH_HANG
                    WHERE TrangThaiDuyet != 'Đã ẩn'";
            $row = $this->db->query($sql)->fetch() ?: [
                'total_count'   => 0,
                'spam_count'    => 0,
                'photo_count'   => 0,
                'pending_count' => 0
            ];

            return [
                'all'         => (int) $row['total_count'],
                'spam'        => (int) $row['spam_count'],
                'with_photos' => (int) $row['photo_count'],
                'pending'     => (int) $row['pending_count']
            ];
        } catch (PDOException $e) {
            return ['all' => 0, 'spam' => 0, 'with_photos' => 0, 'pending' => 0];
        }
    }

    /**
     * Lấy danh sách đánh giá khách hàng kèm tên khách hàng và tên sản phẩm vải
     *
     * @param string $filter ('all' | 'spam' | 'with_photos')
     * @return array<int, array<string, mixed>>
     */
    public function getAllReviews(string $filter = 'all'): array
    {
        try {
            $where = ["dg.TrangThaiDuyet != 'Đã ẩn'"];

            if ($filter === 'spam') {
                $where[] = "(dg.LoaiDanhGia LIKE '%Spam%' OR dg.TrangThaiDuyet = 'Vi phạm' OR dg.SoSao <= 2)";
            } elseif ($filter === 'with_photos') {
                $where[] = 'dg.SoAnhDinhKem > 0';
            }

            $whereClause = 'WHERE ' . implode(' AND ', $where);

            $sql = "SELECT 
                        dg.MaDanhGia,
                        dg.MaKH,
                        kh.TenKH,
                        dg.SoSao,
                        dg.NoiDung,
                        dg.NgayDanhGia,
                        dg.MaBienThe,
                        dg.IPKhach,
                        dg.LoaiDanhGia,
                        dg.TrangThaiDuyet,
                        dg.IsGhim,
                        dg.SoAnhDinhKem,
                        COALESCE(sp.TenSP, 'Sản phẩm Tiệm Vải Online') AS TenSP,
                        bt.MaSKU
                    FROM DANH_GIA_KHACH_HANG dg
                    INNER JOIN KHACH_HANG kh ON dg.MaKH = kh.MaKH
                    LEFT JOIN BIEN_THE_SP bt ON dg.MaBienThe = bt.MaBienThe
                    LEFT JOIN SAN_PHAM sp ON bt.MaSP = sp.MaSP
                    {$whereClause}
                    ORDER BY dg.IsGhim DESC, dg.MaDanhGia ASC";

            $stmt = $this->db->query($sql);
            $rows = $stmt->fetchAll();
            foreach ($rows as &$r) {
                $r['ImageUrl'] = $this->resolveFabricImage($r);
            }
            unset($r);
            return $rows;
        } catch (PDOException $e) {
            throw new RuntimeException('Lỗi khi lấy danh sách đánh giá: ' . $e->getMessage(), 0, $e);
        }
    }

    /**
     * Xử lý các thao tác kiểm duyệt đánh giá:
     * - approve: Duyệt Hiển Thị
     * - hide: Ẩn đánh giá
     * - delete: Xóa vĩnh viễn khỏi CSDL
     * - pin: Ghim Lên Đầu (hoặc bỏ ghim)
     *
     * @param int $maDanhGia
     * @param string $action
     * @return bool
     */
    public function moderateReview(int $maDanhGia, string $action): bool
    {
        try {
            switch ($action) {
                case 'approve':
                    $stmt = $this->db->prepare(
                        "UPDATE DANH_GIA_KHACH_HANG 
                         SET TrangThaiDuyet = 'Đã duyệt',
                             LoaiDanhGia = CASE WHEN LoaiDanhGia LIKE '%Spam%' THEN 'Đã kiểm duyệt' ELSE LoaiDanhGia END
                         WHERE MaDanhGia = :id"
                    );
                    return $stmt->execute([':id' => $maDanhGia]);

                case 'hide':
                    $stmt = $this->db->prepare(
                        "UPDATE DANH_GIA_KHACH_HANG 
                         SET TrangThaiDuyet = 'Đã ẩn'
                         WHERE MaDanhGia = :id"
                    );
                    return $stmt->execute([':id' => $maDanhGia]);

                case 'delete':
                    $stmt = $this->db->prepare(
                        "DELETE FROM DANH_GIA_KHACH_HANG WHERE MaDanhGia = :id"
                    );
                    return $stmt->execute([':id' => $maDanhGia]);

                case 'pin':
                    $stmt = $this->db->prepare(
                        "UPDATE DANH_GIA_KHACH_HANG 
                         SET IsGhim = CASE WHEN IsGhim = 1 THEN 0 ELSE 1 END,
                             TrangThaiDuyet = 'Đã duyệt'
                         WHERE MaDanhGia = :id"
                    );
                    return $stmt->execute([':id' => $maDanhGia]);

                default:
                    throw new InvalidArgumentException('Hành động kiểm duyệt không hợp lệ: ' . $action);
            }
        } catch (PDOException $e) {
            throw new RuntimeException('Lỗi khi cập nhật trạng thái đánh giá: ' . $e->getMessage(), 0, $e);
        }
    }

    /* =====================================================================
       6. CÁC HÀM TIỆN ÍCH NỘI BỘ (PRIVATE HELPERS)
       ===================================================================== */

    private function maskPhoneNumber(string $phone): string
    {
        $clean = preg_replace('/\s+/', '', $phone) ?? '';
        if (strlen($clean) >= 7) {
            return substr($clean, 0, 4) . '•••' . substr($clean, -3);
        }
        return $clean;
    }

    private function detectFabricGroup(string $tenSP): string
    {
        $lower = mb_strtolower($tenSP, 'UTF-8');
        if (strpos($lower, 'linen') !== false || strpos($lower, 'lanh') !== false) {
            return 'Vải Linen';
        }
        if (strpos($lower, 'lụa') !== false || strpos($lower, 'silk') !== false || strpos($lower, 'satin') !== false) {
            return 'Vải Lụa';
        }
        if (strpos($lower, 'wool') !== false || strpos($lower, 'dạ') !== false || strpos($lower, 'tweed') !== false) {
            return 'Vải Dạ Tweed';
        }
        if (strpos($lower, 'cotton') !== false) {
            return 'Vải Cotton';
        }
        return 'Vải Thiết Kế Cao Cấp';
    }

    /* =====================================================================
       BÁO CÁO DOANH THU & QUẢN LÝ ĐƠN HÀNG ĐÃ HOÀN TẤT (TỪ DON_HANG_ONLINE)
       ===================================================================== */

    /**
     * Tổng hợp báo cáo doanh thu, thống kê chi tiết và danh sách đơn hàng theo bộ lọc.
     * Mặc định lọc các đơn đã hoàn tất (da_giao / hoan_tat) để phục vụ thống kê doanh thu.
     *
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function getRevenueReport(array $filters = []): array
    {
        $summary = [
            'total_orders'     => 0,
            'gross_revenue'    => 0.0,
            'total_discount'   => 0.0,
            'total_voucher'    => 0.0,
            'total_shipping'   => 0.0,
            'net_revenue'      => 0.0,
            'total_meters'     => 0.0,
            'fabric_orders'    => 0,
            'tailoring_orders' => 0,
            'vietqr_revenue'   => 0.0,
            'cod_revenue'      => 0.0,
            'avg_order_value'  => 0.0,
            'commission_total' => 0.0,
        ];

        $emptyResult = [
            'summary' => $summary,
            'by_date' => [],
            'orders'  => [],
        ];

        try {
            require_once __DIR__ . '/../../CartCheckout/Models/CheckoutModel.php';
            (new \App\Modules\CartCheckout\Models\CheckoutModel())->syncMissingInvoices();
            $columns = $this->db->query('SHOW COLUMNS FROM DON_HANG_ONLINE')->fetchAll(PDO::FETCH_COLUMN);
        } catch (Throwable $ignored) {
            return $emptyResult;
        }

        $hasLoaiDon = in_array('LoaiDon', $columns, true);
        $hasCompletedAt = in_array('NgayGiaoThanhCong', $columns, true);
        $hasConfirmedBy = in_array('XacNhanGiaoBoi', $columns, true);
        $hasSoHoaDon = in_array('SoHoaDon', $columns, true);
        $hasNgayXuatHD = in_array('NgayXuatHoaDon', $columns, true);
        $hasDeliveryEstText = in_array('NgayGiaoDuKienText', $columns, true);

        $where = ['1 = 1'];
        $params = [];

        // 1. Lọc theo nhóm trạng thái (mặc định: completed = đơn đã hoàn tất)
        $statusFilter = trim((string) ($filters['order_status'] ?? 'completed'));
        if ($statusFilter === '' || $statusFilter === 'ready') {
            $statusFilter = 'completed';
        }

        if ($statusFilter === 'completed') {
            $where[] = "dh.TrangThai IN ('da_giao', 'hoan_tat')";
        } elseif ($statusFilter === 'paid_all') {
            $where[] = "dh.TrangThai IN ('da_thanh_toan', 'da_may_xong', 'dang_dong_goi', 'da_van_chuyen', 'dang_giao', 'cho_khach_xac_nhan', 'da_giao', 'hoan_tat')";
        } elseif ($statusFilter === 'cancelled') {
            $where[] = "dh.TrangThai = 'da_huy'";
        } elseif ($statusFilter === 'voucher_only') {
            $where[] = "dh.TrangThai IN ('da_giao', 'hoan_tat') AND COALESCE(dh.Voucher, 0) > 0";
        }

        // 2. Lọc theo khoảng thời gian (ưu tiên ngày hoàn tất cho đơn hoàn tất, fallback ngày tạo)
        $dateExpr = $hasCompletedAt ? 'DATE(COALESCE(dh.NgayGiaoThanhCong, dh.NgayTao))' : 'DATE(dh.NgayTao)';
        $range = trim((string) ($filters['range'] ?? 'all'));
        $fromDate = trim((string) ($filters['from_date'] ?? ''));
        $toDate = trim((string) ($filters['to_date'] ?? ''));

        if ($range === 'today') {
            $fromDate = date('Y-m-d');
            $toDate = date('Y-m-d');
        } elseif ($range === '7days') {
            $fromDate = date('Y-m-d', strtotime('-6 days'));
            $toDate = date('Y-m-d');
        } elseif ($range === '30days') {
            $fromDate = date('Y-m-d', strtotime('-29 days'));
            $toDate = date('Y-m-d');
        } elseif ($range === 'month') {
            $fromDate = date('Y-m-01');
            $toDate = date('Y-m-d');
        }

        if ($fromDate !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $fromDate)) {
            $where[] = "{$dateExpr} >= :from_date";
            $params[':from_date'] = $fromDate;
        }
        if ($toDate !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $toDate)) {
            $where[] = "{$dateExpr} <= :to_date";
            $params[':to_date'] = $toDate;
        }

        // 3. Lọc loại đơn (mua_vai / dat_may)
        $orderType = trim((string) ($filters['order_type'] ?? 'all'));
        if ($hasLoaiDon && in_array($orderType, ['mua_vai', 'dat_may'], true)) {
            $where[] = "COALESCE(dh.LoaiDon, 'mua_vai') = :order_type";
            $params[':order_type'] = $orderType;
        }

        // 4. Lọc phương thức thanh toán (vietqr / cod)
        $paymentMethod = trim((string) ($filters['payment_method'] ?? 'all'));
        if (in_array($paymentMethod, ['vietqr', 'cod'], true)) {
            $where[] = "LOWER(dh.PhuongThucThanhToan) = :payment_method";
            $params[':payment_method'] = $paymentMethod;
        }

        // 5. Tìm kiếm nhanh theo mã đơn / tên khách / SĐT
        $q = trim((string) ($filters['q'] ?? ''));
        if ($q !== '') {
            $like = '%' . $q . '%';
            $where[] = "(dh.MaDon LIKE :q1 OR dh.TenKH LIKE :q2 OR dh.SDT LIKE :q3)";
            $params[':q1'] = $like;
            $params[':q2'] = $like;
            $params[':q3'] = $like;
        }

        $loaiDonSelect = $hasLoaiDon ? "COALESCE(dh.LoaiDon, 'mua_vai') AS LoaiDon" : "'mua_vai' AS LoaiDon";
        $completedAtSelect = $hasCompletedAt ? "dh.NgayGiaoThanhCong" : "NULL AS NgayGiaoThanhCong";
        $confirmedBySelect = $hasConfirmedBy ? "dh.XacNhanGiaoBoi" : "NULL AS XacNhanGiaoBoi";
        $soHoaDonSelect = $hasSoHoaDon ? "dh.SoHoaDon" : "NULL AS SoHoaDon";
        $ngayXuatSelect = $hasNgayXuatHD ? "dh.NgayXuatHoaDon" : "NULL AS NgayXuatHoaDon";
        $deliveryEstSelect = $hasDeliveryEstText ? "dh.NgayGiaoDuKienText" : "NULL AS NgayGiaoDuKienText";

        $sql = "
            SELECT
                dh.MaDon,
                dh.TenKH,
                dh.SDT,
                dh.Email,
                dh.DiaChi,
                dh.GhiChu,
                dh.TongTienHang,
                dh.ChietKhau,
                dh.Voucher,
                dh.MaCodeVoucher,
                dh.PhiVanChuyen,
                dh.MaVanChuyen,
                dh.TongThanhToan,
                dh.PhuongThucThanhToan,
                dh.TrangThai,
                dh.NgayTao,
                {$loaiDonSelect},
                {$completedAtSelect},
                {$confirmedBySelect},
                {$soHoaDonSelect},
                {$ngayXuatSelect},
                {$deliveryEstSelect}
            FROM DON_HANG_ONLINE dh
            WHERE " . implode(' AND ', $where) . "
            ORDER BY COALESCE(" . ($hasCompletedAt ? 'dh.NgayGiaoThanhCong' : 'dh.NgayTao') . ", dh.NgayTao) DESC, dh.MaDon DESC
            LIMIT 500
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $orders = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        if ($orders === []) {
            return $emptyResult;
        }

        // Lấy chi tiết dòng hàng cho tất cả đơn khớp trong 1 truy vấn
        $codes = array_column($orders, 'MaDon');
        $placeholders = implode(',', array_fill(0, count($codes), '?'));
        $itemsByOrder = [];
        try {
            $itemStmt = $this->db->prepare("SELECT * FROM CT_DON_HANG_ONLINE WHERE MaDon IN ({$placeholders}) ORDER BY MaCT ASC");
            $itemStmt->execute($codes);
            foreach ($itemStmt->fetchAll(PDO::FETCH_ASSOC) as $item) {
                $itemsByOrder[(string) $item['MaDon']][] = $item;
            }
        } catch (Throwable $ignored) {
            $itemsByOrder = [];
        }

        // Tính tổng hoa hồng Affiliate thực tế đã ghi nhận cho các đơn này
        $commissionByOrder = [];
        try {
            $commStmt = $this->db->prepare("
                SELECT MaDonHangCode, SUM(SoTien) AS TongHoaHong
                FROM LICH_SU_HOA_HONG
                WHERE MaDonHangCode IN ({$placeholders}) AND SoTien > 0
                GROUP BY MaDonHangCode
            ");
            $commStmt->execute($codes);
            foreach ($commStmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $commissionByOrder[(string) $row['MaDonHangCode']] = (float) $row['TongHoaHong'];
            }
        } catch (Throwable $ignored) {
            $commissionByOrder = [];
        }

        $dailyMap = [];

        foreach ($orders as &$order) {
            $code = (string) $order['MaDon'];
            $items = $itemsByOrder[$code] ?? [];
            $orderMeters = 0.0;
            $itemParts = [];
            foreach ($items as $it) {
                $isLabor = (($it['LoaiHang'] ?? 'vai') === 'cong_may');
                if (!$isLabor) {
                    $orderMeters += (float) ($it['SoMet'] ?? 0);
                }
                $qty = $isLabor ? (float) ($it['SoLuong'] ?? $it['SoMet'] ?? 1) : (float) ($it['SoMet'] ?? 0);
                $unit = (string) ($it['DonViTinh'] ?? ($isLabor ? 'bộ' : 'm'));
                $itemParts[] = trim((string) ($it['TenSP'] ?? 'Vải')) . ' (' . rtrim(rtrim(number_format($qty, 1, '.', ''), '0'), '.') . ' ' . $unit . ')';
            }

            $gross = (float) ($order['TongTienHang'] ?? 0);
            $disc = (float) ($order['ChietKhau'] ?? 0);
            $vouch = (float) ($order['Voucher'] ?? 0);
            $ship = (float) ($order['PhiVanChuyen'] ?? 0);
            $net = (float) ($order['TongThanhToan'] ?? 0);
            $comm = (float) ($commissionByOrder[$code] ?? 0);
            $isTailoring = (($order['LoaiDon'] ?? 'mua_vai') === 'dat_may');
            $isCod = strtolower((string) ($order['PhuongThucThanhToan'] ?? '')) === 'cod';

            $order['items'] = $items;
            $order['TongMetVai'] = round($orderMeters, 2);
            $order['TomTatSanPham'] = implode('; ', $itemParts);
            $order['HoaHongAffiliate'] = round($comm, 2);
            $order['TongTienHang'] = $gross;
            $order['ChietKhau'] = $disc;
            $order['Voucher'] = $vouch;
            $order['PhiVanChuyen'] = $ship;
            $order['TongThanhToan'] = $net;

            $summary['total_orders']++;
            $summary['gross_revenue'] += $gross;
            $summary['total_discount'] += $disc;
            $summary['total_voucher'] += $vouch;
            $summary['total_shipping'] += $ship;
            $summary['net_revenue'] += $net;
            $summary['total_meters'] += $orderMeters;
            $summary['commission_total'] += $comm;
            if ($isTailoring) {
                $summary['tailoring_orders']++;
            } else {
                $summary['fabric_orders']++;
            }
            if ($isCod) {
                $summary['cod_revenue'] += $net;
            } else {
                $summary['vietqr_revenue'] += $net;
            }

            $dayRaw = (string) ($order['NgayGiaoThanhCong'] ?: $order['NgayTao']);
            $dayKey = $dayRaw !== '' ? substr($dayRaw, 0, 10) : date('Y-m-d');
            if (!isset($dailyMap[$dayKey])) {
                $dailyMap[$dayKey] = ['date' => $dayKey, 'orders' => 0, 'revenue' => 0.0, 'meters' => 0.0];
            }
            $dailyMap[$dayKey]['orders']++;
            $dailyMap[$dayKey]['revenue'] += $net;
            $dailyMap[$dayKey]['meters'] += $orderMeters;
        }
        unset($order);

        $summary['total_meters'] = round($summary['total_meters'], 1);
        $summary['avg_order_value'] = $summary['total_orders'] > 0
            ? round($summary['net_revenue'] / $summary['total_orders'], 0)
            : 0.0;

        ksort($dailyMap);
        $byDate = array_slice(array_values($dailyMap), -14);

        return [
            'summary' => $summary,
            'by_date' => $byDate,
            'orders'  => $orders,
        ];
    }

    /**
     * Thống kê tổng hợp Tài chính cửa hàng, Hiệu suất Thợ may (Hoa hồng + Tiền công may + Rút tiền)
     * và Top mẫu vải bán chạy từ dữ liệu thật trong CSDL.
     *
     * @return array<string, mixed>
     */
    public function getBusinessAnalytics(): array
    {
        try {
            require_once __DIR__ . '/../../CartCheckout/Models/CheckoutModel.php';
            $cm = new \App\Modules\CartCheckout\Models\CheckoutModel();
            $cm->syncMissingInvoices();
            $cm->syncPendingTailorPayouts();
        } catch (Throwable $ignored) {}

        $financial = [
            'completed_orders'         => 0,
            'completed_revenue'        => 0.0,
            'gross_collected_gmv'      => 0.0,
            'goods_revenue'            => 0.0,
            'fabric_sales_revenue'     => 0.0,
            'tailoring_labor_revenue'  => 0.0,
            'total_voucher_discount'   => 0.0,
            'total_wholesale_discount' => 0.0,
            'avg_order_value'          => 0.0,
            'shipping_collected'       => 0.0,
            'total_carrier_fee'        => 0.0,
            'return_shipping_cost'     => 0.0,
            'wholesale_shipping_subsidy' => 0.0,
            'net_shipping_cost'        => 0.0,
            'cod_collected_by_carriers'=> 0.0,
            'carrier_net_settlement'   => 0.0,
            'total_affiliate_earned'   => 0.0,
            'total_tailoring_earned'   => 0.0,
            'completed_tailor_payout'  => 0.0,
            'total_withdrawn_bank'     => 0.0,
            'total_withdrawn_voucher'  => 0.0,
            'pending_withdrawals_sum'  => 0.0,
            'wallet_liability'         => 0.0,
            'shop_net_retained'        => 0.0,
            'total_cancelled_orders'   => 0,
            'total_cancelled_amount'   => 0.0,
            'total_refunded_amount'    => 0.0,
            'total_refunded_bank'      => 0.0,
            'total_refunded_voucher'   => 0.0,
            'total_refunded_count'     => 0,
            'cancel_refund_count'      => 0,
            'cancel_refund_amount'     => 0.0,
            'return_refund_count'      => 0,
            'return_refund_amount'     => 0.0,
            'pending_refund_count'     => 0,
            'pending_refund_amount'    => 0.0,
            'exchanged_count'          => 0,
            'refund_rate_pct'          => 0.0,
            'voucher_retention_pct'    => 0.0,
            'short_term_payable'       => 0.0,
            'total_customers'          => 0,
            'total_tailors'            => 0,
            'approved_lookbooks'       => 0,
        ];
        $tailors = [];
        $topFabrics = [];
        $recentRefunds = [];
        $carriers = [];

        try {
            // 1. Doanh thu đơn hoàn tất + Đối soát Cước ĐVVC & Trợ giá ship đơn sỉ
            $revRow = $this->db->query(
                "SELECT COUNT(*) AS cnt,
                        COALESCE(SUM(TongThanhToan), 0) AS net_rev,
                        COALESCE(SUM(Voucher), 0) AS voucher_disc,
                        COALESCE(SUM(ChietKhau), 0) AS wholesale_disc,
                        COALESCE(SUM(PhiVanChuyen), 0) AS ship_sum,
                        COALESCE(SUM(COALESCE(NULLIF(CuocDVVC, 0), PhiVanChuyen)), 0) AS carrier_fee_sum,
                        COALESCE(SUM(COALESCE(PhiShipHoan, 0)), 0) AS done_return_ship_sum,
                        COALESCE(SUM(COALESCE(TroGiaShipShop, 0)), 0) AS subsidy_sum,
                        COALESCE(SUM(CASE WHEN LOWER(COALESCE(PhuongThucThanhToan, '')) = 'cod' THEN TongThanhToan ELSE 0 END), 0) AS cod_sum
                   FROM DON_HANG_ONLINE
                  WHERE TrangThai IN ('da_giao', 'hoan_tat')"
            )->fetch(PDO::FETCH_ASSOC) ?: [];

            // Phí ship phát sinh từ đơn Trả hàng / Hủy sau khi đã bàn giao ĐVVC (Shop chịu cước đi + cước hoàn)
            $retShipRow = $this->db->query(
                "SELECT COALESCE(SUM(COALESCE(CuocDVVC, 0) + COALESCE(PhiShipHoan, 0)), 0) AS lost_ship
                   FROM DON_HANG_ONLINE
                  WHERE TrangThai IN ('da_hoan_tien', 'da_huy')
                    AND DonViVanChuyen IS NOT NULL AND TRIM(DonViVanChuyen) <> ''"
            )->fetch(PDO::FETCH_ASSOC) ?: [];
            $lostReturnShip = (float) ($retShipRow['lost_ship'] ?? 0) + (float) ($revRow['done_return_ship_sum'] ?? 0);

            $financial['completed_orders']           = (int) ($revRow['cnt'] ?? 0);
            $financial['completed_revenue']          = (float) ($revRow['net_rev'] ?? 0);
            $financial['total_voucher_discount']     = (float) ($revRow['voucher_disc'] ?? 0);
            $financial['total_wholesale_discount']   = (float) ($revRow['wholesale_disc'] ?? 0);
            $financial['avg_order_value']            = $financial['completed_orders'] > 0
                ? round($financial['completed_revenue'] / $financial['completed_orders'], 0)
                : 0.0;
            $financial['shipping_collected']         = (float) ($revRow['ship_sum'] ?? 0);
            $financial['goods_revenue']              = max(0.0, round($financial['completed_revenue'] - $financial['shipping_collected'], 2));
            $financial['return_shipping_cost']       = round($lostReturnShip, 2);
            $financial['total_carrier_fee']          = round((float) ($revRow['carrier_fee_sum'] ?? 0) + $lostReturnShip, 2);
            $financial['wholesale_shipping_subsidy'] = (float) ($revRow['subsidy_sum'] ?? 0);
            $financial['net_shipping_cost']          = round($financial['total_carrier_fee'] - $financial['shipping_collected'], 2);
            $financial['cod_collected_by_carriers']  = (float) ($revRow['cod_sum'] ?? 0);
            $financial['carrier_net_settlement']     = round($financial['cod_collected_by_carriers'] - $financial['total_carrier_fee'], 2);

            // Tổng số đơn đã hủy (gồm COD + VietQR) để tính tỷ lệ hủy & mất doanh thu tiềm năng
            $cancelRow = $this->db->query(
                "SELECT COUNT(*) AS cnt, COALESCE(SUM(TongThanhToan), 0) AS amt
                   FROM DON_HANG_ONLINE
                  WHERE TrangThai = 'da_huy'
                     OR (TrangThai = 'da_hoan_tien' AND LyDoHuy IS NOT NULL AND TRIM(LyDoHuy) <> '')"
            )->fetch(PDO::FETCH_ASSOC) ?: [];
            $financial['total_cancelled_orders'] = (int) ($cancelRow['cnt'] ?? 0);
            $financial['total_cancelled_amount'] = (float) ($cancelRow['amt'] ?? 0);

            // Đối soát chi tiết từng hãng ĐVVC (GHN, GHTK, Viettel Post, J&T Express) gồm cả cước hoàn/đổi trả
            $carrierRows = $this->db->query(
                "SELECT
                    COALESCE(NULLIF(TRIM(DonViVanChuyen), ''), 'Chưa gắn ĐVVC') AS carrier_name,
                    COUNT(CASE WHEN TrangThai IN ('da_giao', 'hoan_tat') THEN 1 END) AS completed_count,
                    COUNT(CASE WHEN TrangThai IN ('da_van_chuyen', 'dang_giao', 'cho_khach_xac_nhan') THEN 1 END) AS in_transit_count,
                    COUNT(CASE WHEN (TrangThai IN ('da_hoan_tien', 'da_huy') AND DonViVanChuyen IS NOT NULL AND TRIM(DonViVanChuyen) <> '') OR COALESCE(PhiShipHoan, 0) > 0 THEN 1 END) AS return_ship_count,
                    COALESCE(SUM(CASE WHEN TrangThai IN ('da_giao', 'hoan_tat') AND LOWER(COALESCE(PhuongThucThanhToan, '')) = 'cod' THEN TongThanhToan ELSE 0 END), 0) AS cod_collected,
                    COALESCE(SUM(CASE WHEN TrangThai IN ('da_giao', 'hoan_tat') THEN PhiVanChuyen ELSE 0 END), 0) AS customer_ship_paid,
                    COALESCE(SUM(CASE WHEN TrangThai IN ('da_giao', 'hoan_tat') THEN COALESCE(NULLIF(CuocDVVC, 0), PhiVanChuyen) ELSE 0 END), 0) AS outbound_fee,
                    COALESCE(SUM(CASE WHEN TrangThai IN ('da_hoan_tien', 'da_huy') AND DonViVanChuyen IS NOT NULL AND TRIM(DonViVanChuyen) <> '' THEN COALESCE(CuocDVVC, 0) + COALESCE(PhiShipHoan, 0) WHEN TrangThai IN ('da_giao', 'hoan_tat') THEN COALESCE(PhiShipHoan, 0) ELSE 0 END), 0) AS return_fee,
                    COALESCE(SUM(CASE WHEN TrangThai IN ('da_giao', 'hoan_tat') THEN COALESCE(TroGiaShipShop, 0) ELSE 0 END), 0) AS wholesale_subsidy
                   FROM DON_HANG_ONLINE
                  WHERE TrangThai IN ('da_van_chuyen', 'dang_giao', 'cho_khach_xac_nhan', 'da_giao', 'hoan_tat')
                     OR (TrangThai IN ('da_hoan_tien', 'da_huy') AND DonViVanChuyen IS NOT NULL AND TRIM(DonViVanChuyen) <> '')
                  GROUP BY COALESCE(NULLIF(TRIM(DonViVanChuyen), ''), 'Chưa gắn ĐVVC')
                  ORDER BY completed_count DESC, outbound_fee DESC"
            )->fetchAll(PDO::FETCH_ASSOC) ?: [];
            foreach ($carrierRows as $cr) {
                $cName = (string) ($cr['carrier_name'] ?? 'ĐVVC');
                $mult = \App\Modules\CartCheckout\Models\CheckoutModel::getCarrierRateMultiplier($cName);
                $rateLabel = $mult < 1.0
                    ? ('-' . (int) round((1 - $mult) * 100) . '% cước')
                    : ($mult > 1.0 ? ('+' . (int) round(($mult - 1) * 100) . '% cước') : 'Cước chuẩn');
                $codCol = (float) ($cr['cod_collected'] ?? 0);
                $outFee = (float) ($cr['outbound_fee'] ?? 0);
                $retFee = (float) ($cr['return_fee'] ?? 0);
                $cFee = round($outFee + $retFee, 2);
                $carriers[] = [
                    'carrier_name'       => $cName,
                    'rate_label'         => $rateLabel,
                    'completed_count'    => (int) ($cr['completed_count'] ?? 0),
                    'in_transit_count'   => (int) ($cr['in_transit_count'] ?? 0),
                    'return_ship_count'  => (int) ($cr['return_ship_count'] ?? 0),
                    'cod_collected'      => $codCol,
                    'customer_ship_paid' => (float) ($cr['customer_ship_paid'] ?? 0),
                    'outbound_fee'       => $outFee,
                    'return_fee'         => $retFee,
                    'carrier_fee'        => $cFee,
                    'wholesale_subsidy'  => (float) ($cr['wholesale_subsidy'] ?? 0),
                    'net_settlement'     => round($codCol - $cFee, 2),
                ];
            }

            // Tách doanh thu Tiền vải vs Tiền công may từ CT_DON_HANG_ONLINE của các đơn hoàn tất
            $lineRows = $this->db->query(
                "SELECT COALESCE(ct.LoaiHang, 'vai') AS LoaiHang,
                        COALESCE(SUM(ct.ThanhTien), 0) AS TongTien
                   FROM CT_DON_HANG_ONLINE ct
                   INNER JOIN DON_HANG_ONLINE dh ON dh.MaDon = ct.MaDon
                  WHERE dh.TrangThai IN ('da_giao', 'hoan_tat')
                  GROUP BY COALESCE(ct.LoaiHang, 'vai')"
            )->fetchAll(PDO::FETCH_ASSOC) ?: [];
            foreach ($lineRows as $lr) {
                if (($lr['LoaiHang'] ?? 'vai') === 'cong_may') {
                    $financial['tailoring_labor_revenue'] += (float) $lr['TongTien'];
                } else {
                    $financial['fabric_sales_revenue'] += (float) $lr['TongTien'];
                }
            }

            // 2. Tổng thu nhập thợ may từ LICH_SU_HOA_HONG (tách Hoa hồng vs Công may)
            $earnRow = $this->db->query(
                "SELECT
                    COALESCE(SUM(CASE WHEN SoTien > 0 AND MaDonHangCode LIKE 'MAY-%' THEN SoTien ELSE 0 END), 0) AS total_may,
                    COALESCE(SUM(CASE WHEN SoTien > 0 AND (MaDonHangCode IS NULL OR MaDonHangCode NOT LIKE 'MAY-%') THEN SoTien ELSE 0 END), 0) AS total_aff
                   FROM LICH_SU_HOA_HONG"
            )->fetch(PDO::FETCH_ASSOC) ?: [];
            $financial['total_tailoring_earned'] = (float) ($earnRow['total_may'] ?? 0);
            $financial['total_affiliate_earned'] = (float) ($earnRow['total_aff'] ?? 0);

            // 3. Thống kê rút tiền & công nợ ví thợ may
            $wdRow = $this->db->query(
                "SELECT
                    COALESCE(SUM(CASE WHEN TrangThai IN ('Đã chuyển khoản', 'Mô phỏng hoàn tất') AND HinhThuc = 'NganHang' THEN SoTien ELSE 0 END), 0) AS wd_bank,
                    COALESCE(SUM(CASE WHEN TrangThai IN ('Đã chuyển khoản', 'Mô phỏng hoàn tất') AND HinhThuc = 'MuaVaiAura' THEN SoTien ELSE 0 END), 0) AS wd_voucher,
                    COALESCE(SUM(CASE WHEN TrangThai IN ('Chờ duyệt', 'Chờ chuyển khoản') THEN SoTien ELSE 0 END), 0) AS wd_pending
                   FROM YEU_CAU_RUT_TIEN"
            )->fetch(PDO::FETCH_ASSOC) ?: [];
            $financial['total_withdrawn_bank'] = (float) ($wdRow['wd_bank'] ?? 0);
            $financial['total_withdrawn_voucher'] = (float) ($wdRow['wd_voucher'] ?? 0);
            $financial['pending_withdrawals_sum'] = (float) ($wdRow['wd_pending'] ?? 0);

            $financial['wallet_liability'] = (float) ($this->db->query('SELECT COALESCE(SUM(SoTienHoaHong), 0) FROM VI_HOA_HONG')->fetchColumn() ?: 0);

            // Lợi nhuận/doanh thu thuần giữ lại của shop = Tổng thực thu đơn hoàn tất - Cước trả ĐVVC - Tổng thu nhập Thợ may (Công may + Hoa hồng)
            // (Tương đương: Doanh thu hàng hóa - Thu nhập Thợ may - Chi phí ship ròng/trợ giá của Shop)
            $completedPayoutRow = $this->db->query(
                "SELECT COALESCE(SUM(ls.SoTien), 0)
                   FROM LICH_SU_HOA_HONG ls
                  WHERE ls.SoTien > 0
                    AND (
                        ls.MaDonHangCode IN (SELECT MaDon FROM DON_HANG_ONLINE WHERE TrangThai IN ('da_giao', 'hoan_tat'))
                        OR ls.MaDonHangCode IN (SELECT CONCAT('MAY-', MaDon) FROM DON_HANG_ONLINE WHERE TrangThai IN ('da_giao', 'hoan_tat'))
                    )"
            )->fetchColumn();
            $financial['completed_tailor_payout'] = (float) ($completedPayoutRow ?: 0);
            $financial['shop_net_retained'] = max(
                0.0,
                round($financial['completed_revenue'] - $financial['total_carrier_fee'] - $financial['completed_tailor_payout'], 2)
            );

            $financial['total_customers'] = (int) ($this->db->query("SELECT COUNT(*) FROM KHACH_HANG WHERE COALESCE(LoaiKhach, '') <> 'Affiliate'")->fetchColumn() ?: 0);
            $financial['approved_lookbooks'] = (int) ($this->db->query("SELECT COUNT(*) FROM LOOKBOOK WHERE TrangThaiDuyet = 'Đã duyệt'")->fetchColumn() ?: 0);

            // 3b. Thống kê Hoàn tiền khách hàng (Hủy đơn VietQR + Trả hàng lỗi) từ YEU_CAU_TRA_HANG
            try {
                $refRow = $this->db->query(
                    "SELECT
                        COUNT(CASE WHEN TrangThai = 'da_hoan_tien' THEN 1 END) AS ref_cnt,
                        COALESCE(SUM(CASE WHEN TrangThai = 'da_hoan_tien' THEN SoTienHoan ELSE 0 END), 0) AS ref_sum,
                        COALESCE(SUM(CASE WHEN TrangThai = 'da_hoan_tien' AND HinhThucHoan = 'ngan_hang' THEN SoTienHoan ELSE 0 END), 0) AS ref_bank,
                        COALESCE(SUM(CASE WHEN TrangThai = 'da_hoan_tien' AND HinhThucHoan = 'voucher' THEN SoTienHoan ELSE 0 END), 0) AS ref_voucher,
                        COUNT(CASE WHEN TrangThai = 'da_hoan_tien' AND LyDo LIKE 'Hủy đơn%' THEN 1 END) AS cancel_cnt,
                        COALESCE(SUM(CASE WHEN TrangThai = 'da_hoan_tien' AND LyDo LIKE 'Hủy đơn%' THEN SoTienHoan ELSE 0 END), 0) AS cancel_sum,
                        COUNT(CASE WHEN TrangThai = 'da_hoan_tien' AND (LyDo IS NULL OR LyDo NOT LIKE 'Hủy đơn%') THEN 1 END) AS ret_cnt,
                        COALESCE(SUM(CASE WHEN TrangThai = 'da_hoan_tien' AND (LyDo IS NULL OR LyDo NOT LIKE 'Hủy đơn%') THEN SoTienHoan ELSE 0 END), 0) AS ret_sum,
                        COUNT(CASE WHEN TrangThai = 'cho_duyet' AND LoaiYeuCau = 'hoan_tien' THEN 1 END) AS pend_cnt,
                        COALESCE(SUM(CASE WHEN TrangThai = 'cho_duyet' AND LoaiYeuCau = 'hoan_tien' THEN SoTienHoan ELSE 0 END), 0) AS pend_sum,
                        COUNT(CASE WHEN TrangThai = 'da_doi_vai' THEN 1 END) AS exch_cnt
                       FROM YEU_CAU_TRA_HANG"
                )->fetch(PDO::FETCH_ASSOC) ?: [];
                $financial['total_refunded_count']   = (int) ($refRow['ref_cnt'] ?? 0);
                $financial['total_refunded_amount']  = (float) ($refRow['ref_sum'] ?? 0);
                $financial['total_refunded_bank']    = (float) ($refRow['ref_bank'] ?? 0);
                $financial['total_refunded_voucher'] = (float) ($refRow['ref_voucher'] ?? 0);
                $financial['cancel_refund_count']    = (int) ($refRow['cancel_cnt'] ?? 0);
                $financial['cancel_refund_amount']   = (float) ($refRow['cancel_sum'] ?? 0);
                $financial['return_refund_count']    = (int) ($refRow['ret_cnt'] ?? 0);
                $financial['return_refund_amount']   = (float) ($refRow['ret_sum'] ?? 0);
                $financial['pending_refund_count']   = (int) ($refRow['pend_cnt'] ?? 0);
                $financial['pending_refund_amount']  = (float) ($refRow['pend_sum'] ?? 0);
                $financial['exchanged_count']        = (int) ($refRow['exch_cnt'] ?? 0);

                // Tổng hợp P&L dòng tiền toàn diện (GMV gồm cả đơn hoàn tất + đơn hoàn tiền)
                $financial['gross_collected_gmv'] = round($financial['completed_revenue'] + $financial['total_refunded_amount'], 2);
                $financial['refund_rate_pct'] = $financial['gross_collected_gmv'] > 0
                    ? round(($financial['total_refunded_amount'] / $financial['gross_collected_gmv']) * 100, 1)
                    : 0.0;
                $financial['voucher_retention_pct'] = $financial['total_refunded_amount'] > 0
                    ? round(($financial['total_refunded_voucher'] / $financial['total_refunded_amount']) * 100, 1)
                    : 0.0;
                $carrierPayable = max(0.0, -$financial['carrier_net_settlement']);
                $financial['short_term_payable'] = round(
                    $financial['wallet_liability'] + $financial['pending_refund_amount'] + $carrierPayable,
                    2
                );

                $recentRefunds = $this->db->query(
                    "SELECT yc.MaYeuCau, yc.MaDon, yc.LyDo, yc.HinhThucHoan, yc.SoTienHoan,
                            yc.MaVoucherHoan, yc.NganHangNhan, yc.SoTaiKhoanNhan, yc.NgayXuLy, yc.NgayTao,
                            dh.TenKH, dh.SDT
                       FROM YEU_CAU_TRA_HANG yc
                       JOIN DON_HANG_ONLINE dh ON dh.MaDon = yc.MaDon
                      WHERE yc.TrangThai = 'da_hoan_tien'
                      ORDER BY COALESCE(yc.NgayXuLy, yc.NgayTao) DESC, yc.MaYeuCau DESC
                      LIMIT 10"
                )->fetchAll(PDO::FETCH_ASSOC) ?: [];
            } catch (Throwable $ignored) {}

            // 4. Bảng thống kê chi tiết từng Thợ may
            $tailorSql = "
                SELECT
                    nv.MaNV,
                    nv.TenNV,
                    nv.TenTiemMay,
                    nv.SDT,
                    nv.AffiliateCode,
                    nv.NganHang,
                    COALESCE(vhh.SoTienHoaHong, 0) AS CurrentBalance,
                    COALESCE(vhh.TongTichLuy, 0) AS TotalAccumulated,
                    COALESCE(lb.ApprovedCount, 0) AS ApprovedLookbooks,
                    COALESCE(lb.PendingCount, 0) AS PendingLookbooks,
                    COALESCE(dh.TailoringDoneCount, 0) AS CompletedTailoringOrders,
                    COALESCE(dh.TailoringActiveCount, 0) AS ActiveTailoringOrders,
                    COALESCE(ls.AffTotal, 0) AS AffiliateCommissionTotal,
                    COALESCE(ls.MayTotal, 0) AS TailoringFeeTotal,
                    COALESCE(ls.TxCount, 0) AS EarnedTxCount,
                    COALESCE(wd.WithdrawnTotal, 0) AS TotalWithdrawn
                FROM NHAN_VIEN nv
                LEFT JOIN VI_HOA_HONG vhh ON vhh.MaNV = nv.MaNV
                LEFT JOIN (
                    SELECT nvlb.MaNV,
                           SUM(CASE WHEN l.TrangThaiDuyet = 'Đã duyệt' THEN 1 ELSE 0 END) AS ApprovedCount,
                           SUM(CASE WHEN l.TrangThaiDuyet = 'Chờ duyệt' THEN 1 ELSE 0 END) AS PendingCount
                      FROM NHANVIEN_LOOKBOOK nvlb
                      INNER JOIN LOOKBOOK l ON l.MaLookBook = nvlb.MaLookBook
                     GROUP BY nvlb.MaNV
                ) lb ON lb.MaNV = nv.MaNV
                LEFT JOIN (
                    SELECT MaThoMay,
                           SUM(CASE WHEN TrangThai IN ('da_giao', 'hoan_tat') THEN 1 ELSE 0 END) AS TailoringDoneCount,
                           SUM(CASE WHEN TrangThai IN ('da_thanh_toan', 'dang_xu_ly', 'da_may_xong', 'dang_dong_goi', 'da_van_chuyen', 'dang_giao', 'cho_khach_xac_nhan') THEN 1 ELSE 0 END) AS TailoringActiveCount
                      FROM DON_HANG_ONLINE
                     WHERE LoaiDon = 'dat_may' AND MaThoMay IS NOT NULL
                     GROUP BY MaThoMay
                ) dh ON dh.MaThoMay = nv.MaNV
                LEFT JOIN (
                    SELECT MaNV,
                           SUM(CASE WHEN SoTien > 0 AND MaDonHangCode LIKE 'MAY-%' THEN SoTien ELSE 0 END) AS MayTotal,
                           SUM(CASE WHEN SoTien > 0 AND (MaDonHangCode IS NULL OR MaDonHangCode NOT LIKE 'MAY-%') THEN SoTien ELSE 0 END) AS AffTotal,
                           SUM(CASE WHEN SoTien > 0 THEN 1 ELSE 0 END) AS TxCount
                      FROM LICH_SU_HOA_HONG
                     GROUP BY MaNV
                ) ls ON ls.MaNV = nv.MaNV
                LEFT JOIN (
                    SELECT MaNV,
                           SUM(CASE WHEN TrangThai IN ('Đã chuyển khoản', 'Mô phỏng hoàn tất') THEN SoTien ELSE 0 END) AS WithdrawnTotal
                      FROM YEU_CAU_RUT_TIEN
                     GROUP BY MaNV
                ) wd ON wd.MaNV = nv.MaNV
                WHERE nv.ViTri LIKE '%Thợ may%'
                   OR nv.TenTiemMay IS NOT NULL
                   OR nv.AffiliateCode IS NOT NULL
                   OR COALESCE(vhh.TongTichLuy, 0) > 0
                   OR COALESCE(dh.TailoringDoneCount, 0) > 0
                ORDER BY (COALESCE(ls.AffTotal, 0) + COALESCE(ls.MayTotal, 0)) DESC, nv.MaNV ASC
            ";
            $tailors = $this->db->query($tailorSql)->fetchAll(PDO::FETCH_ASSOC) ?: [];
            $financial['total_tailors'] = count($tailors);

            // 5. Top 5 mẫu vải bán chạy (tính từ đơn hoàn tất)
            $topSql = "
                SELECT
                    COALESCE(NULLIF(ct.MaVai, ''), 'VAI') AS MaVai,
                    ct.TenSP,
                    COUNT(DISTINCT ct.MaDon) AS SoDon,
                    ROUND(SUM(ct.SoMet), 1) AS TongMet,
                    ROUND(SUM(ct.ThanhTien), 0) AS DoanhThu
                FROM CT_DON_HANG_ONLINE ct
                INNER JOIN DON_HANG_ONLINE dh ON dh.MaDon = ct.MaDon
                WHERE dh.TrangThai IN ('da_giao', 'hoan_tat')
                  AND COALESCE(ct.LoaiHang, 'vai') = 'vai'
                GROUP BY COALESCE(NULLIF(ct.MaVai, ''), 'VAI'), ct.TenSP
                ORDER BY DoanhThu DESC, TongMet DESC
                LIMIT 5
            ";
            $topFabrics = $this->db->query($topSql)->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable $ignored) {}

        return [
            'financial'      => $financial,
            'tailors'        => $tailors,
            'top_fabrics'    => $topFabrics,
            'recent_refunds' => $recentRefunds,
            'carriers'       => $carriers,
        ];
    }

    private function detectIconAndBadge(string $tenSP, array $data): array
    {
        if (!empty($data['icon_class']) && !empty($data['badge_mau_class'])) {
            return [(string) $data['icon_class'], (string) $data['badge_mau_class']];
        }

        $lower = mb_strtolower($tenSP, 'UTF-8');
        if (strpos($lower, 'lụa') !== false || strpos($lower, 'silk') !== false) {
            return ['fa-solid fa-feather', 'bg-purple-50 border-purple-200 text-purple-700'];
        }
        if (strpos($lower, 'wool') !== false || strpos($lower, 'dạ') !== false || strpos($lower, 'tweed') !== false) {
            return ['fa-solid fa-layer-group', 'bg-stone-100 border-stone-200 text-stone-700'];
        }
        return ['fa-solid fa-rug', 'bg-amber-50 border-amber-200 text-amber-700'];
    }
}
