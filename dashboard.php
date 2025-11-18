<?php
$page_title = "Dashboard";
$include_charts = true;
require_once 'includes/header.php';
require_login();

// Fetch dashboard statistics
$stats_query = "SELECT * FROM dashboard_stats";
$stats_result = mysqli_query($conn, $stats_query);
// Fixed: validate query result before fetch
$stats = ($stats_result && mysqli_num_rows($stats_result) > 0) ? mysqli_fetch_assoc($stats_result) : ['total_crimes' => 0, 'active_cases' => 0, 'solved_cases' => 0, 'active_officers' => 0, 'suspects_at_large' => 0, 'suspects_in_custody' => 0];

// Fetch crime by type
$crime_type_query = "SELECT crime_type, COUNT(*) as count FROM crime GROUP BY crime_type ORDER BY count DESC LIMIT 6";
$crime_type_result = mysqli_query($conn, $crime_type_query);

// Fetch crime by status
$crime_status_query = "SELECT status, COUNT(*) as count FROM crime GROUP BY status";
$crime_status_result = mysqli_query($conn, $crime_status_query);

// Fetch crime by severity
$crime_severity_query = "SELECT severity, COUNT(*) as count FROM crime GROUP BY severity";
$crime_severity_result = mysqli_query($conn, $crime_severity_query);

// Fetch recent crimes
$recent_crimes_query = "SELECT c.crime_id, c.crime_type, c.location, c.date_occurred, c.status, c.severity, o.name as officer_name 
                        FROM crime c 
                        LEFT JOIN officer o ON c.officer_id = o.officer_id 
                        ORDER BY c.date_reported DESC LIMIT 5";
$recent_crimes_result = mysqli_query($conn, $recent_crimes_query);

// Fetch monthly crime trend (last 6 months)
$monthly_trend_query = "SELECT DATE_FORMAT(date_occurred, '%Y-%m') as month, COUNT(*) as count 
                        FROM crime 
                        WHERE date_occurred >= DATE_SUB(NOW(), INTERVAL 6 MONTH)
                        GROUP BY month 
                        ORDER BY month ASC";
$monthly_trend_result = mysqli_query($conn, $monthly_trend_query);

// Added aggregate query: Officer workload statistics with GROUP BY and HAVING
$officer_workload_query = "SELECT o.officer_id, o.name, o.badge_number, COUNT(c.crime_id) as case_count 
                           FROM officer o 
                           LEFT JOIN crime c ON o.officer_id = c.officer_id 
                           WHERE o.status = 'active'
                           GROUP BY o.officer_id, o.name, o.badge_number 
                           HAVING case_count >= 0 
                           ORDER BY case_count DESC 
                           LIMIT 10";
$officer_workload_result = mysqli_query($conn, $officer_workload_query);

// Added aggregate query: Crime severity distribution with GROUP BY and HAVING
$severity_distribution_query = "SELECT severity, COUNT(*) as count, 
                                ROUND((COUNT(*) * 100.0 / (SELECT COUNT(*) FROM crime)), 2) as percentage 
                                FROM crime 
                                GROUP BY severity 
                                HAVING COUNT(*) > 0 
                                ORDER BY 
                                  CASE severity 
                                    WHEN 'critical' THEN 1 
                                    WHEN 'high' THEN 2 
                                    WHEN 'medium' THEN 3 
                                    WHEN 'low' THEN 4 
                                  END";
$severity_distribution_result = mysqli_query($conn, $severity_distribution_query);

// Added aggregate query: Crime status summary with GROUP BY
$status_summary_query = "SELECT status, COUNT(*) as count, 
                         ROUND((COUNT(*) * 100.0 / (SELECT COUNT(*) FROM crime)), 2) as percentage 
                         FROM crime 
                         GROUP BY status 
                         HAVING COUNT(*) > 0 
                         ORDER BY count DESC";
$status_summary_result = mysqli_query($conn, $status_summary_query);
?>

<div class="dashboard">
    <div class="page-header">
        <div>
            <h1><i class="fas fa-home"></i> Dashboard</h1>
            <p>Welcome back, <?php echo htmlspecialchars($current_user['full_name']); ?>!</p>
        </div>
        <div class="page-actions">
            <span class="badge badge-<?php echo $current_user['role']; ?>">
                <?php echo ucfirst($current_user['role']); ?>
            </span>
        </div>
    </div>
    
    <!-- Statistics Cards -->
    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon blue">
                <i class="fas fa-exclamation-triangle"></i>
            </div>
            <div class="stat-content">
                <h3><?php echo $stats['total_crimes']; ?></h3>
                <p>Total Crimes</p>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon orange">
                <i class="fas fa-search"></i>
            </div>
            <div class="stat-content">
                <h3><?php echo $stats['active_cases']; ?></h3>
                <p>Active Cases</p>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon green">
                <i class="fas fa-check-circle"></i>
            </div>
            <div class="stat-content">
                <h3><?php echo $stats['solved_cases']; ?></h3>
                <p>Solved Cases</p>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon purple">
                <i class="fas fa-user-shield"></i>
            </div>
            <div class="stat-content">
                <h3><?php echo $stats['active_officers']; ?></h3>
                <p>Active Officers</p>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon red">
                <i class="fas fa-user-secret"></i>
            </div>
            <div class="stat-content">
                <h3><?php echo $stats['suspects_at_large']; ?></h3>
                <p>Suspects at Large</p>
            </div>
        </div>
        
        <div class="stat-card">
            <div class="stat-icon teal">
                <i class="fas fa-handcuffs"></i>
            </div>
            <div class="stat-content">
                <h3><?php echo $stats['suspects_in_custody']; ?></h3>
                <p>In Custody</p>
            </div>
        </div>
    </div>
    
    <!-- Charts Section -->
    <div class="charts-grid">
        <div class="chart-card">
            <div class="chart-header">
                <h3><i class="fas fa-chart-pie"></i> Crime by Type</h3>
            </div>
            <div class="chart-container">
                <canvas id="crimeTypeChart"></canvas>
            </div>
        </div>
        
        <div class="chart-card">
            <div class="chart-header">
                <h3><i class="fas fa-chart-bar"></i> Crime by Status</h3>
            </div>
            <div class="chart-container">
                <canvas id="crimeStatusChart"></canvas>
            </div>
        </div>
        
        <div class="chart-card">
            <div class="chart-header">
                <h3><i class="fas fa-chart-line"></i> Monthly Trend</h3>
            </div>
            <div class="chart-container">
                <canvas id="monthlyTrendChart"></canvas>
            </div>
        </div>
        
        <div class="chart-card">
            <div class="chart-header">
                <h3><i class="fas fa-exclamation-circle"></i> Crime Severity</h3>
            </div>
            <div class="chart-container">
                <canvas id="severityChart"></canvas>
            </div>
        </div>
    </div>
    
    <!-- Recent Crimes Table -->
    <div class="table-card">
        <div class="card-header">
            <h3><i class="fas fa-clock"></i> Recent Crimes</h3>
            <?php if (has_role(['admin', 'officer'])): ?>
            <a href="pages/crime.php" class="btn btn-sm btn-primary">View All</a>
            <?php endif; ?>
        </div>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Type</th>
                        <th>Location</th>
                        <th>Date</th>
                        <th>Officer</th>
                        <th>Severity</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    // Fixed: validate result before looping
                    if ($recent_crimes_result && mysqli_num_rows($recent_crimes_result) > 0) {
                        while ($crime = mysqli_fetch_assoc($recent_crimes_result)): 
                    ?>
                    <tr>
                        <td>#<?php echo $crime['crime_id']; ?></td>
                        <td><?php echo htmlspecialchars($crime['crime_type']); ?></td>
                        <td><?php echo htmlspecialchars($crime['location']); ?></td>
                        <td><?php echo date('M d, Y', strtotime($crime['date_occurred'])); ?></td>
                        <td><?php echo $crime['officer_name'] ? htmlspecialchars($crime['officer_name']) : 'Unassigned'; ?></td>
                        <td>
                            <span class="badge badge-<?php echo $crime['severity']; ?>">
                                <?php echo ucfirst($crime['severity']); ?>
                            </span>
                        </td>
                        <td>
                            <span class="badge badge-status-<?php echo $crime['status']; ?>">
                                <?php echo ucfirst(str_replace('_', ' ', $crime['status'])); ?>
                            </span>
                        </td>
                    </tr>
                    <?php 
                        endwhile;
                    } else {
                        echo '<tr><td colspan="7" style="text-align:center;">No recent crimes found</td></tr>';
                    }
                    ?>
                </tbody>
            </table>
        </div>
    </div>
    
    <!-- Added: Officer Workload Statistics Table -->
    <?php if (has_role(['admin', 'officer'])): ?>
    <div class="table-card" style="margin-top: 2rem;">
        <div class="card-header">
            <h3><i class="fas fa-user-shield"></i> Officer Workload Statistics</h3>
            <span class="badge badge-info">Top 10 Active Officers</span>
        </div>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Rank</th>
                        <th>Officer Name</th>
                        <th>Badge #</th>
                        <th>Assigned Cases</th>
                        <th>Workload</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    // Fixed: validate result before looping
                    if ($officer_workload_result && mysqli_num_rows($officer_workload_result) > 0) {
                        $rank = 1;
                        while ($officer = mysqli_fetch_assoc($officer_workload_result)): 
                            $workload_badge = $officer['case_count'] >= 5 ? 'danger' : ($officer['case_count'] >= 3 ? 'warning' : 'success');
                        ?>
                        <tr>
                            <td><?php echo $rank++; ?></td>
                            <td><?php echo htmlspecialchars($officer['name']); ?></td>
                            <td><?php echo htmlspecialchars($officer['badge_number']); ?></td>
                            <td><span class="badge badge-info"><?php echo $officer['case_count']; ?></span></td>
                            <td>
                                <span class="badge badge-<?php echo $workload_badge; ?>">
                                    <?php 
                                        if ($officer['case_count'] >= 5) echo 'Heavy';
                                        elseif ($officer['case_count'] >= 3) echo 'Moderate';
                                        else echo 'Light';
                                    ?>
                                </span>
                            </td>
                        </tr>
                        <?php 
                        endwhile;
                    } else {
                        echo '<tr><td colspan="5" style="text-align:center;">No officer data available</td></tr>';
                    }
                    ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>
</div>

<!-- Pass data to JavaScript -->
<script>
// Crime Type Data
const crimeTypeData = {
    labels: [<?php 
        // Fixed: validate result before using
        if ($crime_type_result && mysqli_num_rows($crime_type_result) > 0) {
            mysqli_data_seek($crime_type_result, 0);
            $labels = [];
            while ($row = mysqli_fetch_assoc($crime_type_result)) {
                $labels[] = "'" . addslashes($row['crime_type']) . "'";
            }
            echo implode(',', $labels);
        }
    ?>],
    values: [<?php 
        if ($crime_type_result && mysqli_num_rows($crime_type_result) > 0) {
            mysqli_data_seek($crime_type_result, 0);
            $values = [];
            while ($row = mysqli_fetch_assoc($crime_type_result)) {
                $values[] = $row['count'];
            }
            echo implode(',', $values);
        }
    ?>]
};

// Crime Status Data
const crimeStatusData = {
    labels: [<?php 
        // Fixed: validate result before using
        if ($crime_status_result && mysqli_num_rows($crime_status_result) > 0) {
            $labels = [];
            while ($row = mysqli_fetch_assoc($crime_status_result)) {
                $labels[] = "'" . ucfirst(str_replace('_', ' ', $row['status'])) . "'";
            }
            echo implode(',', $labels);
        }
    ?>],
    values: [<?php 
        if ($crime_status_result && mysqli_num_rows($crime_status_result) > 0) {
            mysqli_data_seek($crime_status_result, 0);
            $values = [];
            while ($row = mysqli_fetch_assoc($crime_status_result)) {
                $values[] = $row['count'];
            }
            echo implode(',', $values);
        }
    ?>]
};

// Crime Severity Data
const severityData = {
    labels: [<?php 
        // Fixed: validate result before using
        if ($crime_severity_result && mysqli_num_rows($crime_severity_result) > 0) {
            $labels = [];
            while ($row = mysqli_fetch_assoc($crime_severity_result)) {
                $labels[] = "'" . ucfirst($row['severity']) . "'";
            }
            echo implode(',', $labels);
        }
    ?>],
    values: [<?php 
        if ($crime_severity_result && mysqli_num_rows($crime_severity_result) > 0) {
            mysqli_data_seek($crime_severity_result, 0);
            $values = [];
            while ($row = mysqli_fetch_assoc($crime_severity_result)) {
                $values[] = $row['count'];
            }
            echo implode(',', $values);
        }
    ?>]
};

// Monthly Trend Data
const monthlyTrendData = {
    labels: [<?php 
        // Fixed: validate result before using
        if ($monthly_trend_result && mysqli_num_rows($monthly_trend_result) > 0) {
            $labels = [];
            while ($row = mysqli_fetch_assoc($monthly_trend_result)) {
                $labels[] = "'" . date('M Y', strtotime($row['month'] . '-01')) . "'";
            }
            echo implode(',', $labels);
        }
    ?>],
    values: [<?php 
        if ($monthly_trend_result && mysqli_num_rows($monthly_trend_result) > 0) {
            mysqli_data_seek($monthly_trend_result, 0);
            $values = [];
            while ($row = mysqli_fetch_assoc($monthly_trend_result)) {
                $values[] = $row['count'];
            }
            echo implode(',', $values);
        }
    ?>]
};
</script>

<?php require_once 'includes/footer.php'; ?>
