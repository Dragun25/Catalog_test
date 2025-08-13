<?php

require_once __DIR__ . '/../models/Product.php';
require_once __DIR__ . '/../models/Category.php';

class ProductController {
    private $productModel;
    private $categoryModel;
    
    public function __construct() {
        $this->productModel = new Product();
        $this->categoryModel = new Category();
    }
    
    /**
     * Main page action
     */
    public function index() {
        // Get parameters from URL
        $category_id = isset($_GET['category']) ? (int)$_GET['category'] : null;
        $sort = isset($_GET['sort']) ? $_GET['sort'] : 'name';
        $page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
        $per_page = 12;
        $offset = ($page - 1) * $per_page;
        
        // Get categories with product counts
        $categories = $this->categoryModel->getAllWithProductCounts();
        
        // Get products
        $products = $this->productModel->getAll($category_id, $sort, $per_page, $offset);
        
        // Get total products count for pagination (filtered)
        $total_products = $this->productModel->getCountByCategory($category_id);
        $total_pages = ceil($total_products / $per_page);
        
        // Get total products count for "All Products" (always all products)
        $total_all_products = $this->productModel->getCountByCategory(null);
        
        // Get selected category info
        $selected_category = null;
        if ($category_id) {
            $selected_category = $this->categoryModel->getById($category_id);
        }
        
        // Prepare data for view
        $data = [
            'categories' => $categories,
            'products' => $products,
            'selected_category' => $selected_category,
            'current_sort' => $sort,
            'current_page' => $page,
            'total_pages' => $total_pages,
            'total_products' => $total_products,
            'total_all_products' => $total_all_products,
            'category_id' => $category_id
        ];
        
        // Load view
        $this->loadView('products/index', $data);
    }
    
    /**
     * Get products with filtering, sorting, and pagination (AJAX)
     */
    public function getProducts($category = null, $sort = 'name', $page = 1, $search = null) {
        try {
            $productModel = new Product();
            
            if (!empty($search)) {
                // Search mode
                $searchResults = $productModel->searchProducts($search, 1000); // Get all matching results
                $allProducts = $searchResults['products'];
                $totalProducts = $searchResults['total_found'];
            } else {
                // Normal filtering mode
                $allProducts = $productModel->getAll($category, $sort);
                $totalProducts = count($allProducts);
            }
            
            // Pagination
            $itemsPerPage = 12;
            $totalPages = ceil($totalProducts / $itemsPerPage);
            $offset = ($page - 1) * $itemsPerPage;
            $products = array_slice($allProducts, $offset, $itemsPerPage);
            
            return [
                'success' => true,
                'products' => $products,
                'current_page' => $page,
                'total_pages' => $totalPages,
                'total_products' => $totalProducts,
                'search_query' => $search
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Failed to load products: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * AJAX endpoint for getting single product details
     */
    public function getProduct() {
        header('Content-Type: application/json');
        
        $product_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
        
        if (!$product_id) {
            echo json_encode(['success' => false, 'message' => 'Product ID required']);
            exit;
        }
        
        $product = $this->productModel->getById($product_id);
        
        if ($product) {
            echo json_encode(['success' => true, 'product' => $product]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Product not found']);
        }
        exit;
    }
    
    /**
     * Search products by query
     */
    public function searchProducts($query, $limit = 10) {
        try {
            $productModel = new Product();
            $results = $productModel->searchProducts($query, $limit);
            
            return [
                'success' => true,
                'products' => $results['products'],
                'total_found' => $results['total_found']
            ];
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Search failed: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Load view file
     */
    private function loadView($view, $data = []) {
        extract($data);
        $viewFile = __DIR__ . '/../views/' . $view . '.php';
        
        if (file_exists($viewFile)) {
            include $viewFile;
        } else {
            throw new Exception("View file not found: $viewFile");
        }
    }
}
