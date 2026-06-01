<?php
// ============================================================
// Mail / SMTP Configuration
// ============================================================
// Fill in your Gmail (or other SMTP) credentials below.
// For Gmail you MUST use an App Password (not your account password):
//   Google Account → Security → 2-Step Verification → App Passwords
//   Open this link on your browser ==> https://myaccount.google.com/apppasswords
// ============================================================

define('MAIL_HOST', 'smtp.gmail.com');
define('MAIL_PORT', 587);
define('MAIL_ENCRYPTION', 'tls');
define('MAIL_USERNAME', '"your_email@gmail.com');   // ← your Gmail address
define('MAIL_PASSWORD', 'your_app_password');       // ← your 16-char App Password(without spaces)
define('MAIL_FROM_EMAIL', '');    // Sender email (same as username for Gmail)
define('MAIL_FROM_NAME', 'Hostel Complaints Management System');