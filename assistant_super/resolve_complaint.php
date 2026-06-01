<?php
// ============================================================
// Assistant Superintendent - Resolve Complaints
// ============================================================
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/layout.php';

if (session_status() === PHP_SESSION_NONE) session_start();
require_role('assistant_super');

$uid       = current_user_id();
$hostel_id = $_SESSION['hostel_id'];

// Complaints assigned to me that can be resolved
$complaints = $pdo->prepare("
    SELECT c.*, cc.name AS cat_name, cc.icon AS cat_icon,
           u.name AS student_name, u.room_number,
           at2.name AS attendant_name
    FROM complaints c
    JOIN complaint_categories cc ON c.category_id = cc.category_id
    JOIN users u ON c.user_id = u.user_id
    LEFT JOIN users at2 ON c.assigned_to_attendant = at2.user_id
    WHERE c.assigned_to_assistant = ? AND c.status IN ('Assigned_AS', 'Assigned_Attendant', 'In-Progress')
    ORDER BY FIELD(c.priority,'Urgent','High','Medium','Low'), c.created_at ASC
");
$complaints->execute([$uid]);
$comp_list = $complaints->fetchAll();

$nav_items = [
  'Asst. Superintendent' => [
    ['href' => BASE_URL.'/assistant_super/dashboard.php',     'icon' => 'fas fa-gauge',      'label' => 'Dashboard'],
    ['href' => BASE_URL.'/assistant_super/assign_complaint.php','icon' => 'fas fa-user-plus','label' => 'Assign Complaints'],
    ['href' => BASE_URL.'/assistant_super/resolve_complaint.php','icon' => 'fas fa-check-circle','label' => 'Resolve', 'badge' => count($comp_list)],
  ],
  'Other' => [
    ['href' => BASE_URL.'/logout.php', 'icon' => 'fas fa-sign-out-alt', 'label' => 'Logout'],
  ]
];

render_layout_start('Resolve Complaints', $nav_items, 'Mark complaints as resolved');
?>

<div class="card">
  <div class="card-header">
    <h3 class="card-title"><i class="fas fa-check-circle" style="color:var(--success);margin-right:8px"></i>Ready to Resolve</h3>
  </div>

  <?php if ($comp_list): ?>
  <div class="table-wrapper">
    <table>
      <thead>
        <tr>
          <th>ID</th><th>Title</th><th>Category</th><th>Priority</th>
          <th>Status</th><th>Attendant</th><th>Actions</th>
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
          <td><?= $c['attendant_name'] ? e($c['attendant_name']) : '<span class="text-dim">Not assigned</span>' ?></td>
          <td>
            <button class="btn btn-success btn-sm" data-modal-open="resolve-modal-<?= $c['complaint_id'] ?>">
              <i class="fas fa-check"></i> Resolve
            </button>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <!-- Resolve Modals -->
  <?php foreach ($comp_list as $c): ?>
  <div class="modal-overlay" id="resolve-modal-<?= $c['complaint_id'] ?>">
    <div class="modal">
      <div class="modal-header">
        <h3>Resolve Complaint</h3>
        <button class="modal-close" data-modal-close="resolve-modal-<?= $c['complaint_id'] ?>"><i class="fas fa-times"></i></button>
      </div>
      <form method="POST" action="<?= BASE_URL ?>/actions/update_status.php">
        <input type="hidden" name="complaint_id" value="<?= $c['complaint_id'] ?>">
        <input type="hidden" name="status" value="Resolved">
        <input type="hidden" name="role" value="assistant_super">
        <div class="form-group">
          <label class="form-label">Resolution Note</label>
          <textarea name="remarks" class="form-control" rows="3" placeholder="What was done to resolve this?"></textarea>
        </div>
        <div style="display:flex;gap:10px;justify-content:flex-end">
          <button type="button" class="btn btn-outline modal-close" data-modal-close="resolve-modal-<?= $c['complaint_id'] ?>">Cancel</button>
          <button type="submit" class="btn btn-success"><i class="fas fa-check"></i> Mark Resolved</button>
        </div>
      </form>
    </div>
  </div>
  <?php endforeach; ?>

  <?php else: ?>
  <div class="empty-state">
    <i class="fas fa-clipboard-check"></i>
    <h3>No active complaints</h3>
    <p>There are no complaints to resolve.</p>
  </div>
  <?php endif; ?>
</div>

<?php render_layout_end(); ?>
