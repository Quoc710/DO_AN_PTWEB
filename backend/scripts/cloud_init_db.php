<?php
declare(strict_types=1);

/**
 * Tự động khởi tạo schema + dữ liệu mẫu lần đầu khi chạy trên Cloud MySQL (Aiven / TiDB / Railway...).
 * Chỉ chạy khi DB chưa có bảng SAN_PHAM; các lần khởi động sau bỏ qua ngay để bảo toàn dữ liệu.
 */

$host = getenv('DB_HOST') ?: '';
$port = getenv('DB_PORT') ?: '3306';
$dbName = getenv('DB_NAME') ?: 'QuanLyCuaHangVai';
$user = getenv('DB_USER') ?: 'root';
$pass = getenv('DB_PASS') ?: '';

if ($host === '') {
    echo "[cloud-init] DB_HOST chưa được cấu hình, bỏ qua khởi tạo DB.\n";
    exit(0);
}

$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::MYSQL_ATTR_USE_BUFFERED_QUERY => true,
    PDO::MYSQL_ATTR_INIT_COMMAND => 'SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci',
];
$sslFlag = strtolower(trim((string) (getenv('DB_SSL') ?: '')));
if (in_array($sslFlag, ['1', 'true', 'yes', 'required'], true)) {
    $sslCa = trim((string) (getenv('DB_SSL_CA') ?: ''));
    if ($sslCa !== '' && is_file($sslCa)) {
        $options[PDO::MYSQL_ATTR_SSL_CA] = $sslCa;
    } else {
        $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = false;
    }
}

$dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $host, $port, $dbName);

$pdo = null;
for ($attempt = 1; $attempt <= 10; $attempt++) {
    try {
        $pdo = new PDO($dsn, $user, $pass, $options);
        break;
    } catch (Throwable $e) {
        echo "[cloud-init] Chờ kết nối MySQL (lần {$attempt}/10): {$e->getMessage()}\n";
        sleep(2);
    }
}

if (!$pdo) {
    fwrite(STDERR, "[cloud-init] Không thể kết nối MySQL sau 10 lần thử. Web sẽ vẫn khởi động để hiển thị chi tiết.\n");
    exit(0);
}

try {
    $exists = $pdo->query("SHOW TABLES LIKE 'SAN_PHAM'")->fetchColumn();
    if ($exists) {
        echo "[cloud-init] Database '{$dbName}' đã có dữ liệu (bảng SAN_PHAM tồn tại) -> bỏ qua import.\n";
        exit(0);
    }
} catch (Throwable $e) {
    fwrite(STDERR, "[cloud-init] Không kiểm tra được bảng SAN_PHAM: {$e->getMessage()}\n");
    exit(0);
}

echo "[cloud-init] Database '{$dbName}' đang trống -> tiến hành nạp 8 file migration...\n";

$migrationsDir = '/var/www/html/backend/database/migrations';
$files = [
    'schema_mysql.sql',
    '20261103_admin_lookbook_affiliate.sql',
    '20261104_lookbook_affiliate_seed.sql',
    'add_auth_tables.sql',
    '20261108_gio_hang_thanh_toan.sql',
    '20261208_remove_legacy_affiliate_codes.sql',
    '20261209_lookbook_size_chart.sql',
    '20261210_tailoring_orders.sql',
];

/**
 * Tách file SQL thành từng câu lệnh an toàn (tôn trọng chuỗi nháy đơn/nháy kép và bỏ comment).
 *
 * @return array<int, string>
 */
function splitSqlStatements(string $sql): array
{
    // Bỏ BOM nếu có
    $sql = preg_replace('/^\xEF\xBB\xBF/', '', $sql) ?? $sql;
    // Bỏ dòng CREATE DATABASE / USE hardcoded để nạp đúng vào DB_NAME của Cloud (VD: defaultdb)
    $sql = preg_replace('/^\s*CREATE\s+DATABASE\b[^;]*;/mi', '', $sql) ?? $sql;
    $sql = preg_replace('/^\s*USE\s+[^;]+;/mi', '', $sql) ?? $sql;

    $statements = [];
    $buffer = '';
    $len = strlen($sql);
    $inSingle = false;
    $inDouble = false;
    $inLineComment = false;
    $inBlockComment = false;

    for ($i = 0; $i < $len; $i++) {
        $ch = $sql[$i];
        $next = ($i + 1 < $len) ? $sql[$i + 1] : '';

        if ($inLineComment) {
            if ($ch === "\n") {
                $inLineComment = false;
                $buffer .= "\n";
            }
            continue;
        }
        if ($inBlockComment) {
            if ($ch === '*' && $next === '/') {
                $inBlockComment = false;
                $i++;
            }
            continue;
        }
        if (!$inSingle && !$inDouble) {
            if ($ch === '-' && $next === '-' && ($i + 2 >= $len || ctype_space($sql[$i + 2]))) {
                $inLineComment = true;
                $i++;
                continue;
            }
            if ($ch === '#') {
                $inLineComment = true;
                continue;
            }
            if ($ch === '/' && $next === '*') {
                $inBlockComment = true;
                $i++;
                continue;
            }
        }

        if ($ch === "'" && !$inDouble) {
            if ($inSingle && $next === "'") {
                $buffer .= "''";
                $i++;
                continue;
            }
            $backslashes = 0;
            for ($k = $i - 1; $k >= 0 && $sql[$k] === '\\'; $k--) {
                $backslashes++;
            }
            if ($backslashes % 2 === 0) {
                $inSingle = !$inSingle;
            }
            $buffer .= $ch;
            continue;
        }
        if ($ch === '"' && !$inSingle) {
            $backslashes = 0;
            for ($k = $i - 1; $k >= 0 && $sql[$k] === '\\'; $k--) {
                $backslashes++;
            }
            if ($backslashes % 2 === 0) {
                $inDouble = !$inDouble;
            }
            $buffer .= $ch;
            continue;
        }

        if ($ch === ';' && !$inSingle && !$inDouble) {
            $trimmed = trim($buffer);
            if ($trimmed !== '') {
                $statements[] = $trimmed;
            }
            $buffer = '';
            continue;
        }
        $buffer .= $ch;
    }

    $trimmed = trim($buffer);
    if ($trimmed !== '') {
        $statements[] = $trimmed;
    }
    return $statements;
}

$pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
$totalOk = 0;
$totalWarn = 0;

foreach ($files as $file) {
    $path = $migrationsDir . '/' . $file;
    if (!is_file($path)) {
        echo "[cloud-init] Bỏ qua (không thấy file): {$file}\n";
        continue;
    }
    $stmts = splitSqlStatements((string) file_get_contents($path));
    foreach ($stmts as $idx => $stmtSql) {
        try {
            $stmt = $pdo->query($stmtSql);
            if ($stmt !== false) {
                do {
                    if ($stmt->columnCount() > 0) {
                        $stmt->fetchAll();
                    }
                } while ($stmt->nextRowset());
                $stmt->closeCursor();
            }
            $totalOk++;
        } catch (Throwable $e) {
            $totalWarn++;
            echo "[cloud-init] Cảnh báo ở {$file} (#" . ($idx + 1) . "): {$e->getMessage()}\n";
        }
    }
    echo "[cloud-init] Đã chạy xong {$file} (" . count($stmts) . " câu lệnh)\n";
}

$pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
echo "[cloud-init] Hoàn tất khởi tạo DB '{$dbName}' (OK: {$totalOk}, Cảnh báo: {$totalWarn}).\n";
