<?php
$page_title = "Crime Management";
require_once '../includes/header.php';
require_role(['admin', 'officer']);

$success = '';
$error = '';

// Handle form submissions for crime management
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add':
                $crime_type = sanitize_input($_POST['crime_type']);
                $description = sanitize_input($_POST['description']);
                $location = sanitize_input($_POST['location']);
                $date_occurred = sanitize_input($_POST['date_occurred']);
                $severity = sanitize_input($_POST['severity']);
                $status = sanitize_input($_POST['status']);
                
                // Auto-assign an available officer to the crime
                $officer_id = get_available_officer();
                // Fixed: Handle NULL officer_id properly
                $officer_id = $officer_id ? $officer_id : null;
                
                // Handle evidence file upload (if provided)
                $evidence_file = null;
                if (isset($_FILES['evidence_file']) && $_FILES['evidence_file']['error'] === 0) {
                    $upload_dir = '../uploads/';
                    if (!file_exists($upload_dir)) {
                        mkdir($upload_dir, 0777, true);
                    }
                    $file_name = time() . '_' . basename($_FILES['evidence_file']['name']);
                    $target_file = $upload_dir . $file_name;
                    if (move_uploaded_file($_FILES['evidence_file']['tmp_name'], $target_file)) {
                        $evidence_file = $file_name;
                    }
                }
                
                $sql = "INSERT INTO crime (crime_type, description, location, date_occurred, status, severity, officer_id, evidence_file) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
                $stmt = mysqli_prepare($conn, $sql);
                // Fixed: Use 's' instead of 'i' for officer_id to handle NULL properly
                mysqli_stmt_bind_param($stmt, "ssssssss", $crime_type, $description, $location, $date_occurred, $status, $severity, $officer_id, $evidence_file);
                
                // Execute the insert query
                if (mysqli_stmt_execute($stmt)) {
                    $crime_id = mysqli_insert_id($conn);
                    // Increment officer's case count if assigned
                    if ($officer_id) {
                        increment_officer_cases($officer_id);
                    }
                    // Log the action in audit trail
                    log_audit('CREATE', 'crime', $crime_id, "New crime reported: $crime_type");
                    $success = '✅ Crime added successfully!';
                } else {
                    $error = '❌ Error adding crime: ' . mysqli_error($conn);
                }
                mysqli_stmt_close($stmt);
                break;
                
            case 'edit':
                $crime_id = intval($_POST['crime_id']);
                $crime_type = sanitize_input($_POST['crime_type']);
                $description = sanitize_input($_POST['description']);
                $location = sanitize_input($_POST['location']);
                $date_occurred = sanitize_input($_POST['date_occurred']);
                $severity = sanitize_input($_POST['severity']);
                $status = sanitize_input($_POST['status']);
                $officer_id = intval($_POST['officer_id']);
                
                $sql = "UPDATE crime SET crime_type = ?, description = ?, location = ?, date_occurred = ?, 
                        status = ?, severity = ?, officer_id = ? WHERE crime_id = ?";
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, "ssssssii", $crime_type, $description, $location, $date_occurred, $status, $severity, $officer_id, $crime_id);
                
                // Execute the update query
                if (mysqli_stmt_execute($stmt)) {
                    log_audit('UPDATE', 'crime', $crime_id, "Crime updated: $crime_type");
                    $success = '✅ Crime updated successfully!';
                } else {
                    $error = '❌ Error updating crime: ' . mysqli_error($conn);
                }
                mysqli_stmt_close($stmt);
                break;
                
            case 'delete':
                $crime_id = intval($_POST['crime_id']);
                
                // Get officer_id before deleting
                $get_officer_sql = "SELECT officer_id FROM crime WHERE crime_id = ?";
                $get_stmt = mysqli_prepare($conn, $get_officer_sql);
                mysqli_stmt_bind_param($get_stmt, "i", $crime_id);
                mysqli_stmt_execute($get_stmt);
                $result = mysqli_stmt_get_result($get_stmt);
                $crime_data = mysqli_fetch_assoc($result);
                mysqli_stmt_close($get_stmt);
                
                $sql = "DELETE FROM crime WHERE crime_id = ?";
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, "i", $crime_id);
                
                // Execute the delete query
                if (mysqli_stmt_execute($stmt)) {
                    // Decrement officer's case count if assigned
                    if ($crime_data['officer_id']) {
                        decrement_officer_cases($crime_data['officer_id']);
                    }
                    log_audit('DELETE', 'crime', $crime_id, "Crime deleted");
                    $success = '✅ Crime deleted successfully!';
                } else {
                    $error = '❌ Error deleting crime: ' . mysqli_error($conn);
                }
                mysqli_stmt_close($stmt);
                break;
        }
    }
}

// Fix: prevented undefined variable errors - initialize all search/filter variables safely
$search = isset($_GET['search']) ? sanitize_input($_GET['search']) : '';
$filter_status = isset($_GET['status']) ? sanitize_input($_GET['status']) : '';
$filter_severity = isset($_GET['severity']) ? sanitize_input($_GET['severity']) : '';

$where_clauses = [];
$params = [];
$types = '';

// Fix: corrected SQL for search - only add to WHERE if not empty
if (!empty($search)) {
    $where_clauses[] = "(c.crime_type LIKE ? OR c.location LIKE ? OR c.description LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
    $types .= 'sss';
}

// Fix: corrected SQL for status filter - only add to WHERE if not empty
if (!empty($filter_status)) {
    $where_clauses[] = "c.status = ?";
    $params[] = $filter_status;
    $types .= 's';
}

// Fix: corrected SQL for severity filter - only add to WHERE if not empty
if (!empty($filter_severity)) {
    $where_clauses[] = "c.severity = ?";
    $params[] = $filter_severity;
    $types .= 's';
}

$where_sql = !empty($where_clauses) ? 'WHERE ' . implode(' AND ', $where_clauses) : '';

// Build SQL query to fetch crimes with officer details
// Unchanged: existing JOIN query already correct with ORDER BY ASC
$sql = "SELECT c.*, o.name as officer_name, o.badge_number 
        FROM crime c 
        LEFT JOIN officer o ON c.officer_id = o.officer_id 
        $where_sql
        ORDER BY c.crime_id ASC";

$stmt = mysqli_prepare($conn, $sql);
if (!empty($params)) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$crimes_result = mysqli_stmt_get_result($stmt);

// Added aggregate query: Crime statistics with GROUP BY
// Fixed: Rewrite WHERE clause to use 'crime' table name instead of alias 'c'
$stats_where_clauses = [];
$stats_params = [];
$stats_types = '';

if (!empty($search)) {
    $stats_where_clauses[] = "(crime.crime_type LIKE ? OR crime.location LIKE ? OR crime.description LIKE ?)";
    $search_param = "%$search%";
    $stats_params[] = $search_param;
    $stats_params[] = $search_param;
    $stats_params[] = $search_param;
    $stats_types .= 'sss';
}

if (!empty($filter_status)) {
    $stats_where_clauses[] = "crime.status = ?";
    $stats_params[] = $filter_status;
    $stats_types .= 's';
}

if (!empty($filter_severity)) {
    $stats_where_clauses[] = "crime.severity = ?";
    $stats_params[] = $filter_severity;
    $stats_types .= 's';
}

$stats_where_sql = !empty($stats_where_clauses) ? 'WHERE ' . implode(' AND ', $stats_where_clauses) : '';

$crime_stats_query = "SELECT 
                      COUNT(*) as total_crimes,
                      SUM(CASE WHEN status = 'solved' THEN 1 ELSE 0 END) as solved_crimes,
                      SUM(CASE WHEN status = 'investigating' THEN 1 ELSE 0 END) as investigating_crimes,
                      SUM(CASE WHEN severity = 'critical' OR severity = 'high' THEN 1 ELSE 0 END) as high_priority_crimes
                      FROM crime $stats_where_sql";
$crime_stats_stmt = mysqli_prepare($conn, $crime_stats_query);
if (!empty($stats_params)) {
    mysqli_stmt_bind_param($crime_stats_stmt, $stats_types, ...$stats_params);
    mysqli_stmt_execute($crime_stats_stmt);
} else {
    mysqli_stmt_execute($crime_stats_stmt);
}
// Fixed: validate query result before fetch
$crime_stats_result = mysqli_stmt_get_result($crime_stats_stmt);
$crime_stats = ($crime_stats_result && mysqli_num_rows($crime_stats_result) > 0) ? mysqli_fetch_assoc($crime_stats_result) : ['total_crimes' => 0, 'solved_crimes' => 0, 'investigating_crimes' => 0, 'high_priority_crimes' => 0];
mysqli_stmt_close($crime_stats_stmt);

// Get officers for dropdown
$officers_query = "SELECT officer_id, name, badge_number FROM officer WHERE status = 'active' ORDER BY name";
$officers_result = mysqli_query($conn, $officers_query);
?>

<div class="page-container">
    <div class="page-header">
        <div>
            <h1><i class="fas fa-exclamation-triangle"></i> Crime Management</h1>
            <p>Manage and track all reported crimes</p>
        </div>
        <div class="page-actions">
            <button class="btn btn-primary" onclick="openModal('addCrimeModal')">
                <i class="fas fa-plus"></i> Add Crime
            </button>
        </div>
    </div>
    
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
    
    <!-- Added: Crime Statistics Cards -->
    <div class="stats-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1.5rem; margin-bottom: 2rem;">
        <div class="stat-card">
            <div class="stat-icon blue">
                <i class="fas fa-exclamation-triangle"></i>
            </div>
            <div class="stat-content">
                <h3><?php echo $crime_stats['total_crimes']; ?></h3>
                <p>Total Crimes</p>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon green">
                <i class="fas fa-check-circle"></i>
            </div>
            <div class="stat-content">
                <h3><?php echo $crime_stats['solved_crimes']; ?></h3>
                <p>Solved</p>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon warning">
                <i class="fas fa-search"></i>
            </div>
            <div class="stat-content">
                <h3><?php echo $crime_stats['investigating_crimes']; ?></h3>
                <p>Investigating</p>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon danger">
                <i class="fas fa-fire"></i>
            </div>
            <div class="stat-content">
                <h3><?php echo $crime_stats['high_priority_crimes']; ?></h3>
                <p>High Priority</p>
            </div>
        </div>
    </div>
    
    <!-- Search and Filter -->
    <div class="filter-card">
        <form method="GET" class="filter-form">
            <div class="filter-group">
                <input type="text" name="search" placeholder="Search crimes..." value="<?php echo htmlspecialchars($search); ?>" class="form-control" data-server-search="true">
            </div>
            <div class="filter-group">
                <select name="status" class="form-control">
                    <option value="">All Status</option>
                    <option value="reported" <?php echo $filter_status === 'reported' ? 'selected' : ''; ?>>Reported</option>
                    <option value="investigating" <?php echo $filter_status === 'investigating' ? 'selected' : ''; ?>>Investigating</option>
                    <option value="solved" <?php echo $filter_status === 'solved' ? 'selected' : ''; ?>>Solved</option>
                    <option value="closed" <?php echo $filter_status === 'closed' ? 'selected' : ''; ?>>Closed</option>
                    <option value="cold_case" <?php echo $filter_status === 'cold_case' ? 'selected' : ''; ?>>Cold Case</option>
                </select>
            </div>
            <div class="filter-group">
                <select name="severity" class="form-control">
                    <option value="">All Severity</option>
                    <option value="low" <?php echo $filter_severity === 'low' ? 'selected' : ''; ?>>Low</option>
                    <option value="medium" <?php echo $filter_severity === 'medium' ? 'selected' : ''; ?>>Medium</option>
                    <option value="high" <?php echo $filter_severity === 'high' ? 'selected' : ''; ?>>High</option>
                    <option value="critical" <?php echo $filter_severity === 'critical' ? 'selected' : ''; ?>>Critical</option>
                </select>
            </div>
            <button type="submit" class="btn btn-secondary">
                <i class="fas fa-filter"></i> Apply
            </button>
            <a href="crime.php" class="btn btn-outline">
                <i class="fas fa-redo"></i> Reset
            </a>
        </form>
    </div>
    
    <!-- Crimes Table -->
    <div class="table-card">
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Type</th>
                        <th>Location</th>
                        <th>Date Occurred</th>
                        <th>Officer</th>
                        <th>Severity</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (mysqli_num_rows($crimes_result) == 0): ?>
                    <!-- Display message when no crimes found -->
                    <tr>
                        <td colspan="8" style="text-align: center; padding: 3rem; color: #f59e0b;">
                            <i class="fas fa-exclamation-triangle" style="font-size: 3rem; margin-bottom: 1rem;"></i>
                            <h3>⚠️ Crime not found</h3>
                            <p style="color: #6b7280; margin-top: 0.5rem;">No crimes match your search criteria.</p>
                        </td>
                    </tr>
                    <?php else: ?>
                    <?php while ($crime = mysqli_fetch_assoc($crimes_result)): ?>
                    <tr>
                        <td>#<?php echo $crime['crime_id']; ?></td>
                        <td><?php echo htmlspecialchars($crime['crime_type']); ?></td>
                        <td><?php echo htmlspecialchars($crime['location']); ?></td>
                        <td><?php echo date('M d, Y H:i', strtotime($crime['date_occurred'])); ?></td>
                        <td>
                            <?php if ($crime['officer_name']): ?>
                                <?php echo htmlspecialchars($crime['officer_name']); ?>
                                <small>(<?php echo htmlspecialchars($crime['badge_number']); ?>)</small>
                            <?php else: ?>
                                <span class="text-muted">Unassigned</span>
                            <?php endif; ?>
                        </td>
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
                        <td>
                            <div class="action-buttons">
                                <button class="btn-icon btn-info" onclick='viewCrime(<?php echo json_encode($crime); ?>)' title="View">
                                    <i class="fas fa-eye"></i>
                                </button>
                                <button class="btn-icon btn-warning" onclick='editCrime(<?php echo json_encode($crime); ?>)' title="Edit">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <?php if (has_role('admin')): ?>
                                <button class="btn-icon btn-danger" onclick="deleteCrime(<?php echo $crime['crime_id']; ?>)" title="Delete">
                                    <i class="fas fa-trash"></i>
                                </button>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add Crime Modal -->
<div id="addCrimeModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2><i class="fas fa-plus"></i> Add New Crime</h2>
            <button class="modal-close" onclick="closeModal('addCrimeModal')">&times;</button>
        </div>
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="action" value="add">
            <div class="form-grid">
                <div class="form-group">
                    <label>Crime Type *</label>
                    <input type="text" name="crime_type" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Date Occurred *</label>
                    <input type="datetime-local" name="date_occurred" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Severity *</label>
                    <select name="severity" class="form-control" required>
                        <option value="low">Low</option>
                        <option value="medium" selected>Medium</option>
                        <option value="high">High</option>
                        <option value="critical">Critical</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Status *</label>
                    <select name="status" class="form-control" required>
                        <option value="reported" selected>Reported</option>
                        <option value="investigating">Investigating</option>
                        <option value="solved">Solved</option>
                        <option value="closed">Closed</option>
                        <option value="cold_case">Cold Case</option>
                    </select>
                </div>
                <div class="form-group full-width">
                    <label>Location *</label>
                    <input type="text" name="location" class="form-control" required>
                </div>
                <div class="form-group full-width">
                    <label>Description *</label>
                    <textarea name="description" class="form-control" rows="4" required></textarea>
                </div>
                <div class="form-group full-width">
                    <label>Evidence File</label>
                    <input type="file" name="evidence_file" class="form-control">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('addCrimeModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Add Crime</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Crime Modal -->
<div id="editCrimeModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2><i class="fas fa-edit"></i> Edit Crime</h2>
            <button class="modal-close" onclick="closeModal('editCrimeModal')">&times;</button>
        </div>
        <form method="POST" id="editCrimeForm">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="crime_id" id="edit_crime_id">
            <div class="form-grid">
                <div class="form-group">
                    <label>Crime Type *</label>
                    <input type="text" name="crime_type" id="edit_crime_type" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Date Occurred *</label>
                    <input type="datetime-local" name="date_occurred" id="edit_date_occurred" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Severity *</label>
                    <select name="severity" id="edit_severity" class="form-control" required>
                        <option value="low">Low</option>
                        <option value="medium">Medium</option>
                        <option value="high">High</option>
                        <option value="critical">Critical</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Status *</label>
                    <select name="status" id="edit_status" class="form-control" required>
                        <option value="reported">Reported</option>
                        <option value="investigating">Investigating</option>
                        <option value="solved">Solved</option>
                        <option value="closed">Closed</option>
                        <option value="cold_case">Cold Case</option>
                    </select>
                </div>
                <div class="form-group">
                    <label>Assigned Officer</label>
                    <select name="officer_id" id="edit_officer_id" class="form-control">
                        <option value="">Unassigned</option>
                        <?php 
                        mysqli_data_seek($officers_result, 0);
                        while ($officer = mysqli_fetch_assoc($officers_result)): 
                        ?>
                        <option value="<?php echo $officer['officer_id']; ?>">
                            <?php echo htmlspecialchars($officer['name']); ?> (<?php echo htmlspecialchars($officer['badge_number']); ?>)
                        </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="form-group full-width">
                    <label>Location *</label>
                    <input type="text" name="location" id="edit_location" class="form-control" required>
                </div>
                <div class="form-group full-width">
                    <label>Description *</label>
                    <textarea name="description" id="edit_description" class="form-control" rows="4" required></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('editCrimeModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Update Crime</button>
            </div>
        </form>
    </div>
</div>

<!-- View Crime Modal -->
<div id="viewCrimeModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2><i class="fas fa-eye"></i> Crime Details</h2>
            <button class="modal-close" onclick="closeModal('viewCrimeModal')">&times;</button>
        </div>
        <div class="detail-view" id="crimeDetails"></div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" onclick="closeModal('viewCrimeModal')">Close</button>
        </div>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div id="deleteModal" class="modal">
    <div class="modal-content modal-sm">
        <div class="modal-header">
            <h2><i class="fas fa-exclamation-triangle"></i> Confirm Delete</h2>
            <button class="modal-close" onclick="closeModal('deleteModal')">&times;</button>
        </div>
        <p>Are you sure you want to delete this crime? This action cannot be undone.</p>
        <form method="POST" id="deleteForm">
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="crime_id" id="delete_crime_id">
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('deleteModal')">Cancel</button>
                <button type="submit" class="btn btn-danger">Delete</button>
            </div>
        </form>
    </div>
</div>

<script>
function editCrime(crime) {
    document.getElementById('edit_crime_id').value = crime.crime_id;
    document.getElementById('edit_crime_type').value = crime.crime_type;
    document.getElementById('edit_location').value = crime.location;
    document.getElementById('edit_description').value = crime.description;
    document.getElementById('edit_date_occurred').value = crime.date_occurred.replace(' ', 'T');
    document.getElementById('edit_severity').value = crime.severity;
    document.getElementById('edit_status').value = crime.status;
    document.getElementById('edit_officer_id').value = crime.officer_id || '';
    openModal('editCrimeModal');
}

function viewCrime(crime) {
    const details = `
        <div class="detail-grid">
            <div class="detail-item"><strong>Crime ID:</strong> #${crime.crime_id}</div>
            <div class="detail-item"><strong>Type:</strong> ${crime.crime_type}</div>
            <div class="detail-item"><strong>Location:</strong> ${crime.location}</div>
            <div class="detail-item"><strong>Date Occurred:</strong> ${new Date(crime.date_occurred).toLocaleString()}</div>
            <div class="detail-item"><strong>Date Reported:</strong> ${crime.date_reported ? new Date(crime.date_reported).toLocaleString() : 'N/A'}</div>
            <div class="detail-item"><strong>Severity:</strong> <span class="badge badge-${crime.severity}">${crime.severity.toUpperCase()}</span></div>
            <div class="detail-item"><strong>Status:</strong> <span class="badge badge-status-${crime.status}">${crime.status.replace('_', ' ').toUpperCase()}</span></div>
            <div class="detail-item"><strong>Officer:</strong> ${crime.officer_name || 'Unassigned'}</div>
            <div class="detail-item full-width"><strong>Description:</strong><br>${crime.description}</div>
            ${crime.evidence_file ? `<div class="detail-item full-width"><strong>Evidence File:</strong> <a href="../uploads/${crime.evidence_file}" target="_blank">${crime.evidence_file}</a></div>` : ''}
        </div>
    `;
    document.getElementById('crimeDetails').innerHTML = details;
    openModal('viewCrimeModal');
}

function deleteCrime(crimeId) {
    document.getElementById('delete_crime_id').value = crimeId;
    openModal('deleteModal');
}
</script>

<?php require_once '../includes/footer.php'; ?>
