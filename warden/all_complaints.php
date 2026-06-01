<?php
// ============================================================
// All Complaints (Warden) – filterable table
// ============================================================
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/layout.php';

if (session_status() === PHP_SESSION_NONE) session_start();
require_role('warden');

$filter_status  = $_GET['status'] ?? '';
$filter_hostel  = $_GET['hostel'] ?? '';
$filter_date    = $_GET['date'] ?? '';
$filter_priority= $_GET['priority'] ?? '';
$search         = trim($_GET['q'] ?? '');

$where = ['1=1'];
$params = [];

if ($filter_status)   { $where[] = 'c.status = ?';         $params[] = $filter_status; }
if ($filter_hostel)   { $where[] = 'c.hostel_id = ?';      $params[] = $filter_hostel; }
if ($filter_priority) { $where[] = 'c.priority = ?';       $params[] = $filter_priority; }
if ($filter_date)     { $where[] = 'DATE(c.created_at) = ?'; $params[] = $filter_date; }
if ($search)          { $where[] = '(c.title LIKE ? OR c.unique_complaint_id LIKE ? OR u.name LIKE ?)'; $params[] = "%$search%"; $params[] = "%$search%"; $params[] = "%$search%"; }

$sql = "
    SELECT c.*, cc.name AS cat_name, h.name AS hostel_name, u.name AS student_name,
           aa.name AS asst_name, at2.name AS attendant_name
    FROM complaints c
    JOIN complaint_categories cc ON c.category_id = cc.category_id
    JOIN hostels h ON c.hostel_id = h.hostel_id
    JOIN users u ON c.user_id = u.user_id
    LEFT JOIN users aa ON c.assigned_to_assistant = aa.user_id
    LEFT JOIN users at2 ON c.assigned_to_attendant = at2.user_id
    WHERE " . implode(' AND ', $where) . "
    ORDER BY c.created_at DESC
";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$complaints = $stmt->fetchAll();

$hostels = $pdo->query("SELECT * FROM hostels")->fetchAll();
$cnt     = $pdo->query("SELECT COUNT(*) FROM complaints WHERE status='Resolved'")->fetchColumn();
$esc_cnt = $pdo->query("SELECT COUNT(*) FROM complaints WHERE status='Escalated'")->fetchColumn();

$nav_items = [
  'Warden Panel' => [
    ['href' => BASE_URL.'/warden/dashboard.php',         'icon' => 'fas fa-gauge',             'label' => 'Dashboard'],

    ['href' => BASE_URL.'/warden/all_complaints.php',    'icon' => 'fas fa-list',               'label' => 'All Complaints'],
    ['href' => BASE_URL.'/warden/verify_complaints.php', 'icon' => 'fas fa-circle-check',       'label' => 'Verify Resolved', 'badge' => $cnt],
    ['href' => BASE_URL.'/warden/escalate.php',          'icon' => 'fas fa-triangle-exclamation','label' => 'Escalate', 'badge' => $esc_cnt],
  ],
  'Other' => [
    ['href' => BASE_URL.'/logout.php', 'icon' => 'fas fa-sign-out-alt', 'label' => 'Logout'],
  ]
];

render_layout_start('All Complaints', $nav_items, count($complaints) . ' complaints found');
?>

<!-- Filters -->
<form method="GET" class="filter-bar" style="flex-wrap:wrap;gap:10px;margin-bottom:20px">
  <input type="text" name="q" class="form-control" placeholder="Search title, ID, student..."
         value="<?= e($search) ?>" style="max-width:220px">
  <select name="status" class="form-select" style="max-width:160px" onchange="this.form.submit()">
    <option value="">All Statuses</option>
    <?php foreach (['Pending','Assigned_AS','Assigned_Attendant','In-Progress','Resolved','Verified','Closed','Reopened','Escalated'] as $st): ?>
      <option value="<?= $st ?>" <?= $filter_status === $st ? 'selected' : '' ?>><?= str_replace('_',' ',$st) ?></option>
    <?php endforeach; ?>
  </select>
  <select name="hostel" class="form-select" style="max-width:180px" onchange="this.form.submit()">
    <option value="">All Hostels</option>
    <?php foreach ($hostels as $h): ?>
      <option value="<?= $h['hostel_id'] ?>" <?= $filter_hostel == $h['hostel_id'] ? 'selected' : '' ?>><?= e($h['name']) ?></option>
    <?php endforeach; ?>
  </select>
  <select name="priority" class="form-select" style="max-width:130px" onchange="this.form.submit()">
    <option value="">All Priorities</option>
    <?php foreach (['Low','Medium','High','Urgent'] as $p): ?>
      <option value="<?= $p ?>" <?= $filter_priority === $p ? 'selected' : '' ?>><?= $p ?></option>
    <?php endforeach; ?>
  </select>
  <input type="date" name="date" class="form-control" style="max-width:160px" value="<?= e($filter_date) ?>" onchange="this.form.submit()">
  <button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-filter"></i> Filter</button>
  <?php if ($filter_status || $filter_hostel || $filter_priority || $filter_date || $search): ?>
    <a href="?" class="btn btn-outline btn-sm"><i class="fas fa-times"></i> Clear</a>
  <?php endif; ?>
</form>

<?php if ($complaints): ?>
<div class="table-wrapper">
  <table>
    <thead>
      <tr>
        <th>ID</th><th>Title</th><th>Student</th><th>Hostel</th>
        <th>Priority</th><th>Status</th><th>Asst. Super</th><th>Attendant</th>
        <th>Date</th><th>Actions</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($complaints as $c): ?>
      <tr>
        <td><span class="complaint-id-tag"><?= e($c['unique_complaint_id']) ?></span></td>
        <td><strong><?= e($c['title']) ?></strong></td>
        <td><?= e($c['student_name']) ?></td>
        <td><?= e($c['hostel_name']) ?></td>
        <td><?= priority_badge($c['priority']) ?></td>
        <td><?= status_badge($c['status']) ?></td>
        <td><?= $c['asst_name'] ? e($c['asst_name']) : '<span class="text-dim">—</span>' ?></td>
        <td><?= $c['attendant_name'] ? e($c['attendant_name']) : '<span class="text-dim">—</span>' ?></td>
        <td style="font-size:0.78rem;white-space:nowrap"><?= date('d M Y', strtotime($c['created_at'])) ?></td>
        <td>
          <div class="d-flex gap-8">
            <?php if (in_array($c['status'], ['In-Progress','Assigned_Attendant','Assigned_AS'])): ?>
            <form method="POST" action="<?= BASE_URL ?>/actions/update_status.php" style="display:inline">
              <input type="hidden" name="complaint_id" value="<?= $c['complaint_id'] ?>">
              <input type="hidden" name="status" value="Resolved">
              <input type="hidden" name="remarks" value="Resolved by Hall Warden">
              <button type="submit" class="btn btn-success btn-sm" title="Mark Resolved">
                <i class="fas fa-check"></i>
              </button>
            </form>
            <?php endif; ?>
            <?php if ($c['status'] !== 'Escalated' && $c['status'] !== 'Closed'): ?>
            <form method="POST" action="<?= BASE_URL ?>/actions/escalate_action.php" style="display:inline">
              <input type="hidden" name="complaint_id" value="<?= $c['complaint_id'] ?>">
              <button type="submit" class="btn btn-danger btn-sm" title="Escalate"
                      data-confirm="Escalate this complaint to Superintendent?">
                <i class="fas fa-triangle-exclamation"></i>
              </button>
            </form>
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
  <i class="fas fa-search"></i>
  <h3>No complaints found</h3>
  <p>Try different filter options.</p>
</div>
<?php endif; ?>

<?php render_layout_end(); ?>
