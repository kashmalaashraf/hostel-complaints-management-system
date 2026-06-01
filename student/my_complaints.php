<?php
// ============================================================
// My Complaints (Student)
// ============================================================
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/layout.php';

if (session_status() === PHP_SESSION_NONE) session_start();
require_role('student');

$uid = current_user_id();

// Filter params
$filter_status = $_GET['status'] ?? '';
$search        = trim($_GET['q'] ?? '');
$view_id       = (int)($_GET['view'] ?? 0);

// Build query
$where = ['c.user_id = ?'];
$params = [$uid];
if ($filter_status) { $where[] = 'c.status = ?'; $params[] = $filter_status; }
if ($search) { $where[] = '(c.title LIKE ? OR c.unique_complaint_id LIKE ?)'; $params[] = "%$search%"; $params[] = "%$search%"; }

$sql = "
    SELECT c.*, cc.name AS cat_name, cc.icon AS cat_icon, h.name AS hostel_name
    FROM complaints c
    JOIN complaint_categories cc ON c.category_id = cc.category_id
    JOIN hostels h ON c.hostel_id = h.hostel_id
    WHERE " . implode(' AND ', $where) . "
    ORDER BY c.created_at DESC
";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$complaints = $stmt->fetchAll();

// View detail
$detail = null;
$history = [];
if ($view_id) {
    $detail = get_complaint_by_id($pdo, $view_id);
    if ($detail && $detail['user_id'] != $uid) $detail = null;
    if ($detail) $history = get_complaint_history($pdo, $view_id);
}

$verb_cnt = $pdo->prepare("SELECT COUNT(*) FROM complaints WHERE user_id = ? AND status = 'Resolved'");
$verb_cnt->execute([$uid]); $vc = $verb_cnt->fetchColumn();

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

render_layout_start('My Complaints', $nav_items, count($complaints) . ' complaint(s) found');
?>

<?php if ($detail): ?>
<!-- ===== DETAIL VIEW ===== -->
<div style="margin-bottom:16px">
  <a href="<?= BASE_URL ?>/student/my_complaints.php" class="btn btn-outline btn-sm">
    <i class="fas fa-arrow-left"></i> Back to List
  </a>
</div>

<div class="complaint-detail-card">
  <div class="complaint-detail-header">
    <div class="complaint-detail-title">
      <h2><?= e($detail['title']) ?></h2>
      <div class="complaint-detail-meta">
        <span class="complaint-id-tag"><?= e($detail['unique_complaint_id']) ?></span>
        <?= status_badge($detail['status']) ?>
        <?= priority_badge($detail['priority']) ?>
        <span class="text-dim fs-xs"><?= time_ago($detail['created_at']) ?></span>
      </div>
    </div>
    <a href="<?= BASE_URL ?>/track.php?id=<?= urlencode($detail['unique_complaint_id']) ?>" class="btn btn-outline btn-sm" target="_blank">
      <i class="fas fa-external-link-alt"></i> Public View
    </a>
  </div>

  <div class="complaint-detail-body">
    <div>
      <h4 style="margin-bottom:10px;color:var(--text-dim);font-size:0.8rem;text-transform:uppercase;letter-spacing:0.05em">Description</h4>
      <div class="complaint-description"><?= nl2br(e($detail['description'])) ?></div>

      <?php if ($detail['image_path']): ?>
        <div class="complaint-image-wrap mt-20">
          <a href="<?= UPLOAD_URL . e($detail['image_path']) ?>" target="_blank">
            <img src="<?= UPLOAD_URL . e($detail['image_path']) ?>" alt="Complaint Image">
          </a>
        </div>
      <?php endif; ?>

      <!-- Status history -->
      <?php if ($history): ?>
      <div class="card mt-20">
        <div class="card-header">
          <h4 class="card-title"><i class="fas fa-timeline" style="color:var(--primary-light);margin-right:8px"></i>Status History</h4>
        </div>
        <div class="timeline">
          <?php 
          $status_icons = [
            'Pending'=>['fa-clock','warning'],'Assigned_AS'=>['fa-user-tie','info'],
            'Assigned_Attendant'=>['fa-person-digging','info'],'In-Progress'=>['fa-gear','primary'],
            'Resolved'=>['fa-circle-check','success'],'Verified'=>['fa-badge-check','success'],
            'Closed'=>['fa-lock','secondary'],'Reopened'=>['fa-rotate','danger'],'Escalated'=>['fa-triangle-exclamation','danger']
          ];
          foreach ($history as $h): 
            $si = $status_icons[$h['status']] ?? ['fa-circle','secondary']; ?>
          <div class="timeline-item">
            <div class="timeline-dot <?= $si[1] ?>"><i class="fas <?= $si[0] ?>"></i></div>
            <div class="timeline-content">
              <div class="timeline-title"><?= str_replace('_',' ', e($h['status'])) ?></div>
              <div class="timeline-meta">By <strong><?= e($h['changed_by_name']) ?></strong> · <?= date('d M Y, h:i A', strtotime($h['changed_at'])) ?></div>
              <?php if ($h['remarks']): ?>
                <div class="timeline-remark">"<?= e($h['remarks']) ?>"</div>
              <?php endif; ?>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
      <?php endif; ?>
    </div>

    <div class="complaint-sidebar-info">
      <div class="info-row">
        <div class="info-row-icon"><i class="fas fa-tag"></i></div>
        <div class="info-row-content">
          <div class="label">Category</div>
          <div class="value"><?= e($detail['category_name']) ?></div>
        </div>
      </div>
      <div class="info-row">
        <div class="info-row-icon"><i class="fas fa-building"></i></div>
        <div class="info-row-content">
          <div class="label">Hostel</div>
          <div class="value"><?= e($detail['hostel_name']) ?></div>
        </div>
      </div>
      <?php if ($detail['worker_cat_name']): ?>
      <div class="info-row">
        <div class="info-row-icon"><i class="fas fa-wrench"></i></div>
        <div class="info-row-content">
          <div class="label">Worker Type</div>
          <div class="value"><?= e($detail['worker_cat_name']) ?></div>
        </div>
      </div>
      <?php endif; ?>
      <?php if ($detail['asst_name']): ?>
      <div class="info-row">
        <div class="info-row-icon"><i class="fas fa-user-tie"></i></div>
        <div class="info-row-content">
          <div class="label">Asst. Superintendent</div>
          <div class="value"><?= e($detail['asst_name']) ?></div>
        </div>
      </div>
      <?php endif; ?>
      <?php if ($detail['attendant_name']): ?>
      <div class="info-row">
        <div class="info-row-icon"><i class="fas fa-person-digging"></i></div>
        <div class="info-row-content">
          <div class="label">Assigned Attendant</div>
          <div class="value"><?= e($detail['attendant_name']) ?></div>
        </div>
      </div>
      <?php endif; ?>
      <div class="info-row">
        <div class="info-row-icon"><i class="fas fa-calendar"></i></div>
        <div class="info-row-content">
          <div class="label">Submitted</div>
          <div class="value"><?= date('d M Y, h:i A', strtotime($detail['created_at'])) ?></div>
        </div>
      </div>

      <?php if ($detail['status'] === 'Resolved'): ?>
      <div class="card" style="background:rgba(16,185,129,0.08);border-color:rgba(16,185,129,0.3);padding:16px">
        <p style="font-size:0.85rem;margin-bottom:12px;color:#34D399"><i class="fas fa-circle-check"></i> This complaint has been marked as resolved. Please verify.</p>
        <a href="<?= BASE_URL ?>/student/verify_complaint.php?cid=<?= $detail['complaint_id'] ?>" class="btn btn-success w-full" style="justify-content:center">Verify Resolution</a>
      </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php else: ?>
<!-- ===== LIST VIEW ===== -->

<!-- Filter bar -->
<form method="GET" class="filter-bar">
  <input type="text" name="q" class="form-control" placeholder="Search title or ID..."
         value="<?= e($search) ?>" id="table-search">
  <select name="status" class="form-select" onchange="this.form.submit()">
    <option value="">All Statuses</option>
    <?php foreach (['Pending','Assigned_AS','Assigned_Attendant','In-Progress','Resolved','Verified','Closed','Reopened','Escalated'] as $st): ?>
      <option value="<?= $st ?>" <?= $filter_status === $st ? 'selected' : '' ?>>
        <?= str_replace('_',' ', $st) ?>
      </option>
    <?php endforeach; ?>
  </select>
  <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-filter"></i> Filter</button>
  <?php if ($filter_status || $search): ?>
    <a href="<?= BASE_URL ?>/student/my_complaints.php" class="btn btn-outline btn-sm"><i class="fas fa-times"></i> Clear</a>
  <?php endif; ?>
  <a href="<?= BASE_URL ?>/student/submit_complaint.php" class="btn btn-primary btn-sm ml-auto">
    <i class="fas fa-plus"></i> New Complaint
  </a>
</form>

<!-- Table -->
<?php if ($complaints): ?>
<div class="table-wrapper">
  <table>
    <thead>
      <tr>
        <th>ID</th>
        <th>Title</th>
        <th>Category</th>
        <th>Priority</th>
        <th>Status</th>
        <th>Submitted</th>
        <th>Actions</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($complaints as $c): ?>
      <tr class="animate-fade-in">
        <td><span class="complaint-id-tag"><?= e($c['unique_complaint_id']) ?></span></td>
        <td><strong><?= e($c['title']) ?></strong></td>
        <td>
          <div style="display:flex;align-items:center;gap:6px">
            <i class="fas <?= e($c['cat_icon']) ?>" style="color:var(--text-dim)"></i>
            <?= e($c['cat_name']) ?>
          </div>
        </td>
        <td><?= priority_badge($c['priority']) ?></td>
        <td><?= status_badge($c['status']) ?></td>
        <td style="white-space:nowrap;font-size:0.82rem"><?= time_ago($c['created_at']) ?></td>
        <td>
          <div class="d-flex gap-8">
            <a href="?view=<?= $c['complaint_id'] ?>" class="btn btn-outline btn-sm btn-icon" title="View Details">
              <i class="fas fa-eye"></i>
            </a>
            <?php if ($c['status'] === 'Resolved'): ?>
            <a href="<?= BASE_URL ?>/student/verify_complaint.php?cid=<?= $c['complaint_id'] ?>" 
               class="btn btn-success btn-sm" title="Verify">
              <i class="fas fa-check"></i>
            </a>
            <?php endif; ?>
          </div>
        </td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php else: ?>
<div class="empty-state">
  <i class="fas fa-inbox"></i>
  <h3>No complaints found</h3>
  <p><?= ($filter_status || $search) ? 'Try different filters.' : 'Submit your first complaint to get started.' ?></p>
  <a href="<?= BASE_URL ?>/student/submit_complaint.php" class="btn btn-primary mt-16">
    <i class="fas fa-plus"></i> Submit Complaint
  </a>
</div>
<?php endif; ?>
<?php endif; ?>

<?php render_layout_end(); ?>
