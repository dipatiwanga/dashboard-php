<?php
/**
 * DashboardController
 * Menangani halaman utama dashboard (overview / KPI cards + charts)
 */
class DashboardController
{
    private SalesModel $salesModel;

    public function __construct()
    {
        // Load model yang dibutuhkan
        require_once BASE_PATH . '/app/models/SalesModel.php';
        $this->salesModel = new SalesModel();
    }

    public function index(): void
    {
        // Ambil data KPI untuk ditampilkan di cards
        $data = [
            'title'             => 'Dashboard Overview',
            'totalRevenue'      => $this->salesModel->getTotalRevenue(),
            'totalTransactions' => $this->salesModel->getTotalTransactions(),
            'totalUnits'        => $this->salesModel->getTotalUnitsSold(),
            'avgTransaction'    => $this->salesModel->getAvgTransactionValue(),
            'topProducts'       => $this->salesModel->getTopProducts(5),
        ];

        // Render view dengan data
        $this->render('dashboard/index', $data);
    }

    /**
     * Helper: load layout + view
     * $view  = path relatif dari /app/views/, tanpa .php
     * $data  = array asosiatif yang di-extract jadi variabel lokal di view
     */
    private function render(string $view, array $data = []): void
    {
        // Extract array ke variabel — $data['title'] jadi $title di view
        extract($data);

        $viewFile = BASE_PATH . '/app/views/' . $view . '.php';

        ob_start();
        require $viewFile;
        $content = ob_get_clean();

        require BASE_PATH . '/app/views/layout/main.php';
    }
}
