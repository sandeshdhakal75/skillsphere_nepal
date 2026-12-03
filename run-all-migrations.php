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

    echo "<h1>Running All Migrations</h1>";

    $migrations = [
        '016_background_images.sql',
        '017_background_images_toggle.sql',
        '018_social_media_posts.sql',
        '019_audience_visibility.sql',
        '020_demo_content.sql',
    ];

    $totalStatements = 0;
    foreach ($migrations as $file) {
        $path = __DIR__ . '/database/migrations/' . $file;
        if (!is_file($path)) {
            echo "<p><strong>$file:</strong> NOT FOUND</p>";
            continue;
        }
        $sql = file_get_contents($path);
        $statements = array_filter(array_map('trim', explode(';', $sql)));
        $fileCount = 0;
        foreach ($statements as $stmt) {
            $trimmed = trim($stmt);
            if ($trimmed === '' || str_starts_with($trimmed, '--')) continue;
            try {
                $pdo->exec($trimmed . ';');
                $fileCount++;
                $totalStatements++;
            } catch (PDOException $e) {
                // Ignore duplicate key errors and column already exists
            }
        }
        echo "<p><strong>$file:</strong> $fileCount statements executed</p>";
    }

    echo "<p><strong>Total: $totalStatements statements</strong></p>";

    // Verify content
    echo "<h2>Content Verification</h2>";
    $tables = ['categories', 'courses', 'mentors', 'articles', 'social_media_posts', 'background_images', 'homepage_images', 'site_settings'];
    foreach ($tables as $table) {
        try {
            $count = $pdo->query("SELECT COUNT(*) FROM $table")->fetchColumn();
            echo "<p><strong>$table:</strong> $count rows</p>";
        } catch (PDOException $e) {
            echo "<p><strong>$table:</strong> TABLE MISSING</p>";
        }
    }

    echo "<hr>";
    echo "<p><a href='" . url('index.php') . "'>Go to homepage</a></p>";
    echo "<p><a href='" . url('admin/homepage.php') . "'>Go to admin dashboard</a></p>";
    echo "<p><a href='" . url('admin/social-media.php') . "'>Manage social media</a></p>";
    echo "<p><a href='" . url('admin/background-images.php') . "'>Manage background images</a></p>";
    echo "<p><small>Delete this file after use: <code>run-all-migrations.php</code></small></p>";
} catch (PDOException $e) {
    echo "<h1>Database Error</h1>";
    echo "<p>" . htmlspecialchars($e->getMessage()) . "</p>";
}
