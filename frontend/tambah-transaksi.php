<?php
require __DIR__ . '/includes/api.php';
require_login();
require __DIR__ . '/includes/auth.php';

$id = (int) get('id', post('id', '0'));
$edit = $id > 0;

if ($edit && is_post() && post('action') === 'delete') {
    csrf_verify();
    $r = api_auth('DELETE', "/transactions/$id");
    flash($r['ok'] ? 'success' : 'error', $r['ok'] ? 'Transaksi dihapus.' : err_message($r));
    redirect($r['ok'] ? 'transaksi.php' : "tambah-transaksi.php?id=$id");
}

$cats = api_auth('GET', '/categories')['data'] ?? [];
$prods = api_auth('GET', '/products', ['page_size' => 200])['data'] ?? [];
$methods = ['tunai' => 'Tunai', 'transfer' => 'Transfer bank', 'qris' => 'QRIS', 'e_wallet' => 'Dompet digital', 'lainnya' => 'Lainnya'];

$v = ['type' => 'income', 'transaction_date' => date('Y-m-d'), 'amount' => '', 'category_id' => '', 'payment_method' => 'tunai', 'description' => '', 'notes' => ''];
$items = [];
if ($edit && !is_post()) {
    $r = api_auth('GET', "/transactions/$id");
    if (!$r['ok']) { flash('error', err_message($r)); redirect('transaksi.php'); }
    $t = $r['data'];
    $v = ['type' => $t['type'], 'transaction_date' => $t['transaction_date'], 'amount' => rupiah($t['amount']), 'category_id' => (string) $t['category']['id'],
          'payment_method' => $t['payment_method'], 'description' => $t['description'], 'notes' => (string) $t['notes']];
    foreach ($t['items'] as $i) $items[] = ['product_id' => (string) $i['product_id'], 'qty' => qty($i['quantity']), 'price' => rupiah($i['unit_price'])];
}
$errors = []; $failed = false;
if (is_post() && post('action') !== 'delete') {
    csrf_verify();
    foreach (['type', 'transaction_date', 'category_id', 'payment_method', 'description', 'notes'] as $k) $v[$k] = post($k, $v[$k]);
    $v['amount'] = post('amount');
    $payload = ['type' => $v['type'], 'transaction_date' => $v['transaction_date'], 'category_id' => $v['category_id'] === '' ? 0 : (int) $v['category_id'],
        'description' => $v['description'], 'payment_method' => $v['payment_method'], 'notes' => $v['notes'], 'amount' => null, 'items' => []];
    $amt = parse_money($v['amount']);
    if ($amt !== null && (float) $amt > 0) $payload['amount'] = (float) $amt;
    foreach (($_POST['item_product'] ?? []) as $i => $pid) {
        $qv = parse_money($_POST['item_qty'][$i] ?? ''); $pv = parse_money($_POST['item_price'][$i] ?? '');
        $items[] = ['product_id' => (string) $pid, 'qty' => (string) ($_POST['item_qty'][$i] ?? ''), 'price' => (string) ($_POST['item_price'][$i] ?? '')];
        if ($pid === '' && $qv === null) continue;
        // Jika produk dipilih tapi qty kosong/nol, skip baris ini dan beri pesan
        if ($qv === null || (float) $qv <= 0) {
            if ($pid !== '') $errors['items'] = 'Jumlah wajib diisi untuk setiap produk yang dipilih.';
            continue;
        }
        $payload['items'][] = ['product_id' => $pid === '' ? null : (int) $pid, 'product_name' => $pid === '' ? 'Produk lain' : null,
                               'quantity' => (float) $qv, 'unit_price' => $pv === null ? 0 : (float) $pv];
    }
    $r = $edit ? api_auth('PUT', "/transactions/$id", [], $payload) : api_auth('POST', '/transactions', [], $payload);
    if ($r['ok']) { flash('success', $edit ? 'Transaksi diperbarui.' : 'Transaksi disimpan.'); redirect('transaksi.php'); }
    $failed = true; $errors = field_errors($r);
    $generic = err_message($r);
}
if (empty($items)) $items[] = ['product_id' => '', 'qty' => '', 'price' => ''];

function item_row(array $prods, array $it): void { ?>
  <div class="item-row field-row" style="grid-template-columns:2fr 1fr 1.2fr auto;align-items:center;margin-bottom:8px;gap:8px">
    <select class="select" name="item_product[]" aria-label="Produk"><option value="">Pilih produk…</option>
      <?php foreach ($prods as $p): ?><option value="<?= (int) $p['id'] ?>" data-sell="<?= e($p['sell_price']) ?>" data-cost="<?= e($p['cost_price']) ?>" data-unit="<?= e($p['unit']) ?>" <?= (string) $p['id'] === $it['product_id'] ? 'selected' : '' ?>><?= e($p['name']) ?> (stok <?= e(qty($p['stock'])) ?> <?= e($p['unit']) ?>)</option><?php endforeach; ?></select>
    <input class="input" name="item_qty[]" value="<?= e($it['qty']) ?>" placeholder="Jumlah" inputmode="decimal" aria-label="Jumlah">
    <input class="input" name="item_price[]" data-money value="<?= e($it['price']) ?>" placeholder="Harga satuan" aria-label="Harga satuan">
    <button type="button" class="link-btn danger" data-remove-item aria-label="Hapus baris">×</button>
  </div>
<?php }

$page_title = $edit ? 'Ubah transaksi' : 'Tambah transaksi'; $layout = 'simple';
include __DIR__ . '/includes/header.php';
simple_open('Transaksi'); ?>
  <a class="back" href="transaksi.php"><?= icon('left', 'icon icon-sm') ?> Kembali ke transaksi</a>
  <div class="eyebrow" style="color:var(--green-700)">Ruang kerja</div>
  <h1 style="font-size:32px;font-weight:800;letter-spacing:-.02em;margin:2px 0 4px"><?= $edit ? 'Ubah transaksi' : 'Tambah transaksi' ?></h1>
  <p style="color:var(--muted);margin-bottom:16px">Catat pemasukan atau pengeluaran untuk usaha Anda.</p>
  <?php render_flashes(); ?>
  <?php if ($failed): ?><div class="alert alert-error" role="alert"><strong>Transaksi belum tersimpan</strong><?= $errors ? 'Perbaiki isian yang ditandai, lalu coba lagi.' : e($generic) ?></div><?php endif; ?>
  <form method="post" id="tx-form" novalidate>
    <?= csrf_field() ?><?php if ($edit): ?><input type="hidden" name="id" value="<?= $id ?>"><?php endif; ?>
    <div class="field"><span class="label-t" id="jenis-l">Jenis transaksi</span>
      <div class="seg" role="radiogroup" aria-labelledby="jenis-l">
        <input type="radio" name="type" id="t-in" value="income" <?= $v['type'] === 'income' ? 'checked' : '' ?>><label for="t-in">Pemasukan</label>
        <input type="radio" name="type" id="t-out" value="expense" <?= $v['type'] === 'expense' ? 'checked' : '' ?>><label for="t-out">Pengeluaran</label>
      </div></div>
    <div class="field-row">
      <div class="field"><label for="transaction_date">Tanggal</label><input class="input<?= inv($errors, 'transaction_date') ?>" type="date" id="transaction_date" name="transaction_date" value="<?= e($v['transaction_date']) ?>" required><?= fe($errors, 'transaction_date') ?></div>
      <div class="field"><label for="amount">Jumlah</label><input class="input<?= inv($errors, 'amount') ?>" id="amount" name="amount" data-money value="<?= e($v['amount']) ?>" placeholder="Rp0"><?= fe($errors, 'amount') ?></div>
    </div>
    <div class="field-row">
      <div class="field"><label for="category_id">Kategori</label>
        <select class="select<?= inv($errors, 'category_id') ?>" id="category_id" name="category_id"><option value="">Pilih kategori</option>
          <?php foreach ($cats as $c): ?><option value="<?= (int) $c['id'] ?>" data-type="<?= e($c['type']) ?>" <?= (string) $c['id'] === $v['category_id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?></select><?= fe($errors, 'category_id') ?></div>
      <div class="field"><label for="payment_method">Metode pembayaran</label>
        <select class="select" id="payment_method" name="payment_method"><?php foreach ($methods as $k => $l): ?><option value="<?= $k ?>" <?= $v['payment_method'] === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
    </div>
    <div class="field"><label for="description">Keterangan</label><input class="input<?= inv($errors, 'description') ?>" id="description" name="description" value="<?= e($v['description']) ?>" placeholder="Contoh: Penjualan kopi susu" maxlength="255" required><?= fe($errors, 'description') ?></div>
    <div class="field"><span class="label-t" id="items-label">Produk terjual (opsional, mengurangi stok)</span>
      <div id="items"><?php foreach ($items as $it) item_row($prods, $it); ?></div>
      <?php foreach ($errors as $k => $m) if (str_starts_with($k, 'items')) { echo '<span class="err" role="alert">' . e($m) . '</span>'; break; } ?>
      <div><button type="button" class="link-btn" id="add-item">+ Tambah baris produk</button></div>
      <template id="item-tpl"><?php item_row($prods, ['product_id' => '', 'qty' => '', 'price' => '']); ?></template>
    </div>
    <div class="field"><label for="notes">Catatan (opsional)</label><input class="input" id="notes" name="notes" value="<?= e($v['notes']) ?>" placeholder="Tambahkan catatan transaksi" maxlength="1000"></div>
    <div class="form-actions">
      <?php if ($edit): ?><button class="btn btn-danger" type="submit" form="del-form" style="margin-right:auto">Hapus</button><?php endif; ?>
      <a class="btn" href="transaksi.php">Batal</a><button class="btn btn-primary" type="submit">Simpan transaksi</button>
    </div>
  </form>
  <?php if ($edit): ?><form method="post" id="del-form" data-confirm="Hapus transaksi ini? Stok terkait akan dikembalikan."><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $id ?>"></form><?php endif; ?>
<?php simple_close(); include __DIR__ . '/includes/footer.php';
