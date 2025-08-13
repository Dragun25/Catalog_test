<?php

require_once __DIR__ . '/../config/Database.php';

class Category {
    private $db;
    private $id;
    private $name;
    private $parent_id;
    private $created_at;
    
    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }
    
    // Getters
    public function getId() { return $this->id; }
    public function getName() { return $this->name; }
    public function getParentId() { return $this->parent_id; }
    public function getCreatedAt() { return $this->created_at; }
    
    // Setters
    public function setId($id) { $this->id = $id; }
    public function setName($name) { $this->name = $name; }
    public function setParentId($parent_id) { $this->parent_id = $parent_id; }
    public function setCreatedAt($created_at) { $this->created_at = $created_at; }
    
    /**
     * Get all categories with product counts
     */
    public function getAllWithProductCounts() {
        $sql = "SELECT c.*, COUNT(p.id) as product_count 
                FROM categories c 
                LEFT JOIN products p ON c.id = p.category_id 
                WHERE c.parent_id IS NULL
                GROUP BY c.id 
                ORDER BY c.name ASC";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll();
    }
    
    /**
     * Get category by ID
     */
    public function getById($id) {
        $sql = "SELECT * FROM categories WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        
        $result = $stmt->fetch();
        if ($result) {
            $this->id = $result['id'];
            $this->name = $result['name'];
            $this->parent_id = $result['parent_id'];
            $this->created_at = $result['created_at'];
            return $this;
        }
        return null;
    }
    
    /**
     * Get all categories
     */
    public function getAll() {
        $sql = "SELECT * FROM categories ORDER BY name ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll();
    }
    
    /**
     * Create new category
     */
    public function create($name, $parent_id = null) {
        $sql = "INSERT INTO categories (name, parent_id) VALUES (:name, :parent_id)";
        $stmt = $this->db->prepare($sql);
        $stmt->bindParam(':name', $name);
        $stmt->bindParam(':parent_id', $parent_id);
        
        if ($stmt->execute()) {
            $this->id = $this->db->lastInsertId();
            $this->name = $name;
            $this->parent_id = $parent_id;
            return true;
        }
        return false;
    }
}
