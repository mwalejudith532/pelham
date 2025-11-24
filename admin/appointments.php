<?php
require_once 'includes/config.php';  // ← Fixed path
require_once 'includes/functions.php';

// === 1. AUTHENTICATION & ROLE CHECK ===
if (!is_logged_in() || $_SESSION['role'] !== 'admin') {
    redirect('../authentication/login.php');
}

$user_id = $_SESSION['user_id'];

// === 2. FETCH ADMIN NAME ===
$stmt = $pdo->prepare("SELECT first_name, last_name FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$admin = $stmt->fetch();
$admin_name = $admin ? $admin['first_name'] . ' ' . $admin['last_name'] : 'Admin';

// === 3. FILTERS & SEARCH ===
$filter_status = $_GET['status'] ?? 'all';
$filter_doctor = $_GET['doctor'] ?? 'all';
$filter_date = $_GET['date'] ?? '';
$search = trim($_GET['search'] ?? '');

// === 4. PAGINATION ===
$per_page = 10;
$page = max(1, (int)($_GET['page'] ?? 1));
$offset = ($page - 1) * $per_page;

// === 5. BUILD WHERE CLAUSE ===
$where = [];
$params = [];

if ($filter_status !== 'all') {
    $where[] = "a.status = ?";
    $params[] = $filter_status;
}

if ($filter_doctor !== 'all') {
    $where[] = "a.doctor_id = ?";
    $params[] = $filter_doctor;
}

if ($filter_date) {
    $where[] = "DATE(a.appointment_date) = ?";
    $params[] = $filter_date;
}

if ($search) {
    $where[] = "(p.patient_number LIKE ? OR CONCAT(up.first_name, ' ', up.last_name) LIKE ?)";
    $like = "%$search%";
    $params[] = $like;
    $params[] = $like;
}

$where_clause = $where ? 'WHERE ' . implode(' AND ', $where) : '';

// === 6. COUNT TOTAL (Fixed: Use up alias) ===
$count_stmt = $pdo->prepare("
    SELECT COUNT(*) 
    FROM appointments a
    JOIN patients p ON a.patient_id = p.id
    JOIN users up ON p.user_id = up.id
    JOIN users ud ON a.doctor_id = ud.id
    $where_clause
");
$count_stmt->execute($params);
$total = $count_stmt->fetchColumn();
$pages = ceil($total / $per_page);

// === 7. FETCH APPOINTMENTS (Fixed aliases) ===
$stmt = $pdo->prepare("
    SELECT 
        a.*,
        p.patient_number,
        CONCAT(up.first_name, ' ', up.last_name) AS patient_name,
        CONCAT(ud.first_name, ' ', ud.last_name) AS doctor_name
    FROM appointments a
    JOIN patients p ON a.patient_id = p.id
    JOIN users up ON p.user_id = up.id
    JOIN users ud ON a.doctor_id = ud.id
    $where_clause
    ORDER BY a.appointment_date DESC
    LIMIT ? OFFSET ?
");
$params[] = $per_page;
$params[] = $offset;
$stmt->execute($params);
$appointments = $stmt->fetchAll();

// === 8. FETCH DOCTORS FOR FILTER ===
$doctors = $pdo->query("SELECT id, first_name, last_name FROM users WHERE role = 'doctor' ORDER BY first_name")->fetchAll();

// === 9. HANDLE ACTIONS (Cancel, Complete, Delete) ===
if ($_POST['action'] ?? false) {
    $appt_id = (int)$_POST['appointment_id'];
    $action = $_POST['action'];

    if ($action === 'cancel') {
        $stmt = $pdo->prepare("UPDATE appointments SET status = 'cancelled' WHERE id = ?");
        $stmt->execute([$appt_id]);
        log_activity($pdo, $user_id, "Cancelled appointment ID #$appt_id");
    } elseif ($action === 'complete') {
        $stmt = $pdo->prepare("UPDATE appointments SET status = 'completed' WHERE id = ?");
        $stmt->execute([$appt_id]);
        log_activity($pdo, $user_id, "Marked appointment ID #$appt_id as completed");
    } elseif ($action === 'delete') {
        $stmt = $pdo->prepare("DELETE FROM appointments WHERE id = ?");
        $stmt->execute([$appt_id]);
        log_activity($pdo, $user_id, "Deleted appointment ID #$appt_id");
    }

    redirect("appointments.php?" . http_build_query($_GET));
}

// === 10. LIVE ZAMBIA TIME ===
date_default_timezone_set('Africa/Lusaka');
$zm_time = date('h:i A');
$zm_date = date('l, F j, Y');
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Appointments | Admin | Pelham Clinic</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"/>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css"/>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet"/>

    <style>
        :root {
            --primary: #7FFFD4;
            --secondary: #808080;
            --dark: #2c3e50;
        }

        * { font-family: 'Poppins', sans-serif; }
        body {
            background: linear-gradient(135deg, #f0f8ff, #e6f9f5);
            min-height: 100vh;
            padding-top: 80px; /* Account for fixed navbar */
        }

        .navbar {
            background: var(--primary) !important;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }

        .page-header {
            background: linear-gradient(135deg, var(--primary), #66f7c8);
            color: var(--dark);
            padding: 2rem 0;
            border-radius: 0 0 20px 20px;
        }

        .filter-card {
            background: white;
            border-radius: 16px;
            padding: 1.5rem;
            box-shadow: 0 5px 20px rgba(0,0,0,0.06);
        }

        .table th {
            font-weight: 600;
            color: var(--dark);
        }

        .live-clock {
            background: rgba(255,255,255,0.3);
            border-radius: 10px;
            padding: 6px 12px;
            font-size: 0.9rem;
            display: inline-block;
        }

        .badge-status {
            font-size: 0.8rem;
            padding: 0.4em 0.8em;
        }
    </style>
</head>
<body>
    <?php include 'includes/sidebar.php'; ?>
    
    <div class="main-content">
        <div class="page-header">
            <h2><i class="fas fa-calendar-alt"></i> All Appointments</h2>
            <p>View, filter, and manage all clinic appointments</p>
        </div>

        <!-- Filters -->
        <div class="filter-card mb-4">
        <form method="GET" class="row g-3">
            <div class="col-md-3">
                <label class="form-label">Status</label>
                <select name="status" class="form-select">
                    <option value="all" <?= $filter_status === 'all' ? 'selected' : '' ?>>All</option>
                    <option value="scheduled" <?= $filter_status === 'scheduled' ? 'selected' : '' ?>>Scheduled</option>
                    <option value="completed" <?= $filter_status === 'completed' ? 'selected' : '' ?>>Completed</option>
                    <option value="cancelled" <?= $filter_status === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Doctor</label>
                <select name="doctor" class="form-select">
                    <option value="all">All Doctors</option>
                    <?php foreach ($doctors as $doc): ?>
                        <option value="<?= $doc['id'] ?>" <?= $filter_doctor == $doc['id'] ? 'selected' : '' ?>>
                            Dr. <?= htmlspecialchars($doc['first_name'] . ' ' . $doc['last_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Date</label>
                <input type="date" name="date" class="form-control" value="<?= htmlspecialchars($filter_date) ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label">Search</label>
                <div class="input-group">
                    <input type="text" name="search" class="form-control" placeholder="Patient # or Name" value="<?= htmlspecialchars($search) ?>">
                    <button class="btn btn-outline-secondary" type="submit">Filter</button>
                </div>
            </div>
        </form>
    </div>

    <!-- Appointments Table -->
    <div class="card shadow-sm">
        <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Appointments (<?= $total ?>)</h5>
            <a href="add-appointment.php" class="btn btn-light btn-sm">New Appointment</a>
        </div>
        <div class="card-body p-0">
            <?php if ($appointments): ?>
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Date & Time</th>
                                <th>Patient</th>
                                <th>Doctor</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($appointments as $appt): ?>
                                <tr>
                                    <td><?= date('d M Y', strtotime($appt['appointment_date'])) ?><br>
                                        <small class="text-muted"><?= date('h:i A', strtotime($appt['appointment_date'])) ?></small>
                                    </td>
                                    <td><strong>#<?= htmlspecialchars($appt['patient_number']) ?></strong><br>
                                        <small><?= htmlspecialchars($appt['patient_name']) ?></small>
                                    </td>
                                    <td>Dr. <?= htmlspecialchars($appt['doctor_name']) ?></td>
                                    <td>
                                        <span class="badge bg-<?= 
                                            $appt['status'] === 'completed' ? 'success' : 
                                            ($appt['status'] === 'cancelled' ? 'danger' : 'warning')
                                        ?> badge-status">
                                            <?= ucfirst($appt['status']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($appt['status'] === 'scheduled'): ?>
                                            <form method="POST" class="d-inline">
                                                <input type="hidden" name="appointment_id" value="<?= $appt['id'] ?>">
                                                <button type="submit" name="action" value="complete" class="btn btn-success btn-sm" onclick="return confirm('Mark as completed?')">
                                                    Complete
                                                </button>
                                                <button type="submit" name="action" value="cancel" class="btn btn-danger btn-sm" onclick="return confirm('Cancel appointment?')">
                                                    Cancel
                                                </button>
                                            </form>
                                        <?php else: ?>
                                            <span class="text-muted">—</span>
                                        <?php endif; ?>
                                        <form method="POST" class="d-inline">
                                            <input type="hidden" name="appointment_id" value="<?= $appt['id'] ?>">
                                            <button type="submit" name="action" value="delete" class="btn btn-outline-danger btn-sm" onclick="return confirm('Are you sure you want to delete this appointment? This action cannot be undone.')">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <p class="text-center text-muted p-4">No appointments found.</p>
            <?php endif; ?>
        </div>
    </div>

    <!-- Pagination -->
    <?php if ($pages > 1): ?>
        <nav class="mt-4">
            <ul class="pagination justify-content-center">
                <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                    <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $page - 1])) ?>">Previous</a>
                </li>
                <?php for ($i = max(1, $page - 2); $i <= min($pages, $page + 2); $i++): ?>
                    <li class="page-item <?= $i == $page ? 'active' : '' ?>">
                        <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $i])) ?>"><?= $i ?></a>
                    </li>
                <?php endfor; ?>
                <li class="page-item <?= $page >= $pages ? 'disabled' : '' ?>">
                    <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $page + 1])) ?>">Next</a>
                </li>
            </ul>
        </nav>
    <?php endif; ?>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>