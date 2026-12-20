<?php
declare(strict_types=1);

$componentsDir = dirname(__DIR__, 3) . '/components';
$fabricCardView = dirname(__DIR__) . '/components/fabric_card.php';

require $componentsDir . '/layout_head.php';
require $componentsDir . '/site_header.php';
?>

<main class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-10">
    <?php if ($fabric === null): ?>
        <!-- Trường hợp không tìm thấy mẫu vải -->
        <div class="bg-white rounded-3xl border border-slate-200 p-12 text-center max-w-xl mx-auto my-8 shadow-sm">
            <div class="w-16 h-16 mx-auto rounded-2xl bg-rose-50 text-rose-500 flex items-center justify-center text-2xl mb-4">
                <i class="fa-solid fa-circle-exclamation"></i>
            </div>
            <h1 class="text-2xl font-extrabold text-slate-900">Không tìm thấy mẫu vải này</h1>
            <p class="text-sm text-slate-500 mt-2">Mẫu vải có thể đã ngừng kinh doanh hoặc đường dẫn không chính xác.</p>
            <a href="/index.php?module=storefront&page=catalog"
               class="inline-flex items-center gap-2 mt-6 px-6 py-3 rounded-xl bg-slate-900 text-white text-xs font-bold">
                <i class="fa-solid fa-arrow-left"></i> Quay lại Kho vải
            </a>
        </div>
    <?php else: ?>
        <!-- Breadcrumb -->
        <nav class="text-xs text-slate-500 flex flex-wrap items-center gap-2 mb-6">
            <a href="/index.php?module=storefront" class="hover:text-slate-900">Trang chủ</a>
            <span>/</span>
            <a href="/index.php?module=storefront&page=catalog" class="hover:text-slate-900">Kho vải</a>
            <span>/</span>
            <a href="/index.php?module=storefront&page=catalog&category=<?= urlencode((string) $fabric['NhomSP']) ?>" class="hover:text-slate-900">
                <?= htmlspecialchars((string) $fabric['NhomSP'], ENT_QUOTES, 'UTF-8') ?>
            </a>
            <span>/</span>
            <span class="font-semibold text-slate-900"><?= htmlspecialchars((string) $fabric['TenSP'], ENT_QUOTES, 'UTF-8') ?></span>
        </nav>

        <!-- Khối chi tiết chính 2 cột -->
        <section class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
            <!-- Cột trái: Ảnh & Thông số kỹ thuật -->
            <div class="lg:col-span-6 space-y-4">
                <div class="bg-white rounded-3xl border border-slate-200 overflow-hidden shadow-sm relative aspect-[4/3]">
                    <img src="<?= htmlspecialchars((string) $fabric['ImageUrl'], ENT_QUOTES, 'UTF-8') ?>"
                         alt="<?= htmlspecialchars((string) $fabric['TenSP'], ENT_QUOTES, 'UTF-8') ?>"
                         class="w-full h-full object-cover <?= $fabric['InStock'] ? '' : 'grayscale-[30%] opacity-75' ?>">

                    <?php if (!$fabric['InStock']): ?>
                        <div class="absolute inset-0 bg-slate-950/35 flex items-center justify-center pointer-events-none">
                            <span class="px-5 py-2.5 rounded-full bg-slate-900/90 border border-white/25 text-white text-sm font-extrabold uppercase tracking-wider shadow-xl">
                                <i class="fa-solid fa-circle-pause text-amber-300 mr-2"></i>Tạm hết hàng
                            </span>
                        </div>
                    <?php endif; ?>

                    <div class="absolute top-4 left-4 flex items-center gap-2">
                        <span class="px-3 py-1.5 rounded-xl bg-white/95 backdrop-blur text-xs font-extrabold text-slate-900 shadow-sm">
                            <?= htmlspecialchars((string) $fabric['MaSKU'], ENT_QUOTES, 'UTF-8') ?>
                        </span>
                        <?php if ($fabric['InStock']): ?>
                            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-emerald-600 text-white text-xs font-bold shadow-sm">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-200"></span>
                                Còn hàng
                            </span>
                        <?php else: ?>
                            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-rose-600 text-white text-xs font-bold shadow-sm">
                                <span class="w-1.5 h-1.5 rounded-full bg-rose-200"></span>
                                Tạm hết hàng
                            </span>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Bảng thông số vải -->
                <div class="bg-white rounded-2xl border border-slate-200 p-5">
                    <h2 class="text-xs font-extrabold uppercase tracking-wider text-slate-500 mb-3">
                        Thông số kỹ thuật bề mặt vải
                    </h2>
                    <dl class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
                        <div class="p-3 rounded-xl bg-slate-50 border border-slate-100">
                            <dt class="text-slate-400 font-medium">Khổ vải</dt>
                            <dd class="font-bold text-slate-900 mt-1"><?= htmlspecialchars((string) $fabric['KhoVai'], ENT_QUOTES, 'UTF-8') ?></dd>
                        </div>
                        <div class="p-3 rounded-xl bg-slate-50 border border-slate-100">
                            <dt class="text-slate-400 font-medium">Màu sắc</dt>
                            <dd class="font-bold text-slate-900 mt-1 flex items-center gap-1.5">
                                <span class="w-3 h-3 rounded-full border border-slate-300 shrink-0"
                                      style="background-color: <?= htmlspecialchars((string) $fabric['MaMauHex'], ENT_QUOTES, 'UTF-8') ?>;"></span>
                                <span class="truncate"><?= htmlspecialchars((string) $fabric['MauSac'], ENT_QUOTES, 'UTF-8') ?></span>
                            </dd>
                        </div>
                        <div class="p-3 rounded-xl bg-slate-50 border border-slate-100">
                            <dt class="text-slate-400 font-medium">Đơn vị cắt</dt>
                            <dd class="font-bold text-slate-900 mt-1">Theo <?= htmlspecialchars((string) ($fabric['DonViTinh'] ?? 'Mét'), ENT_QUOTES, 'UTF-8') ?> (từ 0.5m)</dd>
                        </div>
                    </dl>
                </div>
            </div>

            <!-- Cột phải: Chọn mét & Đặt mua -->
            <div class="lg:col-span-6">
                <div id="fabricDetailPurchaseBox"
                     data-mavai="<?= htmlspecialchars((string) $fabric['MaVaiCode'], ENT_QUOTES, 'UTF-8') ?>"
                     data-tensp="<?= htmlspecialchars((string) $fabric['TenSP'] . ' - ' . $fabric['MauSac'], ENT_QUOTES, 'UTF-8') ?>"
                     data-price="<?= (float) $fabric['DonGia'] ?>"
                     data-stock="<?= (float) $fabric['SoMetTon'] ?>"
                     data-instock="<?= $fabric['InStock'] ? '1' : '0' ?>"
                     data-mausac="<?= htmlspecialchars((string) $fabric['MauSac'], ENT_QUOTES, 'UTF-8') ?>"
                     data-khovai="<?= htmlspecialchars((string) $fabric['KhoVai'], ENT_QUOTES, 'UTF-8') ?>"
                     data-img="<?= htmlspecialchars((string) $fabric['ImageUrl'], ENT_QUOTES, 'UTF-8') ?>"
                     class="bg-white rounded-3xl border border-slate-200 p-6 sm:p-8 shadow-sm">

                    <div class="flex flex-wrap items-center gap-2 mb-2">
                        <span class="px-2.5 py-1 rounded-lg bg-indigo-50 text-indigo-700 text-[11px] font-bold">
                            <?= htmlspecialchars((string) $fabric['NhomSP'], ENT_QUOTES, 'UTF-8') ?>
                        </span>
                    </div>

                    <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight leading-tight">
                        <?= htmlspecialchars((string) $fabric['TenSP'], ENT_QUOTES, 'UTF-8') ?>
                    </h1>

                    <p class="text-sm text-slate-500 mt-2">
                        <?= htmlspecialchars((string) ($fabric['NhomSP'] . ' • Khổ ' . ltrim((string) $fabric['KhoVai'], 'Khổkhổ ') . ' • Màu ' . $fabric['MauSac']), ENT_QUOTES, 'UTF-8') ?>
                    </p>

                    <!-- Khung giá -->
                    <div class="mt-5 p-4 rounded-2xl bg-slate-50 border border-slate-200/80 flex flex-wrap items-baseline justify-between gap-3">
                        <div>
                            <div class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider">Giá bán lẻ</div>
                            <div class="text-3xl font-extrabold text-slate-900 mt-0.5">
                                <?= number_format((float) $fabric['DonGia'], 0, ',', '.') ?><span class="text-sm font-bold text-slate-500">đ / mét</span>
                            </div>
                        </div>
                        <div class="text-right">
                            <div class="text-[11px] font-semibold text-emerald-700 uppercase tracking-wider">Giá sỉ từ 15m (-10%)</div>
                            <div class="text-lg font-extrabold text-emerald-700 mt-0.5">
                                <?= number_format((float) $fabric['DonGia'] * 0.9, 0, ',', '.') ?><span class="text-xs font-bold">đ / mét</span>
                            </div>
                        </div>
                    </div>

                    <?php if (!empty($isAdminView) || !empty($isAdmin)): ?>
                        <!-- Chế độ Xem trước dành riêng cho Quản trị viên -->
                        <div class="mt-6 rounded-2xl border border-indigo-200 bg-indigo-50/70 p-5 space-y-4">
                            <div class="flex items-start justify-between gap-3">
                                <div class="flex items-start gap-2.5">
                                    <span class="w-9 h-9 rounded-xl bg-indigo-600 text-white flex items-center justify-center shrink-0">
                                        <i class="fa-solid fa-sliders"></i>
                                    </span>
                                    <div>
                                        <div class="text-xs font-extrabold uppercase tracking-wider text-indigo-800">Chế độ Xem trước Quản trị viên</div>
                                        <p class="text-xs text-slate-600 mt-0.5">Tài khoản Admin không dùng để đặt mua hàng. Bạn có thể kiểm tra thông tin hiển thị và chỉnh sửa trực tiếp mẫu vải này.</p>
                                    </div>
                                </div>
                            </div>

                            <div class="grid grid-cols-2 gap-3 text-xs">
                                <div class="rounded-xl bg-white border border-indigo-100 p-3">
                                    <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Tồn kho thực tế</div>
                                    <div class="text-lg font-extrabold <?= $fabric['InStock'] ? 'text-emerald-700' : 'text-rose-600' ?> mt-0.5">
                                        <?= rtrim(rtrim(number_format((float) $fabric['SoMetTon'], 2, '.', ''), '0'), '.') ?> mét
                                    </div>
                                </div>
                                <div class="rounded-xl bg-white border border-indigo-100 p-3">
                                    <div class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Trạng thái hiển thị</div>
                                    <div class="text-sm font-extrabold <?= $fabric['InStock'] ? 'text-emerald-700' : 'text-rose-600' ?> mt-1">
                                        <?= $fabric['InStock'] ? 'Đang mở bán (Còn hàng)' : 'Tạm hết hàng' ?>
                                    </div>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 pt-1">
                                <a href="/index.php?module=admin&amp;section=quan-ly-vai&amp;edit_id=<?= (int) $fabric['MaBienThe'] ?>"
                                   class="py-3 px-4 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-extrabold transition shadow-sm inline-flex items-center justify-center gap-2">
                                    <i class="fa-solid fa-pen-to-square"></i>
                                    <span>Chỉnh sửa mẫu vải này</span>
                                </a>
                                <a href="/index.php?module=admin&amp;section=quan-ly-vai"
                                   class="py-3 px-4 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold transition inline-flex items-center justify-center gap-2">
                                    <i class="fa-solid fa-gauge-high text-indigo-600"></i>
                                    <span>Về Quản lý Mẫu vải</span>
                                </a>
                            </div>
                        </div>
                    <?php else: ?>
                    <!-- Bộ chọn số mét -->
                    <div class="mt-6">
                        <div class="flex items-center justify-between mb-2">
                            <label for="detailMetersInput" class="text-xs font-extrabold uppercase tracking-wider text-slate-700">
                                Chọn số mét cần cắt
                            </label>
                            <?php if ($fabric['InStock']): ?>
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-emerald-50 border border-emerald-200 text-[11px] font-bold text-emerald-700">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>Còn hàng
                                </span>
                            <?php else: ?>
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-rose-50 border border-rose-200 text-[11px] font-bold text-rose-700">
                                    <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>Tạm hết hàng
                                </span>
                            <?php endif; ?>
                        </div>

                        <?php if (!$fabric['InStock']): ?>
                            <div class="mb-3 rounded-2xl border border-rose-200 bg-rose-50/80 p-3.5 text-xs text-rose-900 flex items-start gap-2.5">
                                <i class="fa-solid fa-circle-pause text-rose-600 text-sm mt-0.5 shrink-0"></i>
                                <div>
                                    <div class="font-extrabold">Sản phẩm hiện đang tạm hết hàng</div>
                                    <p class="text-[11px] text-rose-700 mt-0.5">Cuộn vải tại kho Tiệm Vải Online đã được đặt hết. Bạn có thể xem các mẫu cùng chất liệu bên dưới hoặc quay lại khi kho nhập cuộn mới.</p>
                                </div>
                            </div>
                        <?php endif; ?>

                        <div class="flex items-center gap-3 <?= $fabric['InStock'] ? '' : 'opacity-50 pointer-events-none' ?>">
                            <div class="inline-flex items-center rounded-xl border border-slate-300 bg-white overflow-hidden">
                                <button type="button" id="detailMetersMinus" <?= $fabric['InStock'] ? '' : 'disabled' ?> class="w-11 h-11 flex items-center justify-center text-slate-700 hover:bg-slate-100 font-bold transition" title="Giảm 0.1m">
                                    <i class="fa-solid fa-minus text-xs"></i>
                                </button>
                                <input type="number" id="detailMetersInput" value="2" min="0.5" step="0.1" inputmode="decimal" <?= $fabric['InStock'] ? '' : 'disabled' ?>
                                       class="w-20 h-11 text-center font-extrabold text-slate-900 border-x border-slate-200 focus:ring-0 focus:border-slate-300 text-sm">
                                <button type="button" id="detailMetersPlus" <?= $fabric['InStock'] ? '' : 'disabled' ?> class="w-11 h-11 flex items-center justify-center text-slate-700 hover:bg-slate-100 font-bold transition" title="Tăng 0.1m">
                                    <i class="fa-solid fa-plus text-xs"></i>
                                </button>
                            </div>
                            <span class="text-xs font-bold text-slate-500">mét (cắt lẻ từ 0.5m, nhập được 2.2, 2.3...)</span>
                        </div>

                        <!-- Chọn nhanh định mức phổ biến -->
                        <div class="mt-3 flex flex-wrap gap-2 <?= $fabric['InStock'] ? '' : 'opacity-50 pointer-events-none' ?>">
                            <button type="button" data-quick-meters="1" <?= $fabric['InStock'] ? '' : 'disabled' ?>>1m (Áo ngắn)</button>
                            <button type="button" data-quick-meters="2" <?= $fabric['InStock'] ? '' : 'disabled' ?>>2m (Áo dài / Sơ mi)</button>
                            <button type="button" data-quick-meters="3" <?= $fabric['InStock'] ? '' : 'disabled' ?>>3m (Đầm / Bộ đồ)</button>
                            <button type="button" data-quick-meters="5" <?= $fabric['InStock'] ? '' : 'disabled' ?>>5m</button>
                            <button type="button" data-quick-meters="15" <?= $fabric['InStock'] ? '' : 'disabled' ?>>15m (Sỉ -10%)</button>
                        </div>

                        <div id="detailWholesaleHint" class="mt-3"></div>
                    </div>

                    <!-- Tạm tính realtime -->
                    <div class="mt-6 pt-5 border-t border-slate-200 space-y-2 text-sm">
                        <div class="flex items-center justify-between text-slate-600">
                            <span>Tạm tính tiền vải</span>
                            <span id="detailSubtotal" class="font-bold text-slate-900">0đ</span>
                        </div>
                        <div id="detailDiscountRow" class="hidden items-center justify-between text-emerald-700">
                            <span>Chiết khấu giá sỉ (10%)</span>
                            <span id="detailDiscountAmount" class="font-bold">-0đ</span>
                        </div>
                        <div class="flex items-center justify-between text-base font-extrabold text-slate-900 pt-2 border-t border-dashed border-slate-200">
                            <span>Tổng ước tính</span>
                            <span id="detailFinalTotal" class="text-xl text-indigo-700">0đ</span>
                        </div>
                    </div>

                    <!-- Nút hành động -->
                    <div class="mt-6 grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <button type="button" id="detailAddCartBtn" <?= $fabric['InStock'] ? '' : 'disabled' ?>
                                class="py-3.5 px-5 rounded-xl font-extrabold text-sm transition inline-flex items-center justify-center gap-2 <?= $fabric['InStock'] ? 'bg-slate-900 hover:bg-indigo-600 text-white shadow-md' : 'bg-slate-100 text-slate-400 cursor-not-allowed' ?>">
                            <i class="fa-solid fa-cart-plus"></i>
                            <span><?= $fabric['InStock'] ? 'Thêm vào giỏ hàng' : 'Tạm hết hàng' ?></span>
                        </button>
                        <button type="button" id="detailBuyNowBtn" <?= $fabric['InStock'] ? '' : 'disabled' ?>
                                class="py-3.5 px-5 rounded-xl font-extrabold text-sm transition inline-flex items-center justify-center gap-2 <?= $fabric['InStock'] ? 'bg-emerald-600 hover:bg-emerald-700 text-white shadow-md' : 'bg-slate-100 text-slate-400 cursor-not-allowed' ?>">
                            <i class="fa-solid fa-bolt"></i>
                            <span>Mua ngay</span>
                        </button>
                    </div>
                    <?php endif; ?>

                    <!-- Cam kết dịch vụ -->
                    <div class="mt-6 pt-5 border-t border-slate-100 grid grid-cols-1 sm:grid-cols-3 gap-3 text-[11px] text-slate-600">
                        <div class="flex items-center gap-2">
                            <i class="fa-solid fa-scissors text-indigo-600"></i>
                            <span>Cắt liền 1 khúc nguyên khổ</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <i class="fa-solid fa-qrcode text-emerald-600"></i>
                            <span>Thanh toán VietQR / COD</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <i class="fa-solid fa-truck-fast text-amber-600"></i>
                            <span>Giảm 25% phí ship đơn từ 15 mét</span>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <!-- Lookbook gợi ý may từ vải này -->
        <section class="mt-14">
            <div class="bg-white rounded-3xl border border-slate-200 p-6 sm:p-8 shadow-sm">
                <div class="flex items-center justify-between mb-5">
                    <div>
                        <h2 class="text-lg font-extrabold text-slate-900">Gợi ý lên dáng (Lookbook)</h2>
                        <p class="text-xs text-slate-500 mt-0.5">Thiết kế thực tế từ các Thợ May đối tác Tiệm Vải Online.</p>
                    </div>
                    <a href="/index.php?module=lookbook&tab=lookbook" class="text-xs font-bold text-indigo-600 hover:underline">Xem hết &rarr;</a>
                </div>

                <?php if (empty($lookbooks)): ?>
                    <div class="p-6 rounded-2xl bg-slate-50 text-center text-sm text-slate-500">
                        Chưa có mẫu Lookbook gợi ý.
                    </div>
                <?php else: ?>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                        <?php foreach ($lookbooks as $lb): ?>
                            <a href="/index.php?module=lookbook&tab=lookbook<?= !empty($lb['AffiliateCode']) ? '&ref=' . urlencode((string) $lb['AffiliateCode']) : '' ?>"
                               class="flex items-center gap-3.5 p-3 rounded-2xl border border-slate-100 hover:border-slate-300 hover:bg-slate-50 transition group">
                                <img src="<?= htmlspecialchars((string) $lb['URLHinhAnh'], ENT_QUOTES, 'UTF-8') ?>"
                                     alt="<?= htmlspecialchars((string) $lb['TenLookBook'], ENT_QUOTES, 'UTF-8') ?>"
                                     class="w-16 h-20 rounded-xl object-cover shrink-0 bg-slate-100">
                                <div class="min-w-0 flex-1">
                                    <div class="text-[11px] font-semibold text-emerald-700 truncate">
                                        <i class="fa-solid fa-scissors mr-1"></i><?= htmlspecialchars((string) $lb['TenTiemMay'], ENT_QUOTES, 'UTF-8') ?>
                                    </div>
                                    <div class="font-bold text-slate-900 text-sm truncate group-hover:text-indigo-600 transition">
                                        <?= htmlspecialchars((string) $lb['TenLookBook'], ENT_QUOTES, 'UTF-8') ?>
                                    </div>
                                    <div class="text-xs text-slate-500 mt-1">
                                        Định mức: <strong class="text-slate-800"><?= htmlspecialchars((string) $lb['DinhLuongVai'], ENT_QUOTES, 'UTF-8') ?></strong>
                                    </div>
                                </div>
                                <i class="fa-solid fa-chevron-right text-xs text-slate-300 group-hover:text-indigo-600 pr-1"></i>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </section>

        <!-- Vải tương tự -->
        <?php if (!empty($relatedFabrics)): ?>
        <section class="mt-14">
            <div class="flex items-center justify-between mb-6">
                <h2 class="text-xl font-extrabold text-slate-900">Các mẫu vải bạn có thể thích</h2>
                <a href="/index.php?module=storefront&page=catalog" class="text-xs font-bold text-indigo-600 hover:underline">Xem toàn bộ kho &rarr;</a>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
                <?php foreach ($relatedFabrics as $fabric): ?>
                    <?php require $fabricCardView; ?>
                <?php endforeach; ?>
            </div>
        </section>
        <?php endif; ?>
    <?php endif; ?>
</main>

<script src="/frontend/src/modules/Storefront/api/storefront.js?v=2"></script>
<?php require $componentsDir . '/site_footer.php'; ?>
