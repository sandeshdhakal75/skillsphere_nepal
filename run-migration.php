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

    $sql = file_get_contents(__DIR__ . '/database/migrations/020_demo_content.sql');
    $statements = array_filter(array_map('trim', explode(';', $sql)));

    $count = 0;
    $errors = [];
    foreach ($statements as $stmt) {
        $trimmed = trim($stmt);
        if ($trimmed === '' || str_starts_with($trimmed, '--')) {
            continue;
        }
        try {
            $pdo->exec($trimmed . ';');
            $count++;
        } catch (PDOException $e) {
            $errors[] = $e->getMessage();
        }
    }

    echo "<h1>Migration Complete</h1>";
    echo "<p>Executed <strong>$count</strong> SQL statements from <code>020_demo_content.sql</code>.</p>";
    if (!empty($errors)) {
        echo "<h3>Some statements had warnings (usually expected):</h3>";
        echo "<ul>";
        foreach ($errors as $err) {
            echo "<li>" . htmlspecialchars($err) . "</li>";
        }
        echo "</ul>";
    }
    echo "<p><a href='" . url('index.php') . "'>Go to homepage</a></p>";
    echo "<p><a href='" . url('admin/homepage.php') . "'>Go to admin dashboard</a></p>";
    echo "<p><a href='" . url('admin/social-media.php') . "'>Manage social media</a></p>";
    echo "<p><a href='" . url('admin/background-images.php') . "'>Manage background images</a></p>";
} catch (PDOException $e) {
    echo "<h1>Database Error</h1>";
    echo "<p>" . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<p>Make sure MySQL is running and the <code>skillsphere</code> database exists.</p>";
}
