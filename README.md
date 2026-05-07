# BI Dashboard

Web Dashboard Business Intelligence sederhana, clean, dan profesional.
Dibangun dengan **Pure PHP Native + MVC + Docker + MySQL + Chart.js**.

## Tech Stack

| Layer      | Teknologi                        |
|------------|----------------------------------|
| Backend    | PHP 8.2 Native (no framework)    |
| Pattern    | MVC (Model-View-Controller)      |
| Database   | MySQL 8.0                        |
| Frontend   | Bootstrap 5 + Chart.js 4 + Vanilla JS |
| Container  | Docker + Docker Compose          |

## Struktur Folder

```
bi-dashboard/
├── app/
│   ├── config/
│   │   ├── config.php       # Konstanta aplikasi
│   │   └── database.php     # Koneksi PDO
│   ├── controllers/
│   │   ├── DashboardController.php
│   │   ├── SalesController.php
│   │   └── ApiController.php
│   ├── models/
│   │   └── SalesModel.php   # Semua query SQL
│   └── views/
│       ├── layout/
│       │   └── main.php     # HTML layout utama
│       ├── dashboard/
│       │   └── index.php    # Halaman overview
│       ├── sales/
│       │   └── index.php    # Tabel data penjualan
│       └── 404.php
├── docker/
│   ├── Dockerfile
│   └── init.sql             # Sample data otomatis
├── public/                  # Document root Apache
│   ├── .htaccess
│   ├── index.php            # Front controller
│   ├── css/app.css
│   └── js/app.js
└── docker-compose.yml
```

## Cara Menjalankan

```bash
# 1. Masuk ke folder project
cd bi-dashboard

# 2. Build & jalankan container
docker-compose up -d --build

# 3. Tunggu ~10 detik agar MySQL selesai inisialisasi

# 4. Buka browser
open http://localhost:8080
```

## Halaman yang Tersedia

| URL            | Deskripsi                              |
|----------------|----------------------------------------|
| `/`            | Dashboard overview (KPI + 4 charts)    |
| `/sales`       | Tabel data penjualan lengkap           |
| `/api/kpi`     | JSON: semua KPI                        |
| `/api/sales-monthly` | JSON: revenue per bulan          |
| `/api/sales-by-category` | JSON: revenue per kategori   |
| `/api/sales-by-region` | JSON: revenue per region       |
| `/api/top-products` | JSON: top 5 produk              |

## Alur Request (MVC Flow)

```
Browser → public/index.php (Front Controller)
        → Router (switch/case)
        → Controller (load Model, siapkan data)
        → Model (query MySQL via PDO)
        → View (render HTML)
        → Layout (wrap dengan sidebar + navbar)
        → Response ke Browser
```

## Menghentikan Container

```bash
docker-compose down
# Hapus data MySQL juga:
docker-compose down -v
```
