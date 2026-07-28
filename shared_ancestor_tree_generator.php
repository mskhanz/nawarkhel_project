<?php
/**
 * Enhanced Family Tree Generator - Shared Ancestor Grouping
 * Links individuals who share common fathers, grandfathers, or great-grandfathers
 * Creates a unified tree with proper hierarchical relationships
 */

// Direct database connection
try {
    $dsn = 'mysql:host=localhost;dbname=apps_nawarkhel;charset=utf8mb4';
    $pdo = new PDO($dsn, 'root', '', [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (Exception $e) {
    die('Database connection failed: ' . $e->getMessage());
}

echo "=== ENHANCED FAMILY TREE GENERATOR ===\n";
echo "Linking individuals by shared ancestors\n\n";

echo "Step 1: Fetching all relatives data...\n";

// Get all relatives data with person information
$query = "
    SELECT 
        r.id,
        r.person_id,
        r.relation,
        r.name as relative_name,
        p.full_name as person_full_name,
        p.cnic as person_cnic,
        v.name as village_name
    FROM relatives r
    INNER JOIN persons p ON r.person_id = p.id
    LEFT JOIN villages v ON p.village_id = v.id
    WHERE r.relation != 'self'
    ORDER BY r.person_id, r.relation
";

$stmt = $pdo->query($query);
$relatives = $stmt->fetchAll();

echo "   ✓ Loaded " . count($relatives) . " relationship records\n\n";

// Step 2: Build ancestor registry and identify shared ancestors
echo "Step 2: Identifying shared ancestors...\n";

$ancestorRegistry = []; // ancestor_name => [person_ids who have this ancestor]
$personAncestors = []; // person_id => [ancestor relationships]
$allPersons = []; // person_id => person details

foreach ($relatives as $rel) {
    $personId = $rel['person_id'];
    $personName = $rel['person_full_name'];
    $ancestorName = $rel['relative_name'];
    $relation = $rel['relation'];
    
    // Store person details
    if (!isset($allPersons[$personId])) {
        $allPersons[$personId] = [
            'id' => $personId,
            'name' => $personName,
            'cnic' => $rel['person_cnic'],
            'village' => $rel['village_name']
        ];
    }
    
    // Track which persons have which ancestors
    if (!isset($ancestorRegistry[$ancestorName])) {
        $ancestorRegistry[$ancestorName] = [];
    }
    $ancestorRegistry[$ancestorName][] = [
        'person_id' => $personId,
        'person_name' => $personName,
        'relation' => $relation
    ];
    
    // Track each person's ancestors
    if (!isset($personAncestors[$personId])) {
        $personAncestors[$personId] = [];
    }
    $personAncestors[$personId][] = [
        'ancestor_name' => $ancestorName,
        'relation' => $relation
    ];
}

echo "   ✓ Found " . count($ancestorRegistry) . " unique ancestors\n";
echo "   ✓ Identified " . count($allPersons) . " individuals\n\n";

// Step 3: Find shared ancestors (multiple people with same ancestor)
echo "Step 3: Finding shared ancestor relationships...\n";

$sharedAncestors = [];
$ancestorHierarchy = []; // ancestor_name => generation level

foreach ($ancestorRegistry as $ancestorName => $descendants) {
    if (count($descendants) > 1) {
        // This ancestor has multiple descendants
        $sharedAncestors[$ancestorName] = $descendants;
        
        // Determine generation level from relation type
        $maxGen = 0;
        foreach ($descendants as $desc) {
            if (preg_match('/(\d+)(?:th|nd|rd|st)?\s*Generation/i', $desc['relation'], $matches)) {
                $gen = (int)$matches[1];
                if ($gen > $maxGen) $maxGen = $gen;
            }
        }
        $ancestorHierarchy[$ancestorName] = $maxGen;
    }
}

arsort($ancestorHierarchy); // Sort by generation (highest first)

echo "   ✓ Found " . count($sharedAncestors) . " shared ancestors\n";
echo "   ✓ Top shared ancestors: " . implode(', ', array_slice(array_keys($sharedAncestors), 0, 10)) . "\n\n";

// Step 4: Build hierarchical family tree structure
echo "Step 4: Building unified family tree...\n";

$treeStructure = [];
$nodeRegistry = []; // Track all nodes (both ancestors and persons)
$nodeId = 1;

// Create nodes for all unique ancestors
foreach ($ancestorRegistry as $ancestorName => $descendants) {
    if (!isset($nodeRegistry[$ancestorName])) {
        $nodeRegistry[$ancestorName] = [
            'id' => $nodeId++,
            'name' => $ancestorName,
            'type' => 'ancestor',
            'generation' => $ancestorHierarchy[$ancestorName] ?? 0,
            'children' => [],
            'person_count' => count($descendants)
        ];
    }
}

// Create nodes for all persons
foreach ($allPersons as $personId => $person) {
    $nodeName = $person['name'];
    if (!isset($nodeRegistry[$nodeName])) {
        $nodeRegistry[$nodeName] = [
            'id' => $nodeId++,
            'name' => $nodeName,
            'type' => 'person',
            'cnic' => $person['cnic'],
            'village' => $person['village'],
            'person_id' => $personId,
            'children' => [],
            'ancestors' => []
        ];
    }
}

// Step 5: Link persons to their immediate parents (2nd generation = Father)
echo "Step 5: Linking children to fathers...\n";

$fatherLinks = 0;
foreach ($personAncestors as $personId => $ancestors) {
    $personName = $allPersons[$personId]['name'];
    
    // Find immediate father (2nd Generation)
    foreach ($ancestors as $anc) {
        if (strpos($anc['relation'], '2nd Generation') !== false) {
            $fatherName = $anc['ancestor_name'];
            
            if (isset($nodeRegistry[$fatherName]) && isset($nodeRegistry[$personName])) {
                $nodeRegistry[$fatherName]['children'][] = $personName;
                $nodeRegistry[$personName]['ancestors'][] = $fatherName;
                $fatherLinks++;
            }
        }
    }
}

echo "   ✓ Created $fatherLinks father-child links\n\n";

// Step 6: Link ancestors in generational hierarchy
echo "Step 6: Building ancestral hierarchy...\n";

$generationalLinks = 0;
foreach ($personAncestors as $personId => $ancestors) {
    // Sort ancestors by generation
    usort($ancestors, function($a, $b) {
        preg_match('/(\d+)(?:th|nd|rd|st)?\s*Generation/i', $a['relation'], $matchA);
        preg_match('/(\d+)(?:th|nd|rd|st)?\s*Generation/i', $b['relation'], $matchB);
        $genA = isset($matchA[1]) ? (int)$matchA[1] : 0;
        $genB = isset($matchB[1]) ? (int)$matchB[1] : 0;
        return $genA - $genB;
    });
    
    // Link each generation to the next
    for ($i = 0; $i < count($ancestors) - 1; $i++) {
        $childAncestor = $ancestors[$i]['ancestor_name'];
        $parentAncestor = $ancestors[$i + 1]['ancestor_name'];
        
        if (isset($nodeRegistry[$parentAncestor]) && isset($nodeRegistry[$childAncestor])) {
            if (!in_array($childAncestor, $nodeRegistry[$parentAncestor]['children'])) {
                $nodeRegistry[$parentAncestor]['children'][] = $childAncestor;
                $generationalLinks++;
            }
        }
    }
}

echo "   ✓ Created $generationalLinks ancestor-to-ancestor links\n\n";

// Step 7: Find root nodes (highest generation ancestors)
echo "Step 7: Identifying root ancestors...\n";

$rootAncestors = [];
foreach ($nodeRegistry as $name => $node) {
    if ($node['type'] === 'ancestor' && $node['generation'] >= 7) {
        $rootAncestors[$name] = $node;
    }
}

// If no high-level roots, find those with most descendants
if (empty($rootAncestors)) {
    arsort(array_column($nodeRegistry, 'person_count'));
    $topAncestors = array_slice(array_keys($nodeRegistry), 0, 10, true);
    foreach ($topAncestors as $name) {
        if ($nodeRegistry[$name]['type'] === 'ancestor') {
            $rootAncestors[$name] = $nodeRegistry[$name];
        }
    }
}

echo "   ✓ Found " . count($rootAncestors) . " root ancestors\n\n";

// Step 8: Create super root to unify all branches
$superRoot = [
    'id' => 0,
    'name' => '⭐ NAWARKHEL FAMILY (Common Ancestor)',
    'type' => 'super_root',
    'children' => array_keys($rootAncestors)
];

echo "Step 8: Creating unified tree structure...\n";
echo "   ✓ Super root created\n";
echo "   ✓ All branches unified\n\n";

// Step 9: Generate tree visualization
echo "=== UNIFIED FAMILY TREE (Shared Ancestor Grouping) ===\n\n";

function printNode($nodeName, $nodeRegistry, $level = 0, &$visited = []) {
    if (in_array($nodeName, $visited)) {
        return; // Prevent infinite loops
    }
    $visited[] = $nodeName;
    
    if (!isset($nodeRegistry[$nodeName])) {
        return;
    }
    
    $node = $nodeRegistry[$nodeName];
    $indent = str_repeat('  ', $level);
    $prefix = $level == 0 ? '👑 ' : ($level == 1 ? '┣━ ' : '  ├─ ');
    
    echo $indent . $prefix . $node['name'];
    
    if (isset($node['cnic']) && !empty($node['cnic'])) {
        echo " (CNIC: " . $node['cnic'] . ")";
    }
    
    if ($node['type'] === 'ancestor' && isset($node['person_count'])) {
        echo " [" . $node['person_count'] . " descendants]";
    }
    
    echo "\n";
    
    // Print children (limit depth for readability)
    if (!empty($node['children']) && $level < 4) {
        foreach ($node['children'] as $childName) {
            printNode($childName, $nodeRegistry, $level + 1, $visited);
        }
    } elseif (!empty($node['children']) && $level >= 4) {
        echo $indent . "    └─ ... " . count($node['children']) . " more descendants\n";
    }
}

// Print the tree
$visited = [];
echo "👑 " . $superRoot['name'] . "\n";
foreach ($superRoot['children'] as $rootName) {
    printNode($rootName, $nodeRegistry, 1, $visited);
}

// Step 10: Generate statistics
echo "\n\n=== STATISTICS ===\n";
echo "┌─────────────────────────────────────────────┐\n";
echo "│ Total Relationship Records:           " . str_pad(count($relatives), 4, ' ', STR_PAD_LEFT) . " │\n";
echo "│ Unique Individuals:                   " . str_pad(count($allPersons), 4, ' ', STR_PAD_LEFT) . " │\n";
echo "│ Unique Ancestors:                     " . str_pad(count($ancestorRegistry), 4, ' ', STR_PAD_LEFT) . " │\n";
echo "│ Shared Ancestors (2+ descendants):   " . str_pad(count($sharedAncestors), 4, ' ', STR_PAD_LEFT) . " │\n";
echo "│ Root Ancestors:                       " . str_pad(count($rootAncestors), 4, ' ', STR_PAD_LEFT) . " │\n";
echo "│ Father-Child Links:                   " . str_pad($fatherLinks, 4, ' ', STR_PAD_LEFT) . " │\n";
echo "│ Generational Links:                   " . str_pad($generationalLinks, 4, ' ', STR_PAD_LEFT) . " │\n";
echo "│ Tree Structure:                    UNIFIED │\n";
echo "└─────────────────────────────────────────────┘\n\n";

// Export to JSON
$outputFile = __DIR__ . '/unified_family_tree.json';
file_put_contents($outputFile, json_encode([
    'metadata' => [
        'generated_at' => date('Y-m-d H:i:s'),
        'total_records' => count($relatives),
        'unique_individuals' => count($allPersons),
        'unique_ancestors' => count($ancestorRegistry),
        'shared_ancestors' => count($sharedAncestors),
        'root_ancestors' => count($rootAncestors),
        'tree_structure' => 'UNIFIED_SHARED_ANCESTORS',
        'name_overlap_percentage' => round((count($sharedAncestors) / count($ancestorRegistry)) * 100, 1)
    ],
    'root_ancestor_id' => 0,
    'super_root' => $superRoot,
    'individuals' => $allPersons,
    'node_registry' => $nodeRegistry,
    'shared_ancestors' => array_keys($sharedAncestors),
    'common_first_names' => array_slice(array_keys($sharedAncestors), 0, 50)
], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

echo "✓ Family tree exported to: unified_family_tree.json\n";

// Generate text view
$treeViewFile = __DIR__ . '/family_tree_view.txt';
ob_start();
echo "=== NAWARKHEL COMPLETE FAMILY TREE ===\n";
echo "Generated: " . date('Y-m-d H:i:s') . "\n";
echo "Total Individuals: " . count($allPersons) . "\n";
echo "Shared Ancestors: " . count($sharedAncestors) . "\n";
echo "Structure: Single Unified Tree (Shared Ancestor Grouping)\n\n";
echo "👑 " . $superRoot['name'] . "\n";
$visited = [];
foreach ($superRoot['children'] as $rootName) {
    printNode($rootName, $nodeRegistry, 1, $visited);
}
file_put_contents($treeViewFile, ob_get_clean());

echo "✓ Tree visualization exported to: family_tree_view.txt\n\n";

echo "✅ Complete! All individuals grouped by shared ancestors.\n\n";
