<?php
require_once 'includes/config.php';
require_once 'authentication/includes/functions.php';

// Get current Zambia time (CAT = UTC+2)
date_default_timezone_set('Africa/Lusaka');
$current_time = date('H:i');
$current_date = date('l, F j, Y');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <meta name="description" content="Pelham Clinic Electronic Clinic Management System - Secure, Efficient, Modern Healthcare in Zambia." />
    <title>Pelham Clinic ECMS | Healthcare Reimagined</title>

    <!-- Bootstrap 5.3 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"/>

    <!-- Font Awesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css"/>

    <!-- Google Fonts: Poppins -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet"/>

    <style>
        :root {
            --primary: #7FFFD4;     /* Aquamarine */
            --primary-dark: #5FE0B4;
            --secondary: #808080;   /* Gray */
            --dark: #2c3e50;
            --light: #f8f9fa;
            --success: #28a745;
            --info: #17a2b8;
            --warning: #ffc107;
            --danger: #dc3545;
        }

        * { 
            font-family: 'Poppins', sans-serif;
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            background: #ffffff;
            color: var(--dark);
            line-height: 1.7;
            overflow-x: hidden;
        }

        /* Smooth Scroll */
        html { scroll-behavior: smooth; }

        /* Navbar */
        .navbar {
            background: rgba(255, 255, 255, 0.98) !important;
            box-shadow: 0 2px 20px rgba(0,0,0,0.08);
            transition: all 0.3s ease;
            padding: 1rem 0;
        }
        .navbar.scrolled {
            background: rgba(255, 255, 255, 0.95) !important;
            backdrop-filter: blur(10px);
            box-shadow: 0 4px 30px rgba(0,0,0,0.12);
        }
        .navbar-brand {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--dark) !important;
            transition: 0.3s;
        }
        .navbar-brand:hover {
            color: var(--primary) !important;
        }
        .navbar-brand i {
            color: var(--primary);
            font-size: 1.8rem;
        }
        .nav-link {
            color: var(--dark) !important;
            font-weight: 500;
            margin: 0 10px;
            position: relative;
            transition: 0.3s;
        }
        .nav-link::after {
            content: '';
            position: absolute;
            width: 0;
            height: 3px;
            bottom: -5px;
            left: 50%;
            background: var(--primary);
            transition: all 0.3s ease;
            border-radius: 2px;
        }
        .nav-link:hover {
            color: var(--primary) !important;
        }
        .nav-link:hover::after { 
            width: 100%; 
            left: 0; 
        }

        /* Hero Section */
        .hero {
            background: linear-gradient(135deg, rgba(127, 255, 212, 0.85) 0%, rgba(102, 247, 200, 0.85) 50%, rgba(77, 232, 180, 0.85) 100%),
                        url('https://images.unsplash.com/photo-1584982751601-97dcc096659c?w=1600&h=900&fit=crop&q=80') center/cover;
            color: var(--dark);
            padding: 180px 0 120px;
            position: relative;
            overflow: hidden;
            min-height: 600px;
            background-blend-mode: overlay;
        }
        .hero::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: 
                radial-gradient(circle at 20% 50%, rgba(255,255,255,0.2) 0%, transparent 50%),
                radial-gradient(circle at 80% 80%, rgba(255,255,255,0.15) 0%, transparent 50%),
                radial-gradient(circle at 60% 20%, rgba(255,255,255,0.1) 0%, transparent 40%);
            animation: heroFloat 12s ease-in-out infinite;
        }
        @keyframes heroFloat {
            0%, 100% { 
                opacity: 1; 
                transform: translateY(0px);
            }
            50% { 
                opacity: 0.8; 
                transform: translateY(-10px);
            }
        }
        .hero::after {
            content: '';
            position: absolute;
            bottom: -2px;
            left: 0;
            width: 100%;
            height: 100px;
            background: url('data:image/svg+xml;utf8,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1200 120"><path d="M0,50 C300,100 600,0 900,50 C1050,75 1150,50 1200,50 L1200,120 L0,120 Z" fill="white"/></svg>') no-repeat bottom;
            background-size: cover;
        }
        .hero-content {
            position: relative;
            z-index: 2;
        }

        .hero h1 {
            font-size: 3.5rem;
            font-weight: 800;
            margin-bottom: 1.5rem;
            text-shadow: 2px 2px 8px rgba(0,0,0,0.4), 0 0 20px rgba(255,255,255,0.6);
            animation: fadeInUp 1s ease;
            color: #1a202c;
        }
        .hero .lead {
            font-size: 1.3rem;
            margin-bottom: 2rem;
            font-weight: 600;
            animation: fadeInUp 1.2s ease;
            text-shadow: 1px 1px 6px rgba(0,0,0,0.4), 0 0 15px rgba(255,255,255,0.5);
            color: #1a202c;
        }
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /* Live Clock */
        .live-clock {
            background: rgba(255,255,255,0.95);
            backdrop-filter: blur(15px);
            border-radius: 50px;
            padding: 14px 28px;
            font-weight: 700;
            color: #2c3e50;
            border: 2px solid rgba(255,255,255,1);
            display: inline-flex;
            align-items: center;
            gap: 10px;
            box-shadow: 0 8px 20px rgba(0,0,0,0.3);
            animation: fadeInUp 0.8s ease;
        }
        .live-clock i {
            font-size: 1.2rem;
            color: #2c3e50;
        }

        /* Hero Features */
        .hero-features {
            animation: fadeInUp 1.2s ease;
        }
        .hero-feature-item {
            background: rgba(255,255,255,0.85);
            backdrop-filter: blur(10px);
            border-radius: 15px;
            padding: 1.5rem 1rem;
            text-align: center;
            border: 2px solid rgba(255,255,255,0.5);
            transition: all 0.3s ease;
            height: 100%;
            box-shadow: 0 4px 15px rgba(0,0,0,0.15);
        }
        .hero-feature-item:hover {
            background: rgba(255,255,255,0.95);
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        }
        .hero-feature-item i {
            font-size: 2rem;
            color: #2c3e50;
            margin-bottom: 0.5rem;
            display: block;
            text-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .hero-feature-item span {
            font-weight: 700;
            color: #2c3e50;
            font-size: 0.95rem;
            text-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }

        /* Hero Buttons */
        .hero-buttons {
            display: flex;
            gap: 15px;
            justify-content: center;
            flex-wrap: wrap;
            margin-top: 2rem;
            animation: fadeInUp 1.4s ease;
        }

        /* Stats Section */
        .stats-section {
            background: white;
            padding: 80px 0;
            margin-top: -50px;
            position: relative;
            z-index: 3;
        }
        .stat-card {
            text-align: center;
            padding: 2rem;
            transition: 0.3s;
        }
        .stat-card:hover {
            transform: translateY(-5px);
        }
        .stat-number {
            font-size: 3rem;
            font-weight: 800;
            color: var(--primary);
            line-height: 1;
            margin-bottom: 0.5rem;
        }
        .stat-label {
            color: var(--secondary);
            font-weight: 500;
            font-size: 1.1rem;
        }

        /* Section Titles */
        .section-title {
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--dark);
            position: relative;
            display: inline-block;
            margin-bottom: 1rem;
        }
        .section-title::after {
            content: '';
            position: absolute;
            width: 80px;
            height: 5px;
            background: linear-gradient(90deg, var(--primary), var(--primary-dark));
            bottom: -15px;
            left: 50%;
            transform: translateX(-50%);
            border-radius: 3px;
        }
        .section-subtitle {
            color: var(--secondary);
            font-size: 1.1rem;
            max-width: 600px;
            margin: 1.5rem auto 3rem;
        }

        /* Feature Cards */
        .feature-card {
            background: white;
            border-radius: 20px;
            padding: 2.5rem 2rem;
            text-align: center;
            box-shadow: 0 10px 40px rgba(0,0,0,0.06);
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            height: 100%;
            border: 2px solid transparent;
            position: relative;
            overflow: hidden;
        }
        .feature-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(135deg, var(--primary), transparent);
            opacity: 0;
            transition: 0.4s;
        }
        .feature-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 20px 60px rgba(127, 255, 212, 0.25);
            border-color: var(--primary);
        }
        .feature-card:hover::before {
            opacity: 0.05;
        }
        .feature-icon {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1.5rem;
            transition: 0.4s;
            position: relative;
            z-index: 1;
        }
        .feature-card:hover .feature-icon {
            transform: rotateY(360deg);
        }
        .feature-icon i {
            font-size: 2.5rem;
            color: white;
        }
        .feature-card h5 {
            font-weight: 700;
            color: var(--dark);
            margin-bottom: 1rem;
            font-size: 1.3rem;
            position: relative;
            z-index: 1;
        }
        .feature-card p {
            color: var(--secondary);
            line-height: 1.7;
            margin: 0;
            position: relative;
            z-index: 1;
        }

        /* CTA Buttons */
        .btn-zm {
            background: linear-gradient(135deg, var(--secondary), #666);
            color: white;
            font-weight: 600;
            padding: 14px 36px;
            border-radius: 50px;
            transition: all 0.3s ease;
            box-shadow: 0 6px 20px rgba(128,128,128,0.3);
            border: none;
            font-size: 1.05rem;
        }
        .btn-zm:hover {
            background: linear-gradient(135deg, #666, #555);
            transform: translateY(-3px);
            box-shadow: 0 10px 30px rgba(128,128,128,0.4);
            color: white;
        }
        .btn-primary-custom {
            background: linear-gradient(135deg, var(--primary), var(--primary-dark));
            color: var(--dark);
            font-weight: 600;
            padding: 14px 36px;
            border-radius: 50px;
            transition: all 0.3s ease;
            box-shadow: 0 6px 20px rgba(127, 255, 212, 0.4);
            border: none;
            font-size: 1.05rem;
        }
        .btn-primary-custom:hover {
            background: linear-gradient(135deg, var(--primary-dark), var(--primary));
            transform: translateY(-3px);
            box-shadow: 0 10px 30px rgba(127, 255, 212, 0.5);
            color: var(--dark);
        }
        .btn-outline-custom {
            border: 3px solid var(--dark);
            color: var(--dark);
            background: rgba(255, 255, 255, 0.9);
            padding: 12px 34px;
            border-radius: 50px;
            font-weight: 600;
            transition: 0.3s;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
        }
        .btn-outline-custom:hover {
            background: var(--dark);
            color: white;
            border-color: var(--dark);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(0, 0, 0, 0.3);
        }

        /* Benefits Section */
        .benefits-section {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            padding: 80px 0;
        }
        .benefit-item {
            display: flex;
            align-items: flex-start;
            margin-bottom: 1.5rem;
            padding: 1.5rem;
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
            transition: 0.3s;
        }
        .benefit-item:hover {
            transform: translateX(10px);
            box-shadow: 0 8px 30px rgba(0,0,0,0.1);
        }
        .benefit-item i {
            color: var(--success);
            font-size: 1.8rem;
            margin-right: 1.5rem;
            margin-top: 2px;
            min-width: 30px;
        }
        .benefit-item div {
            font-size: 1.1rem;
            color: var(--dark);
            line-height: 1.6;
        }

        /* Doctors Section */
        .doctors-section {
            background: white;
            padding: 100px 0;
        }
        .doctor-profile-card {
            background: white;
            border-radius: 20px;
            padding: 2rem;
            text-align: center;
            box-shadow: 0 10px 40px rgba(0,0,0,0.08);
            transition: all 0.4s ease;
            height: 100%;
            border: 2px solid transparent;
        }
        .doctor-profile-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 20px 60px rgba(127, 255, 212, 0.25);
            border-color: var(--primary);
        }
        .doctor-icon-avatar {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            margin: 0 auto 1.5rem;
            background: linear-gradient(135deg, #7FFFD4 0%, #00CED1 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 15px 40px rgba(127, 255, 212, 0.4);
            transition: all 0.3s;
        }
        .doctor-icon-avatar i {
            font-size: 4rem;
            color: white;
        }
        .doctor-profile-card:hover .doctor-icon-avatar {
            transform: scale(1.1) rotate(5deg);
            box-shadow: 0 20px 50px rgba(127, 255, 212, 0.6);
        }
        .doctor-name {
            font-size: 1.4rem;
            font-weight: 700;
            color: var(--dark);
            margin-bottom: 0.5rem;
        }
        .doctor-specialty {
            color: var(--primary);
            font-weight: 600;
            margin-bottom: 1rem;
            font-size: 1.05rem;
        }
        .doctor-bio {
            color: var(--secondary);
            font-size: 0.95rem;
            line-height: 1.6;
        }

        /* Location Section */
        .location-section {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            padding: 80px 0;
        }
        .location-card {
            background: white;
            border-radius: 20px;
            padding: 2.5rem;
            box-shadow: 0 10px 40px rgba(0,0,0,0.08);
            height: 100%;
        }
        .location-card h4 {
            color: var(--dark);
            font-weight: 700;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .location-card h4 i {
            color: var(--primary);
            font-size: 1.5rem;
        }
        .location-info {
            display: flex;
            align-items: flex-start;
            margin-bottom: 1.2rem;
            padding: 1rem;
            background: #f8f9fa;
            border-radius: 10px;
            transition: 0.3s;
        }
        .location-info:hover {
            background: var(--primary);
            transform: translateX(5px);
        }
        .location-info i {
            color: var(--primary);
            font-size: 1.3rem;
            margin-right: 1rem;
            min-width: 25px;
        }
        .location-info:hover i {
            color: var(--dark);
        }
        .location-info div {
            color: var(--dark);
            line-height: 1.6;
        }
        .map-container {
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            height: 400px;
            background: #e9ecef;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        /* CTA Section */
        .cta-section {
            background: linear-gradient(135deg, var(--primary) 0%, #66f7c8 100%);
            padding: 100px 0;
            position: relative;
            overflow: hidden;
        }
        .cta-section::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -10%;
            width: 500px;
            height: 500px;
            background: radial-gradient(circle, rgba(255,255,255,0.2) 0%, transparent 70%);
            border-radius: 50%;
        }
        .cta-section::after {
            content: '';
            position: absolute;
            bottom: -50%;
            left: -10%;
            width: 600px;
            height: 600px;
            background: radial-gradient(circle, rgba(255,255,255,0.15) 0%, transparent 70%);
            border-radius: 50%;
        }
        .cta-content {
            position: relative;
            z-index: 2;
        }

        /* Footer */
        footer {
            background: linear-gradient(135deg, #1a252f 0%, var(--dark) 100%);
            color: #ccc;
            padding: 4rem 0 2rem;
            position: relative;
            z-index: 5;
        }
        footer a { 
            color: var(--primary); 
            text-decoration: none;
            transition: 0.3s;
            position: relative;
            z-index: 10;
            cursor: pointer;
        }
        footer a:hover { 
            color: var(--primary-dark);
            text-decoration: underline;
        }
        .footer-section {
            margin-bottom: 2rem;
        }
        .footer-section h5 {
            color: white;
            font-weight: 700;
            margin-bottom: 1rem;
        }
        .social-links a {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 40px;
            height: 40px;
            background: rgba(127, 255, 212, 0.1);
            border-radius: 50%;
            margin-right: 10px;
            transition: 0.3s;
        }
        .social-links a:hover {
            background: var(--primary);
            transform: translateY(-3px);
        }

        /* Animations */
        .fade-in {
            animation: fadeIn 1s ease;
        }
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        /* Responsive */
        @media (max-width: 768px) {
            .hero h1 { font-size: 2.5rem; }
            .hero .lead { font-size: 1.1rem; }
            .section-title { font-size: 2rem; }
            .stat-number { font-size: 2.5rem; }
            .hero { padding: 140px 0 80px; }
            .hero-buttons { 
                flex-direction: column; 
                align-items: center;
                justify-content: center;
            }
            .benefit-item:hover { transform: translateX(5px); }
            .hero-feature-item {
                padding: 1rem 0.5rem;
            }
            .hero-feature-item i {
                font-size: 1.5rem;
            }
            .hero-feature-item span {
                font-size: 0.85rem;
            }
        }
    </style>
</head>
<body>

    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg fixed-top">
        <div class="container">
            <a class="navbar-brand fw-bold d-flex align-items-center" href="#">
                <i class="fas fa-clinic-medical text-info me-2"></i>
                Pelham Clinic
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item"><a class="nav-link" href="#home">Home</a></li>
                    <li class="nav-item"><a class="nav-link" href="#features">Features</a></li>
                    <li class="nav-item"><a class="nav-link" href="#benefits">Benefits</a></li>
                    <?php if (is_logged_in()): ?>
                        <li class="nav-item"><a class="nav-link" href="dashboard.php">Dashboard</a></li>
                        <li class="nav-item"><a class="nav-link" href="authentication/logout.php">Logout</a></li>
                    <?php else: ?>
                        <li class="nav-item"><a class="nav-link" href="authentication/login.php">Login</a></li>
                        <li class="nav-item"><a class="nav-link" href="authentication/register.php">Register</a></li>
                        <li class="nav-item"><a class="nav-link" href="doctor-access.php">
                            <i class="fas fa-user-md"></i> Doctor Portal
                        </a></li>
                        <li class="nav-item"><a class="nav-link" href="receptionist-access.php">
                            <i class="fas fa-desktop"></i> Reception Portal
                        </a></li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section id="home" class="hero text-center">
        <div class="container hero-content">
            <div class="row justify-content-center">
                <div class="col-lg-8">
                    <!-- Live Clock -->
                    <div class="live-clock mb-4">
                        <i class="fas fa-clock"></i> 
                        <span id="live-time"><?= $current_time ?></span>
                        <span class="mx-2">•</span>
                        <span><?= $current_date ?></span>
                    </div>

                    <h1>Welcome to Pelham Clinic</h1>
                    <p class="lead">Your Trusted Partner in Modern Healthcare Management in Zambia</p>
                    
                    <!-- Key Features Preview -->
                    <div class="hero-features mb-4">
                        <div class="row g-3">
                            <div class="col-md-4">
                                <div class="hero-feature-item">
                                    <i class="fas fa-calendar-check"></i>
                                    <span>24/7 Online Booking</span>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="hero-feature-item">
                                    <i class="fas fa-file-medical"></i>
                                    <span>Digital Records</span>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="hero-feature-item">
                                    <i class="fas fa-shield-alt"></i>
                                    <span>Secure & Private</span>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="hero-buttons">
                        <a href="authentication/register.php" class="btn btn-zm btn-lg">
                            <i class="fas fa-user-plus me-2"></i> Get Started Free
                        </a>
                        <a href="#features" class="btn btn-outline-custom btn-lg">
                            <i class="fas fa-arrow-down me-2"></i> Learn More
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Stats Section -->
    <section class="stats-section">
        <div class="container">
            <div class="row">
                <div class="col-md-3 col-6">
                    <div class="stat-card">
                        <div class="stat-number">50+</div>
                        <div class="stat-label">Active Patients</div>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="stat-card">
                        <div class="stat-number">5+</div>
                        <div class="stat-label">Medical Specialists</div>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="stat-card">
                        <div class="stat-number">24/7</div>
                        <div class="stat-label">Online Booking</div>
                    </div>
                </div>
                <div class="col-md-3 col-6">
                    <div class="stat-card">
                        <div class="stat-number">100%</div>
                        <div class="stat-label">Secure & Private</div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Features -->
    <section id="features" class="py-5" style="padding: 100px 0 !important;">
        <div class="container">
            <div class="text-center mb-5">
                <h2 class="section-title">Core Features</h2>
                <p class="section-subtitle">Everything you need for modern healthcare management in one platform</p>
            </div>
            <div class="row g-4">
                <div class="col-lg-4 col-md-6">
                    <div class="feature-card">
                        <div class="feature-icon">
                            <i class="fas fa-calendar-check"></i>
                        </div>
                        <h5>Online Appointments</h5>
                        <p>Book appointments 24/7 from anywhere. Get SMS reminders and reduce waiting time with our smart scheduling system.</p>
                    </div>
                </div>
                <div class="col-lg-4 col-md-6">
                    <div class="feature-card">
                        <div class="feature-icon">
                            <i class="fas fa-file-medical"></i>
                        </div>
                        <h5>Digital Medical Records</h5>
                        <p>Secure access to complete medical history, lab results, prescriptions, and treatment plans all in one place.</p>
                    </div>
                </div>
                <div class="col-lg-4 col-md-6">
                    <div class="feature-card">
                        <div class="feature-icon">
                            <i class="fas fa-receipt"></i>
                        </div>
                        <h5>Automated Billing</h5>
                        <p>Instant ZMW invoices with multiple payment options: Cash, Mobile Money, Card, or Bank Transfer.</p>
                    </div>
                </div>
                <div class="col-lg-4 col-md-6">
                    <div class="feature-card">
                        <div class="feature-icon">
                            <i class="fas fa-shield-alt"></i>
                        </div>
                        <h5>Secure & Compliant</h5>
                        <p>Role-based access control, encrypted data storage, and HIPAA-ready security protocols protect your information.</p>
                    </div>
                </div>
                <div class="col-lg-4 col-md-6">
                    <div class="feature-card">
                        <div class="feature-icon">
                            <i class="fas fa-chart-line"></i>
                        </div>
                        <h5>Real-Time Analytics</h5>
                        <p>Comprehensive reports on patient flow, revenue, inventory management, and staff performance metrics.</p>
                    </div>
                </div>
                <div class="col-lg-4 col-md-6">
                    <div class="feature-card">
                        <div class="feature-icon">
                            <i class="fas fa-mobile-alt"></i>
                        </div>
                        <h5>Mobile-Friendly</h5>
                        <p>Fully responsive design. Access from your phone, tablet, or desktop — anywhere in Zambia, anytime.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Benefits -->
    <section id="benefits" class="benefits-section">
        <div class="container">
            <div class="text-center mb-5">
                <h2 class="section-title">Why Choose Pelham Clinic?</h2>
                <p class="section-subtitle">Experience the difference with our modern healthcare management system</p>
            </div>
            <div class="row justify-content-center">
                <div class="col-lg-10">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="benefit-item">
                                <i class="fas fa-check-circle"></i>
                                <div><strong>No More Lost Records</strong><br>Everything is digital, searchable, and securely stored in the cloud.</div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="benefit-item">
                                <i class="fas fa-check-circle"></i>
                                <div><strong>Save Valuable Time</strong><br>Online booking and faster check-ins mean less waiting, more caring.</div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="benefit-item">
                                <i class="fas fa-check-circle"></i>
                                <div><strong>Better Medical Decisions</strong><br>Doctors access complete patient history for accurate diagnoses.</div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="benefit-item">
                                <i class="fas fa-check-circle"></i>
                                <div><strong>Reduce Operating Costs</strong><br>Save on paper, storage, and eliminate costly manual errors.</div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="benefit-item">
                                <i class="fas fa-check-circle"></i>
                                <div><strong>Automated Reminders</strong><br>SMS notifications for appointments, medications, and follow-ups.</div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="benefit-item">
                                <i class="fas fa-check-circle"></i>
                                <div><strong>Zambian-Focused</strong><br>Built for Zambian healthcare with ZMW billing and local support.</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Meet Our Doctors -->
    <section class="doctors-section">
        <div class="container">
            <div class="text-center mb-5">
                <h2 class="section-title">Meet Our Medical Experts</h2>
                <p class="section-subtitle">Experienced Zambian healthcare professionals dedicated to your wellbeing</p>
            </div>
            <div class="row g-4">
                <div class="col-lg-3 col-md-6">
                    <div class="doctor-profile-card">
                        <div class="doctor-icon-avatar">
                            <i class="fas fa-user-md"></i>
                        </div>
                        <h5 class="doctor-name">Dr. Tembo</h5>
                        <p class="doctor-specialty">General Practitioner</p>
                        <p class="doctor-bio">15+ years experience in family medicine and preventive care.</p>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6">
                    <div class="doctor-profile-card">
                        <div class="doctor-icon-avatar" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);">
                            <i class="fas fa-user-md"></i>
                        </div>
                        <h5 class="doctor-name">Dr. Mwansa</h5>
                        <p class="doctor-specialty">Pediatrician</p>
                        <p class="doctor-bio">Specialist in child healthcare and development.</p>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6">
                    <div class="doctor-profile-card">
                        <div class="doctor-icon-avatar" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);">
                            <i class="fas fa-user-md"></i>
                        </div>
                        <h5 class="doctor-name">Dr. Banda</h5>
                        <p class="doctor-specialty">Internal Medicine</p>
                        <p class="doctor-bio">Expert in chronic disease management and diagnostics.</p>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6">
                    <div class="doctor-profile-card">
                        <div class="doctor-icon-avatar" style="background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);">
                            <i class="fas fa-user-md"></i>
                        </div>
                        <h5 class="doctor-name">Dr. Phiri</h5>
                        <p class="doctor-specialty">Obstetrician</p>
                        <p class="doctor-bio">Maternal and reproductive health specialist.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Find Us -->
    <section class="location-section">
        <div class="container">
            <div class="text-center mb-5">
                <h2 class="section-title">Find Pelham Clinic</h2>
                <p class="section-subtitle">Visit us at our convenient location in Lusaka</p>
            </div>
            <div class="row g-4">
                <div class="col-lg-6">
                    <div class="location-card">
                        <h4><i class="fas fa-map-marker-alt"></i> Our Location</h4>
                        <div class="location-info">
                            <i class="fas fa-building"></i>
                            <div>
                                <strong>Address:</strong><br>
                                Woodlands, Lusaka, Zambia<br>
                                Near Lewanika Mall
                            </div>
                        </div>
                        <div class="location-info">
                            <i class="fas fa-phone"></i>
                            <div>
                                <strong>Phone:</strong><br>
                                <a href="tel:+260979918045" style="color: #00CED1; text-decoration: none; font-weight: 600;">
                                    <i class="fas fa-phone-alt me-1"></i>0979 918 045
                                </a>
                            </div>
                        </div>
                        <div class="location-info">
                            <i class="fas fa-envelope"></i>
                            <div>
                                <strong>Email:</strong><br>
                                <a href="mailto:info@pelhamclinic.zm" style="color: var(--dark); text-decoration: none;">info@pelhamclinic.zm</a>
                            </div>
                        </div>
                        <div class="location-info">
                            <i class="fas fa-clock"></i>
                            <div>
                                <strong>Working Hours:</strong><br>
                                Monday - Friday: 8:00 AM - 6:00 PM<br>
                                Saturday: 9:00 AM - 2:00 PM<br>
                                Sunday: Closed
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="map-container">
                        <div class="text-center">
                            <i class="fas fa-map-marked-alt" style="font-size: 4rem; color: var(--primary); margin-bottom: 1rem;"></i>
                            <h5 style="color: var(--dark);">Interactive Map</h5>
                            <p style="color: var(--secondary);">Woodlands, Lusaka<br>Near Lewanika Mall</p>
                            <a href="https://maps.google.com/?q=Woodlands+Lusaka+Zambia" target="_blank" class="btn btn-primary-custom mt-3">
                                <i class="fas fa-directions me-2"></i> Get Directions
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- CTA -->
    <section class="cta-section text-center">
        <div class="container cta-content">
            <h2 class="section-title mb-4" style="color: var(--dark);">Ready to Transform Your Healthcare Experience?</h2>
            <p class="lead mb-5" style="color: var(--dark); font-size: 1.3rem; max-width: 700px; margin-left: auto; margin-right: auto;">
                Join hundreds of patients and healthcare professionals already using our modern system.
            </p>
            <div class="d-flex gap-3 justify-content-center flex-wrap">
                <a href="authentication/register.php" class="btn btn-zm btn-lg">
                    <i class="fas fa-user-plus me-2"></i> Register as Patient
                </a>
                <a href="doctor-access.php" class="btn btn-outline-custom btn-lg">
                    <i class="fas fa-user-md me-2"></i> Doctor Login
                </a>
                <a href="receptionist-access.php" class="btn btn-outline-custom btn-lg">
                    <i class="fas fa-desktop me-2"></i> Staff Login
                </a>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer>
        <div class="container">
            <div class="row">
                <div class="col-lg-4 col-md-6 footer-section">
                    <h5><i class="fas fa-clinic-medical me-2" style="color: var(--primary);"></i>Pelham Clinic</h5>
                    <p>Modern healthcare management system designed for Zambian clinics and patients. Secure, efficient, and accessible.</p>
                    <div class="social-links mt-3">
                        <a href="#"><i class="fab fa-facebook-f"></i></a>
                        <a href="#"><i class="fab fa-twitter"></i></a>
                        <a href="#"><i class="fab fa-instagram"></i></a>
                        <a href="#"><i class="fab fa-linkedin-in"></i></a>
                    </div>
                </div>
                <div class="col-lg-2 col-md-6 footer-section">
                    <h5>Quick Links</h5>
                    <ul class="list-unstyled">
                        <li class="mb-2"><a href="#home">Home</a></li>
                        <li class="mb-2"><a href="#features">Features</a></li>
                        <li class="mb-2"><a href="#benefits">Benefits</a></li>
                        <li class="mb-2"><a href="authentication/login.php">Login</a></li>
                    </ul>
                </div>
                <div class="col-lg-3 col-md-6 footer-section">
                    <h5>For Healthcare</h5>
                    <ul class="list-unstyled">
                        <li class="mb-2"><a href="doctor-access.php">Doctor Portal</a></li>
                        <li class="mb-2"><a href="receptionist-access.php">Reception Portal</a></li>
                        <li class="mb-2"><a href="authentication/register.php">Patient Registration</a></li>
                        <li class="mb-2"><a href="#">Support Center</a></li>
                    </ul>
                </div>
                <div class="col-lg-3 col-md-6 footer-section">
                    <h5>Contact Us</h5>
                    <ul class="list-unstyled">
                        <li class="mb-2">
                            <i class="fas fa-map-marker-alt me-2" style="color: var(--primary);"></i>
                            Woodlands, Lusaka, Zambia
                        </li>
                        <li class="mb-2">
                            <i class="fas fa-phone me-2" style="color: var(--primary);"></i>
                            <a href="tel:+260979918045" style="color: var(--primary); font-weight: 600;">
                                <i class="fas fa-phone-alt me-1"></i>0979 918 045
                            </a>
                        </li>
                        <li class="mb-2">
                            <i class="fas fa-envelope me-2" style="color: var(--primary);"></i>
                            <a href="mailto:info@pelhamclinic.zm">info@pelhamclinic.zm</a>
                        </li>
                    </ul>
                </div>
            </div>
            <hr style="border-color: rgba(255,255,255,0.1); margin: 2rem 0;">
            <div class="row">
                <div class="col-md-6 text-center text-md-start mb-3 mb-md-0">
                    <p class="mb-0">&copy; <?= date('Y') ?> Pelham Clinic ECMS. All rights reserved.</p>
                </div>
                <div class="col-md-6 text-center text-md-end">
                    <a href="privacy-policy.php" class="me-3">Privacy Policy</a>
                    <a href="terms-of-service.php" class="me-3">Terms of Service</a>
                    <a href="privacy-policy.php#cookies" class="me-3">Cookie Policy</a>
                </div>
            </div>
        </div>
    </footer>

    <?php include 'includes/doctor-portal-fab.php'; ?>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <!-- Live Clock Update -->
    <script>
        function updateClock() {
            const now = new Date();
            const options = { timeZone: 'Africa/Lusaka', hour: '2-digit', minute: '2-digit', hour12: false };
            document.getElementById('live-time').textContent = now.toLocaleTimeString('en-GB', options);
        }
        setInterval(updateClock, 1000);
        updateClock();

        // Navbar scroll effect
        window.addEventListener('scroll', () => {
            document.querySelector('.navbar').classList.toggle('scrolled', window.scrollY > 50);
        });
    </script>
</body>
</html>