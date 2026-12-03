<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/includes/articles.php';
require_once __DIR__ . '/includes/public-page-fields.php';
$featuredArticlePage = 'courses';
$pageStylesheets = ['assets/css/articles.css'];
$pageContent = public_page_content(db());
$pageTitle = $pageContent['catalogue_meta_title'];
$categoryId = filter_input(INPUT_GET, 'category', FILTER_VALIDATE_INT);
$sql = "SELECT c.*, cat.name AS category_name,cat.name_ne AS category_name_ne FROM courses c LEFT JOIN categories cat ON cat.id=c.category_id WHERE c.status='published'";
$params = [];
if ($categoryId) { $sql .= " AND c.category_id=?"; $params[]=$categoryId; }
$sql .= " ORDER BY c.created_at DESC";
$stmt=db()->prepare($sql); $stmt->execute($params); $courses=$stmt->fetchAll();
$categories=db()->query("SELECT * FROM categories WHERE is_active=1 ORDER BY sort_order")->fetchAll();
require __DIR__ . '/includes/header.php';
?>
<section class="page-hero"><span class="eyebrow"><?= e($pageContent['catalogue_eyebrow']) ?></span><h1><?= e($pageContent['catalogue_heading']) ?> <span class="gradient-text"><?= e($pageContent['catalogue_highlight']) ?></span></h1><p><?= e($pageContent['catalogue_description']) ?></p></section>
<section class="section">
  <div class="filter-row"><a class="filter-pill <?= !$categoryId?'active':'' ?>" href="<?= url('courses.php') ?>"><?= e(tr('All courses')) ?></a><?php foreach($categories as $cat): ?><a class="filter-pill <?= $categoryId==(int)$cat['id']?'active':'' ?>" data-content-click-type="learning_area" data-content-click-id="<?= (int)$cat['id'] ?>" href="<?= url('category.php?slug='.urlencode($cat['slug'])) ?>"><?= e(localized_row_value($cat,'name','name_ne')) ?></a><?php endforeach; ?></div>
  <?php if ($courses): ?>
    <div data-admin-list>
    <div class="admin-list-toolbar">
      <label><?= e(tr('Search courses')) ?><input type="search" data-admin-list-search placeholder="<?= e(tr('Search by course or learning area')) ?>"></label>
      <span data-admin-list-count aria-live="polite"></span>
    </div>
  <?php endif; ?>
  <div class="course-grid" data-admin-list-items>
  <?php foreach($courses as $course): ?>
    <article class="course-card" data-admin-list-item data-search="<?= e(mb_strtolower(localized_row_value($course,'title','title_ne').' '.localized_row_value($course,'category_name','category_name_ne').' '.localized_row_value($course,'description','description_ne'))) ?>"><div class="course-art art-blue <?= $course['thumbnail_path']?'has-image':'' ?>"><?php if($course['thumbnail_path']): ?><img src="<?= e(url($course['thumbnail_path'])) ?>" alt="<?= e(localized_row_value($course,'title','title_ne')) ?>" loading="lazy"><?php else: ?><span><?= e(mb_strtoupper(mb_substr(localized_row_value($course,'title','title_ne'),0,2))) ?></span><?php endif; ?></div><div class="course-body"><span class="tag"><?= e(localized_row_value($course,'category_name','category_name_ne') ?: tr('Learning')) ?></span><h3><?= e(localized_row_value($course,'title','title_ne')) ?></h3><p><?= e(mb_strimwidth(localized_row_value($course,'description','description_ne'),0,120,'…')) ?></p><div class="course-meta"><span><?= e(tr(ucfirst($course['level']))) ?> · <?= (int)$course['duration_hours'] ?> <?= e(tr('hours')) ?></span><strong><?= $course['price']>0?'NPR '.number_format((float)$course['price']):e(tr('Free')) ?></strong></div><a class="btn btn-dark btn-full" data-content-click-type="course" data-content-click-id="<?= (int)$course['id'] ?>" href="<?= url('course.php?slug='.urlencode($course['slug'])) ?>"><?= e(tr('View course')) ?></a></div></article>
  <?php endforeach; ?>
  <?php if(!$courses): ?><div class="empty-state"><div class="empty-icon">⌕</div><h3><?= e($pageContent['catalogue_empty_title']) ?></h3><p><?= e($pageContent['catalogue_empty_description']) ?></p><?php if(user_has_permission('courses.manage')): ?><a class="btn btn-primary" href="<?= url('admin/courses.php#course-form') ?>">Add a course to the catalogue</a><?php endif; ?></div><?php endif; ?>
  </div>
  <?php if ($courses): ?><p data-admin-list-empty hidden><?= e(tr('No courses match your search.')) ?></p></div><?php endif; ?>
</section>
<?php require __DIR__ . '/includes/content-recommendations.php'; ?>
<?php require __DIR__ . '/includes/featured-articles.php'; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
