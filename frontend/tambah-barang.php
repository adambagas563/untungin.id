<?php
require __DIR__ . '/includes/api.php';
require_login();
require __DIR__ . '/includes/auth.php';
$id = (int) get('id', post('id', '0')); $edit = $id > 0;
$units = api_auth('GET', '/products/units')['data'] ?? ['buah', 'kg', 'L'];
$v = ['name' => '', 'sku' => '', 'unit' => '', 'stock' => '0', 'min_stock' => '0', 'cost_price' => '', 'sell_price' => '', 'product_category' => '', 'notes' => '', 'is_active' => '1'];
if ($edit && !is_post()) {
    $r = api_auth('GET', "/products/$id");
    if (!$r['ok']) { flash('error', err_message($r)); redirect('inventaris.php'); }
    $p = $r['data'];
    $v = ['name' => $p['name'], 'sku' => $p['sku'], 'unit' => $p['unit'], 'stock' => qty($p['stock']), 'min_stock' => qty($p['min_stock']),
          'cost_price' => $p['cost_price'] > 0 ? rupiah($p['cost_price']) : '', 'sell_price' => $p['sell_price'] > 0 ? rupiah($p['sell_price']) : '',
          'product_category' => (string) $p['product_category'], 'notes' => (string) $p['notes'],
          'is_active' => $p['is_active'] ? '1' : '0'];
}
$errors = []; $generic = '';
if (is_post()) {
    csrf_verify();
    foreach ($v as $k => $_) $v[$k] = post($k, $v[$k]);
    $num = fn($s) => ($x = parse_money($s)) === null ? 0 : (float) $x;
    $payload = ['name' => $v['name'], 'sku' => $v['sku'], 'unit' => $v['unit'] ?: 'buah', 'min_stock' => $num($v['min_stock']),
        'cost_price' => $num($v['cost_price']), 'sell_price' => $num($v['sell_price']), 'product_category' => $v['product_category'],
        'notes' => $v['notes'], 'is_active' => $v['is_active'] === '1'];
    if (!$edit) $payload['stock'] = $num($v['stock']);
    if ($v['unit'] === '') { $errors['unit'] = 'Pilih satuan.'; }
    if (!$errors) {
        $r = $edit ? api_auth('PUT', "/products/$id", [], $payload) : api_auth('POST', '/products', [], $payload);
        if ($r['ok']) { flash('success', $edit ? 'Barang diperbarui.' : 'Barang disimpan.'); redirect('inventaris.php'); }
        $errors = field_errors($r); $generic = err_message($r);
    }
}
$page_title = $edit ? 'Ubah barang' : 'Tambah barang'; $layout = 'simple';
include __DIR__ . '/includes/header.php';
simple_open('Inventaris'); ?>
  <a class="back" href="inventaris.php"><?= icon('left', 'icon icon-sm') ?> Kembali ke inventaris</a>
  <div class="eyebrow" style="color:var(--green-700)">Ruang kerja</div>
  <h1 style="font-size:32px;font-weight:800;letter-spacing:-.02em;margin:2px 0 4px"><?= $edit ? 'Ubah barang' : 'Tambah barang' ?></h1>
  <p style="color:var(--muted);margin-bottom:16px">Simpan informasi persediaan dan batas minimum stok.</p>
  <?php render_flashes(); if ($generic && !$errors): ?><div class="alert alert-error" role="alert"><?= e($generic) ?></div><?php endif; ?>
  <form method="post" novalidate><?= csrf_field() ?><?php if ($edit): ?><input type="hidden" name="id" value="<?= $id ?>"><?php endif; ?>
    <div class="field"><label for="name">Nama barang</label><input class="input<?= inv($errors, 'name') ?>" id="name" name="name" value="<?= e($v['name']) ?>" placeholder="Contoh: Biji kopi arabika" required><?= fe($errors, 'name') ?></div>
    <div class="field-row">
      <div class="field"><label for="sku">Kode barang (SKU)</label><input class="input<?= inv($errors, 'sku') ?>" id="sku" name="sku" value="<?= e($v['sku']) ?>" placeholder="Contoh: KOP-001" maxlength="40" required><?= fe($errors, 'sku') ?></div>
      <div class="field"><label for="unit">Satuan</label><select class="select<?= inv($errors, 'unit') ?>" id="unit" name="unit" required><option value="">Pilih satuan</option>
        <?php foreach ($units as $u): ?><option value="<?= e($u) ?>" <?= $v['unit'] === $u ? 'selected' : '' ?>><?= e($u) ?></option><?php endforeach; ?></select><?= fe($errors, 'unit') ?></div>
    </div>
    <div class="field-row">
      <?php if (!$edit): ?><div class="field"><label for="stock">Stok awal</label><input class="input<?= inv($errors, 'stock') ?>" id="stock" name="stock" value="<?= e($v['stock']) ?>" inputmode="decimal"><?= fe($errors, 'stock') ?></div>
      <?php else: ?><div class="field"><label>Stok saat ini</label><input class="input" value="<?= e($v['stock']) ?>" disabled><span class="hint">Ubah stok lewat halaman <a href="stok.php?id=<?= $id ?>">Stok</a> agar tercatat di riwayat.</span></div><?php endif; ?>
      <div class="field"><label for="min_stock">Batas minimum</label><input class="input<?= inv($errors, 'min_stock') ?>" id="min_stock" name="min_stock" value="<?= e($v['min_stock']) ?>" inputmode="decimal"><?= fe($errors, 'min_stock') ?></div>
    </div>
    <div class="field-row">
      <div class="field"><label for="cost_price">Harga modal (opsional)</label><input class="input<?= inv($errors, 'cost_price') ?>" id="cost_price" name="cost_price" data-money value="<?= e($v['cost_price']) ?>" placeholder="Rp0"><?= fe($errors, 'cost_price') ?></div>
      <div class="field"><label for="sell_price">Harga jual (opsional)</label><input class="input<?= inv($errors, 'sell_price') ?>" id="sell_price" name="sell_price" data-money value="<?= e($v['sell_price']) ?>" placeholder="Rp0"><?= fe($errors, 'sell_price') ?></div>
    </div>
    <div class="field"><label for="product_category">Kategori produk (opsional)</label><input class="input" id="product_category" name="product_category" value="<?= e($v['product_category']) ?>" placeholder="Contoh: Bahan, Kemasan, Minuman" maxlength="80"></div>
    <div class="field"><label for="notes">Catatan (opsional)</label><input class="input" id="notes" name="notes" value="<?= e($v['notes']) ?>" placeholder="Tambahkan catatan barang" maxlength="500"><span class="hint">Stok ditandai menipis saat jumlahnya di bawah batas minimum.</span></div>
    <?php if ($edit): ?>
    <div class="field"><label style="display:flex;align-items:center;gap:8px;cursor:pointer">
      <input type="checkbox" name="is_active" value="1" <?= $v['is_active'] === '1' ? 'checked' : '' ?> style="width:16px;height:16px">
      <span>Barang aktif (tampil di daftar dan bisa dipilih di transaksi)</span>
    </label></div>
    <?php endif; ?>
    <div class="form-actions"><a class="btn" href="inventaris.php">Batal</a><button class="btn btn-primary" type="submit">Simpan barang</button></div>
  </form>
<?php simple_close(); include __DIR__ . '/includes/footer.php';
