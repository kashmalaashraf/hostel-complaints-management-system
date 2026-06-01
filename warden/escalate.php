<?php
// ============================================================
// Escalated Complaints (Warden)
// ============================================================
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/layout.php';

if (session_status() === PHP_SESSION_NONE) session_start();
require_role('warden');

$msg = ''; $msg_type = '';
if (isset($_SESSION['toast'])) {
    $msg = $_SESSION['toast']['msg']; $msg_type = $_SESSION['toast']['type'];
    unset($_SESSION['toast']);
}

$escalated = $pdo->query("
    SELECT c.*, cc.name AS cat_name, cc.icon AS cat_icon, h.name AS hostel_name,
           u.name AS student_name, u.room_number,
           aa.name AS asst_name, at2.name AS attendant_name
    FROM complaints c
    JOIN complaint_categories cc ON c.category_id = cc.category_id
    JOIN hostels h ON c.hostel_id = h.hostel_id
    JOIN users u ON c.user_id = u.user_id
    LEFT JOIN users aa ON c.assigned_to_assistant = aa.user_id
    LEFT JOIN users at2 ON c.assigned_to_attendant = at2.user_id
    WHERE c.status = 'Escalated'
    ORDER BY c.escalation_level DESC, c.updated_at ASC
")->fetchAll();

// Candidates that can be escalated (In-Progress, not escalated)
$escalatable = $pdo->query("
    SELECT c.*, cc.name AS cat_name, h.name AS hostel_name, u.name AS student_name
    FROM complaints c
    JOIN complaint_categories cc ON c.category_id = cc.category_id
    JOIN hostels h ON c.hostel_id = h.hostel_id
    JOIN users u ON c.user_id = u.user_id
    WHERE c.status IN ('Assigned_Attendant','In-Progress','Assigned_AS')
      AND c.escalated_to_superintendent = 0
    ORDER BY c.updated_at ASC LIMIT 20
")->fetchAll();

$superintendents = $pdo->query("SELECT user_id, name FROM users WHERE role='superintendent'")->fetchAll();
$cnt = $pdo->query("SELECT COUNT(*) FROM complaints WHERE status='Resolved'")->fetchColumn();

$nav_items = [
  'Warden Panel' => [
    ['href' => BASE_URL.'/warden/dashboard.php',         'icon' => 'fas fa-gauge',             'label' => 'Dashboard'],

    ['href' => BASE_URL.'/warden/all_complaints.php',    'icon' => 'fas fa-list',               'label' => 'All Complaints'],
    ['href' => BASE_URL.'/warden/verify_complaints.php', 'icon' => 'fas fa-circle-check',       'label' => 'Verify Resolved', 'badge' => $cnt],
    ['href' => BASE_URL.'/warden/escalate.php',          'icon' => 'fas fa-triangle-exclamation','label' => 'Escalate', 'badge' => count($escalated)],
  ],
  'Other' => [
    ['href' => BASE_URL.'/logout.php', 'icon' => 'fas fa-sign-out-alt', 'label' => 'Logout'],
  ]
];

render_layout_start('Escalation Center', $nav_items, 'Manage escalated and escalatable complaints');
?>

<?php if ($msg): ?>
<div class="alert alert-<?= $msg_type ?>" data-auto-dismiss="4000"><i class="fas fa-check-circle"></i> <?= e($msg) ?></div>
<?php endif; ?>

<!-- Auto Escalation note -->
<div class="escalation-ribbon" style="margin-bottom:20px">
  <i class="fas fa-robot"></i>
  <strong>Auto-escalation is active:</strong> Complaints not resolved within 3 days are automatically escalated up the chain.
</div>

<!-- Escalated complaints -->
<div class="section-header">
  <h2 class="section-title">
    <i class="fas fa-triangle-exclamation" style="color:var(--danger);margin-right:8px"></i>Currently Escalated
  </h2>
  <span class="badge badge-danger"><?= count($escalated) ?></span>
</div>

<?php if ($escalated): ?>
<div class="table-wrapper" style="margin-bottom:32px">
  <table>
    <thead>
      <tr><th>ID</th><th>Title</th><th>Student</th><th>Hostel</th><th>Priority</th><th>Level</th><th>Last Updated</th><th>Action</th></tr>
    </thead>
    <tbody>
      <?php foreach ($escalated as $c): ?>
      <tr>
        <td><span class="complaint-id-tag"><?= e($c['unique_complaint_id']) ?></span></td>
        <td><strong><?= e($c['title']) ?></strong></td>
        <td><?= e($c['student_name']) ?> <small class="text-dim">· Rm <?= e($c['room_number']) ?></small></td>
        <td><?= e($c['hostel_name']) ?></td>
        <td><?= priority_badge($c['priority']) ?></td>
        <td><span class="badge badge-danger">Level <?= $c['escalation_level'] ?></span></td>
        <td style="font-size:0.78rem"><?= time_ago($c['updated_at']) ?></td>
        <td>
          <?php if (!$c['escalated_to_superintendent']): ?>
          <form method="POST" action="<?= BASE_URL ?>/actions/escalate_action.php">
            <input type="hidden" name="complaint_id" value="<?= $c['complaint_id'] ?>">
            <button type="submit" class="btn btn-danger btn-sm" data-confirm="Escalate to Superintendent?">
              <i class="fas fa-arrow-up"></i> To Super
            </button>
          </form>
          <?php else: ?>
            <span class="badge badge-danger">Sent to Superintendent</span>
          <?php endif; ?>
        </td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php else: ?>
<div class="empty-state" style="padding:30px">
  <i class="fas fa-triangle-exclamation" style="color:var(--success)"></i>
  <h3>No Escalated Complaints</h3>
  <p>All complaints are on track.</p>
</div>
<?php endif; ?>

<!-- Manual escalation -->
<?php if ($escalatable): ?>
<div class="section-header">
  <h2 class="section-title">
    <i class="fas fa-hand-point-up" style="color:var(--warning);margin-right:8px"></i>Manual Escalation
  </h2>
</div>
<div class="table-wrapper">
  <table>
    <thead>
      <tr><th>ID</th><th>Title</th><th>Hostel</th><th>Status</th><th>Submitted</th><th>Action</th></tr>
    </thead>
    <tbody>
      <?php foreach ($escalatable as $c): ?>
      <tr>
        <td><span class="complaint-id-tag"><?= e($c['unique_complaint_id']) ?></span></td>
        <td><strong><?= e($c['title']) ?></strong> <small class="text-dim">· <?= e($c['student_name']) ?></small></td>
        <td><?= e($c['hostel_name']) ?></td>
        <td><?= status_badge($c['status']) ?></td>
        <td><?= time_ago($c['created_at']) ?></td>
        <td>
          <form method="POST" action="<?= BASE_URL ?>/actions/escalate_action.php">
            <input type="hidden" name="complaint_id" value="<?= $c['complaint_id'] ?>">
            <button type="submit" class="btn btn-warning btn-sm" data-confirm="Escalate this complaint?">
              <i class="fas fa-triangle-exclamation"></i> Escalate
            </button>
          </form>
        </td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php endif; ?>

<?php render_layout_end(); ?>
