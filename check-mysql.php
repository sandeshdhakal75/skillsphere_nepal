<?php
require_once __DIR__ . '/config/config.php';

try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';charset=utf8mb4',
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::MYSQL_ATTR_USE_BUFFERED_QUERY => true,
        ]
    );

    echo "<h1>Database Connection Info</h1>";
    echo "<p><strong>Host:</strong> " . htmlspecialchars(DB_HOST) . ":" . htmlspecialchars(DB_PORT) . "</p>";
    echo "<p><strong>User:</strong> " . htmlspecialchars(DB_USER) . "</p>";
    
    // List all databases
    $dbs = $pdo->query("SHOW DATABASES")->fetchAll(PDO::FETCH_COLUMN);
    echo "<h2>Databases:</h2><ul>";
    foreach ($dbs as $db) {
        echo "<li>" . htmlspecialchars($db) . "</li>";
    }
    echo "</ul>";

    // List tables in skillsphere database
    try {
        $pdo->exec("USE skillsphere");
        echo "<h2>Tables in skillsphere:</h2><ul>";
        $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
        if (empty($tables)) {
            echo "<li>No tables found</li>";
        } else {
            foreach ($tables as $t) {
                echo "<li>" . htmlspecialchars($t) . "</li>";
            }
        }
        echo "</ul>";
    } catch (PDOException $e) {
        echo "<p><strong>skillsphere database not accessible:</strong> " . htmlspecialchars($e->getMessage()) . "</p>";
    }

} catch (PDOException $e) {
    echo "<h1>Connection Error</h1>";
    echo "<p>" . htmlspecialchars($e->getMessage()) . "</p>";
}
