<?php defined('UNTUNGIN_APP') || exit; ?>
<?php
$items = [
    ['dashboard.php', 'grid', 'Ringkasan', 'ringkasan'],
    ['transaksi.php', 'swap', 'Transaksi', 'transaksi'],
    ['hitung-laba.php', 'calc', 'Hitung laba', 'hitung-laba'],
    ['inventaris.php', 'box', 'Inventaris', 'inventaris'],
    ['laporan.php', 'chart', 'Laporan', 'laporan'],
    ['hutang-piutang.php', 'wallet', 'Hutang & Piutang', 'hutang-piutang'],
    ['saran-ai.php', 'sparkle', 'Saran AI', 'saran-ai'],
    ['kategori.php', 'tag', 'Kategori', 'kategori'],
];
$biz = current_business();
/* Badge stok habis+menipis — cache 2 menit */
$__now = time();
if (!isset($_SESSION['stok_badge']) || $__now - ($_SESSION['stok_badge_at'] ?? 0) > 120) {
    $__stok = api_auth('GET', '/products', ['status' => 'habis', 'page_size' => 1]);
    $__habis   = (int) ($__stok['meta']['counts']['habis']   ?? 0);
    $__menipis = (int) ($__stok['meta']['counts']['menipis'] ?? 0);
    $_SESSION['stok_badge']    = $__habis + $__menipis;
    $_SESSION['stok_badge_at'] = $__now;
}
$__badge = (int) $_SESSION['stok_badge'];
?>
<aside class="sidebar" id="sidebar" aria-label="Navigasi utama">
  <a class="logo" href="dashboard.php" aria-label="Untungin.id">
    <img class="logo-dark-hide" src="assets/images/logo.svg" alt="Untungin.id">
    <img class="logo-dark-show" src="assets/images/logo-light.svg" alt="Untungin.id">
  </a>
  <div class="biz-box"><div class="eyebrow">Usaha aktif</div><strong><?= e($biz['name'] ?? '') ?></strong></div>
  <div class="nav-label">Ruang kerja</div>
  <nav class="nav">
    <?php foreach ($items as [$href, $ic, $label, $key]): ?>
      <a href="<?= $href ?>" class="<?= ($active ?? '') === $key ? 'active' : '' ?>" <?= ($active ?? '') === $key ? 'aria-current="page"' : '' ?>>
        <?= icon($ic) ?><span><?= e($label) ?></span>
        <?php if ($key === 'inventaris' && $__badge > 0): ?>
          <span class="nav-badge" aria-label="<?= $__badge ?> barang perlu perhatian"><?= $__badge > 9 ? '9+' : $__badge ?></span>
        <?php endif; ?>
      </a>
    <?php endforeach; ?>
  </nav>
  <?php if (($biz['plan'] ?? 'gratis') === 'gratis'): ?>
  <div class="plan-box"><div class="eyebrow">Paket gratis</div><p>Butuh laporan lebih detail?</p><a href="index.php#harga">Lihat paket Pro <?= icon('up-right', 'icon icon-sm') ?></a></div>
  <?php endif; ?>
  <div class="side-foot">
    <a href="profile.php" class="<?= ($active ?? '') === 'profil' ? 'active' : '' ?>"><?= icon('user') ?> <?= e(current_user()['full_name'] ?? 'Profil') ?></a>
    <button class="theme-toggle" data-theme-toggle aria-label="Ganti tema terang/gelap">
      <?= icon('eye', 'icon icon-sm') ?>
      <span>Mode gelap</span>
      <span class="toggle-track" aria-hidden="true"><span class="toggle-thumb"></span></span>
    </button>
    <form method="post" action="logout.php"><?= csrf_field() ?><button class="link-btn" style="width:100%;text-align:left;padding:8px 12px;color:var(--muted);display:flex;gap:10px;align-items:center;font-weight:500;font-size:13.5px"><?= icon('logout') ?> Keluar</button></form>
  </div>
</aside>
