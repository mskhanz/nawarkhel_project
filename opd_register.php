<?php
$page_title = "OPD Patient Registration";
require_once __DIR__ . '/header.php';

// Flash messages
$success = $_GET['success'] ?? '';
$error = $_GET['error'] ?? '';
?>

<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-12 col-lg-8">
            <div class="card shadow-sm">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0"><i class="bi bi-person-plus me-2"></i>OPD Patient Registration</h5>
                </div>
                <div class="card-body">
                    <?php if ($error): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <?= htmlspecialchars($error) ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <form id="opdForm" action="opd_save.php" method="POST" enctype="multipart/form-data" novalidate>
                        
                        <!-- Patient Name -->
                        <div class="mb-3">
                            <label for="name" class="form-label">Patient Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control form-control-lg" id="name" name="name" required 
                                   placeholder="Enter patient's full name" autofocus>
                            <div class="invalid-feedback">Patient name is required.</div>
                        </div>

                        <!-- Father/Husband Name -->
                        <div class="mb-3">
                            <label for="father_husband_name" class="form-label">Father / Husband Name</label>
                            <input type="text" class="form-control" id="father_husband_name" name="father_husband_name" 
                                   placeholder="Enter father's or husband's name">
                        </div>

                        <!-- Age -->
                        <div class="mb-3">
                            <label for="age" class="form-label">Age</label>
                            <input type="number" class="form-control" id="age" name="age" min="0" max="150" 
                                   placeholder="Enter age in years" inputmode="numeric">
                            <div class="invalid-feedback">Please enter a valid positive number.</div>
                        </div>

                        <!-- CNIC -->
                        <div class="mb-3">
                            <label for="cnic" class="form-label">CNIC Number</label>
                            <input type="text" class="form-control" id="cnic" name="cnic" 
                                   placeholder="XXXXX-XXXXXXX-X" maxlength="15" inputmode="numeric">
                            <div class="form-text">Format: 12345-1234567-1</div>
                            <div class="invalid-feedback">Invalid CNIC format. Use XXXXX-XXXXXXX-X</div>
                        </div>

                        <!-- CNIC Image -->
                        <div class="mb-3">
                            <label for="cnic_image" class="form-label">CNIC Image</label>
                            <div class="d-grid gap-2 d-sm-flex">
                                <button type="button" class="btn btn-outline-primary flex-fill" onclick="openCnicCamera()">
                                    <i class="bi bi-camera me-2"></i>Take Photo
                                </button>
                                <button type="button" class="btn btn-outline-secondary flex-fill" onclick="openCnicGallery()">
                                    <i class="bi bi-folder2-open me-2"></i>Choose File
                                </button>
                            </div>
                            <!-- Hidden file inputs -->
                            <input type="file" class="d-none" id="cnic_camera" name="cnic_image" 
                                   accept="image/jpeg,image/jpg,image/png" capture="environment">
                            <input type="file" class="d-none" id="cnic_gallery" 
                                   accept="image/jpeg,image/jpg,image/png">
                            <div class="form-text mt-2">JPG, PNG only (max 5MB). Will be compressed automatically.</div>
                            <div class="invalid-feedback">Please select a valid image file.</div>
                            <div id="cnic_preview" class="mt-2"></div>
                        </div>

                        <!-- Patient Picture -->
                        <div class="mb-3">
                            <label for="patient_image" class="form-label">Patient Picture</label>
                            <div class="d-grid gap-2 d-sm-flex">
                                <button type="button" class="btn btn-outline-primary flex-fill" onclick="openPatientCamera()">
                                    <i class="bi bi-camera me-2"></i>Take Photo
                                </button>
                                <button type="button" class="btn btn-outline-secondary flex-fill" onclick="openPatientGallery()">
                                    <i class="bi bi-folder2-open me-2"></i>Choose File
                                </button>
                            </div>
                            <!-- Hidden file inputs -->
                            <input type="file" class="d-none" id="patient_camera" name="patient_image" 
                                   accept="image/jpeg,image/jpg,image/png" capture="user">
                            <input type="file" class="d-none" id="patient_gallery" 
                                   accept="image/jpeg,image/jpg,image/png">
                            <div class="form-text mt-2">JPG, PNG only (max 5MB). Will be compressed automatically.</div>
                            <div class="invalid-feedback">Please select a valid image file.</div>
                            <div id="patient_preview" class="mt-2"></div>
                        </div>

                        <!-- Address -->
                        <div class="mb-4">
                            <label for="address" class="form-label">Address</label>
                            <textarea class="form-control" id="address" name="address" rows="3" 
                                      placeholder="Enter patient's address"></textarea>
                        </div>

                        <!-- Submit -->
                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary btn-lg" id="submitBtn">
                                <i class="bi bi-check-circle me-2"></i>Register Patient
                            </button>
                            <a href="opd_list.php" class="btn btn-outline-secondary">
                                <i class="bi bi-list me-2"></i>View All Patients
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
/* Mobile-friendly enhancements */
@media (max-width: 576px) {
    .form-control-lg {
        font-size: 1rem;
        padding: 0.75rem 1rem;
    }
    .btn-lg {
        padding: 0.75rem 1rem;
        font-size: 1rem;
    }
    .card-body {
        padding: 1rem;
    }
    
    /* Mobile image capture buttons */
    .d-grid .btn {
        padding: 0.75rem 1rem;
        font-size: 0.95rem;
        margin-bottom: 0.5rem;
    }
}

.preview-img {
    max-width: 150px;
    max-height: 150px;
    border-radius: 8px;
    border: 2px solid #dee2e6;
}

/* Image capture buttons styling */
.btn-outline-primary {
    border-color: #0066cc;
    color: #0066cc;
}

.btn-outline-primary:hover {
    background-color: #0066cc;
    border-color: #0066cc;
    transform: translateY(-1px);
    box-shadow: 0 2px 4px rgba(0,102,204,0.2);
}

.btn-outline-secondary:hover {
    transform: translateY(-1px);
    box-shadow: 0 2px 4px rgba(108,117,125,0.2);
}

/* Button icons */
.btn i {
    font-size: 1.1em;
}

/* Preview Container */
.alert-danger.small {
    padding: 0.5rem 0.75rem;
    font-size: 0.875rem;
    margin-bottom: 0;
}

/* Desktop button layout */
@media (min-width: 576px) {
    .d-sm-flex .btn {
        margin-right: 0.5rem;
    }
    .d-sm-flex .btn:last-child {
        margin-right: 0;
    }
}
</style>

<script>
// Functions to handle camera and gallery selection
function openCnicCamera() {
    document.getElementById('cnic_camera').click();
}

function openCnicGallery() {
    document.getElementById('cnic_gallery').click();
}

function openPatientCamera() {
    document.getElementById('patient_camera').click();
}

function openPatientGallery() {
    document.getElementById('patient_gallery').click();
}

document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('opdForm');
    const cnicInput = document.getElementById('cnic');
    const ageInput = document.getElementById('age');
    const submitBtn = document.getElementById('submitBtn');

    // Handle file transfers between camera and gallery inputs
    function setupFileInputSync(cameraId, galleryId, targetName) {
        const cameraInput = document.getElementById(cameraId);
        const galleryInput = document.getElementById(galleryId);
        
        cameraInput.addEventListener('change', function() {
            if (this.files.length > 0) {
                // Transfer file to the actual form input
                const dt = new DataTransfer();
                dt.items.add(this.files[0]);
                cameraInput.files = dt.files;
                cameraInput.name = targetName;
                galleryInput.name = '';
            }
        });
        
        galleryInput.addEventListener('change', function() {
            if (this.files.length > 0) {
                // Transfer file to the actual form input
                const dt = new DataTransfer();
                dt.items.add(this.files[0]);
                galleryInput.files = dt.files;
                galleryInput.name = targetName;
                cameraInput.name = '';
            }
        });
    }

    // Setup file input synchronization
    setupFileInputSync('cnic_camera', 'cnic_gallery', 'cnic_image');
    setupFileInputSync('patient_camera', 'patient_gallery', 'patient_image');

    // CNIC auto-format
    cnicInput.addEventListener('input', function(e) {
        let value = e.target.value.replace(/\D/g, '');
        if (value.length > 13) value = value.slice(0, 13);
        
        let formatted = '';
        if (value.length > 0) {
            formatted = value.slice(0, 5);
            if (value.length > 5) {
                formatted += '-' + value.slice(5, 12);
            }
            if (value.length > 12) {
                formatted += '-' + value.slice(12, 13);
            }
        }
        e.target.value = formatted;
    });

    // CNIC validation
    function validateCnic() {
        const value = cnicInput.value.trim();
        if (value === '') return true; // Optional field
        const pattern = /^\d{5}-\d{7}-\d{1}$/;
        return pattern.test(value);
    }

    // Age validation
    function validateAge() {
        const value = ageInput.value.trim();
        if (value === '') return true; // Optional field
        const age = parseInt(value, 10);
        return !isNaN(age) && age > 0 && age <= 150;
    }

    // Enhanced image preview function
    function setupImagePreview(input1Id, input2Id, previewId) {
        const input1 = document.getElementById(input1Id);
        const input2 = document.getElementById(input2Id);
        const preview = document.getElementById(previewId);
        
        function handleFileChange(input) {
            preview.innerHTML = '';
            if (input.files && input.files[0]) {
                const file = input.files[0];
                
                // Validate file type
                const validTypes = ['image/jpeg', 'image/jpg', 'image/png'];
                if (!validTypes.includes(file.type)) {
                    preview.innerHTML = '<div class="alert alert-danger small py-2">Invalid file type. Use JPG or PNG only.</div>';
                    input.value = '';
                    return;
                }
                
                // Validate file size (5MB max before compression)
                if (file.size > 5 * 1024 * 1024) {
                    preview.innerHTML = '<div class="alert alert-danger small py-2">File too large. Maximum 5MB allowed.</div>';
                    input.value = '';
                    return;
                }
                
                const reader = new FileReader();
                reader.onload = function(e) {
                    const img = document.createElement('img');
                    img.src = e.target.result;
                    img.className = 'preview-img shadow-sm';
                    
                    const container = document.createElement('div');
                    container.className = 'text-center';
                    container.appendChild(img);
                    
                    const caption = document.createElement('small');
                    caption.className = 'text-muted d-block mt-1';
                    caption.textContent = 'Image ready for upload';
                    container.appendChild(caption);
                    
                    preview.appendChild(container);
                };
                reader.readAsDataURL(file);
            }
        }
        
        input1.addEventListener('change', () => handleFileChange(input1));
        input2.addEventListener('change', () => handleFileChange(input2));
    }

    setupImagePreview('cnic_camera', 'cnic_gallery', 'cnic_preview');
    setupImagePreview('patient_camera', 'patient_gallery', 'patient_preview');

    // Form validation
    form.addEventListener('submit', function(e) {
        let isValid = true;
        
        // Reset validation states
        form.querySelectorAll('.is-invalid').forEach(el => el.classList.remove('is-invalid'));
        
        // Name required
        const nameInput = document.getElementById('name');
        if (nameInput.value.trim() === '') {
            nameInput.classList.add('is-invalid');
            isValid = false;
        }
        
        // CNIC validation
        if (!validateCnic()) {
            cnicInput.classList.add('is-invalid');
            isValid = false;
        }
        
        // Age validation
        if (!validateAge()) {
            ageInput.classList.add('is-invalid');
            isValid = false;
        }
        
        if (!isValid) {
            e.preventDefault();
            return false;
        }
        
        // Disable button to prevent double submit
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Registering...';
    });
});
</script>

<?php require_once __DIR__ . '/footer.php'; ?>
