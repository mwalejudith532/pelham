<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

if (!is_logged_in() || $_SESSION['role'] !== 'patient') {
    redirect('../authentication/login.php');
}

$user_id = $_SESSION['user_id'];
$stmt = $pdo->prepare("SELECT id FROM patients WHERE user_id = ?");
$stmt->execute([$user_id]);
$patient_id = $stmt->fetchColumn();

$stmt = $pdo->prepare("
    SELECT i.*, pm.name AS payment_method 
    FROM invoices i 
    LEFT JOIN payment_methods pm ON i.payment_method_id = pm.id 
    WHERE i.patient_id = ? 
    ORDER BY i.issued_at DESC
");
$stmt->execute([$patient_id]);
$invoices = $stmt->fetchAll();

date_default_timezone_set('Africa/Lusaka');
$zm_time = date('H:i');
$zm_date = date('l, F j, Y');
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Invoices | Pelham Clinic</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"/>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css"/>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet"/>
    <style>
        :root {
            --primary: #7FFFD4;   /* Aquamarine */
            --secondary: #808080; /* Gray */
            --dark: #2c3e50;
            --success: #28a745;
            --danger: #dc3545;
            --warning: #ffc107;
            --info: #17a2b8;
        }

        * { 
            font-family: 'Poppins', sans-serif; 
            box-sizing: border-box;
        }
        
        .container {
            padding-left: 15px;
            padding-right: 15px;
        }
        body {
            background: linear-gradient(135deg, #f0f8ff, #e6f9f5);
            min-height: 100vh;
            padding-top: 20px;
        }

        .navbar {
            background: var(--primary) !important;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }
        .nav-link {
            color: var(--dark) !important;
            font-weight: 500;
        }

        .page-header {
            background: linear-gradient(135deg, var(--primary), #66f7c8);
            color: var(--dark);
            padding: 2.5rem 0;
            margin-bottom: 2rem;
            border-radius: 0 0 20px 20px;
            margin-top: 0;
        }

        .invoice-card {
            background: white;
            border-radius: 18px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.08);
            overflow: visible;
        }

        .invoice-summary {
            background: linear-gradient(135deg, #f8f9fa, #e9ecef);
            padding: 1.5rem;
            border-radius: 12px;
            margin-bottom: 2rem;
        }

        .summary-item {
            text-align: center;
            padding: 1rem;
        }
        .summary-item h4 {
            color: var(--dark);
            font-weight: 700;
            margin-bottom: 0.5rem;
        }
        .summary-item p {
            color: var(--secondary);
            margin: 0;
            font-size: 0.9rem;
        }

        .invoice-item {
            border: 1px solid #eee;
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 1rem;
            transition: all 0.3s ease;
            word-wrap: break-word;
            overflow-wrap: break-word;
        }
        .invoice-item:hover {
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
            transform: translateY(-2px);
        }

        .invoice-header {
            display: flex;
            justify-content: between;
            align-items: center;
            margin-bottom: 1rem;
        }

        .invoice-number {
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--dark);
        }

        .invoice-date {
            color: var(--secondary);
            font-size: 0.9rem;
        }

        .invoice-amount {
            font-size: 1.3rem;
            font-weight: 700;
            color: var(--success);
        }

        .status-badge {
            padding: 6px 12px;
            border-radius: 50px;
            font-size: 0.8rem;
            font-weight: 600;
            text-transform: uppercase;
        }
        .status-paid {
            background: var(--success);
            color: white;
        }
        .status-unpaid {
            background: var(--danger);
            color: white;
        }
        .status-pending {
            background: var(--warning);
            color: var(--dark);
        }

        .btn-pay {
            background: var(--warning);
            color: var(--dark);
            border-radius: 50px;
            padding: 8px 20px;
            font-weight: 600;
            transition: 0.3s;
        }
        .btn-pay:hover {
            background: #e0a800;
            transform: translateY(-2px);
        }

        .btn-download {
            background: var(--info);
            color: white;
            border-radius: 50px;
            padding: 8px 20px;
            font-weight: 600;
            transition: 0.3s;
        }
        .btn-download:hover {
            background: #117a8b;
            transform: translateY(-2px);
        }

        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
            color: var(--secondary);
        }
        .empty-state i {
            font-size: 4rem;
            color: #ccc;
            margin-bottom: 1rem;
        }
        .empty-state h5 {
            color: var(--dark);
            margin-bottom: 1rem;
        }

        @media (max-width: 768px) {
            .invoice-header {
                flex-direction: column;
                align-items: flex-start;
            }
            .invoice-actions {
                margin-top: 1rem;
                width: 100%;
            }
            .invoice-number, .invoice-date, .invoice-amount {
                font-size: 0.9rem;
                word-break: break-word;
            }
            .summary-item h4 {
                font-size: 1.2rem;
            }
        }
    </style>
</head>
<body>

<!-- Sidebar -->
<?php include 'includes/sidebar.php'; ?> 

<div class="page-header text-center">
    <div class="container">
        <h2>Receipt Invoices</h2>
        <p class="lead">View and pay your medical bills</p>

    </div>
</div>

<div class="container pb-5">
    <div class="row justify-content-center">
        <div class="col-lg-10">
            
            <?php if ($invoices): ?>
                <!-- Invoice Summary -->
                <?php 
                $total_amount = array_sum(array_column($invoices, 'total'));
                $paid_invoices = array_filter($invoices, fn($inv) => $inv['status'] === 'paid');
                $unpaid_invoices = array_filter($invoices, fn($inv) => $inv['status'] === 'unpaid');
                $paid_amount = array_sum(array_column($paid_invoices, 'total'));
                $unpaid_amount = array_sum(array_column($unpaid_invoices, 'total'));
                ?>
                
                <div class="invoice-summary">
                    <div class="row">
                        <div class="col-md-3">
                            <div class="summary-item">
                                <h4><?= count($invoices) ?></h4>
                                <p>Total Invoices</p>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="summary-item">
                                <h4>ZMW <?= number_format($total_amount, 2) ?></h4>
                                <p>Total Amount</p>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="summary-item">
                                <h4 class="text-success">ZMW <?= number_format($paid_amount, 2) ?></h4>
                                <p>Paid</p>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="summary-item">
                                <h4 class="text-danger">ZMW <?= number_format($unpaid_amount, 2) ?></h4>
                                <p>Outstanding</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Invoice List -->
                <div class="invoice-card">
                    <div class="card-body p-4">
                        <h5 class="mb-4"><i class="fas fa-receipt"></i> Invoice History</h5>
                        
                        <?php foreach ($invoices as $inv): ?>
                            <div class="invoice-item">
                                <div class="row align-items-center">
                                    <div class="col-md-3">
                                        <div class="invoice-number">
                                            <i class="fas fa-file-invoice"></i>
                                            #<?= str_pad($inv['id'], 5, '0', STR_PAD_LEFT) ?>
                                        </div>
                                        <div class="invoice-date">
                                            <i class="fas fa-calendar"></i>
                                            <?= date('d M Y', strtotime($inv['issued_at'])) ?>
                                        </div>
                                    </div>
                                    
                                    <div class="col-md-3">
                                        <div class="invoice-amount">
                                            ZMW <?= number_format($inv['total'], 2) ?>
                                        </div>
                                        <?php if ($inv['payment_method']): ?>
                                            <small class="text-muted">
                                                <i class="fas fa-credit-card"></i>
                                                <?= htmlspecialchars($inv['payment_method']) ?>
                                            </small>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <div class="col-md-3">
                                        <span class="status-badge status-<?= $inv['status'] ?>">
                                            <i class="fas fa-<?= $inv['status'] === 'paid' ? 'check-circle' : ($inv['status'] === 'unpaid' ? 'exclamation-circle' : 'clock') ?>"></i>
                                            <?= ucfirst($inv['status']) ?>
                                        </span>
                                    </div>
                                    
                                    <div class="col-md-3 text-end invoice-actions">
                                        <?php if ($inv['status'] === 'unpaid'): ?>
                                            <a href="pay-invoice.php?id=<?= $inv['id'] ?>" class="btn btn-pay btn-sm">
                                                <i class="fas fa-credit-card"></i> Pay Now
                                            </a>
                                        <?php else: ?>
                                            <a href="invoice-pdf.php?id=<?= $inv['id'] ?>" class="btn btn-download btn-sm" target="_blank">
                                                <i class="fas fa-download"></i> Download PDF
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                
            <?php else: ?>
                <div class="invoice-card">
                    <div class="empty-state">
                        <i class="fas fa-receipt"></i>
                        <h5>No Invoices Yet</h5>
                        <p>You don't have any medical bills at the moment.<br>
                        When you receive treatment, invoices will appear here.</p>
                        <a href="book-appointment.php" class="btn btn-primary mt-3">
                            <i class="fas fa-calendar-plus"></i> Book Appointment
                        </a>
                    </div>
                </div>
            <?php endif; ?>

            <div class="text-center mt-4">
                <a href="index.php" class="text-muted">
                    <i class="fas fa-arrow-left"></i> Back to Dashboard
                </a>
            </div>
        </div>
    </div>
</div>

<footer class="bg-dark text-light text-center py-4 mt-5">
    <p class="mb-0">© 2025 Pelham Clinic | Woodlands, Lusaka, Zambia</p>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    setInterval(() => {
        const now = new Date();
        const opts = { timeZone: 'Africa/Lusaka', hour: '2-digit', minute: '2-digit', hour12: false };
        document.getElementById('live-time').textContent = now.toLocaleTimeString('en-GB', opts);
    }, 1000);
</script>
</body>
</html>