<?php
/**
 * ApiController
 * Menyediakan data JSON untuk Chart.js di frontend.
 * Semua method di sini mengembalikan JSON, bukan HTML.
 */
class ApiController
{
    private SalesModel $salesModel;

    public function __construct()
    {
        require_once BASE_PATH . '/app/models/SalesModel.php';
        $this->salesModel = new SalesModel();

        // Set header JSON untuk semua response API
        header('Content-Type: application/json');
        header('Cache-Control: no-cache');
    }

    /**
     * GET /api/sales-monthly
     * Data revenue per bulan untuk line chart
     */
    public function salesMonthly(): void
    {
        $year = (int) ($_GET['year'] ?? 2025);
        $rows = $this->salesModel->getMonthlySales($year);

        // Format data sesuai struktur Chart.js
        $labels  = array_column($rows, 'month');
        $revenue = array_map('floatval', array_column($rows, 'revenue'));
        $trx     = array_map('intval',   array_column($rows, 'transactions'));

        echo json_encode([
            'labels'       => $labels,
            'revenue'      => $revenue,
            'transactions' => $trx,
        ]);
    }

    /**
     * GET /api/sales-by-category
     * Data revenue per kategori untuk doughnut chart
     */
    public function salesByCategory(): void
    {
        $rows = $this->salesModel->getSalesByCategory();

        echo json_encode([
            'labels'  => array_column($rows, 'category'),
            'revenue' => array_map('floatval', array_column($rows, 'revenue')),
        ]);
    }

    /**
     * GET /api/sales-by-region
     * Data revenue per region untuk bar chart
     */
    public function salesByRegion(): void
    {
        $rows = $this->salesModel->getSalesByRegion();

        echo json_encode([
            'labels'  => array_column($rows, 'region'),
            'revenue' => array_map('floatval', array_column($rows, 'revenue')),
        ]);
    }

    /**
     * GET /api/top-products
     * Top 5 produk untuk bar chart horizontal
     */
    public function topProducts(): void
    {
        $rows = $this->salesModel->getTopProducts(5);

        echo json_encode([
            'labels'  => array_column($rows, 'product'),
            'revenue' => array_map('floatval', array_column($rows, 'revenue')),
            'units'   => array_map('intval',   array_column($rows, 'units_sold')),
        ]);
    }

    /**
     * GET /api/kpi
     * Semua KPI dalam satu request
     */
    public function kpi(): void
    {
        echo json_encode([
            'total_revenue'      => $this->salesModel->getTotalRevenue(),
            'total_transactions' => $this->salesModel->getTotalTransactions(),
            'total_units'        => $this->salesModel->getTotalUnitsSold(),
            'avg_transaction'    => $this->salesModel->getAvgTransactionValue(),
        ]);
    }
}
