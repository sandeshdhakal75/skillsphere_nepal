<?php
require_once __DIR__.'/../config/config.php';
require_permission('roles.view');
$pdo=db();$errors=[];

if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf();
 try{
  require_permission('roles.manage');
  $action=(string)($_POST['action']??'');
  if($action==='permission_create'){
   $name=trim($_POST['permission_name']??'');
   $module=strtolower(trim($_POST['module']??''));
   $permissionAction=strtolower(trim($_POST['permission_action']??''));
   if($name===''||mb_strlen($name)>120)throw new RuntimeException('Enter a permission name of up to 120 characters.');
   if(!preg_match('/^[a-z][a-z0-9_-]{1,79}$/',$module)||!preg_match('/^[a-z][a-z0-9_-]{1,79}$/',$permissionAction)||strlen($module)+strlen($permissionAction)+1>140)throw new RuntimeException('Use valid module and action keys with a combined length of at most 140 characters.');
   $description=trim($_POST['description']??'');
   $insert=$pdo->prepare('INSERT INTO permissions(name,slug,module,action,description) VALUES(?,?,?,?,?)');
   $insert->execute([$name,$module.'.'.$permissionAction,$module,$permissionAction,$description?:null]);
   audit_log('permission_created','permission',substr($module.'.'.$permissionAction,0,100));flash('success','Permission created.');
   header('Location: '.url('admin/roles.php'));exit;
  }

  if($action==='create_role'||$action==='update_role'){
   $name=trim($_POST['name']??'');$slug=strtolower(trim($_POST['slug']??''));
   if($slug==='')$slug=trim(preg_replace('/[^a-z0-9]+/','-',strtolower($name)),'-');
   $description=trim($_POST['description']??'');
   if($name===''||mb_strlen($name)>100)throw new RuntimeException('Enter a role name of up to 100 characters.');
   if(!preg_match('/^[a-z0-9][a-z0-9_-]{1,99}$/',$slug))throw new RuntimeException('Enter a valid role identifier.');
   $submittedPermissions=$_POST['permissions']??[];
   if(!is_array($submittedPermissions))throw new RuntimeException('Invalid permission selection.');
   $permissionIds=array_values(array_unique(array_filter(array_map('intval',$submittedPermissions),static fn($id)=>$id>0)));
   $pdo->beginTransaction();
   if($action==='create_role'){
    $insert=$pdo->prepare('INSERT INTO roles(name,slug,description,is_system) VALUES(?,?,?,0)');
    $insert->execute([$name,$slug,$description?:null]);$roleId=(int)$pdo->lastInsertId();
   }else{
    $roleId=filter_var($_POST['role_id']??'',FILTER_VALIDATE_INT);
    if(!$roleId)throw new RuntimeException('Select a valid role.');
    $existing=$pdo->prepare('SELECT id FROM roles WHERE id=? AND is_system=0');$existing->execute([$roleId]);
    if(!$existing->fetchColumn())throw new RuntimeException('Built-in roles are protected from editing.');
    $update=$pdo->prepare('UPDATE roles SET name=?,slug=?,description=? WHERE id=?');
    $update->execute([$name,$slug,$description?:null,(int)$roleId]);
    $delete=$pdo->prepare('DELETE FROM role_permissions WHERE role_id=?');$delete->execute([(int)$roleId]);
   }
   if($permissionIds){
    $placeholders=implode(',',array_fill(0,count($permissionIds),'?'));
    $available=$pdo->prepare("SELECT id FROM permissions WHERE id IN ($placeholders)");
    $available->execute($permissionIds);$availableIds=array_map('intval',$available->fetchAll(PDO::FETCH_COLUMN));
    if(count($availableIds)!==count($permissionIds))throw new RuntimeException('One or more selected permissions are invalid.');
    $assign=$pdo->prepare('INSERT INTO role_permissions(role_id,permission_id) VALUES(?,?)');
    foreach($permissionIds as $permissionId)$assign->execute([(int)$roleId,$permissionId]);
   }
   $pdo->commit();audit_log($action==='create_role'?'role_created':'role_updated','role',(string)$roleId);flash('success','Role and permissions saved.');
   header('Location: '.url('admin/roles.php'));exit;
  }

  if($action==='delete_role'){
   $roleId=filter_var($_POST['role_id']??'',FILTER_VALIDATE_INT);
   if(!$roleId)throw new RuntimeException('Select a valid role.');
   $role=$pdo->prepare('SELECT id,slug,is_system FROM roles WHERE id=?');$role->execute([$roleId]);$record=$role->fetch();
   if(!$record||$record['is_system'])throw new RuntimeException('Built-in roles cannot be deleted.');
   $assigned=$pdo->prepare('SELECT COUNT(*) FROM user_roles WHERE role_id=?');$assigned->execute([$roleId]);
   if((int)$assigned->fetchColumn()>0)throw new RuntimeException('Remove this role from all users before deleting it.');
   $delete=$pdo->prepare('DELETE FROM roles WHERE id=?');$delete->execute([(int)$roleId]);
   audit_log('role_deleted','role',(string)$roleId);flash('success','Custom role deleted.');
   header('Location: '.url('admin/roles.php'));exit;
  }
  throw new RuntimeException('Unsupported role action.');
 }catch(PDOException $exception){
  if($pdo->inTransaction())$pdo->rollBack();
  if($exception->getCode()==='23000')$errors[]='That role identifier or permission already exists.';
  else throw $exception;
 }catch(RuntimeException $exception){
  if($pdo->inTransaction())$pdo->rollBack();
  $errors[]=$exception->getMessage();
 }
}

$permissions=$pdo->query('SELECT id,name,slug,module,action,description FROM permissions ORDER BY module,action')->fetchAll();
$roleStmt=$pdo->query('SELECT r.id,r.name,r.slug,r.description,r.is_system,COUNT(DISTINCT ur.user_id) AS user_count,GROUP_CONCAT(p.name ORDER BY p.module,p.action SEPARATOR \', \') AS permission_names
 FROM roles r LEFT JOIN user_roles ur ON ur.role_id=r.id LEFT JOIN role_permissions rp ON rp.role_id=r.id LEFT JOIN permissions p ON p.id=rp.permission_id
 GROUP BY r.id ORDER BY r.is_system DESC,r.name');
$roles=$roleStmt->fetchAll();
$assignedStmt=$pdo->prepare('SELECT permission_id FROM role_permissions WHERE role_id=?');
$pageTitle='Manage roles and permissions';require __DIR__.'/../includes/header.php';
?>
<section class="section admin-page"><span class="eyebrow">ACCESS MANAGEMENT</span><h1>Roles &amp; permissions</h1><p>Configure custom roles using module-level permissions. Built-in role safeguards remain protected.</p>
<?php foreach($errors as $error): ?><div class="form-error"><?= e($error) ?></div><?php endforeach; ?>
<details class="admin-form-card" id="create-role-form" data-admin-editor <?= $errors && ($action ?? '') === 'create_role' ? 'open' : '' ?>><summary class="admin-editor-summary"><strong>Create a custom role</strong><small>Open to define roles and permissions</small></summary><form method="post" class="admin-course-form"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="create_role"><label>Role name<input name="name" maxlength="100" required></label><label>Role identifier<input name="slug" placeholder="content_reviewer"></label><label class="full-field">Description<input name="description" maxlength="255"></label><fieldset class="permission-picker full-field"><legend>Permissions</legend><?php foreach($permissions as $permission): ?><label><input type="checkbox" name="permissions[]" value="<?= (int)$permission['id'] ?>"><span><b><?= e($permission['name']) ?></b><small><?= e($permission['slug']) ?></small></span></label><?php endforeach; ?></fieldset><div class="full-field"><button class="btn btn-primary">Create role</button></div></form></details>
<div class="admin-form-card"><h2>Role catalogue</h2><?php foreach($roles as $role): ?><details class="role-editor"><summary><strong><?= e($role['name']) ?></strong><span class="tag"><?= e($role['slug']) ?></span><small><?= (int)$role['user_count'] ?> users<?= $role['is_system']?' · built-in':'' ?></small></summary><?php if(!$role['is_system']): $assignedStmt->execute([$role['id']]);$assignedIds=array_map('intval',$assignedStmt->fetchAll(PDO::FETCH_COLUMN)); ?><form method="post" class="admin-course-form"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="update_role"><input type="hidden" name="role_id" value="<?= (int)$role['id'] ?>"><label>Role name<input name="name" value="<?= e($role['name']) ?>" required></label><label>Role identifier<input name="slug" value="<?= e($role['slug']) ?>" required></label><label class="full-field">Description<input name="description" value="<?= e($role['description']) ?>"></label><fieldset class="permission-picker full-field"><legend>Permissions</legend><?php foreach($permissions as $permission): ?><label><input type="checkbox" name="permissions[]" value="<?= (int)$permission['id'] ?>" <?= in_array((int)$permission['id'],$assignedIds,true)?'checked':'' ?>><span><b><?= e($permission['name']) ?></b><small><?= e($permission['slug']) ?></small></span></label><?php endforeach; ?></fieldset><div class="full-field role-actions"><button class="btn btn-primary">Save role</button></div></form><form method="post" class="role-delete-form" onsubmit="return confirm('Delete this custom role?')"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="delete_role"><input type="hidden" name="role_id" value="<?= (int)$role['id'] ?>"><button class="btn btn-outline">Delete role</button></form><?php else: ?><p class="role-permissions"><?= e($role['permission_names']?:'No direct permissions; super administrators have full access.') ?></p><?php endif; ?></details><?php endforeach; ?></div>
<details class="admin-form-card" id="create-permission-form" data-admin-editor <?= $errors && ($action ?? '') === 'permission_create' ? 'open' : '' ?>><summary class="admin-editor-summary"><strong>Define a custom permission</strong><small>Open to add a permission</small></summary><form method="post" class="admin-course-form"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="permission_create"><label>Permission name<input name="permission_name" maxlength="120" required></label><label>Module key<input name="module" placeholder="reports" required></label><label>Action key<input name="permission_action" placeholder="export" required></label><label>Description<input name="description" maxlength="255"></label><div class="full-field"><button class="btn btn-outline">Add permission</button></div></form><div class="permission-list"><?php foreach($permissions as $permission): ?><span class="tag"><?= e($permission['slug']) ?></span><?php endforeach; ?></div></details></section>
<?php require __DIR__.'/../includes/footer.php'; ?>
