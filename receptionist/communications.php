<?php
require_once '../includes/config.php';
require_once '../authentication/includes/functions.php';

if (!is_logged_in() || $_SESSION['role'] !== 'receptionist') {
    redirect('../receptionist-access.php');
}

$message = '';

// Handle new communication log
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['log_communication'])) {
    $patient_id = !empty($_POST['patient_id']) ? $_POST['patient_id'] : null;
    $communication_type = $_POST['communication_type'];
    $direction = isset($_POST['direction']) ? $_POST['direction'] : 'outgoing';
    $subject = trim($_POST['subject']);
    $message_text = trim($_POST['message']);
    $follow_up_required = isset($_POST['follow_up_required']);
    $follow_up_date = !empty($_POST['follow_up_date']) ? $_POST['follow_up_date'] : null;
    $original_message_id = !empty($_POST['original_message_id']) ? $_POST['original_message_id'] : null;
    
    try {
        $stmt = $pdo->prepare("
            INSERT INTO communication_log (patient_id, communication_type, direction, subject, message, handled_by, communication_date, follow_up_required, follow_up_date, status)
            VALUES (?, ?, ?, ?, ?, ?, NOW(), ?, ?, 'completed')
        ");
        $stmt->execute([$patient_id, $communication_type, $direction, $subject, $message_text, $_SESSION['user_id'], $follow_up_required, $follow_up_date]);
        
        // If this is a response to a patient message, mark the original as completed
        if ($original_message_id) {
            $stmt = $pdo->prepare("UPDATE communication_log SET status = 'completed' WHERE id = ?");
            $stmt->execute([$original_message_id]);
        }
        
        $message = '<div class="alert alert-success">Communication logged successfully!</div>';
    } catch (Exception $e) {
        $message = '<div class="alert alert-danger">Error: ' . $e->getMessage() . '</div>';
    }
}

// Get pending patient messages (inbox)
$stmt = $pdo->prepare("
    SELECT cl.*, 
           CONCAT(p.first_name, ' ', p.last_name) as patient_name,
           pat.patient_number,
           u.phone as patient_phone
    FROM communication_log cl
    JOIN patients pat ON cl.patient_id = pat.id
    JOIN users p ON pat.user_id = p.id
    JOIN users u ON pat.user_id = u.id
    WHERE cl.status = 'pending' AND cl.direction = 'incoming'
    ORDER BY cl.communication_date DESC
");
$stmt->execute();
$pending_messages = $stmt->fetchAll();

// Get recent communications
$stmt = $pdo->prepare("
    SELECT cl.*, 
           CONCAT(p.first_name, ' ', p.last_name) as patient_name,
           pat.patient_number,
           CONCAT(h.first_name, ' ', h.last_name) as handled_by_name
    FROM communication_log cl
    LEFT JOIN patients pat ON cl.patient_id = pat.id
    LEFT JOIN users p ON pat.user_id = p.id
    JOIN users h ON cl.handled_by = h.id
    WHERE DATE(cl.communication_date) >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
    ORDER BY cl.communication_date DESC
    LIMIT 50
");
$stmt->execute();
$communications = $stmt->fetchAll();

// Get patients for dropdown
$patients = $pdo->query("
    SELECT p.id, CONCAT(u.first_name, ' ', u.last_name) as name, p.patient_number
    FROM patients p
    JOIN users u ON p.user_id = u.id
    ORDER BY u.first_name
")->fetchAll();

date_default_timezone_set('Africa/Lusaka');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Communications | Pelham Clinic</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { font-family: 'Poppins', sans-serif; }
        body { background: #ffffff; }
        .content-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            margin-bottom: 20px;
        }
        .comm-card {
            border-left: 4px solid #7FFFD4;
            padding: 15px;
            margin-bottom: 15px;
            background: #f8f9fa;
            border-radius: 8px;
        }
        .comm-card.incoming { border-left-color: #17a2b8; }
        .comm-card.outgoing { border-left-color: #28a745; }
    </style>
</head>
<body>
    <?php include 'includes/sidebar.php'; ?>
    <div class="main-content">
        <div class="page-header d-flex justify-content-between align-items-center">
            <h2><i class="fas fa-comments"></i> Communication Log</h2>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#logModal">
                <i class="fas fa-plus"></i> Log Communication
            </button>
        </div>

        <?= $message ?>

        <!-- Pending Patient Messages (Inbox) -->
        <?php if (!empty($pending_messages)): ?>
        <div class="content-card" style="border: 2px solid #ffc107;">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h5 class="mb-0">
                    <i class="fas fa-inbox text-warning"></i> Pending Patient Messages 
                    <span class="badge bg-warning"><?= count($pending_messages) ?></span>
                </h5>
            </div>
            <?php foreach ($pending_messages as $msg): ?>
                <div class="comm-card incoming" style="border-left-color: #ffc107; background: #fff3cd;">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <div>
                            <h6 class="mb-1">
                                <i class="fas fa-user"></i> <?= htmlspecialchars($msg['patient_name']) ?>
                                <small class="text-muted">(#<?= htmlspecialchars($msg['patient_number']) ?>)</small>
                            </h6>
                            <small class="text-muted">
                                <i class="fas fa-phone"></i> <?= htmlspecialchars($msg['patient_phone']) ?> | 
                                <i class="fas fa-clock"></i> <?= date('M d, Y h:i A', strtotime($msg['communication_date'])) ?>
                            </small>
                        </div>
                        <span class="badge bg-warning">PENDING</span>
                    </div>
                    <div class="mb-2">
                        <strong>Subject:</strong> <?= htmlspecialchars($msg['subject']) ?>
                    </div>
                    <div class="mb-3">
                        <strong>Message:</strong><br>
                        <?= nl2br(htmlspecialchars($msg['message'])) ?>
                    </div>
                    <div class="d-flex gap-2">
                        <button class="btn btn-sm btn-success" onclick="respondToMessage(<?= $msg['id'] ?>, <?= $msg['patient_id'] ?>, '<?= htmlspecialchars($msg['patient_name']) ?>')">
                            <i class="fas fa-reply"></i> Respond
                        </button>
                        <button class="btn btn-sm btn-secondary" onclick="markAsCompleted(<?= $msg['id'] ?>)">
                            <i class="fas fa-check"></i> Mark Completed
                        </button>
                        <button class="btn btn-sm btn-danger" onclick="deleteMessage(<?= $msg['id'] ?>)">
                            <i class="fas fa-trash"></i> Delete
                        </button>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <div class="content-card">
            <h5 class="mb-4">Recent Communications (Last 7 Days)</h5>
            <?php if (empty($communications)): ?>
                <p class="text-muted">No communications logged</p>
            <?php else: ?>
                <?php foreach ($communications as $comm): ?>
                    <div class="comm-card <?= $comm['direction'] ?>">
                        <div class="row">
                            <div class="col-md-10">
                                <div class="d-flex align-items-center mb-2">
                                    <i class="fas fa-<?= $comm['communication_type'] === 'phone' ? 'phone' : ($comm['communication_type'] === 'email' ? 'envelope' : ($comm['communication_type'] === 'sms' ? 'sms' : 'comment')) ?> me-2"></i>
                                    <strong><?= htmlspecialchars($comm['subject']) ?></strong>
                                    <span class="badge bg-<?= $comm['direction'] === 'incoming' ? 'info' : 'success' ?> ms-2">
                                        <?= ucfirst($comm['direction']) ?>
                                    </span>
                                    <span class="badge bg-secondary ms-2"><?= ucfirst($comm['communication_type']) ?></span>
                                </div>
                                <?php if ($comm['patient_name']): ?>
                                    <div class="text-muted small mb-2">
                                        Patient: <?= htmlspecialchars($comm['patient_name']) ?> (#<?= htmlspecialchars($comm['patient_number']) ?>)
                                    </div>
                                <?php endif; ?>
                                <div class="mb-2"><?= nl2br(htmlspecialchars($comm['message'])) ?></div>
                                <div class="text-muted small">
                                    <?= date('M d, Y h:i A', strtotime($comm['communication_date'])) ?> | 
                                    Handled by: <?= htmlspecialchars($comm['handled_by_name']) ?>
                                    <?php if ($comm['follow_up_required']): ?>
                                        | <span class="text-warning"><i class="fas fa-flag"></i> Follow-up: <?= date('M d, Y', strtotime($comm['follow_up_date'])) ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="col-md-2 text-end">
                                <button class="btn btn-sm btn-danger" onclick="deleteMessage(<?= $comm['id'] ?>)">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Log Communication Modal -->
    <div class="modal fade" id="logModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Log Communication</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label>Communication Type *</label>
                                <select name="communication_type" class="form-control" required>
                                    <option value="phone">Phone Call</option>
                                    <option value="email">Email</option>
                                    <option value="sms">SMS</option>
                                    <option value="in-person">In-Person</option>
                                    <option value="other">Other</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label>Direction *</label>
                                <select name="direction" class="form-control" required>
                                    <option value="incoming">Incoming</option>
                                    <option value="outgoing">Outgoing</option>
                                </select>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label>Patient (Optional)</label>
                            <select name="patient_id" class="form-control">
                                <option value="">General Inquiry</option>
                                <?php foreach ($patients as $patient): ?>
                                    <option value="<?= $patient['id'] ?>">
                                        <?= htmlspecialchars($patient['name']) ?> (#<?= htmlspecialchars($patient['patient_number']) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label>Subject *</label>
                            <input type="text" name="subject" class="form-control" required placeholder="e.g., Appointment Inquiry, Billing Question">
                        </div>
                        <div class="mb-3">
                            <label>Message/Notes *</label>
                            <textarea name="message" class="form-control" rows="4" required placeholder="Details of the communication..."></textarea>
                        </div>
                        <div class="mb-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="follow_up_required" id="followUp" onchange="toggleFollowUpDate()">
                                <label class="form-check-label" for="followUp">
                                    Requires Follow-up
                                </label>
                            </div>
                        </div>
                        <div class="mb-3" id="followUpDateDiv" style="display: none;">
                            <label>Follow-up Date</label>
                            <input type="date" name="follow_up_date" class="form-control">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" name="log_communication" class="btn btn-primary">Log Communication</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Response Modal -->
    <div class="modal fade" id="responseModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Respond to Patient Message</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" id="responseForm">
                    <input type="hidden" name="original_message_id" id="originalMessageId">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Patient</label>
                            <input type="text" class="form-control" id="responsePatientName" readonly>
                            <input type="hidden" name="patient_id" id="responsePatientId">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Response Type</label>
                            <select name="communication_type" class="form-control" required>
                                <option value="phone">Phone Call</option>
                                <option value="email">Email</option>
                                <option value="sms">SMS</option>
                                <option value="in-person">In-Person</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Subject</label>
                            <input type="text" name="subject" class="form-control" value="Response to inquiry" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Your Response *</label>
                            <textarea name="message" class="form-control" rows="4" required></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="log_communication" class="btn btn-primary">Send Response</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function toggleFollowUpDate() {
            const checkbox = document.getElementById('followUp');
            const dateDiv = document.getElementById('followUpDateDiv');
            dateDiv.style.display = checkbox.checked ? 'block' : 'none';
        }

        function respondToMessage(messageId, patientId, patientName) {
            document.getElementById('originalMessageId').value = messageId;
            document.getElementById('responsePatientId').value = patientId;
            document.getElementById('responsePatientName').value = patientName;
            new bootstrap.Modal(document.getElementById('responseModal')).show();
        }

        function markAsCompleted(messageId) {
            if (confirm('Mark this message as completed without responding?')) {
                window.location.href = 'mark-message-completed.php?id=' + messageId;
            }
        }

        function deleteMessage(messageId) {
            if (confirm('Are you sure you want to delete this communication? This action cannot be undone.')) {
                window.location.href = 'delete-communication.php?id=' + messageId;
            }
        }
    </script>
</body>
</html>