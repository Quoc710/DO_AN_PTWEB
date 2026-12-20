/**
 * Tiệm Vải Online — Storefront Client Controller
 * - Thêm vải từ Storefront vào localStorage['aura_lookbook_cart'] (tương thích 100% với cart.js & checkout.js)
 * - Tự động đính kèm mã giới thiệu Affiliate (refCode) nếu khách vào qua link ?ref=...
 * - Tính toán tạm tính theo mét, chiết khấu sỉ 10% từ 15m, và copy mã voucher.
 */
(function () {
    'use strict';

    const CART_KEY = 'aura_lookbook_cart';
    const CHECKOUT_KEY = 'aura_checkout_cart';
    const WHOLESALE_THRESHOLD = 15;
    const WHOLESALE_DISCOUNT = 0.10;

    function formatVnd(amount) {
        return new Intl.NumberFormat('vi-VN').format(Math.max(0, Math.round(amount || 0))) + 'đ';
    }

    function readCart() {
        try {
            const raw = JSON.parse(localStorage.getItem(CART_KEY) || '[]');
            return Array.isArray(raw) ? raw : [];
        } catch (e) {
            return [];
        }
    }

    function writeCart(items) {
        localStorage.setItem(CART_KEY, JSON.stringify(items));
        window.dispatchEvent(new CustomEvent('aura:cart-updated'));
    }

    function normalizeMeters(value, maxStock) {
        let m = parseFloat(String(value).replace(',', '.'));
        if (!Number.isFinite(m) || m < 0.5) m = 0.5;
        m = Math.round(m * 10) / 10;
        if (Number.isFinite(maxStock) && maxStock > 0 && m > maxStock) {
            m = Math.max(0.5, Math.floor(maxStock * 10) / 10);
        }
        return m;
    }

    function buildCartItem(payload) {
        const refCode = (payload.refCode || (window.getAuraAffiliateRef ? window.getAuraAffiliateRef() : '') || '').trim();
        const soMet = normalizeMeters(payload.soMet || 1, payload.maxStock);
        return {
            maVai: String(payload.maVai || '#VAI'),
            tenSP: String(payload.tenSP || 'Mẫu vải Tiệm Vải Online'),
            soMet: soMet,
            donGia: Number(payload.donGia || 0),
            dinhLuong: String(payload.dinhLuong || ('Cắt liền nguyên kiện ' + soMet + 'm')),
            mauSac: String(payload.mauSac || ''),
            chatLieuSize: String(payload.chatLieuSize || ''),
            img: String(payload.img || '/hinhanh/fabric-cotton-beige.jpg'),
            refCode: refCode,
            sizeCode: '',
            wholesaleThreshold: WHOLESALE_THRESHOLD,
            wholesaleDiscount: WHOLESALE_DISCOUNT,
            checked: true
        };
    }

    /**
     * Thêm sản phẩm vải vào giỏ hàng (hoặc mua ngay chuyển thẳng sang trang thanh toán).
     * @param {Object} payload
     * @param {'cart'|'checkout'} mode
     */
    window.auraStorefrontAddToCart = function (payload, mode) {
        if (typeof window.requireLoginToShop === 'function' && !window.requireLoginToShop(mode === 'checkout' ? 'đặt mua hàng' : 'thêm vào giỏ hàng')) {
            return false;
        }
        if (!payload || payload.inStock === false) {
            if (window.auraToast) window.auraToast('Mẫu vải này hiện đang tạm hết hàng.', 'error');
            return false;
        }

        const item = buildCartItem(payload);
        if (mode === 'checkout') {
            localStorage.setItem(CHECKOUT_KEY, JSON.stringify({
                items: [item],
                createdAt: Date.now()
            }));
            const ckUrl = '/index.php?module=checkout';
            window.location.href = (window.AuraTabSession && window.AuraTabSession.get())
                ? window.AuraTabSession.decorateUrl(ckUrl, window.AuraTabSession.get())
                : ckUrl;
            return true;
        }

        const cart = readCart();
        const existingIndex = cart.findIndex(function (row) {
            return String(row.maVai || '') === item.maVai
                && String(row.refCode || '') === item.refCode
                && !row.isTailoringOrder;
        });

        if (existingIndex >= 0) {
            const merged = Math.round((Number(cart[existingIndex].soMet || 0) + item.soMet) * 10) / 10;
            cart[existingIndex].soMet = payload.maxStock ? Math.min(merged, Number(payload.maxStock)) : merged;
            cart[existingIndex].checked = true;
            cart[existingIndex].dinhLuong = 'Cắt liền nguyên kiện ' + cart[existingIndex].soMet + 'm';
        } else {
            cart.push(item);
        }

        writeCart(cart);
        const refNote = item.refCode ? ' (Mã Ref: ' + item.refCode + ')' : '';
        if (window.auraToast) {
            window.auraToast('Đã thêm ' + item.soMet + 'm ' + item.tenSP + ' vào giỏ hàng' + refNote + '.', 'success');
        }
        return true;
    };

    /**
     * Sao chép mã voucher và thông báo cho người dùng.
     */
    window.auraCopyVoucher = function (code) {
        const clean = String(code || '').trim();
        if (!clean) return;
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(clean).then(function () {
                if (window.auraToast) window.auraToast('Đã sao chép mã "' + clean + '" — áp dụng tại Giỏ hàng!', 'success');
            }).catch(function () {
                if (window.auraToast) window.auraToast('Mã ưu đãi của bạn: ' + clean, 'info');
            });
        } else if (window.auraToast) {
            window.auraToast('Mã ưu đãi của bạn: ' + clean, 'info');
        }
    };

    /**
     * Khởi tạo bộ chọn số mét & tính giá realtime trên trang chi tiết vải.
     */
    function initDetailCalculator() {
        const root = document.getElementById('fabricDetailPurchaseBox');
        if (!root) return;

        const unitPrice = Number(root.dataset.price || 0);
        const maxStock = Number(root.dataset.stock || 0);
        const inStock = root.dataset.instock === '1';

        const input = document.getElementById('detailMetersInput');
        if (!input) return;
        const btnMinus = document.getElementById('detailMetersMinus');
        const btnPlus = document.getElementById('detailMetersPlus');
        const quickBtns = root.querySelectorAll('[data-quick-meters]');
        const subtotalEl = document.getElementById('detailSubtotal');
        const discountRow = document.getElementById('detailDiscountRow');
        const discountEl = document.getElementById('detailDiscountAmount');
        const finalEl = document.getElementById('detailFinalTotal');
        const wholesaleHint = document.getElementById('detailWholesaleHint');
        const btnAdd = document.getElementById('detailAddCartBtn');
        const btnBuyNow = document.getElementById('detailBuyNowBtn');

        function refreshTotals() {
            const meters = normalizeMeters(input.value, maxStock);
            input.value = String(meters);

            const subtotal = meters * unitPrice;
            const isWholesale = meters >= WHOLESALE_THRESHOLD;
            const discount = isWholesale ? Math.round(subtotal * WHOLESALE_DISCOUNT) : 0;
            const finalTotal = Math.max(0, Math.round(subtotal - discount));

            if (subtotalEl) subtotalEl.textContent = formatVnd(subtotal);
            if (finalEl) finalEl.textContent = formatVnd(finalTotal);

            if (discountRow && discountEl) {
                discountRow.classList.toggle('hidden', !isWholesale);
                discountRow.classList.toggle('flex', isWholesale);
                discountEl.textContent = '-' + formatVnd(discount);
            }

            if (wholesaleHint) {
                if (isWholesale) {
                    wholesaleHint.className = 'mt-3 px-3.5 py-2.5 rounded-xl bg-emerald-50 border border-emerald-200 text-xs font-semibold text-emerald-800 flex items-center gap-2';
                    wholesaleHint.innerHTML = '<i class="fa-solid fa-sparkles text-emerald-600"></i><span>Đã mở khóa <strong>Giá sỉ (-10%)</strong> &amp; <strong>Giảm 25% phí vận chuyển</strong> cho đơn từ 15m!</span>';
                } else {
                    const remaining = Math.round((WHOLESALE_THRESHOLD - meters) * 10) / 10;
                    wholesaleHint.className = 'mt-3 px-3.5 py-2.5 rounded-xl bg-indigo-50 border border-indigo-100 text-xs font-medium text-indigo-800 flex items-center gap-2';
                    wholesaleHint.innerHTML = '<i class="fa-solid fa-tag text-indigo-600"></i><span>Mua thêm <strong>' + remaining + 'm</strong> nữa để tự động giảm <strong>10% giá sỉ</strong> &amp; <strong>25% phí vận chuyển</strong>.</span>';
                }
            }

            quickBtns.forEach(function (btn) {
                const target = Number(btn.dataset.quickMeters || 0);
                const active = Math.abs(target - meters) < 0.05;
                btn.className = active
                    ? 'px-3 py-1.5 rounded-lg text-xs font-bold border border-slate-900 bg-slate-900 text-white transition'
                    : 'px-3 py-1.5 rounded-lg text-xs font-semibold border border-slate-200 bg-white text-slate-700 hover:border-slate-400 transition';
            });
        }

        function buildPayload() {
            const meters = normalizeMeters(input.value, maxStock);
            return {
                maVai: root.dataset.mavai,
                tenSP: root.dataset.tensp,
                soMet: meters,
                donGia: unitPrice,
                dinhLuong: 'Cắt liền nguyên kiện ' + meters + 'm' + (root.dataset.khovai ? ' (' + root.dataset.khovai + ')' : ''),
                mauSac: root.dataset.mausac,
                chatLieuSize: root.dataset.khovai,
                img: root.dataset.img,
                maxStock: maxStock,
                inStock: inStock
            };
        }

        if (btnMinus) {
            btnMinus.addEventListener('click', function () {
                if (!inStock) return;
                input.value = String(normalizeMeters((parseFloat(String(input.value).replace(',', '.')) || 1) - 0.1, maxStock));
                refreshTotals();
            });
        }
        if (btnPlus) {
            btnPlus.addEventListener('click', function () {
                if (!inStock) return;
                input.value = String(normalizeMeters((parseFloat(String(input.value).replace(',', '.')) || 1) + 0.1, maxStock));
                refreshTotals();
            });
        }
        if (input) {
            input.addEventListener('change', refreshTotals);
            input.addEventListener('input', function () {
                const val = parseFloat(String(input.value).replace(',', '.'));
                if (Number.isFinite(val) && val >= 0.5) {
                    const m = Math.round(val * 10) / 10;
                    const subtotal = m * unitPrice;
                    const isWholesale = m >= WHOLESALE_THRESHOLD;
                    const discount = isWholesale ? Math.round(subtotal * WHOLESALE_DISCOUNT) : 0;
                    if (subtotalEl) subtotalEl.textContent = formatVnd(subtotal);
                    if (discountRow && discountEl) {
                        discountRow.classList.toggle('hidden', !isWholesale);
                        discountRow.classList.toggle('flex', isWholesale);
                        discountEl.textContent = '-' + formatVnd(discount);
                    }
                    if (finalEl) finalEl.textContent = formatVnd(subtotal - discount);
                }
            });
        }
        quickBtns.forEach(function (btn) {
            btn.addEventListener('click', function () {
                input.value = String(normalizeMeters(btn.dataset.quickMeters, maxStock));
                refreshTotals();
            });
        });

        if (btnAdd) {
            btnAdd.addEventListener('click', function () {
                window.auraStorefrontAddToCart(buildPayload(), 'cart');
            });
        }
        if (btnBuyNow) {
            btnBuyNow.addEventListener('click', function () {
                window.auraStorefrontAddToCart(buildPayload(), 'checkout');
            });
        }

        refreshTotals();
    }

    document.addEventListener('click', function (event) {
        const quickBtn = event.target.closest('[data-quick-add]');
        if (!quickBtn) return;
        try {
            const payload = JSON.parse(quickBtn.getAttribute('data-quick-add') || '{}');
            window.auraStorefrontAddToCart(payload, 'cart');
        } catch (e) {
            if (window.auraToast) window.auraToast('Không thể thêm mẫu vải vào giỏ hàng.', 'error');
        }
    });

    document.addEventListener('DOMContentLoaded', initDetailCalculator);
})();
