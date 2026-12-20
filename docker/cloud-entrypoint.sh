#!/bin/sh
set -e

PORT_NUM="${PORT:-8080}"

# Cấu hình Apache lắng nghe đúng cổng $PORT do Render / Railway / Cloud cấp
sed -i "s/Listen 80/Listen ${PORT_NUM}/g" /etc/apache2/ports.conf
sed -i "s/:80>/:${PORT_NUM}>/g" /etc/apache2/sites-available/000-default.conf

# Đảm bảo thư mục lưu trữ & upload có quyền ghi
mkdir -p /var/www/html/backend/storage/logs \
         /var/www/html/backend/storage/mail_logs \
         /var/www/html/backend/storage/cache \
         /var/www/html/backend/storage/private \
         /var/www/html/frontend/public/uploads \
         /var/www/html/hinhanh
chown -R www-data:www-data /var/www/html/backend/storage /var/www/html/frontend/public/uploads /var/www/html/hinhanh

# Tự nạp schema + dữ liệu mẫu lần đầu nếu DB Cloud đang trống
php /var/www/html/backend/scripts/cloud_init_db.php || true

# Chạy nền bộ tự động chốt đơn sau 3 ngày (mỗi 5 phút)
(
  while true; do
    sleep 300
    php /var/www/html/backend/scripts/auto_confirm_deliveries.php >/dev/null 2>&1 || true
  done
) &

exec apache2-foreground
