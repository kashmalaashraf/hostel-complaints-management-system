/* ============================================================
   HCMS - Main JavaScript
   ============================================================ */

document.addEventListener('DOMContentLoaded', () => {

  // ── Sidebar toggle ───────────────────────────────────────
  const toggleBtn = document.getElementById('sidebar-toggle');
  const mainContent = document.querySelector('.main-content');
  const sidebar = document.querySelector('.sidebar');

  if (toggleBtn && mainContent && sidebar) {
    toggleBtn.addEventListener('click', () => {
      const collapsed = sidebar.classList.toggle('collapsed');
      mainContent.classList.toggle('sidebar-collapsed', collapsed);
      localStorage.setItem('sidebar-collapsed', collapsed);
    });

    // Restore state
    if (localStorage.getItem('sidebar-collapsed') === 'true') {
      sidebar.classList.add('collapsed');
      mainContent.classList.add('sidebar-collapsed');
    }
  }

  // ── Active nav item from URL ──────────────────────────────
  const currentPath = window.location.pathname;
  document.querySelectorAll('.nav-item[href]').forEach(item => {
    if (item.getAttribute('href') && currentPath.includes(item.getAttribute('href'))) {
      item.classList.add('active');
    }
  });

  // ── Auto-dismiss alerts ───────────────────────────────────
  document.querySelectorAll('.alert[data-auto-dismiss]').forEach(alert => {
    const timeout = parseInt(alert.dataset.autoDismiss) || 4000;
    setTimeout(() => {
      alert.style.opacity = '0';
      alert.style.transform = 'translateY(-8px)';
      alert.style.transition = 'all 0.4s ease';
      setTimeout(() => alert.remove(), 400);
    }, timeout);
  });

  // ── Modal helpers (Delegated) ─────────────────────────────
  document.addEventListener('click', (e) => {
    // 1. Modal Open
    const openBtn = e.target.closest('[data-modal-open]');
    if (openBtn) {
      const id = openBtn.dataset.modalOpen;
      const modal = document.getElementById(id);
      if (modal) modal.classList.add('active');
      return;
    }

    // 2. Modal Close (via button or overlay)
    const closeBtn = e.target.closest('[data-modal-close], .modal-close');
    const isOverlay = e.target.classList.contains('modal-overlay');

    if (closeBtn || isOverlay) {
      if (closeBtn) e.preventDefault();
      
      let overlay = isOverlay ? e.target : null;
      if (!overlay && closeBtn) {
        overlay = (closeBtn.dataset.modalClose ? document.getElementById(closeBtn.dataset.modalClose) : null) 
                  || closeBtn.closest('.modal-overlay');
      }
      
      if (overlay) overlay.classList.remove('active');
    }
  });

  // ── Confirm dangerous actions ─────────────────────────────
  document.querySelectorAll('[data-confirm]').forEach(el => {
    el.addEventListener('click', (e) => {
      const msg = el.dataset.confirm || 'Are you sure?';
      if (!confirm(msg)) e.preventDefault();
    });
  });

  // ── Table search filter ───────────────────────────────────
  const searchInput = document.getElementById('table-search');
  if (searchInput) {
    searchInput.addEventListener('input', () => {
      const q = searchInput.value.toLowerCase();
      document.querySelectorAll('tbody tr').forEach(row => {
        row.style.display = row.textContent.toLowerCase().includes(q) ? '' : 'none';
      });
    });
  }

  // ── Animate stat cards on load ────────────────────────────
  document.querySelectorAll('.stat-card, .quick-action-card').forEach((card, i) => {
    card.style.animationDelay = `${i * 0.07}s`;
    card.classList.add('animate-fade-in');
  });

  // ── Tooltip init ──────────────────────────────────────────
  document.querySelectorAll('[data-tooltip]').forEach(el => {
    el.setAttribute('title', el.dataset.tooltip);
  });

  // ── Sidebar collapse for mobile via hamburger ─────────────
  const hamburger = document.getElementById('hamburger-menu');
  if (hamburger && sidebar) {
    hamburger.addEventListener('click', () => {
      sidebar.style.transform = sidebar.style.transform === 'translateX(0px)' ? '' : 'translateX(0px)';
      sidebar.style.display = sidebar.style.display === 'flex' ? 'none' : 'flex';
    });
  }

});

// ── Global utility functions ──────────────────────────────────
function showToast(message, type = 'info') {
  const toast = document.createElement('div');
  toast.className = `alert alert-${type} animate-fade-in`;
  toast.style.cssText = `
    position: fixed; top: 80px; right: 24px;
    z-index: 9999; min-width: 280px; max-width: 380px;
    box-shadow: 0 8px 24px rgba(0,0,0,0.3);
  `;
  toast.innerHTML = `<i class="fas fa-${type === 'success' ? 'check-circle' : type === 'error' ? 'exclamation-circle' : 'info-circle'}"></i> ${message}`;
  document.body.appendChild(toast);
  setTimeout(() => {
    toast.style.opacity = '0';
    toast.style.transform = 'translateX(20px)';
    toast.style.transition = 'all 0.4s ease';
    setTimeout(() => toast.remove(), 400);
  }, 3500);
}
