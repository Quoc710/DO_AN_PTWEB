<?php
declare(strict_types=1);

$componentsDir = dirname(__DIR__, 3) . '/components';
$fabricCardView = dirname(__DIR__) . '/components/fabric_card.php';

/**
 * Helper dựng URL phân trang / lọc giữ lại các query hiện hành.
 */
$buildCatalogUrl = static function (array $overrides = []) use ($filters): string {
    $params = array_merge([
        'module'    => 'storefront',
        'page'      => 'catalog',
        'q'         => $filters['q'],
        'category'  => $filters['category'],
        'color'     => $filters['color'],
        'stock'     => $filters['stock'],
        'price_min' => $filters['price_min'],
        'price_max' => $filters['price_max'],
        'sort'      => $filters['sort'],
    ], $overrides);

    $cleaned = array_filter($params, static fn($v) => $v !== '' && $v !== null && $v !== 'all');
    $cleaned['module'] = 'storefront';
    $cleaned['page'] = 'catalog';
    return '/index.php?' . http_build_query($cleaned);
};

require $componentsDir . '/layout_head.php';
require $componentsDir . '/site_header.php';
?>

<main class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-10">
    <!-- Breadcrumb + Tiêu đề -->
    <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 pb-6 border-b border-slate-200">
        <div>
            <nav class="text-xs text-slate-500 flex items-center gap-2 mb-2">
                <a href="/index.php?module=storefront" class="hover:text-slate-900">Trang chủ</a>
                <span>/</span>
                <span class="font-semibold text-slate-900">Kho vải</span>
                <?php if ($filters['category'] !== '' && $filters['category'] !== 'all'): ?>
                    <span>/</span>
                    <span class="font-semibold text-indigo-600"><?= htmlspecialchars($filters['category'], ENT_QUOTES, 'UTF-8') ?></span>
                <?php endif; ?>
            </nav>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">
                <?= ($filters['category'] !== '' && $filters['category'] !== 'all')
                    ? htmlspecialchars($filters['category'], ENT_QUOTES, 'UTF-8')
                    : 'Tất cả mẫu vải cao cấp' ?>
            </h1>
            <p class="text-sm text-slate-500 mt-1">
                Tìm thấy <strong class="text-slate-900"><?= (int) $totalItems ?></strong> mẫu vải phù hợp.
            </p>
        </div>

        <!-- Thanh sắp xếp -->
        <form action="/index.php" method="GET" class="flex items-center gap-2">
            <input type="hidden" name="module" value="storefront">
            <input type="hidden" name="page" value="catalog">
            <?php foreach (['q', 'category', 'color', 'stock', 'price_min', 'price_max'] as $keepKey): ?>
                <?php if (!empty($filters[$keepKey]) && $filters[$keepKey] !== 'all'): ?>
                    <input type="hidden" name="<?= $keepKey ?>" value="<?= htmlspecialchars((string) $filters[$keepKey], ENT_QUOTES, 'UTF-8') ?>">
                <?php endif; ?>
            <?php endforeach; ?>
            <label for="catalogSortSelect" class="text-xs font-semibold text-slate-500 whitespace-nowrap">Sắp xếp:</label>
            <select id="catalogSortSelect" name="sort" onchange="this.form.submit()"
                    class="rounded-xl border-slate-200 bg-white text-xs font-bold text-slate-800 py-2 pl-3 pr-8 focus:border-slate-900 focus:ring-0">
                <option value="featured" <?= $filters['sort'] === 'featured' ? 'selected' : '' ?>>Nổi bật &amp; Còn hàng</option>
                <option value="price_asc" <?= $filters['sort'] === 'price_asc' ? 'selected' : '' ?>>Giá: Thấp đến Cao</option>
                <option value="price_desc" <?= $filters['sort'] === 'price_desc' ? 'selected' : '' ?>>Giá: Cao đến Thấp</option>
                <option value="stock_desc" <?= $filters['sort'] === 'stock_desc' ? 'selected' : '' ?>>Tồn kho nhiều nhất</option>
                <option value="newest" <?= $filters['sort'] === 'newest' ? 'selected' : '' ?>>Mẫu mới nhập</option>
            </select>
        </form>
    </div>

    <div class="mt-8 grid grid-cols-1 lg:grid-cols-12 gap-8">
        <!-- Sidebar Bộ lọc -->
        <aside class="lg:col-span-3">
            <form action="/index.php" method="GET" class="bg-white rounded-2xl border border-slate-200 p-5 space-y-6 sticky top-24 shadow-sm">
                <input type="hidden" name="module" value="storefront">
                <input type="hidden" name="page" value="catalog">
                <input type="hidden" name="sort" value="<?= htmlspecialchars($filters['sort'], ENT_QUOTES, 'UTF-8') ?>">

                <div class="flex items-center justify-between">
                    <h2 class="text-sm font-extrabold text-slate-900 flex items-center gap-2">
                        <i class="fa-solid fa-filter text-indigo-600 text-xs"></i> Bộ lọc kho vải
                    </h2>
                    <a href="/index.php?module=storefront&page=catalog" class="text-[11px] font-bold text-rose-600 hover:underline">
                        Đặt lại
                    </a>
                </div>

                <!-- Từ khóa -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Tìm theo tên / mã SKU</label>
                    <input type="search" name="q" value="<?= htmlspecialchars($filters['q'], ENT_QUOTES, 'UTF-8') ?>"
                           placeholder="VD: Linen, Lụa, VAI-SILK..."
                           class="w-full rounded-xl border-slate-200 text-xs py-2.5 px-3 focus:border-slate-900 focus:ring-0">
                </div>

                <!-- Danh mục chất liệu -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-2">Nhóm chất liệu</label>
                    <div class="space-y-1.5 max-h-52 overflow-y-auto pr-1">
                        <label class="flex items-center justify-between px-2.5 py-1.5 rounded-lg hover:bg-slate-50 cursor-pointer text-xs">
                            <span class="flex items-center gap-2">
                                <input type="radio" name="category" value="all" <?= ($filters['category'] === '' || $filters['category'] === 'all') ? 'checked' : '' ?> class="text-slate-900 focus:ring-slate-900">
                                <span class="font-medium text-slate-700">Tất cả chất liệu</span>
                            </span>
                        </label>
                        <?php foreach ($categories as $cat): ?>
                            <label class="flex items-center justify-between px-2.5 py-1.5 rounded-lg hover:bg-slate-50 cursor-pointer text-xs">
                                <span class="flex items-center gap-2">
                                    <input type="radio" name="category" value="<?= htmlspecialchars((string) $cat['NhomSP'], ENT_QUOTES, 'UTF-8') ?>"
                                           <?= $filters['category'] === $cat['NhomSP'] ? 'checked' : '' ?>
                                           class="text-slate-900 focus:ring-slate-900">
                                    <span class="font-medium text-slate-700"><?= htmlspecialchars((string) $cat['NhomSP'], ENT_QUOTES, 'UTF-8') ?></span>
                                </span>
                                <span class="text-[10px] font-bold text-slate-400"><?= (int) $cat['SoMau'] ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Màu sắc -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-2">Màu sắc</label>
                    <select name="color" class="w-full rounded-xl border-slate-200 text-xs py-2.5 px-3 focus:border-slate-900 focus:ring-0">
                        <option value="all">Tất cả màu sắc</option>
                        <?php foreach ($colors as $c): ?>
                            <option value="<?= htmlspecialchars((string) $c['MauSac'], ENT_QUOTES, 'UTF-8') ?>"
                                    <?= $filters['color'] === $c['MauSac'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars((string) $c['MauSac'], ENT_QUOTES, 'UTF-8') ?> (<?= (int) $c['SoMau'] ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Khoảng giá -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Khoảng giá (VNĐ / mét)</label>
                    <div class="grid grid-cols-2 gap-2">
                        <input type="number" name="price_min" min="0" step="10000"
                               value="<?= htmlspecialchars($filters['price_min'], ENT_QUOTES, 'UTF-8') ?>"
                               placeholder="Từ..."
                               class="w-full rounded-xl border-slate-200 text-xs py-2 px-2.5 focus:border-slate-900 focus:ring-0">
                        <input type="number" name="price_max" min="0" step="10000"
                               value="<?= htmlspecialchars($filters['price_max'], ENT_QUOTES, 'UTF-8') ?>"
                               placeholder="Đến..."
                               class="w-full rounded-xl border-slate-200 text-xs py-2 px-2.5 focus:border-slate-900 focus:ring-0">
                    </div>
                </div>

                <!-- Tình trạng kho -->
                <label class="flex items-center gap-2.5 px-3 py-2.5 rounded-xl bg-slate-50 border border-slate-200 cursor-pointer">
                    <input type="checkbox" name="stock" value="in_stock"
                           <?= $filters['stock'] === 'in_stock' ? 'checked' : '' ?>
                           class="rounded text-emerald-600 focus:ring-emerald-600">
                    <span class="text-xs font-bold text-slate-800">Chỉ hiện vải còn hàng</span>
                </label>

                <button type="submit" class="w-full py-2.5 rounded-xl bg-slate-900 hover:bg-indigo-600 text-white text-xs font-extrabold transition shadow-sm">
                    Áp dụng bộ lọc
                </button>
            </form>
        </aside>

        <!-- Lưới sản phẩm -->
        <div class="lg:col-span-9">
            <?php if (empty($fabrics)): ?>
                <div class="bg-white rounded-2xl border border-slate-200 p-12 text-center">
                    <div class="w-14 h-14 mx-auto rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center text-xl mb-4">
                        <i class="fa-solid fa-swatchbook"></i>
                    </div>
                    <h3 class="text-lg font-extrabold text-slate-900">Không tìm thấy mẫu vải phù hợp</h3>
                    <p class="text-sm text-slate-500 mt-1">Thử bỏ bớt điều kiện lọc hoặc tìm với từ khóa khác nhé.</p>
                    <a href="/index.php?module=storefront&page=catalog"
                       class="inline-flex items-center gap-2 mt-5 px-5 py-2.5 rounded-xl bg-slate-900 text-white text-xs font-bold">
                        Xem toàn bộ kho vải
                    </a>
                </div>
            <?php else: ?>
                <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-5">
                    <?php foreach ($fabrics as $fabric): ?>
                        <?php require $fabricCardView; ?>
                    <?php endforeach; ?>
                </div>

                <!-- Phân trang -->
                <?php if ($totalPages > 1): ?>
                    <nav class="mt-10 flex items-center justify-center gap-2" aria-label="Phân trang">
                        <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                            <a href="<?= htmlspecialchars($buildCatalogUrl(['p' => $p]), ENT_QUOTES, 'UTF-8') ?>"
                               class="w-10 h-10 rounded-xl inline-flex items-center justify-center text-xs font-bold transition <?= $p === $currentPage ? 'bg-slate-900 text-white shadow-sm' : 'bg-white border border-slate-200 text-slate-700 hover:border-slate-400' ?>">
                                <?= $p ?>
                            </a>
                        <?php endfor; ?>
                    </nav>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</main>

<script src="/frontend/src/modules/Storefront/api/storefront.js?v=2"></script>
<?php require $componentsDir . '/site_footer.php'; ?>
