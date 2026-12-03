<?php
require 'config/config.php';
$pdo = new PDO('mysql:host='.DB_HOST.';port='.DB_PORT.';dbname='.DB_NAME.';charset=utf8mb4', DB_USER, DB_PASS, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$cols = $pdo->query('DESCRIBE site_settings')->fetchAll();
foreach($cols as $c) {
    echo $c['Field'].': '.$c['Type'].PHP_EOL;
}
echo PHP_EOL."--- Data ---".PHP_EOL;
$rows = $pdo->query('SELECT * FROM site_settings')->fetchAll();
foreach($rows as $r) {
    echo $r['setting_key'].' = '.$r['setting_value'].PHP_EOL;
}
