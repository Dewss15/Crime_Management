<?php
/**
 * Audit Log Viewer Page
 * Displays all system activity logs for admin review
 * Only accessible by admin users
 */
$page_title = "Audit Log";
require_once '../includes/header.php';
require_role(['admin']); // Only admins can view audit logs

$success = $error = '';

// Handle log deletion (if needed)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'clear_old') {
    // Delete logs older than 90 days
    $sql = "DELETE FROM audit_log WHERE created_at < DATE_SUB(NOW(), INTERVAL 90 DAY)";
    if (mysqli_query($conn, $sql)) {
        $deleted_count = mysqli_affected_rows($conn);
        $success = "✅ Deleted $deleted_count old audit log entries";
        log_audit('DELETE', 'audit_log', 0, "Cleared audit logs older than 90 days");
    } else {
        $error = '❌ Error clearing old logs: ' . mysqli_error($conn);
    }
}

// Pagination setup
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$per_page = 50;
$offset = ($page - 1) * $per_page;

// Filter parameters
$filter_action = isset($_GET['action']) ? sanitize_input($_GET['action']) : '';
$filter_table = isset($_GET['table']) ? sanitize_input($_GET['table']) : '';
$filter_role = isset($_GET['role']) ? sanitize_input($_GET['role']) : '';
$search = isset($_GET['search']) ? sanitize_input($_GET['search']) : '';

// Build WHERE clause
$where_clauses = [];
$params = [];
$types = '';

if (!empty($filter_action)) {
    $where_clauses[] = "action = ?";
    $params[] = $filter_action;
    $types .= 's';
}

if (!empty($filter_table)) {
    $where_clauses[] = "table_name = ?";
    $params[] = $filter_table;
    $types .= 's';
}

if (!empty($filter_role)) {
    $where_clauses[] = "user_role = ?";
    $params[] = $filter_role;
    $types .= 's';
}

if (!empty($search)) {
    $where_clauses[] = "(description LIKE ? OR ip_address LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $types .= 'ss';
}

$where_sql = !empty($where_clauses) ? 'WHERE ' . implode(' AND ', $where_clauses) : '';

// Get total count for pagination
$count_sql = "SELECT COUNT(*) as total FROM audit_log $where_sql";
$count_stmt = mysqli_prepare($conn, $count_sql);
if (!empty($params)) {
    mysqli_stmt_bind_param($count_stmt, $types, ...$params);
}
mysqli_stmt_execute($count_stmt);
$count_result = mysqli_stmt_get_result($count_stmt);
$total_records = mysqli_fetch_assoc($count_result)['total'];
$total_pages = ceil($total_records / $per_page);
mysqli_stmt_close($count_stmt);

// Fetch audit logs with pagination
$sql = "SELECT * FROM audit_log $where_sql ORDER BY created_at DESC LIMIT ? OFFSET ?";
$stmt = mysqli_prepare($conn, $sql);

// Add limit and offset to params
$params[] = $per_page;
$params[] = $offset;
$types .= 'ii';

if (!empty($params)) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$logs_result = mysqli_stmt_get_result($stmt);

// Get distinct values for filters
$actions_query = "SELECT DISTINCT action FROM audit_log ORDER BY action";
$actions_result = mysqli_query($conn, $actions_query);

$tables_query = "SELECT DISTINCT table_name FROM audit_log ORDER BY table_name";
$tables_result = mysqli_query($conn, $tables_query);
?>

<div class="page-container">
    <!-- Page Header -->
    <div class="page-header">
        <div>
            <h1><i class="fas fa-history"></i> Audit Log</h1>
            <p>System activity tracking and monitoring</p>
        </div>
        <div class="page-actions">
            <button class="btn btn-danger" onclick="openModal('clearModal')">
                <i class="fas fa-trash"></i> Clear Old Logs
            </button>
        </div>
    </div>
    
    <!-- Success/Error Messages -->
    <?php if ($success): ?>
    <div class="alert alert-success">
        <i class="fas fa-check-circle"></i> <?php echo $success; ?>
    </div>
    <?php endif; ?>
    
    <?php if ($error): ?>
    <div class="alert alert-error">
        <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
    </div>
    <?php endif; ?>
    
    <!-- Statistics Cards -->
    <div class="stats-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1.5rem; margin-bottom: 2rem;">
        <?php
        // Get statistics
        $stats_sql = "SELECT 
            COUNT(*) as total_logs,
            COUNT(DISTINCT user_role) as unique_roles,
            COUNT(DISTINCT table_name) as tables_affected,
            COUNT(DISTINCT DATE(created_at)) as active_days
            FROM audit_log";
        $stats_result = mysqli_query($conn, $stats_sql);
        $stats = mysqli_fetch_assoc($stats_result);
        ?>
        <div class="stat-card">
            <div class="stat-icon primary"><i class="fas fa-list"></i></div>
            <div class="stat-content">
                <h3><?php echo number_format($stats['total_logs']); ?></h3>
                <p>Total Logs</p>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon success"><i class="fas fa-users"></i></div>
            <div class="stat-content">
                <h3><?php echo $stats['unique_roles']; ?></h3>
                <p>User Roles</p>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon warning"><i class="fas fa-database"></i></div>
            <div class="stat-content">
                <h3><?php echo $stats['tables_affected']; ?></h3>
                <p>Tables Affected</p>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon info"><i class="fas fa-calendar"></i></div>
            <div class="stat-content">
                <h3><?php echo $stats['active_days']; ?></h3>
                <p>Active Days</p>
            </div>
        </div>
    </div>
    
    <!-- Filter Section -->
    <div class="filter-card">
        <form method="GET" class="filter-form">
            <div class="filter-group">
                <input type="text" 
                       name="search" 
                       placeholder="Search description or IP..." 
                       value="<?php echo htmlspecialchars($search); ?>" 
                       class="form-control">
            </div>
            <div class="filter-group">
                <select name="action" class="form-control">
                    <option value="">All Actions</option>
                    <?php while ($action = mysqli_fetch_assoc($actions_result)): ?>
                    <option value="<?php echo $action['action']; ?>" 
                            <?php echo $filter_action === $action['action'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($action['action']); ?>
                    </option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="filter-group">
                <select name="table" class="form-control">
                    <option value="">All Tables</option>
                    <?php while ($table = mysqli_fetch_assoc($tables_result)): ?>
                    <option value="<?php echo $table['table_name']; ?>" 
                            <?php echo $filter_table === $table['table_name'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($table['table_name']); ?>
                    </option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="filter-group">
                <select name="role" class="form-control">
                    <option value="">All Roles</option>
                    <option value="admin" <?php echo $filter_role === 'admin' ? 'selected' : ''; ?>>Admin</option>
                    <option value="officer" <?php echo $filter_role === 'officer' ? 'selected' : ''; ?>>Officer</option>
                    <option value="public" <?php echo $filter_role === 'public' ? 'selected' : ''; ?>>Public</option>
                </select>
            </div>
            <button type="submit" class="btn btn-secondary">
                <i class="fas fa-search"></i> Filter
            </button>
            <a href="audit_log.php" class="btn btn-outline">
                <i class="fas fa-redo"></i> Reset
            </a>
        </form>
    </div>
    
    <!-- Audit Logs Table -->
    <div class="table-card">
        <div class="card-header">
            <h3><i class="fas fa-clipboard-list"></i> Activity Log</h3>
            <span class="badge badge-info">Showing <?php echo mysqli_num_rows($logs_result); ?> of <?php echo number_format($total_records); ?> records</span>
        </div>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Timestamp</th>
                        <th>Role</th>
                        <th>Action</th>
                        <th>Table</th>
                        <th>Record ID</th>
                        <th>Description</th>
                        <th>IP Address</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (mysqli_num_rows($logs_result) == 0): ?>
                    <tr>
                        <td colspan="8" style="text-align: center; padding: 3rem; color: #6b7280;">
                            <i class="fas fa-inbox" style="font-size: 3rem; margin-bottom: 1rem; color: #d1d5db;"></i>
                            <h3>No audit logs found</h3>
                            <p style="margin-top: 0.5rem;">Try adjusting your filters.</p>
                        </td>
                    </tr>
                    <?php else: ?>
                    <?php while ($log = mysqli_fetch_assoc($logs_result)): ?>
                    <tr>
                        <td>#<?php echo $log['log_id']; ?></td>
                        <td><?php echo date('M d, Y H:i:s', strtotime($log['created_at'])); ?></td>
                        <td>
                            <span class="badge badge-<?php 
                                echo $log['user_role'] === 'admin' ? 'danger' : 
                                     ($log['user_role'] === 'officer' ? 'warning' : 'info'); 
                            ?>">
                                <?php echo ucfirst($log['user_role']); ?>
                            </span>
                        </td>
                        <td>
                            <span class="badge badge-<?php 
                                echo $log['action'] === 'CREATE' ? 'success' : 
                                     ($log['action'] === 'UPDATE' ? 'warning' : 
                                     ($log['action'] === 'DELETE' ? 'danger' : 'info')); 
                            ?>">
                                <?php echo $log['action']; ?>
                            </span>
                        </td>
                        <td><code><?php echo htmlspecialchars($log['table_name']); ?></code></td>
                        <td><?php echo $log['record_id'] ? '#' . $log['record_id'] : '-'; ?></td>
                        <td><?php echo htmlspecialchars($log['description']); ?></td>
                        <td><small><?php echo htmlspecialchars($log['ip_address']); ?></small></td>
                    </tr>
                    <?php endwhile; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        
        <!-- Pagination -->
        <?php if ($total_pages > 1): ?>
        <div class="pagination" style="display: flex; justify-content: center; gap: 0.5rem; margin-top: 1.5rem; padding: 1rem;">
            <?php if ($page > 1): ?>
            <a href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($search); ?>&action=<?php echo urlencode($filter_action); ?>&table=<?php echo urlencode($filter_table); ?>&role=<?php echo urlencode($filter_role); ?>" 
               class="btn btn-sm btn-outline">
                <i class="fas fa-chevron-left"></i> Previous
            </a>
            <?php endif; ?>
            
            <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
            <a href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&action=<?php echo urlencode($filter_action); ?>&table=<?php echo urlencode($filter_table); ?>&role=<?php echo urlencode($filter_role); ?>" 
               class="btn btn-sm <?php echo $i === $page ? 'btn-primary' : 'btn-outline'; ?>">
                <?php echo $i; ?>
            </a>
            <?php endfor; ?>
            
            <?php if ($page < $total_pages): ?>
            <a href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($search); ?>&action=<?php echo urlencode($filter_action); ?>&table=<?php echo urlencode($filter_table); ?>&role=<?php echo urlencode($filter_role); ?>" 
               class="btn btn-sm btn-outline">
                Next <i class="fas fa-chevron-right"></i>
            </a>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Clear Old Logs Modal -->
<div id="clearModal" class="modal">
    <div class="modal-content modal-sm">
        <div class="modal-header">
            <h2><i class="fas fa-exclamation-triangle"></i> Clear Old Logs</h2>
            <button class="modal-close" onclick="closeModal('clearModal')">&times;</button>
        </div>
        <p>This will delete all audit logs older than 90 days. This action cannot be undone.</p>
        <form method="POST">
            <input type="hidden" name="action" value="clear_old">
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('clearModal')">Cancel</button>
                <button type="submit" class="btn btn-danger">Clear Old Logs</button>
            </div>
        </form>
    </div>
</div>

<style>
/* Additional styles for audit log page */
code {
    background: var(--bg-tertiary);
    padding: 0.25rem 0.5rem;
    border-radius: 4px;
    font-family: 'Courier New', monospace;
    font-size: 0.875rem;
    color: var(--primary);
}

.btn-sm {
    padding: 0.5rem 1rem;
    font-size: 0.875rem;
}
</style>

<?php require_once '../includes/footer.php'; ?>
