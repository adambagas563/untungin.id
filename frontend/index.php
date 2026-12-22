<?php
require __DIR__ . '/includes/api.php';
require __DIR__ . '/includes/public.php';
$page_title = 'Untungin.id'; $layout = 'public';
include __DIR__ . '/includes/header.php';
public_nav('beranda');
$features = [
  ['wallet', 'Keuangan', 'Catat pemasukan dan pengeluaran. Ketahui ke mana uang usaha Anda pergi.'],
  ['calc', 'Kalkulator laba', 'Hitung HPP, margin, dan harga jual sebelum menetapkan harga produk.'],
  ['box', 'Inventaris', 'Pantau jumlah persediaan dan lihat barang yang perlu segera diisi ulang.'],
  ['chart', 'Laporan usaha', 'Bandingkan pemasukan, pengeluaran, dan laba dari periode ke periode.'],
  ['sparkle', 'Saran AI', 'Lihat rekomendasi berdasarkan data usaha, lalu pilih tindakan yang sesuai.'],
  ['eye', 'Ringkasan harian', 'Cek transaksi dan stok yang perlu perhatian dalam satu tampilan.'],
];
$guides = [['hpp', 'Keuangan', 'Cara menghitung HPP sebelum menetapkan harga jual', '6'], ['restok', 'Operasional', 'Cara menentukan kapan harus restok barang', '5'], ['pisahkan-uang', 'Manajemen usaha', 'Pisahkan uang pribadi dan uang usaha sejak awal', '7']];
?>
<main id="konten">
<section class="hero"><div class="container">
  <div>
    <span class="tag">Platform usaha untuk UMKM Indonesia</span>
    <h1>Bisnis Jalan, Keuntungan Terpantau.</h1>
    <p class="lead">Kelola keuangan, hitung keuntungan, pantau stok, dan dapatkan saran untuk mengembangkan usaha Anda.</p>
    <div class="btns"><a class="btn btn-primary" href="register.php">Mulai Gratis <?= icon('up-right', 'icon icon-sm') ?></a><a class="btn" href="#fitur">Lihat Fitur <?= icon('down', 'icon icon-sm') ?></a></div>
    <div class="ticks"><span>✓ Tanpa kartu kredit</span><span>· Untuk usaha kecil</span></div>
  </div>
  <div class="preview" aria-label="Contoh tampilan ringkasan usaha">
    <div class="top"><b>01 / Ringkasan usaha</b><span>Live · Data contoh</span></div>
    <div class="inner">
      <div style="display:flex;justify-content:space-between;align-items:flex-start"><div><h3>Kedai Rasa Nusantara</h3><small>Ringkasan bulan ini</small></div><span class="chip" style="font-size:10px;padding:3px 9px">Demo</span></div>
      <div class="mini-stats"><div>Pemasukan<b>Rp24,8 jt</b></div><div>Pengeluaran<b>Rp16,4 jt</b></div><div>Laba bersih<b>Rp8,4 jt</b></div></div>
      <svg viewBox="0 0 300 90" width="100%" role="img" aria-label="Contoh grafik tren laba naik" style="display:block;border-radius:8px;overflow:hidden"><defs><linearGradient id="g1" x1="0" y1="0" x2="0" y2="1"><stop offset="0%" stop-color="#16a34a" stop-opacity=".18"/><stop offset="100%" stop-color="#16a34a" stop-opacity="0"/></linearGradient></defs><path d="M0 72 L40 65 L85 69 L130 44 L175 51 L220 30 L265 18 L300 14 L300 90 L0 90Z" fill="url(#g1)"/><path d="M0 72 L40 65 L85 69 L130 44 L175 51 L220 30 L265 18 L300 14" fill="none" stroke="#16a34a" stroke-width="2.5" stroke-linejoin="round" stroke-linecap="round"/></svg>
    </div>
    <div class="ai"><?= icon('sparkle', 'icon icon-sm') ?> <span>Saran AI: Stok kopi menipis — restok sebelum akhir pekan.</span></div>
  </div>
</div></section>
<div class="strip"><div class="container"><small>Untuk berbagai jenis usaha</small><span>Kuliner</span><span>Toko Ritel</span><span>Penjual Online</span><span>Usaha Rumahan</span></div></div>

<section class="sec alt" id="fitur"><div class="container"><span class="chip">Fitur utama</span>
  <h2>Data usaha yang Anda butuhkan, dalam satu tempat.</h2><p class="intro">Kenali kondisi usaha hari ini dan rencanakan langkah berikutnya.</p>
  <div class="feat-grid"><?php foreach ($features as [$ic, $t, $p]): ?><div class="feat"><div class="ico"><?= icon($ic) ?></div><h3><?= e($t) ?></h3><p><?= e($p) ?></p></div><?php endforeach; ?></div></div></section>

<section class="sec dark" id="cara-kerja"><div class="container"><span class="tag">Cara kerja</span>
  <h2>Mulai dari transaksi pertama.</h2><p class="intro">Tidak perlu menguasai akuntansi untuk memahami keuangan usaha.</p>
  <div class="steps">
    <div class="step-card"><b>01</b><h3>Siapkan profil usaha</h3><p>Isi nama dan jenis usaha agar ringkasan sesuai dengan kebutuhan Anda.</p></div>
    <div class="step-card"><b>02</b><h3>Catat transaksi</h3><p>Tambahkan pemasukan dan pengeluaran saat terjadi.</p></div>
    <div class="step-card"><b>03</b><h3>Tinjau hasilnya</h3><p>Bandingkan laba, pantau stok, dan lihat saran untuk langkah berikutnya.</p></div>
  </div></div></section>

<section class="sec" id="harga"><div class="container"><span class="chip">Harga</span>
  <h2>Pilih paket sesuai kebutuhan.</h2><p class="intro">Mulai gratis, lalu tingkatkan paket saat kebutuhan usaha bertambah.</p>
  <div class="price-grid">
    <div class="price"><div class="head"><h3>Gratis</h3></div><div class="amount">Rp0 <small>/ bulan</small></div><p style="color:var(--muted);font-size:14px">Untuk mulai mencatat keuangan usaha.</p>
      <ul><li><?= icon('check', 'icon icon-sm') ?> Pencatatan transaksi</li><li><?= icon('check', 'icon icon-sm') ?> Kalkulator laba dan HPP</li><li><?= icon('check', 'icon icon-sm') ?> Ringkasan bulanan</li></ul><a class="btn btn-outline" href="register.php">Mulai Gratis <?= icon('up-right', 'icon icon-sm') ?></a></div>
    <div class="price pro"><div class="head"><h3>Pro</h3><small class="eyebrow" style="color:var(--green-700)">Untuk usaha bertumbuh</small></div><div class="amount">Rp79.000 <small>/ bulan</small></div><p style="color:var(--muted);font-size:14px">Untuk usaha yang ingin memantau stok dan laba lebih detail.</p>
      <ul><li><?= icon('check', 'icon icon-sm') ?> Semua fitur paket Gratis</li><li><?= icon('check', 'icon icon-sm') ?> Inventaris dan pengingat stok</li><li><?= icon('check', 'icon icon-sm') ?> Laporan dan saran AI</li></ul><a class="btn btn-primary" href="register.php?paket=pro">Pilih Pro <?= icon('up-right', 'icon icon-sm') ?></a></div>
  </div></div></section>

<section class="sec alt" id="artikel"><div class="container"><span class="chip">Panduan UMKM</span>
  <h2>Panduan praktis untuk usaha Anda.</h2><p class="intro">Mulai dari cara menentukan harga hingga membuat jadwal belanja stok.</p>
  <div class="guide-grid"><?php foreach ($guides as $i => [$slug, $cat, $title, $min]): ?>
    <a class="guide" href="artikel.php?slug=<?= e($slug) ?>"><div class="cat"><span><?= e($cat) ?></span><b>0<?= $i + 1 ?></b></div><h3><?= e($title) ?></h3><small><?= $min ?> menit baca · Baca artikel <?= icon('up-right', 'icon icon-sm') ?></small></a><?php endforeach; ?></div></div></section>

<section class="sec" id="tentang"><div class="container about"><div><span class="chip">Tentang</span><h2>Dibuat untuk pemilik UMKM.</h2></div>
  <div><p>Untungin.id membantu pemilik usaha memahami pemasukan, pengeluaran, dan stok tanpa harus berpindah-pindah alat.</p><strong>Kelola Usaha Lebih Mudah, Ketahui Untung Lebih Cepat.</strong></div></div></section>

<section class="sec alt" id="bantuan"><div class="container"><span class="chip">Bantuan</span><h2>Pertanyaan umum.</h2>
  <details class="faq"><summary>Apakah saya bisa mulai tanpa kartu kredit?</summary><p>Ya. Paket Gratis tidak memerlukan kartu kredit.</p></details>
  <details class="faq"><summary>Apakah saya harus paham akuntansi?</summary><p>Tidak. Formulir transaksi menggunakan istilah yang umum dipakai sehari-hari.</p></details>
  <details class="faq"><summary>Apakah saran AI mengambil keputusan otomatis?</summary><p>Tidak. Saran AI membantu Anda meninjau data. Keputusan tetap di tangan Anda.</p></details>
</div></section>

<div class="container"><div class="cta-box"><small>Siap mulai?</small><h2>Ketahui hasil usaha Anda hari ini.</h2><p>Mulai dengan mencatat pemasukan dan pengeluaran pertama Anda.</p><a class="btn btn-lime" href="register.php">Mulai Gratis <?= icon('up-right', 'icon icon-sm') ?></a></div></div>
</main>
<?php public_footer(); include __DIR__ . '/includes/footer.php';
