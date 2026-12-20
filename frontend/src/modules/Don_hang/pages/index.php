<?php
declare(strict_types=1);

/**
 * Module Đơn hàng — Trang Quản lý Đơn mua của tôi (dùng layout chung Tiệm Vải Online).
 * Vị trí: frontend/src/modules/Don_hang/pages/index.php
 */
if (!class_exists(\App\Core\Session::class)) {
    $sessionFile = dirname(__DIR__, 5) . '/backend/src/Core/Session.php';
    if (is_file($sessionFile)) {
        require_once $sessionFile;
    }
}
if (class_exists(\App\Core\Session::class)) {
    \App\Core\Session::init();
    $sessionUser = \App\Core\Session::resolveTabUser('customer');
} else {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $authSlots = is_array($_SESSION['auth_slots'] ?? null) ? $_SESSION['auth_slots'] : [];
    $rawSessionUser = $_SESSION['user'] ?? null;
    $sessionUser = (is_array($rawSessionUser) && !empty($rawSessionUser['MaKH']))
        ? $rawSessionUser
        : ($authSlots['khach_hang'] ?? $authSlots['affiliate'] ?? $rawSessionUser);
}

$componentsDir = dirname(__DIR__, 3) . '/components';
$pageTitle = 'Đơn hàng của tôi — Tiệm Vải Online';
$activeNav = 'orders';
$rawRole = strtolower((string) ($sessionUser['LoaiTK'] ?? $sessionUser['LoaiKhach'] ?? ''));
$isAdminSession = is_array($sessionUser) && (
    $rawRole === 'admin'
    || stripos((string) ($sessionUser['ViTri'] ?? ''), 'quản trị') !== false
);
$hasCustomerSession = is_array($sessionUser) && !empty($sessionUser['MaKH']);

require $componentsDir . '/layout_head.php';
require $componentsDir . '/site_header.php';
?>

<main class="flex-1 max-w-6xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-8">
    <!-- Hero đầu trang -->
    <section class="relative mb-7 overflow-hidden rounded-3xl bg-gradient-to-br from-slate-950 via-slate-900 to-indigo-950 p-6 sm:p-8 text-white shadow-lg">
        <div class="absolute -right-8 -top-12 h-48 w-48 rounded-full bg-indigo-400/20 blur-3xl pointer-events-none"></div>
        <div class="relative flex flex-col sm:flex-row sm:items-end justify-between gap-5">
            <div>
                <span class="inline-flex items-center gap-1.5 rounded-full border border-white/15 bg-white/10 px-3 py-1 text-[11px] font-bold text-indigo-200 mb-3">
                    <i class="fa-solid fa-box-open"></i> QUẢN LÝ ĐƠN MUA HÀNG
                </span>
                <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight">Đơn hàng của tôi</h1>
                <p class="mt-1.5 max-w-xl text-xs sm:text-sm text-slate-300 leading-relaxed">
                    Theo dõi tiến độ đơn mua vải &amp; đặt may thành phẩm, thanh toán lại đơn VietQR, hủy đơn hoặc xác nhận đã nhận hàng.
                </p>
            </div>
            <div class="flex items-center gap-3">
                <div class="flex items-center gap-3 rounded-2xl border border-white/15 bg-white/10 px-4 py-3 backdrop-blur">
                    <span class="w-10 h-10 rounded-xl bg-white/10 text-indigo-200 flex items-center justify-center">
                        <i class="fa-solid fa-receipt"></i>
                    </span>
                    <div>
                        <small class="block text-[10px] uppercase tracking-wider text-slate-300">Tổng đơn</small>
                        <strong id="orderCount" class="text-xl font-extrabold">—</strong>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <?php if ($isAdminSession && !$hasCustomerSession): ?>
        <!-- Thẻ điều hướng thông minh khi đang đăng nhập bằng tài khoản Admin -->
        <section class="rounded-3xl border border-indigo-200 bg-white p-8 sm:p-10 text-center shadow-sm max-w-2xl mx-auto">
            <div class="w-14 h-14 mx-auto rounded-2xl bg-indigo-50 text-indigo-600 flex items-center justify-center text-xl mb-4">
                <i class="fa-solid fa-gauge-high"></i>
            </div>
            <h2 class="text-xl font-extrabold text-slate-900">Bạn đang đăng nhập bằng tài khoản Quản trị viên</h2>
            <p class="text-sm text-slate-500 mt-2 leading-relaxed">
                Trang <strong>Đơn hàng của tôi</strong> hiển thị lịch sử mua hàng của tài khoản Khách hàng. Để quản lý, duyệt và cập nhật vận chuyển cho toàn bộ đơn hàng trên hệ thống, hãy vào mục Đơn hàng Online trong Trung tâm Admin.
            </p>
            <div class="mt-6 flex flex-wrap items-center justify-center gap-3">
                <a href="/index.php?module=admin#don-hang-online"
                   class="px-5 py-3 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-extrabold transition shadow-sm inline-flex items-center gap-2">
                    <i class="fa-solid fa-truck-fast"></i> Quản lý toàn bộ Đơn Online (Admin)
                </a>
                <a href="/index.php?module=storefront"
                   class="px-5 py-3 rounded-xl border border-slate-200 hover:bg-slate-50 text-slate-700 text-xs font-bold transition">
                    Về Cửa hàng vải
                </a>
            </div>
        </section>
    <?php else: ?>
        <!-- Thanh lọc trạng thái + Tìm kiếm -->
        <div class="mb-5 bg-white rounded-2xl border border-slate-200 p-4 shadow-sm space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex flex-wrap gap-1.5" id="orderFilters">
                    <button type="button" data-filter="all" class="filter-chip px-3.5 py-2 rounded-xl text-xs font-bold bg-slate-900 text-white">Tất cả <span data-count="all" class="ml-1 opacity-75"></span></button>
                    <button type="button" data-filter="cho_thanh_toan" class="filter-chip px-3.5 py-2 rounded-xl text-xs font-semibold bg-slate-100 text-slate-700 hover:bg-amber-50 hover:text-amber-800">Chờ thanh toán <span data-count="cho_thanh_toan" class="ml-1 opacity-75"></span></button>
                    <button type="button" data-filter="processing" class="filter-chip px-3.5 py-2 rounded-xl text-xs font-semibold bg-slate-100 text-slate-700 hover:bg-blue-50 hover:text-blue-800">Đang xử lý / May <span data-count="processing" class="ml-1 opacity-75"></span></button>
                    <button type="button" data-filter="dang_dong_goi" class="filter-chip px-3.5 py-2 rounded-xl text-xs font-semibold bg-slate-100 text-slate-700 hover:bg-sky-50 hover:text-sky-800">Đang đóng gói <span data-count="dang_dong_goi" class="ml-1 opacity-75"></span></button>
                    <button type="button" data-filter="shipping" class="filter-chip px-3.5 py-2 rounded-xl text-xs font-semibold bg-slate-100 text-slate-700 hover:bg-violet-50 hover:text-violet-800">Đang vận chuyển <span data-count="shipping" class="ml-1 opacity-75"></span></button>
                    <button type="button" data-filter="cho_khach_xac_nhan" class="filter-chip px-3.5 py-2 rounded-xl text-xs font-semibold bg-slate-100 text-slate-700 hover:bg-teal-50 hover:text-teal-800">Chờ xác nhận nhận <span data-count="cho_khach_xac_nhan" class="ml-1 opacity-75"></span></button>
                    <button type="button" data-filter="returns" class="filter-chip px-3.5 py-2 rounded-xl text-xs font-semibold bg-slate-100 text-slate-700 hover:bg-orange-50 hover:text-orange-800">Khiếu nại / Hoàn tiền <span data-count="returns" class="ml-1 opacity-75"></span></button>
                    <button type="button" data-filter="da_giao" class="filter-chip px-3.5 py-2 rounded-xl text-xs font-semibold bg-slate-100 text-slate-700 hover:bg-emerald-50 hover:text-emerald-800">Hoàn tất &amp; Hóa đơn <span data-count="da_giao" class="ml-1 opacity-75"></span></button>
                    <button type="button" data-filter="da_huy" class="filter-chip px-3.5 py-2 rounded-xl text-xs font-semibold bg-slate-100 text-slate-700 hover:bg-rose-50 hover:text-rose-800">Đã hủy <span data-count="da_huy" class="ml-1 opacity-75"></span></button>
                </div>

                <div class="flex items-center gap-2 w-full sm:w-auto">
                    <div class="relative flex-1 sm:w-56">
                        <i class="fa-solid fa-magnifying-glass text-xs text-slate-400 absolute left-3 top-1/2 -translate-y-1/2"></i>
                        <input type="search" id="orderSearchInput" placeholder="Tìm mã đơn, tên vải..."
                               class="w-full pl-8 pr-3 py-2 rounded-xl border-slate-200 bg-slate-50 focus:bg-white focus:border-slate-900 focus:ring-0 text-xs">
                    </div>
                    <button type="button" id="refreshOrders"
                            class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 px-3 py-2 text-xs font-bold text-slate-700 shrink-0">
                        <i class="fa-solid fa-rotate"></i>
                        <span class="hidden sm:inline">Làm mới</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- Danh sách đơn -->
        <div id="ordersList" class="space-y-4">
            <div class="rounded-2xl border border-slate-200 bg-white p-10 text-center text-sm text-slate-500">
                <i class="fa-solid fa-spinner fa-spin text-xl text-indigo-600 mb-2 block"></i>
                Đang tải danh sách đơn hàng...
            </div>
        </div>

        <!-- Trạng thái trống -->
        <div id="emptyOrders" class="hidden rounded-3xl border border-dashed border-slate-300 bg-white px-6 py-14 text-center">
            <div class="w-16 h-16 mx-auto rounded-2xl bg-indigo-50 text-indigo-600 flex items-center justify-center text-2xl mb-4">
                <i class="fa-solid fa-bag-shopping"></i>
            </div>
            <h2 class="text-lg font-extrabold text-slate-900">Chưa có đơn hàng nào trong mục này</h2>
            <p class="mt-1 text-sm text-slate-500">Hãy khám phá Kho vải hoặc Lookbook để đặt đơn đầu tiên của bạn.</p>
            <div class="mt-5 flex flex-wrap items-center justify-center gap-2.5">
                <a href="/index.php?module=storefront&amp;page=catalog" class="px-5 py-2.5 rounded-xl bg-slate-900 hover:bg-indigo-600 text-white text-xs font-bold transition">Khám phá Kho vải</a>
                <a href="/index.php?module=lookbook&amp;tab=lookbook" class="px-5 py-2.5 rounded-xl border border-slate-200 hover:bg-slate-50 text-slate-700 text-xs font-bold transition">Xem Lookbook</a>
            </div>
        </div>

        <!-- Trạng thái chưa đăng nhập / lỗi -->
        <div id="ordersError" class="hidden rounded-3xl border border-amber-200 bg-amber-50/70 p-8 text-center max-w-xl mx-auto">
            <div class="w-12 h-12 mx-auto rounded-2xl bg-amber-100 text-amber-700 flex items-center justify-center text-lg mb-3">
                <i class="fa-solid fa-lock"></i>
            </div>
            <p id="ordersErrorText" class="text-sm font-bold text-amber-950"></p>
            <div class="mt-4 flex items-center justify-center gap-3">
                <a href="/index.php?module=auth" class="px-5 py-2.5 rounded-xl bg-slate-900 text-white text-xs font-bold">Đăng nhập ngay</a>
                <a href="/index.php?module=storefront" class="px-5 py-2.5 rounded-xl bg-white border border-amber-200 text-amber-900 text-xs font-bold">Về Trang chủ</a>
            </div>
        </div>

        <!-- Modal Gửi yêu cầu Trả hàng / Hoàn tiền / Đổi vải -->
        <div id="returnRequestModal" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 backdrop-blur-xs p-4 overflow-y-auto">
            <div class="relative w-full max-w-xl rounded-3xl bg-white shadow-2xl border border-slate-200 overflow-hidden my-auto">
                <div class="flex items-center justify-between gap-3 px-6 py-4 bg-gradient-to-r from-slate-900 to-indigo-950 text-white">
                    <div>
                        <span class="inline-flex items-center gap-1.5 text-[10px] font-bold uppercase tracking-wider text-orange-300">
                            <i class="fa-solid fa-rotate-left"></i> Chính sách đổi trả đơn Mua vải (3 ngày)
                        </span>
                        <h3 class="text-base font-extrabold mt-0.5">Yêu cầu Trả hàng / Đổi vải — <span id="retModalOrderCode" class="font-mono text-indigo-200">#—</span></h3>
                    </div>
                    <button type="button" id="closeReturnModal" class="w-8 h-8 rounded-xl bg-white/10 hover:bg-white/20 text-white flex items-center justify-center transition">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>

                <form id="returnRequestForm" class="p-6 space-y-4 max-h-[80vh] overflow-y-auto">
                    <input type="hidden" id="retOrderCodeInput" name="maDon" value="">

                    <!-- Chọn loại yêu cầu -->
                    <div>
                        <label class="block text-xs font-extrabold text-slate-800 mb-2">Bạn muốn xử lý theo hướng nào?</label>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                            <label class="cursor-pointer">
                                <input type="radio" name="loaiYeuCau" value="hoan_tien" checked class="peer sr-only">
                                <div class="rounded-2xl border-2 border-slate-200 peer-checked:border-orange-500 peer-checked:bg-orange-50/60 p-3.5 transition">
                                    <div class="flex items-center gap-2 text-xs font-extrabold text-slate-900">
                                        <i class="fa-solid fa-hand-holding-dollar text-orange-600"></i>
                                        <span>Trả hàng &amp; Hoàn tiền</span>
                                    </div>
                                    <p class="mt-1 text-[11px] text-slate-500">Hoàn lại <strong id="retOrderAmountPreview" class="text-slate-800">0đ</strong> qua Ngân hàng hoặc Voucher.</p>
                                </div>
                            </label>
                            <label class="cursor-pointer">
                                <input type="radio" name="loaiYeuCau" value="doi_vai" class="peer sr-only">
                                <div class="rounded-2xl border-2 border-slate-200 peer-checked:border-indigo-600 peer-checked:bg-indigo-50/60 p-3.5 transition">
                                    <div class="flex items-center gap-2 text-xs font-extrabold text-slate-900">
                                        <i class="fa-solid fa-arrows-rotate text-indigo-600"></i>
                                        <span>Đổi khúc vải mới</span>
                                    </div>
                                    <p class="mt-1 text-[11px] text-slate-500">Kho Tiệm Vải Online cắt bù khúc vải mới đúng mẫu / không lỗi gửi lại.</p>
                                </div>
                            </label>
                        </div>
                    </div>

                    <!-- Lý do -->
                    <div>
                        <label for="retReasonSelect" class="block text-xs font-extrabold text-slate-800 mb-1.5">Lý do khiếu nại <span class="text-rose-500">*</span></label>
                        <select id="retReasonSelect" name="lyDo" required class="w-full rounded-xl border-slate-200 bg-slate-50 focus:bg-white focus:border-slate-900 focus:ring-0 text-xs font-semibold text-slate-800 py-2.5 px-3">
                            <option value="Vải bị rách, xước sợi hoặc lỗi dệt">Vải bị rách, xước sợi hoặc lỗi dệt</option>
                            <option value="Giao sai màu sắc / sai mẫu vải">Giao sai màu sắc / sai mẫu vải</option>
                            <option value="Cắt thiếu số mét vải so với đơn đặt">Cắt thiếu số mét vải so với đơn đặt</option>
                            <option value="Vải bị ướt, bẩn trong quá trình vận chuyển">Vải bị ướt, bẩn trong quá trình vận chuyển</option>
                            <option value="Lý do khác">Lý do khác</option>
                        </select>
                    </div>

                    <!-- Mô tả chi tiết -->
                    <div>
                        <label for="retDescInput" class="block text-xs font-extrabold text-slate-800 mb-1.5">Mô tả chi tiết tình trạng vải</label>
                        <textarea id="retDescInput" name="moTaChiTiet" rows="2" placeholder="Ví dụ: Vải Linen đặt 3.5m nhưng bị rách 1 đoạn ở biên khoảng 20cm..."
                                  class="w-full rounded-xl border-slate-200 bg-slate-50 focus:bg-white focus:border-slate-900 focus:ring-0 text-xs text-slate-800 p-3"></textarea>
                    </div>

                    <!-- Ảnh bằng chứng -->
                    <div>
                        <label for="retProofInput" class="block text-xs font-extrabold text-slate-800 mb-1.5">Ảnh chụp bằng chứng lỗi vải (JPG/PNG/WEBP, tối đa 5MB)</label>
                        <div class="flex items-center gap-3">
                            <input type="file" id="retProofInput" name="proof_photo" accept="image/jpeg,image/png,image/webp"
                                   class="block w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-3.5 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-slate-900 file:text-white hover:file:bg-indigo-600 cursor-pointer">
                            <img id="retProofPreview" src="" alt="Xem trước ảnh lỗi" class="hidden w-14 h-14 rounded-xl object-cover border border-slate-200 shrink-0">
                        </div>
                    </div>

                    <!-- Hình thức hoàn tiền (chỉ hiện khi chọn Trả hàng & Hoàn tiền) -->
                    <div id="retRefundMethodBox" class="rounded-2xl border border-orange-200 bg-orange-50/40 p-4 space-y-3">
                        <label class="block text-xs font-extrabold text-orange-950">Hình thức nhận tiền hoàn</label>
                        <div class="flex flex-wrap gap-3">
                            <label class="inline-flex items-center gap-2 text-xs font-bold text-slate-800 cursor-pointer">
                                <input type="radio" name="hinhThucHoan" value="ngan_hang" checked class="text-orange-600 focus:ring-orange-500">
                                <span>Chuyển khoản Ngân hàng (VietQR)</span>
                            </label>
                            <label class="inline-flex items-center gap-2 text-xs font-bold text-slate-800 cursor-pointer">
                                <input type="radio" name="hinhThucHoan" value="voucher" class="text-orange-600 focus:ring-orange-500">
                                <span>Hoàn bằng Voucher mua vải Tiệm Vải Online</span>
                            </label>
                        </div>

                        <div id="retBankFieldsBox" class="grid grid-cols-1 sm:grid-cols-3 gap-2.5 pt-1">
                            <div>
                                <label class="block text-[11px] font-bold text-slate-600 mb-1">Ngân hàng *</label>
                                <input type="text" id="retBankName" name="nganHangNhan" list="auraBankList" placeholder="VD: MBBank"
                                       class="w-full rounded-xl border-slate-200 bg-white text-xs px-3 py-2 focus:border-orange-500 focus:ring-0">
                                <datalist id="auraBankList">
                                    <option value="MBBank"></option>
                                    <option value="Vietcombank"></option>
                                    <option value="Techcombank"></option>
                                    <option value="BIDV"></option>
                                    <option value="VietinBank"></option>
                                    <option value="ACB"></option>
                                    <option value="TPBank"></option>
                                    <option value="VPBank"></option>
                                    <option value="Sacombank"></option>
                                    <option value="Agribank"></option>
                                </datalist>
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold text-slate-600 mb-1">Số tài khoản *</label>
                                <input type="text" id="retAccountNo" name="soTaiKhoanNhan" placeholder="VD: 0912345678"
                                       class="w-full rounded-xl border-slate-200 bg-white text-xs px-3 py-2 font-mono focus:border-orange-500 focus:ring-0">
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold text-slate-600 mb-1">Tên chủ tài khoản *</label>
                                <input type="text" id="retAccountHolder" name="tenChuTaiKhoanNhan" placeholder="VD: NGUYEN VAN A"
                                       class="w-full rounded-xl border-slate-200 bg-white text-xs px-3 py-2 uppercase focus:border-orange-500 focus:ring-0">
                            </div>
                        </div>
                        <p id="retVoucherHint" class="hidden text-[11px] text-orange-800 bg-white/80 rounded-xl px-3 py-2 border border-orange-200">
                            <i class="fa-solid fa-ticket mr-1 text-orange-600"></i>Sau khi Admin duyệt, hệ thống tự cấp mã <strong>REFUNDxxxx</strong> giá trị 100% đơn hàng (dùng 1 lần cho đơn Mua vải, hạn 90 ngày).
                        </p>
                    </div>

                    <div id="retModalError" class="hidden rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-xs font-bold text-rose-700"></div>

                    <div class="flex items-center justify-end gap-2.5 pt-2 border-t border-slate-100">
                        <button type="button" id="cancelReturnModal" class="px-4 py-2.5 rounded-xl border border-slate-200 text-xs font-bold text-slate-700 hover:bg-slate-50">Đóng</button>
                        <button type="submit" id="submitReturnBtn" class="px-5 py-2.5 rounded-xl bg-orange-600 hover:bg-orange-700 text-white text-xs font-extrabold shadow-sm inline-flex items-center gap-1.5 transition">
                            <i class="fa-solid fa-paper-plane"></i> Gửi yêu cầu cho Admin
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Hủy đơn hàng (chọn lý do + thông tin hoàn tiền nếu đã thanh toán VietQR) -->
        <div id="cancelOrderModal" class="hidden fixed inset-0 z-50 bg-slate-950/60 backdrop-blur-sm flex items-center justify-center p-4">
            <div class="bg-white rounded-3xl shadow-2xl max-w-lg w-full max-h-[92vh] overflow-y-auto border border-slate-200">
                <div class="sticky top-0 z-10 flex items-center justify-between px-6 py-4 border-b border-slate-100 bg-rose-50/70">
                    <div>
                        <h3 class="text-base font-extrabold text-rose-950 flex items-center gap-2">
                            <i class="fa-solid fa-ban text-rose-600"></i>
                            <span>Hủy đơn hàng <span id="cancelModalOrderCode" class="font-mono text-rose-700"></span></span>
                        </h3>
                        <p class="text-[11px] text-rose-800/80 mt-0.5">Chỉ hủy được trước khi bàn giao ĐVVC. Hệ thống tự hoàn tồn kho vải &amp; lượt Voucher.</p>
                    </div>
                    <button type="button" id="closeCancelModal" class="w-8 h-8 rounded-xl bg-white/80 hover:bg-white text-slate-500 flex items-center justify-center">
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>

                <form id="cancelOrderForm" class="p-6 space-y-4">
                    <input type="hidden" id="cancelOrderCodeInput" value="">
                    <input type="hidden" id="cancelOrderIsPaidVietQr" value="0">

                    <div>
                        <label class="block text-xs font-extrabold text-slate-800 mb-2">Chọn lý do hủy đơn <span class="text-rose-500">*</span></label>
                        <div class="space-y-1.5 text-xs">
                            <?php
                                $cancelReasons = [
                                    'Đổi ý / Không còn nhu cầu mua nữa',
                                    'Muốn thay đổi địa chỉ / số điện thoại nhận hàng',
                                    'Muốn thay đổi số mét vải / màu sắc',
                                    'Muốn áp dụng lại mã giảm giá (Voucher)',
                                    'Đặt nhầm sản phẩm / đặt trùng đơn',
                                    'Lý do khác',
                                ];
                                foreach ($cancelReasons as $idx => $cr):
                            ?>
                                <label class="flex items-center gap-2.5 rounded-xl border border-slate-200 px-3.5 py-2.5 cursor-pointer hover:border-rose-300 has-[:checked]:border-rose-500 has-[:checked]:bg-rose-50/50 transition">
                                    <input type="radio" name="lyDoHuy" value="<?= htmlspecialchars($cr, ENT_QUOTES, 'UTF-8') ?>" <?= $idx === 0 ? 'checked' : '' ?> class="text-rose-600 focus:ring-rose-500">
                                    <span class="font-semibold text-slate-800"><?= htmlspecialchars($cr, ENT_QUOTES, 'UTF-8') ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-extrabold text-slate-800 mb-1.5">Ghi chú thêm <span class="font-normal text-slate-400">(không bắt buộc)</span></label>
                        <textarea id="cancelOrderNoteInput" name="chiTietHuy" rows="2" maxlength="300"
                                  placeholder="Nhập thêm lý do cụ thể nếu cần..."
                                  class="w-full rounded-xl border-slate-200 bg-slate-50 text-xs px-3 py-2 focus:bg-white focus:border-slate-900 focus:ring-0"></textarea>
                    </div>

                    <!-- Chỉ hiện khi đơn ĐÃ thanh toán VietQR -->
                    <div id="cancelRefundBox" class="hidden rounded-2xl border border-amber-300 bg-amber-50/70 p-4 space-y-3">
                        <div class="flex items-start gap-2.5">
                            <i class="fa-solid fa-money-bill-transfer text-amber-600 mt-0.5"></i>
                            <div class="text-xs text-amber-950 leading-relaxed">
                                <strong>Đơn đã thanh toán VietQR (<span id="cancelRefundAmountText" class="text-rose-700 font-extrabold">0đ</span>)</strong>
                                <p class="text-[11px] text-amber-900 mt-0.5">Vui lòng chọn hình thức hoàn tiền. Yêu cầu hoàn tiền sẽ tự động gửi sang Admin Tiệm Vải Online xử lý ngay sau khi hủy đơn.</p>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-xs">
                            <label class="flex items-center gap-2 rounded-xl border border-amber-200 bg-white px-3 py-2.5 cursor-pointer has-[:checked]:border-slate-900">
                                <input type="radio" name="cancelRefundMethod" value="ngan_hang" checked class="text-slate-900 focus:ring-slate-900">
                                <span class="font-bold text-slate-800">Chuyển khoản Ngân hàng</span>
                            </label>
                            <label class="flex items-center gap-2 rounded-xl border border-amber-200 bg-white px-3 py-2.5 cursor-pointer has-[:checked]:border-slate-900">
                                <input type="radio" name="cancelRefundMethod" value="voucher" class="text-slate-900 focus:ring-slate-900">
                                <span class="font-bold text-slate-800">Voucher mua vải (100%)</span>
                            </label>
                        </div>

                        <div id="cancelBankFields" class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                            <div class="sm:col-span-2">
                                <label class="block text-[11px] font-bold text-slate-700 mb-1">Ngân hàng nhận hoàn tiền *</label>
                                <input type="text" id="cancelBankName" list="auraBankList" placeholder="VD: MB Bank, Vietcombank, Techcombank..."
                                       class="w-full rounded-xl border-slate-200 bg-white text-xs px-3 py-2 focus:border-slate-900 focus:ring-0">
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold text-slate-700 mb-1">Số tài khoản *</label>
                                <input type="text" id="cancelAccountNo" placeholder="VD: 0912345678"
                                       class="w-full rounded-xl border-slate-200 bg-white text-xs px-3 py-2 font-mono focus:border-slate-900 focus:ring-0">
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold text-slate-700 mb-1">Tên chủ tài khoản *</label>
                                <input type="text" id="cancelAccountHolder" placeholder="VD: NGUYEN VAN A"
                                       class="w-full rounded-xl border-slate-200 bg-white text-xs px-3 py-2 uppercase focus:border-slate-900 focus:ring-0">
                            </div>
                        </div>

                        <p id="cancelVoucherRefundHint" class="hidden text-[11px] text-amber-900 bg-white/80 rounded-xl px-3 py-2 border border-amber-200">
                            <i class="fa-solid fa-ticket mr-1 text-amber-600"></i>Admin sẽ duyệt cấp mã <strong>REFUNDxxxx</strong> trị giá 100% đơn hàng để bạn dùng cho lần mua vải tiếp theo (hạn 90 ngày).
                        </p>
                    </div>

                    <div id="cancelModalError" class="hidden rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-xs font-bold text-rose-700"></div>

                    <div class="flex items-center justify-end gap-2.5 pt-2 border-t border-slate-100">
                        <button type="button" id="abortCancelModal" class="px-4 py-2.5 rounded-xl border border-slate-200 text-xs font-bold text-slate-700 hover:bg-slate-50">Giữ lại đơn</button>
                        <button type="submit" id="submitCancelBtn" class="px-5 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-extrabold shadow-sm inline-flex items-center gap-1.5 transition">
                            <i class="fa-solid fa-ban"></i> Xác nhận hủy đơn
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <script>
        (function () {
            'use strict';

            const HAS_CUSTOMER_SESSION = <?= $hasCustomerSession ? 'true' : 'false' ?>;
            const esc = (v) => String(v ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
            const money = (v) => new Intl.NumberFormat('vi-VN').format(Math.round(Number(v) || 0)) + 'đ';
            const shippingNames = { economy: 'Tiết kiệm', standard: 'Tiêu chuẩn', express: 'Hỏa tốc' };
            const statusMeta = {
                cho_thanh_toan:     ['Chờ thanh toán', 'bg-amber-50 text-amber-800 border-amber-200'],
                da_thanh_toan:      ['Đã thanh toán', 'bg-indigo-50 text-indigo-800 border-indigo-200'],
                dang_xu_ly:         ['Đang xử lý', 'bg-blue-50 text-blue-800 border-blue-200'],
                da_may_xong:        ['Thợ đã may xong · Chờ kho nhận', 'bg-fuchsia-50 text-fuchsia-800 border-fuchsia-200'],
                dang_dong_goi:      ['Kho đang đóng gói', 'bg-sky-50 text-sky-800 border-sky-200'],
                da_van_chuyen:      ['Đã bàn giao ĐVVC', 'bg-cyan-50 text-cyan-800 border-cyan-200'],
                dang_giao:          ['Đang giao hàng', 'bg-violet-50 text-violet-800 border-violet-200'],
                cho_khach_xac_nhan: ['ĐVVC đã giao · Chờ bạn xác nhận', 'bg-teal-50 text-teal-800 border-teal-300'],
                khieu_nai:          ['Đang khiếu nại / Trả hàng', 'bg-orange-50 text-orange-800 border-orange-300'],
                da_hoan_tien:       ['Đã hoàn tiền', 'bg-slate-100 text-slate-700 border-slate-300'],
                da_giao:            ['Đã giao thành công', 'bg-emerald-50 text-emerald-800 border-emerald-200'],
                hoan_tat:           ['Hoàn tất', 'bg-emerald-50 text-emerald-800 border-emerald-200'],
                da_huy:             ['Đã hủy', 'bg-rose-50 text-rose-800 border-rose-200']
            };

            let allOrders = [];
            let activeFilter = 'all';
            let searchQuery = '';

            const listEl = document.getElementById('ordersList');
            const emptyEl = document.getElementById('emptyOrders');
            const errorEl = document.getElementById('ordersError');

            function authHeaders() {
                return { 'Accept': 'application/json' };
            }

            function matchFilter(order, filter) {
                const st = order.TrangThai;
                if (filter === 'all') return true;
                if (filter === 'processing') return st === 'da_thanh_toan' || st === 'dang_xu_ly' || st === 'da_may_xong';
                if (filter === 'shipping') return st === 'da_van_chuyen' || st === 'dang_giao';
                if (filter === 'returns') return st === 'khieu_nai' || st === 'da_hoan_tien' || !!order.returnRequest;
                if (filter === 'da_giao') return st === 'da_giao' || st === 'hoan_tat';
                if (filter === 'da_huy') return st === 'da_huy' || (st === 'da_hoan_tien' && !!order.LyDoHuy);
                return st === filter;
            }

            function updateTabCounts() {
                const keys = ['all', 'cho_thanh_toan', 'processing', 'dang_dong_goi', 'shipping', 'cho_khach_xac_nhan', 'returns', 'da_giao', 'da_huy'];
                keys.forEach((key) => {
                    const count = allOrders.filter((o) => matchFilter(o, key)).length;
                    const badge = document.querySelector('[data-count="' + key + '"]');
                    if (badge) badge.textContent = count > 0 ? '(' + count + ')' : '';
                });
            }

            function progressMarkup(order) {
                const status = order.TrangThai;
                const isTailoring = order.LoaiDon === 'dat_may';
                if (status === 'da_huy') {
                    return '<div class="border-t border-slate-100 px-5 py-3.5 bg-rose-50/40"><span class="inline-flex items-center gap-1.5 text-xs font-bold text-rose-700"><i class="fa-solid fa-circle-xmark"></i>Đơn hàng đã bị hủy</span></div>';
                }
                if (status === 'khieu_nai') {
                    return '<div class="border-t border-orange-200 px-5 py-3.5 bg-orange-50/70"><span class="inline-flex items-center gap-1.5 text-xs font-bold text-orange-800"><i class="fa-solid fa-shield-halved"></i>Đơn đang tạm dừng tự động hoàn tất 3 ngày để Admin kiểm tra khiếu nại &amp; trả hàng.</span></div>';
                }
                if (status === 'da_hoan_tien') {
                    return '<div class="border-t border-slate-200 px-5 py-3.5 bg-slate-100/70"><span class="inline-flex items-center gap-1.5 text-xs font-bold text-slate-700"><i class="fa-solid fa-money-bill-transfer text-emerald-600"></i>Đơn hàng đã được duyệt hoàn tiền thành công.</span></div>';
                }

                const steps = isTailoring
                    ? ['Thanh toán', 'Thợ may đo', 'Kho nhận & Gói', 'ĐVVC giao', 'Chờ xác nhận', 'Hoàn tất & HĐ']
                    : ['Đặt hàng', 'Đóng gói', 'Bàn giao ĐVVC', 'Đang giao', 'Chờ xác nhận', 'Hoàn tất & HĐ'];

                let stepIdx = 0;
                if (['da_giao', 'hoan_tat'].includes(status)) stepIdx = 5;
                else if (status === 'cho_khach_xac_nhan') stepIdx = 4;
                else if (status === 'dang_giao') stepIdx = 3;
                else if (status === 'da_van_chuyen') stepIdx = isTailoring ? 3 : 2;
                else if (status === 'dang_dong_goi') stepIdx = isTailoring ? 2 : 1;
                else if (status === 'da_may_xong') stepIdx = 2;
                else if (status === 'dang_xu_ly' || status === 'da_thanh_toan') stepIdx = isTailoring ? 1 : 0;

                return '<div class="border-t border-slate-100 px-3 sm:px-4 py-4 bg-slate-50/50"><div class="grid grid-cols-6 gap-1">' + steps.map((label, idx) => {
                    const done = idx < stepIdx;
                    const active = idx === stepIdx;
                    const dotCls = done || active ? 'bg-slate-900 text-white ring-4 ring-indigo-100' : 'bg-slate-200 text-slate-400';
                    const txtCls = done || active ? 'text-slate-900 font-bold' : 'text-slate-400 font-medium';
                    return `<div class="flex flex-col items-center text-center">
                        <span class="w-6 h-6 rounded-full flex items-center justify-center text-[10px] ${dotCls}">
                            ${done ? '<i class="fa-solid fa-check"></i>' : (idx + 1)}
                        </span>
                        <span class="mt-1.5 text-[9px] sm:text-[10px] leading-tight ${txtCls}">${label}</span>
                    </div>`;
                }).join('') + '</div></div>';
            }

            function render() {
                document.getElementById('orderCount').textContent = String(allOrders.length);
                updateTabCounts();

                const q = searchQuery.trim().toLowerCase();
                const visible = allOrders.filter((order) => {
                    if (!matchFilter(order, activeFilter)) return false;
                    if (!q) return true;
                    const itemsText = (order.items || []).map((i) => i.TenSP || '').join(' ').toLowerCase();
                    return String(order.MaDon || '').toLowerCase().includes(q) || itemsText.includes(q);
                });

                emptyEl.classList.toggle('hidden', visible.length !== 0);
                listEl.classList.toggle('hidden', visible.length === 0);

                listEl.innerHTML = visible.map((order) => {
                    const [baseLabel, badgeCls] = statusMeta[order.TrangThai] || ['Đang cập nhật', 'bg-slate-100 text-slate-700 border-slate-200'];
                    const isTailoring = order.LoaiDon === 'dat_may';
                    let displayStatus = baseLabel;
                    if (isTailoring && order.TrangThai === 'da_thanh_toan') displayStatus = 'Đã thanh toán · Chờ thợ may';
                    if (isTailoring && order.TrangThai === 'dang_xu_ly') displayStatus = 'Thợ đang may đo';
                    if (isTailoring && order.TrangThai === 'da_may_xong') displayStatus = 'Thợ đã may xong · Chờ kho Tiệm Vải Online nhận';
                    if (isTailoring && order.TrangThai === 'dang_dong_goi') displayStatus = 'Kho Tiệm Vải Online đã nhận hàng · Đang đóng gói';
                    if (isTailoring && order.TrangThai === 'da_van_chuyen') displayStatus = 'Đã bàn giao ĐVVC';

                    const dateStr = order.NgayTao ? new Date(String(order.NgayTao).replace(' ', 'T')).toLocaleString('vi-VN') : '—';
                    const estText = order.NgayGiaoDuKienText || order.NgayGiaoDuKien || '';
                    const isCompleted = ['da_giao', 'hoan_tat'].includes(order.TrangThai);
                    const isAwaitingConfirm = order.TrangThai === 'cho_khach_xac_nhan';
                    const items = Array.isArray(order.items) ? order.items : [];
                    const canPayNow = order.TrangThai === 'cho_thanh_toan' && String(order.PhuongThucThanhToan || '').toLowerCase() === 'vietqr';
                    const canCancel = isTailoring
                        ? ['cho_thanh_toan', 'da_thanh_toan'].includes(order.TrangThai)
                        : ['cho_thanh_toan', 'da_thanh_toan', 'dang_xu_ly', 'dang_dong_goi'].includes(order.TrangThai);
                    const canConfirmReceived = isAwaitingConfirm || order.TrangThai === 'dang_giao';
                    const rr = order.returnRequest || null;
                    const canRequestReturn = isAwaitingConfirm && !isTailoring && !(rr && rr.TrangThai === 'cho_duyet');

                    const podTimeStr = order.NgayShipperGiao ? new Date(String(order.NgayShipperGiao).replace(' ', 'T')).toLocaleString('vi-VN') : '';
                    const podImg = order.AnhGiaoHang && /^(https?:\/\/|\/)/i.test(String(order.AnhGiaoHang)) ? String(order.AnhGiaoHang) : '';
                    const podBoxHtml = (isAwaitingConfirm || podImg) ? `
                        <div class="mb-4 rounded-xl border ${isAwaitingConfirm ? 'border-teal-300 bg-teal-50/70' : 'border-slate-200 bg-slate-50'} p-3.5 flex flex-col sm:flex-row items-start sm:items-center gap-3.5">
                            ${podImg ? `<a href="${esc(podImg)}" target="_blank" class="shrink-0 group relative block w-16 h-16 rounded-xl overflow-hidden border border-teal-200 bg-white shadow-xs" title="Xem ảnh bằng chứng giao hàng">
                                <img src="${esc(podImg)}" alt="Ảnh shipper giao hàng" class="w-full h-full object-cover group-hover:scale-105 transition">
                            </a>` : ''}
                            <div class="flex-1 min-w-0">
                                <div class="flex flex-wrap items-center gap-2 text-xs font-extrabold ${isAwaitingConfirm ? 'text-teal-900' : 'text-slate-800'}">
                                    <i class="fa-solid fa-camera text-teal-600"></i>
                                    <span>ĐVVC xác nhận đã giao hàng${podTimeStr ? ' lúc ' + esc(podTimeStr) : ''}</span>
                                </div>
                                ${order.GhiChuShipper ? `<p class="text-xs text-slate-600 mt-0.5">${esc(order.GhiChuShipper)}</p>` : ''}
                                ${isAwaitingConfirm ? `<p class="text-[11px] text-teal-800 mt-1 font-medium"><i class="fa-regular fa-clock mr-1"></i>Vui lòng kiểm tra hàng và bấm <strong>Đã nhận được hàng</strong>. Hệ thống tự động hoàn tất &amp; lưu hóa đơn sau 3 ngày nếu không có khiếu nại.</p>` : ''}
                                ${isAwaitingConfirm && isTailoring ? `<p class="text-[11px] text-slate-500 mt-1 italic"><i class="fa-solid fa-scissors mr-1"></i>Đơn đặt may riêng theo số đo không áp dụng trả hàng / hoàn tiền.</p>` : ''}
                            </div>
                        </div>` : '';

                    let returnBoxHtml = '';
                    if (rr) {
                        const rrStyles = {
                            cho_duyet:    ['Đang chờ Admin duyệt', 'border-orange-300 bg-orange-50/70', 'bg-orange-600 text-white'],
                            da_hoan_tien: ['Đã duyệt Hoàn tiền', 'border-emerald-300 bg-emerald-50/70', 'bg-emerald-600 text-white'],
                            da_doi_vai:   ['Đã duyệt Đổi khúc vải mới', 'border-indigo-300 bg-indigo-50/70', 'bg-indigo-600 text-white'],
                            tu_choi:      ['Khiếu nại bị từ chối', 'border-rose-300 bg-rose-50/70', 'bg-rose-600 text-white']
                        };
                        const [rrLabel, rrCardCls, rrPillCls] = rrStyles[rr.TrangThai] || ['Đã ghi nhận', 'border-slate-200 bg-slate-50', 'bg-slate-700 text-white'];
                        const rrTypeLabel = rr.LoaiYeuCau === 'doi_vai' ? 'Đổi khúc vải mới' : 'Trả hàng & Hoàn tiền';
                        const rrImg = rr.AnhBangChung && /^(https?:\/\/|\/)/i.test(String(rr.AnhBangChung)) ? String(rr.AnhBangChung) : '';
                        const rrMethodText = rr.HinhThucHoan === 'voucher'
                            ? 'Hoàn bằng Voucher mua vải'
                            : (rr.HinhThucHoan === 'ngan_hang' ? ('Chuyển khoản ' + (rr.NganHangNhan || '') + (rr.SoTaiKhoanNhan ? ' · ' + rr.SoTaiKhoanNhan : '')) : 'Đổi khúc vải mới');

                        returnBoxHtml = `
                            <div class="mb-4 rounded-xl border ${rrCardCls} p-3.5 flex flex-col sm:flex-row items-start gap-3.5">
                                ${rrImg ? `<a href="${esc(rrImg)}" target="_blank" class="shrink-0 block w-16 h-16 rounded-xl overflow-hidden border border-white bg-white shadow-xs" title="Xem ảnh bằng chứng lỗi vải">
                                    <img src="${esc(rrImg)}" alt="Ảnh bằng chứng" class="w-full h-full object-cover">
                                </a>` : ''}
                                <div class="flex-1 min-w-0 space-y-1 text-xs">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="rounded-full px-2.5 py-0.5 text-[10px] font-extrabold ${rrPillCls}">${esc(rrLabel)}</span>
                                        <span class="font-extrabold text-slate-900">${esc(rrTypeLabel)} (#YC-${rr.MaYeuCau})</span>
                                        ${rr.LoaiYeuCau === 'hoan_tien' && Number(rr.SoTienHoan) > 0 ? `<span class="font-extrabold text-orange-700">${money(rr.SoTienHoan)}</span>` : ''}
                                    </div>
                                    <p class="text-slate-700"><strong>Lý do:</strong> ${esc(rr.LyDo)}${rr.MoTaChiTiet ? ' — ' + esc(rr.MoTaChiTiet) : ''}</p>
                                    <p class="text-[11px] text-slate-600"><i class="fa-solid fa-wallet mr-1"></i>Hình thức: <strong>${esc(rrMethodText)}</strong></p>
                                    ${rr.PhanHoiAdmin ? `<div class="mt-1.5 rounded-lg bg-white/80 border border-slate-200/80 px-3 py-2 text-[11px] text-slate-800"><strong class="text-slate-900">Phản hồi từ Quản trị Tiệm Vải Online:</strong> ${esc(rr.PhanHoiAdmin)}</div>` : ''}
                                    ${rr.MaVoucherHoan ? `<div class="mt-2 inline-flex flex-wrap items-center gap-2 rounded-xl bg-slate-900 text-white px-3 py-1.5 text-[11px]">
                                        <i class="fa-solid fa-ticket text-amber-400"></i>
                                        <span>Mã Voucher hoàn tiền: <strong class="font-mono text-amber-300">${esc(rr.MaVoucherHoan)}</strong></span>
                                        <button type="button" data-copy-code="${esc(rr.MaVoucherHoan)}" class="rounded-lg bg-white/15 hover:bg-white/25 px-2 py-0.5 text-[10px] font-bold">Sao chép</button>
                                    </div>` : ''}
                                </div>
                            </div>`;
                    }

                    const itemsHtml = items.map((item) => {
                        const isLabor = item.LoaiHang === 'cong_may';
                        const qty = isLabor ? (Number(item.SoLuong) || Number(item.SoMet) || 1) : (Number(item.SoMet) || 0);
                        const unit = item.DonViTinh || (isLabor ? 'bộ' : 'm');
                        return `<div class="flex items-center justify-between gap-3 py-1.5 text-xs border-b border-slate-100 last:border-0">
                            <div class="min-w-0 flex items-center gap-2">
                                <span class="px-1.5 py-0.5 rounded text-[10px] font-bold ${isLabor ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600'}">
                                    ${isLabor ? 'Công may' : 'Vải'}
                                </span>
                                <span class="font-semibold text-slate-800 truncate">${esc(item.TenSP)}</span>
                                <span class="text-slate-400 shrink-0">&times; ${qty} ${esc(unit)}</span>
                            </div>
                            <strong class="text-slate-900 shrink-0">${money(item.ThanhTien)}</strong>
                        </div>`;
                    }).join('');

                    const trackingEvents = Array.isArray(order.trackingEvents) ? order.trackingEvents : [];
                    const trackingBadge = order.MaVanDon
                        ? `<span class="rounded-full bg-cyan-50 border border-cyan-200 px-2.5 py-0.5 text-[10px] font-mono font-bold text-cyan-800"><i class="fa-solid fa-barcode mr-1"></i>${esc(order.DonViVanChuyen || 'ĐVVC')} · ${esc(order.MaVanDon)}</span>`
                        : '';
                    const trackingHtml = trackingEvents.length ? `
                        <details class="mb-4 rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2.5 text-xs" ${['da_van_chuyen','dang_giao','cho_khach_xac_nhan'].includes(order.TrangThai) ? 'open' : ''}>
                            <summary class="cursor-pointer font-bold text-slate-800 flex items-center justify-between gap-2">
                                <span><i class="fa-solid fa-route text-cyan-700 mr-1.5"></i>Hành trình vận đơn (${trackingEvents.length} cập nhật)</span>
                                <span class="text-[11px] font-semibold text-indigo-600 shrink-0">${esc(order.DonViVanChuyen || 'ĐVVC')}</span>
                            </summary>
                            <ol class="mt-3 space-y-2.5 border-l-2 border-cyan-200 pl-3.5 ml-1">
                                ${trackingEvents.map((ev, i) => `
                                    <li class="relative">
                                        <span class="absolute -left-[19px] top-1 w-2.5 h-2.5 rounded-full ${i === 0 ? 'bg-cyan-600 ring-2 ring-cyan-100' : 'bg-slate-300'}"></span>
                                        <div class="font-bold ${i === 0 ? 'text-slate-900' : 'text-slate-600'}">${esc(ev.MoTa)}</div>
                                        <div class="text-[11px] text-slate-400 mt-0.5">${esc(ev.ThoiGian || '')}${ev.ViTri ? ' · ' + esc(ev.ViTri) : ''}</div>
                                    </li>
                                `).join('')}
                            </ol>
                        </details>` : '';

                    const cancelTimeStr = order.NgayHuy ? new Date(String(order.NgayHuy).replace(' ', 'T')).toLocaleString('vi-VN') : '';
                    const cancelBoxHtml = (order.TrangThai === 'da_huy' || order.LyDoHuy) ? `
                        <div class="mb-4 rounded-xl border border-rose-200 bg-rose-50/70 p-3.5 text-xs text-rose-900 space-y-1">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="font-extrabold text-rose-800"><i class="fa-solid fa-circle-xmark mr-1.5 text-rose-600"></i>Thông tin hủy đơn hàng</span>
                                ${cancelTimeStr ? `<span class="text-[11px] text-rose-600/80">${esc(cancelTimeStr)}</span>` : ''}
                            </div>
                            <p class="text-rose-900"><strong>Lý do hủy:</strong> ${esc(order.LyDoHuy || 'Khách hàng chủ động hủy đơn')}</p>
                            <p class="text-[11px] text-rose-700/90"><i class="fa-solid fa-rotate-left mr-1"></i>Đã tự động hoàn lại tồn kho vải và lượt Voucher (nếu có).</p>
                        </div>` : '';

                    return `<article class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm hover:shadow-md transition">
                        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 bg-slate-50/70 px-5 py-3.5">
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <strong class="font-mono text-sm text-slate-900">#${esc(order.MaDon)}</strong>
                                    <span class="rounded-full border px-2.5 py-0.5 text-[11px] font-bold ${badgeCls}">${esc(displayStatus)}</span>
                                    <span class="rounded-full px-2.5 py-0.5 text-[10px] font-bold ${isTailoring ? 'bg-emerald-50 text-emerald-700' : 'bg-indigo-50 text-indigo-700'}">
                                        ${isTailoring ? ('Đặt may thành phẩm' + (order.SizeCode ? ' · Size ' + esc(order.SizeCode) : '')) : 'Mua vải'}
                                    </span>
                                    ${trackingBadge}
                                    ${order.SoHoaDon ? `<span class="rounded-full bg-slate-900 text-white px-2.5 py-0.5 text-[10px] font-mono font-bold"><i class="fa-solid fa-file-invoice mr-1 text-emerald-400"></i>${esc(order.SoHoaDon)}</span>` : ''}
                                </div>
                                <p class="mt-1 text-[11px] text-slate-500">
                                    Đặt lúc ${esc(dateStr)} &bull; ${order.PhuongThucThanhToan === 'cod' ? 'COD' : 'VietQR'} &bull; Giao ${esc(shippingNames[order.MaVanChuyen] || 'Tiêu chuẩn')} (${Number(order.PhiVanChuyen) > 0 ? money(order.PhiVanChuyen) : 'Miễn phí'})
                                </p>
                                ${!isCompleted && order.TrangThai !== 'da_huy' && estText ? `<p class="mt-1 text-[11px] font-bold text-emerald-700"><i class="fa-regular fa-calendar-check mr-1"></i>Dự kiến giao: ${esc(estText)}</p>` : ''}
                            </div>
                            <div class="text-right">
                                <small class="block text-[10px] uppercase tracking-wider text-slate-400">Tổng thanh toán</small>
                                <strong class="text-lg font-extrabold text-slate-900">${money(order.TongThanhToan)}</strong>
                            </div>
                        </div>

                        <div class="p-5">
                            ${cancelBoxHtml}
                            ${returnBoxHtml}
                            ${podBoxHtml}
                            ${trackingHtml}
                            <div class="mb-4">${itemsHtml || '<p class="text-xs text-slate-400">Chưa có chi tiết dòng hàng.</p>'}</div>

                            <div class="flex flex-wrap items-center justify-end gap-2">
                                ${canPayNow ? `<a href="/index.php?module=success&code=${encodeURIComponent(order.MaDon)}" class="inline-flex items-center gap-1.5 rounded-xl bg-amber-500 hover:bg-amber-600 px-4 py-2 text-xs font-extrabold text-slate-950 transition"><i class="fa-solid fa-qrcode"></i>Thanh toán VietQR ngay</a>` : ''}
                                ${canRequestReturn ? `<button type="button" data-open-return="${esc(order.MaDon)}" class="inline-flex items-center gap-1.5 rounded-xl border border-orange-300 bg-orange-50 hover:bg-orange-100 px-4 py-2 text-xs font-extrabold text-orange-800 transition"><i class="fa-solid fa-rotate-left"></i>Yêu cầu Trả hàng / Đổi vải</button>` : ''}
                                ${canConfirmReceived ? `<button type="button" data-customer-action="delivered" data-code="${esc(order.MaDon)}" class="inline-flex items-center gap-1.5 rounded-xl ${isAwaitingConfirm ? 'bg-teal-600 hover:bg-teal-700 ring-2 ring-teal-200' : 'bg-emerald-600 hover:bg-emerald-700'} px-4 py-2 text-xs font-extrabold text-white transition shadow-sm"><i class="fa-solid fa-circle-check"></i>Đã nhận được hàng</button>` : ''}
                                ${canCancel ? `<button type="button" data-open-cancel="${esc(order.MaDon)}" class="inline-flex items-center gap-1.5 rounded-xl border border-rose-200 bg-white hover:bg-rose-50 px-4 py-2 text-xs font-bold text-rose-700 transition"><i class="fa-solid fa-ban"></i>Hủy đơn</button>` : ''}
                                <a href="/index.php?module=success&code=${encodeURIComponent(order.MaDon)}" class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 hover:border-slate-400 bg-white px-4 py-2 text-xs font-bold text-slate-700 transition">
                                    ${isCompleted ? '<i class="fa-solid fa-file-invoice text-emerald-600"></i>Xem / In Hóa đơn' : 'Chi tiết đơn <i class="fa-solid fa-arrow-right text-[10px]"></i>'}
                                </a>
                            </div>
                        </div>

                        ${progressMarkup(order)}
                    </article>`;
                }).join('');
            }

            async function loadOrders() {
                listEl.classList.remove('hidden');
                emptyEl.classList.add('hidden');
                errorEl.classList.add('hidden');

                try {
                    const res = await fetch('/api/gio-hang/don-hang-cua-toi', {
                        credentials: 'same-origin',
                        headers: authHeaders()
                    });
                    const result = await res.json();
                    if (!res.ok || result.status !== 'success') {
                        throw new Error(result.message || 'Không tải được danh sách đơn hàng.');
                    }
                    allOrders = result.data.orders || [];
                    render();
                } catch (err) {
                    listEl.classList.add('hidden');
                    errorEl.classList.remove('hidden');
                    document.getElementById('ordersErrorText').textContent = err.message || 'Vui lòng đăng nhập tài khoản khách hàng để xem đơn mua.';
                }
            }

            listEl.addEventListener('click', async function (event) {
                const copyBtn = event.target.closest('[data-copy-code]');
                if (copyBtn) {
                    const vCode = copyBtn.dataset.copyCode || '';
                    if (vCode && navigator.clipboard) {
                        navigator.clipboard.writeText(vCode).catch(() => {});
                    }
                    if (window.auraToast) window.auraToast('Đã sao chép mã voucher ' + vCode, 'success');
                    return;
                }

                const openReturnBtn = event.target.closest('[data-open-return]');
                if (openReturnBtn) {
                    openReturnModal(openReturnBtn.dataset.openReturn);
                    return;
                }

                const openCancelBtn = event.target.closest('[data-open-cancel]');
                if (openCancelBtn) {
                    openCancelModal(openCancelBtn.dataset.openCancel);
                    return;
                }

                const btn = event.target.closest('[data-customer-action]');
                if (!btn) return;
                const action = btn.dataset.customerAction;
                const code = btn.dataset.code;
                const verb = action === 'delivered' ? 'xác nhận đã nhận được hàng cho đơn' : 'hủy đơn hàng';
                if (!window.confirm('Bạn có chắc chắn muốn ' + verb + ' #' + code + '?')) return;

                btn.disabled = true;
                const suffix = action === 'delivered' ? 'khach-xac-nhan-giao' : 'khach-huy';
                try {
                    const res = await fetch('/api/gio-hang/don-hang/' + encodeURIComponent(code) + '/' + suffix, {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: { ...authHeaders(), 'Content-Type': 'application/json' },
                        body: '{}'
                    });
                    const result = await res.json();
                    if (!res.ok || result.status !== 'success') {
                        throw new Error(result.message || 'Không cập nhật được trạng thái đơn hàng.');
                    }
                    if (window.auraToast) {
                        window.auraToast(action === 'delivered' ? 'Đã xác nhận nhận hàng thành công!' : 'Đã hủy đơn hàng #' + code + '.', 'success');
                    }
                    await loadOrders();
                } catch (err) {
                    if (window.auraToast) window.auraToast(err.message, 'error');
                    else window.alert(err.message);
                    btn.disabled = false;
                }
            });

            // ---- Modal Hủy đơn hàng (Lý do + Hoàn tiền VietQR nếu đã thanh toán) ----
            const cancelModal = document.getElementById('cancelOrderModal');
            const cancelForm = document.getElementById('cancelOrderForm');
            const cancelErrorEl = document.getElementById('cancelModalError');
            const cancelRefundBox = document.getElementById('cancelRefundBox');
            const cancelBankFields = document.getElementById('cancelBankFields');
            const cancelVoucherHint = document.getElementById('cancelVoucherRefundHint');

            function syncCancelRefundFields() {
                const isPaid = document.getElementById('cancelOrderIsPaidVietQr').value === '1';
                cancelRefundBox.classList.toggle('hidden', !isPaid);
                if (!isPaid) return;
                const method = (cancelForm.querySelector('input[name="cancelRefundMethod"]:checked') || {}).value || 'ngan_hang';
                cancelBankFields.classList.toggle('hidden', method !== 'ngan_hang');
                cancelVoucherHint.classList.toggle('hidden', method !== 'voucher');
            }

            function openCancelModal(orderCode) {
                const ord = allOrders.find((o) => o.MaDon === orderCode);
                if (!ord) return;
                cancelForm.reset();
                cancelErrorEl.classList.add('hidden');
                document.getElementById('cancelOrderCodeInput').value = ord.MaDon;
                document.getElementById('cancelModalOrderCode').textContent = '#' + ord.MaDon;
                const isPaidVietQr = String(ord.PhuongThucThanhToan || '').toLowerCase() === 'vietqr'
                    && ['da_thanh_toan', 'dang_xu_ly', 'dang_dong_goi'].includes(ord.TrangThai)
                    && Number(ord.TongThanhToan || 0) > 0;
                document.getElementById('cancelOrderIsPaidVietQr').value = isPaidVietQr ? '1' : '0';
                document.getElementById('cancelRefundAmountText').textContent = money(ord.TongThanhToan);
                if (ord.TenKH) {
                    document.getElementById('cancelAccountHolder').value = String(ord.TenKH).toUpperCase();
                }
                const submitBtn = document.getElementById('submitCancelBtn');
                if (submitBtn) {
                    submitBtn.innerHTML = isPaidVietQr
                        ? '<i class="fa-solid fa-ban"></i> Hủy đơn &amp; Gửi yêu cầu hoàn tiền'
                        : '<i class="fa-solid fa-ban"></i> Xác nhận hủy đơn';
                }
                syncCancelRefundFields();
                cancelModal.classList.remove('hidden');
            }

            function closeCancelModal() {
                cancelModal.classList.add('hidden');
            }

            document.getElementById('closeCancelModal').addEventListener('click', closeCancelModal);
            document.getElementById('abortCancelModal').addEventListener('click', closeCancelModal);
            cancelModal.addEventListener('click', function (e) {
                if (e.target === cancelModal) closeCancelModal();
            });
            cancelForm.querySelectorAll('input[name="cancelRefundMethod"]').forEach((el) => {
                el.addEventListener('change', syncCancelRefundFields);
            });

            cancelForm.addEventListener('submit', async function (e) {
                e.preventDefault();
                cancelErrorEl.classList.add('hidden');
                const code = document.getElementById('cancelOrderCodeInput').value;
                const isPaid = document.getElementById('cancelOrderIsPaidVietQr').value === '1';
                const reasonRadio = cancelForm.querySelector('input[name="lyDoHuy"]:checked');
                const lyDoHuy = reasonRadio ? reasonRadio.value : '';
                const chiTietHuy = (document.getElementById('cancelOrderNoteInput').value || '').trim();
                const hinhThucHoan = (cancelForm.querySelector('input[name="cancelRefundMethod"]:checked') || {}).value || 'ngan_hang';

                if (!lyDoHuy) {
                    cancelErrorEl.textContent = 'Vui lòng chọn lý do hủy đơn.';
                    cancelErrorEl.classList.remove('hidden');
                    return;
                }
                if (lyDoHuy === 'Lý do khác' && !chiTietHuy) {
                    cancelErrorEl.textContent = 'Vui lòng nhập ghi chú lý do hủy đơn cụ thể.';
                    cancelErrorEl.classList.remove('hidden');
                    return;
                }

                const payload = { lyDoHuy, chiTietHuy };
                if (isPaid) {
                    payload.hinhThucHoan = hinhThucHoan;
                    if (hinhThucHoan === 'ngan_hang') {
                        const bank = (document.getElementById('cancelBankName').value || '').trim();
                        const stk = (document.getElementById('cancelAccountNo').value || '').replace(/\s+/g, '');
                        const holder = (document.getElementById('cancelAccountHolder').value || '').trim();
                        if (!bank || !/^[0-9]{6,30}$/.test(stk) || !holder) {
                            cancelErrorEl.textContent = 'Vui lòng nhập đầy đủ Tên ngân hàng, Số tài khoản (6–30 số) và Chủ tài khoản để Admin hoàn tiền VietQR.';
                            cancelErrorEl.classList.remove('hidden');
                            return;
                        }
                        payload.nganHangNhan = bank;
                        payload.soTaiKhoanNhan = stk;
                        payload.tenChuTaiKhoanNhan = holder;
                    }
                }

                const submitBtn = document.getElementById('submitCancelBtn');
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Đang xử lý...';
                try {
                    const res = await fetch('/api/gio-hang/don-hang/' + encodeURIComponent(code) + '/khach-huy', {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: { ...authHeaders(), 'Content-Type': 'application/json' },
                        body: JSON.stringify(payload)
                    });
                    const result = await res.json();
                    if (!res.ok || result.status !== 'success') {
                        throw new Error(result.message || 'Không hủy được đơn hàng.');
                    }
                    closeCancelModal();
                    if (window.auraToast) {
                        window.auraToast(result.message || ('Đã hủy đơn hàng #' + code + '.'), 'success');
                    }
                    await loadOrders();
                } catch (err) {
                    cancelErrorEl.textContent = err.message || 'Có lỗi xảy ra khi hủy đơn hàng.';
                    cancelErrorEl.classList.remove('hidden');
                } finally {
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = isPaid
                        ? '<i class="fa-solid fa-ban"></i> Hủy đơn &amp; Gửi yêu cầu hoàn tiền'
                        : '<i class="fa-solid fa-ban"></i> Xác nhận hủy đơn';
                }
            });

            // ---- Modal Khiếu nại / Trả hàng / Đổi vải ----
            const retModal = document.getElementById('returnRequestModal');
            const retForm = document.getElementById('returnRequestForm');
            const retErrorEl = document.getElementById('retModalError');
            const retRefundBox = document.getElementById('retRefundMethodBox');
            const retBankBox = document.getElementById('retBankFieldsBox');
            const retVoucherHint = document.getElementById('retVoucherHint');
            const retProofInput = document.getElementById('retProofInput');
            const retProofPreview = document.getElementById('retProofPreview');

            function syncReturnModalFields() {
                const reqType = (retForm.querySelector('input[name="loaiYeuCau"]:checked') || {}).value || 'hoan_tien';
                const refMethod = (retForm.querySelector('input[name="hinhThucHoan"]:checked') || {}).value || 'ngan_hang';
                const isRefund = reqType === 'hoan_tien';
                retRefundBox.classList.toggle('hidden', !isRefund);
                retBankBox.classList.toggle('hidden', !(isRefund && refMethod === 'ngan_hang'));
                retVoucherHint.classList.toggle('hidden', !(isRefund && refMethod === 'voucher'));
            }

            function openReturnModal(orderCode) {
                const ord = allOrders.find((o) => o.MaDon === orderCode);
                if (!ord) return;
                retForm.reset();
                retErrorEl.classList.add('hidden');
                retProofPreview.classList.add('hidden');
                retProofPreview.src = '';
                document.getElementById('retOrderCodeInput').value = ord.MaDon;
                document.getElementById('retModalOrderCode').textContent = '#' + ord.MaDon;
                document.getElementById('retOrderAmountPreview').textContent = money(ord.TongThanhToan);
                if (ord.TenKH) {
                    document.getElementById('retAccountHolder').value = String(ord.TenKH).toUpperCase();
                }
                syncReturnModalFields();
                retModal.classList.remove('hidden');
            }

            function closeReturnModal() {
                retModal.classList.add('hidden');
            }

            document.getElementById('closeReturnModal').addEventListener('click', closeReturnModal);
            document.getElementById('cancelReturnModal').addEventListener('click', closeReturnModal);
            retModal.addEventListener('click', function (e) {
                if (e.target === retModal) closeReturnModal();
            });
            retForm.querySelectorAll('input[name="loaiYeuCau"], input[name="hinhThucHoan"]').forEach((el) => {
                el.addEventListener('change', syncReturnModalFields);
            });
            retProofInput.addEventListener('change', function () {
                const file = this.files && this.files[0];
                if (!file) {
                    retProofPreview.classList.add('hidden');
                    retProofPreview.src = '';
                    return;
                }
                const reader = new FileReader();
                reader.onload = (ev) => {
                    retProofPreview.src = ev.target.result;
                    retProofPreview.classList.remove('hidden');
                };
                reader.readAsDataURL(file);
            });

            retForm.addEventListener('submit', async function (e) {
                e.preventDefault();
                retErrorEl.classList.add('hidden');
                const code = document.getElementById('retOrderCodeInput').value;
                const submitBtn = document.getElementById('submitReturnBtn');
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Đang gửi...';

                try {
                    const formData = new FormData(retForm);
                    const res = await fetch('/api/gio-hang/don-hang/' + encodeURIComponent(code) + '/khieu-nai', {
                        method: 'POST',
                        credentials: 'same-origin',
                        headers: { 'Accept': 'application/json' },
                        body: formData
                    });
                    const result = await res.json();
                    if (!res.ok || result.status !== 'success') {
                        throw new Error(result.message || 'Không gửi được yêu cầu khiếu nại.');
                    }
                    closeReturnModal();
                    if (window.auraToast) {
                        window.auraToast(result.message || 'Đã gửi yêu cầu thành công!', 'success');
                    }
                    await loadOrders();
                } catch (err) {
                    retErrorEl.textContent = err.message || 'Có lỗi xảy ra khi gửi yêu cầu.';
                    retErrorEl.classList.remove('hidden');
                } finally {
                    submitBtn.disabled = false;
                    submitBtn.innerHTML = '<i class="fa-solid fa-paper-plane"></i> Gửi yêu cầu cho Admin';
                }
            });

            document.getElementById('orderFilters').addEventListener('click', function (event) {
                const btn = event.target.closest('[data-filter]');
                if (!btn) return;
                activeFilter = btn.dataset.filter;
                document.querySelectorAll('.filter-chip').forEach((chip) => {
                    const active = chip === btn;
                    chip.className = active
                        ? 'filter-chip px-3.5 py-2 rounded-xl text-xs font-bold bg-slate-900 text-white'
                        : 'filter-chip px-3.5 py-2 rounded-xl text-xs font-semibold bg-slate-100 text-slate-700 hover:bg-slate-200';
                });
                render();
            });

            document.getElementById('orderSearchInput').addEventListener('input', function (e) {
                searchQuery = e.target.value || '';
                render();
            });

            document.getElementById('refreshOrders').addEventListener('click', loadOrders);

            loadOrders();
            window.setInterval(loadOrders, 60000);
        })();
        </script>
    <?php endif; ?>
</main>

<?php require $componentsDir . '/site_footer.php'; ?>
