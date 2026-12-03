<?php
/**
 * Language switcher (Indonesia / English).
 * Bahasa aktif disimpan di $_SESSION['lang'] dan teks diambil dari folder /lang.
 */

function current_lang(): string
{
    $lang = $_SESSION['lang'] ?? DEFAULT_LANG;
    return in_array($lang, ['id', 'en'], true) ? $lang : DEFAULT_LANG;
}

/**
 * Terjemahkan sebuah key. Parameter :nama akan diganti dengan nilai di $params.
 * Contoh: __('welcome', ['name' => 'Budi'])
 */
function __(string $key, array $params = []): string
{
    static $dict = [];
    $lang = current_lang();
    if (!isset($dict[$lang])) {
        $dict[$lang] = require __DIR__ . '/../lang/' . $lang . '.php';
    }
    $text = $dict[$lang][$key] ?? $key;
    foreach ($params as $name => $value) {
        $text = str_replace(':' . $name, (string) $value, $text);
    }
    return $text;
}
