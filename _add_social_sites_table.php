<?php
require 'config/config.php';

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

    echo "<h1>Add Social Media Sites Table</h1>";

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS social_media_sites (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            platform VARCHAR(50) NOT NULL,
            url VARCHAR(500) NOT NULL,
            icon VARCHAR(50) DEFAULT '',
            sort_order INT UNSIGNED NOT NULL DEFAULT 0,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            created_by INT UNSIGNED NOT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_active_sort (is_active, sort_order)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
    echo "<p>Created social_media_sites table</p>";

    // Insert default sites
    $defaultSites = [
        ['facebook', 'https://facebook.com/skillspherenepal', '📘', 1, 1],
        ['youtube', 'https://youtube.com/@skillspherenepal', '▶️', 2, 1],
        ['tiktok', 'https://tiktok.com/@skillspherenepal', '🎵', 3, 1],
        ['instagram', 'https://instagram.com/skillspherenepal', '📸', 4, 1],
        ['linkedin', 'https://linkedin.com/company/skillsphere-nepal', '💼', 5, 1],
    ];

    foreach ($defaultSites as [$platform, $url, $icon, $sort, $active]) {
        $existing = $pdo->prepare('SELECT id FROM social_media_sites WHERE platform=?')->execute([$platform]) ? null : null;
        $stmt = $pdo->prepare('SELECT id FROM social_media_sites WHERE platform=?');
        $stmt->execute([$platform]);
        if (!$stmt->fetch()) {
            $pdo->prepare('INSERT INTO social_media_sites(platform,url,icon,sort_order,is_active,created_by) VALUES(?,?,?,?,?,?)')
                ->execute([$platform, $url, $icon, (int)$sort, (int)$active, 1]);
            echo "<p>Added $platform</p>";
        }
    }

    echo "<hr>";
    echo "<p><a href='" . url('index.php') . "'>Go to homepage</a></p>";
    echo "<p><a href='" . url('admin/social-media.php') . "'>Manage social media</a></p>";
} catch (PDOException $e) {
    echo "<h1>Error</h1>";
    echo "<p>" . htmlspecialchars($e->getMessage()) . "</p>";
}
