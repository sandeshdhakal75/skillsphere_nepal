<?php
require_once __DIR__ . '/config/config.php';

try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER,
        DB_PASS,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );

    $sql = file_get_contents(__DIR__ . '/database/migrations/020_demo_content.sql');
    $statements = array_filter(array_map('trim', explode(';', $sql)));

    $count = 0;
    foreach ($statements as $stmt) {
        if (trim($stmt) === '' || str_starts_with(trim($stmt), '--')) {
            continue;
        }
        $pdo->exec($stmt . ';');
        $count++;
    }

    echo "<h1>Migration Complete</h1>";
    echo "<p>Executed <strong>$count</strong> SQL statements from <code>020_demo_content.sql</code>.</p>";
    echo "<p><a href='" . url('index.php') . "'>Go to homepage</a></p>";
    echo "<p><a href='" . url('admin/homepage.php') . "'>Go to admin dashboard</a></p>";
    echo "<p><a href='" . url('admin/social-media.php') . "'>Manage social media</a></p>";
    echo "<p><a href='" . url('admin/background-images.php') . "'>Manage background images</a></p>";
} catch (PDOException $e) {
    echo "<h1>Database Error</h1>";
    echo "<p>" . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<p>Make sure MySQL is running and the <code>skillsphere</code> database exists.</p>";
}
