<?php
require __DIR__ . '/db.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
    die("Invalid person ID");
}

// Fetch main person record
$stmt = $pdo->prepare("SELECT * FROM persons WHERE id=?");
$stmt->execute([$id]);
$person = $stmt->fetch();
if (!$person) {
    die("Record not found");
}

// Helper for lookups
function safeQuery($pdo, $sql) {
    try { return $pdo->query($sql)->fetchAll(); }
    catch (Throwable $e) { return []; }
}

$villages = safeQuery($pdo, "SELECT id,name FROM villages ORDER BY name");
$edu      = safeQuery($pdo, "SELECT id,name FROM education_levels ORDER BY id");
$specs    = safeQuery($pdo, "SELECT id,name FROM specializations ORDER BY id");
$occs     = safeQuery($pdo, "SELECT id,name FROM occupations ORDER BY id");

// Fetch related info
$personEdu  = $pdo->prepare("SELECT education_level_id FROM person_education WHERE person_id=?");
$personEdu->execute([$id]);
$personEdu = array_column($personEdu->fetchAll(), 'education_level_id');

$personOcc  = $pdo->prepare("SELECT occupation_id FROM person_occupations WHERE person_id=?");
$personOcc->execute([$id]);
$personOcc = array_column($personOcc->fetchAll(), 'occupation_id');

// Fetch spouse information
$spouseQuery = $pdo->prepare("SELECT * FROM spouses WHERE person_id=?");
$spouseQuery->execute([$id]);
$spouse = $spouseQuery->fetch();
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <title>Update Nawarkhel Family History</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
  <!-- Add Bootstrap JS and its dependencies -->
  <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.11.8/dist/umd/popper.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.min.js"></script>
</head>
<body class="bg-light">
<div class="container py-4">
  <h1 class="mb-3">✏️ Update Family History Record</h1>

  <form class="card p-4" method="post" action="update_submit.php?id=<?= $id ?>" enctype="multipart/form-data">

    <!-- Photo -->
    <div class="mb-3">
      <label class="form-label">Photo</label>
      <?php if ($person['photo_path']): ?>
        <div><img src="<?= htmlspecialchars($person['photo_path']) ?>" alt="photo" style="max-height:100px"></div>
      <?php endif; ?>
      <input type="file" class="form-control" name="photo" accept="image/*">
    </div>

    <!-- Personal Info -->
    <div class="row g-3">
      <div class="col-md-6"><label class="form-label">Full Name</label><input name="full_name" value="<?= htmlspecialchars($person['full_name']) ?>" class="form-control"></div>
      <div class="col-md-3"><label class="form-label">Father’s Name</label><input name="father_name" value="<?= htmlspecialchars($person['father_name']) ?>" class="form-control"></div>
      <div class="col-md-3"><label class="form-label">Grandfather’s Name</label><input name="grandfather_name" value="<?= htmlspecialchars($person['grandfather_name']) ?>" class="form-control"></div>
      <div class="col-md-3"><label class="form-label">Date of Birth</label><input type="date" name="dob" value="<?= $person['dob'] ?>" class="form-control"></div>
      <div class="col-md-3"><label class="form-label">Place of Birth</label><input name="pob" value="<?= htmlspecialchars($person['place_of_birth']) ?>" class="form-control"></div>
      <div class="col-md-3"><label class="form-label">CNIC</label><input name="cnic" value="<?= htmlspecialchars($person['cnic']) ?>" class="form-control"></div>
      <div class="col-md-3"><label class="form-label">Gender</label>
        <select name="gender" class="form-select">
          <option <?= $person['gender']=='Male'?'selected':'' ?>>Male</option>
          <option <?= $person['gender']=='Female'?'selected':'' ?>>Female</option>
        </select>
      </div>
      <div class="col-md-3"><label class="form-label">Blood Group</label><input name="blood_group" value="<?= htmlspecialchars($person['blood_group']) ?>" class="form-control"></div>
      <div class="col-md-3"><label class="form-label">Religion/Sect</label><input name="religion_sect" value="<?= htmlspecialchars($person['religion_sect']) ?>" class="form-control"></div>
      <div class="col-md-3"><label class="form-label">Marital Status</label>
        <select name="marital_status" class="form-select">
          <option <?= $person['marital_status']=='Married'?'selected':'' ?>>Married</option>
          <option <?= $person['marital_status']=='Single'?'selected':'' ?>>Single</option>
          <option <?= $person['marital_status']=='Widower'?'selected':'' ?>>Widower</option>
        </select>
      </div>
      <div class="col-md-3"><label class="form-label">Village</label>
        <select name="village_id" class="form-select">
          <option value="">Select…</option>
          <?php foreach($villages as $v): ?>
            <option value="<?= $v['id'] ?>" <?= $person['village_id']==$v['id']?'selected':'' ?>><?= htmlspecialchars($v['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-9"><label class="form-label">Current Address</label><input name="current_address" value="<?= htmlspecialchars($person['current_address']) ?>" class="form-control"></div>
      <div class="col-md-3"><label class="form-label">Contact No.</label><input name="contact_no" value="<?= htmlspecialchars($person['contact_no']) ?>" class="form-control"></div>
      <div class="col-md-3"><label class="form-label">Email</label><input type="email" name="email" value="<?= htmlspecialchars($person['email']) ?>" class="form-control"></div>
    </div>

    <!-- Education -->
    <div class="mt-3">
      <h5>Education</h5>
      <?php foreach($edu as $e): ?>
        <label class="me-2"><input type="checkbox" name="education_levels[]" value="<?= $e['id'] ?>" <?= in_array($e['id'],$personEdu)?'checked':'' ?>> <?= htmlspecialchars($e['name']) ?></label>
      <?php endforeach; ?>
    </div>

    <!-- Occupations -->
    <div class="mt-3">
      <h5>Occupation</h5>
      <?php foreach($occs as $o): ?>
        <label class="me-2"><input type="checkbox" name="occupations[]" value="<?= $o['id'] ?>" <?= in_array($o['id'],$personOcc)?'checked':'' ?>> <?= htmlspecialchars($o['name']) ?></label>
      <?php endforeach; ?>
    </div>

    <!-- Spouse Information -->
    <div class="mt-4">
      <h5>Spouse Information</h5>
      <div class="row g-3">
        <div class="col-md-6">
          <label class="form-label">Spouse Full Name</label>
          <input name="spouse_full_name" value="<?= htmlspecialchars($spouse['full_name'] ?? '') ?>" class="form-control">
        </div>
        <div class="col-md-6">
          <label class="form-label">Spouse Father's Name</label>
          <input name="spouse_father_name" value="<?= htmlspecialchars($spouse['father_name'] ?? '') ?>" class="form-control">
        </div>
        <div class="col-md-3">
          <label class="form-label">Date of Birth</label>
          <input type="date" name="spouse_dob" value="<?= $spouse['dob'] ?? '' ?>" class="form-control">
        </div>
        <div class="col-md-3">
          <label class="form-label">Education</label>
          <input name="spouse_education" value="<?= htmlspecialchars($spouse['education'] ?? '') ?>" class="form-control">
        </div>
        <div class="col-md-3">
          <label class="form-label">Occupation</label>
          <input name="spouse_occupation" value="<?= htmlspecialchars($spouse['occupation'] ?? '') ?>" class="form-control">
        </div>
        <div class="col-md-3">
          <label class="form-label">Marriage Date</label>
          <input type="date" name="spouse_marriage_date" value="<?= $spouse['marriage_date'] ?? '' ?>" class="form-control">
        </div>
        <div class="col-md-6">
          <label class="form-label">Spouse Village</label>
          <input name="spouse_village" value="<?= htmlspecialchars($spouse['sp_village'] ?? '') ?>" class="form-control">
        </div>
      </div>
    </div>

    <!-- Children Information -->
    <div class="mt-4 card">
      <div class="card-header bg-white">
        <div class="d-flex justify-content-between align-items-center">
          <h5 class="mb-0">
            <i class="bi bi-people-fill me-2"></i>Children Information
          </h5>
          <button type="button" class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#childModal">
            <i class="bi bi-plus-lg me-1"></i>Add Child
          </button>
        </div>
      </div>
      <div class="card-body">
        <div class="table-responsive">
          <table class="table table-hover" id="childrenTable">
            <thead>
              <tr>
                <th>Full Name</th>
                <th>Gender</th>
                <th>Date of Birth</th>
                <th>Age Group</th>
                <th>Education</th>
                <th>Occupation</th>
                <th>Marital Status</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php
              // Fetch existing children
              $childrenQuery = $pdo->prepare("SELECT * FROM children WHERE person_id = ? ORDER BY id");
              $childrenQuery->execute([$id]);
              $children = $childrenQuery->fetchAll();
              
              foreach($children as $child): ?>
                <tr data-child-id="<?= $child['id'] ?>">
                  <td><?= htmlspecialchars($child['name']) ?></td>
                  <td><?= htmlspecialchars($child['gender']) ?></td>
                  <td><?= $child['dob'] ?></td>
                  <td><?= htmlspecialchars($child['age_group']) ?></td>
                  <td><?= htmlspecialchars($child['education']) ?></td>
                  <td><?= htmlspecialchars($child['occupation']) ?></td>
                  <td><?= htmlspecialchars($child['marital_status']) ?></td>
                  <td>
                    <button type="button" class="btn btn-sm btn-primary edit-child" data-bs-toggle="modal" data-bs-target="#childModal">
                      <i class="bi bi-pencil"></i>
                    </button>
                    <button type="button" class="btn btn-sm btn-danger delete-child">
                      <i class="bi bi-trash"></i>
                    </button>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- Child Modal -->
    <div class="modal fade" id="childModal" tabindex="-1">
      <div class="modal-dialog">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title" id="childModalTitle">Add New Child</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
          </div>
          <div class="modal-body">
            <form id="childForm">
              <input type="hidden" id="childId">
              <div class="mb-3">
                <label class="form-label">Full Name</label>
                <input type="text" class="form-control" id="childName" required>
              </div>
              <div class="mb-3">
                <label class="form-label">Gender</label>
                <select class="form-select" id="childGender" required>
                  <option value="Male">Male</option>
                  <option value="Female">Female</option>
                </select>
              </div>
              <div class="mb-3">
                <label class="form-label">Date of Birth</label>
                <input type="date" class="form-control" id="childDob" required>
              </div>
              <div class="mb-3">
                <label class="form-label">Age Group</label>
                <select class="form-select" id="childAgeGroup" required>
                  <option value="0-5">0-5 years</option>
                  <option value="6-12">6-12 years</option>
                  <option value="13-18">13-18 years</option>
                  <option value="18+">18+ years</option>
                </select>
              </div>
              <div class="mb-3">
                <label class="form-label">Education</label>
                <input type="text" class="form-control" id="childEducation">
              </div>
              <div class="mb-3">
                <label class="form-label">Occupation</label>
                <input type="text" class="form-control" id="childOccupation">
              </div>
              <div class="mb-3">
                <label class="form-label">Marital Status</label>
                <select class="form-select" id="childMaritalStatus" required>
                  <option value="Single">Single</option>
                  <option value="Married">Married</option>
                </select>
              </div>
            </form>
          </div>
          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
            <button type="button" class="btn btn-primary" id="saveChild">Save</button>
          </div>
        </div>
      </div>
    </div>
      </div>
    </div>

    <div class="mt-4"><button class="btn btn-primary">Update Record</button></div>

    <!-- Child Entry Template (Hidden) -->
    <template id="childTemplate">
      <div class="child-entry card mb-3" data-child-id="">
        <div class="card-body">
          <div class="row g-3">
            <div class="col-md-4">
              <label class="form-label">Full Name</label>
              <input type="text" class="form-control child-name">
            </div>
            <div class="col-md-2">
              <label class="form-label">Gender</label>
              <select class="form-select child-gender">
                <option value="Male">Male</option>
                <option value="Female">Female</option>
              </select>
            </div>
            <div class="col-md-2">
              <label class="form-label">Date of Birth</label>
              <input type="date" class="form-control child-dob">
            </div>
            <div class="col-md-2">
              <label class="form-label">Age Group</label>
              <select class="form-select child-age-group">
                <option value="0-5">0-5 years</option>
                <option value="6-12">6-12 years</option>
                <option value="13-18">13-18 years</option>
                <option value="18+">18+ years</option>
              </select>
            </div>
            <div class="col-md-3">
              <label class="form-label">Education</label>
              <input type="text" class="form-control child-education">
            </div>
            <div class="col-md-3">
              <label class="form-label">Occupation</label>
              <input type="text" class="form-control child-occupation">
            </div>
            <div class="col-md-3">
              <label class="form-label">Marital Status</label>
              <select class="form-select child-marital-status">
                <option value="Single">Single</option>
                <option value="Married">Married</option>
              </select>
            </div>
            <div class="col-md-2">
              <label class="form-label">&nbsp;</label>
              <button type="button" class="btn btn-danger form-control delete-child">Delete</button>
            </div>
          </div>
        </div>
      </div>
    </template>
  </form>
</div>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const personId = <?= $id ?>;
    const childForm = document.getElementById('childForm');
    const saveChildBtn = document.getElementById('saveChild');
    const childModal = document.getElementById('childModal');
    const modalTitle = document.getElementById('childModalTitle');
    const childrenTable = document.getElementById('childrenTable');
    
    // Initialize Bootstrap Modal
    let modal;
    if (typeof bootstrap !== 'undefined') {
        modal = new bootstrap.Modal(childModal);
    } else {
        console.error('Bootstrap is not loaded properly');
    }

    // Reset form when modal is closed
    childModal.addEventListener('hidden.bs.modal', function() {
        childForm.reset();
        document.getElementById('childId').value = '';
        modalTitle.textContent = 'Add New Child';
    });

    // Event delegation for edit and delete buttons
    childrenTable.addEventListener('click', function(e) {
        const target = e.target.closest('button');
        if (!target) return;

        const row = target.closest('tr');
        const childId = row.dataset.childId;

        if (target.classList.contains('edit-child')) {
            modalTitle.textContent = 'Edit Child';
            document.getElementById('childId').value = childId;

            fetch('update_child_ajax.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    action: 'get',
                    childId: childId,
                    personId: personId
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const child = data.child;
                    document.getElementById('childId').value = child.id;
                    document.getElementById('childName').value = child.name;
                    document.getElementById('childGender').value = child.gender;
                    document.getElementById('childDob').value = child.dob;
                    document.getElementById('childAgeGroup').value = child.age_group;
                    document.getElementById('childEducation').value = child.education;
                    document.getElementById('childOccupation').value = child.occupation;
                    document.getElementById('childMaritalStatus').value = child.marital_status;
                } else {
                    alert('Error: ' + data.message);
                }
            });
        } else if (target.classList.contains('delete-child')) {
            if (confirm('Are you sure you want to delete this child record?')) {
                fetch('update_child_ajax.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        action: 'delete',
                        childId: childId,
                        personId: personId
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        row.remove();
                    } else {
                        alert('Error: ' + data.message);
                    }
                });
            }
        }
    });

    // Save child data
    saveChildBtn.addEventListener('click', function() {
        const childForm = document.getElementById('childForm');
        const childId = document.getElementById('childId').value;
        const childName = document.getElementById('childName').value;
        const childGender = document.getElementById('childGender').value;
        const childDob = document.getElementById('childDob').value;
        const childAgeGroup = document.getElementById('childAgeGroup').value;
        const childEducation = document.getElementById('childEducation').value;
        const childOccupation = document.getElementById('childOccupation').value;
        const childMaritalStatus = document.getElementById('childMaritalStatus').value;

        // Validate required fields
        if (!childName || !childGender || !childDob || !childAgeGroup || !childMaritalStatus) {
            alert('Please fill in all required fields');
            return;
        }
        const childData = {
            action: childId ? 'update' : 'create',
            childId: childId || null,
            personId: personId,
            name: childName,
            gender: childGender,
            dob: childDob,
            ageGroup: childAgeGroup,
            education: childEducation,
            occupation: childOccupation,
            maritalStatus: childMaritalStatus
        };

        fetch('update_child_ajax.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify(childData)
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                if (childId) {
                    // Update existing row
                    updateTableRow(childId, childData);
                } else {
                    // Add new row
                    addTableRow(data.child);
                }
                if (typeof bootstrap !== 'undefined') {
                    const modalInstance = bootstrap.Modal.getInstance(childModal);
                    if (modalInstance) {
                        modalInstance.hide();
                    }
                } else {
                    childModal.style.display = 'none';
                    document.body.classList.remove('modal-open');
                    const modalBackdrop = document.querySelector('.modal-backdrop');
                    if (modalBackdrop) {
                        modalBackdrop.remove();
                    }
                }
                // Clear form after successful save
                childForm.reset();
            } else {
                alert('Error: ' + data.message);
            }
        });
    });

    function updateTableRow(childId, data) {
        const row = document.querySelector(`tr[data-child-id="${childId}"]`);
        if (row) {
            row.cells[0].textContent = data.name;
            row.cells[1].textContent = data.gender;
            row.cells[2].textContent = data.dob;
            row.cells[3].textContent = data.ageGroup;
            row.cells[4].textContent = data.education;
            row.cells[5].textContent = data.occupation;
            row.cells[6].textContent = data.maritalStatus;
        }
    }

    function addTableRow(child) {
        const tbody = document.querySelector('#childrenTable tbody');
        const row = tbody.insertRow();
        row.dataset.childId = child.id;
        
        row.innerHTML = `
            <td>${escapeHtml(child.name)}</td>
            <td>${escapeHtml(child.gender)}</td>
            <td>${child.dob}</td>
            <td>${escapeHtml(child.age_group)}</td>
            <td>${escapeHtml(child.education || '')}</td>
            <td>${escapeHtml(child.occupation || '')}</td>
            <td>${escapeHtml(child.marital_status)}</td>
            <td>
                <button type="button" class="btn btn-sm btn-primary edit-child" data-bs-toggle="modal" data-bs-target="#childModal">
                    <i class="bi bi-pencil"></i>
                </button>
                <button type="button" class="btn btn-sm btn-danger delete-child">
                    <i class="bi bi-trash"></i>
                </button>
            </td>
        `;
    }

    function escapeHtml(unsafe) {
        if (!unsafe) return '';
        return unsafe
            .replace(/&/g, "&amp;")
            .replace(/</g, "&lt;")
            .replace(/>/g, "&gt;")
            .replace(/"/g, "&quot;")
            .replace(/'/g, "&#039;");
    }
});
</script>
</body>
</html>
