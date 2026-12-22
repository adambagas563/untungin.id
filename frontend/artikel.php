<?php
require __DIR__ . '/includes/api.php';
require __DIR__ . '/includes/public.php';
$articles = [
 'hpp' => ['Keuangan', 'Cara menghitung HPP sebelum menetapkan harga jual', 6, [
  ['Apa itu HPP?', 'HPP (harga pokok produksi) adalah seluruh biaya yang keluar untuk menghasilkan satu produk. Harga jual yang tidak berpijak pada HPP membuat Anda bisa terlihat ramai tetapi tidak untung.'],
  ['Rumus sederhana', 'Jumlahkan bahan baku, biaya produksi (tenaga kerja, listrik, gas), kemasan, dan biaya operasional yang terkait produk. Bagi totalnya dengan jumlah produk yang dihasilkan. Contoh: total biaya Rp280.000 untuk 40 gelas berarti HPP Rp7.000 per gelas.'],
  ['Dari HPP ke harga jual', 'Laba per produk = harga jual − HPP. Margin = laba ÷ harga jual × 100%. Jika Anda menargetkan margin 40%, harga jual minimal HPP ÷ 0,6. Untuk HPP Rp7.000, itu sekitar Rp11.700.'],
  ['Kesalahan yang sering terjadi', 'Lupa memasukkan kemasan dan biaya kecil seperti gas atau label, memakai harga bahan lama, atau tidak menghitung produk yang terbuang. Hitung ulang HPP setiap harga bahan berubah. Kalkulator laba di Untungin.id membantu langkah ini.']]],
 'restok' => ['Operasional', 'Cara menentukan kapan harus restok barang', 5, [
  ['Tentukan batas minimum', 'Batas minimum adalah jumlah stok yang masih aman sampai barang baru datang. Hitung dari pemakaian rata-rata per hari dikalikan lama pengiriman, lalu tambahkan cadangan kecil.'],
  ['Contoh', 'Jika kedai memakai 1 kg biji kopi per hari dan pemasok butuh 3 hari, batas minimum 5 kg memberi cadangan 2 hari. Saat stok turun di bawah 5 kg, saatnya memesan.'],
  ['Kebiasaan yang membantu', 'Cek stok pada hari yang sama setiap pekan, hitung ulang stok fisik secara berkala, dan catat setiap barang masuk dan keluar. Peringatan stok menipis di Untungin.id membantu Anda melihat barang yang perlu diisi ulang.']]],
 'pisahkan-uang' => ['Manajemen usaha', 'Pisahkan uang pribadi dan uang usaha sejak awal', 7, [
  ['Mengapa penting', 'Bila uang pribadi dan usaha bercampur, Anda sulit tahu apakah usaha benar-benar untung. Pemisahan juga memudahkan saat mengajukan pembiayaan atau menyusun laporan.'],
  ['Langkah awal', 'Buka rekening atau dompet digital khusus usaha. Tetapkan gaji pemilik yang diambil rutin, misalnya setiap awal bulan, dan catat sebagai pengeluaran.'],
  ['Disiplin pencatatan', 'Catat semua pemasukan dan pengeluaran usaha, termasuk pengambilan pribadi. Tinjau laporan bulanan untuk melihat laba bersih yang sebenarnya.']]],
];
$slug = get('slug');
if (!isset($articles[$slug])) { http_response_code(404); }
[$cat, $title, $min, $sections] = $articles[$slug] ?? ['', 'Artikel tidak ditemukan', 0, []];
$page_title = $title; $layout = 'public';
include __DIR__ . '/includes/header.php';
public_nav(); ?>
<main class="article" id="konten">
  <a class="back" href="index.php#artikel"><?= icon('left', 'icon icon-sm') ?> Kembali ke panduan</a>
  <?php if ($sections): ?><span class="chip"><?= e($cat) ?></span><h1><?= e($title) ?></h1><p class="meta"><?= (int) $min ?> menit baca</p>
    <?php foreach ($sections as [$h, $p]): ?><h2><?= e($h) ?></h2><p><?= e($p) ?></p><?php endforeach; ?>
    <p style="margin-top:28px"><a class="btn btn-primary" href="<?= is_logged_in() ? 'hitung-laba.php' : 'register.php' ?>">Coba kalkulator laba</a></p>
  <?php else: ?><h1>Artikel tidak ditemukan</h1><p>Artikel yang Anda cari tidak tersedia.</p><?php endif; ?>
</main>
<?php public_footer(); include __DIR__ . '/includes/footer.php';
