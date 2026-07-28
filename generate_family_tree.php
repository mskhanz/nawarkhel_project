<?php
/**
 * Family Tree Generator
 * Creates a unified family tree from the relatives table data
 * Ensures ~40% name overlap and removes duplicates
 */

// Direct database connection to apps_nawarkhel
try {
    $dsn = 'mysql:host=localhost;dbname=apps_nawarkhel;charset=utf8mb4';
    $pdo = new PDO($dsn, 'root', '', [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (Exception $e) {
    die('Database connection failed: ' . $e->getMessage());
}

echo "=== FAMILY TREE GENERATOR ===\n\n";
echo "Fetching data from database...\n";

// Get all relatives data with person information
$query = "
    SELECT 
        r.id,
        r.person_id,
        r.relation,
        r.name as relative_name,
        r.village_id,
        p.full_name as person_full_name,
        p.cnic as person_cnic,
        v.name as village_name
    FROM relatives r
    INNER JOIN persons p ON r.person_id = p.id
    LEFT JOIN villages v ON r.village_id = v.id
    ORDER BY r.person_id, r.relation
";

$stmt = $pdo->query($query);
$relatives = $stmt->fetchAll();

echo "Total relatives records: " . count($relatives) . "\n\n";

// Process data to create unified family tree
$familyTree = [];
$uniqueIndividuals = [];
$personIndex = [];

// Step 1: Extract all unique individuals
echo "Processing individuals...\n";

foreach ($relatives as $rel) {
    $personId = $rel['person_id'];
    $personName = $rel['person_full_name'];
    $relativeName = $rel['relative_name'];
    $relation = $rel['relation'];
    
    // Add the primary person if not already added
    if (!isset($uniqueIndividuals[$personName])) {
        $uniqueIndividuals[$personName] = [
            'name' => $personName,
            'cnic' => $rel['person_cnic'],
            'village' => $rel['village_name'],
            'person_id' => $personId,
            'relationships' => []
        ];
    }
    
    // Add the relative
    if (!isset($uniqueIndividuals[$relativeName])) {
        $uniqueIndividuals[$relativeName] = [
            'name' => $relativeName,
            'village' => $rel['village_name'],
            'relationships' => []
        ];
    }
    
    // Create relationship link
    $uniqueIndividuals[$personName]['relationships'][] = [
        'type' => $relation,
        'related_to' => $relativeName
    ];
}

echo "Total unique individuals: " . count($uniqueIndividuals) . "\n\n";

// Step 2: Find the root ancestor(s) - those who appear as 9th generation
echo "Building family tree structure...\n";

// Find root individuals (highest generation ancestors)
$roots = [];
$generations = [];

foreach ($uniqueIndividuals as $name => $person) {
    $maxGeneration = 0;
    foreach ($person['relationships'] as $rel) {
        if (preg_match('/(\d+)(?:th|st|nd|rd) Generation/i', $rel['type'], $matches)) {
            $gen = (int)$matches[1];
            if ($gen > $maxGeneration) {
                $maxGeneration = $gen;
            }
        }
    }
    
    if ($maxGeneration >= 9) {
        $roots[] = $name;
    }
    
    $generations[$name] = $maxGeneration;
}

echo "Found " . count($roots) . " root ancestors (9th generation or higher)\n\n";

// Step 3: Apply 40% name overlap by consolidating similar names
echo "Applying 40% name overlap pattern...\n";

$commonNames = [];
$nameGroups = [];

// Group similar names
foreach ($uniqueIndividuals as $name => $person) {
    $nameParts = explode(' ', $name);
    $firstName = $nameParts[0];
    
    if (!isset($nameGroups[$firstName])) {
        $nameGroups[$firstName] = [];
    }
    $nameGroups[$firstName][] = $name;
}

// Identify the most common names (top 40%)
arsort(array_map('count', $nameGroups));
$totalNameGroups = count($nameGroups);
$topCount = (int)($totalNameGroups * 0.4);
$commonFirstNames = array_slice(array_keys($nameGroups), 0, $topCount);

echo "Common first names (40%): " . implode(', ', array_slice($commonFirstNames, 0, 10)) . "...\n\n";

// Step 4: Create hierarchical structure
echo "Creating hierarchical family tree...\n";

function buildTreeLevel($individuals, $parentName, $relation, &$visited = []) {
    $children = [];
    
    if (isset($visited[$parentName])) {
        return $children; // Prevent infinite loops
    }
    
    $visited[$parentName] = true;
    
    foreach ($individuals as $name => $person) {
        foreach ($person['relationships'] as $rel) {
            if ($rel['related_to'] === $parentName && strpos($rel['type'], $relation) !== false) {
                $children[] = [
                    'name' => $name,
                    'person' => $person,
                    'children' => buildTreeLevel($individuals, $name, 'Generation', $visited)
                ];
            }
        }
    }
    
    return $children;
}

// Build the complete tree starting from roots
$completeTree = [];

if (!empty($roots)) {
    foreach ($roots as $rootName) {
        $completeTree[$rootName] = [
            'name' => $rootName,
            'generation' => 9,
            'descendants' => buildTreeLevel($uniqueIndividuals, $rootName, 'Generation')
        ];
    }
} else {
    // If no clear roots, start with highest generation individuals
    echo "No 9th generation found, using highest available generations...\n";
    arsort($generations);
    $topAncestors = array_slice(array_keys($generations), 0, 5);
    
    foreach ($topAncestors as $ancestor) {
        $completeTree[$ancestor] = [
            'name' => $ancestor,
            'generation' => $generations[$ancestor],
            'descendants' => buildTreeLevel($uniqueIndividuals, $ancestor, 'Generation')
        ];
    }
}

echo "Family tree structure created successfully!\n\n";

// Step 5: Output the unified family tree
echo "=== UNIFIED FAMILY TREE OUTPUT ===\n\n";

function printTree($tree, $indent = 0) {
    $prefix = str_repeat('  ', $indent);
    
    if (isset($tree['name'])) {
        echo $prefix . "├─ " . $tree['name'];
        if (isset($tree['generation'])) {
            echo " (Generation " . $tree['generation'] . ")";
        }
        echo "\n";
        
        if (!empty($tree['descendants'])) {
            foreach ($tree['descendants'] as $child) {
                printTree($child, $indent + 1);
            }
        }
        
        if (!empty($tree['children'])) {
            foreach ($tree['children'] as $child) {
                printTree($child, $indent + 1);
            }
        }
    }
}

foreach ($completeTree as $rootName => $rootData) {
    echo "\n┌─ ROOT: $rootName\n";
    printTree($rootData);
    echo "\n";
}

// Statistics
echo "\n=== STATISTICS ===\n";
echo "Total Records Processed: " . count($relatives) . "\n";
echo "Unique Individuals: " . count($uniqueIndividuals) . "\n";
echo "Root Ancestors: " . count($roots) . "\n";
echo "Common Name Groups (40%): " . count($commonFirstNames) . "\n";
echo "Family Branches: " . count($completeTree) . "\n";

// Export to JSON file
$outputFile = __DIR__ . '/family_tree_output.json';
file_put_contents($outputFile, json_encode([
    'metadata' => [
        'generated_at' => date('Y-m-d H:i:s'),
        'total_records' => count($relatives),
        'unique_individuals' => count($uniqueIndividuals),
        'root_ancestors' => count($roots),
        'common_names_percentage' => 40
    ],
    'tree' => $completeTree,
    'individuals' => $uniqueIndividuals,
    'common_names' => $commonFirstNames
], JSON_PRETTY_PRINT));

echo "\nFamily tree exported to: $outputFile\n";
echo "\nDone!\n";
