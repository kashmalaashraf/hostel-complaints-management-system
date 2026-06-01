<?php
// ============================================================
// Login Action Handler
// ============================================================
require_once '../config/db.php';
require_once '../includes/auth.php';

if (session_status() === PHP_SESSION_NONE) session_start();

$login_type = $_POST['login_type'] ?? 'student';
$redirect_url = ($login_type === 'staff') ? '/staff_login.php' : '/login.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . $redirect_url);
    exit();
}

$email = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

if (empty($email) || empty($password)) {
    $_SESSION['login_error'] = 'Please enter both email and password.';
    header('Location: ' . BASE_URL . $redirect_url);
    exit();
}

// Fetch user by email
$stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND is_active = 1 LIMIT 1");
$stmt->execute([$email]);
$user = $stmt->fetch();

if (!$user || !password_verify($password, $user['password'])) {
    $_SESSION['login_error'] = 'Invalid email or password. Please try again.';
    header('Location: ' . BASE_URL . $redirect_url);
    exit();
}

// Role check based on login portal
if ($login_type === 'student' && $user['role'] !== 'student') {
    $_SESSION['login_error'] = 'This portal is for students. Please use the Staff Login.';
    header('Location: ' . BASE_URL . '/login.php');
    exit();
}

if ($login_type === 'staff' && $user['role'] === 'student') {
    $_SESSION['login_error'] = 'This portal is for staff. Please use the Student Login.';
    header('Location: ' . BASE_URL . '/staff_login.php');
    exit();
}

// Regenerate session to prevent fixation
session_regenerate_id(true);

// Set session
$_SESSION['user_id']  = $user['user_id'];
$_SESSION['username'] = $user['username'];
$_SESSION['name']     = $user['name'];
$_SESSION['email']    = $user['email'];
$_SESSION['role']     = $user['role'];
$_SESSION['hostel_id'] = $user['hostel_id'];

redirect_to_dashboard();
