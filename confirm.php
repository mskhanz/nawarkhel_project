<?php
require __DIR__ . '/db.php';

// Helper to safely query lookup tables
function safeQuery($pdo, $sql) {
    try {
        return $pdo->query($sql)->fetchAll();
    } catch (Throwable $e) {
        return [];
    }
}
include 'header.php';
$villages = safeQuery($pdo, "SELECT id,name FROM villages ORDER BY name");
$edu      = safeQuery($pdo, "SELECT id,name FROM education_levels ORDER BY id");
$specs    = safeQuery($pdo, "SELECT id,name FROM specializations ORDER BY id");
$occs     = safeQuery($pdo, "SELECT id,name FROM occupations ORDER BY id");
?>

<!doctype html><html><head><meta charset='utf-8'><link href='https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css' rel='stylesheet'><title>Submitted</title></head><body class='bg-light'>
    <div class='container py-5'>
        <div class='alert alert-success'>
            <h4 class='alert-heading'>Saved!</h4>
            <p>Application ID: <?php echo $_GET['id'] ?? '' ?><strong></strong> has been recorded.</p><hr>
            <a class='btn btn-primary' href='index.php'>Submit another</a>
        </div>
    
    
    
    
    
    
    
    
    
    
    </div></body></html>
    <?php include 'footer.php'; ?>