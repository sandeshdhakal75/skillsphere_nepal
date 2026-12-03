<?php
require_once __DIR__.'/config/config.php';require_login();
if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);exit(e(tr('Method not allowed.')));}
verify_csrf();$courseId=trim($_POST['course_id']??'');
$stmt=db()->prepare("SELECT id,price,status FROM courses WHERE id=? AND status='published'");$stmt->execute([$courseId]);$course=$stmt->fetch();
if(!$course){flash('error',tr('Course is not available.'));header('Location: '.url('courses.php'));exit;}
if((float)$course['price']>0){flash('info',tr('Paid-course checkout is not enabled yet. Payment gateway credentials and merchant approval are required.'));header('Location: '.url('courses.php'));exit;}
$insert=db()->prepare("INSERT IGNORE INTO enrollments(user_id,course_id,status) VALUES(?,?,'active')");$insert->execute([current_user()['id'],$courseId]);
flash('success',tr('You are enrolled. Start learning now.'));header('Location: '.url('learn.php?course='.urlencode($courseId)));exit;
