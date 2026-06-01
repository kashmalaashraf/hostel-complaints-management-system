<?php
// ============================================================
// New Complaints – Warden (Assign to Asst. Superintendent)
// ============================================================
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/layout.php';

if (session_status() === PHP_SESSION_NONE) session_start();
require_role('warden');

// Load pending complaints
$complaints = $pdo->query("
    SELECT c.*, cc.name AS cat_name, cc.icon AS cat_icon, h.name AS hostel_name,
           u.name AS student_name, u.room_number, u.email AS student_email
    FROM complaints c
    JOIN complaint_categories cc ON c.category_id = cc.category_id
    JOIN hostels h ON c.hostel_id = h.hostel_id
    JOIN users u ON c.user_id = u.user_id
    WHERE c.status = 'Pending'
    ORDER BY FIELD(c.priority,'Urgent','High','Medium','Low'), c.created_at ASC
")->fetchAll();

$asst_supers = $pdo->query("
    SELECT u.user_id, u.name, h.name AS hostel_name
    FROM users u
    LEFT JOIN hostels h ON u.hostel_id = h.hostel_id
    WHERE u.role = 'assistant_super'
    ORDER BY u.name
")->fetchAll();

$cnt = $pdo->query("SELECT COUNT(*) FROM complaints WHERE status='Resolved'")->fetchColumn();

$nav_items = [
  'Warden Panel' => [
    ['href' => BASE_URL.'/warden/dashboard.php',         'icon' => 'fas fa-gauge',             'label' => 'Dashboard'],
    ['href' => BASE_URL.'/warden/new_complaints.php',    'icon' => 'fas fa-inbox',              'label' => 'New Complaints', 'badge' => count($complaints)],
    ['href' => BASE_URL.'/warden/all_complaints.php',    'icon' => 'fas fa-list',               'label' => 'All Complaints'],
    ['href' => BASE_URL.'/warden/verify_complaints.php', 'icon' => 'fas fa-circle-check',       'label' => 'Verify Resolved', 'badge' => $cnt],
    ['href' => BASE_URL.'/warden/escalate.php',          'icon' => 'fas fa-triangle-exclamation','label' => 'Escalate'],
  ],
  'Other' => [
    ['href' => BASE_URL.'/logout.php', 'icon' => 'fas fa-sign-out-alt', 'label' => 'Logout'],
  ]
];

render_layout_start('New Complaints', $nav_items, 'Unassigned complaints awaiting assignment');
?>

<div class="section-header">
  <h2 class="section-title"><i class="fas fa-inbox" style="color:var(--warning);margin-right:8px"></i>New Complaints</h2>
  <span class="badge badge-warning"><?= count($complaints) ?> unassigned</span>
</div>

<?php if ($complaints): ?>
<div style="display:flex;flex-direction:column;gap:14px">
  <?php foreach ($complaints as $c): ?>
  <div class="card" style="border-left:3px solid <?= $c['priority'] === 'Urgent' ? 'var(--danger)' : ($c['priority'] === 'High' ? 'var(--warning)' : 'var(--border)') ?>">
    <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:16px;flex-wrap:wrap">
      <div style="flex:1">
        <div style="display:flex;align-items:center;gap:8px;margin-bottom:8px;flex-wrap:wrap">
          <span class="complaint-id-tag"><?= e($c['unique_complaint_id']) ?></span>
          <?= priority_badge($c['priority']) ?>
          <?= status_badge($c['status']) ?>
        </div>
        <h4 style="color:var(--text);margin-bottom:4px"><?= e($c['title']) ?></h4>
        <p style="font-size:0.82rem;color:var(--text-muted);margin-bottom:8px"><?= e(substr($c['description'], 0, 120)) ?>...</p>
        <div style="font-size:0.78rem;color:var(--text-dim);display:flex;gap:16px;flex-wrap:wrap">
          <span><i class="fas fa-user"></i> <?= e($c['student_name']) ?> (Room <?= e($c['room_number']) ?>)</span>
          <span><i class="fas fa-building"></i> <?= e($c['hostel_name']) ?></span>
          <span><i class="fas fa-tag"></i> <?= e($c['cat_name']) ?></span>
          <span><i class="fas fa-clock"></i> <?= time_ago($c['created_at']) ?></span>
        </div>
      </div>
      <button class="btn btn-primary" data-modal-open="assign-modal-<?= $c['complaint_id'] ?>">
        <i class="fas fa-user-plus"></i> Assign
      </button>
    </div>
  </div>

  <!-- Assign Modal -->
  <div class="modal-overlay" id="assign-modal-<?= $c['complaint_id'] ?>">
    <div class="modal">
      <div class="modal-header">
        <h3>Assign to Asst. Superintendent</h3>
        <button class="modal-close"><i class="fas fa-times"></i></button>
      </div>
      <p style="font-size:0.85rem;margin-bottom:16px">
        <strong><?= e($c['title']) ?></strong><br>
        <span class="complaint-id-tag"><?= e($c['unique_complaint_id']) ?></span>
      </p>
      <form method="POST" action="<?= BASE_URL ?>/actions/assign_complaint.php">
        <input type="hidden" name="complaint_id" value="<?= $c['complaint_id'] ?>">
        <input type="hidden" name="assigned_by" value="warden">
        <div class="form-group">
          <label class="form-label">Assistant Superintendent <span class="required">*</span></label>
          <select name="asst_id" class="form-select" required>
            <option value="">Select assistant superintendent</option>
            <?php foreach ($asst_supers as $as): ?>
              <option value="<?= $as['user_id'] ?>"><?= e($as['name']) ?> <?= $as['hostel_name'] ? "({$as['hostel_name']})" : '' ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Assignment Note</label>
          <textarea name="remarks" class="form-control" rows="2" placeholder="Any specific instructions..."></textarea>
        </div>
        <div style="display:flex;gap:10px;justify-content:flex-end">
          <button type="button" class="btn btn-outline modal-close">Cancel</button>
          <button type="submit" class="btn btn-primary"><i class="fas fa-check"></i> Assign</button>
        </div>
      </form>
    </div>
  </div>
  <?php endforeach; ?>
</div>
<?php else: ?>
<div class="empty-state">
  <i class="fas fa-inbox" style="color:var(--success)"></i>
  <h3>No New Complaints</h3>
  <p>All complaints have been assigned. Great job!</p>
  <a href="<?= BASE_URL ?>/warden/all_complaints.php" class="btn btn-outline mt-16">View All Complaints</a>
</div>
<?php endif; ?>

<?php render_layout_end(); ?>
