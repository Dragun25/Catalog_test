<?php

// Enable error reporting for development
error_reporting(E_ALL);
ini_set('display_errors', 1);

try {
    // Include the controller
    require_once __DIR__ . '/controllers/ProductController.php';
    
    // Create controller instance and run
    $controller = new ProductController();
    $controller->index();
    
} catch (Exception $e) {
    echo "<div class='alert alert-danger'>Error: " . htmlspecialchars($e->getMessage()) . "</div>";
}
