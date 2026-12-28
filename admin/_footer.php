  </div><!-- /.page-content -->
</div><!-- /.main-wrap -->
</div><!-- /.shell -->

<!-- Mobile Bottom Quick-Action Bar (visible <= 768px) -->
<nav class="mobile-bottom-nav" aria-label="Quick Actions">
  <a href="index.php" class="<?= ($currentFile ?? '') === 'index' ? 'active' : '' ?>">
    <i class="fas fa-chart-line"></i>
    <span>Home</span>
  </a>
  <a href="billing.php" class="<?= ($currentFile ?? '') === 'billing' ? 'active' : '' ?>">
    <i class="fas fa-cash-register"></i>
    <span>POS</span>
  </a>
  <a href="bookings.php" class="<?= ($currentFile ?? '') === 'bookings' ? 'active' : '' ?>">
    <i class="fas fa-calendar-check"></i>
    <span>Bookings</span>
  </a>
  <a href="customers.php" class="<?= ($currentFile ?? '') === 'customers' ? 'active' : '' ?>">
    <i class="fas fa-user-group"></i>
    <span>Clients</span>
  </a>
  <button type="button" onclick="toggleSidebar()">
    <i class="fas fa-bars"></i>
    <span>Menu</span>
  </button>
</nav>

<!-- Toast container -->
<div id="toast-container"></div>

<!-- Modal overlay -->
<div class="modal-overlay" id="modal-overlay">
  <div class="modal" id="modal-body"></div>
</div>

<script>
// ═══════════════════════════════════════ SHARED HELPERS ════════════

function mkChart(id, type, labels, datasets, opts = {}) {
  const ctx = document.getElementById(id);
  if (!ctx) return;
  if (ctx._chart) ctx._chart.destroy();
  
  const isDark = document.documentElement.classList.contains('dark-mode');
  const textColor = isDark ? '#a0a0a0' : '#717171';
  const gridColor = isDark ? 'rgba(255,255,255,0.05)' : 'rgba(0,0,0,0.03)';

  ctx._chart = new Chart(ctx, {
    type,
    data: { labels, datasets },
    options: {
      responsive: true, maintainAspectRatio: false,
      plugins: {
        legend: { 
          labels: { 
            color: textColor, 
            font: { family: 'Inter', size: 11 }, 
            boxWidth: 10,
            padding: 15
          } 
        }
      },
      scales: type === 'doughnut' || type === 'pie' ? {} : {
        x: { 
          grid: { display: false }, 
          ticks: { color: textColor, font: { family: 'Inter', size: 11 } } 
        },
        y: { 
          grid: { color: gridColor }, 
          ticks: { color: textColor, font: { family: 'Inter', size: 11 } } 
        }
      },
      ...opts
    }
  });
  return ctx._chart;
}

// Badge helper
function badge(text, cls) {
  return `<span class="badge ${cls}">${text}</span>`;
}

function statusBadge(status) {
  const map = {
    confirmed: ['bg-green','confirmed'],
    ongoing:   ['bg-teal','ongoing'],
    completed: ['bg-green','completed'],
    cancelled: ['bg-red','cancelled'],
    pending:   ['bg-amber','pending'],
    waiting:   ['bg-amber','waiting'],
    no_show:   ['bg-red','no show'],
    present:   ['bg-green','present'],
    absent:    ['bg-red','absent'],
    late:      ['bg-amber','late'],
    active:    ['bg-green','active'],
    inactive:  ['bg-muted','inactive'],
    paid:      ['bg-green','paid'],
    partial:   ['bg-amber','partial'],
    unpaid:    ['bg-red','unpaid'],
    cash:      ['bg-green','cash'],
    upi:       ['bg-teal','upi'],
    card:      ['bg-blue','card'],
    split:     ['bg-amber','split'],
    credit:    ['bg-red','credit'],
    package:   ['bg-muted','package'],
    discount_card: ['bg-amber','disc card'],
    free:      ['bg-green','free'],
    occupied:  ['bg-red','occupied'],
    cleaning:  ['bg-amber','cleaning'],
    maintenance:['bg-muted','maintenance'],
  };
  const [cls, label] = map[status?.toLowerCase()] || ['bg-muted', status];
  return badge(label, cls);
}

// Confirm dialog
function confirmAction(msg, callback) {
  if (confirm(msg)) callback();
}

// Export shortcut
function exportReport(type, from, to) {
  const outlet = new URLSearchParams(window.location.search).get('outlet') || '';
  window.open(`${window.APP_BASE}api/reports/export.php?type=${type}&from=${from}&to=${to}&outlet_id=${outlet}`, '_blank');
}

function toggleFullScreen() {
  if (!document.fullscreenElement) {
    document.documentElement.requestFullscreen().catch(err => {
      console.log(`Error attempting to enable full-screen mode: ${err.message}`);
    });
  } else {
    if (document.exitFullscreen) {
      document.exitFullscreen();
    }
  }
}

document.addEventListener('fullscreenchange', () => {
  const icon = document.getElementById('fs-icon');
  if (icon) {
    icon.className = document.fullscreenElement ? 'fas fa-compress-alt' : 'fas fa-expand-alt';
  }
});

function toggleTheme() {
  const isDark = document.documentElement.classList.toggle('dark-mode');
  localStorage.setItem('theme', isDark ? 'dark' : 'light');
  updateThemeUI(isDark);
}

function updateThemeUI(isDark) {
  const icon = document.getElementById('theme-icon');
  const text = document.getElementById('theme-text');
  if (icon) icon.className = isDark ? 'fas fa-sun' : 'fas fa-moon';
  if (text) text.textContent = isDark ? 'Light Mode' : 'Dark Mode';
}

// Init theme
(function() {
  const saved = localStorage.getItem('theme');
  updateThemeUI(saved === 'dark');
})();
</script>
<link rel="stylesheet" href="<?= APP_BASE ?>kuku_ai/widget.css">
<script>window.KUKU_AI_CONFIG = { mode: 'admin', apiBase: '<?= APP_BASE ?>', brand: <?= json_encode($companyName ?? 'KUKU Saloon') ?> };</script>
<script src="<?= APP_BASE ?>kuku_ai/widget.js"></script>
</body>
</html>
