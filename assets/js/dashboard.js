/* ============================================================
   HCMS - Dashboard Charts JS (Chart.js)
   ============================================================ */

document.addEventListener('DOMContentLoaded', () => {

  Chart.defaults.color = '#94A3B8';
  Chart.defaults.borderColor = 'rgba(255,255,255,0.06)';

  // ── Status Doughnut Chart ─────────────────────────────────
  const statusCtx = document.getElementById('status-chart');
  if (statusCtx) {
    const labels  = JSON.parse(statusCtx.dataset.labels  || '[]');
    const values  = JSON.parse(statusCtx.dataset.values  || '[]');
    new Chart(statusCtx, {
      type: 'doughnut',
      data: {
        labels,
        datasets: [{
          data: values,
          backgroundColor: [
            'rgba(245,158,11,0.8)',
            'rgba(6,182,212,0.8)',
            'rgba(79,70,229,0.8)',
            'rgba(16,185,129,0.8)',
            'rgba(239,68,68,0.8)',
            'rgba(100,116,139,0.8)',
          ],
          borderColor: 'rgba(30,41,59,0.9)',
          borderWidth: 3,
          hoverOffset: 6,
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        cutout: '65%',
        plugins: {
          legend: {
            position: 'bottom',
            labels: { padding: 16, boxWidth: 12, font: { size: 11 } }
          },
          tooltip: {
            callbacks: {
              label: (ctx) => ` ${ctx.label}: ${ctx.parsed}`
            }
          }
        }
      }
    });
  }

  // ── Monthly Trend Bar Chart ───────────────────────────────
  const trendCtx = document.getElementById('trend-chart');
  if (trendCtx) {
    const labels  = JSON.parse(trendCtx.dataset.labels  || '[]');
    const values  = JSON.parse(trendCtx.dataset.values  || '[]');
    new Chart(trendCtx, {
      type: 'bar',
      data: {
        labels,
        datasets: [{
          label: 'Complaints',
          data: values,
          backgroundColor: 'rgba(79,70,229,0.6)',
          borderColor: 'rgba(99,102,241,1)',
          borderWidth: 1,
          borderRadius: 6,
          borderSkipped: false,
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: {
          y: {
            beginAtZero: true,
            ticks: { stepSize: 1, font: { size: 11 } },
            grid: { color: 'rgba(255,255,255,0.05)' }
          },
          x: {
            ticks: { font: { size: 11 } },
            grid: { display: false }
          }
        }
      }
    });
  }

  // ── Priority Breakdown ────────────────────────────────────
  const priorityCtx = document.getElementById('priority-chart');
  if (priorityCtx) {
    const labels  = JSON.parse(priorityCtx.dataset.labels  || '[]');
    const values  = JSON.parse(priorityCtx.dataset.values  || '[]');
    new Chart(priorityCtx, {
      type: 'polarArea',
      data: {
        labels,
        datasets: [{
          data: values,
          backgroundColor: [
            'rgba(6,182,212,0.6)',
            'rgba(16,185,129,0.6)',
            'rgba(245,158,11,0.6)',
            'rgba(239,68,68,0.6)',
          ],
          borderColor: 'rgba(30,41,59,0.9)',
          borderWidth: 2,
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
          legend: {
            position: 'bottom',
            labels: { padding: 12, boxWidth: 12, font: { size: 11 } }
          }
        },
        scales: {
          r: {
            ticks: { display: false },
            grid: { color: 'rgba(255,255,255,0.05)' }
          }
        }
      }
    });
  }

});
