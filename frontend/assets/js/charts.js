/* Grafik Chart.js dari data JSON yang dirender server (data asli dari database). */
(function () {
  'use strict';
  if (!window.Chart) return;

  /* Ambil warna dari CSS variable agar otomatis mengikuti dark mode */
  function cssVar(name) {
    return getComputedStyle(document.documentElement).getPropertyValue(name).trim();
  }

  var MONTHS = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

  function rp(v) { return 'Rp' + Math.round(v).toLocaleString('id-ID'); }
  function shortRp(v) {
    var a = Math.abs(v);
    if (a >= 1e9) return (v / 1e9).toFixed(1).replace('.0', '') + ' M';
    if (a >= 1e6) return (v / 1e6).toFixed(1).replace('.0', '') + ' jt';
    if (a >= 1e3) return Math.round(v / 1e3) + ' rb';
    return String(v);
  }
  function isoLabel(s) {
    var m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(s);
    return m ? (parseInt(m[3], 10) + ' ' + MONTHS[parseInt(m[2], 10) - 1]) : s;
  }

  Chart.defaults.font.family = "'Inter', system-ui, sans-serif";

  /* Observer untuk re-render saat theme berubah */
  var charts = [];

  function buildCharts() {
    var GREEN   = cssVar('--green-600') || '#16a34a';
    var SLATE   = cssVar('--slate')     || '#7c91a6';
    var GRID    = cssVar('--line')      || '#e3e8ee';
    var MUTED   = cssVar('--muted')     || '#5b6b7c';

    Chart.defaults.color = MUTED;

    charts.forEach(function (c) { try { c.destroy(); } catch(e){} });
    charts = [];

    document.querySelectorAll('canvas[data-chart]').forEach(function (canvas) {
      var src = document.getElementById(canvas.getAttribute('data-chart'));
      if (!src) return;
      var d; try { d = JSON.parse(src.textContent); } catch (e) { return; }
      var labels = d.labels.map(isoLabel);
      var common = {
        responsive: true,
        maintainAspectRatio: false,
        interaction: { mode: 'index', intersect: false },
        animation: { duration: 600, easing: 'easeOutQuart' },
        plugins: {
          legend: { display: false },
          tooltip: {
            backgroundColor: cssVar('--green-950') || '#10291f',
            padding: 12,
            cornerRadius: 10,
            callbacks: {
              label: function (c) { return '  ' + c.dataset.label + ': ' + rp(c.parsed.y); }
            }
          }
        },
        scales: {
          x: {
            grid: { display: false },
            border: { display: false },
            ticks: {
              maxTicksLimit: canvas.getAttribute('data-chart-type') === 'bar' ? 12 : 5,
              maxRotation: 0,
              color: MUTED
            }
          },
          y: {
            beginAtZero: true,
            grid: { color: GRID, borderDash: [3, 4] },
            border: { display: false },
            ticks: { maxTicksLimit: 4, callback: shortRp, color: MUTED }
          }
        }
      };
      var chart;
      if (canvas.getAttribute('data-chart-type') === 'bar') {
        chart = new Chart(canvas, {
          type: 'bar',
          data: {
            labels: labels,
            datasets: [
              { label: 'Pemasukan', data: d.income, backgroundColor: GREEN, borderRadius: 5, maxBarThickness: 26 },
              { label: 'Pengeluaran', data: d.expense, backgroundColor: SLATE, borderRadius: 5, maxBarThickness: 26 }
            ]
          },
          options: common
        });
      } else {
        chart = new Chart(canvas, {
          type: 'line',
          data: {
            labels: labels,
            datasets: [
              { label: 'Pemasukan', data: d.income, borderColor: GREEN, backgroundColor: 'rgba(22,163,74,.1)', fill: true, tension: .4, pointRadius: 0, pointHoverRadius: 5, borderWidth: 2.5 },
              { label: 'Pengeluaran', data: d.expense, borderColor: SLATE, backgroundColor: 'transparent', tension: .4, pointRadius: 0, pointHoverRadius: 5, borderWidth: 2.5 }
            ]
          },
          options: common
        });
      }
      charts.push(chart);
    });
  }

  /* ── Donut chart kategori ── */
  function buildDonuts() {
    var PALETTE = ['#16a34a','#0ea5e9','#f59e0b','#8b5cf6','#ec4899','#14b8a6','#f97316','#64748b','#84cc16','#ef4444'];

    document.querySelectorAll('canvas[data-donut]').forEach(function (canvas) {
      var src = document.getElementById(canvas.getAttribute('data-donut'));
      if (!src) return;
      var d; try { d = JSON.parse(src.textContent); } catch (e) { return; }
      if (!d.labels || !d.labels.length) return;

      var existing = Chart.getChart(canvas);
      if (existing) existing.destroy();

      var chart = new Chart(canvas, {
        type: 'doughnut',
        data: {
          labels: d.labels,
          datasets: [{
            data: d.values,
            backgroundColor: PALETTE.slice(0, d.labels.length),
            borderWidth: 2,
            borderColor: cssVar('--card-bg') || '#fff',
            hoverOffset: 6
          }]
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          cutout: '68%',
          animation: { duration: 500 },
          plugins: {
            legend: {
              position: 'bottom',
              labels: {
                font: { family: "'Inter', system-ui, sans-serif", size: 12 },
                color: cssVar('--muted') || '#5b6b7c',
                padding: 14,
                usePointStyle: true,
                pointStyleWidth: 10,
                boxHeight: 8
              }
            },
            tooltip: {
              backgroundColor: cssVar('--green-950') || '#10291f',
              padding: 10,
              cornerRadius: 8,
              callbacks: {
                label: function (c) {
                  var total = c.dataset.data.reduce(function (a, b) { return a + b; }, 0);
                  var pct = total > 0 ? Math.round(c.parsed / total * 100) : 0;
                  return '  ' + rp(c.parsed) + ' (' + pct + '%)';
                }
              }
            }
          }
        }
      });
      charts.push(chart);
    });
  }

  buildCharts();
  buildDonuts();

  /* ── Target omzet (widget dashboard) ── */
  (function initTargetWidget() {
    var widget = document.getElementById('target-widget');
    if (!widget) return;
    var KEY = 'untungin_target_' + (widget.getAttribute('data-biz') || '0');
    var input = document.getElementById('target-input');
    var bar = document.getElementById('target-bar');
    var pctEl = document.getElementById('target-pct');
    var labelEl = document.getElementById('target-label');
    var curIncome = parseFloat(widget.getAttribute('data-income') || '0');

    function formatRp(n) {
      if (!n) return 'Rp0';
      return 'Rp' + Math.round(n).toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    }
    function parseRp(s) {
      return parseFloat((s || '').toString().replace(/[^0-9]/g, '')) || 0;
    }

    function refresh(target) {
      if (!target || target <= 0) {
        if (bar) bar.style.width = '0%';
        if (pctEl) pctEl.textContent = '–';
        if (labelEl) labelEl.textContent = 'Belum diatur';
        return;
      }
      var pct = Math.min(100, Math.round(curIncome / target * 100));
      if (bar) {
        bar.style.width = pct + '%';
        bar.className = 'target-fill' + (pct >= 100 ? ' done' : pct >= 70 ? ' near' : '');
      }
      if (pctEl) pctEl.textContent = pct + '%';
      var remaining = target - curIncome;
      if (labelEl) {
        labelEl.textContent = pct >= 100
          ? '🎉 Target tercapai!'
          : 'Kurang ' + formatRp(remaining) + ' lagi';
      }
    }

    var saved = parseRp(localStorage.getItem(KEY));
    if (input) input.value = saved ? formatRp(saved) : '';
    refresh(saved);

    var saveBtn = document.getElementById('target-save');
    if (saveBtn) {
      saveBtn.addEventListener('click', function () {
        var v = parseRp(input ? input.value : 0);
        if (v > 0) {
          localStorage.setItem(KEY, v);
          refresh(v);
          if (window.showToast) showToast('Target omzet disimpan.', 'success');
        }
      });
    }
    if (input) {
      input.addEventListener('keydown', function (e) {
        if (e.key === 'Enter') { e.preventDefault(); if (saveBtn) saveBtn.click(); }
      });
      /* Format rupiah saat keluar */
      input.addEventListener('blur', function () {
        var v = parseRp(input.value);
        input.value = v ? formatRp(v) : '';
      });
    }
  })();

  /* Re-render saat dark mode toggle */
  var observer = new MutationObserver(function (muts) {
    muts.forEach(function (m) {
      if (m.attributeName === 'data-theme') {
        setTimeout(function () { buildCharts(); buildDonuts(); }, 50); /* Tunggu CSS transition */
      }
    });
  });
  observer.observe(document.documentElement, { attributes: true });

})();
