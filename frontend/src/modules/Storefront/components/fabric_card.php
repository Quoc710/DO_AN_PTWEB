<?php
declare(strict_types=1);

/**
 * Card hiển thị một mẫu vải trong lưới sản phẩm Storefront.
 * Biến đầu vào: $fabric (array đã hydrate từ StorefrontModel).
 */
$detailUrl = '/index.php?module=storefront&page=detail&id=' . (int) $fabric['MaBienThe'];
$khoVaiRaw = trim((string) ($fabric['KhoVai'] ?? ''));
$khoVaiDisplay = $khoVaiRaw !== '' ? (stripos($khoVaiRaw, 'khổ') === 0 ? $khoVaiRaw : ('Khổ ' . $khoVaiRaw)) : 'Khổ 1m50';
$wholesalePrice = round((float) ($fabric['DonGia'] ?? 0) * 0.9, 0);

$quickAddPayload = json_encode([
    'maVai'        => $fabric['MaVaiCode'],
    'tenSP'        => $fabric['TenSP'] . ' - ' . $fabric['MauSac'],
    'soMet'        => 1,
    'donGia'       => $fabric['DonGia'],
    'dinhLuong'    => 'Cắt liền nguyên kiện 1m (' . $khoVaiDisplay . ')',
    'mauSac'       => $fabric['MauSac'],
    'chatLieuSize' => $khoVaiDisplay,
    'img'          => $fabric['ImageUrl'],
    'maxStock'     => $fabric['SoMetTon'],
    'inStock'      => $fabric['InStock'],
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
?>
<article class="group bg-white rounded-2xl border <?= $fabric['InStock'] ? 'border-slate-200/80 hover:shadow-xl hover:border-slate-300' : 'border-slate-200/90 opacity-95' ?> overflow-hidden shadow-sm transition-all duration-300 flex flex-col">
    <!-- Ảnh mẫu vải -->
    <a href="<?= htmlspecialchars($detailUrl, ENT_QUOTES, 'UTF-8') ?>" class="relative block aspect-[4/3] overflow-hidden bg-slate-100">
        <img src="<?= htmlspecialchars($fabric['ImageUrl'], ENT_QUOTES, 'UTF-8') ?>"
             alt="<?= htmlspecialchars($fabric['TenSP'], ENT_QUOTES, 'UTF-8') ?>"
             loading="lazy"
             class="fabric-card-img w-full h-full object-cover <?= $fabric['InStock'] ? '' : 'grayscale-[35%] opacity-75' ?>">

        <?php if (!$fabric['InStock']): ?>
            <div class="absolute inset-0 bg-slate-950/35 flex items-center justify-center pointer-events-none">
                <span class="px-3.5 py-1.5 rounded-full bg-slate-900/90 border border-white/25 text-white text-xs font-extrabold uppercase tracking-wider shadow-lg backdrop-blur-xs">
                    <i class="fa-solid fa-circle-pause text-amber-300 mr-1.5"></i>Tạm hết hàng
                </span>
            </div>
        <?php endif; ?>

        <!-- Nhãn nhóm vải & trạng thái Còn hàng / Tạm hết hàng -->
        <div class="absolute top-3 left-3 right-3 flex items-center justify-between gap-2">
            <span class="px-2.5 py-1 rounded-lg bg-white/90 backdrop-blur text-[11px] font-bold text-slate-800 shadow-sm">
                <?= htmlspecialchars($fabric['NhomSP'], ENT_QUOTES, 'UTF-8') ?>
            </span>
            <?php if ($fabric['InStock']): ?>
                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-emerald-600/95 text-white text-[10px] font-bold shadow-sm">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-200"></span>
                    Còn hàng
                </span>
            <?php else: ?>
                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-rose-600/95 text-white text-[10px] font-bold shadow-sm">
                    <span class="w-1.5 h-1.5 rounded-full bg-rose-200"></span>
                    Tạm hết hàng
                </span>
            <?php endif; ?>
        </div>

        <!-- Swatch màu thực tế -->
        <div class="absolute bottom-3 left-3 inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-white/95 backdrop-blur text-[11px] font-semibold text-slate-700 shadow-sm">
            <span class="w-3 h-3 rounded-full border border-slate-300 shrink-0"
                  style="background-color: <?= htmlspecialchars($fabric['MaMauHex'], ENT_QUOTES, 'UTF-8') ?>;"></span>
            <span><?= htmlspecialchars($fabric['MauSac'], ENT_QUOTES, 'UTF-8') ?></span>
        </div>
    </a>

    <!-- Thông tin sản phẩm -->
    <div class="p-4 flex-1 flex flex-col">
        <div class="flex items-center justify-between text-[11px] text-slate-400 font-semibold mb-1">
            <span class="font-mono"><?= htmlspecialchars($fabric['MaSKU'], ENT_QUOTES, 'UTF-8') ?></span>
            <span>Cắt lẻ từ 0.5m</span>
        </div>

        <a href="<?= htmlspecialchars($detailUrl, ENT_QUOTES, 'UTF-8') ?>"
           class="font-bold text-slate-900 text-[15px] leading-snug hover:text-indigo-600 transition line-clamp-2 min-h-[2.6rem]">
            <?= htmlspecialchars($fabric['TenSP'], ENT_QUOTES, 'UTF-8') ?>
        </a>

        <!-- Thông số vải chi tiết ngay dưới tên sản phẩm -->
        <div class="mt-2.5 flex flex-wrap items-center gap-1.5 text-[11px]">
            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 font-semibold">
                <i class="fa-solid fa-ruler-horizontal text-[10px] text-indigo-500"></i>
                <?= htmlspecialchars($khoVaiDisplay, ENT_QUOTES, 'UTF-8') ?>
            </span>
            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 font-semibold">
                <span class="w-2.5 h-2.5 rounded-full border border-slate-300 shrink-0"
                      style="background-color: <?= htmlspecialchars($fabric['MaMauHex'], ENT_QUOTES, 'UTF-8') ?>;"></span>
                <?= htmlspecialchars($fabric['MauSac'], ENT_QUOTES, 'UTF-8') ?>
            </span>
            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-indigo-50 text-indigo-700 font-semibold">
                <i class="fa-solid fa-scissors text-[10px]"></i>
                Cắt liền khúc
            </span>
        </div>

        <!-- Giá bán lẻ & gợi ý giá sỉ -->
        <div class="mt-auto pt-3.5 mt-3 border-t border-slate-100 flex items-end justify-between gap-2">
            <div>
                <div class="text-[11px] text-slate-400 font-medium">Giá cắt lẻ / mét</div>
                <div class="text-lg font-extrabold text-slate-900 tracking-tight">
                    <?= number_format((float) $fabric['DonGia'], 0, ',', '.') ?><span class="text-xs font-bold text-slate-500">đ/m</span>
                </div>
            </div>
            <div class="text-right">
                <div class="text-[10px] font-semibold text-emerald-700">Sỉ từ 15m (-10%)</div>
                <div class="text-xs font-extrabold text-emerald-700">
                    <?= number_format($wholesalePrice, 0, ',', '.') ?>đ/m
                </div>
            </div>
        </div>

        <!-- Nút thao tác -->
        <?php $isAdminCardView = !empty($isAdminView) || !empty($isAdmin); ?>
        <div class="mt-3.5 grid grid-cols-2 gap-2">
            <a href="<?= htmlspecialchars($detailUrl, ENT_QUOTES, 'UTF-8') ?>"
               class="py-2 px-3 rounded-xl border border-slate-200 hover:border-slate-400 text-slate-700 hover:text-slate-900 text-xs font-bold text-center transition">
                <?= ($isAdminCardView || !$fabric['InStock']) ? 'Xem chi tiết' : 'Chọn số mét' ?>
            </a>
            <?php if ($isAdminCardView): ?>
                <a href="/index.php?module=admin&amp;section=quan-ly-vai&amp;edit_id=<?= (int) $fabric['MaBienThe'] ?>"
                   class="py-2 px-3 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold transition inline-flex items-center justify-center gap-1.5">
                    <i class="fa-solid fa-pen-to-square text-[11px]"></i>
                    <span>Sửa trên Admin</span>
                </a>
            <?php elseif ($fabric['InStock']): ?>
                <button type="button"
                        data-quick-add="<?= htmlspecialchars($quickAddPayload, ENT_QUOTES, 'UTF-8') ?>"
                        class="py-2 px-3 rounded-xl bg-slate-900 hover:bg-indigo-600 text-white text-xs font-bold transition inline-flex items-center justify-center gap-1.5">
                    <i class="fa-solid fa-cart-plus text-[11px]"></i>
                    <span>Thêm 1m</span>
                </button>
            <?php else: ?>
                <button type="button" disabled
                        class="py-2 px-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-500 text-xs font-bold cursor-not-allowed inline-flex items-center justify-center gap-1">
                    <i class="fa-solid fa-ban text-[10px]"></i>
                    <span>Tạm hết hàng</span>
                </button>
            <?php endif; ?>
        </div>
    </div>
</article>
