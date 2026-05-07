<?php
/**
 * SalesModel
 * Semua query yang berhubungan dengan data penjualan ada di sini.
 * Controller tidak boleh menulis SQL langsung — selalu lewat model.
 */
class SalesModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = getDB();
    }

    // ── KPI Cards ─────────────────────────────────────────────

    /**
     * Total revenue keseluruhan
     */
    public function getTotalRevenue(): float
    {
        $stmt = $this->db->query("SELECT COALESCE(SUM(total_price), 0) FROM sales");
        return (float) $stmt->fetchColumn();
    }

    /**
     * Total transaksi
     */
    public function getTotalTransactions(): int
    {
        $stmt = $this->db->query("SELECT COUNT(*) FROM sales");
        return (int) $stmt->fetchColumn();
    }

    /**
     * Total unit terjual
     */
    public function getTotalUnitsSold(): int
    {
        $stmt = $this->db->query("SELECT COALESCE(SUM(quantity), 0) FROM sales");
        return (int) $stmt->fetchColumn();
    }

    /**
     * Rata-rata nilai transaksi
     */
    public function getAvgTransactionValue(): float
    {
        $stmt = $this->db->query("SELECT COALESCE(AVG(total_price), 0) FROM sales");
        return (float) $stmt->fetchColumn();
    }

    // ── Chart Data ────────────────────────────────────────────

    /**
     * Revenue per bulan (untuk line/bar chart)
     * Return: [['month' => 'Jan 2025', 'revenue' => 123456], ...]
     */
    public function getMonthlySales(int $year = 2025): array
    {
        $stmt = $this->db->prepare("
            SELECT
                DATE_FORMAT(sale_date, '%b %Y') AS month,
                DATE_FORMAT(sale_date, '%Y-%m')  AS sort_key,
                SUM(total_price)                 AS revenue,
                COUNT(*)                         AS transactions
            FROM sales
            WHERE YEAR(sale_date) = :year
            GROUP BY sort_key, month
            ORDER BY sort_key ASC
        ");
        $stmt->execute([':year' => $year]);
        return $stmt->fetchAll();
    }

    /**
     * Revenue per kategori (untuk pie/doughnut chart)
     */
    public function getSalesByCategory(): array
    {
        $stmt = $this->db->query("
            SELECT
                c.name        AS category,
                SUM(s.total_price) AS revenue
            FROM sales s
            JOIN products p ON s.product_id = p.id
            JOIN categories c ON p.category_id = c.id
            GROUP BY c.id, c.name
            ORDER BY revenue DESC
        ");
        return $stmt->fetchAll();
    }

    /**
     * Revenue per region (untuk bar chart horizontal)
     */
    public function getSalesByRegion(): array
    {
        $stmt = $this->db->query("
            SELECT
                region,
                SUM(total_price) AS revenue,
                COUNT(*)         AS transactions
            FROM sales
            GROUP BY region
            ORDER BY revenue DESC
        ");
        return $stmt->fetchAll();
    }

    /**
     * Top 5 produk berdasarkan revenue
     */
    public function getTopProducts(int $limit = 5): array
    {
        $stmt = $this->db->prepare("
            SELECT
                p.name              AS product,
                SUM(s.total_price)  AS revenue,
                SUM(s.quantity)     AS units_sold
            FROM sales s
            JOIN products p ON s.product_id = p.id
            GROUP BY p.id, p.name
            ORDER BY revenue DESC
            LIMIT :limit
        ");
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /**
     * Data tabel penjualan lengkap (dengan join)
     */
    public function getAllSales(): array
    {
        $stmt = $this->db->query("
            SELECT
                s.id,
                p.name          AS product,
                c.name          AS category,
                s.quantity,
                s.total_price,
                s.sale_date,
                s.region
            FROM sales s
            JOIN products p ON s.product_id = p.id
            JOIN categories c ON p.category_id = c.id
            ORDER BY s.sale_date DESC
        ");
        return $stmt->fetchAll();
    }
}
