<?php
// Database configuration
$DB_HOST = '127.0.0.1';
$DB_PORT = 3306;
$DB_NAME = 'contact_db';
$DB_USER = 'root';
$DB_PASS = '';
$DB_CHAR = 'utf8mb4';

$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
];

function getPDO() {
    global $DB_HOST, $DB_PORT, $DB_NAME, $DB_USER, $DB_PASS, $DB_CHAR, $options;
    static $pdo = null;
    
    if ($pdo !== null) {
        return $pdo;
    }

    try {
        // Connect to MySQL server
        $dsn = "mysql:host=$DB_HOST;port=$DB_PORT;charset=$DB_CHAR";
        $pdo = new PDO($dsn, $DB_USER, $DB_PASS, $options);

        // Create database if it doesn't exist
        $pdo->exec("CREATE DATABASE IF NOT EXISTS `$DB_NAME`");
        $pdo->exec("USE `$DB_NAME`");

        // Create table if it doesn't exist
        $createTableSQL = "
            CREATE TABLE IF NOT EXISTS contacts (
                id INT AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(100) NOT NULL,
                email VARCHAR(150),
                phone VARCHAR(50),
                address TEXT,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=$DB_CHAR;
        ";
        $pdo->exec($createTableSQL);

        return $pdo;

    } catch (PDOException $ex) {
        die("Database connection failed: " . $ex->getMessage());
    }
}
?>