<?php
// ============================================================
// Verify Resolved Complaints (Warden view)
// ============================================================
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/layout.php';

if (session_status() === PHP_SESSION_NONE) session_start();
require_role('warden');

$resolved = $pdo->query("
    SELECT c.*, cc.name AS cat_name, cc.icon AS cat_icon, h.name AS hostel_name,
           u.name AS student_name, u.email AS student_email
    FROM complaints c
    JOIN complaint_categories cc ON c.category_id = cc.category_id
    JOIN hostels h ON c.hostel_id = h.hostel_id
    JOIN users u ON c.user_id = u.user_id
    WHERE c.status = 'Resolved'
    ORDER BY c.updated_at DESC
")->fetchAll();

$esc_cnt = $pdo->query("SELECT COUNT(*) FROM complaints WHERE status='Escalated'")->fetchColumn();
$cnt     = count($resolved);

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

render_layout_start('Verify Resolved Complaints', $nav_items, 'Complaints awaiting student verification');
?>

<div class="section-header">
  <h2 class="section-title"><i class="fas fa-circle-check" style="color:var(--success);margin-right:8px"></i>Resolved – Awaiting Verification</h2>
  <span class="badge badge-success"><?= $cnt ?> complaint(s)</span>
</div>

<?php if ($resolved): ?>
<div class="alert alert-info">
  <i class="fas fa-info-circle"></i>
  These complaints have been marked resolved. Students have been emailed. They must log in to confirm or reopen.
</div>

<div class="table-wrapper">
  <table>
    <thead>
      <tr>
        <th>Complaint ID</th><th>Title</th><th>Student</th><th>Hostel</th>
        <th>Category</th><th>Resolved At</th><th>Email Verification</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($resolved as $c): ?>
      <tr>
        <td><span class="complaint-id-tag"><?= e($c['unique_complaint_id']) ?></span></td>
        <td><strong><?= e($c['title']) ?></strong></td>
        <td>
          <?= e($c['student_name']) ?>
          <div style="font-size:0.75rem;color:var(--text-dim)"><?= e($c['student_email']) ?></div>
        </td>
        <td><?= e($c['hostel_name']) ?></td>
        <td><i class="fas <?= e($c['cat_icon']) ?>"></i> <?= e($c['cat_name']) ?></td>
        <td style="font-size:0.82rem"><?= date('d M Y, h:i A', strtotime($c['updated_at'])) ?></td>
        <td>
          <?php
          $email_check = $pdo->prepare("SELECT status FROM email_logs WHERE complaint_id = ? ORDER BY sent_at DESC LIMIT 1");
          $email_check->execute([$c['complaint_id']]);
          $email_status = $email_check->fetchColumn();
          ?>
          <?php if ($email_status === 'sent'): ?>
            <span class="badge badge-success"><i class="fas fa-envelope-circle-check"></i> Sent</span>
          <?php elseif ($email_status === 'failed'): ?>
            <span class="badge badge-danger"><i class="fas fa-exclamation"></i> Failed</span>
          <?php else: ?>
            <span class="badge badge-secondary">Not logged</span>
          <?php endif; ?>
        </td>
      </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<?php else: ?>
<div class="empty-state">
  <i class="fas fa-circle-check" style="color:var(--success)"></i>
  <h3>All Clear!</h3>
  <p>No complaints are waiting for student verification.</p>
</div>
<?php endif; ?>

<?php render_layout_end(); ?>
