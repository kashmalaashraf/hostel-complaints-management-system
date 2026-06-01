<?php
// ============================================================
// Assistant Superintendent - Assign Complaints
// ============================================================
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/layout.php';

if (session_status() === PHP_SESSION_NONE) session_start();
require_role('assistant_super');

$uid       = current_user_id();
$hostel_id = $_SESSION['hostel_id'];

// Complaints assigned to me that need attendant assignment
$complaints = $pdo->prepare("
    SELECT c.*, cc.name AS cat_name, cc.icon AS cat_icon,
           u.name AS student_name, u.room_number,
           at2.name AS attendant_name, wc.name AS worker_cat_name
    FROM complaints c
    JOIN complaint_categories cc ON c.category_id = cc.category_id
    JOIN users u ON c.user_id = u.user_id
    LEFT JOIN users at2 ON c.assigned_to_attendant = at2.user_id
    LEFT JOIN worker_categories wc ON c.worker_category_id = wc.worker_cat_id
    WHERE c.assigned_to_assistant = ? AND c.status IN ('Assigned_AS')
    ORDER BY FIELD(c.priority,'Urgent','High','Medium','Low'), c.created_at ASC
");
$complaints->execute([$uid]);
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
  'Asst. Superintendent' => [
    ['href' => BASE_URL.'/assistant_super/dashboard.php',     'icon' => 'fas fa-gauge',      'label' => 'Dashboard'],
    ['href' => BASE_URL.'/assistant_super/assign_complaint.php','icon' => 'fas fa-user-plus','label' => 'Assign Complaints', 'badge' => count($comp_list)],
    ['href' => BASE_URL.'/assistant_super/resolve_complaint.php','icon' => 'fas fa-check-circle','label' => 'Resolve'],
  ],
  'Other' => [
    ['href' => BASE_URL.'/logout.php', 'icon' => 'fas fa-sign-out-alt', 'label' => 'Logout'],
  ]
];

render_layout_start('Assign Complaints', $nav_items, 'Assign tasks to attendants');
?>

<div class="card">
  <div class="card-header">
    <h3 class="card-title"><i class="fas fa-user-plus" style="color:var(--primary-light);margin-right:8px"></i>Needs Assignment</h3>
  </div>

  <?php if ($comp_list): ?>
  <div class="table-wrapper">
    <table>
      <thead>
        <tr>
          <th>ID</th><th>Title</th><th>Category</th><th>Priority</th>
          <th>Status</th><th>Actions</th>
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
          <td><?= status_badge($c['status']) ?></td>
          <td>
            <button class="btn btn-info btn-sm" data-modal-open="assign-modal-<?= $c['complaint_id'] ?>">
              <i class="fas fa-user-plus"></i> Assign
            </button>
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
        <h3>Assign Attendant</h3>
        <button class="modal-close" data-modal-close="assign-modal-<?= $c['complaint_id'] ?>"><i class="fas fa-times"></i></button>
      </div>
      <p style="font-size:0.85rem;margin-bottom:16px"><strong><?= e($c['title']) ?></strong></p>
      <form method="POST" action="<?= BASE_URL ?>/actions/assign_complaint.php">
        <input type="hidden" name="complaint_id" value="<?= $c['complaint_id'] ?>">
        <input type="hidden" name="assigned_by" value="assistant_super">
        <div class="form-group">
          <label class="form-label">Attendant <span class="required">*</span></label>
          <select name="attendant_id" class="form-select" required>
            <option value="">Select attendant</option>
            <?php foreach ($attendant_list as $att): ?>
              <option value="<?= $att['user_id'] ?>"><?= e($att['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Worker Category</label>
          <select name="worker_cat_id" class="form-select">
            <option value="">-- Select --</option>
            <?php foreach ($worker_cats as $wc): ?>
              <option value="<?= $wc['worker_cat_id'] ?>" <?= ($c['worker_category_id'] == $wc['worker_cat_id']) ? 'selected' : '' ?>>
                <?= e($wc['name']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label class="form-label">Remarks</label>
          <textarea name="remarks" class="form-control" rows="2" placeholder="Instructions for attendant..."></textarea>
        </div>
        <div style="display:flex;gap:10px;justify-content:flex-end">
          <button type="button" class="btn btn-outline modal-close" data-modal-close="assign-modal-<?= $c['complaint_id'] ?>">Cancel</button>
          <button type="submit" class="btn btn-primary"><i class="fas fa-user-plus"></i> Assign</button>
        </div>
      </form>
    </div>
  </div>
  <?php endforeach; ?>

  <?php else: ?>
  <div class="empty-state">
    <i class="fas fa-check-circle"></i>
    <h3>All caught up!</h3>
    <p>No complaints waiting for assignment.</p>
  </div>
  <?php endif; ?>
</div>

<?php render_layout_end(); ?>
