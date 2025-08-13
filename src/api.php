<?php

// Enable error reporting for development
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Set content type to JSON
header('Content-Type: application/json');

// Enable CORS if needed
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

try {
    // Include required files
    require_once __DIR__ . '/controllers/ProductController.php';
    
    // Get action from request
    $action = $_GET['action'] ?? '';
    
    // Create controller instance
    $controller = new ProductController();
    
    // Route to appropriate method
    switch ($action) {
        case 'getProducts':
            $category = $_GET['category'] ?? null;
            $sort = $_GET['sort'] ?? 'name';
            $page = (int)($_GET['page'] ?? 1);
            $search = $_GET['search'] ?? null;
            
            $products = $controller->getProducts($category, $sort, $page, $search);
            echo json_encode($products);
            break;
            
        case 'getProduct':
            $controller->getProduct();
            break;
            
        case 'searchProducts':
            $query = $_GET['query'] ?? '';
            $limit = (int)($_GET['limit'] ?? 10);
            
            if (empty($query)) {
                echo json_encode(['success' => false, 'message' => 'Search query is required']);
                break;
            }
            
            $results = $controller->searchProducts($query, $limit);
            echo json_encode($results);
            break;
            
        default:
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => 'Invalid action specified'
            ]);
            break;
    }
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Server error: ' . $e->getMessage()
    ]);
}
