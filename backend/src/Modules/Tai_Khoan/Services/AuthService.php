<?php

namespace App\Modules\Tai_Khoan\Services;

use App\Core\Session;
use App\Modules\Tai_Khoan\Models\TaiKhoanModel;
use Exception;

class AuthService
{
    private TaiKhoanModel $model;

    public function __construct()
    {
        $this->model = new TaiKhoanModel();
    }

    public function login(string $username, string $password): array
    {
        $username = trim($username);
        if ($username === '' || $password === '') {
            throw new Exception('Vui lòng nhập đầy đủ tên tài khoản và mật khẩu.');
        }

        $user = $this->model->findByUsername($username);
        if (!$user) {
            throw new Exception('Tên tài khoản hoặc mật khẩu không chính xác.');
        }

        if (empty($user['MatKhauHash']) || !password_verify($password, $user['MatKhauHash'])) {
            throw new Exception('Tên tài khoản hoặc mật khẩu không chính xác.');
        }

        if (($user['TrangThai'] ?? '') !== 'Hoạt động' && ($user['TrangThai'] ?? '') !== 'Đã kích hoạt') {
            if (($user['TrangThai'] ?? '') === 'Chưa kích hoạt') {
                throw new Exception('Tài khoản chưa được kích hoạt. Vui lòng kiểm tra email của bạn để kích hoạt tài khoản trước khi đăng nhập.');
            }
            throw new Exception('Tài khoản hiện không hoạt động. Vui lòng liên hệ quản trị viên.');
        }

        unset($user['MatKhauHash']);

        // Xác định loại tài khoản
        if (!empty($user['LoaiTK'])) {
            // đã có sẵn trong DB (admin / nhan_vien)
        } else {
            $roles = array_column($user['roles'] ?? [], 'TenVaiTro');
            if (in_array('Super Admin', $roles) || in_array('Admin', $roles)) {
                $user['LoaiTK'] = 'admin';
            } else {
                $user['LoaiTK'] = 'nhan_vien';
            }
        }

        Session::regenerate();
        $slot = (($user['LoaiTK'] ?? '') === 'admin') ? 'admin' : 'staff';
        $user['_acct'] = Session::accountKey($user);
        $user['_slot'] = $slot;
        Session::setRoleUser($slot, $user);

        return $user;
    }

    public function register(string $fullname, string $username, string $password, string $viTri = 'Nhân viên bán hàng', ?string $email = null): array
    {
        $fullname = trim($fullname);
        $username = trim($username);

        if ($fullname === '') {
            throw new Exception('Vui lòng nhập họ và tên nhân viên.');
        }

        if (mb_strlen($username) < 3) {
            throw new Exception('Tên tài khoản phải có ít nhất 3 ký tự.');
        }

        if (strlen($password) < 8) {
            throw new Exception('Mật khẩu phải có ít nhất 8 ký tự.');
        }

        // Xác định email
        $userEmail = $email ? trim($email) : (filter_var($username, FILTER_VALIDATE_EMAIL) ? $username : $username . '@auraminimal.vn');

        $existing = $this->model->findByUsername($username);
        if ($existing) {
            if (($existing['TrangThai'] ?? '') === 'Chưa kích hoạt') {
                $tokenKichHoat = bin2hex(random_bytes(32));
                $hanKichHoat = date('Y-m-d H:i:s', strtotime('+24 hours'));
                $passwordHash = password_hash($password, PASSWORD_BCRYPT);
                $this->model->updateActivationToken((int)$existing['MaTK'], $tokenKichHoat, $hanKichHoat, $passwordHash);

                $mailService = new \App\Services\MailService();
                $displayName = $fullname ?: ($existing['TenNV'] ?? $username);
                $mailResult = $mailService->sendActivationEmail($userEmail, $displayName, $tokenKichHoat);

                return [
                    'MaTK' => $existing['MaTK'],
                    'TenTK' => $existing['TenTK'],
                    'TenNV' => $displayName,
                    'Email' => $userEmail,
                    'TrangThai' => 'Chưa kích hoạt',
                    'activation_link' => $mailResult['link'] ?? null,
                    'sent_real' => $mailResult['sent_real'] ?? false,
                    'is_resend' => true,
                    'message' => 'Tài khoản này đã đăng ký nhưng chưa kích hoạt. Hệ thống đã gửi lại email kích hoạt mới.',
                ];
            }

            throw new Exception("Tên tài khoản hoặc email '$username' đã tồn tại trong hệ thống.");
        }

        // Tạo token kích hoạt và hạn 24 giờ
        $tokenKichHoat = bin2hex(random_bytes(32));
        $hanKichHoat = date('Y-m-d H:i:s', strtotime('+24 hours'));

        $passwordHash = password_hash($password, PASSWORD_BCRYPT);
        $createdUser = $this->model->createStaffAccount(
            $fullname,
            $username,
            $passwordHash,
            $userEmail,
            $tokenKichHoat,
            $hanKichHoat,
            $viTri
        );

        // Gửi email xác thực kèm link kích hoạt
        $mailService = new \App\Services\MailService();
        $mailResult = $mailService->sendActivationEmail($userEmail, $fullname, $tokenKichHoat);

        return [
            'MaTK' => $createdUser['MaTK'],
            'TenTK' => $createdUser['TenTK'],
            'TenNV' => $createdUser['TenNV'],
            'Email' => $userEmail,
            'TrangThai' => 'Chưa kích hoạt',
            'activation_link' => $mailResult['link'] ?? null,
            'sent_real' => $mailResult['sent_real'] ?? false,
            'message' => 'Đăng ký thành công! Vui lòng kiểm tra hộp thư email để kích hoạt tài khoản.',
        ];
    }

    public function resendActivation(string $identifier): array
    {
        $identifier = trim($identifier);
        if ($identifier === '') {
            throw new Exception('Vui lòng nhập tài khoản hoặc email cần gửi lại mã kích hoạt.');
        }

        $user = $this->model->findByUsername($identifier);
        $khModel = new \App\Modules\Tai_Khoan\Models\KhachHangModel();
        $affModel = new \App\Modules\Tai_Khoan\Models\AffiliateRequestModel();
        $sourceType = 'staff';

        if (!$user) {
            $user = $khModel->findByEmail($identifier);
            if ($user) {
                $sourceType = 'khach_hang';
            }
        }
        if (!$user) {
            $user = $affModel->findByEmail($identifier);
            if ($user) {
                $sourceType = 'affiliate_request';
            }
        }

        if (!$user) {
            throw new Exception("Không tìm thấy tài khoản tương ứng với '$identifier'.");
        }

        if ($sourceType === 'affiliate_request') {
            $st = (string)($user['TrangThai'] ?? '');
            if ($st === 'Chờ duyệt') {
                throw new Exception('Email của bạn đã được xác thực! Hồ sơ Đối tác Thợ May hiện đang chờ Admin xét duyệt.');
            }
            if ($st === 'Đã duyệt') {
                throw new Exception('Hồ sơ Thợ May của bạn đã được duyệt. Bạn có thể đăng nhập ngay.');
            }
            if ($st === 'Từ chối') {
                throw new Exception('Hồ sơ đăng ký Thợ May của bạn trước đó đã bị từ chối.');
            }
            $tokenKichHoat = bin2hex(random_bytes(32));
            $hanKichHoat = date('Y-m-d H:i:s', strtotime('+24 hours'));
            $affModel->updateActivationToken((int)$user['MaDKAff'], $tokenKichHoat, $hanKichHoat);

            $mailService = new \App\Services\MailService();
            $toEmail = (string)$user['Email'];
            $toName = (string)$user['TenKH'];
            $mailResult = $mailService->sendAffiliateVerificationEmail($toEmail, $toName, $tokenKichHoat);

            return [
                'sent_real' => $mailResult['sent_real'] ?? false,
                'activation_link' => $mailResult['link'] ?? null,
                'email' => $toEmail,
                'message' => !empty($mailResult['sent_real'])
                    ? 'Hệ thống đã gửi lại email xác thực đăng ký Thợ May tới ' . $toEmail
                    : 'Chưa gửi được email xác thực. Hãy kiểm tra cấu hình SMTP hoặc dùng liên kết thử nghiệm.',
            ];
        }

        if (($user['TrangThai'] ?? '') === 'Đã kích hoạt' || ($user['TrangThai'] ?? '') === 'Hoạt động') {
            throw new Exception('Tài khoản này đã được kích hoạt rồi. Bạn có thể đăng nhập ngay.');
        }

        $tokenKichHoat = bin2hex(random_bytes(32));
        $hanKichHoat = date('Y-m-d H:i:s', strtotime('+24 hours'));

        if ($sourceType === 'khach_hang') {
            $khModel->updateActivationToken((int)$user['MaKH'], $tokenKichHoat, $hanKichHoat);
            $toEmail = $user['Email'];
            $toName = $user['TenKH'];
        } else {
            $this->model->updateActivationToken((int)$user['MaTK'], $tokenKichHoat, $hanKichHoat);
            $toEmail = $user['Email'] ?: $user['TenTK'];
            $toName = $user['TenNV'] ?: $user['TenTK'];
        }

        $mailService = new \App\Services\MailService();
        $mailResult = $mailService->sendActivationEmail($toEmail, $toName, $tokenKichHoat);

        return [
            'sent_real' => $mailResult['sent_real'] ?? false,
            'activation_link' => $mailResult['link'] ?? null,
            'email' => $toEmail,
            'message' => !empty($mailResult['sent_real'])
                ? 'Hệ thống đã gửi lại email kích hoạt tới ' . $toEmail
                : 'Chưa gửi được email kích hoạt. Hãy kiểm tra cấu hình SMTP hoặc dùng liên kết thử nghiệm.',
        ];
    }

    public function verifyEmail(string $token): array
    {
        $token = trim($token);
        if ($token === '') {
            throw new Exception('Mã kích hoạt không hợp lệ.');
        }

        $account = $this->model->findByActivationToken($token);
        $khModel = new \App\Modules\Tai_Khoan\Models\KhachHangModel();
        $affModel = new \App\Modules\Tai_Khoan\Models\AffiliateRequestModel();
        $sourceType = 'staff';

        if (!$account) {
            $account = $khModel->findByActivationToken($token);
            if ($account) {
                $sourceType = 'khach_hang';
            }
        }
        if (!$account) {
            $account = $affModel->findByActivationToken($token);
            if ($account) {
                $sourceType = 'affiliate_request';
            }
        }

        if (!$account) {
            throw new Exception('Liên kết kích hoạt không tồn tại hoặc đã hết hiệu lực.');
        }

        if ($sourceType === 'affiliate_request') {
            $st = (string)($account['TrangThai'] ?? '');
            if ($st === 'Chờ duyệt' || $st === 'Đã duyệt') {
                return [
                    'MaTK' => $account['MaDKAff'],
                    'TenTK' => $account['Email'],
                    'TenNV' => $account['TenKH'],
                    'Email' => $account['Email'],
                    'TrangThai' => $st,
                    'already_activated' => true,
                    'is_affiliate_request' => true,
                ];
            }
            if (!empty($account['HanKichHoat']) && strtotime((string)$account['HanKichHoat']) < time()) {
                throw new Exception('Liên kết xác thực email đã hết hạn (24 giờ). Vui lòng gửi lại email xác thực.');
            }
            $affModel->markEmailVerified((int)$account['MaDKAff']);
            return [
                'MaTK' => $account['MaDKAff'],
                'TenTK' => $account['Email'],
                'TenNV' => $account['TenKH'],
                'Email' => $account['Email'],
                'TrangThai' => 'Chờ duyệt',
                'is_affiliate_request' => true,
            ];
        }

        if (($account['TrangThai'] ?? '') === 'Đã kích hoạt' || ($account['TrangThai'] ?? '') === 'Hoạt động') {
            return [
                'MaTK' => $account['MaTK'] ?? $account['MaKH'],
                'TenTK' => $account['TenTK'] ?? $account['Email'],
                'TenNV' => $account['TenNV'] ?? $account['TenKH'],
                'Email' => $account['Email'],
                'TrangThai' => 'Đã kích hoạt',
                'already_activated' => true,
            ];
        }

        if (!empty($account['HanKichHoat']) && strtotime($account['HanKichHoat']) < time()) {
            throw new Exception('Liên kết kích hoạt đã hết hạn (24 giờ). Vui lòng gửi lại email kích hoạt.');
        }

        if ($sourceType === 'khach_hang') {
            $khModel->activateAccount((int)$account['MaKH']);
        } else {
            $this->model->activateAccount((int)$account['MaTK']);
        }

        return [
            'MaTK' => $account['MaTK'] ?? $account['MaKH'],
            'TenTK' => $account['TenTK'] ?? $account['Email'],
            'TenNV' => $account['TenNV'] ?? $account['TenKH'],
            'Email' => $account['Email'],
            'TrangThai' => 'Đã kích hoạt',
        ];
    }

    public function logout(?string $scope = null, ?string $acctKey = null, ?string $tabId = null): void
    {
        $scope = strtolower(trim((string) ($scope ?? '')));
        $acctKey = $acctKey !== null ? trim($acctKey) : (Session::requestedAccountKey() ?? '');
        $tabId = ($tabId !== null && $tabId !== '') ? $tabId : Session::requestedTabId();

        if ($acctKey !== '' && preg_match('/^(tk|kh)_[0-9]+$/', $acctKey)) {
            $validScope = in_array($scope, ['admin', 'affiliate', 'khach_hang', 'staff'], true) ? $scope : null;
            Session::clearRoleUser($validScope, $acctKey, $tabId);
            return;
        }
        if (in_array($scope, ['admin', 'affiliate', 'khach_hang', 'staff'], true)) {
            Session::clearRoleUser($scope, null, $tabId);
            return;
        }
        // Mặc định: chỉ xóa tài khoản hiện hành của tab, giữ nguyên các tài khoản ở tab khác
        $current = Session::resolveTabUser(null);
        if (is_array($current)) {
            $currKey = Session::accountKey($current);
            $currSlot = Session::inferSlot($current);
            if ($currKey !== '') {
                Session::clearRoleUser($currSlot, $currKey, $tabId);
                return;
            }
        }
        Session::destroy();
    }

    public function getCurrentUser(?array $targetUser = null): ?array
    {
        $sessionUser = $targetUser ?? Session::resolveTabUser(null);
        if (!$sessionUser) {
            return null;
        }

        // Khách hàng / Affiliate (có MaKH, không có MaTK)
        if (!empty($sessionUser['MaKH']) && empty($sessionUser['MaTK'])) {
            $khModel = new \App\Modules\Tai_Khoan\Models\KhachHangModel();
            $freshUser = $khModel->findById((int)$sessionUser['MaKH']);
            if ($freshUser) {
                $loaiTK = (($freshUser['LoaiKhach'] ?? '') === 'Affiliate') ? 'affiliate' : 'khach_hang';
                $freshUser['LoaiTK'] = $loaiTK;
                if ($loaiTK === 'affiliate' && in_array($freshUser['TrangThai'] ?? '', ['Hoạt động', 'Đã kích hoạt'], true)) {
                    $affiliateProfile = $khModel->ensureAffiliateEmployee((int)$freshUser['MaKH']);
                    $freshUser['MaNV'] = $affiliateProfile['MaNV'];
                    $freshUser['AffiliateCode'] = $affiliateProfile['AffiliateCode'];
                }
                unset($freshUser['MatKhauHash']);
                $freshUser['_acct'] = Session::accountKey($freshUser);
                $freshUser['_slot'] = ($loaiTK === 'affiliate') ? 'affiliate' : 'khach_hang';
                Session::refreshAccountUser($freshUser);
                return $freshUser;
            }
            return $sessionUser;
        }

        // Nhân viên / Admin (có MaTK)
        if (!empty($sessionUser['MaTK'])) {
            $freshUser = $this->model->findById((int)$sessionUser['MaTK']);
            if ($freshUser) {
                $freshUser['_acct'] = Session::accountKey($freshUser);
                $freshUser['_slot'] = Session::inferSlot($freshUser);
                Session::refreshAccountUser($freshUser);
                return $freshUser;
            }
        }

        return $sessionUser;
    }

    public function registerKhachHang(string $tenKH, string $email, string $password, ?string $sdt = null): array
    {
        $tenKH = trim($tenKH);
        $email = trim($email);

        if ($tenKH === '') throw new \Exception('Vui lòng nhập họ tên.');
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) throw new \Exception('Email không hợp lệ.');
        if (strlen($password) < 8) throw new \Exception('Mật khẩu phải có ít nhất 8 ký tự.');

        $khModel = new \App\Modules\Tai_Khoan\Models\KhachHangModel();
        $tenDangNhap = explode('@', $email)[0] . '_kh';

        // Kiểm tra trùng trong KH và cả trong DKAff
        if ($khModel->existsByEmailOrUsername($email, $tenDangNhap)) {
            throw new \Exception('Email này đã được đăng ký làm khách hàng.');
        }

        $affModel = new \App\Modules\Tai_Khoan\Models\AffiliateRequestModel();
        if ($affModel->existsByEmailOrUsername($email, $tenDangNhap)) {
            throw new \Exception('Email này đã có đăng ký affiliate đang chờ duyệt.');
        }

        // Tạo token kích hoạt và hạn 24 giờ
        $tokenKichHoat = bin2hex(random_bytes(32));
        $hanKichHoat = date('Y-m-d H:i:s', strtotime('+24 hours'));

        $hash = password_hash($password, PASSWORD_BCRYPT);
        $user = $khModel->create($tenKH, $email, $tenDangNhap, $hash, $sdt, $tokenKichHoat, $hanKichHoat);

        // Gửi email xác thực kích hoạt tài khoản
        $mailService = new \App\Services\MailService();
        $mailResult = $mailService->sendActivationEmail($email, $tenKH, $tokenKichHoat);

        return [
            'MaKH' => $user['MaKH'],
            'TenKH' => $user['TenKH'],
            'Email' => $user['Email'],
            'LoaiTK' => 'khach_hang',
            'TrangThai' => 'Chưa kích hoạt',
            'activation_link' => $mailResult['link'] ?? null,
            'sent_real' => $mailResult['sent_real'] ?? false,
            'message' => 'Đăng ký thành công! Vui lòng kiểm tra hộp thư email để kích hoạt tài khoản trước khi đăng nhập.',
        ];
    }

    public function registerAffiliate(string $tenKH, string $email, string $password, ?string $sdt = null): array
    {
        $tenKH = trim($tenKH);
        $email = trim($email);

        if ($tenKH === '') throw new \Exception('Vui lòng nhập họ tên.');
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) throw new \Exception('Email không hợp lệ.');
        if (strlen($password) < 8) throw new \Exception('Mật khẩu phải có ít nhất 8 ký tự.');

        $khModel = new \App\Modules\Tai_Khoan\Models\KhachHangModel();
        $tenDangNhap = explode('@', $email)[0] . '_aff';
        if ($khModel->existsByEmailOrUsername($email, $tenDangNhap)) {
            throw new \Exception('Email này đã được đăng ký rồi.');
        }

        $affModel = new \App\Modules\Tai_Khoan\Models\AffiliateRequestModel();
        $tokenKichHoat = bin2hex(random_bytes(32));
        $hanKichHoat = date('Y-m-d H:i:s', strtotime('+24 hours'));
        $hash = password_hash($password, PASSWORD_BCRYPT);
        $mailService = new \App\Services\MailService();

        $existingAff = $affModel->findByEmail($email);
        if ($existingAff) {
            if (($existingAff['TrangThai'] ?? '') === 'Chờ xác thực email') {
                $affModel->updateActivationToken((int)$existingAff['MaDKAff'], $tokenKichHoat, $hanKichHoat, $hash, $tenKH, $sdt);
                $mailResult = $mailService->sendAffiliateVerificationEmail($email, $tenKH, $tokenKichHoat);
                return [
                    'MaDKAff' => (int)$existingAff['MaDKAff'],
                    'TenKH' => $tenKH,
                    'Email' => $email,
                    'TrangThai' => 'Chờ xác thực email',
                    'activation_link' => $mailResult['link'] ?? null,
                    'sent_real' => $mailResult['sent_real'] ?? false,
                    'is_resend' => true,
                    'message' => 'Hồ sơ của bạn đã đăng ký nhưng chưa xác thực email. Hệ thống đã gửi lại email xác thực mới!',
                ];
            }
            if (($existingAff['TrangThai'] ?? '') === 'Chờ duyệt') {
                throw new \Exception('Email này đã xác thực và đang chờ Admin xét duyệt.');
            }
            throw new \Exception('Email này đã có đăng ký đang chờ duyệt hoặc đã được xử lý.');
        }
        if ($affModel->existsByEmailOrUsername($email, $tenDangNhap)) {
            throw new \Exception('Email này đã có đăng ký đang chờ duyệt hoặc đã được xử lý.');
        }

        $result = $affModel->create($tenKH, $email, $tenDangNhap, $hash, $sdt, $tokenKichHoat, $hanKichHoat);
        $mailResult = $mailService->sendAffiliateVerificationEmail($email, $tenKH, $tokenKichHoat);

        return [
            'MaDKAff' => $result['MaDKAff'],
            'TenKH' => $result['TenKH'],
            'Email' => $result['Email'],
            'TrangThai' => 'Chờ xác thực email',
            'activation_link' => $mailResult['link'] ?? null,
            'sent_real' => $mailResult['sent_real'] ?? false,
            'message' => 'Đăng ký Thợ may thành công! Vui lòng kiểm tra email để xác thực trước khi hồ sơ được chuyển tới Admin xét duyệt.',
        ];
    }

    public function loginKhachHang(string $email, string $password): array
    {
        $khModel = new \App\Modules\Tai_Khoan\Models\KhachHangModel();
        $user = $khModel->findByEmail($email);

        if (!$user) {
            // Kiểm tra xem email có phải đơn đăng ký Thợ May đang chờ xác thực email / chờ Admin duyệt không
            $affModel = new \App\Modules\Tai_Khoan\Models\AffiliateRequestModel();
            $affReq = $affModel->findByEmail(trim($email));
            if ($affReq && !empty($affReq['MatKhauHash']) && password_verify($password, (string)$affReq['MatKhauHash'])) {
                $st = (string)($affReq['TrangThai'] ?? '');
                if ($st === 'Chờ xác thực email') {
                    throw new \Exception('Tài khoản Thợ may chưa được kích hoạt email. Vui lòng kiểm tra hộp thư để xác thực email trước khi Admin xét duyệt.');
                }
                if ($st === 'Chờ duyệt') {
                    throw new \Exception('Email của bạn đã xác thực! Hồ sơ Đối tác Thợ May đang chờ Admin xét duyệt — chúng tôi sẽ gửi email ngay khi được duyệt.');
                }
                if ($st === 'Từ chối') {
                    $reason = trim((string)($affReq['GhiChu'] ?? ''));
                    throw new \Exception('Rất tiếc hồ sơ đăng ký Đối tác Thợ May của bạn chưa được duyệt.' . ($reason !== '' ? ' Lý do: ' . $reason : ''));
                }
            }
            throw new \Exception('Email hoặc mật khẩu không đúng.');
        }
        if (empty($user['MatKhauHash']) || !password_verify($password, $user['MatKhauHash'])) {
            throw new \Exception('Email hoặc mật khẩu không đúng.');
        }
        if (($user['TrangThai'] ?? '') === 'Chưa kích hoạt') {
            throw new \Exception('Tài khoản chưa được kích hoạt. Vui lòng kiểm tra email của bạn để kích hoạt tài khoản trước khi đăng nhập.');
        }
        if (($user['TrangThai'] ?? '') !== 'Hoạt động' && ($user['TrangThai'] ?? '') !== 'Đã kích hoạt') {
            throw new \Exception('Tài khoản chưa được kích hoạt hoặc đã bị khóa.');
        }

        // Xác định loại: Affiliate hay Khách hàng
        $loaiTK = (($user['LoaiKhach'] ?? '') === 'Affiliate') ? 'affiliate' : 'khach_hang';
        if ($loaiTK === 'affiliate') {
            $affiliateProfile = $khModel->ensureAffiliateEmployee((int)$user['MaKH']);
            $user['MaNV'] = $affiliateProfile['MaNV'];
            $user['AffiliateCode'] = $affiliateProfile['AffiliateCode'];
        }

        unset($user['MatKhauHash']);
        $user['LoaiTK'] = $loaiTK;

        \App\Core\Session::regenerate();
        $slot = ($loaiTK === 'affiliate') ? 'affiliate' : 'khach_hang';
        $user['_acct'] = \App\Core\Session::accountKey($user);
        $user['_slot'] = $slot;
        \App\Core\Session::setRoleUser($slot, $user);
        return $user;
    }
}

