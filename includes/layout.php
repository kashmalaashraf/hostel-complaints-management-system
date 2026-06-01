<?php
// ============================================================
// Shared sidebar layout helper
// ============================================================
// Usage: include from any dashboard page
// Requires: $page_title, $nav_items array
// ============================================================

function render_layout_start(string $page_title, array $nav_items, string $page_sub = '') {
    global $_SESSION;
    $role = $_SESSION['role'] ?? 'student';
    $name = $_SESSION['name'] ?? 'User';
    $initials = implode('', array_map(fn($w) => strtoupper($w[0]), array_slice(explode(' ', $name), 0, 2)));
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($page_title) ?> – HCMS</title>
  <meta name="description" content="Hostel Complaints Management System – <?= htmlspecialchars($page_title) ?>">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Outfit:wght@400;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/main.css">
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/dashboard.css">
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/complaint.css">
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
</head>
<body class="role-<?= $role ?>">
<div class="app-layout">

  <!-- SIDEBAR -->
  <aside class="sidebar" id="sidebar">
    <div class="sidebar-brand">
      <div class="brand-logo" style="background:transparent;box-shadow:none;"><img src="<?= BASE_URL ?>/assets/img/logo.png" alt="HCMS Logo" style="width:100%;height:100%;object-fit:contain;border-radius:10px;"></div>
      <div class="brand-text">
        <h3>HCMS</h3>
        <span>Hostel Management</span>
      </div>
    </div>

    <nav class="sidebar-nav">
<?php foreach ($nav_items as $group => $items): ?>
      <div class="nav-section-label"><?= htmlspecialchars($group) ?></div>
<?php foreach ($items as $item): 
  $isActive = (basename($_SERVER['PHP_SELF']) === basename($item['href']));
  $badge = isset($item['badge']) && $item['badge'] > 0
    ? '<span class="nav-badge">' . $item['badge'] . '</span>' : '';
?>
      <a href="<?= $item['href'] ?>" class="nav-item <?= $isActive ? 'active' : '' ?>">
        <i class="<?= htmlspecialchars($item['icon']) ?>"></i>
        <span><?= htmlspecialchars($item['label']) ?></span>
        <?= $badge ?>
      </a>
<?php endforeach; endforeach; ?>
    </nav>

    <div class="sidebar-user">
      <div class="user-avatar"><?= $initials ?></div>
      <div class="user-info">
        <div class="name"><?= htmlspecialchars($name) ?></div>
        <div class="role-label"><?= role_label($role) ?></div>
      </div>
      <a href="<?= BASE_URL ?>/logout.php" class="btn btn-icon btn-outline" data-tooltip="Logout" title="Logout">
        <i class="fas fa-sign-out-alt"></i>
      </a>
    </div>
  </aside>

  <!-- MAIN CONTENT -->
  <div class="main-content" id="main-content">
    <!-- TOP HEADER -->
    <header class="top-header">
      <button class="header-toggle-btn" id="sidebar-toggle" title="Toggle sidebar">
        <i class="fas fa-bars"></i>
      </button>
      <div class="header-title">
        <h2><?= htmlspecialchars($page_title) ?></h2>
        <?php if ($page_sub): ?><p><?= htmlspecialchars($page_sub) ?></p><?php endif; ?>
      </div>
      <div class="header-actions">
        <span class="badge badge-primary fs-xs"><?= role_label($role) ?></span>
        <a href="<?= BASE_URL ?>/logout.php" class="btn btn-outline btn-sm">
          <i class="fas fa-sign-out-alt"></i> <span>Logout</span>
        </a>
      </div>
    </header>

    <div class="page-content animate-fade-in">
<?php
}

function render_layout_end() {
?>
    </div><!-- .page-content -->
  </div><!-- .main-content -->
</div><!-- .app-layout -->

<script src="<?= BASE_URL ?>/assets/js/main.js"></script>
<script src="<?= BASE_URL ?>/assets/js/dashboard.js"></script>
<script src="<?= BASE_URL ?>/assets/js/form.js"></script>
</body>
</html>
<?php
}
