<?php defined('UNTUNGIN_APP') || exit; ?>
<?php $layout = $layout ?? 'app'; $use_charts = $use_charts ?? false; ?>
<?php if ($layout === 'app'): ?>
    </main>
  </div>
</div>
<nav class="bottom-nav" aria-label="Navigasi bawah">
  <?php foreach ([['dashboard.php','grid','Beranda','ringkasan'],['transaksi.php','swap','Transaksi','transaksi'],['inventaris.php','box','Stok','inventaris'],['laporan.php','chart','Laporan','laporan'],['hutang-piutang.php','wallet','Hutang','hutang-piutang']] as [$h,$i,$l,$k]): ?>
    <a href="<?= $h ?>" class="<?= ($active ?? '') === $k ? 'active' : '' ?>"><?= icon($i) ?><?= e($l) ?></a>
  <?php endforeach; ?>
</nav>
<?php endif; ?>
<?php if ($use_charts): ?><script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js" integrity="sha384-JUh163oCRItcbPme8pYnROHQMC6fNKTBWtRG3I3I0erJkzNgL7uxKlNwcrcFKeqF" crossorigin="anonymous"></script><script src="assets/js/charts.js"></script><?php endif; ?>
<script src="assets/js/app.js"></script>
</body>
</html>
