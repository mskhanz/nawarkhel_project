<?php
include 'header.php';
include 'db.php';

// Initialize error/success messages
$message = isset($_SESSION['message']) ? $_SESSION['message'] : '';
$error = isset($_SESSION['error']) ? $_SESSION['error'] : '';
unset($_SESSION['message'], $_SESSION['error']);
?>

<div class="container mt-4">
    <div class="card">
        <div class="card-header bg-primary text-white">
            <h4 class="mb-0">Advanced Search</h4>
        </div>
        <div class="card-body">
            <?php if ($error): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
            <?php if ($message): ?>
                <div class="alert alert-success"><?= htmlspecialchars($message) ?></div>
            <?php endif; ?>
            
            <form action="search_process.php" method="POST" id="searchForm">
                <div class="row g-3">
                   <!-- <div class="col-md-6">
                        <div class="form-group">
                            <label for="search_id">ID</label>
                            <input type="text" name="search_id" id="search_id" class="form-control" 
                                   placeholder="Enter ID" value="<?= htmlspecialchars($_GET['search_id'] ?? '') ?>">
                        </div>
                    </div>-->
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="search_cnic">CNIC</label>
                            <input type="text" name="search_cnic" id="search_cnic" class="form-control" required
                                   placeholder="Enter CNIC (e.g., 12345-1234567-1)" 
                                   pattern="\d{5}-\d{7}-\d{1}"
                                   value="<?= htmlspecialchars($_GET['search_cnic'] ?? '') ?>">
                            <small class="text-muted">Format: 12345-1234567-1</small>
                        </div>
                    </div>
                    <?php /* Commented out other search parameters
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="search_full_name">Full Name</label>
                            <input type="text" name="search_full_name" id="search_full_name" class="form-control" 
                                   placeholder="Enter Full Name" value="<?= htmlspecialchars($_GET['search_full_name'] ?? '') ?>">
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="search_father_name">Father's Name</label>
                            <input type="text" name="search_father_name" id="search_father_name" class="form-control" 
                                   placeholder="Enter Father's Name" value="<?= htmlspecialchars($_GET['search_father_name'] ?? '') ?>">
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="search_grandfather_name">Grandfather's Name</label>
                            <input type="text" name="search_grandfather_name" id="search_grandfather_name" class="form-control" 
                                   placeholder="Enter Grandfather's Name" value="<?= htmlspecialchars($_GET['search_grandfather_name'] ?? '') ?>">
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="search_contact">Contact No</label>
                            <input type="text" name="search_contact" id="search_contact" class="form-control" 
                                   placeholder="Enter Contact Number" value="<?= htmlspecialchars($_GET['contact_no'] ?? '') ?>">
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="search_dob">Date of Birth</label>
                            <input type="date" name="search_dob" id="search_dob" class="form-control" 
                                   value="<?= htmlspecialchars($_GET['dob'] ?? '') ?>">
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="search_gender">Gender</label>
                            <select name="search_gender" id="search_gender" class="form-control">
                                <option value="">Select Gender</option>
                                <option value="Male">Male</option>
                                <option value="Female">Female</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="search_blood_group">Blood Group</label>
                            <select name="search_blood_group" id="search_blood_group" class="form-control">
                                <option value="">Select Blood Group</option>
                                <option value="A+">A+</option>
                                <option value="A-">A-</option>
                                <option value="B+">B+</option>
                                <option value="B-">B-</option>
                                <option value="AB+">AB+</option>
                                <option value="AB-">AB-</option>
                                <option value="O+">O+</option>
                                <option value="O-">O-</option>
                            </select>
                        </div>
                    </div>
                    */ ?>
                </div>

                <div class="mt-4">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-search"></i> Search
                    </button>
                    <button type="button" class="btn btn-secondary" onclick="clearForm()">
                        <i class="fas fa-undo"></i> Clear
                    </button>
                    <a href="index.php" class="btn btn-outline-secondary">
                        <i class="fas fa-arrow-left"></i> Back
                    </a>
                </div>
            </form>
        </div>
    </div>

    <!-- Search Results Section -->
    <div id="searchResults" class="mt-4">
        <?php if (isset($_SESSION['search_results'])): ?>
            <div class="card">
                <div class="card-header bg-success text-white">
                    <h5 class="mb-0">Search Results</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped table-hover">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>CNIC</th>
                                    <th>Full Name</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($_SESSION['search_results'] as $result): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($result['id']) ?></td>
                                        <td><?= htmlspecialchars($result['cnic']) ?></td>
                                        <td><?= htmlspecialchars($result['full_name']) ?></td>
                                        <td>
                                            <a href="user_view.php?id=<?= $result['id'] ?>" 
                                               class="btn btn-sm btn-primary">
                                                <i class="fas fa-eye"></i> View
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <?php unset($_SESSION['search_results']); ?>
        <?php endif; ?>
    </div>
</div>

<!-- Add Font Awesome for icons -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">

<script>
function clearForm() {
    document.getElementById('searchForm').reset();
}

// Add CNIC format validation
document.getElementById('search_cnic').addEventListener('input', function(e) {
    let value = e.target.value.replace(/\D/g, '');
    if (value.length > 13) value = value.substr(0, 13);
    
    if (value.length >= 5) value = value.substr(0, 5) + '-' + value.substr(5);
    if (value.length >= 13) value = value.substr(0, 13) + '-' + value.substr(13);
    
    e.target.value = value;
});
</script>

<?php include 'footer.php'; ?>