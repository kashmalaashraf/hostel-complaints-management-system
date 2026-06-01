<?php
// ============================================================
// Attendant My Tasks
// ============================================================
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/layout.php';

if (session_status() === PHP_SESSION_NONE) session_start();
require_role('attendant');

$uid = current_user_id();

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

$nav_items = [
  'Attendant' => [
    ['href' => BASE_URL.'/attendant/dashboard.php',    'icon' => 'fas fa-gauge',          'label' => 'Dashboard'],
    ['href' => BASE_URL.'/attendant/my_tasks.php',     'icon' => 'fas fa-list-check',     'label' => 'My Tasks', 'badge' => count($assigned)],
  ],
  'Other' => [
    ['href' => BASE_URL.'/logout.php',                 'icon' => 'fas fa-sign-out-alt',   'label' => 'Logout'],
  ]
];

render_layout_start('My Tasks', $nav_items, 'Manage your assigned complaints');
?>

<div class="card">
  <div class="card-header">
    <h3 class="card-title"><i class="fas fa-list-check" style="color:var(--primary-light);margin-right:8px"></i>My Active Tasks</h3>
    <span class="badge badge-warning"><?= count($assigned) ?> task(s)</span>
  </div>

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
