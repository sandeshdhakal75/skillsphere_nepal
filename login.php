<?php
require_once __DIR__.'/config/config.php';
if(logged_in()&&current_session_valid()){header('Location: '.url('dashboard.php'));exit;}
$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf();$email=strtolower(trim($_POST['email']??''));$password=$_POST['password']??'';$ip=client_ip();
 $cleanupAfter=$_SESSION['login_attempt_cleanup']??0;
 if($cleanupAfter<time()-86400){db()->exec('DELETE FROM login_attempts WHERE attempted_at < DATE_SUB(CURRENT_TIMESTAMP, INTERVAL 30 DAY)');$_SESSION['login_attempt_cleanup']=time();}
 $attempts=db()->prepare('SELECT COUNT(*) FROM login_attempts WHERE email=? AND ip_address=? AND succeeded=0 AND attempted_at >= DATE_SUB(CURRENT_TIMESTAMP, INTERVAL 15 MINUTE)');
 $attempts->execute([substr($email,0,190),$ip]);
 $emailAttempts=(int)$attempts->fetchColumn();
 $ipAttempts=db()->prepare('SELECT COUNT(*) FROM login_attempts WHERE ip_address=? AND succeeded=0 AND attempted_at >= DATE_SUB(CURRENT_TIMESTAMP, INTERVAL 15 MINUTE)');
 $ipAttempts->execute([$ip]);
 if(strlen($email)>190||$emailAttempts>=8||(int)$ipAttempts->fetchColumn()>=40){
  $error=tr('Unable to sign in right now. Please try again later.');
 }else{
  $stmt=db()->prepare("SELECT id,name,email,password_hash,role,status FROM users WHERE email=? LIMIT 1");$stmt->execute([$email]);$user=$stmt->fetch();
  if($user && $user['status']==='active' && password_verify($password,$user['password_hash'])){
   $attempt=db()->prepare('INSERT INTO login_attempts(email,ip_address,succeeded) VALUES(?,?,1)');$attempt->execute([$email,$ip]);
   start_user_session($user);audit_log('login','user',(string)$user['id']);header('Location: '.url('dashboard.php'));exit;
  }
  $attempt=db()->prepare('INSERT INTO login_attempts(email,ip_address,succeeded) VALUES(?,?,0)');$attempt->execute([$email,$ip]);
  $error=tr('Invalid email or password.');
 }
}
$pageTitle=tr('Sign in');require __DIR__.'/includes/header.php';
?>
<section class="auth-wrap"><div class="auth-card"><span class="eyebrow"><?= e(tr('WELCOME BACK')) ?></span><h1><?= e(tr('Sign in to learn.')) ?></h1><p><?= e(tr('Continue where you left off.')) ?></p><?php if($error): ?><div class="form-error"><?= e($error) ?></div><?php endif; ?><form method="post" class="form-stack"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><label><?= e(tr('Email address')) ?><input type="email" name="email" required autocomplete="email"></label><label><?= e(tr('Password')) ?><input type="password" name="password" required autocomplete="current-password"></label><button class="btn btn-primary btn-full"><?= e(tr('Sign in')) ?></button></form><p class="auth-switch"><a href="<?= url('forgot-password.php') ?>"><?= e(tr('Forgot your password?')) ?></a></p><p class="auth-switch"><?= e(tr('New to SkillSphere?')) ?> <a href="<?= url('register.php') ?>"><?= e(tr('Create an account')) ?></a></p></div></section>
<?php require __DIR__.'/includes/footer.php'; ?>
