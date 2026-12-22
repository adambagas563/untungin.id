<?php
require __DIR__ . '/includes/api.php';
require_login();
$periods = ['harian' => 'Harian', 'mingguan' => 'Mingguan', 'bulanan' => 'Bulanan', 'tahunan' => 'Tahunan', 'kustom' => 'Kustom'];
$period = array_key_exists(get('period'), $periods) ? get('period') : 'bulanan';
$bulan = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', get('bulan')) ? get('bulan') : date('Y-m');
$tahun = preg_match('/^\d{4}$/', get('tahun')) ? get('tahun') : date('Y');
$tanggal = preg_match('/^\d{4}-\d{2}-\d{2}$/', get('tanggal')) ? get('tanggal') : date('Y-m-d');
$kustom_start = preg_match('/^\d{4}-\d{2}-\d{2}$/', get('kustom_start')) ? get('kustom_start') : date('Y-m-01');
$kustom_end   = preg_match('/^\d{4}-\d{2}-\d{2}$/', get('kustom_end'))   ? get('kustom_end')   : date('Y-m-d');
$ref = match ($period) {
    'bulanan'  => $bulan . '-01',
    'tahunan'  => $tahun . '-01-01',
    'kustom'   => $kustom_start,
    default    => $tanggal,
};
$api_query = ['period' => $period, 'ref' => $ref];
if ($period === 'kustom') { $api_query['start'] = $kustom_start; $api_query['end'] = $kustom_end; }
$r = api_auth('GET', '/reports', $api_query);
$qs = fn(array $x) => '?' . http_build_query(array_merge(['period' => $period, 'bulan' => $bulan, 'tahun' => $tahun, 'tanggal' => $tanggal, 'kustom_start' => $kustom_start, 'kustom_end' => $kustom_end], $x));
$page_title = 'Laporan'; $active = 'laporan'; $use_charts = true;
include __DIR__ . '/includes/header.php';
page_top('Laporan');
?>
<div class="page-head"><div><h1>Laporan</h1><p>Bandingkan arus kas dan hasil usaha berdasarkan periode.</p></div>
  <?php if ($r['ok']): ?><details class="menu"><summary class="btn btn-primary">Unduh laporan <?= icon('download', 'icon icon-sm') ?></summary>
    <div class="menu-list">
      <a href="export.php<?= e($qs(['format' => 'pdf', 'ref' => $ref, 'start' => $kustom_start, 'end' => $kustom_end])) ?>">PDF (.pdf)</a>
      <a href="export.php<?= e($qs(['format' => 'xlsx', 'ref' => $ref, 'start' => $kustom_start, 'end' => $kustom_end])) ?>">Excel (.xlsx)</a>
      <a href="export.php<?= e($qs(['format' => 'csv', 'ref' => $ref, 'start' => $kustom_start, 'end' => $kustom_end])) ?>">CSV (.csv)</a>
    </div></details><?php endif; ?></div>
<?php render_flashes(); ?>
<form method="get" class="card-head" style="flex-wrap:wrap;margin-bottom:14px">
  <div class="seg" role="group" aria-label="Periode laporan"><?php foreach ($periods as $k => $l): ?><a class="btn <?= $period === $k ? 'btn-primary' : '' ?>" href="<?= e($qs(['period' => $k])) ?>" <?= $period === $k ? 'aria-current="true"' : '' ?>><?= $l ?></a><?php endforeach; ?></div>
  <input type="hidden" name="period" value="<?= e($period) ?>">
  <div>
  <?php if ($period === 'bulanan'): ?><select class="select" name="bulan" style="width:auto" aria-label="Bulan" data-autosubmit>
      <?php foreach (month_options(24) as $m): ?><option value="<?= $m ?>" <?= $bulan === $m ? 'selected' : '' ?>><?= e(bulan_label($m)) ?></option><?php endforeach; ?></select>
  <?php elseif ($period === 'tahunan'): ?><select class="select" name="tahun" style="width:auto" aria-label="Tahun" data-autosubmit><?php for ($y = (int) date('Y'); $y >= (int) date('Y') - 5; $y--): ?><option <?= (string) $y === $tahun ? 'selected' : '' ?>><?= $y ?></option><?php endfor; ?></select>
  <?php elseif ($period === 'kustom'): ?>
    <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap">
      <label class="sr-only" for="kustom_start">Dari</label>
      <input class="input" id="kustom_start" name="kustom_start" type="date" value="<?= e($kustom_start) ?>" style="width:auto" aria-label="Dari tanggal">
      <span style="color:var(--muted)">s/d</span>
      <label class="sr-only" for="kustom_end">Sampai</label>
      <input class="input" id="kustom_end" name="kustom_end" type="date" value="<?= e($kustom_end) ?>" style="width:auto" aria-label="Sampai tanggal">
      <button class="btn btn-primary" type="submit">Terapkan</button>
    </div>
  <?php else: ?><label class="sr-only" for="tanggal">Sampai tanggal</label><input class="input" id="tanggal" name="tanggal" style="width:auto" type="date" value="<?= e($tanggal) ?>" data-autosubmit><?php endif; ?>
  </div>
</form>
<?php if (!$r['ok']): ?><div class="alert alert-error" role="alert"><?= e(err_message($r)) ?></div><?php include __DIR__ . '/includes/footer.php'; exit; endif;
$d = $r['data']; $s = $d['summary']; $cmp = $s['compare_label']; $ch = $s['change']; ?>
<div class="stats stats-4">
  <div class="stat"><div class="label">Pemasukan</div><div class="value" data-count="<?= (float) $s['income'] ?>"><?= rupiah($s['income']) ?></div><div class="sub"><?= e(change_text($ch['income'], $cmp)) ?: '&nbsp;' ?></div></div>
  <div class="stat"><div class="label">Pengeluaran</div><div class="value" data-count="<?= (float) $s['expense'] ?>"><?= rupiah($s['expense']) ?></div><div class="sub down"><?= e(change_text($ch['expense'], $cmp)) ?: '&nbsp;' ?></div></div>
  <div class="stat dark"><div class="label">Laba bersih</div><div class="value"><?= rupiah($s['profit']) ?></div><div class="sub"><?= e(change_text($ch['profit'], $cmp)) ?: '&nbsp;' ?></div></div>
  <div class="stat"><div class="label">Margin bersih</div><div class="value"><?= pct($s['margin']) ?></div><div class="sub">Laba bersih ÷ pemasukan</div></div>
</div>
<?php if ($s['count'] === 0): ?>
  <div class="card empty"><span class="chip"><?= icon('chart', 'icon icon-sm') ?> Laporan</span><h2>Belum ada data pada periode ini</h2><p>Pilih periode lain atau catat transaksi agar laporan terisi.</p><a class="btn btn-primary" href="tambah-transaksi.php">+ Tambah transaksi</a></div>
<?php else: ?>
<div class="card" style="margin-bottom:16px"><div class="card-head"><h2>Arus kas <?= e(strtolower($periods[$period])) ?></h2><span class="chip"><?= e($d['period']['label']) ?></span></div>
  <div class="legend"><span><i style="background:var(--green-700)"></i>Pemasukan</span><span><i style="background:var(--slate)"></i>Pengeluaran</span></div>
  <div class="chart-box"><canvas data-chart="cash-data" data-chart-type="bar" role="img" aria-label="Grafik batang pemasukan dan pengeluaran per periode"></canvas></div>
  <script type="application/json" id="cash-data"><?= json_encode($d['series'], JSON_HEX_TAG | JSON_HEX_AMP) ?></script></div>
<div class="card" style="margin-bottom:16px"><h2 style="margin-bottom:8px">Ringkasan hasil usaha · <?= e($d['period']['label']) ?></h2>
  <div class="line" style="display:flex;justify-content:space-between;padding:4px 0"><span style="color:var(--muted)">Total pemasukan</span><b><?= rupiah($s['income']) ?></b></div>
  <div class="line" style="display:flex;justify-content:space-between;padding:4px 0"><span style="color:var(--muted)">Total pengeluaran</span><b><?= rupiah($s['expense']) ?></b></div>
  <div class="line" style="display:flex;justify-content:space-between;padding:4px 0"><span style="color:var(--muted)">Laba bersih</span><b><?= rupiah($s['profit']) ?></b></div></div>
<div class="stats stats-2" style="align-items:start">
  <?php foreach (['income' => 'Pemasukan per kategori', 'expense' => 'Pengeluaran per kategori'] as $k => $title): ?>
  <div class="card"><h2 style="margin-bottom:8px"><?= $title ?></h2>
    <?php if (empty($d['categories'][$k])): ?><p class="foot-note">Tidak ada data.</p><?php else: ?>
    <?php
      $donut_labels = array_column($d['categories'][$k], 'name');
      $donut_values = array_column($d['categories'][$k], 'total');
    ?>
    <div class="donut-box"><canvas data-donut="donut-<?= $k ?>" role="img" aria-label="Diagram lingkaran <?= $k === 'income' ? 'pemasukan' : 'pengeluaran' ?> per kategori"></canvas></div>
    <script type="application/json" id="donut-<?= $k ?>"><?= json_encode(['labels' => $donut_labels, 'values' => $donut_values], JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
    <div class="tbl-wrap" style="margin-top:12px"><table class="tbl"><tbody><?php foreach ($d['categories'][$k] as $c): ?><tr><td><?= e($c['name']) ?><small style="display:block;color:var(--muted)"><?= (int) $c['count'] ?> transaksi</small></td><td class="num strong"><?= rupiah($c['total']) ?></td><td class="num" style="color:var(--muted)"><?= number_format($c['share'], 0) ?>%</td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?></div>
  <?php endforeach; ?>
</div>
<?php if (!empty($d['products'])): ?><div class="card" style="margin-bottom:16px"><h2 style="margin-bottom:8px">Laporan produk</h2><div class="tbl-wrap"><table class="tbl"><thead><tr><th>Produk</th><th class="num">Terjual</th><th class="num">Pendapatan</th><th class="num">Estimasi laba kotor</th></tr></thead><tbody>
  <?php foreach ($d['products'] as $p): ?><tr><td class="strong"><?= e($p['name']) ?></td><td class="num"><?= qty($p['quantity']) ?> <?= e($p['unit'] ?? '') ?></td><td class="num"><?= rupiah($p['revenue']) ?></td><td class="num"><?= $p['estimated_profit'] === null ? '–' : rupiah($p['estimated_profit']) ?></td></tr><?php endforeach; ?>
  </tbody></table></div><p class="foot-note">Estimasi laba memakai harga modal barang saat ini di inventaris.</p></div><?php endif; ?>
<div class="card"><div class="card-head"><h2>Transaksi pada periode ini</h2><span class="meta"><?= (int) $d['transactions_total'] ?> transaksi<?= $d['transactions_total'] > 100 ? ' (100 terbaru)' : '' ?></span></div>
  <div class="tbl-wrap"><table class="tbl"><thead><tr><th>Tanggal</th><th>Keterangan</th><th>Kategori</th><th class="num">Jumlah</th></tr></thead><tbody>
  <?php foreach ($d['transactions'] as $t): $inc = $t['type'] === 'income'; ?><tr><td><?= e(tgl($t['transaction_date'])) ?></td><td class="strong"><?= e($t['description']) ?></td><td><?= e($t['category']['name']) ?></td><td class="num <?= $inc ? 'pos' : 'neg' ?>"><?= rupiah($inc ? $t['amount'] : -$t['amount'], true) ?></td></tr><?php endforeach; ?>
  </tbody></table></div></div>
<?php endif; ?>
<?php include __DIR__ . '/includes/footer.php';
