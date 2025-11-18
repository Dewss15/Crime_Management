<?php
$page_title = "Suspect Management";
require_once '../includes/header.php';
require_role(['admin', 'officer']);

$success = $error = '';

// Handle form submissions for suspect management
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    switch ($_POST['action']) {
        case 'add':
            // Assign POST values to variables (required for mysqli_stmt_bind_param)
            $name = sanitize_input($_POST['name']);
            $alias = sanitize_input($_POST['alias']);
            $age = intval($_POST['age']);
            $gender = sanitize_input($_POST['gender']);
            $address = sanitize_input($_POST['address']);
            $phone = sanitize_input($_POST['phone']);
            $physical_desc = sanitize_input($_POST['physical_description']);
            $criminal_hist = sanitize_input($_POST['criminal_history']);
            $status = sanitize_input($_POST['status']);
            
            // Prepare SQL statement to insert new suspect
            $sql = "INSERT INTO suspect (name, alias, age, gender, address, phone, physical_description, criminal_history, status) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, "ssissssss", $name, $alias, $age, $gender, $address, $phone, $physical_desc, $criminal_hist, $status);
            
            // Execute and log the action
            if (mysqli_stmt_execute($stmt)) {
                $suspect_id = mysqli_insert_id($conn);
                log_audit('CREATE', 'suspect', $suspect_id, "New suspect added: $name");
                $success = '✅ Suspect added successfully!';
            } else {
                $error = '❌ Error adding suspect: ' . mysqli_error($conn);
            }
            mysqli_stmt_close($stmt);
            break;
            
        case 'edit':
            // Assign POST values to variables
            $name = sanitize_input($_POST['name']);
            $alias = sanitize_input($_POST['alias']);
            $age = intval($_POST['age']);
            $gender = sanitize_input($_POST['gender']);
            $address = sanitize_input($_POST['address']);
            $phone = sanitize_input($_POST['phone']);
            $physical_desc = sanitize_input($_POST['physical_description']);
            $criminal_hist = sanitize_input($_POST['criminal_history']);
            $status = sanitize_input($_POST['status']);
            $suspect_id = intval($_POST['suspect_id']);
            
            // Prepare SQL statement to update suspect
            $sql = "UPDATE suspect SET name=?, alias=?, age=?, gender=?, address=?, phone=?, 
                    physical_description=?, criminal_history=?, status=? WHERE suspect_id=?";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, "ssissssssi", $name, $alias, $age, $gender, $address, $phone, $physical_desc, $criminal_hist, $status, $suspect_id);
            
            // Execute and log the action
            if (mysqli_stmt_execute($stmt)) {
                log_audit('UPDATE', 'suspect', $suspect_id, "Suspect updated: $name");
                $success = '✅ Suspect updated successfully!';
            } else {
                $error = '❌ Error updating suspect: ' . mysqli_error($conn);
            }
            mysqli_stmt_close($stmt);
            break;
            
        case 'delete':
            // Assign POST value to variable
            $suspect_id = intval($_POST['suspect_id']);
            
            // Prepare SQL statement to delete suspect
            $sql = "DELETE FROM suspect WHERE suspect_id = ?";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, "i", $suspect_id);
            
            // Execute and log the action
            if (mysqli_stmt_execute($stmt)) {
                log_audit('DELETE', 'suspect', $suspect_id, "Suspect deleted");
                $success = '✅ Suspect deleted successfully!';
            } else {
                $error = '❌ Error deleting suspect: ' . mysqli_error($conn);
            }
            mysqli_stmt_close($stmt);
            break;
    }
}

// Fetch all suspects - newest entries appear at bottom (chronological order)
// Unchanged: existing ORDER BY already correct
$suspects_result = mysqli_query($conn, "SELECT * FROM suspect ORDER BY suspect_id ASC");

// Added aggregate query: Suspect statistics with GROUP BY and HAVING
$suspect_stats_query = "SELECT 
                        COUNT(*) as total_suspects,
                        SUM(CASE WHEN status = 'at_large' THEN 1 ELSE 0 END) as at_large_count,
                        SUM(CASE WHEN status = 'in_custody' THEN 1 ELSE 0 END) as in_custody_count,
                        SUM(CASE WHEN status = 'cleared' THEN 1 ELSE 0 END) as cleared_count
                        FROM suspect";
$suspect_stats_result = mysqli_query($conn, $suspect_stats_query);
// Fixed: validate query result before fetch
$suspect_stats = ($suspect_stats_result && mysqli_num_rows($suspect_stats_result) > 0) ? mysqli_fetch_assoc($suspect_stats_result) : ['total_suspects' => 0, 'at_large_count' => 0, 'in_custody_count' => 0, 'cleared_count' => 0];

// Added aggregate query: Suspects by gender with GROUP BY and HAVING
$suspects_by_gender_query = "SELECT gender, COUNT(*) as count 
                             FROM suspect 
                             GROUP BY gender 
                             HAVING COUNT(*) > 0 
                             ORDER BY count DESC";
$suspects_by_gender_result = mysqli_query($conn, $suspects_by_gender_query);
?>

<div class="page-container">
    <div class="page-header">
        <div>
            <h1><i class="fas fa-user-secret"></i> Suspect Management</h1>
            <p>Manage suspect records and information</p>
        </div>
        <div class="page-actions">
            <button class="btn btn-primary" onclick="openModal('addModal')">
                <i class="fas fa-plus"></i> Add Suspect
            </button>
        </div>
    </div>
    
    <?php if ($success): ?><div class="alert alert-success"><i class="fas fa-check-circle"></i> <?php echo $success; ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> <?php echo $error; ?></div><?php endif; ?>
    
    <!-- Added: Suspect Statistics Cards -->
    <div class="stats-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1.5rem; margin-bottom: 2rem;">
        <div class="stat-card">
            <div class="stat-icon blue">
                <i class="fas fa-user-secret"></i>
            </div>
            <div class="stat-content">
                <h3><?php echo $suspect_stats['total_suspects']; ?></h3>
                <p>Total Suspects</p>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon danger">
                <i class="fas fa-exclamation-triangle"></i>
            </div>
            <div class="stat-content">
                <h3><?php echo $suspect_stats['at_large_count']; ?></h3>
                <p>At Large</p>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon warning">
                <i class="fas fa-handcuffs"></i>
            </div>
            <div class="stat-content">
                <h3><?php echo $suspect_stats['in_custody_count']; ?></h3>
                <p>In Custody</p>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon success">
                <i class="fas fa-check-circle"></i>
            </div>
            <div class="stat-content">
                <h3><?php echo $suspect_stats['cleared_count']; ?></h3>
                <p>Cleared</p>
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
                        <th>Alias</th>
                        <th>Age</th>
                        <th>Gender</th>
                        <th>Phone</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($s = mysqli_fetch_assoc($suspects_result)): ?>
                    <tr>
                        <td>#<?php echo $s['suspect_id']; ?></td>
                        <td><?php echo htmlspecialchars($s['name']); ?></td>
                        <td><?php echo $s['alias'] ? htmlspecialchars($s['alias']) : '-'; ?></td>
                        <td><?php echo $s['age']; ?></td>
                        <td><?php echo ucfirst($s['gender']); ?></td>
                        <td><?php echo htmlspecialchars($s['phone']); ?></td>
                        <td><span class="badge badge-<?php echo $s['status'] === 'at_large' ? 'danger' : ($s['status'] === 'in_custody' ? 'warning' : 'success'); ?>">
                            <?php echo ucfirst(str_replace('_', ' ', $s['status'])); ?>
                        </span></td>
                        <td>
                            <div class="action-buttons">
                                <button class="btn-icon btn-info" onclick='viewSuspect(<?php echo json_encode($s); ?>)' title="View"><i class="fas fa-eye"></i></button>
                                <button class="btn-icon btn-warning" onclick='editSuspect(<?php echo json_encode($s); ?>)' title="Edit"><i class="fas fa-edit"></i></button>
                                <?php if (has_role('admin')): ?>
                                <button class="btn-icon btn-danger" onclick="deleteSuspect(<?php echo $s['suspect_id']; ?>)" title="Delete"><i class="fas fa-trash"></i></button>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add Modal -->
<div id="addModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2><i class="fas fa-plus"></i> Add New Suspect</h2>
            <button class="modal-close" onclick="closeModal('addModal')">&times;</button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="add">
            <div class="form-grid">
                <div class="form-group"><label>Name *</label><input type="text" name="name" class="form-control" required></div>
                <div class="form-group"><label>Alias</label><input type="text" name="alias" class="form-control"></div>
                <div class="form-group"><label>Age</label><input type="number" name="age" class="form-control"></div>
                <div class="form-group"><label>Gender *</label>
                    <select name="gender" class="form-control" required>
                        <option value="male">Male</option>
                        <option value="female">Female</option>
                        <option value="other">Other</option>
                    </select>
                </div>
                <div class="form-group"><label>Phone</label><input type="tel" name="phone" class="form-control"></div>
                <div class="form-group"><label>Status *</label>
                    <select name="status" class="form-control" required>
                        <option value="at_large">At Large</option>
                        <option value="in_custody">In Custody</option>
                        <option value="cleared">Cleared</option>
                    </select>
                </div>
                <div class="form-group full-width"><label>Address</label><textarea name="address" class="form-control" rows="2"></textarea></div>
                <div class="form-group full-width"><label>Physical Description</label><textarea name="physical_description" class="form-control" rows="2"></textarea></div>
                <div class="form-group full-width"><label>Criminal History</label><textarea name="criminal_history" class="form-control" rows="2"></textarea></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('addModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Add Suspect</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Modal -->
<div id="editModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2><i class="fas fa-edit"></i> Edit Suspect</h2>
            <button class="modal-close" onclick="closeModal('editModal')">&times;</button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="suspect_id" id="edit_id">
            <div class="form-grid">
                <div class="form-group"><label>Name *</label><input type="text" name="name" id="edit_name" class="form-control" required></div>
                <div class="form-group"><label>Alias</label><input type="text" name="alias" id="edit_alias" class="form-control"></div>
                <div class="form-group"><label>Age</label><input type="number" name="age" id="edit_age" class="form-control"></div>
                <div class="form-group"><label>Gender *</label>
                    <select name="gender" id="edit_gender" class="form-control" required>
                        <option value="male">Male</option>
                        <option value="female">Female</option>
                        <option value="other">Other</option>
                    </select>
                </div>
                <div class="form-group"><label>Phone</label><input type="tel" name="phone" id="edit_phone" class="form-control"></div>
                <div class="form-group"><label>Status *</label>
                    <select name="status" id="edit_status" class="form-control" required>
                        <option value="at_large">At Large</option>
                        <option value="in_custody">In Custody</option>
                        <option value="cleared">Cleared</option>
                    </select>
                </div>
                <div class="form-group full-width"><label>Address</label><textarea name="address" id="edit_address" class="form-control" rows="2"></textarea></div>
                <div class="form-group full-width"><label>Physical Description</label><textarea name="physical_description" id="edit_physical" class="form-control" rows="2"></textarea></div>
                <div class="form-group full-width"><label>Criminal History</label><textarea name="criminal_history" id="edit_history" class="form-control" rows="2"></textarea></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('editModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Update Suspect</button>
            </div>
        </form>
    </div>
</div>

<!-- View Modal -->
<div id="viewModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2><i class="fas fa-eye"></i> Suspect Details</h2>
            <button class="modal-close" onclick="closeModal('viewModal')">&times;</button>
        </div>
        <div class="detail-view" id="suspectDetails"></div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" onclick="closeModal('viewModal')">Close</button>
        </div>
    </div>
</div>

<!-- Delete Modal -->
<div id="deleteModal" class="modal">
    <div class="modal-content modal-sm">
        <div class="modal-header">
            <h2><i class="fas fa-exclamation-triangle"></i> Confirm Delete</h2>
            <button class="modal-close" onclick="closeModal('deleteModal')">&times;</button>
        </div>
        <p>Are you sure you want to delete this suspect?</p>
        <form method="POST">
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="suspect_id" id="delete_id">
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('deleteModal')">Cancel</button>
                <button type="submit" class="btn btn-danger">Delete</button>
            </div>
        </form>
    </div>
</div>

<script>
function editSuspect(s) {
    document.getElementById('edit_id').value = s.suspect_id;
    document.getElementById('edit_name').value = s.name;
    document.getElementById('edit_alias').value = s.alias || '';
    document.getElementById('edit_age').value = s.age || '';
    document.getElementById('edit_gender').value = s.gender;
    document.getElementById('edit_phone').value = s.phone || '';
    document.getElementById('edit_status').value = s.status;
    document.getElementById('edit_address').value = s.address || '';
    document.getElementById('edit_physical').value = s.physical_description || '';
    document.getElementById('edit_history').value = s.criminal_history || '';
    openModal('editModal');
}

function viewSuspect(s) {
    const details = `
        <div class="detail-grid">
            <div class="detail-item"><strong>ID:</strong> #${s.suspect_id}</div>
            <div class="detail-item"><strong>Name:</strong> ${s.name}</div>
            <div class="detail-item"><strong>Alias:</strong> ${s.alias || 'N/A'}</div>
            <div class="detail-item"><strong>Age:</strong> ${s.age || 'N/A'}</div>
            <div class="detail-item"><strong>Gender:</strong> ${s.gender.toUpperCase()}</div>
            <div class="detail-item"><strong>Phone:</strong> ${s.phone || 'N/A'}</div>
            <div class="detail-item"><strong>Status:</strong> <span class="badge badge-${s.status === 'at_large' ? 'danger' : (s.status === 'in_custody' ? 'warning' : 'success')}">${s.status.replace('_', ' ').toUpperCase()}</span></div>
            <div class="detail-item full-width"><strong>Address:</strong><br>${s.address || 'N/A'}</div>
            <div class="detail-item full-width"><strong>Physical Description:</strong><br>${s.physical_description || 'N/A'}</div>
            <div class="detail-item full-width"><strong>Criminal History:</strong><br>${s.criminal_history || 'N/A'}</div>
        </div>
    `;
    document.getElementById('suspectDetails').innerHTML = details;
    openModal('viewModal');
}

function deleteSuspect(id) {
    document.getElementById('delete_id').value = id;
    openModal('deleteModal');
}
</script>

<?php require_once '../includes/footer.php'; ?>
