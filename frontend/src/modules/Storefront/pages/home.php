<?php
declare(strict_types=1);

$componentsDir = dirname(__DIR__, 3) . '/components';
$fabricCardView = dirname(__DIR__) . '/components/fabric_card.php';

require $componentsDir . '/layout_head.php';
require $componentsDir . '/site_header.php';
?>

<main class="flex-1">
    <!-- 1. HERO BANNER -->
    <section class="relative overflow-hidden bg-slate-950 text-white">
        <div class="absolute inset-0 opacity-25 pointer-events-none"
             style="background-image: radial-gradient(circle at 18% 25%, #6366f1 0%, transparent 45%), radial-gradient(circle at 82% 75%, #10b981 0%, transparent 45%);"></div>

        <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-14 lg:py-20">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 items-center">
                <div class="lg:col-span-7 space-y-6">
                    <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-white/10 border border-white/15 text-xs font-semibold text-indigo-200">
                        <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                        <span>Kho vải cắt lẻ từ 0.5m &bull; Mạng lưới Thợ May Affiliate</span>
                    </div>

                    <h1 class="text-3xl sm:text-5xl font-extrabold tracking-tight leading-[1.12]">
                        Chọn chất vải chuẩn xưởng,<br>
                        <span class="text-transparent bg-clip-text bg-gradient-to-r from-indigo-300 via-white to-emerald-300">
                            kết nối trực tiếp Thợ May
                        </span>
                    </h1>

                    <p class="text-sm sm:text-base text-slate-300 max-w-xl leading-relaxed">
                        Khám phá kho vải Linen, Lụa tơ tằm, Cotton Ai Cập, Nhung, Gấm cao cấp cập nhật tồn kho theo từng cuộn.
                        Xem Lookbook may đo thực tế, đặt cắt lẻ theo mét hoặc mua sỉ tự động giảm 10% từ 15m.
                    </p>

                    <div class="flex flex-wrap items-center gap-3 pt-1">
                        <a href="/index.php?module=storefront&page=catalog"
                           class="inline-flex items-center gap-2 px-6 py-3.5 rounded-xl bg-white text-slate-950 hover:bg-indigo-50 text-sm font-extrabold transition shadow-lg">
                            <span>Khám phá kho vải</span>
                            <i class="fa-solid fa-arrow-right text-xs"></i>
                        </a>
                        <a href="/index.php?module=lookbook&tab=lookbook"
                           class="inline-flex items-center gap-2 px-6 py-3.5 rounded-xl bg-white/10 hover:bg-white/15 border border-white/20 text-white text-sm font-bold transition">
                            <i class="fa-solid fa-images text-indigo-300"></i>
                            <span>Xem Lookbook &amp; Đặt may</span>
                        </a>
                    </div>

                    <!-- Thống kê thực từ MySQL -->
                    <div class="grid grid-cols-3 gap-4 pt-6 border-t border-white/10 max-w-lg">
                        <div>
                            <div class="text-2xl font-extrabold text-white"><?= (int) ($stats['fabric_count'] ?? 0) ?>+</div>
                            <div class="text-[11px] text-slate-400 font-medium">Mẫu vải đang mở bán</div>
                        </div>
                        <div>
                            <div class="text-2xl font-extrabold text-emerald-300"><?= number_format((float) ($stats['total_meters'] ?? 0), 0, ',', '.') ?>m</div>
                            <div class="text-[11px] text-slate-400 font-medium">Tồn kho sẵn sàng cắt</div>
                        </div>
                        <div>
                            <div class="text-2xl font-extrabold text-indigo-300"><?= max(1, (int) ($stats['lookbook_count'] ?? 0)) ?>+</div>
                            <div class="text-[11px] text-slate-400 font-medium">Mẫu Lookbook thực tế</div>
                        </div>
                    </div>
                </div>

                <!-- Collage chất liệu bên phải -->
                <div class="lg:col-span-5 grid grid-cols-2 gap-3">
                    <div class="space-y-3">
                        <div class="rounded-2xl overflow-hidden border border-white/10 aspect-[4/5] relative group">
                            <img src="/hinhanh/fabric-cotton-beige.jpg" alt="Vải Linen Be Mộc" class="w-full h-full object-cover group-hover:scale-105 transition duration-500">
                            <div class="absolute inset-x-0 bottom-0 p-3 bg-gradient-to-t from-slate-950/90 to-transparent">
                                <div class="text-xs font-bold text-white">Linen Tự Nhiên</div>
                                <div class="text-[10px] text-slate-300">Thoáng mát • Khổ 1m50</div>
                            </div>
                        </div>
                        <div class="rounded-2xl p-4 bg-white/10 border border-white/15 backdrop-blur">
                            <div class="text-[11px] font-bold text-emerald-300 uppercase tracking-wider">Ưu đãi mua sỉ</div>
                            <div class="text-sm font-bold text-white mt-1">Giảm 10% + Ship -25%</div>
                            <div class="text-[11px] text-slate-300 mt-0.5">Tự động áp dụng khi chọn từ 15m</div>
                        </div>
                    </div>
                    <div class="space-y-3 pt-6">
                        <div class="rounded-2xl overflow-hidden border border-white/10 aspect-square relative group">
                            <img src="/hinhanh/fabric-silk-gloss.jpg" alt="Lụa Tơ Tằm" class="w-full h-full object-cover group-hover:scale-105 transition duration-500">
                            <div class="absolute inset-x-0 bottom-0 p-3 bg-gradient-to-t from-slate-950/90 to-transparent">
                                <div class="text-xs font-bold text-white">Lụa Tơ Tằm</div>
                                <div class="text-[10px] text-slate-300">Óng mượt • Khổ 1m45</div>
                            </div>
                        </div>
                        <div class="rounded-2xl overflow-hidden border border-white/10 aspect-[4/3] relative group">
                            <img src="/hinhanh/fabric-velvet.jpg" alt="Nhung Tuyết Pháp" class="w-full h-full object-cover group-hover:scale-105 transition duration-500">
                            <div class="absolute inset-x-0 bottom-0 p-3 bg-gradient-to-t from-slate-950/90 to-transparent">
                                <div class="text-xs font-bold text-white">Nhung &amp; Dạ Tweed</div>
                                <div class="text-[10px] text-slate-300">Đứng phom cao cấp</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- 2. DANH MỤC CHẤT LIỆU NHANH -->
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 -mt-6 relative z-10">
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-4 sm:p-5">
            <div class="flex flex-wrap items-center justify-between gap-3 mb-3">
                <div class="text-xs font-extrabold uppercase tracking-wider text-slate-500">
                    <i class="fa-solid fa-layer-group text-indigo-600 mr-1.5"></i>Chọn nhanh theo chất liệu vải
                </div>
                <a href="/index.php?module=storefront&page=catalog" class="text-xs font-bold text-indigo-600 hover:text-indigo-800">
                    Xem tất cả &rarr;
                </a>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="/index.php?module=storefront&page=catalog"
                   class="px-3.5 py-2 rounded-xl bg-slate-900 text-white text-xs font-bold transition">
                    Tất cả chất liệu
                </a>
                <?php foreach ($categories as $cat): ?>
                    <a href="/index.php?module=storefront&page=catalog&category=<?= urlencode((string) $cat['NhomSP']) ?>"
                       class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-indigo-50 text-slate-700 hover:text-indigo-700 text-xs font-semibold transition">
                        <span><?= htmlspecialchars((string) $cat['NhomSP'], ENT_QUOTES, 'UTF-8') ?></span>
                        <span class="px-1.5 py-0.5 rounded-md bg-white text-[10px] font-bold text-slate-500"><?= (int) $cat['SoMau'] ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- 3. LƯỚI SẢN PHẨM VẢI NỔI BẬT -->
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-14">
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-8">
            <div>
                <div class="text-xs font-bold uppercase tracking-widest text-indigo-600">Bộ Sưu Tập Tiệm Vải Online</div>
                <h2 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight mt-1">Mẫu vải nổi bật tại kho</h2>
                <p class="text-sm text-slate-500 mt-1">Cập nhật trực tiếp tồn kho theo cuộn &amp; bảng giá từ hệ thống quản trị.</p>
            </div>
            <a href="/index.php?module=storefront&page=catalog"
               class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl border border-slate-300 hover:border-slate-900 text-slate-800 text-xs font-bold transition self-start sm:self-auto">
                <span>Mở bộ lọc đầy đủ</span>
                <i class="fa-solid fa-sliders"></i>
            </a>
        </div>

        <?php if (empty($fabrics)): ?>
            <div class="bg-white rounded-2xl border border-slate-200 p-10 text-center text-slate-500">
                Hiện chưa có mẫu vải nào được mở bán trên web. Bạn có thể thêm mẫu vải mới trong <a href="/index.php?module=admin" class="text-indigo-600 font-bold underline">Trung tâm Admin</a>.
            </div>
        <?php else: ?>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
                <?php foreach ($fabrics as $fabric): ?>
                    <?php require $fabricCardView; ?>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <!-- 4. LOOKBOOK CẢM HỨNG TỪ ĐỐI TÁC THỢ MAY -->
    <?php if (!empty($lookbooks)): ?>
    <section class="bg-[#f5f2ec] border-y border-slate-200/80 py-14">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-8">
                <div>
                    <div class="text-xs font-bold uppercase tracking-widest text-emerald-700">Lookbook &amp; Affiliate Network</div>
                    <h2 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight mt-1">Thành phẩm may đo từ Đối tác Thợ May</h2>
                    <p class="text-sm text-slate-600 mt-1">Xem form dáng thực tế lên từ vải của Tiệm Vải Online, mua đúng định mức mét hoặc đặt may trọn gói.</p>
                </div>
                <a href="/index.php?module=lookbook&tab=lookbook"
                   class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold transition self-start sm:self-auto">
                    <span>Khám phá Lookbook</span>
                    <i class="fa-solid fa-arrow-right text-[11px]"></i>
                </a>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
                <?php foreach ($lookbooks as $lb): ?>
                    <a href="/index.php?module=lookbook&tab=lookbook<?= !empty($lb['AffiliateCode']) ? '&ref=' . urlencode((string) $lb['AffiliateCode']) : '' ?>"
                       class="group bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-sm hover:shadow-lg transition flex flex-col">
                        <div class="aspect-[4/5] bg-slate-100 overflow-hidden relative">
                            <img src="<?= htmlspecialchars((string) $lb['URLHinhAnh'], ENT_QUOTES, 'UTF-8') ?>"
                                 alt="<?= htmlspecialchars((string) $lb['TenLookBook'], ENT_QUOTES, 'UTF-8') ?>"
                                 loading="lazy"
                                 class="fabric-card-img w-full h-full object-cover">
                            <span class="absolute top-3 left-3 px-2.5 py-1 rounded-lg bg-slate-900/85 text-white text-[10px] font-bold">
                                <?= htmlspecialchars((string) $lb['DanhMuc'], ENT_QUOTES, 'UTF-8') ?>
                            </span>
                        </div>
                        <div class="p-4 flex-1 flex flex-col">
                            <div class="text-[11px] font-semibold text-emerald-700 mb-1">
                                <i class="fa-solid fa-scissors mr-1"></i><?= htmlspecialchars((string) $lb['TenTiemMay'], ENT_QUOTES, 'UTF-8') ?>
                            </div>
                            <h3 class="font-bold text-slate-900 text-sm line-clamp-2 group-hover:text-indigo-600 transition">
                                <?= htmlspecialchars((string) $lb['TenLookBook'], ENT_QUOTES, 'UTF-8') ?>
                            </h3>
                            <div class="mt-auto pt-3 flex items-center justify-between text-xs text-slate-500">
                                <span>Định mức: <strong class="text-slate-800"><?= htmlspecialchars((string) $lb['DinhLuongVai'], ENT_QUOTES, 'UTF-8') ?></strong></span>
                                <span class="font-bold text-indigo-600">Xem &rarr;</span>
                            </div>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <!-- 5. MÃ GIẢM GIÁ ĐANG HOẠT ĐỘNG + BANNER AFFILIATE THỢ MAY -->
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-14 space-y-12">
        <?php if (!empty($vouchers)): ?>
        <div>
            <div class="mb-6">
                <div class="text-xs font-bold uppercase tracking-widest text-indigo-600">Ưu đãi hiện hành</div>
                <h2 class="text-2xl font-extrabold text-slate-900 tracking-tight mt-1">Mã Voucher giảm giá tại giỏ hàng</h2>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <?php foreach ($vouchers as $v): ?>
                    <?php
                        $valLabel = ((string) $v['LoaiGiam'] === '%')
                            ? 'Giảm ' . rtrim(rtrim(number_format((float) $v['GiaTriVoucher'], 1, '.', ''), '0'), '.') . '%'
                            : 'Giảm ' . number_format((float) $v['GiaTriVoucher'], 0, ',', '.') . 'đ';
                    ?>
                    <div class="bg-white rounded-2xl border border-dashed border-indigo-300 p-4 flex flex-col justify-between shadow-sm">
                        <div>
                            <div class="flex items-center justify-between gap-2">
                                <span class="px-2.5 py-1 rounded-lg bg-indigo-50 text-indigo-700 font-extrabold text-xs tracking-wider">
                                    <?= htmlspecialchars((string) $v['MaCode'], ENT_QUOTES, 'UTF-8') ?>
                                </span>
                                <span class="text-xs font-extrabold text-emerald-700"><?= htmlspecialchars($valLabel, ENT_QUOTES, 'UTF-8') ?></span>
                            </div>
                            <div class="font-bold text-slate-900 text-sm mt-2.5"><?= htmlspecialchars((string) $v['TenChuongTrinh'], ENT_QUOTES, 'UTF-8') ?></div>
                            <p class="text-[11px] text-slate-500 mt-1 line-clamp-2"><?= htmlspecialchars((string) ($v['MoTaDieuKien'] ?? ''), ENT_QUOTES, 'UTF-8') ?></p>
                        </div>
                        <button type="button"
                                onclick="window.auraCopyVoucher('<?= htmlspecialchars((string) $v['MaCode'], ENT_QUOTES, 'UTF-8') ?>')"
                                class="mt-4 w-full py-2 rounded-xl bg-slate-900 hover:bg-indigo-600 text-white text-xs font-bold transition">
                            <i class="fa-regular fa-copy mr-1.5"></i>Sao chép mã
                        </button>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Khối mời tham gia Affiliate Thợ May -->
        <div class="rounded-3xl bg-gradient-to-br from-slate-900 via-slate-900 to-indigo-950 text-white p-8 sm:p-10 shadow-xl overflow-hidden relative">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
                <div class="lg:col-span-7 space-y-4">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-emerald-500/20 text-emerald-300 text-xs font-bold">
                        <i class="fa-solid fa-scissors"></i> Chương trình Đối tác Thợ May Affiliate
                    </span>
                    <h2 class="text-2xl sm:text-3xl font-extrabold tracking-tight">
                        Bạn là Thợ may hoặc Nhà may thiết kế? Kiếm thêm hoa hồng từ mỗi mét vải giới thiệu.
                    </h2>
                    <p class="text-sm text-slate-300 leading-relaxed">
                        Đăng ảnh thành phẩm lên Lookbook, chia sẻ đường dẫn giới thiệu <code class="px-1.5 py-0.5 rounded bg-white/10 text-emerald-300">?ref=MÃ_CỦA_BẠN</code> cho khách hàng mua vải.
                        Hoa hồng tự động cộng vào Ví khi đơn giao thành công và rút nhanh về tài khoản ngân hàng qua VietQR.
                    </p>
                    <div class="flex flex-wrap gap-3 pt-2">
                        <a href="/index.php?module=auth" class="px-5 py-3 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 text-xs sm:text-sm font-extrabold transition">
                            Đăng ký Đối tác Thợ May
                        </a>
                        <?php if (!empty($isTailor)): ?>
                        <a href="/index.php?module=lookbook&amp;tab=tailor" class="px-5 py-3 rounded-xl bg-white/10 hover:bg-white/20 text-white text-xs sm:text-sm font-bold transition border border-white/15">
                            Vào Cổng Thợ May
                        </a>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="lg:col-span-5 grid grid-cols-1 sm:grid-cols-3 lg:grid-cols-1 gap-3">
                    <div class="p-4 rounded-2xl bg-white/5 border border-white/10 flex items-start gap-3">
                        <span class="w-8 h-8 rounded-lg bg-indigo-500/30 text-indigo-200 flex items-center justify-center font-extrabold text-xs shrink-0">01</span>
                        <div>
                            <div class="text-sm font-bold">Đăng ký &amp; Admin duyệt</div>
                            <div class="text-xs text-slate-400 mt-0.5">Nhận ngay mã Affiliate riêng và quyền đăng Lookbook.</div>
                        </div>
                    </div>
                    <div class="p-4 rounded-2xl bg-white/5 border border-white/10 flex items-start gap-3">
                        <span class="w-8 h-8 rounded-lg bg-emerald-500/30 text-emerald-200 flex items-center justify-center font-extrabold text-xs shrink-0">02</span>
                        <div>
                            <div class="text-sm font-bold">Chia sẻ link bán vải / Lookbook</div>
                            <div class="text-xs text-slate-400 mt-0.5">Hệ thống tự giữ mã giới thiệu xuyên suốt phiên mua hàng.</div>
                        </div>
                    </div>
                    <div class="p-4 rounded-2xl bg-white/5 border border-white/10 flex items-start gap-3">
                        <span class="w-8 h-8 rounded-lg bg-amber-500/30 text-amber-200 flex items-center justify-center font-extrabold text-xs shrink-0">03</span>
                        <div>
                            <div class="text-sm font-bold">Tích lũy ví &amp; rút tiền VietQR</div>
                            <div class="text-xs text-slate-400 mt-0.5">Theo dõi minh bạch lịch sử hoa hồng &amp; duyệt rút tiền tự động.</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</main>

<script src="/frontend/src/modules/Storefront/api/storefront.js?v=2"></script>
<?php require $componentsDir . '/site_footer.php'; ?>
