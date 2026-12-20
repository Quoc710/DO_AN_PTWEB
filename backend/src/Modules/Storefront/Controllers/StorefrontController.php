<?php
declare(strict_types=1);

namespace App\Modules\Storefront\Controllers;

use App\Core\Response;
use App\Modules\Storefront\Models\StorefrontModel;
use Throwable;

require_once __DIR__ . '/../Models/StorefrontModel.php';

/**
 * Controller điều phối các trang và API của phân hệ Cửa hàng vải (Storefront).
 */
class StorefrontController
{
    private StorefrontModel $model;
    private string $viewsDir;

    public function __construct()
    {
        $this->model = new StorefrontModel();
        $this->viewsDir = dirname(__DIR__, 5) . '/frontend/src/modules/Storefront/pages';
    }

    /**
     * Điều phối các trang SSR (?module=storefront&page=home|catalog|detail).
     */
    public function dispatch(): void
    {
        date_default_timezone_set('Asia/Ho_Chi_Minh');
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $page = trim((string) ($_GET['page'] ?? 'home'));
        $refCode = trim((string) ($_GET['ref'] ?? ''));
        $activeAffiliate = $refCode !== '' ? $this->model->getAffiliateByCode($refCode) : null;
        if ($refCode !== '' && $activeAffiliate === null) {
            $activeAffiliate = [
                'AffiliateCode' => $refCode,
                'TenTiemMay' => 'Đối tác Thợ May (' . $refCode . ')',
                'TenNV' => '',
            ];
        }

        switch ($page) {
            case 'catalog':
                $this->renderCatalog($activeAffiliate);
                return;
            case 'detail':
                $this->renderDetail($activeAffiliate);
                return;
            case 'home':
            default:
                $this->renderHome($activeAffiliate);
                return;
        }
    }

    /**
     * Trang chủ Cửa hàng Tiệm Vải Online.
     */
    private function renderHome(?array $activeAffiliate): void
    {
        $fabrics = $this->model->getFabrics([], 8, 0);
        $categories = $this->model->getCategories();
        $lookbooks = $this->model->getFeaturedLookbooks(4);
        $vouchers = $this->model->getActiveVouchers(4);
        $stats = $this->model->getStoreStats();

        $activeNav = 'home';
        $pageTitle = 'Tiệm Vải Online — Cửa Hàng Vải Thời Trang Cao Cấp & Mạng Lưới Thợ May Affiliate';
        require $this->viewsDir . '/home.php';
    }

    /**
     * Trang Danh mục & Bộ lọc kho vải.
     */
    private function renderCatalog(?array $activeAffiliate): void
    {
        $filters = [
            'q'         => trim((string) ($_GET['q'] ?? '')),
            'category'  => trim((string) ($_GET['category'] ?? 'all')),
            'color'     => trim((string) ($_GET['color'] ?? 'all')),
            'stock'     => trim((string) ($_GET['stock'] ?? '')),
            'price_min' => trim((string) ($_GET['price_min'] ?? '')),
            'price_max' => trim((string) ($_GET['price_max'] ?? '')),
            'sort'      => trim((string) ($_GET['sort'] ?? 'featured')),
        ];

        $perPage = 9;
        $currentPage = max(1, (int) ($_GET['p'] ?? 1));
        $totalItems = $this->model->countFabrics($filters);
        $totalPages = max(1, (int) ceil($totalItems / $perPage));
        $currentPage = min($currentPage, $totalPages);
        $offset = ($currentPage - 1) * $perPage;

        $fabrics = $this->model->getFabrics($filters, $perPage, $offset);
        $categories = $this->model->getCategories();
        $colors = $this->model->getColors();

        $activeNav = 'catalog';
        $pageTitle = 'Kho Vải Cao Cấp — Tiệm Vải Online';
        require $this->viewsDir . '/catalog.php';
    }

    /**
     * Trang Chi tiết mẫu vải.
     */
    private function renderDetail(?array $activeAffiliate): void
    {
        $id = (int) ($_GET['id'] ?? 0);
        $fabric = $this->model->getFabricById($id);

        if ($fabric === null) {
            http_response_code(404);
            $activeNav = 'catalog';
            $pageTitle = 'Không tìm thấy mẫu vải — Tiệm Vải Online';
            $relatedFabrics = $this->model->getFabrics([], 4, 0);
            require $this->viewsDir . '/detail.php';
            return;
        }

        $reviews = $this->model->getApprovedReviews($fabric['MaBienThe']);
        $lookbooks = $this->model->getFeaturedLookbooks(3, $fabric['MaBienThe']);
        if (empty($lookbooks)) {
            $lookbooks = $this->model->getFeaturedLookbooks(3);
        }
        $relatedFabrics = $this->model->getRelatedFabrics($fabric['MaBienThe'], $fabric['NhomSP'], 4);

        $activeNav = 'catalog';
        $pageTitle = $fabric['TenSP'] . ' (' . $fabric['MauSac'] . ') — Tiệm Vải Online';
        require $this->viewsDir . '/detail.php';
    }

    /**
     * JSON API: GET /api/storefront/fabrics
     */
    public function apiListFabrics(): void
    {
        try {
            $filters = [
                'q'         => trim((string) ($_GET['q'] ?? '')),
                'category'  => trim((string) ($_GET['category'] ?? 'all')),
                'color'     => trim((string) ($_GET['color'] ?? 'all')),
                'stock'     => trim((string) ($_GET['stock'] ?? '')),
                'price_min' => trim((string) ($_GET['price_min'] ?? '')),
                'price_max' => trim((string) ($_GET['price_max'] ?? '')),
                'sort'      => trim((string) ($_GET['sort'] ?? 'featured')),
            ];
            $limit = min(50, max(1, (int) ($_GET['limit'] ?? 12)));
            $offset = max(0, (int) ($_GET['offset'] ?? 0));

            $items = $this->model->getFabrics($filters, $limit, $offset);
            $total = $this->model->countFabrics($filters);

            Response::json([
                'status' => 'ok',
                'total'  => $total,
                'items'  => $items,
            ]);
        } catch (Throwable $e) {
            Response::error('Không thể tải danh sách vải: ' . $e->getMessage(), 500);
        }
    }

    /**
     * JSON API: GET /api/storefront/fabrics/{id}
     */
    public function apiFabricDetail(string $id): void
    {
        try {
            $fabric = $this->model->getFabricById((int) $id);
            if ($fabric === null) {
                Response::error('Không tìm thấy mẫu vải yêu cầu.', 404);
                return;
            }

            Response::json([
                'status'    => 'ok',
                'fabric'    => $fabric,
                'reviews'   => $this->model->getApprovedReviews($fabric['MaBienThe']),
                'lookbooks' => $this->model->getFeaturedLookbooks(3, $fabric['MaBienThe']),
            ]);
        } catch (Throwable $e) {
            Response::error('Không thể tải chi tiết vải: ' . $e->getMessage(), 500);
        }
    }
}
