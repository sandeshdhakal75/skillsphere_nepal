<?php
require_once __DIR__.'/config/config.php';require_login();
$courseId=trim($_GET['course']??'');
$stmt=db()->prepare("SELECT c.*,e.id AS enrollment_id FROM enrollments e JOIN courses c ON c.id=e.course_id WHERE e.user_id=? AND c.id=? AND e.status IN ('active','completed')");
$stmt->execute([current_user()['id'],$courseId]);$course=$stmt->fetch();
if(!$course){http_response_code(403);exit(e(tr('You are not enrolled in this course.')));}
$m=db()->prepare("SELECT m.id,m.title,m.title_ne,m.sort_order,l.id AS lesson_id,l.title AS lesson_title,l.title_ne AS lesson_title_ne,l.content,l.content_ne,l.content_type,l.video_url,l.duration_minutes FROM course_modules m LEFT JOIN lessons l ON l.module_id=m.id WHERE m.course_id=? ORDER BY m.sort_order,l.sort_order");$m->execute([$courseId]);$rows=$m->fetchAll();
foreach($rows as &$row){
 $resourceUrl=$row['video_url']??'';
 $scheme=strtolower((string)parse_url($resourceUrl,PHP_URL_SCHEME));
 $row['safe_resource_url']=$resourceUrl&&filter_var($resourceUrl,FILTER_VALIDATE_URL)&&in_array($scheme,['http','https'],true)?$resourceUrl:'';
}
unset($row);
$courseTitle=localized_row_value($course,'title','title_ne');$pageTitle=tr('Learning: ').$courseTitle;require __DIR__.'/includes/header.php';
?>
<section class="section learn-layout"><div><span class="eyebrow"><?= e(tr('MY LEARNING SPACE')) ?></span><h1><?= e($courseTitle) ?></h1><p class="lead"><?= e(tr('Work through each module at your own pace.')) ?></p><div class="lesson-list"><?php $last=null;foreach($rows as $row): if($last!==$row['id']): ?><h3 class="module-heading"><?= e(localized_row_value($row,'title','title_ne')) ?></h3><?php $last=$row['id'];endif;if($row['lesson_id']): ?><details class="lesson-item"><summary><span>▶ <?= e(localized_row_value($row,'lesson_title','lesson_title_ne')) ?></span><small><?= (int)$row['duration_minutes'] ?> <?= e(tr('min')) ?></small></summary><div class="lesson-content"><?php if($row['safe_resource_url']&&in_array($row['content_type'],['video','document','link'],true)): ?><p><a href="<?= e($row['safe_resource_url']) ?>" target="_blank" rel="noopener noreferrer"><?= e(tr($row['content_type']==='video'?'Open lesson video':'Open lesson resource')) ?></a></p><?php endif; ?><p><?= nl2br(e(localized_row_value($row,'content','content_ne') ?: tr('Lesson material will be added soon.'))) ?></p></div></details><?php endif;endforeach;if(!$rows): ?><p><?= e(tr('Course lessons are being prepared.')) ?></p><?php endif; ?></div></div><aside class="purchase-card"><span class="tag"><?= e(tr('LEARNING SUPPORT')) ?></span><h3><?= e(tr('Need help understanding a topic?')) ?></h3><p><?= e(tr('Ask the SkillSphere website assistant for information about courses and the website.')) ?></p><a class="btn btn-primary btn-full" href="<?= url('ai-tutor.php') ?>"><?= e(tr('Ask AI')) ?></a></aside></section>
<?php require __DIR__.'/includes/footer.php'; ?>
