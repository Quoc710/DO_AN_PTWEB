# Tiệm Vải Online — Hệ Thống Bán Vải, Đặt May Thành Phẩm & Affiliate Thợ May

Website thương mại điện tử chuyên **bán vải cắt lẻ (`0.1m`) & bán sỉ (`≥ 15m`)**, kết hợp **Lookbook đặt may thành phẩm** và **Mạng lưới Đối tác Thợ May (Affiliate + Ví sổ cái)**.

- **Công nghệ**: PHP 8.2, MySQL 8.0, Tailwind CSS, Vanilla JavaScript, PHPMailer (SMTP Gmail), Docker Compose.
- **Kiến trúc**: 5 container Docker (`frontend`, `backend`, `mysql`, `order-scheduler`, `phpmyadmin`) + phân quyền 3 vai trò (**Khách hàng**, **Thợ may Affiliate**, **Quản trị viên Admin**) hỗ trợ đăng nhập độc lập nhiều tab cùng lúc.

---

## 1. Yêu cầu cài đặt

- [Docker Desktop](https://www.docker.com/products/docker-desktop/) (đang chạy ở trạng thái *Engine running*)
- [Git](https://git-scm.com/)

---

## 2. Hướng dẫn cài đặt & khởi chạy bằng Docker

### Bước 1: Clone repo và chuyển sang nhánh

```powershell
git clone https://github.com/Quoc710/DO_AN_PTWEB.git
cd DO_AN_PTWEB
git checkout feature/tiem-vai-online
```

### Bước 2: Tạo 2 file cấu hình local (không push lên Git)

```powershell
Copy-Item .env.docker.example .env.docker.local
Copy-Item .env.smtp.example .env.smtp.local
```

Sau đó mở 2 file vừa tạo để điền cấu hình:

1. **`.env.docker.local`** — Cấu hình tài khoản ngân hàng cửa hàng tạo mã **VietQR**:
   ```env
   BANK_ID=MBBANK
   BANK_NAME=MB Bank
   BANK_ACCOUNT=0123456789
   BANK_ACCOUNT_NAME=NGUYEN VAN A
   BANK_QR_TEMPLATE=compact2
   PAYMENT_DEMO_CONFIRM=true
   ```
2. **`.env.smtp.local`** — Cấu hình gửi email thật qua Gmail (dùng **Google App Password 16 ký tự**, không dùng mật khẩu Gmail thường; nếu để trống hệ thống sẽ hiển thị liên kết xác thực thử nghiệm):
   ```env
   APP_ENV=local
   APP_URL=http://localhost:8092
   MAIL_HOST=smtp.gmail.com
   MAIL_PORT=587
   MAIL_USER=your-email@gmail.com
   MAIL_PASS=your-16-char-app-password
   MAIL_FROM=your-email@gmail.com
   MAIL_FROM_NAME="Tiệm Vải Online"
   ```

### Bước 3: Khởi động hệ thống

```powershell
# Lần đầu tiên (hoặc sau khi sửa Dockerfile)
docker compose --env-file .env.docker.local --env-file .env.smtp.local up -d --build

# Những lần mở hằng ngày (khởi động nhanh trong vài giây)
docker compose --env-file .env.docker.local --env-file .env.smtp.local up -d

# Kiểm tra trạng thái 5 container (đảm bảo webadmin-mysql-1 báo healthy)
docker ps --format "table {{.Names}}\t{{.Status}}\t{{.Ports}}"
```

> **Một số lệnh hay dùng:**
> - Nạp lại biến môi trường sau khi sửa `.env.*.local`:
>   ```powershell
>   docker compose --env-file .env.docker.local --env-file .env.smtp.local up -d --force-recreate frontend backend order-scheduler
>   ```
> - Tắt hệ thống (giữ nguyên dữ liệu MySQL):
>   ```powershell
>   docker compose --env-file .env.docker.local --env-file .env.smtp.local down
>   ```
> - Xóa sạch database để cài lại từ đầu:
>   ```powershell
>   docker compose --env-file .env.docker.local --env-file .env.smtp.local down -v
>   ```

---

## 3. Đường dẫn truy cập nhanh & Tài khoản mặc định

| Khu vực | Đường dẫn | Ghi chú |
| :--- | :--- | :--- |
| **Cửa hàng vải (Storefront)** | `http://localhost:8092/` | Trang chủ, danh mục & chi tiết vải |
| **Lookbook Khách hàng** | `http://localhost:8092/?module=lookbook&tab=lookbook` | Thành phẩm của Thợ may & đặt may theo size |
| **Đăng nhập** | `http://localhost:8092/?module=auth` | Dùng chung cho Khách / Thợ may / Admin |
| **Đăng ký tài khoản** | `http://localhost:8092/?module=register` | Chọn vai trò Khách hàng hoặc Đối tác Thợ may |
| **Cổng Thợ May (Affiliate)** | `http://localhost:8092/?module=lookbook&tab=tailor` | Link giới thiệu, đăng Lookbook, đơn may, ví & rút tiền |
| **Trung tâm Quản trị Admin** | `http://localhost:8092/?module=admin` | 10 trang điều hành riêng biệt theo sidebar |
| **Đơn hàng của tôi** | `http://localhost:8092/?module=don-hang` | Theo dõi vận đơn, hóa đơn, hủy đơn & khiếu nại |
| **phpMyAdmin (MySQL)** | `http://localhost:8093` | Xem/quản lý CSDL trực tiếp (host port `3308`) |

- **Tài khoản Admin mặc định**: `admin` / `Admin@123`
- **Hỗ trợ đa tab cùng trình duyệt**: Mỗi tab trình duyệt tự ghim phiên riêng (`&_as=tk_...` / `&_as=kh_...`), bạn có thể mở song song 3 tab **Admin – Thợ may – Khách hàng** cùng lúc mà không bị đá phiên lẫn nhau.

---

## 4. Hướng dẫn sử dụng theo từng vai trò

### A. Khách hàng (Mua vải lẻ/sỉ & Đặt may thành phẩm)
1. **Mua vải cắt lẻ & bán sỉ**:
   - Vào **Kho vải** (`?module=storefront&page=catalog`), lọc theo chất liệu, màu sắc, mức giá.
   - Ở trang chi tiết vải, nhập số mét lẻ chính xác tới **`0.1m`** (VD: `2.2m`, `2.3m`).
   - Đặt từ **`15m` trở lên** tự động kích hoạt **chiết khấu sỉ -10%** và **giảm 25% phí vận chuyển**.
2. **Đặt may thành phẩm qua Lookbook**:
   - Vào **Lookbook** (`?module=lookbook&tab=lookbook`), xem thiết kế từ các Thợ may đối tác, bảng size & định mức mét vải → chọn **Mua vải đúng định mức** hoặc **Đặt may thành phẩm** (đơn đặt may thanh toán qua VietQR).
3. **Thanh toán & Áp dụng Voucher**:
   - Ở trang Thanh toán (`?module=checkout`), hệ thống tự phân loại rõ **Voucher dùng được** và **Voucher chưa đủ điều kiện** (theo phạm vi sản phẩm/nhóm vải, loại đơn, giá trị tối thiểu, số lượt/khách).
   - Chọn **COD** hoặc **VietQR** (hiện mã QR chuyển khoản kèm nút xác nhận demo; nếu bỏ ngang chưa trả tiền, đơn giữ chỗ tối đa **15 phút** rồi tự nhả tồn kho).
4. **Theo dõi đơn, Hủy đơn & Trả hàng / Đổi vải**:
   - Vào **Đơn hàng của tôi** (`?module=don-hang`) xem ngày giao dự kiến, hành trình vận đơn + ảnh giao hàng (POD) từ ĐVVC, in **Hóa đơn `HD-...`**.
   - **Hủy đơn**: Cho phép hủy trước khi bàn giao ĐVVC (riêng đơn đặt may hủy trước khi thợ bắt đầu may); đơn đã trả VietQR tự sinh yêu cầu hoàn tiền qua Ngân hàng hoặc Voucher 100%.
   - **Khiếu nại / Trả hàng – Đổi vải** (chỉ áp dụng đơn Mua vải trong 3 ngày sau khi shipper giao): Tải ảnh lỗi vải, chọn hoàn tiền VietQR / Voucher `REFUNDxxxx` hoặc đổi khúc vải mới.

### B. Đối tác Thợ May (Affiliate & Đặt may)
1. **Đăng ký 2 bước**: Vào `?module=register` → chọn **Thợ may** → xác thực Email qua Gmail → chờ Admin duyệt (khi duyệt xong nhận email chúc mừng và đăng nhập thẳng).
2. **Link Affiliate & Đăng mẫu Lookbook**:
   - Tạo mã giới thiệu cá nhân (`?ref=...`) và chia sẻ link Storefront/Lookbook (nhận **5% hoa hồng** trên tiền vải khi khách đặt qua link và hoàn tất đơn).
   - Đăng mẫu thành phẩm mới kèm vải còn hàng của shop, giá công may và bảng size → theo dõi trạng thái tại **Mẫu Lookbook của tôi** (`Chờ duyệt` / `Đã duyệt` / `Từ chối kèm lý do từ Admin`).
3. **Xử lý Đơn đặt may & Rút tiền Ví**:
   - Cập nhật tiến độ đơn đặt may: **Bắt đầu may** → **Hoàn tất may · Gửi về Kho Tiệm Vải Online**.
   - Khi đơn hoàn tất, ví tự động cộng **Hoa hồng 5% tiền vải** + **100% tiền công may** (gom gọn lịch sử theo từng đơn).
   - Rút tiền khi số dư khả dụng **`> 100.000₫`**: chọn **Chuyển khoản Ngân hàng (VietQR)** hoặc **Đổi Voucher mua vải (+10% thưởng)**.

### C. Quản trị viên (Admin — 10 phân hệ riêng biệt)
1. **Tổng quan & Duyệt Lookbook**: Thẩm định chi tiết từng mẫu Lookbook (ảnh phóng to, thông tin thợ may, tồn kho thực tế, bảng size & ước tính giá), duyệt đăng hoặc từ chối kèm lý do; lưu lịch sử toàn bộ mẫu.
2. **Đơn hàng Online**: Xác nhận & đóng gói, nhận thành phẩm từ thợ may, bàn giao cho ĐVVC (`GHN`, `GHTK`, `Viettel Post`, `J&T Express` với hệ số cước thực tế), mô phỏng Webhook ĐVVC & ảnh POD, hủy nhả kho đơn chưa thanh toán.
3. **Hủy đơn & Trả hàng**: Duyệt hoàn tiền VietQR / cấp mã `REFUNDxxxx` / duyệt đổi vải / từ chối kèm lý do, tùy chọn nhập lại kho `CUON_VAI`; quản lý danh sách đơn hủy & sổ lịch sử hoàn tiền có bộ lọc đa tiêu chí.
4. **Đối soát ĐVVC**: Theo dõi COD thu hộ, cước chiều đi và cước hoàn/đổi trả Shop chịu; bấm **1 nút duy nhất "Trả nợ gộp / Gom chốt tất cả ĐVVC (1 lượt)"** kèm 1 mã VietQR gộp và tự lưu lịch sử đối soát riêng theo từng hãng ĐVVC.
5. **Báo cáo Doanh thu & Thống kê Tài chính**: Lọc đơn hoàn tất theo kỳ, 4 thẻ KPI tài chính, 4 thẻ Insight vận hành, thống kê hoàn tiền, Top vải bán chạy, đối soát từng thợ may và **xuất báo cáo CSV (UTF-8 BOM)**.
6. **Quản lý Mẫu Vải Mới (CRUD)**: Đăng mẫu vải mới (có sẵn 4 ảnh mẫu chuẩn tỉ lệ trong thư mục `hinhanh/demo-*.jpg`), chỉnh sửa giá/tồn kho đồng bộ `CUON_VAI` ↔ `TON_KHO`.
7. **Quản lý Voucher**: Tạo mã giảm theo % / VNĐ, đơn tối thiểu, giới hạn lượt/khách, phạm vi loại đơn và phạm vi sản phẩm/nhóm vải; tự hoàn lượt khi khách hủy đơn.
8. **Duyệt Thợ May & Duyệt Rút tiền**: Duyệt hồ sơ đã xác thực email, quản lý cấp bậc & khóa/mở khóa đối tác; duyệt rút tiền sinh mã VietQR chuẩn Napas và lưu vĩnh viễn vào **Sổ chuyển tiền**.

---

## 5. Bảo vệ toàn vẹn dữ liệu & Xử lý Race Condition

Hệ thống sử dụng **4 lớp bảo vệ đồng thời** trong InnoDB Transaction (`CheckoutModel::createOrder`):
1. **Pessimistic Row-Level Locking** (`SELECT ... FOR UPDATE`) khóa đồng thời `BIEN_THE_SP`, `CUON_VAI` và `VOUCHER`.
2. **Sắp xếp khóa theo `MaBienThe` tăng dần (`ksort`)** + tự thử lại 3 lần nếu gặp Deadlock (`1213`/`1205`).
3. **Trừ kho nguyên tử & Tự động chuyển `Tạm hết hàng`** khi cuộn cuối cùng về `0m`; tự động hoàn kho khi hủy đơn hoặc hết hạn giữ chỗ VietQR 15 phút.
4. **`Idempotency-Key` UNIQUE** trên `DON_HANG_ONLINE` chống bấm đúp hoặc gửi lặp request mạng.

---

## 6. Ảnh mẫu chuẩn tỉ lệ dùng để demo nhanh

Trong thư mục `hinhanh/` đã chuẩn bị sẵn 4 ảnh studio không watermark, đúng tỉ lệ khung web:
- **Đăng mẫu vải mới (`4:3`)**: `hinhanh/demo-vai-linen-kem-sua.jpg`, `hinhanh/demo-vai-lua-xanh-ngoc.jpg`
- **Đăng mẫu Lookbook (`3:4`)**: `hinhanh/demo-lookbook-dam-linen-kem.jpg`, `hinhanh/demo-lookbook-ao-polo-kem.jpg`
