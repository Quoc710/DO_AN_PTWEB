<?php
/**
 * Header & Sidebar Component cho Module Admin
 * Vị trí: frontend/src/modules/Admin/components/header.php
 */
$scriptName = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
$baseUrl = '';
if (($pos = strpos($scriptName, '/backend/')) !== false) {
  $baseUrl = substr($scriptName, 0, $pos);
} elseif (($pos = strpos($scriptName, '/frontend/')) !== false) {
  $baseUrl = substr($scriptName, 0, $pos);
} else {
  $baseUrl = rtrim(dirname($scriptName), '/');
}
$routerUrl = ($baseUrl !== '' ? $baseUrl : '') . '/index.php';
$assetsUrl = ($baseUrl !== '' ? $baseUrl : '') . '/frontend/public/assets';
$projectRootDir = dirname(__DIR__, 5);
?>
<!DOCTYPE html>

<html class="light" lang="vi">

<head>
  <meta charset="utf-8" />
  <meta content="width=device-width, initial-scale=1.0" name="viewport" />
  <title>Tiệm Vải Online — Quản trị &amp; Điều hành</title>
  <script src="<?= htmlspecialchars($assetsUrl, ENT_QUOTES, 'UTF-8') ?>/js/tab-session.js?v=<?= @filemtime($projectRootDir . '/frontend/public/assets/js/tab-session.js') ?: 1 ?>"></script>
  <!-- Tailwind CSS CDN with Plugins -->
  <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
  <!-- Tailwind Configuration for Light Theme matching inspiration -->
  <script>
    window.AURA_ROUTER_URL = <?= json_encode($routerUrl, JSON_UNESCAPED_SLASHES) ?>;
    tailwind.config = {
      darkMode: 'class',
      theme: {
        extend: {
          colors: {
            brand: {
              50: '#ecfdf5',
              100: '#d1fae5',
              400: '#34d399',
              500: '#10b981',
              600: '#059669',
              700: '#047857'
            },
            primaryDark: '#0f172a',
            surface: {
              base: '#f8fafc',
              card: '#ffffff',
              hover: '#f1f5f9',
              border: '#e2e8f0',
              borderSubtle: '#f1f5f9'
            }
          },
          fontFamily: {
            sans: ['Inter', 'system-ui', '-apple-system', 'Segoe UI', 'Roboto', 'sans-serif'],
          }
        }
      }
    }
  </script>
  <!-- Google Fonts: Inter -->
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&amp;display=swap"
    rel="stylesheet" />
  <!-- Font Awesome Icons -->
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet" />
  <!-- Custom Styles for Scrollbars & Refined UI -->
  <link
    href="<?= htmlspecialchars($assetsUrl, ENT_QUOTES, 'UTF-8') ?>/css/style.css?v=<?= @filemtime($projectRootDir . '/frontend/public/assets/css/style.css') ?: time() ?>"
    rel="stylesheet" />
</head>

<body
  class="bg-[#f8fafc] text-slate-800 font-sans antialiased h-screen overflow-hidden flex flex-col selection:bg-slate-900 selection:text-white">
  <!-- BEGIN: TopHeader -->
  <header
    class="relative h-16 bg-white border-b border-slate-200 flex-shrink-0 z-50 px-6 flex items-center justify-between"
    data-purpose="top-navigation">
    <!-- Brand & Section Breadcrumb -->
    <div class="flex items-center space-x-6">
      <div class="flex items-center space-x-3 shrink-0">
        <div class="w-8 h-8 rounded-lg bg-slate-900 flex items-center justify-center font-bold text-white shadow-sm">
          <i class="fa-solid fa-shapes text-sm"></i>
        </div>
        <div>
          <div class="flex items-center space-x-1.5">
            <span class="font-bold tracking-tight text-sm text-slate-900 uppercase">TIỆM VẢI ONLINE</span>
          </div>
          <span class="text-[10px] text-slate-400 font-medium uppercase tracking-wider block -mt-0.5 whitespace-nowrap">Phân hệ điều hành</span>
        </div>
      </div>
    </div>
    <nav class="hidden lg:flex items-center gap-1 rounded-xl border border-slate-200 bg-slate-100 p-1 shrink-0" aria-label="Phân hệ website">
      <a href="<?= htmlspecialchars($routerUrl, ENT_QUOTES, 'UTF-8') ?>?module=storefront" class="whitespace-nowrap rounded-lg px-3 py-2 text-xs font-semibold text-slate-600 hover:bg-white hover:text-slate-900"><i class="fa-solid fa-store mr-1.5"></i>Cửa hàng vải</a>
      <a href="<?= htmlspecialchars($routerUrl, ENT_QUOTES, 'UTF-8') ?>?module=admin&amp;section=admin-overview" data-admin-nav="admin-overview" class="whitespace-nowrap rounded-lg bg-slate-900 px-3 py-2 text-xs font-semibold text-white"><i class="fa-solid fa-gauge-high mr-1.5"></i>Trung tâm Admin</a>
      <a href="<?= htmlspecialchars($routerUrl, ENT_QUOTES, 'UTF-8') ?>?module=lookbook&amp;tab=lookbook" class="whitespace-nowrap rounded-lg px-3 py-2 text-xs font-semibold text-slate-600 hover:bg-white hover:text-slate-900"><i class="fa-solid fa-images mr-1.5"></i>Lookbook Khách Hàng</a>
    </nav>
    <!-- Quick Status & Profile Area -->
    <div class="flex items-center space-x-3 shrink-0">
      <!-- Live Clock -->
      <div
        class="hidden md:flex items-center space-x-1.5 text-xs text-slate-500 bg-slate-50 border border-slate-200 px-3 py-1.5 rounded-lg whitespace-nowrap">
        <i class="fa-regular fa-clock text-slate-400 text-xs"></i>
        <span class="text-slate-600 font-mono text-[11px]">Thời gian: <strong class="font-semibold text-slate-800"
            id="live-clock">--:--:--</strong></span>
      </div>
      <!-- Action Buttons (Thông báo & Bộ lọc / Cài đặt nhanh) -->
      <?php
      $notifLowStockCount = (int) ($stats['ton_kho_canh_bao'] ?? 0);
      $notifReadyOrdersCount = (int) ($stats['don_cho_duyet'] ?? 0);
      $notifActiveVouchersCount = isset($vouchers) ? count($vouchers) : 0;
      $totalUnreadNotifs = ($notifLowStockCount > 0 ? 1 : 0) + ($notifReadyOrdersCount > 0 ? 1 : 0);
      ?>
      <div class="relative flex items-center space-x-2" id="header-actions-container">
        <!-- Button 1: Thông báo hệ thống -->
        <div class="relative">
          <button aria-expanded="false"
            class="relative p-2 rounded-lg bg-slate-50 hover:bg-slate-100 border border-slate-200 text-slate-600 hover:text-slate-900 transition focus:outline-none cursor-pointer"
            id="btn-notifications"
            onclick="window.toggleHeaderDropdown && window.toggleHeaderDropdown('notifications', event)"
            title="Thông báo hệ thống" type="button">
            <i class="fa-regular fa-bell text-sm pointer-events-none"></i>
            <?php if ($totalUnreadNotifs > 0): ?>
              <span
                class="absolute top-1.5 right-1.5 w-2 h-2 bg-rose-500 rounded-full ring-2 ring-white pointer-events-none"
                id="notif-badge-dot"></span>
            <?php endif; ?>
          </button>

          <!-- Dropdown Panel: Thông báo hệ thống -->
          <div
            class="hidden absolute right-0 mt-2 w-80 sm:w-96 bg-white rounded-xl shadow-xl border border-slate-200 z-50 overflow-hidden"
            id="dropdown-notifications">
            <div class="px-4 py-3 bg-slate-50/80 border-b border-slate-200 flex items-center justify-between">
              <div class="flex items-center space-x-2">
                <i class="fa-solid fa-bell text-xs text-slate-700"></i>
                <span class="text-xs font-bold text-slate-900 uppercase tracking-wider">Thông báo vận hành</span>
                <span class="px-1.5 py-0.5 text-[10px] font-bold bg-rose-100 text-rose-700 rounded-full"
                  id="notif-count-pill"><?= $totalUnreadNotifs ?> mới</span>
              </div>
              <button class="text-[11px] text-emerald-600 hover:text-emerald-800 font-medium transition"
                id="btn-mark-all-read" type="button">
                Đánh dấu đã đọc
              </button>
            </div>

            <div class="divide-y divide-slate-100 max-h-80 overflow-y-auto text-xs">
              <!-- Thông báo 1: Cảnh báo tồn kho vải -->
              <a class="notif-item flex items-start space-x-3 p-3.5 hover:bg-slate-50 transition cursor-pointer bg-amber-50/20"
                data-notif-target="quan-ly-vai" href="#quan-ly-vai">
                <div
                  class="w-8 h-8 rounded-lg bg-amber-100 text-amber-600 flex items-center justify-center flex-shrink-0 mt-0.5">
                  <i class="fa-solid fa-box-open text-xs"></i>
                </div>
                <div class="flex-1 min-w-0">
                  <div class="flex items-center justify-between">
                    <p class="font-semibold text-slate-900">Tồn kho Vải chạm ngưỡng</p>
                    <span class="notif-unread-dot w-2 h-2 rounded-full bg-amber-500 flex-shrink-0"></span>
                  </div>
                  <p class="text-[11px] text-slate-600 mt-0.5 leading-snug">
                    Hiện có <strong class="text-amber-700"><?= $notifLowStockCount ?> mã SKU</strong> có số mét tồn kho
                    dưới 20m hoặc tạm hết hàng.
                  </p>
                  <span class="text-[10px] text-slate-400 mt-1 block">Mục 2 • Quản lý mẫu vải (CRUD)</span>
                </div>
              </a>

              <!-- Thông báo 3: Đơn hàng đang xử lý / vận chuyển -->
              <a class="notif-item flex items-start space-x-3 p-3.5 hover:bg-slate-50 transition cursor-pointer"
                data-notif-target="don-hang-online" href="#don-hang-online">
                <div
                  class="w-8 h-8 rounded-lg bg-emerald-100 text-emerald-600 flex items-center justify-center flex-shrink-0 mt-0.5">
                  <i class="fa-solid fa-truck-fast text-xs"></i>
                </div>
                <div class="flex-1 min-w-0">
                  <div class="flex items-center justify-between">
                    <p class="font-semibold text-slate-900">Đơn hàng online đang xử lý</p>
                    <span class="notif-unread-dot w-2 h-2 rounded-full bg-emerald-500 flex-shrink-0"></span>
                  </div>
                  <p class="text-[11px] text-slate-600 mt-0.5 leading-snug">
                    Hiện có <strong class="text-emerald-700"><?= $notifReadyOrdersCount ?> đơn hàng</strong> đang chờ xử lý hoặc đang giao.
                  </p>
                  <span class="text-[10px] text-slate-400 mt-1 block">Quản lý đơn hàng online &amp; Doanh thu</span>
                </div>
              </a>

              <!-- Thông báo 4: Chiến dịch Voucher -->
              <a class="notif-item flex items-start space-x-3 p-3.5 hover:bg-slate-50 transition cursor-pointer"
                data-notif-target="voucher-khuyen-mai" href="#voucher-khuyen-mai">
                <div
                  class="w-8 h-8 rounded-lg bg-slate-100 text-slate-600 flex items-center justify-center flex-shrink-0 mt-0.5">
                  <i class="fa-solid fa-ticket text-xs"></i>
                </div>
                <div class="flex-1 min-w-0">
                  <p class="font-semibold text-slate-900">Chiến dịch Voucher đang chạy</p>
                  <p class="text-[11px] text-slate-600 mt-0.5 leading-snug">
                    Hệ thống đang kích hoạt <strong><?= $notifActiveVouchersCount ?> mã khuyến mãi</strong> trên
                    Storefront.
                  </p>
                  <span class="text-[10px] text-slate-400 mt-1 block">Mục 3 • Quản lý Voucher</span>
                </div>
              </a>
            </div>
          </div>
        </div>

      </div>
      <!-- Script trực tiếp cho nút Thông báo trên Header -->
      <script>
        (function () {
          window.closeAllHeaderDropdowns = function () {
            var dn = document.getElementById('dropdown-notifications');
            var bn = document.getElementById('btn-notifications');
            if (dn) dn.classList.add('hidden');
            if (bn) {
              bn.classList.remove('bg-slate-900', 'text-white', 'border-slate-900');
              bn.classList.add('bg-slate-50', 'text-slate-600', 'border-slate-200');
            }
          };

          window.toggleHeaderDropdown = function (type, e) {
            if (e) {
              e.preventDefault();
              e.stopPropagation();
            }
            var dn = document.getElementById('dropdown-notifications');
            var bn = document.getElementById('btn-notifications');
            if (type === 'notifications' && dn && bn) {
              var willOpen = dn.classList.contains('hidden');
              window.closeAllHeaderDropdowns();
              if (willOpen) {
                dn.classList.remove('hidden');
                bn.classList.remove('bg-slate-50', 'text-slate-600', 'border-slate-200');
                bn.classList.add('bg-slate-900', 'text-white', 'border-slate-900');
              }
            }
          };

          document.addEventListener('DOMContentLoaded', function () {
            var headerActionsContainer = document.getElementById('header-actions-container');

            document.addEventListener('click', function (e) {
              if (headerActionsContainer && !headerActionsContainer.contains(e.target)) {
                window.closeAllHeaderDropdowns();
              }
            });

            document.addEventListener('keydown', function (e) {
              if (e.key === 'Escape') {
                window.closeAllHeaderDropdowns();
              }
            });

            var btnMarkAllRead = document.getElementById('btn-mark-all-read');
            var notifBadgeDot = document.getElementById('notif-badge-dot');
            var notifCountPill = document.getElementById('notif-count-pill');
            if (btnMarkAllRead) {
              btnMarkAllRead.addEventListener('click', function (e) {
                e.stopPropagation();
                if (notifBadgeDot) notifBadgeDot.classList.add('hidden');
                if (notifCountPill) {
                  notifCountPill.textContent = '0 mới';
                  notifCountPill.classList.remove('bg-rose-100', 'text-rose-700');
                  notifCountPill.classList.add('bg-slate-100', 'text-slate-500');
                }
                document.querySelectorAll('.notif-unread-dot').forEach(function (dot) {
                  dot.classList.add('hidden');
                });
                document.querySelectorAll('.notif-item').forEach(function (item) {
                  item.classList.remove('bg-rose-50/30', 'bg-amber-50/20');
                });
              });
            }

            document.querySelectorAll('.notif-item').forEach(function (item) {
              item.addEventListener('click', function (e) {
                e.preventDefault();
                var targetId = item.getAttribute('data-notif-target');
                var dot = item.querySelector('.notif-unread-dot');
                if (dot) dot.classList.add('hidden');
                item.classList.remove('bg-rose-50/30', 'bg-amber-50/20');
                window.closeAllHeaderDropdowns();

                if (targetId) {
                  if (typeof window.switchAdminPage === 'function') {
                    window.switchAdminPage(targetId);
                  } else if (typeof scrollWorkspaceToSection === 'function') {
                    scrollWorkspaceToSection(targetId, true);
                  }
                }
              });
            });
          });
        })();
      </script>
      <!-- Admin Profile Avatar Dropdown -->
      <?php
        if (!class_exists(\App\Core\Session::class)) {
            $sessionFile = $projectRootDir . '/backend/src/Core/Session.php';
            if (is_file($sessionFile)) {
                require_once $sessionFile;
            }
        }
        if (class_exists(\App\Core\Session::class)) {
            \App\Core\Session::init();
            $adminUser = \App\Core\Session::resolveTabUser('admin');
            $adminAcctKey = \App\Core\Session::accountKey($adminUser);
            $adminActiveAccts = \App\Core\Session::activeAccountKeys();
        } else {
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            $authSlots = is_array($_SESSION['auth_slots'] ?? null) ? $_SESSION['auth_slots'] : [];
            $adminUser = $authSlots['admin'] ?? ($_SESSION['user'] ?? null);
            $adminAcctKey = '';
            $adminActiveAccts = [];
        }
        $adminLoaiTK = strtolower((string) ($adminUser['LoaiTK'] ?? $adminUser['LoaiKhach'] ?? ''));
        $isRealAdminSession = is_array($adminUser) && (
            $adminLoaiTK === 'admin'
            || stripos((string) ($adminUser['ViTri'] ?? ''), 'quản trị') !== false
        );
        $adminName = is_array($adminUser)
            ? (string) ($adminUser['TenNV'] ?? $adminUser['TenKH'] ?? $adminUser['TenTK'] ?? 'Quản trị viên')
            : 'Chưa đăng nhập Admin';
        $adminRole = $isRealAdminSession
            ? (string) ($adminUser['ViTri'] ?? 'Quản trị viên Cấp cao')
            : (is_array($adminUser) ? 'Phiên: ' . ($adminUser['LoaiKhach'] ?? $adminUser['LoaiTK'] ?? 'Khách') : 'Chế độ xem trực tiếp');
        $adminInitial = mb_strtoupper(mb_substr($adminName, 0, 2, 'UTF-8'));
      ?>
      <div class="relative pl-3 border-l border-slate-200">
        <button type="button" onclick="toggleAdminDropdown()" class="flex items-center space-x-2.5 p-1 rounded-xl hover:bg-slate-100 transition focus:outline-none text-left">
          <div class="w-8 h-8 rounded-full bg-slate-900 text-white flex items-center justify-center font-bold text-xs shadow-sm">
            <?= htmlspecialchars($adminInitial) ?>
          </div>
          <div class="hidden xl:block text-left">
            <p class="text-xs font-semibold leading-tight text-slate-900"><?= htmlspecialchars($adminName) ?></p>
            <p class="text-[10px] text-slate-400"><?= htmlspecialchars($adminRole) ?></p>
          </div>
          <i class="fa-solid fa-chevron-down text-[10px] text-slate-400 ml-1"></i>
        </button>

        <!-- Dropdown Popup Menu -->
        <div id="adminDropdownMenu" class="hidden absolute right-0 mt-2 w-56 bg-white rounded-2xl shadow-xl border border-slate-100 py-2 z-50">
          <div class="px-4 py-2.5 border-b border-slate-100 bg-slate-50/50 rounded-t-2xl">
            <p class="text-xs font-bold text-slate-900"><?= htmlspecialchars($adminName) ?></p>
            <p class="text-[10px] text-indigo-600 font-semibold"><?= htmlspecialchars($adminRole) ?></p>
          </div>
          <div class="py-1 text-xs text-slate-700">
            <a href="/?module=dashboard" class="flex items-center px-4 py-2 hover:bg-slate-50 font-medium transition space-x-2.5">
              <i class="fa-regular fa-user text-slate-400 w-4 text-center"></i>
              <span>Hồ sơ quản trị</span>
            </a>
            <a href="/?module=storefront" class="flex items-center px-4 py-2 hover:bg-slate-50 font-medium transition space-x-2.5 text-indigo-600">
              <i class="fa-solid fa-store text-indigo-400 w-4 text-center"></i>
              <span>Vào Cửa Hàng Vải</span>
            </a>
            <a href="/?module=lookbook&amp;tab=lookbook" class="flex items-center px-4 py-2 hover:bg-slate-50 font-medium transition space-x-2.5">
              <i class="fa-solid fa-images text-slate-400 w-4 text-center"></i>
              <span>Xem Lookbook</span>
            </a>
          </div>
          <div class="border-t border-slate-100 pt-1">
            <a href="/?module=auth" class="w-full flex items-center px-4 py-2 text-left text-xs text-indigo-700 hover:bg-indigo-50 font-semibold transition space-x-2.5">
              <i class="fa-solid fa-repeat text-indigo-500 w-4 text-center"></i>
              <span>Đổi tài khoản (tab này)</span>
            </a>
            <button type="button" onclick="handleAdminLogout()" class="w-full flex items-center px-4 py-2 text-left text-xs text-rose-600 hover:bg-rose-50 font-semibold transition space-x-2.5">
              <i class="fa-solid fa-arrow-right-from-bracket text-rose-500 w-4 text-center"></i>
              <span>Đăng xuất</span>
            </button>
          </div>
        </div>
      </div>

      <script>
        function toggleAdminDropdown() {
          const menu = document.getElementById('adminDropdownMenu');
          if (menu) menu.classList.toggle('hidden');
        }
        document.addEventListener('click', (e) => {
          const menu = document.getElementById('adminDropdownMenu');
          const btn = e.target.closest('button[onclick="toggleAdminDropdown()"]');
          if (menu && !menu.contains(e.target) && !btn) menu.classList.add('hidden');
        });
        async function handleAdminLogout() {
          if (!confirm('Đăng xuất khỏi trang Quản trị?')) return;
          try { await fetch('/api/tai-khoan/logout?scope=admin', { method: 'POST', credentials: 'include' }); } catch(e){}
          if (window.AuraTabSession) window.AuraTabSession.clear();
          localStorage.removeItem('aura_user');
          localStorage.removeItem('aura_token');
          window.location.href = '/?module=auth';
        }
        // Ghim chặt phiên Admin vào riêng TAB này (chỉ ghim khi thật sự là Admin, không bao giờ ghim nhầm tài khoản Khách/Thợ may)
        if (window.AuraTabSession) {
          window.AuraTabSession.syncFromServer(
            <?= json_encode($isRealAdminSession ? $adminAcctKey : '', JSON_UNESCAPED_UNICODE) ?>,
            <?= json_encode($adminActiveAccts, JSON_UNESCAPED_UNICODE) ?>
          );
        }
        // Đồng bộ localStorage theo đúng PHP Session Admin (xóa sạch token cũ của tài khoản khác)
        (function syncAdminLocalStorage() {
          const isRealAdmin = <?= $isRealAdminSession ? 'true' : 'false' ?>;
          const currentTenTK = <?= json_encode((string) ($adminUser['TenTK'] ?? ''), JSON_UNESCAPED_UNICODE) ?>;
          if (!isRealAdmin || !currentTenTK) return;
          try {
            const cached = JSON.parse(localStorage.getItem('aura_user') || 'null');
            if (!cached || cached.TenTK !== currentTenTK) {
              localStorage.removeItem('aura_token');
            }
            localStorage.setItem('aura_user', JSON.stringify({
              MaTK: <?= json_encode($adminUser['MaTK'] ?? null) ?>,
              TenTK: currentTenTK,
              TenNV: <?= json_encode($adminName, JSON_UNESCAPED_UNICODE) ?>,
              LoaiTK: 'admin',
              ViTri: <?= json_encode($adminRole, JSON_UNESCAPED_UNICODE) ?>
            }));
          } catch (e) {}
        })();
      </script>
    </div>
  </header>
  <!-- END: TopHeader -->
  <!-- BEGIN: MainContainerLayout -->
  <div class="flex flex-1 overflow-hidden" data-purpose="dashboard-container">
    <!-- BEGIN: SidebarNav -->
    <aside
      class="w-64 h-full bg-white border-r border-slate-200 flex-shrink-0 flex flex-col justify-between hidden md:flex select-none"
      data-purpose="sidebar-menu">
      <div class="py-4 overflow-y-auto">
        <div class="px-5 mb-2">
          <span class="text-[10px] uppercase font-bold tracking-wider text-slate-400">Điều hành &amp; Đơn hàng</span>
        </div>
        <?php
          $activeAdminPage = isset($activeAdminPage) && is_string($activeAdminPage) && $activeAdminPage !== ''
              ? $activeAdminPage
              : 'admin-overview';
          $adminPageUrl = static function (string $section) use ($routerUrl): string {
              return $routerUrl . '?module=admin&section=' . rawurlencode($section);
          };
          $navLinkCls = static function (string $section) use ($activeAdminPage): string {
              return $activeAdminPage === $section
                  ? 'sidebar-nav-link flex items-center justify-between px-3.5 py-2.5 rounded-xl bg-slate-900 text-white font-semibold text-xs shadow-sm transition'
                  : 'sidebar-nav-link flex items-center justify-between px-3.5 py-2.5 rounded-xl text-slate-600 hover:text-slate-900 hover:bg-slate-50 transition text-xs font-medium';
          };
          $navIconCls = static function (string $section, string $defaultColor) use ($activeAdminPage): string {
              return $activeAdminPage === $section
                  ? ($defaultColor === 'text-emerald-600' ? 'text-emerald-400' : 'text-slate-200')
                  : $defaultColor;
          };
        ?>
        <nav class="space-y-1 px-3" id="sidebar-nav">
          <a class="<?= $navLinkCls('admin-overview') ?>"
            data-target="admin-overview" href="<?= htmlspecialchars($adminPageUrl('admin-overview'), ENT_QUOTES, 'UTF-8') ?>">
            <span class="flex items-center space-x-3"><i class="nav-icon fa-solid fa-gauge-high w-4 text-center <?= $navIconCls('admin-overview', 'text-slate-400') ?>" data-default-color="text-slate-400"></i><span>Tổng quan &amp; Lookbook</span></span>
            <span class="text-[10px] rounded-full <?= $activeAdminPage === 'admin-overview' ? 'bg-white/15 text-white' : 'bg-slate-100 text-slate-700' ?> nav-badge-count px-2 py-0.5 font-bold"><?= count($pendingLookbooks ?? []) + count($pendingWithdrawals ?? []) ?></span>
          </a>

          <a class="<?= $navLinkCls('don-hang-online') ?>"
            data-target="don-hang-online" href="<?= htmlspecialchars($adminPageUrl('don-hang-online'), ENT_QUOTES, 'UTF-8') ?>">
            <span class="flex items-center space-x-3"><i class="nav-icon fa-solid fa-boxes-packing w-4 text-center <?= $navIconCls('don-hang-online', 'text-indigo-500') ?>" data-default-color="text-indigo-500"></i><span>Xử lý Đơn Online</span></span>
            <span class="text-[10px] rounded-full bg-indigo-50 text-indigo-700 border border-indigo-200 px-2 py-0.5 font-bold"><?= (int) ($stats['don_cho_duyet'] ?? 0) ?></span>
          </a>

          <a class="<?= $navLinkCls('khieu-nai-tra-hang') ?>"
            data-target="khieu-nai-tra-hang" href="<?= htmlspecialchars($adminPageUrl('khieu-nai-tra-hang'), ENT_QUOTES, 'UTF-8') ?>">
            <span class="flex items-center space-x-3"><i class="nav-icon fa-solid fa-rotate-left w-4 text-center <?= $navIconCls('khieu-nai-tra-hang', 'text-orange-500') ?>" data-default-color="text-orange-500"></i><span>Hủy đơn &amp; Trả hàng</span></span>
            <span id="sidebarReturnPendingBadge" class="text-[10px] rounded-full bg-orange-50 text-orange-700 border border-orange-200 px-2 py-0.5 font-bold">0</span>
          </a>

          <a class="<?= $navLinkCls('quan-ly-dvvc') ?>"
            data-target="quan-ly-dvvc" href="<?= htmlspecialchars($adminPageUrl('quan-ly-dvvc'), ENT_QUOTES, 'UTF-8') ?>">
            <span class="flex items-center space-x-3"><i class="nav-icon fa-solid fa-truck-fast w-4 text-center <?= $navIconCls('quan-ly-dvvc', 'text-cyan-600') ?>" data-default-color="text-cyan-600"></i><span>Đối soát ĐVVC</span></span>
            <span id="sidebarDvvcDebtBadge" class="text-[10px] rounded-full bg-cyan-50 text-cyan-800 border border-cyan-200 px-2 py-0.5 font-bold">0</span>
          </a>

          <a class="<?= $navLinkCls('bao-cao-doanh-thu') ?>"
            data-target="bao-cao-doanh-thu" href="<?= htmlspecialchars($adminPageUrl('bao-cao-doanh-thu'), ENT_QUOTES, 'UTF-8') ?>">
            <span class="flex items-center space-x-3"><i class="nav-icon fa-solid fa-file-invoice-dollar w-4 text-center <?= $navIconCls('bao-cao-doanh-thu', 'text-emerald-600') ?>" data-default-color="text-emerald-600"></i><span>Hóa đơn &amp; Doanh thu</span></span>
            <span class="text-[10px] rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 px-2 py-0.5 font-bold"><?= (int) ($stats['don_hoan_tat'] ?? 0) ?></span>
          </a>

          <a class="<?= $navLinkCls('thong-ke-tho-may') ?>"
            data-target="thong-ke-tho-may" href="<?= htmlspecialchars($adminPageUrl('thong-ke-tho-may'), ENT_QUOTES, 'UTF-8') ?>">
            <span class="flex items-center space-x-3"><i class="nav-icon fa-solid fa-chart-pie w-4 text-center <?= $navIconCls('thong-ke-tho-may', 'text-indigo-500') ?>" data-default-color="text-indigo-500"></i><span>Thống kê Tài chính &amp; Thợ may</span></span>
          </a>

          <a class="<?= $navLinkCls('quan-ly-rut-tien') ?>"
            data-target="quan-ly-rut-tien" href="<?= htmlspecialchars($adminPageUrl('quan-ly-rut-tien'), ENT_QUOTES, 'UTF-8') ?>">
            <span class="flex items-center space-x-3"><i class="nav-icon fa-solid fa-money-bill-transfer w-4 text-center <?= $navIconCls('quan-ly-rut-tien', 'text-amber-500') ?>" data-default-color="text-amber-500"></i><span>Quản lý rút tiền</span></span>
            <span class="text-[10px] rounded-full bg-amber-50 text-amber-700 border border-amber-200 px-2 py-0.5 font-bold"><?= count($pendingWithdrawals ?? []) + count($awaitingTransferWithdrawals ?? []) ?></span>
          </a>

          <div class="pt-4 pb-1 px-2">
            <span class="text-[10px] uppercase font-bold tracking-wider text-slate-400">Kho vải &amp; Khuyến mãi</span>
          </div>

          <a class="<?= $navLinkCls('quan-ly-vai') ?>"
            data-target="quan-ly-vai" href="<?= htmlspecialchars($adminPageUrl('quan-ly-vai'), ENT_QUOTES, 'UTF-8') ?>">
            <span class="flex items-center space-x-3"><i class="nav-icon fa-solid fa-swatchbook w-4 text-center <?= $navIconCls('quan-ly-vai', 'text-slate-500') ?>" data-default-color="text-slate-500"></i><span>Quản lý Mẫu vải</span></span>
            <span class="nav-badge-count text-[10px] <?= $activeAdminPage === 'quan-ly-vai' ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-700' ?> px-2 py-0.5 rounded-full font-mono font-bold"><?= isset($fabrics) ? count($fabrics) : (int) ($stats['tong_mau_vai'] ?? 0) ?></span>
          </a>

          <a class="<?= $navLinkCls('voucher-khuyen-mai') ?>"
            data-target="voucher-khuyen-mai" href="<?= htmlspecialchars($adminPageUrl('voucher-khuyen-mai'), ENT_QUOTES, 'UTF-8') ?>">
            <span class="flex items-center space-x-3"><i class="nav-icon fa-solid fa-ticket w-4 text-center <?= $navIconCls('voucher-khuyen-mai', 'text-amber-500') ?>" data-default-color="text-amber-500"></i><span>Quản lý Voucher</span></span>
          </a>

          <div class="pt-4 pb-1 px-2">
            <span class="text-[10px] uppercase font-bold tracking-wider text-slate-400">Đối tác Thợ may</span>
          </div>

          <a class="<?= $navLinkCls('duyet-affiliate') ?>"
            data-target="duyet-affiliate" href="<?= htmlspecialchars($adminPageUrl('duyet-affiliate'), ENT_QUOTES, 'UTF-8') ?>">
            <span class="flex items-center space-x-3"><i class="nav-icon fa-solid fa-scissors w-4 text-center <?= $navIconCls('duyet-affiliate', 'text-emerald-500') ?>" data-default-color="text-emerald-500"></i><span>Quản lý &amp; Duyệt Thợ May</span></span>
            <span id="sidebarAffPendingBadge" class="text-[10px] rounded-full bg-indigo-50 text-indigo-700 border border-indigo-200 px-2 py-0.5 font-bold">0</span>
          </a>
        </nav>
      </div>
      <!-- Footer Quick Status in Sidebar -->
      <div class="p-3.5 border-t border-slate-200 bg-slate-50/70 flex-shrink-0">
        <div class="p-3.5 rounded-xl bg-gradient-to-br from-slate-900 to-indigo-950 text-white shadow-sm text-xs">
          <div class="flex items-center justify-between mb-1.5">
            <span class="font-bold text-white flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>Tiệm Vải Online</span>
            <span class="text-emerald-300 font-mono text-[10px] font-bold">LIVE</span>
          </div>
          <p class="text-[11px] text-slate-300 leading-relaxed">Hóa đơn &amp; doanh thu tự động lưu khi đơn hoàn tất.</p>
        </div>
      </div>
    </aside>
    <!-- END: SidebarNav -->

