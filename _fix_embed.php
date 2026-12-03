<?php
require 'config/config.php';
$pdo = new PDO('mysql:host='.DB_HOST.';port='.DB_PORT.';dbname='.DB_NAME.';charset=utf8mb4', DB_USER, DB_PASS, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);

// Fix embed URLs for demo posts
$updates = [
    2 => ['youtube', 'https://www.youtube.com/embed/dQw4w9WgXcQ'],     // valid 11-char YouTube ID
    5 => ['youtube', 'https://www.youtube.com/embed/dQw4w9WgXcQ'],
    8 => ['youtube', 'https://www.youtube.com/embed/dQw4w9WgXcQ'],
    3 => ['tiktok', 'https://www.tiktok.com/embed/video/7028289478872050721'],  // valid TikTok video ID
    6 => ['tiktok', 'https://www.tiktok.com/embed/video/7028289478872050721'],
    9 => ['tiktok', 'https://www.tiktok.com/embed/video/7028289478872050721'],
    // Facebook: regular video URL won't embed in iframe; leave embed_url empty
    // We'll handle Facebook with click-to-external only
];

foreach ($updates as $id => [$platform, $embedUrl]) {
    $pdo->prepare("UPDATE social_media_posts SET embed_url = ? WHERE id = ? AND platform = ?")
        ->execute([$embedUrl, (int)$id, $platform]);
    echo "Updated post $id ($platform): $embedUrl".PHP_EOL;
}

echo PHP_EOL."Done. Facebook posts keep empty embed_url (cannot iframe-embed).".PHP_EOL;
