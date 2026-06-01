<?php
// ============================================================
// Superintendent - All Escalated Complaints
// ============================================================
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/layout.php';

if (session_status() === PHP_SESSION_NONE) session_start();
require_role('superintendent');
auto_escalate($pdo);

$uid       = current_user_id();
$hostel_id = $_SESSION['hostel_id'];

// All escalated complaints (including resolved, closed, etc. if needed, or just pending resolution)
$where = $hostel_id ? "AND c.hostel_id = $hostel_id" : '';
$escalated = $pdo->query("
    SELECT c.*, cc.name AS cat_name, cc.icon AS cat_icon, h.name AS hostel_name,
           u.name AS student_name, u.room_number, u.email AS student_email,
           aa.name AS asst_name, at2.name AS attendant_name
    FROM complaints c
    JOIN complaint_categories cc ON c.category_id = cc.category_id
    JOIN hostels h ON c.hostel_id = h.hostel_id
    JOIN users u ON c.user_id = u.user_id
    LEFT JOIN users aa ON c.assigned_to_assistant = aa.user_id
    LEFT JOIN users at2 ON c.assigned_to_attendant = at2.user_id
    WHERE c.escalated_to_superintendent = 1 $where
    ORDER BY FIELD(c.status, 'Escalated', 'Reopened', 'Pending', 'Assigned_AS', 'Assigned_Attendant', 'In-Progress', 'Resolved', 'Verified', 'Closed'), c.updated_at DESC
")->fetchAll();

$attendants = $pdo->query("SELECT user_id, name FROM users WHERE role='attendant'")->fetchAll();
$asst_supers = $pdo->query("SELECT user_id, name FROM users WHERE role='assistant_super'")->fetchAll();

$nav_items = [
  'Superintendent' => [
    ['href' => BASE_URL.'/superintendent/dashboard.php',      'icon' => 'fas fa-gauge',              'label' => 'Dashboard'],
    ['href' => BASE_URL.'/superintendent/handle_complaint.php','icon' => 'fas fa-clipboard-list',     'label' => 'All Escalated'],
  ],
  'Other' => [
    ['href' => BASE_URL.'/logout.php', 'icon' => 'fas fa-sign-out-alt', 'label' => 'Logout'],
  ]
];

render_layout_start('All Escalated', $nav_items, 'View all escalated complaints history');
?>

<div class="card">
  <div class="card-header">
    <h3 class="card-title"><i class="fas fa-list" style="color:var(--danger);margin-right:8px"></i>All Escalated Complaints</h3>
    <span class="badge badge-secondary">Total: <?= count($escalated) ?></span>
  </div>

  <?php if ($escalated): ?>
  <div class="table-wrapper">
    <table>
      <thead>
        <tr>
          <th>ID</th><th>Title</th><th>Student</th><th>Hostel</th><th>Status</th><th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($escalated as $c): ?>
        <tr>
          <td><span class="complaint-id-tag"><?= e($c['unique_complaint_id']) ?></span></td>
          <td>
            <strong><?= e($c['title']) ?></strong>
            <div style="font-size:0.78rem;color:var(--text-dim)"><?= priority_badge($c['priority']) ?> · Lvl <?= $c['escalation_level'] ?></div>
          </td>
          <td><?= e($c['student_name']) ?> <br><span class="text-dim">Rm <?= e($c['room_number']) ?></span></td>
          <td><?= e($c['hostel_name']) ?></td>
          <td><?= status_badge($c['status']) ?></td>
          <td>
            <div class="d-flex gap-8">
              <?php if (!in_array($c['status'], ['Closed','Verified','Resolved'])): ?>
              <button class="btn btn-success btn-sm" data-modal-open="resolve-modal-<?= $c['complaint_id'] ?>">
                <i class="fas fa-check"></i> Resolve
              </button>
              <button class="btn btn-info btn-sm" data-modal-open="reassign-modal-<?= $c['complaint_id'] ?>">
                <i class="fas fa-user-plus"></i> Reassign
              </button>
              <?php endif; ?>
            </div>
          </td>
        </tr>

        <!-- Resolve Modal -->
        <?php if (!in_array($c['status'], ['Closed','Verified','Resolved'])): ?>
        <div class="modal-overlay" id="resolve-modal-<?= $c['complaint_id'] ?>">
          <div class="modal">
            <div class="modal-header">
              <h3>Resolve Escalated Complaint</h3>
              <button class="modal-close"><i class="fas fa-times"></i></button>
            </div>
            <p class="fs-sm mb-12">Resolving: <strong><?= e($c['title']) ?></strong></p>
            <form method="POST" action="<?= BASE_URL ?>/actions/update_status.php">
              <input type="hidden" name="complaint_id" value="<?= $c['complaint_id'] ?>">
              <input type="hidden" name="status" value="Resolved">
              <input type="hidden" name="role" value="superintendent">
              <div class="form-group">
                <label class="form-label">Resolution Note <span class="required">*</span></label>
                <textarea name="remarks" class="form-control" rows="3" required
                          placeholder="Describe the final resolution..."></textarea>
              </div>
              <div style="display:flex;gap:10px;justify-content:flex-end">
                <button type="button" class="btn btn-outline modal-close">Cancel</button>
                <button type="submit" class="btn btn-success"><i class="fas fa-check"></i> Mark Resolved</button>
              </div>
            </form>
          </div>
        </div>

        <!-- Reassign Modal -->
        <div class="modal-overlay" id="reassign-modal-<?= $c['complaint_id'] ?>">
          <div class="modal">
            <div class="modal-header">
              <h3>Reassign Complaint</h3>
              <button class="modal-close"><i class="fas fa-times"></i></button>
            </div>
            <form method="POST" action="<?= BASE_URL ?>/actions/assign_complaint.php">
              <input type="hidden" name="complaint_id" value="<?= $c['complaint_id'] ?>">
              <input type="hidden" name="assigned_by" value="superintendent">
              <div class="form-group">
                <label class="form-label">Reassign to Asst. Super</label>
                <select name="asst_id" class="form-select">
                  <option value="">Select...</option>
                  <?php foreach ($asst_supers as $as): ?>
                    <option value="<?= $as['user_id'] ?>"><?= e($as['name']) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="form-group">
                <label class="form-label">Or Reassign to Attendant</label>
                <select name="attendant_id" class="form-select">
                  <option value="">Select...</option>
                  <?php foreach ($attendants as $att): ?>
                    <option value="<?= $att['user_id'] ?>"><?= e($att['name']) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="form-group">
                <label class="form-label">Note</label>
                <textarea name="remarks" class="form-control" rows="2" placeholder="Reassignment note..."></textarea>
              </div>
              <div style="display:flex;gap:10px;justify-content:flex-end">
                <button type="button" class="btn btn-outline modal-close">Cancel</button>
                <button type="submit" class="btn btn-primary"><i class="fas fa-user-plus"></i> Reassign</button>
              </div>
            </form>
          </div>
        </div>
        <?php endif; ?>

        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php else: ?>
  <div class="empty-state">
    <i class="fas fa-shield-halved" style="color:var(--success)"></i>
    <h3>No Escalated Complaints</h3>
    <p>There are no escalated complaints in the system.</p>
  </div>
  <?php endif; ?>
</div>

<?php render_layout_end(); ?>
