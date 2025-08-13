<?php

require_once __DIR__ . '/../config/Database.php';

class Product {
    private $db;
    private $id;
    private $name;
    private $price;
    private $category_id;
    private $created_at;
    
    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }
    
    // Getters
    public function getId() { return $this->id; }
    public function getName() { return $this->name; }
    public function getPrice() { return $this->price; }
    public function getCategoryId() { return $this->category_id; }
    public function getCreatedAt() { return $this->created_at; }
    
    // Setters
    public function setId($id) { $this->id = $id; }
    public function setName($name) { $this->name = $name; }
    public function setPrice($price) { $this->price = $price; }
    public function setCategoryId($category_id) { $this->category_id = $category_id; }
    public function setCreatedAt($created_at) { $this->created_at = $created_at; }
    
    /**
     * Get all products with optional filtering and sorting
     */
    public function getAll($category_id = null, $sort = 'name', $limit = null, $offset = null) {
        $sql = "SELECT p.*, c.name as category_name 
                FROM products p 
                LEFT JOIN categories c ON p.category_id = c.id";
        
        $params = [];
        
        if ($category_id) {
            $sql .= " WHERE p.category_id = :category_id";
            $params[':category_id'] = $category_id;
        }
        
        // Add sorting
        switch ($sort) {
            case 'price_asc':
                $sql .= " ORDER BY p.price ASC";
                break;
            case 'price_desc':
                $sql .= " ORDER BY p.price DESC";
                break;
            case 'newest':
                $sql .= " ORDER BY p.created_at DESC";
                break;
            case 'name':
            default:
                $sql .= " ORDER BY p.name ASC";
                break;
        }
        
        if ($limit) {
            $sql .= " LIMIT :limit";
            $params[':limit'] = $limit;
            
            if ($offset) {
                $sql .= " OFFSET :offset";
                $params[':offset'] = $offset;
            }
        }
        
        $stmt = $this->db->prepare($sql);
        
        foreach ($params as $key => $value) {
            if ($key === ':limit' || $key === ':offset') {
                $stmt->bindValue($key, $value, PDO::PARAM_INT);
            } else {
                $stmt->bindValue($key, $value);
            }
        }
        
        $stmt->execute();
        $products = $stmt->fetchAll();
        
        // Add image paths based on category
        foreach ($products as &$product) {
            $product['image'] = $this->getCategoryImage($product['category_name']);
        }
        
        return $products;
    }
    
    /**
     * Get category-specific image
     */
    private function getCategoryImage($categoryName) {
        $imageMap = [
            'Electronics' => 'assets/images/electronics.svg',
            'Clothing' => 'assets/images/clothing.svg',
            'Books' => 'assets/images/books.svg',
            'Home & Garden' => 'assets/images/home-garden.svg',
            'Sports' => 'assets/images/sports.svg'
        ];
        
        return $imageMap[$categoryName] ?? 'assets/images/placeholder-product.svg';
    }
    
    /**
     * Get product by ID
     */
    public function getById($id) {
        $sql = "SELECT p.*, c.name as category_name 
                FROM products p 
                LEFT JOIN categories c ON p.category_id = c.id 
                WHERE p.id = :id";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        
        $result = $stmt->fetch();
        if ($result) {
            $this->id = $result['id'];
            $this->name = $result['name'];
            $this->price = $result['price'];
            $this->category_id = $result['category_id'];
            $this->created_at = $result['created_at'];
            
            // Add image path
            $result['image'] = $this->getCategoryImage($result['category_name']);
            
            return $result;
        }
        return null;
    }
    
    /**
     * Get products count by category
     */
    public function getCountByCategory($category_id = null) {
        $sql = "SELECT COUNT(*) as count FROM products";
        $params = [];
        
        if ($category_id) {
            $sql .= " WHERE category_id = :category_id";
            $params[':category_id'] = $category_id;
        }
        
        $stmt = $this->db->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        
        $stmt->execute();
        $result = $stmt->fetch();
        return $result['count'];
    }
    
    /**
     * Create new product
     */
    public function create($name, $price, $category_id) {
        $sql = "INSERT INTO products (name, price, category_id) VALUES (:name, :price, :category_id)";
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':name', $name);
        $stmt->bindParam(':price', $price);
        $stmt->bindParam(':category_id', $category_id);
        
        if ($stmt->execute()) {
            $this->id = $this->db->lastInsertId();
            $this->name = $name;
            $this->price = $price;
            $this->category_id = $category_id;
            return true;
        }
        return false;
    }
    
    /**
     * Search products by query
     */
    public function searchProducts($query, $limit = 10) {
        try {
            $db = Database::getInstance()->getConnection();
            
            // Sanitize search query
            $searchTerm = '%' . $query . '%';
            
            // Count total results
            $countSql = "
                SELECT COUNT(*) as total
                FROM products p
                JOIN categories c ON p.category_id = c.id
                WHERE p.name LIKE ? OR c.name LIKE ?
            ";
            
            $countStmt = $db->prepare($countSql);
            $countStmt->execute([$searchTerm, $searchTerm]);
            $totalFound = $countStmt->fetch(PDO::FETCH_ASSOC)['total'];
            
            // Get search results
            $sql = "
                SELECT 
                    p.id,
                    p.name,
                    p.price,
                    p.category_id,
                    p.created_at,
                    c.name as category_name
                FROM products p
                JOIN categories c ON p.category_id = c.id
                WHERE p.name LIKE ? OR c.name LIKE ?
                ORDER BY p.name ASC
                LIMIT ?
            ";
            
            $stmt = $db->prepare($sql);
            $stmt->execute([$searchTerm, $searchTerm, $limit]);
            $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Add image paths
            foreach ($products as &$product) {
                $product['image'] = $this->getCategoryImage($product['category_id']);
            }
            
            return [
                'products' => $products,
                'total_found' => $totalFound
            ];
            
        } catch (PDOException $e) {
            error_log("Search error: " . $e->getMessage());
            throw new Exception("Search failed: " . $e->getMessage());
        }
    }
}
