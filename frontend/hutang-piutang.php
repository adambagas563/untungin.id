<?php
require __DIR__ . '/includes/api.php';
require_login();

/*
 * Hutang / Piutang — disimpan di session sisi server.
 * Data tersedia selama sesi aktif dan dikirim ke API /notes (key-value)
 * bila endpoint tersedia, atau cukup di session sebagai fallback ringan.
 *
 * Struktur satu entri:
 *   id, type (hutang|piutang), pihak, keterangan, jumlah, tgl_jatuh, status (belum|lunas), created_at
 */

$SESSION_KEY = 'hp_' . (current_business()['id'] ?? '0');

/* ── Helper ─────────────────────────────────────────────── */
function hp_all(): array {
    global $SESSION_KEY;
    return $_SESSION[$SESSION_KEY] ?? [];
}
function hp_save(array $data): void {
    global $SESSION_KEY;
    $_SESSION[$SESSION_KEY] = $data;
}
function hp_new_id(): int {
    $all = hp_all();
    return $all ? max(array_column($all, 'id')) + 1 : 1;
}
function hp_find(int $id): ?array {
    foreach (hp_all() as $r) if ($r['id'] === $id) return $r;
    return null;
}

/* ── Aksi POST ──────────────────────────────────────────── */
if (is_post()) {
    csrf_verify();
    $action = post('action');

    if ($action === 'tambah') {
        $jumlah = parse_money(post('jumlah'));
        $pihak  = trim(post('pihak'));
        $ket    = trim(post('keterangan'));
        $type   = in_array(post('type'), ['hutang', 'piutang'], true) ? post('type') : 'piutang';
        $jatuh  = preg_match('/^\d{4}-\d{2}-\d{2}$/', post('tgl_jatuh')) ? post('tgl_jatuh') : null;

        if ($pihak === '' || $jumlah === null || (float)$jumlah <= 0) {
            flash('error', 'Nama pihak dan jumlah wajib diisi.');
        } else {
            $all   = hp_all();
            $all[] = [
                'id'         => hp_new_id(),
                'type'       => $type,
                'pihak'      => $pihak,
                'keterangan' => $ket,
                'jumlah'     => (float)$jumlah,
                'tgl_jatuh'  => $jatuh,
                'status'     => 'belum',
                'created_at' => date('Y-m-d'),
            ];
            hp_save($all);
            flash('success', ($type === 'hutang' ? 'Hutang' : 'Piutang') . ' berhasil ditambahkan.');
        }
        redirect('hutang-piutang.php?tab=' . post('type'));
    }

    if ($action === 'lunas') {
        $id  = (int) post('id');
        $all = hp_all();
        foreach ($all as &$r) if ($r['id'] === $id) { $r['status'] = 'lunas'; break; }
        unset($r);
        hp_save($all);
        flash('success', 'Ditandai lunas.');
        redirect('hutang-piutang.php?tab=' . post('tab'));
    }

    if ($action === 'hapus') {
        $id  = (int) post('id');
        $all = array_values(array_filter(hp_all(), fn($r) => $r['id'] !== $id));
        hp_save($all);
        flash('success', 'Data dihapus.');
        redirect('hutang-piutang.php?tab=' . post('tab'));
    }
}

/* ── Data ───────────────────────────────────────────────── */
$tab    = in_array(get('tab'), ['hutang', 'piutang'], true) ? get('tab') : 'piutang';
$all    = hp_all();
$today  = date('Y-m-d');

$hutang  = array_values(array_filter($all, fn($r) => $r['type'] === 'hutang'));
$piutang = array_values(array_filter($all, fn($r) => $r['type'] === 'piutang'));

function hp_totals(array $rows): array {
    $total = $belum = $lunas = $lewat = 0;
    $today = date('Y-m-d');
    foreach ($rows as $r) {
        $total += $r['jumlah'];
        if ($r['status'] === 'lunas') {
            $lunas += $r['jumlah'];
        } else {
            $belum += $r['jumlah'];
            if ($r['tgl_jatuh'] && $r['tgl_jatuh'] < $today) $lewat += $r['jumlah'];
        }
    }
    return compact('total', 'belum', 'lunas', 'lewat');
}

$stat_hutang  = hp_totals($hutang);
$stat_piutang = hp_totals($piutang);

function status_badge(array $r): string {
    if ($r['status'] === 'lunas') return '<span class="debt-status lunas">Lunas</span>';
    if ($r['tgl_jatuh'] && $r['tgl_jatuh'] < date('Y-m-d')) return '<span class="debt-status lewat">Lewat jatuh tempo</span>';
    return '<span class="debt-status belum">Belum lunas</span>';
}

$rows_shown = $tab === 'hutang' ? $hutang : $piutang;
$stat_shown = $tab === 'hutang' ? $stat_hutang : $stat_piutang;

$page_title = 'Hutang & Piutang'; $active = 'hutang-piutang';
include __DIR__ . '/includes/header.php';
page_top('Hutang & Piutang');
?>
<div class="page-head">
  <div>
    <h1>Hutang &amp; Piutang</h1>
    <p>Pantau pinjaman usaha dan tagihan yang belum dibayar.</p>
  </div>
</div>
<?php render_flashes(); ?>

<!-- Tabs -->
<div class="debt-tabs" role="tablist">
  <a class="debt-tab <?= $tab === 'piutang' ? 'active' : '' ?>" href="hutang-piutang.php?tab=piutang" role="tab" aria-selected="<?= $tab === 'piutang' ? 'true' : 'false' ?>">
    Piutang <span style="font-size:12px;opacity:.8">(<?= count($piutang) ?>)</span>
  </a>
  <a class="debt-tab <?= $tab === 'hutang' ? 'active' : '' ?>" href="hutang-piutang.php?tab=hutang" role="tab" aria-selected="<?= $tab === 'hutang' ? 'true' : 'false' ?>">
    Hutang <span style="font-size:12px;opacity:.8">(<?= count($hutang) ?>)</span>
  </a>
</div>

<!-- Statistik ringkasan -->
<div class="debt-summary">
  <?php if ($tab === 'piutang'): ?>
    <div class="stat sm"><div class="label">Total piutang</div><div class="value"><?= rupiah($stat_shown['total']) ?></div><div class="sub"><?= count($piutang) ?> tagihan</div></div>
    <div class="stat sm dark"><div class="label">Belum diterima</div><div class="value"><?= rupiah($stat_shown['belum']) ?></div><div class="sub"><?= $stat_shown['lewat'] > 0 ? '<span style="color:var(--red-ink)">' . rupiah($stat_shown['lewat']) . ' lewat tempo</span>' : 'Semua masih dalam tenggat' ?></div></div>
    <div class="stat sm"><div class="label">Sudah diterima</div><div class="value"><?= rupiah($stat_shown['lunas']) ?></div><div class="sub">Lunas</div></div>
  <?php else: ?>
    <div class="stat sm"><div class="label">Total hutang</div><div class="value"><?= rupiah($stat_shown['total']) ?></div><div class="sub"><?= count($hutang) ?> tagihan</div></div>
    <div class="stat sm dark"><div class="label">Belum dibayar</div><div class="value"><?= rupiah($stat_shown['belum']) ?></div><div class="sub"><?= $stat_shown['lewat'] > 0 ? '<span style="color:var(--red-ink)">' . rupiah($stat_shown['lewat']) . ' lewat tempo</span>' : 'Semua masih dalam tenggat' ?></div></div>
    <div class="stat sm"><div class="label">Sudah dibayar</div><div class="value"><?= rupiah($stat_shown['lunas']) ?></div><div class="sub">Lunas</div></div>
  <?php endif; ?>
</div>

<div class="grid-2" style="align-items:start">

  <!-- Daftar -->
  <div class="card">
    <div class="card-head">
      <h2><?= $tab === 'piutang' ? 'Daftar piutang' : 'Daftar hutang' ?></h2>
      <span class="meta"><?= count($rows_shown) ?> entri</span>
    </div>
    <?php if (empty($rows_shown)): ?>
    <div class="debt-empty">
      <div class="de-icon"><?= icon($tab === 'piutang' ? 'up-right' : 'down') ?></div>
      <p>Belum ada data <?= $tab ?>.</p>
      <p style="font-size:13px">Gunakan form di samping untuk mencatat.</p>
    </div>
    <?php else: ?>
    <?php foreach ($rows_shown as $r): $past = $r['status'] !== 'lunas' && $r['tgl_jatuh'] && $r['tgl_jatuh'] < $today; ?>
    <div class="debt-row">
      <div class="debt-row-info">
        <strong><?= e($r['pihak']) ?></strong>
        <small>
          <?= $r['keterangan'] ? e($r['keterangan']) . ' · ' : '' ?>
          Dibuat <?= e(tgl($r['created_at'])) ?>
          <?php if ($r['tgl_jatuh']): ?>
          · Jatuh tempo <?= e(tgl($r['tgl_jatuh'])) ?>
          <?php endif; ?>
        </small>
        <div style="margin-top:5px"><?= status_badge($r) ?></div>
      </div>
      <div>
        <div class="debt-row-amount <?= $tab === 'piutang' ? 'arrow-up' : 'arrow-down' ?>">
          <?= $tab === 'piutang' ? '+' : '−' ?><?= rupiah($r['jumlah']) ?>
        </div>
        <div class="debt-row-actions">
          <?php if ($r['status'] !== 'lunas'): ?>
          <form method="post" style="display:inline">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="lunas">
            <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
            <input type="hidden" name="tab" value="<?= e($tab) ?>">
            <button class="btn btn-sm" type="submit" style="color:var(--green-700);border-color:var(--green-700)">
              <?= icon('check', 'icon icon-sm') ?> Tandai Lunas
            </button>
          </form>
          <?php endif; ?>
          <form method="post" style="display:inline" data-confirm="Hapus data ini?">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="hapus">
            <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
            <input type="hidden" name="tab" value="<?= e($tab) ?>">
            <button class="link-btn danger" type="submit" style="font-size:13px">Hapus</button>
          </form>
        </div>
      </div>
    </div>
    <?php endforeach; ?>
    <?php endif; ?>
  </div>

  <!-- Form tambah -->
  <div class="card">
    <h2 style="margin-bottom:14px">Tambah <?= $tab === 'piutang' ? 'piutang' : 'hutang' ?> baru</h2>
    <form method="post" novalidate>
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="tambah">
      <input type="hidden" name="type" value="<?= e($tab) ?>">

      <div class="field">
        <label for="pihak"><?= $tab === 'piutang' ? 'Nama pelanggan / peminjam' : 'Nama pemberi hutang / kreditur' ?></label>
        <input class="input" id="pihak" name="pihak" placeholder="Contoh: Pak Budi" required maxlength="120">
      </div>
      <div class="field">
        <label for="jumlah">Jumlah</label>
        <input class="input" id="jumlah" name="jumlah" data-money placeholder="Rp0" required inputmode="decimal">
      </div>
      <div class="field">
        <label for="keterangan">Keterangan (opsional)</label>
        <input class="input" id="keterangan" name="keterangan" placeholder="Contoh: Pembayaran pesanan meja kayu" maxlength="255">
      </div>
      <div class="field">
        <label for="tgl_jatuh">Tanggal jatuh tempo (opsional)</label>
        <input class="input" id="tgl_jatuh" name="tgl_jatuh" type="date" min="<?= date('Y-m-d') ?>">
      </div>

      <button class="btn btn-primary" type="submit">
        <?= icon('plus', 'icon icon-sm') ?> Simpan <?= $tab === 'piutang' ? 'Piutang' : 'Hutang' ?>
      </button>
    </form>
  </div>
</div>

<div class="card" style="margin-top:16px;padding:16px 20px">
  <p style="font-size:13px;color:var(--muted);margin:0">
    <?= icon('sparkle', 'icon icon-sm') ?> <strong>Tips:</strong>
    <?php if ($tab === 'piutang'): ?>
    Piutang adalah uang yang <em>orang lain berhutang ke usaha Anda</em>. Catat piutang setiap kali ada penjualan kredit atau pinjaman yang belum dibayar.
    <?php else: ?>
    Hutang adalah kewajiban usaha Anda kepada pihak lain — seperti pinjaman modal, pembayaran ke supplier yang tertunda, atau titipan barang.
    <?php endif; ?>
    Data ini tersimpan di sesi browser dan tidak muncul di laporan keuangan utama.
  </p>
</div>

<?php include __DIR__ . '/includes/footer.php';
