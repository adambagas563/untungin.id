<?php
// FILE INI HANYA UNTUK DEBUG - HAPUS SETELAH SELESAI
if ($_SERVER['REMOTE_ADDR'] !== '127.0.0.1') {
    // Izinkan akses dari mana saja sementara untuk debug
}
$keys = ['DATABASE_URL','MYSQL_URL','MYSQLHOST','MYSQLPORT','MYSQLUSER','MYSQLDATABASE','MYSQL_PUBLIC_URL'];
$out = [];
foreach ($keys as $k) {
    $v = getenv($k);
    if ($v !== false) {
        // Sensor password
        $v = preg_replace('/:[^@\/]+@/', ':***@', $v);
        $out[$k] = $v;
    } else {
        $out[$k] = null;
    }
}
// Cek apakah PDO MySQL tersedia
$out['pdo_mysql_loaded'] = extension_loaded('pdo_mysql');
$out['pdo_loaded'] = extension_loaded('pdo');
header('Content-Type: application/json');
echo json_encode($out, JSON_PRETTY_PRINT);
