<?php
require_once __DIR__.'/config/config.php';
$message='';$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf();
 $name=trim($_POST['name']??'');$email=strtolower(trim($_POST['email']??''));$password=$_POST['password']??'';
 $pdo=db();
 try{
  $count=(int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='admin'")->fetchColumn();
  if($count>0)throw new RuntimeException('An administrator already exists. Delete install.php from the server.');
  if($name===''||!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($password)<12)throw new RuntimeException('Enter a name, valid email and password of at least 12 characters.');
  $pdo->beginTransaction();
  $stmt=$pdo->prepare("INSERT INTO users(name,email,password_hash,role,status) VALUES(?,?,?,'admin','active')");
  $stmt->execute([$name,$email,password_hash($password,PASSWORD_DEFAULT)]);
  $userId=(int)$pdo->lastInsertId();
  $role=$pdo->prepare("INSERT INTO user_roles(user_id,role_id) SELECT ?,id FROM roles WHERE slug='admin'");
  $role->execute([$userId]);
  if($role->rowCount()!==1)throw new RuntimeException('The administrator role is not configured. Apply the RBAC database migration.');
  $clearFailedAttempts=$pdo->prepare('DELETE FROM login_attempts WHERE email=? AND succeeded=0');
  $clearFailedAttempts->execute([$email]);
  $pdo->commit();
  $message='Administrator created. Delete install.php from your server immediately, then sign in.';
 }catch(Throwable $e){if($pdo->inTransaction())$pdo->rollBack();$error=$e->getMessage();}
}
$pageTitle='Initial setup';require __DIR__.'/includes/header.php';
?>
<section class="auth-wrap"><div class="auth-card"><span class="eyebrow">ONE-TIME SETUP</span><h1>Create first admin</h1><p>Import database.sql and the RBAC migration first. Delete install.php after setup.</p><?php if($message): ?><div class="form-success"><?= e($message) ?></div><?php endif; ?><?php if($error): ?><div class="form-error"><?= e($error) ?></div><?php endif; ?><form method="post" class="form-stack"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><label>Admin name<input name="name" required></label><label>Admin email<input type="email" name="email" value="<?= e($_POST['email'] ?? 'admin@gmail.com') ?>" required></label><label>Password<input type="password" name="password" minlength="12" required></label><button class="btn btn-primary btn-full">Create administrator</button></form></div></section>
<?php require __DIR__.'/includes/footer.php'; ?>
