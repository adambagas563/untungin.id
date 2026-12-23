<?php defined('UNTUNGIN_APP') || exit; ?>
<div class="mobile-top">
  <a href="dashboard.php">
    <img class="logo-dark-hide" src="assets/images/logo.svg" alt="Untungin.id">
    <img class="logo-dark-show" src="assets/images/logo-light.svg" alt="Untungin.id">
  </a>
  <div style="display:flex;align-items:center;gap:8px">
    <?php
    /* Badge stok habis/menipis — gunakan cache dari sidebar.php jika sudah ada */
    $__now = time();
    if (!isset($_SESSION['stok_badge']) || $__now - ($_SESSION['stok_badge_at'] ?? 0) > 120) {
        $__stok = api_auth('GET', '/products', ['status' => 'habis', 'page_size' => 1]);
        $__habis = (int) ($__stok['meta']['counts']['habis'] ?? 0);
        $__menipis = (int) ($__stok['meta']['counts']['menipis'] ?? 0);
        $_SESSION['stok_badge'] = $__habis + $__menipis;
        $_SESSION['stok_badge_at'] = $__now;
    }
    $__badge = (int) $_SESSION['stok_badge'];
    if ($__badge > 0):
    ?>
    <a href="inventaris.php" class="notif-bell" title="<?= $__badge ?> barang stok habis/menipis" aria-label="<?= $__badge ?> barang perlu diisi ulang">
      <?= icon('box', 'icon') ?>
      <span class="notif-dot"><?= $__badge > 9 ? '9+' : $__badge ?></span>
    </a>
    <?php endif; ?>
    <button type="button" data-theme-toggle aria-label="Ganti tema" style="background:none;border:0;padding:6px;color:var(--muted);cursor:pointer"><?= icon('eye', 'icon') ?></button>
    <button type="button" aria-label="Buka menu" aria-controls="sidebar" data-drawer-open><?= icon('menu', 'icon') ?></button>
  </div>
</div>
<?php
/** Bilah atas halaman: jejak halaman + penanda data contoh (hanya akun demo). */
function page_top(string $crumb): void {
    $demo = !empty(current_business()['is_demo']);
    echo '<div class="topline"><div class="crumb">Ruang kerja / <span>' . e($crumb) . '</span></div>'
       . ($demo ? '<span class="pill">Data contoh</span>' : '')
       . '<span style="font-size:11px;color:var(--muted);margin-left:auto">Tekan <kbd class="kbd">?</kbd> untuk pintasan</span>'
       . '</div>';
}
