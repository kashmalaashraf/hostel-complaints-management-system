<?php
// ============================================================
// Login Page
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
  <title>Login – HCMS</title>
  <meta name="description" content="Login to the Hostel Complaints Management System">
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
      <h1>Hostel Complaints Management</h1>
      <p>A transparent, role-based platform to resolve hostel maintenance issues efficiently and on time.</p>
      <div class="auth-features">
        <div class="auth-feature-item">
          <div><i class="fas fa-bolt"></i></div>
          Fast complaint submission with photo uploads
        </div>
        <div class="auth-feature-item">
          <div><i class="fas fa-route"></i></div>
          Real-time status tracking by complaint ID
        </div>
        <div class="auth-feature-item">
          <div><i class="fas fa-triangle-exclamation"></i></div>
          Auto-escalation after 3 days of inactivity
        </div>
        <div class="auth-feature-item">
          <div><i class="fas fa-envelope-circle-check"></i></div>
          Email verification for resolved complaints
        </div>
      </div>
    </div>
  </div>

  <!-- Right form panel -->
  <div class="auth-form-panel">
    <div class="auth-header">
      <a href="<?= BASE_URL ?>/" class="back-link"><i class="fas fa-arrow-left"></i> Back to Home</a>
      <h2>Student Login</h2>
      <p>Sign in to your student account to continue</p>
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

    <?php if (isset($_GET['error']) && $_GET['error'] === 'unauthorized'): ?>
      <div class="alert alert-warning" data-auto-dismiss="5000">
        <i class="fas fa-lock"></i> Access denied. Please login with appropriate credentials.
      </div>
    <?php endif; ?>

    <form class="auth-form" id="login-form" action="<?= BASE_URL ?>/actions/login_action.php" method="POST">
      <input type="hidden" name="login_type" value="student">
      
      <div class="form-group">
        <label class="form-label" for="email">Email Address <span class="required">*</span></label>
        <div class="input-group">
          <i class="fas fa-envelope input-icon"></i>
          <input type="email" id="email" name="email" class="form-control"
                 placeholder="name@hostel.com" required autocomplete="email"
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
        <i class="fas fa-sign-in-alt"></i> Sign In
      </button>
    </form>

    <!-- <div class="divider">Default Test Accounts</div>

    <div style="background:rgba(255,255,255,0.03);border:1px solid var(--border);border-radius:var(--radius-sm);padding:14px;font-size:0.8rem;">
      <div style="display:grid;grid-template-columns:1fr 1fr;gap:6px;color:var(--text-muted)">
        <div><strong style="color:var(--text)">student@hostel.com</strong> / student123</div>
        <div><strong style="color:var(--text)">attendant@hostel.com</strong> / attendant123</div>
        <div><strong style="color:var(--text)">munshi@hostel.com</strong> / munshi123</div>
        <div><strong style="color:var(--text)">asst@hostel.com</strong> / ass123</div>
        <div><strong style="color:var(--text)">warden@hostel.com</strong> / warden123</div>
        <div><strong style="color:var(--text)">super@hostel.com</strong> / super123</div>
      </div>
    </div> -->

    <div class="auth-footer">
      New student? <a href="<?= BASE_URL ?>/register.php">Create an account</a> &nbsp;·&nbsp;
      <a href="<?= BASE_URL ?>/track.php">Track a complaint</a><br><br>
      Are you a staff member? <a href="<?= BASE_URL ?>/staff_login.php"><strong>Staff Login</strong></a>
    </div>
  </div>

</div>
<script src="<?= BASE_URL ?>/assets/js/main.js"></script>
<script src="<?= BASE_URL ?>/assets/js/form.js"></script>
</body>
</html>
