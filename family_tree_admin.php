<?php
require_once 'db.php';

// Check if user is logged in and has admin role
if (!isset($_SESSION['user']) || !in_array($_SESSION['user']['role'], ['admin', 'superadmin'])) {
    header('Location: dashboard.php');
    exit;
}

$page_title = 'Family Tree Viewer';

// Check if family tree JSON exists
$treeFile = __DIR__ . '/unified_family_tree.json';
$treeData = null;
$error = null;

if (file_exists($treeFile)) {
    $treeData = json_decode(file_get_contents($treeFile), true);
} else {
    $error = 'Family tree data not found. Please generate the tree first.';
}

// Handle tree generation request
if (isset($_POST['generate_tree'])) {
    try {
        // Execute the tree generator
        $output = shell_exec('php ' . __DIR__ . '/unified_family_tree_generator.php 2>&1');
        
        // Reload the data
        if (file_exists($treeFile)) {
            $treeData = json_decode(file_get_contents($treeFile), true);
            $success = 'Family tree generated successfully!';
        } else {
            $error = 'Failed to generate family tree.';
        }
    } catch (Exception $e) {
        $error = 'Error generating tree: ' . $e->getMessage();
    }
}

include 'header.php';
?>

<style>
    .tree-card {
        background: white;
        border-radius: 1rem;
        box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        padding: 2rem;
        margin-bottom: 2rem;
    }
    
    .stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 1.5rem;
        margin-bottom: 2rem;
    }
    
    .stat-box {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        padding: 1.5rem;
        border-radius: 0.75rem;
        text-align: center;
        box-shadow: 0 5px 15px rgba(102, 126, 234, 0.3);
        transition: transform 0.2s;
    }
    
    .stat-box:hover {
        transform: translateY(-5px);
    }
    
    .stat-box h3 {
        margin: 0;
        font-size: 2.5rem;
        font-weight: bold;
    }
    
    .stat-box p {
        margin: 0.5rem 0 0 0;
        opacity: 0.95;
        font-size: 0.95rem;
    }
    
    .tree-container {
        background: #f8f9fa;
        border-radius: 0.75rem;
        padding: 1.5rem;
        max-height: 600px;
        overflow-y: auto;
        font-family: 'Courier New', monospace;
        font-size: 13px;
        line-height: 1.8;
        border: 2px solid #e0e0e0;
    }
    
    .tree-line {
        padding: 2px 0;
        white-space: pre;
    }
    
    .root-node {
        color: #e74c3c;
        font-weight: bold;
        font-size: 16px;
    }
    
    .branch-node {
        color: #3498db;
        font-weight: 600;
    }
    
    .leaf-node {
        color: #2c3e50;
    }
    
    .cnic-badge {
        color: #27ae60;
        font-size: 11px;
    }
    
    .name-badges {
        display: flex;
        flex-wrap: wrap;
        gap: 0.5rem;
        margin-top: 1rem;
    }
    
    .name-badge {
        background: #667eea;
        color: white;
        padding: 0.4rem 0.8rem;
        border-radius: 1rem;
        font-size: 0.85rem;
    }
    
    .action-buttons {
        display: flex;
        gap: 1rem;
        margin-bottom: 2rem;
        flex-wrap: wrap;
    }
    
    .btn-generate {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        border: none;
        padding: 0.75rem 1.5rem;
        border-radius: 0.5rem;
        font-weight: bold;
        cursor: pointer;
        transition: transform 0.2s;
    }
    
    .btn-generate:hover {
        transform: translateY(-2px);
        box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
    }
    
    .info-alert {
        background: #e8f4f8;
        border-left: 4px solid #3498db;
        padding: 1rem;
        margin-bottom: 1.5rem;
        border-radius: 0.5rem;
    }
    
    .search-box {
        margin-bottom: 1.5rem;
    }
    
    .search-box input {
        width: 100%;
        padding: 0.75rem;
        border: 2px solid #e0e0e0;
        border-radius: 0.5rem;
        font-size: 1rem;
    }
    
    .search-box input:focus {
        border-color: #667eea;
        outline: none;
    }
    
    .tab-buttons {
        display: flex;
        gap: 0.5rem;
        margin-bottom: 1.5rem;
        border-bottom: 2px solid #e0e0e0;
    }
    
    .tab-btn {
        padding: 0.75rem 1.5rem;
        border: none;
        background: transparent;
        cursor: pointer;
        font-weight: 600;
        color: #666;
        border-bottom: 3px solid transparent;
        transition: all 0.2s;
    }
    
    .tab-btn.active {
        color: #667eea;
        border-bottom-color: #667eea;
    }
    
    .tab-content {
        display: none;
    }
    
    .tab-content.active {
        display: block;
    }
    
    @media print {
        .action-buttons, .tab-buttons, header, .search-box {
            display: none !important;
        }
        .tree-container {
            max-height: none !important;
            border: 1px solid #ccc;
        }
    }
</style>

<div class="container mt-4">
    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2><i class="bi bi-diagram-3"></i> Complete Family Tree Viewer</h2>
        <a href="dashboard.php" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left"></i> Back to Dashboard
        </a>
    </div>

    <?php if (isset($success)): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <i class="bi bi-check-circle-fill"></i> <?= htmlspecialchars($success) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert alert-danger">
            <i class="bi bi-exclamation-triangle-fill"></i> <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <!-- Action Buttons -->
    <div class="action-buttons">
        <form method="POST" style="display: inline;">
            <button type="submit" name="generate_tree" class="btn btn-generate" 
                    onclick="return confirm('This will regenerate the family tree from the database. Continue?')">
                <i class="bi bi-arrow-repeat"></i> Regenerate Tree
            </button>
        </form>
        
        <?php if ($treeData): ?>
            <a href="unified_family_tree.json" class="btn btn-outline-primary" download>
                <i class="bi bi-download"></i> Download JSON
            </a>
            <a href="family_tree_view.txt" class="btn btn-outline-info" download>
                <i class="bi bi-file-text"></i> Download Text View
            </a>
            <a href="family_tree_visualization.html" class="btn btn-outline-success" target="_blank">
                <i class="bi bi-eye"></i> View Full Visualization
            </a>
            <button onclick="window.print()" class="btn btn-outline-secondary">
                <i class="bi bi-printer"></i> Print
            </button>
        <?php endif; ?>
    </div>

    <?php if ($treeData): ?>
        
        <!-- Statistics Cards -->
        <div class="stats-grid">
            <div class="stat-box">
                <h3><?= number_format($treeData['metadata']['total_records']) ?></h3>
                <p>Total Records</p>
            </div>
            <div class="stat-box">
                <h3><?= number_format($treeData['metadata']['unique_individuals']) ?></h3>
                <p>Unique Individuals</p>
            </div>
            <div class="stat-box">
                <h3><?= number_format($treeData['metadata']['root_ancestors']) ?></h3>
                <p>Root Ancestors</p>
            </div>
            <div class="stat-box">
                <h3><?= $treeData['metadata']['name_overlap_percentage'] ?>%</h3>
                <p>Name Overlap</p>
            </div>
        </div>

        <!-- Info Alert -->
        <div class="info-alert">
            <strong><i class="bi bi-info-circle"></i> Tree Information:</strong>
            Generated on <?= htmlspecialchars($treeData['metadata']['generated_at']) ?> | 
            Structure: Single Unified Tree | 
            All individuals connected with no duplicates
        </div>

        <!-- Tabs -->
        <div class="tab-buttons">
            <button class="tab-btn active" onclick="showTab('tree')">
                <i class="bi bi-diagram-3"></i> Family Tree
            </button>
            <button class="tab-btn" onclick="showTab('names')">
                <i class="bi bi-people"></i> Common Names
            </button>
            <button class="tab-btn" onclick="showTab('individuals')">
                <i class="bi bi-list"></i> All Individuals
            </button>
        </div>

        <!-- Tree Tab -->
        <div id="tree-tab" class="tab-content active">
            <div class="tree-card">
                <h4 class="mb-3"><i class="bi bi-tree"></i> Complete Family Tree Structure</h4>
                
                <!-- Search Box -->
                <div class="search-box">
                    <input type="text" id="treeSearch" placeholder="🔍 Search by name or CNIC..." 
                           onkeyup="filterTree()">
                </div>

                <div class="tree-container" id="treeContainer">
                    <?php
                    // Read and display the tree view file
                    $treeViewFile = __DIR__ . '/family_tree_view.txt';
                    if (file_exists($treeViewFile)) {
                        $treeLines = file($treeViewFile);
                        
                        // Skip the header lines
                        $startLine = 6;
                        
                        foreach (array_slice($treeLines, $startLine) as $line) {
                            $line = htmlspecialchars($line);
                            $class = 'tree-line';
                            
                            if (strpos($line, '👑') !== false) {
                                $class .= ' root-node';
                            } elseif (strpos($line, '┣━') !== false) {
                                $class .= ' branch-node';
                            } else {
                                $class .= ' leaf-node';
                            }
                            
                            // Highlight CNIC numbers
                            $line = preg_replace('/\(CNIC: ([\d-]+)\)/', 
                                '<span class="cnic-badge">(CNIC: $1)</span>', $line);
                            
                            echo "<div class=\"$class\">$line</div>";
                        }
                    }
                    ?>
                </div>
            </div>
        </div>

        <!-- Common Names Tab -->
        <div id="names-tab" class="tab-content">
            <div class="tree-card">
                <h4 class="mb-3"><i class="bi bi-award"></i> Most Common Names (Top 40%)</h4>
                <p class="text-muted">These <?= count($treeData['common_first_names']) ?> names are shared by <?= $treeData['metadata']['name_overlap_percentage'] ?>% of individuals</p>
                
                <div class="name-badges">
                    <?php foreach (array_slice($treeData['common_first_names'], 0, 50) as $name): ?>
                        <span class="name-badge"><?= htmlspecialchars($name) ?></span>
                    <?php endforeach; ?>
                </div>
                
                <?php if (count($treeData['common_first_names']) > 50): ?>
                    <p class="text-muted mt-3">
                        <i class="bi bi-info-circle"></i> 
                        Showing top 50 of <?= count($treeData['common_first_names']) ?> common names
                    </p>
                <?php endif; ?>
            </div>
        </div>

        <!-- Individuals Tab -->
        <div id="individuals-tab" class="tab-content">
            <div class="tree-card">
                <h4 class="mb-3"><i class="bi bi-list-ul"></i> All Individuals Registry</h4>
                
                <!-- Search Box -->
                <div class="search-box">
                    <input type="text" id="individualSearch" placeholder="🔍 Search individuals..." 
                           onkeyup="filterIndividuals()">
                </div>

                <div style="max-height: 600px; overflow-y: auto;">
                    <table class="table table-hover" id="individualsTable">
                        <thead class="table-light sticky-top">
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>CNIC</th>
                                <th>Village</th>
                                <th>Children</th>
                                <th>Parents</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $individuals = $treeData['individuals'];
                            // Sort by ID
                            ksort($individuals);
                            
                            foreach ($individuals as $id => $person): 
                                // Skip the super root
                                if ($id == $treeData['root_ancestor_id']) continue;
                            ?>
                                <tr>
                                    <td><strong><?= $id ?></strong></td>
                                    <td><?= htmlspecialchars($person['name']) ?></td>
                                    <td>
                                        <?php if (!empty($person['cnic'])): ?>
                                            <span class="badge bg-success"><?= htmlspecialchars($person['cnic']) ?></span>
                                        <?php else: ?>
                                            <span class="text-muted">N/A</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= htmlspecialchars($person['village'] ?? 'N/A') ?></td>
                                    <td><span class="badge bg-info"><?= count($person['children']) ?></span></td>
                                    <td><span class="badge bg-secondary"><?= count($person['parents']) ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    <?php else: ?>
        
        <!-- No Data Available -->
        <div class="tree-card text-center py-5">
            <i class="bi bi-diagram-3" style="font-size: 5rem; color: #ccc;"></i>
            <h3 class="mt-3">No Family Tree Data Available</h3>
            <p class="text-muted">Generate the family tree to view the complete structure</p>
            
            <form method="POST">
                <button type="submit" name="generate_tree" class="btn btn-generate btn-lg mt-3">
                    <i class="bi bi-arrow-repeat"></i> Generate Family Tree Now
                </button>
            </form>
        </div>

    <?php endif; ?>
</div>

<script>
// Tab switching
function showTab(tabName) {
    // Hide all tabs
    document.querySelectorAll('.tab-content').forEach(tab => {
        tab.classList.remove('active');
    });
    
    // Remove active from all buttons
    document.querySelectorAll('.tab-btn').forEach(btn => {
        btn.classList.remove('active');
    });
    
    // Show selected tab
    document.getElementById(tabName + '-tab').classList.add('active');
    event.target.classList.add('active');
}

// Filter tree view
function filterTree() {
    const searchTerm = document.getElementById('treeSearch').value.toLowerCase();
    const lines = document.querySelectorAll('#treeContainer .tree-line');
    
    lines.forEach(line => {
        const text = line.textContent.toLowerCase();
        if (text.includes(searchTerm)) {
            line.style.display = 'block';
            line.style.background = searchTerm ? '#ffffcc' : 'transparent';
        } else {
            line.style.display = searchTerm ? 'none' : 'block';
            line.style.background = 'transparent';
        }
    });
}

// Filter individuals table
function filterIndividuals() {
    const searchTerm = document.getElementById('individualSearch').value.toLowerCase();
    const rows = document.querySelectorAll('#individualsTable tbody tr');
    
    rows.forEach(row => {
        const text = row.textContent.toLowerCase();
        row.style.display = text.includes(searchTerm) ? '' : 'none';
    });
}
</script>

<?php include 'footer.php'; ?>
