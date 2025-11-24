<?php
require_once '../includes/config.php';
require_once '../authentication/includes/functions.php';

if (!is_logged_in() || $_SESSION['role'] !== 'receptionist') {
    redirect('../receptionist-access.php');
}

$message = '';

// Handle payment deletion
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_payment'])) {
    $invoice_id = $_POST['invoice_id'];
    
    try {
        $stmt = $pdo->prepare("DELETE FROM invoices WHERE id = ?");
        $stmt->execute([$invoice_id]);
        $message = '<div class="alert alert-success">Payment deleted successfully!</div>';
    } catch (PDOException $e) {
        $message = '<div class="alert alert-danger">Error deleting payment: ' . $e->getMessage() . '</div>';
    }
}

// Handle payment recording
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['record_payment'])) {
    $patient_id = $_POST['patient_id'];
    $amount = $_POST['amount'];
    $payment_method = $_POST['payment_method'];
    $description = $_POST['description'];
    
    // Generate receipt number
    $receipt_number = 'RCP' . date('Ymd') . rand(1000, 9999);
    
    try {
        // Create invoice record
        $stmt = $pdo->prepare("INSERT INTO invoices (patient_id, total, status, issued_at, description) VALUES (?, ?, 'paid', NOW(), ?)");
        $stmt->execute([$patient_id, $amount, $description]);
        $invoice_id = $pdo->lastInsertId();
        
        // Update invoice with receipt number
        $stmt = $pdo->prepare("UPDATE invoices SET notes = ? WHERE id = ?");
        $stmt->execute(["Receipt: $receipt_number | Method: $payment_method", $invoice_id]);
        
        $message = '<div class="alert alert-success">Payment recorded successfully!<br>Receipt Number: <strong>' . $receipt_number . '</strong></div>';
    } catch (PDOException $e) {
        $message = '<div class="alert alert-danger">Error recording payment: ' . $e->getMessage() . '</div>';
    }
}

// Get today's payments
$stmt = $pdo->prepare("
    SELECT i.*, 
           CONCAT(u.first_name, ' ', u.last_name) as patient_name,
           p.patient_number
    FROM invoices i
    JOIN patients p ON i.patient_id = p.id
    JOIN users u ON p.user_id = u.id
    WHERE DATE(i.issued_at) = CURDATE() AND i.status = 'paid'
    ORDER BY i.issued_at DESC
");
$stmt->execute();
$payments = $stmt->fetchAll();

// Calculate totals
$total_today = array_sum(array_column($payments, 'total'));

// Get all patients for dropdown
$stmt = $pdo->query("
    SELECT p.id, p.patient_number, CONCAT(u.first_name, ' ', u.last_name) as name
    FROM patients p
    JOIN users u ON p.user_id = u.id
    ORDER BY u.first_name
");
$all_patients = $stmt->fetchAll();

date_default_timezone_set('Africa/Lusaka');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payments | Pelham Clinic</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { font-family: 'Poppins', sans-serif; }
        body { background: #ffffff; }
        .page-header { margin-bottom: 30px; }
        .page-header h2 { color: #2c3e50; font-weight: 700; }
        .content-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            margin-bottom: 20px;
        }
        .total-card {
            background: linear-gradient(135deg, #7FFFD4, #66f7c8);
            color: #2c3e50;
            border-radius: 15px;
            padding: 30px;
            text-align: center;
            margin-bottom: 30px;
        }
        .total-card h3 { font-size: 2.5rem; font-weight: 700; margin: 0; }
        .table th { background: #7FFFD4; color: #2c3e50; }
    </style>
</head>
<body>
    <?php include 'includes/sidebar.php'; ?>
    <div class="main-content">
        <div class="page-header d-flex justify-content-between align-items-center">
            <h2><i class="fas fa-money-bill-wave"></i> Payment Management</h2>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#paymentModal">
                <i class="fas fa-plus"></i> Record Payment
            </button>
        </div>

        <?= $message ?>

        <div class="total-card">
            <p class="mb-2">Today's Total Collections</p>
            <h3>K<?= number_format($total_today, 2) ?></h3>
            <small><?= count($payments) ?> transactions</small>
        </div>

        <div class="content-card">
            <h5 class="mb-4">Today's Payments</h5>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Time</th>
                            <th>Patient</th>
                            <th>Amount</th>
                            <th>Description</th>
                            <th>Receipt</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($payments)): ?>
                            <tr><td colspan="6" class="text-center text-muted">No payments recorded today</td></tr>
                        <?php else: ?>
                            <?php foreach ($payments as $payment): ?>
                                <tr>
                                    <td><?= date('h:i A', strtotime($payment['issued_at'])) ?></td>
                                    <td>
                                        <?= htmlspecialchars($payment['patient_name']) ?><br>
                                        <small class="text-muted">#<?= htmlspecialchars($payment['patient_number']) ?></small>
                                    </td>
                                    <td><strong>K<?= number_format($payment['total'], 2) ?></strong></td>
                                    <td><?= htmlspecialchars($payment['description'] ?? 'N/A') ?></td>
                                    <td>
                                        <?php
                                        preg_match('/Receipt: ([A-Z0-9]+)/', $payment['notes'] ?? '', $matches);
                                        $receipt = $matches[1] ?? 'N/A';
                                        ?>
                                        <span class="badge bg-success"><?= $receipt ?></span>
                                    </td>
                                    <td>
                                        <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this payment? This action cannot be undone.');">
                                            <input type="hidden" name="invoice_id" value="<?= $payment['id'] ?>">
                                            <button type="submit" name="delete_payment" class="btn btn-sm btn-danger" title="Delete Payment">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Payment Modal -->
    <div class="modal fade" id="paymentModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Record Payment</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label>Patient *</label>
                            <select name="patient_id" class="form-control" required>
                                <option value="">Select Patient</option>
                                <?php foreach ($all_patients as $patient): ?>
                                    <option value="<?= $patient['id'] ?>">
                                        <?= htmlspecialchars($patient['name']) ?> (#<?= htmlspecialchars($patient['patient_number']) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label>Amount (ZMW) *</label>
                            <input type="number" name="amount" class="form-control" step="0.01" required>
                        </div>
                        <div class="mb-3">
                            <label>Payment Method *</label>
                            <select name="payment_method" class="form-control" required>
                                <option value="cash">Cash</option>
                                <option value="mobile_money">Mobile Money</option>
                                <option value="card">Card</option>
                                <option value="bank_transfer">Bank Transfer</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label>Description</label>
                            <textarea name="description" class="form-control" rows="2" placeholder="e.g., Consultation fee, Lab tests, etc."></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" name="record_payment" class="btn btn-primary">Record Payment</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
