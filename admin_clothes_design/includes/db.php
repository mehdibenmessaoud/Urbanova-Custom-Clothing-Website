<?php
// Admin Clothes Design - Database Connection
require_once __DIR__ . '/config.php';

class Database {
    private $pdo;
    public function __construct() {
        global $db_host, $db_name, $db_user, $db_pass;
        $dsn = "mysql:host=$db_host;dbname=$db_name;charset=utf8mb4";
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];
        try {
            $this->pdo = new PDO($dsn, $db_user, $db_pass, $options);
        } catch (PDOException $e) {
            exit('Database connection failed: ' . $e->getMessage());
        }
    }
    public function getPdo() {
        return $this->pdo;
    }
} 
