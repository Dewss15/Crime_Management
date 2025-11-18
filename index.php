<?php
session_start();
$page_title = "Home";

// Redirect to dashboard if already logged in
if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Crime Management System - Home</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="landing-page">
    <!-- Navigation -->
    <nav class="navbar landing-nav">
        <div class="nav-container">
            <div class="nav-brand">
                <i class="fas fa-shield-alt"></i>
                <span>Crime<span class="brand-accent">DB</span></span>
            </div>
            
            <div class="nav-actions">
                <a href="login.php" class="btn btn-primary">
                    <i class="fas fa-sign-in-alt"></i> Login
                </a>
            </div>
        </div>
    </nav>
    
    <!-- Hero Section -->
    <section class="hero">
        <div class="hero-background">
            <div class="gradient-orb orb-1"></div>
            <div class="gradient-orb orb-2"></div>
            <div class="gradient-orb orb-3"></div>
        </div>
        
        <div class="hero-content">
            <div class="hero-badge">
                <i class="fas fa-shield-alt"></i>
                <span>Next-Gen Law Enforcement</span>
            </div>
            
            <h1 class="hero-title">
                Modern Crime
                <span class="gradient-text">Management System</span>
            </h1>
            
            <p class="hero-description">
                Streamline investigations, track cases, and manage criminal data with our 
                cutting-edge database system. Built for efficiency, designed for results.
            </p>
            
            <div class="hero-buttons">
                <a href="login.php" class="btn btn-hero-primary">
                    Get Started <i class="fas fa-arrow-right"></i>
                </a>
                <a href="#features" class="btn btn-hero-secondary">
                    Learn More <i class="fas fa-chevron-down"></i>
                </a>
            </div>
            
            <div class="hero-stats">
                <div class="stat-item">
                    <div class="stat-icon"><i class="fas fa-exclamation-triangle"></i></div>
                    <div class="stat-info">
                        <h3>Crime Tracking</h3>
                        <p>Real-time monitoring</p>
                    </div>
                </div>
                <div class="stat-item">
                    <div class="stat-icon"><i class="fas fa-users"></i></div>
                    <div class="stat-info">
                        <h3>Suspect Database</h3>
                        <p>Comprehensive records</p>
                    </div>
                </div>
                <div class="stat-item">
                    <div class="stat-icon"><i class="fas fa-chart-line"></i></div>
                    <div class="stat-info">
                        <h3>Analytics</h3>
                        <p>Data-driven insights</p>
                    </div>
                </div>
            </div>
        </div>
    </section>
    
    <!-- Features Section -->
    <section id="features" class="features">
        <div class="container">
            <div class="section-header">
                <h2>Powerful Features</h2>
                <p>Everything you need to manage criminal investigations efficiently</p>
            </div>
            
            <div class="features-grid">
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-database"></i>
                    </div>
                    <h3>Centralized Database</h3>
                    <p>Store and access all crime-related data in one secure location with advanced search capabilities.</p>
                </div>
                
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-user-shield"></i>
                    </div>
                    <h3>Officer Management</h3>
                    <p>Track officer assignments, workload distribution, and case responsibilities automatically.</p>
                </div>
                
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-gavel"></i>
                    </div>
                    <h3>Case Tracking</h3>
                    <p>Monitor case progress from initial report through court proceedings and final verdict.</p>
                </div>
                
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-chart-pie"></i>
                    </div>
                    <h3>Analytics Dashboard</h3>
                    <p>Visualize crime statistics, trends, and patterns with interactive charts and graphs.</p>
                </div>
                
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-file-upload"></i>
                    </div>
                    <h3>Document Management</h3>
                    <p>Upload and manage evidence files, court documents, and case-related materials.</p>
                </div>
                
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-history"></i>
                    </div>
                    <h3>Audit Trail</h3>
                    <p>Complete logging of all system activities for accountability and compliance.</p>
                </div>
            </div>
        </div>
    </section>
    
    <!-- Stats Section -->
    <section class="stats-section">
        <div class="container">
            <div class="stats-grid">
                <div class="stat-box">
                    <i class="fas fa-shield-alt"></i>
                    <h3>100%</h3>
                    <p>Secure & Encrypted</p>
                </div>
                <div class="stat-box">
                    <i class="fas fa-clock"></i>
                    <h3>24/7</h3>
                    <p>System Availability</p>
                </div>
                <div class="stat-box">
                    <i class="fas fa-bolt"></i>
                    <h3>Fast</h3>
                    <p>Real-time Updates</p>
                </div>
                <div class="stat-box">
                    <i class="fas fa-mobile-alt"></i>
                    <h3>Responsive</h3>
                    <p>Mobile Friendly</p>
                </div>
            </div>
        </div>
    </section>
    
    <!-- CTA Section -->
    <section class="cta-section">
        <div class="container">
            <div class="cta-content">
                <h2>Ready to Get Started?</h2>
                <p>Join the modern era of crime management and investigation</p>
                <a href="login.php" class="btn btn-cta">
                    Access System <i class="fas fa-arrow-right"></i>
                </a>
            </div>
        </div>
    </section>
    
    <!-- Footer -->
    <footer class="footer">
        <div class="footer-container">
            <div class="footer-content">
                <div class="footer-section">
                    <h3><i class="fas fa-shield-alt"></i> CrimeDB</h3>
                    <p>Modern Crime Management System for efficient law enforcement operations.</p>
                </div>
                
                <div class="footer-section">
                    <h4>System</h4>
                    <ul>
                        <li><a href="login.php">Login</a></li>
                        <li><a href="#features">Features</a></li>
                        <li><a href="pages/feedback.php">Feedback</a></li>
                    </ul>
                </div>
                
                <div class="footer-section">
                    <h4>Contact</h4>
                    <ul>
                        <li><i class="fas fa-phone"></i> Emergency: 911</li>
                        <li><i class="fas fa-envelope"></i> info@crimedb.com</li>
                        <li><i class="fas fa-map-marker-alt"></i> Police Headquarters</li>
                    </ul>
                </div>
            </div>
            
            <div class="footer-bottom">
                <p>&copy; <?php echo date('Y'); ?> Crime Management System. All rights reserved.</p>
                <p>Built with ❤️ for DBMS Mini Project</p>
            </div>
        </div>
    </footer>
    
    <script src="assets/js/main.js"></script>
</body>
</html>
