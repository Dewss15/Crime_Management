<?php
require_once __DIR__ . '/db_connect.php';
require_once __DIR__ . '/auth.php';

$current_user = get_current_app_user();
$current_page = basename($_SERVER['PHP_SELF'], '.php');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? $page_title . ' - ' : ''; ?>Crime Management System</title>
    <link rel="stylesheet" href="/Crime_Management/assets/css/style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <nav class="navbar">
        <div class="nav-container">
            <div class="nav-brand">
                <i class="fas fa-shield-alt"></i>
                <span>Crime<span class="brand-accent">DB</span></span>
            </div>
            
            <?php if (is_logged_in()): ?>
            <div class="nav-menu">
                <a href="/Crime_Management/dashboard.php" class="nav-link <?php echo $current_page === 'dashboard' ? 'active' : ''; ?>">
                    <i class="fas fa-home"></i> Dashboard
                </a>
                
                <?php if (has_role(['admin', 'officer'])): ?>
                <a href="/Crime_Management/pages/crime.php" class="nav-link <?php echo $current_page === 'crime' ? 'active' : ''; ?>">
                    <i class="fas fa-exclamation-triangle"></i> Crimes
                </a>
                <a href="/Crime_Management/pages/suspect.php" class="nav-link <?php echo $current_page === 'suspect' ? 'active' : ''; ?>">
                    <i class="fas fa-user-secret"></i> Suspects
                </a>
                <a href="/Crime_Management/pages/victim.php" class="nav-link <?php echo $current_page === 'victim' ? 'active' : ''; ?>">
                    <i class="fas fa-user-injured"></i> Victims
                </a>
                <a href="/Crime_Management/pages/case_details.php" class="nav-link <?php echo $current_page === 'case_details' ? 'active' : ''; ?>">
                    <i class="fas fa-gavel"></i> Cases
                </a>
                <?php endif; ?>
                
                <?php if (has_role('admin')): ?>
                <a href="/Crime_Management/pages/officer.php" class="nav-link <?php echo $current_page === 'officer' ? 'active' : ''; ?>">
                    <i class="fas fa-user-shield"></i> Officers
                </a>
                <?php endif; ?>
                
                <?php if (has_role(['admin', 'officer'])): ?>
                <a href="/Crime_Management/pages/documents.php" class="nav-link <?php echo $current_page === 'documents' ? 'active' : ''; ?>">
                    <i class="fas fa-file-upload"></i> Documents
                </a>
                <?php endif; ?>
                
                <?php if (has_role('admin')): ?>
                <a href="/Crime_Management/pages/audit_log.php" class="nav-link <?php echo $current_page === 'audit_log' ? 'active' : ''; ?>">
                    <i class="fas fa-history"></i> Audit Log
                </a>
                <?php endif; ?>
                
                <a href="/Crime_Management/pages/feedback.php" class="nav-link <?php echo $current_page === 'feedback' ? 'active' : ''; ?>">
                    <i class="fas fa-comment"></i> Feedback
                </a>
            </div>
            
            <div class="nav-actions">
                <button id="themeToggle" class="theme-toggle" title="Toggle Dark Mode">
                    <i class="fas fa-moon"></i>
                </button>
                
                <div class="user-menu">
                    <button class="user-btn">
                        <i class="fas fa-user-circle"></i>
                        <span><?php echo htmlspecialchars($current_user['full_name']); ?></span>
                        <i class="fas fa-chevron-down"></i>
                    </button>
                    <div class="user-dropdown">
                        <div class="user-info">
                            <p class="user-name"><?php echo htmlspecialchars($current_user['full_name']); ?></p>
                            <p class="user-role"><?php echo ucfirst($current_user['role']); ?></p>
                        </div>
                        <a href="/Crime_Management/logout.php" class="dropdown-item">
                            <i class="fas fa-sign-out-alt"></i> Logout
                        </a>
                    </div>
                </div>
            </div>
            <?php else: ?>
            <div class="nav-actions">
                <a href="/Crime_Management/login.php" class="btn btn-primary">
                    <i class="fas fa-sign-in-alt"></i> Login
                </a>
            </div>
            <?php endif; ?>
            
            <button class="mobile-toggle">
                <i class="fas fa-bars"></i>
            </button>
        </div>
    </nav>
    
    <main class="main-content">
