<?php
declare(strict_types=1);

/**
 * Head HTML dùng chung cho các phân hệ khách hàng của Tiệm Vải Online.
 * Biến đầu vào tùy chọn:
 *  - $pageTitle (string)
 *  - $pageDescription (string)
 *  - $extraHeadHtml (string)
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$pageTitle = $pageTitle ?? 'Tiệm Vải Online — Kho Vải Thời Trang & Mạng Lưới Thợ May Affiliate';
$pageDescription = $pageDescription ?? 'Cửa hàng vải thời trang cao cấp cắt lẻ từ 0.5m, giá sỉ từ 15m, kết nối Lookbook & mạng lưới Thợ May Affiliate.';
$extraHeadHtml = $extraHeadHtml ?? '';
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>
    <meta name="description" content="<?= htmlspecialchars($pageDescription, ENT_QUOTES, 'UTF-8') ?>">
    <script src="/frontend/public/assets/js/tab-session.js?v=<?= @filemtime(dirname(__DIR__, 2) . '/public/assets/js/tab-session.js') ?: 1 ?>"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'system-ui', '-apple-system', 'sans-serif'],
                    },
                    colors: {
                        aura: {
                            ink: '#0f172a',
                            paper: '#fafaf9',
                            sand: '#f5f2ec',
                            accent: '#4f46e5',
                            emerald: '#059669'
                        }
                    }
                }
            }
        };
    </script>
    <style>
        body {
            font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
            background-color: #fafaf9;
            color: #0f172a;
        }
        input[type=number]::-webkit-inner-spin-button,
        input[type=number]::-webkit-outer-spin-button {
            -webkit-appearance: none;
            margin: 0;
        }
        input[type=number] {
            -moz-appearance: textfield;
        }
        .fabric-card-img {
            transition: transform 0.5s cubic-bezier(0.22, 1, 0.36, 1);
        }
        .group:hover .fabric-card-img {
            transform: scale(1.06);
        }
    </style>
    <?= $extraHeadHtml ?>
</head>
<body class="min-h-screen flex flex-col bg-[#fafaf9] text-slate-900 antialiased selection:bg-slate-900 selection:text-white">
