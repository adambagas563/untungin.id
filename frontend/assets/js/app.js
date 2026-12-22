/* Interaksi ringan Untungin.id (tanpa inline script agar sesuai Content-Security-Policy) */
(function () {
  'use strict';
  var body = document.body;

  /* ───────────────────────────────────────────────
     1. Dark mode
  ─────────────────────────────────────────────── */
  function applyTheme(t) {
    document.documentElement.setAttribute('data-theme', t);
    localStorage.setItem('theme', t);
  }
  (function initTheme() {
    var saved = localStorage.getItem('theme');
    if (saved) { applyTheme(saved); return; }
    if (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) applyTheme('dark');
  })();
  document.querySelectorAll('[data-theme-toggle]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var cur = document.documentElement.getAttribute('data-theme') || 'light';
      applyTheme(cur === 'dark' ? 'light' : 'dark');
    });
  });
  if (window.matchMedia) {
    window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', function (e) {
      if (!localStorage.getItem('theme')) applyTheme(e.matches ? 'dark' : 'light');
    });
  }

  /* ───────────────────────────────────────────────
     2. Toast notifikasi
  ─────────────────────────────────────────────── */
  window.showToast = function (msg, type, duration) {
    var container = document.getElementById('toast-container');
    if (!container) { container = document.createElement('div'); container.id = 'toast-container'; document.body.appendChild(container); }
    var toast = document.createElement('div');
    toast.className = 'toast' + (type ? ' ' + type : '');
    var icons = { error: '✕', warn: '⚠', success: '✓', info: 'ℹ' };
    toast.innerHTML = '<span>' + (icons[type] || icons.success) + '</span><span style="flex:1">' + msg + '</span><button class="toast-dismiss" aria-label="Tutup">×</button>';
    container.appendChild(toast);
    function remove() {
      toast.classList.add('removing');
      setTimeout(function () { if (toast.parentNode) toast.parentNode.removeChild(toast); }, 260);
    }
    toast.querySelector('.toast-dismiss').addEventListener('click', remove);
    setTimeout(remove, duration || 4000);
  };
  /* Konversi flash alert jadi toast juga (sambil biarkan alert tetap ada untuk aksesibilitas) */
  document.querySelectorAll('.alert-success').forEach(function (a) {
    if (a.textContent.trim()) showToast(a.textContent.trim(), 'success');
  });

  /* ───────────────────────────────────────────────
     3. Drawer menu seluler
  ─────────────────────────────────────────────── */
  document.querySelectorAll('[data-drawer-open]').forEach(function (b) { b.addEventListener('click', function () { body.classList.add('drawer-open'); }); });
  document.querySelectorAll('[data-drawer-close]').forEach(function (b) { b.addEventListener('click', function () { body.classList.remove('drawer-open'); }); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') body.classList.remove('drawer-open'); });

  /* ───────────────────────────────────────────────
     4. Keyboard shortcuts
     N = Tambah transaksi, I = Inventaris, R = Laporan
     S = fokus ke search, ? = tampilkan hint
  ─────────────────────────────────────────────── */
  var shortcuts = {
    'n': 'tambah-transaksi.php',
    'i': 'inventaris.php',
    'r': 'laporan.php',
    'h': 'hitung-laba.php',
    'd': 'dashboard.php',
  };
  document.addEventListener('keydown', function (e) {
    if (e.ctrlKey || e.metaKey || e.altKey) return;
    var tag = (document.activeElement || {}).tagName || '';
    if (['INPUT', 'TEXTAREA', 'SELECT'].includes(tag)) return;
    var k = e.key.toLowerCase();
    if (k === 's') {
      var s = document.querySelector('input[type=search], input[name=q]');
      if (s) { e.preventDefault(); s.focus(); s.select(); }
    } else if (shortcuts[k]) {
      window.location.href = shortcuts[k];
    } else if (k === '?') {
      showToast('Shortcut: N=Transaksi baru · D=Beranda · I=Inventaris · R=Laporan · H=Hitung laba · S=Cari', 'info', 6000);
    }
  });

  /* ───────────────────────────────────────────────
     5. Tampilkan / sembunyikan kata sandi
  ─────────────────────────────────────────────── */
  document.querySelectorAll('[data-toggle-pass]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var input = document.getElementById(btn.getAttribute('data-toggle-pass'));
      if (!input) return;
      var show = input.type === 'password';
      input.type = show ? 'text' : 'password';
      btn.textContent = show ? 'Sembunyikan' : 'Tampilkan';
      btn.setAttribute('aria-pressed', show ? 'true' : 'false');
    });
  });

  /* ───────────────────────────────────────────────
     6. Format rupiah
  ─────────────────────────────────────────────── */
  function fmtRp(v) {
    var s = String(v).trim();
    s = s.replace(/^Rp\s?/, '');
    if (s.indexOf(',') !== -1) {
      s = s.replace(/\./g, '').replace(',', '.');
    } else if (/^\d{1,3}(\.\d{3})+$/.test(s)) {
      s = s.replace(/\./g, '');
    }
    var n = parseFloat(s);
    if (isNaN(n) || n < 0) return '';
    var int = Math.round(n).toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    return 'Rp' + int;
  }
  function rpNumber(v) {
    var s = String(v).replace(/^Rp\s?/, '').replace(/\./g, '').replace(',', '.');
    return s ? parseFloat(s) || 0 : 0;
  }
  document.querySelectorAll('input[data-money]').forEach(function (el) {
    el.setAttribute('inputmode', 'decimal');
    if (el.value) el.value = fmtRp(el.value);
    el.addEventListener('blur', function () { el.value = fmtRp(el.value); });
    el.addEventListener('focus', function () { if (/^Rp0$/.test(el.value)) el.select(); });
  });

  /* ───────────────────────────────────────────────
     7. Autosubmit select/filter
  ─────────────────────────────────────────────── */
  document.querySelectorAll('[data-autosubmit]').forEach(function (el) {
    el.addEventListener('change', function () { if (el.form) el.form.submit(); });
  });

  /* ───────────────────────────────────────────────
     8. Rentang tanggal kustom
  ─────────────────────────────────────────────── */
  document.querySelectorAll('[data-range-toggle]').forEach(function (sel) {
    var box = document.querySelector(sel.getAttribute('data-range-toggle'));
    function sync() { if (box) box.hidden = sel.value !== 'range'; }
    sel.addEventListener('change', function () { sync(); if (sel.value !== 'range' && sel.form) sel.form.submit(); });
    sync();
  });

  /* ───────────────────────────────────────────────
     9. Konfirmasi hapus
  ─────────────────────────────────────────────── */
  document.querySelectorAll('form[data-confirm]').forEach(function (f) {
    f.addEventListener('submit', function (e) { if (!window.confirm(f.getAttribute('data-confirm'))) e.preventDefault(); });
  });

  /* ───────────────────────────────────────────────
     10. Cegah kirim ganda
  ─────────────────────────────────────────────── */
  document.querySelectorAll('form').forEach(function (f) {
    f.addEventListener('submit', function (e) {
      if (e.defaultPrevented) return;
      var b = f.querySelector('button[type=submit].btn-primary, button.btn-primary:not([type])');
      if (b) setTimeout(function () { b.disabled = true; b.style.opacity = '.6'; }, 0);
    });
  });

  /* ───────────────────────────────────────────────
     11. Form transaksi: kategori & produk dinamis
  ─────────────────────────────────────────────── */
  var txForm = document.getElementById('tx-form');
  if (txForm) {
    var cat = document.getElementById('category_id');
    function currentType() { var r = txForm.querySelector('input[name=type]:checked'); return r ? r.value : 'income'; }
    function syncCats() {
      var t = currentType(), first = null, keep = false;
      Array.prototype.forEach.call(cat.options, function (o) {
        if (!o.value) return;
        var ok = o.getAttribute('data-type') === t;
        o.hidden = !ok; o.disabled = !ok;
        if (ok && !first) first = o;
        if (ok && o.selected) keep = true;
      });
      if (!keep) cat.value = '';
      var lbl = document.getElementById('items-label');
      if (lbl) lbl.textContent = t === 'income' ? 'Produk terjual (opsional, mengurangi stok)' : 'Barang dibeli (opsional, menambah stok)';
    }
    txForm.querySelectorAll('input[name=type]').forEach(function (r) { r.addEventListener('change', syncCats); });
    syncCats();

    var wrap = document.getElementById('items'), tpl = document.getElementById('item-tpl'), amount = document.getElementById('amount');
    var amountTouched = amount && amount.value !== '' && amount.value !== 'Rp0';
    if (amount) amount.addEventListener('input', function () { amountTouched = true; });
    function recalc() {
      if (amountTouched || !amount) return;
      var sum = 0;
      wrap.querySelectorAll('.item-row').forEach(function (row) {
        sum += rpNumber(row.querySelector('[name="item_qty[]"]').value) * rpNumber(row.querySelector('[name="item_price[]"]').value);
      });
      amount.value = sum > 0 ? fmtRp(String(Math.round(sum))) : '';
    }
    function bindRow(row) {
      var sel = row.querySelector('[name="item_product[]"]'), price = row.querySelector('[name="item_price[]"]');
      sel.addEventListener('change', function () {
        var o = sel.options[sel.selectedIndex];
        var p = currentType() === 'income' ? o.getAttribute('data-sell') : o.getAttribute('data-cost');
        if (p && Number(p) > 0 && !price.value) price.value = fmtRp(String(Math.round(Number(p))));
        var u = row.querySelector('.unit'); if (u) u.textContent = o.getAttribute('data-unit') || '';
        recalc();
      });
      row.querySelectorAll('input').forEach(function (i) { i.addEventListener('input', recalc); });
      price.addEventListener('blur', function () { price.value = fmtRp(price.value); });
      row.querySelector('[data-remove-item]').addEventListener('click', function () { row.remove(); recalc(); });
    }
    wrap.querySelectorAll('.item-row').forEach(bindRow);
    var add = document.getElementById('add-item');
    if (add) add.addEventListener('click', function () {
      var node = tpl.content.firstElementChild.cloneNode(true);
      wrap.appendChild(node); bindRow(node);
    });
  }

  /* ───────────────────────────────────────────────
     12. Animasi angka stat (count-up) saat masuk viewport
  ─────────────────────────────────────────────── */
  if (window.IntersectionObserver) {
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (!entry.isIntersecting) return;
        var el = entry.target;
        io.unobserve(el);
        var raw = el.getAttribute('data-count');
        if (!raw) return;
        var end = parseFloat(raw.replace(/[^0-9.-]/g, ''));
        if (isNaN(end)) return;
        var prefix = raw.match(/^[^0-9-]*/)[0];
        var suffix = raw.match(/[^0-9.]*$/)[0];
        var dur = 800, start = 0, startTime = null;
        function step(ts) {
          if (!startTime) startTime = ts;
          var prog = Math.min((ts - startTime) / dur, 1);
          var ease = 1 - Math.pow(1 - prog, 3);
          var cur = end * ease;
          el.textContent = prefix + (Number.isInteger(end) ? Math.round(cur).toLocaleString('id-ID') : cur.toFixed(1)) + suffix;
          if (prog < 1) requestAnimationFrame(step);
        }
        requestAnimationFrame(step);
      });
    }, { threshold: 0.4 });
    document.querySelectorAll('[data-count]').forEach(function (el) { io.observe(el); });
  }

  /* ───────────────────────────────────────────────
     13. Stok bar lebar otomatis
  ─────────────────────────────────────────────── */
  document.querySelectorAll('.stock-bar-fill[data-pct]').forEach(function (el) {
    var pct = Math.min(100, Math.max(0, parseFloat(el.getAttribute('data-pct')) || 0));
    setTimeout(function () { el.style.width = pct + '%'; }, 100);
  });

  /* ───────────────────────────────────────────────
     14. Tutup details/dropdown saat klik luar
  ─────────────────────────────────────────────── */
  document.addEventListener('click', function (e) {
    document.querySelectorAll('details[open]').forEach(function (d) {
      if (!d.contains(e.target)) d.removeAttribute('open');
    });
  });

})();
