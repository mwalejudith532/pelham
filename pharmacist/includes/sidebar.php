<?php
$current_page = basename($_SERVER['PHP_SELF']);
?>
<style>
.sidebar {
    position: fixed;
    top: 0;
    left: 0;
    height: 100vh;
    width: 280px;
    background: linear-gradient(180deg, #28a745, #20c997);
    color: white;
    z-index: 1000;
    overflow-y: auto;
    box-shadow: 2px 0 10px rgba(0,0,0,0.1);
}
.sidebar-header {
    padding: 1.5rem;
    border-bottom: 1px solid rgba(255,255,255,0.2);
    background: rgba(0,0,0,0.2);
}
.sidebar-header h5 {
    margin: 0;
    font-weight: 600;
    color: white;
}
.sidebar-nav {
    padding: 1rem 0;
}
.sidebar-link {
    display: flex;
    align-items: center;
    padding: 1rem 1.5rem;
    color: rgba(255,255,255,0.9);
    text-decoration: none;
    transition: all 0.3s ease;
    border-left: 3px solid transparent;
}
.sidebar-link:hover {
    background: rgba(255,255,255,0.1);
    color: white;
    border-left-color: white;
}
.sidebar-link.active {
    background: rgba(255,255,255,0.2);
    color: white;
    border-left-color: white;
    font-weight: 600;
}
.sidebar-link i {
    width: 20px;
    margin-right: 12px;
    font-size: 1.1rem;
}
.sidebar-divider {
    height: 1px;
    background: rgba(255,255,255,0.2);
    margin: 1rem 0;
}
</style>

<div class="sidebar">
    <div class="sidebar-header">
        <h5><i class="fas fa-pills"></i> Pharmacist Portal</h5>
    </div>
    
    <nav class="sidebar-nav">
        <a href="index.php" class="sidebar-link <?= $current_page === 'index.php' ? 'active' : '' ?>">
            <i class="fas fa-tachometer-alt"></i>
            <span>Dashboard</span>
        </a>
        
        <a href="prescriptions.php" class="sidebar-link <?= $current_page === 'prescriptions.php' ? 'active' : '' ?>">
            <i class="fas fa-prescription"></i>
            <span>Prescriptions</span>
        </a>
        
        <a href="medication-review.php" class="sidebar-link <?= $current_page === 'medication-review.php' ? 'active' : '' ?>">
            <i class="fas fa-clipboard-check"></i>
            <span>Medication Reviews</span>
        </a>
        
        <a href="drug-interactions.php" class="sidebar-link <?= $current_page === 'drug-interactions.php' ? 'active' : '' ?>">
            <i class="fas fa-exclamation-triangle"></i>
            <span>Drug Interactions</span>
        </a>
        
        <a href="patient-education.php" class="sidebar-link <?= $current_page === 'patient-education.php' ? 'active' : '' ?>">
            <i class="fas fa-chalkboard-teacher"></i>
            <span>Patient Education</span>
        </a>
        
        <a href="deprescribing.php" class="sidebar-link <?= $current_page === 'deprescribing.php' ? 'active' : '' ?>">
            <i class="fas fa-minus-circle"></i>
            <span>Deprescribing</span>
        </a>
        
        <a href="formulary.php" class="sidebar-link <?= $current_page === 'formulary.php' ? 'active' : '' ?>">
            <i class="fas fa-book-medical"></i>
            <span>Formulary</span>
        </a>
        
        <a href="inventory.php" class="sidebar-link <?= $current_page === 'inventory.php' ? 'active' : '' ?>">
            <i class="fas fa-warehouse"></i>
            <span>Inventory</span>
        </a>
        
        <a href="policies.php" class="sidebar-link <?= $current_page === 'policies.php' ? 'active' : '' ?>">
            <i class="fas fa-file-contract"></i>
            <span>Policies</span>
        </a>
        
        <a href="incidents.php" class="sidebar-link <?= $current_page === 'incidents.php' ? 'active' : '' ?>">
            <i class="fas fa-shield-alt"></i>
            <span>Safety Incidents</span>
        </a>
        
        <a href="reports.php" class="sidebar-link <?= $current_page === 'reports.php' ? 'active' : '' ?>">
            <i class="fas fa-chart-bar"></i>
            <span>Reports</span>
        </a>
        
        <div class="sidebar-divider"></div>
        
        <a href="../authentication/logout.php" class="sidebar-link">
            <i class="fas fa-sign-out-alt"></i>
            <span>Logout</span>
        </a>
    </nav>
</div>