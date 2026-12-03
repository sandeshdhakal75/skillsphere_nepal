<?php
require_once __DIR__.'/config/config.php';
$message='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf();
 $email=strtolower(trim($_POST['email']??''));
 if(filter_var($email,FILTER_VALIDATE_EMAIL)){
  $pdo=db();
  $ip=client_ip();
  $ipLimit=$pdo->prepare('SELECT COUNT(*) FROM password_reset_tokens WHERE request_ip=? AND created_at>=DATE_SUB(CURRENT_TIMESTAMP,INTERVAL 1 HOUR)');
  $ipLimit->execute([$ip]);
  if((int)$ipLimit->fetchColumn()<10){
   $userStmt=$pdo->prepare("SELECT id,email FROM users WHERE email=? AND status='active' LIMIT 1");
   $userStmt->execute([$email]);$user=$userStmt->fetch();
   if($user){
    $userLimit=$pdo->prepare('SELECT COUNT(*) FROM password_reset_tokens WHERE user_id=? AND created_at>=DATE_SUB(CURRENT_TIMESTAMP,INTERVAL 1 HOUR)');
    $userLimit->execute([$user['id']]);
    if((int)$userLimit->fetchColumn()<3){
     $token=bin2hex(random_bytes(32));
     $pdo->beginTransaction();
     $invalidate=$pdo->prepare('UPDATE password_reset_tokens SET used_at=CURRENT_TIMESTAMP WHERE user_id=? AND used_at IS NULL');
     $invalidate->execute([$user['id']]);
     $insert=$pdo->prepare('INSERT INTO password_reset_tokens(user_id,token_hash,request_ip,expires_at) VALUES(?,?,?,DATE_ADD(CURRENT_TIMESTAMP,INTERVAL 1 HOUR))');
     $insert->execute([$user['id'],hash('sha256',$token),$ip]);
     $pdo->commit();
     $resetUrl=APP_URL.'/reset-password.php?token='.urlencode($token);
     $subject='Reset your SkillSphere Nepal password';
     $body="A password reset was requested for your SkillSphere Nepal account.\n\nUse this link within one hour:\n{$resetUrl}\n\nIf you did not request this, you can ignore this message.";
     if(!filter_var(MAIL_FROM,FILTER_VALIDATE_EMAIL)||!mail($user['email'],$subject,$body,'From: '.MAIL_FROM)){
      error_log('SkillSphere password reset email could not be sent; configure PHP mail and MAIL_FROM.');
     }
    }
   }
  }
 }
 $message=tr('If an active account matches that email address, a password reset link will be sent.');
}
$pageTitle=tr('Forgot your password?');require __DIR__.'/includes/header.php';
?>
<section class="auth-wrap"><div class="auth-card"><span class="eyebrow"><?= e(tr('ACCOUNT RECOVERY')) ?></span><h1><?= e(tr('Forgot your password?')) ?></h1><p><?= e(tr('Enter your account email and we will send a secure reset link if the account is active.')) ?></p><?php if($message): ?><div class="form-success"><?= e($message) ?></div><?php endif; ?><form method="post" class="form-stack"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><label><?= e(tr('Email address')) ?><input type="email" name="email" required autocomplete="email"></label><button class="btn btn-primary btn-full"><?= e(tr('Send reset link')) ?></button></form><p class="auth-switch"><a href="<?= url('login.php') ?>"><?= e(tr('Back to sign in')) ?></a></p></div></section>
<?php require __DIR__.'/includes/footer.php'; ?>
