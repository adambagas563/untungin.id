<?php
require __DIR__ . '/includes/api.php';
require_login();
if (is_post() && post('action') === 'delete') {
    csrf_verify();
    $r = api_auth('DELETE', '/products/' . (int) post('id'));
    flash($r['ok'] ? 'success' : 'error', $r['ok'] ? 'Barang dihapus.' : err_message($r));
    redirect('inventaris.php');
}
$q = get('q'); $status = in_array(get('status'), ['aman', 'menipis', 'habis'], true) ? get('status') : '';
$r = api_auth('GET', '/products', ['q' => $q, 'status' => $status, 'page_size' => 200]);
// Jika ada filter aktif, ambil semua produk sekali lagi hanya untuk counts & attention list;
// jika tidak ada filter, gunakan hasil yang sama untuk menghindari API call ganda.
if ($q || $status) {
    $all = api_auth('GET', '/products', ['page_size' => 200]);
} else {
    $all = $r;
}
$counts = $all['meta']['counts'] ?? ['total' => 0, 'menipis' => 0, 'habis' => 0];
$attention = array_values(array_filter($all['data'] ?? [], fn($p) => $p['status'] !== 'aman'));
$mov = api_auth('GET', '/inventory/movements', ['limit' => 10])['data'] ?? [];
$page_title = 'Inventaris'; $active = 'inventaris';
include __DIR__ . '/includes/header.php';
page_top('Inventaris');
$badge = fn($p) => '<span class="badge badge-' . e($p['status']) . '">' . e($p['status_label']) . '</span>';
?>
<div class="page-head"><div><h1>Inventaris</h1><p>Pantau persediaan dan lihat barang yang perlu diisi ulang.</p></div>
  <a class="btn btn-primary" href="tambah-barang.php"><?= icon('plus', 'icon icon-sm') ?> Tambah barang</a></div>
<?php render_flashes(); ?>
<div class="stats stats-3">
  <div class="stat sm"><div class="label">Barang tercatat</div><div class="value" data-count="<?= (int) $counts['total'] ?>"><?= (int) $counts['total'] ?></div><div class="sub">Semua barang</div></div>
  <div class="stat sm"><div class="label">Stok menipis</div><div class="value" data-count="<?= (int) $counts['menipis'] ?>"><?= (int) $counts['menipis'] ?></div><div class="sub">Di bawah batas minimum</div></div>
  <div class="stat sm dark"><div class="label">Stok habis</div><div class="value" data-count="<?= (int) $counts['habis'] ?>"><?= (int) $counts['habis'] ?></div><div class="sub">Perlu diisi ulang</div></div>
</div>
<div class="toolbar"><form method="get">
  <div class="left"><div class="search"><?= icon('search') ?><label class="sr-only" for="q">Cari barang</label><input class="input" id="q" type="search" name="q" value="<?= e($q) ?>" placeholder="Cari barang atau SKU…"></div><button class="btn" type="submit">Cari</button></div>
  <div class="right"><select class="select" name="status" aria-label="Status stok" data-autosubmit style="width:auto"><option value="">Semua status</option>
    <?php foreach (['aman' => 'Aman', 'menipis' => 'Stok menipis', 'habis' => 'Habis'] as $k => $l): ?><option value="<?= $k ?>" <?= $status === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></div>
</form></div>

<?php if (!$r['ok']): ?><div class="alert alert-error" role="alert"><?= e(err_message($r)) ?></div>
<?php elseif (empty($r['data'])): ?>
  <div class="card empty"><span class="chip"><?= icon('box', 'icon icon-sm') ?> Inventaris</span><h2><?= ($q || $status) ? 'Barang tidak ditemukan' : 'Belum ada barang' ?></h2>
    <p><?= ($q || $status) ? 'Coba kata kunci atau status lain.' : 'Tambahkan barang pertama untuk mulai memantau stok dan batas minimum.' ?></p><a class="btn btn-primary" href="tambah-barang.php">+ Tambah barang</a></div>
<?php else: ?>
<div class="card">
  <div class="card-head"><h2>Daftar persediaan</h2><span class="meta"><?= count($r['data']) ?> barang</span></div>
  <div class="tbl-wrap d-only"><table class="tbl"><thead><tr><th>Barang</th><th>SKU</th><th>Stok</th><th>Batas minimum</th><th>Status</th><th></th></tr></thead><tbody>
  <?php foreach ($r['data'] as $p):
    $pct_stock = $p['min_stock'] > 0 ? min(100, round($p['stock'] / $p['min_stock'] * 100)) : 100;
  ?>
    <tr><td><?= e($p['name']) ?></td><td class="strong"><?= e($p['sku']) ?></td>
      <td>
        <?= e(qty($p['stock'])) ?> <?= e($p['unit']) ?>
        <div class="stock-bar"><div class="stock-bar-fill <?= e($p['status']) ?>" data-pct="<?= $pct_stock ?>" style="width:0"></div></div>
      </td>
      <td class="strong"><?= e(qty($p['min_stock'])) ?> <?= e($p['unit']) ?></td><td><?= $badge($p) ?></td>
      <td><div class="row-actions"><a class="link-btn" href="stok.php?id=<?= (int) $p['id'] ?>">Stok</a><a class="link-btn" href="tambah-barang.php?id=<?= (int) $p['id'] ?>">Ubah</a>
        <form method="post" data-confirm="Hapus <?= e($p['name']) ?>? Riwayat stok barang ini juga akan terhapus."><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $p['id'] ?>"><button class="link-btn danger" type="submit">Hapus</button></form></div></td></tr>
  <?php endforeach; ?></tbody></table></div>
  <ul class="m-list m-only"><?php foreach ($r['data'] as $p): ?>
    <li><a href="stok.php?id=<?= (int) $p['id'] ?>" style="color:inherit;display:flex;justify-content:space-between;width:100%;gap:10px"><div><b><?= e($p['name']) ?></b><small><?= e($p['sku']) ?> · Min. <?= e(qty($p['min_stock'])) ?> <?= e($p['unit']) ?></small></div><div class="r"><?= e(qty($p['stock'])) ?> <?= e($p['unit']) ?><br><?= $badge($p) ?></div></a></li>
  <?php endforeach; ?></ul>
</div>
<?php endif; ?>

<?php if ($attention): ?>
<div class="notice"><strong><?= count($attention) ?> barang perlu perhatian</strong><p>Periksa stok <?= e(implode(', ', array_map(fn($p) => mb_strtolower($p['name']), array_slice($attention, 0, 4)))) ?> sebelum belanja berikutnya.</p></div>
<?php endif; ?>

<?php if ($mov): ?>
<div class="card" style="margin-top:16px"><div class="card-head"><h2>Riwayat stok terbaru</h2></div>
  <div class="tbl-wrap"><table class="tbl"><thead><tr><th>Waktu</th><th>Barang</th><th>Gerakan</th><th class="num">Jumlah</th><th class="num">Stok akhir</th><th>Catatan</th></tr></thead><tbody>
  <?php $lbl = ['in' => 'Masuk', 'out' => 'Keluar', 'adjustment' => 'Penyesuaian']; foreach ($mov as $m): ?>
    <tr><td><?= e(tgl(substr($m['created_at'], 0, 10))) ?></td><td><?= e($m['product_name']) ?></td><td><?= e($lbl[$m['movement_type']] ?? $m['movement_type']) ?></td>
      <td class="num"><?= $m['movement_type'] === 'out' ? '−' : ($m['movement_type'] === 'in' ? '+' : '±') ?><?= e(qty($m['quantity'])) ?> <?= e($m['unit']) ?></td><td class="num"><?= e(qty($m['stock_after'])) ?></td><td><?= e($m['notes'] ?? '') ?></td></tr>
  <?php endforeach; ?></tbody></table></div></div>
<?php endif; ?>
<?php include __DIR__ . '/includes/footer.php';
