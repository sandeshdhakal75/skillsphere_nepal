<?php
require_once __DIR__.'/config/config.php';
if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);header('Allow: POST');exit(e(tr('Method not allowed.')));}
verify_csrf();
end_user_session();
audit_log('logout','user',logged_in()?(string)current_user()['id']:null);
$language=current_language();
$_SESSION=[];
session_regenerate_id(true);
$_SESSION['language']=$language;
$_SESSION['csrf']=bin2hex(random_bytes(32));
header('Location: '.url('index.php'));exit;
