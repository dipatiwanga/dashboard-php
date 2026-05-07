# Analisis Struktur Project PHP & Mapping ke Flask MVC

## 1. Struktur Folder Project PHP

```
bi-dashboard/
├── app/                                  # Logika aplikasi (tidak accessible dari browser)
│   ├── config/
│   │   ├── config.php                    # Konstanta global (BASE_PATH, APP_NAME, timezone)
│   │   └── database.php                  # Fungsi koneksi PDO ke MySQL
│   ├── controllers/
│   │   ├── ApiController.php             # Endpoint JSON untuk Chart.js
│   │   ├── DashboardController.php       # Halaman overview & KPI cards
│   │   └── SalesController.php           # Halaman tabel penjualan
│   ├── models/
│   │   └── SalesModel.php                # Semua query SQL (7 method query)
│   └── views/
│       ├── layout/
│       │   └── main.php                  # HTML layout utama (sidebar + navbar)
│       ├── dashboard/
│       │   └── index.php                 # View halaman overview
│       ├── sales/
│       │   └── index.php                 # View tabel penjualan
│       └── 404.php                       # Halaman not found
├── public/                               # Document root Apache
│   ├── css/
│   │   └── app.css                       # Custom stylesheet
│   ├── js/
│   │   └── app.js                        # Sidebar toggle + Chart.js init
│   ├── .htaccess                         # Redirect ke index.php
│   └── index.php                         # Front Controller + Router
├── docker/
│   ├── Dockerfile                        # PHP 8.2 + Apache + PDO MySQL
│   └── init.sql                          # DDL tabel + seed data
├── docker-compose.yml                    # Service app + db
├── README.md
├── DOKUMENTASI.md
└── STRUCTURE.md
```

## 2. Mapping ke Struktur Flask MVC

```
bi-dashboard-flask/
├── app.py                                # Entry point + Flask app initialization
├── config.py                             # Konfigurasi (APP_NAME, DB config, timezone)
├── requirements.txt                      # Python dependencies
├── controllers/
│   ├── __init__.py
│   ├── dashboard_controller.py          # Route: /, /dashboard
│   ├── sales_controller.py              # Route: /sales
│   └── api_controller.py                # Route: /api/* (5 endpoints JSON)
├── models/
│   ├── __init__.py
│   └── sales_model.py                    # Semua query database (7 method)
├── templates/
│   ├── layout/
│   │   └── base.html                    # Jinja2 base template (sidebar + navbar)
│   ├── dashboard/
│   │   └── index.html                   # Halaman overview
│   ├── sales/
│   │   └── index.html                   # Halaman tabel penjualan
│   └── 404.html                         # Halaman error
├── static/
│   ├── css/
│   │   └── app.css                       # Copy dari PHP (tanpa perubahan)
│   └── js/
│       └── app.js                        # Copy dari PHP (tanpa perubahan)
└── docker/
    ├── Dockerfile                        # Python 3.x + Flask
    └── init.sql                          # Copy dari PHP (tanpa perubahan)
```

## 3. Identifikasi File PHP

- **File route**: `public/index.php` (Front Controller dengan switch/case routing)
- **File database**: `app/config/database.php` (Fungsi `getDB()` menggunakan PDO)
- **File login**: **TIDAK ADA** (project ini tanpa sistem autentikasi)
- **File CRUD**: `app/models/SalesModel.php` (hanya operasi READ, tidak ada CREATE/UPDATE/DELETE)
- **File report**: 
  - `app/controllers/DashboardController.php` (KPI cards + charts)
  - `app/controllers/ApiController.php` (5 endpoint JSON untuk Chart.js)
- **Layout/header/footer**: `app/views/layout/main.php` (template HTML lengkap dengan sidebar & navbar)

## 4. List File yang Perlu Dikonversi

### File PHP → Python (Konversi Logic)

| File PHP | File Python | Tugas Konversi |
|----------|-------------|----------------|
| `app/config/config.php` | `config.py` | Konstanta global → Flask config |
| `app/config/database.php` | `models/__init__.py` | PDO → mysql-connector-python |
| `public/index.php` | `app.py` | Router → Flask routes |
| `app/controllers/DashboardController.php` | `controllers/dashboard_controller.py` | Class → Flask view functions |
| `app/controllers/SalesController.php` | `controllers/sales_controller.py` | Class → Flask view functions |
| `app/controllers/ApiController.php` | `controllers/api_controller.py` | Class → Flask view functions + jsonify |
| `app/models/SalesModel.php` | `models/sales_model.py` | PDO queries → mysql-connector queries |

### File PHP → Jinja2 Templates (Konversi View)

| File PHP | File Jinja2 | Tugas Konversi |
|----------|-------------|----------------|
| `app/views/layout/main.php` | `templates/layout/base.html` | PHP syntax → Jinja2 syntax |
| `app/views/dashboard/index.php` | `templates/dashboard/index.html` | PHP echo → Jinja2 variables |
| `app/views/sales/index.php` | `templates/sales/index.html` | PHP loop → Jinja2 loop |
| `app/views/404.php` | `templates/404.html` | PHP → Jinja2 |

### File Static (Copy Tanpa Perubahan)

- `public/css/app.css` → `static/css/app.css`
- `public/js/app.js` → `static/js/app.js`
- `docker/init.sql` → `docker/init.sql`

### File Docker (Konversi)

| File PHP | File Python | Tugas Konversi |
|----------|-------------|----------------|
| `docker/Dockerfile` | `docker/Dockerfile` | PHP 8.2 → Python 3.x + Flask |
| `docker-compose.yml` | `docker-compose.yml` | Update service definition |

### File Documentation (Copy Tanpa Perubahan)

- `README.md` → `README.md` (update instruksi)
- `DOKUMENTASI.md` → `DOKUMENTASI.md` (opsional update)
- `STRUCTURE.md` → `STRUCTURE.md` (opsional update)

## 5. Dependency Python yang Dibutuhkan

```txt
Flask==3.0.0
mysql-connector-python==8.2.0
python-dotenv==1.0.0
```

**Penjelasan:**
- `Flask`: Web framework native (sesuai constraint)
- `mysql-connector-python`: Driver MySQL tanpa ORM (sesuai constraint "tidak gunakan SQLAlchemy")
- `python-dotenv`: Load environment variables dari .env file (untuk DB config)

**Tidak digunakan:**
- SQLAlchemy (sesuai constraint)
- Flask Blueprint (sesuai constraint)
- ORM apapun (sesuai constraint)

## Ringkasan Arsitektur Flask MVC

- **Entry point**: `app.py` (Flask app + routes)
- **Controllers**: 3 file di folder `controllers/` (tanpa class, gunakan view functions sederhana)
- **Models**: 1 file `sales_model.py` dengan fungsi query menggunakan mysql-connector
- **Views**: Jinja2 templates di `templates/` dengan inheritance dari `base.html`
- **Database**: Direct MySQL connection via mysql-connector-python (tanpa ORM)
- **Static**: CSS dan JS copy dari PHP tanpa perubahan
