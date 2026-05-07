# Project Structure — BI Dashboard

> Struktur lengkap project beserta penjelasan setiap file dan folder.

---

## Pohon Direktori

```
bi-dashboard/
│
├── app/                                  # Logika aplikasi (tidak bisa diakses browser)
│   │
│   ├── config/
│   │   ├── config.php                    # Konstanta global aplikasi
│   │   └── database.php                  # Fungsi koneksi PDO ke MySQL
│   │
│   ├── controllers/
│   │   ├── ApiController.php             # Endpoint JSON untuk Chart.js
│   │   ├── DashboardController.php       # Halaman overview & KPI cards
│   │   └── SalesController.php           # Halaman tabel penjualan
│   │
│   ├── models/
│   │   └── SalesModel.php                # Semua query SQL (satu-satunya file yang boleh tulis SQL)
│   │
│   └── views/
│       ├── layout/
│       │   └── main.php                  # HTML layout utama (sidebar + navbar + wrapper)
│       ├── dashboard/
│       │   └── index.php                 # View halaman overview
│       ├── sales/
│       │   └── index.php                 # View tabel penjualan
│       └── 404.php                       # Halaman not found
│
├── docker/
│   ├── Dockerfile                        # Image PHP 8.2 + Apache + PDO MySQL
│   └── init.sql                          # DDL tabel + seed data (auto-run saat container pertama naik)
│
├── public/                               # ← Document root Apache
│   ├── assets/                           # (kosong) — placeholder untuk gambar/font lokal
│   ├── css/
│   │   └── app.css                       # Custom stylesheet
│   ├── js/
│   │   └── app.js                        # Sidebar toggle + Chart.js initialization
│   ├── .htaccess                         # Redirect semua request ke index.php
│   └── index.php                         # Front Controller + Router
│
├── docker-compose.yml                    # Definisi service: app (PHP/Apache) + db (MySQL)
├── README.md                             # Panduan singkat cara menjalankan
└── DOKUMENTASI.md                        # Dokumentasi lengkap project
```

---

## Ringkasan File

| File | Baris | Peran |
|---|---:|---|
| `app/config/config.php` | 17 | Konstanta `BASE_PATH`, `APP_NAME`, timezone |
| `app/config/database.php` | 31 | Fungsi `getDB()` — return instance PDO |
| `app/controllers/ApiController.php` | 98 | 5 endpoint JSON untuk data chart |
| `app/controllers/DashboardController.php` | 51 | Render halaman overview |
| `app/controllers/SalesController.php` | 38 | Render halaman tabel penjualan |
| `app/models/SalesModel.php` | 154 | 7 method query MySQL |
| `app/views/layout/main.php` | 91 | Template HTML utama |
| `app/views/dashboard/index.php` | 183 | KPI cards + 4 canvas chart + tabel |
| `app/views/sales/index.php` | 89 | Tabel transaksi + search box |
| `app/views/404.php` | 9 | Halaman error 404 |
| `public/index.php` | 76 | Front controller + router (switch/case) |
| `public/css/app.css` | 268 | CSS variables, sidebar, KPI, tabel, badge |
| `public/js/app.js` | 252 | Sidebar toggle + 4 fungsi render chart |
| `docker/Dockerfile` | 17 | Build image PHP 8.2 Apache |
| `docker/init.sql` | 179 | DDL 3 tabel + 96 baris seed data |
| `docker-compose.yml` | 36 | Service `bi_app` + `bi_db` |
| **Total** | **1.589** | |

---

## Penjelasan Per Folder

### `app/` — Logika Aplikasi

Folder ini **tidak bisa diakses langsung dari browser**. Apache hanya melayani request dari `public/`. Semua file PHP di sini hanya bisa di-`require` oleh kode internal.

---

### `app/config/`

#### `config.php`
Mendefinisikan konstanta global yang dipakai di seluruh aplikasi:

```
BASE_PATH  →  path absolut root project (satu level di atas /public)
BASE_URL   →  URL dasar, default '/'
APP_NAME   →  'BI Dashboard'
timezone   →  Asia/Jakarta
```

#### `database.php`
Berisi satu fungsi `getDB(): PDO`. Membaca konfigurasi dari environment variable (`DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`) yang di-inject oleh Docker Compose. Mengembalikan instance PDO dengan:
- `ERRMODE_EXCEPTION` — error tidak silent
- `FETCH_ASSOC` — hasil query berupa array asosiatif
- `EMULATE_PREPARES = false` — prepared statement native MySQL

---

### `app/controllers/`

Setiap controller bertanggung jawab atas satu area fungsional. Controller **tidak boleh menulis SQL** — semua akses data lewat model.

#### `DashboardController.php`
- Method `index()`: memanggil 5 method model untuk KPI, lalu render view `dashboard/index`
- Method `render()`: helper private untuk inject data ke view dan wrap dengan layout

#### `SalesController.php`
- Method `index()`: memanggil `getAllSales()`, lalu render view `sales/index`
- Method `render()`: identik dengan `DashboardController` (kandidat refactor ke `BaseController`)

#### `ApiController.php`
- Set header `Content-Type: application/json` di constructor
- 5 method publik, masing-masing memanggil satu method model dan `echo json_encode()`

| Method | Route | Data |
|---|---|---|
| `kpi()` | `GET /api/kpi` | 4 angka KPI |
| `salesMonthly()` | `GET /api/sales-monthly` | Revenue per bulan |
| `salesByCategory()` | `GET /api/sales-by-category` | Revenue per kategori |
| `salesByRegion()` | `GET /api/sales-by-region` | Revenue per region |
| `topProducts()` | `GET /api/top-products` | Top 5 produk |

---

### `app/models/`

#### `SalesModel.php`
Satu-satunya file yang boleh menulis SQL. Semua query menggunakan PDO prepared statements.

| Method | Return | Query |
|---|---|---|
| `getTotalRevenue()` | `float` | `SUM(total_price)` |
| `getTotalTransactions()` | `int` | `COUNT(*)` |
| `getTotalUnitsSold()` | `int` | `SUM(quantity)` |
| `getAvgTransactionValue()` | `float` | `AVG(total_price)` |
| `getMonthlySales(year)` | `array` | GROUP BY bulan, filter by year |
| `getSalesByCategory()` | `array` | JOIN 3 tabel, GROUP BY kategori |
| `getSalesByRegion()` | `array` | GROUP BY region |
| `getTopProducts(limit)` | `array` | JOIN products, ORDER BY revenue DESC |
| `getAllSales()` | `array` | JOIN 3 tabel, ORDER BY date DESC |

---

### `app/views/`

#### `layout/main.php`
Template HTML lengkap. Menerima variabel `$content` (hasil render view) dan `$title`. Berisi:
- Tag `<html>`, `<head>`, CDN links (Bootstrap, Bootstrap Icons, Chart.js)
- Sidebar navigasi dengan active state detection
- Top navbar dengan tanggal hari ini
- Tag `<main>` yang meng-echo `$content`

#### `dashboard/index.php`
View terbesar (183 baris). Berisi:
- 4 KPI card dengan icon dan nilai dari variabel PHP
- 4 elemen `<canvas>` sebagai placeholder chart
- Tabel top products dengan data dari PHP loop
- Script inline yang memanggil `initDashboardCharts()` dari `app.js`

#### `sales/index.php`
Tabel lengkap semua transaksi. Berisi:
- Header dengan jumlah record
- Input search yang memfilter baris secara real-time (client-side)
- Loop PHP untuk render setiap baris transaksi
- Badge berwarna untuk kolom Category dan Region

#### `404.php`
Halaman sederhana 9 baris — angka 404 besar, pesan, dan tombol kembali ke dashboard.

---

### `docker/`

#### `Dockerfile`
Berbasis `php:8.2-apache`. Langkah build:
1. Install ekstensi `pdo`, `pdo_mysql`, `mysqli`
2. Enable `mod_rewrite` Apache
3. Ubah `DocumentRoot` ke `/var/www/html/public`
4. Set `AllowOverride All` agar `.htaccess` berfungsi

#### `init.sql`
Dijalankan **otomatis** oleh MySQL saat container pertama kali dibuat (via `docker-entrypoint-initdb.d`). Berisi:
- `CREATE TABLE` untuk `categories`, `products`, `sales`
- `INSERT` seed data: 5 kategori, 12 produk, 96 transaksi (Jan–Des 2025)

---

### `public/` — Document Root

Satu-satunya folder yang bisa diakses dari browser. Apache dikonfigurasi untuk melayani file dari sini.

#### `.htaccess`
Dua aturan `RewriteCond` memastikan request ke file/folder yang benar-benar ada tidak di-redirect. Semua request lain diteruskan ke `index.php?url=<path>`.

```
GET /sales  →  index.php?url=sales
GET /api/kpi  →  index.php?url=api/kpi
GET /css/app.css  →  langsung serve file (tidak di-redirect)
```

#### `index.php` — Front Controller
Titik masuk tunggal. Urutan eksekusi:
1. `require` config dan database
2. `require` semua controller
3. Parse `$_GET['url']` menjadi `[$controllerName, $action]`
4. `switch` pada `$controllerName` → instantiate controller → panggil method

#### `css/app.css`
268 baris CSS custom. Menggunakan CSS variables di `:root` untuk theming. Bagian utama:
- Layout wrapper (flexbox sidebar + content)
- Sidebar: collapsed state, mobile fixed position, nav link active/hover
- Top navbar: sticky, border bottom
- KPI cards: icon box, label, value
- Soft color utilities: `.bg-primary-soft`, `.bg-success-soft`, dll
- Table, badge, search input styling
- Media query `@media (max-width: 768px)` untuk mobile

#### `js/app.js`
252 baris JavaScript. Tiga bagian utama:
1. **Sidebar toggle** — deteksi mobile vs desktop, toggle class berbeda
2. **Chart.js global defaults** — font, warna, tooltip, legend
3. **4 fungsi render chart** — masing-masing menerima data JSON dan membuat instance `Chart`

```
initDashboardCharts()   →  fetch 4 API paralel via Promise.all()
renderMonthlyChart()    →  Line chart, fill area, tension 0.4
renderCategoryChart()   →  Doughnut, cutout 65%
renderRegionChart()     →  Bar chart vertikal, multi-warna
renderTopProductsChart() →  Bar chart horizontal (indexAxis: 'y')
```

---

### File Root

#### `docker-compose.yml`
Mendefinisikan dua service:

| Service | Container | Image | Port |
|---|---|---|---|
| `app` | `bi_app` | Build dari `./docker/Dockerfile` | `8080:80` |
| `db` | `bi_db` | `mysql:8.0` | `3306:3306` |

Volume `db_data` untuk persistensi data MySQL. Project folder di-mount ke `/var/www/html` agar perubahan kode langsung terlihat tanpa rebuild.

#### `README.md`
Panduan singkat: cara run, daftar URL, alur MVC, cara stop.

#### `DOKUMENTASI.md`
Dokumentasi lengkap 13 bagian: gambaran umum, tech stack, arsitektur, API reference, analisis kode, keamanan, performa, dan rekomendasi perbaikan.

---

*Generated from source: `bi-dashboard/` — 16 files, 1.589 total lines of code.*
