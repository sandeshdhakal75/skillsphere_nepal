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

    echo "<h1>Add Embed URL Support</h1>";

    // Add embed_url column to social_media_posts
    try {
        $pdo->exec("ALTER TABLE social_media_posts ADD COLUMN embed_url VARCHAR(500) NOT NULL DEFAULT '' AFTER video_url");
        echo "<p>Added embed_url column to social_media_posts</p>";
    } catch (PDOException $e) {
        echo "<p>embed_url column may already exist: " . htmlspecialchars($e->getMessage()) . "</p>";
    }

    // Generate embed URLs for existing posts
    $posts = $pdo->query("SELECT id, platform, video_url FROM social_media_posts")->fetchAll();
    foreach ($posts as $post) {
        $embedUrl = '';
        $platform = $post['platform'];
        $videoUrl = $post['video_url'];

        if ($platform === 'youtube') {
            // Extract video ID from youtube URL
            if (preg_match('/(?:v=|youtu\.be\/)([a-zA-Z0-9_-]{11})/', $videoUrl, $m)) {
                $embedUrl = 'https://www.youtube.com/embed/' . $m[1];
            }
        } elseif ($platform === 'tiktok') {
            // Extract video ID from tiktok URL
            if (preg_match('/\/video\/(\d+)/', $videoUrl, $m)) {
                $embedUrl = 'https://www.tiktok.com/embed/video/' . $m[1];
            }
        } elseif ($platform === 'facebook') {
            // Facebook embed is limited; keep video_url for linking
            $embedUrl = $videoUrl;
        }

        if ($embedUrl) {
            $pdo->prepare("UPDATE social_media_posts SET embed_url = ? WHERE id = ?")
                ->execute([$embedUrl, (int)$post['id']]);
        }
    }
    echo "<p>Generated embed URLs for " . count($posts) . " existing posts</p>";

    echo "<hr>";
    echo "<p><a href='" . url('index.php') . "'>Go to homepage</a></p>";
    echo "<p><a href='" . url('admin/social-media.php') . "'>Manage social media</a></p>";
} catch (PDOException $e) {
    echo "<h1>Error</h1>";
    echo "<p>" . htmlspecialchars($e->getMessage()) . "</p>";
}
