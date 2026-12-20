<?php

namespace App\Modules\Tai_Khoan\Models;

use App\Core\Database;
use PDO;

class AffiliateRequestModel
{
    private ?PDO $db = null;
    private static bool $schemaChecked = false;

    private function getDb(): PDO
    {
        if ($this->db === null) {
            $this->db = Database::getConnection();
        }
        if (!self::$schemaChecked) {
            self::$schemaChecked = true;
            $this->ensureVerificationSchema($this->db);
        }
        return $this->db;
    }

    /** Tự bổ sung cột TokenKichHoat & HanKichHoat cho bảng DANG_KY_AFFILIATE để xác thực email trước khi chờ Admin duyệt. */
    private function ensureVerificationSchema(PDO $db): void
    {
        try {
            $cols = $db->query('SHOW COLUMNS FROM DANG_KY_AFFILIATE')->fetchAll(PDO::FETCH_COLUMN) ?: [];
            if (!in_array('TokenKichHoat', $cols, true)) {
                $db->exec('ALTER TABLE DANG_KY_AFFILIATE ADD COLUMN TokenKichHoat VARCHAR(255) NULL');
            }
            if (!in_array('HanKichHoat', $cols, true)) {
                $db->exec('ALTER TABLE DANG_KY_AFFILIATE ADD COLUMN HanKichHoat DATETIME NULL');
            }
        } catch (\Throwable $ignored) {}
    }

    public function existsByEmailOrUsername(string $email, string $username): bool
    {
        $stmt = $this->getDb()->prepare(
            "SELECT COUNT(*) AS total FROM DANG_KY_AFFILIATE WHERE Email = ? OR TenDangNhap = ?"
        );
        $stmt->execute([$email, $username]);
        $row = $stmt->fetch();
        return (int)($row['total'] ?? 0) > 0;
    }

    public function findByEmail(string $email): ?array
    {
        $stmt = $this->getDb()->prepare("SELECT * FROM DANG_KY_AFFILIATE WHERE Email = ? OR TenDangNhap = ? LIMIT 1");
        $stmt->execute([$email, $email]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findByActivationToken(string $token): ?array
    {
        $stmt = $this->getDb()->prepare("SELECT * FROM DANG_KY_AFFILIATE WHERE TokenKichHoat = ? LIMIT 1");
        $stmt->execute([$token]);
        $row = $stmt->fetch();
        return $row ?: null;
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
        $trangThai = ($tokenKichHoat !== null && $tokenKichHoat !== '') ? 'Chờ xác thực email' : 'Chờ duyệt';
        $stmt = $db->prepare(
            "INSERT INTO DANG_KY_AFFILIATE (TenKH, Email, SDT, TenDangNhap, MatKhauHash, TrangThai, TokenKichHoat, HanKichHoat)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->execute([$tenKH, $email, $sdt, $tenDangNhap, $matKhauHash, $trangThai, $tokenKichHoat, $hanKichHoat]);
        $id = (int)$db->lastInsertId();

        return [
            'MaDKAff' => $id,
            'TenKH' => $tenKH,
            'Email' => $email,
            'TenDangNhap' => $tenDangNhap,
            'TrangThai' => $trangThai,
        ];
    }

    public function updateActivationToken(int $id, string $token, string $expiry, ?string $newPasswordHash = null, ?string $tenKH = null, ?string $sdt = null): bool
    {
        $db = $this->getDb();
        if ($newPasswordHash !== null) {
            $stmt = $db->prepare(
                "UPDATE DANG_KY_AFFILIATE
                    SET TokenKichHoat = ?, HanKichHoat = ?, MatKhauHash = ?,
                        TenKH = COALESCE(NULLIF(?, ''), TenKH),
                        SDT = COALESCE(NULLIF(?, ''), SDT)
                  WHERE MaDKAff = ?"
            );
            return $stmt->execute([$token, $expiry, $newPasswordHash, (string)$tenKH, (string)$sdt, $id]);
        }
        $stmt = $db->prepare("UPDATE DANG_KY_AFFILIATE SET TokenKichHoat = ?, HanKichHoat = ? WHERE MaDKAff = ?");
        return $stmt->execute([$token, $expiry, $id]);
    }

    /** Chuyển hồ sơ Thợ may từ 'Chờ xác thực email' sang 'Chờ duyệt' để hiển thị trên hàng chờ Admin. */
    public function markEmailVerified(int $id): bool
    {
        $stmt = $this->getDb()->prepare(
            "UPDATE DANG_KY_AFFILIATE
                SET TrangThai = 'Chờ duyệt', TokenKichHoat = NULL, HanKichHoat = NULL
              WHERE MaDKAff = ? AND TrangThai = 'Chờ xác thực email'"
        );
        return $stmt->execute([$id]);
    }

    public function findAll(string $trangThai = 'Chờ duyệt'): array
    {
        $clean = trim($trangThai);
        if ($clean === '' || strtolower($clean) === 'all' || mb_strtolower($clean, 'UTF-8') === 'tất cả') {
            $stmt = $this->getDb()->query(
                "SELECT MaDKAff, TenKH, Email, SDT, TenDangNhap, TrangThai, NgayDangKy, GhiChu
                   FROM DANG_KY_AFFILIATE
                  ORDER BY CASE TrangThai
                      WHEN 'Chờ duyệt' THEN 0
                      WHEN 'Chờ xác thực email' THEN 1
                      WHEN 'Đã duyệt' THEN 2
                      ELSE 3
                  END, NgayDangKy DESC, MaDKAff DESC
                  LIMIT 200"
            );
            return $stmt->fetchAll() ?: [];
        }
        $stmt = $this->getDb()->prepare(
            "SELECT MaDKAff, TenKH, Email, SDT, TenDangNhap, TrangThai, NgayDangKy, GhiChu
             FROM DANG_KY_AFFILIATE WHERE TrangThai = ? ORDER BY NgayDangKy DESC, MaDKAff DESC LIMIT 200"
        );
        $stmt->execute([$clean]);
        return $stmt->fetchAll() ?: [];
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->getDb()->prepare("SELECT * FROM DANG_KY_AFFILIATE WHERE MaDKAff = ? LIMIT 1");
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function approve(int $id): bool
    {
        $stmt = $this->getDb()->prepare(
            "UPDATE DANG_KY_AFFILIATE SET TrangThai = 'Đã duyệt' WHERE MaDKAff = ?"
        );
        return $stmt->execute([$id]);
    }

    public function reject(int $id, string $ghiChu = ''): bool
    {
        $stmt = $this->getDb()->prepare(
            "UPDATE DANG_KY_AFFILIATE SET TrangThai = 'Từ chối', GhiChu = ? WHERE MaDKAff = ?"
        );
        return $stmt->execute([$ghiChu, $id]);
    }
}
