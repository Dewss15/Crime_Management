<?php
$page_title = "Case Details";
require_once '../includes/header.php';
require_role(['admin', 'officer']);

$success = $error = '';

// Handle form submissions for case details management
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    switch ($_POST['action']) {
        case 'add':
            // Assign POST values to variables (required for mysqli_stmt_bind_param)
            $crime_id = intval($_POST['crime_id']);
            $case_number = sanitize_input($_POST['case_number']);
            $court_name = sanitize_input($_POST['court_name']);
            $judge_name = sanitize_input($_POST['judge_name']);
            $prosecutor = sanitize_input($_POST['prosecutor']);
            $defense_attorney = sanitize_input($_POST['defense_attorney']);
            $hearing_date = sanitize_input($_POST['hearing_date']);
            $verdict = sanitize_input($_POST['verdict']);
            $sentence = sanitize_input($_POST['sentence']);
            $notes = sanitize_input($_POST['notes']);
            
            // Prepare SQL statement to insert new case
            $sql = "INSERT INTO case_details (crime_id, case_number, court_name, judge_name, prosecutor, defense_attorney, hearing_date, verdict, sentence, notes) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, "isssssssss", $crime_id, $case_number, $court_name, $judge_name, $prosecutor, $defense_attorney, $hearing_date, $verdict, $sentence, $notes);
            
            // Execute and log the action
            if (mysqli_stmt_execute($stmt)) {
                $case_id = mysqli_insert_id($conn);
                log_audit('CREATE', 'case_details', $case_id, "New case created: $case_number");
                $success = '✅ Case details added successfully!';
            } else {
                $error = '❌ Error adding case: ' . mysqli_error($conn);
            }
            mysqli_stmt_close($stmt);
            break;
            
        case 'edit':
            // Assign POST values to variables
            $crime_id = intval($_POST['crime_id']);
            $case_number = sanitize_input($_POST['case_number']);
            $court_name = sanitize_input($_POST['court_name']);
            $judge_name = sanitize_input($_POST['judge_name']);
            $prosecutor = sanitize_input($_POST['prosecutor']);
            $defense_attorney = sanitize_input($_POST['defense_attorney']);
            $hearing_date = sanitize_input($_POST['hearing_date']);
            $verdict = sanitize_input($_POST['verdict']);
            $sentence = sanitize_input($_POST['sentence']);
            $notes = sanitize_input($_POST['notes']);
            $case_id = intval($_POST['case_id']);
            
            // Prepare SQL statement to update case
            $sql = "UPDATE case_details SET crime_id=?, case_number=?, court_name=?, judge_name=?, prosecutor=?, 
                    defense_attorney=?, hearing_date=?, verdict=?, sentence=?, notes=? WHERE case_id=?";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, "isssssssssi", $crime_id, $case_number, $court_name, $judge_name, $prosecutor, $defense_attorney, $hearing_date, $verdict, $sentence, $notes, $case_id);
            
            // Execute and log the action
            if (mysqli_stmt_execute($stmt)) {
                log_audit('UPDATE', 'case_details', $case_id, "Case updated: $case_number");
                $success = '✅ Case details updated successfully!';
            } else {
                $error = '❌ Error updating case: ' . mysqli_error($conn);
            }
            mysqli_stmt_close($stmt);
            break;
            
        case 'delete':
            // Assign POST value to variable
            $case_id = intval($_POST['case_id']);
            
            // Prepare SQL statement to delete case
            $sql = "DELETE FROM case_details WHERE case_id = ?";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, "i", $case_id);
            
            // Execute and log the action
            if (mysqli_stmt_execute($stmt)) {
                log_audit('DELETE', 'case_details', $case_id, "Case deleted");
                $success = '✅ Case deleted successfully!';
            } else {
                $error = '❌ Error deleting case: ' . mysqli_error($conn);
            }
            mysqli_stmt_close($stmt);
            break;
    }
}

// Fetch all cases - newest entries appear at bottom (chronological order)
// Unchanged: existing JOIN query already correct with ORDER BY ASC
$cases_query = "SELECT cd.*, c.crime_type, c.location, c.date_occurred 
                FROM case_details cd 
                JOIN crime c ON cd.crime_id = c.crime_id 
                ORDER BY cd.case_id ASC";
$cases_result = mysqli_query($conn, $cases_query);

// Fetch crimes without cases for dropdown
// Unchanged: existing ORDER BY already correct
$crimes_query = "SELECT crime_id, crime_type, location FROM crime WHERE crime_id NOT IN (SELECT crime_id FROM case_details) ORDER BY crime_id ASC";
$crimes_result = mysqli_query($conn, $crimes_query);

// Added aggregate query: Case statistics with GROUP BY and HAVING
$case_stats_query = "SELECT 
                     COUNT(*) as total_cases,
                     SUM(CASE WHEN verdict = 'guilty' THEN 1 ELSE 0 END) as guilty_count,
                     SUM(CASE WHEN verdict = 'not_guilty' THEN 1 ELSE 0 END) as not_guilty_count,
                     SUM(CASE WHEN verdict = 'pending' THEN 1 ELSE 0 END) as pending_count,
                     SUM(CASE WHEN verdict = 'dismissed' THEN 1 ELSE 0 END) as dismissed_count
                     FROM case_details";
$case_stats_result = mysqli_query($conn, $case_stats_query);
// Fixed: validate query result before fetch
$case_stats = ($case_stats_result && mysqli_num_rows($case_stats_result) > 0) ? mysqli_fetch_assoc($case_stats_result) : ['total_cases' => 0, 'guilty_count' => 0, 'not_guilty_count' => 0, 'pending_count' => 0, 'dismissed_count' => 0];

// Added aggregate query: Cases by verdict with GROUP BY and HAVING
$cases_by_verdict_query = "SELECT verdict, COUNT(*) as count 
                           FROM case_details 
                           GROUP BY verdict 
                           HAVING COUNT(*) > 0 
                           ORDER BY count DESC";
$cases_by_verdict_result = mysqli_query($conn, $cases_by_verdict_query);
?>

<div class="page-container">
    <div class="page-header">
        <div>
            <h1><i class="fas fa-gavel"></i> Case Details Management</h1>
            <p>Manage court cases and legal proceedings</p>
        </div>
        <div class="page-actions">
            <button class="btn btn-primary" onclick="openModal('addModal')">
                <i class="fas fa-plus"></i> Add Case
            </button>
        </div>
    </div>
    
    <?php if ($success): ?><div class="alert alert-success"><i class="fas fa-check-circle"></i> <?php echo $success; ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> <?php echo $error; ?></div><?php endif; ?>
    
    <!-- Added: Case Statistics Cards -->
    <div class="stats-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1.5rem; margin-bottom: 2rem;">
        <div class="stat-card">
            <div class="stat-icon blue">
                <i class="fas fa-gavel"></i>
            </div>
            <div class="stat-content">
                <h3><?php echo $case_stats['total_cases']; ?></h3>
                <p>Total Cases</p>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon danger">
                <i class="fas fa-times-circle"></i>
            </div>
            <div class="stat-content">
                <h3><?php echo $case_stats['guilty_count']; ?></h3>
                <p>Guilty</p>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon success">
                <i class="fas fa-check-circle"></i>
            </div>
            <div class="stat-content">
                <h3><?php echo $case_stats['not_guilty_count']; ?></h3>
                <p>Not Guilty</p>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon warning">
                <i class="fas fa-clock"></i>
            </div>
            <div class="stat-content">
                <h3><?php echo $case_stats['pending_count']; ?></h3>
                <p>Pending</p>
            </div>
        </div>
    </div>
    
    <div class="table-card">
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Case #</th>
                        <th>Crime Type</th>
                        <th>Court</th>
                        <th>Judge</th>
                        <th>Hearing Date</th>
                        <th>Verdict</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($c = mysqli_fetch_assoc($cases_result)): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($c['case_number']); ?></td>
                        <td><?php echo htmlspecialchars($c['crime_type']); ?></td>
                        <td><?php echo htmlspecialchars($c['court_name']); ?></td>
                        <td><?php echo htmlspecialchars($c['judge_name']); ?></td>
                        <td><?php echo $c['hearing_date'] ? date('M d, Y', strtotime($c['hearing_date'])) : 'Not Set'; ?></td>
                        <td><span class="badge badge-<?php echo $c['verdict'] === 'guilty' ? 'danger' : ($c['verdict'] === 'not_guilty' ? 'success' : 'warning'); ?>">
                            <?php echo ucfirst(str_replace('_', ' ', $c['verdict'])); ?>
                        </span></td>
                        <td>
                            <div class="action-buttons">
                                <button class="btn-icon btn-info" onclick='viewCase(<?php echo json_encode($c); ?>)' title="View"><i class="fas fa-eye"></i></button>
                                <button class="btn-icon btn-warning" onclick='editCase(<?php echo json_encode($c); ?>)' title="Edit"><i class="fas fa-edit"></i></button>
                                <?php if (has_role('admin')): ?>
                                <button class="btn-icon btn-danger" onclick="deleteCase(<?php echo $c['case_id']; ?>)" title="Delete"><i class="fas fa-trash"></i></button>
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
    <div class="modal-content modal-lg">
        <div class="modal-header">
            <h2><i class="fas fa-plus"></i> Add New Case</h2>
            <button class="modal-close" onclick="closeModal('addModal')">&times;</button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="add">
            <div class="form-grid">
                <div class="form-group"><label>Crime *</label>
                    <select name="crime_id" class="form-control" required>
                        <option value="">Select Crime</option>
                        <?php mysqli_data_seek($crimes_result, 0); while ($crime = mysqli_fetch_assoc($crimes_result)): ?>
                        <option value="<?php echo $crime['crime_id']; ?>">
                            #<?php echo $crime['crime_id']; ?> - <?php echo htmlspecialchars($crime['crime_type']); ?> (<?php echo htmlspecialchars($crime['location']); ?>)
                        </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="form-group"><label>Case Number *</label><input type="text" name="case_number" class="form-control" required></div>
                <div class="form-group"><label>Court Name</label><input type="text" name="court_name" class="form-control"></div>
                <div class="form-group"><label>Judge Name</label><input type="text" name="judge_name" class="form-control"></div>
                <div class="form-group"><label>Prosecutor</label><input type="text" name="prosecutor" class="form-control"></div>
                <div class="form-group"><label>Defense Attorney</label><input type="text" name="defense_attorney" class="form-control"></div>
                <div class="form-group"><label>Hearing Date</label><input type="date" name="hearing_date" class="form-control"></div>
                <div class="form-group"><label>Verdict</label>
                    <select name="verdict" class="form-control">
                        <option value="pending" selected>Pending</option>
                        <option value="guilty">Guilty</option>
                        <option value="not_guilty">Not Guilty</option>
                        <option value="dismissed">Dismissed</option>
                    </select>
                </div>
                <div class="form-group full-width"><label>Sentence</label><textarea name="sentence" class="form-control" rows="2"></textarea></div>
                <div class="form-group full-width"><label>Notes</label><textarea name="notes" class="form-control" rows="3"></textarea></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('addModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Add Case</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Modal -->
<div id="editModal" class="modal">
    <div class="modal-content modal-lg">
        <div class="modal-header">
            <h2><i class="fas fa-edit"></i> Edit Case</h2>
            <button class="modal-close" onclick="closeModal('editModal')">&times;</button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="case_id" id="edit_id">
            <input type="hidden" name="crime_id" id="edit_crime_id">
            <div class="form-grid">
                <div class="form-group"><label>Case Number *</label><input type="text" name="case_number" id="edit_case_number" class="form-control" required></div>
                <div class="form-group"><label>Court Name</label><input type="text" name="court_name" id="edit_court_name" class="form-control"></div>
                <div class="form-group"><label>Judge Name</label><input type="text" name="judge_name" id="edit_judge_name" class="form-control"></div>
                <div class="form-group"><label>Prosecutor</label><input type="text" name="prosecutor" id="edit_prosecutor" class="form-control"></div>
                <div class="form-group"><label>Defense Attorney</label><input type="text" name="defense_attorney" id="edit_defense" class="form-control"></div>
                <div class="form-group"><label>Hearing Date</label><input type="date" name="hearing_date" id="edit_hearing_date" class="form-control"></div>
                <div class="form-group"><label>Verdict</label>
                    <select name="verdict" id="edit_verdict" class="form-control">
                        <option value="pending">Pending</option>
                        <option value="guilty">Guilty</option>
                        <option value="not_guilty">Not Guilty</option>
                        <option value="dismissed">Dismissed</option>
                    </select>
                </div>
                <div class="form-group full-width"><label>Sentence</label><textarea name="sentence" id="edit_sentence" class="form-control" rows="2"></textarea></div>
                <div class="form-group full-width"><label>Notes</label><textarea name="notes" id="edit_notes" class="form-control" rows="3"></textarea></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('editModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Update Case</button>
            </div>
        </form>
    </div>
</div>

<!-- View Modal -->
<div id="viewModal" class="modal">
    <div class="modal-content modal-lg">
        <div class="modal-header">
            <h2><i class="fas fa-eye"></i> Case Details</h2>
            <button class="modal-close" onclick="closeModal('viewModal')">&times;</button>
        </div>
        <div class="detail-view" id="caseDetails"></div>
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
        <p>Are you sure you want to delete this case?</p>
        <form method="POST">
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="case_id" id="delete_id">
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('deleteModal')">Cancel</button>
                <button type="submit" class="btn btn-danger">Delete</button>
            </div>
        </form>
    </div>
</div>

<script>
function editCase(c) {
    document.getElementById('edit_id').value = c.case_id;
    document.getElementById('edit_crime_id').value = c.crime_id;
    document.getElementById('edit_case_number').value = c.case_number;
    document.getElementById('edit_court_name').value = c.court_name || '';
    document.getElementById('edit_judge_name').value = c.judge_name || '';
    document.getElementById('edit_prosecutor').value = c.prosecutor || '';
    document.getElementById('edit_defense').value = c.defense_attorney || '';
    document.getElementById('edit_hearing_date').value = c.hearing_date || '';
    document.getElementById('edit_verdict').value = c.verdict;
    document.getElementById('edit_sentence').value = c.sentence || '';
    document.getElementById('edit_notes').value = c.notes || '';
    openModal('editModal');
}

function viewCase(c) {
    const details = `
        <div class="detail-grid">
            <div class="detail-item"><strong>Case Number:</strong> ${c.case_number}</div>
            <div class="detail-item"><strong>Crime Type:</strong> ${c.crime_type}</div>
            <div class="detail-item"><strong>Location:</strong> ${c.location}</div>
            <div class="detail-item"><strong>Date Occurred:</strong> ${new Date(c.date_occurred).toLocaleDateString()}</div>
            <div class="detail-item"><strong>Court:</strong> ${c.court_name || 'N/A'}</div>
            <div class="detail-item"><strong>Judge:</strong> ${c.judge_name || 'N/A'}</div>
            <div class="detail-item"><strong>Prosecutor:</strong> ${c.prosecutor || 'N/A'}</div>
            <div class="detail-item"><strong>Defense Attorney:</strong> ${c.defense_attorney || 'N/A'}</div>
            <div class="detail-item"><strong>Hearing Date:</strong> ${c.hearing_date ? new Date(c.hearing_date).toLocaleDateString() : 'Not Set'}</div>
            <div class="detail-item"><strong>Verdict:</strong> <span class="badge badge-${c.verdict === 'guilty' ? 'danger' : (c.verdict === 'not_guilty' ? 'success' : 'warning')}">${c.verdict.replace('_', ' ').toUpperCase()}</span></div>
            <div class="detail-item full-width"><strong>Sentence:</strong><br>${c.sentence || 'N/A'}</div>
            <div class="detail-item full-width"><strong>Notes:</strong><br>${c.notes || 'N/A'}</div>
        </div>
    `;
    document.getElementById('caseDetails').innerHTML = details;
    openModal('viewModal');
}

function deleteCase(id) {
    document.getElementById('delete_id').value = id;
    openModal('deleteModal');
}
</script>

<?php require_once '../includes/footer.php'; ?>
