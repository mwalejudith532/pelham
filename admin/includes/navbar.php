<nav class="navbar navbar-expand-lg fixed-top">
    <div class="container">
        <a class="navbar-brand fw-bold" href="index.php">
            <i class="fas fa-clinic-medical text-info me-2"></i> Pelham Clinic
        </a>
        <div class="ms-auto d-flex align-items-center">
            <div class="live-clock me-3">
                <i class="fas fa-clock"></i> 
                <span id="live-time"><?= $zm_time ?></span>
            </div>
            <a href="../authentication/logout.php" class="btn btn-outline-dark btn-sm">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
        </div>
    </div>
</nav>
