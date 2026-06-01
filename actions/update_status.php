<?php
// ============================================================
// Generic Update Status Action
// ============================================================
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

if (session_status() === PHP_SESSION_NONE) session_start();
require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/login.php');
    exit();
}

$cid     = (int)($_POST['complaint_id'] ?? 0);
$status  = $_POST['status'] ?? '';
$remarks = trim($_POST['remarks'] ?? '');
$uid     = current_user_id();
$role    = current_role();

// Valid statuses
$allowed = ['In-Progress','Resolved','Closed','Reopened','Escalated','Assigned_AS','Assigned_Attendant'];
if (!$cid || !in_array($status, $allowed)) {
    header('Location: ' . BASE_URL . "/{$role}/dashboard.php");
    exit();
}

// Fetch complaint
$c = $pdo->prepare("SELECT * FROM complaints WHERE complaint_id = ?");
$c->execute([$cid]); $comp = $c->fetch();
if (!$comp) {
    header('Location: ' . BASE_URL . "/{$role}/dashboard.php");
    exit();
}

update_complaint_status($pdo, $cid, $status, $uid, $remarks ?: "Status updated to $status");

// Send emails based on specific status updates
if ($status === 'Resolved' || $status === 'In-Progress') {
    $student = $pdo->prepare("SELECT name, email FROM users WHERE user_id = ?");
    $student->execute([$comp['user_id']]);
    $student_data = $student->fetch();
    if ($student_data) {
        if ($status === 'Resolved') {
            send_verification_email($pdo, $comp, $student_data);
        } elseif ($status === 'In-Progress') {
            send_inprogress_email($pdo, $comp, $student_data);
        }
    }
}

$dashboard_map = [
    'munshi'          => 'munshi',
    'student'         => 'student',
    'attendant'       => 'attendant',
    'assistant_super' => 'assistant_super',
    'warden'          => 'warden',
    'superintendent'  => 'superintendent',
];
$folder = $dashboard_map[$role] ?? 'login';
header('Location: ' . BASE_URL . "/{$folder}/dashboard.php");
exit();
