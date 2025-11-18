<?php
/**
 * Document Upload and Management Page
 * Allows uploading and managing crime-related documents
 */
$page_title = "Document Management";
require_once '../includes/header.php';
require_role(['admin', 'officer']);

$success = $error = '';

// Handle document upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'upload') {
    // Assign POST values to variables
    $crime_id = intval($_POST['crime_id']);
    $document_type = sanitize_input($_POST['document_type']);
    $description = sanitize_input($_POST['description']);
    
    // Validate file upload
    if (isset($_FILES['document']) && $_FILES['document']['error'] === 0) {
        $file = $_FILES['document'];
        $file_name = $file['name'];
        $file_tmp = $file['tmp_name'];
        $file_size = $file['size'];
        $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        
        // Allowed file types
        $allowed_extensions = ['pdf', 'docx', 'doc', 'jpg', 'jpeg', 'png'];
        $max_file_size = 5 * 1024 * 1024; // 5MB in bytes
        
        // Validate file extension
        if (!in_array($file_ext, $allowed_extensions)) {
            $error = '❌ Invalid file type. Allowed: PDF, DOCX, JPG, PNG';
        }
        // Validate file size
        elseif ($file_size > $max_file_size) {
            $error = '❌ File size exceeds 5MB limit';
        }
        else {
            // Create uploads directory if it doesn't exist
            $upload_dir = '../uploads/';
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            // Generate unique filename
            $new_filename = time() . '_' . uniqid() . '_' . basename($file_name);
            $target_path = $upload_dir . $new_filename;
            
            // Move uploaded file
            if (move_uploaded_file($file_tmp, $target_path)) {
                // Update crime record with document path
                $sql = "UPDATE crime SET evidence_file = ? WHERE crime_id = ?";
                $stmt = mysqli_prepare($conn, $sql);
                mysqli_stmt_bind_param($stmt, "si", $new_filename, $crime_id);
                
                if (mysqli_stmt_execute($stmt)) {
                    // Log the upload action
                    log_audit('UPLOAD', 'crime', $crime_id, "Document uploaded: $file_name");
                    $success = '✅ Document uploaded successfully!';
                } else {
                    $error = '❌ Error saving document info: ' . mysqli_error($conn);
                    // Delete uploaded file if database update fails
                    unlink($target_path);
                }
                mysqli_stmt_close($stmt);
            } else {
                $error = '❌ Error uploading file. Check folder permissions.';
            }
        }
    } else {
        $error = '❌ No file selected or upload error occurred';
    }
}

// Handle document deletion
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $crime_id = intval($_POST['crime_id']);
    
    // Get current file name
    $get_file_sql = "SELECT evidence_file FROM crime WHERE crime_id = ?";
    $stmt = mysqli_prepare($conn, $get_file_sql);
    mysqli_stmt_bind_param($stmt, "i", $crime_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $crime_data = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);
    
    if ($crime_data && $crime_data['evidence_file']) {
        // Delete physical file
        $file_path = '../uploads/' . $crime_data['evidence_file'];
        if (file_exists($file_path)) {
            unlink($file_path);
        }
        
        // Update database
        $sql = "UPDATE crime SET evidence_file = NULL WHERE crime_id = ?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "i", $crime_id);
        
        if (mysqli_stmt_execute($stmt)) {
            log_audit('DELETE', 'crime', $crime_id, "Document deleted");
            $success = '✅ Document deleted successfully!';
        } else {
            $error = '❌ Error deleting document: ' . mysqli_error($conn);
        }
        mysqli_stmt_close($stmt);
    }
}

// Fetch crimes with documents
// Added JOIN query: Enhanced with officer and status information
$sql = "SELECT c.crime_id, c.crime_type, c.location, c.evidence_file, c.date_occurred, c.status, c.severity,
               o.name as officer_name, o.badge_number 
        FROM crime c 
        LEFT JOIN officer o ON c.officer_id = o.officer_id 
        ORDER BY c.date_reported DESC";
$crimes_result = mysqli_query($conn, $sql);

// Fetch crimes without documents for upload dropdown
// Added ORDER BY to ensure new records appear last
$crimes_no_docs_sql = "SELECT crime_id, crime_type, location FROM crime WHERE evidence_file IS NULL OR evidence_file = '' ORDER BY crime_id ASC";
$crimes_no_docs = mysqli_query($conn, $crimes_no_docs_sql);

// Added aggregate query: Document statistics with GROUP BY
$doc_stats_query = "SELECT 
                    COUNT(*) as total_documents,
                    COUNT(DISTINCT c.crime_id) as crimes_with_docs,
                    (SELECT COUNT(*) FROM crime WHERE evidence_file IS NULL OR evidence_file = '') as crimes_without_docs
                    FROM crime c 
                    WHERE c.evidence_file IS NOT NULL AND c.evidence_file != ''";
$doc_stats_result = mysqli_query($conn, $doc_stats_query);
// Fixed: validate query result before fetch
$doc_stats = ($doc_stats_result && mysqli_num_rows($doc_stats_result) > 0) ? mysqli_fetch_assoc($doc_stats_result) : ['total_documents' => 0, 'crimes_with_docs' => 0, 'crimes_without_docs' => 0];
?>

<div class="page-container">
    <!-- Page Header -->
    <div class="page-header">
        <div>
            <h1><i class="fas fa-file-upload"></i> Document Management</h1>
            <p>Upload and manage crime-related documents</p>
        </div>
        <div class="page-actions">
            <button class="btn btn-primary" onclick="openModal('uploadModal')">
                <i class="fas fa-upload"></i> Upload Document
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
    
    <!-- Added: Document Statistics Cards -->
    <div class="stats-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1.5rem; margin-bottom: 2rem;">
        <div class="stat-card">
            <div class="stat-icon blue">
                <i class="fas fa-file"></i>
            </div>
            <div class="stat-content">
                <h3><?php echo $doc_stats['total_documents']; ?></h3>
                <p>Total Documents</p>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon green">
                <i class="fas fa-check-circle"></i>
            </div>
            <div class="stat-content">
                <h3><?php echo $doc_stats['crimes_with_docs']; ?></h3>
                <p>Crimes With Docs</p>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon orange">
                <i class="fas fa-exclamation-triangle"></i>
            </div>
            <div class="stat-content">
                <h3><?php echo $doc_stats['crimes_without_docs']; ?></h3>
                <p>Crimes Without Docs</p>
            </div>
        </div>
    </div>
    
    <!-- Documents Table -->
    <div class="table-card">
        <div class="card-header">
            <h3><i class="fas fa-folder-open"></i> Uploaded Documents</h3>
        </div>
        <div class="table-responsive">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Crime ID</th>
                        <th>Crime Type</th>
                        <th>Location</th>
                        <th>Officer</th>
                        <th>Document</th>
                        <th>Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $has_documents = false;
                    while ($crime = mysqli_fetch_assoc($crimes_result)): 
                        if ($crime['evidence_file']):
                            $has_documents = true;
                    ?>
                    <tr>
                        <td>#<?php echo $crime['crime_id']; ?></td>
                        <td><?php echo htmlspecialchars($crime['crime_type']); ?></td>
                        <td><?php echo htmlspecialchars($crime['location']); ?></td>
                        <td><?php echo $crime['officer_name'] ? htmlspecialchars($crime['officer_name']) : 'Unassigned'; ?></td>
                        <td>
                            <i class="fas fa-file-<?php 
                                $ext = pathinfo($crime['evidence_file'], PATHINFO_EXTENSION);
                                echo in_array($ext, ['jpg', 'jpeg', 'png']) ? 'image' : 'pdf';
                            ?>"></i>
                            <?php echo htmlspecialchars($crime['evidence_file']); ?>
                        </td>
                        <td><?php echo date('M d, Y', strtotime($crime['date_occurred'])); ?></td>
                        <td>
                            <div class="action-buttons">
                                <a href="../uploads/<?php echo htmlspecialchars($crime['evidence_file']); ?>" 
                                   class="btn-icon btn-info" 
                                   target="_blank" 
                                   title="View">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <a href="../uploads/<?php echo htmlspecialchars($crime['evidence_file']); ?>" 
                                   class="btn-icon btn-success" 
                                   download 
                                   title="Download">
                                    <i class="fas fa-download"></i>
                                </a>
                                <?php if (has_role('admin')): ?>
                                <button class="btn-icon btn-danger" 
                                        onclick="deleteDocument(<?php echo $crime['crime_id']; ?>)" 
                                        title="Delete">
                                    <i class="fas fa-trash"></i>
                                </button>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php 
                        endif;
                    endwhile; 
                    
                    if (!$has_documents):
                    ?>
                    <tr>
                        <td colspan="7" style="text-align: center; padding: 3rem; color: #6b7280;">
                            <i class="fas fa-folder-open" style="font-size: 3rem; margin-bottom: 1rem; color: #d1d5db;"></i>
                            <h3>No documents uploaded yet</h3>
                            <p style="margin-top: 0.5rem;">Click "Upload Document" to add files.</p>
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Upload Document Modal -->
<div id="uploadModal" class="modal">
    <div class="modal-content">
        <div class="modal-header">
            <h2><i class="fas fa-upload"></i> Upload Document</h2>
            <button class="modal-close" onclick="closeModal('uploadModal')">&times;</button>
        </div>
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="action" value="upload">
            
            <div class="form-group">
                <label>Select Crime *</label>
                <select name="crime_id" class="form-control" required>
                    <option value="">-- Select Crime --</option>
                    <?php 
                    mysqli_data_seek($crimes_no_docs, 0);
                    while ($crime = mysqli_fetch_assoc($crimes_no_docs)): 
                    ?>
                    <option value="<?php echo $crime['crime_id']; ?>">
                        #<?php echo $crime['crime_id']; ?> - <?php echo htmlspecialchars($crime['crime_type']); ?> 
                        (<?php echo htmlspecialchars($crime['location']); ?>)
                    </option>
                    <?php endwhile; ?>
                </select>
            </div>
            
            <div class="form-group">
                <label>Document Type</label>
                <select name="document_type" class="form-control">
                    <option value="evidence">Evidence</option>
                    <option value="report">Report</option>
                    <option value="photo">Photo</option>
                    <option value="other">Other</option>
                </select>
            </div>
            
            <div class="form-group">
                <label>Description</label>
                <textarea name="description" class="form-control" rows="2" placeholder="Brief description of the document"></textarea>
            </div>
            
            <div class="form-group">
                <label>Select File *</label>
                <input type="file" 
                       name="document" 
                       class="form-control" 
                       accept=".pdf,.docx,.doc,.jpg,.jpeg,.png" 
                       required>
                <small style="color: #6b7280; display: block; margin-top: 0.5rem;">
                    <i class="fas fa-info-circle"></i> Allowed: PDF, DOCX, JPG, PNG | Max size: 5MB
                </small>
            </div>
            
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('uploadModal')">Cancel</button>
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-upload"></i> Upload
                </button>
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
        <p>Are you sure you want to delete this document? This action cannot be undone.</p>
        <form method="POST">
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
// Function to show delete confirmation
function deleteDocument(crimeId) {
    document.getElementById('delete_crime_id').value = crimeId;
    openModal('deleteModal');
}
</script>

<?php require_once '../includes/footer.php'; ?>
