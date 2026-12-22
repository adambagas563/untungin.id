<?php
require __DIR__ . '/includes/api.php';
require_login();

/* ---------- POST actions ---------- */
if (is_post()) {
    csrf_verify();
    $action = post('action');

    if ($action === 'create') {
        $r = api_auth('POST', '/categories', [], ['name' => post('name'), 'type' => post('type')]);
        flash($r['ok'] ? 'success' : 'error', $r['ok'] ? 'Kategori "' . post('name') . '" ditambahkan.' : err_message($r));
    } elseif ($action === 'edit') {
        $r = api_auth('PUT', '/categories/' . (int) post('id'), [], ['name' => post('name'), 'type' => post('type')]);
        flash($r['ok'] ? 'success' : 'error', $r['ok'] ? 'Kategori diperbarui.' : err_message($r));
    } elseif ($action === 'delete') {
        $r = api_auth('DELETE', '/categories/' . (int) post('id'));
        flash($r['ok'] ? 'success' : 'error', $r['ok'] ? 'Kategori dihapus.' : err_message($r));
    }
    redirect('kategori.php');
}

/* ---------- Load ---------- */
$income_cats = api_auth('GET', '/categories', ['type' => 'income'])['data'] ?? [];
$expense_cats = api_auth('GET', '/categories', ['type' => 'expense'])['data'] ?? [];

$page_title = 'Kategori'; $active = 'kategori';
include __DIR__ . '/includes/header.php';
page_top('Kategori');
?>

<div class="page-head">
  <div><h1>Kategori</h1><p>Kelola kategori pemasukan dan pengeluaran usaha Anda.</p></div>
</div>
<?php render_flashes(); ?>

<div class="calc-grid">

  <!-- PEMASUKAN -->
  <div>
    <div class="card">
      <div class="card-head"><h2><?= icon('down', 'icon icon-sm') ?> Pemasukan</h2><span class="meta"><?= count($income_cats) ?> kategori</span></div>
      <?php if (empty($income_cats)): ?>
        <p class="foot-note">Belum ada kategori pemasukan.</p>
      <?php else: ?>
        <ul class="cat-list">
          <?php foreach ($income_cats as $c): ?>
          <li>
            <span><?= e($c['name']) ?></span>
            <div class="row-actions">
              <button class="link-btn" onclick="openEdit(<?= (int)$c['id'] ?>, '<?= addslashes(e($c['name'])) ?>', 'income')">Ubah</button>
              <form method="post" data-confirm="Hapus kategori '<?= e($c['name']) ?>'? Kategori yang masih dipakai transaksi tidak bisa dihapus."><?= csrf_field() ?>
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
                <button class="link-btn danger" type="submit">Hapus</button>
              </form>
            </div>
          </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
      <div style="margin-top:12px;padding-top:12px;border-top:1px solid var(--line)">
        <button class="btn" onclick="openAdd('income')"><?= icon('plus', 'icon icon-sm') ?> Tambah kategori pemasukan</button>
      </div>
    </div>
  </div>

  <!-- PENGELUARAN -->
  <div>
    <div class="card">
      <div class="card-head"><h2><?= icon('up-right', 'icon icon-sm') ?> Pengeluaran</h2><span class="meta"><?= count($expense_cats) ?> kategori</span></div>
      <?php if (empty($expense_cats)): ?>
        <p class="foot-note">Belum ada kategori pengeluaran.</p>
      <?php else: ?>
        <ul class="cat-list">
          <?php foreach ($expense_cats as $c): ?>
          <li>
            <span><?= e($c['name']) ?></span>
            <div class="row-actions">
              <button class="link-btn" onclick="openEdit(<?= (int)$c['id'] ?>, '<?= addslashes(e($c['name'])) ?>', 'expense')">Ubah</button>
              <form method="post" data-confirm="Hapus kategori '<?= e($c['name']) ?>'? Kategori yang masih dipakai transaksi tidak bisa dihapus."><?= csrf_field() ?>
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
                <button class="link-btn danger" type="submit">Hapus</button>
              </form>
            </div>
          </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
      <div style="margin-top:12px;padding-top:12px;border-top:1px solid var(--line)">
        <button class="btn" onclick="openAdd('expense')"><?= icon('plus', 'icon icon-sm') ?> Tambah kategori pengeluaran</button>
      </div>
    </div>
  </div>
</div>

<p class="foot-note" style="margin-top:8px">Kategori yang masih dipakai oleh transaksi tidak bisa dihapus. Pindahkan transaksi ke kategori lain terlebih dahulu.</p>

<!-- Modal tambah/edit kategori -->
<div id="cat-modal" style="display:none;position:fixed;inset:0;z-index:200;background:rgba(15,23,42,.45);align-items:center;justify-content:center">
  <div style="background:#fff;border-radius:16px;padding:28px;width:100%;max-width:400px;margin:16px;box-shadow:0 20px 60px rgba(0,0,0,.2)">
    <h2 id="modal-title" style="margin-bottom:16px;font-size:20px">Tambah Kategori</h2>
    <form method="post" novalidate id="cat-form">
      <?= csrf_field() ?>
      <input type="hidden" name="action" id="modal-action" value="create">
      <input type="hidden" name="id" id="modal-id" value="">
      <input type="hidden" name="type" id="modal-type" value="income">
      <div class="field">
        <label for="modal-name">Nama kategori</label>
        <input class="input" id="modal-name" name="name" maxlength="80" placeholder="Contoh: Penjualan produk" required autofocus>
      </div>
      <div id="modal-type-display" style="margin-bottom:12px;font-size:13.5px;color:var(--muted)"></div>
      <div style="display:flex;gap:8px;justify-content:flex-end">
        <button type="button" class="btn" onclick="closeModal()">Batal</button>
        <button type="submit" class="btn btn-primary" id="modal-submit">Simpan</button>
      </div>
    </form>
  </div>
</div>

<style>
.cat-list { list-style:none; margin:0; padding:0; }
.cat-list li { display:flex; justify-content:space-between; align-items:center; padding:10px 0; border-bottom:1px solid var(--line); font-size:14.5px; font-weight:500; }
.cat-list li:last-child { border-bottom:0; }
#cat-modal { display:none; }
#cat-modal.open { display:flex; }
</style>
<script>
function openAdd(type) {
  document.getElementById('modal-title').textContent = 'Tambah Kategori ' + (type === 'income' ? 'Pemasukan' : 'Pengeluaran');
  document.getElementById('modal-action').value = 'create';
  document.getElementById('modal-id').value = '';
  document.getElementById('modal-type').value = type;
  document.getElementById('modal-name').value = '';
  document.getElementById('modal-type-display').textContent = 'Jenis: ' + (type === 'income' ? 'Pemasukan' : 'Pengeluaran');
  document.getElementById('modal-submit').textContent = 'Tambah';
  document.getElementById('cat-modal').classList.add('open');
  document.getElementById('modal-name').focus();
}
function openEdit(id, name, type) {
  document.getElementById('modal-title').textContent = 'Ubah Kategori';
  document.getElementById('modal-action').value = 'edit';
  document.getElementById('modal-id').value = id;
  document.getElementById('modal-type').value = type;
  document.getElementById('modal-name').value = name;
  document.getElementById('modal-type-display').textContent = 'Jenis: ' + (type === 'income' ? 'Pemasukan' : 'Pengeluaran');
  document.getElementById('modal-submit').textContent = 'Simpan perubahan';
  document.getElementById('cat-modal').classList.add('open');
  document.getElementById('modal-name').focus();
}
function closeModal() {
  document.getElementById('cat-modal').classList.remove('open');
}
document.getElementById('cat-modal').addEventListener('click', function(e) {
  if (e.target === this) closeModal();
});
document.addEventListener('keydown', function(e) {
  if (e.key === 'Escape') closeModal();
});
</script>

<?php include __DIR__ . '/includes/footer.php';
