<?php
require __DIR__ . '/includes/api.php';
require_login();

/* Dismiss onboarding checklist */
if (is_post() && post('action') === 'dismiss_onboarding') {
    csrf_verify();
    $_SESSION['onboarding_done'] = true;
    redirect('dashboard.php');
}

$bulan = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', get('bulan')) ? get('bulan') : '';
$r = api_auth('GET', '/dashboard', ['month' => $bulan]);
$page_title = 'Ringkasan'; $active = 'ringkasan'; $use_charts = true;
include __DIR__ . '/includes/header.php';
page_top('Ringkasan');
if (!$r['ok']) { echo '<div class="alert alert-error" role="alert">' . e(err_message($r)) . '</div>'; include __DIR__ . '/includes/footer.php'; exit; }
$d = $r['data']; $s = $d['summary']; $ch = $s['change']; $biz = $d['business'];
$cmp = $s['compare_label'];

/* Hitung progres onboarding */
$ob_done = !empty($_SESSION['onboarding_done']) || $biz['is_demo'];
if (!$ob_done) {
    $has_tx      = $s['count'] > 0;
    $has_product = !empty($d['top_products']) || !empty($d['low_stock']);
    $has_calc    = false; // cek dari session sederhana
    $ob_steps = [
        ['done' => true,       'label' => 'Daftar dan buat akun',          'url' => null,                   'icon' => 'check'],
        ['done' => $has_product,'label' => 'Tambah produk pertama',         'url' => 'tambah-barang.php',    'icon' => 'box'],
        ['done' => $has_tx,    'label' => 'Catat transaksi pertama',        'url' => 'tambah-transaksi.php', 'icon' => 'swap'],
        ['done' => false,      'label' => 'Hitung HPP produk Anda',         'url' => 'hitung-laba.php',      'icon' => 'calc'],
        ['done' => false,      'label' => 'Lihat laporan dan saran AI',     'url' => 'saran-ai.php',         'icon' => 'sparkle'],
    ];
    $ob_progress = count(array_filter($ob_steps, fn($s) => $s['done']));
    $ob_total    = count($ob_steps);
    $ob_all_done = $ob_progress === $ob_total;
}
?>
<div class="page-head">
  <div><h1>Selamat datang!</h1><p>Lihat kondisi <?= e($biz['name']) ?> selama <?= e($d['period']['label']) ?>.</p></div>
  <a class="btn btn-primary has-shortcut" href="tambah-transaksi.php"><?= icon('plus', 'icon icon-sm') ?> Tambah transaksi<span class="shortcut-hint">N</span></a>
</div>
<?php render_flashes(); ?>

<!-- Quick actions -->
<div class="quick-actions">
  <a class="quick-action" href="tambah-transaksi.php">
    <span class="qa-icon"><?= icon('plus') ?></span><span>Transaksi baru</span>
  </a>
  <a class="quick-action" href="tambah-barang.php">
    <span class="qa-icon"><?= icon('box') ?></span><span>Tambah barang</span>
  </a>
  <a class="quick-action" href="hitung-laba.php">
    <span class="qa-icon"><?= icon('calc') ?></span><span>Hitung laba</span>
  </a>
  <a class="quick-action" href="laporan.php">
    <span class="qa-icon"><?= icon('chart') ?></span><span>Lihat laporan</span>
  </a>
  <a class="quick-action" href="hutang-piutang.php">
    <span class="qa-icon"><?= icon('swap') ?></span><span>Hutang &amp; Piutang</span>
  </a>
</div>

<!-- Widget Target Omzet -->
<?php $biz_id = $biz['id'] ?? 0; ?>
<div class="target-widget" id="target-widget" data-biz="<?= (int)$biz_id ?>" data-income="<?= (float)$s['income'] ?>">
  <div class="tw-head">
    <h3><?= icon('chart', 'icon icon-sm') ?> Target omzet bulan ini</h3>
    <span style="font-size:12px;color:var(--muted)">Tersimpan di browser ini</span>
  </div>
  <div class="target-meta">
    <span class="pct" id="target-pct">–</span>
    <span class="label" id="target-label">Belum diatur</span>
  </div>
  <div class="target-track"><div class="target-fill" id="target-bar" style="width:0%"></div></div>
  <p style="font-size:12.5px;color:var(--muted);margin:0 0 10px">Pemasukan bulan ini: <strong><?= rupiah($s['income']) ?></strong></p>
  <div class="target-input-row">
    <input class="input" id="target-input" type="text" placeholder="Contoh: Rp15.000.000" aria-label="Target omzet bulanan" inputmode="decimal">
    <button class="btn btn-primary btn-sm" id="target-save" type="button">Simpan</button>
  </div>
</div>


<?php if (!$ob_done): ?>
<div class="onboarding-card" id="onboarding">
  <div class="ob-head">
    <div>
      <strong>Mulai pakai Untungin.id</strong>
      <span class="ob-prog"><?= $ob_progress ?> / <?= $ob_total ?> selesai</span>
    </div>
    <form method="post" style="display:inline"><?= csrf_field() ?>
      <input type="hidden" name="action" value="dismiss_onboarding">
      <button class="link-btn" type="submit" style="font-size:12px;color:var(--muted)">Tutup</button>
    </form>
  </div>
  <div class="ob-bar"><div class="ob-fill" style="width:<?= round($ob_progress / $ob_total * 100) ?>%"></div></div>
  <ul class="ob-steps">
    <?php foreach ($ob_steps as $step): ?>
    <li class="<?= $step['done'] ? 'done' : '' ?>">
      <span class="ob-icon"><?= $step['done'] ? icon('check', 'icon icon-sm') : icon($step['icon'], 'icon icon-sm') ?></span>
      <?php if ($step['url'] && !$step['done']): ?>
        <a href="<?= e($step['url']) ?>"><?= e($step['label']) ?></a>
      <?php else: ?>
        <span><?= e($step['label']) ?></span>
      <?php endif; ?>
    </li>
    <?php endforeach; ?>
  </ul>
  <?php if ($ob_all_done): ?>
  <p style="font-size:13px;color:var(--green-700);font-weight:600;margin-top:8px">🎉 Semua langkah selesai! Usaha Anda sudah siap dipantau.</p>
  <?php endif; ?>
</div>
<?php endif; ?>
<form method="get" class="card-head" style="margin-bottom:14px">
  <h2 style="font-size:17px"><?= e($d['period']['label']) ?></h2>
  <label class="sr-only" for="bulan">Pilih bulan</label>
  <select class="select" style="width:auto" id="bulan" name="bulan" data-autosubmit>
    <?php foreach (month_options(12) as $m): ?><option value="<?= $m ?>" <?= $d['period']['month'] === $m ? 'selected' : '' ?>><?= e(bulan_label($m)) ?></option><?php endforeach; ?>
  </select>
</form>

<div class="stats stats-4">
  <div class="stat"><div class="label">Pemasukan</div><div class="value" data-count="<?= e($s['income']) ?>"><?= rupiah($s['income']) ?></div><div class="sub"><?= e(change_text($ch['income'], $cmp)) ?: '&nbsp;' ?></div></div>
  <div class="stat"><div class="label">Pengeluaran</div><div class="value" data-count="<?= e($s['expense']) ?>"><?= rupiah($s['expense']) ?></div><div class="sub down"><?= e(change_text($ch['expense'], $cmp)) ?: '&nbsp;' ?></div></div>
  <div class="stat dark"><div class="label">Laba bersih</div><div class="value"><?= rupiah($s['profit']) ?></div><div class="sub"><?= e(change_text($ch['profit'], $cmp)) ?: '&nbsp;' ?></div></div>
  <div class="stat"><div class="label">Margin bersih</div><div class="value"><?= pct($s['margin']) ?></div><div class="sub">Laba bersih ÷ pemasukan</div></div>
</div>

<?php if ($s['count'] === 0 && empty($d['low_stock'])): ?>
  <div class="card empty"><span class="chip"><?= icon('swap', 'icon icon-sm') ?> Ringkasan</span><h2>Belum ada data bulan ini</h2><p>Catat pemasukan atau pengeluaran pertama Anda agar ringkasan dan grafik mulai terisi.</p><a class="btn btn-primary" href="tambah-transaksi.php">+ Tambah transaksi</a></div>
<?php else: ?>
<div class="grid-2">
  <div class="card">
    <div class="card-head"><h2>Tren keuangan</h2><span class="chip"><?= e(preg_replace('/ \d{4}$/', '', $d['period']['range_label'])) ?></span></div>
    <div class="legend"><span><i style="background:var(--green-600)"></i>Pemasukan</span><span><i style="background:var(--slate)"></i>Pengeluaran</span></div>
    <div class="chart-box"><canvas data-chart="trend-data" data-chart-type="line" role="img" aria-label="Grafik tren pemasukan dan pengeluaran harian"></canvas></div>
    <script type="application/json" id="trend-data"><?= json_encode($d['trend'], JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
  </div>
  <div class="stack">
    <?php if (!empty($d['suggestion'])): $sg = $d['suggestion']; ?>
    <div class="tip"><h3><?= icon('sparkle') ?> Saran untuk usaha</h3><p><?= e($sg['body']) ?></p><a class="btn" href="saran-ai.php">Lihat saran AI <?= icon('up-right', 'icon icon-sm') ?></a></div>
    <?php endif; ?>
    <div class="card" style="padding:16px">
      <?php if (!empty($d['low_stock'])): ?>
        <strong>Perlu diisi ulang</strong>
        <p style="font-size:13.5px;color:var(--muted);margin:4px 0 8px"><?= e(implode(', ', array_map(fn($p) => $p['name'], array_slice($d['low_stock'], 0, 4)))) ?>.</p>
        <a href="inventaris.php" style="font-weight:700;font-size:13.5px">Buka inventaris <?= icon('up-right', 'icon icon-sm') ?></a>
      <?php else: ?>
        <strong>Stok aman</strong><p style="font-size:13.5px;color:var(--muted);margin-top:4px">Tidak ada barang di bawah batas minimum.</p>
      <?php endif; ?>
    </div>
    <?php if (!empty($d['top_products'])): ?>
    <div class="card" style="padding:16px"><strong>Produk terlaris</strong>
      <ul class="history" style="margin-top:6px"><?php foreach ($d['top_products'] as $p): ?><li><span><?= e($p['name']) ?><small><?= qty($p['quantity']) ?> terjual</small></span><b><?= rupiah_short($p['revenue']) ?></b></li><?php endforeach; ?></ul>
    </div>
    <?php endif; ?>
  </div>
</div>

<div class="card">
  <div class="card-head"><h2>Transaksi terbaru</h2><a href="transaksi.php" style="font-weight:700;font-size:13px">Lihat semua <?= icon('up-right', 'icon icon-sm') ?></a></div>
  <?php if (empty($d['recent_transactions'])): ?>
    <p class="foot-note">Belum ada transaksi.</p>
  <?php else: ?>
  <div class="tbl-wrap d-only"><table class="tbl"><thead><tr><th>Tanggal</th><th>Keterangan</th><th>Kategori</th><th class="num">Jumlah</th></tr></thead><tbody>
    <?php foreach ($d['recent_transactions'] as $t): ?>
      <tr><td><?= e(tgl($t['transaction_date'])) ?></td><td class="strong"><?= e($t['description']) ?></td><td><?= e($t['category']['name']) ?></td>
        <td class="num <?= $t['type'] === 'income' ? 'pos' : 'neg' ?>"><?= rupiah($t['type'] === 'income' ? $t['amount'] : -$t['amount'], true) ?></td></tr>
    <?php endforeach; ?></tbody></table></div>
  <ul class="m-list m-only"><?php foreach ($d['recent_transactions'] as $t): ?>
    <li><div><b><?= e($t['description']) ?></b><small><?= e(tgl($t['transaction_date'])) ?></small></div><div class="r <?= $t['type'] === 'income' ? 'pos' : '' ?>"><?= rupiah($t['type'] === 'income' ? $t['amount'] : -$t['amount'], true) ?></div></li>
  <?php endforeach; ?></ul>
  <?php endif; ?>
</div>
<?php endif; ?>
<?php include __DIR__ . '/includes/footer.php';
