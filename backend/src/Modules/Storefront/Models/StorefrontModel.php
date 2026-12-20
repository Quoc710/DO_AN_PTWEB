<?php
declare(strict_types=1);

namespace App\Modules\Storefront\Models;

use PDO;
use Throwable;

require_once dirname(__DIR__, 3) . '/Config/database.php';

/**
 * Model truy vấn dữ liệu cho phân hệ Cửa hàng vải (Storefront).
 */
class StorefrontModel
{
    private PDO $db;
    private string $projectRoot;

    public function __construct()
    {
        $this->db = \Database::getConnection();
        $this->projectRoot = dirname(__DIR__, 5);
    }

    /**
     * Trả về đường dẫn ảnh hợp lệ cho mẫu vải, fallback thông minh sang thư mục /hinhanh/.
     */
    public function resolveFabricImage(array $row): string
    {
        $candidates = [
            trim((string) ($row['HinhAnh'] ?? '')),
            trim((string) ($row['HinhAnhMacro'] ?? '')),
        ];

        foreach ($candidates as $candidate) {
            if ($candidate === '') {
                continue;
            }
            if (preg_match('#^(https?://|data:image/)#i', $candidate)) {
                return $candidate;
            }
            if (str_starts_with($candidate, '/')) {
                $localPath = $this->projectRoot . $candidate;
                if (is_file($localPath)) {
                    return $candidate;
                }
            }
            $possiblePaths = [
                '/frontend/public/uploads/fabrics/' . ltrim($candidate, '/'),
                '/hinhanh/' . ltrim($candidate, '/'),
                '/frontend/public/assets/images/' . ltrim($candidate, '/'),
                '/frontend/public/uploads/' . ltrim($candidate, '/'),
            ];
            foreach ($possiblePaths as $webPath) {
                if (is_file($this->projectRoot . $webPath)) {
                    return $webPath;
                }
            }
        }

        // Map thông minh theo nhóm/tên vải về 4 ảnh macro chất lượng cao sẵn có
        $haystack = mb_strtolower(
            trim((string) (($row['NhomSP'] ?? '') . ' ' . ($row['TenSP'] ?? '') . ' ' . ($row['MauSac'] ?? ''))),
            'UTF-8'
        );

        if (preg_match('/nhung|velvet|dạ|tweed|denim|gấm|brocade/u', $haystack)) {
            return '/hinhanh/fabric-velvet.jpg';
        }
        if (preg_match('/lụa|lua|silk|satin|voan|chiffon|organza/u', $haystack)) {
            return '/hinhanh/fabric-silk-gloss.jpg';
        }
        if (preg_match('/cotton|tencel|hàn|ai cập/u', $haystack)) {
            return '/hinhanh/fabric-cotton-shimmer.jpg';
        }

        return '/hinhanh/fabric-cotton-beige.jpg';
    }

    /**
     * Chuẩn hóa dữ liệu một dòng vải trả về cho view và JSON API.
     */
    private function hydrateFabric(array $row): array
    {
        $sku = trim((string) ($row['MaSKU'] ?? ''));
        $maVaiCode = trim((string) ($row['MaVaiCode'] ?? ''));
        if ($maVaiCode === '') {
            $maVaiCode = $sku !== '' ? '#' . ltrim($sku, '#') : '#VAI-' . (int) $row['MaBienThe'];
        }

        $stock = max(0.0, (float) ($row['SoMetTon'] ?? 0));
        $statusWeb = trim((string) ($row['TrangThaiWeb'] ?? 'Đang bán Web'));
        $inStock = $stock > 0 && mb_strtolower($statusWeb, 'UTF-8') !== 'tạm hết hàng';

        $row['MaBienThe'] = (int) $row['MaBienThe'];
        $row['MaSP'] = (int) ($row['MaSP'] ?? 0);
        $row['MaSKU'] = $sku !== '' ? $sku : ltrim($maVaiCode, '#');
        $row['MaVaiCode'] = $maVaiCode;
        $row['DonGia'] = (float) ($row['DonGia'] ?? 180000);
        $row['TyLeHoaHong'] = (float) ($row['TyLeHoaHong'] ?? 8);
        $row['SoMetTon'] = round($stock, 2);
        $row['InStock'] = $inStock;
        $row['TrangThaiWeb'] = $inStock ? 'Còn hàng' : 'Tạm hết hàng';
        $row['ImageUrl'] = $this->resolveFabricImage($row);
        $row['MaMauHex'] = trim((string) ($row['MaMauHex'] ?? '')) ?: '#cbd5e1';
        $row['KhoVai'] = trim((string) ($row['KhoVai'] ?? '')) ?: 'Khổ 1m50';
        $row['DinhLuongGSM'] = trim((string) ($row['DinhLuongGSM'] ?? '')) ?: '200 gsm';
        $row['MauSac'] = trim((string) ($row['MauSac'] ?? '')) ?: 'Tự nhiên';
        $row['NhomSP'] = trim((string) ($row['NhomSP'] ?? '')) ?: 'Vải Thời Trang';
        $row['ReviewCount'] = (int) ($row['ReviewCount'] ?? 0);
        $row['AvgRating'] = round((float) ($row['AvgRating'] ?? 0), 1);

        return $row;
    }

    /**
     * Xây điều kiện WHERE và tham số lọc chung cho danh sách vải.
     */
    private function buildFilterClauses(array $filters): array
    {
        $where = ["COALESCE(bt.TrangThaiWeb, 'Đang bán Web') <> 'Chỉ đồng bộ ERP'"];
        $params = [];

        $q = trim((string) ($filters['q'] ?? ''));
        if ($q !== '') {
            $where[] = "(sp.TenSP LIKE :q1 OR sp.NhomSP LIKE :q2 OR bt.MauSac LIKE :q3 OR bt.MaSKU LIKE :q4 OR bt.ChatLieuSize LIKE :q5)";
            $like = '%' . $q . '%';
            $params[':q1'] = $like;
            $params[':q2'] = $like;
            $params[':q3'] = $like;
            $params[':q4'] = $like;
            $params[':q5'] = $like;
        }

        $category = trim((string) ($filters['category'] ?? ''));
        if ($category !== '' && $category !== 'all') {
            $where[] = "TRIM(sp.NhomSP) = :category";
            $params[':category'] = $category;
        }

        $color = trim((string) ($filters['color'] ?? ''));
        if ($color !== '' && $color !== 'all') {
            $where[] = "TRIM(bt.MauSac) = :color";
            $params[':color'] = $color;
        }

        $stock = trim((string) ($filters['stock'] ?? ''));
        if ($stock === 'in_stock') {
            $where[] = "COALESCE(cv.SoMetTon, 0) > 0 AND COALESCE(bt.TrangThaiWeb, '') <> 'Tạm Hết Hàng'";
        }

        $priceMin = isset($filters['price_min']) && $filters['price_min'] !== '' ? (float) $filters['price_min'] : null;
        if ($priceMin !== null && $priceMin > 0) {
            $where[] = "COALESCE(bg.DonGia, 0) >= :price_min";
            $params[':price_min'] = $priceMin;
        }

        $priceMax = isset($filters['price_max']) && $filters['price_max'] !== '' ? (float) $filters['price_max'] : null;
        if ($priceMax !== null && $priceMax > 0) {
            $where[] = "COALESCE(bg.DonGia, 0) <= :price_max";
            $params[':price_max'] = $priceMax;
        }

        return [implode(' AND ', $where), $params];
    }

    /**
     * Lấy danh sách mẫu vải kèm giá bán lẻ, tồn kho thực và điểm đánh giá.
     */
    public function getFabrics(array $filters = [], int $limit = 12, int $offset = 0): array
    {
        [$whereSql, $params] = $this->buildFilterClauses($filters);

        $sort = trim((string) ($filters['sort'] ?? 'featured'));
        $orderSql = match ($sort) {
            'price_asc'  => 'COALESCE(bg.DonGia, 0) ASC, bt.MaBienThe ASC',
            'price_desc' => 'COALESCE(bg.DonGia, 0) DESC, bt.MaBienThe ASC',
            'stock_desc' => 'COALESCE(cv.SoMetTon, 0) DESC, bt.MaBienThe ASC',
            'newest'     => 'bt.MaBienThe DESC',
            default      => "CASE WHEN COALESCE(cv.SoMetTon, 0) > 0 AND COALESCE(bt.TrangThaiWeb, '') <> 'Tạm Hết Hàng' THEN 0 ELSE 1 END ASC, bt.MaBienThe ASC",
        };

        $sql = "
            SELECT
                bt.MaBienThe,
                bt.MaSP,
                sp.TenSP,
                sp.NhomSP,
                bt.DonViTinh,
                bt.MauSac,
                bt.ChatLieuSize,
                bt.MaSKU,
                bt.MaVaiCode,
                bt.KhoVai,
                bt.DinhLuongGSM,
                bt.MaMauHex,
                bt.IconClass,
                bt.BadgeMauClass,
                bt.HinhAnhMacro,
                bt.HinhAnh,
                bt.TrangThaiWeb,
                COALESCE(bg.DonGia, 180000) AS DonGia,
                COALESCE(bg.TyLeHoaHong, 8) AS TyLeHoaHong,
                COALESCE(cv.SoMetTon, 0) AS SoMetTon,
                COALESCE(rv.ReviewCount, 0) AS ReviewCount,
                COALESCE(rv.AvgRating, 0) AS AvgRating
            FROM BIEN_THE_SP bt
            INNER JOIN SAN_PHAM sp ON sp.MaSP = bt.MaSP
            LEFT JOIN (
                SELECT MaBienThe, MIN(DonGia) AS DonGia, MAX(TyLeHoaHong) AS TyLeHoaHong
                FROM BANG_GIA
                GROUP BY MaBienThe
            ) bg ON bg.MaBienThe = bt.MaBienThe
            LEFT JOIN (
                SELECT MaBienThe, SUM(GREATEST(DoDaiConLai, 0)) AS SoMetTon
                FROM CUON_VAI
                GROUP BY MaBienThe
            ) cv ON cv.MaBienThe = bt.MaBienThe
            LEFT JOIN (
                SELECT MaBienThe, COUNT(*) AS ReviewCount, AVG(SoSao) AS AvgRating
                FROM DANH_GIA_KHACH_HANG
                WHERE TrangThaiDuyet = 'Đã duyệt'
                GROUP BY MaBienThe
            ) rv ON rv.MaBienThe = bt.MaBienThe
            WHERE {$whereSql}
            ORDER BY {$orderSql}
            LIMIT :limit OFFSET :offset
        ";

        $stmt = $this->db->prepare($sql);
        foreach ($params as $key => $val) {
            $stmt->bindValue($key, $val);
        }
        $stmt->bindValue(':limit', max(1, $limit), PDO::PARAM_INT);
        $stmt->bindValue(':offset', max(0, $offset), PDO::PARAM_INT);
        $stmt->execute();

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        return array_map([$this, 'hydrateFabric'], $rows);
    }

    /**
     * Đếm tổng số mẫu vải khớp bộ lọc.
     */
    public function countFabrics(array $filters = []): int
    {
        [$whereSql, $params] = $this->buildFilterClauses($filters);

        $sql = "
            SELECT COUNT(*)
            FROM BIEN_THE_SP bt
            INNER JOIN SAN_PHAM sp ON sp.MaSP = bt.MaSP
            LEFT JOIN (
                SELECT MaBienThe, MIN(DonGia) AS DonGia
                FROM BANG_GIA
                GROUP BY MaBienThe
            ) bg ON bg.MaBienThe = bt.MaBienThe
            LEFT JOIN (
                SELECT MaBienThe, SUM(GREATEST(DoDaiConLai, 0)) AS SoMetTon
                FROM CUON_VAI
                GROUP BY MaBienThe
            ) cv ON cv.MaBienThe = bt.MaBienThe
            WHERE {$whereSql}
        ";

        $stmt = $this->db->prepare($sql);
        foreach ($params as $key => $val) {
            $stmt->bindValue($key, $val);
        }
        $stmt->execute();

        return (int) $stmt->fetchColumn();
    }

    /**
     * Lấy chi tiết 1 mẫu vải theo MaBienThe.
     */
    public function getFabricById(int $maBienThe): ?array
    {
        if ($maBienThe <= 0) {
            return null;
        }

        $sql = "
            SELECT
                bt.MaBienThe,
                bt.MaSP,
                sp.TenSP,
                sp.NhomSP,
                bt.DonViTinh,
                bt.MauSac,
                bt.ChatLieuSize,
                bt.MaSKU,
                bt.MaVaiCode,
                bt.KhoVai,
                bt.DinhLuongGSM,
                bt.MaMauHex,
                bt.IconClass,
                bt.BadgeMauClass,
                bt.HinhAnhMacro,
                bt.HinhAnh,
                bt.TrangThaiWeb,
                COALESCE(bg.DonGia, 180000) AS DonGia,
                COALESCE(bg.TyLeHoaHong, 8) AS TyLeHoaHong,
                COALESCE(cv.SoMetTon, 0) AS SoMetTon,
                COALESCE(rv.ReviewCount, 0) AS ReviewCount,
                COALESCE(rv.AvgRating, 0) AS AvgRating
            FROM BIEN_THE_SP bt
            INNER JOIN SAN_PHAM sp ON sp.MaSP = bt.MaSP
            LEFT JOIN (
                SELECT MaBienThe, MIN(DonGia) AS DonGia, MAX(TyLeHoaHong) AS TyLeHoaHong
                FROM BANG_GIA
                GROUP BY MaBienThe
            ) bg ON bg.MaBienThe = bt.MaBienThe
            LEFT JOIN (
                SELECT MaBienThe, SUM(GREATEST(DoDaiConLai, 0)) AS SoMetTon
                FROM CUON_VAI
                GROUP BY MaBienThe
            ) cv ON cv.MaBienThe = bt.MaBienThe
            LEFT JOIN (
                SELECT MaBienThe, COUNT(*) AS ReviewCount, AVG(SoSao) AS AvgRating
                FROM DANH_GIA_KHACH_HANG
                WHERE TrangThaiDuyet = 'Đã duyệt'
                GROUP BY MaBienThe
            ) rv ON rv.MaBienThe = bt.MaBienThe
            WHERE bt.MaBienThe = :id
            LIMIT 1
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':id', $maBienThe, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ? $this->hydrateFabric($row) : null;
    }

    /**
     * Lấy các mẫu vải liên quan cùng nhóm hoặc nổi bật khác.
     */
    public function getRelatedFabrics(int $excludeId, string $category, int $limit = 4): array
    {
        $sql = "
            SELECT
                bt.MaBienThe,
                bt.MaSP,
                sp.TenSP,
                sp.NhomSP,
                bt.DonViTinh,
                bt.MauSac,
                bt.ChatLieuSize,
                bt.MaSKU,
                bt.MaVaiCode,
                bt.KhoVai,
                bt.DinhLuongGSM,
                bt.MaMauHex,
                bt.HinhAnhMacro,
                bt.HinhAnh,
                bt.TrangThaiWeb,
                COALESCE(bg.DonGia, 180000) AS DonGia,
                COALESCE(bg.TyLeHoaHong, 8) AS TyLeHoaHong,
                COALESCE(cv.SoMetTon, 0) AS SoMetTon
            FROM BIEN_THE_SP bt
            INNER JOIN SAN_PHAM sp ON sp.MaSP = bt.MaSP
            LEFT JOIN (
                SELECT MaBienThe, MIN(DonGia) AS DonGia, MAX(TyLeHoaHong) AS TyLeHoaHong
                FROM BANG_GIA
                GROUP BY MaBienThe
            ) bg ON bg.MaBienThe = bt.MaBienThe
            LEFT JOIN (
                SELECT MaBienThe, SUM(GREATEST(DoDaiConLai, 0)) AS SoMetTon
                FROM CUON_VAI
                GROUP BY MaBienThe
            ) cv ON cv.MaBienThe = bt.MaBienThe
            WHERE bt.MaBienThe <> :exclude_id
              AND COALESCE(bt.TrangThaiWeb, 'Đang bán Web') <> 'Chỉ đồng bộ ERP'
            ORDER BY
                CASE WHEN TRIM(sp.NhomSP) = :category THEN 0 ELSE 1 END ASC,
                COALESCE(cv.SoMetTon, 0) DESC,
                bt.MaBienThe ASC
            LIMIT :limit
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':exclude_id', $excludeId, PDO::PARAM_INT);
        $stmt->bindValue(':category', trim($category));
        $stmt->bindValue(':limit', max(1, $limit), PDO::PARAM_INT);
        $stmt->execute();

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        return array_map([$this, 'hydrateFabric'], $rows);
    }

    /**
     * Danh sách danh mục vải kèm số lượng mẫu đang mở bán trên web.
     */
    public function getCategories(): array
    {
        $sql = "
            SELECT TRIM(sp.NhomSP) AS NhomSP, COUNT(*) AS SoMau
            FROM BIEN_THE_SP bt
            INNER JOIN SAN_PHAM sp ON sp.MaSP = bt.MaSP
            WHERE COALESCE(bt.TrangThaiWeb, 'Đang bán Web') <> 'Chỉ đồng bộ ERP'
              AND sp.NhomSP IS NOT NULL AND TRIM(sp.NhomSP) <> ''
            GROUP BY TRIM(sp.NhomSP)
            ORDER BY SoMau DESC, NhomSP ASC
        ";

        return $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * Danh sách màu sắc có sẵn để lọc.
     */
    public function getColors(): array
    {
        $sql = "
            SELECT TRIM(bt.MauSac) AS MauSac, MAX(bt.MaMauHex) AS MaMauHex, COUNT(*) AS SoMau
            FROM BIEN_THE_SP bt
            WHERE COALESCE(bt.TrangThaiWeb, 'Đang bán Web') <> 'Chỉ đồng bộ ERP'
              AND bt.MauSac IS NOT NULL AND TRIM(bt.MauSac) <> ''
            GROUP BY TRIM(bt.MauSac)
            ORDER BY MauSac ASC
        ";

        return $this->db->query($sql)->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * Lấy Lookbook đã duyệt từ mạng lưới Thợ May để giới thiệu trên Trang chủ / Chi tiết vải.
     */
    public function getFeaturedLookbooks(int $limit = 4, ?int $maBienThe = null): array
    {
        try {
            $where = "(lb.TrangThaiDuyet = 'Đã duyệt' OR lb.TrangThaiDuyet IS NULL OR lb.TrangThaiDuyet = '')";
            $params = [];
            if ($maBienThe !== null && $maBienThe > 0) {
                $where .= " AND lb.MaBienThe = :ma_bien_the";
                $params[':ma_bien_the'] = $maBienThe;
            }

            $sql = "
                SELECT
                    lb.MaLookBook,
                    lb.TenLookBook,
                    lb.URLHinhAnh,
                    COALESCE(NULLIF(TRIM(lb.DanhMuc), ''), 'Thiết kế may đo') AS DanhMuc,
                    COALESCE(NULLIF(TRIM(lb.DinhLuongVai), ''), '2.2m (Khổ 1m50)') AS DinhLuongVai,
                    COALESCE(lb.MoTa, '') AS MoTa,
                    lb.MaBienThe,
                    sp.TenSP,
                    bt.MauSac,
                    COALESCE(bg.DonGia, 185000) AS DonGia,
                    COALESCE(NULLIF(nv.TenTiemMay, ''), NULLIF(nv.TenNV, ''), 'Đối tác Thợ May') AS TenTiemMay,
                    nv.AffiliateCode
                FROM LOOKBOOK lb
                LEFT JOIN BIEN_THE_SP bt ON bt.MaBienThe = lb.MaBienThe
                LEFT JOIN SAN_PHAM sp ON sp.MaSP = bt.MaSP
                LEFT JOIN (
                    SELECT MaBienThe, MIN(DonGia) AS DonGia
                    FROM BANG_GIA
                    GROUP BY MaBienThe
                ) bg ON bg.MaBienThe = lb.MaBienThe
                LEFT JOIN NHANVIEN_LOOKBOOK nvlb ON nvlb.MaLookBook = lb.MaLookBook
                LEFT JOIN NHAN_VIEN nv ON nv.MaNV = nvlb.MaNV
                WHERE {$where}
                ORDER BY lb.MaLookBook DESC
                LIMIT :limit
            ";

            $stmt = $this->db->prepare($sql);
            foreach ($params as $key => $val) {
                $stmt->bindValue($key, $val, PDO::PARAM_INT);
            }
            $stmt->bindValue(':limit', max(1, $limit), PDO::PARAM_INT);
            $stmt->execute();

            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
            foreach ($rows as &$row) {
                $img = trim((string) ($row['URLHinhAnh'] ?? ''));
                if ($img === '' || (!preg_match('#^(https?://|data:image/|/)#i', $img) && !is_file($this->projectRoot . '/hinhanh/' . $img))) {
                    $row['URLHinhAnh'] = '/hinhanh/fabric-silk-gloss.jpg';
                } elseif (!preg_match('#^(https?://|data:image/|/)#i', $img)) {
                    $row['URLHinhAnh'] = '/hinhanh/' . ltrim($img, '/');
                }
            }
            unset($row);

            return $rows;
        } catch (Throwable $e) {
            return [];
        }
    }

    /**
     * Lấy đánh giá khách hàng đã được Admin kiểm duyệt cho một mẫu vải.
     */
    public function getApprovedReviews(int $maBienThe): array
    {
        try {
            $sql = "
                SELECT
                    dg.MaDanhGia,
                    dg.SoSao,
                    dg.NoiDung,
                    dg.NgayDanhGia,
                    dg.IsGhim,
                    COALESCE(kh.TenKH, 'Khách hàng Tiệm Vải Online') AS TenKH,
                    COALESCE(kh.LoaiKhach, 'Khách lẻ') AS LoaiKhach
                FROM DANH_GIA_KHACH_HANG dg
                LEFT JOIN KHACH_HANG kh ON kh.MaKH = dg.MaKH
                WHERE dg.MaBienThe = :id
                  AND dg.TrangThaiDuyet = 'Đã duyệt'
                ORDER BY dg.IsGhim DESC, dg.NgayDanhGia DESC, dg.MaDanhGia DESC
            ";

            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(':id', $maBienThe, PDO::PARAM_INT);
            $stmt->execute();

            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable $e) {
            return [];
        }
    }

    /**
     * Lấy danh sách Voucher đang kích hoạt để hiển thị ưu đãi trên Trang chủ.
     */
    public function getActiveVouchers(int $limit = 4): array
    {
        try {
            $sql = "
                SELECT
                    MaVoucher,
                    MaCode,
                    TenChuongTrinh,
                    MoTaDieuKien,
                    GiaTriVoucher,
                    LoaiGiam,
                    HanSuDung,
                    GioiHanLuot,
                    SoLuotDaDung
                FROM VOUCHER
                WHERE TrangThai = 1
                  AND (HanSuDung IS NULL OR HanSuDung >= CURDATE())
                  AND (GioiHanLuot IS NULL OR GioiHanLuot = 0 OR SoLuotDaDung < GioiHanLuot)
                ORDER BY MaVoucher ASC
                LIMIT :limit
            ";
            $stmt = $this->db->prepare($sql);
            $stmt->bindValue(':limit', max(1, $limit), PDO::PARAM_INT);
            $stmt->execute();

            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable $e) {
            return [];
        }
    }

    /**
     * Tìm thông tin Đối tác Thợ May từ mã giới thiệu Affiliate (?ref=...).
     */
    public function getAffiliateByCode(string $code): ?array
    {
        $code = trim($code);
        if ($code === '') {
            return null;
        }

        try {
            $stmt = $this->db->prepare("
                SELECT MaNV, TenNV, TenTiemMay, CapBac, AffiliateCode
                FROM NHAN_VIEN
                WHERE AffiliateCode = :code
                LIMIT 1
            ");
            $stmt->execute([':code' => $code]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            return $row ?: null;
        } catch (Throwable $e) {
            return null;
        }
    }

    /**
     * Thống kê nhanh cho khối Hero Trang chủ.
     */
    public function getStoreStats(): array
    {
        $stats = [
            'fabric_count' => 0,
            'total_meters' => 0.0,
            'lookbook_count' => 0,
            'tailor_count' => 0,
        ];

        try {
            $row = $this->db->query("
                SELECT
                    COUNT(DISTINCT bt.MaBienThe) AS fabric_count,
                    COALESCE(SUM(GREATEST(cv.DoDaiConLai, 0)), 0) AS total_meters
                FROM BIEN_THE_SP bt
                LEFT JOIN CUON_VAI cv ON cv.MaBienThe = bt.MaBienThe
                WHERE COALESCE(bt.TrangThaiWeb, 'Đang bán Web') <> 'Chỉ đồng bộ ERP'
            ")->fetch(PDO::FETCH_ASSOC);

            if ($row) {
                $stats['fabric_count'] = (int) ($row['fabric_count'] ?? 0);
                $stats['total_meters'] = round((float) ($row['total_meters'] ?? 0), 1);
            }

            $stats['lookbook_count'] = (int) $this->db->query("
                SELECT COUNT(*) FROM LOOKBOOK
                WHERE TrangThaiDuyet = 'Đã duyệt' OR TrangThaiDuyet IS NULL OR TrangThaiDuyet = ''
            ")->fetchColumn();

            $stats['tailor_count'] = (int) $this->db->query("
                SELECT COUNT(*) FROM NHAN_VIEN
                WHERE AffiliateCode IS NOT NULL AND TRIM(AffiliateCode) <> ''
            ")->fetchColumn();
        } catch (Throwable $e) {
            // Giữ giá trị mặc định an toàn
        }

        return $stats;
    }
}
