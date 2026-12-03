<?php
require_once __DIR__.'/../config/config.php';
require_permission('courses.manage');
$pdo=db();$errors=[];
$courseId=filter_var($_POST['course_id']??$_GET['course']??'',FILTER_VALIDATE_INT);
if(!$courseId){http_response_code(400);exit('A valid course is required.');}
$courseStmt=$pdo->prepare('SELECT id,title,title_ne,status FROM courses WHERE id=?');$courseStmt->execute([$courseId]);$course=$courseStmt->fetch();
if(!$course){http_response_code(404);exit('Course not found.');}

function course_content_order(PDO $pdo,string $table,string $foreignKey,int $foreignId): int {
    if(!in_array($table,['course_modules','lessons'],true)||!in_array($foreignKey,['course_id','module_id'],true)) {
        throw new RuntimeException('Invalid content ordering request.');
    }
    $stmt=$pdo->prepare("SELECT COALESCE(MAX(sort_order),0)+1 FROM $table WHERE $foreignKey=?");
    $stmt->execute([$foreignId]);
    return (int)$stmt->fetchColumn();
}

if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf();$action=(string)($_POST['action']??'');
 try{
  if($action==='add_module'){
   $title=trim($_POST['title']??'');
   $titleNe=trim($_POST['title_ne']??'');
   if($title===''||mb_strlen($title)>200||$titleNe===''||mb_strlen($titleNe)>200)throw new RuntimeException('English and Nepali module titles are required and must be 200 characters or fewer.');
   $order=isset($_POST['sort_order'])&&$_POST['sort_order']!==''?filter_var($_POST['sort_order'],FILTER_VALIDATE_INT):course_content_order($pdo,'course_modules','course_id',(int)$courseId);
   if($order===false||$order<0||$order>100000)throw new RuntimeException('Enter a valid module order.');
   $pdo->beginTransaction();
   $insert=$pdo->prepare('INSERT INTO course_modules(course_id,title,title_ne,sort_order) VALUES(?,?,?,?)');
   $insert->execute([(int)$courseId,$title,$titleNe,$order]);$moduleId=(int)$pdo->lastInsertId();
   audit_log('course_module_created','course_module',(string)$moduleId);$pdo->commit();flash('success','Module added.');header('Location: '.url('admin/course-content.php?course='.(int)$courseId));exit;
  }

  if($action==='update_module'){
   $moduleId=filter_var($_POST['module_id']??'',FILTER_VALIDATE_INT);$title=trim($_POST['title']??'');$titleNe=trim($_POST['title_ne']??'');$order=filter_var($_POST['sort_order']??'',FILTER_VALIDATE_INT);
   if(!$moduleId)throw new RuntimeException('Select a valid module.');
   if($title===''||mb_strlen($title)>200||$titleNe===''||mb_strlen($titleNe)>200)throw new RuntimeException('English and Nepali module titles are required and must be 200 characters or fewer.');
   if($order===false||$order<0||$order>100000)throw new RuntimeException('Enter a valid module order.');
   $pdo->beginTransaction();
   $update=$pdo->prepare('UPDATE course_modules SET title=?,title_ne=?,sort_order=? WHERE id=? AND course_id=?');
   $update->execute([$title,$titleNe,$order,(int)$moduleId,(int)$courseId]);
   if(!$update->rowCount()){$check=$pdo->prepare('SELECT id FROM course_modules WHERE id=? AND course_id=?');$check->execute([(int)$moduleId,(int)$courseId]);if(!$check->fetchColumn())throw new RuntimeException('Module not found in this course.');}
   audit_log('course_module_updated','course_module',(string)$moduleId);$pdo->commit();flash('success','Module updated.');header('Location: '.url('admin/course-content.php?course='.(int)$courseId));exit;
  }

  if($action==='delete_module'){
   $moduleId=filter_var($_POST['module_id']??'',FILTER_VALIDATE_INT);
   if(!$moduleId)throw new RuntimeException('Select a valid module.');
   $progress=$pdo->prepare('SELECT COUNT(*) FROM lesson_progress lp JOIN lessons l ON l.id=lp.lesson_id WHERE l.module_id=?');
   $progress->execute([(int)$moduleId]);
   if((int)$progress->fetchColumn()>0)throw new RuntimeException('This module has learner progress. Edit or archive its content instead of deleting it.');
   $pdo->beginTransaction();
   $delete=$pdo->prepare('DELETE FROM course_modules WHERE id=? AND course_id=?');$delete->execute([(int)$moduleId,(int)$courseId]);
   if(!$delete->rowCount())throw new RuntimeException('Module not found in this course.');
   audit_log('course_module_deleted','course_module',(string)$moduleId);$pdo->commit();flash('success','Module deleted.');header('Location: '.url('admin/course-content.php?course='.(int)$courseId));exit;
  }

  if($action==='save_lesson'){
   $moduleId=filter_var($_POST['module_id']??'',FILTER_VALIDATE_INT);
   $lessonId=filter_var($_POST['lesson_id']??'',FILTER_VALIDATE_INT);
   $title=trim($_POST['title']??'');$titleNe=trim($_POST['title_ne']??'');$type=(string)($_POST['content_type']??'text');
   $content=trim($_POST['content']??'');$contentNe=trim($_POST['content_ne']??'');$resourceUrl=trim($_POST['video_url']??'');
   $duration=filter_var($_POST['duration_minutes']??'0',FILTER_VALIDATE_INT);
   $order=filter_var($_POST['sort_order']??'',FILTER_VALIDATE_INT);
   if(!$moduleId)throw new RuntimeException('Select a valid module.');
   if(isset($_POST['lesson_id'])&&$_POST['lesson_id']!==''&&!$lessonId)throw new RuntimeException('Invalid lesson identifier.');
   $moduleCheck=$pdo->prepare('SELECT id FROM course_modules WHERE id=? AND course_id=?');$moduleCheck->execute([(int)$moduleId,(int)$courseId]);
   if(!$moduleCheck->fetchColumn())throw new RuntimeException('Module not found in this course.');
   if($title===''||mb_strlen($title)>200||$titleNe===''||mb_strlen($titleNe)>200)throw new RuntimeException('English and Nepali lesson titles are required and must be 200 characters or fewer.');
   if(!in_array($type,['text','video','document','link'],true))throw new RuntimeException('Select a valid lesson type.');
   if(mb_strlen($content)>100000||mb_strlen($contentNe)>100000)throw new RuntimeException('Lesson content in either language must be 100,000 characters or fewer.');
   if($resourceUrl!==''&&(!filter_var($resourceUrl,FILTER_VALIDATE_URL)||!in_array(strtolower((string)parse_url($resourceUrl,PHP_URL_SCHEME)),['http','https'],true)||strlen($resourceUrl)>1000))throw new RuntimeException('Enter a valid HTTP or HTTPS resource URL of up to 1,000 characters.');
   if($duration===false||$duration<0||$duration>100000)throw new RuntimeException('Enter a valid lesson duration.');
   if($order===false||$order<0||$order>100000)throw new RuntimeException('Enter a valid lesson order.');
   if(isset($_POST['is_preview'])&&$_POST['is_preview']!=='1')throw new RuntimeException('Invalid preview setting.');
   $pdo->beginTransaction();
   if($lessonId){
    $lessonCheck=$pdo->prepare('SELECT id FROM lessons WHERE id=? AND module_id=?');$lessonCheck->execute([(int)$lessonId,(int)$moduleId]);
    if(!$lessonCheck->fetchColumn())throw new RuntimeException('Lesson not found in this module.');
    $save=$pdo->prepare('UPDATE lessons SET title=?,title_ne=?,content_type=?,content=?,content_ne=?,video_url=?,duration_minutes=?,sort_order=?,is_preview=? WHERE id=?');
    $save->execute([$title,$titleNe,$type,$content,$contentNe,$resourceUrl?:null,$duration,$order,isset($_POST['is_preview'])?1:0,(int)$lessonId]);
    $savedLessonId=(int)$lessonId;$auditAction='course_lesson_updated';
   }else{
    $save=$pdo->prepare('INSERT INTO lessons(module_id,title,title_ne,content_type,content,content_ne,video_url,duration_minutes,sort_order,is_preview) VALUES(?,?,?,?,?,?,?,?,?,?)');
    $save->execute([(int)$moduleId,$title,$titleNe,$type,$content,$contentNe,$resourceUrl?:null,$duration,$order,isset($_POST['is_preview'])?1:0]);
    $savedLessonId=(int)$pdo->lastInsertId();$auditAction='course_lesson_created';
   }
   audit_log($auditAction,'lesson',(string)$savedLessonId);$pdo->commit();flash('success',$lessonId?'Lesson updated.':'Lesson added.');
   header('Location: '.url('admin/course-content.php?course='.(int)$courseId));exit;
  }

  if($action==='delete_lesson'){
   $lessonId=filter_var($_POST['lesson_id']??'',FILTER_VALIDATE_INT);$moduleId=filter_var($_POST['module_id']??'',FILTER_VALIDATE_INT);
   if(!$lessonId||!$moduleId)throw new RuntimeException('Select a valid lesson.');
   $lessonCheck=$pdo->prepare('SELECT l.id FROM lessons l JOIN course_modules m ON m.id=l.module_id WHERE l.id=? AND l.module_id=? AND m.course_id=?');
   $lessonCheck->execute([(int)$lessonId,(int)$moduleId,(int)$courseId]);
   if(!$lessonCheck->fetchColumn())throw new RuntimeException('Lesson not found in this course.');
   $progress=$pdo->prepare('SELECT COUNT(*) FROM lesson_progress WHERE lesson_id=?');$progress->execute([(int)$lessonId]);
   if((int)$progress->fetchColumn()>0)throw new RuntimeException('Learners have progress for this lesson. Edit it instead of deleting it.');
   $pdo->beginTransaction();
   $delete=$pdo->prepare('DELETE FROM lessons WHERE id=? AND module_id=?');$delete->execute([(int)$lessonId,(int)$moduleId]);
   audit_log('course_lesson_deleted','lesson',(string)$lessonId);$pdo->commit();flash('success','Lesson deleted.');
   header('Location: '.url('admin/course-content.php?course='.(int)$courseId));exit;
  }
  throw new RuntimeException('Unsupported course content action.');
 }catch(PDOException $exception){
  if($pdo->inTransaction())$pdo->rollBack();
  if($exception->getCode()==='23000')$errors[]='The content could not be saved because it conflicts with existing course data.';
  else{error_log('Course content save failed: '.$exception->getMessage());$errors[]='The course content could not be saved. Check the server log for details.';}
 }catch(RuntimeException $exception){if($pdo->inTransaction())$pdo->rollBack();$errors[]=$exception->getMessage();}
}

$moduleStmt=$pdo->prepare('SELECT id,title,title_ne,sort_order FROM course_modules WHERE course_id=? ORDER BY sort_order,id');
$moduleStmt->execute([(int)$courseId]);$modules=$moduleStmt->fetchAll();
$lessonStmt=$pdo->prepare('SELECT l.*,(SELECT COUNT(*) FROM lesson_progress lp WHERE lp.lesson_id=l.id) AS progress_count FROM lessons l JOIN course_modules m ON m.id=l.module_id WHERE m.course_id=? ORDER BY m.sort_order,m.id,l.sort_order,l.id');
$lessonStmt->execute([(int)$courseId]);$lessonsByModule=[];
foreach($lessonStmt->fetchAll() as $lesson)$lessonsByModule[$lesson['module_id']][]=$lesson;
$pageTitle='Course content: '.$course['title'];require __DIR__.'/../includes/header.php';
?>
<section class="section admin-page"><span class="eyebrow">COURSE BUILDER</span><h1><?= e($course['title']) ?></h1><p>Add modules and lessons, enter lesson text, and attach resource links. Course status: <span class="tag"><?= e($course['status']) ?></span></p>
<div class="course-builder-nav"><a class="btn btn-outline" href="<?= url('admin/courses.php?edit='.(int)$courseId) ?>">Edit course details</a><a class="btn btn-outline" href="<?= url('admin/courses.php') ?>">Course catalogue</a></div>
<?php foreach($errors as $error): ?><div class="form-error"><?= e($error) ?></div><?php endforeach; ?>
<div class="admin-form-card"><h2>Add a module</h2><form method="post" class="admin-course-form"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="course_id" value="<?= (int)$courseId ?>"><input type="hidden" name="action" value="add_module"><label>Module title — English<input name="title" maxlength="200" required></label><label>Module title — Nepali<input lang="ne" name="title_ne" maxlength="200" required></label><label>Display order <span class="muted">(blank adds to end)</span><input type="number" name="sort_order" min="0" max="100000"></label><div class="full-field"><button class="btn btn-primary">Add module</button></div></form></div>
<?php foreach($modules as $module): ?><article class="admin-form-card module-editor"><div class="module-editor-heading"><h2>Module <?= (int)$module['sort_order'] ?>: <?= e($module['title']) ?></h2><span class="tag"><?= count($lessonsByModule[$module['id']]??[]) ?> lessons</span></div>
<details><summary>Edit module details</summary><form method="post" class="admin-course-form"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="course_id" value="<?= (int)$courseId ?>"><input type="hidden" name="module_id" value="<?= (int)$module['id'] ?>"><input type="hidden" name="action" value="update_module"><label>Module title — English<input name="title" maxlength="200" value="<?= e($module['title']) ?>" required></label><label>Module title — Nepali<input lang="ne" name="title_ne" maxlength="200" value="<?= e($module['title_ne']) ?>" required></label><label>Display order<input type="number" name="sort_order" min="0" max="100000" value="<?= (int)$module['sort_order'] ?>" required></label><div class="full-field"><button class="btn btn-outline">Save module</button></div></form></details>
<h3>Lessons</h3>
<?php foreach($lessonsByModule[$module['id']]??[] as $lesson): ?><details class="lesson-editor"><summary><?= (int)$lesson['sort_order'] ?>. <?= e($lesson['title']) ?> <small><?= e(ucfirst($lesson['content_type'])) ?><?= $lesson['is_preview']?' · preview':'' ?></small></summary><form method="post" class="admin-course-form lesson-admin-form"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="course_id" value="<?= (int)$courseId ?>"><input type="hidden" name="module_id" value="<?= (int)$module['id'] ?>"><input type="hidden" name="lesson_id" value="<?= (int)$lesson['id'] ?>"><input type="hidden" name="action" value="save_lesson"><label>Lesson title — English<input name="title" maxlength="200" value="<?= e($lesson['title']) ?>" required></label><label>Lesson title — Nepali<input lang="ne" name="title_ne" maxlength="200" value="<?= e($lesson['title_ne']) ?>" required></label><label>Lesson type<select name="content_type"><?php foreach(['text','video','document','link'] as $type): ?><option value="<?= e($type) ?>" <?= $lesson['content_type']===$type?'selected':'' ?>><?= e(ucfirst($type)) ?></option><?php endforeach; ?></select></label><label>Duration (minutes)<input type="number" name="duration_minutes" min="0" max="100000" value="<?= (int)$lesson['duration_minutes'] ?>"></label><label>Display order<input type="number" name="sort_order" min="0" max="100000" value="<?= (int)$lesson['sort_order'] ?>" required></label><label class="full-field">Resource URL (optional)<input type="url" name="video_url" maxlength="1000" value="<?= e($lesson['video_url']??'') ?>" placeholder="https://..."></label><label class="full-field">Lesson content — English<textarea name="content" rows="7" maxlength="100000"><?= e($lesson['content']??'') ?></textarea></label><label class="full-field">Lesson content — Nepali<textarea lang="ne" name="content_ne" rows="7" maxlength="100000"><?= e($lesson['content_ne']??'') ?></textarea></label><label class="preview-check"><input type="checkbox" name="is_preview" value="1" <?= $lesson['is_preview']?'checked':'' ?>> Free preview lesson</label><div class="full-field lesson-actions"><button class="btn btn-primary">Save lesson</button><span class="muted"><?= (int)$lesson['progress_count'] ?> learner progress records</span></div></form><?php if((int)$lesson['progress_count']===0): ?><form method="post" class="content-delete-form" onsubmit="return confirm('Delete this lesson?')"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="course_id" value="<?= (int)$courseId ?>"><input type="hidden" name="module_id" value="<?= (int)$module['id'] ?>"><input type="hidden" name="lesson_id" value="<?= (int)$lesson['id'] ?>"><input type="hidden" name="action" value="delete_lesson"><button class="btn btn-outline">Delete lesson</button></form><?php endif; ?></details><?php endforeach; ?>
<details class="add-lesson"><summary>Add lesson to this module</summary><form method="post" class="admin-course-form lesson-admin-form"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="course_id" value="<?= (int)$courseId ?>"><input type="hidden" name="module_id" value="<?= (int)$module['id'] ?>"><input type="hidden" name="action" value="save_lesson"><label>Lesson title — English<input name="title" maxlength="200" required></label><label>Lesson title — Nepali<input lang="ne" name="title_ne" maxlength="200" required></label><label>Lesson type<select name="content_type"><option value="text">Text</option><option value="video">Video</option><option value="document">Document</option><option value="link">Link</option></select></label><label>Duration (minutes)<input type="number" name="duration_minutes" min="0" max="100000" value="0"></label><label>Display order<input type="number" name="sort_order" min="0" max="100000" value="<?= course_content_order($pdo,'lessons','module_id',(int)$module['id']) ?>" required></label><label class="full-field">Resource URL (optional)<input type="url" name="video_url" maxlength="1000" placeholder="https://..."></label><label class="full-field">Lesson content — English<textarea name="content" rows="7" maxlength="100000" placeholder="Write the lesson content students will see"></textarea></label><label class="full-field">Lesson content — Nepali<textarea lang="ne" name="content_ne" rows="7" maxlength="100000" placeholder="विद्यार्थीले देख्ने पाठ सामग्री लेख्नुहोस्"></textarea></label><label class="preview-check"><input type="checkbox" name="is_preview" value="1"> Free preview lesson</label><div class="full-field"><button class="btn btn-primary">Add lesson</button></div></form></details>
<?php if(!(array_sum(array_map(static fn($lesson)=>(int)$lesson['progress_count'],$lessonsByModule[$module['id']]??[]))>0)): ?><form method="post" class="content-delete-form" onsubmit="return confirm('Delete this module and all of its lessons?')"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="course_id" value="<?= (int)$courseId ?>"><input type="hidden" name="module_id" value="<?= (int)$module['id'] ?>"><input type="hidden" name="action" value="delete_module"><button class="btn btn-outline">Delete module</button></form><?php else: ?><p class="muted">This module contains learner progress and cannot be deleted.</p><?php endif; ?></article><?php endforeach; ?>
<?php if(!$modules): ?><div class="empty-state"><h3>No modules yet</h3><p>Create a module above, then add lessons and course materials.</p></div><?php endif; ?></section>
<?php require __DIR__.'/../includes/footer.php'; ?>
