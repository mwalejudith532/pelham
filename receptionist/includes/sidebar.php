<?php
$current_page = basename($_SERVER['PHP_SELF']);
?>
<style>
    :root {
        --primary: #7FFFD4;
        --secondary: #808080;
        --dark: #2c3e50;
    }
    .sidebar {
        position: fixed;
        top: 0;
        left: 0;
        height: 100vh;
        width: 260px;
        background: linear-gradient(135deg, var(--primary), #66f7c8);
        padding: 20px 0;
        box-shadow: 2px 0 10px rgba(0,0,0,0.1);
        z-index: 1000;
        overflow-y: auto;
    }
    .sidebar-header {
        padding: 0 20px 20px;
        border-bottom: 1px solid rgba(255,255,255,0.2);
        margin-bottom: 20px;
    }
    .sidebar-header h4 {
        color: var(--dark);
        font-weight: 700;
        margin: 0;
        font-size: 1.3rem;
    }
    .sidebar-header p {
        color: var(--dark);
        opacity: 0.8;
        margin: 5px 0 0;
        font-size: 0.85rem;
    }
    .nav-menu {
        list-style: none;
        padding: 0;
        margin: 0;
    }
    .nav-item {
        margin: 5px 0;
    }
    .nav-link {
        display: flex;
        align-items: center;
        padding: 12px 20px;
        color: var(--dark);
        text-decoration: none;
        transition: all 0.3s ease;
        border-left: 3px solid transparent;
    }
    .nav-link:hover {
        background: rgba(255,255,255,0.3);
        color: var(--dark);
        border-left-color: var(--secondary);
    }
    .nav-link.active {
        background: rgba(255,255,255,0.4);
        color: var(--dark);
        border-left-color: var(--secondary);
        font-weight: 600;
    }
    .nav-link i {
        width: 25px;
        margin-right: 12px;
        font-size: 1.1rem;
    }
    .user-info {
        padding: 15px 20px;
        border-top: 1px solid rgba(44, 62, 80, 0.2);
        margin-top: 20px;
    }
    .user-info p {
        color: var(--dark);
        margin: 0;
        font-size: 0.9rem;
    }
    .user-info small {
        color: var(--dark);
        opacity: 0.7;
        font-size: 0.75rem;
    }
    .main-content {
        margin-left: 260px;
        padding: 30px;
        min-height: 100vh;
    }
</style>

<div class="sidebar">
    <div class="sidebar-header">
        <h4><i class="fas fa-desktop"></i> Reception</h4>
        <p>Front Desk Portal</p>
    </div>
    <ul class="nav-menu">
        <li class="nav-item">
            <a href="index.php" class="nav-link <?= $current_page == 'index.php' ? 'active' : '' ?>">
                <i class="fas fa-chart-line"></i>
                <span>Dashboard</span>
            </a>
        </li>
        <li class="nav-item">
            <a href="appointments.php" class="nav-link <?= $current_page == 'appointments.php' ? 'active' : '' ?>">
                <i class="fas fa-calendar-alt"></i>
                <span>Appointments</span>
            </a>
        </li>
        <li class="nav-item">
            <a href="patients.php" class="nav-link <?= $current_page == 'patients.php' ? 'active' : '' ?>">
                <i class="fas fa-users"></i>
                <span>Patients</span>
            </a>
        </li>
        <li class="nav-item">
            <a href="check-in.php" class="nav-link <?= $current_page == 'check-in.php' ? 'active' : '' ?>">
                <i class="fas fa-clipboard-check"></i>
                <span>Check-In/Out</span>
            </a>
        </li>
        <li class="nav-item">
            <a href="admissions.php" class="nav-link <?= in_array($current_page, ['admissions.php', 'discharge.php', 'transfer.php']) ? 'active' : '' ?>">
                <i class="fas fa-procedures"></i>
                <span>ADT System</span>
            </a>
        </li>
        <li class="nav-item">
            <a href="bed-occupancy.php" class="nav-link <?= $current_page == 'bed-occupancy.php' ? 'active' : '' ?>">
                <i class="fas fa-bed"></i>
                <span>Bed Occupancy</span>
            </a>
        </li>
        <li class="nav-item">
            <a href="lab-results.php" class="nav-link <?= $current_page == 'lab-results.php' ? 'active' : '' ?>">
                <i class="fas fa-flask"></i>
                <span>Lab Results</span>
            </a>
        </li>
        <li class="nav-item">
            <a href="visitor-log.php" class="nav-link <?= $current_page == 'visitor-log.php' ? 'active' : '' ?>">
                <i class="fas fa-users"></i>
                <span>Visitor Log</span>
            </a>
        </li>
        <li class="nav-item">
            <a href="communications.php" class="nav-link <?= $current_page == 'communications.php' ? 'active' : '' ?>">
                <i class="fas fa-comments"></i>
                <span>Communications</span>
            </a>
        </li>
        <li class="nav-item">
            <a href="payments.php" class="nav-link <?= $current_page == 'payments.php' ? 'active' : '' ?>">
                <i class="fas fa-money-bill-wave"></i>
                <span>Payments</span>
            </a>
        </li>
        <li class="nav-item">
            <a href="reports.php" class="nav-link <?= $current_page == 'reports.php' ? 'active' : '' ?>">
                <i class="fas fa-file-alt"></i>
                <span>Reports</span>
            </a>
        </li>
        <li class="nav-item">
            <a href="scheduled-reports.php" class="nav-link <?= $current_page == 'scheduled-reports.php' ? 'active' : '' ?>">
                <i class="fas fa-clock"></i>
                <span>Scheduled Reports</span>
            </a>
        </li>
        <li class="nav-item">
            <a href="profile.php" class="nav-link <?= $current_page == 'profile.php' ? 'active' : '' ?>">
                <i class="fas fa-user-circle"></i>
                <span>Profile</span>
            </a>
        </li>
        <li class="nav-item">
            <a href="../authentication/logout.php" class="nav-link">
                <i class="fas fa-sign-out-alt"></i>
                <span>Logout</span>
            </a>
        </li>
    </ul>
    <div class="user-info">
        <p><strong><?= htmlspecialchars($_SESSION['name']) ?></strong></p>
        <small>Receptionist</small>
    </div>
</div>
