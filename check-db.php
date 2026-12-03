<?php
require_once __DIR__ . '/config/config.php';

try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::MYSQL_ATTR_USE_BUFFERED_QUERY => true,
        ]
    );

    echo "<h1>Database Status</h1>";
    
    $tables = ['categories', 'courses', 'mentors', 'articles', 'social_media_posts', 'background_images', 'homepage_images', 'site_settings'];
    foreach ($tables as $table) {
        try {
            $count = $pdo->query("SELECT COUNT(*) FROM $table")->fetchColumn();
            echo "<p><strong>$table:</strong> $count rows</p>";
        } catch (PDOException $e) {
            echo "<p><strong>$table:</strong> ERROR - " . htmlspecialchars($e->getMessage()) . "</p>";
        }
    }

    // Run migration
    $sql = file_get_contents(__DIR__ . '/database/migrations/020_demo_content.sql');
    $statements = array_filter(array_map('trim', explode(';', $sql)));
    $count = 0;
    foreach ($statements as $stmt) {
        $trimmed = trim($stmt);
        if ($trimmed === '' || str_starts_with($trimmed, '--')) continue;
        try { $pdo->exec($trimmed . ';'); $count++; } catch (PDOException $e) { /* ignore */ }
    }
    echo "<p><strong>Migration executed: $count statements</strong></p>";

    // Show content after migration
    echo "<h2>Content After Migration</h2>";
    foreach ($tables as $table) {
        try {
            $count = $pdo->query("SELECT COUNT(*) FROM $table")->fetchColumn();
            echo "<p><strong>$table:</strong> $count rows</p>";
        } catch (PDOException $e) {
            echo "<p><strong>$table:</strong> ERROR - " . htmlspecialchars($e->getMessage()) . "</p>";
        }
    }

    echo "<p><a href='" . url('index.php') . "'>Go to homepage</a></p>";
    echo "<p><a href='" . url('admin/homepage.php') . "'>Go to admin dashboard</a></p>";
} catch (PDOException $e) {
    echo "<h1>Database Error</h1>";
    echo "<p>" . htmlspecialchars($e->getMessage()) . "</p>";
}
