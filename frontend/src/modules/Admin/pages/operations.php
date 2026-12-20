<section class="space-y-6 <?= ($activeAdminPage ?? 'admin-overview') === 'admin-overview' ? '' : 'hidden' ?>" data-admin-page="admin-overview" data-purpose="lookbook-affiliate-admin" id="admin-overview">
  <!-- Hero Admin Portal sang trọng, đồng bộ với Storefront -->
  <div class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-slate-950 via-slate-900 to-indigo-950 p-6 sm:p-7 text-white shadow-lg">
    <div class="absolute -right-10 -top-12 h-52 w-52 rounded-full bg-indigo-500/20 blur-3xl pointer-events-none"></div>
    <div class="relative flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
      <div>
        <div class="inline-flex items-center gap-2 rounded-full bg-white/10 border border-white/15 px-3 py-1 text-[10px] font-bold tracking-widest text-indigo-200 uppercase">
          <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
          <span>Tiệm Vải Online · Trung tâm điều hành</span>
        </div>
        <h1 class="mt-2.5 text-2xl sm:text-3xl font-extrabold tracking-tight">Quản trị Cửa hàng Vải &amp; Affiliate</h1>
        <p class="mt-1 text-xs sm:text-sm text-slate-300 max-w-2xl">
          Điều phối đơn hàng chuẩn (Nhận từ Thợ may → Đóng gói → Bàn giao ĐVVC → Webhook POD → Lưu hóa đơn), duyệt Lookbook, chuyển khoản VietQR và thống kê tài chính thời gian thực.
        </p>
      </div>
      <div class="flex flex-wrap items-center gap-2 shrink-0">
        <a href="<?= htmlspecialchars($routerUrl, ENT_QUOTES, 'UTF-8') ?>?module=admin&amp;section=don-hang-online" data-admin-nav="don-hang-online" class="inline-flex items-center gap-2 rounded-xl bg-emerald-500 hover:bg-emerald-400 px-4 py-2.5 text-xs font-extrabold text-slate-950 transition shadow-sm">
          <i class="fa-solid fa-boxes-packing"></i> Xử lý đơn mới
        </a>
        <a href="<?= htmlspecialchars($routerUrl, ENT_QUOTES, 'UTF-8') ?>?module=admin&amp;section=thong-ke-tho-may" data-admin-nav="thong-ke-tho-may" class="inline-flex items-center gap-2 rounded-xl bg-indigo-500/90 hover:bg-indigo-400 px-4 py-2.5 text-xs font-extrabold text-white transition shadow-sm">
          <i class="fa-solid fa-chart-pie"></i> Thống kê Tài chính
        </a>
        <a href="<?= htmlspecialchars($routerUrl, ENT_QUOTES, 'UTF-8') ?>?module=admin&amp;section=admin-overview"
          class="inline-flex items-center gap-2 rounded-xl border border-white/20 bg-white/10 hover:bg-white/20 px-4 py-2.5 text-xs font-bold text-white transition">
          <i class="fa-solid fa-rotate"></i> Làm mới
        </a>
      </div>
    </div>
  </div>

  <!-- Bộ 4 Thẻ KPI Tổng Hợp Duy Nhất (Không trùng lặp) -->
  <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4" id="top-stats-grid">
    <a href="<?= htmlspecialchars($routerUrl, ENT_QUOTES, 'UTF-8') ?>?module=admin&amp;section=bao-cao-doanh-thu" data-admin-nav="bao-cao-doanh-thu" class="group rounded-2xl border border-slate-200 bg-white p-5 shadow-sm hover:border-emerald-300 hover:shadow-md transition">
      <div class="flex items-center justify-between">
        <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Doanh thu hoàn tất</span>
        <span class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center group-hover:bg-emerald-600 group-hover:text-white transition"><i class="fa-solid fa-wallet text-sm"></i></span>
      </div>
      <p class="mt-3 text-2xl font-extrabold text-slate-900"><?= htmlspecialchars((string) ($stats['doanh_thu_formatted'] ?? '0₫'), ENT_QUOTES, 'UTF-8') ?></p>
      <p class="mt-1.5 text-xs font-semibold text-emerald-600"><i class="fa-solid fa-file-invoice mr-1"></i><?= (int) ($stats['don_hoan_tat'] ?? 0) ?> hóa đơn đã lưu</p>
    </a>

    <a href="<?= htmlspecialchars($routerUrl, ENT_QUOTES, 'UTF-8') ?>?module=admin&amp;section=don-hang-online" data-admin-nav="don-hang-online" class="group rounded-2xl border border-slate-200 bg-white p-5 shadow-sm hover:border-indigo-300 hover:shadow-md transition">
      <div class="flex items-center justify-between">
        <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Đơn hàng Online</span>
        <span class="w-9 h-9 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center group-hover:bg-indigo-600 group-hover:text-white transition"><i class="fa-solid fa-truck-fast text-sm"></i></span>
      </div>
      <p class="mt-3 text-2xl font-extrabold text-slate-900"><?= (int) ($stats['don_hang_moi'] ?? 0) ?> <span class="text-sm font-semibold text-slate-400">đơn</span></p>
      <p class="mt-1.5 text-xs font-semibold text-indigo-600"><i class="fa-solid fa-clock mr-1"></i><?= (int) ($stats['don_cho_duyet'] ?? 0) ?> đơn đang vận hành</p>
    </a>

    <a href="<?= htmlspecialchars($routerUrl, ENT_QUOTES, 'UTF-8') ?>?module=admin&amp;section=quan-ly-vai" data-admin-nav="quan-ly-vai" class="group rounded-2xl border border-slate-200 bg-white p-5 shadow-sm hover:border-rose-300 hover:shadow-md transition">
      <div class="flex items-center justify-between">
        <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Kho vải &amp; Tồn thấp</span>
        <span class="w-9 h-9 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center group-hover:bg-rose-600 group-hover:text-white transition"><i class="fa-solid fa-swatchbook text-sm"></i></span>
      </div>
      <p class="mt-3 text-2xl font-extrabold text-slate-900"><?= (int) ($stats['tong_mau_vai_online'] ?? 0) ?> <span class="text-sm font-semibold text-slate-400">/ <?= (int) ($stats['tong_mau_vai'] ?? 0) ?> mẫu</span></p>
      <p class="mt-1.5 text-xs font-semibold text-rose-600"><i class="fa-solid fa-triangle-exclamation mr-1"></i><?= htmlspecialchars((string) ($stats['ton_kho_canh_bao_label'] ?? '00 SKU'), ENT_QUOTES, 'UTF-8') ?> dưới 20 mét</p>
    </a>

    <a href="<?= htmlspecialchars($routerUrl, ENT_QUOTES, 'UTF-8') ?>?module=admin&amp;section=quan-ly-rut-tien" data-admin-nav="quan-ly-rut-tien" class="group rounded-2xl border border-slate-200 bg-white p-5 shadow-sm hover:border-amber-300 hover:shadow-md transition">
      <div class="flex items-center justify-between">
        <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Nghiệp vụ chờ duyệt</span>
        <span class="w-9 h-9 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center group-hover:bg-amber-500 group-hover:text-white transition"><i class="fa-solid fa-bell text-sm"></i></span>
      </div>
      <p class="mt-3 text-2xl font-extrabold text-slate-900"><?= count($pendingWithdrawals ?? []) + count($awaitingTransferWithdrawals ?? []) + count($pendingLookbooks ?? []) ?> <span class="text-sm font-semibold text-slate-400">mục</span></p>
      <p class="mt-1.5 text-xs font-semibold text-amber-700"><?= count($pendingLookbooks ?? []) ?> Lookbook &bull; <?= count($pendingWithdrawals ?? []) + count($awaitingTransferWithdrawals ?? []) ?> Rút tiền</p>
    </a>
  </div>

  <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm" id="bang-lookbook">
    <div class="flex flex-col gap-2 border-b border-slate-100 bg-slate-50/60 p-4 sm:flex-row sm:items-center sm:justify-between">
      <div>
        <h3 class="font-bold text-slate-900"><i class="fa-solid fa-camera mr-2 text-indigo-600"></i>Duyệt bài Lookbook đối tác</h3>
        <p class="mt-1 text-xs text-slate-500">Thẩm định chi tiết hình ảnh thành phẩm, thông tin thợ may, vải gắn thẻ, tồn kho, giá công may và bảng size trước khi duyệt lên Lookbook.</p>
      </div>
      <span class="w-fit rounded-full border border-rose-200 bg-rose-50 px-2.5 py-1 text-xs font-bold text-rose-600"><?= count($pendingLookbooks ?? []) ?> bài chờ thẩm định</span>
    </div>
    <?php if (empty($pendingLookbooks)): ?>
      <div class="p-8 text-center text-sm text-slate-400"><i class="fa-solid fa-circle-check mb-2 block text-2xl text-emerald-500"></i>Hiện không có bài Lookbook nào chờ duyệt.</div>
    <?php else: ?>
      <div class="divide-y divide-slate-200">
        <?php foreach ($pendingLookbooks as $item): ?>
          <?php
            $lbId = (int) ($item['MaLookBook'] ?? 0);
            $lookbookImage = trim((string) ($item['URLHinhAnh'] ?? ''));
            $lbName = (string) ($item['TenLookBook'] ?? 'Lookbook');
            $lbCat = (string) ($item['DanhMuc'] ?? 'Lookbook');
            $lbFee = (float) ($item['GiaCongMay'] ?? 0);
            $lbPricePerM = (float) ($item['DonGiaVai'] ?? 0);
            $lbStockM = (float) ($item['SoMetTon'] ?? 0);
            $lbDesc = trim((string) ($item['MoTa'] ?? ''));
            $lbDate = !empty($item['NgayDang']) ? date('d/m/Y H:i', strtotime((string) $item['NgayDang'])) : '—';
            $lbTailorShop = (string) (($item['TenTiemMay'] ?? '') ?: ($item['TenNV'] ?? 'Thợ may'));
            $lbTailorName = (string) ($item['TenNV'] ?? '');
            $lbTailorSdt = (string) ($item['SDT'] ?? '');
            $lbTailorRank = (string) (($item['CapBac'] ?? '') ?: 'Đối tác mới');
            $lbTailorRef = (string) ($item['AffiliateCode'] ?? '');
            $lbApprovedCnt = (int) ($item['ApprovedCount'] ?? 0);
            $lbFabricCode = (string) (($item['MaVaiCode'] ?? '') ?: 'Chưa gắn mã');
            $lbFabricName = (string) (($item['TenSP'] ?? '') ?: 'Chưa xác định');
            $lbFabricColor = (string) (($item['MauSac'] ?? '') ?: '—');
            $lbFabricWidth = (string) (($item['ChatLieuSize'] ?? '') ?: 'Khổ chuẩn');
            $lbSizeChart = is_array($item['SizeChart'] ?? null) ? $item['SizeChart'] : [];
          ?>
          <article class="p-5 transition-colors hover:bg-slate-50/40">
            <div class="flex flex-col gap-5 lg:flex-row">
              <!-- Cột ảnh thành phẩm (Click phóng to) -->
              <div class="shrink-0 lg:w-48">
                <button type="button"
                        onclick="openAdminImageLightbox(<?= htmlspecialchars(json_encode($lookbookImage), ENT_QUOTES, 'UTF-8') ?>, <?= htmlspecialchars(json_encode('#LB-' . $lbId . ' · ' . $lbName), ENT_QUOTES, 'UTF-8') ?>)"
                        class="group relative block w-full overflow-hidden rounded-xl border border-slate-200 bg-slate-100 aspect-[3/4] max-w-[200px]">
                  <img src="<?= htmlspecialchars($lookbookImage ?: '/hinhanh/fabric-cotton-beige.jpg', ENT_QUOTES, 'UTF-8') ?>"
                       alt="<?= htmlspecialchars($lbName, ENT_QUOTES, 'UTF-8') ?>"
                       loading="lazy"
                       class="h-full w-full object-cover transition duration-300 group-hover:scale-105"
                       onerror="this.src='/hinhanh/fabric-cotton-beige.jpg'">
                  <span class="absolute bottom-2 right-2 inline-flex items-center gap-1 rounded-lg bg-slate-950/75 px-2 py-1 text-[10px] font-bold text-white backdrop-blur-sm">
                    <i class="fa-solid fa-magnifying-glass-plus"></i> Phóng to
                  </span>
                </button>
                <div class="mt-2 flex flex-wrap items-center gap-1.5 text-[10px]">
                  <span class="rounded bg-slate-900 px-2 py-0.5 font-mono font-bold text-white">#LB-<?= $lbId ?></span>
                  <span class="rounded border border-indigo-200 bg-indigo-50 px-2 py-0.5 font-bold text-indigo-700"><?= htmlspecialchars($lbCat, ENT_QUOTES, 'UTF-8') ?></span>
                </div>
                <div class="mt-1.5 text-[11px] text-slate-400">
                  <i class="fa-regular fa-clock mr-1"></i>Gửi lúc: <?= htmlspecialchars($lbDate, ENT_QUOTES, 'UTF-8') ?>
                </div>
              </div>

              <!-- Cột thông tin thẩm định chi tiết -->
              <div class="min-w-0 flex-1 space-y-4">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between border-b border-slate-100 pb-3">
                  <div class="min-w-0">
                    <h4 class="text-base font-extrabold text-slate-900 leading-snug"><?= htmlspecialchars($lbName, ENT_QUOTES, 'UTF-8') ?></h4>
                    <div class="mt-1.5 flex flex-wrap items-center gap-2 text-xs">
                      <span class="inline-flex items-center gap-1 rounded-lg bg-emerald-50 border border-emerald-200 px-2.5 py-0.5 font-extrabold text-emerald-700">
                        <i class="fa-solid fa-scissors text-[10px]"></i>
                        <?= $lbFee > 0 ? ('Công may: ' . number_format($lbFee, 0, ',', '.') . '₫ / SP') : 'Chỉ giới thiệu bán vải (0₫ công may)' ?>
                      </span>
                      <?php if ($lbPricePerM > 0): ?>
                        <span class="inline-flex items-center gap-1 rounded-lg bg-slate-100 px-2.5 py-0.5 font-semibold text-slate-700">
                          Giá vải: <?= number_format($lbPricePerM, 0, ',', '.') ?>₫/m
                        </span>
                      <?php endif; ?>
                    </div>
                  </div>
                  <div class="flex shrink-0 items-center gap-2">
                    <form method="post" action="<?= htmlspecialchars($routerUrl, ENT_QUOTES, 'UTF-8') ?>">
                      <input type="hidden" name="action" value="approveLookbook">
                      <input type="hidden" name="ma_lookbook" value="<?= $lbId ?>">
                      <button type="submit" class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-600 px-4 py-2.5 text-xs font-extrabold text-white shadow-sm hover:bg-emerald-700 transition">
                        <i class="fa-solid fa-check"></i> Duyệt lên Lookbook
                      </button>
                    </form>
                    <button type="button"
                            onclick="openRejectLookbookModal(<?= $lbId ?>, <?= htmlspecialchars(json_encode($lbName), ENT_QUOTES, 'UTF-8') ?>, <?= htmlspecialchars(json_encode($lbTailorShop), ENT_QUOTES, 'UTF-8') ?>)"
                            class="inline-flex items-center gap-1.5 rounded-xl border border-rose-200 bg-rose-50 px-4 py-2.5 text-xs font-extrabold text-rose-700 hover:bg-rose-600 hover:text-white transition">
                      <i class="fa-solid fa-xmark"></i> Từ chối...
                    </button>
                  </div>
                </div>

                <!-- 2 Khối thông tin: Thợ may + Vải gắn thẻ -->
                <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                  <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-3.5 text-xs space-y-1.5">
                    <div class="text-[10px] font-extrabold uppercase tracking-wider text-slate-400">
                      <i class="fa-solid fa-user-tie mr-1 text-indigo-500"></i>Thông tin Thợ may gửi bài
                    </div>
                    <div class="font-extrabold text-slate-900 text-sm"><?= htmlspecialchars($lbTailorShop, ENT_QUOTES, 'UTF-8') ?></div>
                    <div class="text-slate-600 space-y-0.5 text-[11px]">
                      <?php if ($lbTailorName !== '' && $lbTailorName !== $lbTailorShop): ?>
                        <div>Họ tên: <strong class="text-slate-800"><?= htmlspecialchars($lbTailorName, ENT_QUOTES, 'UTF-8') ?></strong></div>
                      <?php endif; ?>
                      <div>
                        SĐT / Zalo: <strong class="text-slate-800"><?= htmlspecialchars($lbTailorSdt ?: 'Chưa cập nhật', ENT_QUOTES, 'UTF-8') ?></strong>
                        <?php if ($lbTailorRef !== ''): ?>
                          · Ref: <span class="font-mono font-bold text-indigo-700"><?= htmlspecialchars($lbTailorRef, ENT_QUOTES, 'UTF-8') ?></span>
                        <?php endif; ?>
                      </div>
                      <div class="flex flex-wrap items-center gap-1.5 pt-0.5">
                        <span class="rounded bg-amber-50 border border-amber-200 px-1.5 py-0.5 text-[10px] font-bold text-amber-800"><?= htmlspecialchars($lbTailorRank, ENT_QUOTES, 'UTF-8') ?></span>
                        <span class="rounded bg-white border border-slate-200 px-1.5 py-0.5 text-[10px] font-semibold text-slate-600"><?= $lbApprovedCnt ?> mẫu đã duyệt</span>
                      </div>
                    </div>
                  </div>

                  <div class="rounded-xl border border-indigo-100 bg-indigo-50/40 p-3.5 text-xs space-y-1.5">
                    <div class="flex items-center justify-between gap-2">
                      <span class="text-[10px] font-extrabold uppercase tracking-wider text-indigo-500">
                        <i class="fa-solid fa-swatchbook mr-1"></i>Vải gắn thẻ trong kho
                      </span>
                      <span class="rounded-full px-2 py-0.5 text-[10px] font-extrabold <?= $lbStockM >= 10 ? 'bg-emerald-100 text-emerald-800' : ($lbStockM > 0 ? 'bg-amber-100 text-amber-800' : 'bg-rose-100 text-rose-700') ?>">
                        Tồn kho: <?= number_format($lbStockM, 1, ',', '.') ?>m
                      </span>
                    </div>
                    <div class="flex flex-wrap items-center gap-1.5">
                      <span class="rounded bg-indigo-600 px-2 py-0.5 font-mono text-[10px] font-bold text-white"><?= htmlspecialchars($lbFabricCode, ENT_QUOTES, 'UTF-8') ?></span>
                      <span class="font-extrabold text-slate-900"><?= htmlspecialchars($lbFabricName, ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                    <div class="text-[11px] text-slate-600">
                      Màu sắc: <strong class="text-slate-800"><?= htmlspecialchars($lbFabricColor, ENT_QUOTES, 'UTF-8') ?></strong>
                      · Thông số: <strong class="text-slate-800"><?= htmlspecialchars($lbFabricWidth, ENT_QUOTES, 'UTF-8') ?></strong>
                    </div>
                    <div class="text-[11px] text-slate-600">
                      Giá bán lẻ: <strong class="text-indigo-700"><?= number_format($lbPricePerM, 0, ',', '.') ?>₫/m</strong>
                      <?php if ($lbPricePerM > 0): ?>
                        · Hoa hồng 5%: <strong class="text-emerald-700"><?= number_format($lbPricePerM * 0.05, 0, ',', '.') ?>₫/m</strong>
                      <?php endif; ?>
                    </div>
                  </div>
                </div>

                <!-- Mô tả form dáng & lưu ý may mặc -->
                <div class="rounded-xl border border-slate-200 bg-white p-3.5 text-xs">
                  <div class="text-[10px] font-extrabold uppercase tracking-wider text-slate-400 mb-1">
                    <i class="fa-solid fa-align-left mr-1 text-slate-400"></i>Mô tả form dáng &amp; lưu ý may mặc từ thợ may
                  </div>
                  <?php if ($lbDesc !== ''): ?>
                    <p class="text-slate-700 leading-relaxed whitespace-pre-line"><?= htmlspecialchars($lbDesc, ENT_QUOTES, 'UTF-8') ?></p>
                  <?php else: ?>
                    <p class="italic text-slate-400">Thợ may chưa nhập mô tả chi tiết cho mẫu này.</p>
                  <?php endif; ?>
                </div>

                <!-- Bảng Size & Định mức vải chi tiết -->
                <div class="rounded-xl border border-slate-200 bg-white overflow-hidden">
                  <div class="flex items-center justify-between border-b border-slate-100 bg-slate-50 px-3.5 py-2">
                    <span class="text-[10px] font-extrabold uppercase tracking-wider text-slate-600">
                      <i class="fa-solid fa-ruler-combined mr-1 text-indigo-500"></i>Bảng size hỗ trợ may &amp; Định mức vải (<?= count($lbSizeChart) ?> size)
                    </span>
                  </div>
                  <?php if (!empty($lbSizeChart)): ?>
                    <div class="overflow-x-auto">
                      <table class="w-full text-left text-[11px]">
                        <thead class="bg-slate-50/70 text-[10px] font-bold uppercase text-slate-400 border-b border-slate-100">
                          <tr>
                            <th class="px-3.5 py-2">Size</th>
                            <th class="px-3.5 py-2">Chiều cao</th>
                            <th class="px-3.5 py-2">Cân nặng</th>
                            <th class="px-3.5 py-2 text-right">Định mức vải</th>
                            <th class="px-3.5 py-2 text-right">Ước tính giá khách trả</th>
                          </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                          <?php foreach ($lbSizeChart as $sz): ?>
                            <?php
                              $szMeters = (float) ($sz['SoMetVai'] ?? 0);
                              $estTotal = ($lbPricePerM * $szMeters) + $lbFee;
                            ?>
                            <tr>
                              <td class="px-3.5 py-1.5 font-extrabold text-slate-900"><?= htmlspecialchars((string) ($sz['SizeCode'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                              <td class="px-3.5 py-1.5 text-slate-600"><?= (int) ($sz['ChieuCaoTuCm'] ?? 0) ?>–<?= (int) ($sz['ChieuCaoDenCm'] ?? 0) ?> cm</td>
                              <td class="px-3.5 py-1.5 text-slate-600"><?= (int) ($sz['CanNangTuKg'] ?? 0) ?>–<?= (int) ($sz['CanNangDenKg'] ?? 0) ?> kg</td>
                              <td class="px-3.5 py-1.5 text-right font-bold text-indigo-700"><?= number_format($szMeters, 1, ',', '.') ?> m</td>
                              <td class="px-3.5 py-1.5 text-right font-bold text-slate-900"><?= $estTotal > 0 ? number_format($estTotal, 0, ',', '.') . '₫' : '—' ?></td>
                            </tr>
                          <?php endforeach; ?>
                        </tbody>
                      </table>
                    </div>
                  <?php else: ?>
                    <div class="px-3.5 py-2.5 text-xs text-slate-400">Chưa khai báo bảng size chi tiết.</div>
                  <?php endif; ?>
                </div>
              </div>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>

  <!-- Danh sách & Lịch sử toàn bộ bài Lookbook đối tác đã đăng -->
  <?php
    $lbHistory = is_array($lookbookHistory ?? null) ? $lookbookHistory : [];
    $lbCountApproved = 0;
    $lbCountPending = 0;
    $lbCountRejected = 0;
    foreach ($lbHistory as $lbRow) {
        $lbSt = (string) ($lbRow['TrangThaiDuyet'] ?? 'Đã duyệt');
        if ($lbSt === 'Chờ duyệt') $lbCountPending++;
        elseif ($lbSt === 'Từ chối') $lbCountRejected++;
        else $lbCountApproved++;
    }
  ?>
  <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm" id="lich-su-lookbook">
    <div class="flex flex-col gap-3 border-b border-slate-100 bg-slate-50/60 p-4 lg:flex-row lg:items-center lg:justify-between">
      <div>
        <h3 class="font-bold text-slate-900"><i class="fa-solid fa-images mr-2 text-indigo-600"></i>Danh sách bài Lookbook đã đăng (<?= count($lbHistory) ?>)</h3>
        <p class="mt-1 text-xs text-slate-500">Lưu lại toàn bộ các mẫu Lookbook thợ may gửi lên (gồm Đã duyệt, Chờ duyệt và Từ chối kèm lý do) để đối soát.</p>
      </div>
      <div class="flex flex-wrap items-center gap-1.5" id="lookbookHistoryTabs">
        <button type="button" data-lb-filter="all" class="lb-hist-tab rounded-lg bg-slate-900 px-2.5 py-1.5 text-[11px] font-bold text-white">Tất cả (<?= count($lbHistory) ?>)</button>
        <button type="button" data-lb-filter="Đã duyệt" class="lb-hist-tab rounded-lg bg-emerald-50 border border-emerald-200 px-2.5 py-1.5 text-[11px] font-bold text-emerald-700 hover:bg-emerald-100">Đã duyệt (<?= $lbCountApproved ?>)</button>
        <button type="button" data-lb-filter="Chờ duyệt" class="lb-hist-tab rounded-lg bg-amber-50 border border-amber-200 px-2.5 py-1.5 text-[11px] font-bold text-amber-700 hover:bg-amber-100">Chờ duyệt (<?= $lbCountPending ?>)</button>
        <button type="button" data-lb-filter="Từ chối" class="lb-hist-tab rounded-lg bg-rose-50 border border-rose-200 px-2.5 py-1.5 text-[11px] font-bold text-rose-700 hover:bg-rose-100">Từ chối (<?= $lbCountRejected ?>)</button>
      </div>
    </div>

    <?php if (empty($lbHistory)): ?>
      <div class="p-8 text-center text-sm text-slate-400">Chưa có bài Lookbook nào được đăng trong hệ thống.</div>
    <?php else: ?>
      <div class="overflow-x-auto max-h-[520px] overflow-y-auto">
        <table class="w-full text-left text-xs">
          <thead class="sticky top-0 z-10 border-b border-slate-200 bg-slate-50 text-[10px] font-bold uppercase tracking-wider text-slate-500">
            <tr>
              <th class="p-3.5 pl-4">MẪU LOOKBOOK</th>
              <th class="p-3.5">THỢ MAY ĐĂNG BÀI</th>
              <th class="p-3.5">VẢI GẮN THẺ &amp; ĐỊNH MỨC</th>
              <th class="p-3.5 text-right whitespace-nowrap">CÔNG MAY</th>
              <th class="p-3.5 text-center whitespace-nowrap">TRẠNG THÁI &amp; LÝ DO</th>
              <th class="p-3.5 pr-4 text-right whitespace-nowrap">THAO TÁC</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100 bg-white" id="lookbookHistoryBody">
            <?php foreach ($lbHistory as $lbItem): ?>
              <?php
                $lbSt = (string) ($lbItem['TrangThaiDuyet'] ?? 'Đã duyệt');
                $lbImg = trim((string) ($lbItem['URLHinhAnh'] ?? ''));
                $lbBadgeCls = $lbSt === 'Chờ duyệt'
                    ? 'border-amber-200 bg-amber-50 text-amber-700'
                    : ($lbSt === 'Từ chối'
                        ? 'border-rose-200 bg-rose-50 text-rose-700'
                        : 'border-emerald-200 bg-emerald-50 text-emerald-700');
                $lbFee = (float) ($lbItem['GiaCongMay'] ?? 0);
                $lbRejectReason = trim((string) ($lbItem['LyDoTuChoi'] ?? ''));
                $lbDetailPayload = [
                    'id' => (int) ($lbItem['MaLookBook'] ?? 0),
                    'name' => (string) ($lbItem['TenLookBook'] ?? 'Lookbook'),
                    'category' => (string) ($lbItem['DanhMuc'] ?? 'Lookbook'),
                    'image' => $lbImg ?: '/hinhanh/fabric-cotton-beige.jpg',
                    'status' => $lbSt,
                    'rejectReason' => $lbRejectReason,
                    'desc' => trim((string) ($lbItem['MoTa'] ?? '')),
                    'fee' => $lbFee,
                    'fabricCode' => (string) (($lbItem['MaVaiCode'] ?? '') ?: 'Chưa gắn mã'),
                    'fabricName' => (string) ($lbItem['TenSP'] ?? ''),
                    'fabricColor' => (string) ($lbItem['MauSac'] ?? ''),
                    'fabricWidth' => (string) ($lbItem['ChatLieuSize'] ?? ''),
                    'fabricPrice' => (float) ($lbItem['DonGiaVai'] ?? 0),
                    'fabricStock' => (float) ($lbItem['SoMetTon'] ?? 0),
                    'tailorShop' => (string) (($lbItem['TenTiemMay'] ?? '') ?: ($lbItem['TenNV'] ?? 'Thợ may')),
                    'tailorName' => (string) ($lbItem['TenNV'] ?? ''),
                    'tailorSdt' => (string) ($lbItem['SDT'] ?? ''),
                    'tailorRank' => (string) ($lbItem['CapBac'] ?? ''),
                    'tailorRef' => (string) ($lbItem['AffiliateCode'] ?? ''),
                    'createdAt' => !empty($lbItem['NgayDang']) ? date('d/m/Y H:i', strtotime((string) $lbItem['NgayDang'])) : '',
                    'reviewedAt' => !empty($lbItem['NgayDuyet']) ? date('d/m/Y H:i', strtotime((string) $lbItem['NgayDuyet'])) : '',
                    'sizeChart' => is_array($lbItem['SizeChart'] ?? null) ? $lbItem['SizeChart'] : [],
                ];
              ?>
              <tr class="lb-hist-row hover:bg-slate-50/70 transition" data-lb-status="<?= htmlspecialchars($lbSt, ENT_QUOTES, 'UTF-8') ?>">
                <td class="p-3.5 pl-4">
                  <div class="flex items-center gap-3 min-w-[200px]">
                    <img src="<?= htmlspecialchars($lbImg ?: '/hinhanh/fabric-cotton-beige.jpg', ENT_QUOTES, 'UTF-8') ?>" alt="Lookbook" loading="lazy"
                         class="h-12 w-10 shrink-0 rounded-lg border border-slate-200 object-cover bg-slate-100 cursor-pointer"
                         onclick="openAdminImageLightbox(this.src, <?= htmlspecialchars(json_encode('#LB-' . (int) $lbItem['MaLookBook'] . ' · ' . ($lbItem['TenLookBook'] ?? '')), ENT_QUOTES, 'UTF-8') ?>)"
                         onerror="this.src='/hinhanh/fabric-cotton-beige.jpg'">
                    <div class="min-w-0">
                      <div class="font-bold text-slate-900 truncate max-w-[220px]" title="<?= htmlspecialchars((string) ($lbItem['TenLookBook'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                        <?= htmlspecialchars((string) ($lbItem['TenLookBook'] ?? 'Lookbook'), ENT_QUOTES, 'UTF-8') ?>
                      </div>
                      <div class="mt-0.5 flex items-center gap-1.5 text-[10px] text-slate-500">
                        <span class="font-mono font-bold text-slate-400">#LB-<?= (int) $lbItem['MaLookBook'] ?></span>
                        <span>&bull;</span>
                        <span><?= htmlspecialchars((string) ($lbItem['DanhMuc'] ?? 'Lookbook'), ENT_QUOTES, 'UTF-8') ?></span>
                      </div>
                    </div>
                  </div>
                </td>
                <td class="p-3.5">
                  <div class="font-bold text-slate-800"><?= htmlspecialchars((string) (($lbItem['TenTiemMay'] ?? '') ?: ($lbItem['TenNV'] ?? 'Thợ may')), ENT_QUOTES, 'UTF-8') ?></div>
                  <div class="text-[11px] text-slate-500">
                    <?= htmlspecialchars((string) ($lbItem['TenNV'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                    <?php if (!empty($lbItem['SDT'])): ?> · <?= htmlspecialchars((string) $lbItem['SDT'], ENT_QUOTES, 'UTF-8') ?><?php endif; ?>
                  </div>
                </td>
                <td class="p-3.5">
                  <span class="inline-block rounded border border-indigo-100 bg-indigo-50 px-2 py-0.5 font-mono text-[10px] font-bold text-indigo-700">
                    <?= htmlspecialchars((string) (($lbItem['MaVaiCode'] ?? '') ?: 'Chưa gắn mã'), ENT_QUOTES, 'UTF-8') ?>
                  </span>
                  <?php if (!empty($lbItem['TenSP'])): ?>
                    <div class="mt-0.5 text-[11px] text-slate-700 truncate max-w-[200px]"><?= htmlspecialchars((string) $lbItem['TenSP'], ENT_QUOTES, 'UTF-8') ?></div>
                  <?php endif; ?>
                  <?php if (!empty($lbItem['DinhLuongVai'])): ?>
                    <div class="text-[10px] text-slate-400"><?= htmlspecialchars((string) $lbItem['DinhLuongVai'], ENT_QUOTES, 'UTF-8') ?></div>
                  <?php endif; ?>
                </td>
                <td class="p-3.5 text-right whitespace-nowrap">
                  <?php if ($lbFee > 0): ?>
                    <span class="font-extrabold text-emerald-700"><?= number_format($lbFee, 0, ',', '.') ?>₫</span>
                  <?php else: ?>
                    <span class="text-[11px] text-slate-400">Chỉ bán vải</span>
                  <?php endif; ?>
                </td>
                <td class="p-3.5 text-center">
                  <span class="inline-flex rounded-full border px-2.5 py-0.5 text-[10px] font-extrabold <?= $lbBadgeCls ?>">
                    <?= htmlspecialchars($lbSt, ENT_QUOTES, 'UTF-8') ?>
                  </span>
                  <?php if ($lbSt === 'Từ chối' && $lbRejectReason !== ''): ?>
                    <div class="mt-1 max-w-[220px] mx-auto rounded-lg bg-rose-50 border border-rose-100 px-2 py-1 text-[10px] text-rose-700 text-left leading-snug" title="<?= htmlspecialchars($lbRejectReason, ENT_QUOTES, 'UTF-8') ?>">
                      <strong>Lý do:</strong> <?= htmlspecialchars($lbRejectReason, ENT_QUOTES, 'UTF-8') ?>
                    </div>
                  <?php endif; ?>
                </td>
                <td class="p-3.5 pr-4 text-right whitespace-nowrap">
                  <div class="inline-flex items-center gap-1.5">
                    <button type="button"
                            data-lb-detail="<?= htmlspecialchars(json_encode($lbDetailPayload, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8') ?>"
                            onclick="openAdminLookbookDetailModal(this)"
                            class="inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-white hover:border-slate-900 hover:text-slate-900 px-2.5 py-1 text-[11px] font-bold text-slate-700 transition">
                      <i class="fa-regular fa-eye text-[10px]"></i> Chi tiết
                    </button>
                    <?php if ($lbSt === 'Đã duyệt'): ?>
                      <a href="/index.php?module=lookbook&amp;tab=lookbook" target="_blank"
                         class="inline-flex items-center gap-1 rounded-lg border border-indigo-200 bg-indigo-50 hover:bg-indigo-600 hover:text-white px-2.5 py-1 text-[11px] font-bold text-indigo-700 transition">
                        <i class="fa-solid fa-arrow-up-right-from-square text-[10px]"></i> Lookbook
                      </a>
                    <?php endif; ?>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </section>

      <!-- Modal nhập Lý do từ chối bài Lookbook -->
      <div id="rejectLookbookModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/60 backdrop-blur-sm p-4" onclick="if(event.target===this) closeRejectLookbookModal()">
        <div class="w-full max-w-lg rounded-2xl bg-white shadow-2xl border border-slate-200 overflow-hidden">
          <div class="flex items-start justify-between gap-3 border-b border-slate-100 bg-rose-50/70 px-5 py-4">
            <div>
              <h3 class="text-base font-extrabold text-rose-900 flex items-center gap-2">
                <i class="fa-solid fa-ban text-rose-600"></i> Từ chối bài Lookbook
              </h3>
              <p id="rejectLookbookSubtitle" class="mt-0.5 text-xs text-rose-700"></p>
            </div>
            <button type="button" onclick="closeRejectLookbookModal()" class="w-8 h-8 rounded-lg text-slate-500 hover:bg-white flex items-center justify-center">
              <i class="fa-solid fa-xmark"></i>
            </button>
          </div>
          <form method="post" action="<?= htmlspecialchars($routerUrl, ENT_QUOTES, 'UTF-8') ?>" class="p-5 space-y-4">
            <input type="hidden" name="action" value="rejectLookbook">
            <input type="hidden" name="ma_lookbook" id="rejectLookbookIdInput" value="">
            <div>
              <div class="text-[11px] font-bold text-slate-600 mb-2">Chọn nhanh lý do phổ biến (hoặc tự nhập bên dưới):</div>
              <div class="flex flex-wrap gap-1.5">
                <?php
                  $quickReasons = [
                    'Hình ảnh bị mờ / ánh sáng tối, vui lòng chụp lại ảnh thành phẩm rõ nét hơn.',
                    'Ảnh thành phẩm không khớp với chất liệu hoặc màu vải gắn thẻ.',
                    'Thông tin mô tả form dáng hoặc bảng size chưa đầy đủ.',
                    'Giá công may chưa hợp lý với phân khúc sản phẩm của cửa hàng.',
                  ];
                  foreach ($quickReasons as $qr):
                ?>
                  <button type="button"
                          onclick="fillRejectLookbookReason(<?= htmlspecialchars(json_encode($qr, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8') ?>)"
                          class="rounded-lg border border-slate-200 bg-slate-50 hover:border-rose-300 hover:bg-rose-50 hover:text-rose-700 px-2.5 py-1 text-[11px] font-semibold text-slate-700 text-left transition">
                    <?= htmlspecialchars($qr, ENT_QUOTES, 'UTF-8') ?>
                  </button>
                <?php endforeach; ?>
              </div>
            </div>
            <div>
              <label for="rejectLookbookReasonInput" class="block text-xs font-bold text-slate-700 mb-1.5">
                Lý do từ chối gửi tới Thợ may <span class="text-rose-500">*</span>
              </label>
              <textarea id="rejectLookbookReasonInput" name="ly_do_tu_choi" rows="3" required maxlength="500"
                        placeholder="Nhập lý do cụ thể để thợ may biết và chỉnh sửa lại mẫu..."
                        class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-xs text-slate-900 focus:border-rose-500 focus:outline-none focus:ring-2 focus:ring-rose-200"></textarea>
            </div>
            <div class="flex items-center justify-end gap-2 pt-1">
              <button type="button" onclick="closeRejectLookbookModal()" class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-xs font-bold text-slate-700 hover:bg-slate-50">Hủy</button>
              <button type="submit" class="rounded-xl bg-rose-600 hover:bg-rose-700 px-4 py-2 text-xs font-extrabold text-white shadow-sm">
                <i class="fa-solid fa-paper-plane mr-1"></i> Xác nhận từ chối
              </button>
            </div>
          </form>
        </div>
      </div>

      <!-- Modal xem chi tiết đầy đủ 1 bài Lookbook trong lịch sử -->
      <div id="adminLookbookDetailModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/60 backdrop-blur-sm p-4" onclick="if(event.target===this) closeAdminLookbookDetailModal()">
        <div class="w-full max-w-3xl max-h-[90vh] overflow-y-auto rounded-2xl bg-white shadow-2xl border border-slate-200">
          <div class="sticky top-0 z-10 flex items-center justify-between border-b border-slate-100 bg-white/95 backdrop-blur px-5 py-4">
            <div id="adminLbDetailTitle" class="text-base font-extrabold text-slate-900">Chi tiết bài Lookbook</div>
            <button type="button" onclick="closeAdminLookbookDetailModal()" class="w-8 h-8 rounded-lg text-slate-500 hover:bg-slate-100 flex items-center justify-center">
              <i class="fa-solid fa-xmark"></i>
            </button>
          </div>
          <div id="adminLbDetailBody" class="p-5"></div>
        </div>
      </div>

      <!-- Lightbox phóng to ảnh Lookbook -->
      <div id="adminImageLightbox" class="fixed inset-0 z-[60] hidden items-center justify-center bg-slate-950/85 backdrop-blur-sm p-4" onclick="if(event.target===this) closeAdminImageLightbox()">
        <div class="relative max-w-2xl w-full text-center">
          <button type="button" onclick="closeAdminImageLightbox()" class="absolute -top-10 right-0 text-white/80 hover:text-white text-sm font-bold flex items-center gap-1">
            <i class="fa-solid fa-xmark text-lg"></i> Đóng
          </button>
          <img id="adminLightboxImg" src="" alt="Preview" class="max-h-[80vh] mx-auto rounded-2xl shadow-2xl border border-white/15 object-contain bg-slate-900">
          <div id="adminLightboxCaption" class="mt-3 text-xs font-bold text-white/90"></div>
        </div>
      </div>

      <script>
        function openRejectLookbookModal(id, name, tailorShop) {
          const modal = document.getElementById('rejectLookbookModal');
          if (!modal) return;
          document.getElementById('rejectLookbookIdInput').value = String(id);
          document.getElementById('rejectLookbookSubtitle').textContent = '#LB-' + id + ' · ' + name + ' (Thợ may: ' + tailorShop + ')';
          const ta = document.getElementById('rejectLookbookReasonInput');
          if (ta) { ta.value = ''; setTimeout(() => ta.focus(), 50); }
          modal.classList.remove('hidden');
          modal.classList.add('flex');
        }
        function closeRejectLookbookModal() {
          const modal = document.getElementById('rejectLookbookModal');
          if (!modal) return;
          modal.classList.add('hidden');
          modal.classList.remove('flex');
        }
        function fillRejectLookbookReason(text) {
          const ta = document.getElementById('rejectLookbookReasonInput');
          if (ta) { ta.value = text; ta.focus(); }
        }
        function openAdminImageLightbox(src, caption) {
          const modal = document.getElementById('adminImageLightbox');
          if (!modal) return;
          document.getElementById('adminLightboxImg').src = src || '/hinhanh/fabric-cotton-beige.jpg';
          document.getElementById('adminLightboxCaption').textContent = caption || '';
          modal.classList.remove('hidden');
          modal.classList.add('flex');
        }
        function closeAdminImageLightbox() {
          const modal = document.getElementById('adminImageLightbox');
          if (!modal) return;
          modal.classList.add('hidden');
          modal.classList.remove('flex');
        }
        function openAdminLookbookDetailModal(btn) {
          const modal = document.getElementById('adminLookbookDetailModal');
          const titleEl = document.getElementById('adminLbDetailTitle');
          const bodyEl = document.getElementById('adminLbDetailBody');
          if (!modal || !bodyEl) return;
          let d = {};
          try { d = JSON.parse(btn.getAttribute('data-lb-detail') || '{}'); } catch (_) { return; }
          const esc = (s) => String(s ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
          const fmt = (n) => Number(n || 0).toLocaleString('vi-VN') + '₫';
          titleEl.textContent = '#LB-' + (d.id || '') + ' · ' + (d.name || 'Lookbook');
          const stCls = d.status === 'Chờ duyệt'
            ? 'bg-amber-50 text-amber-700 border-amber-200'
            : (d.status === 'Từ chối' ? 'bg-rose-50 text-rose-700 border-rose-200' : 'bg-emerald-50 text-emerald-700 border-emerald-200');
          const sizeRows = (Array.isArray(d.sizeChart) && d.sizeChart.length)
            ? d.sizeChart.map(sz => {
                const m = Number(sz.SoMetVai || 0);
                const est = (Number(d.fabricPrice || 0) * m) + Number(d.fee || 0);
                return `<tr class="border-t border-slate-100">
                  <td class="px-3 py-1.5 font-extrabold text-slate-900">${esc(sz.SizeCode)}</td>
                  <td class="px-3 py-1.5 text-slate-600">${Number(sz.ChieuCaoTuCm||0)}–${Number(sz.ChieuCaoDenCm||0)} cm</td>
                  <td class="px-3 py-1.5 text-slate-600">${Number(sz.CanNangTuKg||0)}–${Number(sz.CanNangDenKg||0)} kg</td>
                  <td class="px-3 py-1.5 text-right font-bold text-indigo-700">${m.toFixed(1).replace('.', ',')} m</td>
                  <td class="px-3 py-1.5 text-right font-bold text-slate-900">${est > 0 ? fmt(est) : '—'}</td>
                </tr>`;
              }).join('')
            : `<tr><td colspan="5" class="px-3 py-3 text-center text-slate-400">Chưa khai báo bảng size.</td></tr>`;

          bodyEl.innerHTML = `
            <div class="grid grid-cols-1 md:grid-cols-12 gap-5">
              <div class="md:col-span-5">
                <img src="${esc(d.image)}" alt="${esc(d.name)}" class="w-full rounded-xl border border-slate-200 object-cover aspect-[3/4] bg-slate-100" onerror="this.src='/hinhanh/fabric-cotton-beige.jpg'">
                <div class="mt-2.5 flex flex-wrap gap-1.5 text-[11px]">
                  <span class="rounded-full border px-2.5 py-0.5 font-extrabold ${stCls}">${esc(d.status)}</span>
                  <span class="rounded-full bg-slate-100 px-2.5 py-0.5 font-bold text-slate-700">${esc(d.category)}</span>
                </div>
                ${d.createdAt ? `<div class="mt-1.5 text-[11px] text-slate-400">Đăng lúc: ${esc(d.createdAt)}${d.reviewedAt ? ' · Duyệt lúc: ' + esc(d.reviewedAt) : ''}</div>` : ''}
              </div>
              <div class="md:col-span-7 space-y-3.5 text-xs">
                ${d.status === 'Từ chối' && d.rejectReason ? `
                  <div class="rounded-xl border border-rose-200 bg-rose-50 p-3 text-rose-800">
                    <div class="font-extrabold text-[11px] uppercase tracking-wider text-rose-600 mb-0.5"><i class="fa-solid fa-circle-exclamation mr-1"></i>Lý do từ chối</div>
                    <div>${esc(d.rejectReason)}</div>
                  </div>
                ` : ''}
                <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-3 space-y-1">
                  <div class="text-[10px] font-extrabold uppercase tracking-wider text-slate-400">Thợ may</div>
                  <div class="font-extrabold text-slate-900 text-sm">${esc(d.tailorShop)}</div>
                  <div class="text-slate-600">${esc(d.tailorName)}${d.tailorSdt ? ' · ' + esc(d.tailorSdt) : ''}${d.tailorRef ? ' · Ref: ' + esc(d.tailorRef) : ''}</div>
                </div>
                <div class="rounded-xl border border-indigo-100 bg-indigo-50/40 p-3 space-y-1">
                  <div class="text-[10px] font-extrabold uppercase tracking-wider text-indigo-500">Vải gắn thẻ &amp; Công may</div>
                  <div class="font-bold text-slate-900"><span class="font-mono text-indigo-700">${esc(d.fabricCode)}</span> — ${esc(d.fabricName)}</div>
                  <div class="text-slate-600">Màu: <strong>${esc(d.fabricColor || '—')}</strong> · ${esc(d.fabricWidth || 'Khổ chuẩn')} · Tồn kho: <strong>${Number(d.fabricStock || 0).toFixed(1).replace('.', ',')}m</strong></div>
                  <div class="text-slate-700">Giá vải: <strong>${fmt(d.fabricPrice)}/m</strong> · Công may: <strong class="text-emerald-700">${Number(d.fee || 0) > 0 ? fmt(d.fee) : 'Chỉ bán vải (0₫)'}</strong></div>
                </div>
                <div class="rounded-xl border border-slate-200 bg-white p-3">
                  <div class="text-[10px] font-extrabold uppercase tracking-wider text-slate-400 mb-1">Mô tả mẫu</div>
                  <div class="text-slate-700 leading-relaxed whitespace-pre-line">${d.desc ? esc(d.desc) : '<span class="italic text-slate-400">Không có mô tả.</span>'}</div>
                </div>
                <div class="rounded-xl border border-slate-200 overflow-hidden">
                  <div class="bg-slate-50 px-3 py-2 text-[10px] font-extrabold uppercase tracking-wider text-slate-600">Bảng Size &amp; Định mức vải</div>
                  <table class="w-full text-left text-[11px]">
                    <thead class="bg-slate-50/50 text-[10px] text-slate-400">
                      <tr><th class="px-3 py-1.5">Size</th><th class="px-3 py-1.5">Cao</th><th class="px-3 py-1.5">Nặng</th><th class="px-3 py-1.5 text-right">Vải</th><th class="px-3 py-1.5 text-right">Tổng dự kiến</th></tr>
                    </thead>
                    <tbody>${sizeRows}</tbody>
                  </table>
                </div>
              </div>
            </div>
          `;
          modal.classList.remove('hidden');
          modal.classList.add('flex');
        }
        function closeAdminLookbookDetailModal() {
          const modal = document.getElementById('adminLookbookDetailModal');
          if (!modal) return;
          modal.classList.add('hidden');
          modal.classList.remove('flex');
        }
        (function () {
          const tabs = document.getElementById('lookbookHistoryTabs');
          const rows = document.querySelectorAll('.lb-hist-row');
          if (!tabs || !rows.length) return;
          tabs.addEventListener('click', function (e) {
            const btn = e.target.closest('[data-lb-filter]');
            if (!btn) return;
            const filter = btn.getAttribute('data-lb-filter');
            tabs.querySelectorAll('.lb-hist-tab').forEach(function (t) {
              const act = t === btn;
              t.classList.toggle('bg-slate-900', act);
              t.classList.toggle('text-white', act);
              t.classList.toggle('ring-2', act);
              t.classList.toggle('ring-slate-900/20', act);
            });
            rows.forEach(function (row) {
              const st = row.getAttribute('data-lb-status') || '';
              row.classList.toggle('hidden', filter !== 'all' && st !== filter);
            });
          });
        })();
      </script>
</section>

<section class="space-y-4 rounded-xl border border-indigo-100 bg-indigo-50/40 p-3 sm:p-4 <?= ($activeAdminPage ?? 'admin-overview') === 'quan-ly-rut-tien' ? '' : 'hidden' ?>" data-admin-page="quan-ly-rut-tien" id="quan-ly-rut-tien">
  <div class="flex flex-col gap-1 px-1">
    <h3 class="text-lg font-bold text-slate-900"><i class="fa-solid fa-money-bill-transfer mr-2 text-indigo-600"></i>Quản lý yêu cầu rút tiền</h3>
    <p class="text-xs text-slate-600">Bấm duyệt để QR hiện ngay bên dưới, quét bằng app ngân hàng và xác nhận chuyển. Webhook sẽ tự cập nhật hoàn tất và đưa vào sổ giao dịch.</p>
  </div>
  <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm" id="bang-rut-tien">
    <div class="flex flex-col gap-2 border-b border-slate-100 bg-slate-50/60 p-4 sm:flex-row sm:items-center sm:justify-between">
      <div>
        <h3 class="font-bold text-slate-900"><i class="fa-solid fa-wallet mr-2 text-indigo-600"></i>Duyệt lệnh rút tiền thợ may</h3>
        <p class="mt-1 text-xs text-slate-500">Các lệnh mới. Bấm nút để tạo QR và chuyển khoản ngay trong luồng này.</p>
      </div>
      <span class="w-fit rounded-full border border-amber-200 bg-amber-50 px-2.5 py-1 text-xs font-bold text-amber-700"><?= count($pendingWithdrawals ?? []) ?> lệnh chờ duyệt</span>
    </div>
    <?php if (empty($pendingWithdrawals)): ?>
      <div class="p-8 text-center text-sm text-slate-400"><i class="fa-solid fa-circle-check mb-2 block text-2xl text-emerald-500"></i>Không có lệnh rút tiền nào đang chờ xử lý.</div>
    <?php else: ?>
      <div class="overflow-x-auto">
        <table class="w-full text-left text-xs">
          <thead class="border-b border-slate-100 bg-slate-50 text-slate-600"><tr><th class="p-3.5 pl-5">THỢ MAY / THỤ HƯỞNG</th><th class="p-3.5">SỐ TIỀN</th><th class="p-3.5">HÌNH THỨC</th><th class="p-3.5">NGÀY GỬI</th><th class="p-3.5 pr-5 text-right">THAO TÁC</th></tr></thead>
          <tbody class="divide-y divide-slate-100">
            <?php foreach ($pendingWithdrawals as $withdrawal): ?>
              <tr class="hover:bg-slate-50/70">
                <td class="p-3.5 pl-5"><div class="text-sm font-bold text-slate-900"><?= htmlspecialchars((string) (($withdrawal['TenTiemMay'] ?? '') ?: ($withdrawal['TenNV'] ?? 'Thợ may')), ENT_QUOTES, 'UTF-8') ?></div><div class="mt-1 text-[11px] text-slate-500"><?= htmlspecialchars((string) ($withdrawal['ThongTinNhan'] ?? ''), ENT_QUOTES, 'UTF-8') ?></div><?php if (!empty($withdrawal['SoTaiKhoan'])): ?><div class="text-[11px] text-slate-400"><?= htmlspecialchars((string) ($withdrawal['NganHang'] ?? ''), ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars((string) $withdrawal['SoTaiKhoan'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?></td>
                <td class="whitespace-nowrap p-3.5"><span class="text-sm font-extrabold text-slate-900"><?= number_format((float) $withdrawal['SoTien'], 0, ',', '.') ?>₫</span><div class="mt-1 text-[11px] text-slate-500">Ví: <?= number_format((float) ($withdrawal['SoTienHoaHong'] ?? 0), 0, ',', '.') ?>₫</div></td>
                <td class="whitespace-nowrap p-3.5"><?php if (($withdrawal['HinhThuc'] ?? '') === 'MuaVaiAura'): ?><span class="rounded-full border border-purple-200 bg-purple-50 px-2.5 py-1 text-[11px] font-bold text-purple-700">Đổi voucher vải (+10%)</span><?php else: ?><span class="rounded-full border border-blue-200 bg-blue-50 px-2.5 py-1 text-[11px] font-bold text-blue-700">Chuyển khoản ngân hàng</span><?php endif; ?></td>
                <td class="whitespace-nowrap p-3.5 text-slate-500"><?= htmlspecialchars((string)($withdrawal['NgayTao'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
                <td class="p-3.5 pr-5"><div class="flex justify-end gap-2">
                  <?php $isVoucherEx = (($withdrawal['HinhThuc'] ?? '') === 'MuaVaiAura'); ?>
                  <form method="post" action="<?= htmlspecialchars($routerUrl, ENT_QUOTES, 'UTF-8') ?>" onsubmit="return confirm('<?= $isVoucherEx ? 'Duyệt đổi ví sang Voucher mua vải (+10%) và trừ số dư ngay?' : 'Duyệt lệnh và tạo mã VietQR chuyển khoản cho thợ may?' ?>')"><input type="hidden" name="action" value="approveWithdrawal"><input type="hidden" name="ma_yeu_cau" value="<?= (int) $withdrawal['MaYeuCau'] ?>"><button type="submit" class="whitespace-nowrap rounded-lg bg-slate-900 px-3 py-2 text-xs font-bold text-white hover:bg-indigo-600 transition"><i class="fa-solid <?= $isVoucherEx ? 'fa-ticket text-amber-300' : 'fa-qrcode text-emerald-400' ?> mr-1.5"></i><?= $isVoucherEx ? 'Duyệt & Xuất Voucher (+10%)' : 'Duyệt & Tạo mã VietQR' ?></button></form>
                  <form method="post" action="<?= htmlspecialchars($routerUrl, ENT_QUOTES, 'UTF-8') ?>" onsubmit="const reason=prompt('Nhập lý do từ chối yêu cầu:'); if(reason===null || !reason.trim()) return false; this.elements['ly_do_tu_choi'].value=reason; return true"><input type="hidden" name="action" value="rejectWithdrawal"><input type="hidden" name="ma_yeu_cau" value="<?= (int) $withdrawal['MaYeuCau'] ?>"><input type="hidden" name="ly_do_tu_choi" value=""><button type="submit" class="whitespace-nowrap rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-bold text-slate-600 hover:bg-rose-50 hover:text-rose-600">Từ chối</button></form>
                </div></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </section>

  <section class="overflow-hidden rounded-xl border border-indigo-200 bg-white shadow-sm" id="bang-cho-chuyen">
    <div class="flex flex-col gap-2 border-b border-indigo-100 bg-indigo-50/60 p-4 sm:flex-row sm:items-center sm:justify-between">
      <div>
        <h3 class="font-bold text-slate-900"><i class="fa-solid fa-qrcode mr-2 text-indigo-600"></i>Mã VietQR Chuyển Khoản Cho Thợ May</h3>
        <p class="mt-1 text-xs text-slate-600">Mã VietQR hiện ngay sau khi Admin duyệt lệnh. Quét chuyển khoản bằng app ngân hàng (tự động chốt qua SePay Webhook hoặc bấm <strong>Xác nhận đã chuyển khoản</strong> để ghi sổ ngay khi demo).</p>
      </div>
      <span class="w-fit rounded-full border border-indigo-200 bg-white px-2.5 py-1 text-xs font-bold text-indigo-700"><?= count($awaitingTransferWithdrawals ?? []) ?> lệnh chờ chuyển</span>
    </div>
    <?php if (empty($awaitingTransferWithdrawals)): ?>
      <div class="p-7 text-center text-sm text-slate-400">Chưa có yêu cầu nào chờ chuyển khoản.</div>
    <?php else: ?>
      <div class="overflow-x-auto">
        <table class="w-full text-left text-xs">
          <thead class="border-b border-slate-100 bg-slate-50 text-slate-600"><tr><th class="p-3.5 pl-5">THỢ MAY / TÀI KHOẢN</th><th class="p-3.5">SỐ TIỀN</th><th class="p-3.5">QR CHUYỂN KHOẢN</th><th class="p-3.5 pr-5">TRẠNG THÁI</th></tr></thead>
          <tbody class="divide-y divide-slate-100">
            <?php foreach ($awaitingTransferWithdrawals as $withdrawal): ?>
              <tr class="align-top hover:bg-slate-50/70">
                <td class="p-3.5 pl-5"><div class="text-sm font-bold text-slate-900"><?= htmlspecialchars((string)(($withdrawal['TenTiemMay'] ?? '') ?: ($withdrawal['TenNV'] ?? 'Thợ may')), ENT_QUOTES, 'UTF-8') ?></div><div class="mt-1 text-[11px] text-slate-600">Đến: <?= htmlspecialchars((string)($withdrawal['NganHangNhan'] ?? ''), ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars((string)($withdrawal['SoTaiKhoanNhan'] ?? ''), ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars((string)($withdrawal['TenChuTaiKhoanNhan'] ?? ''), ENT_QUOTES, 'UTF-8') ?></div></td>
                <td class="whitespace-nowrap p-3.5 text-sm font-extrabold text-slate-900"><?= number_format((float)$withdrawal['SoTien'], 0, ',', '.') ?>₫</td>
                <td class="p-3.5">
                  <?php $qrBank = AdminOperationsModel::getVietQrBankCode((string)($withdrawal['NganHangNhan'] ?? '')); $qrMemo = (string)($withdrawal['NoiDungChuyenKhoan'] ?? ''); ?>
                  <?php if ($qrBank && $qrMemo !== ''): ?>
                    <?php $qrUrl = 'https://img.vietqr.io/image/' . rawurlencode($qrBank) . '-' . rawurlencode((string)$withdrawal['SoTaiKhoanNhan']) . '-compact2.png?amount=' . (int)round((float)$withdrawal['SoTien']) . '&addInfo=' . rawurlencode($qrMemo) . '&accountName=' . rawurlencode((string)($withdrawal['TenChuTaiKhoanNhan'] ?? '')); ?>
                    <div class="flex flex-col sm:flex-row items-start sm:items-center gap-3">
                      <img src="<?= htmlspecialchars($qrUrl, ENT_QUOTES, 'UTF-8') ?>" alt="QR chuyển khoản yêu cầu #<?= (int)$withdrawal['MaYeuCau'] ?>" class="h-32 w-32 rounded-xl border border-slate-200 bg-white p-1 object-contain shadow-xs">
                      <div class="text-[11px] text-slate-600 space-y-1">
                        <div class="font-bold text-slate-900">Quét VietQR bằng App Ngân hàng</div>
                        <div>Nội dung CK: <span class="px-1.5 py-0.5 rounded bg-slate-100 font-mono font-bold text-slate-900"><?= htmlspecialchars($qrMemo, ENT_QUOTES, 'UTF-8') ?></span></div>
                        <div class="text-slate-500">Hoặc bấm nút bên phải sau khi đã chuyển khoản xong để trừ ví &amp; lưu Sổ chuyển tiền.</div>
                      </div>
                    </div>
                  <?php elseif ($qrMemo === ''): ?>
                    <form method="post" action="<?= htmlspecialchars($routerUrl, ENT_QUOTES, 'UTF-8') ?>"><input type="hidden" name="action" value="prepareWithdrawalQr"><input type="hidden" name="ma_yeu_cau" value="<?= (int)$withdrawal['MaYeuCau'] ?>"><button class="rounded-lg border border-indigo-200 bg-indigo-50 px-3 py-2 text-xs font-bold text-indigo-700"><i class="fa-solid fa-qrcode mr-1"></i>Tạo QR</button></form>
                  <?php else: ?><div class="text-xs text-rose-600">Chưa nhận diện được ngân hàng nhận. Hãy kiểm tra tên ngân hàng trong hồ sơ thợ may.</div><?php endif; ?>
                </td>
                <td class="p-3.5 pr-5 space-y-2">
                  <span class="inline-block rounded-full border border-indigo-200 bg-indigo-50 px-2.5 py-1 text-[11px] font-bold text-indigo-700">Chờ chuyển khoản</span>
                  <div class="text-[10px] text-slate-500">Duyệt: <?= htmlspecialchars((string)($withdrawal['NgayDuyet'] ?? ''), ENT_QUOTES, 'UTF-8') ?></div>
                  <form method="post" action="<?= htmlspecialchars($routerUrl, ENT_QUOTES, 'UTF-8') ?>" onsubmit="return confirm('Xác nhận đã chuyển khoản <?= number_format((float)$withdrawal['SoTien'], 0, ',', '.') ?>₫ cho thợ may? Hệ thống sẽ trừ số dư ví và lưu vào Sổ chuyển tiền.')">
                    <input type="hidden" name="action" value="confirmWithdrawalTransfer">
                    <input type="hidden" name="ma_yeu_cau" value="<?= (int)$withdrawal['MaYeuCau'] ?>">
                    <button type="submit" class="w-full whitespace-nowrap rounded-xl bg-emerald-600 hover:bg-emerald-700 px-3 py-2 text-[11px] font-extrabold text-white shadow-sm transition flex items-center justify-center gap-1.5">
                      <i class="fa-solid fa-circle-check"></i> Xác nhận đã chuyển khoản
                    </button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </section>

  <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm" id="lich-su-rut-tien">
    <div class="border-b border-slate-100 bg-slate-50/60 p-4">
      <h3 class="font-bold text-slate-900"><i class="fa-solid fa-clock-rotate-left mr-2 text-indigo-600"></i>Lịch sử xử lý rút tiền</h3>
      <p class="mt-1 text-xs text-slate-500">Tối đa 200 yêu cầu gần nhất, gồm đang chờ, đã hoàn tất và bị từ chối.</p>
    </div>
    <?php if (empty($withdrawalHistory)): ?>
      <div class="p-7 text-center text-sm text-slate-400">Chưa có lịch sử yêu cầu rút tiền.</div>
    <?php else: ?>
      <div class="overflow-x-auto">
        <table class="w-full text-left text-xs">
          <thead class="border-b border-slate-100 bg-slate-50 text-slate-600"><tr><th class="p-3.5 pl-5">MÃ / THỢ MAY</th><th class="p-3.5">SỐ TIỀN</th><th class="p-3.5">TRẠNG THÁI</th><th class="p-3.5">THÔNG TIN XỬ LÝ</th><th class="p-3.5 pr-5">NGÀY GỬI</th></tr></thead>
          <tbody class="divide-y divide-slate-100">
            <?php foreach ($withdrawalHistory as $item): ?>
              <?php $statusClass = in_array(($item['TrangThai'] ?? ''), ['Đã chuyển khoản', 'Mô phỏng hoàn tất'], true) ? 'border-emerald-200 bg-emerald-50 text-emerald-700' : ((($item['TrangThai'] ?? '') === 'Từ chối') ? 'border-rose-200 bg-rose-50 text-rose-700' : ((($item['TrangThai'] ?? '') === 'Chờ chuyển khoản') ? 'border-indigo-200 bg-indigo-50 text-indigo-700' : 'border-amber-200 bg-amber-50 text-amber-700')); ?>
              <tr class="align-top hover:bg-slate-50/70">
                <td class="p-3.5 pl-5"><div class="font-bold text-slate-900">#<?= (int)$item['MaYeuCau'] ?> · <?= htmlspecialchars((string)(($item['TenTiemMay'] ?? '') ?: ($item['TenNV'] ?? 'Thợ may')), ENT_QUOTES, 'UTF-8') ?></div><div class="mt-1 text-slate-500"><?= htmlspecialchars((string)($item['HinhThuc'] ?? ''), ENT_QUOTES, 'UTF-8') ?></div></td>
                <td class="whitespace-nowrap p-3.5 font-extrabold text-slate-900"><?= number_format((float)$item['SoTien'], 0, ',', '.') ?>₫</td>
                <td class="p-3.5"><span class="whitespace-nowrap rounded-full border px-2 py-1 text-[11px] font-bold <?= $statusClass ?>"><?= htmlspecialchars((string)$item['TrangThai'], ENT_QUOTES, 'UTF-8') ?></span></td>
                <td class="p-3.5 text-slate-500"><?php if (!empty($item['MaGiaoDich'])): ?><div>Mã GD: <?= htmlspecialchars((string)$item['MaGiaoDich'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?><?php if (!empty($item['LyDoTuChoi'])): ?><div>Lý do từ chối: <?= htmlspecialchars((string)$item['LyDoTuChoi'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?><?php if (!empty($item['NgayHoanTat'])): ?><div>Hoàn tất: <?= htmlspecialchars((string)$item['NgayHoanTat'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?><?php if (!empty($item['NgayTuChoi'])): ?><div>Từ chối: <?= htmlspecialchars((string)$item['NgayTuChoi'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?><?php if (empty($item['MaGiaoDich']) && empty($item['LyDoTuChoi']) && empty($item['NgayHoanTat']) && empty($item['NgayTuChoi'])): ?>—<?php endif; ?></td>
                <td class="whitespace-nowrap p-3.5 pr-5 text-slate-500"><?= htmlspecialchars((string)($item['NgayTao'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </section>

  <section class="overflow-hidden rounded-xl border border-emerald-200 bg-white shadow-sm" id="lich-su-chuyen-tien">
    <div class="border-b border-emerald-100 bg-emerald-50/50 p-4">
      <h3 class="font-bold text-slate-900"><i class="fa-solid fa-right-left mr-2 text-emerald-600"></i>Sổ chuyển tiền</h3>
      <p class="mt-1 text-xs text-slate-500">Lưu người nhận, số tiền, mã giao dịch ngân hàng và trạng thái đã xác nhận.</p>
    </div>
    <?php if (empty($transferHistory)): ?>
      <div class="p-7 text-center text-sm text-slate-400">Chưa có giao dịch chuyển tiền nào.</div>
    <?php else: ?>
      <div class="overflow-x-auto">
        <table class="w-full text-left text-xs">
          <thead class="border-b border-slate-100 bg-slate-50 text-slate-600"><tr><th class="p-3.5 pl-5">YÊU CẦU / MÃ CHUYỂN</th><th class="p-3.5">TỪ TÀI KHOẢN NGUỒN</th><th class="p-3.5">ĐẾN TÀI KHOẢN THỤ HƯỞNG</th><th class="p-3.5">SỐ TIỀN / TRẠNG THÁI</th><th class="p-3.5 pr-5">THỜI GIAN</th></tr></thead>
          <tbody class="divide-y divide-slate-100">
            <?php foreach ($transferHistory as $transfer): ?>
              <tr class="align-top hover:bg-slate-50/70">
                <td class="p-3.5 pl-5"><div class="font-bold text-slate-900">#<?= (int)$transfer['MaYeuCau'] ?> · <?= htmlspecialchars((string)(($transfer['TenTiemMay'] ?? '') ?: ($transfer['TenNV'] ?? 'Thợ may')), ENT_QUOTES, 'UTF-8') ?></div><div class="mt-1 font-mono text-indigo-700"><?= htmlspecialchars((string)$transfer['MaGiaoDich'], ENT_QUOTES, 'UTF-8') ?></div><?php if (!empty($transfer['MaThamChieuNganHang'])): ?><div class="mt-1 text-[10px] text-slate-500">Mã NH: <?= htmlspecialchars((string)$transfer['MaThamChieuNganHang'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?><span class="mt-1 inline-flex rounded-full border border-emerald-200 bg-emerald-50 px-2 py-0.5 text-[10px] font-bold text-emerald-700"><?= htmlspecialchars((string)$transfer['TrangThai'], ENT_QUOTES, 'UTF-8') ?></span></td>
                <td class="p-3.5"><?php if (!empty($transfer['NgayXacNhan'])): ?><div class="font-semibold text-slate-800"><?= htmlspecialchars((string)$transfer['NganHangNguon'], ENT_QUOTES, 'UTF-8') ?></div><div class="text-slate-500">****<?= htmlspecialchars(substr((string)$transfer['SoTaiKhoanNguon'], -4), ENT_QUOTES, 'UTF-8') ?></div><div class="text-[11px] text-slate-500"><?= htmlspecialchars((string)$transfer['TenChuNguon'], ENT_QUOTES, 'UTF-8') ?></div><?php else: ?><span class="text-slate-400">Sẽ nhận diện từ giao dịch ngân hàng</span><?php endif; ?></td>
                <td class="p-3.5"><div class="font-semibold text-slate-800"><?= htmlspecialchars((string)$transfer['NganHangNhan'], ENT_QUOTES, 'UTF-8') ?></div><div class="text-slate-500">****<?= htmlspecialchars(substr((string)$transfer['SoTaiKhoanNhan'], -4), ENT_QUOTES, 'UTF-8') ?></div><div class="text-[11px] text-slate-500"><?= htmlspecialchars((string)$transfer['TenChuTaiKhoanNhan'], ENT_QUOTES, 'UTF-8') ?></div></td>
                <td class="whitespace-nowrap p-3.5"><div class="font-extrabold text-slate-900"><?= number_format((float)$transfer['SoTien'], 0, ',', '.') ?>₫</div><div class="text-[10px] text-slate-500"><?= htmlspecialchars((string)$transfer['TrangThai'], ENT_QUOTES, 'UTF-8') ?></div></td>
                <td class="whitespace-nowrap p-3.5 pr-5 text-slate-500"><?= htmlspecialchars((string)($transfer['NgayXacNhan'] ?? $transfer['NgayTao']), ENT_QUOTES, 'UTF-8') ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </section>
</section>
