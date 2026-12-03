<?php
require_once __DIR__.'/config/config.php';require_login();
$user=current_user();$pageTitle=tr('My dashboard');
$stmt=db()->prepare("SELECT e.id AS enrollment_id,e.status,e.enrolled_at,c.id AS course_id,c.title,c.title_ne,c.slug,c.price,c.thumbnail_path FROM enrollments e JOIN courses c ON c.id=e.course_id WHERE e.user_id=? ORDER BY e.enrolled_at DESC");
$stmt->execute([$user['id']]);$enrollments=$stmt->fetchAll();
$counts=['courses'=>count($enrollments),'completed'=>count(array_filter($enrollments,fn($x)=>$x['status']==='completed'))];
$unreadInquiries=0;
$pendingArticles=0;
if(user_has_permission('settings.manage')){
 $unreadInquiries=(int)db()->query('SELECT COUNT(*) FROM institution_inquiries WHERE is_read=0')->fetchColumn();
 $pendingArticles=(int)db()->query("SELECT COUNT(*) FROM articles WHERE status='pending'")->fetchColumn();
}
$pageStylesheets=['assets/css/articles.css'];
require __DIR__.'/includes/header.php';
?>
<section class="dashboard-head"><div><span class="eyebrow"><?= e(tr('YOUR LEARNING SPACE')) ?></span><h1><?= e(tr('Hello, ')) ?><?= e($user['name']) ?>.</h1><p><?= e(tr('Ready to make progress today?')) ?></p></div><div class="dashboard-quick-actions"><a class="btn btn-primary" href="<?= url('courses.php') ?>"><?= e(tr('Explore courses +')) ?></a><a class="btn btn-outline" href="<?= url('submit-article.php') ?>"><?= e(tr('Write an article')) ?></a></div></section>
<section class="dashboard-stats"><div class="metric-card"><span><?= e(tr('My courses')) ?></span><strong><?= $counts['courses'] ?></strong><small><?= e(tr('Enrolled learning paths')) ?></small></div><div class="metric-card"><span><?= e(tr('Completed')) ?></span><strong><?= $counts['completed'] ?></strong><small><?= e(tr('Courses completed')) ?></small></div><div class="metric-card"><span><?= e(tr('Ask AI')) ?></span><strong>AI</strong><small><a href="<?= url('ai-tutor.php') ?>"><?= e(tr('Ask about SkillSphere')) ?> →</a></small></div></section>
<section class="section dashboard-section"><div class="section-heading"><div><span class="eyebrow"><?= e(tr('KEEP GOING')) ?></span><h2><?= e(tr('My courses')) ?></h2></div><a class="text-link" href="<?= url('courses.php') ?>"><?= e(tr('Find more')) ?> →</a></div>
<div class="course-grid"><?php foreach($enrollments as $en): $courseTitle=localized_row_value($en,'title','title_ne'); ?><article class="course-card"><div class="course-art art-blue <?= $en['thumbnail_path']?'has-image':'' ?>"><?php if($en['thumbnail_path']): ?><img src="<?= e(url($en['thumbnail_path'])) ?>" alt="<?= e($courseTitle) ?>" loading="lazy"><?php else: ?><span><?= e(tr('LEARN')) ?></span><?php endif; ?></div><div class="course-body"><span class="tag"><?= e(tr(ucfirst($en['status']))) ?></span><h3><?= e($courseTitle) ?></h3><a class="btn btn-dark btn-full" data-content-click-type="course" data-content-click-id="<?= (int)$en['course_id'] ?>" href="<?= url('learn.php?course='.urlencode($en['course_id'])) ?>"><?= e(tr('Open learning space')) ?></a></div></article><?php endforeach; ?><?php if(!$enrollments): ?><div class="empty-state"><div class="empty-icon">01</div><h3><?= e(tr('Your learning journey starts here')) ?></h3><p><?= e(tr("You haven't enrolled in a course yet.")) ?></p><a class="btn btn-primary" href="<?= url('courses.php') ?>"><?= e(tr('Explore courses')) ?></a></div><?php endif; ?></div></section>
<?php require __DIR__ . '/includes/content-recommendations.php'; ?>
<?php if(user_has_permission('courses.manage')||user_has_permission('users.view')||user_has_permission('settings.manage')): ?>
<section class="section">
  <div class="admin-shortcut">
    <div class="admin-shortcut-heading"><span class="eyebrow">MANAGEMENT</span><h2>Manage the learning platform</h2><p>Choose a task below. Each group brings related tools together.</p></div>
  </div>
  <div class="admin-shortcut-groups">
      <?php if(user_has_permission('courses.manage')): ?>
        <section class="admin-shortcut-group"><h3>Courses &amp; learning areas</h3><div class="hero-actions">
          <a class="btn btn-dark" href="<?= url('admin/courses.php#course-form') ?>">Add a course</a>
          <a class="btn btn-outline" href="<?= url('admin/courses.php') ?>">Manage courses</a>
          <a class="btn btn-outline" href="<?= url('admin/categories.php') ?>">Manage learning areas</a>
          <a class="btn btn-outline" href="<?= url('courses.php') ?>">View public catalogue</a>
        </div></section>
      <?php endif; ?>
      <?php if(user_has_permission('users.view')||user_has_permission('roles.manage')): ?><section class="admin-shortcut-group"><h3>People &amp; access</h3><div class="hero-actions">
        <?php if(user_has_permission('users.create')): ?><a class="btn btn-dark" href="<?= url('admin/users.php#user-create-form') ?>">Add a user</a><?php endif; ?>
        <?php if(user_has_permission('users.view')): ?><a class="btn btn-outline" href="<?= url('admin/users.php') ?>">Manage users</a><?php endif; ?>
        <?php if(user_has_permission('roles.manage')): ?><a class="btn btn-dark" href="<?= url('admin/roles.php#create-role-form') ?>">Add a role</a><?php endif; ?>
        <?php if(user_has_permission('roles.manage')): ?><a class="btn btn-outline" href="<?= url('admin/roles.php') ?>">Manage roles</a><?php endif; ?>
        <?php if(user_has_permission('settings.manage')): ?><a class="btn btn-outline" href="<?= url('admin/mentors.php') ?>">Manage tutors &amp; mentors</a><?php endif; ?>
      </div></section><?php endif; ?>
      <?php if(user_has_permission('settings.manage')): ?>
        <section class="admin-shortcut-group"><h3>Website content</h3><div class="hero-actions">
          <a class="btn btn-outline" href="<?= url('admin/homepage.php') ?>">Edit homepage</a>
          <a class="btn btn-outline" href="<?= url('admin/pages.php') ?>">Manage public pages</a>
          <a class="btn btn-outline" href="<?= url('admin/ai-suggestions.php') ?>">AI website suggestions</a>
          <a class="btn btn-outline" href="<?= url('admin/articles.php') ?>">Manage articles<?= $pendingArticles ? ' (' . $pendingArticles . ' pending)' : '' ?></a>
          <a class="btn btn-outline" href="<?= url('admin/navigation.php') ?>">Manage navigation</a>
          <a class="btn btn-outline" href="<?= url('admin/navigation-destinations.php') ?>">Manage destination names</a>
          <a class="btn btn-outline" href="<?= url('admin/footer.php') ?>">Edit footer</a>
          <a class="btn btn-outline" href="<?= url('admin/social-media.php') ?>">Manage social media posts</a>
        </div></section>
        <section class="admin-shortcut-group"><h3>Messages</h3><div class="hero-actions">
          <a class="btn btn-outline" href="<?= url('admin/inquiries.php') ?>">Institution inquiries<?= $unreadInquiries ? ' (' . $unreadInquiries . ' new)' : '' ?></a>
        </div></section>
      <?php endif; ?>
  </div>
</section>
<?php endif; ?>
<?php require __DIR__.'/includes/footer.php'; ?>
