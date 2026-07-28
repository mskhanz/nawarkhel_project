<?php
require_once __DIR__ . '/db.php';

if (!isset($_SESSION['user'])) {
    header('Location: login.php');
    exit;
}
// Removed permission check - reports.php is now open to all authenticated users
$page_title = 'Reports';
include 'header.php';

// Check granular permissions for person records
$can_edit_persons = true; // Edit now open to all authenticated users
$can_delete_persons = isset($_SESSION['user']) && $_SESSION['user']['role'] === 'admin'; // Delete only for admin role

// Handle error messages from redirects
$error_message = '';
if (isset($_GET['error'])) {
    switch ($_GET['error']) {
        case 'invalid_id':
            $error_message = 'Invalid person ID provided.';
            break;
        case 'record_not_found':
            $error_message = 'The requested person record was not found.';
            break;
        default:
            $error_message = 'An error occurred.';
    }
}

// Get search query
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$limit = 50; // Records per page
$offset = ($page - 1) * $limit;

$rows = [];
$totalRecords = 0;
$totalPages = 1;

try {
  // Count total records for pagination
  $countQuery = "SELECT COUNT(DISTINCT p.id) as total FROM persons p";
  $params = [];
  
  if (!empty($search)) {
    $countQuery .= " LEFT JOIN villages v ON p.village_id = v.id 
                     WHERE (
                       p.full_name LIKE ? OR 
                       p.contact_no LIKE ? OR 
                       p.current_address LIKE ? OR
                       p.cnic LIKE ? OR
                       v.name LIKE ?
                     )";
    $searchParam = "%$search%";
    $params = [$searchParam, $searchParam, $searchParam, $searchParam, $searchParam];
  }
  
  $countStmt = $pdo->prepare($countQuery);
  $countStmt->execute($params);
  $totalRecords = (int)$countStmt->fetch()['total'];
  $totalPages = $totalRecords > 0 ? ceil($totalRecords / $limit) : 1;
  
  // Optimized query with subqueries for relatives (faster than MAX CASE)
  $query = "
    SELECT 
      p.*,
      v.name AS village,
      TIMESTAMPDIFF(YEAR, p.dob, CURDATE()) AS age,
      (SELECT rv.name FROM relatives rv 
       WHERE rv.person_id = p.id AND rv.relation = '2nd Generation (Father)' LIMIT 1) AS Father,
      (SELECT rv.name FROM relatives rv 
       WHERE rv.person_id = p.id AND (rv.relation = '3rd Generation  (Grandfather)' OR rv.relation = '3rd Generation (Grandfather)') LIMIT 1) AS GrandFather
    FROM persons p
    LEFT JOIN villages v ON p.village_id = v.id
  ";
  
  $params = [];
  
  if (!empty($search)) {
    $query .= " WHERE (
      p.full_name LIKE ? OR 
      p.contact_no LIKE ? OR 
      p.current_address LIKE ? OR
      p.cnic LIKE ? OR
      v.name LIKE ?
    )";
    $searchParam = "%$search%";
    $params = [$searchParam, $searchParam, $searchParam, $searchParam, $searchParam];
  }
  
  $query .= " ORDER BY p.id ASC LIMIT $limit OFFSET $offset";
  
  $stmt = $pdo->prepare($query);
  $stmt->execute($params);
  $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
  $rows = [];
  error_log("Reports.php error: " . $e->getMessage());
  // Uncomment for debugging:
  // echo "<div class='alert alert-danger'>Error: " . htmlspecialchars($e->getMessage()) . "</div>";
}
?>
<style>
  .table > :not(caption) > * > * {
    padding: 0.75rem 0.5rem;
  }
  /* Optimize image rendering */
  .table img {
    image-rendering: -webkit-optimize-contrast;
    image-rendering: crisp-edges;
    will-change: transform;
  }
  .photo-link {
    display: inline-block;
    position: relative;
  }
  /* Only add transition on hover for better performance */
  .photo-link:hover img {
    transition: transform 0.2s ease;
    transform: scale(1.1);
    box-shadow: 0 0 10px rgba(0,0,0,0.15);
  }
  .photo-link:focus {
    outline: none;
  }
  /* Lazy load placeholder */
  img[loading="lazy"] {
    background: #f0f0f0;
  }
  .btn-group > .btn {
    padding: 0.25rem 0.5rem;
  }
  .table th {
    font-weight: 600;
    background-color: #f8f9fa;
  }
  .table tbody tr:hover {
    background-color: #f8f9fa;
  }
</style>

<div class="card shadow-sm border-0">
  <div class="card-header bg-white">
    <div class="d-flex justify-content-between align-items-center">
      <h4 class="mb-0">People Report</h4>
      <a class="btn btn-primary" href="generate_pdf.php?type=people">
        <i class="bi bi-file-pdf me-2"></i>Download PDF
      </a>
    </div>
  </div>
  
  <?php if (!empty($error_message)): ?>
  <div class="alert alert-danger alert-dismissible fade show" role="alert">
    <i class="bi bi-exclamation-triangle me-2"></i>
    <?= htmlspecialchars($error_message) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
  </div>
  <?php endif; ?>
  
  <!-- Search Box -->
  <div class="card-body border-bottom">
    <form method="GET" action="" class="row g-3">
      <div class="col-md-10">
        <div class="input-group">
          <span class="input-group-text"><i class="bi bi-search"></i></span>
          <input type="text" class="form-control" name="search" 
                 placeholder="Search by name, contact, CNIC, address, or village..." 
                 value="<?= htmlspecialchars($search) ?>">
        </div>
      </div>
      <div class="col-md-2">
        <button type="submit" class="btn btn-primary w-100">Search</button>
      </div>
      <?php if (!empty($search)): ?>
        <div class="col-12">
          <div class="d-flex justify-content-between align-items-center">
            <span class="text-muted">Found <?= number_format($totalRecords) ?> result(s) - Page <?= $page ?> of <?= $totalPages ?></span>
            <a href="reports.php" class="btn btn-sm btn-outline-secondary">
              <i class="bi bi-x-circle me-1"></i>Clear Search
            </a>
          </div>
        </div>
      <?php else: ?>
        <div class="col-12">
          <small class="text-muted">Showing <?= count($rows) ?> of <?= number_format($totalRecords) ?> records. Page <?= $page ?> of <?= $totalPages ?>.</small>
        </div>
      <?php endif; ?>
    </form>
  </div>
  
  <div class="card-body p-0">
  <div class="table-responsive">
    <table class="table table-sm align-middle">
      <thead class="table-light">
        <tr class="align-middle">
          <th class="text-center" style="width: 50px;">#</th>
          <th class="text-center" style="width: 70px;">ID</th>
          <th class="text-center" style="width: 80px;">Photo</th>
          <th>Name</th>
          <th>Father</th>
          <th>Village</th>
          <th class="text-center" style="width: 70px;">Age</th>
          <th>Contact</th>
          <th>Created</th>
          <th class="text-center">Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php $serial = 1; foreach($rows as $r): ?>
          <tr>
            <td class="text-center"><?= $serial++ ?></td>
            <td class="text-center"><?= $r['id'] ?></td>
            <td class="text-center">
              <?php if (!empty($r['photo_path'])): ?>
                <a href="<?= htmlspecialchars($r['photo_path']) ?>" 
                   target="_blank" 
                   class="photo-link">
                  <img src="<?= htmlspecialchars($r['photo_path']) ?>" 
                       class="rounded-circle border" 
                       alt="Photo" 
                       width="40" 
                       height="40"
                       loading="lazy"
                       decoding="async"
                       style="object-fit: cover;"
                       onerror="this.src='img/Male_Avatar.jpg'; this.onerror=null; this.loading='eager';">
                </a>
              <?php else: ?>
                <img src="img/Male_Avatar.jpg" 
                     class="rounded-circle border opacity-50" 
                     width="40" 
                     height="40"
                     loading="lazy"
                     decoding="async"
                     style="object-fit: cover;">
              <?php endif; ?>
            </td>
            <td><?= htmlspecialchars($r['full_name']) ?></td>
            <td><?= htmlspecialchars($r['Father']) ?></td>
            <td><?= htmlspecialchars($r['village']) ?></td>
            <td class="text-center"><?= $r['age'] ? $r['age'] . ' yrs' : 'N/A' ?></td>
            <td><?= htmlspecialchars($r['contact_no']) ?></td>
            <td><?= date('Y-m-d', strtotime($r['created_at'])) ?></td>
            <td class="text-center">
              <div class="btn-group">
                <a class="btn btn-sm btn-outline-info" href="view.php?id=<?= $r['id'] ?>" title="View Details">
                  <i class="bi bi-eye"></i>
                </a>
                <?php if ($can_edit_persons): ?>
                <a class="btn btn-sm btn-outline-success" href="index_update.php?id=<?= $r['id'] ?>" title="Edit Record">
                  <i class="bi bi-pencil"></i>
                </a>
                <?php endif; ?>
                <?php if ($can_delete_persons): ?>
                <a class="btn btn-sm btn-outline-danger" href="delete.php?id=<?= $r['id'] ?>" 
                   onclick="return confirm('Are you sure you want to delete this record?')" title="Delete Record">
                  <i class="bi bi-trash"></i>
                </a>
                <?php endif; ?>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (empty($rows)): ?>
          <tr>
            <td colspan="10" class="text-center py-4">
              <?= !empty($search) ? 'No results found for your search.' : 'No records available.' ?>
            </td>
          </tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
  </div>
  
  <!-- Pagination -->
  <?php if ($totalPages > 1): ?>
  <div class="card-footer bg-white">
    <nav aria-label="Page navigation">
      <ul class="pagination pagination-sm mb-0 justify-content-center">
        <!-- First Page -->
        <?php if ($page > 1): ?>
          <li class="page-item">
            <a class="page-link" href="?page=1<?= !empty($search) ? '&search=' . urlencode($search) : '' ?>" aria-label="First">
              <span aria-hidden="true">&laquo;&laquo;</span>
            </a>
          </li>
          <li class="page-item">
            <a class="page-link" href="?page=<?= $page - 1 ?><?= !empty($search) ? '&search=' . urlencode($search) : '' ?>" aria-label="Previous">
              <span aria-hidden="true">&laquo;</span>
            </a>
          </li>
        <?php else: ?>
          <li class="page-item disabled">
            <span class="page-link">&laquo;&laquo;</span>
          </li>
          <li class="page-item disabled">
            <span class="page-link">&laquo;</span>
          </li>
        <?php endif; ?>
        
        <!-- Page Numbers -->
        <?php
        $startPage = max(1, $page - 2);
        $endPage = min($totalPages, $page + 2);
        
        for ($i = $startPage; $i <= $endPage; $i++):
        ?>
          <li class="page-item <?= $i === $page ? 'active' : '' ?>">
            <a class="page-link" href="?page=<?= $i ?><?= !empty($search) ? '&search=' . urlencode($search) : '' ?>">
              <?= $i ?>
            </a>
          </li>
        <?php endfor; ?>
        
        <!-- Next Page -->
        <?php if ($page < $totalPages): ?>
          <li class="page-item">
            <a class="page-link" href="?page=<?= $page + 1 ?><?= !empty($search) ? '&search=' . urlencode($search) : '' ?>" aria-label="Next">
              <span aria-hidden="true">&raquo;</span>
            </a>
          </li>
          <li class="page-item">
            <a class="page-link" href="?page=<?= $totalPages ?><?= !empty($search) ? '&search=' . urlencode($search) : '' ?>" aria-label="Last">
              <span aria-hidden="true">&raquo;&raquo;</span>
            </a>
          </li>
        <?php else: ?>
          <li class="page-item disabled">
            <span class="page-link">&raquo;</span>
          </li>
          <li class="page-item disabled">
            <span class="page-link">&raquo;&raquo;</span>
          </li>
        <?php endif; ?>
      </ul>
    </nav>
    <div class="text-center mt-2">
      <small class="text-muted">
        Showing <?= $offset + 1 ?> to <?= min($offset + $limit, $totalRecords) ?> of <?= number_format($totalRecords) ?> records
      </small>
    </div>
  </div>
  <?php endif; ?>
</div>

<?php include 'footer.php'; ?>
