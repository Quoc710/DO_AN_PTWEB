# Chạy WebAdmin và các module bằng Docker

Từ thư mục gốc repo, tạo `.env.smtp.local` theo mẫu `.env.smtp.example`. Điền thông tin ngân hàng nhận VietQR vào `.env.docker.local` (mẫu ở `.env.docker.example`): `BANK_ID`, `BANK_ACCOUNT`, `BANK_ACCOUNT_NAME`; có thể điền thêm `BANK_NAME`. SMTP có thể để trống nếu chỉ muốn xem liên kết kích hoạt thử nghiệm. `AUTH_TOKEN_SECRET` có thể để trống khi chạy local; ứng dụng tự tạo và lưu khóa ổn định trong `backend/storage/private/` (đã được Git bỏ qua). Sau đó chạy:

```powershell
docker compose --env-file .env.docker.local --env-file .env.smtp.local up -d --build
```

Sau khi đã tạo hai file local, dùng lệnh dưới đây để Compose nạp cấu hình và áp dụng thay đổi ngân hàng vào các container:

```powershell
docker compose --env-file .env.docker.local --env-file .env.smtp.local up -d --force-recreate frontend backend order-scheduler
```

Để gửi email kích hoạt thật qua Gmail:

1. Điền `MAIL_USER` là Gmail gửi thư và `MAIL_PASS` là **Google App Password** (không phải mật khẩu đăng nhập Gmail). Có thể đặt `MAIL_FROM` bằng chính địa chỉ Gmail đó.
2. Khởi động lại bằng lệnh:

```powershell
docker compose --env-file .env.docker.local --env-file .env.smtp.local up -d --build
```

Nếu chưa cấu hình SMTP hoặc gửi thất bại, trang đăng ký sẽ báo email chưa gửi và đưa liên kết kích hoạt thử nghiệm. Đổi `APP_URL` nếu trang web không chạy tại `http://localhost:8092`.

## Duyệt rút tiền bằng QR

Trong mục **Quản lý rút tiền** của Admin, bấm duyệt để QR hiện ngay, rồi quét bằng app ngân hàng và xác nhận chuyển khoản. QR có sẵn tài khoản thợ may, số tiền và nội dung `AURAWD...`. Ví chỉ được trừ và sổ giao dịch chỉ chuyển sang hoàn tất khi webhook tiền ra hợp lệ được nhận tại `POST /api/webhooks/sepay`.

Để nhận webhook, đặt `BANK_WEBHOOK_KEY` trong `.env.smtp.local`, cấu hình cùng khóa trong SePay bằng `Authorization: Apikey <key>`, và trỏ webhook tới `https://<địa-chỉ-public>/api/webhooks/sepay`. Trong SePay, chỉ chọn tài khoản ngân hàng của chủ cửa hàng và bật sự kiện tiền ra. Localhost cần URL tunnel HTTPS để dịch vụ bên ngoài gọi được. SePay chỉ gửi sự kiện tiền ra cho một số ngân hàng/tài khoản được hỗ trợ; kiểm tra danh sách hỗ trợ trước khi dùng. Không nhập thông tin đăng nhập hoặc OTP ngân hàng vào ứng dụng.

Website mặc định mở Cửa hàng vải (Storefront):

- Cửa hàng vải (Storefront): http://localhost:8092
- Kho vải & Bộ lọc: http://localhost:8092/index.php?module=storefront&page=catalog
- Lookbook Khách Hàng: http://localhost:8092/index.php?module=lookbook&tab=lookbook
- Cổng Thợ May (Affiliate): http://localhost:8092/index.php?module=lookbook&tab=tailor
- Trung tâm Quản trị Admin: http://localhost:8092/index.php?module=admin
- Backend PHP: http://localhost:8002
- MySQL từ máy host: `127.0.0.1:3308`

Lần đầu tạo volume database, Compose nạp schema gốc, migration Lookbook/affiliate và dữ liệu khởi đầu. Các lần chạy sau dùng lại volume `mysql_data`.

Đơn hàng online sau khi bàn giao ĐVVC sẽ cập nhật hành trình qua Webhook ĐVVC (`POST /api/van-chuyen/webhook`). Khi ĐVVC giao xong kèm ảnh POD (`cho_khach_xac_nhan`), khách có 3 ngày để xác nhận nhận hàng hoặc gửi yêu cầu trả hàng/đổi vải; quá 3 ngày nếu không khiếu nại, container `order-scheduler` tự chốt hoàn tất, xuất hóa đơn `HD-...` và cộng hoa hồng + công may vào ví Thợ may. Khách chỉ hủy đơn được trước khi bàn giao ĐVVC (riêng đơn đặt may hủy trước khi thợ bắt đầu may).

Dừng bằng `Ctrl+C` hoặc `docker compose down`. `docker compose down -v` sẽ xóa volume database.
