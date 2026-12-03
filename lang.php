<?php
/**
 * Language switcher: lang.php?l=id atau lang.php?l=en
 * Menyimpan pilihan bahasa ke session lalu kembali ke halaman sebelumnya.
 */
require __DIR__ . '/includes/init.php';

$lang = $_GET['l'] ?? DEFAULT_LANG;
if (in_array($lang, ['id', 'en'], true)) {
    $_SESSION['lang'] = $lang;
}

// Kembali ke halaman asal (hanya jika masih di host yang sama)
$back = $_SERVER['HTTP_REFERER'] ?? '';
$host = $_SERVER['HTTP_HOST'] ?? '';
if ($back && parse_url($back, PHP_URL_HOST) . (parse_url($back, PHP_URL_PORT) ? ':' . parse_url($back, PHP_URL_PORT) : '') === $host) {
    header('Location: ' . $back);
    exit;
}
redirect(is_logged_in() ? 'dashboard.php' : 'index.php');
