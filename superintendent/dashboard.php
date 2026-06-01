<?php
// ============================================================
// Superintendent Dashboard (Escalated Complaints Only)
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

$msg = ''; $msg_type = '';
if (isset($_SESSION['toast'])) { $msg = $_SESSION['toast']['msg']; $msg_type = $_SESSION['toast']['type']; unset($_SESSION['toast']); }

// Stats (only escalated)
$stats = $pdo->prepare("
    SELECT COUNT(*) as total,
           SUM(status='Escalated') as escalated,
           SUM(status='Resolved') as resolved,
           SUM(status='Closed') as closed
    FROM complaints WHERE escalated_to_superintendent = 1
");
$stats->execute(); $s = $stats->fetch();

// Escalated complaints for this superintendent's hostel (or all if no hostel)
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
    WHERE c.escalated_to_superintendent = 1 AND c.status NOT IN ('Closed','Verified','Resolved') $where
    ORDER BY FIELD(c.priority,'Urgent','High','Medium','Low'), c.updated_at ASC
")->fetchAll();

$attendants = $pdo->query("SELECT user_id, name FROM users WHERE role='attendant'")->fetchAll();
$asst_supers = $pdo->query("SELECT user_id, name FROM users WHERE role='assistant_super'")->fetchAll();

$nav_items = [
  'Superintendent' => [
    ['href' => BASE_URL.'/superintendent/dashboard.php',      'icon' => 'fas fa-gauge',              'label' => 'Dashboard', 'badge' => count($escalated)],
    ['href' => BASE_URL.'/superintendent/handle_complaint.php','icon' => 'fas fa-clipboard-list',     'label' => 'All Escalated'],
  ],
  'Other' => [
    ['href' => BASE_URL.'/logout.php', 'icon' => 'fas fa-sign-out-alt', 'label' => 'Logout'],
  ]
];

render_layout_start('Superintendent Dashboard', $nav_items, 'Only escalated complaints are shown here');
?>

<?php if ($msg): ?>
<div class="alert alert-<?= $msg_type ?>" data-auto-dismiss="4000"><i class="fas fa-check-circle"></i> <?= e($msg) ?></div>
<?php endif; ?>

<div class="welcome-banner" style="background:linear-gradient(135deg,#4c0519,#9f1239,var(--danger))">
  <div class="welcome-text">
    <h2>Superintendent View 🔺</h2>
    <p>You only see escalated complaints requiring senior-level intervention.</p>
  </div>
</div>

<div class="stats-grid stagger-children">
  <div class="stat-card" style="--stat-color:var(--danger)">
    <div class="stat-icon" style="background:rgba(239,68,68,0.15);color:var(--danger)"><i class="fas fa-triangle-exclamation"></i></div>
    <div><div class="stat-value"><?= (int)$s['total'] ?></div><div class="stat-label">Total Escalated</div></div>
  </div>
  <div class="stat-card" style="--stat-color:var(--warning)">
    <div class="stat-icon" style="background:rgba(245,158,11,0.15);color:var(--warning)"><i class="fas fa-fire"></i></div>
    <div><div class="stat-value"><?= (int)$s['escalated'] ?></div><div class="stat-label">Pending Resolution</div></div>
  </div>
  <div class="stat-card" style="--stat-color:var(--success)">
    <div class="stat-icon" style="background:rgba(16,185,129,0.15);color:var(--success)"><i class="fas fa-check"></i></div>
    <div><div class="stat-value"><?= (int)$s['resolved'] ?></div><div class="stat-label">Resolved</div></div>
  </div>
  <div class="stat-card" style="--stat-color:var(--text-dim)">
    <div class="stat-icon" style="background:rgba(100,116,139,0.15);color:var(--text-dim)"><i class="fas fa-lock"></i></div>
    <div><div class="stat-value"><?= (int)$s['closed'] ?></div><div class="stat-label">Closed</div></div>
  </div>
</div>

<div class="card">
  <div class="card-header">
    <h3 class="card-title"><i class="fas fa-fire" style="color:var(--danger);margin-right:8px"></i>Escalated Complaints</h3>
    <span class="badge badge-danger"><?= count($escalated) ?> requiring attention</span>
  </div>

  <?php if ($escalated): ?>
  <div style="display:flex;flex-direction:column;gap:14px">
    <?php foreach ($escalated as $c): ?>
    <div class="card" style="border-color:rgba(239,68,68,0.3);background:rgba(239,68,68,0.03);padding:18px;margin:0">
      <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:16px;flex-wrap:wrap">
        <div style="flex:1">
          <div style="display:flex;align-items:center;gap:8px;margin-bottom:8px;flex-wrap:wrap">
            <span class="complaint-id-tag"><?= e($c['unique_complaint_id']) ?></span>
            <?= priority_badge($c['priority']) ?>
            <span class="badge badge-danger">Escalation Level <?= $c['escalation_level'] ?></span>
          </div>
          <h4 style="color:var(--text);margin-bottom:4px"><?= e($c['title']) ?></h4>
          <p style="font-size:0.82rem;color:var(--text-muted);margin-bottom:10px"><?= e(substr($c['description'],0,150)) ?>...</p>
          <div style="font-size:0.78rem;color:var(--text-dim);display:flex;gap:14px;flex-wrap:wrap">
            <span><i class="fas fa-user"></i> <?= e($c['student_name']) ?> · Rm <?= e($c['room_number']) ?></span>
            <span><i class="fas fa-building"></i> <?= e($c['hostel_name']) ?></span>
            <span><i class="fas fa-tag"></i> <?= e($c['cat_name']) ?></span>
            <span><i class="fas fa-clock"></i> Escalated <?= time_ago($c['updated_at']) ?></span>
          </div>
        </div>
        <div style="display:flex;gap:8px;flex-wrap:wrap">
          <?php if (!in_array($c['status'], ['Closed','Verified','Resolved'])): ?>
          <button class="btn btn-success btn-sm" data-modal-open="resolve-modal-<?= $c['complaint_id'] ?>">
            <i class="fas fa-check"></i> Resolve
          </button>
          <button class="btn btn-info btn-sm" data-modal-open="reassign-modal-<?= $c['complaint_id'] ?>">
            <i class="fas fa-user-plus"></i> Reassign
          </button>
          <?php else: ?>
            <?= status_badge($c['status']) ?>
          <?php endif; ?>
        </div>
      </div>
    </div>

    <!-- Resolve Modal -->
    <div class="modal-overlay" id="resolve-modal-<?= $c['complaint_id'] ?>">
      <div class="modal">
        <div class="modal-header">
          <h3>Resolve Escalated Complaint</h3>
          <button class="modal-close" data-modal-close="resolve-modal-<?= $c['complaint_id'] ?>"><i class="fas fa-times"></i></button>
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
            <button type="button" class="btn btn-outline modal-close" data-modal-close="resolve-modal-<?= $c['complaint_id'] ?>">Cancel</button>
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
          <button class="modal-close" data-modal-close="reassign-modal-<?= $c['complaint_id'] ?>"><i class="fas fa-times"></i></button>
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
            <button type="button" class="btn btn-outline modal-close" data-modal-close="reassign-modal-<?= $c['complaint_id'] ?>">Cancel</button>
            <button type="submit" class="btn btn-primary"><i class="fas fa-user-plus"></i> Reassign</button>
          </div>
        </form>
      </div>
    </div>

    <?php endforeach; ?>
  </div>
  <?php else: ?>
  <div class="empty-state">
    <i class="fas fa-shield-halved" style="color:var(--success)"></i>
    <h3>No Escalated Complaints</h3>
    <p>All escalated complaints have been handled. Great work!</p>
  </div>
  <?php endif; ?>
</div>

<?php render_layout_end(); ?>
