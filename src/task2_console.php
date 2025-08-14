<?php
/**
 * Task 2: Category Tree Builder (Console Version)
 * Builds hierarchical category tree from database
 * Requirements: < 2 seconds execution, single uncached DB query
 */

// Start timing
$start_time = microtime(true);

echo "=== Task 2: Category Tree Builder ===\n";
echo "Starting...\n";

// Database connection
try {
    $pdo = new PDO(
        "mysql:host=db;dbname=test2_sql;charset=utf8",
        "testuser",
        "testpass",
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );
    echo "✓ Database connected\n";
} catch (PDOException $e) {
    die("✗ Database connection failed: " . $e->getMessage() . "\n");
}

// Fetch all categories in single uncached query
echo "Fetching categories...\n";
$query = "SELECT SQL_NO_CACHE categories_id, parent_id FROM categories ORDER BY categories_id";
$stmt = $pdo->prepare($query);
$stmt->execute();
$categories = $stmt->fetchAll();

echo "✓ Fetched " . count($categories) . " categories\n";

/**
 * Build category tree
 * Format: [id => subcategories_array] or [id => id] if no subcategories
 */
function buildCategoryTree($categories) {
    $children = [];
    $tree = [];
    
    // Group children by parent_id
    foreach ($categories as $category) {
        $id = $category['categories_id'];
        $parent_id = $category['parent_id'];
        
        if ($parent_id == 0) {
            $tree[$id] = $id; // Root category
        } else {
            if (!isset($children[$parent_id])) {
                $children[$parent_id] = [];
            }
            $children[$parent_id][] = $id;
        }
    }
    
    // Build tree recursively
    function buildSubTree($categoryId, $children) {
        if (!isset($children[$categoryId])) {
            // No children - return the category ID itself
            return $categoryId;
        }
        
        // Has children - build subtree
        $subtree = [];
        foreach ($children[$categoryId] as $childId) {
            $subtree[$childId] = buildSubTree($childId, $children);
        }
        return $subtree;
    }
    
    // Build final tree
    $result = [];
    foreach ($tree as $rootId => $value) {
        $result[$rootId] = buildSubTree($rootId, $children);
    }
    
    return $result;
}

echo "Building tree...\n";
$categoryTree = buildCategoryTree($categories);

// Calculate execution time
$execution_time = microtime(true) - $start_time;

echo "✓ Tree built successfully\n";
echo "\n=== RESULTS ===\n";
echo "Execution time: " . round($execution_time, 4) . " seconds\n";
echo "Total categories: " . count($categories) . "\n";
echo "Root categories: " . count($categoryTree) . "\n";
echo "Memory usage: " . round(memory_get_peak_usage(true) / 1024 / 1024, 2) . " MB\n";
echo "Time requirement: " . ($execution_time < 2.0 ? "✓ PASSED" : "✗ FAILED") . " (< 2 seconds)\n";

echo "\n=== TREE STRUCTURE (sample) ===\n";

// Show sample of tree structure
$sample_count = 0;
foreach ($categoryTree as $rootId => $subtree) {
    if ($sample_count >= 5) break; // Show only first 5 root categories
    
    echo "[$rootId] => ";
    if (is_array($subtree)) {
        echo "[\n";
        $child_count = 0;
        foreach ($subtree as $childId => $childSubtree) {
            if ($child_count >= 3) {
                echo "    ... and " . (count($subtree) - 3) . " more\n";
                break;
            }
            echo "    [$childId] => ";
            if (is_array($childSubtree)) {
                echo "[" . count($childSubtree) . " subcategories]\n";
            } else {
                echo "$childSubtree\n";
            }
            $child_count++;
        }
        echo "]\n";
    } else {
        echo "$subtree\n";
    }
    $sample_count++;
}

if (count($categoryTree) > 5) {
    echo "... and " . (count($categoryTree) - 5) . " more root categories\n";
}

echo "\n=== FULL TREE (JSON) ===\n";
echo json_encode($categoryTree, JSON_PRETTY_PRINT);

echo "\n\n=== SUMMARY ===\n";
echo "Task completed " . ($execution_time < 2.0 ? "successfully" : "with time limit exceeded") . "\n";
echo "Final execution time: " . round($execution_time, 4) . " seconds\n";
?>
