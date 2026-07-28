<?php
/**
 * Jirga Panel Management
 * Manage jirga panel members (add, edit, deactivate)
 */

require __DIR__ . '/db.php';
require_role(['admin', 'editor']);

$page_title = "Manage Jirga Panel";

$error = null;
$success = null;

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $action = $_POST['action'] ?? '';
        
        if ($action === 'add') {
            $personId = !empty($_POST['person_id']) ? (int)$_POST['person_id'] : null;
            $designation = trim($_POST['designation'] ?? '');
            
            if (empty($personId)) {
                throw new Exception('Please select a person from the list');
            }
            
            // Check if person is already in the panel
            $checkStmt = $pdo->prepare("SELECT id FROM jirga_panel WHERE person_id = ?");
            $checkStmt->execute([$personId]);
            if ($checkStmt->fetch()) {
                throw new Exception('This person is already a panel member');
            }
            
            $userId = $_SESSION['user']['id'] ?? null;
            
            $stmt = $pdo->prepare("
                INSERT INTO jirga_panel (person_id, designation, is_active, added_by)
                VALUES (?, ?, 1, ?)
            ");
            $stmt->execute([$personId, $designation ?: null, $userId]);
            
            $success = "Jirga panel member added successfully!";
            
        } elseif ($action === 'toggle_status') {
            $memberId = (int)$_POST['member_id'];
            $newStatus = (int)$_POST['new_status'];
            
            $stmt = $pdo->prepare("UPDATE jirga_panel SET is_active = ? WHERE id = ?");
            $stmt->execute([$newStatus, $memberId]);
            
            $success = "Member status updated!";
        }
        
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// Get all panel members
$stmt = $pdo->query("
    SELECT 
        jp.*,
        p.`full_name`,
        p.cnic,
        p.current_address,
        v.`name` as village,
        p.contact_no,
         p.photo_path,
        COUNT(djm.id) AS assignment_count
    FROM jirga_panel jp
    INNER JOIN persons p ON jp.person_id = p.id
    LEFT JOIN dispute_jirga_members djm ON jp.id = djm.jirga_member_id
    LEFT JOIN `villages` v ON p.`village_id` = v.`id`
    GROUP BY jp.id
    ORDER BY jp.is_active DESC, p.full_name ASC
");
$members = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get village-wise statistics
$villageStmt = $pdo->query("
    SELECT 
        v.id,
        v.name,
        COUNT(jp.id) AS total_members,
        SUM(CASE WHEN jp.is_active = 1 THEN 1 ELSE 0 END) AS active_members
    FROM villages v
    LEFT JOIN persons p ON v.id = p.village_id
    LEFT JOIN jirga_panel jp ON p.id = jp.person_id
    GROUP BY v.id, v.name
    HAVING total_members > 0
    ORDER BY total_members DESC, v.name ASC
");
$villageStats = $villageStmt->fetchAll(PDO::FETCH_ASSOC);

require __DIR__ . '/header.php';
?>

<div class="container-fluid mt-4">
    <?php if ($error): ?>
        <div class="alert alert-danger alert-dismissible fade show">
            <i class="bi bi-exclamation-triangle"></i> <?= htmlspecialchars($error) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <i class="bi bi-check-circle"></i> <?= htmlspecialchars($success) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Village-wise Statistics Cards -->
    <?php if (!empty($villageStats)): ?>
        <div class="row mb-4">
            <div class="col-12 mb-3">
                <h5><i class="bi bi-geo-alt-fill"></i> Filter by Village</h5>
                <small class="text-muted">Click on a village card to view members from that village</small>
            </div>
            
            <!-- All Members Card -->
            <div class="col-lg-2 col-md-3 col-sm-4 col-6 mb-3">
                <div class="card village-card border-primary cursor-pointer" onclick="filterByVillage('all')" style="cursor: pointer;">
                    <div class="card-body text-center p-2">
                        <i class="bi bi-people-fill text-primary" style="font-size: 1.5rem;"></i>
                        <h6 class="mt-1 mb-0 small">All Villages</h6>
                        <h4 class="mb-0 text-primary"><?= count($members) ?></h4>
                        <small class="text-success" style="font-size: 0.75rem;">
                            <?= array_sum(array_column($villageStats, 'active_members')) ?> Active
                        </small>
                    </div>
                </div>
            </div>

            <?php foreach ($villageStats as $village): ?>
                <div class="col-lg-2 col-md-3 col-sm-4 col-6 mb-3">
                    <div class="card village-card border-info cursor-pointer" 
                         onclick="filterByVillage('<?= htmlspecialchars($village['name'], ENT_QUOTES) ?>')"
                         style="cursor: pointer;">
                        <div class="card-body text-center p-2">
                            <i class="bi bi-geo-alt-fill text-info" style="font-size: 1.5rem;"></i>
                            <h6 class="mt-1 mb-0 small"><?= htmlspecialchars($village['name']) ?></h6>
                            <h4 class="mb-0 text-info"><?= $village['total_members'] ?></h4>
                            <small class="text-success" style="font-size: 0.75rem;">
                                <?= $village['active_members'] ?> Active
                            </small>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
 <div class="row mb-3">
        <div class="col">
            <h4><i class="bi bi-people"></i> Jirga Panel Members</h4>
        </div>
        <div class="col-auto">
            <button type="button" class="btn btn-primary" onclick="showAddModal()">
                <i class="bi bi-plus-circle"></i> Add New Member
            </button>
            <a href="admin_disputes.php" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left"></i> Back to Disputes
            </a>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div>
                    <strong>Members List</strong>
                    <span class="text-muted" id="memberCount">(<?= count($members) ?> total)</span>
                </div>
                <div>
                    <button class="btn btn-sm btn-danger" onclick="downloadPDF()" id="pdfDownloadBtn">
                        <i class="bi bi-file-earmark-pdf"></i> Download PDF
                    </button>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Photo</th>
                            <th>Name</th>
                            <th>CNIC</th>
                            <th>Village</th>
                            <th>Contact</th>
                            <th>Designation</th>
                            <th>Assignments</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($members)): ?>
                            <tr>
                                <td colspan="9" class="text-center text-muted py-4">
                                    <i class="bi bi-inbox" style="font-size: 3rem;"></i>
                                    <p>No panel members yet. Add your first member!</p>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($members as $member): ?>
                                <tr class="member-row" data-village="<?= htmlspecialchars($member['village'] ?? '') ?>">
                                    <td>
                                        <?php if (!empty($member['photo_path'])): ?>
                                            <img src="<?= htmlspecialchars($member['photo_path']) ?>" 
                                                 alt="Photo" 
                                                 class="rounded-circle" 
                                                 style="width: 50px; height: 50px; object-fit: cover;"
                                                 onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                            <div class="rounded-circle bg-secondary text-white align-items-center justify-content-center" 
                                                 style="width: 50px; height: 50px; display: none;">
                                                <i class="bi bi-person-fill"></i>
                                            </div>
                                        <?php else: ?>
                                            <div class="rounded-circle bg-secondary text-white d-flex align-items-center justify-content-center" 
                                                 style="width: 50px; height: 50px;">
                                                <i class="bi bi-person-fill"></i>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <strong><?= htmlspecialchars($member['full_name']) ?></strong>
                                        <?php if (!empty($member['current_address'])): ?>
                                            <br><small class="text-muted"><?= htmlspecialchars($member['current_address']) ?></small>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= htmlspecialchars($member['cnic'] ?? 'N/A') ?></td>
                                    <td><?= htmlspecialchars($member['village'] ?? 'N/A') ?></td>
                                    <td><?= htmlspecialchars($member['contact_no'] ?? 'N/A') ?></td>
                                    <td><?= htmlspecialchars($member['designation'] ?? 'N/A') ?></td>
                                    <td>
                                        <?php if ($member['assignment_count'] > 0): ?>
                                            <span class="badge bg-info"><?= $member['assignment_count'] ?> cases</span>
                                        <?php else: ?>
                                            <span class="text-muted">None</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($member['is_active']): ?>
                                            <span class="badge bg-success">Active</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">Inactive</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <form method="POST" style="display:inline;">
                                            <input type="hidden" name="action" value="toggle_status">
                                            <input type="hidden" name="member_id" value="<?= $member['id'] ?>">
                                            <input type="hidden" name="new_status" value="<?= $member['is_active'] ? 0 : 1 ?>">
                                            <button type="submit" 
                                                    class="btn btn-sm btn-outline-<?= $member['is_active'] ? 'warning' : 'success' ?>"
                                                    onclick="return confirm('<?= $member['is_active'] ? 'Deactivate' : 'Activate' ?> this member?');">
                                                <i class="bi bi-<?= $member['is_active'] ? 'pause-circle' : 'play-circle' ?>"></i>
                                                <?= $member['is_active'] ? 'Deactivate' : 'Activate' ?>
                                            </button>
                                        </form>
                                        <?php if ($member['is_active']): ?>
                                            <a href="jirga_member_certificate_pdf.php?id=<?= $member['id'] ?>" 
                                               class="btn btn-sm btn-outline-primary ms-1"
                                               title="Download Certificate">
                                                <i class="bi bi-file-earmark-pdf"></i> Certificate
                                            </a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Add Member Modal -->
<div class="modal fade" id="addMemberModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST">
                <div class="modal-header">
                    <h5 class="modal-title">Add Jirga Panel Member</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="action" value="add">
                    <input type="hidden" name="person_id" id="person_id">
                    
                    <!-- Person Search -->
                    <div class="mb-3">
                        <label class="form-label">Search Person <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input type="text" id="personSearch" class="form-control" 
                                   placeholder="Search by name, CNIC, or contact number" autocomplete="off">
                            <button class="btn btn-outline-secondary" type="button" id="searchBtn">
                                <i class="bi bi-search"></i> Search
                            </button>
                        </div>
                        <small class="text-muted">Type at least 3 characters to search</small>
                    </div>

                    <!-- Search Results -->
                    <div id="searchResults" class="mb-3" style="display:none;">
                        <div class="card">
                            <div class="card-header bg-light">
                                <strong>Search Results</strong>
                            </div>
                            <div class="card-body p-0">
                                <div id="resultsList" class="list-group list-group-flush" style="max-height: 300px; overflow-y: auto;">
                                    <!-- Results will be populated here -->
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Selected Person Preview -->
                    <div id="selectedPerson" class="mb-3" style="display:none;">
                        <div class="card border-success">
                            <div class="card-header bg-success text-white">
                                <strong>Selected Person</strong>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-3 text-center">
                                        <img id="selectedPhoto" src="" alt="Photo" class="img-thumbnail rounded-circle mb-2" style="width: 100px; height: 100px; object-fit: cover;">
                                    </div>
                                    <div class="col-md-9">
                                        <table class="table table-sm table-borderless mb-0">
                                            <tr>
                                                <th width="30%">Name:</th>
                                                <td id="selectedName"></td>
                                            </tr>
                                            <tr>
                                                <th>CNIC:</th>
                                                <td id="selectedCnic"></td>
                                            </tr>
                                            <tr>
                                                <th>Village:</th>
                                                <td id="selectedVillage"></td>
                                            </tr>
                                            <tr>
                                                <th>Address:</th>
                                                <td id="selectedAddress"></td>
                                            </tr>
                                            <tr>
                                                <th>Contact:</th>
                                                <td id="selectedContact"></td>
                                            </tr>
                                        </table>
                                        <button type="button" class="btn btn-sm btn-outline-danger mt-2" onclick="clearSelection()">
                                            <i class="bi bi-x-circle"></i> Clear Selection
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Designation Field -->
                    <div class="mb-3">
                        <label class="form-label">Designation</label>
                        <input type="text" name="designation" class="form-control" 
                               placeholder="e.g., Elder, Malik, Religious Scholar">
                        <small class="text-muted">Optional: Specify their role in the Jirga panel</small>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary" id="submitBtn" disabled>
                        <i class="bi bi-save"></i> Add Member
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Base URL for uploads
const BASE_URL = window.location.origin + '/';
const UPLOADS_PATH = '';

function showAddModal() {
    new bootstrap.Modal(document.getElementById('addMemberModal')).show();
}

// CNIC Formatting
function formatCNIC(cnic) {
    if (!cnic || cnic.length !== 13) return cnic || 'N/A';
    return cnic.slice(0, 5) + '-' + cnic.slice(5, 12) + '-' + cnic.slice(12, 13);
}

// Search persons
let searchTimeout;
document.getElementById('personSearch').addEventListener('input', function() {
    clearTimeout(searchTimeout);
    const query = this.value.trim();
    
    if (query.length < 3) {
        document.getElementById('searchResults').style.display = 'none';
        return;
    }
    
    searchTimeout = setTimeout(() => searchPersons(query), 300);
});

document.getElementById('searchBtn').addEventListener('click', function() {
    const query = document.getElementById('personSearch').value.trim();
    if (query.length >= 3) {
        searchPersons(query);
    }
});

function searchPersons(query) {
    fetch('search_persons_ajax.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'query=' + encodeURIComponent(query)
    })
    .then(response => {
        if (!response.ok) {
            throw new Error('Network response was not ok');
        }
        return response.json();
    })
    .then(data => {
        const resultsList = document.getElementById('resultsList');
        const searchResults = document.getElementById('searchResults');
        
        if (data.error) {
            resultsList.innerHTML = '<div class="p-3 text-danger text-center"><i class="bi bi-exclamation-triangle"></i> ' + data.error + '</div>';
            searchResults.style.display = 'block';
            return;
        }
        
        if (!data || data.length === 0) {
            resultsList.innerHTML = '<div class="p-3 text-muted text-center">No persons found</div>';
        } else {
            resultsList.innerHTML = data.map(person => `
                <a href="javascript:void(0)" 
                   class="list-group-item list-group-item-action" 
                   onclick='selectPerson(${JSON.stringify(person).replace(/'/g, "&#39;")})'>
                    <div class="d-flex align-items-center">
                        <div class="me-3">
                            ${person.photo_path ? 
                                `<img src="${person.photo_path}" class="rounded-circle" style="width: 40px; height: 40px; object-fit: cover;">` :
                                `<div class="rounded-circle bg-secondary text-white d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;"><i class="bi bi-person"></i></div>`
                            }
                        </div>
                        <div class="flex-grow-1">
                            <strong>${person.full_name}</strong>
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
        
        searchResults.style.display = 'block';
    })
    .catch(error => {
        console.error('Error:', error);
        const resultsList = document.getElementById('resultsList');
        const searchResults = document.getElementById('searchResults');
        resultsList.innerHTML = '<div class="p-3 text-danger text-center"><i class="bi bi-exclamation-triangle"></i> Error searching persons. Please try again.</div>';
        searchResults.style.display = 'block';
    });
}

function selectPerson(person) {
    // Set hidden field
    document.getElementById('person_id').value = person.id;
    
    // Update preview
    document.getElementById('selectedName').textContent = person.full_name;
    document.getElementById('selectedCnic').textContent = formatCNIC(person.cnic);
    document.getElementById('selectedVillage').textContent = person.village || 'N/A';
    document.getElementById('selectedAddress').textContent = person.current_address || 'N/A';
    document.getElementById('selectedContact').textContent = person.contact_no || 'N/A';
    
    // Update photo
    const photoElem = document.getElementById('selectedPhoto');
    if (person.photo_path) {
        photoElem.src = person.photo_path;
        photoElem.style.display = 'block';
    } else {
        photoElem.src = 'data:image/svg+xml,%3Csvg xmlns="http://www.w3.org/2000/svg" width="100" height="100"%3E%3Crect fill="%23ddd" width="100" height="100"/%3E%3Ctext fill="%23999" font-size="18" x="50%25" y="50%25" text-anchor="middle" dy=".3em"%3ENo Photo%3C/text%3E%3C/svg%3E';
        photoElem.style.display = 'block';
    }
    
    // Show selected person card
    document.getElementById('selectedPerson').style.display = 'block';
    document.getElementById('searchResults').style.display = 'none';
    document.getElementById('personSearch').value = person.full_name;
    document.getElementById('submitBtn').disabled = false;
}

function clearSelection() {
    document.getElementById('person_id').value = '';
    document.getElementById('selectedPerson').style.display = 'none';
    document.getElementById('personSearch').value = '';
    document.getElementById('submitBtn').disabled = true;
}

// Filter members by village
let currentFilter = 'all'; // Track current filter

function filterByVillage(villageName) {
    currentFilter = villageName; // Update current filter
    
    const rows = document.querySelectorAll('.member-row');
    const cards = document.querySelectorAll('.village-card');
    
    // Update active card styling
    cards.forEach(card => {
        card.classList.remove('border-primary', 'bg-light');
        card.classList.add('border-info');
    });
    
    let visibleCount = 0;
    
    if (villageName === 'all') {
        // Show all rows
        rows.forEach(row => {
            row.style.display = '';
            visibleCount++;
        });
        // Highlight all villages card
        const allCard = document.querySelector('.village-card[onclick*="all"]');
        if (allCard) {
            allCard.classList.remove('border-info');
            allCard.classList.add('border-primary', 'bg-light');
        }
    } else {
        // Filter by village
        rows.forEach(row => {
            const rowVillage = row.getAttribute('data-village');
            if (rowVillage === villageName) {
                row.style.display = '';
                visibleCount++;
            } else {
                row.style.display = 'none';
            }
        });
        // Highlight selected village card
        const selectedCard = document.querySelector(`.village-card[onclick*="${villageName}"]`);
        if (selectedCard) {
            selectedCard.classList.remove('border-info');
            selectedCard.classList.add('border-primary', 'bg-light');
        }
    }
    
    // Update member count
    document.getElementById('memberCount').textContent = `(${visibleCount} ${villageName === 'all' ? 'total' : 'filtered'})`;
    
    // Scroll to table
    document.querySelector('.table-responsive').scrollIntoView({ behavior: 'smooth', block: 'start' });
}

// Download PDF with current filter
function downloadPDF() {
    const village = currentFilter === 'all' ? 'all' : encodeURIComponent(currentFilter);
    window.location.href = `jirga_panel_members_pdf.php?village=${village}`;
}

</script>

<style>
.village-card {
    transition: all 0.3s ease;
}

.village-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 4px 8px rgba(0,0,0,0.1);
}

.village-card.bg-light {
    background-color: #f8f9fa !important;
}
</style>

<?php require __DIR__ . '/footer.php'; ?>
