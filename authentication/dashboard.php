<?php
require_once 'includes/header.php';
require_login();

$role = $_SESSION['role'];
$name = $_SESSION['name'];
?>

<div class="container mt-5">
    <div class="alert alert-success text-center">
        <h4>Welcome back, <strong><?= htmlspecialchars($name) ?></strong>!</h4>
        <p>You are logged in as: <strong><?= ucfirst($role) ?></strong></p>
    </div>

    <?php if ($role === 'patient'): ?>
        <div class="row">
            <div class="col-md-4">
                <div class="card text-center p-4 shadow">
                    <i class="fas fa-calendar-check fa-3x text-primary mb-3"></i>
                    <h5>Book Appointment</h5>
                    <a href="appointmenat-scheduling.php" class="btn btn-custom">Go</a>
                </div>
            </div>
            <!-- Add more patient features -->
        </div>
    <?php elseif ($role === 'doctor'): ?>
        <p>View patient records, prescribe, etc.</p>
    <?php elseif ($role === 'admin'): ?>
        <p>Manage staff, reports, inventory.</p>
    <?php endif; ?>
</div>

<?php require_once 'includes/footer.php'; ?>