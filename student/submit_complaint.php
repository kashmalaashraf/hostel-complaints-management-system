<?php
// ============================================================
// Submit Complaint (Student)
// ============================================================
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/layout.php';

if (session_status() === PHP_SESSION_NONE) session_start();
require_role('student');

$uid       = current_user_id();
$hostel_id = $_SESSION['hostel_id'];

// Load categories & worker cats
$categories_raw = $pdo->query("SELECT * FROM complaint_categories ORDER BY name")->fetchAll();
$categories = [];
$seen = [];
foreach ($categories_raw as $cat) {
    if (!isset($seen[$cat['name']])) {
        $seen[$cat['name']] = true;
        $categories[] = $cat;
    }
}
$worker_cats_raw = $pdo->query("SELECT * FROM worker_categories ORDER BY name")->fetchAll();
$worker_cats = [];
$seen_wc = [];
foreach ($worker_cats_raw as $wc) {
    if (!isset($seen_wc[$wc['name']])) {
        $seen_wc[$wc['name']] = true;
        $worker_cats[] = $wc;
    }
}

$success_msg = '';
$error_msg   = '';
$new_id      = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title       = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $category_id = (int)($_POST['category_id'] ?? 0);
    $priority    = $_POST['priority'] ?? 'Medium';
    $worker_cat  = !empty($_POST['worker_category_id']) ? (int)$_POST['worker_category_id'] : null;
    $allowed_priorities = ['Low','Medium','High','Urgent'];
if (strlen($title) < 5 || !$category_id || !in_array($priority, $allowed_priorities)) {
    $error_msg = 'Please fill all required fields correctly.';
} else {
        // Handle image upload
        $image_path = null;
        if (!empty($_FILES['image']['name'])) {
            $image_path = upload_complaint_image($_FILES['image']);
            if ($image_path === null) {
                $error_msg = 'Image upload failed. Use JPG, PNG, GIF, or WEBP (max 5MB).';
            }
        }

        if (!$error_msg) {
            $unique_id = generate_complaint_id($pdo);

            // Find assistant super for this hostel
            $asst = $pdo->prepare("SELECT user_id FROM users WHERE role='assistant_super' AND hostel_id=? LIMIT 1");
            $asst->execute([$hostel_id]);
            $asst_id = $asst->fetchColumn();

            $status = $asst_id ? 'Assigned_AS' : 'Pending';

            $stmt = $pdo->prepare("
                INSERT INTO complaints 
                  (unique_complaint_id, user_id, hostel_id, category_id, worker_category_id, title, description, priority, image_path, status, assigned_to_assistant)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$unique_id, $uid, $hostel_id, $category_id, $worker_cat, $title, $description, $priority, $image_path, $status, $asst_id ?: null]);
            $cid = $pdo->lastInsertId();

            add_status_history($pdo, $cid, 'Pending', $uid, 'Complaint submitted by student');
            if ($asst_id) {
                add_status_history($pdo, $cid, 'Assigned_AS', $uid, 'Auto-assigned to Assistant Superintendent');
            }

            $success_msg = "Complaint submitted successfully!";
            $new_id = $unique_id;
        }
    }
}

$verb_cnt = $pdo->prepare("SELECT COUNT(*) FROM complaints WHERE user_id = ? AND status = 'Resolved'");
$verb_cnt->execute([$uid]);

$nav_items = [
  'Student Portal' => [
    ['href' => BASE_URL.'/student/dashboard.php',        'icon' => 'fas fa-gauge',        'label' => 'Dashboard'],
    ['href' => BASE_URL.'/student/submit_complaint.php', 'icon' => 'fas fa-file-pen',      'label' => 'Submit Complaint'],
    ['href' => BASE_URL.'/student/my_complaints.php',   'icon' => 'fas fa-list',           'label' => 'My Complaints'],
    ['href' => BASE_URL.'/student/verify_complaint.php','icon' => 'fas fa-circle-check',   'label' => 'Verify Resolved', 'badge' => $verb_cnt->fetchColumn()],
  ],
  'Other' => [
    ['href' => BASE_URL.'/track.php',                   'icon' => 'fas fa-search',         'label' => 'Track by ID'],
    ['href' => BASE_URL.'/logout.php',                  'icon' => 'fas fa-sign-out-alt',   'label' => 'Logout'],
  ]
];

render_layout_start('Submit Complaint', $nav_items, 'Report a new hostel issue');
?>

<?php if ($success_msg && $new_id): ?>
<div class="success-overlay show">
  <div class="success-checkmark"><i class="fas fa-check"></i></div>
  <h2 style="color:var(--text);margin-bottom:8px">Complaint Submitted!</h2>
  <p>Your complaint has been registered. Keep this ID safe to track progress.</p>
  <div style="margin:20px auto;max-width:320px">
    <div class="id-generated-box" style="display:block">
      <div class="id-value"><?= e($new_id) ?></div>
      <p>Your unique complaint ID</p>
    </div>
  </div>
  <div style="display:flex;gap:12px;justify-content:center;flex-wrap:wrap">
    <a href="<?= BASE_URL ?>/track.php?id=<?= urlencode($new_id) ?>" class="btn btn-outline">
      <i class="fas fa-search"></i> Track This Complaint
    </a>
    <a href="<?= BASE_URL ?>/student/submit_complaint.php" class="btn btn-primary">
      <i class="fas fa-plus"></i> Submit Another
    </a>
    <a href="<?= BASE_URL ?>/student/my_complaints.php" class="btn btn-success">
      <i class="fas fa-list"></i> My Complaints
    </a>
  </div>
</div>
<?php else: ?>

<?php if ($error_msg): ?>
  <div class="alert alert-error" id="form-errors"><i class="fas fa-exclamation-circle"></i> <?= e($error_msg) ?></div>
<?php endif; ?>

<div class="complaint-form-card">
  <div class="complaint-form-header">
    <div class="complaint-form-icon"><i class="fas fa-file-pen"></i></div>
    <div>
      <h2 style="color:var(--text);font-size:1.2rem">New Complaint</h2>
      <p style="font-size:0.85rem">Fill in the details of the issue you're experiencing</p>
    </div>
  </div>

  <div class="complaint-form-body">
    <form id="complaint-form" action="" method="POST" enctype="multipart/form-data">

      <div class="form-group">
        <label class="form-label">Complaint Title <span class="required">*</span></label>
        <input type="text" id="complaint-title" name="title" class="form-control"
               placeholder="e.g. Fan not working in room A-101"
               value="<?= e($_POST['title'] ?? '') ?>" required maxlength="200">
        <div class="form-hint">Be specific – mention room/location if possible</div>
      </div>

      <!-- Category selection -->
      <div class="form-group">
        <label class="form-label">Category <span class="required">*</span></label>
        <div class="category-grid">
          <?php foreach ($categories as $cat): 
            $checked = (($_POST['category_id'] ?? '') == $cat['category_id']);
          ?>
          <label class="category-option <?= $checked ? 'selected' : '' ?>">
            <input type="radio" name="category_id" value="<?= $cat['category_id'] ?>" <?= $checked ? 'checked' : '' ?> required>
            <i class="fas <?= e($cat['icon']) ?>"></i>
            <span><?= e($cat['name']) ?></span>
          </label>
          <?php endforeach; ?>
        </div>
      </div>

      <!-- Priority -->
      <div class="form-group">
        <label class="form-label">Priority <span class="required">*</span></label>
        <div class="priority-grid">
          <?php
          $priorities = ['Low','Medium','High','Urgent'];
          $prio_sub = ['Minor inconvenience','Needs attention','Serious issue','Immediate action'];
          foreach ($priorities as $i => $p):
            $checked = (($_POST['priority'] ?? 'Medium') === $p);
          ?>
          <label class="priority-option <?= $checked ? 'selected' : '' ?>" data-priority="<?= $p ?>">
            <input type="radio" name="priority" value="<?= $p ?>" <?= $checked ? 'checked' : '' ?>>
            <div class="p-dot"></div>
            <span><?= $p ?></span>
          </label>
          <?php endforeach; ?>
        </div>
      </div>

      
      <!-- Description (optional)-->
        <div class="form-group">
          <label class="form-label">Description</label>
            <textarea id="complaint-description" name="description" class="form-control"
            placeholder="Describe the issue in detail..."
            data-max-chars="1000"><?= e($_POST['description'] ?? '') ?></textarea>
        </div>

      <!-- Worker category (optional) -->
      <div class="form-group">
        <label class="form-label">Suggested Worker Type <span style="color:var(--text-dim)">(optional)</span></label>
        <select name="worker_category_id" class="form-select">
          <option value="">Let admin decide</option>
          <?php foreach ($worker_cats as $wc): ?>
            <option value="<?= $wc['worker_cat_id'] ?>" <?= (($_POST['worker_category_id'] ?? '') == $wc['worker_cat_id']) ? 'selected' : '' ?>>
              <?= e($wc['name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
        <div class="form-hint">Helps admin assign the right worker faster</div>
      </div>

      <!-- Image upload -->
      <div class="form-group">
        <label class="form-label">Attach Photo <span style="color:var(--text-dim)">(optional)</span></label>
        <div class="upload-area">
          <input type="file" name="image" id="complaint-image" accept="image/*">
          <div class="upload-icon"><i class="fas fa-camera"></i></div>
          <p style="font-size:0.85rem;color:var(--text-muted);margin-top:4px">Click or drag an image here</p>
          <p style="font-size:0.78rem;color:var(--text-dim)">JPG, PNG, GIF, WEBP — max 5MB</p>
        </div>
        <img id="image-preview" class="img-preview" src="" alt="Preview">
      </div>

      <div style="display:flex;gap:12px;justify-content:flex-end;flex-wrap:wrap;margin-top:24px">
        <a href="<?= BASE_URL ?>/student/dashboard.php" class="btn btn-outline">
          <i class="fas fa-times"></i> Cancel
        </a>
        <button type="submit" class="btn btn-primary btn-lg">
          <i class="fas fa-paper-plane"></i> Submit Complaint
        </button>
      </div>
    </form>
  </div>
</div>
<?php endif; ?>

<?php render_layout_end(); ?>
