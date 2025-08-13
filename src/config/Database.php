<?php

require_once __DIR__ . '/Config.php';

class Database {
    private static $instance = null;
    private $connection;
    
    private function __construct() {
        // Load configuration
        Config::load();
        
        $host = Config::get('database.host');
        $database = Config::get('database.name');
        $username = Config::get('database.user');
        $password = Config::get('database.pass');
        $charset = Config::get('database.charset');
        
        try {
            $this->connection = new PDO(
                "mysql:host={$host};dbname={$database};charset={$charset}",
                $username,
                $password,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false
                ]
            );
        } catch (PDOException $e) {
            throw new Exception("Database connection failed: " . $e->getMessage());
        }
    }
    
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    public function getConnection() {
        return $this->connection;
    }
    
    // Prevent cloning and unserialization
    private function __clone() {}
    public function __wakeup() {}
}
