<?php
require_once __DIR__ . '/config/config.php';
header('Location: ' . url('index.php?ask_ai=1'), true, 302);
exit;
