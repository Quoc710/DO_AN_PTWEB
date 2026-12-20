<?php

namespace App\Middleware;

use App\Core\Response;
use App\Core\Session;
use App\Modules\Tai_Khoan\Models\TaiKhoanModel;
use App\Modules\Tai_Khoan\Models\KhachHangModel;
use App\Security\AuthToken;

class AuthMiddleware
{
    public static function check(): array
    {
        $user = self::optional();
        if ($user !== null) return $user;
        Response::error('Bạn chưa đăng nhập hoặc phiên làm việc đã hết hạn.', 401);
    }

    /**
     * Lấy user theo vai trò mục tiêu ('admin' | 'affiliate' | 'customer') từ phiên đa tài khoản theo tab,
     * ưu tiên X-Aura-Tab-Account / _as của tab đang gọi, sau đó mới tới slot vai trò tương ứng.
     */
    public static function optionalRole(string $role): ?array
    {
        $role = strtolower(trim($role));

        if ($role === 'admin') {
            $resolved = Session::resolveTabUser('admin');
            if ($resolved !== null && self::isAdminUser($resolved)) {
                return $resolved;
            }
            $u = self::optional();
            if ($u !== null && self::isAdminUser($u)) {
                return $u;
            }
            return null;
        }

        if ($role === 'affiliate' || $role === 'tailor') {
            $resolved = Session::resolveTabUser('affiliate');
            if ($resolved !== null) {
                $loai = strtolower((string) ($resolved['LoaiTK'] ?? $resolved['LoaiKhach'] ?? ''));
                if (str_contains($loai, 'affiliate') || self::isAdminUser($resolved)) {
                    return $resolved;
                }
            }
            $u = self::optional();
            if ($u !== null) {
                $loai = strtolower((string) ($u['LoaiTK'] ?? $u['LoaiKhach'] ?? ''));
                if (str_contains($loai, 'affiliate') || self::isAdminUser($u)) {
                    return $u;
                }
            }
            return Session::getRoleUser('admin');
        }

        if ($role === 'customer') {
            $resolved = Session::resolveTabUser('customer');
            if ($resolved !== null) {
                return $resolved;
            }
            return self::optional();
        }

        return self::optional();
    }

    public static function checkRole(string $role): array
    {
        $user = self::optionalRole($role);
        if ($user !== null) return $user;
        Response::error('Bạn chưa đăng nhập hoặc phiên làm việc đã hết hạn.', 401);
    }

    private static function isAdminUser(array $user): bool
    {
        $loai = strtolower((string) ($user['LoaiTK'] ?? ''));
        $viTri = mb_strtolower((string) ($user['ViTri'] ?? ''), 'UTF-8');
        $roles = array_column($user['roles'] ?? [], 'TenVaiTro');
        return in_array($loai, ['admin', 'super_admin'], true)
            || str_contains($viTri, 'quản trị')
            || in_array('Admin', $roles, true)
            || in_array('Super Admin', $roles, true);
    }

    /**
     * Trả về user đang đăng nhập của TAB hiện tại.
     * 1. Ưu tiên tài khoản đã ghim của tab (Header X-Aura-Tab-Account hoặc query _as) trong PHP Session.
     * 2. Fallback PHP Session mặc định ($_SESSION['user']).
     * 3. Chỉ dùng Bearer token khi hoàn toàn không có PHP Session (API client).
     */
    public static function optional(): ?array
    {
        // 1. Ưu tiên PHP Session theo đúng tab đang gọi
        $tabUser = Session::resolveTabUser(null);
        if (is_array($tabUser) && !empty($tabUser)) {
            return $tabUser;
        }

        // 2. Fallback Bearer token chỉ dùng khi chưa có PHP Session (API client/stateless)
        $authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
        if ($authHeader === '' && function_exists('getallheaders')) {
            foreach (getallheaders() as $hKey => $hVal) {
                if (strcasecmp((string) $hKey, 'Authorization') === 0) {
                    $authHeader = (string) $hVal;
                    break;
                }
            }
        }
        if (preg_match('/Bearer\s+(\S+)/i', $authHeader, $matches)) {
            $token = $matches[1];
            try {
                $decoded = AuthToken::verify($token);
            } catch (\Throwable $e) {
                $decoded = null;
            }

            // 2a. Token của Nhân viên/Admin (có MaTK)
            if (isset($decoded['MaTK'])) {
                $model = new TaiKhoanModel();
                $freshUser = $model->findById((int)$decoded['MaTK']);
                if ($freshUser && in_array($freshUser['TrangThai'] ?? '', ['Hoạt động', 'Đã kích hoạt'], true)) {
                    $freshUser['_acct'] = Session::accountKey($freshUser);
                    return $freshUser;
                }
            }

            // 2b. Token của Khách hàng / Affiliate (có MaKH)
            if (isset($decoded['MaKH'])) {
                $khModel = new KhachHangModel();
                $freshUser = $khModel->findById((int)$decoded['MaKH']);
                if ($freshUser && in_array($freshUser['TrangThai'] ?? '', ['Hoạt động', 'Đã kích hoạt'], true)) {
                    $loaiTK = (($freshUser['LoaiKhach'] ?? '') === 'Affiliate') ? 'affiliate' : 'khach_hang';
                    $freshUser['LoaiTK'] = $loaiTK;
                    if ($loaiTK === 'affiliate') {
                        $affiliateProfile = $khModel->ensureAffiliateEmployee((int)$freshUser['MaKH']);
                        $freshUser['MaNV'] = $affiliateProfile['MaNV'];
                        $freshUser['AffiliateCode'] = $affiliateProfile['AffiliateCode'];
                    }
                    unset($freshUser['MatKhauHash']);
                    $freshUser['_acct'] = Session::accountKey($freshUser);
                    return $freshUser;
                }
            }
        }

        return null;
    }
}
