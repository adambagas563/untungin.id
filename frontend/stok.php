<?php
require __DIR__ . '/includes/api.php';
require_login();
$id = (int) get('id', post('id', '0'));
$errors = []; $generic = '';
$f = ['movement_type' => 'in', 'quantity' => '', 'notes' => ''];
if (is_post()) {
    csrf_verify();
    foreach ($f as $k => $_) $f[$k] = post($k);
    $qv = parse_money($f['quantity']);
    if ($qv === null) { $errors['quantity'] = 'Masukkan jumlah.'; }
    else {
        $r = api_auth('POST', "/products/$id/movements", [], ['movement_type' => $f['movement_type'], 'quantity' => (float) $qv, 'notes' => $f['notes']]);
        if ($r['ok']) { flash('success', 'Stok diperbarui.'); redirect("stok.php?id=$id"); }
        $errors = field_errors($r); $generic = err_message($r);
    }
}
$r = api_auth('GET', "/products/$id");
if (!$r['ok']) { flash('error', err_message($r)); redirect('inventaris.php'); }
$p = $r['data'];
$page_title = 'Stok ' . $p['name']; $active = 'inventaris';
include __DIR__ . '/includes/header.php';
page_top('Inventaris');
$lbl = ['in' => 'Masuk', 'out' => 'Keluar', 'adjustment' => 'Penyesuaian'];
?>
<a class="back" href="inventaris.php"><?= icon('left', 'icon icon-sm') ?> Kembali ke inventaris</a>
<div class="page-head"><div><h1><?= e($p['name']) ?></h1><p><?= e($p['sku']) ?> · batas minimum <?= e(qty($p['min_stock'])) ?> <?= e($p['unit']) ?></p></div>
  <a class="btn" href="tambah-barang.php?id=<?= $id ?>">Ubah data barang</a></div>
<?php render_flashes(); if ($generic): ?><div class="alert alert-error" role="alert"><?= e($generic) ?></div><?php endif; ?>
<div class="calc-grid">
  <div class="card"><h2>Perbarui stok</h2>
    <form method="post" novalidate style="margin-top:12px"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
      <div class="field"><span class="label-t" id="mv-l">Jenis perubahan</span><div class="seg" role="radiogroup" aria-labelledby="mv-l">
        <?php foreach (['in' => 'Stok masuk', 'out' => 'Stok keluar', 'adjustment' => 'Hitung ulang'] as $k => $l): ?><input type="radio" name="movement_type" id="mv-<?= $k ?>" value="<?= $k ?>" <?= $f['movement_type'] === $k ? 'checked' : '' ?>><label for="mv-<?= $k ?>"><?= $l ?></label><?php endforeach; ?></div></div>
      <div class="field"><label for="quantity">Jumlah (<?= e($p['unit']) ?>)</label><input class="input<?= inv($errors, 'quantity') ?>" id="quantity" name="quantity" value="<?= e($f['quantity']) ?>" inputmode="decimal" placeholder="0"><?= fe($errors, 'quantity') ?><span class="hint">Untuk “Hitung ulang”, isi jumlah stok sebenarnya yang ada sekarang.</span></div>
      <div class="field"><label for="notes">Catatan (opsional)</label><input class="input" id="notes" name="notes" value="<?= e($f['notes']) ?>" maxlength="255" placeholder="Contoh: Belanja di pasar"></div>
      <button class="btn btn-primary" type="submit">Simpan perubahan stok</button></form></div>
  <div class="stat dark" style="padding:22px"><div class="label">Stok saat ini</div><div class="value" style="font-size:46px"><?= e(qty($p['stock'])) ?> <?= e($p['unit']) ?></div><div class="sub"><?= e($p['status_label']) ?></div></div>
</div>
<div class="card" style="margin-top:16px"><div class="card-head"><h2>Riwayat stok</h2></div>
<?php if (empty($p['movements'])): ?><p class="foot-note">Belum ada riwayat.</p><?php else: ?>
  <?php $reason_lbl = ['initial'=>'Stok awal','purchase'=>'Pembelian','sale'=>'Penjualan','manual'=>'Manual','adjustment'=>'Penyesuaian']; ?>
  <div class="tbl-wrap"><table class="tbl"><thead><tr><th>Tanggal</th><th>Jenis</th><th>Sumber</th><th class="num">Jumlah</th><th class="num">Sebelum</th><th class="num">Sesudah</th><th>Catatan</th></tr></thead><tbody>
  <?php foreach ($p['movements'] as $m): ?>
    <tr>
      <td><?= e(tgl(substr($m['created_at'], 0, 10))) ?></td>
      <td><?= e($lbl[$m['movement_type']] ?? $m['movement_type']) ?></td>
      <td><span class="badge badge-<?= e($m['reason'] ?? 'manual') ?>"><?= e($reason_lbl[$m['reason']] ?? ($m['reason'] ?? '—')) ?></span></td>
      <td class="num"><?= e(qty($m['quantity'])) ?></td>
      <td class="num"><?= e(qty($m['stock_before'])) ?></td>
      <td class="num strong"><?= e(qty($m['stock_after'])) ?></td>
      <td style="color:var(--muted);font-size:13px"><?= e($m['notes'] ?? '') ?></td>
    </tr>
  <?php endforeach; ?>
  </tbody></table></div><?php endif; ?></div>
<?php include __DIR__ . '/includes/footer.php';
