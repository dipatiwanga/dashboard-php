<?php
/**
 * Konfigurasi Aplikasi
 * Semua konstanta global didefinisikan di sini
 */

// Base path aplikasi (satu level di atas /public)
define('BASE_PATH', dirname(__DIR__, 2));

// URL dasar — sesuaikan jika deploy di subfolder
define('BASE_URL', '/');

// Nama aplikasi
define('APP_NAME', 'BI Dashboard');

// Timezone
date_default_timezone_set('Asia/Jakarta');
