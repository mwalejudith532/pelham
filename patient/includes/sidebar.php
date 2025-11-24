<?php
// Get current page name for active state
$current_page = basename($_SERVER['PHP_SELF']);
?>

<div class="sidebar">
    <div class="sidebar-header">
        <h5><i class="fas fa-user-circle"></i> Patient Portal</h5>
    </div>
    
    <nav class="sidebar-nav">
        <a href="index.php" class="sidebar-link <?= $current_page === 'index.php' ? 'active' : '' ?>">
            <i class="fas fa-tachometer-alt"></i>
            <span>Dashboard</span>
        </a>
        
        <a href="book-appointment.php" class="sidebar-link <?= $current_page === 'book-appointment.php' ? 'active' : '' ?>">
            <i class="fas fa-calendar-plus"></i>
            <span>Book Appointment</span>
        </a>
        
        <a href="appointments.php" class="sidebar-link <?= $current_page === 'appointments.php' ? 'active' : '' ?>">
            <i class="fas fa-calendar-check"></i>
            <span>My Appointments</span>
        </a>
        
        <a href="view-records.php" class="sidebar-link <?= $current_page === 'view-records.php' ? 'active' : '' ?>">
            <i class="fas fa-file-medical"></i>
            <span>Medical Records</span>
        </a>
        
        <a href="invoices.php" class="sidebar-link <?= $current_page === 'invoices.php' ? 'active' : '' ?>">
            <i class="fas fa-receipt"></i>
            <span>Billing & Invoices</span>
        </a>
        
        <a href="contact-clinic.php" class="sidebar-link <?= $current_page === 'contact-clinic.php' ? 'active' : '' ?>">
            <i class="fas fa-envelope"></i>
            <span>Contact Clinic</span>
        </a>
        
        <a href="edit-profile.php" class="sidebar-link <?= $current_page === 'edit-profile.php' ? 'active' : '' ?>">
            <i class="fas fa-user-edit"></i>
            <span>Edit Profile</span>
        </a>
        
        <div class="sidebar-divider"></div>
        
        <a href="../authentication/logout.php" class="sidebar-link logout-link">
            <i class="fas fa-sign-out-alt"></i>
            <span>Logout</span>
        </a>
    </nav>
</div>

<!-- Sidebar Toggle Button for Mobile -->
<button class="sidebar-toggle d-lg-none" onclick="toggleSidebar()">
    <i class="fas fa-bars"></i>
</button>

<style>
:root {
    --primary: #7FFFD4;
    --secondary: #808080;
    --dark: #2c3e50;
    --light: #f8f9fa;
    --success: #28a745;
    --danger: #dc3545;
}

.sidebar {
    position: fixed;
    top: 0;
    left: 0;
    height: 100vh;
    width: 280px;
    background: linear-gradient(180deg, var(--dark), #34495e);
    color: white;
    z-index: 1000;
    transform: translateX(-100%);
    transition: transform 0.3s ease;
    overflow-y: auto;
}

.sidebar.show {
    transform: translateX(0);
}

@media (min-width: 992px) {
    .sidebar {
        transform: translateX(0);
    }
    
    body {
        margin-left: 280px;
    }
}

.sidebar-header {
    padding: 1.5rem;
    border-bottom: 1px solid rgba(255,255,255,0.1);
    background: rgba(0,0,0,0.2);
}

.sidebar-header h5 {
    margin: 0;
    font-weight: 600;
    color: var(--primary);
}

.sidebar-nav {
    padding: 1rem 0;
}

.sidebar-link {
    display: flex;
    align-items: center;
    padding: 1rem 1.5rem;
    color: rgba(255,255,255,0.8);
    text-decoration: none;
    transition: all 0.3s ease;
    border-left: 3px solid transparent;
}

.sidebar-link:hover {
    background: rgba(255,255,255,0.1);
    color: white;
    border-left-color: var(--primary);
}

.sidebar-link.active {
    background: rgba(127, 255, 212, 0.2);
    color: var(--primary);
    border-left-color: var(--primary);
    font-weight: 600;
}

.sidebar-link i {
    width: 20px;
    margin-right: 12px;
    font-size: 1.1rem;
}

.sidebar-link span {
    font-size: 0.95rem;
}

.sidebar-divider {
    height: 1px;
    background: rgba(255,255,255,0.1);
    margin: 1rem 0;
}

.logout-link {
    color: rgba(220, 53, 69, 0.8) !important;
}

.logout-link:hover {
    background: rgba(220, 53, 69, 0.1);
    color: var(--danger) !important;
    border-left-color: var(--danger);
}

.sidebar-toggle {
    position: fixed;
    top: 20px;
    left: 20px;
    z-index: 1001;
    background: var(--primary);
    color: var(--dark);
    border: none;
    border-radius: 8px;
    padding: 12px;
    font-size: 1.2rem;
    cursor: pointer;
    box-shadow: 0 4px 12px rgba(0,0,0,0.15);
    transition: all 0.3s ease;
}

.sidebar-toggle:hover {
    background: #66f7c8;
    transform: scale(1.05);
}

/* Overlay for mobile */
.sidebar-overlay {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0,0,0,0.5);
    z-index: 999;
    display: none;
}

.sidebar-overlay.show {
    display: block;
}

@media (max-width: 991px) {
    body {
        margin-left: 0;
    }
}
</style>

<script>
function toggleSidebar() {
    const sidebar = document.querySelector('.sidebar');
    const overlay = document.querySelector('.sidebar-overlay') || createOverlay();
    
    sidebar.classList.toggle('show');
    overlay.classList.toggle('show');
}

function createOverlay() {
    const overlay = document.createElement('div');
    overlay.className = 'sidebar-overlay';
    overlay.onclick = toggleSidebar;
    document.body.appendChild(overlay);
    return overlay;
}

// Close sidebar when clicking on overlay
document.addEventListener('DOMContentLoaded', function() {
    const overlay = document.querySelector('.sidebar-overlay');
    if (overlay) {
        overlay.addEventListener('click', toggleSidebar);
    }
});
</script>