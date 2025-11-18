<?php
$page_title = "Feedback";
require_once '../includes/header.php';

$success = $error = '';

// Handle feedback submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'submit') {
        $name = sanitize_input($_POST['name']);
        $email = sanitize_input($_POST['email']);
        $phone = sanitize_input($_POST['phone']);
        $subject = sanitize_input($_POST['subject']);
        $message = sanitize_input($_POST['message']);
        
        $sql = "INSERT INTO feedback (name, email, phone, subject, message) VALUES (?, ?, ?, ?, ?)";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "sssss", $name, $email, $phone, $subject, $message);
        
        if (mysqli_stmt_execute($stmt)) {
            log_audit('CREATE', 'feedback', mysqli_insert_id($conn), "New feedback submitted");
            $success = 'Thank you for your feedback! We will review it shortly.';
        } else {
            $error = 'Error submitting feedback. Please try again.';
        }
        mysqli_stmt_close($stmt);
    } elseif ($_POST['action'] === 'update_status' && has_role(['admin', 'officer'])) {
        $feedback_id = intval($_POST['feedback_id']);
        $status = sanitize_input($_POST['status']);
        
        $sql = "UPDATE feedback SET status = ? WHERE feedback_id = ?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "si", $status, $feedback_id);
        
        if (mysqli_stmt_execute($stmt)) {
            log_audit('UPDATE', 'feedback', $feedback_id, "Feedback status updated to $status");
            $success = 'Feedback status updated successfully!';
        } else {
            $error = 'Error updating feedback status.';
        }
        mysqli_stmt_close($stmt);
    } elseif ($_POST['action'] === 'delete' && has_role('admin')) {
        $feedback_id = intval($_POST['feedback_id']);
        
        $sql = "DELETE FROM feedback WHERE feedback_id = ?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "i", $feedback_id);
        
        if (mysqli_stmt_execute($stmt)) {
            log_audit('DELETE', 'feedback', $feedback_id, "Feedback deleted");
            $success = 'Feedback deleted successfully!';
        } else {
            $error = 'Error deleting feedback.';
        }
        mysqli_stmt_close($stmt);
    }
}

// Fetch feedback (admin/officer can see all, public users see form only)
if (has_role(['admin', 'officer'])) {
    // Added ORDER BY to show newest feedback first
    $feedback_result = mysqli_query($conn, "SELECT * FROM feedback ORDER BY created_at DESC");
    
    // Added aggregate query: Feedback statistics with GROUP BY and HAVING
    $feedback_stats_query = "SELECT 
                             COUNT(*) as total_feedback,
                             SUM(CASE WHEN status = 'new' THEN 1 ELSE 0 END) as new_count,
                             SUM(CASE WHEN status = 'reviewed' THEN 1 ELSE 0 END) as reviewed_count,
                             SUM(CASE WHEN status = 'resolved' THEN 1 ELSE 0 END) as resolved_count
                             FROM feedback";
    $feedback_stats_result = mysqli_query($conn, $feedback_stats_query);
    // Fixed: validate query result before fetch
    $feedback_stats = ($feedback_stats_result && mysqli_num_rows($feedback_stats_result) > 0) ? mysqli_fetch_assoc($feedback_stats_result) : ['total_feedback' => 0, 'new_count' => 0, 'reviewed_count' => 0, 'resolved_count' => 0];
    
    // Added aggregate query: Feedback by status with GROUP BY and HAVING
    $feedback_by_status_query = "SELECT status, COUNT(*) as count 
                                 FROM feedback 
                                 GROUP BY status 
                                 HAVING COUNT(*) > 0 
                                 ORDER BY count DESC";
    $feedback_by_status_result = mysqli_query($conn, $feedback_by_status_query);
}
?>

<div class="page-container">
    <div class="page-header">
        <div>
            <h1><i class="fas fa-comment"></i> Feedback</h1>
            <p><?php echo has_role(['admin', 'officer']) ? 'Manage user feedback and suggestions' : 'Share your feedback with us'; ?></p>
        </div>
    </div>
    
    <?php if ($success): ?><div class="alert alert-success"><i class="fas fa-check-circle"></i> <?php echo $success; ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-error"><i class="fas fa-exclamation-circle"></i> <?php echo $error; ?></div><?php endif; ?>
    
    <!-- Added: Feedback Statistics Cards (Admin/Officer Only) -->
    <?php if (has_role(['admin', 'officer'])): ?>
    <div class="stats-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1.5rem; margin-bottom: 2rem;">
        <div class="stat-card">
            <div class="stat-icon blue">
                <i class="fas fa-comments"></i>
            </div>
            <div class="stat-content">
                <h3><?php echo $feedback_stats['total_feedback']; ?></h3>
                <p>Total Feedback</p>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon info">
                <i class="fas fa-bell"></i>
            </div>
            <div class="stat-content">
                <h3><?php echo $feedback_stats['new_count']; ?></h3>
                <p>New Feedback</p>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon warning">
                <i class="fas fa-eye"></i>
            </div>
            <div class="stat-content">
                <h3><?php echo $feedback_stats['reviewed_count']; ?></h3>
                <p>Reviewed</p>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon success">
                <i class="fas fa-check-circle"></i>
            </div>
            <div class="stat-content">
                <h3><?php echo $feedback_stats['resolved_count']; ?></h3>
                <p>Resolved</p>
            </div>
        </div>
    </div>
    <?php endif; ?>
    
    <!-- Feedback Form -->
    <div class="card">
        <div class="card-header">
            <h3><i class="fas fa-paper-plane"></i> Submit Feedback</h3>
        </div>
        <div class="card-body">
            <form method="POST">
                <input type="hidden" name="action" value="submit">
                <div class="form-grid">
                    <div class="form-group">
                        <label>Name *</label>
                        <input type="text" name="name" class="form-control" required 
                               value="<?php echo is_logged_in() ? htmlspecialchars($current_user['full_name']) : ''; ?>">
                    </div>
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" name="email" class="form-control">
                    </div>
                    <div class="form-group">
                        <label>Phone</label>
                        <input type="tel" name="phone" class="form-control">
                    </div>
                    <div class="form-group">
                        <label>Subject *</label>
                        <input type="text" name="subject" class="form-control" required>
                    </div>
                    <div class="form-group full-width">
                        <label>Message *</label>
                        <textarea name="message" class="form-control" rows="5" required 
                                  placeholder="Share your thoughts, suggestions, or report an issue..."></textarea>
                    </div>
                </div>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-paper-plane"></i> Submit Feedback
                </button>
            </form>
        </div>
    </div>
    
    <!-- Feedback List (Admin/Officer Only) -->
    <?php if (has_role(['admin', 'officer'])): ?>
    <div class="table-card" style="margin-top: 2rem;">
        <div class="card-header">
            <h3><i class="fas fa-list"></i> All Feedback</h3>
        </div>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Contact</th>
                        <th>Subject</th>
                        <th>Date</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($f = mysqli_fetch_assoc($feedback_result)): ?>
                    <tr>
                        <td>#<?php echo $f['feedback_id']; ?></td>
                        <td><?php echo htmlspecialchars($f['name']); ?></td>
                        <td>
                            <?php if ($f['email']): ?>
                                <i class="fas fa-envelope"></i> <?php echo htmlspecialchars($f['email']); ?><br>
                            <?php endif; ?>
                            <?php if ($f['phone']): ?>
                                <i class="fas fa-phone"></i> <?php echo htmlspecialchars($f['phone']); ?>
                            <?php endif; ?>
                        </td>
                        <td><?php echo htmlspecialchars($f['subject']); ?></td>
                        <td><?php echo date('M d, Y', strtotime($f['created_at'])); ?></td>
                        <td>
                            <span class="badge badge-<?php echo $f['status'] === 'new' ? 'info' : ($f['status'] === 'reviewed' ? 'warning' : 'success'); ?>">
                                <?php echo ucfirst($f['status']); ?>
                            </span>
                        </td>
                        <td>
                            <div class="action-buttons">
                                <button class="btn-icon btn-info" onclick='viewFeedback(<?php echo json_encode($f); ?>)' title="View">
                                    <i class="fas fa-eye"></i>
                                </button>
                                <button class="btn-icon btn-warning" onclick='updateStatus(<?php echo $f['feedback_id']; ?>, "<?php echo $f['status']; ?>")' title="Update Status">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <?php if (has_role('admin')): ?>
                                <button class="btn-icon btn-danger" onclick="deleteFeedback(<?php echo $f['feedback_id']; ?>)" title="Delete">
                                    <i class="fas fa-trash"></i>
                                </button>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php endif; ?>
</div>

<!-- View Feedback Modal -->
<div id="viewModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2><i class="fas fa-eye"></i> Feedback Details</h2>
            <button class="modal-close" onclick="closeModal('viewModal')">&times;</button>
        </div>
        <div class="detail-view" id="feedbackDetails"></div>
        <div class="modal-footer">
            <button type="button" class="btn btn-secondary" onclick="closeModal('viewModal')">Close</button>
        </div>
    </div>
</div>

<!-- Update Status Modal -->
<div id="statusModal" class="modal">
    <div class="modal-content modal-sm">
        <div class="modal-header">
            <h2><i class="fas fa-edit"></i> Update Status</h2>
            <button class="modal-close" onclick="closeModal('statusModal')">&times;</button>
        </div>
        <form method="POST">
            <input type="hidden" name="action" value="update_status">
            <input type="hidden" name="feedback_id" id="status_feedback_id">
            <div class="form-group">
                <label>Status</label>
                <select name="status" id="status_select" class="form-control" required>
                    <option value="new">New</option>
                    <option value="reviewed">Reviewed</option>
                    <option value="resolved">Resolved</option>
                </select>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('statusModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">Update</button>
            </div>
        </form>
    </div>
</div>

<!-- Delete Modal -->
<div id="deleteModal" class="modal">
    <div class="modal-content modal-sm">
        <div class="modal-header">
            <h2><i class="fas fa-exclamation-triangle"></i> Confirm Delete</h2>
            <button class="modal-close" onclick="closeModal('deleteModal')">&times;</button>
        </div>
        <p>Are you sure you want to delete this feedback?</p>
        <form method="POST">
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="feedback_id" id="delete_id">
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('deleteModal')">Cancel</button>
                <button type="submit" class="btn btn-danger">Delete</button>
            </div>
        </form>
    </div>
</div>

<script>
function viewFeedback(f) {
    const details = `
        <div class="detail-grid">
            <div class="detail-item"><strong>ID:</strong> #${f.feedback_id}</div>
            <div class="detail-item"><strong>Name:</strong> ${f.name}</div>
            <div class="detail-item"><strong>Email:</strong> ${f.email || 'N/A'}</div>
            <div class="detail-item"><strong>Phone:</strong> ${f.phone || 'N/A'}</div>
            <div class="detail-item"><strong>Subject:</strong> ${f.subject}</div>
            <div class="detail-item"><strong>Status:</strong> <span class="badge badge-${f.status === 'new' ? 'info' : (f.status === 'reviewed' ? 'warning' : 'success')}">${f.status.toUpperCase()}</span></div>
            <div class="detail-item"><strong>Date:</strong> ${new Date(f.created_at).toLocaleString()}</div>
            <div class="detail-item full-width"><strong>Message:</strong><br>${f.message}</div>
        </div>
    `;
    document.getElementById('feedbackDetails').innerHTML = details;
    openModal('viewModal');
}

function updateStatus(id, currentStatus) {
    document.getElementById('status_feedback_id').value = id;
    document.getElementById('status_select').value = currentStatus;
    openModal('statusModal');
}

function deleteFeedback(id) {
    document.getElementById('delete_id').value = id;
    openModal('deleteModal');
}
</script>

<?php require_once '../includes/footer.php'; ?>
