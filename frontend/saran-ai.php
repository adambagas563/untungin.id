<?php
require __DIR__ . '/includes/api.php';
require_login();

if (is_post()) {
    csrf_verify();
    if (post('action') === 'dismiss' && post('dismiss_id') !== '') {
        api_auth('PATCH', '/ai/recommendations/' . (int) post('dismiss_id') . '/dismiss');
        redirect('saran-ai.php');
    }
    $r = api_auth('POST', '/ai/analyze');
    flash($r['ok'] ? 'success' : 'error', $r['ok'] ? 'Analisis diperbarui dari data terbaru.' : err_message($r));
    redirect('saran-ai.php');
}

$r    = api_auth('GET', '/ai/recommendations');
$page_title = 'Saran AI';
$active     = 'saran-ai';
include __DIR__ . '/includes/header.php';
page_top('Saran AI');

$d    = $r['ok'] ? $r['data'] : null;
$recs = $d['recommendations'] ?? [];
$top  = $recs[0] ?? null;
$rest = array_slice($recs, 1);
$cnt  = count($recs);
?>
<style>
/* ═══════════════════════════════════════════
   SARAN AI — halaman utama
═══════════════════════════════════════════ */

/* ── Page header ── */
.ai-header {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  gap: 16px;
  margin-bottom: 28px;
  flex-wrap: wrap;
}
.ai-header-left h1 {
  font-size: 30px;
  font-weight: 800;
  letter-spacing: -.025em;
  line-height: 1.1;
  margin: 0 0 5px;
}
.ai-header-left p {
  color: var(--muted);
  font-size: 14px;
  margin: 0;
}
.ai-analyze-btn {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  background: var(--green-700);
  color: #fff;
  border: none;
  font: 600 13.5px var(--font);
  padding: 10px 20px;
  border-radius: 10px;
  cursor: pointer;
  white-space: nowrap;
  transition: background var(--transition), box-shadow var(--transition), transform var(--transition);
  flex-shrink: 0;
}
.ai-analyze-btn:hover {
  background: #0a6830;
  box-shadow: 0 4px 16px rgba(11,122,59,.35);
  transform: translateY(-1px);
}
.ai-analyze-btn:active { transform: translateY(0); }
.ai-analyze-btn .icon { opacity: .9; }

/* ── Hero card — prioritas utama ── */
.ai-hero {
  background: var(--green-950);
  border-radius: 18px;
  padding: 32px 32px 28px;
  margin-bottom: 14px;
  position: relative;
  overflow: hidden;
  color: #fff;
}
/* dekorasi cahaya sudut kanan atas */
.ai-hero::after {
  content: '';
  position: absolute;
  top: -80px; right: -80px;
  width: 300px; height: 300px;
  background: radial-gradient(circle, rgba(212,247,138,.13) 0%, transparent 65%);
  pointer-events: none;
}
/* garis bawah aksen */
.ai-hero::before {
  content: '';
  position: absolute;
  bottom: 0; left: 0; right: 0;
  height: 3px;
  background: linear-gradient(90deg, #d4f78a 0%, rgba(212,247,138,0) 70%);
}
.ai-hero-badge {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  background: rgba(212,247,138,.12);
  border: 1px solid rgba(212,247,138,.25);
  color: #d4f78a;
  font-size: 11px;
  font-weight: 700;
  letter-spacing: .06em;
  text-transform: uppercase;
  padding: 4px 11px 4px 8px;
  border-radius: 99px;
  margin-bottom: 16px;
}
.ai-hero-badge .icon { width:12px; height:12px; }
.ai-hero h2 {
  font-size: 26px;
  font-weight: 800;
  letter-spacing: -.02em;
  color: #fff;
  margin: 0 0 10px;
  line-height: 1.25;
  max-width: 60ch;
  position: relative; /* above ::after overlay */
  z-index: 1;
}
.ai-hero p {
  color: #b8d4c8;
  font-size: 14px;
  line-height: 1.7;
  margin: 0 0 20px;
  max-width: 64ch;
  position: relative;
  z-index: 1;
}
.ai-hero-cta {
  display: inline-flex;
  align-items: center;
  gap: 7px;
  background: #d4f78a;
  color: #0a2218;
  font: 700 13.5px var(--font);
  padding: 10px 20px;
  border-radius: 10px;
  text-decoration: none;
  position: relative;
  z-index: 1;
  transition: background var(--transition), transform var(--transition), box-shadow var(--transition);
}
.ai-hero-cta:hover {
  background: #c8f070;
  box-shadow: 0 6px 18px rgba(212,247,138,.35);
  transform: translateY(-1px);
}
.ai-hero-cta .icon { width:14px; height:14px; }

/* ── Narasi AI ── */
.ai-narrative {
  background: var(--card-bg);
  border: 1px solid var(--line);
  border-radius: 16px;
  padding: 22px 24px;
  margin-bottom: 14px;
  transition: background var(--transition), border-color var(--transition);
}
.ai-narrative-label {
  display: flex;
  align-items: center;
  gap: 8px;
  font-size: 11.5px;
  font-weight: 700;
  letter-spacing: .05em;
  text-transform: uppercase;
  color: var(--green-700);
  margin-bottom: 12px;
}
.ai-narrative-label .icon { width:14px; height:14px; }
.ai-narrative-body {
  white-space: pre-line;
  font-size: 14.5px;
  line-height: 1.72;
  color: var(--ink);
}
.ai-narrative-note {
  font-size: 12.5px;
  color: var(--muted);
  margin-top: 14px;
  padding-top: 12px;
  border-top: 1px solid var(--line);
}

/* ── Rekomendasi lainnya ── */
.ai-recs {
  margin-bottom: 14px;
}
.ai-recs-heading {
  font-size: 13px;
  font-weight: 700;
  letter-spacing: .05em;
  text-transform: uppercase;
  color: var(--muted);
  margin-bottom: 10px;
}
.ai-rec-item {
  background: var(--card-bg);
  border: 1px solid var(--line);
  border-radius: 14px;
  padding: 18px 20px 16px;
  margin-bottom: 10px;
  display: flex;
  gap: 16px;
  align-items: flex-start;
  transition: border-color var(--transition), box-shadow var(--transition), background var(--transition);
}
.ai-rec-item:last-child { margin-bottom: 0; }
.ai-rec-item:hover {
  border-color: #93cba8;
  box-shadow: 0 2px 12px rgba(15,23,42,.07);
}
.ai-rec-icon {
  width: 38px;
  height: 38px;
  background: var(--mint-100);
  border-radius: 10px;
  display: grid;
  place-items: center;
  flex-shrink: 0;
  color: var(--green-700);
  transition: background var(--transition);
}
.ai-rec-item:hover .ai-rec-icon {
  background: #c9f0d7;
}
[data-theme="dark"] .ai-rec-icon { background: rgba(34,197,94,.1); }
.ai-rec-body { flex: 1; min-width: 0; }
.ai-rec-body h3 {
  font-size: 15px;
  font-weight: 700;
  color: var(--ink);
  margin: 0 0 5px;
  line-height: 1.3;
}
.ai-rec-body p {
  font-size: 13.5px;
  line-height: 1.6;
  color: var(--muted);
  margin: 0 0 13px;
}
.ai-rec-actions {
  display: flex;
  gap: 8px;
  align-items: center;
  flex-wrap: wrap;
}
.ai-rec-link {
  display: inline-flex;
  align-items: center;
  gap: 5px;
  background: var(--mint-100);
  color: var(--green-900);
  font: 600 12.5px var(--font);
  padding: 6px 13px;
  border-radius: 8px;
  text-decoration: none;
  border: 1px solid rgba(0,0,0,.04);
  transition: background var(--transition), border-color var(--transition);
}
.ai-rec-link:hover { background: #c3ecd3; border-color: #93cba8; }
[data-theme="dark"] .ai-rec-link { background: rgba(34,197,94,.12); color: var(--green-900); }
.ai-rec-link .icon { width:12px; height:12px; }
.ai-dismiss-btn {
  background: none;
  border: 0;
  font: 500 12.5px var(--font);
  color: var(--muted);
  cursor: pointer;
  padding: 6px 10px;
  border-radius: 8px;
  transition: background var(--transition), color var(--transition);
}
.ai-dismiss-btn:hover { background: var(--line); color: var(--ink); }

/* ── Empty state ── */
.ai-empty {
  background: var(--card-bg);
  border: 1px solid var(--line);
  border-radius: 18px;
  padding: 56px 24px;
  text-align: center;
  display: flex;
  flex-direction: column;
  align-items: center;
}
.ai-empty-illo {
  width: 72px; height: 72px;
  background: linear-gradient(135deg, var(--mint-100), #c9f2d8);
  border-radius: 50%;
  display: grid;
  place-items: center;
  margin-bottom: 20px;
  color: var(--green-700);
}
.ai-empty-illo .icon { width:30px; height:30px; stroke-width:1.5; }
.ai-empty h2 {
  font-size: 20px;
  font-weight: 800;
  letter-spacing: -.01em;
  margin: 0 0 8px;
}
.ai-empty p {
  font-size: 14px;
  color: var(--muted);
  margin: 0 0 24px;
  max-width: 32ch;
  line-height: 1.6;
}
.ai-empty-btn {
  display: inline-flex;
  align-items: center;
  gap: 7px;
  background: var(--green-700);
  color: #fff;
  font: 700 13.5px var(--font);
  padding: 11px 22px;
  border-radius: 10px;
  text-decoration: none;
  transition: background var(--transition), transform var(--transition), box-shadow var(--transition);
}
.ai-empty-btn:hover {
  background: #0a6830;
  box-shadow: 0 4px 16px rgba(11,122,59,.3);
  transform: translateY(-1px);
}
.ai-empty-btn .icon { width:14px; height:14px; }

/* ── Footer note ── */
.ai-footnote {
  display: flex;
  align-items: flex-start;
  gap: 9px;
  font-size: 12.5px;
  color: var(--muted);
  line-height: 1.6;
  padding: 12px 16px;
  background: var(--bg);
  border: 1px solid var(--line);
  border-radius: 10px;
  margin-top: 4px;
}
.ai-footnote .icon { width:14px; height:14px; flex-shrink:0; margin-top:1px; }

/* ── Responsive ── */
@media (max-width: 900px) {
  .ai-hero { padding: 24px 20px 22px; }
  .ai-hero h2 { font-size: 21px; }
  .ai-header-left h1 { font-size: 25px; }
  .ai-rec-item { gap: 12px; }
  .ai-rec-icon { width:32px; height:32px; border-radius:8px; }
}
@media (max-width: 520px) {
  .ai-analyze-btn { width: 100%; justify-content: center; }
  .ai-header { flex-direction: column; }
  .ai-rec-item { flex-direction: column; gap: 10px; }
  .ai-rec-icon { display: none; }
}
</style>

<!-- Page header -->
<div class="ai-header">
  <div class="ai-header-left">
    <h1>Saran AI</h1>
    <p>Rekomendasi cerdas dari data keuangan dan stok usaha Anda.</p>
  </div>
  <form method="post">
    <?= csrf_field() ?>
    <button class="ai-analyze-btn" type="submit" id="analyze-btn">
      <?= icon('sparkle', 'icon') ?> Analisis ulang
    </button>
  </form>
</div>

<?php render_flashes(); ?>

<?php if (!$r['ok']): ?>
  <div class="alert alert-error" role="alert"><?= e(err_message($r)) ?></div>

<?php else: ?>

  <?php if (!$top && !($d['narrative'] ?? null)): ?>
  <!-- Empty state -->
  <div class="ai-empty">
    <div class="ai-empty-illo"><?= icon('sparkle') ?></div>
    <h2>Belum ada saran</h2>
    <p>Catat transaksi pertama Anda agar AI bisa menganalisis data usaha.</p>
    <a class="ai-empty-btn" href="tambah-transaksi.php">
      <?= icon('plus', 'icon') ?> Tambah transaksi
    </a>
  </div>

  <?php else: ?>

    <?php if ($top): ?>
    <!-- Hero — prioritas utama -->
    <div class="ai-hero">
      <div class="ai-hero-badge">
        <?= icon('sparkle') ?> Prioritas utama<?= $cnt > 1 ? ' &middot; ' . $cnt . ' saran' : '' ?>
      </div>
      <h2><?= e($top['title']) ?></h2>
      <p><?= e($top['body']) ?></p>
      <?php if (safe_page($top['action_url'])): ?>
        <a class="ai-hero-cta" href="<?= e(safe_page($top['action_url'])) ?>">
          <?= e($top['action_label'] ?? 'Buka') ?> <?= icon('up-right') ?>
        </a>
      <?php endif; ?>
    </div>
    <?php endif; ?>

    <?php if (!empty($d['narrative'])): ?>
    <!-- Narasi AI -->
    <div class="ai-narrative">
      <div class="ai-narrative-label"><?= icon('sparkle') ?> Ringkasan dari asisten AI</div>
      <div class="ai-narrative-body"><?= e($d['narrative']['body']) ?></div>
      <p class="ai-narrative-note">Ditulis oleh model bahasa dari data usaha Anda. Periksa kembali angka pada laporan sebelum mengambil keputusan.</p>
    </div>
    <?php endif; ?>

    <?php if ($rest): ?>
    <!-- Rekomendasi lainnya -->
    <div class="ai-recs">
      <div class="ai-recs-heading">Rekomendasi lainnya</div>
      <?php foreach ($rest as $x): ?>
      <div class="ai-rec-item">
        <div class="ai-rec-icon"><?= icon('sparkle') ?></div>
        <div class="ai-rec-body">
          <h3><?= e($x['title']) ?></h3>
          <p><?= e($x['body']) ?></p>
          <div class="ai-rec-actions">
            <?php if (safe_page($x['action_url'])): ?>
              <a class="ai-rec-link" href="<?= e(safe_page($x['action_url'])) ?>">
                <?= e($x['action_label'] ?? 'Buka') ?> <?= icon('up-right') ?>
              </a>
            <?php endif; ?>
            <form method="post" style="display:inline">
              <?= csrf_field() ?>
              <input type="hidden" name="dismiss_id" value="<?= (int) $x['id'] ?>">
              <button class="ai-dismiss-btn" type="submit" name="action" value="dismiss">Sembunyikan</button>
            </form>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>

  <?php endif; ?>

  <!-- Footer note -->
  <div class="ai-footnote">
    <?= icon('sparkle') ?>
    <span>Saran dihitung dari transaksi, stok, dan harga yang tercatat di akun Anda<?=
      ($d['generated_at'] ?? null) ? ' (diperbarui ' . e(tgl(substr($d['generated_at'], 0, 10))) . ')' : ''
    ?>. <?=
      ($d['ai_configured'] ?? false) ? '' : 'Metode: analisis berbasis aturan, tanpa model bahasa (kunci API AI belum diisi). '
    ?>Tinjau sebelum mengambil keputusan.</span>
  </div>

<?php endif; ?>

<?php include __DIR__ . '/includes/footer.php';
