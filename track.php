<?php
// ============================================================
// Public Complaint Tracker (No login required)
// ============================================================
require_once 'config/db.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';

if (session_status() === PHP_SESSION_NONE) session_start();

$complaint = null;
$history   = [];
$searched  = false;
$error     = '';

$search_id = trim($_GET['id'] ?? '');
if ($search_id) {
    $searched = true;
    $stmt = $pdo->prepare("
        SELECT c.*, 
               cc.name AS category_name, cc.icon AS category_icon,
               h.name AS hostel_name,
               u.name AS student_name, u.room_number,
               wc.name AS worker_cat_name
        FROM complaints c
        JOIN complaint_categories cc ON c.category_id = cc.category_id
        JOIN hostels h ON c.hostel_id = h.hostel_id
        JOIN users u ON c.user_id = u.user_id
        LEFT JOIN worker_categories wc ON c.worker_category_id = wc.worker_cat_id
        WHERE c.unique_complaint_id = ?
    ");
    $stmt->execute([$search_id]);
    $complaint = $stmt->fetch();

    if ($complaint) {
        $history = get_complaint_history($pdo, $complaint['complaint_id']);
    } else {
        $error = "No complaint found with ID: " . htmlspecialchars($search_id);
    }
}

$status_icons = [
    'Pending'            => ['fa-clock', 'warning'],
    'Assigned_AS'        => ['fa-user-tie', 'info'],
    'Assigned_Attendant' => ['fa-person-digging', 'info'],
    'In-Progress'        => ['fa-gear', 'primary'],
    'Resolved'           => ['fa-circle-check', 'success'],
    'Verified'           => ['fa-badge-check', 'success'],
    'Closed'             => ['fa-lock', 'secondary'],
    'Reopened'           => ['fa-rotate', 'danger'],
    'Escalated'          => ['fa-triangle-exclamation', 'danger'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Track Complaint – HCMS</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Outfit:wght@400;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/main.css">
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/complaint.css">
  <style>
    .track-nav {
      position: fixed; top: 0; left: 0; right: 0;
      height: 64px;
      background: rgba(15,23,42,0.9);
      backdrop-filter: blur(12px);
      border-bottom: 1px solid var(--border);
      display: flex; align-items: center;
      padding: 0 32px; gap: 16px;
      z-index: 100;
    }
    .track-nav .logo {
      display: flex; align-items: center; gap: 10px;
      font-weight: 700; color: var(--text); font-size: 1rem;
    }
    .track-nav .logo span {
      width: 32px; height: 32px;
      background: linear-gradient(135deg, var(--primary), var(--secondary));
      border-radius: 8px;
      display: flex; align-items: center; justify-content: center;
      font-size: 0.9rem;
    }
  </style>
</head>
<body>

<nav class="track-nav">
  <a href="<?= BASE_URL ?>/" class="logo">
    <span><i class="fas fa-building-columns"></i></span> HCMS
  </a>
  <div style="margin-left:auto;display:flex;gap:10px">
    <a href="<?= BASE_URL ?>/login.php" class="btn btn-outline btn-sm"><i class="fas fa-sign-in-alt"></i> Login</a>
    <a href="<?= BASE_URL ?>/register.php" class="btn btn-primary btn-sm"><i class="fas fa-user-plus"></i> Register</a>
  </div>
</nav>

<div class="track-page" style="padding-top:80px">
  <div class="track-header">
    <div class="track-logo"><i class="fas fa-search"></i></div>
    <h1>Track Your Complaint</h1>
    <p class="text-muted" style="margin-top:8px">Enter your unique complaint ID to view status and full history</p>
  </div>

  <div class="track-search-card">
    <form method="GET" action="">
      <div class="track-search-bar">
        <input type="text" name="id" class="form-control"
               placeholder="HCMS-20250001"
               value="<?= htmlspecialchars($search_id) ?>"
               maxlength="20" style="font-family:'Outfit',monospace;letter-spacing:0.05em">
        <button type="submit" class="btn btn-primary">
          <i class="fas fa-search"></i> Track
        </button>
      </div>
    </form>

    <?php if ($error): ?>
      <div class="alert alert-error mt-16" style="margin-top:20px">
        <i class="fas fa-exclamation-circle"></i> <?= $error ?>
      </div>
    <?php endif; ?>

    <?php if ($complaint): ?>
    <div class="track-result">

      <!-- Status badge line -->
      <div style="display:flex;align-items:center;gap:10px;margin-bottom:20px;flex-wrap:wrap">
        <?= status_badge($complaint['status']) ?>
        <?= priority_badge($complaint['priority']) ?>
        <span class="complaint-id-tag"><?= e($complaint['unique_complaint_id']) ?></span>
        <span style="font-size:0.78rem;color:var(--text-dim);margin-left:auto"><?= time_ago($complaint['created_at']) ?></span>
      </div>

      <!-- Main info card -->
      <div class="card" style="margin-bottom:16px">
        <h3 style="margin-bottom:8px"><?= e($complaint['title']) ?></h3>
        <p style="font-size:0.85rem;line-height:1.7;margin-bottom:16px"><?= nl2br(e($complaint['description'])) ?></p>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;font-size:0.82rem">
          <div><span class="text-dim">Category:</span> <strong><?= e($complaint['category_name']) ?></strong></div>
          <div><span class="text-dim">Hostel:</span> <strong><?= e($complaint['hostel_name']) ?></strong></div>
          <div><span class="text-dim">Submitted:</span> <strong><?= date('d M Y, h:i A', strtotime($complaint['created_at'])) ?></strong></div>
          <div><span class="text-dim">Last Updated:</span> <strong><?= date('d M Y, h:i A', strtotime($complaint['updated_at'])) ?></strong></div>
        </div>
        <?php if ($complaint['image_path']): ?>
          <div class="complaint-image-wrap mt-16">
            <img src="<?= UPLOAD_URL . e($complaint['image_path']) ?>" alt="Complaint Image">
          </div>
        <?php endif; ?>
      </div>

      <!-- History timeline -->
      <?php if ($history): ?>
      <div class="card">
        <div class="card-header">
          <h4 class="card-title"><i class="fas fa-timeline" style="color:var(--primary-light);margin-right:8px"></i>Status History</h4>
        </div>
        <div class="timeline">
          <?php foreach ($history as $h): 
            $si = $status_icons[$h['status']] ?? ['fa-circle', 'secondary'];
          ?>
          <div class="timeline-item">
            <div class="timeline-dot <?= $si[1] ?>">
              <i class="fas <?= $si[0] ?>"></i>
            </div>
            <div class="timeline-content">
              <div class="timeline-title"><?= str_replace('_', ' ', e($h['status'])) ?></div>
              <div class="timeline-meta">
                By <strong><?= e($h['changed_by_name']) ?></strong> (<?= role_label($h['changed_by_role']) ?>)
                &nbsp;·&nbsp; <?= date('d M Y, h:i A', strtotime($h['changed_at'])) ?>
              </div>
              <?php if ($h['remarks']): ?>
                <div class="timeline-remark">"<?= e($h['remarks']) ?>"</div>
              <?php endif; ?>
            </div>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
      <?php endif; ?>

      <div style="text-align:center;margin-top:20px">
        <a href="<?= BASE_URL ?>/login.php" class="btn btn-primary">
          <i class="fas fa-sign-in-alt"></i> Login to Manage This Complaint
        </a>
      </div>
    </div>
    <?php endif; ?>
  </div>
</div>

<script src="<?= BASE_URL ?>/assets/js/main.js"></script>
</body>
</html>
