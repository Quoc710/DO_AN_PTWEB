<?php

namespace App\Modules\Tai_Khoan\Models;

use App\Core\Database;
use PDO;
use Exception;

class KhachHangModel
{
    private ?PDO $db = null;
    private static bool $affiliateLinkSchemaReady = false;

    private function getDb(): PDO
    {
        if ($this->db === null) {
            $this->db = Database::getConnection();
        }
        return $this->db;
    }

    /** Add the affiliate-to-employee link to databases created before this feature. */
    public function ensureAffiliateLinkSchema(): void
    {
        if (self::$affiliateLinkSchemaReady) return;
        $db = $this->getDb();
        $columns = $db->query("SHOW COLUMNS FROM KHACH_HANG LIKE 'MaNV'")->fetchAll();
        if (!$columns) {
            $db->exec('ALTER TABLE KHACH_HANG ADD COLUMN MaNV INT NULL');
        }
        $indexes = $db->query("SHOW INDEX FROM KHACH_HANG WHERE Column_name = 'MaNV' AND Non_unique = 0")->fetchAll();
        if (!$indexes) {
            $db->exec('ALTER TABLE KHACH_HANG ADD UNIQUE KEY UQ_KHACH_HANG_MaNV (MaNV)');
        }
        $constraints = $db->query("SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'KHACH_HANG' AND COLUMN_NAME = 'MaNV' AND REFERENCED_TABLE_NAME = 'NHAN_VIEN'")->fetchAll();
        if (!$constraints) {
            $db->exec('ALTER TABLE KHACH_HANG ADD CONSTRAINT FK_KHACH_HANG_NHAN_VIEN FOREIGN KEY (MaNV) REFERENCES NHAN_VIEN(MaNV) ON DELETE SET NULL');
        }
        self::$affiliateLinkSchemaReady = true;
    }

    /** Ensure an approved affiliate owns a dedicated tailor profile and empty wallet. */
    public function ensureAffiliateEmployee(int $maKH): array
    {
        $this->ensureAffiliateLinkSchema();
        $db = $this->getDb();
        $startedTransaction = !$db->inTransaction();
        if ($startedTransaction) $db->beginTransaction();
        try {
            $stmt = $db->prepare("SELECT MaKH, TenKH, SDT, LoaiKhach, TrangThai, MaNV FROM KHACH_HANG WHERE MaKH = ? FOR UPDATE");
            $stmt->execute([$maKH]);
            $customer = $stmt->fetch();
            if (!$customer || strcasecmp((string)($customer['LoaiKhach'] ?? ''), 'Affiliate') !== 0 || !in_array($customer['TrangThai'] ?? '', ['Hoạt động', 'Đã kích hoạt'], true)) {
                throw new \RuntimeException('Không tìm thấy tài khoản thợ may đã được duyệt.');
            }

            if (!empty($customer['MaNV'])) {
                $employeeId = (int)$customer['MaNV'];
                $employee = $db->prepare('SELECT MaNV, AffiliateCode FROM NHAN_VIEN WHERE MaNV = ?');
                $employee->execute([$employeeId]);
                $profile = $employee->fetch();
                if (!$profile) throw new \RuntimeException('Hồ sơ thợ may được liên kết không tồn tại.');
                $db->prepare('INSERT IGNORE INTO VI_HOA_HONG (MaNV, SoTienHoaHong, TongTichLuy) VALUES (?, 0, 0)')->execute([$employeeId]);
                if ($startedTransaction) $db->commit();
                return ['MaNV' => $employeeId, 'AffiliateCode' => (string)($profile['AffiliateCode'] ?? '')];
            }

            $employee = $db->prepare("INSERT INTO NHAN_VIEN (TenNV, ViTri, SDT, TenTiemMay, CapBac) VALUES (?, 'Thợ may', ?, ?, 'Đối tác mới')");
            $employee->execute([$customer['TenKH'], $customer['SDT'], $customer['TenKH']]);
            $employeeId = (int)$db->lastInsertId();
            $db->prepare('INSERT INTO VI_HOA_HONG (MaNV, SoTienHoaHong, TongTichLuy) VALUES (?, 0, 0)')->execute([$employeeId]);
            $db->prepare('UPDATE KHACH_HANG SET MaNV = ? WHERE MaKH = ?')->execute([$employeeId, $maKH]);

            if ($startedTransaction) $db->commit();
            return ['MaNV' => $employeeId, 'AffiliateCode' => ''];
        } catch (\Throwable $error) {
            if ($startedTransaction && $db->inTransaction()) $db->rollBack();
            throw $error;
        }
    }

    public function createAffiliateCodeForAccount(int $maKH, string $requestedCode): string
    {
        $requestedCode = trim($requestedCode);
        if (!preg_match('/^[A-Za-z0-9][A-Za-z0-9_-]{1,28}[A-Za-z0-9]$/', $requestedCode)) {
            throw new \InvalidArgumentException('Mã phải dài 3–30 ký tự, chỉ gồm chữ không dấu, số, dấu gạch ngang hoặc gạch dưới; ký tự đầu và cuối phải là chữ hoặc số.');
        }

        $profile = $this->ensureAffiliateEmployee($maKH);
        if ($profile['AffiliateCode'] !== '') return $profile['AffiliateCode'];

        $db = $this->getDb();
        $startedTransaction = !$db->inTransaction();
        if ($startedTransaction) $db->beginTransaction();
        try {
            $stmt = $db->prepare("SELECT MaNV, LoaiKhach, TrangThai FROM KHACH_HANG WHERE MaKH = ? FOR UPDATE");
            $stmt->execute([$maKH]);
            $customer = $stmt->fetch();
            if (!$customer || strcasecmp((string)($customer['LoaiKhach'] ?? ''), 'Affiliate') !== 0 || !in_array($customer['TrangThai'] ?? '', ['Hoạt động', 'Đã kích hoạt'], true)) {
                throw new \RuntimeException('Tài khoản thợ may chưa được duyệt hoặc đang bị khóa.');
            }
            $employee = $db->prepare('SELECT AffiliateCode FROM NHAN_VIEN WHERE MaNV = ? FOR UPDATE');
            $employee->execute([(int)$customer['MaNV']]);
            $currentCode = trim((string)($employee->fetchColumn() ?: ''));
            if ($currentCode !== '') {
                if ($startedTransaction) $db->commit();
                return $currentCode;
            }
            $check = $db->prepare('SELECT MaNV FROM NHAN_VIEN WHERE AffiliateCode = ? LIMIT 1');
            $check->execute([$requestedCode]);
            if ($check->fetchColumn()) {
                throw new \InvalidArgumentException('Mã này đã có người sử dụng. Hãy chọn mã khác.');
            }
            $db->prepare('UPDATE NHAN_VIEN SET AffiliateCode = ? WHERE MaNV = ?')->execute([$requestedCode, (int)$customer['MaNV']]);
            if ($startedTransaction) $db->commit();
            return $requestedCode;
        } catch (\Throwable $error) {
            if ($startedTransaction && $db->inTransaction()) $db->rollBack();
            throw $error;
        }
    }

    public function findByEmail(string $email): ?array
    {
        $stmt = $this->getDb()->prepare(
            "SELECT * FROM KHACH_HANG WHERE Email = ? OR TenDangNhap = ? LIMIT 1"
        );
        $stmt->execute([$email, $email]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function existsByEmailOrUsername(string $email, string $username): bool
    {
        $stmt = $this->getDb()->prepare(
            "SELECT COUNT(*) AS total FROM KHACH_HANG WHERE Email = ? OR TenDangNhap = ?"
        );
        $stmt->execute([$email, $username]);
        $row = $stmt->fetch();
        return (int)($row['total'] ?? 0) > 0;
    }

    public function create(
        string $tenKH, 
        string $email, 
        string $tenDangNhap, 
        string $matKhauHash, 
        ?string $sdt = null,
        ?string $tokenKichHoat = null,
        ?string $hanKichHoat = null
    ): array {
        $db = $this->getDb();
        $trangThai = $tokenKichHoat ? 'Chưa kích hoạt' : 'Hoạt động';
        $stmt = $db->prepare(
            "INSERT INTO KHACH_HANG (TenKH, SDT, LoaiKhach, TongNo, Email, TenDangNhap, MatKhauHash, TrangThai, TokenKichHoat, HanKichHoat)
             VALUES (?, ?, 'Khách lẻ', 0, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->execute([$tenKH, $sdt, $email, $tenDangNhap, $matKhauHash, $trangThai, $tokenKichHoat, $hanKichHoat]);
        $maKH = (int)$db->lastInsertId();

        return [
            'MaKH' => $maKH,
            'TenKH' => $tenKH,
            'Email' => $email,
            'TenDangNhap' => $tenDangNhap,
            'LoaiKhach' => 'Khách lẻ',
            'TrangThai' => $trangThai,
        ];
    }

    public function findByActivationToken(string $token): ?array
    {
        $stmt = $this->getDb()->prepare("SELECT * FROM KHACH_HANG WHERE TokenKichHoat = ? LIMIT 1");
        $stmt->execute([$token]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function activateAccount(int $maKH): bool
    {
        $stmt = $this->getDb()->prepare("UPDATE KHACH_HANG SET TrangThai = 'Đã kích hoạt', TokenKichHoat = NULL, HanKichHoat = NULL WHERE MaKH = ?");
        return $stmt->execute([$maKH]);
    }

    public function updateActivationToken(int $maKH, string $tokenKichHoat, string $hanKichHoat): bool
    {
        $stmt = $this->getDb()->prepare("UPDATE KHACH_HANG SET TokenKichHoat = ?, HanKichHoat = ? WHERE MaKH = ?");
        return $stmt->execute([$tokenKichHoat, $hanKichHoat, $maKH]);
    }

    public function findById(int $maKH): ?array
    {
        $stmt = $this->getDb()->prepare("SELECT * FROM KHACH_HANG WHERE MaKH = ? LIMIT 1");
        $stmt->execute([$maKH]);
        $row = $stmt->fetch();
        return $row ?: null;
    }
}
