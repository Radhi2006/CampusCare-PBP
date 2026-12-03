<?php
/**
 * Konfigurasi utama aplikasi Campus Service & Facility Management.
 * Ubah nilai DB_* sesuai pengaturan MySQL di komputer Anda.
 */

// ---- Database ----
define('DB_HOST', '127.0.0.1');
define('DB_PORT', 3306);
define('DB_NAME', 'campus_service');
define('DB_USER', 'root');
define('DB_PASS', '@Asabri218');

// ---- Aplikasi ----
define('APP_NAME', 'CampusCare');
define('APP_TAGLINE', 'Campus Service & Facility Management');
// Kosongkan jika aplikasi dijalankan dari root (php -S localhost:8000)
define('BASE_URL', '');
define('DEFAULT_LANG', 'id');
define('PER_PAGE', 10);

// ---- Upload ----
define('UPLOAD_DIR', __DIR__ . '/../uploads/reports/');
define('UPLOAD_URL', BASE_URL . '/uploads/reports/');
define('MAX_UPLOAD_SIZE', 2 * 1024 * 1024); // 2 MB
define('ALLOWED_EXT', ['jpg', 'jpeg', 'png']);
define('ALLOWED_MIME', ['image/jpeg', 'image/png']);

date_default_timezone_set('Asia/Jakarta');
