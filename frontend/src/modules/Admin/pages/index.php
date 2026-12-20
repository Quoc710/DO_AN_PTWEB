<?php
/**
 * View chính của Module 4: Phân hệ Điều hành & Quản trị Vải - Đồng bộ Odoo (Aura Admin Portal)
 * Vị trí: frontend/src/modules/Admin/pages/index.php
 */
if (!isset($stats)) {
  require_once dirname(__DIR__, 5) . '/backend/src/Modules/Admin/routes.php';
  dispatchAdminModuleRoutes();
  return;
}

require __DIR__ . '/../components/header.php';

$fromDateVal = htmlspecialchars((string) ($_GET['from_date'] ?? ''), ENT_QUOTES, 'UTF-8');
$toDateVal = htmlspecialchars((string) ($_GET['to_date'] ?? ''), ENT_QUOTES, 'UTF-8');
$statusFilter = (string) ($_GET['order_status'] ?? 'completed');
if ($statusFilter === 'ready') {
  $statusFilter = 'completed';
}
$rangeFilter = (string) ($_GET['range'] ?? 'all');
$orderTypeFilter = (string) ($_GET['order_type'] ?? 'all');
$paymentFilter = (string) ($_GET['payment_method'] ?? 'all');
$revenueQuery = htmlspecialchars((string) ($_GET['q'] ?? ''), ENT_QUOTES, 'UTF-8');
$currentReviewFilter = (string) ($_GET['review_filter'] ?? 'all');

$revSummary = $revenueReport['summary'] ?? [
  'total_orders' => 0, 'gross_revenue' => 0, 'total_discount' => 0, 'total_voucher' => 0,
  'total_shipping' => 0, 'net_revenue' => 0, 'total_meters' => 0, 'fabric_orders' => 0,
  'tailoring_orders' => 0, 'vietqr_revenue' => 0, 'cod_revenue' => 0,
  'avg_order_value' => 0, 'commission_total' => 0
];
$revByDate = $revenueReport['by_date'] ?? [];
$totalOrdersShown = (int) ($revSummary['total_orders'] ?? 0);
$totalAmountShown = (float) ($revSummary['net_revenue'] ?? 0);

$buildRevenueUrl = static function (array $overrides = []) use ($routerUrl, $statusFilter, $orderTypeFilter, $paymentFilter, $revenueQuery): string {
  $params = array_merge([
    'module'         => 'admin',
    'section'        => 'bao-cao-doanh-thu',
    'order_status'   => $statusFilter,
    'order_type'     => $orderTypeFilter,
    'payment_method' => $paymentFilter,
    'q'              => $revenueQuery,
  ], $overrides);
  $params = array_filter($params, static fn($v) => $v !== '' && $v !== null);
  return $routerUrl . '?' . http_build_query($params);
};

$adminPageMeta = [
  'admin-overview'     => ['title' => 'Tổng quan & Duyệt Lookbook',      'icon' => 'fa-gauge-high'],
  'don-hang-online'    => ['title' => 'Xử lý Đơn Online',                'icon' => 'fa-boxes-packing'],
  'khieu-nai-tra-hang' => ['title' => 'Khiếu nại & Trả hàng',            'icon' => 'fa-rotate-left'],
  'bao-cao-doanh-thu'  => ['title' => 'Hóa đơn & Doanh thu',             'icon' => 'fa-file-invoice-dollar'],
  'thong-ke-tho-may'   => ['title' => 'Thống kê Tài chính & Thợ may',    'icon' => 'fa-chart-pie'],
  'quan-ly-rut-tien'   => ['title' => 'Quản lý rút tiền & VietQR',       'icon' => 'fa-money-bill-transfer'],
  'quan-ly-vai'        => ['title' => 'Quản lý Mẫu vải (CRUD)',          'icon' => 'fa-swatchbook'],
  'voucher-khuyen-mai' => ['title' => 'Quản lý Voucher & Khuyến mãi',    'icon' => 'fa-ticket'],
  'duyet-affiliate'    => ['title' => 'Duyệt Thợ May Affiliate',         'icon' => 'fa-scissors'],
];
$activeAdminPage = isset($activeAdminPage) && isset($adminPageMeta[$activeAdminPage]) ? $activeAdminPage : 'admin-overview';
$currentPageInfo = $adminPageMeta[$activeAdminPage];
?>
<!-- BEGIN: MainContentWorkspace -->
<main class="flex-1 h-full overflow-y-auto p-4 sm:p-6 lg:p-8 space-y-6 bg-[#f8fafc] scroll-smooth"
  data-purpose="main-workspace" data-active-admin-page="<?= htmlspecialchars($activeAdminPage, ENT_QUOTES, 'UTF-8') ?>" id="main-workspace">
  <div id="tong-quan"></div>

  <!-- Thanh điều hướng nhanh trên màn hình nhỏ (khi ẩn Sidebar) -->
  <div class="md:hidden -mx-1 flex items-center gap-1.5 overflow-x-auto pb-1">
    <?php foreach ($adminPageMeta as $pKey => $pInfo): ?>
      <a href="<?= htmlspecialchars($routerUrl . '?module=admin&section=' . rawurlencode($pKey), ENT_QUOTES, 'UTF-8') ?>"
         data-admin-nav="<?= htmlspecialchars($pKey, ENT_QUOTES, 'UTF-8') ?>"
         data-mobile-admin-pill="<?= htmlspecialchars($pKey, ENT_QUOTES, 'UTF-8') ?>"
         class="shrink-0 inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-[11px] font-bold transition <?= $activeAdminPage === $pKey ? 'bg-slate-900 text-white shadow-sm' : 'bg-white border border-slate-200 text-slate-600' ?>">
        <i class="fa-solid <?= htmlspecialchars($pInfo['icon'], ENT_QUOTES, 'UTF-8') ?> text-[10px]"></i>
        <span><?= htmlspecialchars($pInfo['title'], ENT_QUOTES, 'UTF-8') ?></span>
      </a>
    <?php endforeach; ?>
  </div>

  <!-- Thanh Breadcrumb cho các trang chức năng con (ẩn ở trang Tổng quan) -->
  <div id="admin-page-breadcrumb"
       class="<?= $activeAdminPage === 'admin-overview' ? 'hidden' : 'flex' ?> flex-wrap items-center justify-between gap-3 rounded-2xl border border-slate-200 bg-white px-4 py-3 shadow-xs">
    <div class="flex items-center gap-2 text-xs">
      <a href="<?= htmlspecialchars($routerUrl, ENT_QUOTES, 'UTF-8') ?>?module=admin&amp;section=admin-overview"
         data-admin-nav="admin-overview"
         class="inline-flex items-center gap-1.5 font-semibold text-slate-500 hover:text-slate-900 transition">
        <i class="fa-solid fa-gauge-high text-[11px]"></i>
        <span>Trung tâm Admin</span>
      </a>
      <i class="fa-solid fa-chevron-right text-[9px] text-slate-300"></i>
      <span id="admin-breadcrumb-title" class="font-extrabold text-slate-900"><?= htmlspecialchars($currentPageInfo['title'], ENT_QUOTES, 'UTF-8') ?></span>
    </div>
    <a href="<?= htmlspecialchars($routerUrl, ENT_QUOTES, 'UTF-8') ?>?module=admin&amp;section=admin-overview"
       data-admin-nav="admin-overview"
       class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-slate-50 hover:bg-slate-100 px-3 py-1.5 text-[11px] font-bold text-slate-700 transition">
      <i class="fa-solid fa-arrow-left text-[10px]"></i>
      <span>Về Tổng quan</span>
    </a>
  </div>
  <?php if (!empty($flashSuccess)): ?>
    <div
      class="rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-xs text-emerald-800 flex items-center justify-between shadow-sm">
      <div class="flex items-center space-x-2">
        <i class="fa-solid fa-circle-check text-emerald-600 text-sm"></i>
        <span class="font-medium"><?= htmlspecialchars((string) $flashSuccess, ENT_QUOTES, 'UTF-8') ?></span>
      </div>
      <button class="text-emerald-600 hover:text-emerald-900" onclick="this.parentElement.remove()" type="button"><i
          class="fa-solid fa-xmark"></i></button>
    </div>
  <?php endif; ?>
  <?php if (!empty($flashError)): ?>
    <div
      class="rounded-xl bg-rose-50 border border-rose-200 px-4 py-3 text-xs text-rose-800 flex items-center justify-between shadow-sm">
      <div class="flex items-center space-x-2">
        <i class="fa-solid fa-triangle-exclamation text-rose-600 text-sm"></i>
        <span class="font-medium"><?= htmlspecialchars((string) $flashError, ENT_QUOTES, 'UTF-8') ?></span>
      </div>
      <button class="text-rose-600 hover:text-rose-900" onclick="this.parentElement.remove()" type="button"><i
          class="fa-solid fa-xmark"></i></button>
    </div>
  <?php endif; ?>
  <?php require __DIR__ . '/operations.php'; ?>
  <section id="don-hang-online" data-admin-page="don-hang-online" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6 <?= $activeAdminPage === 'don-hang-online' ? '' : 'hidden' ?>">
    <div class="mb-5 flex flex-col gap-3 border-b border-slate-100 pb-4 lg:flex-row lg:items-center lg:justify-between">
      <div>
        <div class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-indigo-50 border border-indigo-200 text-[10px] font-extrabold uppercase tracking-wider text-indigo-700">
          <i class="fa-solid fa-boxes-packing"></i> Quy trình bán hàng chuẩn
        </div>
        <h2 class="mt-1.5 text-lg font-extrabold text-slate-900">Xử lý Đơn hàng Online (Nhận hàng may / Đóng gói → ĐVVC → Ảnh POD → Hóa đơn)</h2>
        <p class="mt-0.5 text-xs text-slate-500">Đơn đặt may có bước <strong>Nhận thành phẩm từ Thợ may</strong> trước khi đóng gói. Khi ĐVVC chụp ảnh giao hàng (POD), đơn chờ khách xác nhận (tự động hoàn tất &amp; lưu <strong>Hóa đơn HD-...</strong> sau 3 ngày kiểu Shopee).</p>
      </div>
      <div class="flex items-center gap-2 shrink-0">
        <select id="adminOrderFilter" class="hidden">
          <option value="all">all</option>
        </select>
        <button id="refreshOnlineOrders" type="button" class="inline-flex items-center gap-1.5 rounded-xl bg-slate-900 hover:bg-indigo-600 px-4 py-2.5 text-xs font-bold text-white transition shadow-sm"><i class="fa-solid fa-rotate"></i>Làm mới</button>
      </div>
    </div>

    <!-- Thanh Pipeline Tabs theo từng khâu (Chỉ hiển thị đơn đang cần xử lý) -->
    <div id="adminOrderTabs" class="mb-5 flex flex-wrap gap-1.5">
      <button type="button" data-status-tab="all" class="admin-order-tab rounded-xl bg-slate-900 px-3 py-2 text-xs font-bold text-white">Đang xử lý <span data-tab-count="all" class="ml-1 opacity-75"></span></button>
      <button type="button" data-status-tab="cho_thanh_toan" class="admin-order-tab rounded-xl bg-slate-100 px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-amber-50">Chờ thanh toán <span data-tab-count="cho_thanh_toan" class="ml-1 opacity-75"></span></button>
      <button type="button" data-status-tab="cho_xu_ly" class="admin-order-tab rounded-xl bg-slate-100 px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-blue-50">Chờ xử lý / May <span data-tab-count="cho_xu_ly" class="ml-1 opacity-75"></span></button>
      <button type="button" data-status-tab="da_may_xong" class="admin-order-tab rounded-xl bg-slate-100 px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-fuchsia-50">Chờ nhận từ Thợ may <span data-tab-count="da_may_xong" class="ml-1 opacity-75"></span></button>
      <button type="button" data-status-tab="dang_dong_goi" class="admin-order-tab rounded-xl bg-slate-100 px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-sky-50">Đang đóng gói <span data-tab-count="dang_dong_goi" class="ml-1 opacity-75"></span></button>
      <button type="button" data-status-tab="da_van_chuyen" class="admin-order-tab rounded-xl bg-slate-100 px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-cyan-50">Đã giao ĐVVC <span data-tab-count="da_van_chuyen" class="ml-1 opacity-75"></span></button>
      <button type="button" data-status-tab="dang_giao" class="admin-order-tab rounded-xl bg-slate-100 px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-violet-50">Đang giao khách <span data-tab-count="dang_giao" class="ml-1 opacity-75"></span></button>
      <button type="button" data-status-tab="cho_khach_xac_nhan" class="admin-order-tab rounded-xl bg-slate-100 px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-teal-50">ĐVVC đã giao · Chờ khách <span data-tab-count="cho_khach_xac_nhan" class="ml-1 opacity-75"></span></button>
      <button type="button" data-status-tab="khieu_nai" class="admin-order-tab rounded-xl bg-slate-100 px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-orange-50">Đang khiếu nại <span data-tab-count="khieu_nai" class="ml-1 opacity-75"></span></button>
    </div>

    <div id="adminOnlineOrders" class="space-y-3"><div class="rounded-xl bg-slate-50 p-6 text-center text-xs text-slate-500">Đang tải danh sách đơn hàng…</div></div>

    <!-- Lịch sử Đơn hàng Online (Đơn đã hoàn tất, đã hủy, đã hoàn tiền) -->
    <div id="lich-su-don-hang-online" class="mt-7 pt-6 border-t border-slate-200 space-y-3.5">
      <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
        <div>
          <div class="flex flex-wrap items-center gap-2">
            <h3 class="text-sm font-extrabold text-slate-900 flex items-center gap-2">
              <i class="fa-solid fa-clock-rotate-left text-emerald-600"></i>
              <span>Lịch sử Đơn hàng Online (Đã hoàn tất · Đã hủy · Đã hoàn tiền)</span>
            </h3>
            <span id="orderHistorySummaryBadge" class="rounded-full bg-slate-100 border border-slate-200 px-2.5 py-0.5 text-[11px] font-bold text-slate-700">0 đơn</span>
          </div>
          <p class="mt-0.5 text-[11px] text-slate-500">Mọi đơn hàng đã giao xong (lưu hóa đơn), đã hoàn tiền hoặc đã hủy tự động lưu tại đây để tra cứu nhanh theo nhiều tiêu chí.</p>
        </div>
        <span id="orderHistFilteredStats" class="text-[11px] font-bold text-indigo-700 bg-indigo-50 border border-indigo-200 rounded-lg px-3 py-1.5 whitespace-nowrap self-start sm:self-auto">Hiển thị: 0 đơn</span>
      </div>

      <!-- Bộ lọc đa tiêu chí cho Lịch sử Đơn hàng Online -->
      <div class="rounded-xl border border-slate-200 bg-slate-50/80 p-3 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-2 text-[11px]">
        <div class="lg:col-span-3">
          <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Tìm kiếm</label>
          <input type="search" id="orderHistSearch" placeholder="Mã đơn, HĐ, tên khách, SĐT, vận đơn..."
                 class="w-full rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-[11px] text-slate-700 focus:border-slate-900 focus:ring-0">
        </div>
        <div class="lg:col-span-2">
          <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Trạng thái</label>
          <select id="orderHistStatusFilter" class="w-full rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-[11px] font-semibold text-slate-700 focus:border-slate-900 focus:ring-0">
            <option value="all">Tất cả trạng thái</option>
            <option value="completed">Hoàn tất &amp; Đã lưu HĐ</option>
            <option value="da_huy">Đã hủy</option>
            <option value="da_hoan_tien">Đã hoàn tiền</option>
          </select>
        </div>
        <div class="lg:col-span-2">
          <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Loại đơn &amp; Thanh toán</label>
          <div class="grid grid-cols-2 gap-1.5">
            <select id="orderHistTypeFilter" class="w-full rounded-lg border border-slate-200 bg-white px-2 py-1.5 text-[11px] font-semibold text-slate-700 focus:border-slate-900 focus:ring-0">
              <option value="all">Mọi loại</option>
              <option value="mua_vai">Mua vải</option>
              <option value="dat_may">Đặt may</option>
            </select>
            <select id="orderHistPayFilter" class="w-full rounded-lg border border-slate-200 bg-white px-2 py-1.5 text-[11px] font-semibold text-slate-700 focus:border-slate-900 focus:ring-0">
              <option value="all">Mọi PTTT</option>
              <option value="vietqr">VietQR</option>
              <option value="cod">COD</option>
            </select>
          </div>
        </div>
        <div class="lg:col-span-2">
          <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Đơn vị vận chuyển</label>
          <select id="orderHistCarrierFilter" class="w-full rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-[11px] font-semibold text-slate-700 focus:border-slate-900 focus:ring-0">
            <option value="all">Tất cả ĐVVC</option>
            <option value="Giao Hàng Nhanh (GHN)">GHN</option>
            <option value="Giao Hàng Tiết Kiệm (GHTK)">GHTK</option>
            <option value="Viettel Post">Viettel Post</option>
            <option value="J&T Express">J&amp;T Express</option>
            <option value="__none__">Chưa gắn ĐVVC</option>
          </select>
        </div>
        <div class="lg:col-span-2">
          <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Khoảng ngày</label>
          <div class="grid grid-cols-2 gap-1.5">
            <input type="date" id="orderHistDateFrom" title="Từ ngày" class="w-full rounded-lg border border-slate-200 bg-white px-1.5 py-1.5 text-[10px] text-slate-700 focus:border-slate-900 focus:ring-0">
            <input type="date" id="orderHistDateTo" title="Đến ngày" class="w-full rounded-lg border border-slate-200 bg-white px-1.5 py-1.5 text-[10px] text-slate-700 focus:border-slate-900 focus:ring-0">
          </div>
        </div>
        <div class="lg:col-span-1 flex flex-col justify-end">
          <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Sắp xếp</label>
          <div class="flex items-center gap-1">
            <select id="orderHistSort" class="w-full rounded-lg border border-slate-200 bg-white px-1.5 py-1.5 text-[10px] font-semibold text-slate-700 focus:border-slate-900 focus:ring-0" title="Sắp xếp lịch sử">
              <option value="newest">Mới nhất</option>
              <option value="oldest">Cũ nhất</option>
              <option value="amount_desc">Tiền ↓</option>
              <option value="amount_asc">Tiền ↑</option>
            </select>
            <button type="button" id="orderHistResetBtn" title="Đặt lại tất cả bộ lọc"
                    class="shrink-0 rounded-lg border border-slate-200 bg-white hover:bg-slate-900 hover:text-white px-2 py-1.5 text-slate-600 transition">
              <i class="fa-solid fa-rotate-left"></i>
            </button>
          </div>
        </div>
      </div>

      <div class="overflow-x-auto max-h-[440px] overflow-y-auto rounded-xl border border-slate-200">
        <table class="w-full text-left text-xs">
          <thead class="sticky top-0 z-10 bg-slate-50 border-b border-slate-200 text-[10px] font-bold uppercase tracking-wider text-slate-500">
            <tr>
              <th class="p-3 pl-4 whitespace-nowrap">Mã Đơn / Hóa Đơn</th>
              <th class="p-3">Khách hàng</th>
              <th class="p-3">Sản phẩm &amp; Ghi chú</th>
              <th class="p-3 text-right whitespace-nowrap">Tổng tiền</th>
              <th class="p-3 text-center whitespace-nowrap">Trạng thái</th>
              <th class="p-3 whitespace-nowrap">Thời gian</th>
              <th class="p-3 pr-4 text-right whitespace-nowrap">Chứng từ</th>
            </tr>
          </thead>
          <tbody id="adminOnlineOrderHistoryBody" class="divide-y divide-slate-100 bg-white text-[11px]">
            <tr><td colspan="7" class="p-6 text-center text-slate-400">Chưa có đơn hàng nào trong lịch sử.</td></tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Modal 1: Admin bàn giao kiện hàng cho ĐVVC & tạo Mã vận đơn -->
    <div id="handoverCarrierModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/60 backdrop-blur-sm p-4">
      <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl border border-slate-200 space-y-4">
        <div class="flex items-start justify-between gap-3">
          <div>
            <span class="inline-flex items-center gap-1.5 rounded-full bg-cyan-50 border border-cyan-200 px-2.5 py-0.5 text-[10px] font-extrabold text-cyan-800 uppercase">
              <i class="fa-solid fa-dolly"></i> Bàn giao Đơn vị Vận chuyển
            </span>
            <h3 class="text-base font-extrabold text-slate-900 mt-1">Bàn giao đơn <span id="handoverOrderCodeLabel" class="font-mono text-indigo-600"></span></h3>
            <p class="text-[11px] text-slate-500 mt-0.5">Sau bước này, trạng thái giao hàng sẽ được <strong>ĐVVC tự động đẩy về qua Webhook</strong> và hiển thị hành trình cho cả Shop lẫn Khách hàng.</p>
          </div>
          <button type="button" id="closeHandoverModalBtn" class="w-8 h-8 rounded-lg hover:bg-slate-100 text-slate-400 hover:text-slate-700 flex items-center justify-center"><i class="fa-solid fa-xmark"></i></button>
        </div>

        <form id="handoverCarrierForm" class="space-y-3.5 text-xs">
          <input type="hidden" id="handoverOrderCodeInput" value="">
          <div>
            <label class="block font-bold text-slate-700 mb-1">Chọn Đơn vị Vận chuyển (ĐVVC)</label>
            <select id="handoverCarrierSelect" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-800 focus:border-slate-900 focus:ring-0">
              <option value="Giao Hàng Tiết Kiệm (GHTK)">Giao Hàng Tiết Kiệm (GHTK) — Cước -8%</option>
              <option value="J&T Express">J&amp;T Express — Cước -5%</option>
              <option value="Giao Hàng Nhanh (GHN)" selected>Giao Hàng Nhanh (GHN) — Cước chuẩn 100%</option>
              <option value="Viettel Post">Viettel Post — Cước +5% (Toàn quốc)</option>
            </select>
          </div>
          <div id="handoverFeePreview" class="rounded-xl border border-cyan-200 bg-cyan-50/50 p-3 space-y-1 text-[11px] text-slate-700">
            <div class="flex justify-between"><span>Phí ship khách đã trả:</span><strong id="hoCustomerShip" class="text-slate-900">0₫</strong></div>
            <div class="flex justify-between"><span>Cước ĐVVC dự kiến:</span><strong id="hoCarrierFee" class="text-cyan-800">0₫</strong></div>
            <div class="flex justify-between pt-1 border-t border-cyan-200/70"><span>Chênh lệch / Shop trợ giá:</span><strong id="hoShopDiff" class="text-slate-900">0₫</strong></div>
          </div>
          <div>
            <label class="block font-bold text-slate-700 mb-1">Mã vận đơn (Để trống để hệ thống tự sinh)</label>
            <input type="text" id="handoverTrackingInput" placeholder="VD: GHN261211AUR..." class="w-full uppercase font-mono rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs text-slate-800 focus:border-slate-900 focus:ring-0">
          </div>
          <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
            <button type="button" id="cancelHandoverModalBtn" class="px-4 py-2 rounded-xl border border-slate-200 text-slate-700 font-bold hover:bg-slate-50">Hủy</button>
            <button type="submit" id="submitHandoverBtn" class="px-4 py-2 rounded-xl bg-cyan-700 hover:bg-cyan-800 text-white font-extrabold shadow-sm flex items-center gap-1.5">
              <i class="fa-solid fa-check"></i> Xác nhận bàn giao &amp; Cấp mã vận đơn
            </button>
          </div>
        </form>
      </div>
    </div>

    <!-- Modal 2: Cổng Mô Phỏng Webhook từ Hệ Thống ĐVVC (Demo luồng ĐVVC đẩy trạng thái) -->
    <div id="podDeliveryModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/60 backdrop-blur-sm p-4">
      <div class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl border border-slate-200 space-y-4">
        <div class="flex items-start justify-between gap-3">
          <div>
            <span class="inline-flex items-center gap-1.5 rounded-full bg-indigo-50 border border-indigo-200 px-2.5 py-0.5 text-[10px] font-extrabold text-indigo-700 uppercase">
              <i class="fa-solid fa-satellite-dish"></i> Mô phỏng Webhook ĐVVC (POST /api/van-chuyen/webhook)
            </span>
            <h3 class="text-base font-extrabold text-slate-900 mt-1">Đẩy sự kiện vận đơn <span id="podOrderCodeLabel" class="font-mono text-indigo-600"></span></h3>
            <p class="text-[11px] text-slate-500 mt-0.5">Trong thực tế, GHN/GHTK sẽ tự gọi Webhook này khi bưu tá quét mã. Dùng khung này để mô phỏng hành trình ĐVVC khi demo đồ án.</p>
          </div>
          <button type="button" id="closePodModalBtn" class="w-8 h-8 rounded-lg hover:bg-slate-100 text-slate-400 hover:text-slate-700 flex items-center justify-center"><i class="fa-solid fa-xmark"></i></button>
        </div>

        <form id="podDeliveryForm" class="space-y-3.5 text-xs">
          <input type="hidden" id="podOrderCodeInput" name="maDon" value="">
          <div>
            <label class="block font-bold text-slate-700 mb-1">Mốc sự kiện từ ĐVVC / Shipper</label>
            <select id="podEventSelect" name="event" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs font-bold text-slate-800 focus:border-slate-900 focus:ring-0">
              <option value="picked_up">1. Bưu tá đã lấy hàng khỏi kho Tiệm Vải Online (picked_up)</option>
              <option value="in_transit">2. Kiện hàng đang trung chuyển tại kho vùng (in_transit)</option>
              <option value="out_for_delivery">3. Shipper đang trên đường giao khách (out_for_delivery)</option>
              <option value="delivered">4. Shipper đã giao thành công kèm ảnh POD (delivered)</option>
            </select>
          </div>
          <div>
            <label class="block font-bold text-slate-700 mb-1">Vị trí / Bưu cục quét mã</label>
            <input type="text" id="podLocationInput" name="location" value="Bưu cục TP. Thủ Đức, TP.HCM" placeholder="VD: Kho phân loại Bình Dương..." class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs text-slate-800 focus:border-slate-900 focus:ring-0">
          </div>
          <div>
            <label class="block font-bold text-slate-700 mb-1">Ghi chú từ Bưu tá / Shipper</label>
            <input type="text" id="podNoteInput" name="note" value="" placeholder="Để trống sẽ tự điền mô tả chuẩn theo mốc sự kiện..." class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs text-slate-800 focus:border-slate-900 focus:ring-0">
          </div>
          <div id="podPhotoUploadGroup" class="hidden">
            <label class="block font-bold text-slate-700 mb-1.5">Ảnh chụp giao hàng của Shipper (POD - JPG/PNG/WEBP)</label>
            <div class="flex items-center gap-3 p-3 rounded-xl border border-dashed border-teal-300 bg-teal-50/40">
              <img id="podPreviewImg" src="/hinhanh/fabric-cotton-beige.jpg" alt="Xem trước POD" class="w-16 h-16 rounded-xl object-cover border border-teal-200 bg-white shrink-0">
              <div class="min-w-0 flex-1 space-y-1">
                <input type="file" id="podPhotoInput" name="proof_photo" accept="image/*" class="block w-full text-[11px] text-slate-600 file:mr-2 file:py-1 file:px-2.5 file:rounded-lg file:border-0 file:text-[11px] file:font-bold file:bg-slate-900 file:text-white hover:file:bg-indigo-600 cursor-pointer">
                <p class="text-[10px] text-slate-500">Khi gửi sự kiện <strong>delivered</strong>, đơn chuyển sang <strong>Chờ khách xác nhận</strong> (tự chốt sau 3 ngày kiểu Shopee).</p>
              </div>
            </div>
          </div>

          <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
            <button type="button" id="cancelPodModalBtn" class="px-4 py-2 rounded-xl border border-slate-200 text-slate-700 font-bold hover:bg-slate-50">Đóng</button>
            <button type="submit" id="submitPodBtn" class="px-4 py-2 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-extrabold shadow-sm flex items-center gap-1.5">
              <i class="fa-solid fa-paper-plane"></i> Gửi Webhook ĐVVC
            </button>
          </div>
        </form>
      </div>
    </div>
  </section>

  <!-- ========================================================================= -->
  <!-- SECTION: QUẢN LÝ KHIẾU NẠI / TRẢ HÀNG - HOÀN TIỀN - ĐỔI VẢI LỖI          -->
  <!-- ========================================================================= -->
  <section id="khieu-nai-tra-hang" data-admin-page="khieu-nai-tra-hang" class="rounded-2xl border border-orange-200/80 bg-white p-5 shadow-sm sm:p-6 space-y-4 <?= $activeAdminPage === 'khieu-nai-tra-hang' ? '' : 'hidden' ?>">
    <div class="flex flex-col gap-3 border-b border-slate-100 pb-4 lg:flex-row lg:items-center lg:justify-between">
      <div>
        <div class="flex flex-wrap items-center gap-2">
          <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-orange-50 border border-orange-200 text-[10px] font-extrabold uppercase tracking-wider text-orange-700">
            <i class="fa-solid fa-rotate-left"></i> Hậu mãi · Hủy đơn &amp; Hoàn tiền
          </span>
          <span id="adminReturnPendingBadge" class="px-2.5 py-0.5 rounded-full text-[11px] font-extrabold bg-orange-600 text-white">0 yêu cầu chờ duyệt</span>
        </div>
        <h2 class="mt-1.5 text-lg font-extrabold text-slate-900">Quản lý Hủy đơn, Khiếu nại / Trả hàng &amp; Hoàn tiền</h2>
        <p class="mt-0.5 text-xs text-slate-500">Theo dõi toàn bộ <strong>Đơn hàng đã hủy (COD &amp; VietQR)</strong>, kiểm tra ảnh bằng chứng lỗi vải, quét <strong>VietQR hoàn tiền</strong> (hoặc cấp Voucher <strong>REFUNDxxxx</strong>) và đối soát <strong>Sổ lịch sử hoàn tiền</strong>.</p>
      </div>
      <div class="flex items-center gap-2 shrink-0">
        <button id="refreshReturnRequests" type="button" class="inline-flex items-center gap-1.5 rounded-xl bg-slate-900 hover:bg-orange-600 px-4 py-2.5 text-xs font-bold text-white transition shadow-sm">
          <i class="fa-solid fa-rotate"></i>Làm mới
        </button>
      </div>
    </div>

    <!-- 4 Thẻ KPI Hoàn tiền thời gian thực -->
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3" id="adminRefundKpis">
      <div class="rounded-xl border border-emerald-200 bg-emerald-50/50 p-3.5">
        <div class="text-[10px] font-extrabold uppercase tracking-wider text-emerald-700">Tổng đã hoàn tiền</div>
        <div id="kpiRefundTotalAmt" class="mt-1 text-lg font-extrabold text-slate-900">0₫</div>
        <div id="kpiRefundTotalCnt" class="text-[11px] text-emerald-700 font-semibold mt-0.5">0 giao dịch hoàn tất</div>
      </div>
      <div class="rounded-xl border border-indigo-200 bg-indigo-50/50 p-3.5">
        <div class="text-[10px] font-extrabold uppercase tracking-wider text-indigo-700">Hoàn CK Ngân hàng (VietQR)</div>
        <div id="kpiRefundBankAmt" class="mt-1 text-lg font-extrabold text-indigo-700">0₫</div>
        <div id="kpiRefundBankCnt" class="text-[11px] text-slate-500 mt-0.5">0 giao dịch chuyển khoản</div>
      </div>
      <div class="rounded-xl border border-amber-200 bg-amber-50/50 p-3.5">
        <div class="text-[10px] font-extrabold uppercase tracking-wider text-amber-800">Hoàn bằng Voucher (REFUND)</div>
        <div id="kpiRefundVoucherAmt" class="mt-1 text-lg font-extrabold text-amber-800">0₫</div>
        <div id="kpiRefundVoucherCnt" class="text-[11px] text-slate-500 mt-0.5">0 mã voucher đã phát hành</div>
      </div>
      <div class="rounded-xl border border-orange-200 bg-orange-50/60 p-3.5">
        <div class="text-[10px] font-extrabold uppercase tracking-wider text-orange-700">Hoàn tiền đang chờ duyệt</div>
        <div id="kpiRefundPendingAmt" class="mt-1 text-lg font-extrabold text-orange-700">0₫</div>
        <div id="kpiRefundPendingCnt" class="text-[11px] text-slate-600 mt-0.5">0 yêu cầu chờ xử lý</div>
      </div>
    </div>

    <!-- Thanh bộ lọc chi tiết (Tìm kiếm · Nguồn · Hình thức · Khoảng ngày) -->
    <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-3.5 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-2.5 text-xs">
      <div class="lg:col-span-3 relative">
        <input id="returnFilterSearch" type="search" placeholder="Tìm mã đơn #AUR, #YC-, tên, SĐT, mã REFUND..."
               class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-800 focus:border-slate-900 focus:ring-0">
      </div>
      <div class="lg:col-span-2">
        <select id="returnFilterSource" class="w-full rounded-lg border border-slate-200 bg-white px-2.5 py-2 text-xs text-slate-700 focus:border-slate-900 focus:ring-0">
          <option value="all">Tất cả nguồn YC</option>
          <option value="cancel_vietqr">Hủy đơn VietQR</option>
          <option value="return_refund">Trả hàng lỗi (Hoàn tiền)</option>
          <option value="exchange">Đổi vải lỗi</option>
        </select>
      </div>
      <div class="lg:col-span-2">
        <select id="returnFilterMethod" class="w-full rounded-lg border border-slate-200 bg-white px-2.5 py-2 text-xs text-slate-700 focus:border-slate-900 focus:ring-0">
          <option value="all">Mọi hình thức hoàn</option>
          <option value="ngan_hang">Chuyển khoản VietQR</option>
          <option value="voucher">Voucher REFUND</option>
          <option value="doi_vai">Đổi khúc vải mới</option>
        </select>
      </div>
      <div class="lg:col-span-2">
        <input id="returnFilterFrom" type="date" title="Từ ngày" class="w-full rounded-lg border border-slate-200 bg-white px-2.5 py-2 text-xs text-slate-700 focus:border-slate-900 focus:ring-0">
      </div>
      <div class="lg:col-span-2">
        <input id="returnFilterTo" type="date" title="Đến ngày" class="w-full rounded-lg border border-slate-200 bg-white px-2.5 py-2 text-xs text-slate-700 focus:border-slate-900 focus:ring-0">
      </div>
      <div class="lg:col-span-1 flex">
        <button id="resetReturnFilters" type="button" title="Xóa bộ lọc"
                class="w-full rounded-lg border border-slate-200 bg-white hover:bg-slate-100 text-slate-600 font-bold py-2 px-2.5 transition">
          <i class="fa-solid fa-rotate-left"></i>
        </button>
      </div>
    </div>

    <div id="adminReturnTabs" class="flex flex-wrap gap-1.5">
      <button type="button" data-return-tab="cho_duyet" class="admin-return-tab rounded-xl bg-slate-900 px-3 py-2 text-xs font-bold text-white">Chờ duyệt <span data-return-count="cho_duyet" class="ml-1 opacity-75"></span></button>
      <button type="button" data-return-tab="da_hoan_tien" class="admin-return-tab rounded-xl bg-slate-100 px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-emerald-50">Đã hoàn tiền <span data-return-count="da_hoan_tien" class="ml-1 opacity-75"></span></button>
      <button type="button" data-return-tab="da_doi_vai" class="admin-return-tab rounded-xl bg-slate-100 px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-indigo-50">Đã đổi vải <span data-return-count="da_doi_vai" class="ml-1 opacity-75"></span></button>
      <button type="button" data-return-tab="tu_choi" class="admin-return-tab rounded-xl bg-slate-100 px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-rose-50">Đã từ chối <span data-return-count="tu_choi" class="ml-1 opacity-75"></span></button>
      <button type="button" data-return-tab="all" class="admin-return-tab rounded-xl bg-slate-100 px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-200">Tất cả <span data-return-count="all" class="ml-1 opacity-75"></span></button>
    </div>

    <div id="adminReturnRequestsList" class="space-y-3">
      <div class="rounded-xl bg-slate-50 p-6 text-center text-xs text-slate-500">Đang tải danh sách yêu cầu khiếu nại…</div>
    </div>

    <!-- Bảng Quản lý Toàn Bộ Đơn Hàng Đã Hủy (COD & VietQR) -->
    <div id="quan-ly-don-huy" class="pt-4 border-t border-slate-200 space-y-3">
      <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
        <div>
          <h3 class="text-sm font-extrabold text-slate-900 flex items-center gap-2">
            <i class="fa-solid fa-ban text-rose-600"></i>
            <span>Quản lý Đơn hàng đã hủy (COD &amp; VietQR)</span>
          </h3>
          <p class="text-[11px] text-slate-500">Tổng hợp mọi đơn khách đã hủy (kèm lý do hủy, trạng thái hoàn kho vải, hoàn lượt Voucher và tiến độ hoàn tiền VietQR). Dùng chung thanh tìm kiếm &amp; lọc ngày phía trên.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
          <select id="cancelledFilterType" class="rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-[11px] font-semibold text-slate-700 focus:border-slate-900 focus:ring-0">
            <option value="all">Tất cả đơn hủy</option>
            <option value="no_refund">COD / Chưa thanh toán</option>
            <option value="pending_refund">VietQR · Chờ hoàn tiền</option>
            <option value="refunded">VietQR · Đã hoàn tiền</option>
          </select>
          <span id="cancelledOrdersBadge" class="rounded-full bg-rose-50 border border-rose-200 px-3 py-1 text-[11px] font-extrabold text-rose-700">0 đơn hủy</span>
        </div>
      </div>
      <div class="overflow-x-auto max-h-[380px] overflow-y-auto rounded-xl border border-slate-200">
        <table class="w-full text-left text-xs">
          <thead class="sticky top-0 z-10 bg-slate-50 border-b border-slate-200 text-[10px] font-bold uppercase tracking-wider text-slate-500">
            <tr>
              <th class="p-3 pl-4">Mã Đơn &amp; Loại</th>
              <th class="p-3">Khách hàng</th>
              <th class="p-3">Sản phẩm &amp; Lý do hủy</th>
              <th class="p-3 text-right whitespace-nowrap">Giá trị đơn</th>
              <th class="p-3 text-center whitespace-nowrap">Hoàn kho / Voucher</th>
              <th class="p-3 text-center whitespace-nowrap">Hoàn tiền</th>
              <th class="p-3 pr-4 whitespace-nowrap">Thời gian hủy</th>
            </tr>
          </thead>
          <tbody id="adminCancelledOrdersBody" class="divide-y divide-slate-100 bg-white text-[11px]">
            <tr><td colspan="7" class="p-6 text-center text-slate-400">Đang tải danh sách đơn hàng đã hủy…</td></tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Sổ Lịch Sử Hoàn Tiền Chi Tiết (Đối soát toàn bộ các giao dịch đã hoàn tiền khớp bộ lọc) -->
    <div id="lich-su-hoan-tien" class="pt-4 border-t border-slate-200 space-y-3">
      <div class="flex flex-wrap items-center justify-between gap-2">
        <div>
          <h3 class="text-sm font-extrabold text-slate-900 flex items-center gap-2">
            <i class="fa-solid fa-clock-rotate-left text-emerald-600"></i>
            <span>Sổ Lịch Sử Hoàn Tiền Đã Xử Lý</span>
          </h3>
          <p class="text-[11px] text-slate-500">Lưu vĩnh viễn mọi giao dịch hoàn tiền (Hủy đơn VietQR &amp; Trả hàng lỗi) khớp bộ lọc phía trên và tự động đồng bộ sang Thống kê Tài chính.</p>
        </div>
        <span id="refundLedgerSummaryBadge" class="rounded-full bg-emerald-50 border border-emerald-200 px-3 py-1 text-[11px] font-extrabold text-emerald-800">0 giao dịch · 0₫</span>
      </div>
      <div class="overflow-x-auto max-h-[380px] overflow-y-auto rounded-xl border border-slate-200">
        <table class="w-full text-left text-xs">
          <thead class="sticky top-0 z-10 bg-slate-50 border-b border-slate-200 text-[10px] font-bold uppercase tracking-wider text-slate-500">
            <tr>
              <th class="p-3 pl-4">Mã YC / Đơn</th>
              <th class="p-3">Khách hàng</th>
              <th class="p-3">Nguồn hoàn tiền</th>
              <th class="p-3">Hình thức &amp; Tham chiếu</th>
              <th class="p-3 text-right whitespace-nowrap">Số tiền hoàn</th>
              <th class="p-3 text-center whitespace-nowrap">Kho vải</th>
              <th class="p-3 pr-4 whitespace-nowrap">Thời gian xử lý</th>
            </tr>
          </thead>
          <tbody id="adminRefundLedgerBody" class="divide-y divide-slate-100 bg-white text-[11px]">
            <tr><td colspan="7" class="p-6 text-center text-slate-400">Đang tải sổ lịch sử hoàn tiền…</td></tr>
          </tbody>
        </table>
      </div>
    </div>
  </section>

  <!-- ========================================================================= -->
  <!-- SECTION 1C: ĐIỀU HÀNH ĐỐI SOÁT & THANH TOÁN CÔNG NỢ ĐVVC                 -->
  <!-- ========================================================================= -->
  <section id="quan-ly-dvvc" data-admin-page="quan-ly-dvvc" class="rounded-2xl border border-cyan-200/80 bg-white p-5 shadow-sm sm:p-6 space-y-5 <?= $activeAdminPage === 'quan-ly-dvvc' ? '' : 'hidden' ?>">
    <div class="flex flex-col gap-3 border-b border-slate-100 pb-4 lg:flex-row lg:items-center lg:justify-between">
      <div>
        <div class="flex flex-wrap items-center gap-2">
          <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-cyan-50 border border-cyan-200 text-[10px] font-extrabold uppercase tracking-wider text-cyan-800">
            <i class="fa-solid fa-truck-fast"></i> Điều hành Vận chuyển &amp; Công nợ
          </span>
          <span id="dvvcSummaryBadge" class="px-2.5 py-0.5 rounded-full text-[11px] font-extrabold bg-slate-900 text-cyan-300">Đang tải…</span>
        </div>
        <h2 class="mt-1.5 text-lg font-extrabold text-slate-900">Quản lý Đối soát &amp; Thanh toán Công nợ ĐVVC</h2>
        <p class="mt-0.5 text-xs text-slate-500">Tự động cộng cả <strong>cước chiều đi</strong> lẫn <strong>cước hoàn / đổi trả Shop chịu</strong> (đơn trả hàng lỗi = 100% đi + 50% hoàn; đơn đổi vải = +1 chiều gửi bù), tự cấn trừ <code>COD thu hộ − Tổng cước</code> và hỗ trợ <strong>gom trả nợ / chốt công nợ tất cả ĐVVC chỉ trong 1 lượt</strong> với 1 mã VietQR gộp duy nhất.</p>
      </div>
      <div class="flex flex-wrap items-center gap-2 shrink-0">
        <button id="settleBatchDvvcBtn" type="button" disabled class="inline-flex items-center gap-1.5 rounded-xl bg-slate-200 px-4 py-2.5 text-xs font-extrabold text-slate-500 transition shadow-sm disabled:cursor-not-allowed">
          <i class="fa-solid fa-layer-group"></i><span>Gom chốt tất cả ĐVVC (1 lượt)</span>
        </button>
        <button id="refreshDvvcReconciliation" type="button" class="inline-flex items-center gap-1.5 rounded-xl bg-slate-900 hover:bg-cyan-700 px-4 py-2.5 text-xs font-bold text-white transition shadow-sm">
          <i class="fa-solid fa-rotate"></i>Làm mới
        </button>
      </div>
    </div>

    <!-- 4 Thẻ KPI Công nợ ĐVVC chưa chốt -->
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3">
      <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4">
        <div class="text-[10px] font-extrabold uppercase tracking-wider text-slate-500">COD ĐVVC Giữ Hộ (Chưa chốt)</div>
        <div id="dvvcKpiCod" class="mt-1 text-xl font-extrabold text-slate-900">0₫</div>
        <div class="text-[11px] text-slate-500 mt-0.5">Tiền hàng COD shipper đã thu khách</div>
      </div>
      <div class="rounded-xl border border-cyan-200 bg-cyan-50/50 p-4">
        <div class="text-[10px] font-extrabold uppercase tracking-wider text-cyan-800">Tổng Cước ĐVVC Chưa Chốt</div>
        <div id="dvvcKpiTotalFee" class="mt-1 text-xl font-extrabold text-cyan-900">0₫</div>
        <div id="dvvcKpiFeeSplit" class="text-[11px] text-slate-600 mt-0.5">Chiều đi: 0₫ · Hoàn/đổi trả: 0₫</div>
      </div>
      <div id="dvvcKpiNetCard" class="rounded-xl border border-rose-200 bg-rose-50/50 p-4">
        <div class="text-[10px] font-extrabold uppercase tracking-wider text-rose-700">Công Nợ Ròng Chưa Chốt</div>
        <div id="dvvcKpiNet" class="mt-1 text-xl font-extrabold text-rose-700">0₫</div>
        <div id="dvvcKpiNetSub" class="text-[11px] text-slate-600 mt-0.5">COD thu hộ − Tổng cước ĐVVC</div>
      </div>
      <div class="rounded-xl border border-emerald-200 bg-emerald-50/50 p-4">
        <div class="text-[10px] font-extrabold uppercase tracking-wider text-emerald-800">Đã Chốt Đối Soát / Trả Nợ</div>
        <div id="dvvcKpiSettledCnt" class="mt-1 text-xl font-extrabold text-emerald-700">0 kỳ</div>
        <div id="dvvcKpiSettledSub" class="text-[11px] text-slate-600 mt-0.5">Đã trả ĐVVC: 0₫ · Đã nhận COD: 0₫</div>
      </div>
    </div>

    <!-- Bảng Công nợ Chưa Chốt từng Hãng ĐVVC -->
    <div class="space-y-2.5">
      <div class="flex flex-wrap items-center justify-between gap-2">
        <h3 class="text-sm font-extrabold text-slate-900 flex items-center gap-2">
          <i class="fa-solid fa-file-invoice-dollar text-cyan-700"></i>
          <span>Bảng kê Công nợ theo từng Hãng ĐVVC (Tự động gom trả 1 lượt)</span>
        </h3>
        <span class="text-[11px] text-slate-500">Khi bấm thanh toán 1 lượt, hệ thống tự lưu lịch sử đối soát riêng cho từng ĐVVC · Đơn hủy trước bàn giao = 0₫ cước</span>
      </div>
      <div class="overflow-x-auto rounded-xl border border-slate-200">
        <table class="w-full text-left text-xs">
          <thead class="bg-slate-50 border-b border-slate-200 text-[10px] font-bold uppercase tracking-wider text-slate-500">
            <tr>
              <th class="p-3 pl-4">Hãng ĐVVC &amp; TK Thanh Toán</th>
              <th class="p-3 text-center whitespace-nowrap">Giao Xong / Hoàn Trả / Đang Giao</th>
              <th class="p-3 text-right whitespace-nowrap">COD Thu Hộ</th>
              <th class="p-3 text-right whitespace-nowrap">Cước Chiều Đi</th>
              <th class="p-3 text-right whitespace-nowrap">Cước Hoàn / Đổi Trả</th>
              <th class="p-3 text-right whitespace-nowrap">Tổng Cước ĐVVC</th>
              <th class="p-3 text-right whitespace-nowrap">Công Nợ Ròng</th>
              <th class="p-3 pr-4 text-right whitespace-nowrap">Chi Tiết</th>
            </tr>
          </thead>
          <tbody id="dvvcUnsettledTableBody" class="divide-y divide-slate-100 bg-white text-[11px]">
            <tr><td colspan="8" class="p-6 text-center text-slate-400">Đang tải công nợ ĐVVC…</td></tr>
          </tbody>
          <tfoot id="dvvcSelectedFoot" class="hidden bg-cyan-50/70 border-t-2 border-cyan-200 text-[11px] font-extrabold text-slate-900"></tfoot>
        </table>
      </div>
    </div>

    <!-- Lịch sử các kỳ Đối soát & Trả nợ ĐVVC -->
    <div id="lich-su-doi-soat-dvvc" class="pt-4 border-t border-slate-200 space-y-3">
      <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
        <div>
          <h3 class="text-sm font-extrabold text-slate-900 flex items-center gap-2">
            <i class="fa-solid fa-clock-rotate-left text-emerald-600"></i>
            <span>Lịch sử các Kỳ Đối soát &amp; Trả nợ ĐVVC</span>
          </h3>
          <p class="text-[11px] text-slate-500">Lưu vĩnh viễn mọi đợt thanh toán nợ cước hoặc nhận tiền COD đối soát với từng hãng vận chuyển.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
          <select id="dvvcHistCarrierFilter" class="rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-[11px] font-semibold text-slate-700 focus:border-slate-900 focus:ring-0">
            <option value="all">Tất cả hãng ĐVVC</option>
            <option value="Giao Hàng Nhanh (GHN)">Giao Hàng Nhanh (GHN)</option>
            <option value="Giao Hàng Tiết Kiệm (GHTK)">Giao Hàng Tiết Kiệm (GHTK)</option>
            <option value="Viettel Post">Viettel Post</option>
            <option value="J&T Express">J&amp;T Express</option>
          </select>
          <select id="dvvcHistDirFilter" class="rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-[11px] font-semibold text-slate-700 focus:border-slate-900 focus:ring-0">
            <option value="all">Mọi chiều thanh toán</option>
            <option value="shop_tra_dvvc">Shop trả nợ cước ĐVVC</option>
            <option value="dvvc_tra_shop">ĐVVC chuyển COD về Shop</option>
          </select>
        </div>
      </div>
      <div class="overflow-x-auto max-h-[380px] overflow-y-auto rounded-xl border border-slate-200">
        <table class="w-full text-left text-xs">
          <thead class="sticky top-0 z-10 bg-slate-50 border-b border-slate-200 text-[10px] font-bold uppercase tracking-wider text-slate-500">
            <tr>
              <th class="p-3 pl-4">Mã Kỳ / GD</th>
              <th class="p-3">Hãng ĐVVC</th>
              <th class="p-3 text-center whitespace-nowrap">Đơn Giao / Hoàn</th>
              <th class="p-3 text-right whitespace-nowrap">COD Thu Hộ</th>
              <th class="p-3 text-right whitespace-nowrap">Cước Đi + Hoàn</th>
              <th class="p-3 text-right whitespace-nowrap">Số Tiền Chốt</th>
              <th class="p-3 pr-4">Ghi Chú &amp; Thời Gian</th>
            </tr>
          </thead>
          <tbody id="dvvcHistoryTableBody" class="divide-y divide-slate-100 bg-white text-[11px]">
            <tr><td colspan="7" class="p-6 text-center text-slate-400">Chưa có kỳ đối soát ĐVVC nào.</td></tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Modal Thanh toán Công nợ / Chốt kỳ Đối soát ĐVVC (có mã VietQR khi Shop nợ cước) -->
    <div id="settleCarrierModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/60 backdrop-blur-sm p-4">
      <div class="w-full max-w-lg max-h-[92vh] overflow-y-auto rounded-2xl bg-white p-6 shadow-2xl border border-slate-200 space-y-4">
        <div class="flex items-start justify-between gap-3 border-b border-slate-100 pb-3">
          <div>
            <span id="settleModalPill" class="inline-flex items-center gap-1.5 rounded-full bg-rose-50 border border-rose-200 px-2.5 py-0.5 text-[10px] font-extrabold text-rose-700 uppercase"></span>
            <h3 id="settleModalTitle" class="text-base font-extrabold text-slate-900 mt-1">Chốt kỳ Đối soát ĐVVC</h3>
          </div>
          <button type="button" id="closeSettleModalBtn" class="w-8 h-8 rounded-lg hover:bg-slate-100 text-slate-400 hover:text-slate-700 flex items-center justify-center"><i class="fa-solid fa-xmark"></i></button>
        </div>

        <div id="settleModalSummary" class="rounded-xl border border-slate-200 bg-slate-50 p-3.5 text-xs space-y-1.5"></div>

        <div id="settleModalQrWrap" class="hidden rounded-2xl border border-emerald-200 bg-emerald-50/50 p-4 text-center space-y-2">
          <div class="text-[11px] font-extrabold uppercase tracking-wider text-emerald-800">
            <i class="fa-solid fa-qrcode mr-1"></i>Quét VietQR Thanh Toán Nợ Cước ĐVVC
          </div>
          <img id="settleModalQrImg" src="" alt="VietQR trả nợ ĐVVC" class="w-48 h-48 mx-auto rounded-xl bg-white p-2 border border-emerald-200 object-contain">
          <div id="settleModalBankInfo" class="text-[11px] text-slate-700 bg-white/90 rounded-xl p-2.5 border border-emerald-100 text-left space-y-0.5"></div>
        </div>

        <form id="settleCarrierForm" class="space-y-3 text-xs">
          <input type="hidden" id="settleCarrierNameInput" value="">
          <div>
            <label class="block font-bold text-slate-700 mb-1">Mã giao dịch / Chứng từ đối soát (Để trống sẽ tự sinh)</label>
            <input type="text" id="settleTxRefInput" placeholder="VD: FT261220... hoặc để trống" class="w-full font-mono uppercase rounded-xl border border-slate-200 px-3 py-2 text-xs focus:border-slate-900 focus:ring-0">
          </div>
          <div>
            <label class="block font-bold text-slate-700 mb-1">Ghi chú đối soát</label>
            <textarea id="settleNoteInput" rows="2" placeholder="Ghi chú kỳ đối soát / thanh toán cước..." class="w-full rounded-xl border border-slate-200 px-3 py-2 text-xs focus:border-slate-900 focus:ring-0"></textarea>
          </div>
          <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-100">
            <button type="button" id="cancelSettleModalBtn" class="px-4 py-2 rounded-xl border border-slate-200 text-slate-700 font-bold hover:bg-slate-50">Đóng</button>
            <button type="submit" id="submitSettleCarrierBtn" class="px-4 py-2 rounded-xl bg-slate-900 hover:bg-emerald-700 text-white font-extrabold shadow-sm inline-flex items-center gap-1.5">
              <i class="fa-solid fa-check"></i> Xác nhận chốt kỳ
            </button>
          </div>
        </form>
      </div>
    </div>

    <!-- Modal Xem Chi tiết các đơn chưa chốt của 1 hãng ĐVVC -->
    <div id="dvvcOrdersModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/60 backdrop-blur-sm p-4">
      <div class="w-full max-w-3xl max-h-[85vh] overflow-y-auto rounded-2xl bg-white p-6 shadow-2xl border border-slate-200 space-y-4">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
          <h3 id="dvvcOrdersModalTitle" class="text-base font-extrabold text-slate-900">Chi tiết đơn chưa chốt kỳ</h3>
          <button type="button" id="closeDvvcOrdersModalBtn" class="w-8 h-8 rounded-lg hover:bg-slate-100 text-slate-400 hover:text-slate-700 flex items-center justify-center"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <div class="overflow-x-auto rounded-xl border border-slate-200">
          <table class="w-full text-left text-[11px]">
            <thead class="bg-slate-50 border-b border-slate-200 text-[10px] font-bold uppercase text-slate-500">
              <tr>
                <th class="p-2.5 pl-3">Mã Đơn</th>
                <th class="p-2.5">Khách hàng</th>
                <th class="p-2.5">Trạng thái</th>
                <th class="p-2.5 text-right">COD Thu Hộ</th>
                <th class="p-2.5 text-right">Cước Đi</th>
                <th class="p-2.5 text-right">Cước Hoàn/Đổi</th>
                <th class="p-2.5 pr-3 text-right">Tổng Cước</th>
              </tr>
            </thead>
            <tbody id="dvvcOrdersModalBody" class="divide-y divide-slate-100 bg-white"></tbody>
          </table>
        </div>
      </div>
    </div>
  </section>
  <!-- ========================================================================= -->
  <!-- SECTION A: 1. BÁO CÁO DOANH THU & QUẢN LÝ ĐƠN HÀNG ĐÃ HOÀN TẤT           -->
  <!-- ========================================================================= -->
  <div id="dong-bo-odoo"></div>
  <section class="rounded-xl bg-white border border-slate-200 p-5 sm:p-6 shadow-sm space-y-5 <?= $activeAdminPage === 'bao-cao-doanh-thu' ? '' : 'hidden' ?>"
    data-admin-page="bao-cao-doanh-thu" data-purpose="revenue-report-core" id="bao-cao-doanh-thu">

    <!-- Header & Nút Xuất Báo Cáo -->
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 border-b border-slate-100 pb-4">
      <div class="space-y-1.5 max-w-2xl">
        <div class="flex items-center space-x-2">
          <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200 uppercase tracking-wide">
            <i class="fa-solid fa-chart-column mr-1"></i> Thống kê &amp; Đối soát
          </span>
          <h2 class="text-lg font-bold text-slate-900 tracking-tight">1. Báo cáo Doanh thu &amp; Đơn hàng đã hoàn tất</h2>
        </div>
        <p class="text-xs text-slate-500 leading-relaxed">
          Theo dõi toàn bộ đơn hàng đã giao thành công (cả <strong>Mua vải</strong> và <strong>Đặt may thành phẩm</strong>), đối soát doanh thu VietQR / COD, hoa hồng Affiliate và xuất báo cáo Excel/CSV theo đúng bộ lọc đang chọn.
        </p>
      </div>

      <div class="flex items-center gap-2.5 shrink-0">
        <button
          class="inline-flex items-center justify-center space-x-2 px-5 py-2.5 rounded-xl font-bold text-xs bg-slate-900 hover:bg-indigo-600 text-white transition shadow-sm active:scale-95"
          data-total-orders="<?= $totalOrdersShown ?>" id="btn-export-revenue" type="button">
          <i class="fa-solid fa-file-excel text-sm text-emerald-400"></i>
          <span>Xuất Báo Cáo Doanh Thu (.csv)</span>
        </button>
      </div>
    </div>

    <!-- 4 Thẻ Thống Kê Doanh Thu Theo Bộ Lọc -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5">
      <div class="rounded-xl border border-emerald-200/80 bg-emerald-50/40 p-4">
        <div class="text-[11px] font-bold uppercase tracking-wider text-emerald-700">Doanh thu thực thu</div>
        <div class="text-2xl font-extrabold text-slate-900 mt-1">
          <?= number_format((float) $revSummary['net_revenue'], 0, ',', '.') ?>₫
        </div>
        <div class="text-[11px] text-slate-600 mt-1">
          TB/đơn: <strong class="text-slate-900"><?= number_format((float) $revSummary['avg_order_value'], 0, ',', '.') ?>₫</strong>
        </div>
      </div>

      <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4">
        <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Đơn hàng khớp bộ lọc</div>
        <div class="text-2xl font-extrabold text-slate-900 mt-1">
          <?= (int) $revSummary['total_orders'] ?> <span class="text-xs font-semibold text-slate-500">đơn</span>
        </div>
        <div class="text-[11px] text-slate-600 mt-1">
          Mua vải: <strong class="text-indigo-700"><?= (int) $revSummary['fabric_orders'] ?></strong> &bull; Đặt may: <strong class="text-emerald-700"><?= (int) $revSummary['tailoring_orders'] ?></strong>
        </div>
      </div>

      <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4">
        <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Tổng mét vải &amp; Khuyến mãi</div>
        <div class="text-2xl font-extrabold text-slate-900 mt-1">
          <?= rtrim(rtrim(number_format((float) $revSummary['total_meters'], 1, '.', ''), '0'), '.') ?> <span class="text-xs font-semibold text-slate-500">mét</span>
        </div>
        <div class="text-[11px] text-slate-600 mt-1">
          Giảm giá + Voucher: <strong class="text-rose-600">-<?= number_format((float) $revSummary['total_discount'] + (float) $revSummary['total_voucher'], 0, ',', '.') ?>₫</strong>
        </div>
      </div>

      <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4">
        <div class="text-[11px] font-bold uppercase tracking-wider text-slate-500">VietQR / COD &amp; Hoa hồng</div>
        <div class="text-xs font-bold text-slate-900 mt-1.5 space-y-0.5">
          <div class="flex items-center justify-between">
            <span class="text-slate-500 font-medium">VietQR:</span>
            <span class="text-indigo-700"><?= number_format((float) $revSummary['vietqr_revenue'], 0, ',', '.') ?>₫</span>
          </div>
          <div class="flex items-center justify-between">
            <span class="text-slate-500 font-medium">COD:</span>
            <span class="text-slate-800"><?= number_format((float) $revSummary['cod_revenue'], 0, ',', '.') ?>₫</span>
          </div>
          <div class="flex items-center justify-between pt-1 border-t border-slate-200/80">
            <span class="text-slate-500 font-medium">Hoa hồng Affiliate:</span>
            <span class="text-emerald-700"><?= number_format((float) $revSummary['commission_total'], 0, ',', '.') ?>₫</span>
          </div>
        </div>
      </div>
    </div>

    <!-- Biểu đồ doanh thu theo ngày (nếu có dữ liệu) -->
    <?php if (!empty($revByDate)): ?>
      <?php
        $maxDayRev = 1.0;
        foreach ($revByDate as $dRow) {
          if ((float) $dRow['revenue'] > $maxDayRev) {
            $maxDayRev = (float) $dRow['revenue'];
          }
        }
      ?>
      <div class="rounded-xl border border-slate-200 bg-slate-50/50 p-4">
        <div class="flex items-center justify-between mb-3">
          <h3 class="text-xs font-bold uppercase tracking-wider text-slate-600">
            <i class="fa-solid fa-chart-simple text-indigo-600 mr-1.5"></i>Biểu đồ doanh thu theo ngày (tối đa 14 ngày gần nhất)
          </h3>
          <span class="text-[11px] text-slate-400"><?= count($revByDate) ?> ngày có phát sinh</span>
        </div>
        <div class="space-y-2">
          <?php foreach ($revByDate as $dRow): ?>
            <?php $pct = max(4, min(100, (int) round(((float) $dRow['revenue'] / $maxDayRev) * 100))); ?>
            <div class="grid grid-cols-[78px_1fr_130px] items-center gap-3 text-xs">
              <span class="font-mono text-[11px] font-semibold text-slate-600"><?= date('d/m/Y', strtotime((string) $dRow['date'])) ?></span>
              <div class="h-5 rounded-lg bg-slate-200/70 overflow-hidden">
                <div class="h-full rounded-lg bg-gradient-to-r from-slate-900 to-indigo-600 transition-all" style="width: <?= $pct ?>%"></div>
              </div>
              <div class="text-right whitespace-nowrap">
                <strong class="text-slate-900"><?= number_format((float) $dRow['revenue'], 0, ',', '.') ?>₫</strong>
                <span class="text-[10px] text-slate-400 ml-1">(<?= (int) $dRow['orders'] ?> đơn)</span>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
    <?php endif; ?>

    <!-- Thanh bộ lọc doanh thu -->
    <form action="<?= htmlspecialchars($routerUrl, ENT_QUOTES, 'UTF-8') ?>"
          class="bg-slate-50/80 border border-slate-200 rounded-xl p-3.5 space-y-3 text-xs"
          method="GET" id="revenue-filter-form">
      <input type="hidden" name="module" value="admin">
      <input type="hidden" name="section" value="bao-cao-doanh-thu">
      <input type="hidden" name="range" id="filter-range" value="<?= htmlspecialchars($rangeFilter, ENT_QUOTES, 'UTF-8') ?>">

      <div class="flex flex-wrap items-center justify-between gap-2">
        <div class="flex flex-wrap items-center gap-1.5">
          <span class="text-slate-500 font-semibold mr-1"><i class="fa-regular fa-calendar mr-1"></i>Kỳ báo cáo:</span>
          <?php
            $rangeButtons = [
              'all'    => 'Tất cả thời gian',
              'today'  => 'Hôm nay',
              '7days'  => '7 ngày',
              '30days' => '30 ngày',
              'month'  => 'Tháng này',
            ];
            foreach ($rangeButtons as $rKey => $rLabel):
              $rActive = ($rangeFilter === $rKey && $fromDateVal === '' && $toDateVal === '') || ($rangeFilter === $rKey && $rKey !== 'custom');
          ?>
            <a class="px-2.5 py-1.5 rounded-lg font-semibold transition <?= $rActive ? 'bg-slate-900 text-white shadow-sm' : 'bg-white hover:bg-slate-100 text-slate-600 border border-slate-200' ?>"
               href="<?= htmlspecialchars($buildRevenueUrl(['range' => $rKey, 'from_date' => '', 'to_date' => '']), ENT_QUOTES, 'UTF-8') ?>">
              <?= htmlspecialchars($rLabel, ENT_QUOTES, 'UTF-8') ?>
            </a>
          <?php endforeach; ?>
        </div>

        <div class="flex items-center space-x-2 bg-white border border-slate-200 px-3 py-1 rounded-lg text-slate-600">
          <input class="bg-transparent border-0 text-xs p-0 text-slate-700 focus:ring-0 cursor-pointer"
                 id="filter-from-date" name="from_date"
                 onchange="document.getElementById('filter-range').value='custom'; this.form.submit()"
                 type="date" value="<?= $fromDateVal ?>" />
          <span class="text-slate-400">→</span>
          <input class="bg-transparent border-0 text-xs p-0 text-slate-700 focus:ring-0 cursor-pointer"
                 id="filter-to-date" name="to_date"
                 onchange="document.getElementById('filter-range').value='custom'; this.form.submit()"
                 type="date" value="<?= $toDateVal ?>" />
        </div>
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-2.5">
        <div class="lg:col-span-3">
          <select class="w-full bg-white border border-slate-200 text-xs rounded-lg text-slate-700 py-2 px-3 font-semibold focus:ring-slate-900 focus:border-slate-900"
                  id="filter-order-status" name="order_status" onchange="this.form.submit()">
            <option <?= $statusFilter === 'completed' ? 'selected' : '' ?> value="completed">Trạng thái: Chỉ đơn đã hoàn tất</option>
            <option <?= $statusFilter === 'paid_all' ? 'selected' : '' ?> value="paid_all">Đã thanh toán / Đang giao / Hoàn tất</option>
            <option <?= $statusFilter === 'voucher_only' ? 'selected' : '' ?> value="voucher_only">Đơn hoàn tất có dùng Voucher</option>
            <option <?= $statusFilter === 'all' ? 'selected' : '' ?> value="all">Tất cả đơn hàng (gồm chưa thanh toán)</option>
            <option <?= $statusFilter === 'cancelled' ? 'selected' : '' ?> value="cancelled">Đơn đã hủy (đối soát)</option>
          </select>
        </div>

        <div class="lg:col-span-2">
          <select class="w-full bg-white border border-slate-200 text-xs rounded-lg text-slate-700 py-2 px-3 font-semibold focus:ring-slate-900 focus:border-slate-900"
                  id="filter-order-type" name="order_type" onchange="this.form.submit()">
            <option <?= $orderTypeFilter === 'all' ? 'selected' : '' ?> value="all">Mọi loại đơn</option>
            <option <?= $orderTypeFilter === 'mua_vai' ? 'selected' : '' ?> value="mua_vai">Chỉ đơn Mua vải</option>
            <option <?= $orderTypeFilter === 'dat_may' ? 'selected' : '' ?> value="dat_may">Chỉ đơn Đặt may</option>
          </select>
        </div>

        <div class="lg:col-span-2">
          <select class="w-full bg-white border border-slate-200 text-xs rounded-lg text-slate-700 py-2 px-3 font-semibold focus:ring-slate-900 focus:border-slate-900"
                  id="filter-payment-method" name="payment_method" onchange="this.form.submit()">
            <option <?= $paymentFilter === 'all' ? 'selected' : '' ?> value="all">Mọi thanh toán</option>
            <option <?= $paymentFilter === 'vietqr' ? 'selected' : '' ?> value="vietqr">Chỉ VietQR</option>
            <option <?= $paymentFilter === 'cod' ? 'selected' : '' ?> value="cod">Chỉ COD</option>
          </select>
        </div>

        <div class="lg:col-span-3 relative">
          <input type="search" id="filter-revenue-q" name="q" value="<?= $revenueQuery ?>"
                 placeholder="Tìm mã đơn #AUR, tên khách, SĐT..."
                 class="w-full bg-white border border-slate-200 text-xs rounded-lg text-slate-700 py-2 px-3 focus:ring-slate-900 focus:border-slate-900">
        </div>

        <div class="lg:col-span-2 flex gap-1.5">
          <button type="submit" class="flex-1 py-2 px-3 rounded-lg bg-slate-900 hover:bg-indigo-600 text-white font-bold transition">Lọc</button>
          <a href="<?= htmlspecialchars($routerUrl, ENT_QUOTES, 'UTF-8') ?>?module=admin&amp;section=bao-cao-doanh-thu"
             class="py-2 px-3 rounded-lg bg-white border border-slate-200 hover:bg-slate-100 text-slate-600 font-bold transition" title="Đặt lại bộ lọc">
            <i class="fa-solid fa-rotate-left"></i>
          </a>
        </div>
      </div>
    </form>

    <!-- Bảng danh sách đơn đã hoàn tất / khớp bộ lọc -->
    <div class="overflow-x-auto max-h-[380px] overflow-y-auto rounded-xl border border-slate-200 bg-white">
      <table class="w-full text-left text-xs text-slate-600" data-purpose="revenue-orders-table">
        <thead class="bg-slate-50 sticky top-0 z-10 uppercase text-[10px] text-slate-500 font-bold border-b border-slate-200 tracking-wider">
          <tr>
            <th class="py-3 px-3.5 whitespace-nowrap">Số Hóa Đơn / Mã Đơn</th>
            <th class="py-3 px-3.5">Khách Hàng</th>
            <th class="py-3 px-3.5">Loại &amp; Chi Tiết Sản Phẩm</th>
            <th class="py-3 px-3.5 whitespace-nowrap">Thanh Toán</th>
            <th class="py-3 px-3.5 text-right whitespace-nowrap">Doanh Thu Thực</th>
            <th class="py-3 px-3.5 whitespace-nowrap">Hoàn Tất / Xác Nhận</th>
            <th class="py-3 px-3.5 text-center whitespace-nowrap">Hóa Đơn</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-100 text-[11px]">
          <?php
            $revStatusLabels = [
              'cho_thanh_toan' => ['Chờ thanh toán', 'bg-amber-50 text-amber-700 border-amber-200'],
              'da_thanh_toan'  => ['Đã thanh toán', 'bg-indigo-50 text-indigo-700 border-indigo-200'],
              'dang_xu_ly'     => ['Đang xử lý', 'bg-blue-50 text-blue-700 border-blue-200'],
              'dang_dong_goi'  => ['Đang đóng gói', 'bg-sky-50 text-sky-700 border-sky-200'],
              'da_van_chuyen'  => ['Đã bàn giao ĐVVC', 'bg-cyan-50 text-cyan-700 border-cyan-200'],
              'dang_giao'          => ['Đang giao', 'bg-violet-50 text-violet-700 border-violet-200'],
              'cho_khach_xac_nhan' => ['ĐVVC đã giao · Chờ khách', 'bg-teal-50 text-teal-800 border-teal-200'],
              'khieu_nai'          => ['Đang khiếu nại / Trả hàng', 'bg-orange-50 text-orange-800 border-orange-200'],
              'da_hoan_tien'       => ['Đã hoàn tiền', 'bg-slate-100 text-slate-700 border-slate-300'],
              'da_giao'            => ['Đã giao thành công', 'bg-emerald-50 text-emerald-700 border-emerald-200'],
              'hoan_tat'       => ['Hoàn tất', 'bg-emerald-50 text-emerald-700 border-emerald-200'],
              'da_huy'         => ['Đã hủy', 'bg-rose-50 text-rose-700 border-rose-200'],
            ];
            $actorMap = ['admin' => 'Admin', 'khach_hang' => 'Khách hàng', 'tu_dong' => 'Hệ thống tự động'];
          ?>
          <?php if (!empty($orders)): ?>
            <?php foreach ($orders as $order): ?>
              <?php
                $stKey = (string) ($order['TrangThai'] ?? '');
                [$stName, $stCls] = $revStatusLabels[$stKey] ?? [$stKey, 'bg-slate-100 text-slate-600 border-slate-200'];
                $isTailorOrder = (($order['LoaiDon'] ?? 'mua_vai') === 'dat_may');
                $isCodOrder = strtolower((string) ($order['PhuongThucThanhToan'] ?? '')) === 'cod';
                $totalReduce = (float) ($order['ChietKhau'] ?? 0) + (float) ($order['Voucher'] ?? 0);
                $doneAt = (string) ($order['NgayGiaoThanhCong'] ?: $order['NgayTao'] ?: '');
                $doneBy = $actorMap[(string) ($order['XacNhanGiaoBoi'] ?? '')] ?? '';
              ?>
              <tr class="order-row-item hover:bg-slate-50/70 transition">
                <td class="py-3 px-3.5 whitespace-nowrap">
                  <?php if (!empty($order['SoHoaDon'])): ?>
                    <div class="font-mono font-extrabold text-emerald-700 text-[11px]"><i class="fa-solid fa-file-invoice mr-1"></i><?= htmlspecialchars((string) $order['SoHoaDon'], ENT_QUOTES, 'UTF-8') ?></div>
                  <?php endif; ?>
                  <div class="font-mono font-bold text-slate-900">#<?= htmlspecialchars((string) $order['MaDon'], ENT_QUOTES, 'UTF-8') ?></div>
                  <span class="inline-block mt-1 px-2 py-0.5 rounded-full text-[10px] font-semibold border <?= $stCls ?>">
                    <?= htmlspecialchars($stName, ENT_QUOTES, 'UTF-8') ?>
                  </span>
                </td>
                <td class="py-3 px-3.5">
                  <div class="font-semibold text-slate-900"><?= htmlspecialchars((string) $order['TenKH'], ENT_QUOTES, 'UTF-8') ?></div>
                  <div class="text-[10px] text-slate-400"><?= htmlspecialchars((string) $order['SDT'], ENT_QUOTES, 'UTF-8') ?></div>
                </td>
                <td class="py-3 px-3.5 max-w-xs">
                  <span class="inline-block px-2 py-0.5 rounded text-[10px] font-bold mb-1 <?= $isTailorOrder ? 'bg-emerald-50 text-emerald-700' : 'bg-indigo-50 text-indigo-700' ?>">
                    <?= $isTailorOrder ? 'Đặt may thành phẩm' : 'Mua vải' ?>
                  </span>
                  <div class="text-slate-700 line-clamp-2"><?= htmlspecialchars((string) ($order['TomTatSanPham'] ?: 'Đơn hàng Tiệm Vải Online'), ENT_QUOTES, 'UTF-8') ?></div>
                  <?php if ((float) ($order['TongMetVai'] ?? 0) > 0): ?>
                    <div class="text-[10px] font-mono text-emerald-700 font-semibold mt-0.5">
                      Tổng vải: <?= rtrim(rtrim(number_format((float) $order['TongMetVai'], 1, '.', ''), '0'), '.') ?>m
                      <?php if ((float) ($order['HoaHongAffiliate'] ?? 0) > 0): ?>
                        &bull; Hoa hồng: <?= number_format((float) $order['HoaHongAffiliate'], 0, ',', '.') ?>₫
                      <?php endif; ?>
                    </div>
                  <?php endif; ?>
                </td>
                <td class="py-3 px-3.5 whitespace-nowrap">
                  <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-bold <?= $isCodOrder ? 'bg-slate-100 text-slate-700' : 'bg-indigo-50 text-indigo-700' ?>">
                    <i class="fa-solid <?= $isCodOrder ? 'fa-money-bill-wave' : 'fa-qrcode' ?>"></i>
                    <?= $isCodOrder ? 'COD' : 'VietQR' ?>
                  </span>
                </td>
                <td class="py-3 px-3.5 text-right whitespace-nowrap">
                  <div class="font-extrabold text-slate-900 text-xs"><?= number_format((float) $order['TongThanhToan'], 0, ',', '.') ?>₫</div>
                  <?php if ($totalReduce > 0): ?>
                    <div class="text-[10px] text-rose-600">Giảm -<?= number_format($totalReduce, 0, ',', '.') ?>₫</div>
                  <?php endif; ?>
                </td>
                <td class="py-3 px-3.5 whitespace-nowrap text-slate-500">
                  <div><?= $doneAt !== '' ? date('d/m/Y H:i', strtotime($doneAt)) : '—' ?></div>
                  <?php if ($doneBy !== ''): ?>
                    <div class="text-[10px] text-emerald-700 font-medium">Bởi: <?= htmlspecialchars($doneBy, ENT_QUOTES, 'UTF-8') ?></div>
                  <?php endif; ?>
                </td>
                <td class="py-3 px-3.5 text-center whitespace-nowrap">
                  <a href="/index.php?module=success&amp;code=<?= urlencode((string) $order['MaDon']) ?>"
                     target="_blank"
                     class="inline-flex items-center justify-center w-8 h-8 rounded-lg border border-slate-200 hover:border-slate-900 text-slate-600 hover:text-slate-900 transition"
                     title="Xem chi tiết hóa đơn">
                    <i class="fa-solid fa-arrow-up-right-from-square text-[11px]"></i>
                  </a>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php else: ?>
            <tr>
              <td class="py-8 px-4 text-center text-slate-400" colspan="7">
                Chưa có đơn hàng nào khớp bộ lọc hiện tại. Khi có đơn được xác nhận <strong>Đã giao thành công</strong>, doanh thu sẽ tự động hiển thị tại đây.
              </td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </section>
  <!-- END: RevenueReportSection -->

  <!-- ========================================================================= -->
  <!-- SECTION A2: THỐNG KÊ TỔNG HỢP TÀI CHÍNH, THỢ MAY & TOP VẢI BÁN CHẠY       -->
  <!-- ========================================================================= -->
  <?php
    $anFin = $analytics['financial'] ?? [];
    $anTailors = $analytics['tailors'] ?? [];
    $anTopFabrics = $analytics['top_fabrics'] ?? [];
    $anRecentRefunds = $analytics['recent_refunds'] ?? [];
    $anCarriers = $analytics['carriers'] ?? [];
    $totalRevFin = (float) ($anFin['completed_revenue'] ?? 0);
    $totalPayoutIncurred = (float) ($anFin['total_affiliate_earned'] ?? 0) + (float) ($anFin['total_tailoring_earned'] ?? 0);
    $totalWithdrawnAll = (float) ($anFin['total_withdrawn_bank'] ?? 0) + (float) ($anFin['total_withdrawn_voucher'] ?? 0);
    $shopRetained = (float) ($anFin['shop_net_retained'] ?? 0);
    $retainRatio = $totalRevFin > 0 ? round(($shopRetained / $totalRevFin) * 100, 1) : 0.0;
    $fabricShareBase = max(1.0, (float) ($anFin['fabric_sales_revenue'] ?? 0) + (float) ($anFin['tailoring_labor_revenue'] ?? 0));
    $fabricSharePct = round(((float) ($anFin['fabric_sales_revenue'] ?? 0) / $fabricShareBase) * 100, 1);
    $laborSharePct = round(100 - $fabricSharePct, 1);
  ?>
  <section id="thong-ke-tho-may" data-admin-page="thong-ke-tho-may" class="rounded-2xl bg-white border border-slate-200 p-5 sm:p-6 shadow-sm space-y-6 <?= $activeAdminPage === 'thong-ke-tho-may' ? '' : 'hidden' ?>">
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 border-b border-slate-100 pb-4">
      <div class="space-y-1">
        <div class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-indigo-50 border border-indigo-200 text-[10px] font-extrabold uppercase tracking-wider text-indigo-700">
          <i class="fa-solid fa-chart-pie"></i> Phân tích Tài chính &amp; Đối soát Thợ may
        </div>
        <h2 class="text-lg font-extrabold text-slate-900 tracking-tight">Thống kê Tổng hợp Bán hàng, Chi trả Thợ may &amp; Lợi nhuận</h2>
        <p class="text-xs text-slate-500">Tổng hợp toàn bộ dòng tiền thực tế: doanh thu bán vải, công may thu hộ, hoa hồng Affiliate, số tiền đã chuyển khoản rút về và công nợ ví còn lại.</p>
      </div>
      <a href="<?= htmlspecialchars($routerUrl, ENT_QUOTES, 'UTF-8') ?>?module=admin&amp;action=exportTailorReport"
         class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-slate-900 hover:bg-indigo-600 text-white text-xs font-bold transition shadow-sm shrink-0">
        <i class="fa-solid fa-file-csv text-emerald-400"></i>
        <span>Xuất Thống kê Thợ may (.csv)</span>
      </a>
    </div>

    <!-- 4 Thẻ Tài chính P&L -->
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
      <div class="rounded-2xl border border-slate-200 bg-gradient-to-br from-slate-900 to-slate-800 p-5 text-white shadow-sm">
        <div class="flex items-center justify-between text-[11px] font-bold uppercase tracking-wider text-slate-300">
          <span>Tổng Thực Thu (Hoàn tất)</span>
          <i class="fa-solid fa-sack-dollar text-emerald-400"></i>
        </div>
        <div class="text-2xl font-extrabold mt-2"><?= number_format($totalRevFin, 0, ',', '.') ?>₫</div>
        <div class="mt-2 pt-2 border-t border-white/10 text-[11px] text-slate-300 flex items-center justify-between">
          <span>Vải: <?= number_format((float) ($anFin['fabric_sales_revenue'] ?? 0), 0, ',', '.') ?>₫</span>
          <span>Công may: <?= number_format((float) ($anFin['tailoring_labor_revenue'] ?? 0), 0, ',', '.') ?>₫</span>
        </div>
      </div>

      <div class="rounded-2xl border border-indigo-200/80 bg-indigo-50/40 p-5">
        <div class="flex items-center justify-between text-[11px] font-bold uppercase tracking-wider text-indigo-700">
          <span>Thu Nhập Thợ May Phát Sinh</span>
          <i class="fa-solid fa-scissors text-indigo-600"></i>
        </div>
        <div class="text-2xl font-extrabold text-slate-900 mt-2"><?= number_format($totalPayoutIncurred, 0, ',', '.') ?>₫</div>
        <div class="mt-2 pt-2 border-t border-indigo-200/60 text-[11px] text-slate-600 space-y-0.5">
          <div class="flex justify-between"><span>Hoa hồng Affiliate (5%):</span><strong class="text-indigo-700"><?= number_format((float) ($anFin['total_affiliate_earned'] ?? 0), 0, ',', '.') ?>₫</strong></div>
          <div class="flex justify-between"><span>Tiền công may (100%):</span><strong class="text-emerald-700"><?= number_format((float) ($anFin['total_tailoring_earned'] ?? 0), 0, ',', '.') ?>₫</strong></div>
        </div>
      </div>

      <div class="rounded-2xl border border-amber-200/80 bg-amber-50/40 p-5">
        <div class="flex items-center justify-between text-[11px] font-bold uppercase tracking-wider text-amber-800">
          <span>Đã Chi Trả &amp; Công Nợ Ví</span>
          <i class="fa-solid fa-money-bill-transfer text-amber-600"></i>
        </div>
        <div class="text-2xl font-extrabold text-slate-900 mt-2"><?= number_format($totalWithdrawnAll, 0, ',', '.') ?>₫</div>
        <div class="mt-2 pt-2 border-t border-amber-200/60 text-[11px] text-slate-600 space-y-0.5">
          <div class="flex justify-between"><span>Chuyển khoản NH / Voucher:</span><strong class="text-slate-900"><?= number_format((float) ($anFin['total_withdrawn_bank'] ?? 0), 0, ',', '.') ?>₫</strong></div>
          <div class="flex justify-between"><span>Số dư ví còn phải trả:</span><strong class="text-rose-600"><?= number_format((float) ($anFin['wallet_liability'] ?? 0), 0, ',', '.') ?>₫</strong></div>
        </div>
      </div>

      <div class="rounded-2xl border border-emerald-200 bg-emerald-50/50 p-5">
        <div class="flex items-center justify-between text-[11px] font-bold uppercase tracking-wider text-emerald-800">
          <span>Doanh Thu Thuần Giữ Lại</span>
          <i class="fa-solid fa-chart-line text-emerald-600"></i>
        </div>
        <div class="text-2xl font-extrabold text-emerald-700 mt-2"><?= number_format($shopRetained, 0, ',', '.') ?>₫</div>
        <div class="mt-2 pt-2 border-t border-emerald-200/60 text-[11px] text-slate-600 flex items-center justify-between">
          <span>Sau trừ Thợ may &amp; Cước ĐVVC:</span>
          <span class="px-2 py-0.5 rounded-full bg-emerald-600 text-white font-extrabold text-[10px]"><?= $retainRatio ?>%</span>
        </div>
      </div>
    </div>

    <!-- 4 THẺ INSIGHT TÀI CHÍNH & SỨC KHỎE VẬN HÀNH -->
    <?php
      $wfRefund        = (float) ($anFin['total_refunded_amount'] ?? 0);
      $wfShipSub       = (float) ($anFin['wholesale_shipping_subsidy'] ?? 0);
      $wfNetShip       = (float) ($anFin['net_shipping_cost'] ?? 0);
      $wfAov           = (float) ($anFin['avg_order_value'] ?? 0);
      $wfVoucherDisc   = (float) ($anFin['total_voucher_discount'] ?? 0);
      $wfWholesaleDisc = (float) ($anFin['total_wholesale_discount'] ?? 0);
      $wfCancelCnt     = (int) ($anFin['total_cancelled_orders'] ?? 0);
      $wfCancelAmt     = (float) ($anFin['total_cancelled_amount'] ?? 0);
      $wfRefundRate    = (float) ($anFin['refund_rate_pct'] ?? 0);
      $wfVoucherRetPct = (float) ($anFin['voucher_retention_pct'] ?? 0);
      $wfShortPayable  = (float) ($anFin['short_term_payable'] ?? 0);
      $wfCarrierPay    = max(0.0, -(float) ($anFin['carrier_net_settlement'] ?? 0));
      $refundHealthy   = $wfRefundRate <= 5.0;
    ?>
    <div id="buc-tranh-tai-chinh" class="rounded-2xl border border-indigo-200/70 bg-gradient-to-br from-indigo-50/40 via-white to-slate-50 p-5 space-y-4">
      <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
        <div>
          <h3 class="text-xs font-extrabold uppercase tracking-wider text-indigo-900 flex items-center gap-1.5">
            <i class="fa-solid fa-lightbulb text-amber-500"></i>Insight Tài Chính &amp; Sức Khỏe Vận Hành
          </h3>
          <p class="text-[11px] text-slate-500 mt-0.5">Các chỉ số quản trị quan trọng giúp phát hiện rò rỉ doanh thu và nghĩa vụ chi trả ngắn hạn.</p>
        </div>
        <a href="<?= htmlspecialchars($routerUrl, ENT_QUOTES, 'UTF-8') ?>?module=admin&amp;section=quan-ly-dvvc" data-admin-nav="quan-ly-dvvc"
           class="inline-flex items-center gap-1.5 rounded-xl border border-cyan-200 bg-white hover:bg-cyan-700 hover:text-white px-3.5 py-2 text-[11px] font-bold text-cyan-800 transition shrink-0">
          <i class="fa-solid fa-truck-fast"></i>Mở trang Đối soát ĐVVC
        </a>
      </div>

      <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-3 text-xs">
        <!-- Insight 1: Tỷ lệ hoàn tiền & đơn hủy -->
        <div class="rounded-xl border border-slate-200 bg-white p-3.5 space-y-1.5">
          <div class="flex items-center justify-between gap-2">
            <span class="font-extrabold text-slate-800"><i class="fa-solid fa-shield-heart mr-1.5 <?= $refundHealthy ? 'text-emerald-600' : 'text-rose-600' ?>"></i>Hoàn tiền &amp; Đơn hủy</span>
            <span class="rounded-full px-2 py-0.5 text-[10px] font-extrabold <?= $refundHealthy ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-rose-50 text-rose-700 border border-rose-200' ?>">
              <?= $wfRefundRate ?>%
            </span>
          </div>
          <p class="text-[11px] text-slate-600 leading-relaxed">
            <strong><?= $wfCancelCnt ?> đơn hủy</strong> (<?= number_format($wfCancelAmt, 0, ',', '.') ?>₫) và <strong><?= (int) ($anFin['total_refunded_count'] ?? 0) ?> đơn hoàn tiền</strong>.
            <?php if ($wfRefund > 0): ?>
              Giữ lại qua Voucher: <strong class="text-amber-700"><?= $wfVoucherRetPct ?>%</strong>.
            <?php endif; ?>
          </p>
        </div>

        <!-- Insight 2: Giá trị đơn trung bình & Chi phí khuyến mãi -->
        <div class="rounded-xl border border-slate-200 bg-white p-3.5 space-y-1.5">
          <div class="flex items-center justify-between gap-2">
            <span class="font-extrabold text-slate-800"><i class="fa-solid fa-tags mr-1.5 text-indigo-600"></i>AOV &amp; Khuyến mãi</span>
            <strong class="text-indigo-700 font-mono text-[11px]"><?= number_format($wfAov, 0, ',', '.') ?>₫/đơn</strong>
          </div>
          <p class="text-[11px] text-slate-600 leading-relaxed">
            Giảm Voucher: <strong><?= number_format($wfVoucherDisc, 0, ',', '.') ?>₫</strong> &bull; Chiết khấu sỉ 10% (≥15m): <strong><?= number_format($wfWholesaleDisc, 0, ',', '.') ?>₫</strong>.
          </p>
        </div>

        <!-- Insight 3: Hiệu quả vận chuyển -->
        <div class="rounded-xl border border-slate-200 bg-white p-3.5 space-y-1.5">
          <div class="flex items-center justify-between gap-2">
            <span class="font-extrabold text-slate-800"><i class="fa-solid fa-truck-ramp-box mr-1.5 text-cyan-600"></i>Vận chuyển (ĐVVC)</span>
            <span class="rounded-full px-2 py-0.5 text-[10px] font-extrabold <?= $wfNetShip > 0 ? 'bg-amber-50 text-amber-800 border border-amber-200' : 'bg-emerald-50 text-emerald-700 border border-emerald-200' ?>">
              <?= $wfNetShip > 0 ? ('Bù ' . number_format($wfNetShip, 0, ',', '.') . '₫') : ('+' . number_format(abs($wfNetShip), 0, ',', '.') . '₫') ?>
            </span>
          </div>
          <p class="text-[11px] text-slate-600 leading-relaxed">
            Trợ giá 25% ship đơn sỉ: <strong><?= number_format($wfShipSub, 0, ',', '.') ?>₫</strong>. Ưu tiên <strong>GHTK (-8%)</strong> / <strong>J&amp;T (-5%)</strong> để tối ưu cước.
          </p>
        </div>

        <!-- Insight 4: Nghĩa vụ chi trả ngắn hạn (Cashflow) -->
        <div class="rounded-xl border <?= $wfShortPayable > 0 ? 'border-amber-300 bg-amber-50/60' : 'border-emerald-200 bg-emerald-50/40' ?> p-3.5 space-y-1.5">
          <div class="flex items-center justify-between gap-2">
            <span class="font-extrabold text-slate-900"><i class="fa-solid fa-wallet mr-1.5 text-amber-600"></i>Nghĩa vụ Chi trả</span>
            <strong class="font-mono text-xs <?= $wfShortPayable > 0 ? 'text-rose-700' : 'text-emerald-700' ?>"><?= number_format($wfShortPayable, 0, ',', '.') ?>₫</strong>
          </div>
          <p class="text-[11px] text-slate-700 leading-relaxed">
            Ví thợ: <strong><?= number_format((float) ($anFin['wallet_liability'] ?? 0), 0, ',', '.') ?>₫</strong>
            &bull; Chờ hoàn: <strong><?= number_format((float) ($anFin['pending_refund_amount'] ?? 0), 0, ',', '.') ?>₫</strong><?php if ($wfCarrierPay > 0): ?> &bull; ĐVVC: <strong class="text-rose-700"><?= number_format($wfCarrierPay, 0, ',', '.') ?>₫</strong><?php endif; ?>.
          </p>
        </div>
      </div>
    </div>

    <!-- Khối Đối soát Hoàn Tiền Khách Hàng trong Thống kê Tài chính -->
    <?php
      $finRefTotal   = (float) ($anFin['total_refunded_amount'] ?? 0);
      $finRefBank    = (float) ($anFin['total_refunded_bank'] ?? 0);
      $finRefVoucher = (float) ($anFin['total_refunded_voucher'] ?? 0);
      $finRefCount   = (int) ($anFin['total_refunded_count'] ?? 0);
      $finRefCancelAmt = (float) ($anFin['cancel_refund_amount'] ?? 0);
      $finRefCancelCnt = (int) ($anFin['cancel_refund_count'] ?? 0);
      $finRefRetAmt    = (float) ($anFin['return_refund_amount'] ?? 0);
      $finRefRetCnt    = (int) ($anFin['return_refund_count'] ?? 0);
      $finRefPendAmt   = (float) ($anFin['pending_refund_amount'] ?? 0);
      $finRefPendCnt   = (int) ($anFin['pending_refund_count'] ?? 0);
    ?>
    <div class="rounded-2xl border border-rose-200/80 bg-gradient-to-br from-rose-50/50 via-white to-orange-50/40 p-5 space-y-4">
      <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
        <div>
          <h3 class="text-xs font-extrabold uppercase tracking-wider text-rose-800 flex items-center gap-1.5">
            <i class="fa-solid fa-rotate-left text-rose-600"></i>Thống kê Hoàn tiền Khách hàng (Hủy đơn VietQR &amp; Trả hàng lỗi)
          </h3>
          <p class="text-[11px] text-slate-500 mt-0.5">Các đơn đã hoàn tiền không được tính vào Doanh thu hoàn tất và không cộng hoa hồng Thợ may.</p>
        </div>
        <a href="<?= htmlspecialchars($routerUrl, ENT_QUOTES, 'UTF-8') ?>?module=admin&amp;section=khieu-nai-tra-hang" data-admin-nav="khieu-nai-tra-hang"
           class="inline-flex items-center gap-1.5 rounded-xl border border-rose-200 bg-white hover:bg-rose-600 hover:text-white px-3.5 py-2 text-[11px] font-bold text-rose-700 transition shrink-0">
          <i class="fa-solid fa-book-open"></i>Mở Sổ lịch sử &amp; Bộ lọc hoàn tiền
        </a>
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3">
        <div class="rounded-xl border border-rose-200 bg-white p-3.5">
          <div class="text-[10px] font-extrabold uppercase tracking-wider text-rose-600">Tổng Tiền Đã Hoàn</div>
          <div class="text-xl font-extrabold text-rose-700 mt-1"><?= number_format($finRefTotal, 0, ',', '.') ?>₫</div>
          <div class="text-[11px] text-slate-500 mt-1"><?= $finRefCount ?> đơn · Hủy VietQR: <strong><?= $finRefCancelCnt ?></strong> · Trả hàng: <strong><?= $finRefRetCnt ?></strong></div>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-3.5">
          <div class="text-[10px] font-extrabold uppercase tracking-wider text-indigo-600">Hoàn Chuyển Khoản (VietQR)</div>
          <div class="text-xl font-extrabold text-slate-900 mt-1"><?= number_format($finRefBank, 0, ',', '.') ?>₫</div>
          <div class="text-[11px] text-slate-500 mt-1">Tiền mặt đã chi trả về TK ngân hàng khách</div>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-3.5">
          <div class="text-[10px] font-extrabold uppercase tracking-wider text-amber-700">Hoàn Bằng Voucher (REFUND)</div>
          <div class="text-xl font-extrabold text-amber-700 mt-1"><?= number_format($finRefVoucher, 0, ',', '.') ?>₫</div>
          <div class="text-[11px] text-slate-500 mt-1">Giữ lại dòng tiền quay vòng mua vải tại shop</div>
        </div>
        <div class="rounded-xl border border-orange-200 bg-orange-50/50 p-3.5">
          <div class="text-[10px] font-extrabold uppercase tracking-wider text-orange-700">Đang Chờ Admin Hoàn Tiền</div>
          <div class="text-xl font-extrabold text-orange-700 mt-1"><?= number_format($finRefPendAmt, 0, ',', '.') ?>₫</div>
          <div class="text-[11px] text-orange-800 mt-1"><?= $finRefPendCnt ?> yêu cầu chờ duyệt · Đổi vải: <strong><?= (int) ($anFin['exchanged_count'] ?? 0) ?></strong></div>
        </div>
      </div>

      <?php if (!empty($anRecentRefunds)): ?>
        <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white">
          <table class="w-full text-left text-[11px]">
            <thead class="bg-slate-50 border-b border-slate-200 text-[10px] uppercase font-bold text-slate-500">
              <tr>
                <th class="py-2.5 px-3">Mã YC / Đơn</th>
                <th class="py-2.5 px-3">Khách hàng</th>
                <th class="py-2.5 px-3">Nguồn hoàn</th>
                <th class="py-2.5 px-3">Hình thức</th>
                <th class="py-2.5 px-3 text-right">Số tiền hoàn</th>
                <th class="py-2.5 px-3 text-right">Ngày xử lý</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
              <?php foreach ($anRecentRefunds as $rf): ?>
                <?php
                  $isCancelRf = str_starts_with((string) ($rf['LyDo'] ?? ''), 'Hủy đơn');
                  $rfTime = (string) ($rf['NgayXuLy'] ?: $rf['NgayTao'] ?: '');
                ?>
                <tr class="hover:bg-slate-50/70">
                  <td class="py-2 px-3 font-mono font-bold text-slate-900">#YC-<?= (int) $rf['MaYeuCau'] ?> · <span class="text-indigo-700">#<?= htmlspecialchars((string) $rf['MaDon'], ENT_QUOTES, 'UTF-8') ?></span></td>
                  <td class="py-2 px-3"><strong><?= htmlspecialchars((string) ($rf['TenKH'] ?? ''), ENT_QUOTES, 'UTF-8') ?></strong> <span class="text-slate-400">· <?= htmlspecialchars((string) ($rf['SDT'] ?? ''), ENT_QUOTES, 'UTF-8') ?></span></td>
                  <td class="py-2 px-3">
                    <span class="rounded-full px-2 py-0.5 text-[10px] font-bold <?= $isCancelRf ? 'bg-rose-50 text-rose-700 border border-rose-200' : 'bg-orange-50 text-orange-700 border border-orange-200' ?>">
                      <?= $isCancelRf ? 'Hủy đơn VietQR' : 'Trả hàng lỗi' ?>
                    </span>
                  </td>
                  <td class="py-2 px-3">
                    <?php if (($rf['HinhThucHoan'] ?? '') === 'voucher'): ?>
                      <span class="font-mono font-bold text-amber-700"><?= htmlspecialchars((string) ($rf['MaVoucherHoan'] ?: 'Voucher REFUND'), ENT_QUOTES, 'UTF-8') ?></span>
                    <?php else: ?>
                      <span class="text-slate-700"><?= htmlspecialchars((string) (($rf['NganHangNhan'] ?? 'Ngân hàng') . (!empty($rf['SoTaiKhoanNhan']) ? ' · ' . $rf['SoTaiKhoanNhan'] : '')), ENT_QUOTES, 'UTF-8') ?></span>
                    <?php endif; ?>
                  </td>
                  <td class="py-2 px-3 text-right font-extrabold text-rose-700">-<?= number_format((float) ($rf['SoTienHoan'] ?? 0), 0, ',', '.') ?>₫</td>
                  <td class="py-2 px-3 text-right text-slate-500"><?= $rfTime !== '' ? date('d/m/Y H:i', strtotime($rfTime)) : '—' ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>

    <!-- 2 Cột: Top 5 Mẫu Vải Bán Chạy & Tỷ trọng cơ cấu doanh thu -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
      <div class="rounded-xl border border-slate-200 bg-slate-50/60 p-4 space-y-3">
        <div class="flex items-center justify-between">
          <h3 class="text-xs font-extrabold uppercase tracking-wider text-slate-700"><i class="fa-solid fa-fire text-rose-500 mr-1.5"></i>Top 5 Mẫu Vải Bán Chạy (Đơn hoàn tất)</h3>
          <span class="text-[11px] text-slate-400">Theo doanh thu</span>
        </div>
        <?php if (!empty($anTopFabrics)): ?>
          <?php $maxFabRev = max(1.0, (float) ($anTopFabrics[0]['DoanhThu'] ?? 1)); ?>
          <div class="space-y-2.5">
            <?php foreach ($anTopFabrics as $idx => $tf): ?>
              <?php $barW = max(6, min(100, (int) round(((float) $tf['DoanhThu'] / $maxFabRev) * 100))); ?>
              <div class="bg-white rounded-xl border border-slate-200/80 p-3 space-y-1.5">
                <div class="flex items-center justify-between gap-2 text-xs">
                  <div class="min-w-0 flex items-center gap-2">
                    <span class="w-5 h-5 rounded-md bg-slate-900 text-white text-[10px] font-extrabold inline-flex items-center justify-center shrink-0"><?= $idx + 1 ?></span>
                    <span class="font-bold text-slate-900 truncate"><?= htmlspecialchars((string) $tf['TenSP'], ENT_QUOTES, 'UTF-8') ?></span>
                  </div>
                  <strong class="text-slate-900 shrink-0"><?= number_format((float) $tf['DoanhThu'], 0, ',', '.') ?>₫</strong>
                </div>
                <div class="h-1.5 rounded-full bg-slate-100 overflow-hidden">
                  <div class="h-full rounded-full bg-gradient-to-r from-indigo-600 to-emerald-500" style="width: <?= $barW ?>%"></div>
                </div>
                <div class="flex items-center justify-between text-[10px] text-slate-500">
                  <span>Mã: <strong class="font-mono text-slate-700"><?= htmlspecialchars((string) $tf['MaVai'], ENT_QUOTES, 'UTF-8') ?></strong></span>
                  <span><strong><?= rtrim(rtrim(number_format((float) $tf['TongMet'], 1, '.', ''), '0'), '.') ?>m</strong> &bull; <?= (int) $tf['SoDon'] ?> đơn</span>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php else: ?>
          <div class="p-6 text-center text-xs text-slate-400 bg-white rounded-xl border border-dashed border-slate-200">Chưa có dữ liệu đơn vải hoàn tất.</div>
        <?php endif; ?>
      </div>

      <div class="rounded-xl border border-slate-200 bg-slate-50/60 p-4 flex flex-col justify-between gap-4">
        <div class="space-y-3">
          <h3 class="text-xs font-extrabold uppercase tracking-wider text-slate-700"><i class="fa-solid fa-scale-balanced text-indigo-600 mr-1.5"></i>Cơ Cấu Doanh Thu &amp; Hệ Sinh Thái</h3>

          <div class="bg-white rounded-xl border border-slate-200/80 p-3.5 space-y-2">
            <div class="flex justify-between text-xs font-bold">
              <span class="text-indigo-700"><i class="fa-solid fa-swatchbook mr-1"></i>Bán vải (<?= $fabricSharePct ?>%)</span>
              <span class="text-emerald-700"><i class="fa-solid fa-scissors mr-1"></i>Công may (<?= $laborSharePct ?>%)</span>
            </div>
            <div class="h-3 rounded-full bg-emerald-100 overflow-hidden flex">
              <div class="bg-indigo-600 h-full" style="width: <?= $fabricSharePct ?>%"></div>
              <div class="bg-emerald-500 h-full" style="width: <?= $laborSharePct ?>%"></div>
            </div>
            <div class="flex justify-between text-[11px] text-slate-500">
              <span><?= number_format((float) ($anFin['fabric_sales_revenue'] ?? 0), 0, ',', '.') ?>₫</span>
              <span><?= number_format((float) ($anFin['tailoring_labor_revenue'] ?? 0), 0, ',', '.') ?>₫</span>
            </div>
          </div>

          <div class="grid grid-cols-3 gap-2.5 text-center">
            <div class="bg-white rounded-xl border border-slate-200/80 p-3">
              <div class="text-xl font-extrabold text-slate-900"><?= (int) ($anFin['total_customers'] ?? 0) ?></div>
              <div class="text-[10px] font-semibold text-slate-500 mt-0.5">Khách hàng</div>
            </div>
            <div class="bg-white rounded-xl border border-slate-200/80 p-3">
              <div class="text-xl font-extrabold text-indigo-700"><?= (int) ($anFin['total_tailors'] ?? 0) ?></div>
              <div class="text-[10px] font-semibold text-slate-500 mt-0.5">Đối tác Thợ may</div>
            </div>
            <div class="bg-white rounded-xl border border-slate-200/80 p-3">
              <div class="text-xl font-extrabold text-emerald-700"><?= (int) ($anFin['approved_lookbooks'] ?? 0) ?></div>
              <div class="text-[10px] font-semibold text-slate-500 mt-0.5">Lookbook đang bán</div>
            </div>
          </div>
        </div>

        <div class="rounded-xl bg-amber-50 border border-amber-200/80 px-3.5 py-2.5 text-[11px] text-amber-900 flex items-center justify-between gap-2">
          <span><i class="fa-solid fa-hourglass-half mr-1.5 text-amber-600"></i>Lệnh rút tiền đang chờ duyệt / chuyển:</span>
          <strong class="font-extrabold"><?= number_format((float) ($anFin['pending_withdrawals_sum'] ?? 0), 0, ',', '.') ?>₫</strong>
        </div>
      </div>
    </div>

    <!-- Bảng Thống kê chi tiết từng Thợ May -->
    <div class="space-y-2.5">
      <div class="flex items-center justify-between">
        <h3 class="text-xs font-extrabold uppercase tracking-wider text-slate-700">
          <i class="fa-solid fa-ranking-star text-amber-500 mr-1.5"></i>Bảng Thống kê Hiệu suất &amp; Chi trả từng Đối tác Thợ may (<?= count($anTailors) ?>)
        </h3>
        <span class="text-[11px] text-slate-400">Tự động đối soát từ Lịch sử Hoa hồng, Đơn đặt may &amp; Lệnh rút tiền</span>
      </div>

      <div class="overflow-x-auto max-h-[380px] overflow-y-auto rounded-xl border border-slate-200">
        <table class="w-full text-left text-xs">
          <thead class="bg-slate-50 sticky top-0 z-10 uppercase text-[10px] text-slate-500 font-bold border-b border-slate-200 tracking-wider">
            <tr>
              <th class="py-3 px-3.5">Thợ May / Tiệm May</th>
              <th class="py-3 px-3.5 whitespace-nowrap">Mã Affiliate</th>
              <th class="py-3 px-3.5 text-center whitespace-nowrap">Lookbook</th>
              <th class="py-3 px-3.5 text-center whitespace-nowrap">Đơn May Xong</th>
              <th class="py-3 px-3.5 text-right whitespace-nowrap">Hoa Hồng 5%</th>
              <th class="py-3 px-3.5 text-right whitespace-nowrap">Tiền Công May</th>
              <th class="py-3 px-3.5 text-right whitespace-nowrap">Đã Rút Tiền</th>
              <th class="py-3 px-3.5 text-right whitespace-nowrap">Số Dư Ví</th>
              <th class="py-3 px-3.5 text-center whitespace-nowrap">Cổng</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100 bg-white">
            <?php if (!empty($anTailors)): ?>
              <?php foreach ($anTailors as $t): ?>
                <?php
                  $tAff = (float) ($t['AffiliateCommissionTotal'] ?? 0);
                  $tMay = (float) ($t['TailoringFeeTotal'] ?? 0);
                  $tWd  = (float) ($t['TotalWithdrawn'] ?? 0);
                  $tBal = (float) ($t['CurrentBalance'] ?? 0);
                ?>
                <tr class="hover:bg-slate-50/80 transition">
                  <td class="py-3 px-3.5">
                    <div class="font-bold text-slate-900"><?= htmlspecialchars((string) ($t['TenTiemMay'] ?: $t['TenNV']), ENT_QUOTES, 'UTF-8') ?></div>
                    <div class="text-[10px] text-slate-400"><?= htmlspecialchars((string) $t['TenNV'], ENT_QUOTES, 'UTF-8') ?><?= !empty($t['SDT']) ? ' · ' . htmlspecialchars((string) $t['SDT'], ENT_QUOTES, 'UTF-8') : '' ?></div>
                  </td>
                  <td class="py-3 px-3.5 whitespace-nowrap">
                    <?php if (!empty($t['AffiliateCode'])): ?>
                      <span class="px-2 py-0.5 rounded bg-indigo-50 border border-indigo-200 font-mono font-bold text-[11px] text-indigo-700"><?= htmlspecialchars((string) $t['AffiliateCode'], ENT_QUOTES, 'UTF-8') ?></span>
                    <?php else: ?>
                      <span class="text-[10px] text-slate-400">Chưa tạo mã</span>
                    <?php endif; ?>
                  </td>
                  <td class="py-3 px-3.5 text-center whitespace-nowrap">
                    <span class="font-bold text-slate-900"><?= (int) ($t['ApprovedLookbooks'] ?? 0) ?></span>
                    <?php if ((int) ($t['PendingLookbooks'] ?? 0) > 0): ?>
                      <span class="text-[10px] text-amber-600 font-semibold">(+<?= (int) $t['PendingLookbooks'] ?> chờ)</span>
                    <?php endif; ?>
                  </td>
                  <td class="py-3 px-3.5 text-center whitespace-nowrap">
                    <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 font-bold text-[11px]"><?= (int) ($t['CompletedTailoringOrders'] ?? 0) ?> đơn</span>
                    <?php if ((int) ($t['ActiveTailoringOrders'] ?? 0) > 0): ?>
                      <div class="text-[10px] text-indigo-600 font-medium mt-0.5"><?= (int) $t['ActiveTailoringOrders'] ?> đang chạy</div>
                    <?php endif; ?>
                  </td>
                  <td class="py-3 px-3.5 text-right font-semibold text-indigo-700 whitespace-nowrap"><?= number_format($tAff, 0, ',', '.') ?>₫</td>
                  <td class="py-3 px-3.5 text-right font-semibold text-emerald-700 whitespace-nowrap"><?= number_format($tMay, 0, ',', '.') ?>₫</td>
                  <td class="py-3 px-3.5 text-right font-medium text-slate-600 whitespace-nowrap"><?= number_format($tWd, 0, ',', '.') ?>₫</td>
                  <td class="py-3 px-3.5 text-right font-extrabold text-slate-900 whitespace-nowrap"><?= number_format($tBal, 0, ',', '.') ?>₫</td>
                  <td class="py-3 px-3.5 text-center whitespace-nowrap">
                    <a href="/index.php?module=lookbook&amp;tab=tailor&amp;tailor_id=<?= (int) $t['MaNV'] ?>" target="_blank"
                       class="inline-flex items-center justify-center w-7 h-7 rounded-lg border border-slate-200 hover:border-slate-900 text-slate-600 hover:text-slate-900 transition"
                       title="Xem hồ sơ Cổng Thợ May">
                      <i class="fa-solid fa-arrow-up-right-from-square text-[10px]"></i>
                    </a>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php else: ?>
              <tr><td colspan="9" class="py-6 text-center text-slate-400">Chưa có đối tác thợ may nào trong hệ thống.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </section>
  <!-- ========================================================================= -->
  <!-- SECTION B: 2. QUẢN LÝ SẢN PHẨM MẪU VẢI MỚI (CRUD) -->
  <!-- ========================================================================= -->
  <!-- BEGIN: ProductFabricCRUD -->
  <section class="bg-white border border-slate-200 rounded-xl p-5 sm:p-6 space-y-5 shadow-sm <?= $activeAdminPage === 'quan-ly-vai' ? '' : 'hidden' ?>"
    data-admin-page="quan-ly-vai" data-purpose="fabric-crud-management" id="quan-ly-vai">
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 pb-3 border-b border-slate-100">
      <div>
        <div class="flex items-center space-x-2">
          <span class="w-2.5 h-2.5 rounded-full bg-slate-900"></span>
          <h3 class="text-base font-bold text-slate-900 uppercase tracking-wide">2. Quản lý Mẫu Vải Mới (Thêm / Sửa /
            Xóa)</h3>
        </div>
        <p class="text-xs text-slate-500 mt-0.5">Giao diện cập nhật danh mục chất liệu, khổ vải, định lượng gsm và đồng
          bộ đăng tải lên Web Storefront (Đang có <?= count($fabrics ?? []) ?> mẫu vải).</p>
      </div>
      <!-- Buttons Group -->
      <div class="flex items-center space-x-2.5">
        <button
          class="px-3.5 py-2 bg-slate-900 hover:bg-slate-800 text-white font-semibold text-xs rounded-lg transition shadow-sm flex items-center space-x-1.5"
          id="btn-open-add-fabric" type="button">
          <i class="fa-solid fa-plus text-xs"></i>
          <span>Thêm Mẫu Vải Mới</span>
        </button>
      </div>
    </div>
    <!-- Quick Form Drawer/Panel for CRUD (Collapsible / Demo ready) -->
    <form action="<?= htmlspecialchars($routerUrl, ENT_QUOTES, 'UTF-8') ?>?action=<?= !empty($editingFabric) ? 'updateFabric' : 'storeFabric' ?>"
      class="bg-slate-50/70 border border-slate-200 rounded-xl p-4.5 space-y-3.5 transition"
      enctype="multipart/form-data" id="fabric-crud-form" method="POST">
      <div class="space-y-3.5" id="add-fabric-panel">
        <input id="input-ma-bien-the" name="ma_bien_the" type="hidden"
          value="<?= !empty($editingFabric) ? (int) $editingFabric['MaBienThe'] : '' ?>" />
        <input id="input-hinh-anh-macro" name="hinh_anh_macro" type="hidden"
          value="<?= !empty($editingFabric) ? htmlspecialchars((string) $editingFabric['HinhAnhMacro'], ENT_QUOTES, 'UTF-8') : '/hinhanh/fabric-cotton-beige.jpg' ?>" />
        <input accept="image/*" class="hidden" id="input-macro-file" name="macro_file" type="file" />
        <div class="flex items-center justify-between border-b border-slate-200 pb-2.5">
          <span class="text-xs font-bold text-slate-900 uppercase tracking-wider flex items-center gap-1.5"
            id="fabric-form-title">
            <i class="fa-solid fa-pen-to-square text-slate-600"></i>
            <?= !empty($editingFabric) ? 'Chỉnh Sửa Thông Số Mẫu Vải (SKU: ' . htmlspecialchars((string) $editingFabric['MaSKU'], ENT_QUOTES, 'UTF-8') . ')' : 'Nhập Thông Số Mẫu Vải Mới Cần Đăng Tải' ?>
          </span>
          <span class="text-[11px] text-slate-500">Ảnh tải lên sẽ đồng bộ hiển thị ngay trên Cửa hàng vải (Storefront)</span>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-12 gap-4 items-start">
          <!-- Khung xem trước ảnh vải trực quan -->
          <div class="md:col-span-3 lg:col-span-2 flex flex-col items-center gap-2">
            <div class="w-full aspect-square max-w-[140px] rounded-xl overflow-hidden border-2 border-dashed border-slate-300 bg-white shadow-xs relative group cursor-pointer"
                 onclick="document.getElementById('input-macro-file')?.click()" title="Bấm để chọn ảnh mẫu vải">
              <img id="fabric-macro-preview-img"
                   src="<?= !empty($editingFabric['ImageUrl']) ? htmlspecialchars((string) $editingFabric['ImageUrl'], ENT_QUOTES, 'UTF-8') : '/hinhanh/fabric-cotton-beige.jpg' ?>"
                   alt="Xem trước mẫu vải"
                   class="w-full h-full object-cover group-hover:scale-105 transition duration-300"
                   onerror="this.src='/hinhanh/fabric-cotton-beige.jpg'" />
              <div class="absolute inset-0 bg-slate-900/40 opacity-0 group-hover:opacity-100 transition flex flex-col items-center justify-center text-white text-[11px] font-bold gap-1">
                <i class="fa-solid fa-camera text-base"></i>
                <span>Đổi ảnh vải</span>
              </div>
            </div>
            <button
              class="w-full max-w-[140px] px-2.5 py-1.5 border border-slate-300 hover:border-slate-900 rounded-lg text-slate-700 hover:text-slate-900 bg-white flex items-center justify-center space-x-1.5 transition shadow-xs text-[11px] font-semibold"
              id="btn-pick-macro" type="button">
              <i class="fa-solid fa-upload text-[10px]"></i>
              <span>Chọn ảnh vải</span>
            </button>
            <span class="text-[10px] text-slate-400 text-center truncate w-full max-w-[140px]" id="selected-macro-label">
              <?= !empty($editingFabric['HinhAnhMacro']) ? htmlspecialchars(basename((string) $editingFabric['HinhAnhMacro']), ENT_QUOTES, 'UTF-8') : 'Ảnh mặc định' ?>
            </span>
          </div>

          <!-- Các ô nhập thông số vải -->
          <div class="md:col-span-9 lg:col-span-10 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 text-xs">
            <div>
              <label class="block text-[11px] font-semibold text-slate-600 mb-1">Mã Vải (SKU)</label>
              <input
                class="w-full bg-white border border-slate-200 rounded-lg px-2.5 py-2 text-slate-800 text-xs font-mono focus:border-slate-900 focus:ring-0 shadow-xs"
                id="input-ma-sku" name="ma_sku" required="" type="text"
                value="<?= !empty($editingFabric) ? htmlspecialchars((string) $editingFabric['MaSKU'], ENT_QUOTES, 'UTF-8') : 'VAI-LINEN-NEW' ?>" />
            </div>
            <div class="sm:col-span-2 lg:col-span-2">
              <label class="block text-[11px] font-semibold text-slate-600 mb-1">Tên Mẫu Vải &amp; Chất Liệu</label>
              <input
                class="w-full bg-white border border-slate-200 rounded-lg px-2.5 py-2 text-slate-800 text-xs focus:border-slate-900 focus:ring-0 shadow-xs"
                id="input-ten-sp" name="ten_sp" placeholder="VD: Linen Tưng Tự Nhiên Mộc" required="" type="text"
                value="<?= !empty($editingFabric) ? htmlspecialchars((string) $editingFabric['TenSP'], ENT_QUOTES, 'UTF-8') : '' ?>" />
            </div>
            <div>
              <label class="block text-[11px] font-semibold text-slate-600 mb-1">Màu Sắc &amp; Mã Màu</label>
              <div class="flex items-center gap-1.5">
                <input id="input-ma-mau-hex" name="ma_mau_hex" type="color"
                  class="w-9 h-8 p-0.5 rounded-lg border border-slate-200 bg-white cursor-pointer shrink-0"
                  value="<?= !empty($editingFabric['MaMauHex']) ? htmlspecialchars((string) $editingFabric['MaMauHex'], ENT_QUOTES, 'UTF-8') : '#e8dec8' ?>" />
                <input
                  class="w-full bg-white border border-slate-200 rounded-lg px-2.5 py-2 text-slate-800 text-xs focus:border-slate-900 focus:ring-0 shadow-xs"
                  id="input-mau-sac" name="mau_sac" placeholder="VD: Be Mộc" required="" type="text"
                  value="<?= !empty($editingFabric) ? htmlspecialchars((string) $editingFabric['MauSac'], ENT_QUOTES, 'UTF-8') : 'Be Mộc' ?>" />
              </div>
            </div>
            <div>
              <label class="block text-[11px] font-semibold text-slate-600 mb-1">Khổ Vải (Rộng)</label>
              <input
                class="w-full bg-white border border-slate-200 rounded-lg px-2.5 py-2 text-slate-800 text-xs focus:border-slate-900 focus:ring-0 shadow-xs"
                id="input-kho-vai" name="kho_vai" required="" type="text"
                value="<?= !empty($editingFabric) ? htmlspecialchars(preg_replace('/^Khổ\s+/i', '', (string) $editingFabric['KhoVai']), ENT_QUOTES, 'UTF-8') : '1m50' ?>" />
            </div>
            <div>
              <label class="block text-[11px] font-semibold text-slate-600 mb-1">Định Lượng (GSM)</label>
              <input
                class="w-full bg-white border border-slate-200 rounded-lg px-2.5 py-2 text-slate-800 text-xs focus:border-slate-900 focus:ring-0 shadow-xs"
                id="input-dinh-luong-gsm" name="dinh_luong_gsm" required="" type="text"
                value="<?= !empty($editingFabric) ? htmlspecialchars((string) $editingFabric['DinhLuongGSM'], ENT_QUOTES, 'UTF-8') : '220 gsm' ?>" />
            </div>
            <div>
              <label class="block text-[11px] font-semibold text-slate-600 mb-1">Giá Bán / Mét (VNĐ)</label>
              <input
                class="w-full bg-white border border-slate-200 rounded-lg px-2.5 py-2 text-slate-800 text-xs font-bold focus:border-slate-900 focus:ring-0 shadow-xs"
                id="input-don-gia" min="0" name="don_gia" required="" step="1000" type="number"
                value="<?= !empty($editingFabric) ? (int) $editingFabric['DonGia'] : 185000 ?>" />
            </div>
            <div>
              <label class="block text-[11px] font-semibold text-slate-600 mb-1">Tồn Kho (Mét)</label>
              <input
                class="w-full bg-white border border-slate-200 rounded-lg px-2.5 py-2 text-slate-800 text-xs font-mono focus:border-slate-900 focus:ring-0 shadow-xs"
                id="input-so-luong-ton" min="0" name="so_luong_ton" required="" step="0.5" type="number"
                value="<?= !empty($editingFabric) ? (float) $editingFabric['SoLuongTon'] : 350 ?>" />
            </div>
          </div>
        </div>
        <div class="flex items-center justify-end gap-2 pt-2 border-t border-slate-200/70">
          <button
            class="px-3.5 py-2 bg-white hover:bg-slate-100 text-slate-700 font-semibold rounded-lg text-xs border border-slate-200"
            onclick="resetFabricForm()" type="button">Đặt lại / Hủy</button>
          <button
            class="px-5 py-2 bg-slate-900 hover:bg-indigo-600 text-white font-bold rounded-lg text-xs shadow-sm transition"
            id="btn-submit-fabric"
            type="submit"><?= !empty($editingFabric) ? 'Cập Nhật Lên Web Store' : 'Đăng Lên Web Store' ?></button>
        </div>
      </div>
    </form>
    <!-- Fabrics Table (CRUD Display với ảnh mẫu vải trực quan) -->
    <div class="overflow-x-auto max-h-[460px] overflow-y-auto rounded-xl border border-slate-200 shadow-sm">
      <table class="w-full text-left text-xs" data-purpose="fabric-list-table">
        <thead
          class="bg-slate-50 sticky top-0 z-10 uppercase text-[10px] text-slate-500 font-semibold border-b border-slate-200 tracking-wider">
          <tr>
            <th class="py-3 px-3.5">Ảnh &amp; Chất Liệu Vải</th>
            <th class="py-3 px-3.5 whitespace-nowrap">Mã SKU</th>
            <th class="py-3 px-3.5 whitespace-nowrap">Thông Số Kỹ Thuật</th>
            <th class="py-3 px-3.5 whitespace-nowrap">Màu Sắc</th>
            <th class="py-3 px-3.5 whitespace-nowrap">Giá Bán / Mét</th>
            <th class="py-3 px-3.5 whitespace-nowrap">Tồn Kho (Mét)</th>
            <th class="py-3 px-3.5 whitespace-nowrap min-w-[125px]">Trạng Thái</th>
            <th class="py-3 px-3.5 text-right whitespace-nowrap">Thao Tác</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-100 text-slate-700 bg-white">
          <?php if (!empty($fabrics)): ?>
            <?php foreach ($fabrics as $fabric): ?>
              <?php
              $tonKho = (float) ($fabric['SoLuongTon'] ?? 0);
              $trangThaiWeb = (string) ($fabric['TrangThaiWeb'] ?? 'Đang bán Web');
              $maMauHex = (string) ($fabric['MaMauHex'] ?: '#e8dec8');
              $imgUrl = (string) ($fabric['ImageUrl'] ?? '/hinhanh/fabric-cotton-beige.jpg');
              $dotBorderClass = strtolower($maMauHex) === '#334155' ? 'border-slate-400' : 'border-slate-300';
              $jsonFabric = htmlspecialchars(json_encode($fabric, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
              $fabricQuickStatus = ($trangThaiWeb === 'Đang bán Web' && $tonKho >= 20) ? 'active' : 'low';
              $stockBarPct = min(100, max(0, (int) round(($tonKho / max(100.0, (float) ($fabric['DoDaiBanDau'] ?? 100))) * 100)));
              $stockBarColor = $tonKho <= 0 ? 'bg-rose-500' : ($tonKho < 20 ? 'bg-amber-500' : 'bg-emerald-500');
              ?>
              <tr class="fabric-row-item hover:bg-slate-50/80 transition" data-fabric-status="<?= $fabricQuickStatus ?>">
                <td class="py-2.5 px-3.5">
                  <div class="flex items-center gap-3">
                    <a href="<?= htmlspecialchars($imgUrl, ENT_QUOTES, 'UTF-8') ?>" target="_blank"
                       class="w-12 h-12 rounded-xl overflow-hidden border border-slate-200 bg-slate-100 shrink-0 shadow-xs block group">
                      <img src="<?= htmlspecialchars($imgUrl, ENT_QUOTES, 'UTF-8') ?>"
                           alt="<?= htmlspecialchars((string) $fabric['TenSP'], ENT_QUOTES, 'UTF-8') ?>"
                           class="w-full h-full object-cover group-hover:scale-110 transition duration-300"
                           onerror="this.src='/hinhanh/fabric-cotton-beige.jpg'" />
                    </a>
                    <div class="min-w-0">
                      <div class="font-bold text-slate-900 text-xs leading-snug"><?= htmlspecialchars((string) $fabric['TenSP'], ENT_QUOTES, 'UTF-8') ?></div>
                      <div class="text-[10px] text-slate-400 mt-0.5"><?= htmlspecialchars((string) ($fabric['NhomSP'] ?? 'Vải Thiết Kế'), ENT_QUOTES, 'UTF-8') ?></div>
                    </div>
                  </div>
                </td>
                <td class="py-2.5 px-3.5 font-mono font-bold text-slate-900 whitespace-nowrap">
                  <span class="px-2 py-0.5 rounded bg-slate-100 border border-slate-200 text-[11px]"><?= htmlspecialchars((string) $fabric['MaSKU'], ENT_QUOTES, 'UTF-8') ?></span>
                </td>
                <td class="py-2.5 px-3.5 text-slate-500 whitespace-nowrap">
                  <?= htmlspecialchars((string) $fabric['KhoVai'], ENT_QUOTES, 'UTF-8') ?> &bull;
                  <?= htmlspecialchars((string) $fabric['DinhLuongGSM'], ENT_QUOTES, 'UTF-8') ?>
                </td>
                <td class="py-2.5 px-3.5 whitespace-nowrap">
                  <span
                    class="inline-flex items-center whitespace-nowrap space-x-1.5 px-2.5 py-1 rounded-full bg-slate-50 border border-slate-200 text-[11px] text-slate-700 font-medium">
                    <span class="w-3 h-3 rounded-full inline-block flex-shrink-0 border <?= $dotBorderClass ?>"
                      style="background-color: <?= htmlspecialchars($maMauHex, ENT_QUOTES, 'UTF-8') ?>;"></span>
                    <span><?= htmlspecialchars((string) $fabric['MauSac'], ENT_QUOTES, 'UTF-8') ?></span>
                  </span>
                </td>
                <td class="py-2.5 px-3.5 font-extrabold text-slate-900 whitespace-nowrap">
                  <?= number_format((float) $fabric['DonGia'], 0, ',', '.') ?>₫
                </td>
                <td class="py-2.5 px-3.5 whitespace-nowrap min-w-[115px]">
                  <div class="flex items-center justify-between font-mono text-[11px] font-bold <?= $tonKho <= 0 ? 'text-rose-600' : ($tonKho < 20 ? 'text-amber-700' : 'text-emerald-700') ?>">
                    <span><?= number_format($tonKho, 1, '.', '') ?> m</span>
                    <?php if ($tonKho > 0 && $tonKho < 20): ?><span class="text-[9px] text-amber-600">Sắp hết</span><?php endif; ?>
                  </div>
                  <div class="w-full h-1.5 bg-slate-100 rounded-full overflow-hidden mt-1">
                    <div class="h-full <?= $stockBarColor ?> rounded-full" style="width: <?= $stockBarPct ?>%"></div>
                  </div>
                </td>
                <td class="py-2.5 px-3.5 whitespace-nowrap min-w-[125px]">
                  <?php if ($trangThaiWeb === 'Đang bán Web' && $tonKho > 0): ?>
                    <span
                      class="inline-flex items-center justify-center whitespace-nowrap px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">Đang bán Web</span>
                  <?php else: ?>
                    <span
                      class="inline-flex items-center justify-center whitespace-nowrap px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-rose-50 text-rose-700 border border-rose-200"><?= htmlspecialchars($trangThaiWeb !== 'Đang bán Web' ? $trangThaiWeb : 'Tạm Hết Hàng', ENT_QUOTES, 'UTF-8') ?></span>
                  <?php endif; ?>
                </td>
                <td class="py-2.5 px-3.5 text-right space-x-1 whitespace-nowrap">
                  <a class="inline-flex items-center justify-center w-7 h-7 hover:bg-indigo-50 rounded-lg text-indigo-600 transition"
                    href="/index.php?module=storefront&amp;page=detail&amp;id=<?= (int) $fabric['MaBienThe'] ?>"
                    target="_blank"
                    title="Xem trên Cửa hàng vải"><i class="fa-solid fa-arrow-up-right-from-square text-[11px]"></i></a>
                  <button class="inline-flex items-center justify-center w-7 h-7 hover:bg-slate-100 rounded-lg text-slate-700 hover:text-slate-900 transition"
                    onclick='populateEditFabric(<?= $jsonFabric ?>)' title="Chỉnh sửa" type="button"><i
                      class="fa-solid fa-pen text-[11px]"></i></button>
                  <a class="inline-flex items-center justify-center w-7 h-7 hover:bg-rose-50 rounded-lg text-rose-500 hover:text-rose-700 transition"
                    href="<?= htmlspecialchars($routerUrl, ENT_QUOTES, 'UTF-8') ?>?action=deleteFabric&amp;id=<?= (int) $fabric['MaBienThe'] ?>"
                    onclick="return confirm('Bạn có chắc chắn muốn xóa mẫu vải <?= htmlspecialchars((string) $fabric['MaSKU'], ENT_QUOTES, 'UTF-8') ?> khỏi hệ thống?');"
                    title="Xóa mẫu vải"><i class="fa-solid fa-trash text-[11px]"></i></a>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php else: ?>
            <tr>
              <td class="py-6 px-3.5 text-center text-slate-400" colspan="8">Chưa có mẫu vải nào trong danh mục Web Store.
              </td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </section>
  <!-- END: ProductFabricCRUD -->
  <!-- ========================================================================= -->
  <!-- SECTION C: 3. QUẢN LÝ VOUCHER & KHUYẾN MÃI (FULL LOGIC)                   -->
  <!-- ========================================================================= -->
  <section class="bg-white border border-slate-200 rounded-2xl p-5 sm:p-6 space-y-5 shadow-sm <?= $activeAdminPage === 'voucher-khuyen-mai' ? '' : 'hidden' ?>"
    data-admin-page="voucher-khuyen-mai" data-purpose="voucher-management" id="voucher-khuyen-mai">
    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-3.5">
      <div>
        <div class="flex items-center space-x-2">
          <span class="w-2.5 h-2.5 rounded-full bg-amber-500"></span>
          <h3 class="text-base font-bold text-slate-900 uppercase tracking-wide">3. Quản lý Voucher &amp; Khuyến Mãi</h3>
        </div>
        <p class="text-xs text-slate-500 mt-0.5">Thiết lập chặt chẽ: giá trị đơn tối thiểu, trần giảm tối đa (cho mã %), giới hạn lượt/khách hàng (theo tài khoản &amp; SĐT) và phạm vi loại đơn.</p>
      </div>
      <span class="text-xs bg-amber-50 text-amber-800 px-3 py-1 rounded-full font-bold border border-amber-200">
        <i class="fa-solid fa-tags mr-1"></i> <?= count($vouchers ?? []) ?> Mã khuyến mãi
      </span>
    </div>

    <!-- Form tạo Voucher với đầy đủ điều kiện -->
    <form action="<?= htmlspecialchars($routerUrl, ENT_QUOTES, 'UTF-8') ?>?action=storeVoucher"
      class="bg-slate-50/80 p-4 sm:p-5 rounded-xl border border-slate-200 space-y-4" method="POST">
      <div class="flex items-center justify-between">
        <span class="text-xs font-extrabold text-slate-900 uppercase tracking-wider"><i class="fa-solid fa-plus-circle text-amber-600 mr-1.5"></i>Tạo mã giảm giá mới</span>
        <span class="text-[11px] text-slate-500">Hệ thống tự động hoàn lượt nếu khách hủy đơn</span>
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 text-xs">
        <div>
          <label class="block text-[11px] font-semibold text-slate-600 mb-1">Mã Code *</label>
          <input
            class="w-full uppercase font-mono font-bold bg-white border border-slate-200 rounded-lg px-3 py-2 text-xs text-slate-900 shadow-xs focus:border-slate-900 focus:ring-0"
            name="ma_code" placeholder="VD: GIAM20" required type="text" />
        </div>
        <div>
          <label class="block text-[11px] font-semibold text-slate-600 mb-1">Tên chương trình</label>
          <input
            class="w-full bg-white border border-slate-200 rounded-lg px-3 py-2 text-xs text-slate-900 shadow-xs focus:border-slate-900 focus:ring-0"
            name="ten_chuong_trinh" placeholder="VD: Ưu đãi khách mới" type="text" />
        </div>
        <div>
          <label class="block text-[11px] font-semibold text-slate-600 mb-1">Mức giảm *</label>
          <div class="flex">
            <input
              class="w-full bg-white border border-slate-200 rounded-l-lg px-3 py-2 text-xs font-bold text-slate-900 shadow-xs focus:border-slate-900 focus:ring-0"
              min="1" name="gia_tri" placeholder="15" required step="any" type="number" />
            <select aria-label="Loại giảm giá"
              class="bg-slate-100 border border-l-0 border-slate-200 px-2.5 py-2 text-xs text-slate-800 rounded-r-lg font-bold focus:ring-0 focus:border-slate-900"
              name="loai_giam">
              <option value="%">%</option>
              <option value="VNĐ">VNĐ</option>
            </select>
          </div>
        </div>
        <div>
          <label class="block text-[11px] font-semibold text-slate-600 mb-1">Giảm tối đa (VNĐ, khi giảm %)</label>
          <input
            class="w-full bg-white border border-slate-200 rounded-lg px-3 py-2 text-xs text-slate-900 shadow-xs focus:border-slate-900 focus:ring-0"
            min="0" name="giam_toi_da" placeholder="0 = Không trần" step="5000" type="number" value="100000" />
        </div>

        <div>
          <label class="block text-[11px] font-semibold text-slate-600 mb-1">Đơn tối thiểu (VNĐ)</label>
          <input
            class="w-full bg-white border border-slate-200 rounded-lg px-3 py-2 text-xs text-slate-900 shadow-xs focus:border-slate-900 focus:ring-0"
            min="0" name="don_toi_thieu" placeholder="VD: 300000" step="10000" type="number" value="300000" />
        </div>
        <div>
          <label class="block text-[11px] font-semibold text-slate-600 mb-1">Tổng số lượt phát hành</label>
          <input
            class="w-full bg-white border border-slate-200 rounded-lg px-3 py-2 text-xs text-slate-900 shadow-xs focus:border-slate-900 focus:ring-0"
            min="1" name="gioi_han_luot" required type="number" value="100" />
        </div>
        <div>
          <label class="block text-[11px] font-semibold text-slate-600 mb-1">Tối đa lượt / mỗi khách</label>
          <input
            class="w-full bg-white border border-slate-200 rounded-lg px-3 py-2 text-xs font-bold text-indigo-700 shadow-xs focus:border-slate-900 focus:ring-0"
            min="1" name="gioi_han_moi_khach" required type="number" value="1" />
        </div>
        <div>
          <label class="block text-[11px] font-semibold text-slate-600 mb-1">Áp dụng cho loại đơn</label>
          <select name="ap_dung_loai_don"
            class="w-full bg-white border border-slate-200 rounded-lg px-3 py-2 text-xs font-semibold text-slate-800 shadow-xs focus:border-slate-900 focus:ring-0">
            <option value="all">Tất cả đơn (Vải &amp; Đặt may)</option>
            <option value="mua_vai">Chỉ đơn Mua vải</option>
            <option value="dat_may">Chỉ đơn Đặt may thành phẩm</option>
          </select>
        </div>
        <div class="sm:col-span-2 lg:col-span-4">
          <label class="block text-[11px] font-semibold text-slate-600 mb-1">
            Phạm vi sản phẩm / nhóm vải áp dụng <span class="font-normal text-slate-400">(Để trống = Toàn bộ cửa hàng; nhập nhóm vải hoặc mã vải cách nhau dấu phẩy để giới hạn như Shopee)</span>
          </label>
          <input
            class="w-full bg-white border border-slate-200 rounded-lg px-3 py-2 text-xs text-slate-900 shadow-xs focus:border-slate-900 focus:ring-0"
            list="voucher-product-suggestions"
            name="ap_dung_san_pham"
            placeholder="VD: Linen, Lụa hoặc #VAI-CT-12, #LN-55 (để trống nếu áp dụng mọi sản phẩm)"
            type="text" />
          <datalist id="voucher-product-suggestions">
            <option value="Linen">Chỉ các mẫu Vải Linen</option>
            <option value="Lụa">Chỉ các mẫu Vải Lụa / Satin</option>
            <option value="Cotton">Chỉ các mẫu Vải Cotton</option>
            <option value="Tweed">Chỉ các mẫu Vải Tweed / Dạ</option>
            <?php foreach (($fabrics ?? []) as $fabOpt): ?>
              <?php if (!empty($fabOpt['MaVaiCode'])): ?>
                <option value="<?= htmlspecialchars((string) $fabOpt['MaVaiCode'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars((string) ($fabOpt['TenSP'] ?? ''), ENT_QUOTES, 'UTF-8') ?></option>
              <?php endif; ?>
            <?php endforeach; ?>
          </datalist>
        </div>
      </div>

      <div class="flex flex-wrap items-center justify-between gap-3 pt-2 border-t border-slate-200/70">
        <div class="text-xs text-slate-600 flex items-center gap-2">
          <label class="font-semibold text-slate-600 flex items-center gap-1.5" for="input-voucher-expiry">
            <i class="fa-regular fa-calendar text-slate-400"></i>
            <span>Hạn sử dụng:</span>
          </label>
          <input
            class="bg-white border border-slate-200 rounded-lg px-3 py-1.5 text-xs text-slate-800 shadow-xs focus:border-slate-900 focus:ring-0 cursor-pointer"
            id="input-voucher-expiry" name="han_su_dung" type="date" value="<?= date('Y-m-d', strtotime('+30 days')) ?>" />
        </div>
        <button
          class="px-5 py-2 bg-slate-900 hover:bg-indigo-600 text-white font-bold rounded-xl text-xs transition shadow-sm flex items-center gap-1.5"
          type="submit">
          <i class="fa-solid fa-ticket"></i> Lưu &amp; Kích Hoạt Voucher
        </button>
      </div>
    </form>

    <!-- Danh sách Voucher hiện có -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-3 max-h-[420px] overflow-y-auto pr-1">
      <?php if (!empty($vouchers)): ?>
        <?php foreach ($vouchers as $voucher): ?>
          <?php
          $gioiHan = max(1, (int) ($voucher['GioiHanLuot'] ?? 100));
          $daDung = (int) ($voucher['SoLuotDaDung'] ?? 0);
          $percent = min(100, round(($daDung / $gioiHan) * 100, 1));
          $isPercentType = ((string) ($voucher['LoaiGiam'] ?? '%')) === '%';
          $isActive = (int) ($voucher['TrangThai'] ?? 1) === 1;
          $isExpired = !empty($voucher['IsExpired']);
          $isDepleted = !empty($voucher['IsDepleted']);
          $donMin = (float) ($voucher['DonToiThieu'] ?? 0);
          $giamMax = (float) ($voucher['GiamToiDa'] ?? 0);
          $perCust = (int) ($voucher['GioiHanMoiKhach'] ?? 1);
          $scope = (string) ($voucher['ApDungLoaiDon'] ?? 'all');
          $scopeText = $scope === 'mua_vai' ? 'Chỉ Mua vải' : ($scope === 'dat_may' ? 'Chỉ Đặt may' : 'Mọi đơn hàng');
          $scopeProduct = trim((string) ($voucher['ApDungSanPham'] ?? ''));
          $statusPill = !$isActive
            ? ['Tạm ngưng', 'bg-slate-100 text-slate-600 border-slate-200']
            : ($isExpired
              ? ['Hết hạn', 'bg-rose-50 text-rose-700 border-rose-200']
              : ($isDepleted
                ? ['Hết lượt', 'bg-amber-50 text-amber-700 border-amber-200']
                : ['Đang chạy', 'bg-emerald-50 text-emerald-700 border-emerald-200']));
          ?>
          <div class="voucher-card-item p-4 rounded-xl border <?= $isActive && !$isExpired ? 'bg-white border-slate-200' : 'bg-slate-50/70 border-slate-200 opacity-80' ?> flex flex-col justify-between gap-3 shadow-xs hover:border-slate-300 transition">
            <div class="flex items-start justify-between gap-2">
              <div class="space-y-1 min-w-0">
                <div class="flex flex-wrap items-center gap-1.5">
                  <span class="px-2.5 py-0.5 font-mono font-extrabold text-xs rounded-lg border <?= $isPercentType ? 'bg-amber-50 text-amber-800 border-amber-200' : 'bg-emerald-50 text-emerald-800 border-emerald-200' ?>">
                    <?= htmlspecialchars((string) $voucher['MaCode'], ENT_QUOTES, 'UTF-8') ?>
                  </span>
                  <span class="px-2 py-0.5 rounded-full border text-[10px] font-bold <?= $statusPill[1] ?>">
                    <?= $statusPill[0] ?>
                  </span>
                  <span class="text-xs font-extrabold text-slate-900">
                    <?= $isPercentType ? ('-' . rtrim(rtrim(number_format((float) $voucher['GiaTriVoucher'], 1, '.', ''), '0'), '.') . '%') : ('-' . number_format((float) $voucher['GiaTriVoucher'], 0, ',', '.') . '₫') ?>
                  </span>
                </div>
                <div class="text-xs font-semibold text-slate-800 truncate"><?= htmlspecialchars((string) $voucher['TenChuongTrinh'], ENT_QUOTES, 'UTF-8') ?></div>
                <div class="flex flex-wrap gap-1 pt-0.5">
                  <?php if ($donMin > 0): ?>
                    <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 text-[10px] font-medium">Đơn từ <?= number_format($donMin, 0, ',', '.') ?>₫</span>
                  <?php endif; ?>
                  <?php if ($isPercentType && $giamMax > 0): ?>
                    <span class="px-1.5 py-0.5 rounded bg-amber-50 text-amber-800 text-[10px] font-medium">Tối đa <?= number_format($giamMax, 0, ',', '.') ?>₫</span>
                  <?php endif; ?>
                  <span class="px-1.5 py-0.5 rounded bg-indigo-50 text-indigo-700 text-[10px] font-semibold"><?= $perCust ?> lượt/khách</span>
                  <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 text-[10px] font-medium"><?= $scopeText ?></span>
                  <?php if ($scopeProduct !== ''): ?>
                    <span class="px-1.5 py-0.5 rounded bg-purple-50 text-purple-700 border border-purple-200 text-[10px] font-bold">SP: <?= htmlspecialchars($scopeProduct, ENT_QUOTES, 'UTF-8') ?></span>
                  <?php else: ?>
                    <span class="px-1.5 py-0.5 rounded bg-emerald-50 text-emerald-700 text-[10px] font-medium">Toàn shop</span>
                  <?php endif; ?>
                  <?php if (!empty($voucher['HanSuDung'])): ?>
                    <span class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-500 text-[10px]">HSD <?= date('d/m/Y', strtotime((string) $voucher['HanSuDung'])) ?></span>
                  <?php endif; ?>
                </div>
              </div>

              <!-- Nút Bật/Tắt & Xóa -->
              <div class="flex items-center gap-1 shrink-0">
                <form method="POST" action="<?= htmlspecialchars($routerUrl, ENT_QUOTES, 'UTF-8') ?>?action=toggleVoucher">
                  <input type="hidden" name="ma_voucher" value="<?= (int) $voucher['MaVoucher'] ?>">
                  <button type="submit" title="<?= $isActive ? 'Tạm ngưng mã' : 'Kích hoạt lại' ?>"
                    class="px-2 py-1 rounded-lg text-[10px] font-bold border transition <?= $isActive ? 'border-amber-200 bg-amber-50 text-amber-800 hover:bg-amber-100' : 'border-emerald-200 bg-emerald-50 text-emerald-700 hover:bg-emerald-100' ?>">
                    <?= $isActive ? 'Tạm ngưng' : 'Mở lại' ?>
                  </button>
                </form>
                <form method="POST" action="<?= htmlspecialchars($routerUrl, ENT_QUOTES, 'UTF-8') ?>?action=deleteVoucher"
                      onsubmit="return confirm('Xóa vĩnh viễn mã voucher <?= htmlspecialchars((string) $voucher['MaCode'], ENT_QUOTES, 'UTF-8') ?>?')">
                  <input type="hidden" name="ma_voucher" value="<?= (int) $voucher['MaVoucher'] ?>">
                  <button type="submit" title="Xóa voucher" class="w-7 h-7 rounded-lg border border-rose-200 bg-rose-50 hover:bg-rose-100 text-rose-600 flex items-center justify-center transition">
                    <i class="fa-solid fa-trash text-[10px]"></i>
                  </button>
                </form>
              </div>
            </div>

            <div class="space-y-1">
              <div class="flex justify-between text-[11px]">
                <span class="text-slate-500">Đã sử dụng</span>
                <span class="font-mono font-bold text-slate-800"><?= $daDung ?> / <?= $gioiHan ?> lượt (<?= $percent ?>%)</span>
              </div>
              <div class="w-full bg-slate-100 h-1.5 rounded-full overflow-hidden">
                <div class="<?= $isActive ? 'bg-slate-900' : 'bg-slate-400' ?> h-1.5 rounded-full" style="width: <?= $percent ?>%"></div>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      <?php else: ?>
        <div class="lg:col-span-2 p-6 rounded-xl bg-slate-50 border border-dashed border-slate-200 text-center text-xs text-slate-400">
          Chưa có mã khuyến mãi nào. Hãy tạo mã voucher đầu tiên ở khung trên.
        </div>
      <?php endif; ?>
    </div>
  </section>
  <!-- END: VoucherManagement -->

  <!-- SECTION 4: QUẢN LÝ HOẠT ĐỘNG & DUYỆT ĐỐI TÁC THỢ MAY (AFFILIATE NETWORK) -->
  <section class="space-y-6 <?= $activeAdminPage === 'duyet-affiliate' ? '' : 'hidden' ?>" data-admin-page="duyet-affiliate" id="duyet-affiliate">

    <!-- KHUNG 1: DUYỆT ĐƠN ĐĂNG KÝ THỢ MAY CHỜ DUYỆT -->
    <div class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 space-y-4 shadow-sm">
      <div class="flex flex-wrap items-center justify-between gap-3 pb-3 border-b border-slate-100">
        <div class="flex flex-wrap items-center gap-2.5">
          <span class="w-2.5 h-2.5 rounded-full bg-indigo-600"></span>
          <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wide">1. Duyệt Đăng Ký Thợ May Chờ Xử Lý</h3>
          <span id="badgeAffCount" class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-indigo-50 text-indigo-700 border border-indigo-200">0 Đơn chờ</span>
        </div>
        <button type="button" onclick="refreshAllAffiliateAdmin()" class="px-3 py-1.5 text-xs font-semibold rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 transition flex items-center gap-1.5">
          <i class="fa-solid fa-arrows-rotate text-[11px]"></i> Làm mới toàn bộ
        </button>
      </div>

      <div class="overflow-x-auto rounded-xl border border-slate-200">
        <table class="w-full text-left text-xs text-slate-600">
          <thead class="bg-slate-50 text-slate-700 uppercase font-bold text-[11px] border-b border-slate-200">
            <tr>
              <th class="px-4 py-3">Mã ĐK</th>
              <th class="px-4 py-3">Họ Tên Thợ May</th>
              <th class="px-4 py-3">Email</th>
              <th class="px-4 py-3">Số Điện Thoại</th>
              <th class="px-4 py-3">Ngày Đăng Ký</th>
              <th class="px-4 py-3">Trạng Thái</th>
              <th class="px-4 py-3 text-right">Thao Tác</th>
            </tr>
          </thead>
          <tbody id="affiliateTableBody" class="divide-y divide-slate-100">
            <tr>
              <td colspan="7" class="px-4 py-6 text-center text-slate-400">
                <i class="fa-solid fa-spinner fa-spin mr-1"></i> Đang tải danh sách đơn chờ duyệt...
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- KHUNG 2: QUẢN LÝ HOẠT ĐỘNG ĐỐI TÁC THỢ MAY -->
    <div class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 space-y-4 shadow-sm">
      <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3 pb-3 border-b border-slate-100">
        <div>
          <div class="flex items-center gap-2">
            <span class="w-2.5 h-2.5 rounded-full bg-emerald-600"></span>
            <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wide">2. Quản Lý Hoạt Động Đối Tác Thợ May</h3>
            <span id="badgePartnerCount" class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">0 Đối tác</span>
          </div>
          <p class="text-xs text-slate-500 mt-1">Theo dõi hiệu suất đăng Lookbook, đơn may, doanh thu hoa hồng, cập nhật cấp bậc và tạm khóa / mở khóa tài khoản thợ may.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
          <div class="relative">
            <i class="fa-solid fa-magnifying-glass text-[11px] text-slate-400 absolute left-3 top-1/2 -translate-y-1/2"></i>
            <input type="search" id="partnerSearchInput" placeholder="Tìm tên, tiệm, mã Affiliate..."
                   class="pl-8 pr-3 py-1.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-slate-900 focus:ring-0 text-xs w-52">
          </div>
          <select id="partnerStatusFilter" class="rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 focus:border-slate-900 focus:ring-0">
            <option value="all">Mọi trạng thái</option>
            <option value="active">Đang hoạt động</option>
            <option value="locked">Đang tạm khóa</option>
          </select>
        </div>
      </div>

      <!-- 4 thẻ tóm tắt hoạt động -->
      <div class="grid grid-cols-2 lg:grid-cols-4 gap-3" id="partnerSummaryGrid">
        <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-3.5">
          <div class="text-[10px] font-bold uppercase tracking-wider text-slate-500">Tổng đối tác</div>
          <div id="kpiPartnerTotal" class="text-xl font-extrabold text-slate-900 mt-1">0</div>
          <div id="kpiPartnerActiveNote" class="text-[11px] text-emerald-700 font-semibold mt-0.5">0 hoạt động · 0 khóa</div>
        </div>
        <div class="rounded-xl border border-indigo-200/80 bg-indigo-50/40 p-3.5">
          <div class="text-[10px] font-bold uppercase tracking-wider text-indigo-700">Lookbook đang bán</div>
          <div id="kpiPartnerLookbooks" class="text-xl font-extrabold text-indigo-900 mt-1">0</div>
          <div id="kpiPartnerPendingLb" class="text-[11px] text-slate-500 mt-0.5">0 bài đang chờ duyệt</div>
        </div>
        <div class="rounded-xl border border-emerald-200/80 bg-emerald-50/40 p-3.5">
          <div class="text-[10px] font-bold uppercase tracking-wider text-emerald-700">Đơn đặt may hoàn tất</div>
          <div id="kpiPartnerTailorOrders" class="text-xl font-extrabold text-emerald-900 mt-1">0</div>
          <div id="kpiPartnerActiveOrders" class="text-[11px] text-slate-500 mt-0.5">0 đơn đang thực hiện</div>
        </div>
        <div class="rounded-xl border border-amber-200/80 bg-amber-50/40 p-3.5">
          <div class="text-[10px] font-bold uppercase tracking-wider text-amber-800">Tổng số dư ví chờ rút</div>
          <div id="kpiPartnerWalletSum" class="text-xl font-extrabold text-slate-900 mt-1">0₫</div>
          <div id="kpiPartnerPendingWd" class="text-[11px] text-amber-700 font-semibold mt-0.5">0 lệnh rút chờ xử lý</div>
        </div>
      </div>

      <div class="overflow-x-auto max-h-[460px] overflow-y-auto rounded-xl border border-slate-200">
        <table class="w-full text-left text-xs text-slate-600">
          <thead class="bg-slate-50 sticky top-0 z-10 text-slate-700 uppercase font-bold text-[10px] border-b border-slate-200 tracking-wider">
            <tr>
              <th class="px-3.5 py-3">Thợ May / Tiệm May</th>
              <th class="px-3.5 py-3 whitespace-nowrap">Mã Affiliate &amp; Cấp Bậc</th>
              <th class="px-3.5 py-3 text-center whitespace-nowrap">Lookbook</th>
              <th class="px-3.5 py-3 text-center whitespace-nowrap">Đơn May</th>
              <th class="px-3.5 py-3 text-right whitespace-nowrap">Thu Nhập &amp; Ví</th>
              <th class="px-3.5 py-3 text-center whitespace-nowrap">Trạng Thái</th>
              <th class="px-3.5 py-3 text-right whitespace-nowrap">Quản Lý</th>
            </tr>
          </thead>
          <tbody id="partnerActivityTableBody" class="divide-y divide-slate-100 bg-white">
            <tr>
              <td colspan="7" class="px-4 py-6 text-center text-slate-400">
                <i class="fa-solid fa-spinner fa-spin mr-1"></i> Đang tải hoạt động đối tác thợ may...
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- KHUNG 3: LỊCH SỬ ĐĂNG KÝ THỢ MAY (TẤT CẢ TRẠNG THÁI) -->
    <div class="bg-white rounded-2xl border border-slate-200 p-5 sm:p-6 space-y-4 shadow-sm">
      <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3 pb-3 border-b border-slate-100">
        <div>
          <div class="flex items-center gap-2">
            <span class="w-2.5 h-2.5 rounded-full bg-slate-900"></span>
            <h3 class="text-sm font-bold text-slate-900 uppercase tracking-wide">3. Lịch Sử Đăng Ký Đối Tác Thợ May</h3>
            <span id="badgeAffHistCount" class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-slate-100 text-slate-700">0 Hồ sơ</span>
          </div>
          <p class="text-xs text-slate-500 mt-1">Lưu lại toàn bộ hồ sơ đăng ký thợ may đã duyệt, bị từ chối hoặc chưa xác thực email để tra cứu và đối soát.</p>
        </div>
        <div class="flex flex-wrap items-center gap-1.5" id="affHistoryFilterTabs">
          <button type="button" data-aff-hist="all" class="aff-hist-tab rounded-lg bg-slate-900 px-2.5 py-1.5 text-[11px] font-bold text-white">Tất cả <span data-aff-hist-count="all"></span></button>
          <button type="button" data-aff-hist="Đã duyệt" class="aff-hist-tab rounded-lg bg-emerald-50 border border-emerald-200 px-2.5 py-1.5 text-[11px] font-bold text-emerald-700 hover:bg-emerald-100">Đã duyệt <span data-aff-hist-count="Đã duyệt"></span></button>
          <button type="button" data-aff-hist="Chờ duyệt" class="aff-hist-tab rounded-lg bg-amber-50 border border-amber-200 px-2.5 py-1.5 text-[11px] font-bold text-amber-700 hover:bg-amber-100">Chờ duyệt <span data-aff-hist-count="Chờ duyệt"></span></button>
          <button type="button" data-aff-hist="Chờ xác thực email" class="aff-hist-tab rounded-lg bg-sky-50 border border-sky-200 px-2.5 py-1.5 text-[11px] font-bold text-sky-700 hover:bg-sky-100">Chờ xác thực mail <span data-aff-hist-count="Chờ xác thực email"></span></button>
          <button type="button" data-aff-hist="Từ chối" class="aff-hist-tab rounded-lg bg-rose-50 border border-rose-200 px-2.5 py-1.5 text-[11px] font-bold text-rose-700 hover:bg-rose-100">Từ chối <span data-aff-hist-count="Từ chối"></span></button>
        </div>
      </div>

      <div class="overflow-x-auto max-h-[380px] overflow-y-auto rounded-xl border border-slate-200">
        <table class="w-full text-left text-xs text-slate-600">
          <thead class="bg-slate-50 sticky top-0 z-10 text-slate-700 uppercase font-bold text-[10px] border-b border-slate-200 tracking-wider">
            <tr>
              <th class="px-4 py-3">Mã ĐK</th>
              <th class="px-4 py-3">Họ Tên Thợ May</th>
              <th class="px-4 py-3">Email / SĐT</th>
              <th class="px-4 py-3 whitespace-nowrap">Ngày Đăng Ký</th>
              <th class="px-4 py-3 whitespace-nowrap">Trạng Thái</th>
              <th class="px-4 py-3">Ghi Chú / Lý Do Xử Lý</th>
            </tr>
          </thead>
          <tbody id="affiliateHistoryTableBody" class="divide-y divide-slate-100 bg-white">
            <tr>
              <td colspan="6" class="px-4 py-6 text-center text-slate-400">
                <i class="fa-solid fa-spinner fa-spin mr-1"></i> Đang tải lịch sử đăng ký thợ may...
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </section>

    <script>
      (() => {
        const box = document.getElementById('adminOnlineOrders');
        const tabsWrap = document.getElementById('adminOrderTabs');
        if (!box) return;
        let onlineOrders = [];
        let activeTab = 'all';
        const esc = value => String(value ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
        const money = value => new Intl.NumberFormat('vi-VN').format(Math.round(Number(value) || 0)) + 'đ';
        const statusNames = {
          cho_thanh_toan:'Chờ thanh toán',
          dang_xu_ly:'Đang xử lý / May',
          da_thanh_toan:'Đã thanh toán',
          da_may_xong:'Thợ đã may xong · Chờ kho nhận',
          dang_dong_goi:'Đang đóng gói',
          da_van_chuyen:'Đã bàn giao ĐVVC',
          dang_giao:'Đang giao khách',
          cho_khach_xac_nhan:'ĐVVC đã giao · Chờ khách',
          khieu_nai:'Đang khiếu nại / Trả hàng',
          da_hoan_tien:'Đã hoàn tiền',
          da_giao:'Hoàn tất & Đã lưu HĐ',
          hoan_tat:'Hoàn tất & Đã lưu HĐ',
          da_huy:'Đã hủy'
        };
        const statusClasses = {
          cho_thanh_toan:'bg-amber-50 text-amber-700 border-amber-200',
          dang_xu_ly:'bg-blue-50 text-blue-700 border-blue-200',
          da_thanh_toan:'bg-indigo-50 text-indigo-700 border-indigo-200',
          da_may_xong:'bg-fuchsia-50 text-fuchsia-700 border-fuchsia-200',
          dang_dong_goi:'bg-sky-50 text-sky-700 border-sky-200',
          da_van_chuyen:'bg-cyan-50 text-cyan-700 border-cyan-200',
          dang_giao:'bg-violet-50 text-violet-700 border-violet-200',
          cho_khach_xac_nhan:'bg-teal-50 text-teal-800 border-teal-300',
          khieu_nai:'bg-orange-50 text-orange-800 border-orange-300',
          da_hoan_tien:'bg-slate-100 text-slate-700 border-slate-300',
          da_giao:'bg-emerald-50 text-emerald-700 border-emerald-200',
          hoan_tat:'bg-emerald-50 text-emerald-700 border-emerald-200',
          da_huy:'bg-rose-50 text-rose-700 border-rose-200'
        };
        const shipping = {economy:['Tiết kiệm',6],standard:['Tiêu chuẩn',4],express:['Hỏa tốc',2]};

        function headers(json = false) {
          return {...(json ? {'Content-Type':'application/json'} : {}), Accept:'application/json'};
        }

        const historyBody = document.getElementById('adminOnlineOrderHistoryBody');
        const historySummaryBadge = document.getElementById('orderHistorySummaryBadge');
        const histFilteredStats = document.getElementById('orderHistFilteredStats');
        const histSearchEl = document.getElementById('orderHistSearch');
        const histStatusEl = document.getElementById('orderHistStatusFilter');
        const histTypeEl = document.getElementById('orderHistTypeFilter');
        const histPayEl = document.getElementById('orderHistPayFilter');
        const histCarrierEl = document.getElementById('orderHistCarrierFilter');
        const histDateFromEl = document.getElementById('orderHistDateFrom');
        const histDateToEl = document.getElementById('orderHistDateTo');
        const histSortEl = document.getElementById('orderHistSort');
        const histResetBtn = document.getElementById('orderHistResetBtn');

        function isHistoryStatus(st) {
          return st === 'da_giao' || st === 'hoan_tat' || st === 'da_huy' || st === 'da_hoan_tien';
        }

        function matchTab(order, tab) {
          const st = order.TrangThai || '';
          if (isHistoryStatus(st)) return false;
          if (tab === 'all') return true;
          if (tab === 'cho_xu_ly') return st === 'da_thanh_toan' || st === 'dang_xu_ly';
          return st === tab;
        }

        function updateCounts() {
          ['all','cho_thanh_toan','cho_xu_ly','da_may_xong','dang_dong_goi','da_van_chuyen','dang_giao','cho_khach_xac_nhan','khieu_nai'].forEach(key => {
            const el = document.querySelector(`[data-tab-count="${key}"]`);
            if (!el) return;
            const c = onlineOrders.filter(o => matchTab(o, key)).length;
            el.textContent = c > 0 ? `(${c})` : '';
          });
        }

        function renderHistory() {
          if (!historyBody) return;
          const historyAll = onlineOrders.filter(o => isHistoryStatus(o.TrangThai || ''));
          const doneCnt = historyAll.filter(o => o.TrangThai === 'da_giao' || o.TrangThai === 'hoan_tat').length;
          const cancelCnt = historyAll.filter(o => o.TrangThai === 'da_huy').length;
          const refundCnt = historyAll.filter(o => o.TrangThai === 'da_hoan_tien').length;

          if (historySummaryBadge) {
            historySummaryBadge.textContent = `${historyAll.length} đơn · ${doneCnt} hoàn tất · ${cancelCnt} hủy · ${refundCnt} hoàn tiền`;
          }

          const q = (histSearchEl?.value || '').trim().toLowerCase();
          const stFilter = histStatusEl?.value || 'all';
          const typeFilter = histTypeEl?.value || 'all';
          const payFilter = histPayEl?.value || 'all';
          const carrierFilter = histCarrierEl?.value || 'all';
          const dFrom = histDateFromEl?.value || '';
          const dTo = histDateToEl?.value || '';
          const sortMode = histSortEl?.value || 'newest';

          const filtered = historyAll.filter(o => {
            const st = o.TrangThai || '';
            if (stFilter === 'completed' && st !== 'da_giao' && st !== 'hoan_tat') return false;
            if (stFilter === 'da_huy' && st !== 'da_huy') return false;
            if (stFilter === 'da_hoan_tien' && st !== 'da_hoan_tien') return false;

            const loai = o.LoaiDon === 'dat_may' ? 'dat_may' : 'mua_vai';
            if (typeFilter !== 'all' && loai !== typeFilter) return false;

            const pay = String(o.PhuongThucThanhToan || '').toLowerCase() === 'cod' ? 'cod' : 'vietqr';
            if (payFilter !== 'all' && pay !== payFilter) return false;

            const dvvc = String(o.DonViVanChuyen || '').trim();
            if (carrierFilter === '__none__' && dvvc !== '') return false;
            if (carrierFilter !== 'all' && carrierFilter !== '__none__' && dvvc !== carrierFilter) return false;

            const dateStr = String(o.NgayGiaoThanhCong || o.NgayHuy || o.NgayCapNhat || o.NgayTao || '').slice(0, 10);
            if (dFrom && dateStr && dateStr < dFrom) return false;
            if (dTo && dateStr && dateStr > dTo) return false;

            if (q) {
              const itemsSearch = (o.items || []).map(it => it.TenSP || '').join(' ');
              const hay = [
                '#' + (o.MaDon || ''),
                o.MaDon || '',
                o.invoice?.SoHoaDon || '',
                o.TenKH || '',
                o.SDT || '',
                o.MaVanDon || '',
                o.DonViVanChuyen || '',
                o.LyDoHuy || '',
                itemsSearch
              ].join(' ').toLowerCase();
              if (!hay.includes(q)) return false;
            }
            return true;
          });

          filtered.sort((a, b) => {
            if (sortMode === 'amount_desc') return (Number(b.TongThanhToan) || 0) - (Number(a.TongThanhToan) || 0);
            if (sortMode === 'amount_asc') return (Number(a.TongThanhToan) || 0) - (Number(b.TongThanhToan) || 0);
            const tA = String(a.NgayGiaoThanhCong || a.NgayHuy || a.NgayCapNhat || a.NgayTao || '');
            const tB = String(b.NgayGiaoThanhCong || b.NgayHuy || b.NgayCapNhat || b.NgayTao || '');
            return sortMode === 'oldest' ? tA.localeCompare(tB) : tB.localeCompare(tA);
          });

          const totalFilteredAmt = filtered.reduce((acc, o) => acc + (Number(o.TongThanhToan) || 0), 0);
          if (histFilteredStats) {
            histFilteredStats.textContent = `Hiển thị: ${filtered.length}/${historyAll.length} đơn · ${money(totalFilteredAmt)}`;
          }

          if (!filtered.length) {
            historyBody.innerHTML = '<tr><td colspan="7" class="p-6 text-center text-slate-400">Không có đơn hàng nào trong lịch sử khớp bộ lọc hiện tại.</td></tr>';
            return;
          }

          historyBody.innerHTML = filtered.map(o => {
            const st = o.TrangThai || '';
            const isCompleted = st === 'da_giao' || st === 'hoan_tat';
            const isTailoring = o.LoaiDon === 'dat_may';
            const isCod = String(o.PhuongThucThanhToan || '').toLowerCase() === 'cod';
            const itemsText = (o.items || []).map(item => {
              const isLabor = item.LoaiHang === 'cong_may';
              const qty = isLabor ? (Number(item.SoLuong) || Number(item.SoMet) || 1) : (Number(item.SoMet) || 0);
              const unit = item.DonViTinh || (isLabor ? 'bộ' : 'm');
              return `${esc(item.TenSP)} (${qty}${esc(unit)})`;
            }).join(' · ');
            const finishedAt = o.NgayGiaoThanhCong || o.NgayHuy || o.NgayCapNhat || o.NgayTao || '—';
            const subNote = st === 'da_huy'
              ? `<div class="mt-0.5 text-[10px] text-rose-700 font-semibold"><i class="fa-solid fa-ban mr-1"></i>${esc(o.LyDoHuy || 'Đơn đã hủy')}</div>`
              : (st === 'da_hoan_tien'
                ? `<div class="mt-0.5 text-[10px] text-slate-500 font-semibold"><i class="fa-solid fa-rotate-left mr-1 text-amber-600"></i>Đã duyệt hoàn tiền${o.returnRequest?.MaVoucherHoan ? ' · Voucher ' + esc(o.returnRequest.MaVoucherHoan) : ''}</div>`
                : (o.MaVanDon ? `<div class="mt-0.5 text-[10px] text-cyan-800 font-mono">${esc(o.DonViVanChuyen || 'ĐVVC')} · ${esc(o.MaVanDon)}</div>` : ''));

            const actionCell = isCompleted
              ? `<a href="/index.php?module=success&code=${encodeURIComponent(o.MaDon)}" target="_blank" class="inline-flex items-center gap-1 rounded-lg bg-slate-900 hover:bg-indigo-600 px-2.5 py-1.5 text-[10px] font-bold text-white transition"><i class="fa-solid fa-print"></i>Hóa đơn</a>`
              : `<a href="/index.php?module=success&code=${encodeURIComponent(o.MaDon)}" target="_blank" class="inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-white hover:border-slate-900 px-2.5 py-1.5 text-[10px] font-bold text-slate-700 transition">Chi tiết</a>`;

            return `<tr class="hover:bg-slate-50/70 transition">
              <td class="p-3 pl-4 whitespace-nowrap">
                <div class="font-mono font-extrabold text-slate-900">#${esc(o.MaDon)}</div>
                ${o.invoice?.SoHoaDon ? `<div class="font-mono text-[10px] font-bold text-emerald-700"><i class="fa-solid fa-file-invoice mr-1"></i>${esc(o.invoice.SoHoaDon)}</div>` : ''}
                <div class="mt-0.5 flex items-center gap-1">
                  <span class="rounded px-1.5 py-0.5 text-[9px] font-bold ${isTailoring ? 'bg-emerald-50 text-emerald-700' : 'bg-indigo-50 text-indigo-700'}">${isTailoring ? 'Đặt may' : 'Mua vải'}</span>
                  <span class="rounded bg-slate-100 px-1.5 py-0.5 text-[9px] font-bold text-slate-600">${isCod ? 'COD' : 'VietQR'}</span>
                </div>
              </td>
              <td class="p-3">
                <div class="font-bold text-slate-900">${esc(o.TenKH || '')}</div>
                <div class="text-[10px] text-slate-500">${esc(o.SDT || '')}</div>
              </td>
              <td class="p-3 max-w-xs">
                <div class="text-slate-700 truncate" title="${itemsText}">${itemsText || '—'}</div>
                ${subNote}
              </td>
              <td class="p-3 text-right whitespace-nowrap font-extrabold text-slate-900">${money(o.TongThanhToan)}</td>
              <td class="p-3 text-center whitespace-nowrap">
                <span class="inline-flex rounded-full border px-2.5 py-0.5 text-[10px] font-extrabold ${statusClasses[st] || 'bg-slate-100 text-slate-700 border-slate-200'}">${esc(statusNames[st] || st)}</span>
              </td>
              <td class="p-3 whitespace-nowrap text-slate-500">${esc(finishedAt)}</td>
              <td class="p-3 pr-4 text-right whitespace-nowrap">${actionCell}</td>
            </tr>`;
          }).join('');
        }

        function miniSteps(order) {
          const st = order.TrangThai || '';
          if (st === 'da_huy') return '';
          if (st === 'khieu_nai') {
            return '<div class="mt-2.5 inline-flex items-center gap-1.5 rounded-lg bg-orange-50 border border-orange-200 px-2.5 py-1 text-[10px] font-bold text-orange-800"><i class="fa-solid fa-shield-halved"></i>Đang tạm dừng tự động hoàn tất 3 ngày — Chờ Admin xử lý khiếu nại ở mục bên dưới</div>';
          }
          if (st === 'da_hoan_tien') {
            return '<div class="mt-2.5 inline-flex items-center gap-1.5 rounded-lg bg-slate-100 border border-slate-200 px-2.5 py-1 text-[10px] font-bold text-slate-700"><i class="fa-solid fa-money-bill-transfer text-emerald-600"></i>Đơn đã duyệt hoàn tiền (không tính vào doanh thu hoàn tất &amp; không cộng hoa hồng)</div>';
          }
          const isTailor = order.LoaiDon === 'dat_may';
          const steps = isTailor
            ? ['Thanh toán', 'Thợ may đo', 'Kho nhận & Gói', 'ĐVVC giao', 'POD · Chờ khách', 'Hóa đơn']
            : ['Xác nhận', 'Đóng gói', 'Bàn giao ĐVVC', 'Đang giao', 'POD · Chờ khách', 'Hóa đơn'];
          let cur = 0;
          if (st === 'da_giao' || st === 'hoan_tat') cur = 5;
          else if (st === 'cho_khach_xac_nhan') cur = 4;
          else if (st === 'dang_giao') cur = 3;
          else if (st === 'da_van_chuyen') cur = isTailor ? 3 : 2;
          else if (st === 'dang_dong_goi') cur = isTailor ? 2 : 1;
          else if (st === 'da_may_xong') cur = 2;
          else if (st === 'dang_xu_ly' || st === 'da_thanh_toan') cur = isTailor ? 1 : 0;

          return `<div class="mt-3 flex flex-wrap items-center gap-1.5 text-[10px]">${steps.map((s, i) => {
            const cls = i < cur ? 'bg-emerald-50 text-emerald-700 border-emerald-200 font-bold'
              : (i === cur ? 'bg-slate-900 text-white border-slate-900 font-bold' : 'bg-slate-50 text-slate-400 border-slate-200');
            return `<span class="px-2 py-0.5 rounded-full border ${cls}">${i < cur ? '✓ ' : (i + 1) + '. '}${s}</span>`;
          }).join('<span class="text-slate-300">→</span>')}</div>`;
        }

        function render() {
          updateCounts();
          renderHistory();
          const visible = onlineOrders.filter(order => matchTab(order, activeTab));
          if (!visible.length) {
            box.innerHTML = '<div class="rounded-xl border border-dashed border-slate-200 bg-slate-50 p-8 text-center text-xs text-slate-500"><i class="fa-regular fa-circle-check text-emerald-500 mr-1"></i>Hiện không có đơn hàng nào đang chờ xử lý ở mục này. Các đơn đã hoàn tất hoặc đã hủy nằm ở bảng Lịch sử bên dưới.</div>';
            return;
          }
          box.innerHTML = visible.map(order => {
            const status = order.TrangThai || '';
            const isTailoring = order.LoaiDon === 'dat_may';
            const carrier = shipping[order.MaVanChuyen] || shipping.standard;
            const items = (order.items || []).map(item => {
              const isLabor = item.LoaiHang === 'cong_may';
              const qty = isLabor ? (Number(item.SoLuong) || Number(item.SoMet) || 1) : (Number(item.SoMet) || 0);
              const unit = item.DonViTinh || (isLabor ? 'bộ' : 'm');
              return `${esc(item.TenSP)} · ${qty} ${esc(unit)}`;
            }).join(' / ');

            let action = '';
            if (status === 'cho_thanh_toan') {
              action = `<div class="flex flex-col items-end gap-1">
                <span class="rounded-lg bg-amber-50 border border-amber-200 px-2.5 py-1 text-[10px] font-bold text-amber-800"><i class="fa-regular fa-clock mr-1"></i>Giữ kho 15p · Chờ VietQR</span>
                <button data-order-action="release-unpaid" data-code="${esc(order.MaDon)}" class="rounded-xl border border-rose-200 bg-rose-50 hover:bg-rose-600 hover:text-white px-3 py-1.5 text-[11px] font-bold text-rose-700 transition"><i class="fa-solid fa-box-open mr-1"></i>Hủy &amp; Nhả kho ngay</button>
              </div>`;
            } else if (['da_thanh_toan','dang_xu_ly'].includes(status) && !isTailoring) {
              action = `<button data-order-action="pack" data-code="${esc(order.MaDon)}" class="rounded-xl bg-sky-600 px-3.5 py-2 text-[11px] font-bold text-white hover:bg-sky-700 shadow-sm"><i class="fa-solid fa-box-open mr-1.5"></i>Xác nhận &amp; Đóng gói</button>`;
            } else if (['da_thanh_toan','dang_xu_ly'].includes(status) && isTailoring) {
              action = `<span class="rounded-xl bg-amber-50 border border-amber-200 px-3 py-2 text-[11px] font-bold text-amber-800"><i class="fa-solid fa-scissors mr-1"></i>Chờ Thợ may hoàn tất</span>`;
            } else if (status === 'da_may_xong') {
              action = `<button data-order-action="receive-tailoring" data-code="${esc(order.MaDon)}" class="rounded-xl bg-fuchsia-600 px-3.5 py-2 text-[11px] font-bold text-white hover:bg-fuchsia-700 shadow-sm"><i class="fa-solid fa-hands-holding-circle mr-1.5"></i>Nhận từ Thợ may &amp; Đóng gói</button>`;
            } else if (status === 'dang_dong_goi') {
              action = `<button data-order-action="open-handover" data-code="${esc(order.MaDon)}" class="rounded-xl bg-cyan-700 px-3.5 py-2 text-[11px] font-bold text-white hover:bg-cyan-800 shadow-sm"><i class="fa-solid fa-dolly mr-1.5"></i>Bàn giao ĐVVC</button>`;
            } else if (status === 'da_van_chuyen' || status === 'dang_giao') {
              const defaultEvt = status === 'da_van_chuyen' ? 'out_for_delivery' : 'delivered';
              action = `<div class="flex flex-col items-end gap-1.5">
                <span class="rounded-lg bg-indigo-50 border border-indigo-200 px-2.5 py-1 text-[10px] font-bold text-indigo-700"><i class="fa-solid fa-satellite-dish mr-1"></i>ĐVVC cập nhật tự động qua Webhook</span>
                <button data-order-action="carrier-webhook" data-code="${esc(order.MaDon)}" data-default-event="${defaultEvt}" class="rounded-xl border border-slate-300 bg-white hover:bg-slate-900 hover:text-white px-3 py-1.5 text-[11px] font-bold text-slate-700 transition"><i class="fa-solid fa-flask mr-1"></i>Mô phỏng Webhook ĐVVC</button>
              </div>`;
            } else if (status === 'cho_khach_xac_nhan') {
              action = `<button data-order-action="delivered" data-code="${esc(order.MaDon)}" class="rounded-xl bg-emerald-600 px-3.5 py-2 text-[11px] font-bold text-white hover:bg-emerald-700 shadow-sm"><i class="fa-solid fa-file-invoice-dollar mr-1.5"></i>Chốt hoàn tất &amp; Lưu HĐ</button>`;
            } else if (status === 'khieu_nai') {
              action = `<a href="/index.php?module=admin&amp;section=khieu-nai-tra-hang" data-admin-nav="khieu-nai-tra-hang" class="inline-flex items-center gap-1.5 rounded-xl bg-orange-600 hover:bg-orange-700 px-3.5 py-2 text-[11px] font-bold text-white shadow-sm transition"><i class="fa-solid fa-gavel"></i>Xử lý Khiếu nại</a>`;
            } else if (status === 'da_hoan_tien') {
              action = `<span class="inline-flex items-center gap-1.5 rounded-xl bg-slate-100 border border-slate-200 px-3 py-2 text-[11px] font-bold text-slate-600"><i class="fa-solid fa-check-double text-emerald-600"></i>Đã hoàn tiền</span>`;
            } else if (status === 'da_giao' || status === 'hoan_tat') {
              action = `<a href="/index.php?module=success&code=${encodeURIComponent(order.MaDon)}" target="_blank" class="inline-flex items-center gap-1.5 rounded-xl bg-slate-900 hover:bg-indigo-600 px-3.5 py-2 text-[11px] font-bold text-white transition"><i class="fa-solid fa-print"></i>Xem / In Hóa đơn</a>`;
            }

            const trackingEvents = Array.isArray(order.trackingEvents) ? order.trackingEvents : [];
            const trackingBadge = order.MaVanDon
              ? `<span class="rounded-full bg-cyan-50 border border-cyan-200 px-2.5 py-0.5 text-[10px] font-mono font-bold text-cyan-800"><i class="fa-solid fa-barcode mr-1"></i>${esc(order.DonViVanChuyen || 'ĐVVC')} · ${esc(order.MaVanDon)}</span>`
              : '';
            const trackingTimelineHtml = trackingEvents.length ? `
              <details class="mt-2.5 rounded-xl border border-slate-200 bg-slate-50/80 px-3 py-2 text-[11px]">
                <summary class="cursor-pointer font-bold text-slate-700 flex items-center justify-between">
                  <span><i class="fa-solid fa-route text-cyan-700 mr-1.5"></i>Hành trình vận đơn (${trackingEvents.length} mốc) — Mới nhất: <span class="text-slate-900">${esc(trackingEvents[0].MoTa)}</span></span>
                  <span class="text-[10px] text-indigo-600 ml-2 shrink-0">Xem chi tiết</span>
                </summary>
                <ol class="mt-2.5 space-y-2 border-l-2 border-cyan-200 pl-3 ml-1">
                  ${trackingEvents.map((ev, i) => `
                    <li class="relative">
                      <span class="absolute -left-[17px] top-1 w-2.5 h-2.5 rounded-full ${i === 0 ? 'bg-cyan-600 ring-2 ring-cyan-100' : 'bg-slate-300'}"></span>
                      <div class="font-bold ${i === 0 ? 'text-slate-900' : 'text-slate-600'}">${esc(ev.MoTa)}</div>
                      <div class="text-[10px] text-slate-400">${esc(ev.ThoiGian || '')}${ev.ViTri ? ' · ' + esc(ev.ViTri) : ''}</div>
                    </li>
                  `).join('')}
                </ol>
              </details>` : '';

            let deadline = '';
            if (status === 'cho_khach_xac_nhan' && order.NgayShipperGiao) {
              const podDate = new Date(String(order.NgayShipperGiao).replace(' ','T'));
              podDate.setDate(podDate.getDate() + 3);
              deadline = ` · Tự động hoàn tất sau 3 ngày (${podDate.toLocaleDateString('vi-VN')})`;
            } else if (status === 'dang_giao' && order.NgayBatDauGiao) {
              const date = new Date(String(order.NgayBatDauGiao).replace(' ','T'));
              date.setDate(date.getDate() + carrier[1]);
              deadline = ` · SLA tự chốt ${date.toLocaleDateString('vi-VN')}`;
            }

            const podHtml = order.AnhGiaoHang ? `
              <div class="mt-2 inline-flex items-center gap-2.5 rounded-xl border border-teal-200 bg-teal-50/70 px-2.5 py-1.5 text-[11px]">
                <a href="${esc(order.AnhGiaoHang)}" target="_blank" class="w-9 h-9 rounded-lg overflow-hidden border border-teal-300 bg-white shrink-0 block" title="Xem ảnh bằng chứng giao hàng">
                  <img src="${esc(order.AnhGiaoHang)}" alt="POD" class="w-full h-full object-cover">
                </a>
                <div class="min-w-0">
                  <div class="font-bold text-teal-900"><i class="fa-solid fa-camera mr-1 text-teal-600"></i>Bằng chứng giao hàng (POD)</div>
                  <div class="text-slate-600 truncate max-w-md">${esc(order.GhiChuShipper || 'ĐVVC đã giao thành công')}</div>
                </div>
              </div>` : '';

            const actorNames = {admin:'Admin',khach_hang:'Khách hàng',tu_dong:'Hệ thống tự động'};
            const record = status === 'da_giao'
              ? ` · Hoàn tất ${esc(order.NgayGiaoThanhCong || '')} (${actorNames[order.XacNhanGiaoBoi] || 'đã ghi nhận'})`
              : status === 'da_huy' ? ` · Đơn hủy ${esc(order.NgayCapNhat || '')}` : '';
            const estBadge = order.NgayGiaoDuKienText && !['da_giao','hoan_tat','da_huy'].includes(status)
              ? `<span class="rounded-full bg-emerald-50 border border-emerald-200 px-2 py-0.5 text-[10px] font-bold text-emerald-700"><i class="fa-regular fa-calendar-check mr-1"></i>Dự kiến: ${esc(order.NgayGiaoDuKienText)}</span>`
              : '';
            const invoiceBadge = order.SoHoaDon
              ? `<span class="rounded-full bg-slate-900 px-2.5 py-0.5 text-[10px] font-mono font-bold text-emerald-300"><i class="fa-solid fa-file-invoice mr-1"></i>${esc(order.SoHoaDon)}</span>`
              : '';

            const cancelReasonHtml = (status === 'da_huy' || order.LyDoHuy) ? `
              <div class="mt-2 rounded-xl border border-rose-200 bg-rose-50/70 px-3 py-2 text-[11px] text-rose-800 flex flex-wrap items-center justify-between gap-2">
                <span><i class="fa-solid fa-ban mr-1 text-rose-600"></i><strong>Lý do khách hủy:</strong> ${esc(order.LyDoHuy || 'Khách hàng chủ động hủy đơn')}</span>
                ${order.returnRequest && order.returnRequest.TrangThai === 'cho_duyet'
                  ? `<a href="/index.php?module=admin&amp;section=khieu-nai-tra-hang" data-admin-nav="khieu-nai-tra-hang" class="inline-flex items-center gap-1 rounded-lg bg-amber-500 hover:bg-amber-600 px-2.5 py-1 text-[10px] font-extrabold text-slate-950 transition"><i class="fa-solid fa-money-bill-transfer"></i>Cần hoàn tiền VietQR · Xử lý ngay</a>`
                  : (order.returnRequest && order.returnRequest.TrangThai === 'da_hoan_tien'
                    ? `<span class="rounded-lg bg-emerald-100 text-emerald-800 px-2 py-0.5 text-[10px] font-extrabold"><i class="fa-solid fa-check mr-1"></i>Đã hoàn tiền VietQR</span>`
                    : '')}
              </div>` : '';

            return `<article class="rounded-2xl border border-slate-200 bg-white p-4 hover:border-slate-300 hover:shadow-md transition">
              <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                <div class="min-w-0 flex-1">
                  <div class="flex flex-wrap items-center gap-2">
                    <strong class="font-mono text-sm text-slate-900">#${esc(order.MaDon)}</strong>
                    <span class="rounded-full border px-2.5 py-0.5 text-[10px] font-bold ${statusClasses[status] || 'bg-slate-100 text-slate-600 border-slate-200'}">${statusNames[status] || esc(status)}</span>
                    <span class="rounded-full px-2 py-0.5 text-[10px] font-bold ${isTailoring ? 'bg-emerald-50 text-emerald-700' : 'bg-indigo-50 text-indigo-700'}">${isTailoring ? ('Đặt may' + (order.SizeCode ? ' · ' + esc(order.SizeCode) : '')) : 'Mua vải'}</span>
                    ${invoiceBadge}
                    ${trackingBadge}
                    ${estBadge}
                    <span class="text-[10px] text-slate-400">${esc(order.NgayTao || '')}</span>
                  </div>
                  <div class="mt-2 text-xs font-bold text-slate-800">${esc(order.TenKH)} · ${esc(order.SDT)}</div>
                  <div class="mt-0.5 truncate text-[11px] text-slate-500" title="${esc(order.DiaChi)}">${esc(order.DiaChi)}</div>
                  <div class="mt-1 text-[11px] text-slate-600">${items || 'Không có dòng sản phẩm'} · ${esc(carrier[0])} (${Number(order.PhiVanChuyen) > 0 ? money(order.PhiVanChuyen) : '0₫'})${deadline}${record}</div>
                  ${cancelReasonHtml}
                  ${podHtml}
                  ${trackingTimelineHtml}
                  ${miniSteps(order)}
                </div>
                <div class="flex flex-wrap items-center justify-between gap-3 lg:flex-col lg:items-end shrink-0">
                  <strong class="whitespace-nowrap text-base font-extrabold text-slate-900">${money(order.TongThanhToan)}</strong>
                  <div class="flex items-center gap-2">${action}</div>
                </div>
              </div>
            </article>`;
          }).join('');
        }

        const handoverModal = document.getElementById('handoverCarrierModal');
        const handoverForm = document.getElementById('handoverCarrierForm');
        const handoverCarrierSelect = document.getElementById('handoverCarrierSelect');
        let currentHandoverOrder = null;

        function carrierMultiplier(name) {
          const n = String(name || '').toLowerCase();
          if (n.includes('ghtk') || n.includes('tiết kiệm')) return 0.92;
          if (n.includes('j&t')) return 0.95;
          if (n.includes('viettel')) return 1.05;
          return 1.00;
        }
        function updateHandoverFeePreview() {
          if (!currentHandoverOrder) return;
          const custShip = Number(currentHandoverOrder.PhiVanChuyen || 0);
          const baseShip = Number(currentHandoverOrder.PhiShipGoc || 0) > 0 ? Number(currentHandoverOrder.PhiShipGoc) : custShip;
          const mult = carrierMultiplier(handoverCarrierSelect?.value);
          const estCarrier = baseShip > 0 ? Math.round((baseShip * mult) / 1000) * 1000 : 0;
          const diff = estCarrier - custShip;
          const elCust = document.getElementById('hoCustomerShip');
          const elCar = document.getElementById('hoCarrierFee');
          const elDiff = document.getElementById('hoShopDiff');
          if (elCust) elCust.textContent = money(custShip);
          if (elCar) elCar.textContent = money(estCarrier);
          if (elDiff) {
            if (diff > 0) {
              elDiff.textContent = 'Shop trợ giá ' + money(diff);
              elDiff.className = 'text-rose-600 font-extrabold';
            } else if (diff < 0) {
              elDiff.textContent = 'Shop tiết kiệm ' + money(Math.abs(diff));
              elDiff.className = 'text-emerald-700 font-extrabold';
            } else {
              elDiff.textContent = '0₫ (Khớp cước)';
              elDiff.className = 'text-slate-700 font-bold';
            }
          }
        }
        handoverCarrierSelect?.addEventListener('change', updateHandoverFeePreview);

        function openHandoverModal(code) {
          if (!handoverModal) return;
          currentHandoverOrder = onlineOrders.find(o => String(o.MaDon) === String(code)) || null;
          document.getElementById('handoverOrderCodeLabel').textContent = '#' + code;
          document.getElementById('handoverOrderCodeInput').value = code;
          document.getElementById('handoverTrackingInput').value = '';
          updateHandoverFeePreview();
          handoverModal.classList.remove('hidden');
          handoverModal.classList.add('flex');
        }
        function closeHandoverModal() {
          if (!handoverModal) return;
          handoverModal.classList.add('hidden');
          handoverModal.classList.remove('flex');
        }
        document.getElementById('closeHandoverModalBtn')?.addEventListener('click', closeHandoverModal);
        document.getElementById('cancelHandoverModalBtn')?.addEventListener('click', closeHandoverModal);
        handoverModal?.addEventListener('click', e => { if (e.target === handoverModal) closeHandoverModal(); });
        handoverForm?.addEventListener('submit', async e => {
          e.preventDefault();
          const code = document.getElementById('handoverOrderCodeInput').value;
          const submitBtn = document.getElementById('submitHandoverBtn');
          if (!code) return;
          if (submitBtn) submitBtn.disabled = true;
          try {
            const response = await fetch(`/api/admin/don-hang-online/${encodeURIComponent(code)}/bat-dau-giao`, {
              method: 'POST', credentials: 'same-origin', headers: headers(true),
              body: JSON.stringify({
                carrierName: document.getElementById('handoverCarrierSelect').value,
                trackingCode: document.getElementById('handoverTrackingInput').value.trim()
              })
            });
            const result = await response.json();
            if (!response.ok || result.status !== 'success') throw new Error(result.message || 'Không bàn giao được ĐVVC.');
            closeHandoverModal();
            await load();
          } catch (error) {
            window.alert(error.message);
          } finally {
            if (submitBtn) submitBtn.disabled = false;
          }
        });

        const podModal = document.getElementById('podDeliveryModal');
        const podForm = document.getElementById('podDeliveryForm');
        const podEventSelect = document.getElementById('podEventSelect');
        const podPhotoGroup = document.getElementById('podPhotoUploadGroup');
        const podPhotoInput = document.getElementById('podPhotoInput');
        const podPreviewImg = document.getElementById('podPreviewImg');
        function syncPodEventUi() {
          if (!podEventSelect || !podPhotoGroup) return;
          podPhotoGroup.classList.toggle('hidden', podEventSelect.value !== 'delivered');
        }
        podEventSelect?.addEventListener('change', syncPodEventUi);
        function openPodModal(code, defaultEvent = 'out_for_delivery') {
          if (!podModal) return;
          document.getElementById('podOrderCodeLabel').textContent = '#' + code;
          document.getElementById('podOrderCodeInput').value = code;
          if (podEventSelect) podEventSelect.value = defaultEvent;
          if (podPhotoInput) podPhotoInput.value = '';
          if (document.getElementById('podNoteInput')) document.getElementById('podNoteInput').value = '';
          if (podPreviewImg) podPreviewImg.src = '/hinhanh/fabric-cotton-beige.jpg';
          syncPodEventUi();
          podModal.classList.remove('hidden');
          podModal.classList.add('flex');
        }
        function closePodModal() {
          if (!podModal) return;
          podModal.classList.add('hidden');
          podModal.classList.remove('flex');
        }
        document.getElementById('closePodModalBtn')?.addEventListener('click', closePodModal);
        document.getElementById('cancelPodModalBtn')?.addEventListener('click', closePodModal);
        podModal?.addEventListener('click', e => { if (e.target === podModal) closePodModal(); });
        podPhotoInput?.addEventListener('change', () => {
          if (podPhotoInput.files && podPhotoInput.files[0] && podPreviewImg) {
            const reader = new FileReader();
            reader.onload = ev => { podPreviewImg.src = String(ev.target.result || ''); };
            reader.readAsDataURL(podPhotoInput.files[0]);
          }
        });
        podForm?.addEventListener('submit', async e => {
          e.preventDefault();
          const submitBtn = document.getElementById('submitPodBtn');
          if (submitBtn) submitBtn.disabled = true;
          try {
            const fd = new FormData(podForm);
            const response = await fetch('/api/van-chuyen/webhook', {
              method: 'POST', credentials: 'same-origin', headers: { Accept: 'application/json' }, body: fd
            });
            const result = await response.json();
            if (!response.ok || result.status !== 'success') throw new Error(result.message || 'Không gửi được webhook vận chuyển.');
            closePodModal();
            await load();
          } catch (error) {
            window.alert(error.message);
          } finally {
            if (submitBtn) submitBtn.disabled = false;
          }
        });

        async function load() {
          box.innerHTML = '<div class="rounded-xl bg-slate-50 p-6 text-center text-xs text-slate-500"><i class="fa-solid fa-spinner fa-spin mr-1.5 text-indigo-600"></i>Đang tải danh sách đơn hàng…</div>';
          try {
            const response = await fetch('/api/admin/don-hang-online', {credentials:'same-origin',headers:headers()});
            const result = await response.json();
            if (!response.ok || result.status !== 'success') throw new Error(result.message || 'Không tải được đơn hàng.');
            onlineOrders = result.data.orders || [];
            render();
          } catch (error) {
            box.innerHTML = `<div class="rounded-xl border border-rose-200 bg-rose-50 p-5 text-center text-xs text-rose-700">${esc(error.message)}<br><span class="mt-1 inline-block text-[10px]">Vui lòng đăng nhập tài khoản Admin rồi tải lại trang.</span></div>`;
          }
        }

        if (tabsWrap) {
          tabsWrap.addEventListener('click', event => {
            const btn = event.target.closest('[data-status-tab]');
            if (!btn) return;
            activeTab = btn.dataset.statusTab;
            tabsWrap.querySelectorAll('.admin-order-tab').forEach(tab => {
              const isAct = tab === btn;
              tab.className = isAct
                ? 'admin-order-tab rounded-xl bg-slate-900 px-3 py-2 text-xs font-bold text-white'
                : 'admin-order-tab rounded-xl bg-slate-100 px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-200';
            });
            render();
          });
        }

        box.addEventListener('click', async event => {
          const button = event.target.closest('[data-order-action]');
          if (!button) return;
          const actionType = button.dataset.orderAction;
          if (actionType === 'open-handover') {
            openHandoverModal(button.dataset.code);
            return;
          }
          if (actionType === 'carrier-webhook' || actionType === 'pod-deliver') {
            openPodModal(button.dataset.code, button.dataset.defaultEvent || 'delivered');
            return;
          }
          const labels = {
            'receive-tailoring': 'xác nhận Kho Tiệm Vải Online đã nhận thành phẩm từ Thợ may và đóng gói',
            pack: 'xác nhận cắt vải & đóng gói',
            ship: 'bàn giao cho đơn vị vận chuyển',
            'out-for-delivery': 'bắt đầu giao tới khách hàng',
            delivered: 'chốt hoàn tất giao hàng & xuất hóa đơn chính thức',
            'release-unpaid': 'hủy đơn chưa thanh toán VietQR & hoàn lại tồn kho ngay lập tức'
          };
          const endpoints = {
            'receive-tailoring': 'nhan-hang-tho-may',
            pack: 'dong-goi',
            ship: 'bat-dau-giao',
            'out-for-delivery': 'dang-giao',
            delivered: 'xac-nhan-giao',
            'release-unpaid': 'huy-nha-kho'
          };
          if (!window.confirm(`Bạn muốn ${labels[actionType] || 'cập nhật'} đơn #${button.dataset.code}?`)) return;
          button.disabled = true;
          try {
            const response = await fetch(`/api/admin/don-hang-online/${encodeURIComponent(button.dataset.code)}/${endpoints[actionType]}`, {
              method:'POST', credentials:'same-origin', headers:headers(true), body:'{}'
            });
            const result = await response.json();
            if (!response.ok || result.status !== 'success') throw new Error(result.message || 'Không cập nhật được đơn.');
            await load();
            if (actionType === 'delivered') {
              window.location.reload();
            }
          } catch (error) { window.alert(error.message); button.disabled = false; }
        });
        histSearchEl?.addEventListener('input', renderHistory);
        [histStatusEl, histTypeEl, histPayEl, histCarrierEl, histDateFromEl, histDateToEl, histSortEl].forEach(el => {
          el?.addEventListener('change', renderHistory);
        });
        histResetBtn?.addEventListener('click', () => {
          if (histSearchEl) histSearchEl.value = '';
          if (histStatusEl) histStatusEl.value = 'all';
          if (histTypeEl) histTypeEl.value = 'all';
          if (histPayEl) histPayEl.value = 'all';
          if (histCarrierEl) histCarrierEl.value = 'all';
          if (histDateFromEl) histDateFromEl.value = '';
          if (histDateToEl) histDateToEl.value = '';
          if (histSortEl) histSortEl.value = 'newest';
          renderHistory();
        });
        document.getElementById('refreshOnlineOrders')?.addEventListener('click', load);
        window.reloadAdminOnlineOrders = load;
        load();
        window.setInterval(load, 60000);
      })();

      // =========================================================================
      // LUỒNG 8: ADMIN QUẢN LÝ KHIẾU NẠI / TRẢ HÀNG - HOÀN TIỀN - ĐỔI VẢI
      // =========================================================================
      (() => {
        const listBox = document.getElementById('adminReturnRequestsList');
        const tabsBox = document.getElementById('adminReturnTabs');
        const pendingBadge = document.getElementById('adminReturnPendingBadge');
        const sidebarBadge = document.getElementById('sidebarReturnPendingBadge');
        if (!listBox) return;

        let allReturns = [];
        let allCancelledOrders = [];
        let activeReturnTab = 'cho_duyet';
        const esc = v => String(v ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
        const money = v => new Intl.NumberFormat('vi-VN').format(Math.round(Number(v) || 0)) + '₫';
        const searchEl = document.getElementById('returnFilterSearch');
        const sourceEl = document.getElementById('returnFilterSource');
        const methodEl = document.getElementById('returnFilterMethod');
        const fromEl = document.getElementById('returnFilterFrom');
        const toEl = document.getElementById('returnFilterTo');
        const resetBtn = document.getElementById('resetReturnFilters');
        const ledgerBody = document.getElementById('adminRefundLedgerBody');
        const ledgerSummaryBadge = document.getElementById('refundLedgerSummaryBadge');
        const cancelledBody = document.getElementById('adminCancelledOrdersBody');
        const cancelledBadge = document.getElementById('cancelledOrdersBadge');
        const cancelledTypeEl = document.getElementById('cancelledFilterType');

        const statusMeta = {
          cho_duyet:    ['Chờ Admin duyệt', 'bg-orange-100 text-orange-800 border-orange-300'],
          da_hoan_tien: ['Đã duyệt Hoàn tiền', 'bg-emerald-100 text-emerald-800 border-emerald-300'],
          da_doi_vai:   ['Đã duyệt Đổi vải mới', 'bg-indigo-100 text-indigo-800 border-indigo-300'],
          tu_choi:      ['Đã từ chối', 'bg-rose-100 text-rose-800 border-rose-300']
        };

        function isCancelRefundReq(req) {
          return String(req.LyDo || '').startsWith('Hủy đơn')
            || req.TrangThaiDon === 'da_huy'
            || (Number(req.NhapLaiKho) === 1 && Number(req.TonKhoDaTru) === 0);
        }

        function matchesReturnFilters(req) {
          const q = (searchEl?.value || '').trim().toLowerCase();
          if (q) {
            const hay = [
              '#YC-' + req.MaYeuCau,
              '#' + (req.MaDon || ''),
              req.MaDon || '',
              req.TenKH || '',
              req.SDT || '',
              req.MaVoucherHoan || '',
              req.LyDo || '',
              req.NganHangNhan || '',
              req.SoTaiKhoanNhan || ''
            ].join(' ').toLowerCase();
            if (!hay.includes(q)) return false;
          }
          const src = sourceEl?.value || 'all';
          if (src !== 'all') {
            const isCancel = isCancelRefundReq(req);
            if (src === 'cancel_vietqr' && !isCancel) return false;
            if (src === 'return_refund' && (isCancel || req.LoaiYeuCau !== 'hoan_tien')) return false;
            if (src === 'exchange' && req.LoaiYeuCau !== 'doi_vai') return false;
          }
          const m = methodEl?.value || 'all';
          if (m !== 'all' && String(req.HinhThucHoan || '') !== m) return false;

          const dateRaw = String(req.NgayXuLy || req.NgayTao || '').slice(0, 10);
          const dFrom = fromEl?.value || '';
          const dTo = toEl?.value || '';
          if (dFrom && dateRaw && dateRaw < dFrom) return false;
          if (dTo && dateRaw && dateRaw > dTo) return false;
          return true;
        }

        function updateReturnCounts(filteredAll) {
          const pendingGlobal = allReturns.filter(r => r.TrangThai === 'cho_duyet').length;
          if (pendingBadge) {
            pendingBadge.textContent = `${pendingGlobal} yêu cầu chờ duyệt`;
            pendingBadge.className = pendingGlobal > 0
              ? 'px-2.5 py-0.5 rounded-full text-[11px] font-extrabold bg-orange-600 text-white'
              : 'px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-slate-100 text-slate-600';
          }
          if (sidebarBadge) sidebarBadge.textContent = String(pendingGlobal);

          ['cho_duyet', 'da_hoan_tien', 'da_doi_vai', 'tu_choi', 'all'].forEach(key => {
            const el = document.querySelector(`[data-return-count="${key}"]`);
            if (!el) return;
            const c = key === 'all' ? filteredAll.length : filteredAll.filter(r => r.TrangThai === key).length;
            el.textContent = c > 0 ? `(${c})` : '';
          });

          // Cập nhật 4 thẻ KPI Hoàn tiền theo bộ lọc hiện tại
          const refunded = filteredAll.filter(r => r.TrangThai === 'da_hoan_tien');
          const bankRef = refunded.filter(r => r.HinhThucHoan === 'ngan_hang');
          const voucherRef = refunded.filter(r => r.HinhThucHoan === 'voucher');
          const pendingRef = filteredAll.filter(r => r.TrangThai === 'cho_duyet' && r.LoaiYeuCau === 'hoan_tien');
          const sumAmt = arr => arr.reduce((acc, r) => acc + (Number(r.SoTienHoan) || 0), 0);

          const setT = (id, text) => { const el = document.getElementById(id); if (el) el.textContent = text; };
          setT('kpiRefundTotalAmt', money(sumAmt(refunded)));
          setT('kpiRefundTotalCnt', `${refunded.length} giao dịch hoàn tất`);
          setT('kpiRefundBankAmt', money(sumAmt(bankRef)));
          setT('kpiRefundBankCnt', `${bankRef.length} giao dịch chuyển khoản`);
          setT('kpiRefundVoucherAmt', money(sumAmt(voucherRef)));
          setT('kpiRefundVoucherCnt', `${voucherRef.length} mã voucher đã phát hành`);
          setT('kpiRefundPendingAmt', money(sumAmt(pendingRef)));
          setT('kpiRefundPendingCnt', `${pendingRef.length} yêu cầu chờ xử lý`);
        }

        function renderRefundLedger(filteredAll) {
          if (!ledgerBody) return;
          const refunded = filteredAll.filter(r => r.TrangThai === 'da_hoan_tien');
          const totalAmt = refunded.reduce((acc, r) => acc + (Number(r.SoTienHoan) || 0), 0);
          if (ledgerSummaryBadge) {
            ledgerSummaryBadge.textContent = `${refunded.length} giao dịch · ${money(totalAmt)}`;
          }
          if (!refunded.length) {
            ledgerBody.innerHTML = '<tr><td colspan="7" class="p-6 text-center text-slate-400">Chưa có giao dịch hoàn tiền nào khớp bộ lọc hiện tại.</td></tr>';
            return;
          }
          ledgerBody.innerHTML = refunded.map(req => {
            const isCancel = isCancelRefundReq(req);
            const isVoucher = req.HinhThucHoan === 'voucher';
            const refTime = req.NgayXuLy || req.NgayTao || '—';
            const refDetail = isVoucher
              ? `<span class="rounded bg-amber-50 border border-amber-200 px-2 py-0.5 font-mono font-bold text-amber-800">${esc(req.MaVoucherHoan || 'Voucher REFUND')}</span>`
              : `<div class="font-semibold text-slate-800">${esc(req.NganHangNhan || 'Chuyển khoản')}</div><div class="font-mono text-[10px] text-slate-500">${esc(req.SoTaiKhoanNhan || '')}${req.RefundMemo ? ' · ' + esc(req.RefundMemo) : ''}</div>`;
            return `<tr class="hover:bg-slate-50/70 transition">
              <td class="p-3 pl-4 whitespace-nowrap">
                <div class="font-mono font-extrabold text-slate-900">#YC-${req.MaYeuCau}</div>
                <div class="font-mono text-[10px] font-bold text-indigo-700">#${esc(req.MaDon)}</div>
              </td>
              <td class="p-3">
                <div class="font-bold text-slate-900">${esc(req.TenKH || '')}</div>
                <div class="text-[10px] text-slate-500">${esc(req.SDT || '')}</div>
              </td>
              <td class="p-3">
                <span class="inline-flex rounded-full px-2 py-0.5 text-[10px] font-bold ${isCancel ? 'bg-rose-50 text-rose-700 border border-rose-200' : 'bg-orange-50 text-orange-700 border border-orange-200'}">
                  ${isCancel ? 'Hủy đơn VietQR' : 'Trả hàng lỗi'}
                </span>
                ${req.MoTaChiTiet ? `<div class="mt-0.5 text-[10px] text-slate-500 truncate max-w-[180px]" title="${esc(req.MoTaChiTiet)}">${esc(req.MoTaChiTiet)}</div>` : ''}
              </td>
              <td class="p-3">${refDetail}</td>
              <td class="p-3 text-right whitespace-nowrap font-extrabold text-rose-700">-${money(req.SoTienHoan)}</td>
              <td class="p-3 text-center whitespace-nowrap">
                ${Number(req.NhapLaiKho) === 1
                  ? `<span class="rounded bg-indigo-50 border border-indigo-200 px-2 py-0.5 text-[10px] font-bold text-indigo-700">+${Number(req.SoMetNhapKho || 0)}m</span>`
                  : '<span class="text-slate-400">—</span>'}
              </td>
              <td class="p-3 pr-4">
                <div class="text-slate-700 whitespace-nowrap">${esc(refTime)}</div>
                ${req.PhanHoiAdmin ? `<div class="text-[10px] text-slate-400 truncate max-w-[180px]" title="${esc(req.PhanHoiAdmin)}">${esc(req.PhanHoiAdmin)}</div>` : ''}
              </td>
            </tr>`;
          }).join('') + `<tr class="bg-slate-50 font-extrabold text-slate-900 border-t-2 border-slate-200">
            <td colspan="4" class="p-3 pl-4 text-right uppercase text-[10px] tracking-wider">Tổng cộng (${refunded.length} giao dịch hoàn tiền):</td>
            <td class="p-3 text-right text-rose-700 whitespace-nowrap">-${money(totalAmt)}</td>
            <td colspan="2" class="p-3"></td>
          </tr>`;
        }

        function renderCancelledOrders() {
          if (!cancelledBody) return;
          const q = (searchEl?.value || '').trim().toLowerCase();
          const dFrom = fromEl?.value || '';
          const dTo = toEl?.value || '';
          const cType = cancelledTypeEl?.value || 'all';

          const filtered = allCancelledOrders.filter(ord => {
            if (q) {
              const hay = [
                '#' + (ord.MaDon || ''),
                ord.MaDon || '',
                ord.TenKH || '',
                ord.SDT || '',
                ord.LyDoHuy || '',
                ord.MaCodeVoucher || '',
                ord.refundRequest?.MaVoucherHoan || ''
              ].join(' ').toLowerCase();
              if (!hay.includes(q)) return false;
            }
            const dateRaw = String(ord.NgayHuy || ord.NgayCapNhat || ord.NgayTao || '').slice(0, 10);
            if (dFrom && dateRaw && dateRaw < dFrom) return false;
            if (dTo && dateRaw && dateRaw > dTo) return false;

            const rf = ord.refundRequest || null;
            if (cType === 'no_refund' && rf) return false;
            if (cType === 'pending_refund' && (!rf || rf.TrangThai !== 'cho_duyet')) return false;
            if (cType === 'refunded' && (!rf || rf.TrangThai !== 'da_hoan_tien')) return false;
            return true;
          });

          const totalCancelledAmt = filtered.reduce((acc, o) => acc + (Number(o.TongThanhToan) || 0), 0);
          if (cancelledBadge) {
            cancelledBadge.textContent = `${filtered.length} đơn hủy · ${money(totalCancelledAmt)}`;
          }
          if (!filtered.length) {
            cancelledBody.innerHTML = '<tr><td colspan="7" class="p-6 text-center text-slate-400">Không có đơn hàng đã hủy nào khớp bộ lọc.</td></tr>';
            return;
          }

          cancelledBody.innerHTML = filtered.map(ord => {
            const isTailoring = ord.LoaiDon === 'dat_may';
            const isCod = String(ord.PhuongThucThanhToan || '').toLowerCase() === 'cod';
            const itemsText = (ord.items || []).map(it => `${esc(it.TenSP)} (${it.LoaiHang === 'cong_may' ? (Number(it.SoLuong || 1) + ' bộ') : (Number(it.SoMet || 0) + 'm')})`).join(' · ');
            const rf = ord.refundRequest || null;
            let refundPill = `<span class="inline-flex rounded-full bg-slate-100 border border-slate-200 px-2 py-0.5 text-[10px] font-bold text-slate-600">${isCod ? 'COD · Không cần hoàn' : 'Chưa thanh toán'}</span>`;
            if (rf) {
              if (rf.TrangThai === 'cho_duyet') {
                refundPill = `<span class="inline-flex rounded-full bg-orange-100 border border-orange-300 px-2 py-0.5 text-[10px] font-extrabold text-orange-800">Chờ hoàn VietQR (#YC-${rf.MaYeuCau})</span>`;
              } else if (rf.TrangThai === 'da_hoan_tien') {
                refundPill = `<span class="inline-flex rounded-full bg-emerald-100 border border-emerald-300 px-2 py-0.5 text-[10px] font-extrabold text-emerald-800">Đã hoàn tiền${rf.MaVoucherHoan ? ' · ' + esc(rf.MaVoucherHoan) : ''}</span>`;
              } else if (rf.TrangThai === 'tu_choi') {
                refundPill = `<span class="inline-flex rounded-full bg-rose-100 border border-rose-200 px-2 py-0.5 text-[10px] font-bold text-rose-700">Từ chối hoàn</span>`;
              }
            }
            const cancelTime = ord.NgayHuy || ord.NgayCapNhat || ord.NgayTao || '—';
            return `<tr class="hover:bg-slate-50/70 transition">
              <td class="p-3 pl-4 whitespace-nowrap">
                <div class="font-mono font-extrabold text-slate-900">#${esc(ord.MaDon)}</div>
                <div class="mt-0.5 flex items-center gap-1">
                  <span class="rounded px-1.5 py-0.5 text-[9px] font-bold ${isTailoring ? 'bg-emerald-50 text-emerald-700' : 'bg-indigo-50 text-indigo-700'}">${isTailoring ? 'Đặt may' : 'Mua vải'}</span>
                  <span class="rounded bg-slate-100 px-1.5 py-0.5 text-[9px] font-bold text-slate-600">${isCod ? 'COD' : 'VietQR'}</span>
                </div>
              </td>
              <td class="p-3">
                <div class="font-bold text-slate-900">${esc(ord.TenKH || '')}</div>
                <div class="text-[10px] text-slate-500">${esc(ord.SDT || '')}</div>
              </td>
              <td class="p-3 max-w-xs">
                <div class="text-slate-700 truncate" title="${itemsText}">${itemsText || '—'}</div>
                <div class="mt-0.5 text-[10px] text-rose-700 font-semibold"><i class="fa-solid fa-ban mr-1"></i>${esc(ord.LyDoHuy || 'Khách hàng hủy đơn')}</div>
              </td>
              <td class="p-3 text-right whitespace-nowrap font-extrabold text-slate-900">${money(ord.TongThanhToan)}</td>
              <td class="p-3 text-center whitespace-nowrap">
                ${Number(ord.TongMetHoanKho || 0) > 0 ? `<span class="rounded bg-indigo-50 border border-indigo-200 px-2 py-0.5 text-[10px] font-bold text-indigo-700">+${Number(ord.TongMetHoanKho)}m</span>` : '<span class="text-slate-400">—</span>'}
                ${ord.MaCodeVoucher ? `<div class="mt-0.5 text-[9px] font-mono text-emerald-700">Hoàn mã ${esc(ord.MaCodeVoucher)}</div>` : ''}
              </td>
              <td class="p-3 text-center whitespace-nowrap">${refundPill}</td>
              <td class="p-3 pr-4 whitespace-nowrap text-slate-500">${esc(cancelTime)}</td>
            </tr>`;
          }).join('');
        }

        function renderReturns() {
          const filteredAll = allReturns.filter(matchesReturnFilters);
          updateReturnCounts(filteredAll);
          renderRefundLedger(filteredAll);
          renderCancelledOrders();

          const visible = activeReturnTab === 'all'
            ? filteredAll
            : filteredAll.filter(r => r.TrangThai === activeReturnTab);

          if (!visible.length) {
            listBox.innerHTML = `<div class="rounded-xl border border-dashed border-slate-200 bg-slate-50 p-8 text-center text-xs text-slate-500">
              <i class="fa-regular fa-circle-check text-emerald-500 text-base mr-1"></i>Không có yêu cầu khiếu nại / hoàn tiền nào khớp bộ lọc trong mục này.
            </div>`;
            return;
          }

          listBox.innerHTML = visible.map(req => {
            const [stLabel, stCls] = statusMeta[req.TrangThai] || [req.TrangThai, 'bg-slate-100 text-slate-700 border-slate-200'];
            const isPending = req.TrangThai === 'cho_duyet';
            const isRefund = req.LoaiYeuCau === 'hoan_tien';
            const isBank = req.HinhThucHoan === 'ngan_hang';
            const proofImg = req.AnhBangChung && /^(https?:\/\/|\/)/i.test(String(req.AnhBangChung)) ? String(req.AnhBangChung) : '';
            const itemsText = (req.items || []).map(it => `${esc(it.TenSP)} (${Number(it.SoMet || 0)}m)`).join(' · ');

            const vietQrPanel = (isRefund && isBank && req.VietQrUrl) ? `
              <div class="rounded-2xl border border-emerald-200 bg-emerald-50/50 p-3.5 text-center space-y-2 w-full lg:w-56 shrink-0">
                <div class="text-[10px] font-extrabold uppercase tracking-wider text-emerald-800">
                  <i class="fa-solid fa-qrcode mr-1"></i>VietQR Hoàn Tiền Khách
                </div>
                <a href="${esc(req.VietQrUrl)}" target="_blank" class="block bg-white rounded-xl p-1.5 border border-emerald-200 shadow-xs">
                  <img src="${esc(req.VietQrUrl)}" alt="VietQR hoàn tiền" class="w-40 h-40 object-contain mx-auto">
                </a>
                <div class="text-[11px] text-slate-700 space-y-0.5 text-left bg-white/80 rounded-xl p-2 border border-emerald-100">
                  <div><strong>NH:</strong> ${esc(req.NganHangNhan)}</div>
                  <div><strong>STK:</strong> <span class="font-mono font-bold text-slate-900">${esc(req.SoTaiKhoanNhan)}</span></div>
                  <div><strong>Chủ TK:</strong> ${esc(req.TenChuTaiKhoanNhan || req.TenKH)}</div>
                  <div><strong>ND:</strong> <span class="font-mono text-emerald-700 font-bold">${esc(req.RefundMemo || '')}</span></div>
                </div>
              </div>` : '';

            const isCancelledRefund = req.TrangThaiDon === 'da_huy' || (Number(req.NhapLaiKho) === 1 && Number(req.TonKhoDaTru) === 0);
            const controlsHtml = isPending ? `
              <div class="mt-3 pt-3 border-t border-slate-200/80 space-y-2.5" data-return-card="${req.MaYeuCau}">
                <div class="flex flex-col sm:flex-row sm:items-center gap-2.5">
                  <input type="text" data-return-note="${req.MaYeuCau}"
                         placeholder="Ghi chú phản hồi cho khách (bắt buộc nếu Từ chối)..."
                         class="flex-1 rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs text-slate-800 focus:border-slate-900 focus:ring-0">
                  ${isCancelledRefund ? `
                    <span class="inline-flex items-center gap-1.5 rounded-xl border border-emerald-200 bg-emerald-50 px-3 py-2 text-[11px] font-bold text-emerald-800 shrink-0">
                      <i class="fa-solid fa-warehouse"></i>Đã tự động hoàn kho vải khi hủy đơn
                    </span>
                  ` : `
                    <label class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-[11px] font-bold text-slate-700 cursor-pointer shrink-0"
                           title="Chỉ bật nếu khúc vải thu hồi vẫn còn nguyên vẹn bán tiếp được">
                      <input type="checkbox" data-return-restock="${req.MaYeuCau}" class="rounded text-indigo-600 focus:ring-indigo-500">
                      <span>Nhập lại kho vải (CUON_VAI)</span>
                    </label>
                  `}
                </div>
                <div class="flex flex-wrap items-center gap-2">
                  <button type="button" data-resolve-return="approve_refund" data-id="${req.MaYeuCau}" data-refund-via="${esc(req.HinhThucHoan === 'voucher' ? 'voucher' : 'ngan_hang')}"
                          class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 px-3.5 py-2 text-[11px] font-extrabold text-white shadow-sm transition">
                    <i class="fa-solid fa-money-bill-transfer"></i>
                    ${req.HinhThucHoan === 'voucher' ? 'Duyệt Hoàn tiền (Cấp Voucher)' : 'Duyệt Hoàn tiền (Đã CK VietQR)'}
                  </button>
                  ${req.HinhThucHoan !== 'voucher' ? `<button type="button" data-resolve-return="approve_refund" data-id="${req.MaYeuCau}" data-refund-via="voucher"
                          class="inline-flex items-center gap-1.5 rounded-xl border border-amber-300 bg-amber-50 hover:bg-amber-100 px-3 py-2 text-[11px] font-bold text-amber-900 transition">
                    <i class="fa-solid fa-ticket"></i>Hoàn bằng Voucher
                  </button>` : ''}
                  ${!isCancelledRefund ? `<button type="button" data-resolve-return="approve_exchange" data-id="${req.MaYeuCau}"
                          class="inline-flex items-center gap-1.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 px-3.5 py-2 text-[11px] font-extrabold text-white shadow-sm transition">
                    <i class="fa-solid fa-arrows-rotate"></i>Duyệt Đổi vải mới
                  </button>` : ''}
                  <button type="button" data-resolve-return="reject" data-id="${req.MaYeuCau}"
                          class="inline-flex items-center gap-1.5 rounded-xl border border-rose-200 bg-rose-50 hover:bg-rose-100 px-3.5 py-2 text-[11px] font-bold text-rose-700 transition">
                    <i class="fa-solid fa-ban"></i>Từ chối
                  </button>
                </div>
              </div>` : `
              <div class="mt-3 pt-3 border-t border-slate-100 flex flex-wrap items-center gap-2 text-[11px] text-slate-600">
                ${req.PhanHoiAdmin ? `<span class="rounded-lg bg-slate-50 border border-slate-200 px-2.5 py-1"><strong class="text-slate-800">Phản hồi Admin:</strong> ${esc(req.PhanHoiAdmin)}</span>` : ''}
                ${req.MaVoucherHoan ? `<span class="rounded-lg bg-slate-900 text-amber-300 font-mono font-bold px-2.5 py-1"><i class="fa-solid fa-ticket mr-1"></i>${esc(req.MaVoucherHoan)}</span>` : ''}
                ${Number(req.NhapLaiKho) === 1 ? `<span class="rounded-lg bg-indigo-50 text-indigo-700 border border-indigo-200 font-bold px-2.5 py-1"><i class="fa-solid fa-warehouse mr-1"></i>Đã nhập lại kho ${Number(req.SoMetNhapKho || 0)}m</span>` : ''}
                ${req.NgayXuLy ? `<span class="text-slate-400 ml-auto">Xử lý lúc ${esc(req.NgayXuLy)}</span>` : ''}
              </div>`;

            return `<article class="rounded-2xl border ${isPending ? 'border-orange-200 bg-orange-50/20' : 'border-slate-200 bg-white'} p-4 shadow-xs">
              <div class="flex flex-col lg:flex-row gap-4 justify-between">
                <div class="flex-1 min-w-0 space-y-2">
                  <div class="flex flex-wrap items-center gap-2">
                    <strong class="font-mono text-xs text-slate-900">#YC-${req.MaYeuCau}</strong>
                    <span class="font-mono text-xs font-bold text-indigo-700">Đơn #${esc(req.MaDon)}</span>
                    <span class="rounded-full border px-2.5 py-0.5 text-[10px] font-extrabold ${stCls}">${esc(stLabel)}</span>
                    <span class="rounded-full px-2.5 py-0.5 text-[10px] font-bold ${isCancelledRefund ? 'bg-rose-50 text-rose-700 border border-rose-200' : (isRefund ? 'bg-orange-50 text-orange-700 border border-orange-200' : 'bg-indigo-50 text-indigo-700 border border-indigo-200')}">
                      ${isCancelledRefund ? 'Hoàn tiền Hủy đơn VietQR' : (isRefund ? 'Yêu cầu Hoàn tiền' : 'Yêu cầu Đổi vải mới')}
                    </span>
                    <span class="text-[10px] text-slate-400 ml-auto">${esc(req.NgayTao || '')}</span>
                  </div>

                  <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs">
                    <span class="font-bold text-slate-900"><i class="fa-regular fa-user mr-1 text-slate-400"></i>${esc(req.TenKH)} · ${esc(req.SDT)}</span>
                    <span class="text-slate-600">Giá trị đơn: <strong class="text-slate-900">${money(req.TongThanhToan)}</strong></span>
                    ${isRefund ? `<span class="text-orange-700 font-extrabold">Hoàn: ${money(req.SoTienHoan)} (${req.HinhThucHoan === 'voucher' ? 'Voucher' : 'Chuyển khoản'})</span>` : ''}
                  </div>

                  <div class="text-[11px] text-slate-600"><strong class="text-slate-700">Sản phẩm:</strong> ${itemsText || '—'}</div>

                  <div class="rounded-xl border border-slate-200/80 bg-white p-3 flex items-start gap-3">
                    ${proofImg ? `<a href="${esc(proofImg)}" target="_blank" class="shrink-0 w-16 h-16 rounded-xl overflow-hidden border border-slate-200 bg-slate-50 block" title="Mở ảnh bằng chứng cỡ lớn">
                      <img src="${esc(proofImg)}" alt="Ảnh bằng chứng" class="w-full h-full object-cover">
                    </a>` : `<div class="shrink-0 w-12 h-12 rounded-xl bg-slate-100 text-slate-400 flex items-center justify-center"><i class="fa-regular fa-image"></i></div>`}
                    <div class="min-w-0 text-xs space-y-0.5">
                      <div class="font-extrabold text-slate-900">Lý do: ${esc(req.LyDo)}</div>
                      <p class="text-[11px] text-slate-600">${esc(req.MoTaChiTiet || 'Khách không nhập thêm mô tả chi tiết.')}</p>
                    </div>
                  </div>

                  ${controlsHtml}
                </div>
                ${vietQrPanel}
              </div>
            </article>`;
          }).join('');
        }

        async function loadReturns() {
          listBox.innerHTML = '<div class="rounded-xl bg-slate-50 p-6 text-center text-xs text-slate-500"><i class="fa-solid fa-spinner fa-spin mr-1.5 text-orange-600"></i>Đang tải danh sách khiếu nại…</div>';
          try {
            const res = await fetch('/api/admin/khieu-nai', { credentials: 'same-origin', headers: { Accept: 'application/json' } });
            const result = await res.json();
            if (!res.ok || result.status !== 'success') throw new Error(result.message || 'Không tải được danh sách khiếu nại.');
            allReturns = result.data.requests || [];
            allCancelledOrders = result.data.cancelledOrders || [];
            renderReturns();
          } catch (err) {
            listBox.innerHTML = `<div class="rounded-xl border border-rose-200 bg-rose-50 p-5 text-center text-xs text-rose-700">${esc(err.message)}</div>`;
          }
        }

        tabsBox?.addEventListener('click', e => {
          const btn = e.target.closest('[data-return-tab]');
          if (!btn) return;
          activeReturnTab = btn.dataset.returnTab;
          tabsBox.querySelectorAll('.admin-return-tab').forEach(tab => {
            const active = tab === btn;
            tab.className = active
              ? 'admin-return-tab rounded-xl bg-slate-900 px-3 py-2 text-xs font-bold text-white'
              : 'admin-return-tab rounded-xl bg-slate-100 px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-200';
          });
          renderReturns();
        });

        listBox.addEventListener('click', async e => {
          const btn = e.target.closest('[data-resolve-return]');
          if (!btn) return;
          const decision = btn.dataset.resolveReturn;
          const reqId = btn.dataset.id;
          const refundVia = btn.dataset.refundVia || '';
          const noteInput = document.querySelector(`[data-return-note="${reqId}"]`);
          const restockBox = document.querySelector(`[data-return-restock="${reqId}"]`);
          const note = noteInput ? noteInput.value.trim() : '';
          const nhapLaiKho = restockBox ? !!restockBox.checked : false;

          if (decision === 'reject' && !note) {
            window.alert('Vui lòng nhập lý do từ chối khiếu nại vào ô Phản hồi Admin trước khi bấm Từ chối.');
            if (noteInput) noteInput.focus();
            return;
          }

          const confirmMsg = decision === 'approve_refund'
            ? `Xác nhận DUYỆT HOÀN TIỀN yêu cầu #YC-${reqId}${refundVia === 'voucher' ? ' bằng Voucher REFUND' : ' qua chuyển khoản'}${nhapLaiKho ? ' (CÓ nhập lại kho vải)' : ''}?`
            : (decision === 'approve_exchange'
              ? `Xác nhận DUYỆT ĐỔI KHÚC VẢI MỚI & hoàn tất đơn cho #YC-${reqId}?`
              : `Xác nhận TỪ CHỐI khiếu nại #YC-${reqId}? Đơn hàng sẽ quay về Chờ khách xác nhận (gia hạn 3 ngày).`);
          if (!window.confirm(confirmMsg)) return;

          btn.disabled = true;
          try {
            const res = await fetch(`/api/admin/khieu-nai/${encodeURIComponent(reqId)}/xu-ly`, {
              method: 'POST',
              credentials: 'same-origin',
              headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
              body: JSON.stringify({ decision, phanHoiAdmin: note, nhapLaiKho, refundVia })
            });
            const result = await res.json();
            if (!res.ok || result.status !== 'success') throw new Error(result.message || 'Không xử lý được yêu cầu khiếu nại.');
            window.alert(result.message || 'Đã xử lý yêu cầu khiếu nại thành công!');
            await loadReturns();
            if (typeof window.reloadAdminOnlineOrders === 'function') {
              await window.reloadAdminOnlineOrders();
            }
          } catch (err) {
            window.alert(err.message);
            btn.disabled = false;
          }
        });

        [searchEl, sourceEl, methodEl, fromEl, toEl, cancelledTypeEl].forEach(el => {
          el?.addEventListener(el.tagName === 'INPUT' && el.type === 'search' ? 'input' : 'change', renderReturns);
        });
        resetBtn?.addEventListener('click', () => {
          if (searchEl) searchEl.value = '';
          if (sourceEl) sourceEl.value = 'all';
          if (methodEl) methodEl.value = 'all';
          if (fromEl) fromEl.value = '';
          if (toEl) toEl.value = '';
          if (cancelledTypeEl) cancelledTypeEl.value = 'all';
          renderReturns();
        });
        document.getElementById('refreshReturnRequests')?.addEventListener('click', loadReturns);
        loadReturns();
        window.setInterval(loadReturns, 60000);
      })();

      // =========================================================================
      // ĐIỀU HÀNH ĐỐI SOÁT & THANH TOÁN CÔNG NỢ ĐVVC (#quan-ly-dvvc)
      // =========================================================================
      (() => {
        const unsettledBody = document.getElementById('dvvcUnsettledTableBody');
        const selectedFoot = document.getElementById('dvvcSelectedFoot');
        const settleBatchBtn = document.getElementById('settleBatchDvvcBtn');
        const historyBody = document.getElementById('dvvcHistoryTableBody');
        const summaryBadge = document.getElementById('dvvcSummaryBadge');
        const sidebarDvvcBadge = document.getElementById('sidebarDvvcDebtBadge');
        const histCarrierEl = document.getElementById('dvvcHistCarrierFilter');
        const histDirEl = document.getElementById('dvvcHistDirFilter');
        const settleModal = document.getElementById('settleCarrierModal');
        const settleForm = document.getElementById('settleCarrierForm');
        const ordersModal = document.getElementById('dvvcOrdersModal');
        if (!unsettledBody) return;

        let dvvcData = { summary: {}, carriers: [], history: [] };
        const esc = v => String(v ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
        const money = v => new Intl.NumberFormat('vi-VN').format(Math.round(Number(v) || 0)) + '₫';

        function buildVietQrClientUrl(bankInfo, amount, memo) {
          const amt = Math.round(Math.abs(Number(amount) || 0));
          if (!bankInfo || !bankInfo.account || amt <= 0) return '';
          const bankCode = encodeURIComponent(bankInfo.bankCode || 'VCB');
          const account = encodeURIComponent(String(bankInfo.account).replace(/\s+/g, ''));
          const params = new URLSearchParams({
            amount: String(amt),
            addInfo: String(memo || ''),
            accountName: String(bankInfo.holder || '')
          });
          return `https://img.vietqr.io/image/${bankCode}-${account}-compact2.png?${params.toString()}`;
        }

        function getEligibleCarriers() {
          return (dvvcData.carriers || []).filter(c => Number(c.eligibleCount || 0) > 0);
        }

        function aggregateCarriers(carriers) {
          const agg = {
            carriers,
            count: carriers.length,
            eligibleCount: 0,
            completedCount: 0,
            returnShipCount: 0,
            inTransitCount: 0,
            codCollected: 0,
            outboundFee: 0,
            returnFee: 0,
            totalCarrierFee: 0,
            netSettlement: 0
          };
          carriers.forEach(c => {
            agg.eligibleCount += Number(c.eligibleCount || 0);
            agg.completedCount += Number(c.completedCount || 0);
            agg.returnShipCount += Number(c.returnShipCount || 0);
            agg.inTransitCount += Number(c.inTransitCount || 0);
            agg.codCollected += Number(c.codCollected || 0);
            agg.outboundFee += Number(c.outboundFee || 0);
            agg.returnFee += Number(c.returnFee || 0);
            agg.totalCarrierFee += Number(c.totalCarrierFee || 0);
          });
          agg.netSettlement = Math.round((agg.codCollected - agg.totalCarrierFee) * 100) / 100;
          return agg;
        }

        function syncBatchActionUi() {
          const eligible = getEligibleCarriers();
          const agg = aggregateCarriers(eligible);

          if (settleBatchBtn) {
            if (eligible.length === 0) {
              settleBatchBtn.disabled = true;
              settleBatchBtn.className = 'inline-flex items-center gap-1.5 rounded-xl bg-slate-100 border border-slate-200 px-4 py-2.5 text-xs font-bold text-slate-400 cursor-not-allowed';
              settleBatchBtn.innerHTML = '<i class="fa-solid fa-circle-check text-emerald-500"></i><span>Đã chốt sạch công nợ ĐVVC</span>';
            } else {
              const isDebt = agg.netSettlement < 0;
              settleBatchBtn.disabled = false;
              settleBatchBtn.className = 'inline-flex items-center gap-1.5 rounded-xl px-4 py-2.5 text-xs font-extrabold text-white transition shadow-sm '
                + (isDebt ? 'bg-rose-600 hover:bg-rose-700' : 'bg-emerald-600 hover:bg-emerald-700');
              settleBatchBtn.innerHTML = isDebt
                ? `<i class="fa-solid fa-qrcode"></i><span>Trả nợ gộp ${money(Math.abs(agg.netSettlement))} (${eligible.length} hãng · 1 lượt)</span>`
                : `<i class="fa-solid fa-check-double"></i><span>Gom chốt nhận COD +${money(agg.netSettlement)} (${eligible.length} hãng · 1 lượt)</span>`;
            }
          }

          if (selectedFoot) {
            if (eligible.length === 0) {
              selectedFoot.classList.add('hidden');
              selectedFoot.innerHTML = '';
            } else {
              const isDebt = agg.netSettlement < 0;
              selectedFoot.classList.remove('hidden');
              selectedFoot.innerHTML = `
                <tr>
                  <td class="p-3 pl-4">
                    <div class="font-extrabold text-slate-900">Tổng gom tất cả ${eligible.length} hãng ĐVVC</div>
                    <div class="text-[10px] font-semibold text-cyan-800">${agg.eligibleCount} đơn chưa chốt · Tự tách lưu lịch sử riêng theo từng ĐVVC</div>
                  </td>
                  <td class="p-3 text-center whitespace-nowrap">
                    <span class="text-emerald-700">${agg.completedCount}</span> / <span class="text-rose-600">${agg.returnShipCount}</span> / <span class="text-amber-600">${agg.inTransitCount}</span>
                  </td>
                  <td class="p-3 text-right whitespace-nowrap text-slate-900">${money(agg.codCollected)}</td>
                  <td class="p-3 text-right whitespace-nowrap text-slate-800">${money(agg.outboundFee)}</td>
                  <td class="p-3 text-right whitespace-nowrap ${agg.returnFee > 0 ? 'text-rose-700' : 'text-slate-500'}">${money(agg.returnFee)}</td>
                  <td class="p-3 text-right whitespace-nowrap text-cyan-900">-${money(agg.totalCarrierFee)}</td>
                  <td class="p-3 text-right whitespace-nowrap">
                    <span class="inline-flex rounded-full border px-2.5 py-0.5 font-extrabold ${isDebt ? 'bg-rose-100 border-rose-300 text-rose-800' : 'bg-emerald-100 border-emerald-300 text-emerald-800'}">
                      ${isDebt ? ('Trả gộp ' + money(Math.abs(agg.netSettlement))) : ('Nhận gộp +' + money(agg.netSettlement))}
                    </span>
                  </td>
                  <td class="p-3 pr-4 text-right whitespace-nowrap">
                    <button type="button" id="dvvcFootBatchBtn" class="rounded-lg px-3 py-1.5 text-[10px] font-extrabold text-white shadow-xs transition ${isDebt ? 'bg-rose-600 hover:bg-rose-700' : 'bg-emerald-600 hover:bg-emerald-700'}">
                      <i class="fa-solid ${isDebt ? 'fa-qrcode' : 'fa-check-double'} mr-1"></i>${isDebt ? 'Trả 1 lượt' : 'Chốt 1 lượt'}
                    </button>
                  </td>
                </tr>`;
            }
          }
        }

        function renderDvvcSummary() {
          const s = dvvcData.summary || {};
          const setT = (id, t) => { const el = document.getElementById(id); if (el) el.textContent = t; };
          setT('dvvcKpiCod', money(s.unsettledCod));
          setT('dvvcKpiTotalFee', money(s.unsettledTotalFee));
          setT('dvvcKpiFeeSplit', `Chiều đi: ${money(s.unsettledOutbound)} · Hoàn/đổi trả: ${money(s.unsettledReturnFee)}`);

          const net = Number(s.unsettledNet || 0);
          const netEl = document.getElementById('dvvcKpiNet');
          const netCard = document.getElementById('dvvcKpiNetCard');
          if (netEl) {
            netEl.textContent = (net >= 0 ? '+' : '-') + money(Math.abs(net));
            netEl.className = 'mt-1 text-xl font-extrabold ' + (net < 0 ? 'text-rose-700' : 'text-emerald-700');
          }
          if (netCard) {
            netCard.className = 'rounded-xl border p-4 ' + (net < 0 ? 'border-rose-200 bg-rose-50/50' : 'border-emerald-200 bg-emerald-50/50');
          }
          setT('dvvcKpiNetSub', net < 0 ? 'Shop đang nợ cước ĐVVC (gom trả 1 lượt)' : (net > 0 ? 'ĐVVC cần chuyển COD ròng về Shop (gom chốt 1 lượt)' : 'Đã cân bằng công nợ'));

          setT('dvvcKpiSettledCnt', `${Number(s.settledBatches || 0)} kỳ`);
          setT('dvvcKpiSettledSub', `Đã trả ĐVVC: ${money(s.settledPaidToDvvc)} · Đã nhận COD: ${money(s.settledRecvFromDvvc)}`);

          const activeCarriersCnt = getEligibleCarriers().length;
          if (summaryBadge) {
            summaryBadge.textContent = activeCarriersCnt > 0
              ? `${activeCarriersCnt} hãng có công nợ chưa chốt`
              : 'Đã chốt sạch công nợ ĐVVC';
          }
          if (sidebarDvvcBadge) {
            sidebarDvvcBadge.textContent = String(activeCarriersCnt);
            sidebarDvvcBadge.className = Number(s.totalDebtToCarriers || 0) > 0
              ? 'text-[10px] rounded-full bg-rose-100 text-rose-700 border border-rose-200 px-2 py-0.5 font-extrabold'
              : 'text-[10px] rounded-full bg-cyan-50 text-cyan-800 border border-cyan-200 px-2 py-0.5 font-bold';
          }
        }

        function renderDvvcCarriers() {
          const list = dvvcData.carriers || [];
          if (!list.length) {
            unsettledBody.innerHTML = '<tr><td colspan="8" class="p-6 text-center text-slate-400">Chưa có dữ liệu công nợ ĐVVC.</td></tr>';
            syncBatchActionUi();
            return;
          }
          unsettledBody.innerHTML = list.map((c, idx) => {
            const net = Number(c.netSettlement || 0);
            const hasEligible = Number(c.eligibleCount || 0) > 0;
            const isDebt = net < 0;
            const bank = c.bankInfo || {};
            const netBadge = !hasEligible
              ? '<span class="inline-flex rounded-full bg-slate-100 border border-slate-200 px-2.5 py-0.5 font-bold text-slate-500">0₫ · Đã chốt</span>'
              : (isDebt
                ? `<span class="inline-flex rounded-full bg-rose-50 border border-rose-200 px-2.5 py-0.5 font-extrabold text-rose-700">Nợ ĐVVC ${money(Math.abs(net))}</span>`
                : `<span class="inline-flex rounded-full bg-emerald-50 border border-emerald-200 px-2.5 py-0.5 font-extrabold text-emerald-700">Thu COD +${money(net)}</span>`);

            return `<tr class="hover:bg-slate-50/70 transition">
              <td class="p-3 pl-4">
                <div class="font-extrabold text-slate-900">${esc(c.carrierName)}</div>
                <div class="text-[10px] text-cyan-700 font-semibold">${esc(c.rateLabel)}</div>
                ${bank.bank ? `<div class="text-[10px] text-slate-400 mt-0.5">${esc(bank.bank)} · <span class="font-mono">${esc(bank.account || '')}</span></div>` : ''}
              </td>
              <td class="p-3 text-center whitespace-nowrap">
                <span class="font-extrabold text-emerald-700" title="Đơn giao xong">${c.completedCount}</span>
                <span class="text-slate-300"> / </span>
                <span class="font-extrabold text-rose-600" title="Đơn trả/hoàn/đổi chịu ship">${c.returnShipCount}</span>
                <span class="text-slate-300"> / </span>
                <span class="font-bold text-amber-600" title="Đang giao (chưa vào kỳ chốt)">${c.inTransitCount}</span>
              </td>
              <td class="p-3 text-right font-bold text-slate-900 whitespace-nowrap">${money(c.codCollected)}</td>
              <td class="p-3 text-right text-slate-700 whitespace-nowrap">${money(c.outboundFee)}</td>
              <td class="p-3 text-right font-bold ${Number(c.returnFee) > 0 ? 'text-rose-700' : 'text-slate-400'} whitespace-nowrap">${money(c.returnFee)}</td>
              <td class="p-3 text-right font-extrabold text-cyan-800 whitespace-nowrap">-${money(c.totalCarrierFee)}</td>
              <td class="p-3 text-right whitespace-nowrap">${netBadge}</td>
              <td class="p-3 pr-4 text-right whitespace-nowrap">
                ${hasEligible ? `<button type="button" data-dvvc-orders="${idx}" class="rounded-lg border border-slate-200 bg-white hover:border-slate-900 px-2.5 py-1.5 text-[10px] font-bold text-slate-700 transition">Đơn (${c.eligibleCount})</button>` : '<span class="text-[10px] text-slate-400">—</span>'}
              </td>
            </tr>`;
          }).join('');
          syncBatchActionUi();
        }

        function renderDvvcHistory() {
          if (!historyBody) return;
          const cFilter = histCarrierEl?.value || 'all';
          const dFilter = histDirEl?.value || 'all';
          const allHist = dvvcData.history || [];
          const txCounts = {};
          allHist.forEach(h => {
            const ref = String(h.MaGiaoDich || '');
            if (ref) txCounts[ref] = (txCounts[ref] || 0) + 1;
          });
          const filtered = allHist.filter(h => {
            if (cFilter !== 'all' && String(h.DonViVanChuyen || '') !== cFilter) return false;
            if (dFilter !== 'all' && String(h.ChieuThanhToan || '') !== dFilter) return false;
            return true;
          });
          if (!filtered.length) {
            historyBody.innerHTML = '<tr><td colspan="7" class="p-6 text-center text-slate-400">Chưa có kỳ đối soát / trả nợ ĐVVC nào khớp bộ lọc.</td></tr>';
            return;
          }
          historyBody.innerHTML = filtered.map(h => {
            const isShopPay = h.ChieuThanhToan === 'shop_tra_dvvc' || Number(h.SoTienRong) < 0;
            const sharedBatch = h.MaGiaoDich && (txCounts[h.MaGiaoDich] || 0) > 1;
            return `<tr class="hover:bg-slate-50/70 transition">
              <td class="p-3 pl-4 whitespace-nowrap">
                <div class="font-mono font-extrabold text-slate-900">#DS-${h.MaDoiSoat}</div>
                <div class="font-mono text-[10px] text-indigo-700 font-bold flex items-center gap-1">
                  <span>${esc(h.MaGiaoDich || '')}</span>
                  ${sharedBatch ? '<span class="rounded bg-cyan-50 border border-cyan-200 px-1 py-0.2 text-[9px] font-sans font-extrabold text-cyan-800">Gộp lượt</span>' : ''}
                </div>
              </td>
              <td class="p-3 font-bold text-slate-900">${esc(h.DonViVanChuyen)}</td>
              <td class="p-3 text-center whitespace-nowrap">
                <span class="font-bold text-emerald-700">${h.SoDonHoanTat}</span> / <span class="font-bold text-rose-600">${h.SoDonHoanTra}</span>
              </td>
              <td class="p-3 text-right whitespace-nowrap text-slate-800 font-semibold">${money(h.TongCODThuHo)}</td>
              <td class="p-3 text-right whitespace-nowrap">
                <div class="font-bold text-cyan-800">${money(h.TongCuocDVVC)}</div>
                ${Number(h.TongCuocHoanTra) > 0 ? `<div class="text-[10px] text-rose-600">(Hoàn/đổi: ${money(h.TongCuocHoanTra)})</div>` : ''}
              </td>
              <td class="p-3 text-right whitespace-nowrap">
                <span class="inline-flex rounded-full px-2.5 py-0.5 text-[10px] font-extrabold ${isShopPay ? 'bg-rose-50 text-rose-700 border border-rose-200' : 'bg-emerald-50 text-emerald-700 border border-emerald-200'}">
                  ${isShopPay ? ('Shop trả ' + money(Math.abs(h.SoTienRong))) : ('Nhận COD +' + money(h.SoTienRong))}
                </span>
              </td>
              <td class="p-3 pr-4">
                <div class="text-slate-700">${esc(h.GhiChu || '—')}</div>
                <div class="text-[10px] text-slate-400 mt-0.5">${esc(h.NgayChot || '')}</div>
              </td>
            </tr>`;
          }).join('');
        }

        function openBatchSettleModal() {
          const carriers = getEligibleCarriers();
          if (!settleModal || !carriers.length) return;
          const agg = aggregateCarriers(carriers);
          const net = agg.netSettlement;
          const isDebt = net < 0;
          const summary = dvvcData.summary || {};
          const bankInfo = carriers.length === 1
            ? (carriers[0].bankInfo || summary.batchBankInfo)
            : (summary.batchBankInfo || { bank: 'Vietcombank', bankCode: 'VCB', account: '1049888999', holder: 'CONG DOI SOAT TIEM VAI ONLINE' });
          const memo = carriers.length === 1
            ? (carriers[0].memo || summary.batchMemo || '')
            : (summary.batchMemo || ('AURADVVCALL' + new Date().toISOString().slice(2, 10).replace(/-/g, '')));

          document.getElementById('settleCarrierNameInput').value = 'ALL';
          document.getElementById('settleTxRefInput').value = memo;
          document.getElementById('settleNoteInput').value = '';

          const pill = document.getElementById('settleModalPill');
          pill.textContent = isDebt
            ? `Thanh toán gộp ${carriers.length} ĐVVC (1 lượt)`
            : `Gom chốt nhận COD ${carriers.length} ĐVVC (1 lượt)`;
          pill.className = 'inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-[10px] font-extrabold uppercase '
            + (isDebt ? 'bg-rose-50 border-rose-200 text-rose-700' : 'bg-emerald-50 border-emerald-200 text-emerald-700');

          document.getElementById('settleModalTitle').textContent = `Gom tất cả ${carriers.length} hãng ĐVVC (${agg.eligibleCount} đơn chưa chốt)`;

          const breakdownHtml = carriers.map(c => {
            const cNet = Number(c.netSettlement || 0);
            return `<div class="flex items-center justify-between text-[11px] py-1 border-b border-slate-200/60 last:border-b-0">
              <span class="font-bold text-slate-700">${esc(c.carrierName)} <span class="font-normal text-slate-400">(${c.eligibleCount} đơn)</span></span>
              <span class="font-extrabold ${cNet < 0 ? 'text-rose-700' : 'text-emerald-700'}">${cNet < 0 ? ('-' + money(Math.abs(cNet))) : ('+' + money(cNet))}</span>
            </div>`;
          }).join('');

          document.getElementById('settleModalSummary').innerHTML = `
            <div class="rounded-lg bg-white border border-slate-200 px-3 py-1.5 mb-2">
              <div class="text-[10px] font-extrabold uppercase tracking-wider text-slate-400 mb-1">Sẽ tự động lưu lịch sử riêng cho từng ĐVVC</div>
              ${breakdownHtml}
            </div>
            <div class="flex justify-between"><span>Tổng COD các hãng thu hộ (${agg.completedCount} đơn giao):</span><strong class="text-slate-900">${money(agg.codCollected)}</strong></div>
            <div class="flex justify-between"><span>Tổng cước chiều đi:</span><strong class="text-cyan-800">-${money(agg.outboundFee)}</strong></div>
            <div class="flex justify-between"><span>Tổng cước hoàn / đổi trả (${agg.returnShipCount} đơn):</span><strong class="text-rose-700">-${money(agg.returnFee)}</strong></div>
            <div class="flex justify-between pt-2 border-t border-slate-200 text-sm font-extrabold">
              <span>${isDebt ? 'Tổng tiền Shop cần trả gộp (1 lượt):' : 'Tổng COD ròng nhận gộp (1 lượt):'}</span>
              <span class="${isDebt ? 'text-rose-700' : 'text-emerald-700'}">${money(Math.abs(net))}</span>
            </div>`;

          const qrWrap = document.getElementById('settleModalQrWrap');
          const qrUrl = isDebt ? buildVietQrClientUrl(bankInfo, Math.abs(net), memo) : '';
          if (isDebt && qrUrl) {
            document.getElementById('settleModalQrImg').src = qrUrl;
            document.getElementById('settleModalBankInfo').innerHTML = `
              <div><strong>${carriers.length > 1 ? 'Cổng thanh toán gộp' : 'Ngân hàng'}:</strong> ${esc(bankInfo.bank || '')}</div>
              <div><strong>Số tài khoản:</strong> <span class="font-mono font-bold text-slate-900">${esc(bankInfo.account || '')}</span></div>
              <div><strong>Đơn vị thụ hưởng:</strong> ${esc(bankInfo.holder || '')}</div>
              <div><strong>Nội dung CK:</strong> <span class="font-mono font-bold text-emerald-700">${esc(memo)}</span></div>`;
            qrWrap.classList.remove('hidden');
          } else {
            qrWrap.classList.add('hidden');
          }

          const submitBtn = document.getElementById('submitSettleCarrierBtn');
          if (submitBtn) {
            submitBtn.innerHTML = isDebt
              ? `<i class="fa-solid fa-check"></i> Xác nhận đã trả gộp ${carriers.length} ĐVVC`
              : `<i class="fa-solid fa-check-double"></i> Xác nhận gom chốt ${carriers.length} ĐVVC`;
          }
          settleModal.classList.remove('hidden');
          settleModal.classList.add('flex');
        }

        function closeSettleModal() {
          settleModal?.classList.add('hidden');
          settleModal?.classList.remove('flex');
        }

        function openOrdersModal(carrier) {
          if (!ordersModal || !carrier) return;
          document.getElementById('dvvcOrdersModalTitle').textContent = `Chi tiết đơn chưa chốt — ${carrier.carrierName} (${carrier.eligibleCount} đơn)`;
          const stNames = { da_giao: 'Đã giao', hoan_tat: 'Hoàn tất', da_hoan_tien: 'Đã hoàn tiền (Trả hàng)', da_huy: 'Đã hủy sau bàn giao' };
          document.getElementById('dvvcOrdersModalBody').innerHTML = (carrier.unsettledOrders || []).map(o => `
            <tr class="hover:bg-slate-50">
              <td class="p-2.5 pl-3 font-mono font-bold text-indigo-700">#${esc(o.MaDon)}</td>
              <td class="p-2.5 font-semibold text-slate-800">${esc(o.TenKH)} <span class="text-[10px] text-slate-400">(${esc(o.PhuongThuc)})</span></td>
              <td class="p-2.5">${esc(stNames[o.TrangThai] || o.TrangThai)}</td>
              <td class="p-2.5 text-right font-semibold text-slate-900">${money(o.CODThuHo)}</td>
              <td class="p-2.5 text-right text-slate-700">${money(o.CuocChieuDi)}</td>
              <td class="p-2.5 text-right font-bold ${Number(o.CuocHoanTra) > 0 ? 'text-rose-600' : 'text-slate-400'}">${money(o.CuocHoanTra)}</td>
              <td class="p-2.5 pr-3 text-right font-extrabold text-cyan-800">${money(o.TongCuoc)}</td>
            </tr>`).join('');
          ordersModal.classList.remove('hidden');
          ordersModal.classList.add('flex');
        }

        async function loadDvvcReconciliation() {
          try {
            const res = await fetch('/api/admin/doi-soat-dvvc', { credentials: 'same-origin', headers: { Accept: 'application/json' } });
            const result = await res.json();
            if (!res.ok || result.status !== 'success') throw new Error(result.message || 'Không tải được dữ liệu đối soát ĐVVC.');
            dvvcData = result.data || { summary: {}, carriers: [], history: [] };
            renderDvvcSummary();
            renderDvvcCarriers();
            renderDvvcHistory();
          } catch (err) {
            unsettledBody.innerHTML = `<tr><td colspan="8" class="p-6 text-center text-rose-600">${esc(err.message)}</td></tr>`;
          }
        }

        settleBatchBtn?.addEventListener('click', openBatchSettleModal);

        selectedFoot?.addEventListener('click', e => {
          if (e.target.closest('#dvvcFootBatchBtn')) {
            openBatchSettleModal();
          }
        });

        unsettledBody.addEventListener('click', e => {
          const ordBtn = e.target.closest('[data-dvvc-orders]');
          if (ordBtn) {
            openOrdersModal((dvvcData.carriers || [])[Number(ordBtn.dataset.dvvcOrders)]);
          }
        });

        settleForm?.addEventListener('submit', async e => {
          e.preventDefault();
          const btn = document.getElementById('submitSettleCarrierBtn');
          if (btn) btn.disabled = true;
          try {
            const res = await fetch('/api/admin/doi-soat-dvvc/chot', {
              method: 'POST',
              credentials: 'same-origin',
              headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
              body: JSON.stringify({
                settleAll: true,
                maGiaoDich: document.getElementById('settleTxRefInput').value.trim(),
                ghiChu: document.getElementById('settleNoteInput').value.trim()
              })
            });
            const result = await res.json();
            if (!res.ok || result.status !== 'success') throw new Error(result.message || 'Không chốt được đối soát ĐVVC.');
            closeSettleModal();
            window.alert(result.message || 'Đã chốt kỳ đối soát ĐVVC thành công!');
            await loadDvvcReconciliation();
          } catch (err) {
            window.alert(err.message);
          } finally {
            if (btn) btn.disabled = false;
          }
        });

        document.getElementById('closeSettleModalBtn')?.addEventListener('click', closeSettleModal);
        document.getElementById('cancelSettleModalBtn')?.addEventListener('click', closeSettleModal);
        settleModal?.addEventListener('click', e => { if (e.target === settleModal) closeSettleModal(); });
        document.getElementById('closeDvvcOrdersModalBtn')?.addEventListener('click', () => { ordersModal?.classList.add('hidden'); ordersModal?.classList.remove('flex'); });
        ordersModal?.addEventListener('click', e => { if (e.target === ordersModal) { ordersModal.classList.add('hidden'); ordersModal.classList.remove('flex'); } });
        histCarrierEl?.addEventListener('change', renderDvvcHistory);
        histDirEl?.addEventListener('change', renderDvvcHistory);
        document.getElementById('refreshDvvcReconciliation')?.addEventListener('click', loadDvvcReconciliation);

        loadDvvcReconciliation();
        window.setInterval(loadDvvcReconciliation, 60000);
      })();

      let allAffiliateRequestsHistory = [];
      let activeAffHistFilter = 'all';
      let allAffiliatePartners = [];

      const PARTNER_LEVELS = ['Đối tác mới', 'Thợ may đối tác', 'Đối tác Đồng', 'Đối tác Bạc', 'Đối tác Vàng', 'Đối tác Kim Cương'];

      function fmtVnd(v) {
        return new Intl.NumberFormat('vi-VN').format(Math.round(Number(v) || 0)) + '₫';
      }

      async function loadAffiliateRequests() {
        const tbody = document.getElementById('affiliateTableBody');
        const badge = document.getElementById('badgeAffCount');
        const sideBadge = document.getElementById('sidebarAffPendingBadge');
        try {
          const res = await fetch('/api/admin/affiliate-requests?trangThai=all', { credentials: 'same-origin' });
          const result = await res.json();
          if (!res.ok || result.status !== 'success') {
            if (tbody) tbody.innerHTML = `<tr><td colspan="7" class="px-4 py-4 text-center text-rose-500">Lỗi: ${escapeHtml(result.message || 'Không thể tải danh sách')}</td></tr>`;
            return;
          }

          allAffiliateRequestsHistory = result.data || [];
          const pending = allAffiliateRequestsHistory.filter(i => i.TrangThai === 'Chờ duyệt');
          if (badge) badge.textContent = `${pending.length} Đơn chờ`;
          if (sideBadge) sideBadge.textContent = String(pending.length);

          if (tbody) {
            if (pending.length === 0) {
              tbody.innerHTML = `<tr><td colspan="7" class="px-4 py-6 text-center text-slate-400"><i class="fa-regular fa-circle-check text-emerald-500 text-base mr-1"></i> Không có đơn đăng ký thợ may nào đang chờ duyệt.</td></tr>`;
            } else {
              tbody.innerHTML = pending.map(item => `
                <tr class="hover:bg-slate-50 transition">
                  <td class="px-4 py-3 font-mono font-bold text-slate-900">#AFF-${item.MaDKAff}</td>
                  <td class="px-4 py-3 font-bold text-slate-900">${escapeHtml(item.TenKH)}</td>
                  <td class="px-4 py-3 font-mono text-indigo-600">${escapeHtml(item.Email)}</td>
                  <td class="px-4 py-3 font-mono">${escapeHtml(item.SDT || '—')}</td>
                  <td class="px-4 py-3 text-slate-500">${item.NgayDangKy ? item.NgayDangKy.substring(0, 16) : '—'}</td>
                  <td class="px-4 py-3">
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200">Chờ duyệt</span>
                  </td>
                  <td class="px-4 py-3 text-right space-x-1.5 whitespace-nowrap">
                    <button onclick="approveAffiliate(${item.MaDKAff}, '${escapeHtml(item.TenKH)}')" class="px-3 py-1 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs shadow-sm transition inline-flex items-center gap-1">
                      <i class="fa-solid fa-check"></i> Duyệt
                    </button>
                    <button onclick="rejectAffiliate(${item.MaDKAff}, '${escapeHtml(item.TenKH)}')" class="px-2.5 py-1 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-600 font-bold text-xs border border-rose-200 transition inline-flex items-center gap-1">
                      <i class="fa-solid fa-xmark"></i> Từ chối
                    </button>
                  </td>
                </tr>
              `).join('');
            }
          }

          renderAffiliateHistory();
        } catch (e) {
          if (tbody) tbody.innerHTML = `<tr><td colspan="7" class="px-4 py-4 text-center text-rose-500">Lỗi kết nối máy chủ khi tải đơn đăng ký thợ may.</td></tr>`;
        }
      }

      function renderAffiliateHistory() {
        const tbody = document.getElementById('affiliateHistoryTableBody');
        const badge = document.getElementById('badgeAffHistCount');
        if (!tbody) return;
        if (badge) badge.textContent = `${allAffiliateRequestsHistory.length} Hồ sơ`;

        const statuses = ['all', 'Đã duyệt', 'Chờ duyệt', 'Chờ xác thực email', 'Từ chối'];
        statuses.forEach(st => {
          const el = document.querySelector(`[data-aff-hist-count="${st}"]`);
          if (!el) return;
          const cnt = st === 'all'
            ? allAffiliateRequestsHistory.length
            : allAffiliateRequestsHistory.filter(i => i.TrangThai === st).length;
          el.textContent = `(${cnt})`;
        });

        const visible = activeAffHistFilter === 'all'
          ? allAffiliateRequestsHistory
          : allAffiliateRequestsHistory.filter(i => i.TrangThai === activeAffHistFilter);

        if (!visible.length) {
          tbody.innerHTML = `<tr><td colspan="6" class="px-4 py-6 text-center text-slate-400">Không có hồ sơ đăng ký nào trong mục này.</td></tr>`;
          return;
        }

        const badgeMap = {
          'Đã duyệt':           'bg-emerald-50 text-emerald-700 border-emerald-200',
          'Chờ duyệt':          'bg-amber-50 text-amber-700 border-amber-200',
          'Chờ xác thực email': 'bg-sky-50 text-sky-700 border-sky-200',
          'Từ chối':            'bg-rose-50 text-rose-700 border-rose-200'
        };

        tbody.innerHTML = visible.map(item => {
          const stCls = badgeMap[item.TrangThai] || 'bg-slate-100 text-slate-700 border-slate-200';
          return `
            <tr class="hover:bg-slate-50/70 transition">
              <td class="px-4 py-3 font-mono font-bold text-slate-900 whitespace-nowrap">#AFF-${item.MaDKAff}</td>
              <td class="px-4 py-3 font-bold text-slate-900">${escapeHtml(item.TenKH)}</td>
              <td class="px-4 py-3">
                <div class="font-mono text-indigo-600">${escapeHtml(item.Email)}</div>
                <div class="text-[11px] text-slate-500 font-mono">${escapeHtml(item.SDT || '—')}</div>
              </td>
              <td class="px-4 py-3 text-slate-500 whitespace-nowrap">${item.NgayDangKy ? item.NgayDangKy.substring(0, 16) : '—'}</td>
              <td class="px-4 py-3 whitespace-nowrap">
                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold border ${stCls}">${escapeHtml(item.TrangThai)}</span>
              </td>
              <td class="px-4 py-3 text-slate-600 max-w-xs">${escapeHtml(item.GhiChu || (item.TrangThai === 'Đã duyệt' ? 'Đã kích hoạt tài khoản Đối tác Thợ may' : (item.TrangThai === 'Chờ xác thực email' ? 'Khách chưa bấm link xác thực trong email' : '—')))}</td>
            </tr>
          `;
        }).join('');
      }

      async function loadAffiliatePartners() {
        const tbody = document.getElementById('partnerActivityTableBody');
        if (!tbody) return;
        try {
          const res = await fetch('/api/admin/affiliate-partners', { credentials: 'same-origin' });
          const result = await res.json();
          if (!res.ok || result.status !== 'success') {
            tbody.innerHTML = `<tr><td colspan="7" class="px-4 py-4 text-center text-rose-500">Lỗi: ${escapeHtml(result.message || 'Không tải được danh sách thợ may')}</td></tr>`;
            return;
          }
          allAffiliatePartners = result.data || [];
          renderAffiliatePartners();
        } catch (e) {
          tbody.innerHTML = `<tr><td colspan="7" class="px-4 py-4 text-center text-rose-500">Lỗi kết nối máy chủ khi tải hoạt động đối tác.</td></tr>`;
        }
      }

      function renderAffiliatePartners() {
        const tbody = document.getElementById('partnerActivityTableBody');
        if (!tbody) return;

        const q = (document.getElementById('partnerSearchInput')?.value || '').trim().toLowerCase();
        const stFilter = document.getElementById('partnerStatusFilter')?.value || 'all';

        const activeCount = allAffiliatePartners.filter(p => p.IsActive).length;
        const lockedCount = allAffiliatePartners.length - activeCount;
        const totalLb = allAffiliatePartners.reduce((s, p) => s + Number(p.ApprovedLookbooks || 0), 0);
        const pendingLb = allAffiliatePartners.reduce((s, p) => s + Number(p.PendingLookbooks || 0), 0);
        const doneOrders = allAffiliatePartners.reduce((s, p) => s + Number(p.CompletedTailoringOrders || 0), 0);
        const activeOrders = allAffiliatePartners.reduce((s, p) => s + Number(p.ActiveTailoringOrders || 0), 0);
        const walletSum = allAffiliatePartners.reduce((s, p) => s + Number(p.CurrentBalance || 0), 0);
        const pendingWd = allAffiliatePartners.reduce((s, p) => s + Number(p.PendingWithdrawals || 0), 0);

        const setTxt = (id, val) => { const el = document.getElementById(id); if (el) el.textContent = val; };
        setTxt('badgePartnerCount', `${allAffiliatePartners.length} Đối tác`);
        setTxt('kpiPartnerTotal', String(allAffiliatePartners.length));
        setTxt('kpiPartnerActiveNote', `${activeCount} hoạt động · ${lockedCount} khóa`);
        setTxt('kpiPartnerLookbooks', String(totalLb));
        setTxt('kpiPartnerPendingLb', `${pendingLb} bài đang chờ duyệt`);
        setTxt('kpiPartnerTailorOrders', String(doneOrders));
        setTxt('kpiPartnerActiveOrders', `${activeOrders} đơn đang thực hiện`);
        setTxt('kpiPartnerWalletSum', fmtVnd(walletSum));
        setTxt('kpiPartnerPendingWd', `${pendingWd} lệnh rút chờ xử lý`);

        const visible = allAffiliatePartners.filter(p => {
          if (stFilter === 'active' && !p.IsActive) return false;
          if (stFilter === 'locked' && p.IsActive) return false;
          if (!q) return true;
          const hay = [p.TenNV, p.TenTiemMay, p.Email, p.SDT, p.AffiliateCode, p.CapBac].join(' ').toLowerCase();
          return hay.includes(q);
        });

        if (!visible.length) {
          tbody.innerHTML = `<tr><td colspan="7" class="px-4 py-6 text-center text-slate-400">Không tìm thấy đối tác thợ may phù hợp.</td></tr>`;
          return;
        }

        tbody.innerHTML = visible.map(p => {
          const totalIncome = Number(p.AffiliateCommissionTotal || 0) + Number(p.TailoringFeeTotal || 0);
          const hasLogin = Boolean(p.MaKH);
          const levelsForRow = PARTNER_LEVELS.includes(p.CapBac) ? PARTNER_LEVELS : [p.CapBac, ...PARTNER_LEVELS];
          const levelOptions = levelsForRow.map(lv =>
            `<option value="${escapeHtml(lv)}" ${p.CapBac === lv ? 'selected' : ''}>${escapeHtml(lv)}</option>`
          ).join('');
          return `
            <tr class="hover:bg-slate-50/70 transition ${p.IsActive ? '' : 'bg-rose-50/30'}">
              <td class="px-3.5 py-3">
                <div class="font-bold text-slate-900">${escapeHtml(p.TenTiemMay || p.TenNV)}</div>
                <div class="text-[11px] text-slate-500">${escapeHtml(p.TenNV)}${p.SDT ? ' · ' + escapeHtml(p.SDT) : ''}</div>
                ${p.Email ? `<div class="text-[10px] font-mono text-indigo-600">${escapeHtml(p.Email)}</div>` : ''}
              </td>
              <td class="px-3.5 py-3 space-y-1.5">
                <div>
                  ${p.AffiliateCode
                    ? `<span class="px-2 py-0.5 rounded bg-indigo-50 border border-indigo-200 font-mono font-bold text-[10px] text-indigo-700">${escapeHtml(p.AffiliateCode)}</span>`
                    : `<span class="text-[10px] text-slate-400">Chưa tạo mã</span>`}
                </div>
                <select onchange="updatePartnerLevel(${p.MaNV}, this.value)"
                        class="rounded-lg border border-slate-200 bg-white px-2 py-1 text-[11px] font-semibold text-slate-700 focus:border-slate-900 focus:ring-0">
                  ${levelOptions}
                </select>
              </td>
              <td class="px-3.5 py-3 text-center whitespace-nowrap">
                <span class="font-extrabold text-slate-900">${p.ApprovedLookbooks}</span> <span class="text-slate-400">bài</span>
                ${p.PendingLookbooks > 0 ? `<div class="text-[10px] font-bold text-amber-600">+${p.PendingLookbooks} chờ duyệt</div>` : ''}
              </td>
              <td class="px-3.5 py-3 text-center whitespace-nowrap">
                <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 font-bold text-[11px]">${p.CompletedTailoringOrders} xong</span>
                ${p.ActiveTailoringOrders > 0 ? `<div class="text-[10px] font-bold text-indigo-600 mt-0.5">${p.ActiveTailoringOrders} đang chạy</div>` : ''}
              </td>
              <td class="px-3.5 py-3 text-right whitespace-nowrap">
                <div class="font-extrabold text-slate-900">Ví: ${fmtVnd(p.CurrentBalance)}</div>
                <div class="text-[10px] text-emerald-700 font-semibold">Thu nhập: ${fmtVnd(totalIncome)}</div>
                <div class="text-[10px] text-slate-400">Đã rút: ${fmtVnd(p.TotalWithdrawn)}</div>
              </td>
              <td class="px-3.5 py-3 text-center whitespace-nowrap">
                ${p.IsActive
                  ? `<span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-emerald-50 text-emerald-700 border border-emerald-200"><span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>Hoạt động</span>`
                  : `<span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-rose-50 text-rose-700 border border-rose-200"><span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>Tạm khóa</span>`}
              </td>
              <td class="px-3.5 py-3 text-right whitespace-nowrap space-x-1">
                ${hasLogin
                  ? `<button type="button" onclick="togglePartnerStatus(${p.MaNV}, '${escapeHtml(p.TenTiemMay || p.TenNV)}', ${p.IsActive ? 'true' : 'false'})"
                             class="px-2.5 py-1.5 rounded-lg text-[11px] font-bold border transition ${p.IsActive ? 'border-rose-200 bg-rose-50 text-rose-700 hover:bg-rose-100' : 'border-emerald-200 bg-emerald-600 text-white hover:bg-emerald-700'}">
                       <i class="fa-solid ${p.IsActive ? 'fa-lock' : 'fa-unlock'} mr-1"></i>${p.IsActive ? 'Tạm khóa' : 'Mở khóa'}
                     </button>`
                  : `<span class="text-[10px] text-slate-400 mr-1" title="Hồ sơ mẫu chưa liên kết đăng nhập">Hồ sơ mẫu</span>`}
                <a href="/index.php?module=lookbook&amp;tab=tailor&amp;tailor_id=${p.MaNV}" target="_blank"
                   class="inline-flex items-center justify-center w-7 h-7 rounded-lg border border-slate-200 hover:border-slate-900 text-slate-600 hover:text-slate-900 transition align-middle"
                   title="Mở hồ sơ Cổng Thợ May">
                  <i class="fa-solid fa-arrow-up-right-from-square text-[10px]"></i>
                </a>
              </td>
            </tr>
          `;
        }).join('');
      }

      async function togglePartnerStatus(maNV, name, currentlyActive) {
        const verb = currentlyActive ? 'TẠM KHÓA tài khoản (chặn đăng nhập)' : 'MỞ KHÓA hoạt động lại';
        if (!confirm(`Bạn muốn ${verb} cho thợ may "${name}"?`)) return;
        try {
          const res = await fetch(`/api/admin/affiliate-partners/${maNV}/toggle-status`, {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
            body: '{}'
          });
          const result = await res.json();
          if (!res.ok || result.status !== 'success') throw new Error(result.message || 'Không cập nhật được trạng thái.');
          alert(result.message);
          await loadAffiliatePartners();
        } catch (err) {
          alert('Lỗi: ' + err.message);
        }
      }

      async function updatePartnerLevel(maNV, capBac) {
        try {
          const res = await fetch(`/api/admin/affiliate-partners/${maNV}/update-level`, {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
            body: JSON.stringify({ capBac })
          });
          const result = await res.json();
          if (!res.ok || result.status !== 'success') throw new Error(result.message || 'Không cập nhật được cấp bậc.');
          await loadAffiliatePartners();
        } catch (err) {
          alert('Lỗi: ' + err.message);
          await loadAffiliatePartners();
        }
      }

      async function refreshAllAffiliateAdmin() {
        await Promise.all([loadAffiliateRequests(), loadAffiliatePartners()]);
      }

      async function approveAffiliate(id, name) {
        if (!confirm(`Xác nhận DUYỆT cho thợ may: "${name}"?\nSau khi duyệt, tài khoản này sẽ chính thức trở thành Affiliate và có thể đăng nhập vào Cổng Thợ May.`)) return;

        try {
          const res = await fetch(`/api/admin/affiliate-requests/approve?id=${id}`, { method: 'POST', credentials: 'same-origin' });
          const result = await res.json();
          if (res.ok && result.status === 'success') {
            alert(`Đã duyệt thành công cho thợ may: ${name}!`);
            refreshAllAffiliateAdmin();
          } else {
            alert('Lỗi: ' + (result.message || 'Không thể duyệt'));
          }
        } catch (e) {
          alert('Lỗi kết nối máy chủ.');
        }
      }

      async function rejectAffiliate(id, name) {
        const reason = prompt(`Nhập lý do từ chối thợ may "${name}":`, 'Không đủ điều kiện đối tác');
        if (reason === null) return;

        try {
          const res = await fetch(`/api/admin/affiliate-requests/reject?id=${id}`, {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ ghiChu: reason })
          });
          const result = await res.json();
          if (res.ok && result.status === 'success') {
            alert(`Đã từ chối đơn của ${name}.`);
            refreshAllAffiliateAdmin();
          } else {
            alert('Lỗi: ' + (result.message || 'Không thể từ chối'));
          }
        } catch (e) {
          alert('Lỗi kết nối máy chủ.');
        }
      }

      function escapeHtml(str) {
        if (!str) return '';
        return String(str).replace(/[&<>"']/g, function(m) {
          return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' }[m];
        });
      }

      document.addEventListener('DOMContentLoaded', () => {
        refreshAllAffiliateAdmin();
        document.getElementById('partnerSearchInput')?.addEventListener('input', renderAffiliatePartners);
        document.getElementById('partnerStatusFilter')?.addEventListener('change', renderAffiliatePartners);
        document.getElementById('affHistoryFilterTabs')?.addEventListener('click', (e) => {
          const btn = e.target.closest('[data-aff-hist]');
          if (!btn) return;
          activeAffHistFilter = btn.getAttribute('data-aff-hist') || 'all';
          document.querySelectorAll('.aff-hist-tab').forEach(t => {
            const act = t === btn;
            t.classList.toggle('bg-slate-900', act);
            t.classList.toggle('text-white', act);
            t.classList.toggle('ring-2', act);
            t.classList.toggle('ring-slate-900/20', act);
          });
          renderAffiliateHistory();
        });
      });
    </script>
</main>
<!-- END: MainContentWorkspace -->
<?php require __DIR__ . '/../components/footer.php'; ?>
