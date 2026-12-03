<?php
require_once __DIR__.'/config/config.php';
header('Referrer-Policy: no-referrer');
header('Cache-Control: no-store, private');
$token=trim((string)($_POST['token']??$_GET['token']??''));
$validFormat=(bool)preg_match('/^[a-f0-9]{64}$/',$token);
$tokenHash=$validFormat?hash('sha256',$token):str_repeat('0',64);
$lookup=db()->prepare(
 "SELECT t.id,t.user_id FROM password_reset_tokens t JOIN users u ON u.id=t.user_id
  WHERE t.token_hash=? AND t.used_at IS NULL AND t.expires_at>CURRENT_TIMESTAMP AND u.status='active' LIMIT 1"
);
$lookup->execute([$tokenHash]);$reset=$lookup->fetch();
$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf();
 $password=$_POST['password']??'';$confirmation=$_POST['password_confirmation']??'';
 if(!$reset){
  $error=tr('This reset link is invalid or has expired. Request a new one.');
 }elseif(strlen($password)<12){
  $error=tr('Password must be at least 12 characters.');
 }elseif(!hash_equals($password,$confirmation)){
  $error=tr('The password confirmation does not match.');
 }else{
  $pdo=db();$pdo->beginTransaction();
  $lock=$pdo->prepare(
   "SELECT t.id,t.user_id FROM password_reset_tokens t JOIN users u ON u.id=t.user_id
    WHERE t.token_hash=? AND t.used_at IS NULL AND t.expires_at>CURRENT_TIMESTAMP AND u.status='active' FOR UPDATE"
  );
  $lock->execute([$tokenHash]);$locked=$lock->fetch();
  if(!$locked){
   $pdo->rollBack();$error=tr('This reset link is invalid or has expired. Request a new one.');
  }else{
   $update=$pdo->prepare('UPDATE users SET password_hash=? WHERE id=?');
   $update->execute([password_hash($password,PASSWORD_DEFAULT),(int)$locked['user_id']]);
   $consume=$pdo->prepare('UPDATE password_reset_tokens SET used_at=CURRENT_TIMESTAMP WHERE user_id=? AND used_at IS NULL');
   $consume->execute([(int)$locked['user_id']]);
   $revoke=$pdo->prepare('UPDATE user_sessions SET revoked_at=CURRENT_TIMESTAMP WHERE user_id=? AND revoked_at IS NULL');
   $revoke->execute([(int)$locked['user_id']]);
   $audit=$pdo->prepare("INSERT INTO audit_logs(user_id,action,entity_type,entity_id,ip_address) VALUES(?,'password_reset','user',?,?)");
   $audit->execute([(int)$locked['user_id'],(string)$locked['user_id'],client_ip()]);
   $pdo->commit();
   flash('success',tr('Your password has been updated. Sign in with your new password.'));
   header('Location: '.url('login.php'));exit;
  }
 }
}
$pageTitle=tr('Choose a new password');require __DIR__.'/includes/header.php';
?>
<section class="auth-wrap"><div class="auth-card"><span class="eyebrow"><?= e(tr('ACCOUNT RECOVERY')) ?></span><h1><?= e(tr('Choose a new password')) ?></h1><?php if($error): ?><div class="form-error"><?= e($error) ?></div><?php endif; ?><?php if($reset): ?><p><?= e(tr('Choose a new password for your account.')) ?></p><form method="post" class="form-stack"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="token" value="<?= e($token) ?>"><label><?= e(tr('New password')) ?><input type="password" name="password" required minlength="12" autocomplete="new-password"></label><label><?= e(tr('Confirm password')) ?><input type="password" name="password_confirmation" required minlength="12" autocomplete="new-password"></label><button class="btn btn-primary btn-full"><?= e(tr('Update password')) ?></button></form><?php else: ?><p><?= e(tr('This reset link is invalid or has expired. Request a new link to continue.')) ?></p><a class="btn btn-primary btn-full" href="<?= url('forgot-password.php') ?>"><?= e(tr('Request a new link')) ?></a><?php endif; ?></div></section>
<?php require __DIR__.'/includes/footer.php'; ?>
