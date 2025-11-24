<!-- Floating Action Button for Doctor Portal Access -->
<div class="doctor-portal-fab" id="doctorPortalFab">
    <a href="<?php 
        $current_path = $_SERVER['REQUEST_URI'];
        if (strpos($current_path, '/patient/') !== false) {
            echo '../doctor-access.php';
        } elseif (strpos($current_path, '/admin/') !== false) {
            echo '../doctor-access.php';
        } elseif (strpos($current_path, '/authentication/') !== false) {
            echo '../doctor-access.php';
        } else {
            echo 'doctor-access.php';
        }
    ?>" class="fab-button" title="Access Doctor Portal">
        <i class="fas fa-user-md"></i>
    </a>
</div>

<style>
.doctor-portal-fab {
    position: fixed;
    bottom: 20px;
    right: 20px;
    z-index: 1000;
    animation: fabPulse 2s infinite;
}

.fab-button {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 60px;
    height: 60px;
    background: linear-gradient(135deg, #28a745, #20c997);
    color: white;
    border-radius: 50%;
    text-decoration: none;
    box-shadow: 0 8px 20px rgba(40, 167, 69, 0.3);
    transition: all 0.3s ease;
    font-size: 1.5rem;
}

.fab-button:hover {
    transform: scale(1.1) translateY(-2px);
    box-shadow: 0 12px 30px rgba(40, 167, 69, 0.4);
    color: white;
}

@keyframes fabPulse {
    0%, 100% { transform: scale(1); }
    50% { transform: scale(1.05); }
}

/* Hide on doctor portal pages */
body.doctor-portal .doctor-portal-fab {
    display: none;
}

/* Responsive */
@media (max-width: 768px) {
    .doctor-portal-fab {
        bottom: 15px;
        right: 15px;
    }
    
    .fab-button {
        width: 50px;
        height: 50px;
        font-size: 1.2rem;
    }
}
</style>

<script>
// Add smooth hover effects
document.addEventListener('DOMContentLoaded', function() {
    const fab = document.getElementById('doctorPortalFab');
    if (fab) {
        fab.addEventListener('mouseenter', function() {
            this.style.transform = 'scale(1.1)';
        });
        
        fab.addEventListener('mouseleave', function() {
            this.style.transform = 'scale(1)';
        });
    }
});
</script>