# DOKUMENTASI BI Dashboard

> Web Dashboard Business Intelligence sederhana, clean, dan profesional.
> Dibangun dengan **Pure PHP Native + MVC + Docker + MySQL + Chart.js**.

---

## Daftar Isi

1. [Gambaran Umum](#1-gambaran-umum)
2. [Tech Stack](#2-tech-stack)
3. [Struktur Folder](#3-struktur-folder)
4. [Cara Menjalankan](#4-cara-menjalankan)
5. [Arsitektur MVC](#5-arsitektur-mvc)
6. [Alur Request](#6-alur-request)
7. [Database](#7-database)
8. [API Endpoints](#8-api-endpoints)
9. [Halaman & Fitur](#9-halaman--fitur)
10. [Analisis Kode](#10-analisis-kode)
11. [Keamanan](#11-keamanan)
12. [Performa & Skalabilitas](#12-performa--skalabilitas)
13. [Rekomendasi Perbaikan](#13-rekomendasi-perbaikan)

---

## 1. Gambaran Umum

BI Dashboard adalah aplikasi web untuk visualisasi dan analisis data penjualan. Terinspirasi dari Metabase dan Grafana versi ringan, dengan fokus pada kesederhanaan dan keterbacaan kode — cocok untuk junior developer yang ingin belajar arsitektur MVC PHP native.

**Fitur utama:**
- 4 KPI cards (Total Revenue, Transactions, Units Sold, Avg. Transaction)
- 4 chart interaktif (Line, Doughnut, Bar, Horizontal Bar)
- Tabel data penjualan lengkap dengan client-side search
- REST API JSON untuk data chart
- Sidebar collapsible, responsive mobile

---

## 2. Tech Stack

| Layer | Teknologi | Versi |
|---|---|---|
| Backend | PHP Native (no framework) | 8.2 |
| Pattern | MVC (Model-View-Controller) | — |
| Database | MySQL | 8.0 |
| Frontend | Bootstrap | 5.3.3 |
| Chart | Chart.js | 4.4.3 |
| Icons | Bootstrap Icons | 1.11.3 |
| JavaScript | Vanilla JS (ES2020+) | — |
| Container | Docker + Docker Compose | v2 |
| Web Server | Apache (mod_rewrite) | 2.4 |

---

## 3. Struktur Folder

```
bi-dashboard/
├── app/                          # Logika aplikasi (tidak bisa diakses langsung dari browser)
│   ├── config/
│   │   ├── config.php            # Konstanta global (BASE_PATH, APP_NAME, timezone)
│   │   └── database.php          # Fungsi getDB() — koneksi PDO ke MySQL
│   ├── controllers/
│   │   ├── DashboardController.php   # Halaman overview + KPI
│   │   ├── SalesController.php       # Halaman tabel penjualan
│   │   └── ApiController.php         # Endpoint JSON untuk Chart.js
│   ├── models/
│   │   └── SalesModel.php        # Semua query SQL ada di sini
│   └── views/
│       ├── layout/
│       │   └── main.php          # HTML layout utama (sidebar + navbar + wrapper)
│       ├── dashboard/
│       │   └── index.php         # View halaman overview
│       ├── sales/
│       │   └── index.php         # View tabel penjualan
│       └── 404.php               # Halaman not found
├── docker/
│   ├── Dockerfile                # Image PHP 8.2 + Apache + PDO MySQL
│   └── init.sql                  # DDL tabel + seed data (auto-run saat container pertama naik)
├── public/                       # ← Document root Apache (satu-satunya folder yang bisa diakses browser)
│   ├── .htaccess                 # Redirect semua request ke index.php
│   ├── index.php                 # Front Controller + Router
│   ├── css/
│   │   └── app.css               # Custom stylesheet (CSS variables, sidebar, KPI cards, dll)
│   └── js/
│       └── app.js                # Sidebar toggle + Chart.js initialization
├── docker-compose.yml            # Definisi service app + db
├── README.md                     # Panduan singkat
└── DOKUMENTASI.md                # ← File ini
```

---

## 4. Cara Menjalankan

### Prasyarat
- Docker Engine terinstall
- Docker Compose v2 (`docker compose version`)

### Langkah

```bash
# 1. Masuk ke folder project
cd bi-dashboard

# 2. Build image dan jalankan semua container
docker compose up -d --build

# 3. Tunggu ±10 detik agar MySQL selesai menjalankan init.sql

# 4. Buka browser
http://localhost:8080
```

### Verifikasi

```bash
# Cek status container
docker compose ps

# Test API (harus return JSON dengan data)
curl http://localhost:8080/api/kpi

# Lihat log jika ada error
docker compose logs app
docker compose logs db
```

### Menghentikan

```bash
# Hentikan container (data MySQL tetap tersimpan)
docker compose down

# Hentikan + hapus semua data MySQL
docker compose down -v
```

---

## 5. Arsitektur MVC

### Penjelasan Setiap Layer

#### Model (`app/models/`)
Bertanggung jawab **hanya** untuk komunikasi dengan database. Tidak boleh ada logika tampilan di sini.

```php
// Contoh: SalesModel.php
class SalesModel {
    private PDO $db;

    public function __construct() {
        $this->db = getDB(); // ambil koneksi PDO
    }

    public function getTotalRevenue(): float {
        $stmt = $this->db->query("SELECT COALESCE(SUM(total_price), 0) FROM sales");
        return (float) $stmt->fetchColumn();
    }
}
```

#### Controller (`app/controllers/`)
Bertanggung jawab sebagai **orkestrator** — memanggil model, menyiapkan data, lalu meneruskan ke view. Tidak boleh ada SQL di sini.

```php
// Contoh: DashboardController.php
class DashboardController {
    public function index(): void {
        $data = [
            'totalRevenue' => $this->salesModel->getTotalRevenue(),
            // ...
        ];
        $this->render('dashboard/index', $data);
    }
}
```

#### View (`app/views/`)
Bertanggung jawab **hanya** untuk tampilan HTML. Tidak boleh ada query database di sini. Menerima data dari controller via `extract()`.

```php
// Contoh: dashboard/index.php
<div class="kpi-value"><?= formatRupiah($totalRevenue) ?></div>
```

#### Layout (`app/views/layout/main.php`)
Template HTML utama yang membungkus semua view. Berisi sidebar, navbar, dan tag `<html>/<body>`. View di-inject melalui variabel `$content`.

---

## 6. Alur Request

```
Browser: GET /sales
    │
    ▼
Apache (.htaccess)
    │  RewriteRule: /sales → index.php?url=sales
    ▼
public/index.php  ← Front Controller
    │  $url = 'sales'
    │  $controllerName = 'sales'
    │  $action = 'index'
    ▼
SalesController::index()
    │  memanggil SalesModel::getAllSales()
    ▼
SalesModel::getAllSales()
    │  query MySQL via PDO
    │  return array of rows
    ▼
SalesController::render('sales/index', $data)
    │  ob_start() → require view → ob_get_clean()
    │  $content = hasil render view
    ▼
app/views/layout/main.php
    │  echo $content di dalam <main>
    ▼
Browser: menerima HTML lengkap
```

### Alur API (untuk Chart.js)

```
Browser: fetch('/api/sales-monthly')
    │
    ▼
public/index.php
    │  $controllerName = 'api'
    │  $action = 'sales-monthly'
    ▼
ApiController::salesMonthly()
    │  header('Content-Type: application/json')
    │  memanggil SalesModel::getMonthlySales()
    ▼
echo json_encode([...])
    │
    ▼
Browser: menerima JSON → Chart.js render chart
```

---

## 7. Database

### Skema Tabel

```sql
-- Kategori produk
CREATE TABLE categories (
    id   INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL
);

-- Produk
CREATE TABLE products (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(150) NOT NULL,
    category_id INT NOT NULL,
    price       DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (category_id) REFERENCES categories(id)
);

-- Transaksi penjualan
CREATE TABLE sales (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    product_id  INT NOT NULL,
    quantity    INT NOT NULL,
    total_price DECIMAL(12,2) NOT NULL,
    sale_date   DATE NOT NULL,
    region      VARCHAR(50) NOT NULL,
    FOREIGN KEY (product_id) REFERENCES products(id)
);
```

### Relasi Antar Tabel

```
categories (1) ──── (N) products (1) ──── (N) sales
```

### Data Seed

File `docker/init.sql` otomatis dijalankan saat container MySQL pertama kali dibuat:

| Tabel | Jumlah Record |
|---|---|
| categories | 5 (Electronics, Clothing, Food & Beverage, Books, Sports) |
| products | 12 produk |
| sales | 96 transaksi (Jan–Des 2025) |

### Koneksi Database

Konfigurasi diambil dari environment variable yang di-set di `docker-compose.yml`:

| Variable | Nilai Default | Keterangan |
|---|---|---|
| `DB_HOST` | `db` | Nama service di Docker network |
| `DB_PORT` | `3306` | Port MySQL |
| `DB_NAME` | `bi_dashboard` | Nama database |
| `DB_USER` | `bi_user` | Username |
| `DB_PASS` | `bi_password` | Password |

---

## 8. API Endpoints

Semua endpoint mengembalikan `Content-Type: application/json`.

### `GET /api/kpi`

Semua KPI dalam satu request.

**Response:**
```json
{
    "total_revenue": 2382110000,
    "total_transactions": 96,
    "total_units": 2391,
    "avg_transaction": 24813645.83
}
```

---

### `GET /api/sales-monthly?year=2025`

Revenue per bulan untuk line chart.

**Query Parameter:**
| Parameter | Tipe | Default | Keterangan |
|---|---|---|---|
| `year` | integer | `2025` | Tahun yang ingin ditampilkan |

**Response:**
```json
{
    "labels":       ["Jan 2025", "Feb 2025", "..."],
    "revenue":      [101900000, 132695000, "..."],
    "transactions": [8, 8, "..."]
}
```

---

### `GET /api/sales-by-category`

Revenue per kategori untuk doughnut chart.

**Response:**
```json
{
    "labels":  ["Electronics", "Clothing", "Food & Beverage", "Books", "Sports"],
    "revenue": [1850000000, 250000000, 80000000, 50000000, 150000000]
}
```

---

### `GET /api/sales-by-region`

Revenue per region untuk bar chart.

**Response:**
```json
{
    "labels":  ["Jakarta", "Surabaya", "Bandung", "Medan"],
    "revenue": [1200000000, 600000000, 400000000, 180000000]
}
```

---

### `GET /api/top-products`

Top 5 produk berdasarkan revenue untuk horizontal bar chart.

**Response:**
```json
{
    "labels":  ["Smartphone X12", "Laptop Pro 15\"", "..."],
    "revenue": [1100000000, 925000000, "..."],
    "units":   [136, 71, "..."]
}
```

---

## 9. Halaman & Fitur

### `/` — Dashboard Overview

Menampilkan ringkasan performa bisnis secara visual:

| Komponen | Deskripsi |
|---|---|
| KPI Cards (4) | Total Revenue, Transactions, Units Sold, Avg. Transaction |
| Line Chart | Tren revenue bulanan sepanjang tahun |
| Doughnut Chart | Proporsi revenue per kategori produk |
| Bar Chart | Perbandingan revenue antar region |
| Horizontal Bar | Ranking top 5 produk berdasarkan revenue |
| Tabel | Detail top 5 produk dengan kolom revenue & units sold |

Chart di-load secara **paralel** via `Promise.all()` setelah halaman selesai render.

### `/sales` — Sales Data

Menampilkan seluruh transaksi penjualan dalam bentuk tabel:

| Fitur | Deskripsi |
|---|---|
| Tabel lengkap | Date, Product, Category, Qty, Total Price, Region |
| Search real-time | Filter baris berdasarkan teks (client-side) |
| Record count | Badge jumlah total record |
| Badge styling | Category dan Region ditampilkan dengan badge berwarna |

---

## 10. Analisis Kode

### Yang Sudah Baik

**Backend**
- ✅ Prepared statements di semua query → aman dari SQL injection
- ✅ `PDO::ERRMODE_EXCEPTION` → error tidak silent
- ✅ `COALESCE` di query agregasi → aman dari nilai NULL
- ✅ `bindValue` dengan `PDO::PARAM_INT` untuk LIMIT → type-safe
- ✅ Environment variable untuk konfigurasi → mudah di-deploy ulang
- ✅ `htmlspecialchars()` di semua output data → aman dari XSS

**Frontend**
- ✅ `Promise.all()` untuk fetch 4 API sekaligus → paralel, lebih cepat
- ✅ Chart.js global defaults di-set sekali → konsisten di semua chart
- ✅ CSS variables untuk theming → mudah ganti warna/ukuran
- ✅ Responsive sidebar dengan behavior berbeda di mobile vs desktop
- ✅ `'use strict'` di JavaScript → mencegah bug umum

**DevOps**
- ✅ `depends_on` di docker-compose → urutan startup benar
- ✅ `init.sql` otomatis dijalankan saat container pertama naik
- ✅ Document root diarahkan ke `/public` → folder `app/` tidak bisa diakses browser

### Yang Perlu Diperbaiki

**Duplikasi Kode**

Method `render()` identik ada di `DashboardController` dan `SalesController`. Solusinya buat `BaseController`:

```php
// app/controllers/BaseController.php
class BaseController {
    protected function render(string $view, array $data = []): void {
        extract($data);
        $viewFile = BASE_PATH . '/app/views/' . $view . '.php';
        ob_start();
        require $viewFile;
        $content = ob_get_clean();
        require BASE_PATH . '/app/views/layout/main.php';
    }
}

// DashboardController extends BaseController
class DashboardController extends BaseController { ... }
```

**Helper Function di View**

Fungsi `formatRupiah()` didefinisikan di `dashboard/index.php`. Seharusnya di file helper terpisah:

```php
// app/helpers/helpers.php
function formatRupiah(float $amount): string {
    return 'Rp ' . number_format($amount, 0, ',', '.');
}
```

**Tidak Ada Error Handling di Controller**

```php
// Saat ini — jika model throw exception, aplikasi crash tanpa pesan yang baik
$data['totalRevenue'] = $this->salesModel->getTotalRevenue();

// Seharusnya
try {
    $data['totalRevenue'] = $this->salesModel->getTotalRevenue();
} catch (PDOException $e) {
    error_log($e->getMessage());
    $data['totalRevenue'] = 0;
}
```

**Active State Detection yang Fragile**

```php
// Saat ini — bergantung pada $_GET['url'] yang bisa tidak ada
str_starts_with($_GET['url'] ?? '', 'sales')

// Lebih baik — gunakan REQUEST_URI
str_starts_with($_SERVER['REQUEST_URI'], '/sales')
```

---

## 11. Keamanan

### Status Perlindungan

| Ancaman | Status | Keterangan |
|---|---|---|
| SQL Injection | ✅ Terlindungi | Semua query pakai prepared statements |
| XSS | ✅ Terlindungi | `htmlspecialchars()` di semua output |
| Path Traversal | ✅ Terlindungi | `app/` tidak bisa diakses dari browser |
| CSRF | ❌ Tidak ada | Tidak ada form POST, risiko rendah saat ini |
| Autentikasi | ❌ Tidak ada | Semua halaman bisa diakses siapapun |
| Rate Limiting | ❌ Tidak ada | API endpoint tidak dibatasi |
| Credentials | ⚠️ Hardcoded | Password ada di `docker-compose.yml` |
| Error Exposure | ⚠️ Perlu review | Pesan error DB masih ditampilkan ke user |

### Rekomendasi Keamanan

**1. Gunakan `.env` file untuk credentials:**
```bash
# .env (jangan di-commit ke git!)
DB_HOST=db
DB_USER=bi_user
DB_PASS=password_yang_kuat_di_sini

# .env.example (boleh di-commit, tanpa nilai sensitif)
DB_HOST=db
DB_USER=bi_user
DB_PASS=your_password_here
```

**2. Tambahkan ke `.gitignore`:**
```
.env
docker-compose.override.yml
```

**3. Validasi parameter API:**
```php
// ApiController.php
public function salesMonthly(): void {
    $year = (int) ($_GET['year'] ?? 2025);

    // Validasi range tahun yang masuk akal
    if ($year < 2000 || $year > 2100) {
        http_response_code(400);
        echo json_encode(['error' => 'Invalid year parameter']);
        return;
    }
    // ...
}
```

---

## 12. Performa & Skalabilitas

### Kondisi Saat Ini

| Aspek | Status | Keterangan |
|---|---|---|
| Query | ✅ Efisien | GROUP BY, JOIN sudah benar |
| Fetch API | ✅ Paralel | `Promise.all()` di frontend |
| Pagination | ❌ Tidak ada | `getAllSales()` load semua data |
| Database Index | ❌ Tidak ada | Kolom yang sering di-filter tidak di-index |
| Caching | ❌ Tidak ada | Setiap request hit database |
| Search | ⚠️ Client-side | Tidak efisien untuk data besar |

### Rekomendasi Index Database

```sql
-- Tambahkan di init.sql atau migration
ALTER TABLE sales ADD INDEX idx_sale_date (sale_date);
ALTER TABLE sales ADD INDEX idx_region (region);
ALTER TABLE sales ADD INDEX idx_product_id (product_id);
ALTER TABLE products ADD INDEX idx_category_id (category_id);
```

### Rekomendasi Pagination

```php
// SalesModel.php — tambahkan parameter pagination
public function getAllSales(int $page = 1, int $perPage = 50): array {
    $offset = ($page - 1) * $perPage;
    $stmt = $this->db->prepare("
        SELECT s.id, p.name AS product, ...
        FROM sales s
        JOIN products p ON s.product_id = p.id
        JOIN categories c ON p.category_id = c.id
        ORDER BY s.sale_date DESC
        LIMIT :limit OFFSET :offset
    ");
    $stmt->bindValue(':limit',  $perPage, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset,  PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}
```

---

## 13. Rekomendasi Perbaikan

Diurutkan berdasarkan prioritas dan kemudahan implementasi.

### Prioritas Tinggi

| # | Perbaikan | Effort | Impact |
|---|---|---|---|
| 1 | Pindahkan credentials ke `.env` file | Rendah | Tinggi |
| 2 | Tambah database indexes | Rendah | Tinggi |
| 3 | Tambah pagination di `/sales` | Sedang | Tinggi |
| 4 | Buat `BaseController` untuk hilangkan duplikasi | Rendah | Sedang |

### Prioritas Sedang

| # | Perbaikan | Effort | Impact |
|---|---|---|---|
| 5 | Buat `app/helpers/helpers.php` untuk fungsi utilitas | Rendah | Sedang |
| 6 | Tambah error handling di controller | Sedang | Sedang |
| 7 | Validasi semua input parameter API | Rendah | Sedang |
| 8 | Pindahkan search ke server-side | Sedang | Sedang |

### Prioritas Rendah (Nice to Have)

| # | Perbaikan | Effort | Impact |
|---|---|---|---|
| 9 | Tambah autentikasi (session-based login) | Tinggi | Tinggi |
| 10 | Tambah Redis caching untuk KPI | Tinggi | Sedang |
| 11 | Tambah unit test dengan PHPUnit | Tinggi | Sedang |
| 12 | Tambah filter tahun di dashboard (dropdown) | Sedang | Rendah |
| 13 | Dark mode toggle | Sedang | Rendah |

---

## Nilai Keseluruhan

| Aspek | Nilai | Catatan |
|---|---|---|
| Arsitektur MVC | ⭐⭐⭐⭐⭐ | Bersih, mudah dipahami, separation of concerns tepat |
| Keamanan | ⭐⭐⭐ | SQL injection & XSS aman, tapi tidak ada auth |
| Performa | ⭐⭐⭐ | Oke untuk data kecil, butuh pagination & index |
| Code Quality | ⭐⭐⭐⭐ | Konsisten dan terdokumentasi, ada sedikit duplikasi |
| Docker Setup | ⭐⭐⭐⭐ | Solid, langsung jalan dengan satu command |
| Frontend / UX | ⭐⭐⭐⭐⭐ | Clean, responsive, chart interaktif |

**Kesimpulan:** Project ini sangat layak sebagai **learning project atau internal tool**. Fondasi arsitekturnya solid dan mudah dikembangkan. Untuk naik ke production-ready, fokus utama di autentikasi, pagination, manajemen credentials, dan database indexes.

---

*Dokumentasi ini dibuat berdasarkan analisis seluruh source code project bi-dashboard.*
