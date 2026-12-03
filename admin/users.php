<?php
require_once __DIR__.'/../config/config.php';
require_permission('users.view');
$pdo=db();$errors=[];

function legacy_role_for(string $slug): string {
    $legacy=['admin'=>'admin','academic_manager'=>'academic_manager','finance_manager'=>'finance_manager','trainer'=>'trainer','student'=>'student','institution_admin'=>'institution_admin','institution_staff'=>'institution_staff'];
    return $legacy[$slug]??'student';
}
function active_super_admin_count(PDO $pdo): int {
    return (int)$pdo->query(
        "SELECT COUNT(DISTINCT u.id) FROM users u JOIN user_roles ur ON ur.user_id=u.id
         JOIN roles r ON r.id=ur.role_id WHERE u.status='active' AND r.slug='admin'"
    )->fetchColumn();
}
function requested_role_slugs($value): array {
    if (!is_array($value)) throw new RuntimeException('Select one or more valid roles.');
    $slugs = [];
    foreach ($value as $slug) {
        if (!is_string($slug) || trim($slug) === '') throw new RuntimeException('Select one or more valid roles.');
        $slugs[] = trim($slug);
    }
    $slugs = array_values(array_unique($slugs));
    if (!$slugs) throw new RuntimeException('Assign at least one role to the account.');
    return $slugs;
}
function role_ids_for_slugs(PDO $pdo, array $slugs): array {
    $placeholders = implode(',', array_fill(0, count($slugs), '?'));
    $find = $pdo->prepare('SELECT id,slug FROM roles WHERE slug IN (' . $placeholders . ')');
    $find->execute($slugs);
    $roles = $find->fetchAll();
    if (count($roles) !== count($slugs)) throw new RuntimeException('One or more selected roles are no longer available.');
    return array_map(static function(array $role): int { return (int)$role['id']; }, $roles);
}

if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf();
 $actionValue=$_POST['action']??'';
 $action=is_string($actionValue)?$actionValue:'';
 try{
  if($action==='create'){
   require_permission('users.create');
   $name=trim($_POST['name']??'');$email=strtolower(trim($_POST['email']??''));$password=$_POST['password']??'';
   if($name===''||mb_strlen($name)>150)throw new RuntimeException('Enter a name of up to 150 characters.');
   if(!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($email)>190)throw new RuntimeException('Enter a valid email address.');
   if(strlen($password)<12)throw new RuntimeException('The initial password must be at least 12 characters.');
   $rolesWereSubmitted=array_key_exists('role_slugs_present',$_POST)||array_key_exists('role_slugs',$_POST);
   if($rolesWereSubmitted)require_permission('roles.manage');
   $roleSlugs=requested_role_slugs($_POST['role_slugs']??($rolesWereSubmitted?[]:['student']));
   if(in_array('admin',$roleSlugs,true)&&!in_array('admin',current_user_roles(),true))throw new RuntimeException('Only a super administrator can assign the super administrator role.');
   $roleIds=role_ids_for_slugs($pdo,$roleSlugs);
   $pdo->beginTransaction();
   $insert=$pdo->prepare('INSERT INTO users(name,email,password_hash,role,status) VALUES(?,?,?,?,\'active\')');
   $insert->execute([$name,$email,password_hash($password,PASSWORD_DEFAULT),legacy_role_for($roleSlugs[0])]);
   $userId=(int)$pdo->lastInsertId();
   $assign=$pdo->prepare('INSERT INTO user_roles(user_id,role_id,assigned_by) VALUES(?,?,?)');
   foreach($roleIds as $roleId)$assign->execute([$userId,$roleId,(int)current_user()['id']]);
   $pdo->commit();audit_log('user_created','user',(string)$userId);flash('success','User account created.');
   header('Location: '.url('admin/users.php'));exit;
  }

  $userId=filter_var($_POST['user_id']??'',FILTER_VALIDATE_INT);
  if(!$userId)throw new RuntimeException('Invalid user account.');
  $target=$pdo->prepare('SELECT id,status,role FROM users WHERE id=?');$target->execute([$userId]);$targetUser=$target->fetch();
  if(!$targetUser)throw new RuntimeException('User account not found.');

  if($action==='update'){
   require_permission('users.edit');
   $name=trim($_POST['name']??'');$email=strtolower(trim($_POST['email']??''));
   if($name===''||mb_strlen($name)>150)throw new RuntimeException('Enter a name of up to 150 characters.');
   if(!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($email)>190)throw new RuntimeException('Enter a valid email address.');
   $currentRoles=$pdo->prepare('SELECT r.slug FROM user_roles ur JOIN roles r ON r.id=ur.role_id WHERE ur.user_id=? ORDER BY r.slug');
   $currentRoles->execute([$userId]);$oldRoles=$currentRoles->fetchAll(PDO::FETCH_COLUMN);
   $rolesSubmitted=array_key_exists('role_slugs_present',$_POST)||array_key_exists('role_slugs',$_POST);
   $roleSlugs=[];$roleIds=[];
   if($rolesSubmitted){
    require_permission('roles.manage');
    if((int)$userId===(int)current_user()['id'])throw new RuntimeException('Change your own role from a different super administrator account.');
    $roleSlugs=requested_role_slugs($_POST['role_slugs']??[]);
    if($targetUser['status']==='active'&&in_array('admin',$oldRoles,true)&&!in_array('admin',$roleSlugs,true)&&active_super_admin_count($pdo)<=1)throw new RuntimeException('The last active super administrator cannot be demoted.');
    if(in_array('admin',$roleSlugs,true)&&!in_array('admin',current_user_roles(),true))throw new RuntimeException('Only a super administrator can assign the super administrator role.');
    $roleIds=role_ids_for_slugs($pdo,$roleSlugs);
   }
   $pdo->beginTransaction();
   $legacyRole=$rolesSubmitted?legacy_role_for($roleSlugs[0]):(string)$targetUser['role'];
   $update=$pdo->prepare('UPDATE users SET name=?,email=?,role=? WHERE id=?');
   $update->execute([$name,$email,$legacyRole,(int)$userId]);
   if($rolesSubmitted){
    $delete=$pdo->prepare('DELETE FROM user_roles WHERE user_id=?');$delete->execute([(int)$userId]);
    $assign=$pdo->prepare('INSERT INTO user_roles(user_id,role_id,assigned_by) VALUES(?,?,?)');
    foreach($roleIds as $roleId)$assign->execute([(int)$userId,$roleId,(int)current_user()['id']]);
   }
   $pdo->commit();audit_log('user_updated','user',(string)$userId);flash('success','User account updated.');
   header('Location: '.url('admin/users.php'));exit;
  }

  if($action==='status'){
   require_permission('users.deactivate');
   $status=(string)($_POST['status']??'');
   if(!in_array($status,['active','inactive','suspended'],true))throw new RuntimeException('Invalid account status.');
   if((int)$userId===(int)current_user()['id']&&$status!=='active')throw new RuntimeException('You cannot deactivate your own account.');
   $roleCheck=$pdo->prepare("SELECT 1 FROM user_roles ur JOIN roles r ON r.id=ur.role_id WHERE ur.user_id=? AND r.slug='admin' LIMIT 1");
   $roleCheck->execute([$userId]);
   if($targetUser['status']==='active'&&$status!=='active'&&$roleCheck->fetchColumn()&&active_super_admin_count($pdo)<=1)throw new RuntimeException('The last active super administrator cannot be deactivated.');
   $update=$pdo->prepare('UPDATE users SET status=? WHERE id=?');$update->execute([$status,(int)$userId]);
   if($status!=='active'){$revoke=$pdo->prepare('UPDATE user_sessions SET revoked_at=CURRENT_TIMESTAMP WHERE user_id=? AND revoked_at IS NULL');$revoke->execute([(int)$userId]);}
   audit_log('user_status_changed','user',(string)$userId);flash('success','User status updated.');
   header('Location: '.url('admin/users.php'));exit;
  }

  if($action==='reset_password'){
   require_permission('users.reset_password');
   $password=$_POST['password']??'';
   if(strlen($password)<12)throw new RuntimeException('The new password must be at least 12 characters.');
   $update=$pdo->prepare('UPDATE users SET password_hash=? WHERE id=?');$update->execute([password_hash($password,PASSWORD_DEFAULT),(int)$userId]);
   $revoke=$pdo->prepare('UPDATE user_sessions SET revoked_at=CURRENT_TIMESTAMP WHERE user_id=? AND revoked_at IS NULL');$revoke->execute([(int)$userId]);
   audit_log('admin_password_reset','user',(string)$userId);flash('success','Password updated. The user must sign in again.');
   header('Location: '.url('admin/users.php'));exit;
  }
  if($action==='revoke_sessions'){
   require_permission('users.edit');
   $currentSessionHash=hash('sha256',session_id());
   if((int)$userId===(int)current_user()['id']){
    $revoke=$pdo->prepare('UPDATE user_sessions SET revoked_at=CURRENT_TIMESTAMP WHERE user_id=? AND revoked_at IS NULL AND session_token_hash<>?');
    $revoke->execute([(int)$userId,$currentSessionHash]);
   }else{
    $revoke=$pdo->prepare('UPDATE user_sessions SET revoked_at=CURRENT_TIMESTAMP WHERE user_id=? AND revoked_at IS NULL');
    $revoke->execute([(int)$userId]);
   }
   audit_log('user_sessions_revoked','user',(string)$userId);flash('success','Other active sessions were revoked.');
   header('Location: '.url('admin/users.php'));exit;
  }
  throw new RuntimeException('Unsupported user action.');
 }catch(PDOException $exception){
  if($pdo->inTransaction())$pdo->rollBack();
  if($exception->getCode()==='23000')$errors[]='That email address is already in use.';
  else throw $exception;
 }catch(RuntimeException $exception){
  if($pdo->inTransaction())$pdo->rollBack();
  $errors[]=$exception->getMessage();
 }
}

$roles=$pdo->query('SELECT id,name,slug FROM roles ORDER BY name')->fetchAll();
$search=trim($_GET['q']??'');
$statusFilter=is_string($_GET['status']??null)?(string)$_GET['status']:'';
if(!in_array($statusFilter,['','active','inactive','suspended'],true))$statusFilter='';
$roleFilter=is_string($_GET['role']??null)?(string)$_GET['role']:'';
if(!in_array($roleFilter,array_column($roles,'slug'),true))$roleFilter='';
$query='SELECT u.id,u.name,u.email,u.phone,u.role,u.status,u.created_at,GROUP_CONCAT(r.name ORDER BY r.name SEPARATOR \', \') AS role_names,
 GROUP_CONCAT(r.slug ORDER BY r.slug SEPARATOR \',\') AS assigned_role_slugs,
 (SELECT COUNT(*) FROM user_sessions s WHERE s.user_id=u.id AND s.revoked_at IS NULL AND s.created_at>=DATE_SUB(CURRENT_TIMESTAMP,INTERVAL 30 DAY)) AS active_sessions,
 (SELECT MAX(a.created_at) FROM audit_logs a WHERE a.user_id=u.id) AS last_activity
 FROM users u LEFT JOIN user_roles ur ON ur.user_id=u.id LEFT JOIN roles r ON r.id=ur.role_id';
$conditions=[];$params=[];
if($search!==''){$conditions[]='(u.name LIKE ? OR u.email LIKE ?)';$params[]='%'.$search.'%';$params[]='%'.$search.'%';}
if($statusFilter!==''){$conditions[]='u.status=?';$params[]=$statusFilter;}
if($roleFilter!==''){$conditions[]='r.slug=?';$params[]=$roleFilter;}
if($conditions)$query.=' WHERE '.implode(' AND ',$conditions);
$query.=' GROUP BY u.id ORDER BY u.created_at DESC LIMIT 200';
$usersStmt=$pdo->prepare($query);$usersStmt->execute($params);$users=$usersStmt->fetchAll();
$pageTitle='Manage users';require __DIR__.'/../includes/header.php';
?>
<section class="section admin-page"><span class="eyebrow">ACCESS MANAGEMENT</span><h1>User accounts</h1><p>Create accounts, assign roles, reset credentials, and suspend access.</p>
<?php foreach($errors as $error): ?><div class="form-error"><?= e($error) ?></div><?php endforeach; ?>
<?php if(user_has_permission('users.create')): ?>
<details class="admin-form-card" id="user-create-form" data-admin-editor <?= $errors && ($action ?? '') === 'create' ? 'open' : '' ?>>
<summary class="admin-editor-summary"><strong>Create a user</strong><small>Open to add an account</small></summary>
<form method="post" class="admin-course-form">
<input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="create">
<label>Full name<input name="name" maxlength="150" required></label><label>Email<input type="email" name="email" maxlength="190" required></label><label>Initial password<input type="password" name="password" minlength="12" required autocomplete="new-password"></label>
<?php if(user_has_permission('roles.manage')): ?><fieldset class="role-options full-field"><legend>Assign one or more roles</legend><input type="hidden" name="role_slugs_present" value="1"><?php foreach($roles as $role): ?><?php if($role['slug']!=='admin'||in_array('admin',current_user_roles(),true)): ?><label><input type="checkbox" name="role_slugs[]" value="<?= e($role['slug']) ?>" <?= $role['slug']==='student'?'checked':'' ?>><?= e($role['name']) ?></label><?php endif; ?><?php endforeach; ?></fieldset><?php endif; ?>
<div class="full-field"><button class="btn btn-primary">Create user</button></div>
</form></details>
<?php endif; ?>
<div class="admin-form-card"><form method="get" class="admin-list-toolbar">
<label>Search users<input type="search" name="q" value="<?= e($search) ?>" placeholder="Name or email"></label>
<label>Status<select name="status"><option value="">All statuses</option><?php foreach(['active','inactive','suspended'] as $status): ?><option value="<?= e($status) ?>" <?= $statusFilter===$status?'selected':'' ?>><?= e(ucfirst($status)) ?></option><?php endforeach; ?></select></label>
<label>Role<select name="role"><option value="">All roles</option><?php foreach($roles as $role): ?><option value="<?= e($role['slug']) ?>" <?= $roleFilter===$role['slug']?'selected':'' ?>><?= e($role['name']) ?></option><?php endforeach; ?></select></label>
<button class="btn btn-outline">Apply filters</button><a class="btn btn-outline" href="<?= url('admin/users.php') ?>">Clear</a>
</form><div class="table-wrap"><table><thead><tr><th>User</th><th>Roles</th><th>Status</th><th>Sessions / activity</th><th>Actions</th></tr></thead><tbody>
<?php foreach($users as $account): ?><tr><td><strong><?= e($account['name']) ?></strong><small class="table-subtext"><?= e($account['email']) ?></small></td><td><?= e($account['role_names']?:$account['role']) ?></td><td><?= e(ucfirst($account['status'])) ?></td><td><?= (int)$account['active_sessions'] ?> active<small class="table-subtext"><?= e($account['last_activity']?:'No activity recorded') ?></small></td><td><details><summary>Manage</summary>
<?php if(user_has_permission('users.edit')): ?><form method="post" class="admin-inline-form"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="update"><input type="hidden" name="user_id" value="<?= (int)$account['id'] ?>"><label>Name<input name="name" value="<?= e($account['name']) ?>" required></label><label>Email<input type="email" name="email" value="<?= e($account['email']) ?>" required></label><?php if(user_has_permission('roles.manage')&&(int)$account['id']!==(int)current_user()['id']): $selectedRoleSlugs=explode(',',(string)$account['assigned_role_slugs']); ?><fieldset class="role-options"><legend>Assign one or more roles</legend><input type="hidden" name="role_slugs_present" value="1"><?php foreach($roles as $role): ?><?php if($role['slug']!=='admin'||in_array('admin',current_user_roles(),true)): ?><label><input type="checkbox" name="role_slugs[]" value="<?= e($role['slug']) ?>" <?= in_array($role['slug'],$selectedRoleSlugs,true)?'checked':'' ?>><?= e($role['name']) ?></label><?php endif; ?><?php endforeach; ?></fieldset><?php endif; ?><button class="btn btn-primary">Save</button></form><?php endif; ?>
<?php if(user_has_permission('users.deactivate')): ?><form method="post" class="admin-inline-form"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="status"><input type="hidden" name="user_id" value="<?= (int)$account['id'] ?>"><input type="hidden" name="status" value="<?= $account['status']==='active'?'inactive':'active' ?>"><button class="btn btn-outline"><?= $account['status']==='active'?'Deactivate':'Reactivate' ?></button></form><?php endif; ?>
<?php if(user_has_permission('users.reset_password')): ?><form method="post" class="admin-inline-form"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="reset_password"><input type="hidden" name="user_id" value="<?= (int)$account['id'] ?>"><label>New password<input type="password" name="password" minlength="12" required autocomplete="new-password"></label><button class="btn btn-outline">Reset password</button></form><?php endif; ?>
<?php if(user_has_permission('users.edit')): ?><form method="post" class="admin-inline-form"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="revoke_sessions"><input type="hidden" name="user_id" value="<?= (int)$account['id'] ?>"><button class="btn btn-outline">Revoke active sessions</button></form><?php endif; ?>
</details></td></tr><?php endforeach; ?><?php if(!$users): ?><tr><td colspan="5">No users found.</td></tr><?php endif; ?></tbody></table></div></div></section>
<?php require __DIR__.'/../includes/footer.php'; ?>
