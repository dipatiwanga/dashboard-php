<?php
/**
 * Front Controller — Titik masuk tunggal aplikasi
 *
 * Semua request HTTP masuk ke sini dulu,
 * lalu diteruskan ke controller yang sesuai.
 */

// Load konfigurasi & database helper
require_once __DIR__ . '/../app/config/config.php';
require_once __DIR__ . '/../app/config/database.php';

// Load semua controller
require_once BASE_PATH . '/app/controllers/DashboardController.php';
require_once BASE_PATH . '/app/controllers/SalesController.php';
require_once BASE_PATH . '/app/controllers/ApiController.php';

// ── Simple Router ──────────────────────────────────────────
// Ambil URL dari query string (di-set oleh .htaccess)
$url = trim($_GET['url'] ?? '', '/');

// Pisahkan URL menjadi segmen: [controller, action, ...params]
$segments = $url ? explode('/', $url) : [];

$controllerName = $segments[0] ?? 'dashboard';
$action         = $segments[1] ?? 'index';

// Routing table — tambahkan route baru di sini
switch ($controllerName) {

    case '':
    case 'dashboard':
        $controller = new DashboardController();
        $controller->index();
        break;

    case 'sales':
        $controller = new SalesController();
        if ($action === 'index') {
            $controller->index();
        } else {
            http_response_code(404);
            echo '404 Not Found';
        }
        break;

    // API endpoint — mengembalikan JSON untuk Chart.js
    case 'api':
        $controller = new ApiController();
        switch ($action) {
            case 'sales-monthly':
                $controller->salesMonthly();
                break;
            case 'sales-by-category':
                $controller->salesByCategory();
                break;
            case 'sales-by-region':
                $controller->salesByRegion();
                break;
            case 'top-products':
                $controller->topProducts();
                break;
            case 'kpi':
                $controller->kpi();
                break;
            default:
                http_response_code(404);
                echo json_encode(['error' => 'API endpoint not found']);
        }
        break;

    default:
        http_response_code(404);
        require BASE_PATH . '/app/views/404.php';
        break;
}
