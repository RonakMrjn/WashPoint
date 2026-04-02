<?php
require_once '../includes/config.php';

function executeSQLFile($pdo, $file) {
    $sql = file_get_contents($file);
    $statements = array_filter(array_map('trim', explode(';', $sql)));
    
    foreach ($statements as $statement) {
        if (!empty($statement)) {
            try {
                $pdo->exec($statement);
            } catch (PDOException $e) {
                echo "Error executing statement: " . $e->getMessage() . "\n";
                return false;
            }
        }
    }
    return true;
}

try {
    // Create connection without database
    $dsn = "mysql:host=" . DB_HOST . ";charset=utf8mb4";
    $pdo = new PDO($dsn, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Execute initialization script
    $sqlFile = __DIR__ . '/init.sql';
    if (file_exists($sqlFile)) {
        if (executeSQLFile($pdo, $sqlFile)) {
            echo "Database initialized successfully!\n";
        } else {
            echo "Error initializing database.\n";
        }
    } else {
        echo "SQL file not found: $sqlFile\n";
    }
} catch (PDOException $e) {
    echo "Connection failed: " . $e->getMessage() . "\n";
} 