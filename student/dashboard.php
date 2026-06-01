<?php
// ============================================================
// Student Dashboard
// ============================================================
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/layout.php';

if (session_status() === PHP_SESSION_NONE) session_start();
require_role('student');
auto_escalate($pdo);

$uid = current_user_id();

// Stats
$stats = $pdo->prepare("
    SELECT
      COUNT(*) AS total,
      SUM(status = 'Pending') AS pending,
      SUM(status IN ('In-Progress','Assigned_AS','Assigned_Attendant')) AS inprogress,
      SUM(status IN ('Resolved','Verified')) AS resolved,
      SUM(status = 'Closed') AS closed,
      SUM(status = 'Reopened') AS reopened,
      SUM(status = 'Escalated') AS escalated
    FROM complaints WHERE user_id = ?
");
$stats->execute([$uid]); $s = $stats->fetch();

// Recent complaints
$recent = $pdo->prepare("
    SELECT c.*, cc.name AS cat_name, cc.icon AS cat_icon, h.name AS hostel_name
    FROM complaints c
    JOIN complaint_categories cc ON c.category_id = cc.category_id
    JOIN hostels h ON c.hostel_id = h.hostel_id
    WHERE c.user_id = ?
    ORDER BY c.created_at DESC LIMIT 5
");
$recent->execute([$uid]);
$recent_list = $recent->fetchAll();

// Pending verification count
$verif_count = $pdo->prepare("SELECT COUNT(*) FROM complaints WHERE user_id = ? AND status = 'Resolved'");
$verif_count->execute([$uid]);
$verif_cnt = $verif_count->fetchColumn();

$nav_items = [
  'Student Portal' => [
    ['href' => BASE_URL.'/student/dashboard.php',       'icon' => 'fas fa-gauge',       'label' => 'Dashboard'],
    ['href' => BASE_URL.'/student/submit_complaint.php','icon' => 'fas fa-file-pen',     'label' => 'Submit Complaint'],
    ['href' => BASE_URL.'/student/my_complaints.php',  'icon' => 'fas fa-list',         'label' => 'My Complaints', 'badge' => $s['pending']],
    ['href' => BASE_URL.'/student/verify_complaint.php','icon' => 'fas fa-circle-check','label' => 'Verify Resolved', 'badge' => $verif_cnt],
  ],
  'Other' => [
    ['href' => BASE_URL.'/track.php',                  'icon' => 'fas fa-search',       'label' => 'Track by ID'],
    ['href' => BASE_URL.'/logout.php',                 'icon' => 'fas fa-sign-out-alt', 'label' => 'Logout'],
  ]
];

render_layout_start('Dashboard', $nav_items, 'Welcome back, ' . $_SESSION['name']);
?>

<!-- Welcome banner -->
<div class="welcome-banner">
  <div class="welcome-text">
    <h2>Hello, <?= e($_SESSION['name']) ?> </h2>
    <p>You have <?= (int)$s['pending'] ?> pending complaint<?= $s['pending'] != 1 ? 's' : '' ?> awaiting attention.</p>
    <?php if ($verif_cnt > 0): ?>
      <a href="<?= BASE_URL ?>/student/verify_complaint.php" class="btn btn-sm" style="background:rgba(255,255,255,0.2);color:white;margin-top:12px;border:1px solid rgba(255,255,255,0.3)">
        <i class="fas fa-circle-check"></i> <?= $verif_cnt ?> complaint<?= $verif_cnt != 1 ? 's' : '' ?> need verification
      </a>
    <?php endif; ?>
  </div>
</div>

<!-- Stats -->
<div class="stats-grid stagger-children">
  <div class="stat-card" style="--stat-color:var(--primary-light)">
    <div class="stat-icon"><i class="fas fa-file-alt"></i></div>
    <div>
      <div class="stat-value"><?= (int)$s['total'] ?></div>
      <div class="stat-label">Total Submitted</div>
    </div>
  </div>
  <div class="stat-card" style="--stat-color:var(--warning)">
    <div class="stat-icon" style="background:rgba(245,158,11,0.15);color:var(--warning)"><i class="fas fa-clock"></i></div>
    <div>
      <div class="stat-value"><?= (int)$s['pending'] ?></div>
      <div class="stat-label">Pending</div>
    </div>
  </div>
  <div class="stat-card" style="--stat-color:var(--accent)">
    <div class="stat-icon" style="background:rgba(6,182,212,0.15);color:var(--accent)"><i class="fas fa-gear fa-spin"></i></div>
    <div>
      <div class="stat-value"><?= (int)$s['inprogress'] ?></div>
      <div class="stat-label">In Progress</div>
    </div>
  </div>
  <div class="stat-card" style="--stat-color:var(--success)">
    <div class="stat-icon" style="background:rgba(16,185,129,0.15);color:var(--success)"><i class="fas fa-check-circle"></i></div>
    <div>
      <div class="stat-value"><?= (int)$s['resolved'] ?></div>
      <div class="stat-label">Resolved</div>
    </div>
  </div>
</div>

<!-- Quick actions -->
<div class="quick-actions stagger-children">
  <a href="<?= BASE_URL ?>/student/submit_complaint.php" class="quick-action-card">
    <div class="quick-action-icon"><i class="fas fa-file-pen"></i></div>
    <div class="qa-label">New Complaint</div>
    <div class="qa-sub">Submit an issue</div>
  </a>
  <a href="<?= BASE_URL ?>/student/my_complaints.php" class="quick-action-card">
    <div class="quick-action-icon" style="background:rgba(6,182,212,0.15);color:var(--accent)"><i class="fas fa-list-check"></i></div>
    <div class="qa-label">My Complaints</div>
    <div class="qa-sub">View all <?= (int)$s['total'] ?></div>
  </a>
  <a href="<?= BASE_URL ?>/student/verify_complaint.php" class="quick-action-card">
    <div class="quick-action-icon" style="background:rgba(16,185,129,0.15);color:var(--success)"><i class="fas fa-circle-check"></i></div>
    <div class="qa-label">Verify Resolved</div>
    <div class="qa-sub"><?= $verif_cnt ?> awaiting</div>
  </a>
  <a href="<?= BASE_URL ?>/track.php" class="quick-action-card">
    <div class="quick-action-icon" style="background:rgba(245,158,11,0.15);color:var(--warning)"><i class="fas fa-search"></i></div>
    <div class="qa-label">Track by ID</div>
    <div class="qa-sub">Public tracker</div>
  </a>
</div>

<!-- Recent complaints + info sidebar -->
<div class="dashboard-grid">
  <div class="card">
    <div class="card-header">
      <h3 class="card-title"><i class="fas fa-clock-rotate-left" style="color:var(--primary-light);margin-right:8px"></i>Recent Complaints</h3>
      <a href="<?= BASE_URL ?>/student/my_complaints.php" class="btn btn-outline btn-sm">View All</a>
    </div>
    <?php if ($recent_list): ?>
    <div class="complaint-list">
      <?php foreach ($recent_list as $c): ?>
      <a href="<?= BASE_URL ?>/student/my_complaints.php?view=<?= $c['complaint_id'] ?>" class="complaint-item">
        <div class="complaint-item-icon"><i class="fas <?= e($c['cat_icon']) ?>"></i></div>
        <div class="complaint-item-info">
          <div class="complaint-item-title"><?= e($c['title']) ?></div>
          <div class="complaint-item-meta">
            <span class="complaint-id-tag"><?= e($c['unique_complaint_id']) ?></span>
            <span><?= time_ago($c['created_at']) ?></span>
          </div>
        </div>
        <div><?= status_badge($c['status']) ?></div>
      </a>
      <?php endforeach; ?>
    </div>
    <?php else: ?>
    <div class="empty-state">
      <i class="fas fa-inbox"></i>
      <h3>No complaints yet</h3>
      <p>Submit your first complaint using the button above</p>
    </div>
    <?php endif; ?>
  </div>

  <div style="display:flex;flex-direction:column;gap:20px">
    <!-- Priority breakdown -->
    <div class="card">
      <div class="card-header"><h4 class="card-title">Your Stats</h4></div>
      <div style="display:flex;flex-direction:column;gap:10px;font-size:0.875rem">
        <?php 
          $stat_rows = [
            ['Closed',   $s['closed'],   'secondary', 'fa-lock'],
            ['Escalated',$s['escalated'],'danger',    'fa-triangle-exclamation'],
            ['Reopened', $s['reopened'], 'danger',    'fa-rotate'],
          ];
          foreach ($stat_rows as [$label, $val, $bc, $ic]):
        ?>
        <div style="display:flex;align-items:center;gap:10px;padding:10px;background:rgba(255,255,255,0.02);border-radius:8px;border:1px solid var(--border)">
          <i class="fas <?= $ic ?> text-<?= $bc ?>"></i>
          <span class="text-muted"><?= $label ?></span>
          <span style="margin-left:auto;font-weight:700;color:var(--text)"><?= (int)$val ?></span>
        </div>
        <?php endforeach; ?>
      </div>
    </div>

    <!-- Quick tips -->
    <div class="card">
      <div class="card-header"><h4 class="card-title"><i class="fas fa-lightbulb" style="color:var(--warning);margin-right:8px"></i>Tips</h4></div>
      <div style="font-size:0.82rem;color:var(--text-muted);display:flex;flex-direction:column;gap:10px">
        <p>• Use <strong>High/Urgent</strong> priority only for genuine emergencies</p>
        <p>• Attach a photo to help workers identify the issue faster</p>
        <p>• After marking as resolved, verify within <strong>3 days</strong> or it auto-closes</p>
        <p>• You can <strong>reopen</strong> a complaint if the issue reoccurs</p>
      </div>
    </div>
  </div>
</div>

<?php render_layout_end(); ?>
