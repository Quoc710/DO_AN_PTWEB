(function () {
  'use strict';

  if (window.AuraTabSession) return;

  var STORAGE_KEY = 'aura_tab_acct';
  var TAB_ID_KEY = 'aura_tab_id';
  var LAST_BOUND_KEY = 'aura_tab_last_bound';
  var REDIRECT_GUARD_KEY = 'aura_tab_sync_ts';
  var ACCT_RE = /^(tk|kh)_[0-9]+$/;
  var TAB_ID_RE = /^t_[a-zA-Z0-9_-]{6,40}$/;

  function isValidAcct(v) {
    return typeof v === 'string' && ACCT_RE.test(v.trim());
  }

  function isGuest(v) {
    return typeof v === 'string' && v.trim() === 'guest';
  }

  function isPinValue(v) {
    return isValidAcct(v) || isGuest(v);
  }

  function randomTabId() {
    return 't_' + Date.now().toString(36) + '_' + Math.random().toString(36).slice(2, 10);
  }

  /**
   * Mỗi tab trình duyệt giữ 1 tabId riêng biệt (kể cả khi bấm "Duplicate Tab" trên Chrome/Edge:
   * Chrome copy sessionStorage nhưng reset window.name = '' -> phát hiện và cấp tabId mới ngay!).
   */
  function getOrCreateTabId() {
    try {
      var stored = (sessionStorage.getItem(TAB_ID_KEY) || '').trim();
      var winTag = (typeof window.name === 'string' ? window.name : '').trim();
      if (TAB_ID_RE.test(stored) && winTag === ('aura_' + stored)) {
        return stored;
      }
      var fresh = randomTabId();
      sessionStorage.setItem(TAB_ID_KEY, fresh);
      sessionStorage.removeItem(LAST_BOUND_KEY);
      window.name = 'aura_' + fresh;
      return fresh;
    } catch (e) {
      return randomTabId();
    }
  }

  var CURRENT_TAB_ID = getOrCreateTabId();

  function getTabAcct() {
    try {
      var v = (sessionStorage.getItem(STORAGE_KEY) || '').trim();
      return isPinValue(v) ? v : '';
    } catch (e) {
      return '';
    }
  }

  function setTabAcct(acct) {
    try {
      var clean = typeof acct === 'string' ? acct.trim() : '';
      if (isPinValue(clean)) {
        sessionStorage.setItem(STORAGE_KEY, clean);
      } else {
        sessionStorage.removeItem(STORAGE_KEY);
      }
    } catch (e) {}
  }

  function clearTabAcct() {
    try {
      // Ghim tab này về chế độ Khách ('guest') sau khi Đăng xuất để khi bấm "Cửa hàng" không tự nhận lại phiên của tab khác
      sessionStorage.setItem(STORAGE_KEY, 'guest');
      sessionStorage.removeItem(LAST_BOUND_KEY);
    } catch (e) {}
  }

  function decorateUrl(rawUrl, acct) {
    if (!rawUrl || !isPinValue(acct)) return rawUrl;
    try {
      var u = new URL(rawUrl, window.location.origin);
      if (u.origin !== window.location.origin) return rawUrl;
      var mod = (u.searchParams.get('module') || '').toLowerCase();
      if (mod === 'auth' || mod === 'login' || mod === 'register' || u.pathname.indexOf('auth.html') !== -1 || u.pathname.indexOf('register.html') !== -1) {
        return rawUrl;
      }
      u.searchParams.set('_as', acct);
      return u.pathname + u.search + u.hash;
    } catch (e) {
      return rawUrl;
    }
  }

  function stripAsFromCurrentUrl() {
    try {
      var u = new URL(window.location.href);
      if (u.searchParams.has('_as')) {
        u.searchParams.delete('_as');
        window.history.replaceState(null, '', u.pathname + u.search + u.hash);
      }
    } catch (e) {}
  }

  function replaceUrlWithAcct(acct) {
    if (!isPinValue(acct)) return;
    try {
      var u = new URL(window.location.href);
      if (u.searchParams.get('_as') !== acct) {
        u.searchParams.set('_as', acct);
        window.history.replaceState(null, '', u.pathname + u.search + u.hash);
      }
    } catch (e) {}
  }

  function notifyServerBind(acct) {
    if (!isValidAcct(acct)) return;
    try {
      if (typeof window.fetch === 'function') {
        window.fetch('/api/tai-khoan/bind-tab', {
          method: 'POST',
          credentials: 'include',
          keepalive: true,
          headers: {
            'Accept': 'application/json',
            'X-Aura-Tab-Id': CURRENT_TAB_ID,
            'X-Aura-Tab-Account': acct
          }
        }).catch(function () {});
      }
    } catch (e) {}
  }

  /**
   * Đồng bộ tài khoản riêng của TAB hiện tại với phiên PHP trên server.
   * Ngăn hoàn toàn hiện tượng nhấn F5 bị nhảy sang tài khoản vừa đăng nhập ở tab khác.
   */
  function syncFromServer(serverAcct, activeAccts) {
    var srv = isValidAcct(serverAcct) ? serverAcct.trim() : '';
    var hasActiveList = Array.isArray(activeAccts);
    var isActive = function (k) {
      if (!isValidAcct(k)) return false;
      return hasActiveList ? activeAccts.indexOf(k) !== -1 : true;
    };

    var urlAcct = '';
    try {
      var q = new URLSearchParams(window.location.search).get('_as') || '';
      if (isPinValue(q)) urlAcct = q.trim();
    } catch (e) {}

    var tabAcct = getTabAcct();

    // 0. Nếu tab này vừa đăng xuất (ghim 'guest') hoặc URL chỉ định _as=guest -> giữ nguyên trạng thái Khách, KHÔNG tự nhận phiên của tab khác
    if (urlAcct === 'guest' && !isValidAcct(tabAcct)) {
      setTabAcct('guest');
      tabAcct = 'guest';
    }
    if (tabAcct === 'guest') {
      if (srv !== '') {
        var nowG = Date.now();
        var lastG = 0;
        try { lastG = parseInt(sessionStorage.getItem(REDIRECT_GUARD_KEY) || '0', 10) || 0; } catch (e) {}
        if (nowG - lastG > 1500) {
          try { sessionStorage.setItem(REDIRECT_GUARD_KEY, String(nowG)); } catch (e) {}
          window.location.replace(decorateUrl(window.location.href, 'guest'));
          return;
        }
      }
      replaceUrlWithAcct('guest');
      return;
    }

    // 1. Nếu tài khoản ghim của tab đã bị đăng xuất khỏi server -> gỡ ghim về 'guest' (không tự nhảy sang tài khoản tab khác)
    if (isValidAcct(tabAcct) && !isActive(tabAcct)) {
      clearTabAcct();
      tabAcct = 'guest';
      if (srv !== '') {
        var nowL = Date.now();
        var lastL = 0;
        try { lastL = parseInt(sessionStorage.getItem(REDIRECT_GUARD_KEY) || '0', 10) || 0; } catch (e) {}
        if (nowL - lastL > 1500) {
          try { sessionStorage.setItem(REDIRECT_GUARD_KEY, String(nowL)); } catch (e) {}
          window.location.replace(decorateUrl(window.location.href, 'guest'));
          return;
        }
      }
      replaceUrlWithAcct('guest');
      return;
    }

    // 2. Nếu URL mang _as hợp lệ đang còn sống trên server -> đồng bộ tabAcct theo URL
    if (urlAcct && isActive(urlAcct)) {
      if (!tabAcct) {
        setTabAcct(urlAcct);
        tabAcct = urlAcct;
      }
    }

    // 3. Nếu tab đang ghim 1 tài khoản còn sống trên server:
    if (tabAcct && isActive(tabAcct)) {
      if (srv !== tabAcct) {
        var now = Date.now();
        var lastTs = 0;
        try { lastTs = parseInt(sessionStorage.getItem(REDIRECT_GUARD_KEY) || '0', 10) || 0; } catch (e) {}
        if (now - lastTs > 1500) {
          try { sessionStorage.setItem(REDIRECT_GUARD_KEY, String(now)); } catch (e) {}
          window.location.replace(decorateUrl(window.location.href, tabAcct));
          return;
        }
      }
      replaceUrlWithAcct(tabAcct);
      notifyServerBind(tabAcct);
      return;
    }

    // 4. Tab mới chưa ghim tài khoản nhưng server đang có phiên hợp lệ -> ghim luôn cho tab này
    if (!tabAcct && srv) {
      setTabAcct(srv);
      replaceUrlWithAcct(srv);
      notifyServerBind(srv);
    }
  }

  // Bọc window.fetch để MỌI lệnh gọi API cùng origin tự động gửi kèm X-Aura-Tab-Id + X-Aura-Tab-Account của riêng tab này
  if (typeof window.fetch === 'function' && !window.fetch.__auraTabPatched) {
    var origFetch = window.fetch.bind(window);
    var patchedFetch = function (input, init) {
      var tabAcct = getTabAcct();
      try {
        var urlStr = typeof input === 'string' ? input : (input && input.url ? input.url : '');
        var target = new URL(urlStr || window.location.href, window.location.origin);
        if (target.origin === window.location.origin) {
          var nextInit = init ? Object.assign({}, init) : {};
          var headers = new Headers(nextInit.headers || (typeof input !== 'string' && input && input.headers ? input.headers : undefined));
          if (!headers.has('X-Aura-Tab-Id')) {
            headers.set('X-Aura-Tab-Id', CURRENT_TAB_ID);
          }
          if (tabAcct && !headers.has('X-Aura-Tab-Account')) {
            headers.set('X-Aura-Tab-Account', tabAcct);
          }
          nextInit.headers = headers;
          return origFetch(input, nextInit);
        }
      } catch (e) {}
      return origFetch(input, init);
    };
    patchedFetch.__auraTabPatched = true;
    window.fetch = patchedFetch;
  }

  // Tự động giữ _as khi click bất kỳ link nội bộ nào trong cùng tab
  document.addEventListener('click', function (ev) {
    var tabAcct = getTabAcct();
    if (!tabAcct) return;
    var anchor = ev.target && ev.target.closest ? ev.target.closest('a[href]') : null;
    if (!anchor) return;
    if (anchor.hasAttribute('download')) return;
    var rawHref = (anchor.getAttribute('href') || '').trim();
    if (!rawHref || rawHref.charAt(0) === '#' || rawHref.indexOf('javascript:') === 0 || rawHref.indexOf('mailto:') === 0 || rawHref.indexOf('tel:') === 0) {
      return;
    }
    var decorated = decorateUrl(rawHref, tabAcct);
    if (decorated && decorated !== rawHref) {
      anchor.setAttribute('href', decorated);
    }
  }, true);

  // Tự động giữ _as khi submit form nội bộ trong cùng tab
  document.addEventListener('submit', function (ev) {
    var tabAcct = getTabAcct();
    if (!tabAcct) return;
    var form = ev.target;
    if (!form || form.tagName !== 'FORM') return;
    try {
      var action = form.getAttribute('action') || window.location.href;
      var u = new URL(action, window.location.origin);
      if (u.origin !== window.location.origin) return;
      var input = form.querySelector('input[name="_as"]');
      if (!input) {
        input = document.createElement('input');
        input.type = 'hidden';
        input.name = '_as';
        form.appendChild(input);
      }
      input.value = tabAcct;
    } catch (e) {}
  }, true);

  // Nếu là trang tĩnh (vd dashboard.html) và URL đã có _as mà sessionStorage chưa có -> ghim ngay trước khi fetch chạy
  try {
    var initAs = new URLSearchParams(window.location.search).get('_as') || '';
    if (isPinValue(initAs) && !getTabAcct()) {
      setTabAcct(initAs);
    }
  } catch (e) {}

  window.AuraTabSession = {
    getTabId: function () { return CURRENT_TAB_ID; },
    get: getTabAcct,
    set: setTabAcct,
    clear: clearTabAcct,
    decorateUrl: decorateUrl,
    syncFromServer: syncFromServer,
  };
})();
