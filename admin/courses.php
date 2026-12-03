<?php
require_once __DIR__.'/../config/config.php';
require_once __DIR__.'/../includes/uploads.php';
require_permission('courses.manage');

$pdo=db();$errors=[];$formValues=$_POST;
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf();
 $newImage=null;$oldImage=null;$courseId=filter_var($_POST['course_id']??'',FILTER_VALIDATE_INT);
 try{
  $title=trim($_POST['title']??'');
  $titleNe=trim($_POST['title_ne']??'');
  $slug=strtolower(trim($_POST['slug']??''));
  $slug=trim(preg_replace('/[^a-z0-9]+/','-',$slug),'-');
  if($slug==='')$slug=trim(preg_replace('/[^a-z0-9]+/','-',strtolower($title)),'-');
  $description=trim($_POST['description']??'');
  $descriptionNe=trim($_POST['description_ne']??'');
  $outcomes=trim($_POST['learning_outcomes']??'');
  $outcomesNe=trim($_POST['learning_outcomes_ne']??'');
  $categoryId=filter_var($_POST['category_id']??'',FILTER_VALIDATE_INT);
  $priceValue=trim($_POST['price']??'0');
  $durationValue=trim($_POST['duration_hours']??'0');
  $price=is_numeric($priceValue)?(float)$priceValue:-1;
  $duration=filter_var($durationValue,FILTER_VALIDATE_INT);
  $level=(string)($_POST['level']??'beginner');
  $deliveryMode=(string)($_POST['delivery_mode']??'online');
  $status=(string)($_POST['status']??'draft');

  if($title===''||mb_strlen($title)>200)$errors[]='Course title is required and must be 200 characters or fewer.';
  if($titleNe===''||mb_strlen($titleNe)>200)$errors[]='Nepali course title is required and must be 200 characters or fewer.';
  if($slug===''||strlen($slug)>220)$errors[]='Enter a valid course URL slug.';
  if(mb_strlen($description)>50000||mb_strlen($outcomes)>50000||mb_strlen($descriptionNe)>50000||mb_strlen($outcomesNe)>50000)$errors[]='Course text in either language must be 50,000 characters or fewer.';
  if($price<0||$price>9999999999.99)$errors[]='Enter a valid non-negative course price.';
  if($duration===false||$duration<0||$duration>100000)$errors[]='Enter a valid course duration in hours.';
  if(!in_array($level,['beginner','intermediate','advanced'],true))$errors[]='Select a valid course level.';
  if(!in_array($deliveryMode,['online','offline','hybrid'],true))$errors[]='Select a valid delivery mode.';
  if(!in_array($status,['draft','review','published','archived'],true))$errors[]='Select a valid course status.';
  if($categoryId!==false&&$categoryId!==null&&$categoryId>0){
   $categoryCheck=$pdo->prepare('SELECT id FROM categories WHERE id=? AND is_active=1');$categoryCheck->execute([$categoryId]);
   if(!$categoryCheck->fetchColumn())$errors[]='Select an active course category.';
  }else{$categoryId=null;}
  $existing=null;
  if($courseId!==false&&$courseId!==null){
   $courseCheck=$pdo->prepare('SELECT id,thumbnail_path FROM courses WHERE id=?');$courseCheck->execute([$courseId]);$existing=$courseCheck->fetch();
   if(!$existing)$errors[]='The course to edit could not be found.';
   else $oldImage=$existing['thumbnail_path'];
  }elseif(isset($_POST['course_id'])&&$_POST['course_id']!==''){
   $errors[]='Invalid course identifier.';
  }
  if(!$errors&&isset($_FILES['thumbnail']))$newImage=store_uploaded_image($_FILES['thumbnail'],'courses');
  $thumbnailPath=$newImage?:($oldImage?:null);
  if(!$newImage&&isset($_POST['remove_thumbnail'])&&$_POST['remove_thumbnail']==='1')$thumbnailPath=null;

  if(!$errors){
   $pdo->beginTransaction();
   if($existing){
    $stmt=$pdo->prepare('UPDATE courses SET category_id=?,title=?,title_ne=?,slug=?,description=?,description_ne=?,thumbnail_path=?,learning_outcomes=?,learning_outcomes_ne=?,level=?,delivery_mode=?,price=?,duration_hours=?,status=? WHERE id=?');
    $stmt->execute([$categoryId?:null,$title,$titleNe,$slug,$description,$descriptionNe,$thumbnailPath,$outcomes,$outcomesNe,$level,$deliveryMode,$price,$duration,$status,(int)$courseId]);
    $savedCourseId=(int)$courseId;
   }else{
    $stmt=$pdo->prepare('INSERT INTO courses(category_id,title,title_ne,slug,description,description_ne,thumbnail_path,learning_outcomes,learning_outcomes_ne,level,delivery_mode,price,duration_hours,status,created_by) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)');
    $stmt->execute([$categoryId?:null,$title,$titleNe,$slug,$description,$descriptionNe,$thumbnailPath,$outcomes,$outcomesNe,$level,$deliveryMode,$price,$duration,$status,(int)current_user()['id']]);
    $savedCourseId=(int)$pdo->lastInsertId();
   }
   audit_log($existing?'course_updated':'course_created','course',(string)$savedCourseId);
   $pdo->commit();
   if($oldImage&&$oldImage!==$thumbnailPath)remove_uploaded_image($oldImage,'courses');
   flash('success',$existing?'Course updated successfully.':'Course created successfully.');
   header('Location: '.url('admin/courses.php?edit='.$savedCourseId));exit;
  }
 }catch(RuntimeException $exception){
  if($pdo->inTransaction())$pdo->rollBack();
  if($newImage)remove_uploaded_image($newImage,'courses');
  $errors[]=$exception->getMessage();
 }catch(PDOException $exception){
  if($pdo->inTransaction())$pdo->rollBack();
  if($newImage)remove_uploaded_image($newImage,'courses');
  if($exception->getCode()==='23000')$errors[]='Could not save course. That URL slug is already in use.';
  else{error_log('Course save failed: '.$exception->getMessage());$errors[]='The course could not be saved. Check the server log for details.';}
 }
}

$editId=filter_input(INPUT_GET,'edit',FILTER_VALIDATE_INT);
$editCourse=null;
if($editId){
 $editStmt=$pdo->prepare('SELECT * FROM courses WHERE id=?');$editStmt->execute([$editId]);$editCourse=$editStmt->fetch();
 if(!$editCourse){http_response_code(404);$errors[]='Course not found.';}
}
$categories=$pdo->query("SELECT * FROM categories WHERE is_active=1 ORDER BY name")->fetchAll();
$courses=$pdo->query("SELECT c.*,cat.name category_name,(SELECT COUNT(*) FROM course_modules m WHERE m.course_id=c.id) module_count FROM courses c LEFT JOIN categories cat ON cat.id=c.category_id ORDER BY c.created_at DESC")->fetchAll();
$value=static function(string $key,string $fallback='')use($formValues,$editCourse):string{
 if(array_key_exists($key,$formValues))return (string)$formValues[$key];
 return (string)($editCourse[$key]??$fallback);
};
$pageTitle='Manage courses';require __DIR__.'/../includes/header.php';
?>
<section class="section admin-page"><span class="eyebrow">ACADEMIC MANAGEMENT</span><h1>Course management</h1><p>Create courses, upload a thumbnail, and add course materials and lessons. Courses appear in the public catalogue when their status is Published.</p>
<?php foreach($errors as $err): ?><div class="form-error"><?= e($err) ?></div><?php endforeach; ?>
<details class="admin-form-card" id="course-form" data-admin-editor <?= $editCourse || $errors ? 'open' : '' ?>><summary class="admin-editor-summary"><strong><?= $editCourse?'Edit course':'Create a course' ?></strong><small><?= $editCourse ? 'Update course details' : 'Open to add a course' ?></small></summary>
<form method="post" enctype="multipart/form-data" class="admin-course-form">
<input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="MAX_FILE_SIZE" value="5242880">
<?php if($editCourse): ?><input type="hidden" name="course_id" value="<?= (int)$editCourse['id'] ?>"><?php endif; ?>
<label>Course title — English<input name="title" maxlength="200" value="<?= e($value('title')) ?>" required></label>
<label>Course title — Nepali<input lang="ne" name="title_ne" maxlength="200" value="<?= e($value('title_ne')) ?>" required></label>
<label>URL slug<input name="slug" maxlength="220" value="<?= e($value('slug')) ?>" placeholder="introduction-to-ai"></label>
<label>Category<select name="category_id"><option value="">Select category</option><?php foreach($categories as $cat): ?><option value="<?= (int)$cat['id'] ?>" <?= (string)$cat['id']===$value('category_id')?'selected':'' ?>><?= e($cat['name']) ?></option><?php endforeach; ?></select></label>
<label>Level<select name="level"><?php foreach(['beginner','intermediate','advanced'] as $level): ?><option value="<?= e($level) ?>" <?= $value('level','beginner')===$level?'selected':'' ?>><?= e(ucfirst($level)) ?></option><?php endforeach; ?></select></label>
<label>Delivery mode<select name="delivery_mode"><?php foreach(['online','offline','hybrid'] as $mode): ?><option value="<?= e($mode) ?>" <?= $value('delivery_mode','online')===$mode?'selected':'' ?>><?= e(ucfirst($mode)) ?></option><?php endforeach; ?></select></label>
<label>Price (NPR)<input type="number" name="price" min="0" max="9999999999.99" step="0.01" value="<?= e($value('price','0')) ?>" required></label>
<label>Duration (hours)<input type="number" name="duration_hours" min="0" max="100000" value="<?= e($value('duration_hours','1')) ?>" required></label>
<label>Status<select name="status"><?php foreach(['draft','review','published','archived'] as $status): ?><option value="<?= e($status) ?>" <?= $value('status','draft')===$status?'selected':'' ?>><?= e(ucfirst($status)) ?></option><?php endforeach; ?></select></label>
<label class="full-field">Course thumbnail (JPEG, PNG, or WebP; up to 5 MB)<input type="file" name="thumbnail" accept="image/jpeg,image/png,image/webp"></label>
<?php if($editCourse&&$editCourse['thumbnail_path']): ?><div class="thumbnail-preview full-field"><img src="<?= e(url($editCourse['thumbnail_path'])) ?>" alt="Current course thumbnail"><label><input type="checkbox" name="remove_thumbnail" value="1"> Remove current thumbnail (unless a new image is uploaded)</label></div><?php endif; ?>
<label class="full-field">Course description — English<textarea name="description" rows="4" maxlength="50000"><?= e($value('description')) ?></textarea></label>
<label class="full-field">Course description — Nepali<textarea lang="ne" name="description_ne" rows="4" maxlength="50000"><?= e($value('description_ne')) ?></textarea></label>
<label class="full-field">Learning outcomes — English<textarea name="learning_outcomes" rows="4" maxlength="50000" placeholder="List the skills learners will gain"><?= e($value('learning_outcomes')) ?></textarea></label>
<label class="full-field">Learning outcomes — Nepali<textarea lang="ne" name="learning_outcomes_ne" rows="4" maxlength="50000" placeholder="सिकाइबाट हासिल हुने सीपहरू लेख्नुहोस्"><?= e($value('learning_outcomes_ne')) ?></textarea></label>
<div class="full-field course-form-actions"><button class="btn btn-primary"><?= $editCourse?'Save course':'Create course' ?></button><?php if($editCourse): ?><a class="btn btn-outline" href="<?= url('admin/course-content.php?course='.(int)$editCourse['id']) ?>">Manage modules and lessons</a><a class="btn btn-outline" href="<?= url('admin/courses.php') ?>">Cancel</a><?php endif; ?></div>
</form></details>
<div class="admin-form-card" data-admin-list>
  <h2>Course catalogue <span class="table-subtext">Search or filter courses, then choose Edit or Add content.</span></h2>
  <div class="admin-list-toolbar">
    <label>Search courses<input type="search" data-admin-list-search placeholder="Course title or category"></label>
    <label>Status<select data-admin-list-filter="status"><option value="">All statuses</option><?php foreach(['draft','review','published','archived'] as $status): ?><option value="<?= e($status) ?>"><?= e(ucfirst($status)) ?></option><?php endforeach; ?></select></label>
    <span data-admin-list-count aria-live="polite"></span>
  </div>
  <div class="table-wrap"><table><thead><tr><th>Course</th><th>Category</th><th>Modules</th><th>Price</th><th>Status</th><th>Actions</th></tr></thead><tbody data-admin-list-items>
  <?php foreach($courses as $course): ?><tr data-admin-list-item data-status="<?= e($course['status']) ?>" data-search="<?= e(mb_strtolower($course['title'].' '.($course['category_name']??'').' '.$course['status'])) ?>"><td class="course-admin-title"><?php if($course['thumbnail_path']): ?><img src="<?= e(url($course['thumbnail_path'])) ?>" alt=""><?php endif; ?><span><?= e($course['title']) ?></span></td><td><?= e($course['category_name']??'—') ?></td><td><?= (int)$course['module_count'] ?></td><td>NPR <?= number_format((float)$course['price'],2) ?></td><td><span class="tag"><?= e($course['status']) ?></span></td><td><div class="admin-row-actions"><a class="text-link" href="<?= url('admin/courses.php?edit='.(int)$course['id']) ?>">Edit</a><a class="text-link" href="<?= url('admin/course-content.php?course='.(int)$course['id']) ?>">Add content</a></div></td></tr><?php endforeach; ?>
  </tbody></table></div>
  <p data-admin-list-empty hidden>No courses match those filters.</p>
  <?php if(!$courses): ?><p>No courses created yet. <a class="text-link" href="#course-form">Add your first course.</a></p><?php endif; ?>
</div></section>
<?php require __DIR__.'/../includes/footer.php'; ?>
