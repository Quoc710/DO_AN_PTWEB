<?php
declare(strict_types=1);

/**
 * Header & Thanh điều hướng dùng chung cho toàn bộ website khách hàng Tiệm Vải Online.
 * Biến đầu vào tùy chọn:
 *  - $activeNav (string): 'home' | 'catalog' | 'lookbook' | 'tailor' | 'cart' | 'orders' | 'dashboard'
 *  - $activeAffiliate (array|null): ['AffiliateCode' => ..., 'TenTiemMay' => ..., 'TenNV' => ...]
 */
if (!class_exists(\App\Core\Session::class)) {
    $sessionFile = dirname(__DIR__, 3) . '/backend/src/Core/Session.php';
    if (is_file($sessionFile)) {
        require_once $sessionFile;
    }
}
if (class_exists(\App\Core\Session::class)) {
    \App\Core\Session::init();
} elseif (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$activeNav = $activeNav ?? 'home';
$activeAffiliate = $activeAffiliate ?? null;

$preferredSlot = ($activeNav === 'tailor')
    ? 'affiliate'
    : (($activeNav === 'orders') ? 'customer' : null);
if (class_exists(\App\Core\Session::class)) {
    $sessionUser = \App\Core\Session::resolveTabUser($preferredSlot);
    $serverAcctKey = \App\Core\Session::accountKey($sessionUser);
    $activeAccountKeys = \App\Core\Session::activeAccountKeys();
} else {
    $sessionUser = $_SESSION['user'] ?? null;
    $serverAcctKey = '';
    $activeAccountKeys = [];
}
$rawRole = strtolower((string) ($sessionUser['LoaiTK'] ?? $sessionUser['LoaiKhach'] ?? $sessionUser['role'] ?? ''));
$rawViTri = mb_strtolower((string) ($sessionUser['ViTri'] ?? ''), 'UTF-8');
$sessionRoles = is_array($sessionUser['roles'] ?? null) ? $sessionUser['roles'] : [];
$hasAdminRole = false;
foreach ($sessionRoles as $r) {
    $rName = strtolower(is_array($r) ? (string) ($r['TenVaiTro'] ?? '') : (string) $r);
    if ($rName !== '' && (str_contains($rName, 'admin') || str_contains($rName, 'quản trị'))) {
        $hasAdminRole = true;
        break;
    }
}
$isAdmin = ($rawRole === 'admin') || $hasAdminRole || str_contains($rawViTri, 'quản trị');
$isTailor = !$isAdmin && (
    strpos($rawRole, 'affiliate') !== false
    || strpos($rawRole, 'thợ may') !== false
    || strpos($rawRole, 'tho may') !== false
    || strpos($rawRole, 'nhà may') !== false
    || strpos($rawRole, 'nha may') !== false
);
$isAdminView = $isAdmin;

$isLoggedIn = is_array($sessionUser) && !empty($sessionUser);
$displayName = $isLoggedIn
    ? (string) ($sessionUser['TenKH'] ?? $sessionUser['TenNV'] ?? $sessionUser['TenTK'] ?? 'Thành viên')
    : 'Khách';
$userEmail = $isLoggedIn
    ? (string) ($sessionUser['Email'] ?? $sessionUser['TenTK'] ?? '')
    : '';
$roleLabel = $isAdmin ? 'Quản trị viên' : ($isTailor ? 'Đối tác Thợ may' : ($isLoggedIn ? 'Khách hàng' : 'Khách'));
$firstLetter = mb_strtoupper(mb_substr(trim($displayName) !== '' ? trim($displayName) : 'K', 0, 1, 'UTF-8'));
$sessionIdentityKey = $isLoggedIn
    ? (string) ($sessionUser['TenTK'] ?? $sessionUser['Email'] ?? $sessionUser['MaTK'] ?? $sessionUser['MaKH'] ?? '')
    : '';

$navItems = [
    'home'     => ['Trang chủ', '/index.php?module=storefront', 'fa-house'],
    'catalog'  => ['Kho vải', '/index.php?module=storefront&page=catalog', 'fa-swatchbook'],
    'lookbook' => ['Lookbook', '/index.php?module=lookbook&tab=lookbook', 'fa-images'],
];
?>
<?php if ($isAdmin): ?>
<!-- Thanh chế độ Xem trước của Quản trị viên (không mua hàng bằng tài khoản Admin) -->
<div class="bg-indigo-950 text-white text-xs border-b border-indigo-900">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-2 flex flex-wrap items-center justify-between gap-2">
        <div class="flex items-center gap-2">
            <span class="inline-flex items-center justify-center w-5 h-5 rounded-full bg-indigo-500/30 text-indigo-200">
                <i class="fa-solid fa-eye text-[10px]"></i>
            </span>
            <span>
                <strong class="text-indigo-200">Chế độ Xem trước Quản trị viên</strong>
                <span class="text-slate-300 hidden sm:inline"> · Tài khoản Admin dùng để kiểm tra hiển thị &amp; chỉnh sửa sản phẩm (ẩn chức năng đặt mua).</span>
            </span>
        </div>
        <a href="/index.php?module=admin"
           class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg bg-white text-slate-950 hover:bg-indigo-100 text-[11px] font-extrabold transition shrink-0">
            <i class="fa-solid fa-gauge-high text-indigo-600"></i> Quay về Trung tâm Admin
        </a>
    </div>
</div>
<?php else: ?>
<!-- Thanh thông báo Affiliate Referral (tự hiển thị khi có ?ref=... hoặc đã lưu trong phiên) -->
<div id="auraRefBanner" class="<?= $activeAffiliate ? '' : 'hidden' ?> bg-slate-900 text-white text-xs border-b border-slate-800">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-2 flex flex-wrap items-center justify-between gap-2">
        <div class="flex items-center gap-2">
            <span class="inline-flex items-center justify-center w-5 h-5 rounded-full bg-emerald-500/20 text-emerald-400">
                <i class="fa-solid fa-handshake-angle text-[10px]"></i>
            </span>
            <span>
                Đang mua sắm qua giới thiệu của
                <strong id="auraRefTailorName" class="text-emerald-300">
                    <?= htmlspecialchars((string) ($activeAffiliate['TenTiemMay'] ?? $activeAffiliate['TenNV'] ?? 'Đối tác Thợ May'), ENT_QUOTES, 'UTF-8') ?>
                </strong>
                <span class="text-slate-400 ml-1">
                    (Mã: <code id="auraRefCodeText" class="font-bold text-white"><?= htmlspecialchars((string) ($activeAffiliate['AffiliateCode'] ?? ''), ENT_QUOTES, 'UTF-8') ?></code>)
                </span>
            </span>
        </div>
        <button type="button" id="auraClearRefBtn" class="text-[11px] text-slate-400 hover:text-white transition underline underline-offset-2">
            Bỏ mã giới thiệu
        </button>
    </div>
</div>
<?php endif; ?>

<!-- Header chính dùng chung -->
<header class="sticky top-0 z-40 bg-white/95 backdrop-blur-md border-b border-slate-200/90">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex items-center justify-between h-16 gap-3">

            <!-- Logo thương hiệu -->
            <a href="/index.php?module=storefront" class="flex items-center gap-3 shrink-0 group">
                <div class="w-10 h-10 rounded-xl bg-slate-900 text-white flex items-center justify-center font-extrabold text-sm tracking-tight shadow-sm group-hover:bg-indigo-600 transition-colors">
                    TV
                </div>
                <div class="leading-tight">
                    <div class="font-extrabold text-slate-900 tracking-tight text-base">TIỆM VẢI ONLINE</div>
                    <div class="text-[10px] font-semibold uppercase tracking-[0.14em] text-indigo-600">Kho Vải &amp; Đặt May</div>
                </div>
            </a>

            <!-- Menu điều hướng chính (Desktop) -->
            <nav class="hidden lg:flex items-center gap-1 bg-slate-100/90 p-1 rounded-xl border border-slate-200/80" aria-label="Điều hướng chính">
                <?php foreach ($navItems as $key => [$label, $href, $icon]): ?>
                    <?php $isActive = ($activeNav === $key); ?>
                    <a href="<?= htmlspecialchars($href, ENT_QUOTES, 'UTF-8') ?>"
                       class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg text-sm font-semibold transition-all <?= $isActive ? 'bg-slate-900 text-white shadow-sm' : 'text-slate-600 hover:text-slate-900 hover:bg-white/70' ?>">
                        <i class="fa-solid <?= $icon ?> text-xs <?= $isActive ? 'text-indigo-300' : 'text-slate-400' ?>"></i>
                        <span><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></span>
                    </a>
                <?php endforeach; ?>
                <a id="auraNavTailorDesktop"
                   href="/index.php?module=lookbook&amp;tab=tailor"
                   class="<?= $isTailor ? 'inline-flex' : 'hidden' ?> items-center gap-2 px-3.5 py-2 rounded-lg text-sm font-semibold transition-all <?= $activeNav === 'tailor' ? 'bg-slate-900 text-white shadow-sm' : 'text-emerald-700 hover:text-emerald-900 hover:bg-white/70' ?>">
                    <i class="fa-solid fa-scissors text-xs <?= $activeNav === 'tailor' ? 'text-emerald-300' : 'text-emerald-600' ?>"></i>
                    <span>Cổng Thợ May</span>
                </a>
            </nav>

            <!-- Cụm chức năng bên phải -->
            <div class="flex items-center gap-2 sm:gap-3">
                <!-- Tìm nhanh trên desktop -->
                <form action="/index.php" method="GET" class="hidden xl:flex items-center relative">
                    <input type="hidden" name="module" value="storefront">
                    <input type="hidden" name="page" value="catalog">
                    <i class="fa-solid fa-magnifying-glass text-xs text-slate-400 absolute left-3 pointer-events-none"></i>
                    <input type="search"
                           name="q"
                           value="<?= htmlspecialchars((string) ($_GET['q'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                           placeholder="Tìm vải Linen, Lụa, SKU..."
                           class="w-48 focus:w-60 transition-all pl-8 pr-3 py-1.5 text-xs rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-slate-400 focus:ring-0">
                </form>

                <!-- Nút quay về Admin Portal nổi bật (chỉ hiện khi là Admin) -->
                <a id="auraTopAdminBtn"
                   href="/index.php?module=admin"
                   class="<?= $isAdmin ? 'inline-flex' : 'hidden' ?> items-center gap-1.5 px-3 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold transition shadow-sm shrink-0"
                   title="Quay lại Trung tâm Quản trị Admin">
                    <i class="fa-solid fa-gauge-high"></i>
                    <span class="hidden md:inline">Admin</span>
                </a>

                <!-- Nút Giỏ hàng (ẩn với tài khoản Admin) -->
                <?php if (!$isAdmin): ?>
                <a href="/index.php?module=cart"
                   class="relative inline-flex items-center gap-2 px-3 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold transition shadow-sm"
                   title="Mở giỏ hàng">
                    <i class="fa-solid fa-bag-shopping text-indigo-300"></i>
                    <span class="hidden sm:inline">Giỏ hàng</span>
                    <span id="auraHeaderCartCount"
                          class="min-w-[18px] h-[18px] px-1 rounded-full bg-rose-500 text-white text-[10px] font-extrabold inline-flex items-center justify-center">0</span>
                </a>
                <?php endif; ?>

                <!-- Cụm Tài khoản -->
                <div id="auraAuthGuest" class="<?= $isLoggedIn ? 'hidden' : 'flex' ?> items-center gap-1.5">
                    <a href="/index.php?module=auth"
                       class="px-3 py-2 rounded-xl border border-slate-200 hover:border-slate-300 hover:bg-slate-50 text-slate-700 text-xs font-bold transition whitespace-nowrap">
                        Đăng nhập
                    </a>
                    <a href="/index.php?module=register"
                       class="hidden sm:inline-flex px-3 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold transition shadow-xs whitespace-nowrap">
                        Đăng ký
                    </a>
                </div>

                <div id="auraAuthUser" class="<?= $isLoggedIn ? 'relative' : 'hidden relative' ?>">
                    <button type="button" id="auraUserMenuBtn"
                            class="flex items-center gap-2 p-1 pr-2.5 rounded-xl border border-slate-200 hover:border-slate-300 bg-white transition">
                        <span id="auraUserAvatar" class="w-8 h-8 rounded-lg bg-slate-900 text-white text-xs font-extrabold inline-flex items-center justify-center">
                            <?= htmlspecialchars($firstLetter, ENT_QUOTES, 'UTF-8') ?>
                        </span>
                        <span class="hidden md:flex flex-col text-left leading-tight">
                            <span id="auraUserName" class="text-xs font-bold text-slate-900 max-w-[115px] truncate"><?= htmlspecialchars($displayName, ENT_QUOTES, 'UTF-8') ?></span>
                            <span id="auraUserRole" class="text-[10px] font-semibold text-indigo-600"><?= htmlspecialchars($roleLabel, ENT_QUOTES, 'UTF-8') ?></span>
                        </span>
                        <i class="fa-solid fa-chevron-down text-[10px] text-slate-400"></i>
                    </button>

                    <!-- Dropdown tài khoản -->
                    <div id="auraUserDropdown" class="hidden absolute right-0 mt-2 w-60 rounded-2xl bg-white border border-slate-200 shadow-xl py-2 z-50">
                        <div class="px-4 py-2.5 border-b border-slate-100">
                            <div id="auraDropName" class="text-sm font-bold text-slate-900 truncate"><?= htmlspecialchars($displayName, ENT_QUOTES, 'UTF-8') ?></div>
                            <div id="auraDropEmail" class="text-xs text-slate-500 truncate"><?= htmlspecialchars($userEmail, ENT_QUOTES, 'UTF-8') ?></div>
                        </div>
                        <div class="py-1 text-sm text-slate-700">
                            <a href="/index.php?module=dashboard" class="flex items-center gap-2.5 px-4 py-2 hover:bg-slate-50 font-medium">
                                <i class="fa-regular fa-id-badge w-4 text-slate-400"></i> <?= $isAdmin ? 'Hồ sơ quản trị' : 'Hồ sơ cá nhân' ?>
                            </a>
                            <?php if (!$isAdmin): ?>
                            <a href="/index.php?module=don-hang" class="flex items-center gap-2.5 px-4 py-2 hover:bg-slate-50 font-medium">
                                <i class="fa-solid fa-box-open w-4 text-slate-400"></i> Đơn hàng của tôi
                            </a>
                            <?php else: ?>
                            <a href="/index.php?module=admin&amp;section=don-hang-online" class="flex items-center gap-2.5 px-4 py-2 hover:bg-slate-50 font-medium">
                                <i class="fa-solid fa-boxes-packing w-4 text-indigo-500"></i> Xử lý Đơn Online
                            </a>
                            <?php endif; ?>
                            <a id="auraDropTailorLink" href="/index.php?module=lookbook&tab=tailor" class="<?= $isTailor ? 'flex' : 'hidden' ?> items-center gap-2.5 px-4 py-2 hover:bg-emerald-50 text-emerald-700 font-semibold">
                                <i class="fa-solid fa-scissors w-4"></i> Cổng Thợ May (Affiliate)
                            </a>
                            <a id="auraDropAdminLink" href="/index.php?module=admin" class="<?= $isAdmin ? 'flex' : 'hidden' ?> items-center gap-2.5 px-4 py-2 hover:bg-indigo-50 text-indigo-700 font-semibold">
                                <i class="fa-solid fa-gauge-high w-4"></i> Trung tâm Quản trị Admin
                            </a>
                        </div>
                        <div class="border-t border-slate-100 pt-1">
                            <a href="/index.php?module=auth" class="w-full text-left flex items-center gap-2.5 px-4 py-2 text-sm font-semibold text-indigo-700 hover:bg-indigo-50">
                                <i class="fa-solid fa-repeat w-4"></i> Đổi tài khoản (tab này)
                            </a>
                            <button type="button" id="auraLogoutBtn" class="w-full text-left flex items-center gap-2.5 px-4 py-2 text-sm font-semibold text-rose-600 hover:bg-rose-50">
                                <i class="fa-solid fa-arrow-right-from-bracket w-4"></i> Đăng xuất
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Nút mở menu Mobile -->
                <button type="button" id="auraMobileMenuBtn"
                        class="lg:hidden w-9 h-9 rounded-xl border border-slate-200 flex items-center justify-center text-slate-700 hover:bg-slate-100"
                        aria-label="Mở menu">
                    <i class="fa-solid fa-bars"></i>
                </button>
            </div>
        </div>

        <!-- Menu Mobile -->
        <div id="auraMobileMenu" class="hidden lg:hidden pb-4 pt-2 border-t border-slate-100 space-y-2">
            <form action="/index.php" method="GET" class="relative">
                <input type="hidden" name="module" value="storefront">
                <input type="hidden" name="page" value="catalog">
                <i class="fa-solid fa-magnifying-glass text-xs text-slate-400 absolute left-3 top-1/2 -translate-y-1/2"></i>
                <input type="search" name="q" value="<?= htmlspecialchars((string) ($_GET['q'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                       placeholder="Tìm vải Linen, Lụa, Cotton..."
                       class="w-full pl-9 pr-3 py-2 text-sm rounded-xl border border-slate-200 bg-slate-50">
            </form>
            <div class="grid grid-cols-2 gap-1.5">
                <?php foreach ($navItems as $key => [$label, $href, $icon]): ?>
                    <?php $isActive = ($activeNav === $key); ?>
                    <a href="<?= htmlspecialchars($href, ENT_QUOTES, 'UTF-8') ?>"
                       class="flex items-center gap-2 px-3 py-2.5 rounded-xl text-sm font-semibold <?= $isActive ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-700' ?>">
                        <i class="fa-solid <?= $icon ?> text-xs"></i>
                        <span><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></span>
                    </a>
                <?php endforeach; ?>
                <a id="auraNavTailorMobile"
                   href="/index.php?module=lookbook&amp;tab=tailor"
                   class="<?= $isTailor ? 'flex' : 'hidden' ?> items-center gap-2 px-3 py-2.5 rounded-xl text-sm font-semibold <?= $activeNav === 'tailor' ? 'bg-slate-900 text-white' : 'bg-emerald-50 text-emerald-800' ?>">
                    <i class="fa-solid fa-scissors text-xs"></i>
                    <span>Cổng Thợ May</span>
                </a>
            </div>
        </div>
    </div>
</header>

<!-- Toast thông báo nhanh dùng chung -->
<div id="auraToastContainer" class="fixed bottom-5 right-5 z-50 flex flex-col gap-2 pointer-events-none"></div>

<script>
(function () {
    'use strict';

    const CART_KEY = 'aura_lookbook_cart';
    const REF_KEY = 'aura_affiliate_ref';
    const REF_NAME_KEY = 'aura_affiliate_name';

    // 1. Đồng bộ số lượng giỏ hàng trên Header
    function syncHeaderCartBadge() {
        const badge = document.getElementById('auraHeaderCartCount');
        if (!badge) return;
        try {
            const list = JSON.parse(localStorage.getItem(CART_KEY) || '[]');
            const count = Array.isArray(list) ? list.length : 0;
            badge.textContent = count > 99 ? '99+' : String(count);
        } catch (e) {
            badge.textContent = '0';
        }
    }

    // 2. Bắt và lưu mã giới thiệu Affiliate (?ref=...) xuyên suốt phiên mua hàng
    function initAffiliateRef() {
        const params = new URLSearchParams(window.location.search);
        const urlRef = (params.get('ref') || '').trim();
        const serverRef = (document.getElementById('auraRefCodeText')?.textContent || '').trim();
        const serverName = (document.getElementById('auraRefTailorName')?.textContent || '').trim();

        if (urlRef) {
            localStorage.setItem(REF_KEY, urlRef);
            if (serverRef === urlRef && serverName) {
                localStorage.setItem(REF_NAME_KEY, serverName);
            } else {
                localStorage.setItem(REF_NAME_KEY, 'Đối tác Thợ May (' + urlRef + ')');
            }
        }

        const storedRef = (localStorage.getItem(REF_KEY) || '').trim();
        const storedName = (localStorage.getItem(REF_NAME_KEY) || '').trim();
        const banner = document.getElementById('auraRefBanner');
        const codeEl = document.getElementById('auraRefCodeText');
        const nameEl = document.getElementById('auraRefTailorName');

        if (storedRef && banner && codeEl && nameEl) {
            codeEl.textContent = storedRef;
            if (!serverName || serverRef !== storedRef) {
                nameEl.textContent = storedName || 'Đối tác Thợ May';
            }
            banner.classList.remove('hidden');
        }

        const clearBtn = document.getElementById('auraClearRefBtn');
        if (clearBtn) {
            clearBtn.addEventListener('click', function () {
                localStorage.removeItem(REF_KEY);
                localStorage.removeItem(REF_NAME_KEY);
                if (banner) banner.classList.add('hidden');
                if (window.auraToast) window.auraToast('Đã bỏ mã giới thiệu Affiliate.', 'info');
            });
        }
    }

    // Helper toàn cục để các trang đọc refCode hiện hành
    window.getAuraAffiliateRef = function () {
        const params = new URLSearchParams(window.location.search);
        const urlRef = (params.get('ref') || '').trim();
        if (urlRef) return urlRef;
        try {
            return (localStorage.getItem(REF_KEY) || '').trim();
        } catch (e) {
            return '';
        }
    };

    // Helper Toast dùng chung
    window.auraToast = function (message, type) {
        const container = document.getElementById('auraToastContainer');
        if (!container) return;
        const tone = type === 'error'
            ? 'bg-rose-600 text-white'
            : (type === 'info' ? 'bg-slate-900 text-white' : 'bg-emerald-600 text-white');
        const icon = type === 'error'
            ? 'fa-circle-exclamation'
            : (type === 'info' ? 'fa-circle-info' : 'fa-circle-check');

        const el = document.createElement('div');
        el.className = 'pointer-events-auto flex items-center gap-2.5 px-4 py-3 rounded-xl shadow-xl text-sm font-semibold transition-all duration-300 ' + tone;
        el.innerHTML = '<i class="fa-solid ' + icon + '"></i><span></span>';
        el.querySelector('span').textContent = message;
        container.appendChild(el);

        setTimeout(function () {
            el.style.opacity = '0';
            el.style.transform = 'translateY(8px)';
            setTimeout(function () { el.remove(); }, 280);
        }, 3200);
    };

    // 3. Đồng bộ phiên theo từng tab: PHP Session + AuraTabSession (sessionStorage) là nguồn chân lý duy nhất.
    const HAS_PHP_SESSION = <?= $isLoggedIn ? 'true' : 'false' ?>;
    const PHP_SESSION_ACCT = <?= json_encode($serverAcctKey, JSON_UNESCAPED_UNICODE) ?>;
    const PHP_ACTIVE_ACCTS = <?= json_encode($activeAccountKeys, JSON_UNESCAPED_UNICODE) ?>;
    const PHP_SESSION_ID = <?= json_encode($sessionIdentityKey, JSON_UNESCAPED_UNICODE) ?>;
    if (window.AuraTabSession) {
        window.AuraTabSession.syncFromServer(PHP_SESSION_ACCT, PHP_ACTIVE_ACCTS);
    }
    const PHP_SESSION_SUMMARY = <?= json_encode($isLoggedIn ? [
        'MaTK' => $sessionUser['MaTK'] ?? null,
        'MaKH' => $sessionUser['MaKH'] ?? null,
        'MaNV' => $sessionUser['MaNV'] ?? null,
        'TenTK' => $sessionUser['TenTK'] ?? null,
        'TenNV' => $sessionUser['TenNV'] ?? null,
        'TenKH' => $sessionUser['TenKH'] ?? null,
        'Email' => $sessionUser['Email'] ?? null,
        'SDT' => $sessionUser['SDT'] ?? null,
        'DiaChiMacDinh' => $sessionUser['DiaChiMacDinh'] ?? null,
        'LoaiTK' => $isAdmin ? 'admin' : ($isTailor ? 'affiliate' : ($sessionUser['LoaiTK'] ?? 'khach_hang')),
        'ViTri' => $sessionUser['ViTri'] ?? null,
    ] : null, JSON_UNESCAPED_UNICODE) ?>;

    function syncAuthHeader() {
        try {
            if (HAS_PHP_SESSION && PHP_SESSION_SUMMARY) {
                const cached = JSON.parse(localStorage.getItem('aura_user') || 'null');
                const cachedId = cached ? String(cached.TenTK || cached.Email || cached.MaTK || cached.MaKH || '') : '';
                if (!cached || cachedId !== PHP_SESSION_ID) {
                    localStorage.removeItem('aura_token');
                }
                localStorage.setItem('aura_user', JSON.stringify(PHP_SESSION_SUMMARY));
            } else {
                // Nếu PHP Session đã đăng xuất/hết hạn -> dọn sạch localStorage cũ để không nhảy tài khoản
                localStorage.removeItem('aura_token');
                localStorage.removeItem('aura_user');
            }
        } catch (e) {}
    }

    // 4. Dropdown & Mobile Menu & Logout
    document.addEventListener('DOMContentLoaded', function () {
        syncHeaderCartBadge();
        initAffiliateRef();
        syncAuthHeader();

        const menuBtn = document.getElementById('auraUserMenuBtn');
        const dropdown = document.getElementById('auraUserDropdown');
        if (menuBtn && dropdown) {
            menuBtn.addEventListener('click', function (e) {
                e.stopPropagation();
                dropdown.classList.toggle('hidden');
            });
            document.addEventListener('click', function (e) {
                if (!dropdown.contains(e.target) && !menuBtn.contains(e.target)) {
                    dropdown.classList.add('hidden');
                }
            });
        }

        const mobileBtn = document.getElementById('auraMobileMenuBtn');
        const mobileMenu = document.getElementById('auraMobileMenu');
        if (mobileBtn && mobileMenu) {
            mobileBtn.addEventListener('click', function () {
                mobileMenu.classList.toggle('hidden');
            });
        }

        const logoutBtn = document.getElementById('auraLogoutBtn');
        if (logoutBtn) {
            logoutBtn.addEventListener('click', async function () {
                try {
                    await fetch('/api/tai-khoan/logout', { method: 'POST', credentials: 'include' });
                } catch (e) {}
                if (window.AuraTabSession) window.AuraTabSession.clear();
                localStorage.removeItem('aura_token');
                localStorage.removeItem('aura_user');
                window.location.href = '/index.php?module=auth';
            });
        }
    });

    window.addEventListener('storage', function (e) {
        if (e.key === CART_KEY) syncHeaderCartBadge();
    });
    window.addEventListener('aura:cart-updated', syncHeaderCartBadge);
})();
</script>
