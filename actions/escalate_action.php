<?php
// ============================================================
// Escalate Action
// ============================================================
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';

if (session_status() === PHP_SESSION_NONE) session_start();
require_role(['warden','superintendent']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/' . current_role() . '/dashboard.php');
    exit();
}

$cid = (int)($_POST['complaint_id'] ?? 0);
$uid = current_user_id();

if (!$cid) {
    header('Location: ' . BASE_URL . '/warden/escalate.php');
    exit();
}

$c = $pdo->prepare("SELECT * FROM complaints WHERE complaint_id = ?");
$c->execute([$cid]); $comp = $c->fetch();
if (!$comp) {
    header('Location: ' . BASE_URL . '/warden/escalate.php');
    exit();
}

$new_level = ($comp['escalation_level'] < 2) ? 2 : min($comp['escalation_level'] + 1, 3);
$to_super  = 1;

$upd = $pdo->prepare("
    UPDATE complaints 
    SET status='Escalated', escalation_level=?, escalated_to_superintendent=?, updated_at=NOW()
    WHERE complaint_id=?
");
$upd->execute([$new_level, $to_super, $cid]);
add_status_history($pdo, $cid, 'Escalated', $uid, "Manually escalated to Level $new_level (Superintendent) by " . role_label());

$_SESSION['toast'] = ['type'=>'warning','msg'=>"Complaint escalated to Level $new_level"];
$role = current_role();
header('Location: ' . BASE_URL . "/{$role}/escalate.php");
exit();
