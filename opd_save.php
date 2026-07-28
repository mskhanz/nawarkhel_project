<?php
/**
 * OPD Patient Save Handler
 * Processes the patient registration form and saves to database
 */

require_once __DIR__ . '/db.php';

// Only accept POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: opd_register.php');
    exit;
}

/**
 * Sanitize string input
 */
function sanitize($value) {
    if ($value === null || $value === '') return null;
    return trim(htmlspecialchars(strip_tags($value), ENT_QUOTES, 'UTF-8'));
}

/**
 * Validate CNIC format
 */
function validateCnic($cnic) {
    if (empty($cnic)) return true; // Optional
    return preg_match('/^\d{5}-\d{7}-\d{1}$/', $cnic);
}

/**
 * Validate age
 */
function validateAge($age) {
    if ($age === null || $age === '') return true; // Optional
    $age = intval($age);
    return $age > 0 && $age <= 150;
}

/**
 * Compress and resize image
 * @param string $sourcePath - Path to source image
 * @param string $destPath - Path to save compressed image
 * @param int $maxFileSize - Maximum file size in bytes
 * @param int $maxWidth - Maximum width in pixels
 * @return bool
 */
function compressImage($sourcePath, $destPath, $maxFileSize = 200000, $maxWidth = 800) {
    $imageInfo = getimagesize($sourcePath);
    if ($imageInfo === false) return false;
    
    $mime = $imageInfo['mime'];
    $width = $imageInfo[0];
    $height = $imageInfo[1];
    
    // Create image resource based on type
    switch ($mime) {
        case 'image/jpeg':
        case 'image/jpg':
            $source = imagecreatefromjpeg($sourcePath);
            break;
        case 'image/png':
            $source = imagecreatefrompng($sourcePath);
            break;
        default:
            return false;
    }
    
    if (!$source) return false;
    
    // Calculate new dimensions if needed
    if ($width > $maxWidth) {
        $newWidth = $maxWidth;
        $newHeight = intval($height * ($maxWidth / $width));
    } else {
        $newWidth = $width;
        $newHeight = $height;
    }
    
    // Create new image
    $resized = imagecreatetruecolor($newWidth, $newHeight);
    
    // Preserve transparency for PNG
    if ($mime === 'image/png') {
        imagealphablending($resized, false);
        imagesavealpha($resized, true);
        $transparent = imagecolorallocatealpha($resized, 255, 255, 255, 127);
        imagefilledrectangle($resized, 0, 0, $newWidth, $newHeight, $transparent);
    }
    
    // Resize
    imagecopyresampled($resized, $source, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
    
    // Save with compression - start with quality 85 and reduce if needed
    $quality = 85;
    $tempPath = $destPath . '.tmp';
    
    do {
        if ($mime === 'image/png') {
            // PNG compression level (0-9, 9 is max compression)
            $pngQuality = intval((100 - $quality) / 10);
            imagepng($resized, $tempPath, $pngQuality);
        } else {
            imagejpeg($resized, $tempPath, $quality);
        }
        
        $fileSize = filesize($tempPath);
        $quality -= 10;
        
    } while ($fileSize > $maxFileSize && $quality > 10);
    
    // Move temp to final
    rename($tempPath, $destPath);
    
    // Clean up
    imagedestroy($source);
    imagedestroy($resized);
    
    return true;
}

/**
 * Handle file upload with compression
 */
function handleImageUpload($fileKey, $uploadDir, $maxSize, $prefix) {
    if (empty($_FILES[$fileKey]['name']) || $_FILES[$fileKey]['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    
    $file = $_FILES[$fileKey];
    
    // Check for upload errors
    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException("File upload error: " . $file['error']);
    }
    
    // Validate file type
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = $finfo->file($file['tmp_name']);
    $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png'];
    
    if (!in_array($mimeType, $allowedTypes)) {
        throw new RuntimeException("Invalid file type. Only JPG and PNG allowed.");
    }
    
    // Check original file size (max 5MB before compression)
    if ($file['size'] > 5 * 1024 * 1024) {
        throw new RuntimeException("File too large. Maximum 5MB allowed.");
    }
    
    // Create directory if not exists
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }
    
    // Generate unique filename
    $ext = ($mimeType === 'image/png') ? 'png' : 'jpg';
    $filename = $prefix . '_' . date('Ymd_His') . '_' . uniqid() . '.' . $ext;
    $destPath = $uploadDir . '/' . $filename;
    
    // Compress and save
    if (!compressImage($file['tmp_name'], $destPath, $maxSize)) {
        throw new RuntimeException("Failed to process image.");
    }
    
    // Return relative path for database
    return str_replace(UPLOAD_DIR . '/', 'uploads/', $destPath);
}

/**
 * Generate unique patient number
 * Format: OPD-YYYYMMDD-XXXX
 */
function generatePatientNumber($pdo) {
    $today = date('Ymd');
    $prefix = "OPD-{$today}-";
    
    // Get the last sequence number for today
    $stmt = $pdo->prepare("
        SELECT patient_number 
        FROM opd_patients 
        WHERE patient_number LIKE ? 
        ORDER BY patient_number DESC 
        LIMIT 1
    ");
    $stmt->execute([$prefix . '%']);
    $last = $stmt->fetchColumn();
    
    if ($last) {
        // Extract sequence number and increment
        $seq = intval(substr($last, -4)) + 1;
    } else {
        $seq = 1;
    }
    
    return $prefix . str_pad($seq, 4, '0', STR_PAD_LEFT);
}

// Main processing
try {
    // Validate required fields
    $name = sanitize($_POST['name'] ?? '');
    if (empty($name)) {
        throw new RuntimeException("Patient name is required.");
    }
    
    // Validate optional fields
    $fatherHusbandName = sanitize($_POST['father_husband_name'] ?? '');
    $age = $_POST['age'] ?? '';
    $cnic = sanitize($_POST['cnic'] ?? '');
    $address = sanitize($_POST['address'] ?? '');
    
    // Age validation
    if ($age !== '' && !validateAge($age)) {
        throw new RuntimeException("Age must be a positive number (1-150).");
    }
    $age = ($age !== '') ? intval($age) : null;
    
    // CNIC validation
    if (!validateCnic($cnic)) {
        throw new RuntimeException("Invalid CNIC format. Use XXXXX-XXXXXXX-X");
    }
    $cnic = $cnic ?: null;
    
    // Process uploads
    $cnicImagePath = handleImageUpload(
        'cnic_image', 
        UPLOAD_DIR . '/opd/cnic', 
        200 * 1024,  // 200KB max
        'cnic'
    );
    
    $patientImagePath = handleImageUpload(
        'patient_image', 
        UPLOAD_DIR . '/opd/patient', 
        150 * 1024,  // 150KB max
        'patient'
    );
    
    // Generate patient number
    $patientNumber = generatePatientNumber($pdo);
    
    // Get current user ID if logged in
    $createdBy = $_SESSION['user']['id'] ?? null;
    
    // Insert into database
    $stmt = $pdo->prepare("
        INSERT INTO opd_patients (
            patient_number, name, father_husband_name, age, cnic, 
            cnic_image, patient_image, address, created_by, status
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'Active')
    ");
    
    $stmt->execute([
        $patientNumber,
        $name,
        $fatherHusbandName ?: null,
        $age,
        $cnic,
        $cnicImagePath,
        $patientImagePath,
        $address ?: null,
        $createdBy
    ]);
    
    $patientId = $pdo->lastInsertId();
    
    // Redirect to slip preview
    header("Location: opd_slip.php?id={$patientId}&new=1");
    exit;
    
} catch (Exception $e) {
    // Log error for debugging
    error_log("OPD Registration Error: " . $e->getMessage());
    
    // Redirect back with error message
    $errorMsg = urlencode($e->getMessage());
    header("Location: opd_register.php?error={$errorMsg}");
    exit;
}
