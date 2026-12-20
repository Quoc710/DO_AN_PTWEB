<?php
declare(strict_types=1);

require_once __DIR__ . '/../../../autoload.php';
require_once __DIR__ . '/../../../Config/database.php';
require_once __DIR__ . '/../Models/LookbookModel.php';
require_once __DIR__ . '/../Models/AffiliateModel.php';

use App\Modules\LookbookAffiliate\Models\AffiliateModel;
use App\Modules\LookbookAffiliate\Models\LookbookModel;

class LookbookAffiliateController
{
    private string $projectRoot;
    private LookbookModel $lookbookModel;
    private AffiliateModel $affiliateModel;

    public function __construct()
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $this->projectRoot = dirname(__DIR__, 5);
        $this->lookbookModel = new LookbookModel();
        $this->affiliateModel = new AffiliateModel();
    }

    public function dispatch(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->handlePost();
            return;
        }

        $tab = (string) ($_GET['tab'] ?? 'lookbook');
        if ($tab === 'admin') {
            header('Location: index.php?module=admin');
            exit;
        }

        // KIỂM TRA PHÂN QUYỀN TRUY CẬP CỔNG THỢ MAY (TAB TAILOR)
        // Đọc tài khoản riêng của tab hiện tại (_as / X-Aura-Tab-Account) hoặc slot tương ứng
        \App\Core\Session::init();
        $sessionUser = \App\Core\Session::resolveTabUser($tab === 'tailor' ? 'affiliate' : null);
        $loaiTK = strtolower((string)($sessionUser['LoaiTK'] ?? $sessionUser['LoaiKhach'] ?? ''));
        $viTri = mb_strtolower((string)($sessionUser['ViTri'] ?? ''), 'UTF-8');
        $isAdmin = $loaiTK === 'admin' || str_contains($viTri, 'quản trị');
        $isAffiliate = ($isAdmin
            || strpos($loaiTK, 'affiliate') !== false 
            || strpos($loaiTK, 'thợ may') !== false 
            || strpos($loaiTK, 'tho may') !== false 
            || strpos($loaiTK, 'nhà may') !== false 
            || strpos($loaiTK, 'nha may') !== false);

        if ($tab === 'tailor' && !$isAffiliate) {
            $_SESSION['flash_msg'] = '⛔ QUYỀN TRUY CẬP BỊ TỪ CHỐI: Bạn đang là tài khoản Khách Hàng. Chỉ đối tác Thợ May (Affiliate) đã được Admin duyệt mới được vào Cổng Thợ May!';
            $_SESSION['flash_type'] = 'warning';
            header('Location: ?module=lookbook&tab=lookbook');
            exit;
        }

        if (!in_array($tab, ['tailor', 'lookbook'], true)) {
            $tab = 'lookbook';
        }

        // Customer Lookbook must not inherit a demo or first-row tailor account.
        // Only an explicit valid referral code selects a tailor profile.
        $currentTailorId = max(0, (int) ($_GET['tailor_id'] ?? 0));
        if ($tab === 'tailor' && !$isAdmin) {
            try {
                $maKH = (int)($sessionUser['MaKH'] ?? 0);
                if ($maKH <= 0) throw new RuntimeException('Tài khoản thợ may chưa được liên kết với hồ sơ cá nhân.');
                $ownedProfile = (new \App\Modules\Tai_Khoan\Models\KhachHangModel())->ensureAffiliateEmployee($maKH);
                $currentTailorId = (int)$ownedProfile['MaNV'];
                $sessionUser['MaNV'] = $currentTailorId;
                $sessionUser['AffiliateCode'] = $ownedProfile['AffiliateCode'];
                \App\Core\Session::refreshAccountUser($sessionUser);
            } catch (Throwable $error) {
                http_response_code(403);
                $flashMsg = $error->getMessage();
                $flashType = 'error';
                $currentTailorId = 0;
                $tailor = null;
            }
        }
        $category = trim((string) ($_GET['category'] ?? 'Tất cả mẫu'));
        $refCode = trim((string) ($_GET['ref'] ?? ''));
        $fabricFilter = trim((string) ($_GET['fabric'] ?? ''));

        $filters = [
            'keyword' => trim((string) ($_GET['keyword'] ?? '')),
            'mau_sac' => trim((string) ($_GET['mau_sac'] ?? '')),
            'source'  => trim((string) ($_GET['source'] ?? 'all')),
            'sort'    => trim((string) ($_GET['sort'] ?? 'default')),
        ];
        $filterOptions = ['mau_sac' => [], 'categories' => []];

        $referralTailor = null;
        $lookbooks = [];
        $allTailors = [];
        $tailor = null;
        $fabrics = [];
        $transactions = [];
        $tailorWithdrawals = [];
        $affiliateOrders = [];
        $tailoringOrders = [];
        $myLookbooks = [];

        try {
            $db = \Database::getConnection();
            if ($refCode !== '') {
                $stmt = $db->prepare('SELECT * FROM NHAN_VIEN WHERE AffiliateCode = :code LIMIT 1');
                $stmt->execute([':code' => $refCode]);
                $referralTailor = $stmt->fetch() ?: null;
            }

            if ($tab === 'lookbook') {
                if ($referralTailor) {
                    $currentTailorId = (int) $referralTailor['MaNV'];
                }
                $tailor = $this->affiliateModel->getTailorProfile($currentTailorId);
                $filterOptions = $this->lookbookModel->getFilterOptions();
                // Lọc theo danh mục + từ khóa + màu sắc + phân loại + sắp xếp
                $activeCategory = ($category !== '' && $category !== 'Tất cả mẫu') ? $category : null;
                $lookbooks = $this->lookbookModel->getLookbooks($activeCategory, true, $filters);
                
                if ($fabricFilter !== '') {
                    $filtered = array_values(array_filter($lookbooks, static function (array $item) use ($fabricFilter): bool {
                        return stripos(str_replace('#', '', (string) ($item['MaVaiCode'] ?? '')), str_replace('#', '', $fabricFilter)) !== false;
                    }));
                    if ($filtered !== []) {
                        $lookbooks = $filtered;
                    }
                }
            } else {
                $allTailors = $db->query(
                    "SELECT MaNV, TenNV, TenTiemMay, AffiliateCode FROM NHAN_VIEN
                     WHERE ViTri LIKE '%Thợ may%' OR TenTiemMay IS NOT NULL ORDER BY MaNV ASC"
                )->fetchAll();
                if ($isAdmin && $currentTailorId <= 0 && !empty($allTailors)) {
                    $currentTailorId = (int) $allTailors[0]['MaNV'];
                }
                require_once __DIR__ . '/../../CartCheckout/Models/CheckoutModel.php';
                $checkoutModel = new \App\Modules\CartCheckout\Models\CheckoutModel();
                $checkoutModel->syncPendingTailorPayouts();
                $tailor = $this->affiliateModel->getTailorProfile($currentTailorId);
                if ($tailor && !empty($tailor['MaNV'])) {
                    $currentTailorId = (int) $tailor['MaNV'];
                }
                $fabrics = $this->lookbookModel->getAvailableFabrics();
                $transactions = $this->affiliateModel->getRecentTransactions($currentTailorId);
                $tailorWithdrawals = $this->affiliateModel->getTailorWithdrawals($currentTailorId);
                $affiliateOrders = $this->affiliateModel->getAffiliateOrders($currentTailorId);
                $tailoringOrders = $checkoutModel->getTailoringOrdersForTailor($currentTailorId);
                $myLookbooks = $this->lookbookModel->getLookbooksByTailor($currentTailorId);
            }
        } catch (Throwable $error) {
            http_response_code(500);
            $flashMsg = 'Không tải được dữ liệu Lookbook/Affiliate: ' . $error->getMessage();
            $flashType = 'error';
        }

        $flashMsg = $flashMsg ?? ($_SESSION['lookbook_flash_message'] ?? $_SESSION['flash_msg'] ?? null);
        $flashType = $flashType ?? ($_SESSION['lookbook_flash_type'] ?? $_SESSION['flash_type'] ?? 'success');
        unset($_SESSION['lookbook_flash_message'], $_SESSION['lookbook_flash_type'], $_SESSION['flash_msg'], $_SESSION['flash_type']);

        $activeAffiliate = $referralTailor;
        require $this->projectRoot . '/frontend/src/modules/Lookbook&Affiliate/pages/index.php';
    }

    private function handlePost(): void
    {
        $action = trim((string) ($_POST['action'] ?? ''));
        \App\Core\Session::init();
        $sessionUser = \App\Core\Session::resolveTabUser('affiliate');
        $loaiTK = strtolower((string)($sessionUser['LoaiTK'] ?? $sessionUser['LoaiKhach'] ?? ''));
        $viTri = mb_strtolower((string)($sessionUser['ViTri'] ?? ''), 'UTF-8');
        $isAdmin = $loaiTK === 'admin' || str_contains($viTri, 'quản trị');
        $currentTailorId = max(1, (int) ($_POST['maNV'] ?? $_GET['tailor_id'] ?? 1));
        $flashType = 'success';

        try {
            if (in_array($action, ['submit_lookbook', 'request_withdraw', 'create_affiliate_code', 'save_payout_details', 'update_tailoring_status'], true)) {
                if ($isAdmin) {
                    // Admin may act on an explicitly selected tailor profile.
                } elseif (strpos($loaiTK, 'affiliate') !== false || strpos($loaiTK, 'thợ may') !== false || strpos($loaiTK, 'tho may') !== false || strpos($loaiTK, 'nhà may') !== false || strpos($loaiTK, 'nha may') !== false) {
                    $maKH = (int)($sessionUser['MaKH'] ?? 0);
                    if ($maKH <= 0) throw new RuntimeException('Vui lòng đăng nhập bằng tài khoản thợ may.');
                    $ownedProfile = (new \App\Modules\Tai_Khoan\Models\KhachHangModel())->ensureAffiliateEmployee($maKH);
                    $currentTailorId = (int)$ownedProfile['MaNV'];
                } else {
                    throw new RuntimeException('Vui lòng đăng nhập bằng tài khoản thợ may để thực hiện thao tác này.');
                }
            }
            switch ($action) {
                case 'update_tailoring_status':
                    require_once __DIR__ . '/../../CartCheckout/Models/CheckoutModel.php';
                    (new \App\Modules\CartCheckout\Models\CheckoutModel())->updateTailoringStatus(
                        $currentTailorId,
                        trim((string)($_POST['maDon'] ?? '')),
                        (string)($_POST['tailoringAction'] ?? '')
                    );
                    $this->flash('Đã cập nhật tiến độ đơn may.');
                    break;
                case 'save_payout_details':
                    if ($isAdmin || strpos($loaiTK, 'affiliate') === false) {
                        throw new RuntimeException('Chỉ thợ may mới được cập nhật tài khoản nhận tiền của hồ sơ mình.');
                    }
                    $bankName = trim((string)($_POST['nganHang'] ?? ''));
                    $accountNumber = preg_replace('/\s+/', '', (string)($_POST['soTaiKhoan'] ?? '')) ?? '';
                    $accountHolder = trim(preg_replace('/\s+/u', ' ', (string)($_POST['tenChuTaiKhoan'] ?? '')) ?? '');
                    if ($bankName === '' || strlen($bankName) > 100) {
                        throw new InvalidArgumentException('Tên ngân hàng không được để trống và tối đa 100 ký tự.');
                    }
                    if (!preg_match('/^[0-9]{6,30}$/', $accountNumber)) {
                        throw new InvalidArgumentException('Số tài khoản test phải gồm 6–30 chữ số.');
                    }
                    if ($accountHolder === '' || mb_strlen($accountHolder) > 150) {
                        throw new InvalidArgumentException('Tên chủ tài khoản không được để trống và tối đa 150 ký tự.');
                    }
                    $this->affiliateModel->updateTailorBankDetails($currentTailorId, $bankName, $accountNumber, $accountHolder);
                    $this->flash('Đã lưu tài khoản nhận tiền cho hồ sơ thợ may.');
                    break;

                case 'create_affiliate_code':
                    if ($isAdmin || strpos($loaiTK, 'affiliate') === false) {
                        throw new RuntimeException('Chỉ tài khoản thợ may mới có thể tạo mã tiếp thị cá nhân.');
                    }
                    $maKH = (int)($sessionUser['MaKH'] ?? 0);
                    if ($maKH <= 0) throw new RuntimeException('Vui lòng đăng nhập lại bằng tài khoản thợ may.');
                    $requestedCode = trim((string)($_POST['affiliateCode'] ?? ''));
                    $affiliateCode = (new \App\Modules\Tai_Khoan\Models\KhachHangModel())->createAffiliateCodeForAccount($maKH, $requestedCode);
                    $this->flash('Đã tạo mã tiếp thị riêng cho tiệm.');
                    break;

                case 'submit_lookbook':
                    $imageUrl = trim((string) ($_POST['urlHinhAnh'] ?? ''));
                    if (isset($_FILES['anhLookbook']) && $_FILES['anhLookbook']['error'] === UPLOAD_ERR_OK) {
                        $extension = strtolower(pathinfo((string) $_FILES['anhLookbook']['name'], PATHINFO_EXTENSION));
                        if (!in_array($extension, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                            throw new InvalidArgumentException('Ảnh Lookbook phải là JPG, PNG hoặc WebP.');
                        }
                        $uploadDir = $this->projectRoot . '/frontend/public/uploads/lookbooks/';
                        if (!is_dir($uploadDir) && !mkdir($uploadDir, 0775, true) && !is_dir($uploadDir)) {
                            throw new RuntimeException('Không tạo được thư mục lưu ảnh Lookbook.');
                        }
                        $fileName = 'lookbook_' . bin2hex(random_bytes(8)) . '.' . $extension;
                        if (!move_uploaded_file((string) $_FILES['anhLookbook']['tmp_name'], $uploadDir . $fileName)) {
                            throw new RuntimeException('Không lưu được ảnh Lookbook đã tải lên.');
                        }
                        $imageUrl = '/frontend/public/uploads/lookbooks/' . $fileName;
                    }

                    $category = trim((string)($_POST['danhMuc'] ?? ''));
                    $categoryOptions = ['Đầm & Váy', 'Áo dài truyền thống', 'Áo sơ mi & Áo kiểu', 'Quần & Chân váy', 'Vest, Blazer & Áo khoác', 'Trang phục nam', 'Trang phục trẻ em', 'Đồ bộ & Đồ ngủ', 'Đồng phục', 'Phụ kiện', 'Khác'];
                    if (!in_array($category, $categoryOptions, true)) {
                        throw new InvalidArgumentException('Danh mục thiết kế không hợp lệ.');
                    }
                    if ($category === 'Khác') {
                        $category = trim((string)($_POST['danhMucKhac'] ?? ''));
                        if ($category === '' || mb_strlen($category) > 100) {
                            throw new InvalidArgumentException('Hãy nhập danh mục thiết kế khác (tối đa 100 ký tự).');
                        }
                    }

                    $sizesInput = $_POST['sizes'] ?? [];
                    $sizes = [];
                    $allowedSizes = ['XS', 'S', 'M', 'L', 'XL', 'XXL'];
                    if (is_array($sizesInput)) {
                        foreach ($allowedSizes as $sizeCode) {
                            $row = $sizesInput[$sizeCode] ?? null;
                            if (!is_array($row) || empty($row['enabled'])) continue;
                            $sizes[] = ['SizeCode' => $sizeCode];
                        }
                    }
                    if ($sizes === []) {
                        throw new InvalidArgumentException('Chọn ít nhất một size; hệ thống sẽ tự ước tính lượng vải.');
                    }

                    $data = [
                        'tenLookbook' => trim((string) ($_POST['tenLookbook'] ?? 'Thiết kế mới')),
                        'urlHinhAnh' => $imageUrl ?: '',
                        'danhMuc' => $category,
                        'maBienThe' => (int)($_POST['maBienThe'] ?? 0),
                        'sizes' => $sizes,
                        'giaCongMay' => (float)str_replace([',', ' '], '', (string)($_POST['giaCongMay'] ?? '0')),
                        'moTa' => trim((string) ($_POST['moTa'] ?? '')),
                    ];
                    if ($data['giaCongMay'] < 0 || $data['giaCongMay'] > 100000000) {
                        throw new InvalidArgumentException('Giá công may phải từ 0 đến 100.000.000₫ cho mỗi sản phẩm.');
                    }
                    $this->lookbookModel->createLookbook($currentTailorId, $data);
                    $this->flash('Đã gửi bài Lookbook để Admin thẩm định.');
                    break;

                case 'request_withdraw':
                    $rawAmount = str_replace(['.', ',', ' '], '', (string) ($_POST['soTien'] ?? '0'));
                    $amount = (float) $rawAmount;
                    if ($amount <= 100000) {
                        throw new InvalidArgumentException('Số tiền rút mỗi lần phải lớn hơn 100.000₫.');
                    }
                    $method = (string) ($_POST['hinhThuc'] ?? 'NganHang');
                    if (!in_array($method, ['NganHang', 'MuaVaiAura'], true)) {
                        throw new InvalidArgumentException('Hình thức nhận tiền không hợp lệ.');
                    }
                    $tailor = $this->affiliateModel->getTailorProfile($currentTailorId);
                    if ($method === 'NganHang' && (empty($tailor['NganHang']) || empty($tailor['SoTaiKhoan']))) {
                        throw new InvalidArgumentException('Hồ sơ chưa có tài khoản ngân hàng. Vui lòng nhờ quản trị viên cập nhật trước khi rút về ngân hàng.');
                    }
                    $recipient = $method === 'MuaVaiAura'
                        ? 'Đổi sang số dư mua vải (+10% voucher)'
                        : (($tailor['NganHang'] ?? 'Ngân hàng') . ' - ' . ($tailor['SoTaiKhoan'] ?? 'Chưa có số tài khoản') . ' (' . mb_strtoupper((string) ($tailor['TenChuTaiKhoan'] ?? $tailor['TenNV'] ?? 'Thợ may')) . ')');
                    $result = $this->affiliateModel->createWithdrawalRequest($currentTailorId, $amount, $method, $recipient);
                    $flashType = !empty($result['success']) ? 'success' : 'error';
                    $this->flash((string) ($result['message'] ?? 'Không gửi được yêu cầu rút tiền.'), $flashType);
                    break;

                case 'buy_via_affiliate':
                    $refCode = trim((string) ($_POST['refCode'] ?? ''));
                    $fabricCode = trim((string) ($_POST['maVaiCode'] ?? ''));
                    $meters = (float) ($_POST['soMet'] ?? 0);
                    $unitPrice = (float) ($_POST['donGia'] ?? 0);
                    if ($meters <= 0 || $unitPrice <= 0) {
                        throw new InvalidArgumentException('Số mét vải và đơn giá phải lớn hơn 0.');
                    }
                    $result = $this->affiliateModel->awardCommission($refCode, $fabricCode, $meters, $unitPrice);
                    $flashType = !empty($result['success']) ? 'success' : 'error';
                    $message = !empty($result['success'])
                        ? 'Đã ghi nhận đơn ' . ($result['orderCode'] ?? '') . ' và hoa hồng ' . number_format((float) ($result['hoaHong'] ?? 0), 0, ',', '.') . '₫ cho ' . ($result['tailor']['TenTiemMay'] ?? $result['tailor']['TenNV'] ?? 'thợ may') . '.'
                        : (string) ($result['message'] ?? 'Không ghi nhận được đơn mua.');
                    $this->flash($message, $flashType);
                    break;

                default:
                    throw new InvalidArgumentException('Thao tác Lookbook/Affiliate không hợp lệ.');
            }
        } catch (Throwable $error) {
            $this->flash($error->getMessage(), 'error');
        }

        $requestedWith = strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? ''));
        $accept = strtolower((string) ($_SERVER['HTTP_ACCEPT'] ?? ''));
        if ($requestedWith === 'xmlhttprequest' || strpos($accept, 'application/json') !== false) {
            header('Content-Type: application/json; charset=UTF-8');
            echo json_encode([
                'success' => ($_SESSION['lookbook_flash_type'] ?? 'success') === 'success',
                'message' => $_SESSION['lookbook_flash_message'] ?? 'Đã xử lý xong.',
                'hoaHong' => (float) ($result['hoaHong'] ?? 0),
            ], JSON_UNESCAPED_UNICODE);
            unset($_SESSION['lookbook_flash_message'], $_SESSION['lookbook_flash_type']);
            return;
        }

        $tab = (string) ($_GET['tab'] ?? 'tailor');
        if (!in_array($tab, ['tailor', 'lookbook'], true)) {
            $tab = 'tailor';
        }
        $query = ['module' => 'lookbook', 'tab' => $tab, 'tailor_id' => $currentTailorId];
        $reqAcct = \App\Core\Session::requestedAccountKey();
        if ($reqAcct !== null) {
            $query['_as'] = $reqAcct;
        }
        foreach (['ref', 'fabric', 'category', 'mau_sac', 'keyword'] as $key) {
            if (!empty($_GET[$key])) {
                $query[$key] = (string) $_GET[$key];
            }
        }
        header('Location: index.php?' . http_build_query($query));
        exit;
    }

    private function flash(string $message, string $type = 'success'): void
    {
        $_SESSION['lookbook_flash_message'] = $message;
        $_SESSION['lookbook_flash_type'] = $type;
    }
}
