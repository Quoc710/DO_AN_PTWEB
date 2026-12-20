<?php
declare(strict_types=1);

/**
 * Footer dùng chung cho toàn bộ website khách hàng Tiệm Vải Online.
 */
?>
<footer class="mt-auto bg-slate-950 text-slate-300 border-t border-slate-800">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-8">
            <!-- Cột 1: Thương hiệu -->
            <div class="space-y-3">
                <div class="flex items-center gap-3">
                    <div class="w-9 h-9 rounded-xl bg-white text-slate-950 flex items-center justify-center font-extrabold text-sm">TV</div>
                    <div>
                        <div class="font-extrabold text-white tracking-tight">TIỆM VẢI ONLINE</div>
                        <div class="text-[10px] uppercase tracking-widest text-indigo-400 font-semibold">Kho Vải &amp; Mạng Lưới Thợ May</div>
                    </div>
                </div>
                <p class="text-xs leading-relaxed text-slate-400">
                    Kho vải thời trang cao cấp cắt lẻ từ 0.5m đến bán sỉ nguyên cây, tích hợp Lookbook thiết kế thực tế và hệ thống Affiliate hoa hồng minh bạch cho Thợ may &amp; Nhà may.
                </p>
            </div>

            <!-- Cột 2: Khám phá -->
            <div>
                <h4 class="text-xs font-bold uppercase tracking-wider text-white mb-3">Mua sắm</h4>
                <ul class="space-y-2 text-xs">
                    <li><a href="/index.php?module=storefront" class="hover:text-white transition">Trang chủ Cửa hàng</a></li>
                    <li><a href="/index.php?module=storefront&page=catalog" class="hover:text-white transition">Tất cả mẫu vải</a></li>
                    <li><a href="/index.php?module=lookbook&tab=lookbook" class="hover:text-white transition">Lookbook cảm hứng</a></li>
                    <li><a href="/index.php?module=cart" class="hover:text-white transition">Giỏ hàng &amp; Thanh toán</a></li>
                    <li><a href="/index.php?module=don-hang" class="hover:text-white transition">Tra cứu đơn hàng</a></li>
                </ul>
            </div>

            <!-- Cột 3: Đối tác Affiliate -->
            <div>
                <h4 class="text-xs font-bold uppercase tracking-wider text-white mb-3">Mạng lưới Thợ May</h4>
                <ul class="space-y-2 text-xs">
                    <?php if (!empty($isTailor)): ?>
                        <li><a href="/index.php?module=lookbook&amp;tab=tailor" class="text-emerald-400 hover:text-emerald-300 font-semibold transition">Cổng Thợ May (Affiliate)</a></li>
                    <?php endif; ?>
                    <li><a href="/index.php?module=auth" class="hover:text-white transition">Đăng ký trở thành Đối tác</a></li>
                    <li><span class="text-slate-400">Chiết khấu sỉ tự động 10% từ 15 mét</span></li>
                    <li><span class="text-slate-400">Rút hoa hồng nhanh qua VietQR</span></li>
                </ul>
            </div>

            <!-- Cột 4: Liên hệ & Quản trị -->
            <div>
                <h4 class="text-xs font-bold uppercase tracking-wider text-white mb-3">Hỗ trợ &amp; Vận hành</h4>
                <ul class="space-y-2 text-xs text-slate-400">
                    <li class="flex items-center gap-2"><i class="fa-solid fa-location-dot text-indigo-400 w-4"></i> TP. Hồ Chí Minh, Việt Nam</li>
                    <li class="flex items-center gap-2"><i class="fa-solid fa-phone text-indigo-400 w-4"></i> 0900 123 456 (8:00 – 21:00)</li>
                    <li class="flex items-center gap-2"><i class="fa-solid fa-envelope text-indigo-400 w-4"></i> support@tiemvaionline.vn</li>
                    <li class="pt-2">
                        <a href="/index.php?module=admin" class="inline-flex items-center gap-1.5 text-[11px] font-semibold text-slate-400 hover:text-indigo-300 transition">
                            <i class="fa-solid fa-shield-halved"></i> Trung tâm Quản trị (Admin)
                        </a>
                    </li>
                </ul>
            </div>
        </div>

        <div class="mt-10 pt-6 border-t border-slate-800/80 flex flex-col sm:flex-row items-center justify-between gap-3 text-[11px] text-slate-500">
            <div>&copy; <?= date('Y') ?> Tiệm Vải Online — Đồ án Phát triển Ứng dụng Web.</div>
            <div class="flex items-center gap-4">
                <span>Cắt lẻ từ 0.5m</span>
                <span>&bull;</span>
                <span>Thanh toán VietQR / COD</span>
                <span>&bull;</span>
                <span>Giảm 25% phí vận chuyển từ 15m</span>
            </div>
        </div>
    </div>
</footer>
</body>
</html>
