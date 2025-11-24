<?php require_once 'config.php'; require_once 'functions.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Pelham Clinic ECMS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"/>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css"/>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet"/>
    <style>
        :root {
            --primary: #7FFFD4; --secondary: #808080; --dark: #2c3e50; --light: #f8f9fa;
        }
        body { font-family: 'Poppins', sans-serif; background: linear-gradient(to bottom, #f0f8ff, #ffffff); }
        .navbar { background: var(--primary) !important; box-shadow: 0 4px 12px rgba(0,0,0,0.1); }
        .nav-link { color: var(--dark) !important; font-weight: 500; }
        .nav-link:hover { color: var(--secondary) !important; }
        .btn-custom { background: var(--secondary); color: white; border-radius: 50px; padding: 10px 25px; }
        .btn-custom:hover { background: #666; }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg fixed-top">
    <div class="container">
        <a class="navbar-brand fw-bold" href="../index.php">
            <i class="fas fa-heartbeat text-info me-2"></i> Pelham ECMS
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav ms-auto">
                <li class="nav-item"><a class="nav-link" href="../index.php">Home</a></li>
                <?php if (is_logged_in()): ?>
                    <li class="nav-item"><a class="nav-link" href="dashboard.php">Dashboard</a></li>
                    <li class="nav-item"><a class="nav-link" href="logout.php">Logout</a></li>
                <?php else: ?>
                    <li class="nav-item"><a class="nav-link" href="login.php">Login</a></li>
                    <li class="nav-item"><a class="nav-link" href="register.php">Register</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</nav>

<div class="pt-5 mt-5"> <!-- Offset for fixed navbar -->