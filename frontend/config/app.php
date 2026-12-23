<?php
defined('UNTUNGIN_APP') || exit;
/**
 * Konfigurasi frontend. Nilai dapat diubah lewat environment variable server web
 * atau dengan membuat config/app.local.php (diabaikan git) yang mengembalikan array override.
 * Frontend TIDAK menyimpan kredensial database; semua data diambil dari API Python.
 */
$config = [
    'app_name'    => 'Untungin.id',
    'api_base'    => getenv('UNTUNGIN_API_BASE') ?: 'https://untunginid-production.up.railway.app/api',
    'api_timeout' => 20,
    'session_name'=> 'untungin_sid',
    'idle_timeout' => 3600,        // detik tanpa aktivitas sebelum sesi berakhir
    'absolute_timeout' => 28800,   // masa berlaku maksimum satu sesi login
    'trust_proxy_header' => false, // true HANYA jika PHP berada di belakang reverse proxy tepercaya (Nginx/Cloudflare)
    // Secret untuk CSRF HMAC — override via env var UNTUNGIN_CSRF_SECRET di Railway
    'csrf_secret' => getenv('UNTUNGIN_CSRF_SECRET') ?: 'untungin-csrf-default-secret-railway-2024',
];
$local = __DIR__ . '/app.local.php';
if (is_file($local)) {
    $config = array_replace($config, (array) require $local);
}
return $config;
