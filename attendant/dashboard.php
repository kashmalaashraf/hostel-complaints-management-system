<?php
// ============================================================
// Attendant Dashboard
// ============================================================
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/layout.php';

if (session_status() === PHP_SESSION_NONE) session_start();
require_role('attendant');
auto_escalate($pdo);

$uid = current_user_id();

// Stats
$st = $pdo->prepare("
    SELECT
      COUNT(*) as total,
      SUM(status='Assigned_Attendant') as assigned,
      SUM(status='In-Progress') as inprogress,
      SUM(status='Resolved') as resolved
    FROM complaints WHERE assigned_to_attendant = ?
");
$st->execute([$uid]); $stats = $st->fetch();

// Active complaints assigned to me
$complaints = $pdo->prepare("
    SELECT c.*, cc.name AS cat_name, cc.icon AS cat_icon, h.name AS hostel_name,
           u.name AS student_name, u.room_number
    FROM complaints c
    JOIN complaint_categories cc ON c.category_id = cc.category_id
    JOIN hostels h ON c.hostel_id = h.hostel_id
    JOIN users u ON c.user_id = u.user_id
    WHERE c.assigned_to_attendant = ? AND c.status NOT IN ('Closed','Verified')
    ORDER BY FIELD(c.priority,'Urgent','High','Medium','Low'), c.created_at ASC
");
$complaints->execute([$uid]);
$assigned = $complaints->fetchAll();

// Pending (unassigned) complaints for this hostel
$hostel_id = $_SESSION['hostel_id'] ?? 0;
$unassigned = $pdo->prepare("
    SELECT c.*, cc.name AS cat_name, cc.icon AS cat_icon, h.name AS hostel_name,
           u.name AS student_name, u.room_number
    FROM complaints c
    JOIN complaint_categories cc ON c.category_id = cc.category_id
    JOIN hostels h ON c.hostel_id = h.hostel_id
    JOIN users u ON c.user_id = u.user_id
    WHERE c.hostel_id = ? AND c.status = 'Pending' AND c.assigned_to_attendant IS NULL
    ORDER BY FIELD(c.priority,'Urgent','High','Medium','Low'), c.created_at ASC
");
$unassigned->execute([$hostel_id]);
$pending_list = $unassigned->fetchAll();

$worker_cats_raw = $pdo->query("SELECT * FROM worker_categories ORDER BY name")->fetchAll();
$worker_cats = [];
$seen_wc = [];
foreach ($worker_cats_raw as $wc) {
    if (!isset($seen_wc[$wc['name']])) {
        $seen_wc[$wc['name']] = true;
        $worker_cats[] = $wc;
    }
}

$nav_items = [
  'Attendant' => [
    ['href' => BASE_URL.'/attendant/dashboard.php',    'icon' => 'fas fa-gauge',          'label' => 'Dashboard', 'badge' => $stats['assigned']],
    ['href' => BASE_URL.'/attendant/my_tasks.php','icon' => 'fas fa-list-check',     'label' => 'My Tasks'],
  ],
  'Other' => [
    ['href' => BASE_URL.'/logout.php',                 'icon' => 'fas fa-sign-out-alt',   'label' => 'Logout'],
  ]
];

render_layout_start('Attendant Dashboard', $nav_items, 'Manage your assigned complaints');
?>

<div class="welcome-banner">
  <div class="welcome-text">
    <h2>Hello, <?= e($_SESSION['name']) ?> </h2>
    <p>You have <?= (int)$stats['inprogress'] + (int)$stats['assigned'] ?> active task(s). 
       <?= (int)$stats['resolved'] ?> resolved today.</p>
  </div>
</div>

<div class="stats-grid stagger-children">
  <div class="stat-card" style="--stat-color:var(--accent)">
    <div class="stat-icon" style="background:rgba(6,182,212,0.15);color:var(--accent)"><i class="fas fa-inbox"></i></div>
    <div><div class="stat-value"><?= (int)$stats['assigned'] ?></div><div class="stat-label">Newly Assigned</div></div>
  </div>
  <div class="stat-card" style="--stat-color:var(--primary-light)">
    <div class="stat-icon"><i class="fas fa-gear fa-spin"></i></div>
    <div><div class="stat-value"><?= (int)$stats['inprogress'] ?></div><div class="stat-label">In Progress</div></div>
  </div>
  <div class="stat-card" style="--stat-color:var(--success)">
    <div class="stat-icon" style="background:rgba(16,185,129,0.15);color:var(--success)"><i class="fas fa-check-circle"></i></div>
    <div><div class="stat-value"><?= (int)$stats['resolved'] ?></div><div class="stat-label">Resolved</div></div>
  </div>
  <div class="stat-card" style="--stat-color:var(--text-dim)">
    <div class="stat-icon" style="background:rgba(100,116,139,0.15);color:var(--text-dim)"><i class="fas fa-file-alt"></i></div>
    <div><div class="stat-value"><?= (int)$stats['total'] ?></div><div class="stat-label">Total Assigned</div></div>
  </div>
</div>

<div class="card">
  <div class="card-header">
    <h3 class="card-title"><i class="fas fa-list-check" style="color:var(--primary-light);margin-right:8px"></i>My Active Tasks</h3>
    <span class="badge badge-warning"><?= count($assigned) ?> task(s)</span>
  </div>

  <?php if ($pending_list): ?>
  <div style="margin-bottom: 24px;">
    <h4 style="margin-bottom: 12px;display:flex;align-items:center;gap:8px;">
      <i class="fas fa-exclamation-circle" style="color:var(--danger)"></i> Available Tasks
    </h4>
    <div style="display:flex;flex-direction:column;gap:12px">
      <?php foreach ($pending_list as $pc): ?>
      <div class="card" style="border:1px solid var(--border-light);padding:18px;margin:0;background:rgba(239,68,68,0.03);">
        <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:12px;flex-wrap:wrap">
          <div>
            <div style="display:flex;align-items:center;gap:8px;margin-bottom:6px">
              <span class="complaint-id-tag"><?= e($pc['unique_complaint_id']) ?></span>
              <?= priority_badge($pc['priority']) ?>
              <?= status_badge($pc['status']) ?>
            </div>
            <h4 style="color:var(--text);margin-bottom:4px"><?= e($pc['title']) ?></h4>
            <p style="font-size:0.82rem;color:var(--text-muted)">
              <i class="fas fa-user" style="color:var(--text-dim)"></i> <?= e($pc['student_name']) ?> 
              · Room <?= e($pc['room_number']) ?> 
              · <?= e($pc['hostel_name']) ?>
              · Submitted <?= time_ago($pc['created_at']) ?>
            </p>
          </div>
          <div>
            <button class="btn btn-primary btn-sm" data-modal-open="claim-modal-<?= $pc['complaint_id'] ?>">
              <i class="fas fa-hand-paper"></i> Claim & Assign Worker
            </button>
          </div>
        </div>
      </div>
      
      <!-- Claim Modal -->
      <div class="modal-overlay" id="claim-modal-<?= $pc['complaint_id'] ?>">
        <div class="modal">
          <div class="modal-header">
            <h3>Claim Task</h3>
            <button class="modal-close" data-modal-close="claim-modal-<?= $pc['complaint_id'] ?>"><i class="fas fa-times"></i></button>
          </div>
          <p style="font-size:0.875rem;margin-bottom:16px">Claiming: <strong><?= e($pc['title']) ?></strong></p>
          <form method="POST" action="<?= BASE_URL ?>/actions/assign_complaint.php">
            <input type="hidden" name="complaint_id" value="<?= $pc['complaint_id'] ?>">
            <input type="hidden" name="assigned_by" value="attendant">
            <div class="form-group">
              <label class="form-label">Assign Worker Category <span class="required">*</span></label>
              <select name="worker_cat_id" class="form-select" required>
                <option value="">-- Select --</option>
                <?php foreach ($worker_cats as $wc): ?>
                  <option value="<?= $wc['worker_cat_id'] ?>"><?= e($wc['name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="form-group">
              <label class="form-label">Remarks</label>
              <textarea name="remarks" class="form-control" placeholder="Optional notes..." rows="2"></textarea>
            </div>
            <div style="display:flex;gap:10px;justify-content:flex-end">
              <button type="button" class="btn btn-outline" data-modal-close="claim-modal-<?= $pc['complaint_id'] ?>">Cancel</button>
              <button type="submit" class="btn btn-primary"><i class="fas fa-check"></i> Assign to Me</button>
            </div>
          </form>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
  <?php endif; ?>

  <?php if ($assigned): ?>
  <div style="display:flex;flex-direction:column;gap:12px">
    <?php foreach ($assigned as $c): ?>
    <?php if ($c['escalation_level'] > 0): ?>
      <div class="escalation-ribbon"><i class="fas fa-triangle-exclamation"></i> Escalated (Level <?= $c['escalation_level'] ?>)</div>
    <?php endif; ?>
    <div class="card" style="border:1px solid var(--border);padding:18px;margin:0">
      <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:12px;flex-wrap:wrap">
        <div>
          <div style="display:flex;align-items:center;gap:8px;margin-bottom:6px">
            <span class="complaint-id-tag"><?= e($c['unique_complaint_id']) ?></span>
            <?= priority_badge($c['priority']) ?>
            <?= status_badge($c['status']) ?>
          </div>
          <h4 style="color:var(--text);margin-bottom:4px"><?= e($c['title']) ?></h4>
          <p style="font-size:0.82rem;color:var(--text-muted)">
            <i class="fas fa-user" style="color:var(--text-dim)"></i> <?= e($c['student_name']) ?> 
            · Room <?= e($c['room_number']) ?> 
            · <?= e($c['hostel_name']) ?>
            · Submitted <?= time_ago($c['created_at']) ?>
          </p>
        </div>
        <div style="display:flex;gap:8px">
          <?php if ($c['status'] === 'Assigned_Attendant'): ?>
          <form method="POST" action="<?= BASE_URL ?>/actions/update_status.php">
            <input type="hidden" name="complaint_id" value="<?= $c['complaint_id'] ?>">
            <input type="hidden" name="status" value="In-Progress">
            <button type="submit" class="btn btn-info btn-sm"><i class="fas fa-play"></i> Start</button>
          </form>
          <?php endif; ?>
          <?php if (in_array($c['status'], ['Assigned_Attendant','In-Progress'])): ?>
          <button class="btn btn-success btn-sm" data-modal-open="resolve-modal-<?= $c['complaint_id'] ?>">
            <i class="fas fa-check"></i> Resolve
          </button>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <!-- Resolve Modal -->
    <div class="modal-overlay" id="resolve-modal-<?= $c['complaint_id'] ?>">
      <div class="modal">
        <div class="modal-header">
          <h3>Resolve Complaint</h3>
          <button class="modal-close" data-modal-close="resolve-modal-<?= $c['complaint_id'] ?>"><i class="fas fa-times"></i></button>
        </div>
        <p style="font-size:0.875rem;margin-bottom:16px">Mark <strong><?= e($c['title']) ?></strong> as resolved?</p>
        <form method="POST" action="<?= BASE_URL ?>/actions/update_status.php">
          <input type="hidden" name="complaint_id" value="<?= $c['complaint_id'] ?>">
          <input type="hidden" name="status" value="Resolved">
          <div class="form-group">
            <label class="form-label">Resolution Note</label>
            <textarea name="remarks" class="form-control" placeholder="Describe what was done..." rows="3"></textarea>
          </div>
          <div style="display:flex;gap:10px;justify-content:flex-end">
            <button type="button" class="btn btn-outline" data-modal-close="resolve-modal-<?= $c['complaint_id'] ?>">Cancel</button>
            <button type="submit" class="btn btn-success"><i class="fas fa-check"></i> Confirm Resolved</button>
          </div>
        </form>
      </div>
    </div>

    <?php endforeach; ?>
  </div>
  <?php else: ?>
  <div class="empty-state">
    <i class="fas fa-clipboard-check"></i>
    <h3>All caught up!</h3>
    <p>No active tasks assigned to you right now.</p>
  </div>
  <?php endif; ?>
</div>

<?php render_layout_end(); ?>
