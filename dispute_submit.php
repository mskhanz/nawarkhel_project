<?php
/**
 * Dispute / Jirga Management System - Public Submission Form
 * Allows citizens to submit disputes using their CNIC
 * Auto-populates complainant data from persons table
 */

require __DIR__ . '/db.php';

$page_title = "Submit Dispute / Complaint";
$error = null;
$success = null;
$tracking_no = null;

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Get person_id or CNIC
        $personId = !empty($_POST['selected_person_id']) ? (int)$_POST['selected_person_id'] : null;
        $cnic = trim($_POST['cnic'] ?? '');
        // Remove dashes from CNIC
        $cnic = preg_replace('/\D/', '', $cnic);
        
        if (empty($personId) && empty($cnic)) {
            throw new Exception('Please search and select a person first');
        }

        // Find person by ID or CNIC
        if ($personId) {
            $stmt = $pdo->prepare("SELECT id, full_name, father_name, contact_no, cnic FROM persons WHERE id = ?");
            $stmt->execute([$personId]);
        } else {
            $stmt = $pdo->prepare("SELECT id, full_name, father_name, contact_no, cnic FROM persons WHERE cnic = ?");
            $stmt->execute([$cnic]);
        }
        
        $person = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$person) {
            throw new Exception('Person not found in system. Please search and select a valid person.');
        }

        // Validate dispute description
        $description = trim($_POST['dispute_description'] ?? '');
        if (empty($description)) {
            throw new Exception('Dispute description is required');
        }

        // Handle file upload (optional evidence)
        $evidenceFilePath = null;
        if (!empty($_FILES['evidence_file']['name']) && is_uploaded_file($_FILES['evidence_file']['tmp_name'])) {
            $ext = strtolower(pathinfo($_FILES['evidence_file']['name'], PATHINFO_EXTENSION));
            $allowedExt = ['jpg', 'jpeg', 'png', 'pdf', 'doc', 'docx'];
            
            if (!in_array($ext, $allowedExt)) {
                throw new Exception("Invalid file format. Allowed: " . implode(', ', $allowedExt));
            }
            
            if ($_FILES['evidence_file']['size'] > 10 * 1024 * 1024) {
                throw new Exception("File too large (max 10MB)");
            }
            
            $fileName = uniqid('evidence_', true) . '.' . $ext;
            $destination = __DIR__ . '/uploads/disputes/' . $fileName;
            
            if (!move_uploaded_file($_FILES['evidence_file']['tmp_name'], $destination)) {
                throw new Exception("Failed to upload evidence file");
            }
            
            $evidenceFilePath = 'uploads/disputes/' . $fileName;
        }

        // Generate unique tracking number
        $tracking_no = 'DSP-' . date('Y') . '-' . str_pad(rand(1, 99999), 5, '0', STR_PAD_LEFT);
        
        // Check if tracking number exists (unlikely but possible)
        $stmt = $pdo->prepare("SELECT id FROM disputes WHERE tracking_no = ?");
        $stmt->execute([$tracking_no]);
        if ($stmt->fetch()) {
            // Regenerate if exists
            $tracking_no = 'DSP-' . date('Y') . '-' . str_pad(rand(1, 99999), 5, '0', STR_PAD_LEFT);
        }

        // Begin transaction
        $pdo->beginTransaction();

        // Insert dispute
        $stmt = $pdo->prepare("
            INSERT INTO disputes (tracking_no, person_id, dispute_description, evidence_file_path, status, submitted_at)
            VALUES (?, ?, ?, ?, ?, NOW())
        ");
        $stmt->execute([$tracking_no, $person['id'], $description, $evidenceFilePath, 'Submitted']);
        $disputeId = $pdo->lastInsertId();

        // Log audit trail
        $ipAddress = $_SERVER['REMOTE_ADDR'] ?? null;
        $details = json_encode([
            'complainant' => $person['full_name'],
            'cnic' => $person['cnic'],
            'has_evidence' => !empty($evidenceFilePath)
        ]);
        
        $stmt = $pdo->prepare("
            INSERT INTO dispute_audit_logs (dispute_id, user_id, action, details, ip_address, created_at)
            VALUES (?, NULL, ?, ?, ?, NOW())
        ");
        $stmt->execute([$disputeId, 'submit_dispute', $details, $ipAddress]);

        $pdo->commit();

        $success = "Dispute submitted successfully! Your tracking number is: <strong>$tracking_no</strong>";
        
        // Clear form
        $_POST = [];

    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $error = $e->getMessage();
    }
}

require __DIR__ . '/header.php';
?>

<div class="container mt-4">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card shadow-sm">
                <div class="card-header bg-primary text-white">
                    <h4 class="mb-0"><i class="bi bi-file-earmark-text"></i> Submit Dispute / Complaint</h4>
                </div>
                <div class="card-body">
                    <?php if ($error): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <i class="bi bi-exclamation-triangle"></i> <?= htmlspecialchars($error) ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <?php if ($success): ?>
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <i class="bi bi-check-circle"></i> <?= $success ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                        <div class="card border-success mb-3">
                            <div class="card-body">
                                <h5 class="card-title text-success">Next Steps:</h5>
                                <ul>
                                    <li>Save your tracking number: <strong><?= htmlspecialchars($tracking_no) ?></strong></li>
                                    <li>You can track your dispute status using this tracking number</li>
                                    <li>You will be contacted for Jirga hearing if approved</li>
                                </ul>
                                <a href="citizen_tracking.php" class="btn btn-outline-primary">
                                    <i class="bi bi-search"></i> Track Your Dispute
                                </a>
                                <a href="dispute_submit.php" class="btn btn-outline-secondary">
                                    <i class="bi bi-plus-circle"></i> Submit Another Dispute
                                </a>
                            </div>
                        </div>
                    <?php endif; ?>

                    <form method="POST" enctype="multipart/form-data" id="disputeForm">
                        <!-- CNIC/Name Search -->
                        <div class="mb-3">
                            <label for="search_input" class="form-label">Search by CNIC or Name <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <input type="text" class="form-control" id="search_input" 
                                       placeholder="Enter CNIC (XXXXX-XXXXXXX-X) or Name" 
                                       autocomplete="off">
                                <button class="btn btn-outline-secondary" type="button" id="searchPerson">
                                    <i class="bi bi-search"></i> Search
                                </button>
                            </div>
                            <small class="text-muted">Enter your 13-digit CNIC or Full Name</small>
                            <div id="searchResults" class="list-group mt-2" style="display:none; max-height: 300px; overflow-y: auto;"></div>
                        </div>

                        <!-- Hidden fields for selected person -->
                        <input type="hidden" id="selected_person_id" name="selected_person_id">
                        <input type="hidden" id="cnic" name="cnic">

                        <!-- Auto-populated fields -->
                        <div id="personInfo" style="display:none;">
                            <div class="alert alert-info">
                                <strong>Complainant Details:</strong>
                                <div id="personDetails"></div>
                            </div>
                        </div>

                        <!-- Dispute Description -->
                        <div class="mb-3">
                            <label for="dispute_description" class="form-label">
                                Dispute Description <span class="text-danger">*</span>
                            </label>
                            <textarea class="form-control" id="dispute_description" name="dispute_description" 
                                      rows="6" required 
                                      placeholder="Please describe your dispute in detail..."></textarea>
                            <small class="text-muted">Provide as much detail as possible about the dispute</small>
                        </div>

                        <!-- Evidence File Upload -->
                        <div class="mb-3">
                            <label for="evidence_file" class="form-label">
                                Evidence File (Optional)
                            </label>
                            <input type="file" class="form-control" id="evidence_file" name="evidence_file" 
                                   accept=".jpg,.jpeg,.png,.pdf,.doc,.docx">
                            <small class="text-muted">
                                Upload supporting documents (JPG, PNG, PDF, DOC, DOCX - Max 10MB)
                            </small>
                        </div>

                        <!-- Submit Button -->
                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary btn-lg">
                                <i class="bi bi-send"></i> Submit Dispute
                            </button>
                            <a href="citizen_tracking.php" class="btn btn-outline-secondary">
                                <i class="bi bi-search"></i> Track Existing Dispute
                            </a>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Information Card -->
            <div class="card mt-3">
                <div class="card-body">
                    <h5 class="card-title"><i class="bi bi-info-circle"></i> Important Information</h5>
                    <ul class="mb-0">
                        <li>Your CNIC must be registered in our system to submit a dispute</li>
                        <li>All submitted disputes will be reviewed by administration</li>
                        <li>Approved disputes will be forwarded to Jirga for resolution</li>
                        <li>You can track your dispute status using the tracking number</li>
                        <li>Save your tracking number for future reference</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// CNIC Formatting Function
function formatCNIC(value) {
    // Remove all non-digit characters
    const cleaned = value.replace(/\D/g, '');
    
    // Format as XXXXX-XXXXXXX-X
    if (cleaned.length <= 5) {
        return cleaned;
    } else if (cleaned.length <= 12) {
        return cleaned.slice(0, 5) + '-' + cleaned.slice(5);
    } else {
        return cleaned.slice(0, 5) + '-' + cleaned.slice(5, 12) + '-' + cleaned.slice(12, 13);
    }
}

let searchTimeout;
const searchInput = document.getElementById('search_input');
const searchResults = document.getElementById('searchResults');

// Auto-format CNIC as user types if it's a CNIC
searchInput.addEventListener('input', function(e) {
    const value = this.value;
    
    // Check if input is numeric (CNIC)
    if (/^\d/.test(value) || value.includes('-')) {
        const formatted = formatCNIC(value);
        if (formatted !== value) {
            const cursorPos = this.selectionStart;
            this.value = formatted;
            // Adjust cursor position
            this.setSelectionRange(cursorPos + (formatted.length - value.length), cursorPos + (formatted.length - value.length));
        }
        
        // Auto-search when 13 digits entered
        const cleaned = value.replace(/\D/g, '');
        if (cleaned.length === 13) {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(() => {
                searchPersons();
            }, 300);
        }
    } else {
        // If it's text (name search), auto-search after 3 characters
        clearTimeout(searchTimeout);
        if (value.length >= 3) {
            searchTimeout = setTimeout(() => {
                searchPersons();
            }, 500);
        } else {
            searchResults.style.display = 'none';
        }
    }
});

// Search button click
document.getElementById('searchPerson').addEventListener('click', function() {
    searchPersons();
});

// Search persons by CNIC or Name
function searchPersons() {
    const query = searchInput.value.trim();
    
    if (query.length < 3) {
        alert('Please enter at least 3 characters');
        return;
    }

    searchResults.innerHTML = '<div class="list-group-item text-center"><i class="bi bi-hourglass-split"></i> Searching...</div>';
    searchResults.style.display = 'block';

    fetch('search_persons_ajax.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'query=' + encodeURIComponent(query)
    })
    .then(response => response.json())
    .then(data => {
        if (data.error) {
            searchResults.innerHTML = '<div class="list-group-item list-group-item-danger">Error: ' + data.error + '</div>';
            return;
        }
        
        if (!data || data.length === 0) {
            searchResults.innerHTML = '<div class="list-group-item text-muted text-center">No persons found. Please register first.</div>';
        } else {
            searchResults.innerHTML = data.map(person => `
                <a href="javascript:void(0)" 
                   class="list-group-item list-group-item-action" 
                   onclick='selectPersonForDispute(${JSON.stringify(person).replace(/'/g, "&#39;")})'>
                    <div class="d-flex align-items-center">
                        <div class="me-3">
                            ${person.photo_url ? 
                                '<img src="' + person.photo_url + '" class="rounded-circle" style="width: 50px; height: 50px; object-fit: cover;">' :
                                '<div class="rounded-circle bg-secondary text-white d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;"><i class="bi bi-person"></i></div>'
                            }
                        </div>
                        <div class="flex-grow-1">
                            <strong>${person.full_name}</strong>
                            ${person.father_name ? '<br><small class="text-muted">S/O: ' + person.father_name + '</small>' : ''}
                            <br><small class="text-muted">
                                CNIC: ${formatCNIC(person.cnic)} | 
                                Village: ${person.village || 'N/A'} | 
                                Contact: ${person.contact_no || 'N/A'}
                            </small>
                        </div>
                    </div>
                </a>
            `).join('');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        searchResults.innerHTML = '<div class="list-group-item list-group-item-danger">Error searching. Please try again.</div>';
    });
}

// Select person from search results
function selectPersonForDispute(person) {
    // Set hidden fields
    document.getElementById('selected_person_id').value = person.id;
    document.getElementById('cnic').value = person.cnic.replace(/\D/g, '');
    
    // Update search input
    searchInput.value = person.full_name + ' - ' + formatCNIC(person.cnic);
    
    // Hide search results
    searchResults.style.display = 'none';
    
    // Show person info
    document.getElementById('personInfo').style.display = 'block';
    document.getElementById('personDetails').innerHTML = `
        <div class="d-flex align-items-center">
            <div class="me-3">
                ${person.photo_url ? 
                    '<img src="' + person.photo_url + '" class="rounded-circle" style="width: 80px; height: 80px; object-fit: cover;">' :
                    '<div class="rounded-circle bg-secondary text-white d-flex align-items-center justify-content-center" style="width: 80px; height: 80px; font-size: 2rem;"><i class="bi bi-person"></i></div>'
                }
            </div>
            <div class="flex-grow-1">
                <p class="mb-1"><strong>Name:</strong> ${person.full_name}</p>
                <p class="mb-1"><strong>Father Name:</strong> ${person.father_name || 'N/A'}</p>
                <p class="mb-1"><strong>CNIC:</strong> ${formatCNIC(person.cnic)}</p>
                <p class="mb-1"><strong>Village:</strong> ${person.village || 'N/A'}</p>
                <p class="mb-0"><strong>Contact:</strong> ${person.contact_no || 'N/A'}</p>
            </div>
        </div>
    `;
}

// Form submission validation
document.querySelector('form').addEventListener('submit', function(e) {
    const cnic = document.getElementById('cnic').value;
    if (!cnic || cnic.length !== 13) {
        e.preventDefault();
        alert('Please search and select a person first');
        return false;
    }
});
</script>

<?php require __DIR__ . '/footer.php'; ?>
