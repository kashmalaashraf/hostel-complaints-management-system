<?php
// ============================================================
// Utility / Helper Functions
// ============================================================

// PHPMailer (bundled, no Composer required)
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception as MailException;

require_once __DIR__ . '/Exception.php';
require_once __DIR__ . '/PHPMailer.php';
require_once __DIR__ . '/SMTP.php';

// Mail / SMTP credentials
if (!defined('MAIL_HOST')) {
    require_once __DIR__ . '/../config/mail.php';
}

/**
 * Generate unique complaint ID: HCMS-YYYYXXXX
 */
function generate_complaint_id(PDO $pdo) {
    $year = date('Y');
    $stmt = $pdo->query("SELECT COUNT(*) as cnt FROM complaints WHERE YEAR(created_at) = $year");
    $row = $stmt->fetch();
    $num = str_pad($row['cnt'] + 1, 4, '0', STR_PAD_LEFT);
    return "HCMS-{$year}{$num}";
}

/**
 * Add a status history record.
 */
function add_status_history(PDO $pdo, int $complaint_id, string $status, int $changed_by, string $remarks = '') {
    $stmt = $pdo->prepare(
        "INSERT INTO complaint_status_history (complaint_id, status, changed_by, remarks) VALUES (?, ?, ?, ?)"
    );
    $stmt->execute([$complaint_id, $status, $changed_by, $remarks]);
}

/**
 * Update complaint status + history in one call.
 */
function update_complaint_status(PDO $pdo, int $complaint_id, string $status, int $changed_by, string $remarks = '') {
    if ($status === 'Escalated') {
        $stmt = $pdo->prepare("UPDATE complaints SET status = ?, escalated_to_superintendent = 1, updated_at = NOW() WHERE complaint_id = ?");
    } else {
        $stmt = $pdo->prepare("UPDATE complaints SET status = ?, updated_at = NOW() WHERE complaint_id = ?");
    }
    $stmt->execute([$status, $complaint_id]);
    add_status_history($pdo, $complaint_id, $status, $changed_by, $remarks);
}

/**
 * Send verification email when complaint is resolved.
 * Uses PHPMailer + SMTP (configured in config/mail.php).
 */
function send_verification_email(PDO $pdo, array $complaint, array $student): bool {
    $to           = $student['email'];
    $student_name = $complaint['unique_complaint_id'];
    $subject      = "Your Complaint #{$complaint['unique_complaint_id']} Has Been Resolved – Verification Required";
    $verify_link  = BASE_URL . "/student/verify_complaint.php?cid={$complaint['complaint_id']}";

    // ── Plain-text fallback ──────────────────────────────────
    $plain = "Dear {$student['name']},\n\n"
        . "Your complaint has been marked as Resolved by the hostel administration.\n\n"
        . "Complaint ID : {$complaint['unique_complaint_id']}\n"
        . "Title        : {$complaint['title']}\n\n"
        . "Please log in to your Student Portal and verify whether the issue has been\n"
        . "fully resolved.\n\n"
        . "Verification Link: {$verify_link}\n\n"
        . "If the issue is still not resolved, you can reopen the complaint from the same page.\n\n"
        . "Regards,\nHostel Management System";

    // ── HTML body ────────────────────────────────────────────
    $html = "
<!DOCTYPE html>
<html>
<head><meta charset='UTF-8'></head>
<body style='margin:0;padding:0;background:#0f172a;font-family:Inter,Arial,sans-serif'>
  <table width='100%' cellpadding='0' cellspacing='0' style='background:#0f172a;padding:40px 0'>
    <tr><td align='center'>
      <table width='560' cellpadding='0' cellspacing='0' style='background:#1e293b;border-radius:12px;overflow:hidden;box-shadow:0 4px 24px rgba(0,0,0,0.4)'>
        <!-- Header -->
        <tr><td style='background:linear-gradient(135deg,#6366f1,#8b5cf6);padding:32px 36px;text-align:center'>
          <h1 style='margin:0;color:#fff;font-size:22px;font-weight:700;letter-spacing:-0.5px'>🏛️ Hostel Management System</h1>
          <p style='margin:8px 0 0;color:rgba(255,255,255,0.8);font-size:13px'>Complaint Resolution Notice</p>
        </td></tr>
        <!-- Body -->
        <tr><td style='padding:32px 36px'>
          <p style='color:#94a3b8;font-size:15px;margin:0 0 20px'>Dear <strong style='color:#e2e8f0'>{$student['name']}</strong>,</p>
          <p style='color:#94a3b8;font-size:14px;line-height:1.7;margin:0 0 24px'>
            Your complaint has been marked as <strong style='color:#10b981'>Resolved</strong> by the hostel administration.
            Please verify whether the issue has actually been fixed.
          </p>
          <!-- Complaint Card -->
          <table width='100%' cellpadding='0' cellspacing='0' style='background:#0f172a;border:1px solid #334155;border-radius:8px;margin-bottom:28px'>
            <tr><td style='padding:20px 24px'>
              <p style='margin:0 0 6px;color:#64748b;font-size:11px;text-transform:uppercase;letter-spacing:1px'>Complaint Details</p>
              <p style='margin:0 0 8px;color:#6366f1;font-size:13px;font-weight:600'>{$complaint['unique_complaint_id']}</p>
              <p style='margin:0;color:#e2e8f0;font-size:15px;font-weight:600'>{$complaint['title']}</p>
            </td></tr>
          </table>
          <!-- CTA -->
          <table width='100%' cellpadding='0' cellspacing='0'>
            <tr><td align='center'>
              <a href='{$verify_link}'
                 style='display:inline-block;background:linear-gradient(135deg,#10b981,#059669);color:#fff;text-decoration:none;padding:14px 36px;border-radius:8px;font-size:15px;font-weight:600;letter-spacing:0.3px'>
                ✅ Verify / Reopen Complaint
              </a>
            </td></tr>
          </table>
          <p style='color:#64748b;font-size:12px;text-align:center;margin:20px 0 0'>
            If the issue is still not resolved, you can reopen it from the same page.
          </p>
        </td></tr>
        <!-- Footer -->
        <tr><td style='background:#0f172a;padding:20px 36px;text-align:center;border-top:1px solid #1e293b'>
          <p style='margin:0;color:#475569;font-size:12px'>This is an automated message from the Hostel Complaint Management System.<br>Please do not reply to this email.</p>
        </td></tr>
      </table>
    </td></tr>
  </table>
</body>
</html>";

    // ── Send via PHPMailer + SMTP ────────────────────────────
    $sent  = false;
    $error = '';
    try {
        $mail = new PHPMailer(true);

        // Server settings
        $mail->isSMTP();
        $mail->Host       = MAIL_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = MAIL_USERNAME;
        $mail->Password   = MAIL_PASSWORD;
        $mail->SMTPSecure = (MAIL_ENCRYPTION === 'ssl')
                            ? PHPMailer::ENCRYPTION_SMTPS
                            : PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = MAIL_PORT;
        $mail->CharSet    = 'UTF-8';

        // Bypass SSL certificate verification (common fix for XAMPP)
        $mail->SMTPOptions = [
            'ssl' => [
                'verify_peer' => false,
                'verify_peer_name' => false,
                'allow_self_signed' => true
            ]
        ];

        // Sender & recipient
        $mail->setFrom(MAIL_FROM_EMAIL, MAIL_FROM_NAME);
        $mail->addAddress($to, $student['name']);
        $mail->addReplyTo(MAIL_FROM_EMAIL, MAIL_FROM_NAME);

        // Content
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $html;
        $mail->AltBody = $plain;

        $mail->send();
        $sent = true;
    } catch (MailException $e) {
        $error = $e->getMessage();
        error_log("[HCMS Mailer] Failed to send to {$to}: {$error}");
    }

    // ── Log the email attempt ────────────────────────────────
    $stmt = $pdo->prepare(
        "INSERT INTO email_logs (complaint_id, sent_to, subject, message, status)
         VALUES (?, ?, ?, ?, ?)"
    );
    $stmt->execute([
        $complaint['complaint_id'],
        $to,
        $subject,
        $plain . ($error ? "\n\nSMTP Error: {$error}" : ''),
        $sent ? 'sent' : 'failed',
    ]);

    return $sent;
}

/**
 * Initialize a configured PHPMailer instance.
 */
function init_mailer() {
    $mail = new PHPMailer(true);
    $mail->isSMTP();
    $mail->Host       = MAIL_HOST;
    $mail->SMTPAuth   = true;
    $mail->Username   = MAIL_USERNAME;
    $mail->Password   = MAIL_PASSWORD;
    $mail->SMTPSecure = (MAIL_ENCRYPTION === 'ssl') ? PHPMailer::ENCRYPTION_SMTPS : PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port       = MAIL_PORT;
    $mail->CharSet    = 'UTF-8';
    $mail->SMTPOptions = [
        'ssl' => [
            'verify_peer' => false,
            'verify_peer_name' => false,
            'allow_self_signed' => true
        ]
    ];
    return $mail;
}

/**
 * Send notification to Attendants and Munshis when a new complaint is filed.
 */
function send_new_complaint_notification(PDO $pdo, $complaint_id) {
    // Fetch complaint details
    $stmt = $pdo->prepare("
        SELECT c.*, u.name as student_name, u.room_number, h.name as hostel_name 
        FROM complaints c 
        JOIN users u ON c.user_id = u.user_id 
        JOIN hostels h ON c.hostel_id = h.hostel_id 
        WHERE c.complaint_id = ?
    ");
    $stmt->execute([$complaint_id]);
    $comp = $stmt->fetch();
    if (!$comp) return false;

    // Fetch Attendants and Munshis for this hostel
    $recipients = $pdo->prepare("SELECT name, email FROM users WHERE role IN ('attendant', 'munshi') AND hostel_id = ? AND is_active = 1");
    $recipients->execute([$comp['hostel_id']]);
    $users_to_notify = $recipients->fetchAll();

    if (!$users_to_notify) return false;

    $subject = "New Complaint Received: " . $comp['unique_complaint_id'];
    
    foreach ($users_to_notify as $user) {
        $html = "<div style=\"font-family:sans-serif;max-width:600px;margin:0 auto;border:1px solid #e1e4e8;border-radius:8px;overflow:hidden;\">
            <div style=\"background:#0f172a;color:#fff;padding:20px;text-align:center;\">
              <h2 style=\"margin:0;\">New Hostel Complaint</h2>
            </div>
            <div style=\"padding:24px;color:#334155;line-height:1.6;\">
              <p>Hello <strong>{$user['name']}</strong>,</p>
              <p>A new complaint has been filed in <strong>{$comp['hostel_name']}</strong> by <strong>{$comp['student_name']}</strong> (Room {$comp['room_number']}).</p>
              
              <div style=\"background:#f8fafc;border-left:4px solid #4f46e5;padding:16px;margin:20px 0;border-radius:4px;\">
                <p style=\"margin:0 0 8px 0\"><strong>ID:</strong> {$comp['unique_complaint_id']}</p>
                <p style=\"margin:0 0 8px 0\"><strong>Title:</strong> {$comp['title']}</p>
                <p style=\"margin:0\"><strong>Priority:</strong> {$comp['priority']}</p>
              </div>
              
              <p>Please log in to the system to review and act on it.</p>
              <div style=\"text-align:center;margin-top:30px;\">
                <a href=\"" . BASE_URL . "/login.php\" style=\"background:#4f46e5;color:#fff;text-decoration:none;padding:12px 24px;border-radius:6px;font-weight:bold;display:inline-block;\">Go to Dashboard</a>
              </div>
            </div>
        </div>";

        $plain = "Hello {$user['name']},\n\nA new complaint has been filed in {$comp['hostel_name']} by {$comp['student_name']} (Room {$comp['room_number']}).\n";
        $plain .= "ID: {$comp['unique_complaint_id']}\nTitle: {$comp['title']}\nPriority: {$comp['priority']}\n\nLog in to review it.";

        try {
            $mail = init_mailer();
            $mail->setFrom(MAIL_FROM_EMAIL, MAIL_FROM_NAME);
            $mail->addAddress($user['email'], $user['name']);
            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body    = $html;
            $mail->AltBody = $plain;
            $mail->send();
        } catch (Exception $e) {
            error_log("[HCMS Mailer] Failed to send new complaint notice: " . $e->getMessage());
        }
    }
    return true;
}

/**
 * Send 'In-Progress' notification email to the student.
 */
function send_inprogress_email(PDO $pdo, $complaint, $student) {
    if (empty($student['email'])) return false;

    $subject = "Complaint In Progress: " . $complaint['unique_complaint_id'];

    $html = "
    <div style=\"font-family:sans-serif;max-width:600px;margin:0 auto;border:1px solid #e1e4e8;border-radius:8px;overflow:hidden;\">
      <div style=\"background:#0f172a;color:#fff;padding:20px;text-align:center;\">
        <h2 style=\"margin:0;\">Work In Progress</h2>
      </div>
      <div style=\"padding:24px;color:#334155;line-height:1.6;\">
        <p>Hello <strong>{$student['name']}</strong>,</p>
        <p>We wanted to let you know that your complaint <strong>{$complaint['unique_complaint_id']}</strong> ({$complaint['title']}) is now being worked on by our team.</p>
        
        <p>You will receive another email once the issue is marked as resolved by our personnel.</p>
        
        <div style=\"text-align:center;margin-top:30px;\">
          <a href=\"" . BASE_URL . "/student/verify_complaint.php?cid={$complaint['complaint_id']}\" 
             style=\"background:#4f46e5;color:#fff;text-decoration:none;padding:12px 24px;border-radius:6px;font-weight:bold;display:inline-block;\">
             View Complaint
          </a>
        </div>
      </div>
      <div style=\"background:#f8fafc;padding:16px;text-align:center;font-size:12px;color:#64748b;border-top:1px solid #e1e4e8;\">
        &copy; " . date('Y') . " Hostel Complaints Management System
      </div>
    </div>";

    $plain = "Hello {$student['name']},\n\nYour complaint {$complaint['unique_complaint_id']} ({$complaint['title']}) is now being worked on by our team.\n";
    $plain .= "You will receive another email once the issue is marked as resolved.\n\nView it here: " . BASE_URL . "/student/verify_complaint.php?cid={$complaint['complaint_id']}";

    $sent = false;
    $error = '';

    try {
        $mail = init_mailer();
        $mail->setFrom(MAIL_FROM_EMAIL, MAIL_FROM_NAME);
        $mail->addAddress($student['email'], $student['name']);
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $html;
        $mail->AltBody = $plain;
        $mail->send();
        $sent = true;
    } catch (Exception $e) {
        $error = $e->getMessage();
    }

    $stmt = $pdo->prepare("INSERT INTO email_logs (complaint_id, sent_to, subject, message, status) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$complaint['complaint_id'], $student['email'], $subject, $plain . ($error ? "\n\nError: {$error}" : ''), $sent ? 'sent' : 'failed']);

    return $sent;
}

/**
 * Auto-escalation: check complaints that haven't been updated in 3+ days.
 * Called on dashboard loads.
 */
function auto_escalate(PDO $pdo) {
    // Escalate from Attendant level → Asst. Super level after 3 days
    $stmt = $pdo->prepare("
        SELECT complaint_id, assigned_to_assistant, escalation_level
        FROM complaints
        WHERE status IN ('Assigned_Attendant','In-Progress')
          AND escalated_to_superintendent = 0
          AND escalation_level < 3
          AND updated_at <= DATE_SUB(NOW(), INTERVAL 3 DAY)
    ");
    $stmt->execute();
    $complaints = $stmt->fetchAll();

    foreach ($complaints as $c) {
        $new_level = $c['escalation_level'] + 1;
        $new_status = 'Escalated';

        $upd = $pdo->prepare("
            UPDATE complaints 
            SET status = ?, escalation_level = ?, escalated_to_superintendent = IF(? >= 3, 1, escalated_to_superintendent), updated_at = NOW()
            WHERE complaint_id = ?
        ");
        $upd->execute([$new_status, $new_level, $new_level, $c['complaint_id']]);

        // Use system user (warden) id = first warden found
        $warden = $pdo->query("SELECT user_id FROM users WHERE role = 'warden' LIMIT 1")->fetch();
        $by = $warden ? $warden['user_id'] : 1;
        add_status_history($pdo, $c['complaint_id'], 'Escalated', $by, 'Auto-escalated after 3 days of inactivity');
    }
}

/**
 * Sanitize output to prevent XSS.
 */
function e(string $str): string {
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}

/**
 * Status badge HTML.
 */
function status_badge(string $status): string {
    $map = [
        'Pending'            => 'badge-warning',
        'Assigned_AS'        => 'badge-info',
        'Assigned_Attendant' => 'badge-info',
        'In-Progress'        => 'badge-primary',
        'Resolved'           => 'badge-success',
        'Verified'           => 'badge-success',
        'Closed'             => 'badge-secondary',
        'Reopened'           => 'badge-danger',
        'Escalated'          => 'badge-danger',
    ];
    $cls = $map[$status] ?? 'badge-secondary';
    $label = str_replace('_', ' ', $status);
    return "<span class=\"badge {$cls}\">{$label}</span>";
}

/**
 * Priority badge HTML.
 */
function priority_badge(string $priority): string {
    $map = [
        'Low'    => 'badge-secondary',
        'Medium' => 'badge-info',
        'High'   => 'badge-warning',
        'Urgent' => 'badge-danger',
    ];
    $cls = $map[$priority] ?? 'badge-secondary';
    return "<span class=\"badge {$cls}\">{$priority}</span>";
}

/**
 * Time ago helper.
 */
function time_ago(string $datetime): string {
    $now  = new DateTime();
    $ago  = new DateTime($datetime);
    $diff = $now->diff($ago);
    if ($diff->d === 0) return $ago->format('h:i A'); // Like a chat application
    if ($diff->d === 1) return 'Yesterday, ' . $ago->format('h:i A');
    if ($diff->d < 30) return $ago->format('d M, h:i A');
    return $ago->format('d M Y');
}

/**
 * Upload complaint image.
 */
function upload_complaint_image(array $file): ?string {
    if ($file['error'] !== UPLOAD_ERR_OK) return null;

    $allowed_types = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    $max_size = 5 * 1024 * 1024; // 5MB

    if (!in_array($file['type'], $allowed_types)) return null;
    if ($file['size'] > $max_size) return null;

    if (!is_dir(UPLOAD_DIR)) {
        mkdir(UPLOAD_DIR, 0755, true);
    }

    $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
    $filename = uniqid('complaint_', true) . '.' . strtolower($ext);
    $dest = UPLOAD_DIR . $filename;

    if (move_uploaded_file($file['tmp_name'], $dest)) {
        return $filename;
    }
    return null;
}

/**
 * Get complaint with joined data.
 */
function get_complaint_by_id(PDO $pdo, int $complaint_id): ?array {
    $stmt = $pdo->prepare("
        SELECT c.*, 
               u.name AS student_name, u.email AS student_email, u.room_number,
               cc.name AS category_name, cc.icon AS category_icon,
               wc.name AS worker_cat_name,
               h.name AS hostel_name,
               aa.name AS asst_name,
               at2.name AS attendant_name
        FROM complaints c
        JOIN users u ON c.user_id = u.user_id
        JOIN complaint_categories cc ON c.category_id = cc.category_id
        JOIN hostels h ON c.hostel_id = h.hostel_id
        LEFT JOIN worker_categories wc ON c.worker_category_id = wc.worker_cat_id
        LEFT JOIN users aa ON c.assigned_to_assistant = aa.user_id
        LEFT JOIN users at2 ON c.assigned_to_attendant = at2.user_id
        WHERE c.complaint_id = ?
    ");
    $stmt->execute([$complaint_id]);
    return $stmt->fetch() ?: null;
}

/**
 * Get complaint status history.
 */
function get_complaint_history(PDO $pdo, int $complaint_id): array {
    $stmt = $pdo->prepare("
        SELECT h.*, u.name AS changed_by_name, u.role AS changed_by_role
        FROM complaint_status_history h
        JOIN users u ON h.changed_by = u.user_id
        WHERE h.complaint_id = ?
        ORDER BY h.changed_at ASC
    ");
    $stmt->execute([$complaint_id]);
    return $stmt->fetchAll();
}
