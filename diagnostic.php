<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>System Diagnostic - Crime Management</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .diagnostic-container { max-width: 1000px; margin: 2rem auto; padding: 2rem; }
        .test-section { margin-bottom: 2rem; }
        .test-item { padding: 1rem; margin: 0.5rem 0; border-radius: 8px; display: flex; align-items: center; gap: 1rem; }
        .test-pass { background: #d1fae5; border: 1px solid #10b981; }
        .test-fail { background: #fecaca; border: 1px solid #ef4444; }
        .test-warning { background: #fef3c7; border: 1px solid #f59e0b; }
        .test-icon { font-size: 1.5rem; }
        .test-pass .test-icon { color: #10b981; }
        .test-fail .test-icon { color: #ef4444; }
        .test-warning .test-icon { color: #f59e0b; }
    </style>
</head>
<body>
    <div class="diagnostic-container">
        <h1 style="text-align: center; color: #6366f1; margin-bottom: 2rem;">
            <i class="fas fa-stethoscope"></i> System Diagnostic
        </h1>

        <?php
        error_reporting(E_ALL);
        ini_set('display_errors', 1);

        $tests = [];
        $passed = 0;
        $failed = 0;
        $warnings = 0;

        // Test 1: PHP Version
        echo '<div class="test-section"><h2><i class="fas fa-code"></i> PHP Configuration</h2>';
        
        $php_version = phpversion();
        if (version_compare($php_version, '8.0.0', '>=')) {
            echo '<div class="test-item test-pass"><i class="fas fa-check-circle test-icon"></i><div><strong>PHP Version:</strong> ' . $php_version . ' ✅</div></div>';
            $passed++;
        } else {
            echo '<div class="test-item test-warning"><i class="fas fa-exclamation-triangle test-icon"></i><div><strong>PHP Version:</strong> ' . $php_version . ' (Recommended: 8.0+)</div></div>';
            $warnings++;
        }

        // Test 2: Required Extensions
        $extensions = ['mysqli', 'session', 'json'];
        foreach ($extensions as $ext) {
            if (extension_loaded($ext)) {
                echo '<div class="test-item test-pass"><i class="fas fa-check-circle test-icon"></i><div><strong>Extension:</strong> ' . $ext . ' ✅</div></div>';
                $passed++;
            } else {
                echo '<div class="test-item test-fail"><i class="fas fa-times-circle test-icon"></i><div><strong>Extension Missing:</strong> ' . $ext . ' ❌</div></div>';
                $failed++;
            }
        }
        echo '</div>';

        // Test 3: Database Connection
        echo '<div class="test-section"><h2><i class="fas fa-database"></i> Database Connection</h2>';
        
        $db_host = 'localhost';
        $db_user = 'root';
        $db_pass = '';
        $db_name = 'crime_db';
        
        $conn = @mysqli_connect($db_host, $db_user, $db_pass);
        if ($conn) {
            echo '<div class="test-item test-pass"><i class="fas fa-check-circle test-icon"></i><div><strong>MySQL Connection:</strong> Success ✅</div></div>';
            $passed++;
            
            // Check if database exists
            if (mysqli_select_db($conn, $db_name)) {
                echo '<div class="test-item test-pass"><i class="fas fa-check-circle test-icon"></i><div><strong>Database "crime_db":</strong> Found ✅</div></div>';
                $passed++;
                
                // Check tables
                $tables = ['users', 'officer', 'crime', 'suspect', 'victim', 'case_details', 'crime_participants', 'audit_log', 'feedback'];
                $missing_tables = [];
                
                foreach ($tables as $table) {
                    $result = @mysqli_query($conn, "SHOW TABLES LIKE '$table'");
                    if ($result && mysqli_num_rows($result) > 0) {
                        // Count records
                        $count_result = mysqli_query($conn, "SELECT COUNT(*) as count FROM $table");
                        $count = mysqli_fetch_assoc($count_result)['count'];
                        echo '<div class="test-item test-pass"><i class="fas fa-check-circle test-icon"></i><div><strong>Table "' . $table . '":</strong> Found (' . $count . ' records) ✅</div></div>';
                        $passed++;
                    } else {
                        $missing_tables[] = $table;
                        echo '<div class="test-item test-fail"><i class="fas fa-times-circle test-icon"></i><div><strong>Table "' . $table . '":</strong> Missing ❌</div></div>';
                        $failed++;
                    }
                }
                
                if (!empty($missing_tables)) {
                    echo '<div class="test-item test-warning"><i class="fas fa-exclamation-triangle test-icon"></i><div><strong>Action Required:</strong> Import crime_db.sql file</div></div>';
                }
            } else {
                echo '<div class="test-item test-fail"><i class="fas fa-times-circle test-icon"></i><div><strong>Database "crime_db":</strong> Not Found ❌<br><small>Import crime_db.sql in phpMyAdmin</small></div></div>';
                $failed++;
            }
            
            mysqli_close($conn);
        } else {
            echo '<div class="test-item test-fail"><i class="fas fa-times-circle test-icon"></i><div><strong>MySQL Connection:</strong> Failed ❌<br><small>Start MySQL in XAMPP</small></div></div>';
            $failed++;
        }
        echo '</div>';

        // Test 4: File Structure
        echo '<div class="test-section"><h2><i class="fas fa-folder"></i> File Structure</h2>';
        
        $required_files = [
            'includes/db_connect.php' => 'Database Connection',
            'includes/auth.php' => 'Authentication',
            'includes/header.php' => 'Header Template',
            'includes/footer.php' => 'Footer Template',
            'assets/css/style.css' => 'CSS Stylesheet',
            'assets/js/main.js' => 'Main JavaScript',
            'assets/js/dashboard.js' => 'Dashboard JS',
            'pages/crime.php' => 'Crime Management',
            'pages/officer.php' => 'Officer Management',
            'pages/suspect.php' => 'Suspect Management',
            'pages/victim.php' => 'Victim Management',
            'pages/case_details.php' => 'Case Management',
            'pages/feedback.php' => 'Feedback System',
            'index.php' => 'Landing Page',
            'login.php' => 'Login Page',
            'dashboard.php' => 'Dashboard'
        ];
        
        foreach ($required_files as $file => $description) {
            if (file_exists($file)) {
                $size = filesize($file);
                echo '<div class="test-item test-pass"><i class="fas fa-check-circle test-icon"></i><div><strong>' . $description . ':</strong> ' . $file . ' (' . number_format($size) . ' bytes) ✅</div></div>';
                $passed++;
            } else {
                echo '<div class="test-item test-fail"><i class="fas fa-times-circle test-icon"></i><div><strong>' . $description . ':</strong> ' . $file . ' Missing ❌</div></div>';
                $failed++;
            }
        }
        
        // Check uploads directory
        if (is_dir('uploads')) {
            if (is_writable('uploads')) {
                echo '<div class="test-item test-pass"><i class="fas fa-check-circle test-icon"></i><div><strong>Uploads Directory:</strong> Writable ✅</div></div>';
                $passed++;
            } else {
                echo '<div class="test-item test-warning"><i class="fas fa-exclamation-triangle test-icon"></i><div><strong>Uploads Directory:</strong> Not Writable ⚠️<br><small>Set write permissions</small></div></div>';
                $warnings++;
            }
        } else {
            echo '<div class="test-item test-fail"><i class="fas fa-times-circle test-icon"></i><div><strong>Uploads Directory:</strong> Missing ❌</div></div>';
            $failed++;
        }
        
        echo '</div>';

        // Test 5: PHP Configuration
        echo '<div class="test-section"><h2><i class="fas fa-cog"></i> PHP Settings</h2>';
        
        $upload_max = ini_get('upload_max_filesize');
        $post_max = ini_get('post_max_size');
        $memory_limit = ini_get('memory_limit');
        
        echo '<div class="test-item test-pass"><i class="fas fa-info-circle test-icon"></i><div><strong>Upload Max Size:</strong> ' . $upload_max . '</div></div>';
        echo '<div class="test-item test-pass"><i class="fas fa-info-circle test-icon"></i><div><strong>Post Max Size:</strong> ' . $post_max . '</div></div>';
        echo '<div class="test-item test-pass"><i class="fas fa-info-circle test-icon"></i><div><strong>Memory Limit:</strong> ' . $memory_limit . '</div></div>';
        
        echo '</div>';

        // Summary
        $total = $passed + $failed + $warnings;
        $percentage = $total > 0 ? round(($passed / $total) * 100) : 0;
        
        echo '<div class="test-section" style="text-align: center; padding: 2rem; background: linear-gradient(135deg, #6366f1, #8b5cf6); color: white; border-radius: 12px;">';
        echo '<h2 style="color: white; margin-bottom: 1rem;"><i class="fas fa-chart-pie"></i> Summary</h2>';
        echo '<div style="font-size: 3rem; font-weight: bold; margin: 1rem 0;">' . $percentage . '%</div>';
        echo '<div style="font-size: 1.2rem; margin-bottom: 1rem;">System Health</div>';
        echo '<div style="display: flex; justify-content: center; gap: 2rem; flex-wrap: wrap;">';
        echo '<div><strong>✅ Passed:</strong> ' . $passed . '</div>';
        echo '<div><strong>❌ Failed:</strong> ' . $failed . '</div>';
        echo '<div><strong>⚠️ Warnings:</strong> ' . $warnings . '</div>';
        echo '</div>';
        echo '</div>';

        // Recommendations
        if ($failed > 0 || $warnings > 0) {
            echo '<div class="test-section">';
            echo '<h2><i class="fas fa-lightbulb"></i> Recommendations</h2>';
            
            if ($failed > 0) {
                echo '<div class="test-item test-fail">';
                echo '<i class="fas fa-exclamation-circle test-icon"></i>';
                echo '<div><strong>Critical Issues Found:</strong> Please fix the failed tests above before proceeding.</div>';
                echo '</div>';
            }
            
            if ($warnings > 0) {
                echo '<div class="test-item test-warning">';
                echo '<i class="fas fa-info-circle test-icon"></i>';
                echo '<div><strong>Minor Issues:</strong> The system will work, but consider addressing the warnings for optimal performance.</div>';
                echo '</div>';
            }
            
            echo '</div>';
        }
        ?>

        <div style="text-align: center; margin-top: 2rem;">
            <a href="index.php" class="btn btn-primary" style="text-decoration: none;">
                <i class="fas fa-home"></i> Go to Home Page
            </a>
            <a href="login.php" class="btn btn-secondary" style="text-decoration: none; margin-left: 1rem;">
                <i class="fas fa-sign-in-alt"></i> Go to Login
            </a>
        </div>

        <div style="text-align: center; margin-top: 2rem; color: #6b7280;">
            <p><i class="fas fa-info-circle"></i> For detailed setup instructions, see <strong>SETUP_GUIDE.md</strong></p>
        </div>
    </div>

    <script src="assets/js/main.js"></script>
</body>
</html>
