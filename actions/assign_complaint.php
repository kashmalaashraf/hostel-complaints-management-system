<?php
// ============================================================
// Assign Complaint Action (Asst. Super → Attendant)
// ============================================================
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

if (session_status() === PHP_SESSION_NONE) session_start();

// Warden and Superintendent uses this too
require_role(['assistant_super', 'warden', 'superintendent', 'munshi', 'attendant']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/login.php');
    exit();
}

$cid          = (int)($_POST['complaint_id'] ?? 0);
$asst_id      = !empty($_POST['asst_id']) ? (int)$_POST['asst_id'] : null;
$worker_cat   = !empty($_POST['worker_cat_id']) ? (int)$_POST['worker_cat_id'] : null;
$remarks      = trim($_POST['remarks'] ?? '');
$assigned_by  = $_POST['assigned_by'] ?? current_role();
$uid          = current_user_id();

if (in_array($assigned_by, ['munshi', 'attendant'])) {
    $attendant_id = $uid;
} else {
    $attendant_id = !empty($_POST['attendant_id']) ? (int)$_POST['attendant_id'] : null;
}

if (!$cid) {
    header('Location: ' . BASE_URL . '/' . current_role() . '/dashboard.php');
    exit();
}

$pdo->beginTransaction();

if ($attendant_id) {
    // Assign to attendant
    $stmt = $pdo->prepare("UPDATE complaints SET assigned_to_attendant=?, worker_category_id=COALESCE(?,worker_category_id), status='Assigned_Attendant', updated_at=NOW() WHERE complaint_id=?");
    $stmt->execute([$attendant_id, $worker_cat, $cid]);
    add_status_history($pdo, $cid, 'Assigned_Attendant', $uid, $remarks ?: 'Assigned to attendant');
} elseif ($asst_id) {
    // Assign to assistant super (warden action)
    $stmt = $pdo->prepare("UPDATE complaints SET assigned_to_assistant=?, status='Assigned_AS', updated_at=NOW() WHERE complaint_id=?");
    $stmt->execute([$asst_id, $cid]);
    add_status_history($pdo, $cid, 'Assigned_AS', $uid, $remarks ?: 'Assigned to Assistant Superintendent');
}

$pdo->commit();

$role = current_role();
header('Location: ' . BASE_URL . "/{$role}/dashboard.php");
exit();
