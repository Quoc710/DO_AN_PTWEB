/**
 * Aura Admin Portal - Module 4 Interactive Scripts
 * Vị trí: frontend/public/assets/js/script.js
 * Bao gồm:
 * 1. Đồng hồ thời gian thực (#live-clock)
 * 2. Điều hướng Sidebar cố định (Active Pill chuyển theo mục được chọn & chỉ cuộn khung phải #main-workspace)
 * 3. Đổ dữ liệu Form CRUD Mẫu Vải khi bấm nút "Chỉnh sửa"
 * 4. Hiệu ứng kết xuất & tải file CSV/Excel chuẩn Odoo (#btn-export-odoo)
 */

function getRouterUrl() {
  return window.AURA_ROUTER_URL || 'index.php';
}

// 1. Đồng hồ thời gian thực (#live-clock)
function updateLiveClock() {
  const clockElement = document.getElementById('live-clock');
  if (clockElement) {
    const now = new Date();
    const hours = String(now.getHours()).padStart(2, '0');
    const minutes = String(now.getMinutes()).padStart(2, '0');
    const seconds = String(now.getSeconds()).padStart(2, '0');
    clockElement.textContent = `${hours}:${minutes}:${seconds}`;
  }
}

setInterval(updateLiveClock, 1000);
updateLiveClock();

// 2. Hàm cập nhật trạng thái Active (thanh màu đen) trên Sidebar Menu
function setActiveSidebarLink(activeLink) {
  if (!activeLink) return;

  const allLinks = document.querySelectorAll('.sidebar-nav-link');
  allLinks.forEach((link) => {
    // Đưa tất cả mục về trạng thái bình thường
    link.classList.remove('bg-slate-900', 'text-white', 'shadow-sm');
    link.classList.add('text-slate-600', 'hover:text-slate-900', 'hover:bg-slate-50');

    // Khôi phục màu icon mặc định
    const icon = link.querySelector('.nav-icon');
    if (icon) {
      const defaultColor = icon.getAttribute('data-default-color') || 'text-slate-400';
      icon.classList.remove('text-white', 'text-slate-200', 'text-emerald-400');
      icon.classList.add(defaultColor);
    }

    // Khôi phục badge đếm số mẫu vải (nếu có)
    const countBadge = link.querySelector('.nav-badge-count');
    if (countBadge) {
      countBadge.classList.remove('bg-white/20', 'text-white');
      countBadge.classList.add('bg-slate-100', 'text-slate-700');
    }
  });

  // Kích hoạt thanh màu đen cố định cho mục vừa chọn
  activeLink.classList.remove('text-slate-600', 'hover:text-slate-900', 'hover:bg-slate-50');
  activeLink.classList.add('bg-slate-900', 'text-white', 'shadow-sm');

  const activeIcon = activeLink.querySelector('.nav-icon');
  if (activeIcon) {
    const defaultColor = activeIcon.getAttribute('data-default-color') || 'text-slate-400';
    activeIcon.classList.remove(defaultColor);
    activeIcon.classList.add(defaultColor === 'text-emerald-600' ? 'text-emerald-400' : 'text-slate-200');
  }

  const activeCountBadge = activeLink.querySelector('.nav-badge-count');
  if (activeCountBadge) {
    activeCountBadge.classList.remove('bg-slate-100', 'text-slate-700');
    activeCountBadge.classList.add('bg-white/20', 'text-white');
  }
}

// 2b. Map chuẩn hóa tên trang chức năng Admin (mỗi chức năng mở 1 trang riêng biệt, không cuộn sang mục khác)
const ADMIN_PAGE_TITLES = {
  'admin-overview': 'Tổng quan & Duyệt Lookbook',
  'don-hang-online': 'Xử lý Đơn Online',
  'khieu-nai-tra-hang': 'Hủy đơn & Trả hàng',
  'quan-ly-dvvc': 'Đối soát & Trả nợ ĐVVC',
  'bao-cao-doanh-thu': 'Hóa đơn & Doanh thu',
  'thong-ke-tho-may': 'Thống kê Tài chính & Thợ may',
  'quan-ly-rut-tien': 'Quản lý rút tiền & VietQR',
  'quan-ly-vai': 'Quản lý Mẫu vải (CRUD)',
  'voucher-khuyen-mai': 'Quản lý Voucher & Khuyến mãi',
  'duyet-affiliate': 'Duyệt Thợ May Affiliate'
};

const ADMIN_PAGE_ALIASES = {
  'admin-overview': 'admin-overview',
  'tong-quan': 'admin-overview',
  'bang-lookbook': 'admin-overview',
  'don-hang-online': 'don-hang-online',
  'khieu-nai-tra-hang': 'khieu-nai-tra-hang',
  'quan-ly-dvvc': 'quan-ly-dvvc',
  'doi-soat-dvvc': 'quan-ly-dvvc',
  'bao-cao-doanh-thu': 'bao-cao-doanh-thu',
  'dong-bo-odoo': 'bao-cao-doanh-thu',
  'thong-ke-tho-may': 'thong-ke-tho-may',
  'quan-ly-rut-tien': 'quan-ly-rut-tien',
  'bang-rut-tien': 'quan-ly-rut-tien',
  'bang-cho-chuyen': 'quan-ly-rut-tien',
  'lich-su-rut-tien': 'quan-ly-rut-tien',
  'lich-su-chuyen-tien': 'quan-ly-rut-tien',
  'quan-ly-vai': 'quan-ly-vai',
  'voucher-khuyen-mai': 'voucher-khuyen-mai',
  'duyet-affiliate': 'duyet-affiliate'
};

function resolveCanonicalAdminPage(rawId) {
  const clean = String(rawId || '').replace(/^#/, '').trim().toLowerCase();
  return ADMIN_PAGE_ALIASES[clean] || 'admin-overview';
}

// 3. Chuyển hẳn sang trang chức năng Admin riêng biệt (ẩn toàn bộ trang khác, không cuộn nhầm)
function switchAdminPage(targetId, options = {}) {
  const rawAnchor = String(targetId || '').replace(/^#/, '').trim();
  const pageId = resolveCanonicalAdminPage(rawAnchor);
  const pages = document.querySelectorAll('[data-admin-page]');
  if (!pages.length) return;

  pages.forEach((section) => {
    const isMatch = section.getAttribute('data-admin-page') === pageId;
    section.classList.toggle('hidden', !isMatch);
  });

  // Cập nhật trạng thái Active trên Sidebar
  const matchingLink = document.querySelector(`.sidebar-nav-link[data-target="${pageId}"]`);
  if (matchingLink) {
    setActiveSidebarLink(matchingLink);
  }

  // Cập nhật thanh Breadcrumb đầu trang
  const breadcrumb = document.getElementById('admin-page-breadcrumb');
  const breadcrumbTitle = document.getElementById('admin-breadcrumb-title');
  if (breadcrumb) {
    const isOverview = pageId === 'admin-overview';
    breadcrumb.classList.toggle('hidden', isOverview);
    breadcrumb.classList.toggle('flex', !isOverview);
  }
  if (breadcrumbTitle) {
    breadcrumbTitle.textContent = ADMIN_PAGE_TITLES[pageId] || pageId;
  }

  // Cập nhật thanh chọn nhanh trên mobile
  document.querySelectorAll('[data-mobile-admin-pill]').forEach((pill) => {
    const isAct = pill.getAttribute('data-mobile-admin-pill') === pageId;
    pill.className = isAct
      ? 'shrink-0 inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-[11px] font-bold transition bg-slate-900 text-white shadow-sm'
      : 'shrink-0 inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-[11px] font-bold transition bg-white border border-slate-200 text-slate-600';
  });

  // Cập nhật URL chuẩn (?module=admin&section=..., giữ nguyên _as của tab)
  const pushHistory = options.pushHistory !== false;
  if (pushHistory && history.pushState) {
    try {
      const url = new URL(window.location.href);
      url.searchParams.set('module', 'admin');
      url.searchParams.set('section', pageId);
      url.hash = (rawAnchor && rawAnchor !== pageId && document.getElementById(rawAnchor)) ? ('#' + rawAnchor) : '';
      history.pushState({ adminPage: pageId }, '', url.pathname + url.search + url.hash);
    } catch (e) {}
  }

  // Cuộn khung nội dung về đầu trang (hoặc tới sub-anchor nằm trong đúng trang đó)
  const workspace = document.getElementById('main-workspace');
  if (workspace) {
    workspace.setAttribute('data-active-admin-page', pageId);
    const subTarget = (rawAnchor && rawAnchor !== pageId) ? document.getElementById(rawAnchor) : null;
    if (subTarget && subTarget.closest(`[data-admin-page="${pageId}"]`)) {
      const workspaceRect = workspace.getBoundingClientRect();
      const targetRect = subTarget.getBoundingClientRect();
      const offsetTop = targetRect.top - workspaceRect.top + workspace.scrollTop - 16;
      workspace.scrollTo({ top: Math.max(0, offsetTop), behavior: options.smooth ? 'smooth' : 'auto' });
    } else {
      workspace.scrollTo({ top: 0, behavior: 'auto' });
    }
  }
}

window.switchAdminPage = switchAdminPage;

// Giữ tương thích ngược cho các hàm cũ gọi scrollWorkspaceToSection()
function scrollWorkspaceToSection(targetId, smooth = true) {
  switchAdminPage(targetId, { pushHistory: true, smooth: smooth });
}

// 4. Hàm đổ dữ liệu mẫu vải lên Form (#add-fabric-panel) khi bấm nút "Chỉnh sửa"
function populateEditFabric(fabricData) {
  const panel = document.getElementById('add-fabric-panel');
  const form = document.getElementById('fabric-crud-form');
  if (!panel || !form || !fabricData) {
    return;
  }

  form.action = getRouterUrl() + '?action=updateFabric';

  const idInput = document.getElementById('input-ma-bien-the');
  const skuInput = document.getElementById('input-ma-sku');
  const nameInput = document.getElementById('input-ten-sp');
  const widthInput = document.getElementById('input-kho-vai');
  const gsmInput = document.getElementById('input-dinh-luong-gsm');
  const priceInput = document.getElementById('input-don-gia');
  const stockInput = document.getElementById('input-so-luong-ton');
  const colorNameInput = document.getElementById('input-mau-sac');
  const colorHexInput = document.getElementById('input-ma-mau-hex');
  const macroHiddenInput = document.getElementById('input-hinh-anh-macro');
  const macroLabel = document.getElementById('selected-macro-label');
  const formTitle = document.getElementById('fabric-form-title');
  const submitBtn = document.getElementById('btn-submit-fabric');

  if (idInput) idInput.value = fabricData.MaBienThe || '';
  if (skuInput) skuInput.value = fabricData.MaSKU || '';
  if (nameInput) nameInput.value = fabricData.TenSP || '';
  if (widthInput) widthInput.value = String(fabricData.KhoVai || '').replace(/^Khổ\s+/i, '');
  if (gsmInput) gsmInput.value = fabricData.DinhLuongGSM || '';
  if (priceInput) priceInput.value = Math.round(parseFloat(fabricData.DonGia || 0));
  if (stockInput) stockInput.value = parseFloat(fabricData.SoLuongTon || 0);
  if (colorNameInput) colorNameInput.value = fabricData.MauSac || 'Be Mộc';
  if (colorHexInput) colorHexInput.value = fabricData.MaMauHex || '#e8dec8';
  if (macroHiddenInput) macroHiddenInput.value = fabricData.HinhAnhMacro || '/hinhanh/fabric-cotton-beige.jpg';
  const previewImg = document.getElementById('fabric-macro-preview-img');
  if (previewImg) {
    previewImg.src = fabricData.ImageUrl || '/hinhanh/fabric-cotton-beige.jpg';
  }
  if (macroLabel) {
    const rawName = String(fabricData.HinhAnhMacro || '').split('/').pop() || 'Ảnh mặc định';
    macroLabel.textContent = rawName;
  }
  if (formTitle) {
    formTitle.innerHTML = '<i class="fa-solid fa-pen-to-square text-amber-600"></i> Chỉnh Sửa Thông Số Mẫu Vải (SKU: ' + (fabricData.MaSKU || '') + ')';
  }
  if (submitBtn) {
    submitBtn.textContent = 'Cập Nhật Lên Web Store';
  }

  // Đồng bộ thanh chọn trên Sidebar sang mục 2. Mẫu Vải Mới (CRUD)
  const crudSidebarLink = document.querySelector('.sidebar-nav-link[data-target="quan-ly-vai"]');
  if (crudSidebarLink) {
    setActiveSidebarLink(crudSidebarLink);
  }

  scrollWorkspaceToSection('quan-ly-vai', true);
  panel.classList.add('ring-2', 'ring-slate-900');
  if (nameInput) {
    nameInput.focus();
  }
}

// 5. Hàm đặt lại Form về chế độ "Thêm Mẫu Vải Mới"
function resetFabricForm() {
  const panel = document.getElementById('add-fabric-panel');
  const form = document.getElementById('fabric-crud-form');
  if (!form) {
    return;
  }

  form.action = getRouterUrl() + '?action=storeFabric';
  form.reset();

  const idInput = document.getElementById('input-ma-bien-the');
  const skuInput = document.getElementById('input-ma-sku');
  const widthInput = document.getElementById('input-kho-vai');
  const gsmInput = document.getElementById('input-dinh-luong-gsm');
  const priceInput = document.getElementById('input-don-gia');
  const stockInput = document.getElementById('input-so-luong-ton');
  const colorNameInput = document.getElementById('input-mau-sac');
  const colorHexInput = document.getElementById('input-ma-mau-hex');
  const macroHiddenInput = document.getElementById('input-hinh-anh-macro');
  const macroLabel = document.getElementById('selected-macro-label');
  const formTitle = document.getElementById('fabric-form-title');
  const submitBtn = document.getElementById('btn-submit-fabric');

  if (idInput) idInput.value = '';
  if (skuInput) skuInput.value = 'VAI-LINEN-PREMIUM';
  if (widthInput) widthInput.value = '1m50';
  if (gsmInput) gsmInput.value = '220 gsm';
  if (priceInput) priceInput.value = '185000';
  if (stockInput) stockInput.value = '350';
  if (colorNameInput) colorNameInput.value = 'Be Mộc';
  if (colorHexInput) colorHexInput.value = '#e8dec8';
  if (macroHiddenInput) macroHiddenInput.value = '/hinhanh/fabric-cotton-beige.jpg';
  const previewImg = document.getElementById('fabric-macro-preview-img');
  if (previewImg) {
    previewImg.src = '/hinhanh/fabric-cotton-beige.jpg';
  }
  if (macroLabel) {
    macroLabel.textContent = 'Ảnh mặc định';
  }
  if (formTitle) {
    formTitle.innerHTML = '<i class="fa-solid fa-pen-to-square text-slate-600"></i> Nhập Thông Số Mẫu Vải Mới Cần Đăng Tải';
  }
  if (submitBtn) {
    submitBtn.textContent = 'Đăng Lên Web Store';
  }
  if (panel) {
    panel.classList.remove('ring-2', 'ring-slate-900');
  }
}

// 6. Sự kiện DOMContentLoaded
document.addEventListener('DOMContentLoaded', () => {
  // Gắn sự kiện click cho các mục trên thanh Sidebar (chuyển sang trang chức năng riêng)
  const sidebarLinks = document.querySelectorAll('.sidebar-nav-link');
  sidebarLinks.forEach((link) => {
    link.addEventListener('click', (e) => {
      if (e.metaKey || e.ctrlKey || e.shiftKey || e.button === 1) return;
      e.preventDefault();
      const targetId = link.getAttribute('data-target') || 'admin-overview';
      switchAdminPage(targetId, { pushHistory: true });
    });
  });

  // Bắt sự kiện cho mọi nút/thẻ điều hướng trang Admin ([data-admin-nav], bao gồm nút render động)
  document.addEventListener('click', (e) => {
    const navTrigger = e.target.closest('[data-admin-nav]');
    if (!navTrigger) return;
    if (e.metaKey || e.ctrlKey || e.shiftKey || e.button === 1) return;
    const targetId = navTrigger.getAttribute('data-admin-nav');
    if (!targetId) return;
    e.preventDefault();
    switchAdminPage(targetId, { pushHistory: true });
  });

  // Khởi tạo đúng trang từ URL (?section=... hoặc legacy #hash)
  const initUrl = new URL(window.location.href);
  const querySection = initUrl.searchParams.get('section') || initUrl.searchParams.get('page') || '';
  const currentHash = window.location.hash ? window.location.hash.substring(1) : '';
  const workspace = document.getElementById('main-workspace');
  const serverActive = workspace ? (workspace.getAttribute('data-active-admin-page') || 'admin-overview') : 'admin-overview';

  if (currentHash && ADMIN_PAGE_ALIASES[currentHash.toLowerCase()]) {
    switchAdminPage(currentHash, { pushHistory: false });
  } else if (querySection) {
    switchAdminPage(querySection, { pushHistory: false });
  } else {
    switchAdminPage(serverActive, { pushHistory: false });
  }

  // Hỗ trợ nút Back / Forward của trình duyệt
  window.addEventListener('popstate', () => {
    const u = new URL(window.location.href);
    const sec = u.searchParams.get('section') || (u.hash ? u.hash.substring(1) : 'admin-overview');
    switchAdminPage(sec, { pushHistory: false });
  });

  window.addEventListener('hashchange', () => {
    const h = window.location.hash ? window.location.hash.substring(1) : '';
    if (h && ADMIN_PAGE_ALIASES[h.toLowerCase()]) {
      switchAdminPage(h, { pushHistory: false });
    }
  });

  // Xử lý nút Xuất Báo Cáo Doanh Thu (.csv / Excel) (#btn-export-revenue)
  const exportBtn = document.getElementById('btn-export-revenue') || document.getElementById('btn-export-odoo');
  if (exportBtn) {
    exportBtn.addEventListener('click', () => {
      const originalText = exportBtn.innerHTML;
      const totalOrders = exportBtn.getAttribute('data-total-orders') || '0';
      exportBtn.innerHTML = `<i class="fa-solid fa-spinner fa-spin mr-2"></i> Đang xuất ${totalOrders} đơn...`;
      exportBtn.classList.add('opacity-75');

      const rangeEl = document.getElementById('filter-range');
      const fromDateEl = document.getElementById('filter-from-date');
      const toDateEl = document.getElementById('filter-to-date');
      const statusEl = document.getElementById('filter-order-status');
      const typeEl = document.getElementById('filter-order-type');
      const paymentEl = document.getElementById('filter-payment-method');
      const queryEl = document.getElementById('filter-revenue-q');

      const params = new URLSearchParams({ module: 'admin', action: 'exportRevenue' });
      if (rangeEl && rangeEl.value) params.set('range', rangeEl.value);
      if (fromDateEl && fromDateEl.value) params.set('from_date', fromDateEl.value);
      if (toDateEl && toDateEl.value) params.set('to_date', toDateEl.value);
      if (statusEl && statusEl.value) params.set('order_status', statusEl.value);
      if (typeEl && typeEl.value) params.set('order_type', typeEl.value);
      if (paymentEl && paymentEl.value) params.set('payment_method', paymentEl.value);
      if (queryEl && queryEl.value.trim()) params.set('q', queryEl.value.trim());

      setTimeout(() => {
        window.location.href = getRouterUrl() + '?' + params.toString();

        exportBtn.innerHTML = '<i class="fa-solid fa-check mr-2 text-emerald-400"></i> Đã tải Báo Cáo Doanh Thu (.csv)';
        exportBtn.classList.remove('opacity-75');
        exportBtn.classList.add('bg-emerald-600');

        setTimeout(() => {
          exportBtn.innerHTML = originalText;
          exportBtn.classList.remove('bg-emerald-600');
        }, 3000);
      }, 400);
    });
  }

  // Xử lý nút "Thêm Mẫu Vải Mới" (#btn-open-add-fabric)
  const addFabricBtn = document.getElementById('btn-open-add-fabric');
  const addFabricPanel = document.getElementById('add-fabric-panel');
  if (addFabricBtn && addFabricPanel) {
    addFabricBtn.addEventListener('click', () => {
      resetFabricForm();
      const crudSidebarLink = document.querySelector('.sidebar-nav-link[data-target="quan-ly-vai"]');
      if (crudSidebarLink) {
        setActiveSidebarLink(crudSidebarLink);
      }
      scrollWorkspaceToSection('quan-ly-vai', true);
      addFabricPanel.classList.toggle('ring-2');
      addFabricPanel.classList.toggle('ring-slate-900');
      const nameInput = document.getElementById('input-ten-sp');
      if (nameInput) {
        nameInput.focus();
      }
    });
  }

  // Xử lý chọn file ảnh chụp cận sợi vải (Macro 1:1)
  const btnPickMacro = document.getElementById('btn-pick-macro');
  const fileMacroInput = document.getElementById('input-macro-file');
  const selectedMacroLabel = document.getElementById('selected-macro-label');
  const hiddenMacroInput = document.getElementById('input-hinh-anh-macro');

  if (btnPickMacro && fileMacroInput) {
    btnPickMacro.addEventListener('click', () => {
      fileMacroInput.click();
    });

    fileMacroInput.addEventListener('change', () => {
      if (fileMacroInput.files && fileMacroInput.files.length > 0) {
        const file = fileMacroInput.files[0];
        const sizeMB = (file.size / (1024 * 1024)).toFixed(1);
        if (selectedMacroLabel) {
          selectedMacroLabel.textContent = `${file.name} (${sizeMB}MB)`;
        }
        if (hiddenMacroInput) {
          hiddenMacroInput.value = file.name;
        }
        const previewImg = document.getElementById('fabric-macro-preview-img');
        if (previewImg) {
          const reader = new FileReader();
          reader.onload = (ev) => {
            previewImg.src = String(ev.target.result || '');
          };
          reader.readAsDataURL(file);
        }
      }
    });
  }
});

