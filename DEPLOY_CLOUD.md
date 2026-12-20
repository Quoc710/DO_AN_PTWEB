# Hướng Dẫn Deploy Cloud 24/7 Miễn Phí (Aiven MySQL + Render Web)

Hướng dẫn này giúp bạn đưa **Tiệm Vải Online** chạy **24/7 trên Internet miễn phí (không cần thẻ Visa)** và **tách biệt hoàn toàn 100% với bản Docker local** trên máy tính của bạn.

> **An toàn tuyệt đối cho bản local**: Deploy dùng nhánh riêng **`deploy/cloud`** và file **`Dockerfile.cloud`**. Toàn bộ Docker local, dữ liệu MySQL và 2 file `.env.*.local` trên máy bạn **không bị thay đổi gì** — nếu Cloud có sự cố hay lag lúc báo cáo, bạn vẫn mở `http://localhost:8092` chạy mượt bình thường.

---

## Bước 1: Tạo Database MySQL 8.0 miễn phí trên Aiven (2 phút)

1. Vào https://console.aiven.io/signup → chọn **Continue with GitHub** (miễn phí, không cần nhập thẻ ngân hàng).
2. Bấm **Create service** → chọn **MySQL** → chọn gói **Free plan** (5 GB lưu trữ, MySQL 8.0) → chọn Region gần Việt Nam (VD: **Singapore** hoặc **Taiwan**) → đặt tên `tiem-vai-db` → bấm **Create service**.
3. Đợi ~1 phút cho trạng thái chuyển sang **Running**, sau đó ghi lại 5 thông tin trong mục **Connection information**:
   - **Host** → điền vào `DB_HOST`
   - **Port** → điền vào `DB_PORT` *(thường là 5 chữ số, VD: `12345`)*
   - **Database name** → điền vào `DB_NAME` *(thường là `defaultdb`)*
   - **User** → điền vào `DB_USER` *(thường là `avnadmin`)*
   - **Password** → điền vào `DB_PASS`

> **Không cần tự import file SQL!** Khi Web khởi động lần đầu, script `cloud_init_db.php` sẽ tự động kiểm tra và nạp sạch cả 8 file migration + dữ liệu mẫu vào `defaultdb` cho bạn.

---

## Bước 2: Deploy Web miễn phí trên Render (3 phút)

1. Vào https://dashboard.render.com → đăng nhập bằng **GitHub**.
2. Bấm **New +** → chọn **Web Service**.
3. Chọn repository **`Quoc710/DO_AN_PTWEB`** → bấm **Connect**.
4. Điền thông số dịch vụ:
   - **Name**: `tiem-vai-online` *(link web sẽ là `https://tiem-vai-online.onrender.com`)*
   - **Region**: `Singapore (Southeast Asia)`
   - **Branch**: **`deploy/cloud`**
   - **Language / Runtime**: **`Docker`**
   - **Dockerfile Path**: **`Dockerfile.cloud`**
   - **Instance Type**: **`Free`**
5. Kéo xuống mục **Environment Variables**, thêm các biến sau:

| Key | Value (ví dụ) |
| :--- | :--- |
| `DB_DRIVER` | `mysql` |
| `DB_HOST` | *(Host lấy từ Aiven)* |
| `DB_PORT` | *(Port lấy từ Aiven)* |
| `DB_NAME` | `defaultdb` *(Database name từ Aiven)* |
| `DB_USER` | `avnadmin` *(User từ Aiven)* |
| `DB_PASS` | *(Password từ Aiven)* |
| `DB_SSL` | `true` |
| `APP_ENV` | `production` |
| `APP_URL` | `https://tiem-vai-online.onrender.com` *(đổi đúng theo tên app bạn đặt)* |
| `MAIL_HOST` | `smtp.gmail.com` |
| `MAIL_PORT` | `587` |
| `MAIL_USER` | *(Gmail gửi thư của bạn)* |
| `MAIL_PASS` | *(Google App Password 16 ký tự từ `.env.smtp.local`)* |
| `MAIL_FROM` | *(Gmail gửi thư của bạn)* |
| `MAIL_FROM_NAME` | `Tiệm Vải Online` |
| `BANK_ID` | `MBBANK` *(từ `.env.docker.local`)* |
| `BANK_ACCOUNT` | *(STK ngân hàng cửa hàng từ `.env.docker.local`)* |
| `BANK_ACCOUNT_NAME` | *(Tên chủ TK từ `.env.docker.local`)* |
| `BANK_QR_TEMPLATE` | `compact2` |
| `PAYMENT_DEMO_CONFIRM` | `true` |
| `AUTH_TOKEN_SECRET` | *(Chuỗi ngẫu nhiên dài 32+ ký tự, có thể copy từ `.env.smtp.local`)* |

6. Bấm **Deploy Web Service** → đợi ~2–3 phút Render build Docker xong là mở ngay link `https://tiem-vai-online.onrender.com` sử dụng!

---

## Lưu ý nhỏ khi dùng gói Render Free

1. **Cold start**: Sau 15 phút không có người truy cập, Render Free sẽ tạm ngủ; lần mở lại đầu tiên sẽ đợi khoảng **30–50 giây** để thức dậy (những lần bấm tiếp theo sẽ nhanh bình thường). Trước khi cho ai xem, bạn nên mở sẵn link trước 1 phút!
2. **Ảnh upload mới trên Render Free**: Ổ đĩa của gói Free sẽ reset lại về trạng thái ảnh trong Git mỗi khi bạn bấm **Redeploy** (còn dữ liệu trong MySQL Aiven thì **lưu vĩnh viễn không mất**). 4 ảnh mẫu sẵn trong `hinhanh/demo-*.jpg` luôn có sẵn.
3. **Bản dự phòng local**: Luôn giữ sẵn Docker Desktop trên máy (`http://localhost:8092`) để hôm bảo vệ chạy không bị phụ thuộc mạng hay cold start.
