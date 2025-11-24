<?php
require_once '../includes/config.php';
require_once '../authentication/includes/functions.php';

if (!is_logged_in() || $_SESSION['role'] !== 'patient') {
    redirect('../authentication/login.php');
}

$message = '';

// Get patient info
$stmt = $pdo->prepare("SELECT * FROM patients WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$patient = $stmt->fetch();

// Handle message submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_message'])) {
    $communication_type = $_POST['communication_type'];
    $subject = trim($_POST['subject']);
    $message_text = trim($_POST['message']);
    
    try {
        $stmt = $pdo->prepare("
            INSERT INTO communication_log 
            (patient_id, communication_type, direction, subject, message, handled_by, communication_date, status)
            VALUES (?, ?, 'incoming', ?, ?, ?, NOW(), 'pending')
        ");
        $stmt->execute([$patient['id'], $communication_type, $subject, $message_text, $_SESSION['user_id']]);
        $message = '<div class="alert alert-success">Your message has been sent to the clinic. We will respond shortly.</div>';
    } catch (Exception $e) {
        $message = '<div class="alert alert-danger">Error sending message. Please try again.</div>';
    }
}

// Get patient's previous communications
$stmt = $pdo->prepare("
    SELECT cl.*, 
           CONCAT(h.first_name, ' ', h.last_name) as handled_by_name
    FROM communication_log cl
    LEFT JOIN users h ON cl.handled_by = h.id
    WHERE cl.patient_id = ?
    ORDER BY cl.communication_date DESC
    LIMIT 20
");
$stmt->execute([$patient['id']]);
$my_communications = $stmt->fetchAll();

date_default_timezone_set('Africa/Lusaka');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Contact Clinic | Pelham Clinic</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { font-family: 'Poppins', sans-serif; }
        body { background: #f8f9fa; }
        .content-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            margin-bottom: 20px;
        }
        .message-item {
            border-left: 4px solid #007bff;
            padding: 15px;
            margin-bottom: 15px;
            background: #f8f9fa;
            border-radius: 8px;
        }
        .message-incoming { border-left-color: #28a745; }
        .message-outgoing { border-left-color: #17a2b8; }
        .message-pending { border-left-color: #ffc107; }
    </style>
</head>
<body>
    <?php include 'includes/sidebar.php'; ?>
    <div class="main-content">
        <div class="page-header">
            <h2><i class="fas fa-envelope"></i> Contact Clinic</h2>
        </div>

        <?= $message ?>

        <!-- Send Message Form -->
        <div class="content-card">
            <h5 class="mb-4">Send a Message to the Clinic</h5>
            <form method="POST">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Message Type *</label>
                        <select name="communication_type" class="form-control" required>
                            <option value="other">General Inquiry</option>
                            <option value="phone">Request Callback</option>
                            <option value="email">Email Response Preferred</option>
                        </select>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label class="form-label">Subject *</label>
                        <select name="subject" class="form-control" required>
                            <option value="">Select Subject</option>
                            <option value="Appointment Inquiry">Appointment Inquiry</option>
                            <option value="Prescription Refill">Prescription Refill Request</option>
                            <option value="Medical Records">Medical Records Request</option>
                            <option value="Billing Question">Billing Question</option>
                            <option value="Test Results">Test Results Inquiry</option>
                            <option value="General Question">General Question</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>
                    <div class="col-12 mb-3">
                        <label class="form-label">Your Message *</label>
                        <textarea name="message" class="form-control" rows="5" required placeholder="Please describe your inquiry or request..."></textarea>
                    </div>
                    <div class="col-12">
                        <button type="submit" name="send_message" class="btn btn-primary">
                            <i class="fas fa-paper-plane"></i> Send Message
                        </button>
                    </div>
                </div>
            </form>
        </div>

        <!-- Communication History -->
        <div class="content-card">
            <h5 class="mb-4">Your Communication History</h5>
            <?php if (empty($my_communications)): ?>
                <p class="text-muted">No previous communications</p>
            <?php else: ?>
                <?php foreach ($my_communications as $comm): ?>
                    <div class="message-item message-<?= $comm['direction'] ?> <?= $comm['status'] === 'pending' ? 'message-pending' : '' ?>">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <div>
                                <h6 class="mb-1"><?= htmlspecialchars($comm['subject']) ?></h6>
                                <small class="text-muted">
                                    <?= ucfirst($comm['communication_type']) ?> | 
                                    <?= ucfirst($comm['direction']) ?> | 
                                    <?= date('M d, Y h:i A', strtotime($comm['communication_date'])) ?>
                                </small>
                            </div>
                            <span class="badge bg-<?= $comm['status'] === 'pending' ? 'warning' : ($comm['status'] === 'completed' ? 'success' : 'secondary') ?>">
                                <?= ucfirst($comm['status']) ?>
                            </span>
                        </div>
                        <p class="mb-1"><?= nl2br(htmlspecialchars($comm['message'])) ?></p>
                        <?php if ($comm['direction'] === 'outgoing' && $comm['handled_by_name']): ?>
                            <small class="text-muted">Response from: <?= htmlspecialchars($comm['handled_by_name']) ?></small>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <!-- Contact Information -->
        <div class="content-card">
            <h5 class="mb-3">Other Ways to Reach Us</h5>
            <div class="row">
                <div class="col-md-4">
                    <div class="text-center p-3">
                        <i class="fas fa-phone fa-2x text-primary mb-2"></i>
                        <h6>Phone</h6>
                        <p class="text-muted">+260 XXX XXX XXX</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="text-center p-3">
                        <i class="fas fa-envelope fa-2x text-primary mb-2"></i>
                        <h6>Email</h6>
                        <p class="text-muted">info@pelhamclinic.com</p>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="text-center p-3">
                        <i class="fas fa-clock fa-2x text-primary mb-2"></i>
                        <h6>Hours</h6>
                        <p class="text-muted">Mon-Fri: 8AM-5PM<br>Sat: 9AM-1PM</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
