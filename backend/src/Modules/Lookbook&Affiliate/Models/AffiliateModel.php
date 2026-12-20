<?php
namespace App\Modules\LookbookAffiliate\Models;

use PDO;

class AffiliateModel {
    private $db;
    private static bool $payoutProfileSchemaReady = false;

    public function __construct() {
        $this->db = \Database::getConnection();
        $this->ensureOrderCommissionIndex();
        $this->ensurePayoutProfileSchema();
    }

    private function ensurePayoutProfileSchema(): void
    {
        if (self::$payoutProfileSchemaReady) return;
        $column = $this->db->query("SHOW COLUMNS FROM NHAN_VIEN LIKE 'TenChuTaiKhoan'")->fetch();
        if (!$column) {
            $this->db->exec('ALTER TABLE NHAN_VIEN ADD COLUMN TenChuTaiKhoan VARCHAR(150) NULL');
        }
        $requestColumns = [
            'NganHangNhan' => 'VARCHAR(100) NULL',
            'SoTaiKhoanNhan' => 'VARCHAR(50) NULL',
            'TenChuTaiKhoanNhan' => 'VARCHAR(150) NULL',
        ];
        foreach ($requestColumns as $name => $definition) {
            $stmt = $this->db->query("SHOW COLUMNS FROM YEU_CAU_RUT_TIEN LIKE " . $this->db->quote($name));
            if (!$stmt->fetch()) $this->db->exec("ALTER TABLE YEU_CAU_RUT_TIEN ADD COLUMN {$name} {$definition}");
        }
        self::$payoutProfileSchemaReady = true;
    }

    public function updateTailorBankDetails(int $maNV, string $bankName, string $accountNumber, string $accountHolder): void
    {
        if ($maNV <= 0) throw new \InvalidArgumentException('Hồ sơ thợ may không hợp lệ.');
        $stmt = $this->db->prepare('UPDATE NHAN_VIEN SET NganHang = :bank, SoTaiKhoan = :account, TenChuTaiKhoan = :holder WHERE MaNV = :employee');
        $stmt->execute([
            ':bank' => $bankName,
            ':account' => $accountNumber,
            ':holder' => $accountHolder,
            ':employee' => $maNV,
        ]);
        if ($stmt->rowCount() !== 1) {
            $exists = $this->db->prepare('SELECT 1 FROM NHAN_VIEN WHERE MaNV = ?');
            $exists->execute([$maNV]);
            if (!$exists->fetchColumn()) throw new \RuntimeException('Không tìm thấy hồ sơ thợ may để lưu tài khoản nhận tiền.');
        }
    }

    // Lấy thông tin thợ may & ví hoa hồng (gồm số tiền đang giữ chỗ chờ duyệt và số dư khả dụng thực tế)
    public function getTailorProfile($maNV = 1) {
        $sql = "SELECT nv.*,
                       COALESCE(vhh.SoTienHoaHong, 0) AS SoTienHoaHong,
                       COALESCE(vhh.TongTichLuy, 0) AS TongTichLuy,
                       COALESCE((SELECT SUM(yc.SoTien) FROM YEU_CAU_RUT_TIEN yc WHERE yc.MaNV = nv.MaNV AND yc.TrangThai IN ('Chờ duyệt', 'Chờ chuyển khoản')), 0) AS TienDangChoRut,
                       GREATEST(0, COALESCE(vhh.SoTienHoaHong, 0) - COALESCE((SELECT SUM(yc.SoTien) FROM YEU_CAU_RUT_TIEN yc WHERE yc.MaNV = nv.MaNV AND yc.TrangThai IN ('Chờ duyệt', 'Chờ chuyển khoản')), 0)) AS SoDuKhaDung,
                       (SELECT COUNT(*) FROM LICH_SU_HOA_HONG ls WHERE ls.MaNV = nv.MaNV AND ls.SoTien > 0) AS SoDonHangAffiliate
                FROM NHAN_VIEN nv
                LEFT JOIN VI_HOA_HONG vhh ON nv.MaNV = vhh.MaNV
                WHERE nv.MaNV = :maNV";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':maNV' => $maNV]);
        return $stmt->fetch() ?: null;
    }

    // Lấy danh sách mẫu vải kèm mã link Affiliate cá nhân
    public function getFabricsForAffiliate($affiliateCode = '') {
        $sql = "SELECT bt.MaBienThe, COALESCE(bt.MaVaiCode, CONCAT('#', bt.MaSKU)) AS MaVaiCode, bt.MauSac, bt.ChatLieuSize, COALESCE(bt.HinhAnh, bt.HinhAnhMacro) AS HinhAnh,
                       sp.TenSP, sp.NhomSP,
                       bg.DonGia, bg.TyLeHoaHong,
                       ROUND(bg.DonGia * (bg.TyLeHoaHong / 100), 0) AS HoaHongNhanMoiMet
                FROM BIEN_THE_SP bt
                JOIN SAN_PHAM sp ON bt.MaSP = sp.MaSP
                JOIN BANG_GIA bg ON bt.MaBienThe = bg.MaBienThe AND bg.LoaiKhach IN ('Khách lẻ', 'Bán lẻ Web')
                ORDER BY bt.MaBienThe ASC";
        $stmt = $this->db->query($sql);
        $fabrics = $stmt->fetchAll();

        foreach ($fabrics as &$fb) {
            $codeClean = str_replace('#', '', $fb['MaVaiCode']);
            $fb['AffiliateLink'] = "index.php?module=lookbook&tab=lookbook&fabric=" . urlencode($codeClean) . "&ref=" . urlencode($affiliateCode);
            $fb['AffiliateFullUrl'] = "http://" . ($_SERVER['HTTP_HOST'] ?? 'localhost') . "/index.php?module=lookbook&tab=lookbook&fabric=" . urlencode($codeClean) . "&ref=" . urlencode($affiliateCode);
        }
        return $fabrics;
    }

    // Cộng hoa hồng và ghi lịch sử trong cùng một giao dịch.
    public function awardCommission($refCode, $maVaiCode, $soMet = 2.4, $donGia = 185000) {
        $refCode = trim((string) $refCode);
        $soMet = (float) $soMet;
        $donGia = (float) $donGia;
        if ($refCode === '' || $soMet <= 0 || $donGia <= 0) {
            throw new \InvalidArgumentException('Mã giới thiệu, số mét và đơn giá phải hợp lệ.');
        }

        $tongTien = round($soMet * $donGia, 2);
        $hoaHong = round($tongTien * 0.05, 2);
        $orderCode = '#ORD-' . strtoupper(bin2hex(random_bytes(5)));
        $tailor = $this->creditCommission($refCode, $orderCode, $hoaHong, 'Hoa hồng 5% đơn mua vải ' . $maVaiCode . ' (' . $soMet . 'm)');

        return ['success' => true, 'orderCode' => $orderCode, 'tongTien' => $tongTien, 'hoaHong' => $hoaHong, 'tailor' => $tailor];
    }

    /** Ghi hoa hồng cho đơn checkout thật; mã đơn dùng để chống cộng trùng khi webhook chạy lại. */
    public function awardOrderCommission(string $refCode, string $orderCode, float $commission): array {
        $refCode = trim($refCode);
        $orderCode = strtoupper(trim($orderCode));
        if ($refCode === '' || $orderCode === '' || $commission <= 0) {
            throw new \InvalidArgumentException('Mã giới thiệu, mã đơn và tiền hoa hồng phải hợp lệ.');
        }

        $tailor = $this->creditCommission(
            $refCode,
            $orderCode,
            round($commission, 2),
            'Hoa hồng 5% đơn hàng ' . $orderCode
        );
        return ['success' => true, 'orderCode' => $orderCode, 'hoaHong' => round($commission, 2), 'tailor' => $tailor];
    }

    /** Ghi hoa hồng 5% tiền vải trực tiếp theo MaNV (cho đơn đặt may từ mẫu thiết kế của thợ may). */
    public function awardOrderCommissionByEmployee(int $maNV, string $orderCode, float $commission): array {
        $orderCode = strtoupper(trim($orderCode));
        $commission = round($commission, 2);
        if ($maNV <= 0 || $orderCode === '' || $commission <= 0) {
            throw new \InvalidArgumentException('Thông tin cộng hoa hồng theo thợ may không hợp lệ.');
        }
        $tailor = $this->creditWalletByEmployee(
            $maNV,
            $orderCode,
            $commission,
            'Hoa hồng 5% tiền vải đơn ' . $orderCode
        );
        return ['success' => true, 'orderCode' => $orderCode, 'hoaHong' => $commission, 'tailor' => $tailor];
    }

    /** Ghi tiền công may thành phẩm vào ví Thợ may khi đơn đặt may hoàn tất (idempotent theo MAY-{MaDon}). */
    public function awardTailoringFee(int $maNV, string $orderCode, float $amount, string $description = ''): array {
        $orderCode = strtoupper(trim($orderCode));
        $amount = round($amount, 2);
        if ($maNV <= 0 || $orderCode === '' || $amount <= 0) {
            throw new \InvalidArgumentException('Thông tin cộng tiền công may không hợp lệ.');
        }
        $txCode = 'MAY-' . $orderCode;
        $desc = $description !== '' ? $description : ('Tiền công may thành phẩm đơn ' . $orderCode);
        $tailor = $this->creditWalletByEmployee($maNV, $txCode, $amount, $desc);
        return ['success' => true, 'orderCode' => $txCode, 'soTien' => $amount, 'tailor' => $tailor];
    }

    private function creditCommission(string $refCode, string $orderCode, float $commission, string $description): array {
        $stmt = $this->db->prepare('SELECT MaNV FROM NHAN_VIEN WHERE AffiliateCode = :code LIMIT 1');
        $stmt->execute([':code' => $refCode]);
        $maNV = (int) ($stmt->fetchColumn() ?: 0);
        if ($maNV <= 0) {
            throw new \RuntimeException('Không tìm thấy thợ may theo mã giới thiệu.');
        }
        return $this->creditWalletByEmployee($maNV, $orderCode, $commission, $description);
    }

    private function creditWalletByEmployee(int $maNV, string $txCode, float $amount, string $description): array {
        try {
            $this->db->beginTransaction();
            $stmt = $this->db->prepare('SELECT MaNV, TenNV, TenTiemMay, AffiliateCode FROM NHAN_VIEN WHERE MaNV = :id LIMIT 1 FOR UPDATE');
            $stmt->execute([':id' => $maNV]);
            $tailor = $stmt->fetch();
            if (!$tailor) {
                throw new \RuntimeException('Không tìm thấy hồ sơ thợ may #' . $maNV . '.');
            }

            $this->db->prepare(
                'INSERT INTO VI_HOA_HONG (MaNV, SoTienHoaHong, TongTichLuy) VALUES (:maNV, 0, 0) ON DUPLICATE KEY UPDATE MaNV = VALUES(MaNV)'
            )->execute([':maNV' => $tailor['MaNV']]);

            $existing = $this->db->prepare(
                'SELECT MaLS FROM LICH_SU_HOA_HONG WHERE MaNV = :employee AND MaDonHangCode = :orderCode LIMIT 1 FOR UPDATE'
            );
            $existing->execute([':employee' => $tailor['MaNV'], ':orderCode' => $txCode]);
            if ($existing->fetchColumn()) {
                $this->db->commit();
                return $tailor;
            }

            $wallet = $this->db->prepare(
                'UPDATE VI_HOA_HONG SET SoTienHoaHong = SoTienHoaHong + :commission, TongTichLuy = TongTichLuy + :total WHERE MaNV = :employee'
            );
            $wallet->execute([':commission' => $amount, ':total' => $amount, ':employee' => $tailor['MaNV']]);
            if ($wallet->rowCount() !== 1) {
                throw new \RuntimeException('Không cập nhật được số dư ví thợ may.');
            }
            $this->db->prepare(
                "INSERT INTO LICH_SU_HOA_HONG (MaNV, MaDonHangCode, LoaiGiaoDich, SoTien, TrangThai) VALUES (:employee, :orderCode, :type, :commission, 'Thành công')"
            )->execute([
                ':employee' => $tailor['MaNV'],
                ':orderCode' => $txCode,
                ':type' => mb_substr($description, 0, 150),
                ':commission' => $amount,
            ]);
            $this->db->commit();
        } catch (\Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $error;
        }

        return $tailor;
    }

    private function ensureOrderCommissionIndex(): void {
        try {
            $indexes = $this->db->query('SHOW INDEX FROM LICH_SU_HOA_HONG')->fetchAll(PDO::FETCH_ASSOC);
            foreach ($indexes as $index) {
                if (($index['Key_name'] ?? '') === 'uq_lshh_nv_order') {
                    return;
                }
            }

            $duplicate = $this->db->query(
                'SELECT 1 FROM LICH_SU_HOA_HONG WHERE MaDonHangCode IS NOT NULL GROUP BY MaNV, MaDonHangCode HAVING COUNT(*) > 1 LIMIT 1'
            )->fetchColumn();
            if ($duplicate) {
                error_log('Bỏ qua unique index hoa hồng do lịch sử cũ có mã đơn trùng.');
                return;
            }
            $this->db->exec('CREATE UNIQUE INDEX uq_lshh_nv_order ON LICH_SU_HOA_HONG (MaNV, MaDonHangCode)');
        } catch (\Throwable $error) {
            // Kiểm tra trùng trong transaction vẫn bảo vệ luồng nếu DB không cho phép tạo index.
            error_log('Không tạo được unique index hoa hồng: ' . $error->getMessage());
        }
    }
    // Danh sách đơn hàng qua link Affiliate của thợ may
    /**
     * Gộp các dòng cộng tiền cùng 1 mã đơn hàng (VD: AUR8S2UP7 + MAY-AUR8S2UP7)
     * thành 1 dòng duy nhất kèm phân tích rõ Công may + Hoa hồng 5% vải.
     */
    private function groupWalletTransactions(array $rows, int $limit = 15): array
    {
        $grouped = [];
        $orderMap = [];

        foreach ($rows as $row) {
            $amount = (float) ($row['SoTien'] ?? 0);
            $rawCode = trim((string) ($row['MaDonHangCode'] ?? ''));
            $loai = trim((string) ($row['LoaiGiaoDich'] ?? ''));

            if ($amount > 0 && $rawCode !== '') {
                $clean = strtoupper(ltrim($rawCode, '#'));
                $isLabor = str_starts_with($clean, 'MAY-')
                    || str_contains(mb_strtolower($loai, 'UTF-8'), 'công may');
                $baseCode = preg_replace('/^MAY-/i', '', $clean) ?? $clean;
                $groupKey = 'order:' . $baseCode;

                if (!isset($orderMap[$groupKey])) {
                    $idx = count($grouped);
                    $orderMap[$groupKey] = $idx;
                    $grouped[$idx] = [
                        'MaLS'          => (int) ($row['MaLS'] ?? 0),
                        'MaDonHangCode' => '#' . $baseCode,
                        'BaseOrderCode' => $baseCode,
                        'LoaiGiaoDich'  => $loai,
                        'SoTien'        => 0.0,
                        'CongMay'       => 0.0,
                        'HoaHong'       => 0.0,
                        'TrangThai'     => (string) ($row['TrangThai'] ?? 'Thành công'),
                        'NgayTao'       => (string) ($row['NgayTao'] ?? ''),
                        'IsWithdrawal'  => false,
                    ];
                }

                $idx = $orderMap[$groupKey];
                $grouped[$idx]['SoTien'] = round($grouped[$idx]['SoTien'] + $amount, 2);
                if ($isLabor) {
                    $grouped[$idx]['CongMay'] = round($grouped[$idx]['CongMay'] + $amount, 2);
                } else {
                    $grouped[$idx]['HoaHong'] = round($grouped[$idx]['HoaHong'] + $amount, 2);
                }
                if (!empty($row['NgayTao']) && (string) $row['NgayTao'] > (string) $grouped[$idx]['NgayTao']) {
                    $grouped[$idx]['NgayTao'] = (string) $row['NgayTao'];
                }
            } else {
                $grouped[] = [
                    'MaLS'          => (int) ($row['MaLS'] ?? 0),
                    'MaDonHangCode' => $rawCode !== '' ? $rawCode : ('#TX-' . (int) ($row['MaLS'] ?? 0)),
                    'BaseOrderCode' => $rawCode,
                    'LoaiGiaoDich'  => $loai !== '' ? $loai : 'Rút tiền khỏi ví',
                    'SoTien'        => round($amount, 2),
                    'CongMay'       => 0.0,
                    'HoaHong'       => 0.0,
                    'TrangThai'     => (string) ($row['TrangThai'] ?? 'Thành công'),
                    'NgayTao'       => (string) ($row['NgayTao'] ?? ''),
                    'IsWithdrawal'  => $amount < 0,
                ];
            }
        }

        foreach ($grouped as &$item) {
            if (!$item['IsWithdrawal'] && !empty($item['BaseOrderCode'])) {
                if ($item['CongMay'] > 0 && $item['HoaHong'] > 0) {
                    $item['LoaiGiaoDich'] = 'Thu nhập đơn đặt may #' . $item['BaseOrderCode'];
                } elseif ($item['CongMay'] > 0) {
                    $item['LoaiGiaoDich'] = 'Tiền công may đơn #' . $item['BaseOrderCode'];
                } elseif ($item['HoaHong'] > 0) {
                    $item['LoaiGiaoDich'] = 'Hoa hồng 5% đơn #' . $item['BaseOrderCode'];
                }
            }
        }
        unset($item);

        return array_slice($grouped, 0, $limit);
    }

    public function getAffiliateOrders($maNV = 1) {
        $sql = "SELECT * FROM LICH_SU_HOA_HONG WHERE MaNV = :maNV AND SoTien > 0 ORDER BY MaLS DESC LIMIT 60";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':maNV' => $maNV]);
        return $this->groupWalletTransactions($stmt->fetchAll() ?: [], 20);
    }

    // Biến động số dư ví hoa hồng của thợ may (đã gộp Công may + Hoa hồng theo từng mã đơn)
    public function getRecentTransactions($maNV = 1) {
        $sql = "SELECT * FROM LICH_SU_HOA_HONG WHERE MaNV = :maNV ORDER BY MaLS DESC LIMIT 60";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':maNV' => $maNV]);
        return $this->groupWalletTransactions($stmt->fetchAll() ?: [], 15);
    }

    // Các yêu cầu rút tiền gần đây của thợ may (Chờ duyệt / Chờ chuyển khoản / Đã chuyển khoản / Từ chối)
    public function getTailorWithdrawals(int $maNV): array {
        if ($maNV <= 0) return [];
        $sql = "SELECT MaYeuCau, SoTien, HinhThuc, TrangThai, MaGiaoDich, LyDoTuChoi, NgayTao, NgayHoanTat
                  FROM YEU_CAU_RUT_TIEN
                 WHERE MaNV = :maNV
                 ORDER BY MaYeuCau DESC
                 LIMIT 8";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':maNV' => $maNV]);
        return $stmt->fetchAll() ?: [];
    }

    // Thợ may gửi yêu cầu rút tiền (hạn mức tối thiểu > 100.000₫)
    public function createWithdrawalRequest($maNV, $soTien, $hinhThuc, $thongTinNhan) {
        $soTien = round((float) $soTien, 0);
        if ($soTien <= 100000) {
            return ['success' => false, 'message' => 'Số tiền rút mỗi lần phải lớn hơn 100.000₫.'];
        }
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare('SELECT SoTienHoaHong FROM VI_HOA_HONG WHERE MaNV = :maNV FOR UPDATE');
            $stmt->execute([':maNV' => $maNV]);
            $wallet = $stmt->fetch();
            $reserved = $this->db->prepare("SELECT COALESCE(SUM(SoTien), 0) FROM YEU_CAU_RUT_TIEN WHERE MaNV = :maNV AND TrangThai IN ('Chờ duyệt', 'Chờ chuyển khoản')");
            $reserved->execute([':maNV' => $maNV]);
            $reservedAmt = (float) $reserved->fetchColumn();
            $walletBal = (float) ($wallet['SoTienHoaHong'] ?? 0);
            $available = max(0.0, round($walletBal - $reservedAmt, 2));
            if (!$wallet || $available + 0.01 < $soTien) {
                $this->db->rollBack();
                $detail = $reservedAmt > 0
                    ? ' (Tổng ví: ' . number_format($walletBal, 0, ',', '.') . '₫, đang giữ chỗ cho lệnh chờ duyệt: ' . number_format($reservedAmt, 0, ',', '.') . '₫, khả dụng: ' . number_format($available, 0, ',', '.') . '₫).'
                    : ' (Số dư khả dụng hiện tại: ' . number_format($available, 0, ',', '.') . '₫).';
                return ['success' => false, 'message' => 'Số dư khả dụng không đủ' . $detail];
            }

            $recipientStmt = $this->db->prepare('SELECT NganHang, SoTaiKhoan, TenChuTaiKhoan FROM NHAN_VIEN WHERE MaNV = :maNV');
            $recipientStmt->execute([':maNV' => $maNV]);
            $recipient = $recipientStmt->fetch() ?: [];

            $sql = "INSERT INTO YEU_CAU_RUT_TIEN (MaNV, SoTien, HinhThuc, ThongTinNhan, TrangThai, NganHangNhan, SoTaiKhoanNhan, TenChuTaiKhoanNhan)
                    VALUES (:maNV, :soTien, :hinhThuc, :thongTinNhan, 'Chờ duyệt', :bank, :account, :holder)";
            $this->db->prepare($sql)->execute([
                ':maNV' => $maNV,
                ':soTien' => $soTien,
                ':hinhThuc' => $hinhThuc,
                ':thongTinNhan' => $thongTinNhan,
                ':bank' => $recipient['NganHang'] ?? null,
                ':account' => $recipient['SoTaiKhoan'] ?? null,
                ':holder' => $recipient['TenChuTaiKhoan'] ?? null,
            ]);
            $this->db->commit();
            return ['success' => true, 'message' => 'Đã gửi yêu cầu rút tiền. Số tiền đã được giữ chỗ trong lúc Admin xử lý.'];
        } catch (\Throwable $error) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $error;
        }
    }

    // Lấy danh sách yêu cầu rút tiền chờ duyệt (cho Admin)
    public function getPendingWithdrawals() {
        $sql = "SELECT yc.*, nv.TenNV, nv.TenTiemMay, nv.SDT, nv.SoTaiKhoan, nv.NganHang, vhh.SoTienHoaHong
                FROM YEU_CAU_RUT_TIEN yc
                JOIN NHAN_VIEN nv ON yc.MaNV = nv.MaNV
                LEFT JOIN VI_HOA_HONG vhh ON nv.MaNV = vhh.MaNV
                WHERE yc.TrangThai = 'Chờ duyệt'
                ORDER BY yc.MaYeuCau DESC";
        $stmt = $this->db->query($sql);
        return $stmt->fetchAll();
    }

    // Admin duyệt lệnh rút tiền (trừ tiền khỏi ví thật)
    public function approveWithdrawal($maYeuCau) {
        $stmt = $this->db->prepare("SELECT * FROM YEU_CAU_RUT_TIEN WHERE MaYeuCau = :id");
        $stmt->execute([':id' => $maYeuCau]);
        $yc = $stmt->fetch();

        if (!$yc || $yc['TrangThai'] !== 'Chờ duyệt') {
            return false;
        }

        // Cập nhật trạng thái
        $this->db->prepare("UPDATE YEU_CAU_RUT_TIEN SET TrangThai = 'Đã chuyển khoản' WHERE MaYeuCau = :id")
                 ->execute([':id' => $maYeuCau]);

        // Trừ tiền khỏi ví
        $this->db->prepare("UPDATE VI_HOA_HONG SET SoTienHoaHong = SoTienHoaHong - :soTien WHERE MaNV = :maNV")
                 ->execute([':soTien' => $yc['SoTien'], ':maNV' => $yc['MaNV']]);

        // Thêm vào lịch sử giao dịch
        $loaiGD = ($yc['HinhThuc'] === 'MuaVaiAura') ? 'Đổi voucher mua vải (+10%)' : 'Rút tiền về tài khoản ngân hàng';
        $this->db->prepare("INSERT INTO LICH_SU_HOA_HONG (MaNV, MaDonHangCode, LoaiGiaoDich, SoTien, TrangThai) 
                            VALUES (:maNV, CONCAT('#WD-', :id), :loaiGD, :soTienAm, 'Thành công')")
                 ->execute([
                     ':maNV' => $yc['MaNV'],
                     ':id' => $yc['MaYeuCau'],
                     ':loaiGD' => $loaiGD,
                     ':soTienAm' => -1 * $yc['SoTien']
                 ]);

        return true;
    }

    public function rejectWithdrawal($maYeuCau) {
        $stmt = $this->db->prepare("UPDATE YEU_CAU_RUT_TIEN SET TrangThai = 'Từ chối' WHERE MaYeuCau = :id");
        return $stmt->execute([':id' => $maYeuCau]);
    }
}

