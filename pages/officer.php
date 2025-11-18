<?php
$page_title = "Officer Management";
require_once '../includes/header.php';
require_role('admin');

$success = '';
$error = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'add':
                $name = sanitize_input($_POST['name']);
                $badge_number = sanitize_input($_POST['badge_number']);
                $rank = sanitize_input($_POST['rank']);
                $department = sanitize_input($_POST['department']);
                $phone = sanitize_input($_POST['phone']);
                $email = sanitize_input($_POST['email']);
                $status = sanitize_input($_POST['status']);
                
                $sql = "INSERT INTO officer (name, badge_number, rank, department, phone, email, status) 
                        VALUES (?, ?, ?, ?, ?, ?, ?)";
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, "sssssss", $name, $badge_number, $rank, $department, $phone, $email, $status);
                
                if (mysqli_stmt_execute($stmt)) {
                    log_audit('CREATE', 'officer', mysqli_insert_id($conn), "New officer added: $name");
                    $success = 'Officer added successfully!';
                } else {
                    $error = 'Error adding officer: ' . mysqli_error($conn);
                }
                mysqli_stmt_close($stmt);
                break;
                
            case 'edit':
                $officer_id = intval($_POST['officer_id']);
                $name = sanitize_input($_POST['name']);
                $badge_number = sanitize_input($_POST['badge_number']);
                $rank = sanitize_input($_POST['rank']);
                $department = sanitize_input($_POST['department']);
                $phone = sanitize_input($_POST['phone']);
                $email = sanitize_input($_POST['email']);
                $status = sanitize_input($_POST['status']);
                
                $sql = "UPDATE officer SET name = ?, badge_number = ?, rank = ?, department = ?, 
                        phone = ?, email = ?, status = ? WHERE officer_id = ?";
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, "sssssssi", $name, $badge_number, $rank, $department, $phone, $email, $status, $officer_id);
                
                if (mysqli_stmt_execute($stmt)) {
                    log_audit('UPDATE', 'officer', $officer_id, "Officer updated: $name");
                    $success = 'Officer updated successfully!';
                } else {
                    $error = 'Error updating officer: ' . mysqli_error($conn);
                }
                mysqli_stmt_close($stmt);
                break;
                
            case 'delete':
                $officer_id = intval($_POST['officer_id']);
                $sql = "DELETE FROM officer WHERE officer_id = ?";
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, "i", $officer_id);
                
                if (mysqli_stmt_execute($stmt)) {
                    log_audit('DELETE', 'officer', $officer_id, "Officer deleted");
                    $success = 'Officer deleted successfully!';
                } else {
                    $error = 'Error deleting officer: ' . mysqli_error($conn);
                }
                mysqli_stmt_close($stmt);
                break;
        }
    }
}

// Fetch officers - newest entries appear at bottom (chronological order)
// Unchanged: existing ORDER BY already correct
$sql = "SELECT * FROM officer ORDER BY officer_id ASC";
$officers_result = mysqli_query($conn, $sql);

// Added aggregate query: Officer statistics with GROUP BY and HAVING
$officer_stats_query = "SELECT 
                        COUNT(*) as total_officers,
                        SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active_officers,
                        SUM(CASE WHEN status = 'inactive' THEN 1 ELSE 0 END) as inactive_officers,
                        SUM(CASE WHEN status = 'on_leave' THEN 1 ELSE 0 END) as on_leave_officers,
                        COALESCE(SUM(assigned_cases), 0) as total_assigned_cases,
                        COALESCE(AVG(assigned_cases), 0) as avg_cases_per_officer
                        FROM officer";
$officer_stats_result = mysqli_query($conn, $officer_stats_query);
// Fixed: validate query result before fetch
$officer_stats = ($officer_stats_result && mysqli_num_rows($officer_stats_result) > 0) ? mysqli_fetch_assoc($officer_stats_result) : ['total_officers' => 0, 'active_officers' => 0, 'inactive_officers' => 0, 'on_leave_officers' => 0, 'total_assigned_cases' => 0, 'avg_cases_per_officer' => 0];

// Added aggregate query: Officers by department with GROUP BY and HAVING
$officers_by_dept_query = "SELECT department, COUNT(*) as officer_count 
                           FROM officer 
                           GROUP BY department 
                           HAVING COUNT(*) > 0 
                           ORDER BY officer_count DESC";
$officers_by_dept_result = mysqli_query($conn, $officers_by_dept_query);
?>

<div class="page-container">
    <div class="page-header">
        <div>
            <h1><i class="fas fa-user-shield"></i> Officer Management</h1>
            <p>Manage police officers and their assignments</p>
        </div>
        <div class="page-actions">
            <button class="btn btn-primary" onclick="openModal('addOfficerModal')">
                <i class="fas fa-plus"></i> Add Officer
            </button>
        </div>
    </div>
    
    <?php if ($success): ?>
    <div class="alert alert-success"><i class="fas fa-check-circle"></i> <?php echo $success; ?></div>
    <?php endif; ?>
    
    <?php if ($error): ?>
    <div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> <?php echo $error; ?></div>
    <?php endif; ?>
    
    <!-- Added: Officer Statistics Cards -->
    <div class="stats-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1.5rem; margin-bottom: 2rem;">
        <div class="stat-card">
            <div class="stat-icon blue">
                <i class="fas fa-user-shield"></i>
            </div>
            <div class="stat-content">
                <h3><?php echo $officer_stats['total_officers']; ?></h3>
                <p>Total Officers</p>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon green">
                <i class="fas fa-check-circle"></i>
            </div>
            <div class="stat-content">
                <h3><?php echo $officer_stats['active_officers']; ?></h3>
                <p>Active Officers</p>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon orange">
                <i class="fas fa-briefcase"></i>
            </div>
            <div class="stat-content">
                <h3><?php echo $officer_stats['total_assigned_cases']; ?></h3>
                <p>Total Cases</p>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon purple">
                <i class="fas fa-chart-line"></i>
            </div>
            <div class="stat-content">
                <h3><?php echo number_format($officer_stats['avg_cases_per_officer'], 1); ?></h3>
                <p>Avg Cases/Officer</p>
            </div>
        </div>
    </div>
    
    <div class="table-card">
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Badge Number</th>
                        <th>Rank</th>
                        <th>Department</th>
                        <th>Contact</th>
                        <th>Assigned Cases</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($officer = mysqli_fetch_assoc($officers_result)): ?>
                    <tr>
                        <td>#<?php echo $officer['officer_id']; ?></td>
                        <td><?php echo htmlspecialchars($officer['name']); ?></td>
                        <td><?php echo htmlspecialchars($officer['badge_number']); ?></td>
                        <td><?php echo htmlspecialchars($officer['rank']); ?></td>
                        <td><?php echo htmlspecialchars($officer['department']); ?></td>
                        <td>
                            <?php echo htmlspecialchars($officer['phone']); ?><br>
                            <small><?php echo htmlspecialchars($officer['email']); ?></small>
                        </td>
                        <td><span class="badge badge-info"><?php echo $officer['assigned_cases']; ?></span></td>
                        <td>
                            <span class="badge badge-<?php echo $officer['status'] === 'active' ? 'success' : 'secondary'; ?>">
                                <?php echo ucfirst(str_replace('_', ' ', $officer['status'])); ?>
                            </span>
                        </td>
                        <td>
                            <div class="action-buttons">
                                <button class="btn-icon btn-warning" onclick='editOfficer(<?php echo json_encode($officer); ?>)' title="Edit">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <button class="btn-icon btn-danger" onclick="deleteOfficer(<?php echo $officer['officer_id']; ?>)" title="Delete">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add Officer Modal -->
<div id="addOfficerModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2><i class="fas fa-plus"></i> Add New Officer</h2>
            <button class="modal-close" onclick="closeModal('addOfficerModal')">&times;</button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="add">
            <div class="form-grid">
                <div class="form-group">
                    <label>Name *</label>
                    <input type="text" name="name" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Badge Number *</label>
                    <input type="text" name="badge_number" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Rank *</label>
                    <input type="text" name="rank" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Department *</label>
                    <input type="text" name="department" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Phone</label>
                    <input type="tel" name="phone" class="form-control">
                </div>
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" class="form-control">
                </div>
                <div class="form-group">
                    <label>Status *</label>
                    <select name="status" class="form-control" required>
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                        <option value="on_leave">On Leave</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('addOfficerModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Add Officer</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Officer Modal -->
<div id="editOfficerModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2><i class="fas fa-edit"></i> Edit Officer</h2>
            <button class="modal-close" onclick="closeModal('editOfficerModal')">&times;</button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="officer_id" id="edit_officer_id">
            <div class="form-grid">
                <div class="form-group">
                    <label>Name *</label>
                    <input type="text" name="name" id="edit_name" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Badge Number *</label>
                    <input type="text" name="badge_number" id="edit_badge_number" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Rank *</label>
                    <input type="text" name="rank" id="edit_rank" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Department *</label>
                    <input type="text" name="department" id="edit_department" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Phone</label>
                    <input type="tel" name="phone" id="edit_phone" class="form-control">
                </div>
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" id="edit_email" class="form-control">
                </div>
                <div class="form-group">
                    <label>Status *</label>
                    <select name="status" id="edit_status" class="form-control" required>
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                        <option value="on_leave">On Leave</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('editOfficerModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Update Officer</button>
            </div>
        </form>
    </div>
</div>

<!-- Delete Confirmation Modal -->
<div id="deleteModal" class="modal">
    <div class="modal-content modal-sm">
        <div class="modal-header">
            <h2><i class="fas fa-exclamation-triangle"></i> Confirm Delete</h2>
            <button class="modal-close" onclick="closeModal('deleteModal')">&times;</button>
        </div>
        <p>Are you sure you want to delete this officer?</p>
        <form method="POST">
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="officer_id" id="delete_officer_id">
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('deleteModal')">Cancel</button>
                <button type="submit" class="btn btn-danger">Delete</button>
            </div>
        </form>
    </div>
</div>

<script>
function editOfficer(officer) {
    document.getElementById('edit_officer_id').value = officer.officer_id;
    document.getElementById('edit_name').value = officer.name;
    document.getElementById('edit_badge_number').value = officer.badge_number;
    document.getElementById('edit_rank').value = officer.rank;
    document.getElementById('edit_department').value = officer.department;
    document.getElementById('edit_phone').value = officer.phone || '';
    document.getElementById('edit_email').value = officer.email || '';
    document.getElementById('edit_status').value = officer.status;
    openModal('editOfficerModal');
}

function deleteOfficer(officerId) {
    document.getElementById('delete_officer_id').value = officerId;
    openModal('deleteModal');
}
</script>

<?php require_once '../includes/footer.php'; ?>
