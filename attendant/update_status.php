<?php
// Attendant: update_status.php also handles via actions/update_status.php
// This file handles local redirects from attendant dashboard
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

if (session_status() === PHP_SESSION_NONE) session_start();
require_role('attendant');

// If not POST, redirect to dashboard
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/attendant/dashboard.php');
    exit();
}

$cid     = (int)($_POST['complaint_id'] ?? 0);
$status  = $_POST['status'] ?? '';
$remarks = trim($_POST['remarks'] ?? '');
$uid     = current_user_id();

$allowed = ['In-Progress', 'Resolved'];
if (!in_array($status, $allowed) || !$cid) {
    header('Location: ' . BASE_URL . '/attendant/dashboard.php');
    exit();
}

$stmt = $pdo->prepare("SELECT * FROM complaints WHERE complaint_id = ? AND assigned_to_attendant = ?");
$stmt->execute([$cid, $uid]);
$c = $stmt->fetch();

if ($c) {
    update_complaint_status($pdo, $cid, $status, $uid, $remarks ?: "Status updated to $status");
    if ($status === 'Resolved') {
        $student = $pdo->prepare("SELECT name, email FROM users WHERE user_id = ?");
        $student->execute([$c['user_id']]);
        $student_data = $student->fetch();
        if ($student_data) send_verification_email($pdo, $c, $student_data);
    }
}

header('Location: ' . BASE_URL . '/attendant/dashboard.php');
exit();
