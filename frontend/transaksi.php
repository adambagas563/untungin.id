<?php
require __DIR__ . '/includes/api.php';
require_login();

/* ---------- Filter & Pagination ---------- */
$type    = in_array(get('type'), ['income', 'expense'], true) ? get('type') : '';
$start   = preg_match('/^\d{4}-\d{2}-\d{2}$/', get('start')) ? get('start') : '';
$end     = preg_match('/^\d{4}-\d{2}-\d{2}$/', get('end'))   ? get('end')   : '';
$q       = get('q');
$cat_id  = ctype_digit(get('cat')) && (int) get('cat') > 0 ? (int) get('cat') : 0;
$page    = max(1, (int) get('page', '1'));

$query = array_filter([
    'q'            => $q,
    'type'         => $type,
    'start'        => $start,
    'end'          => $end,
    'category_id'  => $cat_id ?: null,
    'page'         => $page,
    'page_size'    => 25,
]);

$r    = api_auth('GET', '/transactions', $query);
$cats = api_auth('GET', '/categories')['data'] ?? [];

/* ---------- Render ---------- */
$page_title = 'Transaksi'; $active = 'transaksi';
include __DIR__ . '/includes/header.php';
page_top('Transaksi');

$meta  = $r['ok'] ? ($r['meta'] ?? []) : [];
$rows  = $r['ok'] ? ($r['data'] ?? []) : [];
$total = (int) ($meta['total']       ?? 0);
$pages = (int) ($meta['total_pages'] ?? 1);
$tots  = $meta['totals'] ?? [];

/** Buat query string untuk link pagination / filter */
function qs_tx(array $overrides): string {
    global $type, $start, $end, $q, $cat_id, $page;
    $base = array_filter([
        'type'  => $type,
        'start' => $start,
        'end'   => $end,
        'q'     => $q,
        'cat'   => $cat_id ?: '',
        'page'  => $page,
    ], fn($v) => $v !== '' && $v !== 0 && $v !== null);
    return '?' . http_build_query(array_merge($base, $overrides));
}
?>

<div class="page-head">
  <div><h1>Transaksi</h1><p>Semua pemasukan dan pengeluaran usaha Anda.</p></div>
  <a class="btn btn-primary has-shortcut" href="tambah-transaksi.php"><?= icon('plus', 'icon icon-sm') ?> Tambah transaksi<span class="shortcut-hint">N</span></a>
</div>
<?php render_flashes(); ?>

<?php if (!empty($tots)): ?>
<div class="stats stats-3" style="margin-bottom:16px">
  <div class="stat sm">
    <div class="label">Pemasukan (halaman ini)</div>
    <div class="value"><?= rupiah($tots['income'] ?? 0) ?></div>
    <div class="sub"><?= (int) ($tots['income_count'] ?? 0) ?> transaksi pemasukan</div>
  </div>
  <div class="stat sm">
    <div class="label">Pengeluaran (halaman ini)</div>
    <div class="value"><?= rupiah($tots['expense'] ?? 0) ?></div>
    <div class="sub"><?= (int) ($tots['expense_count'] ?? 0) ?> transaksi pengeluaran</div>
  </div>
  <div class="stat sm dark">
    <div class="label">Laba bersih (filter aktif)</div>
    <div class="value"><?= rupiah(($tots['income'] ?? 0) - ($tots['expense'] ?? 0)) ?></div>
    <div class="sub"><?= $total ?> transaksi ditemukan</div>
  </div>
</div>
<?php endif; ?>

<!-- Filter bar -->
<form method="get" class="toolbar" style="flex-wrap:wrap;gap:8px;margin-bottom:14px" id="filter-form">
  <div class="left" style="flex-wrap:wrap;gap:8px">
    <div class="search">
      <?= icon('search') ?>
      <label class="sr-only" for="q">Cari transaksi</label>
      <input class="input" id="q" type="search" name="q" value="<?= e($q) ?>" placeholder="Cari keterangan…">
    </div>
    <button class="btn" type="submit">Cari</button>
  </div>
  <div class="right" style="flex-wrap:wrap;gap:8px">
    <select class="select" name="type" aria-label="Jenis transaksi" data-autosubmit style="width:auto">
      <option value="">Semua jenis</option>
      <option value="income"  <?= $type === 'income'  ? 'selected' : '' ?>>Pemasukan</option>
      <option value="expense" <?= $type === 'expense' ? 'selected' : '' ?>>Pengeluaran</option>
    </select>
    <select class="select" name="cat" aria-label="Kategori" data-autosubmit style="width:auto">
      <option value="">Semua kategori</option>
      <?php foreach ($cats as $c): ?>
        <option value="<?= (int) $c['id'] ?>" <?= $cat_id === (int) $c['id'] ? 'selected' : '' ?>>
          <?= e($c['name']) ?> (<?= $c['type'] === 'income' ? 'masuk' : 'keluar' ?>)
        </option>
      <?php endforeach; ?>
    </select>
  </div>
  <div class="left" style="gap:6px;flex-wrap:wrap">
    <label class="sr-only" for="start">Dari tanggal</label>
    <input class="input" id="start" type="date" name="start" value="<?= e($start) ?>" style="width:auto" aria-label="Dari tanggal">
    <span style="line-height:36px;color:var(--muted)">s/d</span>
    <label class="sr-only" for="end">Sampai tanggal</label>
    <input class="input" id="end" type="date" name="end" value="<?= e($end) ?>" style="width:auto" aria-label="Sampai tanggal">
    <button class="btn" type="submit">Terapkan</button>
    <?php if ($start || $end || $q || $type || $cat_id): ?>
      <a class="btn" href="transaksi.php" style="color:var(--muted)">Reset filter</a>
    <?php endif; ?>
  </div>
</form>

<?php if (!$r['ok']): ?>
  <div class="alert alert-error" role="alert"><?= e(err_message($r)) ?></div>
<?php elseif (empty($rows)): ?>
  <div class="card empty">
    <span class="chip"><?= icon('swap', 'icon icon-sm') ?> Transaksi</span>
    <h2><?= ($q || $type || $start || $end || $cat_id) ? 'Tidak ada transaksi' : 'Belum ada transaksi' ?></h2>
    <p><?= ($q || $type || $start || $end || $cat_id) ? 'Coba ubah filter atau kata kunci pencarian.' : 'Catat pemasukan atau pengeluaran pertama Anda.' ?></p>
    <a class="btn btn-primary" href="tambah-transaksi.php">+ Tambah transaksi</a>
  </div>
<?php else: ?>

<div class="card">
  <div class="card-head">
    <h2>Daftar transaksi</h2>
    <span class="meta"><?= $total ?> transaksi</span>
  </div>

  <!-- Desktop table -->
  <div class="tbl-wrap d-only">
    <table class="tbl">
      <thead>
        <tr>
          <th>Tanggal</th>
          <th>Keterangan</th>
          <th>Kategori</th>
          <th>Metode</th>
          <th class="num">Jumlah</th>
          <th></th>
        </tr>
      </thead>
      <tbody>
        <?php
        $method_labels = ['tunai' => 'Tunai', 'transfer' => 'Transfer', 'qris' => 'QRIS', 'e_wallet' => 'Dompet digital', 'lainnya' => 'Lainnya'];
        foreach ($rows as $t):
          $inc = $t['type'] === 'income';
        ?>
        <tr>
          <td><?= e(tgl($t['transaction_date'])) ?></td>
          <td class="strong"><?= e($t['description']) ?><?php if ($t['notes']): ?><small style="display:block;color:var(--muted);font-weight:400"><?= e(mb_strimwidth((string) $t['notes'], 0, 60, '…')) ?></small><?php endif; ?></td>
          <td><?= e($t['category']['name'] ?? '—') ?></td>
          <td style="color:var(--muted);font-size:13px"><?= e($method_labels[$t['payment_method']] ?? $t['payment_method']) ?></td>
          <td class="num strong <?= $inc ? 'pos' : 'neg' ?>"><?= rupiah($inc ? $t['amount'] : -$t['amount'], true) ?></td>
          <td>
            <div class="row-actions">
              <a class="link-btn" href="tambah-transaksi.php?id=<?= (int) $t['id'] ?>">Ubah</a>
              <form method="post" action="tambah-transaksi.php" data-confirm="Hapus transaksi &quot;<?= e(addslashes($t['description'])) ?>&quot;? Stok terkait akan dikembalikan.">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= (int) $t['id'] ?>">
                <button class="link-btn danger" type="submit">Hapus</button>
              </form>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <!-- Mobile list -->
  <ul class="m-list m-only">
    <?php foreach ($rows as $t): $inc = $t['type'] === 'income'; ?>
    <li>
      <a href="tambah-transaksi.php?id=<?= (int) $t['id'] ?>" style="color:inherit;display:flex;justify-content:space-between;width:100%;gap:10px">
        <div>
          <b><?= e($t['description']) ?></b>
          <small><?= e(tgl($t['transaction_date'])) ?> · <?= e($t['category']['name'] ?? '—') ?></small>
        </div>
        <div class="r <?= $inc ? 'pos' : 'neg' ?>" style="white-space:nowrap">
          <?= rupiah($inc ? $t['amount'] : -$t['amount'], true) ?>
        </div>
      </a>
    </li>
    <?php endforeach; ?>
  </ul>
</div>

<!-- Pagination -->
<?php if ($pages > 1): ?>
<nav class="pagination" aria-label="Navigasi halaman" style="display:flex;gap:6px;justify-content:center;margin-top:16px;flex-wrap:wrap">
  <?php if ($page > 1): ?>
    <a class="btn" href="transaksi.php<?= e(qs_tx(['page' => $page - 1])) ?>"><?= icon('left', 'icon icon-sm') ?> Sebelumnya</a>
  <?php endif; ?>
  <?php
  $lo = max(1, $page - 2); $hi = min($pages, $page + 2);
  for ($pg = $lo; $pg <= $hi; $pg++):
  ?>
    <a class="btn <?= $pg === $page ? 'btn-primary' : '' ?>" href="transaksi.php<?= e(qs_tx(['page' => $pg])) ?>" <?= $pg === $page ? 'aria-current="page"' : '' ?>><?= $pg ?></a>
  <?php endfor; ?>
  <?php if ($page < $pages): ?>
    <a class="btn" href="transaksi.php<?= e(qs_tx(['page' => $page + 1])) ?>">Berikutnya <?= icon('right', 'icon icon-sm') ?></a>
  <?php endif; ?>
</nav>
<?php endif; ?>

<?php endif; ?>
<?php include __DIR__ . '/includes/footer.php';
