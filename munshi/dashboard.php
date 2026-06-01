<?php
// ============================================================
// Munshi Dashboard
// ============================================================
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/layout.php';

if (session_status() === PHP_SESSION_NONE) session_start();
require_role('munshi');
auto_escalate($pdo);

$uid       = current_user_id();
$hostel_id = $_SESSION['hostel_id'];

// Stats for Munshi (View all for their hostel)
$st = $pdo->prepare("
    SELECT
      COUNT(*) as total,
      SUM(status='Assigned_Attendant') as with_attendant,
      SUM(status='In-Progress') as inprogress,
      SUM(status='Resolved') as resolved,
      SUM(status='Escalated') as escalated
    FROM complaints WHERE hostel_id = ?
");
$st->execute([$hostel_id]); $stats = $st->fetch();

// Complaints for their hostel
$complaints = $pdo->prepare("
    SELECT c.*, cc.name AS cat_name, cc.icon AS cat_icon,
           u.name AS student_name, u.room_number,
           at2.name AS attendant_name, wc.name AS worker_cat_name
    FROM complaints c
    JOIN complaint_categories cc ON c.category_id = cc.category_id
    JOIN users u ON c.user_id = u.user_id
    LEFT JOIN users at2 ON c.assigned_to_attendant = at2.user_id
    LEFT JOIN worker_categories wc ON c.worker_category_id = wc.worker_cat_id
    WHERE c.hostel_id = ? AND c.status NOT IN ('Closed','Verified')
    ORDER BY FIELD(c.priority,'Urgent','High','Medium','Low'), c.created_at ASC
");
$complaints->execute([$hostel_id]);
$comp_list = $complaints->fetchAll();

// Load attendants for this hostel
$attendants = $pdo->prepare("SELECT user_id, name FROM users WHERE role = 'attendant' AND hostel_id = ?");
$attendants->execute([$hostel_id]);
$attendant_list = $attendants->fetchAll();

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
  'Munshi Panel' => [
    ['href' => BASE_URL.'/munshi/dashboard.php',     'icon' => 'fas fa-gauge',      'label' => 'Dashboard'],
    ['href' => BASE_URL.'/munshi/my_tasks.php',      'icon' => 'fas fa-list-check', 'label' => 'My Tasks'],
  ],
  'Other' => [
    ['href' => BASE_URL.'/logout.php', 'icon' => 'fas fa-sign-out-alt', 'label' => 'Logout'],
  ]
];

render_layout_start('Munshi Dashboard', $nav_items, 'Manage personnel assignments');
?>

<div class="welcome-banner">
  <div class="welcome-text">
    <h2>Hello, <?= e($_SESSION['name']) ?> </h2>
    <p>Munshi Panel: Oversee all complaints in your hostel and assign personnel.</p>
  </div>
</div>

<div class="stats-grid stagger-children">
  <div class="stat-card" style="--stat-color:var(--text-dim)">
    <div class="stat-icon" style="background:rgba(100,116,139,0.15);color:var(--text-dim)"><i class="fas fa-list-check"></i></div>
    <div><div class="stat-value"><?= (int)$stats['total'] ?></div><div class="stat-label">Total Active</div></div>
  </div>
  <div class="stat-card" style="--stat-color:var(--accent)">
    <div class="stat-icon" style="background:rgba(6,182,212,0.15);color:var(--accent)"><i class="fas fa-person-digging"></i></div>
    <div><div class="stat-value"><?= (int)$stats['with_attendant'] ?></div><div class="stat-label">With Personnel</div></div>
  </div>
  <div class="stat-card" style="--stat-color:var(--primary-light)">
    <div class="stat-icon"><i class="fas fa-gear fa-spin"></i></div>
    <div><div class="stat-value"><?= (int)$stats['inprogress'] ?></div><div class="stat-label">In Progress</div></div>
  </div>
  <div class="stat-card" style="--stat-color:var(--danger)">
    <div class="stat-icon" style="background:rgba(239,68,68,0.15);color:var(--danger)"><i class="fas fa-triangle-exclamation"></i></div>
    <div><div class="stat-value"><?= (int)$stats['escalated'] ?></div><div class="stat-label">Escalated</div></div>
  </div>
</div>

<div class="card">
  <div class="card-header">
    <h3 class="card-title"><i class="fas fa-clipboard-list" style="color:var(--primary-light);margin-right:8px"></i>All Hostel Complaints</h3>
  </div>

  <?php if ($comp_list): ?>
  <div class="table-wrapper">
    <table>
      <thead>
        <tr>
          <th>ID</th><th>Title</th><th>Category</th><th>Priority</th>
          <th>Status</th><th>Personnel Assigned</th><th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($comp_list as $c): ?>
        <tr>
          <td><span class="complaint-id-tag"><?= e($c['unique_complaint_id']) ?></span></td>
          <td>
            <strong><?= e($c['title']) ?></strong>
            <div style="font-size:0.78rem;color:var(--text-dim)"><?= e($c['student_name']) ?> · Room <?= e($c['room_number']) ?></div>
          </td>
          <td><i class="fas <?= e($c['cat_icon']) ?>"></i> <?= e($c['cat_name']) ?></td>
          <td><?= priority_badge($c['priority']) ?></td>
          <td><?= status_badge($c['status']) ?>
            <?php if ($c['reopen_count'] > 0): ?>
              <div style="font-size:0.7rem; color:var(--danger);">Reopened <?= $c['reopen_count'] ?>x</div>
            <?php endif; ?>
          </td>
          <td><?= $c['attendant_name'] ? e($c['attendant_name']) : '<span class="text-dim">Not assigned</span>' ?></td>
          <td>
            <div class="d-flex gap-8">
              <?php if (in_array($c['status'], ['Pending','Assigned_AS','Assigned_Attendant','In-Progress'])): ?>
              <button class="btn btn-info btn-sm" data-modal-open="assign-modal-<?= $c['complaint_id'] ?>">
                <i class="fas fa-hand-paper"></i> Assign
              </button>
              <?php endif; ?>
              <?php if (in_array($c['status'], ['Assigned_Attendant','In-Progress'])): ?>
              <button class="btn btn-success btn-sm" data-modal-open="resolve-modal-<?= $c['complaint_id'] ?>">
                <i class="fas fa-check"></i> Resolve
              </button>
              <?php endif; ?>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <!-- Assign Modals -->
  <?php foreach ($comp_list as $c): ?>
  <div class="modal-overlay" id="assign-modal-<?= $c['complaint_id'] ?>">
    <div class="modal">
      <div class="modal-header">
        <h3>Assign Personnel</h3>
        <button class="modal-close" data-modal-close="assign-modal-<?= $c['complaint_id'] ?>"><i class="fas fa-times"></i></button>
      </div>
      <p style="font-size:0.85rem;margin-bottom:16px">Assign personnel for: <strong><?= e($c['title']) ?></strong></p>
      <form method="POST" action="<?= BASE_URL ?>/actions/assign_complaint.php">
        <input type="hidden" name="complaint_id" value="<?= $c['complaint_id'] ?>">
        <input type="hidden" name="assigned_by" value="munshi">
        <div class="form-group">
          <label class="form-label">Worker Category <span class="required">*</span></label>
          <select name="worker_cat_id" class="form-select" required>
            <option value="">-- Select --</option>
            <?php foreach ($worker_cats as $wc): ?>
              <option value="<?= $wc['worker_cat_id'] ?>" <?= ($c['worker_category_id'] == $wc['worker_cat_id']) ? 'selected' : '' ?>>
                <?= e($wc['name']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Remarks for Personnel</label>
          <textarea name="remarks" class="form-control" rows="2" placeholder="Instructions..."></textarea>
        </div>
        <div style="display:flex;gap:10px;justify-content:flex-end">
          <button type="button" class="btn btn-outline" data-modal-close="assign-modal-<?= $c['complaint_id'] ?>">Cancel</button>
          <button type="submit" class="btn btn-primary"><i class="fas fa-user-plus"></i> Assign</button>
        </div>
      </form>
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

  <?php else: ?>
  <div class="empty-state">
    <i class="fas fa-clipboard-check"></i>
    <h3>No Active Complaints</h3>
    <p>Complaints for your hostel will appear here.</p>
  </div>
  <?php endif; ?>
</div>

<?php render_layout_end(); ?>
