<?php
$page_title = "Victim Management";
require_once '../includes/header.php';
require_role(['admin', 'officer']);

$success = $error = '';

// Handle form submissions for victim management
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    switch ($_POST['action']) {
        case 'add':
            // Assign POST values to variables (required for mysqli_stmt_bind_param)
            $name = sanitize_input($_POST['name']);
            $age = intval($_POST['age']);
            $gender = sanitize_input($_POST['gender']);
            $address = sanitize_input($_POST['address']);
            $phone = sanitize_input($_POST['phone']);
            $email = sanitize_input($_POST['email']);
            $injury_desc = sanitize_input($_POST['injury_description']);
            $status = sanitize_input($_POST['status']);
            
            // Prepare SQL statement to insert new victim
            $sql = "INSERT INTO victim (name, age, gender, address, phone, email, injury_description, status) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, "sissssss", $name, $age, $gender, $address, $phone, $email, $injury_desc, $status);
            
            // Execute and log the action
            if (mysqli_stmt_execute($stmt)) {
                $victim_id = mysqli_insert_id($conn);
                log_audit('CREATE', 'victim', $victim_id, "New victim added: $name");
                $success = '✅ Victim added successfully!';
            } else {
                $error = '❌ Error adding victim: ' . mysqli_error($conn);
            }
            mysqli_stmt_close($stmt);
            break;
            
        case 'edit':
            // Assign POST values to variables
            $name = sanitize_input($_POST['name']);
            $age = intval($_POST['age']);
            $gender = sanitize_input($_POST['gender']);
            $address = sanitize_input($_POST['address']);
            $phone = sanitize_input($_POST['phone']);
            $email = sanitize_input($_POST['email']);
            $injury_desc = sanitize_input($_POST['injury_description']);
            $status = sanitize_input($_POST['status']);
            $victim_id = intval($_POST['victim_id']);
            
            // Prepare SQL statement to update victim
            $sql = "UPDATE victim SET name=?, age=?, gender=?, address=?, phone=?, email=?, 
                    injury_description=?, status=? WHERE victim_id=?";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, "sissssssi", $name, $age, $gender, $address, $phone, $email, $injury_desc, $status, $victim_id);
            
            // Execute and log the action
            if (mysqli_stmt_execute($stmt)) {
                log_audit('UPDATE', 'victim', $victim_id, "Victim updated: $name");
                $success = '✅ Victim updated successfully!';
            } else {
                $error = '❌ Error updating victim: ' . mysqli_error($conn);
            }
            mysqli_stmt_close($stmt);
            break;
            
        case 'delete':
            // Assign POST value to variable
            $victim_id = intval($_POST['victim_id']);
            
            // Prepare SQL statement to delete victim
            $sql = "DELETE FROM victim WHERE victim_id = ?";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, "i", $victim_id);
            
            // Execute and log the action
            if (mysqli_stmt_execute($stmt)) {
                log_audit('DELETE', 'victim', $victim_id, "Victim deleted");
                $success = '✅ Victim deleted successfully!';
            } else {
                $error = '❌ Error deleting victim: ' . mysqli_error($conn);
            }
            mysqli_stmt_close($stmt);
            break;
    }
}

// Fetch all victims - newest entries appear at bottom (chronological order)
// Unchanged: existing ORDER BY already correct
$victims_result = mysqli_query($conn, "SELECT * FROM victim ORDER BY victim_id ASC");

// Added aggregate query: Victim statistics with GROUP BY and HAVING
$victim_stats_query = "SELECT 
                       COUNT(*) as total_victims,
                       SUM(CASE WHEN status = 'recovered' THEN 1 ELSE 0 END) as recovered_count,
                       SUM(CASE WHEN status = 'hospitalized' THEN 1 ELSE 0 END) as hospitalized_count,
                       SUM(CASE WHEN status = 'deceased' THEN 1 ELSE 0 END) as deceased_count
                       FROM victim";
$victim_stats_result = mysqli_query($conn, $victim_stats_query);
// Fixed: validate query result before fetch
$victim_stats = ($victim_stats_result && mysqli_num_rows($victim_stats_result) > 0) ? mysqli_fetch_assoc($victim_stats_result) : ['total_victims' => 0, 'recovered_count' => 0, 'hospitalized_count' => 0, 'deceased_count' => 0];

// Added aggregate query: Victims by gender with GROUP BY and HAVING
$victims_by_gender_query = "SELECT gender, COUNT(*) as count 
                            FROM victim 
                            GROUP BY gender 
                            HAVING COUNT(*) > 0 
                            ORDER BY count DESC";
$victims_by_gender_result = mysqli_query($conn, $victims_by_gender_query);
?>

<div class="page-container">
    <div class="page-header">
        <div>
            <h1><i class="fas fa-user-injured"></i> Victim Management</h1>
            <p>Manage victim records and information</p>
        </div>
        <div class="page-actions">
            <button class="btn btn-primary" onclick="openModal('addModal')">
                <i class="fas fa-plus"></i> Add Victim
            </button>
        </div>
    </div>
    
    <?php if ($success): ?><div class="alert alert-success"><i class="fas fa-check-circle"></i> <?php echo $success; ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> <?php echo $error; ?></div><?php endif; ?>
    
    <!-- Added: Victim Statistics Cards -->
    <div class="stats-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1.5rem; margin-bottom: 2rem;">
        <div class="stat-card">
            <div class="stat-icon blue">
                <i class="fas fa-user-injured"></i>
            </div>
            <div class="stat-content">
                <h3><?php echo $victim_stats['total_victims']; ?></h3>
                <p>Total Victims</p>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon success">
                <i class="fas fa-heart"></i>
            </div>
            <div class="stat-content">
                <h3><?php echo $victim_stats['recovered_count']; ?></h3>
                <p>Recovered</p>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon warning">
                <i class="fas fa-hospital"></i>
            </div>
            <div class="stat-content">
                <h3><?php echo $victim_stats['hospitalized_count']; ?></h3>
                <p>Hospitalized</p>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon danger">
                <i class="fas fa-cross"></i>
            </div>
            <div class="stat-content">
                <h3><?php echo $victim_stats['deceased_count']; ?></h3>
                <p>Deceased</p>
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
                        <th>Age</th>
                        <th>Gender</th>
                        <th>Contact</th>
                        <th>Injury</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($v = mysqli_fetch_assoc($victims_result)): ?>
                    <tr>
                        <td>#<?php echo $v['victim_id']; ?></td>
                        <td><?php echo htmlspecialchars($v['name']); ?></td>
                        <td><?php echo $v['age']; ?></td>
                        <td><?php echo ucfirst($v['gender']); ?></td>
                        <td>
                            <?php echo htmlspecialchars($v['phone']); ?><br>
                            <small><?php echo htmlspecialchars($v['email']); ?></small>
                        </td>
                        <td><?php echo substr(htmlspecialchars($v['injury_description']), 0, 50) . '...'; ?></td>
                        <td><span class="badge badge-<?php echo $v['status'] === 'hospitalized' ? 'danger' : ($v['status'] === 'recovered' ? 'success' : 'secondary'); ?>">
                            <?php echo ucfirst($v['status']); ?>
                        </span></td>
                        <td>
                            <div class="action-buttons">
                                <button class="btn-icon btn-info" onclick='viewVictim(<?php echo json_encode($v); ?>)' title="View"><i class="fas fa-eye"></i></button>
                                <button class="btn-icon btn-warning" onclick='editVictim(<?php echo json_encode($v); ?>)' title="Edit"><i class="fas fa-edit"></i></button>
                                <?php if (has_role('admin')): ?>
                                <button class="btn-icon btn-danger" onclick="deleteVictim(<?php echo $v['victim_id']; ?>)" title="Delete"><i class="fas fa-trash"></i></button>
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
            <h2><i class="fas fa-plus"></i> Add New Victim</h2>
            <button class="modal-close" onclick="closeModal('addModal')">&times;</button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="add">
            <div class="form-grid">
                <div class="form-group"><label>Name *</label><input type="text" name="name" class="form-control" required></div>
                <div class="form-group"><label>Age</label><input type="number" name="age" class="form-control"></div>
                <div class="form-group"><label>Gender *</label>
                    <select name="gender" class="form-control" required>
                        <option value="male">Male</option>
                        <option value="female">Female</option>
                        <option value="other">Other</option>
                    </select>
                </div>
                <div class="form-group"><label>Phone</label><input type="tel" name="phone" class="form-control"></div>
                <div class="form-group"><label>Email</label><input type="email" name="email" class="form-control"></div>
                <div class="form-group"><label>Status *</label>
                    <select name="status" class="form-control" required>
                        <option value="recovered" selected>Recovered</option>
                        <option value="hospitalized">Hospitalized</option>
                        <option value="deceased">Deceased</option>
                    </select>
                </div>
                <div class="form-group full-width"><label>Address</label><textarea name="address" class="form-control" rows="2"></textarea></div>
                <div class="form-group full-width"><label>Injury Description</label><textarea name="injury_description" class="form-control" rows="3"></textarea></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('addModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Add Victim</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Modal -->
<div id="editModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2><i class="fas fa-edit"></i> Edit Victim</h2>
            <button class="modal-close" onclick="closeModal('editModal')">&times;</button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="victim_id" id="edit_id">
            <div class="form-grid">
                <div class="form-group"><label>Name *</label><input type="text" name="name" id="edit_name" class="form-control" required></div>
                <div class="form-group"><label>Age</label><input type="number" name="age" id="edit_age" class="form-control"></div>
                <div class="form-group"><label>Gender *</label>
                    <select name="gender" id="edit_gender" class="form-control" required>
                        <option value="male">Male</option>
                        <option value="female">Female</option>
                        <option value="other">Other</option>
                    </select>
                </div>
                <div class="form-group"><label>Phone</label><input type="tel" name="phone" id="edit_phone" class="form-control"></div>
                <div class="form-group"><label>Email</label><input type="email" name="email" id="edit_email" class="form-control"></div>
                <div class="form-group"><label>Status *</label>
                    <select name="status" id="edit_status" class="form-control" required>
                        <option value="recovered">Recovered</option>
                        <option value="hospitalized">Hospitalized</option>
                        <option value="deceased">Deceased</option>
                    </select>
                </div>
                <div class="form-group full-width"><label>Address</label><textarea name="address" id="edit_address" class="form-control" rows="2"></textarea></div>
                <div class="form-group full-width"><label>Injury Description</label><textarea name="injury_description" id="edit_injury" class="form-control" rows="3"></textarea></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('editModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Update Victim</button>
            </div>
        </form>
    </div>
</div>

<!-- View Modal -->
<div id="viewModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2><i class="fas fa-eye"></i> Victim Details</h2>
            <button class="modal-close" onclick="closeModal('viewModal')">&times;</button>
        </div>
        <div class="detail-view" id="victimDetails"></div>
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
        <p>Are you sure you want to delete this victim record?</p>
        <form method="POST">
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="victim_id" id="delete_id">
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('deleteModal')">Cancel</button>
                <button type="submit" class="btn btn-danger">Delete</button>
            </div>
        </form>
    </div>
</div>

<script>
function editVictim(v) {
    document.getElementById('edit_id').value = v.victim_id;
    document.getElementById('edit_name').value = v.name;
    document.getElementById('edit_age').value = v.age || '';
    document.getElementById('edit_gender').value = v.gender;
    document.getElementById('edit_phone').value = v.phone || '';
    document.getElementById('edit_email').value = v.email || '';
    document.getElementById('edit_status').value = v.status;
    document.getElementById('edit_address').value = v.address || '';
    document.getElementById('edit_injury').value = v.injury_description || '';
    openModal('editModal');
}

function viewVictim(v) {
    const details = `
        <div class="detail-grid">
            <div class="detail-item"><strong>ID:</strong> #${v.victim_id}</div>
            <div class="detail-item"><strong>Name:</strong> ${v.name}</div>
            <div class="detail-item"><strong>Age:</strong> ${v.age || 'N/A'}</div>
            <div class="detail-item"><strong>Gender:</strong> ${v.gender.toUpperCase()}</div>
            <div class="detail-item"><strong>Phone:</strong> ${v.phone || 'N/A'}</div>
            <div class="detail-item"><strong>Email:</strong> ${v.email || 'N/A'}</div>
            <div class="detail-item"><strong>Status:</strong> <span class="badge badge-${v.status === 'hospitalized' ? 'danger' : (v.status === 'recovered' ? 'success' : 'secondary')}">${v.status.toUpperCase()}</span></div>
            <div class="detail-item full-width"><strong>Address:</strong><br>${v.address || 'N/A'}</div>
            <div class="detail-item full-width"><strong>Injury Description:</strong><br>${v.injury_description || 'N/A'}</div>
        </div>
    `;
    document.getElementById('victimDetails').innerHTML = details;
    openModal('viewModal');
}

function deleteVictim(id) {
    document.getElementById('delete_id').value = id;
    openModal('deleteModal');
}
</script>

<?php require_once '../includes/footer.php'; ?>
