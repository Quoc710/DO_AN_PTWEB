<?php

namespace App\Modules\Tai_Khoan\Controllers;

use App\Core\Request;
use App\Core\Response;
use App\Modules\Tai_Khoan\Models\AffiliateRequestModel;
use App\Modules\Tai_Khoan\Models\KhachHangModel;
use App\Core\Database;
use App\Middleware\AuthMiddleware;

class AffiliateAdminController
{
    private AffiliateRequestModel $affModel;
    private KhachHangModel $khModel;

    public function __construct()
    {
        $this->affModel = new AffiliateRequestModel();
        $this->khModel  = new KhachHangModel();
    }

    /** GET /api/admin/affiliate-requests */
    public function listRequests(): void
    {
        $this->requireAdmin();
        $trangThai = $_GET['trangThai'] ?? 'Chờ duyệt';
        $list = $this->affModel->findAll($trangThai);
        Response::success($list, 'Danh sách đăng ký affiliate');
    }

    /** POST /api/admin/affiliate-requests/approve */
    public function approve(): void
    {
        $this->requireAdmin();
        $id = (int)($_GET['id'] ?? 0);
        if ($id <= 0) {
            Response::error('ID không hợp lệ.', 400);
            return;
        }

        $aff = $this->affModel->findById($id);
        if (!$aff) {
            Response::error('Không tìm thấy đăng ký.', 404);
            return;
        }
        if ($aff['TrangThai'] !== 'Chờ duyệt') {
            Response::error('Đăng ký này đã được xử lý rồi.', 400);
            return;
        }

        $db = Database::getConnection();
        $this->khModel->ensureAffiliateLinkSchema();
        try {
            $db->beginTransaction();
            $request = $db->prepare('SELECT TrangThai FROM DANG_KY_AFFILIATE WHERE MaDKAff = ? FOR UPDATE');
            $request->execute([$id]);
            if ($request->fetchColumn() !== 'Chờ duyệt') {
                throw new \RuntimeException('Đăng ký này đã được xử lý rồi.');
            }

            $stmt = $db->prepare(
                "INSERT INTO KHACH_HANG (TenKH, SDT, LoaiKhach, TongNo, Email, TenDangNhap, MatKhauHash, TrangThai)
                 VALUES (?, ?, 'Affiliate', 0, ?, ?, ?, 'Hoạt động')"
            );
            $stmt->execute([$aff['TenKH'], $aff['SDT'], $aff['Email'], $aff['TenDangNhap'], $aff['MatKhauHash']]);
            $maKH = (int)$db->lastInsertId();
            $employee = $this->khModel->ensureAffiliateEmployee($maKH);
            $updated = $db->prepare("UPDATE DANG_KY_AFFILIATE SET TrangThai = 'Đã duyệt' WHERE MaDKAff = ? AND TrangThai = 'Chờ duyệt'");
            $updated->execute([$id]);
            if ($updated->rowCount() !== 1) throw new \RuntimeException('Không cập nhật được trạng thái đăng ký.');
            $db->commit();
        } catch (\Throwable $error) {
            if ($db->inTransaction()) $db->rollBack();
            Response::error($error->getMessage(), 409);
            return;
        }

        // Gửi email thông báo chúc mừng tới Thợ May
        $mailResult = ['sent_real' => false];
        try {
            $mailService = new \App\Services\MailService();
            $mailResult = $mailService->sendAffiliateApprovedEmail($aff['Email'], $aff['TenKH']);
        } catch (\Throwable $e) {
            error_log('Lỗi gửi email duyệt affiliate: ' . $e->getMessage());
        }

        $message = !empty($mailResult['sent_real'])
            ? 'Đã duyệt tài khoản và gửi email thông báo cho thợ may.'
            : 'Đã duyệt và tạo tài khoản; email thông báo chưa gửi được, hãy kiểm tra cấu hình SMTP.';
        Response::success(['MaKH' => $maKH, 'MaNV' => $employee['MaNV'], 'emailSent' => !empty($mailResult['sent_real'])], $message);
    }

    /** POST /api/admin/affiliate-requests/reject */
    public function reject(): void
    {
        $this->requireAdmin();
        $id = (int)($_GET['id'] ?? 0);
        $body = Request::body();
        $ghiChu = $body['ghiChu'] ?? '';

        if ($id <= 0) {
            Response::error('ID không hợp lệ.', 400);
            return;
        }

        $aff = $this->affModel->findById($id);
        if (!$aff) {
            Response::error('Không tìm thấy đăng ký.', 404);
            return;
        }

        $this->affModel->reject($id, $ghiChu);

        // Gửi email thông báo từ chối
        $mailResult = ['sent_real' => false];
        try {
            $mailService = new \App\Services\MailService();
            $mailResult = $mailService->sendAffiliateRejectedEmail($aff['Email'], $aff['TenKH'], (string)$ghiChu);
        } catch (\Throwable $e) {
            error_log('Lỗi gửi email từ chối affiliate: ' . $e->getMessage());
        }

        Response::success(
            ['emailSent' => !empty($mailResult['sent_real'])],
            !empty($mailResult['sent_real'])
                ? 'Đã từ chối đơn đăng ký và gửi email thông báo.'
                : 'Đã từ chối đơn đăng ký; email thông báo chưa gửi được, hãy kiểm tra cấu hình SMTP.'
        );
    }

    /** GET /api/admin/affiliate-partners — Danh sách & quản lý hoạt động toàn bộ Đối tác Thợ may */
    public function listPartners(): void
    {
        $this->requireAdmin();
        $db = Database::getConnection();
        $this->khModel->ensureAffiliateLinkSchema();

        try {
            $sql = "
                SELECT nv.MaNV, nv.TenNV, nv.TenTiemMay, nv.SDT, nv.AffiliateCode,
                       COALESCE(NULLIF(TRIM(nv.CapBac), ''), 'Thợ may đối tác') AS CapBac,
                       nv.NganHang, nv.SoTaiKhoan, nv.TenChuTaiKhoan,
                       kh.MaKH, kh.Email,
                       COALESCE(NULLIF(TRIM(kh.TrangThai), ''), 'Hoạt động') AS TrangThaiTaiKhoan,
                       COALESCE(v.SoTienHoaHong, 0) AS CurrentBalance,
                       COALESCE(lb.ApprovedLookbooks, 0) AS ApprovedLookbooks,
                       COALESCE(lb.PendingLookbooks, 0) AS PendingLookbooks,
                       COALESCE(ord.CompletedTailoringOrders, 0) AS CompletedTailoringOrders,
                       COALESCE(ord.ActiveTailoringOrders, 0) AS ActiveTailoringOrders,
                       COALESCE(comm.AffiliateCommissionTotal, 0) AS AffiliateCommissionTotal,
                       COALESCE(comm.TailoringFeeTotal, 0) AS TailoringFeeTotal,
                       COALESCE(wd.TotalWithdrawn, 0) AS TotalWithdrawn,
                       COALESCE(wd.PendingWithdrawals, 0) AS PendingWithdrawals
                  FROM NHAN_VIEN nv
                  LEFT JOIN KHACH_HANG kh ON kh.MaNV = nv.MaNV
                  LEFT JOIN VI_HOA_HONG v ON v.MaNV = nv.MaNV
                  LEFT JOIN (
                      SELECT nvlb.MaNV,
                             SUM(CASE WHEN l.TrangThaiDuyet = 'Đã duyệt' OR l.TrangThaiDuyet IS NULL OR l.TrangThaiDuyet = '' THEN 1 ELSE 0 END) AS ApprovedLookbooks,
                             SUM(CASE WHEN l.TrangThaiDuyet = 'Chờ duyệt' THEN 1 ELSE 0 END) AS PendingLookbooks
                        FROM NHANVIEN_LOOKBOOK nvlb
                        JOIN LOOKBOOK l ON l.MaLookBook = nvlb.MaLookBook
                       GROUP BY nvlb.MaNV
                  ) lb ON lb.MaNV = nv.MaNV
                  LEFT JOIN (
                      SELECT MaThoMay,
                             SUM(CASE WHEN TrangThai IN ('da_giao', 'hoan_tat') THEN 1 ELSE 0 END) AS CompletedTailoringOrders,
                             SUM(CASE WHEN TrangThai IN ('da_thanh_toan', 'dang_xu_ly', 'da_may_xong', 'dang_dong_goi', 'da_van_chuyen', 'dang_giao', 'cho_khach_xac_nhan') THEN 1 ELSE 0 END) AS ActiveTailoringOrders
                        FROM DON_HANG_ONLINE
                       WHERE LoaiDon = 'dat_may' AND MaThoMay IS NOT NULL
                       GROUP BY MaThoMay
                  ) ord ON ord.MaThoMay = nv.MaNV
                  LEFT JOIN (
                      SELECT MaNV,
                             SUM(CASE WHEN SoTien > 0 AND MaDonHangCode NOT LIKE 'MAY-%' THEN SoTien ELSE 0 END) AS AffiliateCommissionTotal,
                             SUM(CASE WHEN SoTien > 0 AND MaDonHangCode LIKE 'MAY-%' THEN SoTien ELSE 0 END) AS TailoringFeeTotal
                        FROM LICH_SU_HOA_HONG
                       GROUP BY MaNV
                  ) comm ON comm.MaNV = nv.MaNV
                  LEFT JOIN (
                      SELECT MaNV,
                             SUM(CASE WHEN TrangThai IN ('Đã chuyển khoản', 'Mô phỏng hoàn tất') THEN SoTien ELSE 0 END) AS TotalWithdrawn,
                             SUM(CASE WHEN TrangThai IN ('Chờ duyệt', 'Chờ chuyển khoản') THEN 1 ELSE 0 END) AS PendingWithdrawals
                        FROM YEU_CAU_RUT_TIEN
                       GROUP BY MaNV
                  ) wd ON wd.MaNV = nv.MaNV
                 WHERE nv.ViTri LIKE '%Thợ may%'
                    OR nv.TenTiemMay IS NOT NULL
                    OR (nv.AffiliateCode IS NOT NULL AND nv.AffiliateCode <> '')
                    OR kh.LoaiKhach = 'Affiliate'
                 ORDER BY CASE WHEN COALESCE(kh.TrangThai, 'Hoạt động') IN ('Hoạt động', 'Đã kích hoạt') THEN 0 ELSE 1 END,
                          (COALESCE(comm.AffiliateCommissionTotal, 0) + COALESCE(comm.TailoringFeeTotal, 0)) DESC,
                          nv.MaNV DESC
            ";
            $partners = $db->query($sql)->fetchAll(\PDO::FETCH_ASSOC) ?: [];
            foreach ($partners as &$p) {
                $p['MaNV'] = (int) $p['MaNV'];
                $p['MaKH'] = !empty($p['MaKH']) ? (int) $p['MaKH'] : null;
                $p['CurrentBalance'] = (float) ($p['CurrentBalance'] ?? 0);
                $p['AffiliateCommissionTotal'] = (float) ($p['AffiliateCommissionTotal'] ?? 0);
                $p['TailoringFeeTotal'] = (float) ($p['TailoringFeeTotal'] ?? 0);
                $p['TotalWithdrawn'] = (float) ($p['TotalWithdrawn'] ?? 0);
                $p['ApprovedLookbooks'] = (int) ($p['ApprovedLookbooks'] ?? 0);
                $p['PendingLookbooks'] = (int) ($p['PendingLookbooks'] ?? 0);
                $p['CompletedTailoringOrders'] = (int) ($p['CompletedTailoringOrders'] ?? 0);
                $p['ActiveTailoringOrders'] = (int) ($p['ActiveTailoringOrders'] ?? 0);
                $p['PendingWithdrawals'] = (int) ($p['PendingWithdrawals'] ?? 0);
                $st = (string) ($p['TrangThaiTaiKhoan'] ?? 'Hoạt động');
                $p['IsActive'] = in_array($st, ['Hoạt động', 'Đã kích hoạt'], true);
            }
            unset($p);

            Response::success($partners, 'Danh sách hoạt động đối tác thợ may');
        } catch (\Throwable $e) {
            Response::error('Không tải được danh sách thợ may: ' . $e->getMessage(), 500);
        }
    }

    /** POST /api/admin/affiliate-partners/{id}/toggle-status — Tạm khóa / Mở khóa hoạt động Thợ may */
    public function togglePartnerStatus(string $id): void
    {
        $this->requireAdmin();
        $maNV = (int) $id;
        if ($maNV <= 0) {
            Response::error('Mã đối tác thợ may không hợp lệ.', 400);
            return;
        }

        $db = Database::getConnection();
        $this->khModel->ensureAffiliateLinkSchema();
        $stmt = $db->prepare('SELECT MaKH, TenKH, TrangThai FROM KHACH_HANG WHERE MaNV = ? LIMIT 1');
        $stmt->execute([$maNV]);
        $kh = $stmt->fetch(\PDO::FETCH_ASSOC);
        if (!$kh) {
            Response::error('Hồ sơ thợ may này là dữ liệu mẫu chưa gắn tài khoản đăng nhập (KHACH_HANG) nên không thể khóa/mở.', 422);
            return;
        }

        $cur = (string) ($kh['TrangThai'] ?? 'Hoạt động');
        $isActive = in_array($cur, ['Hoạt động', 'Đã kích hoạt'], true);
        $nextStatus = $isActive ? 'Tạm khóa' : 'Hoạt động';

        $db->prepare('UPDATE KHACH_HANG SET TrangThai = ? WHERE MaKH = ?')
            ->execute([$nextStatus, (int) $kh['MaKH']]);

        Response::success([
            'MaNV' => $maNV,
            'MaKH' => (int) $kh['MaKH'],
            'TrangThaiTaiKhoan' => $nextStatus,
            'IsActive' => !$isActive,
        ], $isActive
            ? ('Đã tạm khóa tài khoản thợ may ' . $kh['TenKH'] . '.')
            : ('Đã mở khóa hoạt động cho thợ may ' . $kh['TenKH'] . '.'));
    }

    /** POST /api/admin/affiliate-partners/{id}/update-level — Cập nhật cấp bậc đối tác Thợ may */
    public function updatePartnerLevel(string $id): void
    {
        $this->requireAdmin();
        $maNV = (int) $id;
        $body = Request::body();
        $capBac = trim((string) ($body['capBac'] ?? ''));
        $allowed = ['Đối tác mới', 'Thợ may đối tác', 'Đối tác Đồng', 'Đối tác Bạc', 'Đối tác Vàng', 'Đối tác Kim Cương'];
        if ($maNV <= 0 || !in_array($capBac, $allowed, true)) {
            Response::error('Thông tin cấp bậc đối tác không hợp lệ.', 422);
            return;
        }

        $db = Database::getConnection();
        $stmt = $db->prepare('UPDATE NHAN_VIEN SET CapBac = ? WHERE MaNV = ?');
        $stmt->execute([$capBac, $maNV]);

        Response::success(['MaNV' => $maNV, 'CapBac' => $capBac], 'Đã cập nhật cấp bậc thành "' . $capBac . '".');
    }

    private function requireAdmin(): void
    {
        $user = AuthMiddleware::checkRole('admin');
        $roles = array_column($user['roles'] ?? [], 'TenVaiTro');
        $isAdmin = strtolower((string)($user['LoaiTK'] ?? '')) === 'admin'
            || in_array('Admin', $roles, true)
            || in_array('Super Admin', $roles, true);
        if (!$isAdmin) {
            Response::error('Bạn không có quyền quản trị yêu cầu thợ may.', 403);
        }
    }
}
