<?php

$start_time = microtime(true);

// Database connection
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

// Fetch all categories (uncached)
$stmt = $pdo->prepare("SELECT SQL_NO_CACHE categories_id, parent_id FROM categories ORDER BY categories_id");
$stmt->execute();
$categories = $stmt->fetchAll();

// Build tree
function buildTree($categories) {
    $children = [];
    $tree = [];
    
    // Group children by parent
    foreach ($categories as $cat) {
        $id = $cat['categories_id'];
        $parent = $cat['parent_id'];
        
        if ($parent == 0) {
            $tree[$id] = $id;
        } else {
            $children[$parent][] = $id;
        }
    }
    
    // Build recursively
    function build($id, $children) {
        if (!isset($children[$id])) {
            return $id; // No children - return ID
        }
        
        $result = [];
        foreach ($children[$id] as $child) {
            $result[$child] = build($child, $children);
        }
        return $result;
    }
    
    $result = [];
    foreach ($tree as $rootId => $value) {
        $result[$rootId] = build($rootId, $children);
    }
    
    return $result;
}

$tree = buildTree($categories);
$execution_time = microtime(true) - $start_time;

// Output result
echo json_encode($tree, JSON_PRETTY_PRINT);

// Performance info to stderr
fwrite(STDERR, "Execution time: " . round($execution_time, 4) . "s\n");
fwrite(STDERR, "Categories processed: " . count($categories) . "\n");
fwrite(STDERR, "Memory usage: " . round(memory_get_peak_usage(true) / 1024 / 1024, 2) . "MB\n");
?>
