<?php
namespace App\Modules\LookbookAffiliate\Models;

use PDO;

class LookbookModel {
    private $db;

    public function __construct() {
        $this->db = \Database::getConnection();
        try {
            $columns = $this->db->query('SHOW COLUMNS FROM LOOKBOOK')->fetchAll(PDO::FETCH_COLUMN);
            if (!in_array('GiaCongMay', $columns, true)) {
                $this->db->exec('ALTER TABLE LOOKBOOK ADD COLUMN GiaCongMay DECIMAL(18,2) NOT NULL DEFAULT 0');
            }
            if (!in_array('LyDoTuChoi', $columns, true)) {
                $this->db->exec('ALTER TABLE LOOKBOOK ADD COLUMN LyDoTuChoi VARCHAR(500) NULL');
            }
            if (!in_array('NgayDuyet', $columns, true)) {
                $this->db->exec('ALTER TABLE LOOKBOOK ADD COLUMN NgayDuyet DATETIME NULL');
            }
        } catch (\Throwable $ignored) {
            // Checkout reports the missing field if a legacy database is read-only.
        }
        try {
            $sizeColumns = $this->db->query('SHOW COLUMNS FROM LOOKBOOK_SIZE_CHART')->fetchAll(PDO::FETCH_COLUMN);
            foreach ([
                'ChieuCaoTuCm' => 'DECIMAL(6,2) NULL',
                'ChieuCaoDenCm' => 'DECIMAL(6,2) NULL',
                'CanNangTuKg' => 'DECIMAL(6,2) NULL',
                'CanNangDenKg' => 'DECIMAL(6,2) NULL',
            ] as $column => $definition) {
                if (!in_array($column, $sizeColumns, true)) {
                    $this->db->exec("ALTER TABLE LOOKBOOK_SIZE_CHART ADD COLUMN {$column} {$definition}");
                }
            }
        } catch (\Throwable $ignored) {
            // The migration initializes these fields for a new database.
        }
    }

    /**
     * Lấy danh sách Màu sắc và Danh mục trực tiếp từ CSDL cho bộ lọc Lookbook.
     */
    public function getFilterOptions(): array
    {
        $mauSac = [];
        $categories = [];
        try {
            $mauSac = $this->db->query("
                SELECT DISTINCT TRIM(bt.MauSac) AS val
                FROM LOOKBOOK lb
                INNER JOIN BIEN_THE_SP bt ON lb.MaBienThe = bt.MaBienThe
                WHERE (lb.TrangThaiDuyet = 'Đã duyệt' OR lb.TrangThaiDuyet IS NULL OR lb.TrangThaiDuyet = '')
                  AND bt.MauSac IS NOT NULL AND TRIM(bt.MauSac) != ''
                ORDER BY val ASC
            ")->fetchAll(PDO::FETCH_COLUMN) ?: [];
        } catch (\Throwable $e) {
            $mauSac = [];
        }

        try {
            $categories = $this->db->query("
                SELECT DISTINCT TRIM(DanhMuc) AS val
                FROM LOOKBOOK
                WHERE (TrangThaiDuyet = 'Đã duyệt' OR TrangThaiDuyet IS NULL OR TrangThaiDuyet = '')
                  AND DanhMuc IS NOT NULL AND TRIM(DanhMuc) != ''
                ORDER BY val ASC
            ")->fetchAll(PDO::FETCH_COLUMN) ?: [];
        } catch (\Throwable $e) {
            $categories = [];
        }

        $defaultCats = [
            'Đầm & Váy',
            'Áo dài truyền thống',
            'Áo sơ mi & Áo kiểu',
            'Vest, Blazer & Áo khoác',
        ];
        foreach ($defaultCats as $cat) {
            if (!in_array($cat, $categories, true)) {
                $categories[] = $cat;
            }
        }

        return [
            'mau_sac' => $mauSac,
            'categories' => $categories,
        ];
    }

    /** Return only fabric variants with a positive remaining length in the roll inventory. */
    public function getAvailableFabrics(): array
    {
        $stmt = $this->db->query("
            SELECT bt.MaBienThe,
                   COALESCE(NULLIF(TRIM(bt.MaVaiCode), ''), CONCAT('#', bt.MaSKU), '') AS MaVaiCode,
                   sp.TenSP, bt.MauSac, bt.ChatLieuSize,
                   SUM(CASE WHEN cv.DoDaiConLai > 0 THEN cv.DoDaiConLai ELSE 0 END) AS SoMetTon
            FROM BIEN_THE_SP bt
            JOIN SAN_PHAM sp ON sp.MaSP = bt.MaSP
            JOIN CUON_VAI cv ON cv.MaBienThe = bt.MaBienThe
            GROUP BY bt.MaBienThe, bt.MaVaiCode, bt.MaSKU, sp.TenSP, bt.MauSac, bt.ChatLieuSize
            HAVING SUM(CASE WHEN cv.DoDaiConLai > 0 THEN cv.DoDaiConLai ELSE 0 END) > 0
            ORDER BY sp.TenSP, bt.MauSac, bt.MaBienThe
        ");
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * Chỉ lấy các mẫu thiết kế thành phẩm do đối tác Thợ may đăng tải trong bảng LOOKBOOK
     * (không trộn danh sách vải thô của cửa hàng — vải thô xem ở Kho vải Storefront).
     */
    public function getLookbooks($category = null, bool $onlyApproved = false, array $filters = []): array
    {
        $sql = "SELECT * FROM (
                    /* Các mẫu thiết kế thành phẩm do Thợ may đăng tải trong bảng LOOKBOOK */
                    SELECT 
                        lb.MaLookBook,
                        COALESCE(lb.MaBienThe, 0) AS MaBienThe,
                        sp.MaSP,
                        COALESCE(NULLIF(TRIM(bt.MaVaiCode), ''), CONCAT('#', bt.MaSKU), '') AS MaVaiCode,
                        lb.TenLookBook,
                        COALESCE(sp.TenSP, 'Vải Linen Tưng Premium Kem Mộc') AS TenSP,
                        COALESCE(NULLIF(TRIM(bt.MauSac), ''), 'Kem mộc') AS MauSac,
                        COALESCE(NULLIF(lb.URLHinhAnh, ''), NULLIF(bt.HinhAnhMacro, ''), NULLIF(bt.HinhAnh, ''), '') AS URLHinhAnh,
                        COALESCE(NULLIF(TRIM(lb.DanhMuc), ''), 'Đầm & Váy') AS DanhMuc,
                        COALESCE(NULLIF(nv.TenNV, ''), 'Thợ may đối tác') AS TenNV,
                        COALESCE(NULLIF(nv.TenTiemMay, ''), NULLIF(nv.TenNV, ''), 'Nhà May Đối Tác') AS TenTiemMay,
                        COALESCE(NULLIF(nv.SDT, ''), '0912.334.881') AS SDT,
                        COALESCE(NULLIF(nv.CapBac, ''), 'Thợ may đối tác') AS CapBac,
                        COALESCE(nv.AffiliateCode, '') AS AffiliateCode,
                        COALESCE(nv.MaNV, 0) AS MaNV,
                        CONCAT(COALESCE(bt.ChatLieuSize, 'Khổ 1.45m'), ' • ', COALESCE(bt.MauSac, 'Kem mộc')) AS ChatLieuSize,
                        COALESCE(bg.DonGia, 185000) AS DonGia,
                        COALESCE(lb.GiaCongMay, 0) AS GiaCongMay,
                        COALESCE(NULLIF(lb.DinhLuongVai, ''), '2.4m (Khổ 1.45m)') AS DinhLuongVai,
                        COALESCE(NULLIF(lb.MoTa, ''), 'Thiết kế may đo thực tế từ mạng lưới thợ may Tiệm Vải Online.') AS MoTa,
                        COALESCE(cv.SoMetTon, 0) AS SoMetTon,
                        COALESCE(bt.TrangThaiWeb, 'Đang bán Web') AS TrangThaiWeb,
                        CASE WHEN COALESCE(cv.SoMetTon, 0) > 0 AND LOWER(COALESCE(bt.TrangThaiWeb, 'Đang bán Web')) <> 'tạm hết hàng' THEN 1 ELSE 0 END AS InStock,
                        1 AS isAvailable,
                        0 AS isFabricProduct
                    FROM LOOKBOOK lb
                    LEFT JOIN BIEN_THE_SP bt ON lb.MaBienThe = bt.MaBienThe
                    LEFT JOIN SAN_PHAM sp ON bt.MaSP = sp.MaSP
                    LEFT JOIN (
                        SELECT MaBienThe, MIN(DonGia) AS DonGia FROM BANG_GIA GROUP BY MaBienThe
                    ) bg ON bt.MaBienThe = bg.MaBienThe
                    LEFT JOIN (
                        SELECT MaBienThe, SUM(CASE WHEN DoDaiConLai > 0 THEN DoDaiConLai ELSE 0 END) AS SoMetTon FROM CUON_VAI GROUP BY MaBienThe
                    ) cv ON bt.MaBienThe = cv.MaBienThe
                    LEFT JOIN NHANVIEN_LOOKBOOK nvlb ON lb.MaLookBook = nvlb.MaLookBook
                    LEFT JOIN NHAN_VIEN nv ON nvlb.MaNV = nv.MaNV
                    WHERE (lb.TrangThaiDuyet = 'Đã duyệt' OR lb.TrangThaiDuyet IS NULL OR lb.TrangThaiDuyet = '')
                ) AS all_items
                WHERE 1=1";

        $params = [];

        // Lọc theo Danh mục
        $cleanCat = trim((string)$category);
        if ($cleanCat !== '' && $cleanCat !== 'Tất cả mẫu') {
            $catMap = [
                'Áo dài truyền thống' => ['Áo dài truyền thống', 'Áo dài'],
                'Vest, Blazer & Áo khoác' => ['Vest, Blazer & Áo khoác', 'Vest & Blazer', 'Vest / Suit', 'Vest'],
                'Áo sơ mi & Áo kiểu'  => ['Áo sơ mi & Áo kiểu', 'Áo sơ mi & Công sở', 'Áo sơ mi'],
                'Quần & Chân váy' => ['Quần & Chân váy', 'Quần tây'],
            ];
            $matchedCats = $catMap[$cleanCat] ?? [$cleanCat];
            $placeholders = [];
            foreach ($matchedCats as $idx => $cName) {
                $key = ':cat_' . $idx;
                $placeholders[] = $key;
                $params[$key] = $cName;
            }
            $sql .= " AND TRIM(all_items.DanhMuc) IN (" . implode(', ', $placeholders) . ")";
        }

        // Lọc theo Màu sắc (BIEN_THE_SP.MauSac)
        if (!empty($filters['mau_sac'])) {
            $sql .= " AND TRIM(all_items.MauSac) = :mau_sac";
            $params[':mau_sac'] = trim((string)$filters['mau_sac']);
        }

        // Lọc theo Loại hiển thị (Mẫu thiết kế thợ may vs Vải tại kho)
        $source = trim((string)($filters['source'] ?? 'all'));
        if ($source === 'lookbook') {
            $sql .= " AND all_items.isFabricProduct = 0";
        } elseif ($source === 'fabric') {
            $sql .= " AND all_items.isFabricProduct = 1";
        }

        // Lọc theo Từ khóa (dùng tham số riêng biệt để tương thích ATTR_EMULATE_PREPARES = false)
        if (!empty($filters['keyword'])) {
            $kw = '%' . trim((string)$filters['keyword']) . '%';
            $sql .= " AND (all_items.TenLookBook LIKE :kw1 OR all_items.TenSP LIKE :kw2 OR all_items.MaVaiCode LIKE :kw3 OR all_items.TenTiemMay LIKE :kw4)";
            $params[':kw1'] = $kw;
            $params[':kw2'] = $kw;
            $params[':kw3'] = $kw;
            $params[':kw4'] = $kw;
        }

        $sort = trim((string)($filters['sort'] ?? 'default'));
        $orderBy = match ($sort) {
            'price_asc'  => 'all_items.DonGia ASC, all_items.MaLookBook DESC',
            'price_desc' => 'all_items.DonGia DESC, all_items.MaLookBook DESC',
            'newest'     => 'all_items.MaLookBook DESC',
            default      => 'all_items.isFabricProduct ASC, all_items.MaLookBook DESC',
        };
        $sql .= " ORDER BY {$orderBy}";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $items = $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
        $ids = array_values(array_unique(array_filter(array_map(static fn(array $item): int => (int)($item['MaLookBook'] ?? 0), $items), static fn(int $id): bool => $id > 0)));
        foreach ($items as &$item) $item['SizeChart'] = [];
        unset($item);
        if ($ids !== []) {
            $marks = implode(',', array_fill(0, count($ids), '?'));
            $sizeStmt = $this->db->prepare("SELECT MaLookBook, SizeCode, ChieuCaoTuCm, ChieuCaoDenCm, CanNangTuKg, CanNangDenKg FROM LOOKBOOK_SIZE_CHART WHERE MaLookBook IN ($marks) ORDER BY FIELD(SizeCode, 'XS', 'S', 'M', 'L', 'XL', 'XXL', 'XXXL'), SizeCode");
            $sizeStmt->execute($ids);
            $charts = [];
            foreach ($sizeStmt->fetchAll(PDO::FETCH_ASSOC) as $row) $charts[(int)$row['MaLookBook']][] = $row;
            foreach ($items as &$item) {
                $item['SizeChart'] = $charts[(int)$item['MaLookBook']] ?? [];
                if ($item['SizeChart'] !== []) {
                    $width = self::fabricWidthMeters((string)($item['ChatLieuSize'] ?? ''));
                    foreach ($item['SizeChart'] as &$size) {
                        $size = array_merge($size, self::sizeProfile((string)$size['SizeCode']));
                        $size['SoMetVai'] = self::estimateFabricMeters((string)$item['DanhMuc'], (string)$size['SizeCode'], $width);
                    }
                    unset($size);
                    $item['DinhLuongVai'] = implode(' · ', array_map(static function (array $size): string {
                        return $size['SizeCode'] . ': ' . number_format((float)$size['SoMetVai'], 1, ',', '.') . 'm';
                    }, $item['SizeChart']));
                }
            }
            unset($item);
        }
        return $items;
    }

    public static function estimateFabricMeters(string $category, string $size, float $widthMeters): float
    {
        $baseByCategory = [
            'Đầm & Váy' => 2.8, 'Áo dài truyền thống' => 4.5,
            'Áo sơ mi & Áo kiểu' => 1.9, 'Áo sơ mi & Công sở' => 1.9,
            'Quần & Chân váy' => 2.1, 'Vest, Blazer & Áo khoác' => 3.5,
            'Vest & Blazer' => 3.5, 'Trang phục nam' => 2.8,
            'Trang phục trẻ em' => 1.3, 'Đồ bộ & Đồ ngủ' => 2.5,
            'Đồng phục' => 2.2, 'Phụ kiện' => 0.8,
        ];
        $sizeFactor = ['XS' => 0.90, 'S' => 0.95, 'M' => 1.00, 'L' => 1.08, 'XL' => 1.16, 'XXL' => 1.25];
        $base = $baseByCategory[$category] ?? 2.5;
        $width = $widthMeters > 0 ? $widthMeters : 1.45;
        $widthFactor = $width < 1.2 ? 1.25 : ($width < 1.4 ? 1.15 : ($width < 1.45 ? 1.08 : ($width > 1.55 ? 0.96 : 1.0)));
        return ceil(($base * ($sizeFactor[$size] ?? 1.0) * $widthFactor * 1.10) * 10) / 10;
    }

    private static function sizeProfile(string $size): array
    {
        return [
            'XS' => ['ChieuCaoTuCm' => 145, 'ChieuCaoDenCm' => 155, 'CanNangTuKg' => 40, 'CanNangDenKg' => 48],
            'S' => ['ChieuCaoTuCm' => 150, 'ChieuCaoDenCm' => 160, 'CanNangTuKg' => 45, 'CanNangDenKg' => 53],
            'M' => ['ChieuCaoTuCm' => 155, 'ChieuCaoDenCm' => 165, 'CanNangTuKg' => 50, 'CanNangDenKg' => 60],
            'L' => ['ChieuCaoTuCm' => 160, 'ChieuCaoDenCm' => 170, 'CanNangTuKg' => 58, 'CanNangDenKg' => 68],
            'XL' => ['ChieuCaoTuCm' => 165, 'ChieuCaoDenCm' => 175, 'CanNangTuKg' => 65, 'CanNangDenKg' => 78],
            'XXL' => ['ChieuCaoTuCm' => 170, 'ChieuCaoDenCm' => 180, 'CanNangTuKg' => 75, 'CanNangDenKg' => 90],
        ][strtoupper($size)] ?? ['ChieuCaoTuCm' => 150, 'ChieuCaoDenCm' => 180, 'CanNangTuKg' => 45, 'CanNangDenKg' => 90];
    }

    private static function fabricWidthMeters(string $description): float
    {
        if (preg_match('/(\d+)\s*m\s*(\d{2})/iu', $description, $match)) {
            return (float)$match[1] + ((float)$match[2] / 100);
        }
        if (preg_match('/(\d+)[.,](\d{2})\s*m/iu', $description, $match)) {
            return (float)$match[1] + ((float)$match[2] / 100);
        }
        if (preg_match('/(\d{3})\s*cm/iu', $description, $match)) {
            return (float)$match[1] / 100;
        }
        return 1.45;
    }

    public function getPendingLookbooks() {
        $sql = "SELECT lb.*, sp.TenSP, bt.MaVaiCode, bt.MauSac, bt.ChatLieuSize, bg.DonGia, nv.TenNV, nv.TenTiemMay, nv.SDT, nv.CapBac
                FROM LOOKBOOK lb
                LEFT JOIN BIEN_THE_SP bt ON lb.MaBienThe = bt.MaBienThe
                LEFT JOIN SAN_PHAM sp ON bt.MaSP = sp.MaSP
                LEFT JOIN BANG_GIA bg ON bt.MaBienThe = bg.MaBienThe AND bg.LoaiKhach IN ('Khách lẻ', 'Bán lẻ Web')
                LEFT JOIN NHANVIEN_LOOKBOOK nvlb ON lb.MaLookBook = nvlb.MaLookBook
                LEFT JOIN NHAN_VIEN nv ON nvlb.MaNV = nv.MaNV
                WHERE lb.TrangThaiDuyet = 'Chờ duyệt'
                ORDER BY lb.MaLookBook DESC";
        $stmt = $this->db->query($sql);
        return $stmt->fetchAll();
    }

    public function createLookbook($maNV, $data) {
        $maBienThe = (int)($data['maBienThe'] ?? 0);
        $stock = $this->db->prepare('SELECT COALESCE(SUM(DoDaiConLai), 0) FROM CUON_VAI WHERE MaBienThe = ? AND DoDaiConLai > 0');
        $stock->execute([$maBienThe]);
        if ($maBienThe <= 0 || (float)$stock->fetchColumn() <= 0) {
            throw new \InvalidArgumentException('Chỉ được chọn loại vải đang còn trong kho.');
        }
        $sizes = $data['sizes'] ?? [];
        if (!is_array($sizes) || $sizes === []) {
            throw new \InvalidArgumentException('Hãy chọn ít nhất một size; hệ thống sẽ tự ước tính lượng vải.');
        }

        $this->db->beginTransaction();
        try {
        $sql = "INSERT INTO LOOKBOOK (TenLookBook, URLHinhAnh, DanhMuc, MaBienThe, DinhLuongVai, GiaCongMay, MoTa, TrangThaiDuyet) 
                VALUES (:ten, :url, :danhMuc, :maBienThe, 'Theo size', :giaCongMay, :moTa, 'Chờ duyệt')";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':ten' => $data['tenLookbook'],
            ':url' => $data['urlHinhAnh'] ?: '',
            ':danhMuc' => $data['danhMuc'] ?: 'Đầm & Váy',
            ':maBienThe' => $maBienThe,
            ':giaCongMay' => max(0, (float)($data['giaCongMay'] ?? 0)),
            ':moTa' => $data['moTa'] ?: ''
        ]);
        $maLookBook = $this->db->lastInsertId();
        $stmtJoin = $this->db->prepare("INSERT INTO NHANVIEN_LOOKBOOK (MaNV, MaLookBook) VALUES (:maNV, :maLB)");
        $stmtJoin->execute([':maNV' => $maNV, ':maLB' => $maLookBook]);
        $sizeInsert = $this->db->prepare('INSERT INTO LOOKBOOK_SIZE_CHART (MaLookBook, SizeCode, ChieuCaoTuCm, ChieuCaoDenCm, CanNangTuKg, CanNangDenKg, SoMetVai) VALUES (?, ?, ?, ?, ?, ?, 0)');
        foreach ($sizes as $size) {
            $profile = self::sizeProfile((string)$size['SizeCode']);
            $sizeInsert->execute([$maLookBook, $size['SizeCode'], $profile['ChieuCaoTuCm'], $profile['ChieuCaoDenCm'], $profile['CanNangTuKg'], $profile['CanNangDenKg']]);
        }
        $this->db->commit();
        return $maLookBook;
        } catch (\Throwable $error) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $error;
        }
    }

    private function normalizeTailorLookbookImage(array $row): string
    {
        $candidates = [
            trim((string) ($row['URLHinhAnh'] ?? '')),
            trim((string) ($row['HinhAnhMacro'] ?? '')),
            trim((string) ($row['HinhAnh'] ?? '')),
        ];
        foreach ($candidates as $path) {
            if ($path === '') continue;
            if (preg_match('#^(https?://|data:image/)#i', $path)) return $path;
            $normalized = str_starts_with($path, '/') ? $path : ('/' . ltrim($path, '/'));
            if (is_file(dirname(__DIR__, 5) . $normalized)) {
                return $normalized;
            }
        }
        return '/hinhanh/fabric-cotton-beige.jpg';
    }

    /**
     * Lấy toàn bộ các mẫu Lookbook mà 1 thợ may đã gửi (gồm Đã duyệt, Chờ duyệt và Từ chối kèm lý do).
     */
    public function getLookbooksByTailor(int $maNV): array
    {
        if ($maNV <= 0) {
            return [];
        }
        $sql = "SELECT
                    lb.MaLookBook,
                    lb.TenLookBook,
                    lb.URLHinhAnh,
                    COALESCE(NULLIF(TRIM(lb.DanhMuc), ''), 'Đầm & Váy') AS DanhMuc,
                    COALESCE(lb.MaBienThe, 0) AS MaBienThe,
                    COALESCE(lb.DinhLuongVai, '') AS DinhLuongVai,
                    COALESCE(lb.MoTa, '') AS MoTa,
                    COALESCE(lb.GiaCongMay, 0) AS GiaCongMay,
                    COALESCE(NULLIF(TRIM(lb.TrangThaiDuyet), ''), 'Đã duyệt') AS TrangThaiDuyet,
                    lb.LyDoTuChoi,
                    lb.NgayDang,
                    lb.NgayDuyet,
                    COALESCE(NULLIF(TRIM(bt.MaVaiCode), ''), CONCAT('#', bt.MaSKU), '') AS MaVaiCode,
                    COALESCE(sp.TenSP, 'Vải Tiệm Vải Online') AS TenSP,
                    COALESCE(NULLIF(TRIM(bt.MauSac), ''), 'Tự nhiên') AS MauSac,
                    COALESCE(bt.ChatLieuSize, 'Khổ 1.45m') AS ChatLieuSize,
                    bt.HinhAnhMacro,
                    bt.HinhAnh,
                    COALESCE(bg.DonGia, 0) AS DonGiaVai,
                    CASE WHEN COALESCE(cv.SoMetTon, 0) > 0 AND LOWER(COALESCE(bt.TrangThaiWeb, 'Đang bán Web')) <> 'tạm hết hàng' THEN 1 ELSE 0 END AS InStock
                FROM LOOKBOOK lb
                INNER JOIN NHANVIEN_LOOKBOOK nvlb ON lb.MaLookBook = nvlb.MaLookBook
                LEFT JOIN BIEN_THE_SP bt ON lb.MaBienThe = bt.MaBienThe
                LEFT JOIN SAN_PHAM sp ON bt.MaSP = sp.MaSP
                LEFT JOIN (
                    SELECT MaBienThe, MIN(DonGia) AS DonGia FROM BANG_GIA GROUP BY MaBienThe
                ) bg ON bt.MaBienThe = bg.MaBienThe
                LEFT JOIN (
                    SELECT MaBienThe, SUM(CASE WHEN DoDaiConLai > 0 THEN DoDaiConLai ELSE 0 END) AS SoMetTon FROM CUON_VAI GROUP BY MaBienThe
                ) cv ON bt.MaBienThe = cv.MaBienThe
                WHERE nvlb.MaNV = :maNV
                ORDER BY lb.MaLookBook DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':maNV' => $maNV]);
        $items = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        if ($items === []) {
            return [];
        }

        $ids = array_values(array_unique(array_filter(array_map(
            static fn(array $r): int => (int) ($r['MaLookBook'] ?? 0),
            $items
        ))));
        $charts = [];
        if ($ids !== []) {
            $marks = implode(',', array_fill(0, count($ids), '?'));
            $sizeStmt = $this->db->prepare(
                "SELECT MaLookBook, SizeCode, ChieuCaoTuCm, ChieuCaoDenCm, CanNangTuKg, CanNangDenKg, SoMetVai
                 FROM LOOKBOOK_SIZE_CHART
                 WHERE MaLookBook IN ({$marks})
                 ORDER BY FIELD(SizeCode, 'XS', 'S', 'M', 'L', 'XL', 'XXL', 'XXXL'), SizeCode"
            );
            $sizeStmt->execute($ids);
            foreach ($sizeStmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $charts[(int) $row['MaLookBook']][] = $row;
            }
        }

        foreach ($items as &$item) {
            $item['URLHinhAnh'] = $this->normalizeTailorLookbookImage($item);
            $item['SizeChart'] = $charts[(int) $item['MaLookBook']] ?? [];
            if ($item['SizeChart'] !== []) {
                $width = self::fabricWidthMeters((string) ($item['ChatLieuSize'] ?? ''));
                foreach ($item['SizeChart'] as &$sz) {
                    $profile = self::sizeProfile((string) $sz['SizeCode']);
                    $sz['ChieuCaoTuCm'] = $sz['ChieuCaoTuCm'] ?: $profile['ChieuCaoTuCm'];
                    $sz['ChieuCaoDenCm'] = $sz['ChieuCaoDenCm'] ?: $profile['ChieuCaoDenCm'];
                    $sz['CanNangTuKg'] = $sz['CanNangTuKg'] ?: $profile['CanNangTuKg'];
                    $sz['CanNangDenKg'] = $sz['CanNangDenKg'] ?: $profile['CanNangDenKg'];
                    if ((float) ($sz['SoMetVai'] ?? 0) <= 0) {
                        $sz['SoMetVai'] = self::estimateFabricMeters((string) $item['DanhMuc'], (string) $sz['SizeCode'], $width);
                    }
                }
                unset($sz);
                $item['DinhLuongVai'] = implode(' · ', array_map(static function (array $sz): string {
                    return $sz['SizeCode'] . ': ' . number_format((float) $sz['SoMetVai'], 1, ',', '.') . 'm';
                }, $item['SizeChart']));
            }
        }
        unset($item);
        return $items;
    }

    public function updateStatus($maLookBook, $status) {
        $stmt = $this->db->prepare("UPDATE LOOKBOOK SET TrangThaiDuyet = :status WHERE MaLookBook = :id");
        return $stmt->execute([':status' => $status, ':id' => $maLookBook]);
    }
}
