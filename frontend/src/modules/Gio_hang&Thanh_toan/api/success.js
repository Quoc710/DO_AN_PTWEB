/**
 * Aura Fabrics - Order success page
 * Đọc mã đơn từ window.AURA_SUCCESS_ORDER_CODE (hoặc ?code=), tải chi tiết đơn
 * từ GET /api/gio-hang/don-hang/{code} và hiển thị kết quả thanh toán.
 */
(function () {
  'use strict';

  const params = new URLSearchParams(window.location.search);
  const codeFromUrl = (params.get('code') || '').toUpperCase().trim();
  const code = (window.AURA_SUCCESS_ORDER_CODE || codeFromUrl || '').toUpperCase().trim();

  const state = { order: null, pollTimer: null };

  const $ = (id) => document.getElementById(id);
  const vnd = (n) => new Intl.NumberFormat('vi-VN').format(Math.max(0, Math.round(Number(n) || 0))) + 'đ';
  const esc = (value) => String(value == null ? '' : value).replace(/[&<>"']/g, (c) => ({
    '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
  }[c]));
  const safeImg = (value) => /^(https?:\/\/|data:image\/|\/)/i.test(String(value || '').trim())
    ? String(value).trim()
    : '';

  const STATUS = {
    cho_thanh_toan: { label: 'Chờ thanh toán', cls: 'bg-amber-50 text-amber-700 border-amber-200' },
    dang_xu_ly: { label: 'Đang xử lý', cls: 'bg-blue-50 text-blue-700 border-blue-200' },
    da_may_xong: { label: 'Thợ đã may xong · Chờ kho nhận', cls: 'bg-fuchsia-50 text-fuchsia-700 border-fuchsia-200' },
    dang_dong_goi: { label: 'Đang đóng gói kiện hàng', cls: 'bg-sky-50 text-sky-700 border-sky-200' },
    da_van_chuyen: { label: 'Đã bàn giao vận chuyển', cls: 'bg-cyan-50 text-cyan-700 border-cyan-200' },
    dang_giao: { label: 'Đang giao hàng', cls: 'bg-violet-50 text-violet-700 border-violet-200' },
    cho_khach_xac_nhan: { label: 'ĐVVC đã giao · Chờ khách xác nhận', cls: 'bg-teal-50 text-teal-800 border-teal-300' },
    da_giao: { label: 'Đã giao thành công', cls: 'bg-emerald-50 text-emerald-700 border-emerald-200' },
    da_thanh_toan: { label: 'Đã thanh toán', cls: 'bg-emerald-50 text-emerald-700 border-emerald-200' },
    hoan_tat: { label: 'Hoàn tất', cls: 'bg-emerald-50 text-emerald-700 border-emerald-200' },
    da_huy: { label: 'Đã hủy', cls: 'bg-rose-50 text-rose-700 border-rose-200' }
  };

  function statusInfo(status) {
    return STATUS[status] || { label: status || 'Không xác định', cls: 'bg-slate-100 text-slate-700 border-slate-200' };
  }

  function formatDate(value) {
    if (!value) return '—';
    const date = new Date(String(value).replace(' ', 'T'));
    if (Number.isNaN(date.getTime())) return String(value);
    return date.toLocaleString('vi-VN', {
      day: '2-digit', month: '2-digit', year: 'numeric', hour: '2-digit', minute: '2-digit'
    });
  }

  function showError(message) {
    if ($('successLoading')) $('successLoading').classList.add('hidden');
    if ($('successContent')) $('successContent').classList.add('hidden');
    if ($('successError')) $('successError').classList.remove('hidden');
    if ($('successErrorText')) $('successErrorText').textContent = message;
  }

  function renderItems(items) {
    const box = $('successItems');
    if (!box) return;

    if (!Array.isArray(items) || !items.length) {
      box.innerHTML = '<div class="p-space-md text-center text-outline font-body-sm text-body-sm">Đơn hàng chưa có dòng sản phẩm.</div>';
      return;
    }

    box.innerHTML = items.map((item) => {
      const img = safeImg(item.HinhAnh);
      const isLabor = item.LoaiHang === 'cong_may';
      const meta = [item.MaVai, item.MauSac, item.KhoVai].filter(Boolean).join(' · ');
      const qty = isLabor ? (Number(item.SoLuong) || Number(item.SoMet) || 1) : (Number(item.SoMet) || 0);
      const unit = item.DonViTinh || (isLabor ? 'bộ' : 'm');
      const line = Number(item.ThanhTien) || 0;

      return `
        <div class="px-5 py-4 flex items-center gap-4">
          <div class="w-14 h-16 rounded-xl overflow-hidden bg-slate-100 flex-shrink-0 border border-slate-200">
            ${img
              ? `<img class="w-full h-full object-cover" src="${esc(img)}" alt="${esc(item.TenSP)}">`
              : `<div class="w-full h-full flex items-center justify-center text-slate-400"><i class="fa-solid ${isLabor ? 'fa-scissors' : 'fa-swatchbook'}"></i></div>`}
          </div>
          <div class="flex-1 min-w-0">
            <div class="font-bold text-slate-900 text-sm truncate">${esc(item.TenSP || 'Vải Tiệm Vải Online')}</div>
            <div class="text-xs text-slate-500 truncate mt-0.5">${esc(meta || (isLabor ? 'Dịch vụ may đo thành phẩm' : 'Vải Tiệm Vải Online'))}</div>
            ${item.DinhLuong ? `<div class="text-[11px] text-indigo-600 font-medium truncate mt-0.5">${esc(item.DinhLuong)}</div>` : ''}
          </div>
          <div class="text-right flex-shrink-0">
            <div class="text-xs font-bold text-slate-900">${qty} ${esc(unit)}</div>
            <div class="text-[11px] text-slate-500">${vnd(item.DonGia)}/${esc(unit)}</div>
            <div class="text-sm font-extrabold text-slate-900 mt-0.5">${vnd(line)}</div>
          </div>
        </div>`;
    }).join('');
  }

  function renderOrder(order, bank, qrUrl, demoConfirm) {
    state.order = order;

    if ($('successLoading')) $('successLoading').classList.add('hidden');
    if ($('successError')) $('successError').classList.add('hidden');
    if ($('successContent')) $('successContent').classList.remove('hidden');

    const status = statusInfo(order.TrangThai);
    const isTailoring = order.LoaiDon === 'dat_may';
    let statusLabel = status.label;
    if (isTailoring && order.TrangThai === 'dang_xu_ly') statusLabel = 'Thợ đang may đo';
    if (isTailoring && order.TrangThai === 'da_may_xong') statusLabel = 'Thợ đã may xong · Chờ kho Tiệm Vải Online nhận';
    if (isTailoring && order.TrangThai === 'dang_dong_goi') statusLabel = 'Kho Tiệm Vải Online đã nhận hàng · Đang đóng gói';
    if (isTailoring && order.TrangThai === 'da_van_chuyen') statusLabel = 'Đã bàn giao ĐVVC';
    if ($('successStatus')) {
      $('successStatus').textContent = statusLabel;
      $('successStatus').className = 'px-3 py-1 rounded-full text-xs font-bold border ' + status.cls;
    }

    if ($('successOrderCode')) $('successOrderCode').textContent = order.MaDon || '—';
    if ($('successCustomerName')) $('successCustomerName').textContent = order.TenKH || '—';
    if ($('successCustomerPhone')) $('successCustomerPhone').textContent = order.SDT || '—';
    if ($('successCustomerAddress')) $('successCustomerAddress').textContent = order.DiaChi || '—';
    if ($('successCreatedAt')) $('successCreatedAt').textContent = formatDate(order.NgayTao);
    if ($('successNote')) $('successNote').textContent = order.GhiChu || '—';
    if ($('successMethod')) {
      $('successMethod').textContent = String(order.PhuongThucThanhToan || '').toLowerCase() === 'cod'
        ? 'Thanh toán khi nhận hàng (COD)'
        : 'Chuyển khoản VietQR';
    }
    if ($('successShippingMethod')) {
      const shippingNames = { economy: 'Tiết kiệm', standard: 'Tiêu chuẩn', express: 'Hỏa tốc' };
      $('successShippingMethod').textContent = shippingNames[order.MaVanChuyen] || 'Tiêu chuẩn';
    }
    if ($('successEstimatedDelivery')) {
      if (order.TrangThai === 'da_giao' || order.TrangThai === 'hoan_tat') {
        $('successEstimatedDelivery').textContent = order.NgayGiaoThanhCong
          ? ('Đã giao ngày ' + formatDate(order.NgayGiaoThanhCong))
          : 'Đã giao thành công';
      } else if (order.TrangThai === 'da_huy') {
        $('successEstimatedDelivery').textContent = 'Đơn đã hủy';
      } else {
        $('successEstimatedDelivery').textContent = order.NgayGiaoDuKienText || order.NgayGiaoDuKien || '2–4 ngày làm việc';
      }
    }
    const invWrap = $('successInvoiceBadgeWrap');
    const invNoEl = $('successInvoiceNo');
    if (invWrap && invNoEl) {
      if (order.SoHoaDon) {
        invNoEl.textContent = order.SoHoaDon;
        invWrap.classList.remove('hidden');
      } else {
        invWrap.classList.add('hidden');
      }
    }

    const raw = Number(order.TongTienHang) || 0;
    const discount = Number(order.ChietKhau) || 0;
    const voucher = Number(order.Voucher) || 0;
    const shipping = Number(order.PhiVanChuyen) || 0;

    if ($('successRawTotal')) $('successRawTotal').textContent = vnd(raw);
    if ($('successWholesaleDiscount')) $('successWholesaleDiscount').textContent = '-' + vnd(discount);
    if ($('successVoucherDiscount')) $('successVoucherDiscount').textContent = '-' + vnd(voucher);
    if ($('successShipping')) $('successShipping').textContent = shipping > 0 ? vnd(shipping) : 'Miễn phí';
    if ($('successFinalTotal')) $('successFinalTotal').textContent = vnd(order.TongThanhToan);

    renderItems(order.items);

    const trackBox = $('successTrackingBox');
    const trackList = $('successTrackingList');
    const trackBadge = $('successTrackingBadge');
    const events = Array.isArray(order.trackingEvents) ? order.trackingEvents : [];
    if (trackBox && trackList) {
      if (events.length > 0 || order.MaVanDon) {
        trackBox.classList.remove('hidden');
        if (trackBadge) {
          trackBadge.textContent = (order.DonViVanChuyen || 'ĐVVC') + (order.MaVanDon ? ' · ' + order.MaVanDon : '');
        }
        trackList.innerHTML = events.map((ev, idx) => `
          <li class="relative">
            <span class="absolute -left-[22px] top-1 w-3 h-3 rounded-full ${idx === 0 ? 'bg-cyan-600 ring-4 ring-cyan-100' : 'bg-slate-300'}"></span>
            <div class="font-bold ${idx === 0 ? 'text-slate-900' : 'text-slate-600'}">${esc(ev.MoTa)}</div>
            <div class="text-[11px] text-slate-400 mt-0.5">${formatDate(ev.ThoiGian)}${ev.ViTri ? ' · ' + esc(ev.ViTri) : ''}</div>
          </li>
        `).join('') || '<li class="text-slate-400">Đang chờ ĐVVC cập nhật mốc vận chuyển...</li>';
      } else {
        trackBox.classList.add('hidden');
      }
    }

    const podBox = $('successPodBox');
    const podImgUrl = safeImg(order.AnhGiaoHang);
    if (podBox) {
      if (order.TrangThai === 'cho_khach_xac_nhan' || podImgUrl) {
        podBox.classList.remove('hidden');
        if ($('successPodImg')) $('successPodImg').src = podImgUrl || '/hinhanh/fabric-cotton-beige.jpg';
        if ($('successPodLink')) $('successPodLink').href = podImgUrl || '/hinhanh/fabric-cotton-beige.jpg';
        if ($('successPodMeta')) {
          $('successPodMeta').textContent = order.NgayShipperGiao
            ? ('Giao lúc ' + formatDate(order.NgayShipperGiao) + (order.TrangThai === 'cho_khach_xac_nhan' ? ' • Tự hoàn tất sau 3 ngày nếu không có khiếu nại' : ''))
            : 'ĐVVC đã xác nhận giao hàng.';
        }
        if ($('successPodNote')) $('successPodNote').textContent = order.GhiChuShipper || '';
      } else {
        podBox.classList.add('hidden');
      }
    }

    const paid = ['da_thanh_toan', 'da_may_xong', 'dang_dong_goi', 'da_van_chuyen', 'dang_giao', 'cho_khach_xac_nhan', 'da_giao', 'hoan_tat'].includes(order.TrangThai);
    const paymentBox = $('successPaymentBox');
    if (paymentBox) paymentBox.classList.toggle('hidden', order.TrangThai !== 'cho_thanh_toan');

    const qrWrap = $('successQrWrap');
    const qrImg = $('successQrImage');
    if (qrWrap && qrImg) {
      if (order.TrangThai === 'cho_thanh_toan' && qrUrl) {
        qrImg.src = qrUrl;
        qrWrap.classList.remove('hidden');
      } else {
        qrWrap.classList.add('hidden');
      }
    }

    const demoBtn = $('successDemoConfirmBtn');
    if (demoBtn) {
      const showDemo = order.TrangThai === 'cho_thanh_toan' && demoConfirm !== false;
      demoBtn.classList.toggle('hidden', !showDemo);
    }

    if (bank) {
      if ($('successBankName')) $('successBankName').textContent = bank.bankName || bank.bankId || '—';
      if ($('successBankAccount')) $('successBankAccount').textContent = bank.accountNo || '—';
      if ($('successBankAccountName')) $('successBankAccountName').textContent = bank.accountName || '—';
    }
    if ($('successTransferContent')) $('successTransferContent').textContent = order.MaDon || '—';

    if ($('successPaymentHint')) {
      $('successPaymentHint').textContent = order.TrangThai === 'da_huy'
        ? 'Đơn hàng đã được hủy.'
        : paid
        ? 'Đơn hàng đã được thanh toán. Tiệm Vải Online đang tiến hành chuẩn bị hàng và giao cho bạn.'
        : order.TrangThai === 'dang_xu_ly'
          ? 'Đơn hàng đang được xử lý (COD).'
          : 'Đơn hàng đang chờ thanh toán. Quét mã VietQR bên dưới hoặc bấm xác nhận thanh toán demo để hoàn tất.';
    }

    // Poll trạng thái khi đơn còn chờ thanh toán.
    if (order.TrangThai === 'cho_thanh_toan') {
      startPolling();
    } else {
      stopPolling();
    }
  }

  async function confirmDemoTransfer() {
    const btn = $('successDemoConfirmBtn');
    if (!code || !btn) return;
    btn.disabled = true;
    btn.textContent = 'Đang xác nhận...';
    try {
      const response = await fetch('/api/gio-hang/don-hang/' + encodeURIComponent(code) + '/xac-nhan', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
        credentials: 'include',
        body: '{}'
      });
      const json = await response.json();
      if (!response.ok || json.status !== 'success') {
        throw new Error(json.message || 'Không xác nhận được thanh toán.');
      }
      if (window.auraToast) window.auraToast('Đã xác nhận thanh toán thành công!', 'success');
      await loadOrder();
    } catch (error) {
      if (window.auraToast) window.auraToast(error.message || 'Lỗi xác nhận thanh toán.', 'error');
      else alert(error.message);
      btn.disabled = false;
      btn.textContent = 'Tôi đã chuyển khoản (Xác nhận Demo)';
    }
  }

  async function loadOrder() {
    if (!code) {
      showError('Không tìm thấy mã đơn hàng. Vui lòng kiểm tra lại đường dẫn hoặc quay về giỏ hàng.');
      return;
    }

    try {
      const response = await fetch('/api/gio-hang/don-hang/' + encodeURIComponent(code), {
        headers: { 'Accept': 'application/json' }
      });
      const json = await response.json();
      if (!response.ok || json.status !== 'success' || !json.data || !json.data.order) {
        throw new Error(json.message || 'Không tìm thấy đơn hàng ' + code + '.');
      }
      renderOrder(json.data.order, json.data.bank || null, json.data.qrUrl || null, json.data.demoConfirm);
    } catch (error) {
      showError(error.message || 'Không tải được thông tin đơn hàng.');
    }
  }

  function startPolling() {
    stopPolling();
    state.pollTimer = window.setInterval(loadOrder, 8000);
  }

  function stopPolling() {
    if (state.pollTimer) {
      window.clearInterval(state.pollTimer);
      state.pollTimer = null;
    }
  }

  function bind() {
    document.querySelectorAll('[data-copy]').forEach((btn) => {
      btn.addEventListener('click', () => {
        const target = document.getElementById(btn.getAttribute('data-copy'));
        if (!target) return;
        const text = target.textContent.trim();
        if (navigator.clipboard && navigator.clipboard.writeText) {
          navigator.clipboard.writeText(text).catch(() => {});
        }
        btn.textContent = 'Đã chép';
        window.setTimeout(() => { btn.textContent = 'Chép'; }, 1600);
      });
    });

    if ($('successRefreshBtn')) {
      $('successRefreshBtn').addEventListener('click', () => {
        if ($('successLoading')) $('successLoading').classList.remove('hidden');
        loadOrder();
      });
    }

    if ($('successDemoConfirmBtn')) {
      $('successDemoConfirmBtn').addEventListener('click', confirmDemoTransfer);
    }
  }

  function init() {
    bind();
    loadOrder();
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();
