<?php
require __DIR__ . '/includes/api.php';
require __DIR__ . '/includes/public.php';
$privasi = get('page') === 'privasi';
$page_title = $privasi ? 'Kebijakan Privasi' : 'Syarat Penggunaan'; $layout = 'public';
include __DIR__ . '/includes/header.php';
public_nav(); ?>
<main class="article" id="konten"><h1><?= e($page_title) ?></h1>
  <p class="meta">Dokumen contoh. Ganti dengan teks yang ditinjau penasihat hukum Anda sebelum peluncuran.</p>
<?php if ($privasi): ?>
  <h2>Data yang kami simpan</h2><p>Nama, email, nama usaha, serta transaksi, stok, dan perhitungan yang Anda masukkan. Kata sandi disimpan dalam bentuk hash, tidak pernah dalam teks biasa.</p>
  <h2>Penggunaan data</h2><p>Data dipakai untuk menampilkan ringkasan, laporan, dan saran bagi akun Anda sendiri. Data satu akun tidak dapat diakses akun lain.</p>
  <h2>Saran AI</h2><p>Jika fitur ringkasan AI diaktifkan, ringkasan angka usaha Anda dikirim ke penyedia model bahasa untuk menyusun teks saran.</p>
<?php else: ?>
  <h2>Penggunaan layanan</h2><p>Anda bertanggung jawab atas kebenaran data yang dimasukkan dan atas keamanan kata sandi akun.</p>
  <h2>Saran dan laporan</h2><p>Laporan dan saran bersifat informasi pendukung, bukan nasihat keuangan, pajak, atau hukum profesional. Keputusan usaha tetap menjadi tanggung jawab Anda.</p>
<?php endif; ?></main>
<?php public_footer(); include __DIR__ . '/includes/footer.php';
