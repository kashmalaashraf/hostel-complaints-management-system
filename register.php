<?php
// ============================================================
// Student Registration
// ============================================================
require_once 'config/db.php';
require_once 'includes/auth.php';

if (session_status() === PHP_SESSION_NONE) session_start();
if (is_logged_in()) redirect_to_dashboard();

// Load hostels for dropdown
$hostels = $pdo->query("SELECT * FROM hostels ORDER BY name")->fetchAll();

$error = '';
if (isset($_SESSION['reg_error'])) { $error = $_SESSION['reg_error']; unset($_SESSION['reg_error']); }
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Register – HCMS</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Outfit:wght@400;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/main.css">
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/auth.css">
</head>
<body>
<div class="auth-page">

  <div class="auth-panel">
    <div class="auth-panel-content">
      <div class="auth-logo"><img src="<?= BASE_URL ?>/assets/img/logo.png" alt="HCMS Logo" style="width:56px;height:56px;object-fit:contain;border-radius:12px;"></div>
      <h1>Create Your Account</h1>
      <p>Register as a student to start submitting and tracking hostel maintenance complaints.</p>
      <div class="auth-features" style="margin-top:36px">
        <div class="auth-feature-item"><div><i class="fas fa-id-card"></i></div>Get a unique Complaint ID for each issue</div>
        <div class="auth-feature-item"><div><i class="fas fa-bell"></i></div>Email notifications when resolved</div>
        <div class="auth-feature-item"><div><i class="fas fa-history"></i></div>Full complaint history & status trail</div>
      </div>
    </div>
  </div>

  <div class="auth-form-panel">
    <div class="auth-header">
      <a href="<?= BASE_URL ?>/" class="back-link"><i class="fas fa-arrow-left"></i> Back to Home</a>
      <h2>Student Registration</h2>
      <p>Fill in your details to create an account</p>
    </div>

    <?php if ($error): ?>
      <div class="alert alert-error" data-auto-dismiss="6000">
        <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error) ?>
      </div>
    <?php endif; ?>

    

    <form action="<?= BASE_URL ?>/actions/register_action.php" method="POST" id="reg-form">
      
      <div class="form-row">
        <div class="form-group">
          <label class="form-label" for="reg-name">Full Name <span class="required">*</span></label>
          <div class="input-group">
            <i class="fas fa-user input-icon"></i>
            <input type="text" id="reg-name" name="name" class="form-control"
                   placeholder="Your full name" required
                   value="<?= htmlspecialchars($_POST['name'] ?? '') ?>">
          </div>
        </div>
        <div class="form-group">
          <label class="form-label" for="reg-username">Username <span class="required">*</span></label>
          <div class="input-group">
            <i class="fas fa-at input-icon"></i>
            <input type="text" id="reg-username" name="username" class="form-control"
                   placeholder="Choose a username" required
                   value="<?= htmlspecialchars($_POST['username'] ?? '') ?>">
          </div>
        </div>
      </div>

      <div class="form-group">
        <label class="form-label" for="reg-email">Email Address <span class="required">*</span></label>
        <div class="input-group">
          <i class="fas fa-envelope input-icon"></i>
          <input type="email" id="reg-email" name="email" class="form-control"
                 placeholder="your@email.com" required
                 value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
        </div>
      </div>

      <div class="form-row">
        <div class="form-group">
          <label class="form-label" for="reg-hostel">Hostel <span class="required">*</span></label>
          <div class="input-group">
            <i class="fas fa-building input-icon"></i>
            <select id="reg-hostel" name="hostel_id" class="form-select" required style="padding-left:40px">
              <option value="">Select hostel</option>
              <?php foreach ($hostels as $h): ?>
                <option value="<?= $h['hostel_id'] ?>" <?= (($_POST['hostel_id'] ?? '') == $h['hostel_id']) ? 'selected' : '' ?>>
                  <?= htmlspecialchars($h['name']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
        <div class="form-group">
          <label class="form-label" for="reg-room">Room Number <span class="required">*</span></label>
          <div class="input-group">
            <i class="fas fa-door-open input-icon"></i>
            <input type="text" id="reg-room" name="room_number" class="form-control"
                   placeholder="e.g. A-101" required
                   value="<?= htmlspecialchars($_POST['room_number'] ?? '') ?>">
          </div>
        </div>
      </div>

      <div class="form-group">
        <label class="form-label" for="reg-ag">AG Number <span class="required">*</span></label>
        <div class="input-group">
          <i class="fas fa-id-badge input-icon"></i>
          <input type="text" id="reg-ag" name="ag_number" class="form-control"
                 placeholder="Enter your AG Number" required
                 value="<?= htmlspecialchars($_POST['ag_number'] ?? '') ?>">
        </div>
      </div>

      <div class="form-group">
        <label class="form-label" for="reg-phone">Phone Number</label>
        <div class="input-group">
          <i class="fas fa-phone input-icon"></i>
          <input type="tel" id="reg-phone" name="phone" class="form-control"
                 placeholder="10-digit phone number"
                 value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>">
        </div>
      </div>

      <div class="form-row">
        <div class="form-group">
          <label class="form-label" for="reg-password">Password <span class="required">*</span></label>
          <div class="input-group">
            <i class="fas fa-lock input-icon"></i>
            <input type="password" id="reg-password" name="password" class="form-control"
                   placeholder="Min. 6 characters" required minlength="6">
            <i class="fas fa-eye input-icon-right toggle-password" data-target="reg-password"></i>
          </div>
        </div>
        <div class="form-group">
          <label class="form-label" for="reg-confirm">Confirm Password <span class="required">*</span></label>
          <div class="input-group">
            <i class="fas fa-lock input-icon"></i>
            <input type="password" id="reg-confirm" name="confirm_password" class="form-control"
                   placeholder="Repeat password" required>
          </div>
        </div>
      </div>

      <button type="submit" class="btn btn-primary" style="width:100%;padding:12px;justify-content:center;margin-top:4px">
        <i class="fas fa-user-plus"></i> Create Account
      </button>
    </form>

    <div class="auth-footer">
      Already have an account? <a href="<?= BASE_URL ?>/login.php">Sign in</a>
    </div>
  </div>

</div>
<script src="<?= BASE_URL ?>/assets/js/main.js"></script>
<script src="<?= BASE_URL ?>/assets/js/form.js"></script>
<script>
  // Client-side password match
  document.getElementById('reg-form').addEventListener('submit', function(e) {
    const p1 = document.getElementById('reg-password').value;
    const p2 = document.getElementById('reg-confirm').value;
    if (p1 !== p2) {
      e.preventDefault();
      alert('Passwords do not match!');
    }
  });
</script>
</body>
</html>
