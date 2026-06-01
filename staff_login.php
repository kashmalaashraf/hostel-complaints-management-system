<?php
// ============================================================
// Staff Login Page
// ============================================================
require_once 'config/db.php';
require_once 'includes/auth.php';

if (session_status() === PHP_SESSION_NONE) session_start();
if (is_logged_in()) redirect_to_dashboard();

$error = '';
if (isset($_SESSION['login_error'])) {
    $error = $_SESSION['login_error'];
    unset($_SESSION['login_error']);
}
$success = '';
if (isset($_SESSION['login_success'])) {
    $success = $_SESSION['login_success'];
    unset($_SESSION['login_success']);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Staff Login – HCMS</title>
  <meta name="description" content="Staff login to the Hostel Complaints Management System">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Outfit:wght@400;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/main.css">
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/auth.css">
</head>
<body>
<div class="auth-page">

  <!-- Left decorative panel -->
  <div class="auth-panel">
    <div class="auth-panel-content">
      <div class="auth-logo"><img src="<?= BASE_URL ?>/assets/img/logo.png" alt="HCMS Logo" style="width:56px;height:56px;object-fit:contain;border-radius:12px;"></div>
      <h1>Staff Portal</h1>
      <p>Manage and resolve hostel complaints with speed and transparency.</p>
      <div class="auth-features">
        <div class="auth-feature-item">
          <div><i class="fas fa-tasks"></i></div>
          Efficient task assignment and tracking
        </div>
        <div class="auth-feature-item">
          <div><i class="fas fa-chart-line"></i></div>
          Detailed performance analytics
        </div>
        <div class="auth-feature-item">
          <div><i class="fas fa-clock"></i></div>
          SLA-driven resolution process
        </div>
      </div>
    </div>
  </div>

  <!-- Right form panel -->
  <div class="auth-form-panel">
    <div class="auth-header">
      <a href="<?= BASE_URL ?>/" class="back-link"><i class="fas fa-arrow-left"></i> Back to Home</a>
      <h2>Staff Login</h2>
      <p>Sign in to your staff account to continue</p>
    </div>

    <?php if ($error): ?>
      <div class="alert alert-error" data-auto-dismiss="5000">
        <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?>
      </div>
    <?php endif; ?>

    <?php if ($success): ?>
      <div class="alert alert-success" data-auto-dismiss="4000">
        <i class="fas fa-check-circle"></i> <?= htmlspecialchars($success) ?>
      </div>
    <?php endif; ?>

    <form class="auth-form" id="login-form" action="<?= BASE_URL ?>/actions/login_action.php" method="POST">
      <input type="hidden" name="login_type" value="staff">
      
      <div class="form-group">
        <label class="form-label" for="email">Staff Email <span class="required">*</span></label>
        <div class="input-group">
          <i class="fas fa-envelope input-icon"></i>
          <input type="email" id="email" name="email" class="form-control"
                 placeholder="staff@hostel.com" required autocomplete="email"
                 value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
        </div>
      </div>

      <div class="form-group">
        <label class="form-label" for="password">Password <span class="required">*</span></label>
        <div class="input-group">
          <i class="fas fa-lock input-icon"></i>
          <input type="password" id="password" name="password" class="form-control"
                 placeholder="Enter your password" required autocomplete="current-password">
          <i class="fas fa-eye input-icon-right toggle-password" data-target="password" id="toggle-pass"></i>
        </div>
      </div>

      <button type="submit" class="btn btn-primary" id="login-btn">
        <i class="fas fa-sign-in-alt"></i> Staff Sign In
      </button>
    </form>

    <div class="auth-footer">
      Are you a student? <a href="<?= BASE_URL ?>/login.php"><strong>Student Login</strong></a> &nbsp;·&nbsp;
      <a href="<?= BASE_URL ?>/track.php">Track a complaint</a>
    </div>
  </div>

</div>
<script src="<?= BASE_URL ?>/assets/js/main.js"></script>
<script src="<?= BASE_URL ?>/assets/js/form.js"></script>
</body>
</html>
