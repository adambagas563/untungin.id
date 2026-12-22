<?php
// Installer - download semua file dari GitHub
$repo = "adambagas563/untungin.id";
$branch = "main";
$base_url = "https://raw.githubusercontent.com/$repo/$branch/frontend";
$base_dir = __DIR__;

$files = [
    ".htaccess",
    "artikel.php",
    "dashboard.php",
    "export.php",
    "forgot-password.php",
    "hitung-laba.php",
    "hutang-piutang.php",
    "index.php",
    "inventaris.php",
    "kategori.php",
    "laporan.php",
    "legal.php",
    "login.php",
    "logout.php",
    "password-updated.php",
    "profile.php",
    "register.php",
    "reset-password.php",
    "saran-ai.php",
    "setup-email.php",
    "stok.php",
    "tambah-barang.php",
    "tambah-transaksi.php",
    "transaksi.php",
    "assets/css/app.css",
    "assets/images/favicon.png",
    "assets/images/logo-light.png",
    "assets/images/logo-light.svg",
    "assets/images/logo.png",
    "assets/images/logo.svg",
    "assets/js/app.js",
    "assets/js/charts.js",
    "config/.htaccess",
    "config/app.php",
    "includes/.htaccess",
    "includes/api.php",
    "includes/auth.php",
    "includes/footer.php",
    "includes/header.php",
    "includes/navbar.php",
    "includes/public.php",
    "includes/sidebar.php",
];

echo "<pre>\n";
$ok = 0; $fail = 0;

foreach ($files as $file) {
    $url = "$base_url/$file";
    $dest = $base_dir . "/" . $file;
    $dir = dirname($dest);
    if (!is_dir($dir)) mkdir($dir, 0755, true);
    $content = @file_get_contents($url);
    if ($content !== false) {
        file_put_contents($dest, $content);
        echo "✓ $file\n";
        $ok++;
    } else {
        echo "✗ GAGAL: $file\n";
        $fail++;
    }
}

echo "\nSelesai: $ok berhasil, $fail gagal\n";
if ($fail === 0) {
    echo "Semua file berhasil! Hapus file install.php ini setelah selesai.\n";
    // Hapus diri sendiri
    unlink(__FILE__);
    echo "install.php sudah dihapus otomatis.\n";
}
echo "</pre>";
