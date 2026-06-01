<?php
// ============================================================
// Register Action Handler
// ============================================================
require_once '../config/db.php';
require_once '../includes/auth.php';

if (session_status() === PHP_SESSION_NONE) session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/register.php');
    exit();
}

$name           = trim($_POST['name'] ?? '');
$username       = trim($_POST['username'] ?? '');
$email          = trim($_POST['email'] ?? '');
$hostel_id      = (int)($_POST['hostel_id'] ?? 0);
$room_number    = trim($_POST['room_number'] ?? '');
$ag_number      = trim($_POST['ag_number'] ?? '');
$phone          = trim($_POST['phone'] ?? '');
$password       = $_POST['password'] ?? '';
$confirm_pass   = $_POST['confirm_password'] ?? '';

// Validation
if (empty($name) || empty($username) || empty($email) || !$hostel_id || empty($room_number) || empty($ag_number) || empty($password)) {
    $_SESSION['reg_error'] = 'All required fields must be filled.';
    header('Location: ' . BASE_URL . '/register.php');
    exit();
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $_SESSION['reg_error'] = 'Invalid email address.';
    header('Location: ' . BASE_URL . '/register.php');
    exit();
}

if (strlen($password) < 6) {
    $_SESSION['reg_error'] = 'Password must be at least 6 characters.';
    header('Location: ' . BASE_URL . '/register.php');
    exit();
}

if ($password !== $confirm_pass) {
    $_SESSION['reg_error'] = 'Passwords do not match.';
    header('Location: ' . BASE_URL . '/register.php');
    exit();
}

// Check uniqueness
$stmt = $pdo->prepare("SELECT user_id FROM users WHERE username = ? OR email = ?");
$stmt->execute([$username, $email]);
if ($stmt->fetch()) {
    $_SESSION['reg_error'] = 'Username or email already exists. Please choose a different one.';
    header('Location: ' . BASE_URL . '/register.php');
    exit();
}

// Insert user (role = student)
$hashed = password_hash($password, PASSWORD_DEFAULT);
$stmt = $pdo->prepare(
    "INSERT INTO users (name, email, username, password, role, hostel_id, room_number, ag_number, phone)
     VALUES (?, ?, ?, ?, 'student', ?, ?, ?, ?)"
);
$stmt->execute([$name, $email, $username, $hashed, $hostel_id, $room_number, $ag_number, $phone]);

$_SESSION['login_success'] = 'Account created successfully! Please log in.';
header('Location: ' . BASE_URL . '/login.php');
exit();
