<?php
/**
 * File bootstrap: dipanggil di baris paling atas setiap halaman.
 * Memuat konfigurasi, memulai session, dan memuat semua helper.
 */
require_once __DIR__ . '/../config/config.php';

session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_name('campuscare_session');
session_start();

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/lang.php';
require_once __DIR__ . '/icons.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/auth.php';
