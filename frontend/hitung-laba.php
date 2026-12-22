<?php
require __DIR__ . '/includes/api.php';
require_login();

if (is_post() && post('action') === 'delete_history') {
    csrf_verify();
    $r = api_auth('DELETE', '/profit-calculator/' . (int) post('id'));
    flash($r['ok'] ? 'success' : 'error', $r['ok'] ? 'Perhitungan dihapus.' : err_message($r));
    redirect('hitung-laba.php');
}
$units = api_auth('GET', '/products/units')['data'] ?? ['buah'];
$prods = api_auth('GET', '/products', ['page_size' => 200])['data'] ?? [];
$f = ['product_name' => '', 'raw' => '', 'prod' => '', 'pack' => '', 'ops' => '', 'qty' => '', 'unit' => 'gelas', 'price' => '', 'margin' => '40', 'product_id' => ''];
$result = null; $errors = []; $generic = '';

if (get('load') !== '' && !is_post()) {
    $r = api_auth('GET', '/profit-calculator/' . (int) get('load'));
    if ($r['ok']) {
        $c = $r['data'];
        $f = ['product_name' => $c['product_name'], 'raw' => rupiah($c['raw_material_cost']), 'prod' => rupiah($c['production_cost']), 'pack' => rupiah($c['packaging_cost']),
              'ops' => rupiah($c['operational_cost']), 'qty' => qty($c['quantity']), 'unit' => $c['unit'], 'price' => $c['selling_price'] > 0 ? rupiah($c['selling_price']) : '',
              'margin' => qty($c['target_margin_percent']), 'product_id' => (string) ($c['product_id'] ?? '')];
        $rr = api_auth('POST', '/profit-calculator', [], ['product_name' => $c['product_name'], 'raw_material_cost' => $c['raw_material_cost'], 'production_cost' => $c['production_cost'],
              'packaging_cost' => $c['packaging_cost'], 'operational_cost' => $c['operational_cost'], 'quantity' => $c['quantity'], 'unit' => $c['unit'],
              'selling_price' => $c['selling_price'], 'target_margin_percent' => $c['target_margin_percent']]);
        if ($rr['ok']) $result = $rr['data'];
    } else { flash('error', err_message($r)); }
}

if (is_post() && post('action') === 'calc') {
    csrf_verify();
    foreach ($f as $k => $_) $f[$k] = post($k, $f[$k]);
    $n = fn($s) => ($x = parse_money($s)) === null ? 0 : (float) $x;
    $qv = $n($f['qty']);
    if ($qv <= 0) $errors['quantity'] = 'Masukkan jumlah produksi di atas 0.';
    if ($f['product_name'] === '') $errors['product_name'] = 'Nama produk wajib diisi.';
    if (!$errors) {
        $payload = ['product_name' => $f['product_name'], 'raw_material_cost' => $n($f['raw']), 'production_cost' => $n($f['prod']), 'packaging_cost' => $n($f['pack']),
            'operational_cost' => $n($f['ops']), 'quantity' => $qv, 'unit' => $f['unit'] ?: 'buah', 'selling_price' => $n($f['price']),
            'target_margin_percent' => $f['margin'] === '' ? 40 : $n($f['margin']), 'save' => isset($_POST['save']),
            'product_id' => $f['product_id'] === '' ? null : (int) $f['product_id'], 'apply_to_product' => isset($_POST['apply'])];
        $r = api_auth('POST', '/profit-calculator', [], $payload);
        if ($r['ok']) { $result = $r['data']; if (!empty($result['saved_id'])) flash('success', 'Hasil perhitungan disimpan.'); }
        else { $errors = field_errors($r); $generic = err_message($r); }
    }
}
$history = api_auth('GET', '/profit-calculator/history', ['limit' => 8])['data'] ?? [];
$page_title = 'Hitung laba'; $active = 'hitung-laba';
include __DIR__ . '/includes/header.php';
page_top('Hitung laba');
$u = $result['unit'] ?? $f['unit'];
?>
<div class="page-head"><div><h1>Hitung laba</h1><p>Tentukan harga jual dengan menghitung HPP dan laba per produk.</p></div></div>
<?php render_flashes(); if ($generic): ?><div class="alert alert-error" role="alert"><?= e($generic) ?></div><?php endif; ?>
<div class="calc-grid">
  <form method="post" class="card" novalidate><h2 style="margin-bottom:14px">Data produk</h2>
    <?= csrf_field() ?><input type="hidden" name="action" value="calc">
    <div class="field"><label for="product_name">Nama produk</label><input class="input<?= inv($errors, 'product_name') ?>" id="product_name" name="product_name" value="<?= e($f['product_name']) ?>" placeholder="Contoh: Kopi susu gula aren" required><?= fe($errors, 'product_name') ?></div>
    <div class="field-row">
      <div class="field"><label for="raw">Biaya bahan baku</label><input class="input" id="raw" name="raw" data-money value="<?= e($f['raw']) ?>" placeholder="Rp0"></div>
      <div class="field"><label for="prod">Biaya produksi</label><input class="input" id="prod" name="prod" data-money value="<?= e($f['prod']) ?>" placeholder="Rp0"><span class="hint">Tenaga kerja, listrik, gas.</span></div>
    </div>
    <div class="field-row">
      <div class="field"><label for="pack">Biaya kemasan</label><input class="input" id="pack" name="pack" data-money value="<?= e($f['pack']) ?>" placeholder="Rp0"></div>
      <div class="field"><label for="ops">Biaya operasional / lainnya</label><input class="input" id="ops" name="ops" data-money value="<?= e($f['ops']) ?>" placeholder="Rp0"></div>
    </div>
    <div class="field-row">
      <div class="field"><label for="qty">Jumlah produksi</label><input class="input<?= inv($errors, 'quantity') ?>" id="qty" name="qty" value="<?= e($f['qty']) ?>" inputmode="decimal" placeholder="Contoh: 40"><?= fe($errors, 'quantity') ?></div>
      <div class="field"><label for="unit">Satuan</label><select class="select" id="unit" name="unit"><?php foreach (array_unique(array_merge(['gelas', 'porsi'], $units)) as $x): ?><option <?= $f['unit'] === $x ? 'selected' : '' ?>><?= e($x) ?></option><?php endforeach; ?></select></div>
    </div>
    <div class="field-row">
      <div class="field"><label for="price">Harga jual per satuan</label><input class="input" id="price" name="price" data-money value="<?= e($f['price']) ?>" placeholder="Rp0"></div>
      <div class="field"><label for="margin">Target margin (%)</label><input class="input" id="margin" name="margin" value="<?= e($f['margin']) ?>" inputmode="decimal"><span class="hint">Dipakai untuk rekomendasi harga jual.</span></div>
    </div>
    <div class="field"><label for="product_id">Hubungkan ke barang di inventaris (opsional)</label>
      <select class="select" id="product_id" name="product_id"><option value="">Tidak dihubungkan</option><?php foreach ($prods as $p): ?><option value="<?= (int) $p['id'] ?>" <?= $f['product_id'] === (string) $p['id'] ? 'selected' : '' ?>><?= e($p['name']) ?></option><?php endforeach; ?></select></div>
    <label class="check"><input type="checkbox" name="save" value="1" <?= isset($_POST['save']) ? 'checked' : '' ?>><span>Simpan hasil perhitungan ini ke riwayat.</span></label>
    <label class="check"><input type="checkbox" name="apply" value="1" <?= isset($_POST['apply']) ? 'checked' : '' ?>><span>Perbarui harga modal (dan harga jual) barang terhubung dengan hasil ini. Perlu “Simpan hasil”.</span></label>
    <button class="btn btn-primary" type="submit">Hitung laba</button>
  </form>

  <div>
  <?php if ($result): $big = $result['has_price']; ?>
    <div class="result<?= $result['is_loss'] ? ' loss' : '' ?>">
      <div class="eyebrow"><?= $big ? 'Hasil per ' . e($u) : 'Rekomendasi harga jual' ?></div>
      <div class="big"><?= rupiah($big ? $result['profit_per_unit'] : $result['recommended_price']) ?></div>
      <div class="lead"><?= $big ? 'Laba per ' . e($u) . ' · Margin ' . pct($result['margin_percent']) : 'Isi harga jual untuk melihat laba dan margin.' ?></div>
      <dl>
        <div class="line"><span>Total biaya produksi</span><b><?= rupiah($result['total_cost']) ?></b></div>
        <div class="line"><span>HPP per <?= e($u) ?></span><b><?= rupiah($result['hpp_per_unit']) ?></b></div>
        <?php if ($big): ?><div class="line"><span>Omzet (<?= qty($result['quantity']) ?> <?= e($u) ?>)</span><b><?= rupiah($result['revenue']) ?></b></div>
        <div class="line"><span>Laba kotor (<?= qty($result['quantity']) ?> <?= e($u) ?>)</span><b><?= rupiah($result['gross_profit']) ?></b></div><?php endif; ?>
      </dl>
      <div class="rec">Rekomendasi harga jual untuk margin <?= pct($result['target_margin_percent'], 0) ?>: <b><?= rupiah($result['recommended_price']) ?></b> per <?= e($u) ?>.
        <?php if ($result['is_loss']): ?><br>Harga jual saat ini di bawah HPP, usaha rugi pada tiap penjualan.<?php endif; ?></div>
    </div>
    <p class="foot-note">Simulasi belum memasukkan biaya di luar nilai yang Anda isi.</p>
  <?php else: ?>
    <div class="result"><div class="eyebrow">Hasil perhitungan</div><div class="big">Rp0</div><div class="lead">Isi data produk lalu tekan “Hitung laba”.</div>
      <div class="rec">HPP per produk = total biaya ÷ jumlah produksi.<br>Laba = harga jual − HPP.<br>Margin = laba ÷ harga jual × 100%.</div></div>
  <?php endif; ?>
  <?php if ($history): ?>
    <div class="card" style="margin-top:16px;padding:16px"><h2 style="font-size:16px">Riwayat perhitungan</h2>
      <ul class="history" style="margin-top:6px"><?php foreach ($history as $h): ?>
        <li><span><a href="hitung-laba.php?load=<?= (int) $h['id'] ?>"><b style="color:var(--ink)"><?= e($h['product_name']) ?></b></a><small>HPP <?= rupiah($h['hpp_per_unit']) ?> · margin <?= pct($h['margin_percent']) ?> · <?= e(tgl(substr($h['created_at'], 0, 10))) ?></small></span>
          <form method="post" data-confirm="Hapus perhitungan ini?"><?= csrf_field() ?><input type="hidden" name="action" value="delete_history"><input type="hidden" name="id" value="<?= (int) $h['id'] ?>"><button class="link-btn danger" type="submit">Hapus</button></form></li>
      <?php endforeach; ?></ul></div>
  <?php endif; ?>
  </div>
</div>
<?php include __DIR__ . '/includes/footer.php';
