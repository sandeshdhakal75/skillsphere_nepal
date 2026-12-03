<?php
require 'config/config.php';
$pdo = new PDO('mysql:host='.DB_HOST.';port='.DB_PORT.';dbname='.DB_NAME.';charset=utf8mb4', DB_USER, DB_PASS, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$posts = $pdo->query('SELECT id, platform, title, video_url, embed_url, is_active FROM social_media_posts ORDER BY id')->fetchAll();
foreach ($posts as $p) {
    echo $p['id'].' | '.str_pad($p['platform'],10).' | '.substr($p['title'],0,30).' | video: '.substr($p['video_url'],0,40).' | embed: '.substr($p['embed_url'],0,60).' | active: '.$p['is_active'].PHP_EOL;
}
