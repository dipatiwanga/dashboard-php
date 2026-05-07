<?php
/**
 * SalesController
 * Menangani halaman tabel data penjualan lengkap
 */
class SalesController
{
    private SalesModel $salesModel;

    public function __construct()
    {
        require_once BASE_PATH . '/app/models/SalesModel.php';
        $this->salesModel = new SalesModel();
    }

    public function index(): void
    {
        $data = [
            'title' => 'Sales Data',
            'sales' => $this->salesModel->getAllSales(),
        ];

        $this->render('sales/index', $data);
    }

    private function render(string $view, array $data = []): void
    {
        extract($data);

        $viewFile = BASE_PATH . '/app/views/' . $view . '.php';

        ob_start();
        require $viewFile;
        $content = ob_get_clean();

        require BASE_PATH . '/app/views/layout/main.php';
    }
}
