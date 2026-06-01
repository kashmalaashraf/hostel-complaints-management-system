<?php
// ============================================================
// Verify/Reopen Resolved Complaint (Student)
// ============================================================
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/layout.php';

if (session_status() === PHP_SESSION_NONE) session_start();
require_role('student');

$uid = current_user_id();
$msg = ''; $msg_type = '';

// Handle POST action
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $cid    = (int)($_POST['complaint_id'] ?? 0);
    $action = $_POST['action'] ?? '';

    // Verify ownership + status = Resolved
    $check = $pdo->prepare("SELECT * FROM complaints WHERE complaint_id = ? AND user_id = ? AND status = 'Resolved'");
    $check->execute([$cid, $uid]);
    $c = $check->fetch();

    if ($c) {
        if ($action === 'confirm') {
            update_complaint_status($pdo, $cid, 'Closed', $uid, 'Student confirmed the issue is resolved.');
            $msg = 'Complaint marked as Closed. Thank you for your feedback!';
            $msg_type = 'success';
        } elseif ($action === 'reopen') {
            $remarks = trim($_POST['remarks'] ?? 'Issue not fully resolved, student reopened.');
            update_complaint_status($pdo, $cid, 'Reopened', $uid, $remarks);
            
            // Increment reopen_count
            $new_count = ($c['reopen_count'] ?? 0) + 1;
            $pdo->prepare("UPDATE complaints SET reopen_count = ? WHERE complaint_id = ?")->execute([$new_count, $cid]);
            
            if ($new_count == 1) {
                // First reopen: Assign to Assistant Superintendent
                $as_stmt = $pdo->prepare("SELECT user_id FROM users WHERE role = 'assistant_super' AND hostel_id = ? LIMIT 1");
                $as_stmt->execute([$c['hostel_id']]);
                $as = $as_stmt->fetch();
                
                if ($as) {
                    $pdo->prepare("UPDATE complaints SET assigned_to_assistant = ? WHERE complaint_id = ?")->execute([$as['user_id'], $cid]);
                    update_complaint_status($pdo, $cid, 'Assigned_AS', $uid, 'Auto assigned to Assistant Superintendent after reopen.');
                } else {
                    update_complaint_status($pdo, $cid, 'In-Progress', $uid, 'Auto set to In-Progress after reopen.');
                }
            } elseif ($new_count >= 2) {
                // Second reopen: Escalate to Superintendent
                $pdo->prepare("UPDATE complaints SET escalated_to_superintendent = 1, escalation_level = 3 WHERE complaint_id = ?")->execute([$cid]);
                update_complaint_status($pdo, $cid, 'Escalated', $uid, 'Auto escalated to Superintendent after multiple reopens.');
            }

            $msg = 'Complaint has been reopened and appropriately routed.';
            $msg_type = 'warning';
        }
    }
}

// Show specific complaint if cid is in URL
$focus_id = (int)($_GET['cid'] ?? 0);
$focus = null;
if ($focus_id) {
    $fs = $pdo->prepare("SELECT c.*, cc.name AS cat_name FROM complaints c JOIN complaint_categories cc ON c.category_id = cc.category_id WHERE c.complaint_id = ? AND c.user_id = ? AND c.status = 'Resolved'");
    $fs->execute([$focus_id, $uid]);
    $focus = $fs->fetch();
}

// All resolved awaiting verification
$resolved = $pdo->prepare("
    SELECT c.*, cc.name AS cat_name, cc.icon AS cat_icon
    FROM complaints c
    JOIN complaint_categories cc ON c.category_id = cc.category_id
    WHERE c.user_id = ? AND c.status = 'Resolved'
    ORDER BY c.updated_at DESC
");
$resolved->execute([$uid]);
$resolved_list = $resolved->fetchAll();

$vc = count($resolved_list);

$nav_items = [
  'Student Portal' => [
    ['href' => BASE_URL.'/student/dashboard.php',        'icon' => 'fas fa-gauge',        'label' => 'Dashboard'],
    ['href' => BASE_URL.'/student/submit_complaint.php', 'icon' => 'fas fa-file-pen',      'label' => 'Submit Complaint'],
    ['href' => BASE_URL.'/student/my_complaints.php',   'icon' => 'fas fa-list',           'label' => 'My Complaints'],
    ['href' => BASE_URL.'/student/verify_complaint.php','icon' => 'fas fa-circle-check',   'label' => 'Verify Resolved', 'badge' => $vc],
  ],
  'Other' => [
    ['href' => BASE_URL.'/track.php',                   'icon' => 'fas fa-search',         'label' => 'Track by ID'],
    ['href' => BASE_URL.'/logout.php',                  'icon' => 'fas fa-sign-out-alt',   'label' => 'Logout'],
  ]
];

render_layout_start('Verify Resolved Complaints', $nav_items, 'Confirm if issues have been fixed');
?>

<?php if ($msg): ?>
  <div class="alert alert-<?= $msg_type ?>" data-auto-dismiss="5000">
    <i class="fas fa-<?= $msg_type === 'success' ? 'check-circle' : 'rotate' ?>"></i> <?= e($msg) ?>
  </div>
<?php endif; ?>

<?php if ($focused = $focus): ?>
<!-- Single complaint verification -->
<div class="card" style="max-width:600px;margin:0 auto">
  <div style="display:flex;align-items:center;gap:12px;margin-bottom:20px">
    <div style="width:44px;height:44px;background:rgba(16,185,129,0.15);border-radius:10px;display:flex;align-items:center;justify-content:center;color:var(--success);font-size:1.2rem">
      <i class="fas fa-circle-check"></i>
    </div>
    <div>
      <h3 style="color:var(--text)">Verify Resolution</h3>
      <p style="font-size:0.82rem">Is this complaint fully resolved?</p>
    </div>
  </div>

  <div style="background:rgba(255,255,255,0.02);border:1px solid var(--border);border-radius:var(--radius-sm);padding:16px;margin-bottom:20px">
    <div class="complaint-id-tag mb-8"><?= e($focused['unique_complaint_id']) ?></div>
    <h4 style="color:var(--text);margin-bottom:6px"><?= e($focused['title']) ?></h4>
    <p style="font-size:0.82rem;color:var(--text-muted)"><?= e($focused['cat_name']) ?></p>
  </div>

  <!-- Confirm solved -->
  <form method="POST">
    <input type="hidden" name="complaint_id" value="<?= $focused['complaint_id'] ?>">
    <input type="hidden" name="action" value="confirm">
    <div class="verify-action-grid">
      <button type="submit" class="verify-btn verify-btn-confirm">
        <i class="fas fa-check-circle"></i>
        Yes, Issue Resolved
        <div style="font-size:0.72rem;font-weight:400;margin-top:4px">Mark as Closed</div>
      </button>
    </div>
  </form>

  <!-- Reopen form -->
  <form method="POST" style="margin-top:12px">
    <input type="hidden" name="complaint_id" value="<?= $focused['complaint_id'] ?>">
    <input type="hidden" name="action" value="reopen">
    <div class="verify-btn verify-btn-reopen" style="margin-bottom:10px">
      <i class="fas fa-rotate-left" style="display:block;font-size:1.6rem;margin-bottom:8px"></i>
      No, Issue Not Resolved — Reopen
    </div>
    <textarea name="remarks" class="form-control" placeholder="What is still not fixed? (optional)" style="margin-bottom:10px"></textarea>
    <button type="submit" class="btn btn-danger w-full" style="justify-content:center">
      <i class="fas fa-exclamation-triangle"></i> Reopen This Complaint
    </button>
  </form>
</div>

<?php elseif ($resolved_list): ?>
<!-- All resolved list -->
<div class="section-header">
  <h2 class="section-title">
    <i class="fas fa-circle-check" style="color:var(--success);margin-right:8px"></i>
    Resolved Complaints Awaiting Verification
  </h2>
  <span class="badge badge-warning"><?= count($resolved_list) ?> pending</span>
</div>

<div class="alert alert-info">
  <i class="fas fa-info-circle"></i>
  These complaints have been marked resolved by staff. Please confirm if the issue is actually fixed, or reopen if it's not.
</div>

<div style="display:flex;flex-direction:column;gap:16px">
  <?php foreach ($resolved_list as $c): ?>
  <div class="card" style="border-color:rgba(16,185,129,0.2)">
    <div style="display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap">
      <div style="display:flex;align-items:center;gap:14px">
        <div style="width:44px;height:44px;background:rgba(16,185,129,0.12);border-radius:10px;display:flex;align-items:center;justify-content:center;color:var(--success)">
          <i class="fas <?= e($c['cat_icon']) ?>"></i>
        </div>
        <div>
          <div style="font-weight:600;color:var(--text)"><?= e($c['title']) ?></div>
          <div style="font-size:0.78rem;color:var(--text-dim);margin-top:2px">
            <span class="complaint-id-tag"><?= e($c['unique_complaint_id']) ?></span>
            &nbsp;·&nbsp; Resolved <?= time_ago($c['updated_at']) ?>
          </div>
        </div>
      </div>
      <a href="?cid=<?= $c['complaint_id'] ?>" class="btn btn-success btn-sm">
        <i class="fas fa-check"></i> Verify
      </a>
    </div>
  </div>
  <?php endforeach; ?>
</div>

<?php else: ?>
<div class="empty-state">
  <i class="fas fa-circle-check" style="color:var(--success)"></i>
  <h3>No Resolved Complaints Waiting</h3>
  <p>All your complaints are up to date. Check back later.</p>
  <a href="<?= BASE_URL ?>/student/dashboard.php" class="btn btn-primary mt-16">
    <i class="fas fa-gauge"></i> Go to Dashboard
  </a>
</div>
<?php endif; ?>

<?php render_layout_end(); ?>
