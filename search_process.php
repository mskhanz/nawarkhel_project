<?php
include 'db.php';
session_start();

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $search_params = array(
        'id' => isset($_POST['search_id']) ? trim($_POST['search_id']) : '',
        'full_name' => isset($_POST['search_full_name']) ? trim($_POST['search_full_name']) : '',
        'father_name' => isset($_POST['search_father_name']) ? trim($_POST['search_father_name']) : '',
        'grandfather_name' => isset($_POST['search_grandfather_name']) ? trim($_POST['search_grandfather_name']) : '',
        'cnic' => isset($_POST['search_cnic']) ? trim($_POST['search_cnic']) : '',
        'dob' => isset($_POST['search_dob']) ? trim($_POST['search_dob']) : '',
        'gender' => isset($_POST['search_gender']) ? trim($_POST['search_gender']) : '',
        'blood_group' => isset($_POST['search_blood_group']) ? trim($_POST['search_blood_group']) : '',
        'contact_no' => isset($_POST['search_contact']) ? trim($_POST['search_contact']) : ''
    );

    $query = "SELECT id, full_name, father_name, grandfather_name, dob, 
                       place_of_birth, cnic, gender, blood_group, contact_no, 
                       religion_sect, marital_status, email, photo_path, created_at 
              FROM persons 
              WHERE 1=1";
    $params = array();
    
    // Build dynamic query based on provided parameters
    foreach ($search_params as $field => $value) {
        if (!empty($value)) {
            switch ($field) {
                case 'id':
                    $query .= " AND id = ?";
                    $params[] = $value;
                    break;
                case 'cnic':
                    $query .= " AND cnic LIKE ?";
                    $params[] = "%$value%";
                    break;
                case 'full_name':
                case 'father_name':
                case 'grandfather_name':
                    $query .= " AND $field LIKE ?";
                    $params[] = "%$value%";
                    break;
                case 'contact_no':
                    $query .= " AND contact_no LIKE ?";
                    $params[] = "%$value%";
                    break;
                case 'dob':
                    $query .= " AND dob = ?";
                    $params[] = $value;
                    break;
                case 'gender':
                case 'blood_group':
                    $query .= " AND $field = ?";
                    $params[] = $value;
                    break;
            }
        }
    }
    
    // Add sorting
    $query .= " ORDER BY id DESC LIMIT 100";
    
    try {
        $stmt = $pdo->prepare($query);
        $stmt->execute($params);
        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        if ($results) {
            // Store results in session for display
            $_SESSION['search_results'] = $results;
            
            // If only one result, redirect directly to view page
            if (count($results) === 1) {
                header("Location: user_view.php?id=" . $results[0]['id']);
                exit();
            }
            
            // If multiple results, redirect back to search page with results
            $_SESSION['message'] = "Found " . count($results) . " matching records.";
            
            // Redirect back to search page with search parameters
            $redirect_url = "search.php?" . http_build_query($search_params);
            header("Location: $redirect_url");
            exit();
        } else {
            $_SESSION['error'] = "No records found matching your search criteria.";
            $redirect_url = "search.php?" . http_build_query($search_params);
            header("Location: $redirect_url");
            exit();
        }
    } catch (PDOException $e) {
        $_SESSION['error'] = "Error occurred while searching: " . $e->getMessage();
        header("Location: search.php");
        exit();
    }
} else {
    header("Location: search.php");
    exit();
}
?>