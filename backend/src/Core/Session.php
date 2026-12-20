<?php

namespace App\Core;

class Session
{
    private static bool $started = false;

    public static function init(): void
    {
        if (self::$started || session_status() === PHP_SESSION_ACTIVE) {
            self::$started = true;
            return;
        }

        if (headers_sent()) {
            return;
        }

        // Cấu hình cookie session an toàn
        $params = session_get_cookie_params();
        session_set_cookie_params([
            'lifetime' => 86400 * 7, // 7 ngày
            'path' => '/',
            'domain' => $params['domain'],
            'secure' => false,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);

        session_start();
        self::$started = true;
    }

    public static function set(string $key, mixed $value): void
    {
        self::init();
        $_SESSION[$key] = $value;
    }

    public static function regenerate(): void
    {
        self::init();
        if (session_status() === PHP_SESSION_ACTIVE) {
            // Giữ file session cũ tạm thời (false) để các tab mở song song không bị race condition mất phiên
            session_regenerate_id(false);
        }
    }

    /** Tạo mã định danh duy nhất cho tài khoản trong phiên (tk_{MaTK} hoặc kh_{MaKH}). */
    public static function accountKey(?array $user): string
    {
        if (!is_array($user) || empty($user)) {
            return '';
        }
        if (!empty($user['MaTK'])) {
            return 'tk_' . (int) $user['MaTK'];
        }
        if (!empty($user['MaKH'])) {
            return 'kh_' . (int) $user['MaKH'];
        }
        return '';
    }

    /** Đọc mã định danh duy nhất của tab hiện tại từ Header X-Aura-Tab-Id. */
    public static function requestedTabId(): ?string
    {
        $raw = trim((string) ($_SERVER['HTTP_X_AURA_TAB_ID'] ?? $_GET['_tid'] ?? $_POST['_tid'] ?? ''));
        if ($raw !== '' && preg_match('/^t_[a-zA-Z0-9_-]{6,40}$/', $raw)) {
            return $raw;
        }
        return null;
    }

    /** Ghi nhận tab nào đang dùng tài khoản nào để đăng xuất 1 tab KHÔNG xóa nhầm phiên của tab khác đang mở cùng tài khoản. */
    public static function bindTab(?string $tabId, string $acctKey): void
    {
        if ($tabId === null || $tabId === '' || !preg_match('/^t_[a-zA-Z0-9_-]{6,40}$/', $tabId)) {
            return;
        }
        if ($acctKey === '' || !preg_match('/^(tk|kh)_[0-9]+$/', $acctKey)) {
            return;
        }
        self::init();
        if (!isset($_SESSION['tab_bindings']) || !is_array($_SESSION['tab_bindings'])) {
            $_SESSION['tab_bindings'] = [];
        }
        $_SESSION['tab_bindings'][$tabId] = $acctKey;
        if (count($_SESSION['tab_bindings']) > 40) {
            $_SESSION['tab_bindings'] = array_slice($_SESSION['tab_bindings'], -40, null, true);
        }
    }

    /** Đọc mã tài khoản của tab hiện tại từ Header (fetch) hoặc Query/POST (_as). */
    public static function requestedAccountKey(): ?string
    {
        $raw = (string) (
            $_SERVER['HTTP_X_AURA_TAB_ACCOUNT']
            ?? $_GET['_as']
            ?? $_POST['_as']
            ?? ''
        );
        $raw = trim($raw);
        if ($raw === 'guest') {
            return 'guest';
        }
        if ($raw !== '' && preg_match('/^(tk|kh)_[0-9]+$/', $raw)) {
            return $raw;
        }
        return null;
    }

    /** Đảm bảo các phiên cũ (chưa có auth_accounts) được đồng bộ tự động vào bảng auth_accounts. */
    private static function syncLegacyAccounts(): void
    {
        if (!isset($_SESSION['auth_accounts']) || !is_array($_SESSION['auth_accounts'])) {
            $_SESSION['auth_accounts'] = [];
        }
        if (isset($_SESSION['auth_slots']) && is_array($_SESSION['auth_slots'])) {
            foreach ($_SESSION['auth_slots'] as $slot => $u) {
                if (is_array($u) && !empty($u)) {
                    $k = self::accountKey($u);
                    if ($k !== '' && !isset($_SESSION['auth_accounts'][$k])) {
                        $u['_acct'] = $k;
                        $u['_slot'] = (string) $slot;
                        $_SESSION['auth_accounts'][$k] = $u;
                    }
                }
            }
        }
        if (isset($_SESSION['user']) && is_array($_SESSION['user']) && !empty($_SESSION['user'])) {
            $k = self::accountKey($_SESSION['user']);
            if ($k !== '' && !isset($_SESSION['auth_accounts'][$k])) {
                $u = $_SESSION['user'];
                $u['_acct'] = $k;
                $_SESSION['auth_accounts'][$k] = $u;
            }
        }
    }

    /**
     * Lưu tài khoản vào bảng đa tài khoản (auth_accounts) & slot vai trò (auth_slots)
     * để mở nhiều tab (Admin + Thợ may + Khách hàng 1 + Khách hàng 2...) KHÔNG ghi đè lẫn nhau.
     */
    public static function setRoleUser(string $slot, array $user): void
    {
        self::init();
        self::syncLegacyAccounts();
        $acctKey = self::accountKey($user);
        if ($acctKey !== '') {
            $user['_acct'] = $acctKey;
        }
        $user['_slot'] = $slot;

        if (!isset($_SESSION['auth_slots']) || !is_array($_SESSION['auth_slots'])) {
            $_SESSION['auth_slots'] = [];
        }
        if ($acctKey !== '') {
            $_SESSION['auth_accounts'][$acctKey] = $user;
            self::bindTab(self::requestedTabId(), $acctKey);
        }
        $_SESSION['auth_slots'][$slot] = $user;
        $_SESSION['user'] = $user;
    }

    /** Cập nhật lại thông tin mới nhất từ DB cho 1 tài khoản cụ thể mà KHÔNG ghi đè tài khoản của tab khác. */
    public static function refreshAccountUser(array $user): void
    {
        self::init();
        self::syncLegacyAccounts();
        $acctKey = self::accountKey($user);
        if ($acctKey === '') {
            return;
        }
        $existing = $_SESSION['auth_accounts'][$acctKey] ?? [];
        $slot = (string) ($user['_slot'] ?? ($existing['_slot'] ?? self::inferSlot($user)));
        $user['_acct'] = $acctKey;
        $user['_slot'] = $slot;

        $_SESSION['auth_accounts'][$acctKey] = $user;
        if (isset($_SESSION['auth_slots'][$slot]) && self::accountKey($_SESSION['auth_slots'][$slot]) === $acctKey) {
            $_SESSION['auth_slots'][$slot] = $user;
        }
        if (isset($_SESSION['user']) && is_array($_SESSION['user']) && self::accountKey($_SESSION['user']) === $acctKey) {
            $_SESSION['user'] = $user;
        }
    }

    public static function inferSlot(array $user): string
    {
        $loai = strtolower((string) ($user['LoaiTK'] ?? $user['LoaiKhach'] ?? ''));
        $viTri = mb_strtolower((string) ($user['ViTri'] ?? ''), 'UTF-8');
        $roles = array_column($user['roles'] ?? [], 'TenVaiTro');
        if ($loai === 'admin' || $loai === 'super_admin' || str_contains($viTri, 'quản trị') || in_array('Admin', $roles, true) || in_array('Super Admin', $roles, true)) {
            return 'admin';
        }
        if (str_contains($loai, 'affiliate')) {
            return 'affiliate';
        }
        if (!empty($user['MaKH'])) {
            return 'khach_hang';
        }
        return 'staff';
    }

    public static function getAccountUser(?string $acctKey): ?array
    {
        if ($acctKey === null || $acctKey === '' || !preg_match('/^(tk|kh)_[0-9]+$/', $acctKey)) {
            return null;
        }
        self::init();
        self::syncLegacyAccounts();
        $u = $_SESSION['auth_accounts'][$acctKey] ?? null;
        if (is_array($u) && !empty($u)) {
            $u['_acct'] = $acctKey;
            return $u;
        }
        return null;
    }

    /** Danh sách các mã tài khoản đang còn hiệu lực trong phiên trình duyệt này (chỉ trả mã mờ tk_X/kh_Y). */
    public static function activeAccountKeys(): array
    {
        self::init();
        self::syncLegacyAccounts();
        return array_values(array_keys($_SESSION['auth_accounts'] ?? []));
    }

    public static function getRoleUser(string $slot): ?array
    {
        self::init();
        self::syncLegacyAccounts();
        $slots = $_SESSION['auth_slots'] ?? null;
        if (is_array($slots) && isset($slots[$slot]) && is_array($slots[$slot]) && !empty($slots[$slot])) {
            $u = $slots[$slot];
            if (empty($u['_acct'])) {
                $u['_acct'] = self::accountKey($u);
            }
            return $u;
        }
        return null;
    }

    /**
     * Xác định chính xác tài khoản của TAB hiện tại:
     * 1. Ưu tiên tuyệt đối tài khoản được ghim riêng cho tab qua Header X-Aura-Tab-Account hoặc query _as.
     * 2. Nếu tab chưa có ghim (vừa mở tab mới), chọn theo vai trò ngữ cảnh ($preferredSlot).
     * 3. Cuối cùng mới fallback về $_SESSION['user'].
     */
    public static function resolveTabUser(?string $preferredSlot = null): ?array
    {
        self::init();
        self::syncLegacyAccounts();

        $reqKey = self::requestedAccountKey();
        $reqUser = $reqKey !== null ? self::getAccountUser($reqKey) : null;
        $reqTabId = self::requestedTabId();
        $pref = $preferredSlot !== null ? strtolower(trim($preferredSlot)) : '';

        // Nếu tab gửi đích danh mã tài khoản (_as hoặc X-Aura-Tab-Account):
        // - 'guest' hoặc đã bị đăng xuất -> trả null (Khách), TUYỆT ĐỐI KHÔNG nhảy sang tài khoản của tab khác!
        // - Còn sống trong auth_accounts -> trả đúng tài khoản đó (riêng trang admin/affiliate kiểm tra đúng quyền).
        if ($reqKey !== null) {
            if ($reqKey === 'guest' || $reqUser === null) {
                return null;
            }
            if ($pref === 'admin' && self::inferSlot($reqUser) !== 'admin') {
                $adminSlot = self::getRoleUser('admin');
                if ($adminSlot !== null) {
                    if ($reqTabId !== null) self::bindTab($reqTabId, self::accountKey($adminSlot));
                    return $adminSlot;
                }
                return null;
            }
            if ($reqTabId !== null) {
                self::bindTab($reqTabId, $reqKey);
            }
            return $reqUser;
        }

        if ($pref === 'admin') {
            $adminSlot = self::getRoleUser('admin');
            if ($adminSlot !== null) {
                if ($reqTabId !== null) self::bindTab($reqTabId, self::accountKey($adminSlot));
                return $adminSlot;
            }
            $u = is_array($_SESSION['user'] ?? null) ? $_SESSION['user'] : null;
            return ($u !== null && self::inferSlot($u) === 'admin') ? $u : null;
        }

        if ($pref === 'affiliate' || $pref === 'tailor') {
            $affSlot = self::getRoleUser('affiliate');
            if ($affSlot !== null) {
                if ($reqTabId !== null) self::bindTab($reqTabId, self::accountKey($affSlot));
                return $affSlot;
            }
            $adminSlot = self::getRoleUser('admin');
            if ($adminSlot !== null) {
                if ($reqTabId !== null) self::bindTab($reqTabId, self::accountKey($adminSlot));
                return $adminSlot;
            }
            $u = is_array($_SESSION['user'] ?? null) ? $_SESSION['user'] : null;
            if ($u !== null && in_array(self::inferSlot($u), ['affiliate', 'admin'], true)) {
                return $u;
            }
            return null;
        }

        if ($pref === 'customer') {
            $khSlot = self::getRoleUser('khach_hang');
            if ($khSlot !== null) {
                if ($reqTabId !== null) self::bindTab($reqTabId, self::accountKey($khSlot));
                return $khSlot;
            }
            $affSlot = self::getRoleUser('affiliate');
            if ($affSlot !== null) {
                if ($reqTabId !== null) self::bindTab($reqTabId, self::accountKey($affSlot));
                return $affSlot;
            }
            return is_array($_SESSION['user'] ?? null) ? $_SESSION['user'] : null;
        }

        $fallback = $_SESSION['user'] ?? null;
        if (is_array($fallback) && !empty($fallback)) {
            if (empty($fallback['_acct'])) {
                $fallback['_acct'] = self::accountKey($fallback);
            }
            if ($reqTabId !== null && !empty($fallback['_acct'])) {
                self::bindTab($reqTabId, (string) $fallback['_acct']);
            }
            return $fallback;
        }
        return null;
    }

    /** Xóa riêng 1 tài khoản / 1 slot vai trò (khi đăng xuất 1 tab), giữ nguyên các tab/vai trò khác đang mở. */
    public static function clearRoleUser(?string $slot = null, ?string $acctKey = null, ?string $tabId = null): void
    {
        self::init();
        self::syncLegacyAccounts();

        $tabId = ($tabId !== null && $tabId !== '') ? $tabId : self::requestedTabId();
        $targetKey = null;
        if ($acctKey !== null && $acctKey !== '' && isset($_SESSION['auth_accounts'][$acctKey])) {
            $targetKey = $acctKey;
        } elseif ($slot !== null && $slot !== '' && isset($_SESSION['auth_slots'][$slot])) {
            $k = self::accountKey($_SESSION['auth_slots'][$slot]);
            if ($k !== '') $targetKey = $k;
        }

        // Gỡ ràng buộc của riêng tab đang bấm Đăng xuất
        if ($tabId !== null && isset($_SESSION['tab_bindings'][$tabId])) {
            if ($targetKey === null && is_string($_SESSION['tab_bindings'][$tabId])) {
                $targetKey = $_SESSION['tab_bindings'][$tabId];
            }
            unset($_SESSION['tab_bindings'][$tabId]);
        }

        // Nếu vẫn còn TAB KHÁC đang mở cùng tài khoản $targetKey -> KHÔNG xóa $targetKey khỏi server session!
        if ($targetKey !== null && isset($_SESSION['tab_bindings']) && is_array($_SESSION['tab_bindings'])) {
            foreach ($_SESSION['tab_bindings'] as $otherTabId => $boundAcct) {
                if ($boundAcct === $targetKey && $otherTabId !== $tabId) {
                    return;
                }
            }
        }

        $removedKey = null;
        if ($targetKey !== null && isset($_SESSION['auth_accounts'][$targetKey])) {
            $removedUser = $_SESSION['auth_accounts'][$targetKey];
            $removedKey = $targetKey;
            unset($_SESSION['auth_accounts'][$targetKey]);
            if ($slot === null || $slot === '') {
                $slot = (string) ($removedUser['_slot'] ?? self::inferSlot($removedUser));
            }
        } elseif ($slot !== null && $slot !== '' && isset($_SESSION['auth_slots'][$slot])) {
            $removedKey = self::accountKey($_SESSION['auth_slots'][$slot]);
            if ($removedKey !== '') {
                unset($_SESSION['auth_accounts'][$removedKey]);
            }
        }

        if ($slot !== null && $slot !== '' && isset($_SESSION['auth_slots'][$slot])) {
            $slotKey = self::accountKey($_SESSION['auth_slots'][$slot]);
            if ($removedKey === null || $slotKey === $removedKey) {
                unset($_SESSION['auth_slots'][$slot]);
                // Nếu vẫn còn tài khoản khác cùng slot trong auth_accounts -> gán lại vào slot
                foreach ($_SESSION['auth_accounts'] as $acc) {
                    if (is_array($acc) && (($acc['_slot'] ?? self::inferSlot($acc)) === $slot)) {
                        $_SESSION['auth_slots'][$slot] = $acc;
                        break;
                    }
                }
            }
        }

        // Nếu $_SESSION['user'] hiện tại là đúng tài khoản vừa đăng xuất -> chuyển về tài khoản còn lại (nếu có)
        $current = $_SESSION['user'] ?? null;
        if (is_array($current)) {
            $currKey = self::accountKey($current);
            if ($removedKey !== null && $currKey === $removedKey) {
                unset($_SESSION['user']);
                if (!empty($_SESSION['auth_accounts'])) {
                    $_SESSION['user'] = reset($_SESSION['auth_accounts']);
                }
            }
        }

        if (empty($_SESSION['auth_accounts']) && empty($_SESSION['auth_slots']) && empty($_SESSION['user'])) {
            self::destroy();
        }
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        self::init();
        return $_SESSION[$key] ?? $default;
    }

    public static function has(string $key): bool
    {
        self::init();
        return isset($_SESSION[$key]);
    }

    public static function remove(string $key): void
    {
        self::init();
        unset($_SESSION[$key]);
    }

    public static function destroy(): void
    {
        self::init();
        $_SESSION = [];
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params["path"],
                $params["domain"],
                $params["secure"],
                $params["httponly"]
            );
        }
        session_destroy();
        self::$started = false;
    }
}
