<?php
require_once '../includes/config.php';
require_once '../authentication/includes/functions.php';
require_once '../includes/lab-functions.php';

if (!is_logged_in() || $_SESSION['role'] !== 'receptionist') {
    redirect('../receptionist-access.php');
}

$message = '';

// Handle result upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['upload_result'])) {
    $order_item_id = $_POST['order_item_id'];
    $result_value = $_POST['result_value'];
    $reference_range = $_POST['reference_range'];
    $unit = $_POST['unit'];
    $status = $_POST['status'];
    $notes = $_POST['notes'];
    
    $files = [];
    if (!empty($_FILES['result_files']['name'][0])) {
        for ($i = 0; $i < count($_FILES['result_files']['name']); $i++) {
            $files[] = [
                'name' => $_FILES['result_files']['name'][$i],
                'tmp_name' => $_FILES['result_files']['tmp_name'][$i],
                'type' => $_FILES['result_files']['type'][$i],
                'size' => $_FILES['result_files']['size'][$i],
                'error' => $_FILES['result_files']['error'][$i]
            ];
        }
    }
    
    $result = uploadLabResult($order_item_id, $result_value, $reference_range, $unit, $status, $notes, $_SESSION['user_id'], $files);
    
    if ($result['success']) {
        $message = '<div class="alert alert-success">Lab result uploaded successfully!</div>';
    } else {
        $message = '<div class="alert alert-danger">Error: ' . $result['error'] . '</div>';
    }
}

// Get pending lab orders
$pending_orders = getPendingLabOrders();

date_default_timezone_set('Africa/Lusaka');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lab Results | Pelham Clinic</title>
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
        .order-card {
            border-left: 4px solid #17a2b8;
            padding: 15px;
            margin-bottom: 15px;
            background: #f8f9fa;
            border-radius: 8px;
        }
        .priority-urgent { border-left-color: #ffc107; }
        .priority-stat { border-left-color: #dc3545; }
    </style>
</head>
<body>
    <?php include 'includes/sidebar.php'; ?>
    <div class="main-content">
        <div class="page-header">
            <h2><i class="fas fa-flask"></i> Lab Results Management</h2>
        </div>

        <?= $message ?>

        <div class="content-card">
            <h5 class="mb-4">Pending Lab Orders</h5>
            <?php if (empty($pending_orders)): ?>
                <p class="text-muted">No pending lab orders</p>
            <?php else: ?>
                <?php foreach ($pending_orders as $order): ?>
                    <div class="order-card priority-<?= $order['priority'] ?>">
                        <div class="row align-items-center">
                            <div class="col-md-8">
                                <h6 class="mb-1"><?= htmlspecialchars($order['patient_name']) ?></h6>
                                <small class="text-muted">
                                    Patient #: <?= htmlspecialchars($order['patient_number']) ?> | 
                                    Ordered by: Dr. <?= htmlspecialchars($order['doctor_name']) ?>
                                </small>
                                <div class="mt-2">
                                    <span class="badge bg-<?= $order['priority'] === 'stat' ? 'danger' : ($order['priority'] === 'urgent' ? 'warning' : 'info') ?>">
                                        <?= strtoupper($order['priority']) ?>
                                    </span>
                                    <span class="badge bg-secondary"><?= htmlspecialchars($order['tests']) ?></span>
                                </div>
                                <div class="mt-2 small text-muted">
                                    Ordered: <?= date('M d, Y h:i A', strtotime($order['order_date'])) ?>
                                </div>
                                <?php if ($order['clinical_notes']): ?>
                                    <div class="mt-2 small">
                                        <strong>Notes:</strong> <?= htmlspecialchars($order['clinical_notes']) ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div class="col-md-4 text-end">
                                <button class="btn btn-sm btn-primary" onclick="showUploadModal(<?= $order['id'] ?>)">
                                    <i class="fas fa-upload"></i> Upload Results
                                </button>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Upload Result Modal -->
    <div class="modal fade" id="uploadModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Upload Lab Results</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" enctype="multipart/form-data">
                    <div class="modal-body">
                        <div id="orderItems"></div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" name="upload_result" class="btn btn-primary">Upload Result</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function showUploadModal(orderId) {
            fetch(`get-lab-order-items.php?order_id=${orderId}`)
                .then(res => res.json())
                .then(items => {
                    let html = '';
                    items.forEach(item => {
                        if (!item.result_value) { // Only show items without results
                            html += `
                                <div class="mb-4 p-3 border rounded">
                                    <h6>${item.test_name} (${item.test_code})</h6>
                                    <input type="hidden" name="order_item_id" value="${item.id}">
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label>Result Value *</label>
                                            <textarea name="result_value" class="form-control" rows="2" required></textarea>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label>Reference Range</label>
                                            <input type="text" name="reference_range" class="form-control" value="${item.normal_range || ''}">
                                        </div>
                                        <div class="col-md-4 mb-3">
                                            <label>Unit</label>
                                            <input type="text" name="unit" class="form-control" value="${item.unit || ''}">
                                        </div>
                                        <div class="col-md-4 mb-3">
                                            <label>Status</label>
                                            <select name="status" class="form-control">
                                                <option value="normal">Normal</option>
                                                <option value="abnormal">Abnormal</option>
                                                <option value="critical">Critical</option>
                                            </select>
                                        </div>
                                        <div class="col-md-4 mb-3">
                                            <label>Result Files</label>
                                            <input type="file" name="result_files[]" class="form-control" multiple accept=".pdf,.jpg,.jpeg,.png">
                                        </div>
                                        <div class="col-12 mb-3">
                                            <label>Notes</label>
                                            <textarea name="notes" class="form-control" rows="2"></textarea>
                                        </div>
                                    </div>
                                </div>
                            `;
                        }
                    });
                    
                    if (html === '') {
                        html = '<p class="text-muted">All tests for this order have results uploaded.</p>';
                    }
                    
                    document.getElementById('orderItems').innerHTML = html;
                    new bootstrap.Modal(document.getElementById('uploadModal')).show();
                });
        }
    </script>
</body>
</html>