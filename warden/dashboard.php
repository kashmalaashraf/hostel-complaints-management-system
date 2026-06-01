<?php
// ============================================================
// Hall Warden Dashboard
// ============================================================
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/layout.php';

if (session_status() === PHP_SESSION_NONE) session_start();
require_role('warden');
auto_escalate($pdo);

$uid = current_user_id();

// Summary stats (all hostels)
$stats = $pdo->query("
    SELECT
      COUNT(*) as total,
      SUM(status='Pending') as pending,
      SUM(status='Assigned_AS') as assigned_as,
      SUM(status='Assigned_Attendant') as assigned_att,
      SUM(status='In-Progress') as inprogress,
      SUM(status='Resolved') as resolved,
      SUM(status='Verified') as verified,
      SUM(status='Closed') as closed,
      SUM(status='Escalated') as escalated,
      SUM(status='Reopened') as reopened,
      SUM(priority='Urgent') as urgent_count,
      SUM(escalated_to_superintendent=1) as superintendent_esc
    FROM complaints
")->fetch();

// Monthly trend (last 6 months)
$trend = $pdo->query("
    SELECT DATE_FORMAT(created_at,'%b %Y') as month,
           COUNT(*) as cnt
    FROM complaints
    WHERE created_at >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
    GROUP BY DATE_FORMAT(created_at,'%Y-%m')
    ORDER BY MIN(created_at)
")->fetchAll();
$trend_labels = json_encode(array_column($trend, 'month'));
$trend_values = json_encode(array_column($trend, 'cnt'));

// Priority breakdown
$prio_rows = $pdo->query("
    SELECT priority, COUNT(*) as cnt FROM complaints GROUP BY priority ORDER BY FIELD(priority,'Urgent','High','Medium','Low')
")->fetchAll();
$prio_labels = json_encode(array_column($prio_rows, 'priority'));
$prio_values = json_encode(array_column($prio_rows, 'cnt'));

// Doughnut: status
$dough_labels = json_encode(['Pending','Assigned','In-Progress','Resolved','Closed','Escalated']);
$dough_values = json_encode([
    (int)$stats['pending'],
    (int)$stats['assigned_as'] + (int)$stats['assigned_att'],
    (int)$stats['inprogress'],
    (int)$stats['resolved'] + (int)$stats['verified'],
    (int)$stats['closed'],
    (int)$stats['escalated'],
]);

// Recent complaints (newest 8)
$recent = $pdo->query("
    SELECT c.*, cc.name AS cat_name, cc.icon AS cat_icon, h.name AS hostel_name,
           u.name AS student_name
    FROM complaints c
    JOIN complaint_categories cc ON c.category_id = cc.category_id
    JOIN hostels h ON c.hostel_id = h.hostel_id
    JOIN users u ON c.user_id = u.user_id
    ORDER BY c.created_at DESC LIMIT 8
")->fetchAll();

// Pending verification (resolved, not yet verified)
$pending_verif = $pdo->query("SELECT COUNT(*) FROM complaints WHERE status='Resolved'")->fetchColumn();

// Asst. Supers for assignment
$asst_supers = $pdo->query("SELECT user_id, name, hostel_id FROM users WHERE role='assistant_super'")->fetchAll();
$hostels_list = $pdo->query("SELECT * FROM hostels")->fetchAll();

$nav_items = [
  'Warden Panel' => [
    ['href' => BASE_URL.'/warden/dashboard.php',         'icon' => 'fas fa-gauge',             'label' => 'Dashboard'],

    ['href' => BASE_URL.'/warden/all_complaints.php',    'icon' => 'fas fa-list',               'label' => 'All Complaints'],
    ['href' => BASE_URL.'/warden/verify_complaints.php', 'icon' => 'fas fa-circle-check',       'label' => 'Verify Resolved', 'badge' => $pending_verif],
    ['href' => BASE_URL.'/warden/escalate.php',          'icon' => 'fas fa-triangle-exclamation','label' => 'Escalate', 'badge' => $stats['escalated']],
  ],
  'Other' => [
    ['href' => BASE_URL.'/logout.php', 'icon' => 'fas fa-sign-out-alt', 'label' => 'Logout'],
  ]
];

render_layout_start('Warden Dashboard', $nav_items, 'System-wide complaint overview');
?>

<div class="welcome-banner">
  <div class="welcome-text">
    <h2>Hall Warden Dashboard </h2>
    <p>
      <?= (int)$stats['pending'] ?> pending · 
      <?= (int)$stats['escalated'] ?> escalated · 
      <?= (int)$stats['urgent_count'] ?> urgent complaints system-wide
    </p>

  </div>
</div>

<!-- Stats Grid -->
<div class="stats-grid stagger-children" style="grid-template-columns:repeat(auto-fit,minmax(150px,1fr))">
  <div class="stat-card" style="--stat-color:var(--primary-light)">
    <div class="stat-icon"><i class="fas fa-file-alt"></i></div>
    <div><div class="stat-value"><?= (int)$stats['total'] ?></div><div class="stat-label">Total</div></div>
  </div>
  <div class="stat-card" style="--stat-color:var(--warning)">
    <div class="stat-icon" style="background:rgba(245,158,11,0.15);color:var(--warning)"><i class="fas fa-clock"></i></div>
    <div><div class="stat-value"><?= (int)$stats['pending'] ?></div><div class="stat-label">Pending</div></div>
  </div>
  <div class="stat-card" style="--stat-color:var(--accent)">
    <div class="stat-icon" style="background:rgba(6,182,212,0.15);color:var(--accent)"><i class="fas fa-gear"></i></div>
    <div><div class="stat-value"><?= (int)$stats['inprogress'] ?></div><div class="stat-label">In Progress</div></div>
  </div>
  <div class="stat-card" style="--stat-color:var(--success)">
    <div class="stat-icon" style="background:rgba(16,185,129,0.15);color:var(--success)"><i class="fas fa-check"></i></div>
    <div><div class="stat-value"><?= (int)$stats['resolved'] ?></div><div class="stat-label">Resolved</div></div>
  </div>
  <div class="stat-card" style="--stat-color:var(--danger)">
    <div class="stat-icon" style="background:rgba(239,68,68,0.15);color:var(--danger)"><i class="fas fa-triangle-exclamation"></i></div>
    <div><div class="stat-value"><?= (int)$stats['escalated'] ?></div><div class="stat-label">Escalated</div></div>
  </div>
  <div class="stat-card" style="--stat-color:#A78BFA">
    <div class="stat-icon" style="background:rgba(124,58,237,0.15);color:#A78BFA"><i class="fas fa-lock"></i></div>
    <div><div class="stat-value"><?= (int)$stats['closed'] ?></div><div class="stat-label">Closed</div></div>
  </div>
</div>

<!-- Charts + Recent -->
<div class="dashboard-grid">
  <div style="display:flex;flex-direction:column;gap:20px">

    <!-- Recent complaints -->
    <div class="card">
      <div class="card-header">
        <h3 class="card-title"><i class="fas fa-clock-rotate-left" style="color:var(--primary-light);margin-right:8px"></i>Recent Complaints</h3>
        <a href="<?= BASE_URL ?>/warden/all_complaints.php" class="btn btn-outline btn-sm">View All</a>
      </div>
      <div class="complaint-list">
        <?php foreach ($recent as $c): ?>
        <div class="complaint-item">
          <div class="complaint-item-icon"><i class="fas <?= e($c['cat_icon']) ?>"></i></div>
          <div class="complaint-item-info">
            <div class="complaint-item-title"><?= e($c['title']) ?></div>
            <div class="complaint-item-meta">
              <span class="complaint-id-tag"><?= e($c['unique_complaint_id']) ?></span>
              <span><?= e($c['hostel_name']) ?></span>
              <span><?= time_ago($c['created_at']) ?></span>
            </div>
          </div>
          <div style="display:flex;flex-direction:column;align-items:flex-end;gap:4px">
            <?= status_badge($c['status']) ?>
            <?= priority_badge($c['priority']) ?>
          </div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

  <div style="display:flex;flex-direction:column;gap:20px">

    <!-- Status Doughnut -->
    <div class="card">
      <div class="card-header"><h4 class="card-title">Status Breakdown</h4></div>
      <div class="chart-container" style="height:220px">
        <canvas id="status-chart"
                data-labels='<?= $dough_labels ?>'
                data-values='<?= $dough_values ?>'></canvas>
      </div>
    </div>

    <!-- Monthly trend -->
    <div class="card">
      <div class="card-header"><h4 class="card-title">Monthly Trend</h4></div>
      <div class="chart-container" style="height:160px">
        <canvas id="trend-chart"
                data-labels='<?= $trend_labels ?>'
                data-values='<?= $trend_values ?>'></canvas>
      </div>
    </div>

    <!-- Priority chart -->
    <div class="card">
      <div class="card-header"><h4 class="card-title">By Priority</h4></div>
      <div class="chart-container" style="height:180px">
        <canvas id="priority-chart"
                data-labels='<?= $prio_labels ?>'
                data-values='<?= $prio_values ?>'></canvas>
      </div>
    </div>
  </div>
</div>

<?php render_layout_end(); ?>
