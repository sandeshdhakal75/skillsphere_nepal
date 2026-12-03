<?php
require_once __DIR__.'/config/config.php';
if(logged_in()&&current_session_valid()){header('Location: '.url('dashboard.php'));exit;}
$errors=[];
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf();
 $name=trim($_POST['name']??'');$email=strtolower(trim($_POST['email']??''));$phone=trim($_POST['phone']??'');$password=$_POST['password']??'';
 if($name==='')$errors[]=tr('Please enter your name.');
 if(!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($email)>190)$errors[]=tr('Enter a valid email address of up to 190 characters.');
 if(strlen($phone)>30)$errors[]=tr('Phone number must be 30 characters or fewer.');
 if(strlen($password)<12)$errors[]=tr('Password must be at least 12 characters.');
 if(!$errors){
  try{
   $pdo=db();$pdo->beginTransaction();
   $stmt=$pdo->prepare("INSERT INTO users(name,email,phone,password_hash,role) VALUES(?,?,?,?, 'student')");
   $stmt->execute([$name,$email,$phone,password_hash($password,PASSWORD_DEFAULT)]);
   $id=(int)$pdo->lastInsertId();
   $role=$pdo->prepare("SELECT id FROM roles WHERE slug='student'");$role->execute();$roleId=$role->fetchColumn();
   if(!$roleId)throw new RuntimeException('The student role is not configured. Apply the RBAC database migration.');
   $assign=$pdo->prepare('INSERT INTO user_roles(user_id,role_id) VALUES(?,?)');$assign->execute([$id,$roleId]);
   start_user_session(['id'=>$id,'name'=>$name,'email'=>$email,'role'=>'student']);
   audit_log('register','user',(string)$id);
   $pdo->commit();
   flash('success',tr('Welcome to SkillSphere Nepal. Your account is ready.'));header('Location: '.url('dashboard.php'));exit;
  }catch(PDOException $exception){
   if(isset($pdo)&&$pdo->inTransaction())$pdo->rollBack();
   if($exception->getCode()==='23000')$errors[]=tr('An account with this email already exists.');
   else throw $exception;
  }catch(RuntimeException $exception){
   if(isset($pdo)&&$pdo->inTransaction())$pdo->rollBack();
   throw $exception;
  }
 }
}
$pageTitle=tr('Create your account');require __DIR__.'/includes/header.php';
?>
<section class="auth-wrap"><div class="auth-card"><span class="eyebrow"><?= e(tr('START YOUR LEARNING JOURNEY')) ?></span><h1><?= e(tr('Create your account')) ?></h1><p><?= e(tr('Join SkillSphere and start building practical skills.')) ?></p><?php foreach($errors as $err): ?><div class="form-error"><?= e($err) ?></div><?php endforeach; ?><form method="post" class="form-stack"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><label><?= e(tr('Full name')) ?><input name="name" required value="<?= e($_POST['name']??'') ?>" placeholder="<?= e(tr('Your name')) ?>"></label><label><?= e(tr('Email address')) ?><input type="email" name="email" required value="<?= e($_POST['email']??'') ?>" placeholder="you@example.com"></label><label><?= e(tr('Phone number')) ?> <span class="muted"><?= e(tr('(optional)')) ?></span><input name="phone" value="<?= e($_POST['phone']??'') ?>" placeholder="+977"></label><label><?= e(tr('Password')) ?><input type="password" name="password" required minlength="12" placeholder="<?= e(tr('At least 12 characters')) ?>"></label><button class="btn btn-primary btn-full"><?= e(tr('Create account')) ?></button></form><p class="auth-switch"><?= e(tr('Already registered?')) ?> <a href="<?= url('login.php') ?>"><?= e(tr('Sign in')) ?></a></p></div></section>
<?php require __DIR__.'/includes/footer.php'; ?>
