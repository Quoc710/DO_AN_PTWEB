/**
 * Aura Fabrics - Checkout controller
 * - Đọc các dòng đã chọn từ localStorage['aura_checkout_cart']
 * - Tạo đơn qua POST /api/gio-hang/dat-hang
 * - Thanh toán VietQR ngân hàng: hiển thị QR, polling trạng thái, xác nhận chuyển khoản
 */
(function () {
  'use strict';

  const CART_KEY = 'aura_lookbook_cart';
  const CHECKOUT_KEY = 'aura_checkout_cart';
  const VOUCHER_KEY = 'aura_voucher';
  const DEFAULT_THRESHOLD = 15;
  const DEFAULT_DISCOUNT = 0.10;
  const WHOLESALE_SHIPPING_DISCOUNT = 0.25;
  const SUCCESS_URL = '/index.php?module=success&code=';
  const SHOP_ORIGIN = { latitude: 10.86378, longitude: 106.81046 };
  const SHIPPING = {
    economy: { label: 'Tiết kiệm', base: 12000, perKm: 800, minimum: 15000, fee: 0 },
    standard: { label: 'Tiêu chuẩn', base: 20000, perKm: 1200, minimum: 25000, fee: 0 }
  };

  const state = {
    items: [],
    orderMeta: null,
    method: 'vietqr',
    shippingMethod: 'standard',
    voucher: null,
    order: null,
    orderBank: null,
    orderQrUrl: null,
    pollTimer: null,
    countdownTimer: null,
    secondsLeft: 15 * 60,
    polling: false,
    shippingDistanceKm: null,
    addressLatitude: null,
    addressLongitude: null,
    savedDefaultAddress: '',
    addressLookupId: 0,
    pendingAddress: '',
    selectedAddressText: ''
  };

  const $ = (id) => document.getElementById(id);
  const num = (value, fallback) => {
    const n = parseFloat(String(value == null ? '' : value).replace(',', '.'));
    return Number.isFinite(n) ? n : fallback;
  };
  const round1 = (n) => Math.round(n * 10) / 10;
  const vnd = (n) => new Intl.NumberFormat('vi-VN').format(Math.max(0, Math.round(n))) + 'đ';
  const esc = (value) => String(value == null ? '' : value).replace(/[&<>"']/g, (c) => ({
    '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
  }[c]));
  const safeImg = (value) => /^(https?:\/\/|data:image\/|\/)/i.test(String(value || '').trim())
    ? String(value).trim()
    : '';
  const readJson = (key, fallback) => {
    try {
      const data = JSON.parse(localStorage.getItem(key) || 'null');
      return data == null ? fallback : data;
    } catch (e) {
      return fallback;
    }
  };

  function readVoucher() {
    const data = readJson(VOUCHER_KEY, null);
    return data && data.maCode ? data : null;
  }

  function saveVoucher(voucher) {
    try {
      if (voucher && voucher.maCode) {
        localStorage.setItem(VOUCHER_KEY, JSON.stringify(voucher));
      } else {
        localStorage.removeItem(VOUCHER_KEY);
      }
    } catch (e) {}
  }

  function voucherDiscountFor(subtotal) {
    if (!state.voucher || subtotal <= 0) return 0;
    const base = (state.voucher.matchedSubtotal != null && Number.isFinite(Number(state.voucher.matchedSubtotal)))
      ? Math.min(num(state.voucher.matchedSubtotal, subtotal), subtotal)
      : subtotal;
    if (base <= 0) return 0;
    const minOrder = num(state.voucher.donToiThieu, 0);
    if (minOrder > 0 && base + 0.01 < minOrder) return 0;
    const value = num(state.voucher.giaTri, 0);
    let raw = state.voucher.loaiGiam === '%' ? base * (value / 100) : value;
    const cap = num(state.voucher.giamToiDa, 0);
    if (state.voucher.loaiGiam === '%' && cap > 0) raw = Math.min(raw, cap);
    return Math.max(0, Math.min(Math.round(raw), Math.round(base)));
  }

  function normalize(raw, index) {
    const orderType = raw.orderType === 'dat_may' ? 'dat_may' : 'mua_vai';
    const garmentQuantity = Math.max(1, Math.floor(num(raw.garmentQuantity, 1)));
    const fabricMetersPerGarment = num(raw.fabricMetersPerGarment, 0);
    return {
      maVai: String(raw.maVai || raw.id || ('item-' + index)),
      tenSP: String(raw.tenSP || raw.name || 'Vải Tiệm Vải Online'),
      soMet: orderType === 'dat_may'
        ? Math.max(0.5, round1(num(raw.soMet, fabricMetersPerGarment * garmentQuantity)))
        : Math.max(0.5, round1(num(raw.soMet, 2.4))),
      donGia: num(raw.donGia, 0),
      img: safeImg(raw.img || raw.hinhAnh),
      dinhLuong: String(raw.dinhLuong || ''),
      mauSac: String(raw.mauSac || raw.color || ''),
      chatLieuSize: String(raw.chatLieuSize || raw.khoVai || raw.width || ''),
      sizeCode: String(raw.sizeCode || ''),
      refCode: String(raw.refCode || ''),
      wholesaleThreshold: num(raw.wholesaleThreshold, DEFAULT_THRESHOLD),
      wholesaleDiscount: num(raw.wholesaleDiscount, DEFAULT_DISCOUNT),
      loaiHang: orderType === 'dat_may' ? 'dat_may' : (raw.loaiHang === 'cong_may' ? 'cong_may' : 'vai'),
      soLuong: orderType === 'dat_may' ? garmentQuantity : num(raw.soLuong, num(raw.soMet, 1)),
      donViTinh: String(raw.donViTinh || (orderType === 'dat_may' || raw.loaiHang === 'cong_may' ? 'bộ' : 'm')),
      orderType: orderType,
      lookbookId: Number(raw.lookbookId) || 0,
      garmentQuantity: garmentQuantity,
      fabricMetersPerGarment: fabricMetersPerGarment,
      laborPrice: num(raw.laborPrice, 0)
    };
  }

  function loadItems() {
    const checkout = readJson(CHECKOUT_KEY, null);
    state.orderMeta = checkout && checkout.orderType === 'dat_may' ? {
      orderType: 'dat_may',
      tailoringItems: Array.isArray(checkout.tailoringItems) ? checkout.tailoringItems : [],
      lookbookId: Number(checkout.lookbookId) || 0,
      sizeCode: String(checkout.sizeCode || ''),
      garmentQuantity: Number(checkout.garmentQuantity) || 1
    } : null;
    let source = checkout && Array.isArray(checkout.items) ? checkout.items : null;

    if (!source) {
      const cart = readJson(CART_KEY, []);
      source = Array.isArray(cart) ? cart.filter((item) => item.checked !== false) : [];
    }

    state.items = source.map(normalize).filter((item) => item.donGia > 0);
    computeTotals();
  }

  function lineData(item) {
    if (item.orderType === 'dat_may') {
      const quantity = Math.max(1, item.garmentQuantity || item.soLuong || 1);
      const fabricMeters = item.soMet || item.fabricMetersPerGarment * quantity;
      const total = item.donGia * fabricMeters + item.laborPrice * quantity;
      return { unit: total / quantity, line: total, save: 0, wholesale: false };
    }
    const wholesale = item.loaiHang !== 'cong_may' && item.soMet >= item.wholesaleThreshold && item.wholesaleDiscount > 0;
    const unit = wholesale ? item.donGia * (1 - item.wholesaleDiscount) : item.donGia;
    return {
      unit: unit,
      line: unit * item.soMet,
      save: (item.donGia - unit) * item.soMet,
      wholesale: wholesale
    };
  }

  function computeTotals() {
    let raw = 0;
    let discount = 0;
    let meters = 0;

    state.items.forEach((item) => {
      const data = lineData(item);
      raw += data.line + data.save;
      discount += data.save;
      if (item.loaiHang !== 'cong_may') meters += item.soMet;
    });

    const subtotal = Math.max(0, raw - discount);
    const voucher = state.items.length ? voucherDiscountFor(subtotal) : 0;
    const shipping = SHIPPING[state.shippingMethod] || SHIPPING.standard;
    const isWholesaleShip = meters >= DEFAULT_THRESHOLD;
    const baseShippingFee = state.shippingDistanceKm != null ? shipping.fee : (shipping.fee || shipping.minimum);
    const effectiveShippingFee = isWholesaleShip
      ? Math.round(baseShippingFee * (1 - WHOLESALE_SHIPPING_DISCOUNT))
      : baseShippingFee;
    const finalTotal = Math.max(0, subtotal - voucher + effectiveShippingFee);

    if ($('ckRawTotal')) $('ckRawTotal').textContent = vnd(raw);
    if ($('ckSummaryRaw')) $('ckSummaryRaw').textContent = vnd(raw);
    if ($('ckWholesaleDiscount')) $('ckWholesaleDiscount').textContent = '-' + vnd(discount);
    if ($('ckVoucherDiscount')) $('ckVoucherDiscount').textContent = '-' + vnd(voucher);
    if ($('ckShippingFee')) {
      if (isWholesaleShip && baseShippingFee > 0) {
        $('ckShippingFee').innerHTML = '<span class="line-through text-outline text-xs mr-1">' + vnd(baseShippingFee) + '</span>'
          + '<span class="text-emerald-700 font-semibold">' + vnd(effectiveShippingFee) + ' (-25% sỉ)</span>';
      } else {
        $('ckShippingFee').textContent = vnd(effectiveShippingFee);
      }
    }
    if ($('ckShippingLabel')) $('ckShippingLabel').textContent = shipping.label;
    if ($('ckFinalTotal')) $('ckFinalTotal').textContent = vnd(finalTotal);
    if ($('checkoutItemCount')) $('checkoutItemCount').textContent = state.items.length;

    const badge = $('ckVoucherBadge');
    if (badge) {
      if (state.voucher) {
        badge.textContent = state.voucher.maCode + ' · -' + vnd(voucher);
        badge.className = 'text-emerald-700 text-[12px] border border-emerald-200 bg-emerald-50 px-2 py-0.5 rounded font-semibold';
      } else {
        badge.textContent = 'Chưa áp dụng';
        badge.className = 'text-slate-500 text-[12px] border border-surface-container-high bg-slate-50 px-2 py-0.5 rounded font-medium';
      }
    }

    if ($('checkoutEmpty')) $('checkoutEmpty').classList.toggle('hidden', state.items.length > 0);
    if ($('checkoutItems')) $('checkoutItems').classList.toggle('hidden', state.items.length === 0);
    if ($('btnPlaceOrder')) $('btnPlaceOrder').disabled = state.items.length === 0;

    state.totals = { raw, discount, voucher, shipping: effectiveShippingFee, meters, finalTotal };
  }

  function rowHtml(item) {
    const data = lineData(item);
    const meta = [item.mauSac, item.chatLieuSize].filter(Boolean).join(' · ');

    return `
      <div class="px-6 py-4 border-b border-surface-container flex items-center justify-between gap-3 text-[14px]">
        <div class="w-1/2 flex items-center gap-3 min-w-0">
          <div class="w-14 h-14 rounded border border-surface-container overflow-hidden flex-shrink-0 bg-surface-container">
            ${item.img
              ? `<img alt="${esc(item.tenSP)}" class="w-full h-full object-cover" src="${esc(item.img)}">`
              : `<div class="w-full h-full flex items-center justify-center text-outline"><span class="material-symbols-outlined">texture</span></div>`}
          </div>
          <div class="flex flex-col min-w-0">
            <span class="text-on-surface font-medium leading-snug line-clamp-1">${esc(item.tenSP)}</span>
            <span class="text-[12px] text-outline mt-0.5 truncate">${esc(item.maVai)}${meta ? ' · ' + esc(meta) : ''}</span>
            ${item.sizeCode ? `<span class="text-[11px] text-outline mt-0.5">Size mẫu tham khảo: ${esc(item.sizeCode)}</span>` : ''}
            ${item.dinhLuong ? `<span class="text-[11px] text-outline mt-0.5 truncate">${esc(item.dinhLuong)}</span>` : ''}
          </div>
        </div>
        <div class="w-1/6 text-center text-outline text-[13px] hidden sm:block">
          ${data.wholesale ? `<span class="line-through block text-[11px]">${vnd(item.donGia)}</span>` : ''}
          <span>${vnd(data.unit)}</span>
        </div>
        <div class="w-1/6 text-center text-on-surface font-medium whitespace-nowrap">${item.soLuong} ${esc(item.donViTinh)}</div>
        <div class="w-1/6 text-right text-on-surface font-medium whitespace-nowrap">${vnd(data.line)}</div>
      </div>`;
  }

  function renderItems() {
    if ($('checkoutItems')) {
      $('checkoutItems').innerHTML = state.items.map(rowHtml).join('');
    }
    computeTotals();
  }

  function fillCustomer() {
    const user = readJson('aura_user', null) || {};
    const demo = new URLSearchParams(window.location.search).get('demo') === '1';

    const name = user.TenKH || user.TenNV || (demo ? 'Võ Minh Quân' : '');
    const phone = user.SDT || user.SoDienThoai || (demo ? '0988242868' : '');
    const address = user.DiaChiMacDinh || user.DiaChi || (demo ? '128 Đường D3, Phường Tân Hưng, Quận 7, TP. Hồ Chí Minh' : '');
    state.savedDefaultAddress = address;
    const email = user.Email || (demo ? 'minhquan@tiemvaionline.vn' : '');

    if ($('ckName') && !$('ckName').value) $('ckName').value = name;
    if ($('ckPhone') && !$('ckPhone').value) $('ckPhone').value = phone;
    if ($('ckAddress') && !$('ckAddress').value) $('ckAddress').value = address;
    if ($('ckEmail') && !$('ckEmail').value) $('ckEmail').value = email;

    if (user.DiaChiViDo != null && user.DiaChiKinhDo != null) {
      state.addressLatitude = Number(user.DiaChiViDo);
      state.addressLongitude = Number(user.DiaChiKinhDo);
    }
    const saveAddressRow = $('saveDefaultAddressRow');
    if (saveAddressRow && !user.MaKH) saveAddressRow.classList.add('hidden');
    refreshCustomerFromAccount(user, { name, phone, address, email });
    if (address) updateShippingEstimate(address, { latitude: state.addressLatitude, longitude: state.addressLongitude });
  }

  async function refreshCustomerFromAccount(previousUser, previousValues) {
    try {
      const response = await fetch('/api/tai-khoan/me', {
        headers: { 'Accept': 'application/json' },
        credentials: 'include'
      });
      const json = await response.json();
      if (!response.ok || json.status !== 'success' || !json.data) return;
      const account = json.data;
      const saveAddressRow = $('saveDefaultAddressRow');
      if (saveAddressRow) saveAddressRow.classList.toggle('hidden', !account.MaKH);
      const currentValues = {
        name: account.TenKH || account.TenNV || '',
        phone: account.SDT || account.SoDienThoai || '',
        address: account.DiaChiMacDinh || account.DiaChi || '',
        email: account.Email || ''
      };
      const fields = [
        ['ckName', 'name'], ['ckPhone', 'phone'], ['ckAddress', 'address'], ['ckEmail', 'email']
      ];
      fields.forEach(([id, key]) => {
        const field = $(id);
        const oldValue = String(previousValues[key] || '');
        if (field && (!field.value || field.value === oldValue)) field.value = currentValues[key];
      });
      state.savedDefaultAddress = currentValues.address;
      const addressField = $('ckAddress');
      if (addressField && addressField.value.trim() === currentValues.address.trim()) {
        const coordinates = account.DiaChiViDo != null && account.DiaChiKinhDo != null
          ? { latitude: Number(account.DiaChiViDo), longitude: Number(account.DiaChiKinhDo) }
          : null;
        updateShippingEstimate(currentValues.address, coordinates);
      }
      localStorage.setItem('aura_user', JSON.stringify(account));
    } catch (error) {
      // Checkout remains usable if the profile endpoint is temporarily unavailable.
    }
  }

  function selectedMethod() {
    const radio = document.querySelector('input[name="paymentMethod"]:checked');
    return radio ? radio.value : 'vietqr';
  }

  function syncPaymentOptions() {
    const isTailoring = Boolean(state.orderMeta && state.orderMeta.orderType === 'dat_may');
    const codRadio = document.querySelector('input[name="paymentMethod"][value="cod"]');
    const vietqrRadio = document.querySelector('input[name="paymentMethod"][value="vietqr"]');
    if (isTailoring) {
      if (vietqrRadio) vietqrRadio.checked = true;
      if (codRadio) codRadio.disabled = true;
      const notice = $('tailoringPaymentNotice');
      if (notice) notice.classList.remove('hidden');
    } else if (codRadio) {
      codRadio.disabled = false;
    }

    document.querySelectorAll('.payment-option').forEach((label) => {
      const radio = label.querySelector('input[name="paymentMethod"]');
      const active = radio && radio.checked;
      const disabled = Boolean(radio && radio.disabled);
      label.classList.toggle('border-slate-900', active);
      label.classList.toggle('bg-slate-100', active);
      label.classList.toggle('border-surface-container-high', !active);
      label.classList.toggle('opacity-50', disabled);
      label.classList.toggle('cursor-not-allowed', disabled);
    });
  }

  function syncShippingOptions() {
    document.querySelectorAll('.shipping-option').forEach((label) => {
      const radio = label.querySelector('input[name="shippingMethod"]');
      const active = radio && radio.checked;
      label.classList.toggle('border-emerald-700', active);
      label.classList.toggle('bg-emerald-50/60', active);
      label.classList.toggle('border-surface-container-high', !active);
    });
  }

  function shippingFee(method, distanceKm) {
    const option = SHIPPING[method] || SHIPPING.standard;
    return Math.ceil(Math.max(option.minimum, option.base + distanceKm * option.perKm) / 1000) * 1000;
  }

  function formatEstDateRange(minDays, maxDays) {
    const pad = (n) => String(n).padStart(2, '0');
    const now = new Date();
    const d1 = new Date(now.getFullYear(), now.getMonth(), now.getDate() + minDays);
    const d2 = new Date(now.getFullYear(), now.getMonth(), now.getDate() + maxDays);
    return `${pad(d1.getDate())}/${pad(d1.getMonth() + 1)} – ${pad(d2.getDate())}/${pad(d2.getMonth() + 1)}/${d2.getFullYear()}`;
  }

  function shippingEta(method, distanceKm) {
    const isTailoring = Boolean(state.orderMeta && state.orderMeta.orderType === 'dat_may');
    const extraTailorDays = isTailoring ? 3 : 0;
    const ranges = distanceKm <= 25
      ? { economy: [2, 3], standard: [1, 2] }
      : distanceKm <= 250
        ? { economy: [3, 5], standard: [2, 3] }
        : { economy: [4, 6], standard: [3, 4] };
    const [baseMin, baseMax] = ranges[method] || ranges.standard;
    const minDays = baseMin + extraTailorDays;
    const maxDays = baseMax + extraTailorDays;
    return `Dự kiến giao: ${formatEstDateRange(minDays, maxDays)}${isTailoring ? ' (gồm 3 ngày may)' : ''}`;
  }

  function localAreaCoordinates(address) {
    const normalized = String(address || '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();
    const areas = [
      [['ha noi', 'hanoi'], 21.028, 105.835], [['da nang', 'danang'], 16.054, 108.202],
      [['hai phong', 'haiphong'], 20.845, 106.688], [['can tho', 'cantho'], 10.045, 105.746],
      [['vung tau', 'ba ria'], 10.346, 107.084], [['bien hoa', 'dong nai'], 10.957, 106.842],
      [['mong tho a'], 10.04103, 105.1547], [['mong tho b'], 9.98133, 105.20988], [['mong tho'], 9.9825, 105.14472],
      [['binh duong', 'thu dau mot'], 10.980, 106.651], [['long an', 'tan an'], 10.535, 106.413],
      [['tay ninh'], 11.311, 106.096], [['dong thap', 'cao lanh'], 10.461, 105.633],
      [['an giang', 'long xuyen'], 10.381, 105.438], [['kien giang', 'rach gia'], 9.963, 105.125],
      [['ca mau'], 9.177, 105.150], [['ben tre'], 10.243, 106.376], [['tien giang', 'my tho'], 10.360, 106.360],
      [['soc trang'], 9.603, 105.974], [['tra vinh'], 9.934, 106.345], [['vinh long'], 10.253, 105.972],
      [['bac lieu'], 9.294, 105.727], [['phu quoc'], 10.290, 103.984],
      [['da lat', 'lam dong'], 11.941, 108.438], [['nha trang', 'khanh hoa'], 12.238, 109.196],
      [['phan thiet', 'binh thuan'], 10.929, 108.102], [['quy nhon', 'binh dinh'], 13.783, 109.219],
      [['tuy hoa', 'phu yen'], 13.088, 109.296], [['quang ngai'], 15.121, 108.805],
      [['hoi an', 'quang nam'], 15.880, 108.338], [['hue', 'thua thien hue'], 16.463, 107.590],
      [['dong hoi', 'quang binh'], 17.468, 106.623], [['quang tri'], 16.750, 107.193],
      [['vinh', 'nghe an'], 18.679, 105.681], [['thanh hoa'], 19.807, 105.777],
      [['ninh binh'], 20.258, 105.979], [['nam dinh'], 20.438, 106.163],
      [['quang ninh', 'ha long'], 20.951, 107.080], [['bac ninh'], 21.186, 106.076],
      [['bac giang'], 21.273, 106.194], [['thai nguyen'], 21.594, 105.848],
      [['lao cai', 'sa pa'], 22.336, 103.844], [['lang son'], 21.853, 106.761],
      [['son la'], 21.327, 103.914], [['ha giang'], 22.823, 104.984],
      [['topaz home 2', 'tang nhon phu', 'thu duc', 'tp thu duc', 'thanh pho thu duc', 'quan 9'], 10.86378, 106.81046],
      [['quan 1', 'q1', 'district 1'], 10.776, 106.701], [['quan 3', 'q3'], 10.786, 106.684],
      [['quan 4', 'q4'], 10.757, 106.704], [['quan 5', 'q5'], 10.755, 106.667],
      [['quan 6', 'q6'], 10.746, 106.635], [['quan 7', 'q7'], 10.735, 106.721],
      [['quan 8', 'q8'], 10.724, 106.628], [['quan 10', 'q10'], 10.772, 106.667],
      [['quan 11', 'q11'], 10.763, 106.650], [['quan 12', 'q12'], 10.867, 106.654],
      [['binh thanh'], 10.810, 106.710], [['tan binh'], 10.801, 106.652],
      [['go vap'], 10.838, 106.665], [['phu nhuan'], 10.800, 106.678],
      [['tan phu'], 10.790, 106.628], [['binh tan'], 10.765, 106.603],
      [['nha be'], 10.696, 106.704], [['binh chanh'], 10.687, 106.593],
      [['hoc mon'], 10.889, 106.594], [['cu chi'], 11.040, 106.510], [['can gio'], 10.411, 106.954],
      [['ho chi minh', 'tp hcm', 'tphcm', 'sai gon'], 10.823, 106.629]
    ];
    for (const [keywords, latitude, longitude] of areas) {
      if (keywords.some((keyword) => normalized.includes(keyword))) return { latitude, longitude };
    }
    return null;
  }

  function haversineKm(a, b) {
    const rad = (degrees) => degrees * Math.PI / 180;
    const dLat = rad(b.latitude - a.latitude);
    const dLon = rad(b.longitude - a.longitude);
    const lat1 = rad(a.latitude);
    const lat2 = rad(b.latitude);
    const h = Math.sin(dLat / 2) ** 2 + Math.cos(lat1) * Math.cos(lat2) * Math.sin(dLon / 2) ** 2;
    return 6371 * 2 * Math.atan2(Math.sqrt(h), Math.sqrt(1 - h));
  }

  async function updateShippingEstimate(address, savedCoordinates) {
    const cleanAddress = String(address || '').trim();
    if (cleanAddress && state.pendingAddress === cleanAddress) return;
    const lookupId = ++state.addressLookupId;
    const status = $('shippingEstimateStatus');
    state.pendingAddress = cleanAddress;
    const expectedArea = localAreaCoordinates(cleanAddress);
    let destination = savedCoordinates && Number.isFinite(savedCoordinates.latitude) && Number.isFinite(savedCoordinates.longitude)
      ? savedCoordinates
      : null;
    // Discard saved coordinates that conflict with the province/district named in the address.
    if (destination && expectedArea && haversineKm(destination, expectedArea) > 120) destination = null;
    if (!cleanAddress) {
      state.shippingDistanceKm = null;
      state.addressLatitude = null;
      state.addressLongitude = null;
      SHIPPING.economy.fee = 0;
      SHIPPING.standard.fee = 0;
      if ($('economyShippingFee')) $('economyShippingFee').textContent = '--';
      if ($('standardShippingFee')) $('standardShippingFee').textContent = '--';
      if ($('economyShippingEta')) $('economyShippingEta').textContent = 'Thời gian dự kiến sẽ hiện sau khi nhập địa chỉ';
      if ($('standardShippingEta')) $('standardShippingEta').textContent = 'Thời gian dự kiến sẽ hiện sau khi nhập địa chỉ';
      if (status) status.textContent = 'Nhập địa chỉ nhận hàng để hệ thống ước tính quãng đường.';
      computeTotals();
      return;
    }
    if (status) status.textContent = 'Đang định vị địa chỉ và tính tuyến đường…';
    state.shippingDistanceKm = null;
    computeTotals();
    let usedRegionEstimate = false;
    try {
      if (!destination) {
        const query = cleanAddress + ', Việt Nam';
        // Do not bias geocoding toward the shop; that can mistake a distant address for a nearby namesake.
        const geocodeUrl = 'https://photon.komoot.io/api/?limit=10&lang=default&countrycode=VN&q=' + encodeURIComponent(query);
        try {
          const geocodeResponse = await fetch(geocodeUrl, { headers: { 'Accept': 'application/json' } });
          if (geocodeResponse.ok) {
            const geocode = await geocodeResponse.json();
            const candidates = (geocode.features || []).map((feature) => {
              const coords = feature.geometry && feature.geometry.coordinates;
              return coords && coords.length >= 2 ? { longitude: Number(coords[0]), latitude: Number(coords[1]) } : null;
            }).filter((point) => point && Number.isFinite(point.latitude) && Number.isFinite(point.longitude));
            if (expectedArea && candidates.length) {
              candidates.sort((a, b) => haversineKm(expectedArea, a) - haversineKm(expectedArea, b));
              const areaMatch = candidates.find((point) => haversineKm(expectedArea, point) <= 120);
              if (areaMatch) destination = areaMatch;
              else {
                destination = expectedArea;
                usedRegionEstimate = true;
              }
            } else if (candidates.length) {
              destination = candidates[0];
            }
          }
        } catch (error) {
          // Try the local region lookup if the public geocoder is unreachable.
        }
        if (!destination && expectedArea) {
          destination = expectedArea;
          usedRegionEstimate = true;
        }
      }
      if (!destination || !Number.isFinite(destination.latitude) || !Number.isFinite(destination.longitude)) {
        throw new Error('Không tìm thấy địa chỉ trên bản đồ. Hãy thêm phường/xã, quận/huyện và tỉnh/thành phố.');
      }
      if (lookupId !== state.addressLookupId) return;

      let distanceKm;
      let routeEstimated = usedRegionEstimate;
      try {
        const routeUrl = 'https://router.project-osrm.org/route/v1/driving/'
          + SHOP_ORIGIN.longitude + ',' + SHOP_ORIGIN.latitude + ';'
          + destination.longitude + ',' + destination.latitude + '?overview=false';
        const routeResponse = await fetch(routeUrl, { headers: { 'Accept': 'application/json' } });
        const route = await routeResponse.json();
        if (!routeResponse.ok || !route.routes || !route.routes[0]) throw new Error('Không tìm thấy tuyến đường.');
        distanceKm = Number(route.routes[0].distance) / 1000;
      } catch (error) {
        distanceKm = haversineKm(SHOP_ORIGIN, destination) * 1.3;
        routeEstimated = true;
      }
      if (!Number.isFinite(distanceKm) || distanceKm < 0 || distanceKm > 2000) {
        throw new Error('Quãng đường trả về không hợp lệ.');
      }
      if (lookupId !== state.addressLookupId) return;
      state.pendingAddress = '';

      distanceKm = Math.round(distanceKm * 10) / 10;
      state.shippingDistanceKm = distanceKm;
      state.addressLatitude = destination.latitude;
      state.addressLongitude = destination.longitude;
      if (cleanAddress) state.selectedAddressText = cleanAddress;
      SHIPPING.economy.fee = shippingFee('economy', distanceKm);
      SHIPPING.standard.fee = shippingFee('standard', distanceKm);
      if ($('economyShippingFee')) $('economyShippingFee').textContent = vnd(SHIPPING.economy.fee);
      if ($('standardShippingFee')) $('standardShippingFee').textContent = vnd(SHIPPING.standard.fee);
      if ($('economyShippingEta')) $('economyShippingEta').textContent = shippingEta('economy', distanceKm);
      if ($('standardShippingEta')) $('standardShippingEta').textContent = shippingEta('standard', distanceKm);
      const distanceLabel = distanceKm.toLocaleString('vi-VN') + ' km';
      if (status) status.textContent = 'Từ Topaz Home 2: ' + distanceLabel + (routeEstimated ? ' (ước tính theo khu vực)' : ' theo tuyến đường') + '. Phí làm tròn đến 1.000đ.';
      computeTotals();
    } catch (error) {
      if (lookupId !== state.addressLookupId) return;
      state.pendingAddress = '';
      state.addressLatitude = null;
      state.addressLongitude = null;
      // Fallback khoảng cách tiêu chuẩn 12km thay vì khóa cứng nút Đặt hàng
      const fallbackKm = 12;
      state.shippingDistanceKm = fallbackKm;
      SHIPPING.economy.fee = shippingFee('economy', fallbackKm);
      SHIPPING.standard.fee = shippingFee('standard', fallbackKm);
      if ($('economyShippingFee')) $('economyShippingFee').textContent = vnd(SHIPPING.economy.fee);
      if ($('standardShippingFee')) $('standardShippingFee').textContent = vnd(SHIPPING.standard.fee);
      if ($('economyShippingEta')) $('economyShippingEta').textContent = shippingEta('economy', fallbackKm);
      if ($('standardShippingEta')) $('standardShippingEta').textContent = shippingEta('standard', fallbackKm);
      if (status) status.textContent = 'Áp dụng mức phí vận chuyển tiêu chuẩn ước tính (12 km). Giảm 25% phí vận chuyển cho đơn từ 15m vải.';
      computeTotals();
    }
  }

  function toast(message, type) {
    let el = document.getElementById('checkoutToast');
    if (!el) {
      el = document.createElement('div');
      el.id = 'checkoutToast';
      el.className = 'fixed bottom-5 right-5 z-[80] max-w-sm px-4 py-3 rounded-xl shadow-xl text-white text-xs font-bold';
      document.body.appendChild(el);
    }
    el.textContent = message;
    el.style.background = type === 'error' ? '#ba1a1a' : '#0f172a';
    el.style.display = 'block';
    window.clearTimeout(el._timer);
    el._timer = window.setTimeout(() => { el.style.display = 'none'; }, 4000);
  }

  let voucherCache = [];
  let vouchersLoaded = false;

  function setVoucherMessage(text, type) {
    const el = $('voucherMessage');
    if (!el) return;
    if (!text) {
      el.classList.add('hidden');
      el.textContent = '';
      return;
    }
    el.textContent = text;
    el.className = 'mt-2 text-[12px] font-medium ' + (
      type === 'success' ? 'text-emerald-700' : type === 'error' ? 'text-rose-600' : 'text-slate-500'
    );
  }

  function buildVoucherItemsPayload() {
    return (state.items || []).map((item) => {
      const m = lineData(item);
      return {
        maVai: item.maVai,
        tenSP: item.tenSP,
        soMet: item.soMet,
        donGia: item.donGia,
        loaiHang: item.loaiHang || 'vai',
        thanhTien: Math.round(m.line),
      };
    });
  }

  function renderVoucherCard(v) {
    const eligible = v.eligible !== false;
    const active = eligible && state.voucher && String(state.voucher.maCode || '').toUpperCase() === String(v.maCode || '').toUpperCase();
    const valueLabel = v.loaiGiam === '%'
      ? 'Giảm ' + v.giaTri + '%'
      : 'Giảm ' + vnd(v.giaTri);
    const expiry = v.hanSuDung ? 'HSD ' + v.hanSuDung : 'Không giới hạn';
    const rules = [];
    if (v.apDungSanPham) rules.push('Chỉ SP: ' + v.apDungSanPham);
    else rules.push('Toàn shop');
    if (num(v.donToiThieu, 0) > 0) rules.push('Đơn từ ' + vnd(v.donToiThieu));
    if (v.loaiGiam === '%' && num(v.giamToiDa, 0) > 0) rules.push('Tối đa ' + vnd(v.giamToiDa));
    if (num(v.gioiHanMoiKhach, 0) > 0) rules.push(num(v.gioiHanMoiKhach, 1) + ' lần/khách');
    if (v.apDungLoaiDon === 'mua_vai') rules.push('Chỉ Mua vải');
    else if (v.apDungLoaiDon === 'dat_may') rules.push('Chỉ Đặt may');

    if (eligible) {
      const saveText = num(v.estimatedDiscount, 0) > 0 ? ('Tiết kiệm ' + vnd(v.estimatedDiscount)) : valueLabel;
      return `
        <div class="flex items-center justify-between gap-3 p-3 rounded-xl border-2 transition-all ${active ? 'border-emerald-500 bg-emerald-50/70 shadow-sm' : 'border-indigo-200/80 bg-white hover:border-indigo-400'}">
          <div class="min-w-0 flex-1">
            <div class="flex flex-wrap items-center gap-2">
              <span class="px-2 py-0.5 rounded-md ${active ? 'bg-emerald-600' : 'bg-indigo-600'} text-white font-label-sm text-[10px] tracking-wider uppercase font-extrabold">${esc(v.maCode)}</span>
              <span class="font-bold text-xs text-slate-900 truncate">${esc(v.tenChuongTrinh || valueLabel)}</span>
              <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-extrabold">${esc(saveText)}</span>
            </div>
            <p class="font-body-sm text-[11px] text-slate-500 mt-1 truncate">${esc(valueLabel)} · ${esc(expiry)}</p>
            <div class="flex flex-wrap gap-1 mt-1.5">${rules.map((r) => `<span class="px-1.5 py-0.5 rounded bg-indigo-50 text-indigo-700 text-[10px] font-semibold">${esc(r)}</span>`).join('')}</div>
          </div>
          <button type="button" data-voucher-code="${esc(v.maCode)}"
                  class="shrink-0 px-3 py-2 rounded-lg text-[11px] font-extrabold transition ${active ? 'bg-emerald-600 text-white shadow-xs' : 'bg-slate-900 hover:bg-indigo-600 text-white'}">
            ${active ? '✓ Đang dùng' : 'Áp dụng'}
          </button>
        </div>`;
    }

    // Voucher KHÔNG dùng được: làm mờ xám, khóa nút, hiện rõ lý do chuẩn Shopee
    return `
      <div class="flex items-start justify-between gap-3 p-3 rounded-xl border border-dashed border-slate-300 bg-slate-100/80 opacity-70 select-none">
        <div class="min-w-0 flex-1">
          <div class="flex flex-wrap items-center gap-2">
            <span class="px-2 py-0.5 rounded-md bg-slate-400 text-white font-label-sm text-[10px] tracking-wider uppercase font-bold">${esc(v.maCode)}</span>
            <span class="font-semibold text-xs text-slate-600 truncate">${esc(v.tenChuongTrinh || valueLabel)}</span>
          </div>
          <p class="font-body-sm text-[11px] text-slate-400 mt-0.5 truncate">${esc(valueLabel)} · ${esc(expiry)}</p>
          <div class="flex flex-wrap gap-1 mt-1">${rules.map((r) => `<span class="px-1.5 py-0.5 rounded bg-slate-200/80 text-slate-500 text-[10px] font-medium">${esc(r)}</span>`).join('')}</div>
          ${v.reason ? `<div class="mt-1.5 inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-amber-50 border border-amber-200 text-amber-800 text-[10px] font-semibold"><span class="material-symbols-outlined text-[13px]">info</span><span>${esc(v.reason)}</span></div>` : ''}
        </div>
        <button type="button" disabled
                class="shrink-0 px-2.5 py-1.5 rounded-lg text-[10px] font-bold bg-slate-200 text-slate-500 cursor-not-allowed flex items-center gap-1">
          <span class="material-symbols-outlined text-[13px]">lock</span>
          <span>Chưa đủ ĐK</span>
        </button>
      </div>`;
  }

  function renderVoucherList(vouchers) {
    const listEl = $('voucherList');
    if (!listEl) return;
    voucherCache = Array.isArray(vouchers) ? vouchers : [];

    if (!voucherCache.length) {
      listEl.innerHTML = '<p class="font-body-sm text-[12px] text-outline">Hiện chưa có voucher nào đang hiệu lực. Hãy quay lại sau nhé.</p>';
      return;
    }

    const usable = voucherCache.filter((v) => v.eligible !== false);
    const locked = voucherCache.filter((v) => v.eligible === false);
    const sections = [];

    if (usable.length) {
      sections.push(`
        <div class="space-y-2">
          <div class="flex items-center justify-between text-[11px] font-extrabold uppercase tracking-wider text-emerald-700">
            <span>Voucher có thể dùng cho đơn này (${usable.length})</span>
            <span class="text-[10px] font-semibold text-slate-400 normal-case">Sắp xếp giảm nhiều nhất</span>
          </div>
          ${usable.map(renderVoucherCard).join('')}
        </div>`);
    } else {
      sections.push('<p class="px-3 py-2 rounded-lg bg-slate-50 border border-slate-200 text-[11px] text-slate-500">Chưa có voucher nào khớp điều kiện của các sản phẩm trong đơn này.</p>');
    }

    if (locked.length) {
      sections.push(`
        <div class="space-y-2 pt-2 border-t border-slate-100">
          <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">
            Voucher chưa áp dụng được (${locked.length})
          </div>
          ${locked.map(renderVoucherCard).join('')}
        </div>`);
    }

    listEl.innerHTML = sections.join('');
  }

  function refreshVoucherUI() {
    const badge = $('voucherAppliedBadge');
    if (badge) {
      if (state.voucher) {
        badge.textContent = 'Đang dùng: ' + state.voucher.maCode;
        badge.classList.remove('hidden');
      } else {
        badge.classList.add('hidden');
        badge.textContent = '';
      }
    }

    const removeBtn = $('btnRemoveVoucher');
    if (removeBtn) removeBtn.classList.toggle('hidden', !state.voucher);

    const input = $('voucherInput');
    if (input && state.voucher && document.activeElement !== input) {
      input.value = state.voucher.maCode;
    }

    if (vouchersLoaded) {
      renderVoucherList(voucherCache);
    }
  }

  function loadVouchers() {
    if (!$('voucherList')) return;

    let payload;
    try {
      const subtotal = state.totals ? Math.max(0, state.totals.raw - state.totals.discount) : 0;
      const orderType = (state.orderMeta && state.orderMeta.orderType === 'dat_may') ? 'dat_may' : 'mua_vai';
      const sdt = $('ckPhone') ? $('ckPhone').value.trim() : '';
      payload = {
        items: buildVoucherItemsPayload(),
        subtotal: subtotal,
        orderType: orderType,
        sdt: sdt,
      };
    } catch (e) {
      vouchersLoaded = true;
      renderVoucherList([]);
      return;
    }

    fetch('/api/gio-hang/voucher/goi-y', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
      credentials: 'include',
      body: JSON.stringify(payload)
    })
      .then((response) => response.json())
      .then((json) => {
        vouchersLoaded = true;
        const vouchers = json && json.status === 'success' && json.data ? (json.data.vouchers || []) : [];
        renderVoucherList(vouchers);
      })
      .catch(() => {
        vouchersLoaded = true;
        renderVoucherList([]);
      });
  }

  async function applyVoucher(code, silent) {
    code = String(code || '').trim().toUpperCase();
    if (!code) {
      if (!silent) setVoucherMessage('Vui lòng nhập mã voucher.', 'error');
      return;
    }

    const subtotal = state.totals ? Math.max(0, state.totals.raw - state.totals.discount) : 0;
    if (subtotal <= 0) {
      if (!silent) setVoucherMessage('Chưa có sản phẩm để áp dụng voucher.', 'error');
      return;
    }

    try {
      const headers = { 'Content-Type': 'application/json', 'Accept': 'application/json' };
      const orderType = (state.orderMeta && state.orderMeta.orderType === 'dat_may') ? 'dat_may' : 'mua_vai';
      const sdt = $('ckPhone') ? $('ckPhone').value.trim() : '';
      const response = await fetch('/api/gio-hang/voucher/kiem-tra', {
        method: 'POST',
        headers: headers,
        credentials: 'include',
        body: JSON.stringify({
          code: code,
          subtotal: subtotal,
          orderType: orderType,
          sdt: sdt,
          items: buildVoucherItemsPayload(),
        })
      });
      const json = await response.json();
      if (!response.ok || json.status !== 'success' || !json.data) {
        throw new Error(json.message || 'Mã voucher không hợp lệ.');
      }

      state.voucher = json.data.voucher;
      saveVoucher(state.voucher);
      if (!silent) {
        setVoucherMessage('Đã áp dụng ' + state.voucher.maCode + ' · giảm ' + vnd(voucherDiscountFor(subtotal)) + '.', 'success');
      } else {
        setVoucherMessage('', 'info');
      }
      refreshVoucherUI();
      computeTotals();
    } catch (error) {
      state.voucher = null;
      saveVoucher(null);
      if (!silent) setVoucherMessage(error.message || 'Mã voucher không hợp lệ.', 'error');
      refreshVoucherUI();
      computeTotals();
    }
  }

  function clearVoucher() {
    state.voucher = null;
    saveVoucher(null);
    const input = $('voucherInput');
    if (input) input.value = '';
    setVoucherMessage('Đã bỏ áp dụng voucher.', 'info');
    refreshVoucherUI();
    computeTotals();
  }

  function setBusy(busy, label) {
    const btn = $('btnPlaceOrder');
    const labelEl = $('btnPlaceOrderLabel');
    if (btn) btn.disabled = busy || state.items.length === 0;
    const defaultLabel = (state.order && state.order.TrangThai === 'cho_thanh_toan')
      ? ('MỞ LẠI MÃ QR THANH TOÁN (#' + state.order.MaDon + ')')
      : 'ĐẶT HÀNG';
    if (labelEl) labelEl.textContent = busy ? (label || 'ĐANG XỬ LÝ...') : defaultLabel;
  }

  function makeIdempotencyKey() {
    if (window.crypto && typeof window.crypto.randomUUID === 'function') {
      return 'ord-' + window.crypto.randomUUID();
    }
    return 'ord-' + Date.now() + '-' + Math.random().toString(36).slice(2, 12);
  }

  function showConflictAlert(message) {
    const btn = $('btnPlaceOrder');
    let box = $('checkoutConflictAlert');
    if (!message) {
      if (box) box.remove();
      return;
    }
    if (!box && btn && btn.parentNode) {
      box = document.createElement('div');
      box.id = 'checkoutConflictAlert';
      box.className = 'mb-3 rounded-xl border border-rose-300 bg-rose-50 px-3.5 py-3 text-xs font-semibold text-rose-800 flex items-start gap-2';
      btn.parentNode.insertBefore(box, btn);
    }
    if (box) {
      box.innerHTML = '<span class="material-symbols-outlined text-[18px] text-rose-600 shrink-0">warning</span>'
        + '<div class="leading-relaxed"><strong>Không thể hoàn tất đơn hàng:</strong> ' + esc(message) + '</div>';
    }
  }

  async function placeOrder() {
    if (state.submitting) return;
    showConflictAlert('');

    // Nếu trong phiên này vừa tạo đơn VietQR đang chờ thanh toán -> mở lại đúng mã QR đó (không tạo đơn trùng tự khóa kho của chính mình!)
    if (state.order && state.order.TrangThai === 'cho_thanh_toan' && selectedMethod() === 'vietqr' && state.orderQrUrl) {
      showPayment(state.order, state.orderBank || {}, state.orderQrUrl);
      if (!state.polling) startPolling();
      return;
    }

    const customer = {
      tenKH: ($('ckName') || {}).value || '',
      sdt: ($('ckPhone') || {}).value || '',
      diaChi: ($('ckAddress') || {}).value || '',
      email: ($('ckEmail') || {}).value || '',
      ghiChu: ($('ckNote') || {}).value || ''
    };

    if (customer.tenKH.trim().length < 2) return toast('Vui lòng nhập họ tên người nhận.', 'error');
    if (!/^[0-9+().\-\s]{8,20}$/.test(customer.sdt.trim())) return toast('Số điện thoại chưa hợp lệ.', 'error');
    if (customer.diaChi.trim().length < 8) return toast('Vui lòng nhập địa chỉ nhận hàng chi tiết.', 'error');
    if (!state.items.length) return toast('Chưa có sản phẩm nào để đặt hàng.', 'error');
    if (state.shippingDistanceKm == null) {
      state.shippingDistanceKm = 12;
      SHIPPING.economy.fee = shippingFee('economy', 12);
      SHIPPING.standard.fee = shippingFee('standard', 12);
      computeTotals();
    }

    state.method = selectedMethod();
    if (state.orderMeta && state.method !== 'vietqr') {
      return toast('Đơn may cần thanh toán VietQR trước khi thợ bắt đầu may.', 'error');
    }
    state.submitting = true;
    if (!state.idempotencyKey) {
      state.idempotencyKey = makeIdempotencyKey();
    }
    setBusy(true, state.method === 'cod' ? 'ĐANG TẠO ĐƠN...' : 'ĐANG TẠO MÃ QR...');

    try {
      const headers = {
        'Content-Type': 'application/json',
        'Accept': 'application/json',
        'Idempotency-Key': state.idempotencyKey
      };
      const response = await fetch('/api/gio-hang/dat-hang', {
        method: 'POST',
        headers: headers,
        credentials: 'include',
        body: JSON.stringify({
          idempotencyKey: state.idempotencyKey,
          customer: customer,
          method: state.method,
          shippingMethod: state.shippingMethod,
          shippingDistanceKm: state.shippingDistanceKm,
          addressLatitude: state.addressLatitude,
          addressLongitude: state.addressLongitude,
          saveDefaultAddress: Boolean($('saveDefaultAddress') && $('saveDefaultAddress').checked),
          voucherCode: state.voucher ? state.voucher.maCode : '',
          orderType: state.orderMeta ? state.orderMeta.orderType : 'mua_vai',
          lookbookId: state.orderMeta ? state.orderMeta.lookbookId : 0,
          sizeCode: state.orderMeta ? state.orderMeta.sizeCode : '',
          garmentQuantity: state.orderMeta ? state.orderMeta.garmentQuantity : 1,
          tailoringItems: state.orderMeta ? state.orderMeta.tailoringItems : [],
          items: state.items.map((item) => ({
            maVai: item.maVai,
            tenSP: item.tenSP,
            soMet: item.soMet,
            donGia: item.donGia,
            img: item.img,
            dinhLuong: item.dinhLuong,
            mauSac: item.mauSac,
            chatLieuSize: item.chatLieuSize,
            sizeCode: item.sizeCode,
            refCode: item.refCode,
            wholesaleThreshold: item.wholesaleThreshold,
            wholesaleDiscount: item.wholesaleDiscount,
            loaiHang: item.loaiHang,
            soLuong: item.soLuong,
            donViTinh: item.donViTinh,
            orderType: item.orderType,
            lookbookId: item.lookbookId,
            garmentQuantity: item.garmentQuantity,
            fabricMetersPerGarment: item.fabricMetersPerGarment,
            laborPrice: item.laborPrice
          }))
        })
      });
      const json = await response.json();
      if (!response.ok || json.status !== 'success' || !json.data) {
        const err = new Error(json.message || 'Không tạo được đơn hàng.');
        err.httpStatus = response.status;
        throw err;
      }

      state.idempotencyKey = '';
      const data = json.data;
      state.order = data.order;
      state.orderBank = data.bank || {};
      state.orderQrUrl = data.qrUrl || '';

      if (state.method === 'cod') {
        finishAndRedirect(state.order);
        return;
      }

      showPayment(data.order, data.bank, data.qrUrl);
      startPolling();
    } catch (error) {
      state.idempotencyKey = '';
      const msg = error.message || 'Có lỗi khi tạo đơn hàng.';
      if (error.httpStatus === 409) {
        showConflictAlert(msg);
      }
      toast(msg, 'error');
      setBusy(false);
    } finally {
      state.submitting = false;
    }
  }

  function showPayment(order, bank, qrUrl) {
    if ($('qrImage')) {
      $('qrImage').src = qrUrl || '';
      $('qrImage').alt = 'VietQR ' + order.MaDon;
    }
    if ($('qrAmount')) $('qrAmount').textContent = vnd(order.TongThanhToan);
    if ($('bankName')) $('bankName').textContent = bank.bankName || bank.bankId || 'Vietcombank';
    if ($('bankAccount')) $('bankAccount').textContent = bank.accountNo || '';
    if ($('bankAccountName')) $('bankAccountName').textContent = bank.accountName || '';
    if ($('transferContent')) $('transferContent').textContent = order.MaDon;
    if ($('paymentOrderCode')) $('paymentOrderCode').textContent = '#' + order.MaDon;

    const panel = $('paymentPanel');
    if (panel) {
      panel.classList.remove('hidden');
      panel.classList.add('flex');
    }
    document.body.style.overflow = 'hidden';
    startCountdown();
  }

  function closePayment() {
    const panel = $('paymentPanel');
    if (panel) {
      panel.classList.add('hidden');
      panel.classList.remove('flex');
    }
    document.body.style.overflow = '';
    setBusy(false);
  }

  function startCountdown() {
    state.secondsLeft = 15 * 60;
    window.clearInterval(state.countdownTimer);
    updateCountdown();
    state.countdownTimer = window.setInterval(() => {
      state.secondsLeft -= 1;
      updateCountdown();
      if (state.secondsLeft <= 0) {
        window.clearInterval(state.countdownTimer);
        if (state.polling) {
          state.polling = false;
          window.clearInterval(state.pollTimer);
        }
        state.order = null;
        state.orderBank = null;
        state.orderQrUrl = null;
        setPaymentStatus('Đơn hàng đã hết hạn giữ chỗ 15 phút và tự động hoàn lại tồn kho. Bạn có thể đóng và đặt lại đơn mới.', 'warning');
        setBusy(false);
      }
    }, 1000);
  }

  function updateCountdown() {
    const el = $('qrCountdown');
    if (!el) return;
    const seconds = Math.max(0, state.secondsLeft);
    const mm = String(Math.floor(seconds / 60)).padStart(2, '0');
    const ss = String(seconds % 60).padStart(2, '0');
    el.textContent = mm + ':' + ss;
  }

  function setPaymentStatus(message, type) {
    const el = $('paymentStatus');
    if (!el) return;
    el.className = 'rounded-xl text-[12px] px-3 py-2.5 flex items-start gap-2 ' + (
      type === 'success'
        ? 'bg-emerald-50 border border-emerald-200 text-emerald-800'
        : type === 'warning'
          ? 'bg-amber-50 border border-amber-200 text-amber-800'
          : 'bg-slate-50 border border-slate-200 text-slate-700'
    );
    el.innerHTML = '<span class="material-symbols-outlined text-[18px]">'
      + (type === 'success' ? 'check_circle' : type === 'warning' ? 'error' : 'sync')
      + '</span><span>' + esc(message) + '</span>';
  }

  function startPolling() {
    if (!state.order) return;
    state.polling = true;
    window.clearInterval(state.pollTimer);
    state.pollTimer = window.setInterval(checkOrderStatus, 5000);
    checkOrderStatus();
  }

  async function checkOrderStatus() {
    if (!state.order || !state.polling) return;
    try {
      const response = await fetch('/api/gio-hang/don-hang/' + encodeURIComponent(state.order.MaDon), {
        headers: { 'Accept': 'application/json' }
      });
      const json = await response.json();
      if (!response.ok || json.status !== 'success' || !json.data) return;

      const order = json.data.order;
      if (['da_thanh_toan', 'dang_giao', 'da_giao', 'hoan_tat'].includes(order.TrangThai)) {
        state.polling = false;
        window.clearInterval(state.pollTimer);
        window.clearInterval(state.countdownTimer);
        state.order = order;
        setPaymentStatus('Đã nhận được thanh toán cho đơn #' + order.MaDon + '. Đang chuyển sang trang kết quả...', 'success');
        if ($('btnGoSuccess')) $('btnGoSuccess').classList.remove('hidden');
        if ($('btnConfirmTransfer')) $('btnConfirmTransfer').classList.add('hidden');
        window.setTimeout(() => finishAndRedirect(order), 900);
      } else if (order.TrangThai === 'da_huy') {
        state.polling = false;
        window.clearInterval(state.pollTimer);
        setPaymentStatus('Đơn hàng đã bị hủy. Vui lòng liên hệ hotline 0988.242.868.', 'warning');
      }
    } catch (e) {
      // Bỏ qua lỗi mạng tạm thời, lần poll sau sẽ thử lại.
    }
  }

  async function cancelUnpaidOrderNow() {
    if (!state.order || !state.order.MaDon) {
      closePayment();
      return;
    }
    const code = state.order.MaDon;
    if (!window.confirm('Hủy đơn #' + code + ' và nhả lại tồn kho vải ngay lập tức?')) return;
    const btn = $('btnCancelUnpaidOrder');
    if (btn) {
      btn.disabled = true;
      btn.textContent = 'Đang hủy...';
    }
    try {
      const sdt = ($('ckPhone') || {}).value || '';
      const response = await fetch('/api/gio-hang/don-hang/' + encodeURIComponent(code) + '/huy-cho-thanh-toan', {
        method: 'POST',
        credentials: 'include',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
        body: JSON.stringify({
          sdt: sdt,
          lyDoHuy: 'Khách hủy đơn chưa thanh toán tại bước VietQR'
        })
      });
      const json = await response.json();
      if (!response.ok || json.status !== 'success') {
        throw new Error(json.message || 'Không hủy được đơn chờ thanh toán.');
      }
      state.polling = false;
      window.clearInterval(state.pollTimer);
      window.clearInterval(state.countdownTimer);
      state.order = null;
      state.orderBank = null;
      state.orderQrUrl = null;
      closePayment();
      toast('Đã hủy đơn #' + code + ' và hoàn lại tồn kho ngay lập tức!', 'success');
      loadVouchers();
    } catch (error) {
      toast(error.message || 'Không hủy được đơn.', 'error');
    } finally {
      if (btn) {
        btn.disabled = false;
        btn.textContent = 'Hủy đơn & Nhả kho';
      }
    }
  }

  async function confirmTransfer() {
    if (!state.order) return;
    const btn = $('btnConfirmTransfer');
    if (btn) {
      btn.disabled = true;
      btn.textContent = 'ĐANG XÁC NHẬN...';
    }
    try {
      const response = await fetch('/api/gio-hang/don-hang/' + encodeURIComponent(state.order.MaDon) + '/xac-nhan', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
        body: JSON.stringify({ key: '' })
      });
      const json = await response.json();
      if (!response.ok || json.status !== 'success') {
        throw new Error(json.message || 'Chưa xác nhận được chuyển khoản.');
      }
      state.order = json.data.order;
      state.polling = false;
      window.clearInterval(state.pollTimer);
      window.clearInterval(state.countdownTimer);
      setPaymentStatus('Đã ghi nhận thanh toán cho đơn #' + state.order.MaDon + '.', 'success');
      if ($('btnGoSuccess')) $('btnGoSuccess').classList.remove('hidden');
      if (btn) btn.classList.add('hidden');
      window.setTimeout(() => finishAndRedirect(state.order), 900);
    } catch (error) {
      toast(error.message || 'Không xác nhận được chuyển khoản.', 'error');
      if (btn) {
        btn.disabled = false;
        btn.textContent = 'Tôi đã chuyển khoản';
      }
    }
  }

  function removePurchasedFromCart() {
    const cart = readJson(CART_KEY, []);
    if (!Array.isArray(cart) || !cart.length) return;

    const purchased = state.items.map((item) => ({
      maVai: String(item.maVai || ''),
      soMet: Number(item.soMet)
    }));

    const remaining = cart.filter((item) => !purchased.some((bought) =>
      String(item.maVai || '') === bought.maVai &&
      Math.abs(Number(item.soMet || 0) - bought.soMet) < 0.001
    ));

    try {
      localStorage.setItem(CART_KEY, JSON.stringify(remaining));
      localStorage.removeItem(CHECKOUT_KEY);
      localStorage.removeItem(VOUCHER_KEY);
    } catch (e) {}
  }

  function finishAndRedirect(order) {
    removePurchasedFromCart();
    window.location.href = SUCCESS_URL + encodeURIComponent(order.MaDon);
  }

  function bind() {
    const addressField = $('ckAddress');
    if (addressField) {
      addressField.addEventListener('focus', () => {
        if (state.addressSuggestions.length && $('ckAddressSuggestions')) {
          $('ckAddressSuggestions').classList.remove('hidden');
        }
      });
      addressField.addEventListener('input', () => {
        state.addressLookupId += 1;
        state.pendingAddress = '';
        state.selectedAddressText = '';
        state.addressLatitude = null;
        state.addressLongitude = null;
        state.shippingDistanceKm = null;
        SHIPPING.economy.fee = 0;
        SHIPPING.standard.fee = 0;
        if ($('economyShippingFee')) $('economyShippingFee').textContent = '--';
        if ($('standardShippingFee')) $('standardShippingFee').textContent = '--';
        if ($('shippingEstimateStatus')) $('shippingEstimateStatus').textContent = 'Địa chỉ đã thay đổi; bấm ra ngoài ô để tính lại phí giao hàng.';
        computeTotals();
      });
      addressField.addEventListener('blur', () => {
        const address = addressField.value.trim();
        const useSaved = address === String(state.savedDefaultAddress || '').trim()
          || address === String(state.selectedAddressText || '').trim();
        const coordinates = useSaved && state.addressLatitude != null && state.addressLongitude != null
          ? { latitude: state.addressLatitude, longitude: state.addressLongitude }
          : null;
        if (coordinates && state.shippingDistanceKm != null) return;
        updateShippingEstimate(address, coordinates);
      });
    }
    document.querySelectorAll('input[name="shippingMethod"]').forEach((radio) => {
      radio.addEventListener('change', () => {
        state.shippingMethod = radio.value;
        syncShippingOptions();
        computeTotals();
      });
    });

    if ($('btnApplyVoucher')) {
      $('btnApplyVoucher').addEventListener('click', () => {
        applyVoucher($('voucherInput') ? $('voucherInput').value : '');
      });
    }

    if ($('voucherInput')) {
      $('voucherInput').addEventListener('keydown', (event) => {
        if (event.key === 'Enter') {
          event.preventDefault();
          applyVoucher(event.target.value);
        }
      });
    }

    if ($('voucherList')) {
      $('voucherList').addEventListener('click', (event) => {
        const btn = event.target.closest('[data-voucher-code]');
        if (!btn) return;
        const code = btn.getAttribute('data-voucher-code') || '';
        if (state.voucher && String(state.voucher.maCode || '').toUpperCase() === code.toUpperCase()) {
          clearVoucher();
        } else {
          applyVoucher(code);
        }
      });
    }

    if ($('ckPhone')) {
      $('ckPhone').addEventListener('blur', () => {
        loadVouchers();
      });
    }

    if ($('btnRemoveVoucher')) {
      $('btnRemoveVoucher').addEventListener('click', clearVoucher);
    }

    document.querySelectorAll('input[name="paymentMethod"]').forEach((radio) => {
      radio.addEventListener('change', () => {
        state.method = selectedMethod();
        syncPaymentOptions();
      });
    });

    if ($('btnPlaceOrder')) $('btnPlaceOrder').addEventListener('click', placeOrder);
    if ($('btnConfirmTransfer')) $('btnConfirmTransfer').addEventListener('click', confirmTransfer);
    if ($('btnCancelUnpaidOrder')) $('btnCancelUnpaidOrder').addEventListener('click', cancelUnpaidOrderNow);
    if ($('btnGoSuccess')) {
      $('btnGoSuccess').addEventListener('click', () => {
        if (state.order) finishAndRedirect(state.order);
      });
    }
    [$('btnClosePayment'), $('btnClosePayment2')].forEach((btn) => {
      if (btn) btn.addEventListener('click', closePayment);
    });

    document.querySelectorAll('[data-copy]').forEach((btn) => {
      btn.addEventListener('click', () => {
        const target = document.getElementById(btn.getAttribute('data-copy'));
        if (!target) return;
        const text = target.textContent.trim();
        if (navigator.clipboard && navigator.clipboard.writeText) {
          navigator.clipboard.writeText(text).then(() => toast('Đã sao chép: ' + text));
        } else {
          toast(text);
        }
      });
    });
  }

  function init() {
    state.voucher = readVoucher();
    const selectedShipping = document.querySelector('input[name="shippingMethod"]:checked');
    state.shippingMethod = selectedShipping && SHIPPING[selectedShipping.value] ? selectedShipping.value : 'standard';
    loadItems();
    renderItems();
    if ($('economyShippingEta')) $('economyShippingEta').textContent = shippingEta('economy', 12);
    if ($('standardShippingEta')) $('standardShippingEta').textContent = shippingEta('standard', 12);
    fillCustomer();
    syncPaymentOptions();
    syncShippingOptions();
    bind();
    loadVouchers();
    refreshVoucherUI();
    if (state.voucher) applyVoucher(state.voucher.maCode, true);
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();
