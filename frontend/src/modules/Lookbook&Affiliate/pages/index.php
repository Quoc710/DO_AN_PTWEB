<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$componentsDir = dirname(__DIR__, 3) . '/components';
$activeNav = ($tab === 'tailor') ? 'tailor' : 'lookbook';
$pageTitle = ($tab === 'tailor')
    ? 'Cổng Thợ May (Affiliate) — Tiệm Vải Online'
    : 'Lookbook Cảm Hứng & Đặt May — Tiệm Vải Online';

$bankName = trim((string) ($tailor['NganHang'] ?? ''));
$bankAccount = trim((string) ($tailor['SoTaiKhoan'] ?? ''));
$accountHolder = trim((string) ($tailor['TenChuTaiKhoan'] ?? ''));
$hasBankDetails = $bankName !== '' && $bankAccount !== '' && $accountHolder !== '';

// Xây URL gốc cho link giới thiệu Affiliate của thợ may
$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host = (string) ($_SERVER['HTTP_HOST'] ?? 'localhost:8092');
$siteOrigin = $scheme . '://' . $host;
$tailorRefCode = trim((string) ($tailor['AffiliateCode'] ?? ''));
$storefrontRefUrl = $tailorRefCode !== '' ? ($siteOrigin . '/index.php?module=storefront&ref=' . rawurlencode($tailorRefCode)) : '';
$lookbookRefUrl = $tailorRefCode !== '' ? ($siteOrigin . '/index.php?module=lookbook&tab=lookbook&ref=' . rawurlencode($tailorRefCode)) : '';

$tailoringStatusLabels = [
    'cho_thanh_toan'     => ['Chờ thanh toán', 'bg-amber-50 text-amber-700 border-amber-200'],
    'da_thanh_toan'      => ['Đã thanh toán · Chờ may', 'bg-indigo-50 text-indigo-700 border-indigo-200'],
    'dang_xu_ly'         => ['Đang may đo', 'bg-purple-50 text-purple-700 border-purple-200'],
    'da_may_xong'        => ['Đã may xong · Chờ Kho Tiệm Vải Online nhận', 'bg-fuchsia-50 text-fuchsia-700 border-fuchsia-200'],
    'dang_dong_goi'      => ['Kho Tiệm Vải Online đã nhận & đóng gói', 'bg-sky-50 text-sky-700 border-sky-200'],
    'da_van_chuyen'      => ['Đã bàn giao ĐVVC', 'bg-cyan-50 text-cyan-700 border-cyan-200'],
    'dang_giao'          => ['Đang giao cho khách', 'bg-violet-50 text-violet-700 border-violet-200'],
    'cho_khach_xac_nhan' => ['ĐVVC đã giao · Chờ khách xác nhận', 'bg-teal-50 text-teal-800 border-teal-300'],
    'da_giao'            => ['Đã giao thành công', 'bg-emerald-100 text-emerald-800 border-emerald-200'],
    'hoan_tat'           => ['Đã hoàn tất', 'bg-emerald-100 text-emerald-800 border-emerald-200'],
    'da_huy'             => ['Đã hủy', 'bg-rose-50 text-rose-700 border-rose-200'],
];

require $componentsDir . '/layout_head.php';
require $componentsDir . '/site_header.php';
?>

<!-- Flash Toast từ Server nếu có -->
<?php if (!empty($flashMsg)): ?>
<div id="serverFlashToast" class="fixed top-20 right-5 z-50 max-w-md flex items-center gap-3 px-4 py-3.5 rounded-2xl shadow-xl border text-xs sm:text-sm font-semibold <?= $flashType === 'success' ? 'bg-emerald-600 text-white border-emerald-500' : ($flashType === 'warning' ? 'bg-amber-500 text-slate-950 border-amber-400' : 'bg-rose-600 text-white border-rose-500') ?>">
    <i class="fa-solid <?= $flashType === 'success' ? 'fa-circle-check' : 'fa-circle-exclamation' ?> text-base shrink-0"></i>
    <span class="leading-snug"><?= htmlspecialchars((string) $flashMsg, ENT_QUOTES, 'UTF-8') ?></span>
    <button type="button" onclick="this.parentElement.remove()" class="ml-auto opacity-80 hover:opacity-100 pl-2"><i class="fa-solid fa-xmark"></i></button>
</div>
<?php endif; ?>

<main class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-8">

    <?php if ($tab === 'tailor'): ?>
    <!-- ========================================================================= -->
    <!-- CỔNG THỢ MAY (AFFILIATE PORTAL)                                           -->
    <!-- ========================================================================= -->
    <?php if (!is_array($tailor)): ?>
        <section class="max-w-2xl mx-auto bg-white border border-amber-200 rounded-3xl p-10 mt-8 text-center shadow-sm">
            <div class="w-14 h-14 mx-auto rounded-2xl bg-amber-50 text-amber-600 flex items-center justify-center text-xl mb-4">
                <i class="fa-solid fa-triangle-exclamation"></i>
            </div>
            <h1 class="text-xl font-extrabold text-slate-900">Chưa tải được hồ sơ Thợ May</h1>
            <p class="text-sm text-slate-600 mt-2"><?= htmlspecialchars((string) ($flashMsg ?? 'Vui lòng tải lại trang sau ít phút.'), ENT_QUOTES, 'UTF-8') ?></p>
            <div class="mt-6 flex items-center justify-center gap-3">
                <a href="/index.php?module=lookbook&amp;tab=tailor" class="px-5 py-2.5 rounded-xl bg-slate-900 text-white text-xs font-bold">Tải lại</a>
                <a href="/index.php?module=storefront" class="px-5 py-2.5 rounded-xl border border-slate-200 text-slate-700 text-xs font-bold">Về Trang chủ</a>
            </div>
        </section>
    <?php else: ?>
        <!-- 1. HERO DASHBOARD THỢ MAY + LINK TIẾP THỊ AFFILIATE -->
        <section class="rounded-3xl bg-gradient-to-br from-slate-950 via-slate-900 to-indigo-950 text-white p-6 sm:p-8 shadow-xl mb-8 relative overflow-hidden">
            <div class="absolute inset-0 opacity-20 pointer-events-none"
                 style="background-image: radial-gradient(circle at 85% 20%, #10b981 0%, transparent 45%), radial-gradient(circle at 15% 85%, #6366f1 0%, transparent 45%);"></div>

            <div class="relative grid grid-cols-1 lg:grid-cols-12 gap-6 items-center">
                <div class="lg:col-span-7 space-y-3">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="px-2.5 py-1 rounded-lg bg-emerald-500/20 border border-emerald-400/30 text-emerald-300 text-[11px] font-bold uppercase tracking-wider">
                            <i class="fa-solid fa-scissors mr-1"></i> Cổng Đối Tác Thợ May
                        </span>
                        <?php if (!empty($tailor['CapBac'])): ?>
                            <span class="px-2.5 py-1 rounded-lg bg-amber-500/20 border border-amber-400/30 text-amber-200 text-[11px] font-bold">
                                <?= htmlspecialchars((string) $tailor['CapBac'], ENT_QUOTES, 'UTF-8') ?>
                            </span>
                        <?php endif; ?>
                        <?php if ($tailorRefCode !== ''): ?>
                            <span class="px-2.5 py-1 rounded-lg bg-white/10 border border-white/15 text-xs font-mono font-bold text-white">
                                Ref: <?= htmlspecialchars($tailorRefCode, ENT_QUOTES, 'UTF-8') ?>
                            </span>
                        <?php endif; ?>
                    </div>

                    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight">
                        <?= htmlspecialchars((string) ($tailor['TenTiemMay'] ?: $tailor['TenNV']), ENT_QUOTES, 'UTF-8') ?>
                    </h1>
                    <p class="text-xs sm:text-sm text-slate-300 max-w-2xl leading-relaxed">
                        Chia sẻ link giới thiệu kho vải hoặc Lookbook để nhận hoa hồng tự động khi đơn hoàn tất, theo dõi đơn đặt may và quản lý rút tiền nhanh qua VietQR.
                    </p>

                    <!-- Công cụ chia sẻ Link Affiliate 1-click -->
                    <?php if ($tailorRefCode !== ''): ?>
                    <div class="pt-2 flex flex-wrap gap-2.5">
                        <button type="button"
                                onclick="copyAffiliateUrl('<?= htmlspecialchars($storefrontRefUrl, ENT_QUOTES, 'UTF-8') ?>', 'Cửa hàng vải')"
                                class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 text-xs font-extrabold transition shadow-sm">
                            <i class="fa-solid fa-link"></i>
                            <span>Copy link Kho vải (?ref)</span>
                        </button>
                        <button type="button"
                                onclick="copyAffiliateUrl('<?= htmlspecialchars($lookbookRefUrl, ENT_QUOTES, 'UTF-8') ?>', 'Lookbook')"
                                class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white/10 hover:bg-white/20 border border-white/20 text-white text-xs font-bold transition">
                            <i class="fa-solid fa-images text-indigo-300"></i>
                            <span>Copy link Lookbook</span>
                        </button>
                        <button type="button"
                                onclick="showQrModal('<?= htmlspecialchars((string) ($tailor['TenTiemMay'] ?: $tailor['TenNV']), ENT_QUOTES, 'UTF-8') ?>', '<?= htmlspecialchars($storefrontRefUrl, ENT_QUOTES, 'UTF-8') ?>')"
                                class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white/10 hover:bg-white/20 border border-white/20 text-white text-xs font-bold transition">
                            <i class="fa-solid fa-qrcode text-emerald-300"></i>
                            <span>Lấy mã QR</span>
                        </button>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Thẻ Tài khoản thụ hưởng -->
                <div class="lg:col-span-5">
                    <div class="rounded-2xl bg-white/10 backdrop-blur border border-white/15 p-5 space-y-3">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[11px] font-bold uppercase tracking-wider text-slate-300">Tài khoản nhận hoa hồng</span>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold <?= $hasBankDetails ? 'bg-emerald-500/20 text-emerald-300' : 'bg-amber-500/20 text-amber-200' ?>">
                                <?= $hasBankDetails ? 'Đã liên kết' : 'Chưa cập nhật' ?>
                            </span>
                        </div>

                        <?php if ($hasBankDetails): ?>
                            <div>
                                <div class="text-base font-extrabold text-white"><?= htmlspecialchars($bankName, ENT_QUOTES, 'UTF-8') ?></div>
                                <div class="text-sm font-mono text-indigo-200 mt-0.5">•••• <?= htmlspecialchars(substr($bankAccount, -4), ENT_QUOTES, 'UTF-8') ?></div>
                                <div class="text-xs text-slate-300 mt-1">Chủ TK: <strong class="text-white"><?= htmlspecialchars($accountHolder, ENT_QUOTES, 'UTF-8') ?></strong></div>
                            </div>
                        <?php else: ?>
                            <p class="text-xs text-amber-200 leading-relaxed">
                                Bạn chưa thêm số tài khoản ngân hàng để nhận rút tiền VietQR từ Admin.
                            </p>
                        <?php endif; ?>

                        <button type="button" onclick="openPayoutAccountModal()"
                                class="w-full py-2.5 px-4 rounded-xl bg-white text-slate-950 hover:bg-indigo-50 text-xs font-extrabold transition flex items-center justify-center gap-2">
                            <i class="fa-solid <?= $hasBankDetails ? 'fa-pen-to-square' : 'fa-plus' ?>"></i>
                            <span><?= $hasBankDetails ? 'Cập nhật tài khoản ngân hàng' : 'Thêm tài khoản ngân hàng' ?></span>
                        </button>
                    </div>
                </div>
            </div>
        </section>

        <!-- 2. BỘ 3 THẺ KPI CHÍNH -->
        <section class="grid grid-cols-1 md:grid-cols-3 gap-5 mb-8">
            <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm flex flex-col justify-between">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Tổng thu nhập tích lũy (Hoa hồng + Công may)</span>
                    <span class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                        <i class="fa-solid fa-sack-dollar"></i>
                    </span>
                </div>
                <div class="text-3xl font-extrabold text-slate-900 mt-3">
                    <?= number_format((float) ($tailor['TongTichLuy'] ?? 0), 0, ',', '.') ?>₫
                </div>
                <div class="text-xs text-emerald-700 font-semibold mt-2">
                    <i class="fa-solid fa-arrow-trend-up mr-1"></i> Tự động cộng 5% hoa hồng vải &amp; 100% tiền công may khi hoàn tất đơn
                </div>
            </div>

            <?php
                $walletBalance = (float) ($tailor['SoTienHoaHong'] ?? 0);
                $reservedBalance = (float) ($tailor['TienDangChoRut'] ?? 0);
                $availableBalance = isset($tailor['SoDuKhaDung'])
                    ? (float) $tailor['SoDuKhaDung']
                    : max(0.0, $walletBalance - $reservedBalance);
                $canWithdraw = $availableBalance > 100000;
                $defaultWithdrawVal = $canWithdraw
                    ? number_format(min(500000, (int) floor($availableBalance)), 0, ',', '.')
                    : '';
            ?>
            <div class="bg-white p-6 rounded-2xl border-2 border-indigo-500/40 shadow-sm flex flex-col justify-between relative">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Số dư ví khả dụng</span>
                    <?php if ($canWithdraw): ?>
                        <span class="px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-extrabold">Sẵn sàng rút</span>
                    <?php elseif ($reservedBalance > 0): ?>
                        <span class="px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-800 text-[10px] font-extrabold">Đang chờ duyệt rút</span>
                    <?php else: ?>
                        <span class="px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-600 text-[10px] font-extrabold">Tối thiểu &gt; 100.000₫</span>
                    <?php endif; ?>
                </div>
                <div class="text-3xl font-extrabold text-indigo-600 mt-3">
                    <?= number_format($availableBalance, 0, ',', '.') ?>₫
                </div>
                <?php if ($reservedBalance > 0): ?>
                    <div class="mt-2 rounded-lg bg-amber-50 border border-amber-200 px-2.5 py-1.5 text-[11px] text-amber-800 leading-snug">
                        Đang giữ chỗ chờ xử lý: <strong><?= number_format($reservedBalance, 0, ',', '.') ?>₫</strong> · Tổng ví: <strong><?= number_format($walletBalance, 0, ',', '.') ?>₫</strong>
                    </div>
                <?php else: ?>
                    <div class="text-xs text-slate-500 mt-2">
                        Hoặc đổi thành <strong class="text-slate-900"><?= number_format($availableBalance * 1.1, 0, ',', '.') ?>₫</strong> ví mua vải (+10%)
                    </div>
                <?php endif; ?>
            </div>

            <button type="button" onclick="openTailorOrdersModal()"
                    class="text-left bg-white p-6 rounded-2xl border border-slate-200 hover:border-indigo-400 hover:shadow-md transition shadow-sm flex flex-col justify-between group">
                <div class="flex items-center justify-between w-full">
                    <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Đơn qua link Affiliate</span>
                    <span class="w-9 h-9 rounded-xl bg-indigo-50 text-indigo-600 group-hover:bg-indigo-600 group-hover:text-white transition flex items-center justify-center">
                        <i class="fa-solid fa-receipt"></i>
                    </span>
                </div>
                <div class="text-3xl font-extrabold text-slate-900 group-hover:text-indigo-600 transition mt-3">
                    <?= count($affiliateOrders) ?> <span class="text-base font-semibold text-slate-400">đơn</span>
                </div>
                <div class="text-xs text-indigo-600 font-bold mt-2 flex items-center gap-1">
                    <span>Xem chi tiết đơn đã cộng hoa hồng</span>
                    <i class="fa-solid fa-arrow-right text-[10px]"></i>
                </div>
            </button>
        </section>

        <!-- 3. ĐƠN ĐẶT MAY THÀNH PHẨM -->
        <section class="mb-8 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 bg-slate-50/80 px-6 py-4">
                <div>
                    <h2 class="font-extrabold text-slate-900 text-base flex items-center gap-2">
                        <i class="fa-solid fa-scissors text-indigo-600"></i> Đơn đặt may thành phẩm
                    </h2>
                    <p class="mt-0.5 text-xs text-slate-500">Cập nhật tiến độ may; khi hoàn tất, đơn chuyển sang Kho Tiệm Vải Online nhận thành phẩm, đóng gói và gửi ĐVVC.</p>
                </div>
                <span class="rounded-full bg-indigo-50 border border-indigo-100 px-3 py-1 text-xs font-extrabold text-indigo-700">
                    <?= count($tailoringOrders ?? []) ?> đơn
                </span>
            </div>
            <?php if (empty($tailoringOrders)): ?>
                <div class="p-8 text-center text-sm text-slate-500">Hiện chưa có đơn đặt may nào được giao cho tiệm.</div>
            <?php else: ?>
                <div class="divide-y divide-slate-100">
                    <?php foreach ($tailoringOrders as $tailoringOrder): ?>
                        <?php
                            $stKey = (string) ($tailoringOrder['TrangThai'] ?? '');
                            [$stLabel, $stClass] = $tailoringStatusLabels[$stKey] ?? [$stKey, 'bg-slate-100 text-slate-700 border-slate-200'];
                            $laborAmt = (float) ($tailoringOrder['CongMayDuKien'] ?? 0);
                            $commAmt = (float) ($tailoringOrder['HoaHongVaiDuKien'] ?? 0);
                            $expectedTotal = (float) ($tailoringOrder['TongDuKienNhan'] ?? ($laborAmt + $commAmt));
                            $isPaidToWallet = in_array($stKey, ['da_giao', 'hoan_tat'], true);
                            $isCancelledOrder = in_array($stKey, ['da_huy', 'da_hoan_tien'], true);
                            $garmentList = !empty($tailoringOrder['garmentSummaries'])
                                ? implode(' · ', $tailoringOrder['garmentSummaries'])
                                : implode(' · ', array_column($tailoringOrder['items'] ?? [], 'TenSP'));
                        ?>
                        <div class="flex flex-wrap items-center justify-between gap-4 px-6 py-4 hover:bg-slate-50/60 transition">
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <strong class="font-mono text-sm text-slate-900">#<?= htmlspecialchars((string) $tailoringOrder['MaDon'], ENT_QUOTES, 'UTF-8') ?></strong>
                                    <span class="rounded-full border px-2.5 py-0.5 text-[11px] font-bold <?= $stClass ?>">
                                        <?= htmlspecialchars($stLabel, ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                    <?php if (!empty($tailoringOrder['SizeCode'])): ?>
                                        <span class="text-xs font-bold text-indigo-700 bg-indigo-50 px-2 py-0.5 rounded-lg">
                                            Size <?= htmlspecialchars((string) $tailoringOrder['SizeCode'], ENT_QUOTES, 'UTF-8') ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                                <p class="mt-1.5 text-xs text-slate-700 font-medium">
                                    Khách: <strong><?= htmlspecialchars((string) $tailoringOrder['TenKH'], ENT_QUOTES, 'UTF-8') ?></strong>
                                    &bull; <?= htmlspecialchars((string) $tailoringOrder['SDT'], ENT_QUOTES, 'UTF-8') ?>
                                </p>
                                <p class="mt-0.5 truncate text-xs text-slate-600 font-semibold">
                                    <i class="fa-solid fa-shirt text-indigo-500 mr-1"></i><?= htmlspecialchars($garmentList ?: 'Đơn đặt may thành phẩm', ENT_QUOTES, 'UTF-8') ?>
                                </p>
                                <div class="mt-1.5 flex flex-wrap items-center gap-2 text-[11px]">
                                    <?php if ($isCancelledOrder): ?>
                                        <span class="inline-flex items-center gap-1 rounded-lg bg-rose-50 border border-rose-200 px-2.5 py-0.5 font-bold text-rose-700">
                                            Đơn đã hủy · 0₫
                                        </span>
                                    <?php else: ?>
                                        <span class="inline-flex items-center gap-1 rounded-lg <?= $isPaidToWallet ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-indigo-50 border-indigo-200 text-indigo-800' ?> border px-2.5 py-0.5 font-extrabold">
                                            <i class="fa-solid <?= $isPaidToWallet ? 'fa-circle-check text-emerald-600' : 'fa-coins text-indigo-600' ?>"></i>
                                            <?= $isPaidToWallet ? 'Đã cộng ví:' : 'Dự kiến nhận:' ?> <?= number_format($expectedTotal, 0, ',', '.') ?>₫
                                        </span>
                                        <span class="text-slate-500">
                                            (Công may: <strong class="text-slate-700"><?= number_format($laborAmt, 0, ',', '.') ?>₫</strong><?php if ($commAmt > 0): ?> + Hoa hồng 5% vải: <strong class="text-slate-700"><?= number_format($commAmt, 0, ',', '.') ?>₫</strong><?php endif; ?>)
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <?php if ($stKey === 'da_thanh_toan' || $stKey === 'dang_xu_ly'): ?>
                                <form method="POST" class="shrink-0">
                                    <input type="hidden" name="action" value="update_tailoring_status">
                                    <input type="hidden" name="maNV" value="<?= (int) $currentTailorId ?>">
                                    <input type="hidden" name="maDon" value="<?= htmlspecialchars((string) $tailoringOrder['MaDon'], ENT_QUOTES, 'UTF-8') ?>">
                                    <input type="hidden" name="tailoringAction" value="<?= $stKey === 'da_thanh_toan' ? 'start' : 'finish' ?>">
                                    <button class="rounded-xl bg-slate-900 hover:bg-indigo-600 px-4 py-2.5 text-xs font-bold text-white transition shadow-sm">
                                        <?= $stKey === 'da_thanh_toan' ? 'Bắt đầu may' : 'Hoàn tất may · Gửi về Kho Tiệm Vải Online' ?>
                                    </button>
                                </form>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

        <!-- 4. RÚT TIỀN HOA HỒNG & LỊCH SỬ VÍ -->
        <section class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
            <!-- Form rút tiền -->
            <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm">
                <h2 class="font-extrabold text-slate-900 text-base flex items-center gap-2 mb-1">
                    <i class="fa-solid fa-money-bill-transfer text-indigo-600"></i> Tạo lệnh rút tiền hoa hồng
                </h2>
                <p class="text-xs text-slate-500 mb-4">Admin duyệt lệnh và chuyển khoản VietQR trực tiếp về tài khoản đã đăng ký. Số tiền rút mỗi lần phải <strong>lớn hơn 100.000₫</strong>.</p>

                <?php if ($reservedBalance > 0 && !$canWithdraw): ?>
                    <div class="mb-4 rounded-xl border border-amber-200 bg-amber-50 px-3.5 py-2.5 text-xs text-amber-900 leading-relaxed">
                        <i class="fa-solid fa-clock text-amber-600 mr-1"></i>
                        Bạn đang có yêu cầu rút <strong><?= number_format($reservedBalance, 0, ',', '.') ?>₫</strong> chờ Admin duyệt (xem trạng thái ngay bên dưới). Số dư khả dụng còn lại hiện là <strong><?= number_format($availableBalance, 0, ',', '.') ?>₫</strong>.
                    </div>
                <?php endif; ?>

                <form method="POST" class="space-y-4" onsubmit="return validateWithdrawForm(<?= (int) floor($availableBalance) ?>)">
                    <input type="hidden" name="action" value="request_withdraw">
                    <input type="hidden" name="maNV" value="<?= (int) $currentTailorId ?>">

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Số tiền muốn rút (VNĐ) <span class="font-normal text-slate-400">· Tối thiểu &gt; 100.000₫</span></label>
                        <div class="relative">
                            <input type="text" id="withdrawAmount" name="soTien" value="<?= htmlspecialchars($defaultWithdrawVal, ENT_QUOTES, 'UTF-8') ?>" oninput="formatCurrencyInput(this)"
                                   placeholder="Nhập số tiền lớn hơn 100.000..."
                                   class="w-full px-4 py-2.5 rounded-xl border-slate-300 font-extrabold text-slate-900 text-base focus:border-slate-900 focus:ring-0 pr-14">
                            <span class="absolute right-3.5 top-1/2 -translate-y-1/2 text-xs font-bold text-slate-400">VNĐ</span>
                        </div>
                        <p id="withdrawClientError" class="hidden mt-1.5 text-xs font-semibold text-rose-600"></p>
                        <div class="flex flex-wrap gap-2 mt-2">
                            <button type="button" onclick="setWithdrawAmount(200000)" class="px-2.5 py-1 text-xs font-semibold bg-slate-100 hover:bg-slate-200 rounded-lg text-slate-700">200.000₫</button>
                            <button type="button" onclick="setWithdrawAmount(500000)" class="px-2.5 py-1 text-xs font-semibold bg-slate-100 hover:bg-slate-200 rounded-lg text-slate-700">500.000₫</button>
                            <button type="button" onclick="setWithdrawAmount(<?= (int) floor($availableBalance) ?>)" class="px-2.5 py-1 text-xs font-bold bg-indigo-50 text-indigo-700 hover:bg-indigo-100 rounded-lg">
                                Toàn bộ khả dụng (<?= number_format((int) floor($availableBalance), 0, ',', '.') ?>₫)
                            </button>
                        </div>
                    </div>

                    <div class="space-y-2.5">
                        <label class="block text-xs font-bold text-slate-700">Hình thức nhận</label>
                        <label class="flex items-start gap-3 p-3.5 rounded-xl border border-slate-200 hover:border-indigo-400 cursor-pointer bg-slate-50/50">
                            <input type="radio" name="hinhThuc" value="NganHang" <?= $hasBankDetails ? 'checked required' : 'disabled' ?> class="mt-0.5 text-slate-900 focus:ring-slate-900">
                            <div class="text-xs">
                                <div class="font-bold text-slate-900">Chuyển khoản ngân hàng (VietQR)</div>
                                <div class="text-slate-500 mt-0.5">
                                    <?= $hasBankDetails ? htmlspecialchars($bankName . ' - ' . $bankAccount, ENT_QUOTES, 'UTF-8') : 'Vui lòng thêm tài khoản ngân hàng ở khung trên trước.' ?>
                                </div>
                            </div>
                        </label>
                        <label class="flex items-start gap-3 p-3.5 rounded-xl border border-slate-200 hover:border-indigo-400 cursor-pointer bg-slate-50/50">
                            <input type="radio" name="hinhThuc" value="MuaVaiAura" <?= !$hasBankDetails ? 'checked' : '' ?> required class="mt-0.5 text-slate-900 focus:ring-slate-900">
                            <div class="text-xs">
                                <div class="font-bold text-indigo-700 flex items-center gap-2">
                                    <span>Đổi sang voucher mua vải Tiệm Vải Online</span>
                                    <span class="px-1.5 py-0.5 rounded bg-indigo-100 text-indigo-800 text-[10px] font-extrabold">+10% BONUS</span>
                                </div>
                                <div class="text-slate-500 mt-0.5">Cộng thêm 10% giá trị khi dùng hoa hồng đặt vải cho tiệm.</div>
                            </div>
                        </label>
                    </div>

                    <button type="submit" class="w-full py-3 bg-slate-900 hover:bg-indigo-600 text-white rounded-xl text-xs font-extrabold transition shadow-sm flex items-center justify-center gap-2">
                        <i class="fa-solid fa-paper-plane"></i> Gửi yêu cầu rút tiền
                    </button>
                </form>

                <?php if (!empty($tailorWithdrawals)): ?>
                    <div class="mt-5 pt-4 border-t border-slate-100 space-y-2">
                        <div class="text-[11px] font-extrabold uppercase tracking-wider text-slate-500">Trạng thái lệnh rút tiền gần đây</div>
                        <div class="space-y-1.5 max-h-44 overflow-y-auto pr-1">
                            <?php foreach ($tailorWithdrawals as $wd): ?>
                                <?php
                                    $wdSt = (string) ($wd['TrangThai'] ?? 'Chờ duyệt');
                                    $wdCls = in_array($wdSt, ['Đã chuyển khoản', 'Mô phỏng hoàn tất'], true)
                                        ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                                        : ($wdSt === 'Từ chối' ? 'bg-rose-50 text-rose-700 border-rose-200'
                                        : ($wdSt === 'Chờ chuyển khoản' ? 'bg-indigo-50 text-indigo-700 border-indigo-200' : 'bg-amber-50 text-amber-700 border-amber-200'));
                                ?>
                                <div class="flex items-center justify-between gap-2 p-2.5 rounded-xl bg-slate-50 border border-slate-100 text-xs">
                                    <div class="min-w-0">
                                        <div class="font-bold text-slate-900">
                                            #<?= (int) $wd['MaYeuCau'] ?> &bull; <?= number_format((float) $wd['SoTien'], 0, ',', '.') ?>₫
                                            <span class="text-[10px] font-semibold text-slate-500">(<?= ($wd['HinhThuc'] ?? '') === 'MuaVaiAura' ? 'Đổi Voucher +10%' : 'Ngân hàng' ?>)</span>
                                        </div>
                                        <?php if (!empty($wd['MaGiaoDich'])): ?>
                                            <div class="text-[10px] font-mono text-indigo-600 mt-0.5">Mã GD / Voucher: <?= htmlspecialchars((string) $wd['MaGiaoDich'], ENT_QUOTES, 'UTF-8') ?></div>
                                        <?php elseif (!empty($wd['LyDoTuChoi'])): ?>
                                            <div class="text-[10px] text-rose-600 mt-0.5">Lý do: <?= htmlspecialchars((string) $wd['LyDoTuChoi'], ENT_QUOTES, 'UTF-8') ?></div>
                                        <?php endif; ?>
                                    </div>
                                    <span class="shrink-0 px-2 py-0.5 rounded-full border text-[10px] font-bold <?= $wdCls ?>"><?= htmlspecialchars($wdSt, ENT_QUOTES, 'UTF-8') ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Lịch sử biến động -->
            <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm flex flex-col">
                <h2 class="font-extrabold text-slate-900 text-base flex items-center gap-2 mb-1">
                    <i class="fa-solid fa-clock-rotate-left text-indigo-600"></i> Lịch sử biến động ví
                </h2>
                <p class="text-xs text-slate-500 mb-4">Tự động cộng <strong>hoa hồng 5% tiền vải</strong> &amp; <strong>100% tiền công may</strong> ngay khi đơn hàng hoàn tất giao cho khách.</p>

                <?php if (empty($transactions)): ?>
                    <div class="flex-1 flex flex-col items-center justify-center py-10 text-slate-400 text-xs">
                        <i class="fa-regular fa-folder-open text-2xl mb-2"></i>
                        <span>Chưa có giao dịch nào trong ví hoa hồng.</span>
                    </div>
                <?php else: ?>
                    <div class="space-y-2.5 max-h-96 overflow-y-auto pr-1">
                        <?php foreach ($transactions as $tx): ?>
                            <?php
                                $txAmount = (float) ($tx['SoTien'] ?? 0);
                                $txIsIncome = $txAmount > 0;
                                $txLabor = (float) ($tx['CongMay'] ?? 0);
                                $txComm = (float) ($tx['HoaHong'] ?? 0);
                            ?>
                            <div class="flex items-start justify-between gap-3 p-3.5 rounded-xl bg-slate-50 border border-slate-100 hover:border-slate-200 transition text-xs">
                                <div class="flex items-start gap-3 min-w-0">
                                    <span class="w-8 h-8 rounded-xl shrink-0 flex items-center justify-center mt-0.5 <?= $txIsIncome ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-700' ?>">
                                        <i class="fa-solid <?= $txIsIncome ? 'fa-arrow-down-left' : 'fa-arrow-up-right' ?> text-xs"></i>
                                    </span>
                                    <div class="min-w-0">
                                        <div class="font-bold text-slate-900 truncate"><?= htmlspecialchars((string) $tx['LoaiGiaoDich'], ENT_QUOTES, 'UTF-8') ?></div>
                                        <?php if ($txLabor > 0 && $txComm > 0): ?>
                                            <div class="mt-1 flex flex-wrap items-center gap-1.5 text-[10px]">
                                                <span class="rounded-md bg-emerald-50 border border-emerald-200 px-1.5 py-0.5 font-bold text-emerald-700">Công may: +<?= number_format($txLabor, 0, ',', '.') ?>₫</span>
                                                <span class="rounded-md bg-indigo-50 border border-indigo-200 px-1.5 py-0.5 font-bold text-indigo-700">Hoa hồng 5%: +<?= number_format($txComm, 0, ',', '.') ?>₫</span>
                                            </div>
                                        <?php endif; ?>
                                        <div class="text-[11px] text-slate-400 mt-1">
                                            <span class="font-mono font-semibold text-slate-500"><?= htmlspecialchars((string) $tx['MaDonHangCode'], ENT_QUOTES, 'UTF-8') ?></span>
                                            &bull; <?= date('d/m/Y H:i', strtotime((string) $tx['NgayTao'])) ?>
                                        </div>
                                    </div>
                                </div>
                                <div class="text-right shrink-0">
                                    <div class="font-extrabold text-sm <?= $txIsIncome ? 'text-emerald-600' : 'text-slate-800' ?>">
                                        <?= $txIsIncome ? '+' : '' ?><?= number_format($txAmount, 0, ',', '.') ?>₫
                                    </div>
                                    <span class="inline-block text-[10px] font-bold px-2 py-0.5 rounded <?= $txIsIncome ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-200/80 text-slate-700' ?> mt-0.5">
                                        <?= htmlspecialchars((string) ($tx['TrangThai'] ?? 'Thành công'), ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </section>

        <!-- 5. MẪU LOOKBOOK CỦA TÔI (ĐÃ DUYỆT / CHỜ DUYỆT / TỪ CHỐI KÈM LÝ DO) -->
        <?php
            $tailorLookbooks = is_array($myLookbooks ?? null) ? $myLookbooks : [];
            $tlApproved = 0;
            $tlPending = 0;
            $tlRejected = 0;
            foreach ($tailorLookbooks as $tlRow) {
                $tlSt = (string) ($tlRow['TrangThaiDuyet'] ?? 'Đã duyệt');
                if ($tlSt === 'Chờ duyệt') $tlPending++;
                elseif ($tlSt === 'Từ chối') $tlRejected++;
                else $tlApproved++;
            }
        ?>
        <section class="mb-8 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" id="mau-lookbook-cua-toi">
            <div class="flex flex-col gap-3 border-b border-slate-100 bg-slate-50/80 px-6 py-4 lg:flex-row lg:items-center lg:justify-between">
                <div>
                    <h2 class="font-extrabold text-slate-900 text-base flex items-center gap-2">
                        <i class="fa-solid fa-images text-indigo-600"></i> Mẫu Lookbook của tôi
                        <span class="rounded-full bg-indigo-50 border border-indigo-100 px-2.5 py-0.5 text-xs font-extrabold text-indigo-700"><?= count($tailorLookbooks) ?> mẫu</span>
                    </h2>
                    <p class="mt-0.5 text-xs text-slate-500">Theo dõi các thiết kế bạn đã gửi lên: mẫu đã lên Lookbook, mẫu đang chờ duyệt và lý do nếu Admin từ chối.</p>
                </div>
                <div class="flex flex-wrap items-center gap-1.5" id="tailorLookbookTabs">
                    <button type="button" data-tl-filter="all" class="tl-lb-tab rounded-lg bg-slate-900 px-3 py-1.5 text-[11px] font-bold text-white ring-2 ring-slate-900/20">
                        Tất cả (<?= count($tailorLookbooks) ?>)
                    </button>
                    <button type="button" data-tl-filter="Đã duyệt" class="tl-lb-tab rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-1.5 text-[11px] font-bold text-emerald-700 hover:bg-emerald-100">
                        Đã duyệt (<?= $tlApproved ?>)
                    </button>
                    <button type="button" data-tl-filter="Chờ duyệt" class="tl-lb-tab rounded-lg border border-amber-200 bg-amber-50 px-3 py-1.5 text-[11px] font-bold text-amber-700 hover:bg-amber-100">
                        Chờ duyệt (<?= $tlPending ?>)
                    </button>
                    <button type="button" data-tl-filter="Từ chối" class="tl-lb-tab rounded-lg border border-rose-200 bg-rose-50 px-3 py-1.5 text-[11px] font-bold text-rose-700 hover:bg-rose-100">
                        Từ chối (<?= $tlRejected ?>)
                    </button>
                </div>
            </div>

            <?php if (empty($tailorLookbooks)): ?>
                <div class="p-8 text-center text-sm text-slate-500">
                    <i class="fa-regular fa-images text-2xl text-slate-300 mb-2 block"></i>
                    Bạn chưa đăng mẫu Lookbook nào. Hãy tải mẫu đầu tiên ở biểu mẫu ngay bên dưới để khách đặt may!
                </div>
            <?php else: ?>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 p-5" id="tailorLookbookList">
                    <?php foreach ($tailorLookbooks as $myLb): ?>
                        <?php
                            $mId = (int) ($myLb['MaLookBook'] ?? 0);
                            $mSt = (string) ($myLb['TrangThaiDuyet'] ?? 'Đã duyệt');
                            $mImg = trim((string) ($myLb['URLHinhAnh'] ?? '')) ?: '/hinhanh/fabric-cotton-beige.jpg';
                            $mFee = (float) ($myLb['GiaCongMay'] ?? 0);
                            $mReason = trim((string) ($myLb['LyDoTuChoi'] ?? ''));
                            $mDesc = trim((string) ($myLb['MoTa'] ?? ''));
                            $mDate = !empty($myLb['NgayDang']) ? date('d/m/Y H:i', strtotime((string) $myLb['NgayDang'])) : '';
                            $mSizes = is_array($myLb['SizeChart'] ?? null) ? $myLb['SizeChart'] : [];
                            $mBadgeCls = $mSt === 'Chờ duyệt'
                                ? 'bg-amber-50 text-amber-700 border-amber-200'
                                : ($mSt === 'Từ chối'
                                    ? 'bg-rose-50 text-rose-700 border-rose-200'
                                    : 'bg-emerald-50 text-emerald-700 border-emerald-200');
                            $mCardBorder = $mSt === 'Từ chối' ? 'border-rose-200 bg-rose-50/20' : ($mSt === 'Chờ duyệt' ? 'border-amber-200/80 bg-amber-50/10' : 'border-slate-200 bg-white');
                        ?>
                        <article class="tl-lb-card rounded-2xl border p-4 transition hover:shadow-md flex flex-col justify-between gap-3 <?= $mCardBorder ?>"
                                 data-tl-status="<?= htmlspecialchars($mSt, ENT_QUOTES, 'UTF-8') ?>">
                            <div class="flex gap-4">
                                <img src="<?= htmlspecialchars($mImg, ENT_QUOTES, 'UTF-8') ?>"
                                     alt="<?= htmlspecialchars((string) ($myLb['TenLookBook'] ?? 'Lookbook'), ENT_QUOTES, 'UTF-8') ?>"
                                     loading="lazy"
                                     class="h-28 w-24 shrink-0 rounded-xl border border-slate-200 object-cover bg-slate-100"
                                     onerror="this.src='/hinhanh/fabric-cotton-beige.jpg'">
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center justify-between gap-1.5">
                                        <span class="font-mono text-[10px] font-bold text-slate-400">#LB-<?= $mId ?> · <?= htmlspecialchars((string) ($myLb['DanhMuc'] ?? 'Lookbook'), ENT_QUOTES, 'UTF-8') ?></span>
                                        <span class="inline-flex items-center gap-1 rounded-full border px-2.5 py-0.5 text-[10px] font-extrabold <?= $mBadgeCls ?>">
                                            <i class="fa-solid <?= $mSt === 'Đã duyệt' ? 'fa-circle-check' : ($mSt === 'Từ chối' ? 'fa-circle-xmark' : 'fa-hourglass-half') ?>"></i>
                                            <?= htmlspecialchars($mSt, ENT_QUOTES, 'UTF-8') ?>
                                        </span>
                                    </div>
                                    <h3 class="mt-1 text-sm font-extrabold text-slate-900 leading-snug">
                                        <?= htmlspecialchars((string) ($myLb['TenLookBook'] ?? 'Lookbook'), ENT_QUOTES, 'UTF-8') ?>
                                    </h3>
                                    <div class="mt-1.5 flex flex-wrap items-center gap-1.5 text-[11px]">
                                        <span class="rounded bg-indigo-50 border border-indigo-100 px-2 py-0.5 font-mono text-[10px] font-bold text-indigo-700">
                                            <?= htmlspecialchars((string) (($myLb['MaVaiCode'] ?? '') ?: 'Vải Tiệm Vải Online'), ENT_QUOTES, 'UTF-8') ?>
                                        </span>
                                        <span class="text-slate-600 truncate max-w-[200px]"><?= htmlspecialchars((string) ($myLb['TenSP'] ?? ''), ENT_QUOTES, 'UTF-8') ?></span>
                                    </div>
                                    <div class="mt-1.5 flex flex-wrap items-center gap-2 text-[11px]">
                                        <span class="font-extrabold <?= $mFee > 0 ? 'text-emerald-700' : 'text-slate-500' ?>">
                                            <?= $mFee > 0 ? ('Công may: ' . number_format($mFee, 0, ',', '.') . '₫') : 'Chỉ giới thiệu bán vải' ?>
                                        </span>
                                        <?php if ($mDate !== ''): ?>
                                            <span class="text-slate-400">&bull; <?= htmlspecialchars($mDate, ENT_QUOTES, 'UTF-8') ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <?php if (!empty($mSizes)): ?>
                                        <div class="mt-2 flex flex-wrap gap-1">
                                            <?php foreach ($mSizes as $sz): ?>
                                                <span class="rounded-md bg-slate-100 px-1.5 py-0.5 text-[10px] font-bold text-slate-700">
                                                    <?= htmlspecialchars((string) $sz['SizeCode'], ENT_QUOTES, 'UTF-8') ?>: <?= number_format((float) ($sz['SoMetVai'] ?? 0), 1, ',', '.') ?>m
                                                </span>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <?php if ($mDesc !== ''): ?>
                                <p class="text-[11px] text-slate-600 line-clamp-2 bg-slate-50/80 rounded-xl px-3 py-2 border border-slate-100">
                                    <?= htmlspecialchars($mDesc, ENT_QUOTES, 'UTF-8') ?>
                                </p>
                            <?php endif; ?>

                            <?php if ($mSt === 'Từ chối'): ?>
                                <div class="rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-xs text-rose-800">
                                    <div class="text-[10px] font-extrabold uppercase tracking-wider text-rose-600">
                                        <i class="fa-solid fa-triangle-exclamation mr-1"></i>Lý do Admin từ chối
                                    </div>
                                    <p class="mt-0.5 font-semibold leading-snug">
                                        <?= htmlspecialchars($mReason !== '' ? $mReason : 'Bài đăng chưa đạt yêu cầu hiển thị Lookbook. Vui lòng kiểm tra lại ảnh và thông tin mẫu.', ENT_QUOTES, 'UTF-8') ?>
                                    </p>
                                </div>
                            <?php elseif ($mSt === 'Chờ duyệt'): ?>
                                <div class="rounded-xl border border-amber-200 bg-amber-50/70 px-3.5 py-2 text-[11px] text-amber-800 flex items-center gap-2">
                                    <i class="fa-solid fa-clock text-amber-600"></i>
                                    <span>Hồ sơ mẫu đã gửi lên Admin. Mẫu sẽ tự động xuất hiện trên Lookbook ngay khi được duyệt.</span>
                                </div>
                            <?php else: ?>
                                <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-emerald-200 bg-emerald-50/60 px-3.5 py-2 text-[11px]">
                                    <span class="font-bold text-emerald-800">
                                        <i class="fa-solid fa-globe mr-1 text-emerald-600"></i>Đang hiển thị công khai trên Lookbook
                                    </span>
                                    <a href="/index.php?module=lookbook&amp;tab=lookbook<?= $tailorRefCode !== '' ? '&amp;ref=' . rawurlencode($tailorRefCode) : '' ?>"
                                       target="_blank"
                                       class="inline-flex items-center gap-1 rounded-lg bg-white border border-emerald-300 hover:bg-emerald-600 hover:text-white px-2.5 py-1 font-bold text-emerald-800 transition">
                                        <i class="fa-solid fa-arrow-up-right-from-square text-[10px]"></i> Xem trên Lookbook
                                    </a>
                                </div>
                            <?php endif; ?>
                        </article>
                    <?php endforeach; ?>
                </div>
                <div id="tailorLookbookEmptyFilter" class="hidden p-8 text-center text-xs text-slate-400">
                    Không có mẫu Lookbook nào thuộc trạng thái này.
                </div>
                <script>
                    (function () {
                        const tabs = document.getElementById('tailorLookbookTabs');
                        const cards = document.querySelectorAll('.tl-lb-card');
                        const emptyEl = document.getElementById('tailorLookbookEmptyFilter');
                        if (!tabs || !cards.length) return;
                        tabs.addEventListener('click', function (e) {
                            const btn = e.target.closest('[data-tl-filter]');
                            if (!btn) return;
                            const filter = btn.getAttribute('data-tl-filter');
                            tabs.querySelectorAll('.tl-lb-tab').forEach(function (t) {
                                const act = t === btn;
                                t.classList.toggle('bg-slate-900', act);
                                t.classList.toggle('text-white', act);
                                t.classList.toggle('ring-2', act);
                                t.classList.toggle('ring-slate-900/20', act);
                            });
                            let shown = 0;
                            cards.forEach(function (card) {
                                const st = card.getAttribute('data-tl-status') || '';
                                const match = (filter === 'all' || st === filter);
                                card.classList.toggle('hidden', !match);
                                if (match) shown++;
                            });
                            if (emptyEl) emptyEl.classList.toggle('hidden', shown > 0);
                        });
                    })();
                </script>
            <?php endif; ?>
        </section>

        <!-- 6. FORM ĐĂNG MẪU LOOKBOOK MỚI -->
        <section class="bg-white p-6 sm:p-8 rounded-2xl border border-slate-200 shadow-sm" id="form-dang-lookbook-moi">
            <div class="mb-6 pb-4 border-b border-slate-100">
                <h2 class="font-extrabold text-slate-900 text-base flex items-center gap-2">
                    <i class="fa-solid fa-cloud-arrow-up text-indigo-600"></i> Đăng mẫu Lookbook mới
                </h2>
                <p class="text-xs text-slate-500 mt-1">Chọn vải còn tồn kho, tải ảnh thành phẩm và khai báo bảng size để gửi Admin duyệt lên Lookbook.</p>
            </div>

            <form method="POST" enctype="multipart/form-data" onsubmit="return validateLookbookFabricSelection()" class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <input type="hidden" name="action" value="submit_lookbook">
                <input type="hidden" name="maNV" value="<?= (int) $currentTailorId ?>">

                <div class="space-y-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Tên thiết kế may</label>
                        <input type="text" name="tenLookbook" required placeholder="VD: Đầm midi linen cổ vuông tay phồng"
                               class="w-full px-3.5 py-2.5 rounded-xl border-slate-300 text-xs font-semibold focus:border-slate-900 focus:ring-0">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Danh mục thiết kế</label>
                        <select name="danhMuc" id="lookbookCategory" required onchange="toggleOtherLookbookCategory(); updateLookbookMeterPreview()"
                                class="w-full px-3.5 py-2.5 rounded-xl border-slate-300 text-xs font-semibold focus:border-slate-900 focus:ring-0">
                            <option value="Đầm & Váy">Đầm &amp; Váy</option>
                            <option value="Áo dài truyền thống">Áo dài truyền thống</option>
                            <option value="Áo sơ mi & Áo kiểu">Áo sơ mi &amp; Áo kiểu</option>
                            <option value="Quần & Chân váy">Quần &amp; Chân váy</option>
                            <option value="Vest, Blazer & Áo khoác">Vest, Blazer &amp; Áo khoác</option>
                            <option value="Trang phục nam">Trang phục nam</option>
                            <option value="Trang phục trẻ em">Trang phục trẻ em</option>
                            <option value="Đồ bộ & Đồ ngủ">Đồ bộ &amp; Đồ ngủ</option>
                            <option value="Đồng phục">Đồng phục</option>
                            <option value="Phụ kiện">Phụ kiện</option>
                            <option value="Khác">Khác</option>
                        </select>
                        <input type="text" name="danhMucKhac" id="lookbookCategoryOther" maxlength="100" placeholder="Nhập danh mục thiết kế..."
                               class="hidden mt-2 w-full px-3.5 py-2.5 rounded-xl border-slate-300 text-xs font-semibold focus:border-slate-900 focus:ring-0">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Vải sử dụng (chỉ hiện vải còn tồn kho)</label>
                        <?php if (!empty($fabrics)): ?>
                            <select name="maBienThe" id="lookbookFabricSelect" aria-hidden="true" tabindex="-1" onchange="updateLookbookMeterPreview()" class="hidden">
                                <option value="">Chọn mã vải trong kho</option>
                                <?php foreach ($fabrics as $fb): ?>
                                    <option value="<?= (int) $fb['MaBienThe'] ?>" data-width="<?= htmlspecialchars((string) ($fb['ChatLieuSize'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                                        <?= htmlspecialchars($fb['MaVaiCode'] . ' · ' . $fb['TenSP'], ENT_QUOTES, 'UTF-8') ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <div class="relative" id="lookbookFabricPicker">
                                <button type="button" id="lookbookFabricPickerButton" aria-expanded="false" onclick="toggleLookbookFabricPicker()"
                                        class="flex w-full items-center justify-between gap-3 rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-left transition hover:border-indigo-400">
                                    <span class="min-w-0">
                                        <span id="lookbookFabricPickerName" class="block truncate text-xs font-bold text-slate-800">Chọn mẫu vải trong kho</span>
                                        <span id="lookbookFabricPickerMeta" class="mt-0.5 block text-[11px] text-slate-500">Mã vải · Màu · Khổ vải · Trạng thái</span>
                                    </span>
                                    <i class="fa-solid fa-chevron-down shrink-0 text-xs text-slate-400"></i>
                                </button>
                                <div id="lookbookFabricPickerPanel" class="absolute left-0 right-0 top-full z-30 mt-2 hidden overflow-hidden rounded-xl border border-slate-200 bg-white shadow-xl">
                                    <div class="border-b border-slate-200 bg-slate-50 p-2.5">
                                        <input id="lookbookFabricSearch" type="search" oninput="filterLookbookFabrics(this.value)"
                                               placeholder="Tìm theo mã, tên vải hoặc màu..."
                                               class="w-full rounded-lg border-slate-300 bg-white px-3 py-2 text-xs text-slate-900 focus:border-slate-900 focus:ring-0">
                                    </div>
                                    <div id="lookbookFabricOptions" class="max-h-64 overflow-y-auto p-1.5">
                                        <?php foreach ($fabrics as $fb): ?>
                                            <?php
                                                $fabricCode = trim((string) ($fb['MaVaiCode'] ?? '')) ?: 'Chưa có mã';
                                                $fabricName = trim((string) ($fb['TenSP'] ?? 'Vải Tiệm Vải Online'));
                                                $fabricColor = trim((string) ($fb['MauSac'] ?? '')) ?: 'Tự nhiên';
                                                $fabricWidthRaw = trim((string) ($fb['ChatLieuSize'] ?? ''));
                                                $fabricWidthLabel = 'Khổ chuẩn';
                                                if (preg_match('/(\d+[.,]?\d*)\s*m\b/iu', $fabricWidthRaw, $wm)) {
                                                    $fabricWidthLabel = 'Khổ ' . str_replace(',', '.', $wm[1]) . 'm';
                                                } elseif (preg_match('/(\d{3})\s*cm\b/iu', $fabricWidthRaw, $wm)) {
                                                    $fabricWidthLabel = 'Khổ ' . number_format(((float) $wm[1]) / 100, 2, '.', '') . 'm';
                                                }
                                                $fabricStock = (float) ($fb['SoMetTon'] ?? 0);
                                                $fabricSearch = implode(' ', [$fabricCode, $fabricName, $fabricColor, $fabricWidthLabel]);
                                            ?>
                                            <button type="button" data-fabric-option
                                                    data-value="<?= (int) $fb['MaBienThe'] ?>"
                                                    data-code="<?= htmlspecialchars($fabricCode, ENT_QUOTES, 'UTF-8') ?>"
                                                    data-name="<?= htmlspecialchars($fabricName, ENT_QUOTES, 'UTF-8') ?>"
                                                    data-color="<?= htmlspecialchars($fabricColor, ENT_QUOTES, 'UTF-8') ?>"
                                                    data-width-label="<?= htmlspecialchars($fabricWidthLabel, ENT_QUOTES, 'UTF-8') ?>"
                                                    data-width-raw="<?= htmlspecialchars($fabricWidthRaw, ENT_QUOTES, 'UTF-8') ?>"
                                                    data-search="<?= htmlspecialchars($fabricSearch, ENT_QUOTES, 'UTF-8') ?>"
                                                    onclick="selectLookbookFabric(this)"
                                                    class="flex w-full items-center justify-between gap-3 rounded-lg px-3 py-2.5 text-left hover:bg-indigo-50 transition">
                                                <span class="min-w-0">
                                                    <span class="block truncate text-xs font-bold text-slate-900"><?= htmlspecialchars($fabricName, ENT_QUOTES, 'UTF-8') ?></span>
                                                    <span class="block truncate text-[11px] text-slate-500"><?= htmlspecialchars($fabricCode . ' · ' . $fabricColor . ' · ' . $fabricWidthLabel, ENT_QUOTES, 'UTF-8') ?></span>
                                                </span>
                                                <span class="shrink-0 rounded-full bg-emerald-50 px-2 py-0.5 text-[10px] font-bold text-emerald-700">
                                                    Còn hàng
                                                </span>
                                            </button>
                                        <?php endforeach; ?>
                                        <p id="lookbookFabricNoResults" class="hidden px-3 py-5 text-center text-xs text-slate-500">Không tìm thấy mẫu vải phù hợp.</p>
                                    </div>
                                </div>
                            </div>
                            <p id="lookbookFabricError" class="mt-1 hidden text-xs font-semibold text-rose-600">Vui lòng chọn một loại vải còn hàng.</p>
                        <?php else: ?>
                            <div class="rounded-xl border border-amber-200 bg-amber-50 p-3 text-xs text-amber-800">Kho hiện chưa có mẫu vải còn tồn kho.</div>
                        <?php endif; ?>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Giá công may mỗi sản phẩm (VNĐ)</label>
                        <input type="number" name="giaCongMay" min="0" max="100000000" step="1000" value="0"
                               class="w-full px-3.5 py-2.5 rounded-xl border-slate-300 text-xs font-semibold focus:border-slate-900 focus:ring-0">
                        <p class="mt-1 text-[11px] text-slate-400">Để 0 nếu chỉ giới thiệu bán vải, không nhận may thành phẩm.</p>
                    </div>
                </div>

                <div class="space-y-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Ảnh thành phẩm</label>
                        <div class="border-2 border-dashed border-slate-300 hover:border-indigo-500 rounded-2xl p-5 text-center cursor-pointer bg-slate-50/70 hover:bg-slate-50 transition"
                             onclick="document.getElementById('anhLookbookInput').click()">
                            <input type="file" name="anhLookbook" id="anhLookbookInput" accept="image/*" class="hidden" onchange="previewUploadImage(event)">
                            <div id="uploadPlaceholder">
                                <i class="fa-solid fa-cloud-arrow-up text-2xl text-indigo-600 mb-2"></i>
                                <div class="text-xs font-bold text-slate-700">Bấm chọn ảnh thành phẩm từ thiết bị</div>
                                <div class="text-[11px] text-slate-400 mt-0.5">Hỗ trợ JPG, PNG, WEBP</div>
                            </div>
                            <div id="uploadPreviewBox" class="hidden flex flex-col items-center">
                                <img id="uploadPreviewImg" src="" class="max-h-40 rounded-xl object-contain border border-slate-200 mb-2" alt="Xem trước">
                                <span class="text-[11px] font-bold text-indigo-600">Bấm để đổi ảnh khác</span>
                            </div>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">Mô tả form dáng &amp; lưu ý may mặc</label>
                        <textarea name="moTa" rows="4" placeholder="Chia sẻ form dáng, độ rủ, cách bảo quản để khách hàng dễ chọn..."
                                  class="w-full px-3.5 py-2.5 rounded-xl border-slate-300 text-xs focus:border-slate-900 focus:ring-0"></textarea>
                    </div>
                </div>

                <section class="md:col-span-2 rounded-2xl border border-slate-200 bg-slate-50/60 p-4">
                    <div class="mb-3">
                        <h3 class="text-xs font-extrabold uppercase tracking-wider text-slate-700">Bảng size hỗ trợ may</h3>
                        <p class="mt-0.5 text-[11px] text-slate-500">Tick các size tiệm nhận may (tự gợi ý chiều cao, cân nặng và lượng vải ước tính).</p>
                    </div>
                    <?php $sizeGuides = ['XS' => ['145–155 cm', '40–48 kg'], 'S' => ['150–160 cm', '45–53 kg'], 'M' => ['155–165 cm', '50–60 kg'], 'L' => ['160–170 cm', '58–68 kg'], 'XL' => ['165–175 cm', '65–78 kg'], 'XXL' => ['170–180 cm', '75–90 kg']]; ?>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5 text-xs">
                        <?php foreach (['XS', 'S', 'M', 'L', 'XL', 'XXL'] as $sizeCode): ?>
                            <label class="flex items-center justify-between gap-2 p-3 rounded-xl bg-white border border-slate-200 cursor-pointer hover:border-indigo-300">
                                <span class="flex items-center gap-2">
                                    <input type="checkbox" name="sizes[<?= $sizeCode ?>][enabled]" value="1" onchange="toggleLookbookSizeRow(this, '<?= $sizeCode ?>')" class="rounded text-slate-900 focus:ring-slate-900">
                                    <span>
                                        <strong class="text-slate-900"><?= $sizeCode ?></strong>
                                        <span class="block text-[10px] text-slate-400"><?= $sizeGuides[$sizeCode][0] ?> · <?= $sizeGuides[$sizeCode][1] ?></span>
                                    </span>
                                </span>
                                <span id="lookbookMeters<?= $sizeCode ?>" class="text-[11px] font-bold text-indigo-600">Chưa chọn</span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </section>

                <button type="submit" <?= empty($fabrics) ? 'disabled' : '' ?>
                        class="md:col-span-2 w-full py-3.5 bg-slate-900 hover:bg-indigo-600 disabled:opacity-50 text-white rounded-xl text-xs font-extrabold transition shadow-sm flex items-center justify-center gap-2">
                    <i class="fa-solid fa-cloud-arrow-up"></i> Gửi mẫu chờ Admin duyệt lên Lookbook
                </button>
            </form>
        </section>

        <!-- Modal cập nhật tài khoản thụ hưởng -->
        <div id="payoutAccountModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/60 backdrop-blur-sm p-4" onclick="if(event.target===this) closePayoutAccountModal()">
            <section class="w-full max-w-lg rounded-3xl bg-white p-6 shadow-2xl">
                <div class="mb-5 flex items-start justify-between gap-4">
                    <div>
                        <h2 class="font-extrabold text-slate-900 text-lg flex items-center gap-2">
                            <i class="fa-solid fa-building-columns text-indigo-600"></i>
                            <span><?= $hasBankDetails ? 'Cập nhật tài khoản thụ hưởng' : 'Thêm tài khoản thụ hưởng' ?></span>
                        </h2>
                        <p class="text-xs text-slate-500 mt-1">Thông tin này được dùng để tạo mã VietQR khi Admin duyệt lệnh rút tiền.</p>
                    </div>
                    <button type="button" onclick="closePayoutAccountModal()" class="w-8 h-8 rounded-lg text-slate-500 hover:bg-slate-100"><i class="fa-solid fa-xmark"></i></button>
                </div>
                <form method="POST" class="space-y-4">
                    <input type="hidden" name="action" value="save_payout_details">
                    <input type="hidden" name="maNV" value="<?= (int) $currentTailorId ?>">
                    <label class="block text-xs font-bold text-slate-700">Ngân hàng
                        <input name="nganHang" required maxlength="100" value="<?= htmlspecialchars($bankName, ENT_QUOTES, 'UTF-8') ?>" placeholder="VD: Vietcombank, MB Bank..."
                               class="mt-1.5 w-full px-3.5 py-2.5 rounded-xl border-slate-300 text-sm font-normal focus:border-slate-900 focus:ring-0">
                    </label>
                    <label class="block text-xs font-bold text-slate-700">Số tài khoản
                        <input name="soTaiKhoan" required inputmode="numeric" pattern="[0-9]{6,30}" maxlength="30" value="<?= htmlspecialchars($bankAccount, ENT_QUOTES, 'UTF-8') ?>" placeholder="6–30 chữ số"
                               class="mt-1.5 w-full px-3.5 py-2.5 rounded-xl border-slate-300 text-sm font-normal focus:border-slate-900 focus:ring-0">
                    </label>
                    <label class="block text-xs font-bold text-slate-700">Tên chủ tài khoản
                        <input name="tenChuTaiKhoan" required maxlength="150" value="<?= htmlspecialchars($accountHolder, ENT_QUOTES, 'UTF-8') ?>" placeholder="NGUYEN VAN A"
                               class="mt-1.5 w-full px-3.5 py-2.5 rounded-xl border-slate-300 text-sm font-normal focus:border-slate-900 focus:ring-0">
                    </label>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" onclick="closePayoutAccountModal()" class="px-4 py-2.5 rounded-xl border border-slate-200 text-slate-700 text-xs font-bold">Hủy</button>
                        <button type="submit" class="px-5 py-2.5 rounded-xl bg-slate-900 hover:bg-indigo-600 text-white text-xs font-extrabold transition">
                            <i class="fa-solid fa-floppy-disk mr-1.5"></i> Lưu tài khoản
                        </button>
                    </div>
                </form>
            </section>
        </div>
    <?php endif; ?>

    <?php else: ?>
    <!-- ========================================================================= -->
    <!-- LOOKBOOK KHÁCH HÀNG (ĐÃ BỎ CÔNG THỨC TÍNH VẢI + BỘ LỌC MỚI GỌN ĐẸP)      -->
    <!-- ========================================================================= -->
    <?php
        $optMauSac = $filterOptions['mau_sac'] ?? [];
        $optCategories = $filterOptions['categories'] ?? [];
        $selCategory = trim((string) ($_GET['category'] ?? 'Tất cả mẫu'));
        $selKeyword  = trim((string) ($_GET['keyword'] ?? ''));
        $selMauSac   = trim((string) ($_GET['mau_sac'] ?? ''));
        $selSort     = trim((string) ($_GET['sort'] ?? 'default'));

        $buildLookbookUrl = static function (array $overrides = []) use ($refCode, $selCategory, $selKeyword, $selMauSac, $selSort): string {
            $params = array_merge([
                'module'   => 'lookbook',
                'tab'      => 'lookbook',
                'ref'      => $refCode,
                'category' => $selCategory === 'Tất cả mẫu' ? '' : $selCategory,
                'keyword'  => $selKeyword,
                'mau_sac'  => $selMauSac,
                'sort'     => $selSort === 'default' ? '' : $selSort,
            ], $overrides);
            $params = array_filter($params, static fn($v) => $v !== '' && $v !== null);
            $params['module'] = 'lookbook';
            $params['tab'] = 'lookbook';
            return '/index.php?' . http_build_query($params);
        };

        $hasActiveFilter = ($selKeyword !== '' || $selMauSac !== '' || ($selCategory !== '' && $selCategory !== 'Tất cả mẫu') || $selSort !== 'default');
    ?>

    <!-- Header tiêu đề Lookbook -->
    <section class="flex flex-col md:flex-row md:items-end justify-between gap-4 pb-6 border-b border-slate-200 mb-6">
        <div>
            <nav class="text-xs text-slate-500 flex items-center gap-2 mb-2">
                <a href="/index.php?module=storefront" class="hover:text-slate-900">Trang chủ</a>
                <span>/</span>
                <span class="font-semibold text-slate-900">Lookbook &amp; Đặt may</span>
            </nav>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">
                Lookbook cảm hứng may đo
            </h1>
            <p class="text-sm text-slate-500 mt-1">
                Khám phá thiết kế thực tế từ Đối tác Thợ May Tiệm Vải Online — chọn mua vải đúng định mức hoặc đặt may trọn gói.
            </p>
        </div>

        <div class="flex items-center gap-2.5 shrink-0">
            <a href="/index.php?module=storefront&amp;page=catalog"
               class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl border border-slate-200 bg-white hover:border-slate-400 text-slate-800 text-xs font-bold transition">
                <i class="fa-solid fa-swatchbook text-indigo-600"></i>
                <span>Xem Kho vải</span>
            </a>
            <span class="px-3.5 py-2.5 rounded-xl bg-slate-100 text-xs font-bold text-slate-700">
                <strong class="text-slate-900"><?= count($lookbooks ?? []) ?></strong> mẫu
            </span>
        </div>
    </section>

    <!-- Dải danh mục 1-click -->
    <div class="flex flex-wrap items-center gap-2 mb-5">
        <a href="<?= htmlspecialchars($buildLookbookUrl(['category' => '']), ENT_QUOTES, 'UTF-8') ?>"
           class="px-3.5 py-2 rounded-xl text-xs font-bold transition <?= ($selCategory === '' || $selCategory === 'Tất cả mẫu') ? 'bg-slate-900 text-white shadow-sm' : 'bg-white border border-slate-200 text-slate-700 hover:border-slate-400' ?>">
            Tất cả mẫu
        </a>
        <?php foreach ($optCategories as $catName): ?>
            <?php $catActive = ($selCategory === (string) $catName); ?>
            <a href="<?= htmlspecialchars($buildLookbookUrl(['category' => (string) $catName]), ENT_QUOTES, 'UTF-8') ?>"
               class="px-3.5 py-2 rounded-xl text-xs font-semibold transition <?= $catActive ? 'bg-slate-900 text-white shadow-sm' : 'bg-white border border-slate-200 text-slate-700 hover:border-slate-400' ?>">
                <?= htmlspecialchars((string) $catName, ENT_QUOTES, 'UTF-8') ?>
            </a>
        <?php endforeach; ?>
    </div>

    <!-- Bộ lọc gọn trong 1 thanh sạch sẽ -->
    <form method="GET" action="/index.php" class="bg-white border border-slate-200 rounded-2xl p-4 shadow-sm mb-6">
        <input type="hidden" name="module" value="lookbook">
        <input type="hidden" name="tab" value="lookbook">
        <?php if ($refCode !== ''): ?>
            <input type="hidden" name="ref" value="<?= htmlspecialchars($refCode, ENT_QUOTES, 'UTF-8') ?>">
        <?php endif; ?>
        <?php if ($selCategory !== '' && $selCategory !== 'Tất cả mẫu'): ?>
            <input type="hidden" name="category" value="<?= htmlspecialchars($selCategory, ENT_QUOTES, 'UTF-8') ?>">
        <?php endif; ?>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-center">
            <!-- Ô tìm kiếm -->
            <div class="lg:col-span-6 relative">
                <i class="fa-solid fa-magnifying-glass text-xs text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"></i>
                <input type="search" name="keyword" value="<?= htmlspecialchars($selKeyword, ENT_QUOTES, 'UTF-8') ?>"
                       placeholder="Tìm tên mẫu thiết kế (VD: Áo polo, Áo dài...), tiệm may..."
                       class="w-full pl-9 pr-3 py-2.5 rounded-xl border-slate-200 bg-slate-50 focus:bg-white focus:border-slate-900 focus:ring-0 text-xs font-medium">
            </div>

            <!-- Màu sắc -->
            <div class="lg:col-span-2">
                <select name="mau_sac" onchange="this.form.submit()"
                        class="w-full py-2.5 px-3 rounded-xl border-slate-200 bg-slate-50 focus:bg-white focus:border-slate-900 focus:ring-0 text-xs font-semibold text-slate-700">
                    <option value="">Tất cả màu sắc</option>
                    <?php foreach ($optMauSac as $ms): ?>
                        <option value="<?= htmlspecialchars((string) $ms, ENT_QUOTES, 'UTF-8') ?>" <?= $selMauSac === (string) $ms ? 'selected' : '' ?>>
                            <?= htmlspecialchars((string) $ms, ENT_QUOTES, 'UTF-8') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- Sắp xếp -->
            <div class="lg:col-span-2">
                <select name="sort" onchange="this.form.submit()"
                        class="w-full py-2.5 px-3 rounded-xl border-slate-200 bg-slate-50 focus:bg-white focus:border-slate-900 focus:ring-0 text-xs font-semibold text-slate-700">
                    <option value="default" <?= $selSort === 'default' ? 'selected' : '' ?>>Mặc định</option>
                    <option value="price_asc" <?= $selSort === 'price_asc' ? 'selected' : '' ?>>Giá vải: Thấp &rarr; Cao</option>
                    <option value="price_desc" <?= $selSort === 'price_desc' ? 'selected' : '' ?>>Giá vải: Cao &rarr; Thấp</option>
                    <option value="newest" <?= $selSort === 'newest' ? 'selected' : '' ?>>Mới đăng nhất</option>
                </select>
            </div>

            <!-- Nút Lọc / Xóa lọc -->
            <div class="lg:col-span-2 flex items-center gap-2">
                <button type="submit" class="flex-1 py-2.5 px-3 rounded-xl bg-slate-900 hover:bg-indigo-600 text-white text-xs font-bold transition">
                    Lọc
                </button>
                <?php if ($hasActiveFilter): ?>
                    <a href="/index.php?module=lookbook&amp;tab=lookbook<?= $refCode !== '' ? '&amp;ref=' . urlencode($refCode) : '' ?>"
                       class="py-2.5 px-3 rounded-xl border border-slate-200 hover:bg-slate-100 text-slate-600 text-xs font-bold transition" title="Xóa toàn bộ bộ lọc">
                        <i class="fa-solid fa-rotate-left"></i>
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </form>

    <!-- Lưới thẻ Lookbook -->
    <?php if (empty($lookbooks)): ?>
        <div class="bg-white rounded-3xl border border-slate-200 p-12 text-center shadow-sm">
            <div class="w-14 h-14 mx-auto rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center text-xl mb-4">
                <i class="fa-regular fa-images"></i>
            </div>
            <h3 class="text-lg font-extrabold text-slate-900">Không có mẫu Lookbook nào khớp bộ lọc</h3>
            <p class="text-sm text-slate-500 mt-1">Thử bỏ bớt điều kiện lọc hoặc khám phá toàn bộ mẫu vải trong Kho vải.</p>
            <div class="mt-5 flex items-center justify-center gap-3">
                <a href="/index.php?module=lookbook&amp;tab=lookbook<?= $refCode !== '' ? '&amp;ref=' . urlencode($refCode) : '' ?>"
                   class="px-5 py-2.5 rounded-xl bg-slate-900 text-white text-xs font-bold">Xem tất cả Lookbook</a>
                <a href="/index.php?module=storefront&amp;page=catalog"
                   class="px-5 py-2.5 rounded-xl border border-slate-200 text-slate-700 text-xs font-bold">Mở Kho vải</a>
            </div>
        </div>
    <?php else: ?>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
            <?php foreach ($lookbooks as $lb): ?>
                <?php
                    $sizeChartJson = htmlspecialchars(json_encode($lb['SizeChart'] ?? [], JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_HEX_TAG) ?: '[]', ENT_QUOTES, 'UTF-8');
                    $isDesign = empty($lb['isFabricProduct']);
                    $lbInStock = !isset($lb['InStock']) || (int) $lb['InStock'] === 1;
                    $effectiveRef = $refCode ?: ($lb['AffiliateCode'] ?? ($tailor['AffiliateCode'] ?? ''));
                    $tailorLabel = ($lb['TenTiemMay'] ?? '') ?: ($lb['TenNV'] ?? ($referralTailor['TenTiemMay'] ?? 'Thợ may đối tác'));
                    $tailorMetaJson = htmlspecialchars(json_encode([
                        'tenNV' => (string) ($lb['TenNV'] ?? $tailorLabel),
                        'tenTiemMay' => (string) ($lb['TenTiemMay'] ?? ''),
                        'sdt' => (string) ($lb['SDT'] ?? ''),
                        'capBac' => (string) ($lb['CapBac'] ?? 'Thợ may đối tác'),
                        'affiliateCode' => (string) ($lb['AffiliateCode'] ?? ''),
                        'giaCongMay' => (float) ($lb['GiaCongMay'] ?? 0),
                        'inStock' => $lbInStock,
                    ], JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_HEX_TAG | JSON_UNESCAPED_UNICODE) ?: '{}', ENT_QUOTES, 'UTF-8');
                ?>
                <article class="bg-white rounded-2xl border border-slate-200/90 shadow-sm hover:shadow-xl hover:border-slate-300 transition-all duration-300 overflow-hidden flex flex-col group">
                    <!-- Ảnh mẫu -->
                    <div onclick="openDetailModal('<?= addslashes((string) $lb['TenLookBook']) ?>', '<?= addslashes((string) $lb['URLHinhAnh']) ?>', '<?= addslashes((string) $tailorLabel) ?>', '<?= addslashes((string) ($lb['SDT'] ?? '')) ?>', '<?= addslashes((string) $lb['MaVaiCode']) ?>', '<?= addslashes((string) $lb['TenSP']) ?>', '<?= addslashes((string) $lb['DinhLuongVai']) ?>', '<?= addslashes((string) $lb['MoTa']) ?>', <?= (float) ($lb['DonGia'] ?: 185000) ?>, <?= $sizeChartJson ?>, <?= (int) $lb['MaLookBook'] ?>, <?= (float) ($lb['GiaCongMay'] ?? 0) ?>, <?= $tailorMetaJson ?>)"
                         class="relative aspect-[4/5] overflow-hidden bg-slate-100 cursor-pointer">
                        <img src="<?= htmlspecialchars((string) $lb['URLHinhAnh'], ENT_QUOTES, 'UTF-8') ?>"
                             onerror="this.src='/hinhanh/fabric-silk-gloss.jpg'"
                             loading="lazy"
                             class="fabric-card-img w-full h-full object-cover <?= $lbInStock ? '' : 'grayscale-[35%] opacity-75' ?>"
                             alt="<?= htmlspecialchars((string) $lb['TenLookBook'], ENT_QUOTES, 'UTF-8') ?>">

                        <?php if (!$lbInStock): ?>
                            <div class="absolute inset-0 bg-slate-950/35 flex items-center justify-center pointer-events-none">
                                <span class="px-3.5 py-1.5 rounded-full bg-slate-900/90 border border-white/25 text-white text-xs font-extrabold uppercase tracking-wider shadow-lg">
                                    <i class="fa-solid fa-circle-pause text-amber-300 mr-1.5"></i>Vải tạm hết hàng
                                </span>
                            </div>
                        <?php endif; ?>

                        <!-- Nhãn loại & danh mục -->
                        <div class="absolute top-3 left-3 right-3 flex items-center justify-between gap-2">
                            <span class="px-2.5 py-1 rounded-lg text-[10px] font-extrabold shadow-sm <?= $lbInStock ? ($isDesign ? 'bg-emerald-600 text-white' : 'bg-slate-900/85 text-white') : 'bg-rose-600 text-white' ?>">
                                <i class="fa-solid <?= $lbInStock ? ($isDesign ? 'fa-scissors' : 'fa-swatchbook') : 'fa-ban' ?> mr-1"></i>
                                <?= $lbInStock ? ($isDesign ? 'Thiết kế Thợ May' : 'Vải kho Tiệm Vải Online') : 'Tạm hết hàng' ?>
                            </span>
                            <span class="px-2.5 py-1 rounded-lg bg-white/90 backdrop-blur text-[10px] font-bold text-slate-700 shadow-sm">
                                <?= htmlspecialchars((string) ($lb['DanhMuc'] ?? 'Lookbook'), ENT_QUOTES, 'UTF-8') ?>
                            </span>
                        </div>

                        <!-- Giá vải nổi ở đáy ảnh -->
                        <div class="absolute bottom-3 left-3 right-3 px-3.5 py-2.5 rounded-xl bg-white/95 backdrop-blur border border-slate-200/70 shadow-md flex items-center justify-between gap-2">
                            <div class="min-w-0">
                                <div class="text-[10px] font-bold text-slate-400 truncate"><?= htmlspecialchars((string) $lb['MaVaiCode'], ENT_QUOTES, 'UTF-8') ?></div>
                                <div class="text-[11px] font-semibold text-slate-700 truncate"><?= htmlspecialchars((string) ($lb['MauSac'] ?? ''), ENT_QUOTES, 'UTF-8') ?></div>
                            </div>
                            <div class="text-right shrink-0">
                                <span class="text-sm font-extrabold text-slate-900"><?= number_format((float) ($lb['DonGia'] ?: 185000), 0, ',', '.') ?>₫</span>
                                <span class="text-[10px] text-slate-500 font-semibold">/m</span>
                            </div>
                        </div>
                    </div>

                    <!-- Nội dung card -->
                    <div class="p-4 flex-1 flex flex-col">
                        <div class="text-[11px] font-semibold text-emerald-700 mb-1 truncate">
                            <i class="fa-solid fa-store mr-1"></i><?= htmlspecialchars((string) $tailorLabel, ENT_QUOTES, 'UTF-8') ?>
                        </div>

                        <h3 onclick="openDetailModal('<?= addslashes((string) $lb['TenLookBook']) ?>', '<?= addslashes((string) $lb['URLHinhAnh']) ?>', '<?= addslashes((string) $tailorLabel) ?>', '<?= addslashes((string) ($lb['SDT'] ?? '')) ?>', '<?= addslashes((string) $lb['MaVaiCode']) ?>', '<?= addslashes((string) $lb['TenSP']) ?>', '<?= addslashes((string) $lb['DinhLuongVai']) ?>', '<?= addslashes((string) $lb['MoTa']) ?>', <?= (float) ($lb['DonGia'] ?: 185000) ?>, <?= $sizeChartJson ?>, <?= (int) $lb['MaLookBook'] ?>, <?= (float) ($lb['GiaCongMay'] ?? 0) ?>, <?= $tailorMetaJson ?>)"
                            class="font-extrabold text-slate-900 text-[15px] leading-snug cursor-pointer hover:text-indigo-600 transition line-clamp-2">
                            <?= htmlspecialchars((string) $lb['TenLookBook'], ENT_QUOTES, 'UTF-8') ?>
                        </h3>

                        <?php if ($isDesign): ?>
                            <p class="text-xs text-slate-500 mt-1.5 truncate">
                                Vải gợi ý: <strong class="text-slate-700"><?= htmlspecialchars((string) $lb['TenSP'], ENT_QUOTES, 'UTF-8') ?></strong>
                            </p>
                        <?php endif; ?>

                        <!-- Nút hành động gọn gàng -->
                        <?php
                            $isAdminLookbookView = !empty($isAdminView) || !empty($isAdmin);
                            $loggedInTailorMaNV = !empty($isLoggedIn) ? (int) ($sessionUser['MaNV'] ?? (!empty($isTailor) ? ($tailor['MaNV'] ?? 0) : 0)) : 0;
                            $isOwnTailorDesign = ($loggedInTailorMaNV > 0 && (int) ($lb['MaNV'] ?? 0) === $loggedInTailorMaNV);
                        ?>
                        <div class="mt-auto pt-4 border-t border-slate-100 space-y-2">
                            <?php if ($isAdminLookbookView): ?>
                                <div class="flex items-center gap-2">
                                    <button type="button"
                                            onclick="openDetailModal('<?= addslashes((string) $lb['TenLookBook']) ?>', '<?= addslashes((string) $lb['URLHinhAnh']) ?>', '<?= addslashes((string) $tailorLabel) ?>', '<?= addslashes((string) ($lb['SDT'] ?? '')) ?>', '<?= addslashes((string) $lb['MaVaiCode']) ?>', '<?= addslashes((string) $lb['TenSP']) ?>', '<?= addslashes((string) $lb['DinhLuongVai']) ?>', '<?= addslashes((string) $lb['MoTa']) ?>', <?= (float) ($lb['DonGia'] ?: 185000) ?>, <?= $sizeChartJson ?>, <?= (int) $lb['MaLookBook'] ?>, <?= (float) ($lb['GiaCongMay'] ?? 0) ?>, <?= $tailorMetaJson ?>)"
                                            class="flex-1 py-2.5 px-3 bg-slate-100 hover:bg-slate-200 text-slate-800 rounded-xl text-xs font-bold transition">
                                        Xem chi tiết
                                    </button>
                                    <a href="/index.php?module=admin&amp;section=admin-overview"
                                       class="flex-1 py-2.5 px-3 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-xs font-bold transition flex items-center justify-center gap-1.5">
                                        <i class="fa-solid fa-gauge-high text-[11px]"></i> Quản lý Admin
                                    </a>
                                </div>
                            <?php elseif ($lbInStock): ?>
                                <div class="flex items-center gap-2">
                                    <button type="button"
                                            onclick="openAffiliateBuyModal('<?= addslashes((string) $lb['TenLookBook']) ?>', '<?= addslashes((string) $lb['URLHinhAnh']) ?>', '<?= addslashes((string) $lb['MaVaiCode']) ?>', '<?= addslashes((string) $lb['TenSP']) ?>', <?= (float) ($lb['DonGia'] ?: 185000) ?>, '<?= addslashes((string) $lb['DinhLuongVai']) ?>', '<?= addslashes((string) $effectiveRef) ?>', '<?= addslashes((string) $tailorLabel) ?>', 'buy', <?= $sizeChartJson ?>, <?= (int) $lb['MaLookBook'] ?>, <?= (float) ($lb['GiaCongMay'] ?? 0) ?>)"
                                            class="flex-1 py-2.5 px-3 bg-slate-900 hover:bg-indigo-600 text-white rounded-xl text-xs font-bold transition flex items-center justify-center gap-1.5">
                                        <i class="fa-solid fa-bolt text-amber-300"></i> Mua vải
                                    </button>
                                    <button type="button"
                                            onclick="openAffiliateBuyModal('<?= addslashes((string) $lb['TenLookBook']) ?>', '<?= addslashes((string) $lb['URLHinhAnh']) ?>', '<?= addslashes((string) $lb['MaVaiCode']) ?>', '<?= addslashes((string) $lb['TenSP']) ?>', <?= (float) ($lb['DonGia'] ?: 185000) ?>, '<?= addslashes((string) $lb['DinhLuongVai']) ?>', '<?= addslashes((string) $effectiveRef) ?>', '<?= addslashes((string) $tailorLabel) ?>', 'add', <?= $sizeChartJson ?>, <?= (int) $lb['MaLookBook'] ?>, <?= (float) ($lb['GiaCongMay'] ?? 0) ?>)"
                                            class="px-3 py-2.5 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 rounded-xl text-xs font-bold transition whitespace-nowrap"
                                            title="Thêm vào giỏ hàng">
                                        <i class="fa-solid fa-cart-plus"></i>
                                    </button>
                                    <button type="button"
                                            onclick="openDetailModal('<?= addslashes((string) $lb['TenLookBook']) ?>', '<?= addslashes((string) $lb['URLHinhAnh']) ?>', '<?= addslashes((string) $tailorLabel) ?>', '<?= addslashes((string) ($lb['SDT'] ?? '')) ?>', '<?= addslashes((string) $lb['MaVaiCode']) ?>', '<?= addslashes((string) $lb['TenSP']) ?>', '<?= addslashes((string) $lb['DinhLuongVai']) ?>', '<?= addslashes((string) $lb['MoTa']) ?>', <?= (float) ($lb['DonGia'] ?: 185000) ?>, <?= $sizeChartJson ?>, <?= (int) $lb['MaLookBook'] ?>, <?= (float) ($lb['GiaCongMay'] ?? 0) ?>, <?= $tailorMetaJson ?>)"
                                            class="px-3 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-bold transition whitespace-nowrap">
                                        Chi tiết
                                    </button>
                                </div>

                                <?php if ((float) ($lb['GiaCongMay'] ?? 0) > 0): ?>
                                    <?php if ($isOwnTailorDesign): ?>
                                        <div class="w-full py-2.5 px-3 rounded-xl bg-slate-100 border border-slate-200 text-slate-500 text-xs font-bold flex items-center justify-center gap-1.5 cursor-not-allowed"
                                             title="Bạn không thể tự đặt may thành phẩm từ mẫu do chính mình đăng">
                                            <i class="fa-solid fa-user-check text-slate-400"></i>
                                            <span>Mẫu của bạn · Không thể tự đặt may</span>
                                        </div>
                                    <?php else: ?>
                                        <button type="button"
                                                onclick="openAffiliateBuyModal('<?= addslashes((string) $lb['TenLookBook']) ?>', '<?= addslashes((string) $lb['URLHinhAnh']) ?>', '<?= addslashes((string) $lb['MaVaiCode']) ?>', '<?= addslashes((string) $lb['TenSP']) ?>', <?= (float) ($lb['DonGia'] ?: 185000) ?>, '<?= addslashes((string) $lb['DinhLuongVai']) ?>', '<?= addslashes((string) $effectiveRef) ?>', '<?= addslashes((string) $tailorLabel) ?>', 'tailor', <?= $sizeChartJson ?>, <?= (int) $lb['MaLookBook'] ?>, <?= (float) $lb['GiaCongMay'] ?>)"
                                                class="w-full py-2.5 px-3 rounded-xl bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 text-emerald-800 text-xs font-extrabold transition flex items-center justify-center gap-1.5">
                                            <i class="fa-solid fa-scissors"></i>
                                            <span>Đặt may thành phẩm (+<?= number_format((float) $lb['GiaCongMay'], 0, ',', '.') ?>₫ công)</span>
                                        </button>
                                    <?php endif; ?>
                                <?php endif; ?>
                            <?php else: ?>
                                <div class="flex items-center gap-2">
                                    <button type="button" disabled
                                            class="flex-1 py-2.5 px-3 bg-rose-50 border border-rose-200 text-rose-500 rounded-xl text-xs font-bold cursor-not-allowed flex items-center justify-center gap-1.5">
                                        <i class="fa-solid fa-ban text-[11px]"></i> Tạm hết hàng
                                    </button>
                                    <button type="button"
                                            onclick="openDetailModal('<?= addslashes((string) $lb['TenLookBook']) ?>', '<?= addslashes((string) $lb['URLHinhAnh']) ?>', '<?= addslashes((string) $tailorLabel) ?>', '<?= addslashes((string) ($lb['SDT'] ?? '')) ?>', '<?= addslashes((string) $lb['MaVaiCode']) ?>', '<?= addslashes((string) $lb['TenSP']) ?>', '<?= addslashes((string) $lb['DinhLuongVai']) ?>', '<?= addslashes((string) $lb['MoTa']) ?>', <?= (float) ($lb['DonGia'] ?: 185000) ?>, <?= $sizeChartJson ?>, <?= (int) $lb['MaLookBook'] ?>, <?= (float) ($lb['GiaCongMay'] ?? 0) ?>, <?= $tailorMetaJson ?>)"
                                            class="px-3 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-bold transition whitespace-nowrap">
                                        Chi tiết
                                    </button>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php endif; ?>
</main>

<!-- POPUP MODAL CHI TIẾT MẪU LOOKBOOK -->
<div id="detailModal" class="fixed inset-0 bg-slate-950/60 backdrop-blur-sm z-50 hidden flex items-center justify-center p-4" onclick="if(event.target===this) this.classList.add('hidden')">
    <div class="bg-white max-w-2xl w-full rounded-3xl overflow-hidden shadow-2xl flex flex-col md:flex-row max-h-[90vh]">
        <div class="md:w-1/2 bg-slate-100">
            <img id="modalImg" src="" class="w-full h-full object-cover min-h-[280px]" alt="Mẫu may">
        </div>
        <div class="md:w-1/2 p-6 flex flex-col justify-between overflow-y-auto">
            <div>
                <div class="flex items-center justify-between mb-2">
                    <span class="text-[11px] font-extrabold text-indigo-600 uppercase tracking-wider">Chi tiết Lookbook</span>
                    <button type="button" onclick="document.getElementById('detailModal').classList.add('hidden')" class="w-8 h-8 rounded-lg text-slate-400 hover:bg-slate-100 hover:text-slate-700"><i class="fa-solid fa-xmark"></i></button>
                </div>
                <h3 id="modalTitle" class="text-lg font-extrabold text-slate-900 leading-snug"></h3>
                <p id="modalDesc" class="text-xs text-slate-500 mt-2 leading-relaxed"></p>

                <div class="mt-4 p-3.5 rounded-xl bg-emerald-50/60 border border-emerald-200/80 text-xs space-y-1.5">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-[10px] font-extrabold text-emerald-700 uppercase tracking-wider flex items-center gap-1.5">
                            <i class="fa-solid fa-scissors"></i> Thợ may
                        </span>
                        <span id="modalTailorBadge" class="px-2 py-0.5 rounded-full bg-white border border-emerald-200 text-[10px] font-bold text-emerald-700">Thợ may đối tác</span>
                    </div>
                    <div id="modalTailor" class="font-extrabold text-slate-900 text-sm"></div>
                    <div id="modalTailorShop" class="hidden text-slate-600 font-medium"></div>
                    <div id="modalPhone" class="text-slate-600"></div>
                    <div id="modalTailorExtra" class="hidden pt-1 border-t border-emerald-200/60 flex flex-wrap items-center gap-2 text-[11px]"></div>
                </div>

                <div class="mt-3 p-3.5 rounded-xl bg-indigo-50/70 border border-indigo-100 text-xs space-y-1">
                    <div class="text-[10px] font-bold text-indigo-500 uppercase tracking-wider">Chất liệu vải gắn thẻ</div>
                    <div id="modalFabric" class="font-bold text-indigo-950"></div>
                </div>

                <div id="modalSizeChart" class="hidden mt-3 rounded-xl border border-slate-200 p-3">
                    <h4 class="text-[11px] font-extrabold text-slate-800 uppercase mb-2">Bảng size &amp; định mức vải</h4>
                    <div class="overflow-x-auto">
                        <table class="min-w-full text-[11px] text-center">
                            <thead class="text-slate-500 border-b border-slate-100"><tr><th class="p-1.5 text-left">Size</th><th class="p-1.5">Cao (cm)</th><th class="p-1.5">Nặng (kg)</th><th class="p-1.5">Vải (m)</th></tr></thead>
                            <tbody id="modalSizeChartBody" class="divide-y divide-slate-100"></tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="mt-6 pt-4 border-t border-slate-100 flex gap-2">
                <button type="button" id="modalBuyBtn" class="flex-1 py-2.5 bg-slate-900 hover:bg-indigo-600 text-white rounded-xl text-xs font-bold transition flex items-center justify-center gap-1.5">
                    <i class="fa-solid fa-bolt text-amber-300"></i> Mua vải ngay
                </button>
                <button type="button" id="modalAddCartBtn" class="px-3.5 py-2.5 bg-indigo-50 hover:bg-indigo-100 text-indigo-700 rounded-xl text-xs font-bold transition">
                    <i class="fa-solid fa-cart-plus mr-1"></i> + Giỏ
                </button>
            </div>
        </div>
    </div>
</div>

<!-- POPUP MODAL MUA VẢI / ĐẶT MAY -->
<div id="buyModal" class="fixed inset-0 bg-slate-950/60 backdrop-blur-sm z-50 hidden flex items-center justify-center p-4" onclick="if(event.target===this) closeBuyModal()">
    <div class="bg-white max-w-lg w-full rounded-3xl overflow-hidden shadow-2xl flex flex-col">
        <div class="p-5 border-b border-slate-100 flex items-center justify-between bg-slate-50/80">
            <div>
                <span class="text-[10px] font-extrabold text-indigo-600 uppercase tracking-wider">Mua vải chính hãng theo Lookbook</span>
                <h3 class="text-base font-extrabold text-slate-900 mt-0.5">Đặt mua từ thiết kế</h3>
            </div>
            <button type="button" onclick="closeBuyModal()" class="w-8 h-8 rounded-lg text-slate-400 hover:bg-slate-100 hover:text-slate-700"><i class="fa-solid fa-xmark"></i></button>
        </div>

        <form method="POST" id="buyForm" class="p-6 space-y-4">
            <input type="hidden" name="action" value="buy_via_affiliate">
            <input type="hidden" name="refCode" id="buyRefCode" value="<?= htmlspecialchars((string) ($refCode ?: ($tailor['AffiliateCode'] ?? '')), ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="maVaiCode" id="buyMaVaiCode" value="#LN-55">
            <input type="hidden" name="donGia" id="buyDonGia" value="185000">

            <div id="buyModeControls" class="grid grid-cols-2 gap-1 p-1 rounded-xl bg-slate-100">
                <button type="button" id="buyModeBuy" onclick="setBuyMode('buy')" class="py-2 rounded-lg text-xs font-bold transition flex items-center justify-center">
                    <i class="fa-solid fa-bolt mr-1.5"></i> Mua ngay
                </button>
                <button type="button" id="buyModeAdd" onclick="setBuyMode('add')" class="py-2 rounded-lg text-xs font-bold transition flex items-center justify-center">
                    <i class="fa-solid fa-cart-plus mr-1.5"></i> Thêm vào giỏ
                </button>
            </div>
            <p id="buyModeHint" class="text-[11px] text-slate-500 -mt-1"></p>

            <div class="flex items-center gap-3.5 p-3.5 rounded-2xl bg-slate-50 border border-slate-200">
                <img id="buyModalImg" src="" class="w-16 h-20 object-cover rounded-xl border border-slate-200 shrink-0" alt="Mẫu vải">
                <div class="min-w-0 flex-1">
                    <div id="buyModalTitle" class="font-extrabold text-slate-900 text-sm truncate"></div>
                    <div id="buyModalFabric" class="text-xs font-bold text-indigo-600 mt-0.5 truncate"></div>
                    <div class="text-xs text-slate-500 mt-1">Đơn giá: <strong id="buyModalPriceDisplay" class="text-slate-900"></strong>/m</div>
                </div>
            </div>

            <div id="buySizeWrap" class="hidden rounded-xl border border-indigo-100 bg-indigo-50/50 p-3.5">
                <label for="buySizeSelect" class="block text-xs font-bold text-slate-700 mb-1.5">Chọn size theo mẫu</label>
                <select id="buySizeSelect" onchange="updateFabricAmountBySize()" class="w-full rounded-xl border-slate-300 bg-white px-3 py-2 text-xs font-semibold"></select>
                <p id="buySizeInfo" class="mt-1.5 text-[11px] text-slate-500"></p>
            </div>

            <div id="tailorOrderControls" class="hidden rounded-2xl border border-emerald-200 bg-emerald-50/60 p-4 space-y-3">
                <div>
                    <div class="text-xs font-extrabold text-emerald-900">Đặt may thành phẩm</div>
                    <p class="mt-0.5 text-[11px] text-emerald-800">Tiền vải theo size và tiền công may được tính rõ ràng trong cùng một đơn.</p>
                </div>
                <div class="grid grid-cols-2 items-end gap-3">
                    <label class="text-xs font-bold text-slate-700">Số bộ
                        <input id="tailorQuantity" type="number" min="1" max="10" value="1" class="mt-1 w-full rounded-xl border-slate-300 bg-white px-3 py-2 text-sm font-bold">
                    </label>
                    <div class="text-xs text-slate-700">
                        Công may / bộ
                        <strong id="tailorLaborPrice" class="mt-1 block text-base text-emerald-800"></strong>
                    </div>
                </div>
                <button type="button" onclick="addTailoredToCart()" class="w-full rounded-xl bg-emerald-700 hover:bg-emerald-800 px-4 py-3 text-xs font-extrabold text-white transition">
                    <i class="fa-solid fa-cart-plus mr-2"></i>Thêm đơn đặt may vào giỏ
                </button>
            </div>

            <div id="buyFabricPurchaseFields" class="grid grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Số mét vải</label>
                    <input type="number" step="0.1" min="0.5" id="buySoMet" name="soMet" value="2.0" oninput="calculateBuyTotal()"
                           class="w-full px-3.5 py-2.5 rounded-xl border-slate-300 font-extrabold text-slate-900 text-sm focus:border-slate-900 focus:ring-0">
                    <div class="text-[11px] text-slate-400 mt-1">Cắt lẻ từ 0.5m (nhập được 2.2, 2.3...)</div>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Tạm tính</label>
                    <div id="buyTotalDisplay" class="px-3.5 py-2.5 rounded-xl bg-slate-100 border border-slate-200 font-extrabold text-indigo-700 text-sm">0₫</div>
                </div>
            </div>

            <div id="buySubmitControls" class="pt-2 flex gap-2">
                <button type="submit" id="buySubmitBtn" class="flex-1 py-3 bg-slate-900 hover:bg-indigo-600 text-white rounded-xl text-xs font-extrabold transition flex items-center justify-center gap-2">
                    <i id="buySubmitIcon" class="fa-solid fa-check-circle text-emerald-400"></i>
                    <span id="buySubmitLabel">Xác nhận đặt mua</span>
                </button>
                <button type="button" onclick="closeBuyModal()" class="px-4 py-3 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-bold">Đóng</button>
            </div>
        </form>
    </div>
</div>

<!-- POPUP MODAL ĐƠN HÀNG QUA LINK AFFILIATE -->
<div id="tailorOrdersModal" class="fixed inset-0 bg-slate-950/60 backdrop-blur-sm z-50 hidden flex items-center justify-center p-4" onclick="if(event.target===this) closeTailorOrdersModal()">
    <div class="bg-white max-w-3xl w-full rounded-3xl overflow-hidden shadow-2xl flex flex-col max-h-[88vh]">
        <div class="p-5 border-b border-slate-100 flex items-center justify-between bg-slate-50/80">
            <div>
                <span class="text-[10px] font-extrabold text-indigo-600 uppercase tracking-wider">Đối soát Affiliate</span>
                <h3 class="text-base font-extrabold text-slate-900 mt-0.5">
                    Đơn hàng qua link giới thiệu — <?= htmlspecialchars((string) ($tailor['TenTiemMay'] ?? $tailor['TenNV'] ?? 'Thợ May'), ENT_QUOTES, 'UTF-8') ?>
                </h3>
            </div>
            <button type="button" onclick="closeTailorOrdersModal()" class="w-8 h-8 rounded-lg text-slate-400 hover:bg-slate-100"><i class="fa-solid fa-xmark"></i></button>
        </div>

        <div class="p-6 overflow-y-auto">
            <div class="border border-slate-200 rounded-2xl overflow-hidden">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 font-bold text-slate-600 border-b border-slate-200">
                        <tr>
                            <th class="p-3.5">Mã đơn</th>
                            <th class="p-3.5">Nội dung</th>
                            <th class="p-3.5">Hoa hồng</th>
                            <th class="p-3.5">Thời gian</th>
                            <th class="p-3.5 text-center">Trạng thái</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php if (empty($affiliateOrders)): ?>
                            <tr><td colspan="5" class="p-8 text-center text-slate-400">Chưa có đơn hàng nào qua link giới thiệu.</td></tr>
                        <?php else: ?>
                            <?php foreach ($affiliateOrders as $ord): ?>
                                <tr class="hover:bg-slate-50">
                                    <td class="p-3.5 font-mono font-bold text-indigo-600 whitespace-nowrap"><?= htmlspecialchars((string) $ord['MaDonHangCode'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="p-3.5 font-semibold text-slate-900"><?= htmlspecialchars((string) $ord['LoaiGiaoDich'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="p-3.5 font-extrabold text-emerald-600 whitespace-nowrap">+<?= number_format((float) $ord['SoTien'], 0, ',', '.') ?>₫</td>
                                    <td class="p-3.5 text-slate-500 whitespace-nowrap"><?= date('d/m/Y H:i', strtotime((string) $ord['NgayTao'])) ?></td>
                                    <td class="p-3.5 text-center"><span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">Đã cộng ví</span></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- POPUP MODAL MÃ QR AFFILIATE -->
<div id="qrModal" class="fixed inset-0 bg-slate-950/60 backdrop-blur-sm z-50 hidden flex items-center justify-center p-4" onclick="if(event.target===this) closeQrModal()">
    <div class="bg-white max-w-sm w-full rounded-3xl shadow-2xl p-6 text-center">
        <div class="w-12 h-12 mx-auto rounded-2xl bg-indigo-50 text-indigo-600 flex items-center justify-center text-xl mb-3">
            <i class="fa-solid fa-qrcode"></i>
        </div>
        <h3 class="text-base font-extrabold text-slate-900" id="qrModalTitle">Mã QR Tiếp Thị</h3>
        <p class="text-xs text-slate-500 mt-1 mb-4">Khách quét mã sẽ vào thẳng Tiệm Vải Online và tự động gắn mã giới thiệu của bạn.</p>
        <div class="p-3 rounded-2xl border border-slate-200 bg-white inline-block mb-4">
            <img id="qrModalImg" src="" alt="Mã QR" class="w-48 h-48 object-contain">
        </div>
        <div class="w-full text-left bg-slate-50 p-2.5 rounded-xl border border-slate-200 mb-4 text-[11px] font-mono text-slate-600 truncate" id="qrModalUrlText"></div>
        <div class="flex gap-2">
            <button type="button" id="copyQrUrlBtn" class="flex-1 py-2.5 bg-slate-900 hover:bg-indigo-600 text-white rounded-xl text-xs font-bold transition">
                <i class="fa-solid fa-copy mr-1.5"></i> Sao chép Link
            </button>
            <button type="button" onclick="closeQrModal()" class="px-4 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-bold">Đóng</button>
        </div>
    </div>
</div>

<script>
    // Auto-ẩn thông báo server flash
    setTimeout(function () {
        const el = document.getElementById('serverFlashToast');
        if (el) el.remove();
    }, 4500);

    function copyAffiliateUrl(url, label) {
        if (!url) return;
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(url).then(function () {
                if (window.auraToast) window.auraToast('Đã sao chép link giới thiệu ' + label + '!', 'success');
            });
        } else if (window.auraToast) {
            window.auraToast(url, 'info');
        }
    }

    function openDetailModal(title, img, tailor, phone, code, fabric, metric, desc, donGia, sizeChart = [], lookbookId = 0, laborPrice = 0, tailorMeta = null) {
        const meta = (tailorMeta && typeof tailorMeta === 'object') ? tailorMeta : {};
        const tailorPerson = (meta.tenNV || tailor || 'Thợ may đối tác').trim();
        const tailorShop = (meta.tenTiemMay || '').trim();
        const tailorPhone = (meta.sdt || phone || '').trim();
        const tailorLevel = (meta.capBac || 'Thợ may đối tác').trim();
        const tailorCode = (meta.affiliateCode || '').trim();
        const fee = Number(meta.giaCongMay || laborPrice || 0);

        document.getElementById('modalTitle').innerText = title;
        document.getElementById('modalImg').src = img;
        document.getElementById('modalTailor').innerText = tailorPerson;
        const badgeEl = document.getElementById('modalTailorBadge');
        if (badgeEl) badgeEl.innerText = tailorLevel;
        const shopEl = document.getElementById('modalTailorShop');
        if (shopEl) {
            if (tailorShop && tailorShop.toLowerCase() !== tailorPerson.toLowerCase()) {
                shopEl.innerText = 'Nhà may: ' + tailorShop;
                shopEl.classList.remove('hidden');
            } else {
                shopEl.classList.add('hidden');
            }
        }
        document.getElementById('modalPhone').innerText = tailorPhone ? ('SĐT / Zalo: ' + tailorPhone) : 'Liên hệ qua Tiệm Vải Online';
        const extraEl = document.getElementById('modalTailorExtra');
        if (extraEl) {
            const chips = [];
            if (fee > 0) {
                chips.push('<span class="px-2 py-0.5 rounded-md bg-white border border-emerald-200 font-bold text-emerald-800">Công may: ' + new Intl.NumberFormat('vi-VN').format(fee) + '₫/bộ</span>');
            }
            if (tailorCode) {
                chips.push('<span class="px-2 py-0.5 rounded-md bg-white border border-slate-200 font-mono text-slate-600">Mã thợ: ' + tailorCode.replace(/[<>&"]/g, '') + '</span>');
            }
            extraEl.innerHTML = chips.join('');
            extraEl.classList.toggle('hidden', chips.length === 0);
        }
        document.getElementById('modalFabric').innerText = code + ' - ' + fabric;
        document.getElementById('modalDesc').innerText = desc || 'Thiết kế may đo thực tế từ mạng lưới Thợ May Tiệm Vải Online.';

        const sizeWrap = document.getElementById('modalSizeChart');
        const sizeBody = document.getElementById('modalSizeChartBody');
        sizeBody.replaceChildren();
        (Array.isArray(sizeChart) ? sizeChart : []).forEach((size) => {
            const row = document.createElement('tr');
            const heightRange = size.ChieuCaoTuCm && size.ChieuCaoDenCm ? `${Number(size.ChieuCaoTuCm)}–${Number(size.ChieuCaoDenCm)}` : '—';
            const weightRange = size.CanNangTuKg && size.CanNangDenKg ? `${Number(size.CanNangTuKg)}–${Number(size.CanNangDenKg)}` : '—';
            [size.SizeCode, heightRange, weightRange, Number(size.SoMetVai || 0).toFixed(1)].forEach((value) => {
                const cell = document.createElement('td');
                cell.className = 'p-1.5';
                cell.textContent = value;
                row.appendChild(cell);
            });
            sizeBody.appendChild(row);
        });
        sizeWrap.classList.toggle('hidden', !Array.isArray(sizeChart) || sizeChart.length === 0);

        const activeRef = document.getElementById('buyRefCode').value || (window.getAuraAffiliateRef ? window.getAuraAffiliateRef() : '');
        const IS_ADMIN_PREVIEW = <?= (!empty($isAdminView) || !empty($isAdmin)) ? 'true' : 'false' ?>;
        const isInStock = !(tailorMeta && tailorMeta.inStock === false);
        const modalBuyBtn = document.getElementById('modalBuyBtn');
        const modalAddBtn = document.getElementById('modalAddCartBtn');
        if (IS_ADMIN_PREVIEW) {
            modalBuyBtn.disabled = false;
            modalBuyBtn.className = 'flex-1 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-xs font-bold transition flex items-center justify-center gap-1.5';
            modalBuyBtn.innerHTML = '<i class="fa-solid fa-gauge-high"></i> Về Trung tâm Admin';
            modalBuyBtn.onclick = function () {
                window.location.href = '/index.php?module=admin&section=admin-overview';
            };
            modalAddBtn.disabled = true;
            modalAddBtn.classList.add('hidden');
            modalAddBtn.onclick = null;
        } else if (isInStock) {
            modalBuyBtn.disabled = false;
            modalBuyBtn.className = 'flex-1 py-2.5 bg-slate-900 hover:bg-indigo-600 text-white rounded-xl text-xs font-bold transition flex items-center justify-center gap-1.5';
            modalBuyBtn.innerHTML = '<i class="fa-solid fa-bolt text-amber-300"></i> Mua vải ngay';
            modalBuyBtn.onclick = function () {
                document.getElementById('detailModal').classList.add('hidden');
                openAffiliateBuyModal(title, img, code, fabric, donGia || 185000, metric, activeRef, tailor, 'buy', sizeChart, lookbookId, laborPrice);
            };
            modalAddBtn.disabled = false;
            modalAddBtn.classList.remove('hidden');
            modalAddBtn.onclick = function () {
                document.getElementById('detailModal').classList.add('hidden');
                openAffiliateBuyModal(title, img, code, fabric, donGia || 185000, metric, activeRef, tailor, 'add', sizeChart, lookbookId, laborPrice);
            };
        } else {
            modalBuyBtn.disabled = true;
            modalBuyBtn.className = 'flex-1 py-2.5 bg-rose-50 border border-rose-200 text-rose-500 rounded-xl text-xs font-bold cursor-not-allowed flex items-center justify-center gap-1.5';
            modalBuyBtn.innerHTML = '<i class="fa-solid fa-ban"></i> Vải tạm hết hàng';
            modalBuyBtn.onclick = null;
            modalAddBtn.disabled = true;
            modalAddBtn.classList.add('hidden');
            modalAddBtn.onclick = null;
        }

        document.getElementById('detailModal').classList.remove('hidden');
    }

    function getCart() {
        try { return JSON.parse(localStorage.getItem('aura_lookbook_cart') || '[]'); }
        catch (e) { return []; }
    }

    function saveCart(cart) {
        try {
            localStorage.setItem('aura_lookbook_cart', JSON.stringify(cart));
            window.dispatchEvent(new CustomEvent('aura:cart-updated'));
            return true;
        } catch (e) { return false; }
    }

    let currentBuyMode = 'buy';
    let currentBuyItem = null;
    let currentBuyDonGia = 185000;

    function setBuyMode(mode) {
        currentBuyMode = mode === 'add' ? 'add' : 'buy';
        const isAdd = currentBuyMode === 'add';
        const buyBtn = document.getElementById('buyModeBuy');
        const addBtn = document.getElementById('buyModeAdd');
        const hint = document.getElementById('buyModeHint');
        const label = document.getElementById('buySubmitLabel');
        const icon = document.getElementById('buySubmitIcon');

        if (buyBtn) buyBtn.className = 'py-2 rounded-lg text-xs font-bold transition flex items-center justify-center ' + (isAdd ? 'text-slate-600' : 'bg-white text-slate-900 shadow-sm');
        if (addBtn) addBtn.className = 'py-2 rounded-lg text-xs font-bold transition flex items-center justify-center ' + (isAdd ? 'bg-white text-indigo-700 shadow-sm' : 'text-slate-600');
        if (hint) hint.textContent = isAdd ? 'Thêm vào giỏ để chọn thêm nhiều mẫu rồi thanh toán một lần.' : 'Chuyển thẳng sang trang thanh toán VietQR / COD.';
        if (label) label.textContent = isAdd ? 'Thêm vào giỏ hàng' : 'Mua ngay & Thanh toán';
        if (icon) icon.className = isAdd ? 'fa-solid fa-cart-plus text-emerald-400' : 'fa-solid fa-check-circle text-emerald-400';
    }

    function addCurrentItemToCart() {
        if (typeof window.requireLoginToShop === 'function' && !window.requireLoginToShop('thêm vào giỏ hàng')) return;
        if (!currentBuyItem) return;
        const soMet = Math.max(0.5, Math.round((parseFloat(document.getElementById('buySoMet').value) || 0.5) * 10) / 10);
        const ref = currentBuyItem.refCode || (window.getAuraAffiliateRef ? window.getAuraAffiliateRef() : '');
        const cart = getCart();
        cart.push({
            maVai: currentBuyItem.maVai,
            tenSP: currentBuyItem.tenSP,
            soMet: soMet,
            dinhLuong: currentBuyItem.dinhLuong,
            donGia: currentBuyItem.donGia,
            img: currentBuyItem.img,
            refCode: ref,
            sizeCode: currentBuyItem.sizeCode || '',
            mauSac: currentBuyItem.mauSac || '',
            chatLieuSize: currentBuyItem.chatLieuSize || '',
            wholesaleThreshold: 15,
            wholesaleDiscount: 0.10,
            checked: true
        });
        saveCart(cart);
        closeBuyModal();
        if (window.auraToast) window.auraToast('Đã thêm ' + soMet + 'm vải ' + currentBuyItem.maVai + ' vào giỏ hàng.', 'success');
    }

    function buyNowCurrentItem() {
        if (typeof window.requireLoginToShop === 'function' && !window.requireLoginToShop('đặt mua hàng')) return;
        if (!currentBuyItem) return;
        const soMet = Math.max(0.5, Math.round((parseFloat(document.getElementById('buySoMet').value) || 0.5) * 10) / 10);
        const ref = currentBuyItem.refCode || (window.getAuraAffiliateRef ? window.getAuraAffiliateRef() : '');
        const item = {
            maVai: currentBuyItem.maVai,
            tenSP: currentBuyItem.tenSP,
            soMet: soMet,
            dinhLuong: currentBuyItem.dinhLuong,
            donGia: currentBuyItem.donGia,
            img: currentBuyItem.img,
            refCode: ref,
            sizeCode: currentBuyItem.sizeCode || '',
            mauSac: currentBuyItem.mauSac || '',
            chatLieuSize: currentBuyItem.chatLieuSize || '',
            wholesaleThreshold: 15,
            wholesaleDiscount: 0.10,
            checked: true
        };
        localStorage.setItem('aura_checkout_cart', JSON.stringify({ items: [item], createdAt: Date.now() }));
        closeBuyModal();
        const ckUrl = '/index.php?module=checkout';
        window.location.href = (window.AuraTabSession && window.AuraTabSession.get())
            ? window.AuraTabSession.decorateUrl(ckUrl, window.AuraTabSession.get())
            : ckUrl;
    }

    function bindBuyForm() {
        const form = document.getElementById('buyForm');
        if (!form || form.dataset.bound === '1') return;
        form.dataset.bound = '1';
        form.addEventListener('submit', function (event) {
            event.preventDefault();
            if (currentBuyMode === 'add') addCurrentItemToCart();
            else buyNowCurrentItem();
        });
    }

    function openAffiliateBuyModal(title, img, fabricCode, fabricName, donGia, metricStr, refCode, tailorName, mode, sizeChart = [], lookbookId = 0, laborPrice = 0) {
        if (typeof window.requireLoginToShop === 'function' && !window.requireLoginToShop(mode === 'tailor' ? 'đặt may thành phẩm' : 'mua vải')) return;
        document.getElementById('buyModalTitle').innerText = title;
        document.getElementById('buyModalImg').src = img;
        document.getElementById('buyModalFabric').innerText = fabricCode + ' - ' + fabricName;
        document.getElementById('buyMaVaiCode').value = fabricCode;
        document.getElementById('buyDonGia').value = donGia;
        currentBuyDonGia = donGia;
        document.getElementById('buyModalPriceDisplay').innerText = new Intl.NumberFormat('vi-VN').format(donGia) + '₫';

        let parsedMet = 2.0;
        if (metricStr && !String(metricStr).toLowerCase().includes('tồn kho')) {
            const match = metricStr.match(/([0-9]+(\.[0-9]+)?)/);
            if (match) parsedMet = parseFloat(match[0]);
        }
        document.getElementById('buySoMet').value = parsedMet;

        const sizeSelect = document.getElementById('buySizeSelect');
        const sizeWrap = document.getElementById('buySizeWrap');
        sizeSelect.replaceChildren();
        (Array.isArray(sizeChart) ? sizeChart : []).forEach((size) => {
            const option = document.createElement('option');
            option.value = size.SizeCode;
            const height = size.ChieuCaoTuCm && size.ChieuCaoDenCm ? `cao ${Number(size.ChieuCaoTuCm)}–${Number(size.ChieuCaoDenCm)}cm` : '';
            const weight = size.CanNangTuKg && size.CanNangDenKg ? `nặng ${Number(size.CanNangTuKg)}–${Number(size.CanNangDenKg)}kg` : '';
            option.textContent = `${size.SizeCode} (${[height, weight].filter(Boolean).join(', ')}) · ${Number(size.SoMetVai).toFixed(1)}m vải`;
            option.dataset.size = JSON.stringify(size);
            sizeSelect.appendChild(option);
        });
        sizeWrap.classList.toggle('hidden', sizeSelect.options.length === 0);

        const resolvedRef = refCode || (window.getAuraAffiliateRef ? window.getAuraAffiliateRef() : '');
        if (resolvedRef) document.getElementById('buyRefCode').value = resolvedRef;

        currentBuyItem = {
            maVai: fabricCode,
            tenSP: fabricName,
            dinhLuong: metricStr || '',
            donGia: donGia,
            img: img,
            refCode: resolvedRef,
            sizeCode: '',
            sizeChart: Array.isArray(sizeChart) ? sizeChart : [],
            lookbookId: Number(lookbookId) || 0,
            laborPrice: Number(laborPrice) || 0,
            title: title,
            mauSac: '',
            chatLieuSize: ''
        };

        const tailorControls = document.getElementById('tailorOrderControls');
        const isTailoredOrder = mode === 'tailor' && currentBuyItem.laborPrice > 0;
        if (tailorControls) tailorControls.classList.toggle('hidden', !isTailoredOrder);
        ['buyModeControls', 'buyModeHint', 'buyFabricPurchaseFields', 'buySubmitControls'].forEach((id) => {
            const element = document.getElementById(id);
            if (element) element.classList.toggle('hidden', isTailoredOrder);
        });
        const laborDisplay = document.getElementById('tailorLaborPrice');
        if (laborDisplay) laborDisplay.textContent = new Intl.NumberFormat('vi-VN').format(currentBuyItem.laborPrice) + '₫';

        if (sizeSelect.options.length > 0) {
            sizeSelect.selectedIndex = 0;
            updateFabricAmountBySize();
        } else {
            document.getElementById('buySizeInfo').textContent = '';
        }

        setBuyMode(mode || 'buy');
        bindBuyForm();
        calculateBuyTotal();
        document.getElementById('buyModal').classList.remove('hidden');
    }

    function updateFabricAmountBySize() {
        const select = document.getElementById('buySizeSelect');
        const option = select && select.options[select.selectedIndex];
        if (!option || !currentBuyItem) return;
        const size = JSON.parse(option.dataset.size || '{}');
        const meters = Number(size.SoMetVai || 0);
        if (meters > 0) document.getElementById('buySoMet').value = meters;
        currentBuyItem.sizeCode = size.SizeCode || '';
        const height = size.ChieuCaoTuCm && size.ChieuCaoDenCm ? `Cao ${Number(size.ChieuCaoTuCm)}–${Number(size.ChieuCaoDenCm)}cm` : '';
        const weight = size.CanNangTuKg && size.CanNangDenKg ? `Nặng ${Number(size.CanNangTuKg)}–${Number(size.CanNangDenKg)}kg` : '';
        document.getElementById('buySizeInfo').textContent = [height, weight, meters > 0 ? `Ước tính ${meters.toFixed(1)}m vải` : ''].filter(Boolean).join(' · ');
        calculateBuyTotal();
    }

    function addTailoredToCart() {
        if (typeof window.requireLoginToShop === 'function' && !window.requireLoginToShop('đặt may thành phẩm')) return;
        if (!currentBuyItem || !currentBuyItem.lookbookId || currentBuyItem.laborPrice <= 0) return;
        const select = document.getElementById('buySizeSelect');
        const option = select && select.options[select.selectedIndex];
        if (!option) { if (window.auraToast) window.auraToast('Mẫu này chưa có size để đặt may.', 'error'); return; }
        const sizeRow = JSON.parse(option.dataset.size || '{}');
        const quantity = Math.max(1, Math.min(10, parseInt(document.getElementById('tailorQuantity').value, 10) || 1));
        const meters = Number(sizeRow.SoMetVai || 0);
        if (meters <= 0) return;
        const cart = getCart();
        cart.push({
            id: `tailor-${currentBuyItem.lookbookId}-${sizeRow.SizeCode}-${Date.now()}`,
            maVai: currentBuyItem.maVai,
            tenSP: currentBuyItem.title,
            soMet: meters * quantity,
            donGia: currentBuyItem.donGia,
            img: currentBuyItem.img,
            mauSac: currentBuyItem.mauSac || '',
            chatLieuSize: currentBuyItem.chatLieuSize || '',
            dinhLuong: `Vải ${meters.toFixed(1)}m/bộ · công may ${new Intl.NumberFormat('vi-VN').format(currentBuyItem.laborPrice)}₫/bộ`,
            refCode: currentBuyItem.refCode || '',
            orderType: 'dat_may',
            lookbookId: currentBuyItem.lookbookId,
            sizeCode: sizeRow.SizeCode,
            garmentQuantity: quantity,
            fabricMetersPerGarment: meters,
            laborPrice: currentBuyItem.laborPrice,
            wholesaleThreshold: 15,
            wholesaleDiscount: 0,
            checked: true
        });
        saveCart(cart);
        closeBuyModal();
        if (window.auraToast) window.auraToast(`Đã thêm ${quantity} bộ đặt may size ${sizeRow.SizeCode} vào giỏ hàng.`, 'success');
    }

    function closeBuyModal() { document.getElementById('buyModal').classList.add('hidden'); }
    function calculateBuyTotal() {
        const met = parseFloat(document.getElementById('buySoMet').value) || 0;
        document.getElementById('buyTotalDisplay').innerText = new Intl.NumberFormat('vi-VN').format(Math.round(met * currentBuyDonGia)) + '₫';
    }
    function openTailorOrdersModal() { document.getElementById('tailorOrdersModal').classList.remove('hidden'); }
    function closeTailorOrdersModal() { document.getElementById('tailorOrdersModal').classList.add('hidden'); }
    function openPayoutAccountModal() {
        const modal = document.getElementById('payoutAccountModal');
        if (!modal) return;
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }
    function closePayoutAccountModal() {
        const modal = document.getElementById('payoutAccountModal');
        if (!modal) return;
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }
    function showQrModal(title, url) {
        document.getElementById('qrModalTitle').innerText = 'Mã QR — ' + title;
        document.getElementById('qrModalImg').src = 'https://api.qrserver.com/v1/create-qr-code/?size=250x250&data=' + encodeURIComponent(url);
        document.getElementById('qrModalUrlText').innerText = url;
        document.getElementById('copyQrUrlBtn').onclick = function () {
            copyAffiliateUrl(url, 'QR');
        };
        document.getElementById('qrModal').classList.remove('hidden');
    }
    function closeQrModal() { document.getElementById('qrModal').classList.add('hidden'); }

    function formatCurrencyInput(input) {
        let val = input.value.replace(/\D/g, '');
        input.value = val === '' ? '' : new Intl.NumberFormat('vi-VN').format(parseInt(val, 10));
        const err = document.getElementById('withdrawClientError');
        if (err) err.classList.add('hidden');
    }
    function setWithdrawAmount(amount) {
        const input = document.getElementById('withdrawAmount');
        if (input) input.value = amount > 0 ? new Intl.NumberFormat('vi-VN').format(amount) : '';
        const err = document.getElementById('withdrawClientError');
        if (err) err.classList.add('hidden');
    }
    function validateWithdrawForm(availableBalance) {
        const input = document.getElementById('withdrawAmount');
        const err = document.getElementById('withdrawClientError');
        const amount = parseInt(String(input ? input.value : '').replace(/\D/g, ''), 10) || 0;
        let msg = '';
        if (amount <= 100000) {
            msg = 'Số tiền rút mỗi lần phải lớn hơn 100.000₫.';
        } else if (amount > availableBalance) {
            msg = availableBalance <= 0
                ? 'Số dư khả dụng hiện là 0₫ (tiền đang được giữ chỗ cho lệnh chờ duyệt bên dưới).'
                : 'Số tiền muốn rút vượt quá số dư khả dụng (' + new Intl.NumberFormat('vi-VN').format(availableBalance) + '₫).';
        }
        if (msg) {
            if (err) { err.textContent = msg; err.classList.remove('hidden'); }
            else if (window.auraToast) window.auraToast(msg, 'error');
            return false;
        }
        if (err) err.classList.add('hidden');
        return true;
    }

    function toggleOtherLookbookCategory() {
        const select = document.getElementById('lookbookCategory');
        const input = document.getElementById('lookbookCategoryOther');
        if (!select || !input) return;
        const show = select.value === 'Khác';
        input.classList.toggle('hidden', !show);
        input.required = show;
        if (!show) input.value = '';
    }
    function toggleLookbookSizeRow() { updateLookbookMeterPreview(); }
    function toggleLookbookFabricPicker() {
        const panel = document.getElementById('lookbookFabricPickerPanel');
        const button = document.getElementById('lookbookFabricPickerButton');
        if (!panel || !button) return;
        const opening = panel.classList.contains('hidden');
        panel.classList.toggle('hidden', !opening);
        button.setAttribute('aria-expanded', opening ? 'true' : 'false');
        if (opening) document.getElementById('lookbookFabricSearch')?.focus();
    }
    function selectLookbookFabric(option) {
        const select = document.getElementById('lookbookFabricSelect');
        if (!select || !option) return;
        select.value = option.dataset.value || '';
        select.dispatchEvent(new Event('change', { bubbles: true }));
        document.getElementById('lookbookFabricPickerName').textContent = option.dataset.name || 'Vải đã chọn';
        document.getElementById('lookbookFabricPickerMeta').textContent = [
            option.dataset.code, option.dataset.color, option.dataset.widthLabel, 'Còn hàng'
        ].filter(Boolean).join(' · ');
        document.getElementById('lookbookFabricError')?.classList.add('hidden');
        document.getElementById('lookbookFabricPickerPanel')?.classList.add('hidden');
        document.getElementById('lookbookFabricPickerButton')?.setAttribute('aria-expanded', 'false');
    }
    function filterLookbookFabrics(query) {
        const normalize = (v) => String(v || '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();
        const needle = normalize(query).trim();
        let visible = 0;
        document.querySelectorAll('[data-fabric-option]').forEach((opt) => {
            const show = !needle || normalize(opt.dataset.search).includes(needle);
            opt.classList.toggle('hidden', !show);
            if (show) visible++;
        });
        document.getElementById('lookbookFabricNoResults')?.classList.toggle('hidden', visible !== 0);
    }
    function validateLookbookFabricSelection() {
        const select = document.getElementById('lookbookFabricSelect');
        if (!select || select.value) return true;
        document.getElementById('lookbookFabricError')?.classList.remove('hidden');
        const panel = document.getElementById('lookbookFabricPickerPanel');
        if (panel && panel.classList.contains('hidden')) toggleLookbookFabricPicker();
        return false;
    }
    function updateLookbookMeterPreview() {
        const categorySelect = document.getElementById('lookbookCategory');
        const fabricSelect = document.getElementById('lookbookFabricSelect');
        const fabricOption = fabricSelect && fabricSelect.options[fabricSelect.selectedIndex];
        const description = fabricOption ? (fabricOption.dataset.width || '') : '';
        let width = 1.45;
        let match = description.match(/(\d+)\s*m\s*(\d{2})/i);
        if (match) width = Number(match[1]) + Number(match[2]) / 100;
        else if ((match = description.match(/(\d+)[.,](\d{2})\s*m/i))) width = Number(match[1]) + Number(match[2]) / 100;
        else if ((match = description.match(/(\d{3})\s*cm/i))) width = Number(match[1]) / 100;

        const category = categorySelect ? categorySelect.value : '';
        const baseByCategory = {'Đầm & Váy':2.8,'Áo dài truyền thống':4.5,'Áo sơ mi & Áo kiểu':1.9,'Quần & Chân váy':2.1,'Vest, Blazer & Áo khoác':3.5,'Trang phục nam':2.8,'Trang phục trẻ em':1.3,'Đồ bộ & Đồ ngủ':2.5,'Đồng phục':2.2,'Phụ kiện':0.8};
        const sizeFactors = {XS:0.90,S:0.95,M:1,L:1.08,XL:1.16,XXL:1.25};
        const widthFactor = width < 1.2 ? 1.25 : width < 1.4 ? 1.15 : width < 1.45 ? 1.08 : width > 1.55 ? 0.96 : 1;
        ['XS','S','M','L','XL','XXL'].forEach((size) => {
            const checkbox = document.querySelector(`input[name="sizes[${size}][enabled]"]`);
            const cell = document.getElementById('lookbookMeters' + size);
            if (!cell) return;
            if (!checkbox || !checkbox.checked) { cell.textContent = 'Chưa chọn'; return; }
            const meters = Math.ceil(((baseByCategory[category] || 2.5) * sizeFactors[size] * widthFactor * 1.10) * 10 - 1e-9) / 10;
            cell.textContent = meters.toFixed(1) + 'm / bộ';
        });
    }
    function previewUploadImage(event) {
        const file = event.target.files[0];
        if (!file) return;
        const reader = new FileReader();
        reader.onload = function (e) {
            document.getElementById('uploadPlaceholder').classList.add('hidden');
            document.getElementById('uploadPreviewBox').classList.remove('hidden');
            document.getElementById('uploadPreviewImg').src = e.target.result;
        };
        reader.readAsDataURL(file);
    }

    document.addEventListener('DOMContentLoaded', function () {
        bindBuyForm();
        document.addEventListener('click', function (event) {
            const picker = document.getElementById('lookbookFabricPicker');
            const panel = document.getElementById('lookbookFabricPickerPanel');
            if (picker && panel && !picker.contains(event.target)) {
                panel.classList.add('hidden');
                document.getElementById('lookbookFabricPickerButton')?.setAttribute('aria-expanded', 'false');
            }
        });
    });
</script>

<?php require $componentsDir . '/site_footer.php'; ?>
