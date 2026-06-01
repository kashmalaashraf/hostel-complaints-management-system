<?php
// ============================================================
// Landing Page / Index
// ============================================================
require_once 'config/db.php';
require_once 'includes/auth.php';

if (session_status() === PHP_SESSION_NONE) session_start();

// Redirect already-logged-in users
if (is_logged_in()) {
    redirect_to_dashboard();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>HCMS – Hostel Complaints Management System</title>
  <meta name="description" content="A modern platform to track and resolve hostel maintenance complaints efficiently.">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Outfit:wght@400;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/main.css">
  <style>
    :root { --header-h: 68px; }
    .landing-nav {
      position: fixed; top: 0; left: 0; right: 0;
      height: var(--header-h);
      background: rgba(15,23,42,0.85);
      backdrop-filter: blur(12px);
      border-bottom: 1px solid var(--border);
      display: flex; align-items: center;
      padding: 0 40px; gap: 24px;
      z-index: 100;
    }
    .landing-nav .nav-logo {
      display: flex; align-items: center; gap: 12px;
      font-size: 1.1rem; font-weight: 700; color: var(--text);
    }
    .landing-nav .logo-icon {
      width: 36px; height: 36px;
      background: linear-gradient(135deg, var(--primary), var(--secondary));
      border-radius: 9px;
      display: flex; align-items: center; justify-content: center;
      font-size: 1rem;
    }
    .landing-nav .nav-links { margin-left: auto; display: flex; gap: 12px; }

    .hero {
      min-height: 100vh;
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      text-align: center;
      padding: 100px 40px 60px;
      position: relative;
      overflow: hidden;
    }
    .hero::before {
      content: '';
      position: absolute;
      width: 800px; height: 800px;
      background: radial-gradient(circle, rgba(79,70,229,0.12) 0%, transparent 65%);
      top: 50%; left: 50%;
      transform: translate(-50%, -50%);
      pointer-events: none;
    }
    .hero-badge {
      display: inline-flex; align-items: center; gap: 8px;
      background: rgba(79,70,229,0.12);
      border: 1px solid rgba(79,70,229,0.3);
      padding: 6px 16px;
      border-radius: 99px;
      font-size: 0.82rem;
      font-weight: 600;
      color: var(--primary-light);
      margin-bottom: 28px;
      animation: fadeIn 0.6s ease;
    }
    .hero h1 {
      font-size: clamp(2rem, 5vw, 3.5rem);
      max-width: 700px;
      margin: 0 auto 20px;
      line-height: 1.15;
      background: linear-gradient(135deg, #F1F5F9 0%, #94A3B8 100%);
      -webkit-background-clip: text;
      -webkit-text-fill-color: transparent;
      background-clip: text;
      animation: fadeIn 0.6s ease 0.1s both;
    }
    .hero p {
      font-size: clamp(0.95rem, 2vw, 1.1rem);
      max-width: 520px;
      margin: 0 auto 40px;
      color: var(--text-muted);
      line-height: 1.8;
      animation: fadeIn 0.6s ease 0.2s both;
    }
    .hero-buttons {
      display: flex; gap: 14px; flex-wrap: wrap; justify-content: center;
      animation: fadeIn 0.6s ease 0.3s both;
    }
    .hero-buttons .btn-lg {
      padding: 14px 32px; font-size: 0.95rem;
    }

    /* Track bar */
    .track-bar {
      background: var(--surface);
      border: 1px solid var(--border);
      border-radius: var(--radius-xl);
      padding: 10px 10px 10px 20px;
      display: flex; align-items: center; gap: 12px;
      max-width: 480px;
      margin: 40px auto 0;
      animation: fadeIn 0.6s ease 0.4s both;
    }
    .track-bar i { color: var(--text-dim); }
    .track-bar input {
      flex: 1;
      background: none; border: none; outline: none;
      color: var(--text); font-size: 0.95rem;
      font-family: 'Inter', sans-serif;
    }
    .track-bar input::placeholder { color: var(--text-dim); }

    /* Features section */
    .features-section {
      padding: 80px 40px;
      max-width: 1200px;
      margin: 0 auto;
    }
    .features-section h2 {
      text-align: center;
      margin-bottom: 12px;
    }
    .features-section > p {
      text-align: center;
      margin-bottom: 56px;
    }
    .features-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
      gap: 24px;
    }
    .feature-card {
      background: var(--card);
      border: 1px solid var(--border);
      border-radius: var(--radius-lg);
      padding: 28px;
      transition: var(--transition);
    }
    .feature-card:hover {
      border-color: var(--primary-light);
      transform: translateY(-4px);
      box-shadow: 0 12px 36px rgba(79,70,229,0.15);
    }
    .feature-icon {
      width: 52px; height: 52px;
      border-radius: var(--radius-sm);
      display: flex; align-items: center; justify-content: center;
      font-size: 1.3rem;
      margin-bottom: 16px;
    }
    .feature-card h3 { font-size: 1rem; margin-bottom: 8px; }
    .feature-card p { font-size: 0.875rem; }

    /* Role cards */
    .roles-section {
      background: var(--surface);
      border-top: 1px solid var(--border);
      border-bottom: 1px solid var(--border);
      padding: 80px 40px;
    }
    .roles-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
      gap: 16px;
      max-width: 1000px;
      margin: 40px auto 0;
    }
    .role-card-hero {
      background: var(--card);
      border: 1px solid var(--border);
      border-radius: var(--radius);
      padding: 24px 16px;
      text-align: center;
      transition: var(--transition);
    }
    .role-card-hero:hover { border-color: var(--border-light); transform: translateY(-2px); }
    .role-card-hero i {
      font-size: 1.8rem;
      margin-bottom: 12px;
      color: var(--primary-light);
    }
    .role-card-hero h4 { font-size: 0.9rem; margin-bottom: 6px; }
    .role-card-hero p { font-size: 0.78rem; }

    /* Footer */
    .landing-footer {
      text-align: center;
      padding: 32px 40px;
      border-top: 1px solid var(--border);
      font-size: 0.82rem;
      color: var(--text-dim);
    }

    @media (max-width: 600px) {
      .landing-nav { padding: 0 20px; }
      .hero { padding: 80px 20px 40px; }
      .features-section, .roles-section { padding: 60px 20px; }
      .track-bar { margin: 24px 20px 0; }
    }
  </style>
</head>
<body>

<!-- NAV -->
<nav class="landing-nav">
  <div class="nav-logo">
    <div class="logo-icon" style="background:transparent;"><img src="<?= BASE_URL ?>/assets/img/logo.png" alt="HCMS Logo" style="width:100%;height:100%;object-fit:contain;border-radius:9px;"></div>
    HCMS
  </div>
  <div class="nav-links">
    <a href="<?= BASE_URL ?>/track.php" class="btn btn-outline btn-sm">
      <i class="fas fa-search"></i> Track Complaint
    </a>
    <a href="<?= BASE_URL ?>/login.php" class="btn btn-primary btn-sm">
      <i class="fas fa-sign-in-alt"></i> Login
    </a>
  </div>
</nav>

<!-- HERO -->
<section class="hero">
  <div class="hero-badge"><i class="fas fa-shield-halved"></i> Secure & Transparent</div>
  <h1>Hostel Complaints Management System</h1>
  <p>Submit, track, and resolve hostel maintenance issues with complete transparency, real-time status updates, and role-based management.</p>
  <div class="hero-buttons">
    <a href="<?= BASE_URL ?>/register.php" class="btn btn-primary btn-lg">
      <i class="fas fa-user-plus"></i> Register as Student
    </a>
    <a href="<?= BASE_URL ?>/login.php" class="btn btn-outline btn-lg">
      <i class="fas fa-sign-in-alt"></i> Staff Login
    </a>
  </div>

  <!-- Quick Track -->
  <form class="track-bar" action="<?= BASE_URL ?>/track.php" method="GET">
    <i class="fas fa-search"></i>
    <input type="text" name="id" placeholder="Enter Complaint ID (e.g. HCMS-20250001)" maxlength="20">
    <button type="submit" class="btn btn-primary btn-sm">
      <i class="fas fa-arrow-right"></i>
    </button>
  </form>
</section>

<!-- FEATURES -->
<section class="features-section stagger-children">
  <h2>Everything You Need</h2>
  <p>A complete system for students and hostel administration staff.</p>
  <div class="features-grid">
    <div class="feature-card animate-fade-in">
      <div class="feature-icon" style="background:rgba(79,70,229,0.15);color:var(--primary-light)">
        <i class="fas fa-file-pen"></i>
      </div>
      <h3>Easy Complaint Submission</h3>
      <p>Students can submit complaints with photos, priority levels, and category selection in seconds.</p>
    </div>
    <div class="feature-card animate-fade-in">
      <div class="feature-icon" style="background:rgba(6,182,212,0.15);color:var(--accent)">
        <i class="fas fa-route"></i>
      </div>
      <h3>Real-Time Tracking</h3>
      <p>Track your complaint status using a unique ID without even logging in. Full history with timestamps.</p>
    </div>
    <div class="feature-card animate-fade-in">
      <div class="feature-icon" style="background:rgba(16,185,129,0.15);color:var(--success)">
        <i class="fas fa-envelope-circle-check"></i>
      </div>
      <h3>Email Verification</h3>
      <p>Students get notified when complaints are resolved and can verify or reopen from their portal.</p>
    </div>
    <div class="feature-card animate-fade-in">
      <div class="feature-icon" style="background:rgba(245,158,11,0.15);color:var(--warning)">
        <i class="fas fa-triangle-exclamation"></i>
      </div>
      <h3>Auto Escalation</h3>
      <p>Complaints not resolved in 3 days automatically escalate up the management chain.</p>
    </div>
    <div class="feature-card animate-fade-in">
      <div class="feature-icon" style="background:rgba(124,58,237,0.15);color:#A78BFA">
        <i class="fas fa-users-gear"></i>
      </div>
      <h3>Role-Based Access</h3>
      <p>5 distinct roles: Student, Attendant, Assistant Superintendent, Hall Warden, and Superintendent.</p>
    </div>
    <div class="feature-card animate-fade-in">
      <div class="feature-icon" style="background:rgba(239,68,68,0.15);color:var(--danger)">
        <i class="fas fa-chart-pie"></i>
      </div>
      <h3>Analytics Dashboard</h3>
      <p>Warden's dashboard with full stats: pending, resolved, escalated, by hostel, by category.</p>
    </div>
  </div>
</section>

<footer class="landing-footer">
  &copy; <?= date('Y') ?> Hostel Complaints Management System &nbsp;·&nbsp;
  <a href="<?= BASE_URL ?>/track.php">Track Complaint</a> &nbsp;·&nbsp;
  <a href="<?= BASE_URL ?>/login.php">Login</a>
</footer>

<script src="<?= BASE_URL ?>/assets/js/main.js"></script>
</body>
</html>
